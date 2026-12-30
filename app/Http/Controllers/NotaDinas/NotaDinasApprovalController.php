<?php

namespace App\Http\Controllers\NotaDinas;

use App\Events\MemorandumNotificationUpdated;
use App\Http\Controllers\Controller;
use App\Models\DocumentActor;
use App\Models\FileMemo;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\MemoApproval;
use App\Models\MemoCatatan;
use App\Models\NotaDinas\NotaDinas;
use App\Services\Arsip\ArsipSipadiService;
use App\Services\KaryawanQrService;
use App\Services\MemoHtmlSanitizer;
use App\Services\Memorandum\MemoPemeriksaChainService;
use App\Services\NotaDinas\GenerateNomorNotaDinas;
use App\Services\StoragePathService;
use App\Services\Surat\SecretaryAccessScope;
use App\Services\SuratKeluar\SignerAccessService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class NotaDinasApprovalController extends Controller
{
    public function pemeriksa()
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = SecretaryAccessScope::forAssignment($activeAssignment);
        $isSecretaryMonitoring = $scope->isSekretaris();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);
        $allowedIds = $isSecretaryMonitoring
            ? array_values(array_unique(array_merge([(int) $user->id_karyawan], $scope->getAllowedSuperiorKaryawanIds())))
            : [(int) $user->id_karyawan];

        $list = $allowedAssignmentIds === []
            ? collect()
            : MemoApproval::with([
                'memo' => fn ($q) => $q->where('kodenaskah_id', (int) NotaDinas::resolveKodeNaskahId()),
                'memo.pembuat.jabatan',
                'memo.documentActors',
                'memo.documentRecipients.assignment.assignmentType',
                'memo.documentRecipients.assignment.jabatan',
                'memo.documentRecipients.assignment.karyawan',
                'memo.approval.karyawan.jabatan',
                'memo.pemeriksaApprovals.karyawan.jabatan',
                'memo.penandatanganKaryawan.jabatan',
                'memo.penerima.karyawan.jabatan',
            ])
                ->where('role', MemoApproval::ROLE_PEMERIKSA)
                ->whereIn('status', [MemoApproval::STATUS_PENDING, MemoApproval::STATUS_MENUNGGU_GILIRAN])
                ->whereIn('tb_memo_approval.assignment_id', $allowedAssignmentIds)
                ->whereHas('memo', static function ($q): void {
                    $q->where('kodenaskah_id', (int) NotaDinas::resolveKodeNaskahId())
                        ->where('status_memo', NotaDinas::STATUS_MENUNGGU_PERSETUJUAN);
                })
                ->latest()
                ->get()
                ->sort(static function (MemoApproval $left, MemoApproval $right): int {
                    $leftDate = $left->memo?->tanggal_memo?->getTimestamp() ?? 0;
                    $rightDate = $right->memo?->tanggal_memo?->getTimestamp() ?? 0;

                    return $leftDate !== $rightDate
                        ? ($rightDate <=> $leftDate)
                        : ((int) ($right->memo?->id_memo ?? 0) <=> (int) ($left->memo?->id_memo ?? 0));
                })
                ->values();

        $isSekretarisPendampingView = $user->isCurrentAssignmentSekretaris();

        return view('nota_dinas.kotakproses.persetujuan_pemeriksa', compact(
            'list',
            'isSekretarisPendampingView',
            'allowedIds'
        ));
    }

    public function approvePemeriksa(Request $request, int $id)
    {
        try {
            DB::transaction(function () use ($id, $request): void {
                $chainService = app(MemoPemeriksaChainService::class);
                $userId = (int) Auth::user()->id_karyawan;

                $notaDinas = NotaDinas::where('id_memo', $id)->lockForUpdate()->firstOrFail();

                if ($notaDinas->status_memo !== NotaDinas::STATUS_MENUNGGU_PERSETUJUAN) {
                    abort(403, 'Nota Dinas tidak berada pada tahap Pemeriksa.');
                }

                abort_if(
                    Auth::user()->isCurrentAssignmentSekretaris(),
                    403,
                    'Sekretaris tidak memiliki akses untuk menyetujui Nota Dinas.'
                );

                $approval = $chainService->assertUserIsActivePemeriksa(
                    $notaDinas,
                    $userId,
                    (int) $request->input('approval_id', 0),
                    (int) (Auth::user()->current_assignment_id ?? 0)
                );

                $chainService->completePemeriksaApproval($notaDinas, $approval);
                $this->dispatchNotificationRefresh($notaDinas);
            });
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() === 403) {
                return redirect()
                    ->route('nota-dinas.pemeriksa')
                    ->with('warning', $exception->getMessage() ?: 'Nota Dinas ini belum dapat diproses oleh Anda pada tahap saat ini.');
            }
            throw $exception;
        }

        return redirect()
            ->route('nota-dinas.pemeriksa')
            ->with('success', 'Pemeriksa berhasil menyetujui Nota Dinas.');
    }

    public function returnKonseptor(Request $request, int $id)
    {
        $request->validate(['catatan' => ['required', 'string', 'max:500']]);

        try {
            $result = DB::transaction(function () use ($request, $id): array {
                /** @var Karyawan $user */
                $user = Auth::user();
                $userId = (int) $user->id_karyawan;
                $currentAssignmentId = (int) ($user->current_assignment_id ?? 0);

                $notaDinas = NotaDinas::where('id_memo', $id)->lockForUpdate()->firstOrFail();

                if ($user->isCurrentAssignmentSekretaris()
                    && in_array($notaDinas->status_memo, [NotaDinas::STATUS_MENUNGGU_PERSETUJUAN, NotaDinas::STATUS_MENUNGGU_TTD], true)) {
                    abort(403, 'Sekretaris tidak memiliki akses untuk mengembalikan Nota Dinas.');
                }

                $chainService = app(MemoPemeriksaChainService::class);
                $cleanCatatan = MemoHtmlSanitizer::cleanPlainText((string) $request->catatan);
                $returnedAt = now();

                if ($notaDinas->status_memo === NotaDinas::STATUS_MENUNGGU_PERSETUJUAN) {
                    $approval = $chainService->assertUserIsActivePemeriksa($notaDinas, $userId, null, $currentAssignmentId);
                    $role = MemoApproval::ROLE_PEMERIKSA;
                } elseif ($notaDinas->status_memo === NotaDinas::STATUS_MENUNGGU_TTD) {
                    $role = MemoApproval::ROLE_PENANDATANGAN;
                    $approval = MemoApproval::where('memo_id', $notaDinas->id_memo)
                        ->where('role', MemoApproval::ROLE_PENANDATANGAN)
                        ->where('assignment_id', $currentAssignmentId)
                        ->where('status', MemoApproval::STATUS_PENDING)
                        ->lockForUpdate()
                        ->first();

                    if ($approval === null) {
                        return [
                            'ok' => false,
                            'role' => $role,
                            'message' => 'Nota Dinas ini ditujukan untuk assignment jabatan penandatangan lain atau sudah diproses.',
                        ];
                    }
                } else {
                    return [
                        'ok' => false,
                        'role' => MemoApproval::ROLE_PEMERIKSA,
                        'message' => 'Nota Dinas tidak berada pada tahap yang dapat dikembalikan.',
                    ];
                }

                $approval->update([
                    'status' => MemoApproval::STATUS_DITOLAK,
                    'catatan' => $cleanCatatan,
                    'tanggal' => $returnedAt,
                ]);

                MemoCatatan::create([
                    'memo_id' => $notaDinas->id_memo,
                    'karyawan_id' => $userId,
                    'catatan' => $cleanCatatan,
                    'jenis' => 'revisi',
                    'visibility' => 'approval',
                    'created_at' => $returnedAt,
                    'updated_at' => $returnedAt,
                ]);

                MemoApproval::where('memo_id', $notaDinas->id_memo)
                    ->whereIn('role', [MemoApproval::ROLE_PEMERIKSA, MemoApproval::ROLE_PENANDATANGAN])
                    ->update([
                        'status' => MemoApproval::STATUS_PENDING,
                        'catatan' => null,
                        'tanggal' => null,
                        'updated_at' => now(),
                    ]);

                $notaDinas->persistBackdatedAttributes(['status_memo' => NotaDinas::STATUS_REVISI], $returnedAt);
                $this->dispatchNotificationRefresh($notaDinas);

                return [
                    'ok' => true,
                    'role' => $role,
                    'message' => 'Nota Dinas dikembalikan ke Konseptor untuk revisi.',
                ];
            });
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() === 403) {
                $targetRoute = $request->routeIs('nota-dinas.penandatangan.return')
                    ? 'nota-dinas.penandatangan'
                    : 'nota-dinas.pemeriksa';

                return redirect()->route($targetRoute)->with('warning', $exception->getMessage());
            }
            throw $exception;
        }

        $redirectRoute = ($result['role'] ?? 'pemeriksa') === 'penandatangan'
            ? 'nota-dinas.penandatangan'
            : 'nota-dinas.pemeriksa';

        return redirect()
            ->route($redirectRoute)
            ->with(($result['ok'] ?? false) ? 'success' : 'warning', $result['message'] ?? 'Aksi tidak dapat diproses.');
    }

    public function penandatangan()
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = SecretaryAccessScope::forAssignment($activeAssignment);
        $isSecretaryMonitoring = $scope->isSekretaris();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);
        $allowedIds = $isSecretaryMonitoring
            ? array_values(array_unique(array_merge([(int) $user->id_karyawan], $scope->getAllowedSuperiorKaryawanIds())))
            : [(int) $user->id_karyawan];

        $list = $allowedAssignmentIds === []
            ? collect()
            : MemoApproval::with([
                'memo' => fn ($q) => $q->where('kodenaskah_id', (int) NotaDinas::resolveKodeNaskahId()),
                'memo.pembuat.jabatan',
                'memo.documentActors',
                'memo.pemeriksaApprovals.karyawan.jabatan',
                'memo.penandatanganKaryawan.jabatan',
                'memo.penerima.karyawan.jabatan',
            ])
                ->where('role', MemoApproval::ROLE_PENANDATANGAN)
                ->where('status', MemoApproval::STATUS_PENDING)
                ->where(static function ($q) use ($allowedAssignmentIds): void {
                    $q->whereIn('tb_memo_approval.assignment_id', $allowedAssignmentIds)
                        ->orWhere(static function ($fallback) use ($allowedAssignmentIds): void {
                            $fallback->whereNull('tb_memo_approval.assignment_id')
                                ->whereHas('memo', static function ($mq) use ($allowedAssignmentIds): void {
                                    $mq->whereIn('penandatangan_assignment_id', $allowedAssignmentIds);
                                });
                        });
                })
                ->whereHas('memo', static function ($q): void {
                    $q->where('kodenaskah_id', (int) NotaDinas::resolveKodeNaskahId())
                        ->where('status_memo', NotaDinas::STATUS_MENUNGGU_TTD);
                })
                ->latest()
                ->get()
                ->sort(static function (MemoApproval $left, MemoApproval $right): int {
                    $leftDate = $left->memo?->tanggal_memo?->getTimestamp() ?? 0;
                    $rightDate = $right->memo?->tanggal_memo?->getTimestamp() ?? 0;

                    return $leftDate !== $rightDate
                        ? ($rightDate <=> $leftDate)
                        : ((int) ($right->memo?->id_memo ?? 0) <=> (int) ($left->memo?->id_memo ?? 0));
                })
                ->values();

        $isSekretarisPendampingView = $user->isCurrentAssignmentSekretaris();

        return view('nota_dinas.kotakproses.persetujuan_penandatangan', compact(
            'list',
            'isSekretarisPendampingView',
            'allowedIds'
        ));
    }

    public function approveTtd(int $id)
    {
        $notaDinasId = (int) $id;
        $actorId = Auth::user()?->id_karyawan ? (int) Auth::user()->id_karyawan : null;

        try {
            DB::transaction(function () use ($id): void {
                /** @var Karyawan $user */
                $user = Auth::user();
                $userId = (int) $user->id_karyawan;
                $currentAssignmentId = (int) ($user->current_assignment_id ?? 0);

                $notaDinas = NotaDinas::where('id_memo', $id)->lockForUpdate()->firstOrFail();

                if ($notaDinas->status_memo !== NotaDinas::STATUS_MENUNGGU_TTD) {
                    abort(403, 'Nota Dinas tidak berada pada tahap Penandatangan.');
                }

                abort_if(
                    $user->isCurrentAssignmentSekretaris(),
                    403,
                    'Sekretaris tidak memiliki akses untuk menandatangani Nota Dinas.'
                );

                $approvalTtd = MemoApproval::where('memo_id', $notaDinas->id_memo)
                    ->where('role', MemoApproval::ROLE_PENANDATANGAN)
                    ->where('status', MemoApproval::STATUS_PENDING)
                    ->lockForUpdate()
                    ->first();

                abort_unless($approvalTtd !== null, 403, 'Nota Dinas ini sudah diproses atau tidak memiliki penandatangan.');

                $signerTargetAssignmentId = (int) ($approvalTtd->assignment_id ?: $notaDinas->penandatangan_assignment_id ?: 0);
                abort_unless($signerTargetAssignmentId > 0, 403, 'Assignment jabatan penandatangan tidak valid.');

                $isAssignmentActive = JabatanAssignment::query()
                    ->whereKey($signerTargetAssignmentId)
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->exists();

                abort_unless(
                    SignerAccessService::canSignMemo($signerTargetAssignmentId, $currentAssignmentId, $isAssignmentActive),
                    403,
                    'Nota Dinas ini ditujukan untuk assignment jabatan penandatangan lain.'
                );

                $finalizedAt = now();
                $officialDate = (bool) $notaDinas->is_backdate
                    ? $notaDinas->memoDateString($finalizedAt)
                    : $finalizedAt->toDateString();
                $notaDinas->tanggal_memo = $officialDate;

                $kodeJabatanPenandatangan = GenerateNomorNotaDinas::resolveKodeJabatanFromAssignment($signerTargetAssignmentId);

                $penandatangan = Karyawan::with('jabatan')->find($approvalTtd->karyawan_id);
                if ($penandatangan) {
                    KaryawanQrService::generateOrGet($penandatangan);
                }

                $approvalTtd->update([
                    'status' => MemoApproval::STATUS_DISETUJUI,
                    'tanggal' => $finalizedAt,
                ]);

                $persisted = false;
                if (empty($notaDinas->nomor_memo) || $notaDinas->nomor_memo === 'DRAFT') {
                    $baseUrut = GenerateNomorNotaDinas::nextUrutForAssignment($signerTargetAssignmentId, $notaDinas->tanggal_memo);
                    $maxAttempts = 5;

                    for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
                        $candidateUrut = $baseUrut + $attempt;
                        $candidateNomor = GenerateNomorNotaDinas::formatNomor(
                            (int) $notaDinas->kodenaskah_id,
                            (int) $notaDinas->kodearsip_id,
                            $kodeJabatanPenandatangan,
                            $notaDinas->tanggal_memo,
                            $candidateUrut
                        );

                        if (GenerateNomorNotaDinas::nomorExists($candidateNomor)) {
                            continue;
                        }

                        try {
                            $notaDinas->nomor_memo = $candidateNomor;
                            $notaDinas->nomor_urut = $candidateUrut;

                            $notaDinas->persistBackdatedAttributes([
                                'nomor_memo' => $candidateNomor,
                                'nomor_urut' => $candidateUrut,
                                'tanggal_memo' => $notaDinas->tanggal_memo,
                                'status_memo' => NotaDinas::STATUS_SELESAI,
                            ], $finalizedAt);

                            $persisted = true;
                            break;
                        } catch (QueryException $e) {
                            if (($e->errorInfo[1] ?? null) !== 1062) {
                                throw $e;
                            }
                        }
                    }

                    if (! $persisted) {
                        throw new \RuntimeException('Nomor Nota Dinas gagal diterbitkan karena bentrok nomor.');
                    }
                }

                if (! $persisted) {
                    $notaDinas->persistBackdatedAttributes([
                        'nomor_memo' => $notaDinas->nomor_memo,
                        'nomor_urut' => $notaDinas->nomor_urut,
                        'tanggal_memo' => $notaDinas->tanggal_memo,
                        'status_memo' => NotaDinas::STATUS_SELESAI,
                    ], $finalizedAt);
                }

                $notaDinas->loadMissing([
                    'penerima.karyawan.jabatan',
                    'tembusanMemo.karyawan.jabatan',
                    'documentActors.assignment.assignmentType',
                    'documentActors.assignment.jabatan',
                    'documentActors.assignment.karyawan',
                    'documentRecipients.assignment.assignmentType',
                    'documentRecipients.assignment.jabatan',
                    'documentRecipients.assignment.karyawan',
                    'penandatanganAssignment.assignmentType',
                    'penandatanganAssignment.jabatan',
                    'penandatanganAssignment.karyawan',
                    'penandatanganKaryawan.jabatan',
                    'penandatangan.karyawan.jabatan',
                    'disposisiDetail',
                ]);

                $safeNomor = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $notaDinas->nomor_memo), '-');
                if ($safeNomor === '') {
                    throw new \RuntimeException('Nomor Nota Dinas tidak valid untuk nama file final.');
                }

                $signerAssignment = $notaDinas->penandatanganAssignment
                    ?? JabatanAssignment::with('jabatan.kodeJabatan')->find($signerTargetAssignmentId);

                $filename = 'nd-'.$safeNomor.'.pdf';
                $directory = StoragePathService::targetNotaDinasDirectoryForAssignment(
                    (int) $notaDinas->id_memo,
                    $signerAssignment,
                    $notaDinas->tanggal_memo,
                    'final'
                );
                $relativePath = $directory.'/'.$filename;

                $pdfContent = Pdf::loadView('nota_dinas.pdf.cetak_nota_dinas', ['memo' => $notaDinas])
                    ->setPaper('A4', 'portrait')
                    ->output();

                if (! Storage::disk('public')->put($relativePath, $pdfContent)) {
                    throw new \RuntimeException('Gagal menyimpan file PDF final Nota Dinas.');
                }

                FileMemo::create([
                    'memo_id' => $notaDinas->id_memo,
                    'jenis_file' => 'final',
                    'nama_file' => $filename,
                    'path_file' => $relativePath,
                    'mime_type' => 'application/pdf',
                    'ukuran_file' => strlen($pdfContent),
                    'created_by' => $userId,
                ]);

                $this->dispatchNotificationRefresh($notaDinas);
            });
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() === 403) {
                return redirect()->route('nota-dinas.penandatangan')->with('warning', $exception->getMessage());
            }
            throw $exception;
        } catch (\RuntimeException $exception) {
            return redirect()->route('nota-dinas.penandatangan')->with('warning', $exception->getMessage());
        }

        try {
            app(ArsipSipadiService::class)->archiveMemorandum($notaDinasId, $actorId);
        } catch (\Throwable $archiveException) {
            Log::error('Auto archive Nota Dinas final failed', [
                'nota_dinas_id' => $notaDinasId,
                'actor_id' => $actorId,
                'error_message' => $archiveException->getMessage(),
            ]);
        }

        return redirect()
            ->route('nota-dinas.penandatangan')
            ->with('success', 'Nota Dinas berhasil ditandatangani dan nomor resmi ND diterbitkan.');
    }

    private function dispatchNotificationRefresh(NotaDinas $notaDinas): void
    {
        $realtimeEnabled = (bool) config('sipadi.realtime_enabled', false);
        $ids = collect([
            (int) $notaDinas->pembuat_id,
            (int) $notaDinas->penandatangan_id,
            ...$notaDinas->pemeriksaApprovals()->pluck('karyawan_id')->map(static fn ($v): int => (int) $v)->all(),
        ])->filter(static fn (int $id): bool => $id > 0)->unique()->all();

        \App\Services\NotificationService::flushCache();

        foreach ($ids as $targetUserId) {
            $targetUser = Karyawan::find($targetUserId);
            if ($targetUser instanceof Karyawan) {
                \App\View\Composers\NavbarNotificationComposer::clearCacheForUser($targetUser);
            } else {
                \App\View\Composers\NavbarNotificationComposer::flushCache((string) $targetUserId.'_0');
            }

            if ($realtimeEnabled) {
                rescue(static fn () => event(new MemorandumNotificationUpdated($targetUserId)), report: false);
            }
        }
    }
}
