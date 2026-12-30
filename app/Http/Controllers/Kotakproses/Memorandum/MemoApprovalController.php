<?php

namespace App\Http\Controllers\Kotakproses\Memorandum;

use App\Events\MemorandumNotificationUpdated;
use App\Http\Controllers\Controller;
use App\Models\DocumentActor;
use App\Models\FileMemo;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\MemoApproval;
use App\Models\MemoCatatan;
use App\Services\Arsip\ArsipSipadiService;
use App\Services\GenerateNomorMemo;
use App\Services\KaryawanQrService;
use App\Services\MemoHtmlSanitizer;
use App\Services\Memorandum\MemoPemeriksaChainService;
use App\Services\StoragePathService;
use App\Services\SuratKeluar\SignerAccessService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class MemoApprovalController extends Controller
{
    /**
     * ==================================================
     * HALAMAN PERSETUJUAN PEMERIKSA
     * ==================================================
     */
    public function pemeriksa()
    {
        $user = Auth::user();
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $isSecretaryMonitoring = $scope->isSekretaris();

        $allowedIds = $isSecretaryMonitoring
            ? array_values(array_unique(array_merge(
                [(int) $user->id_karyawan],
                $scope->getAllowedSuperiorKaryawanIds()
            )))
            : [(int) $user->id_karyawan];

        $userAssignmentIds = $this->allUserAssignmentIds($user);

        $allowedAssignmentIds = $isSecretaryMonitoring
            ? array_values(array_unique(array_merge($userAssignmentIds, $scope->getAllowedSuperiorAssignmentIds())))
            : $userAssignmentIds;

        $list = MemoApproval::with([
            'memo.pembuat.jabatan',
            'memo.documentActors',
            'memo.documentRecipients.assignment.assignmentType',
            'memo.documentRecipients.assignment.jabatan',
            'memo.documentRecipients.assignment.karyawan',
            'memo.approval.karyawan.jabatan',
            'memo.pemeriksaApprovals.karyawan.jabatan',
            'memo.penandatanganKaryawan.jabatan',
            'memo.penerima.karyawan.jabatan',
            'memo', // Added to ensure memo is loaded for filtering
        ])
            ->where('role', 'pemeriksa')
            ->whereIn('status', [
                MemoApproval::STATUS_PENDING,
                MemoApproval::STATUS_MENUNGGU_GILIRAN,
            ])
            ->where(function ($query) use ($allowedAssignmentIds, $allowedIds): void {
                if ($allowedAssignmentIds !== []) {
                    $query->whereIn('tb_memo_approval.assignment_id', $allowedAssignmentIds)
                        ->orWhereHas('memo.documentActors', function ($actorQuery) use ($allowedAssignmentIds): void {
                            $actorQuery
                                ->where('actor_role', DocumentActor::ROLE_REVIEWER)
                                ->whereIn('assignment_id', $allowedAssignmentIds);
                        });
                }

                $query->orWhere(function ($legacyQuery) use ($allowedIds): void {
                    $legacyQuery
                        ->whereDoesntHave('memo.documentActors', function ($actorQuery): void {
                            $actorQuery->where('actor_role', DocumentActor::ROLE_REVIEWER);
                        })
                        ->whereIn('karyawan_id', $allowedIds);
                });
            })
            ->whereHas('memo', function ($q) {
                $q->excludeNotaDinas()->where('status_memo', Memo::STATUS_MENUNGGU_PERSETUJUAN);
            })
            ->latest()
            ->get()
            ->filter(function (MemoApproval $approval) use ($allowedAssignmentIds, $allowedIds): bool {
                if (in_array((int) $approval->assignment_id, $allowedAssignmentIds, true)) {
                    return true;
                }

                $actor = $approval->documentActor();

                if ($actor instanceof DocumentActor) {
                    return in_array((int) $actor->assignment_id, $allowedAssignmentIds, true);
                }

                $hasCanonicalReviewer = $approval->memo?->documentActors?->contains(
                    static fn (DocumentActor $candidate): bool => $candidate->actor_role === DocumentActor::ROLE_REVIEWER
                ) ?? false;

                return ! $hasCanonicalReviewer
                    && in_array((int) $approval->karyawan_id, $allowedIds, true);
            })
            ->sort(function (MemoApproval $left, MemoApproval $right): int {
                $leftDate = $left->memo?->tanggal_memo?->getTimestamp() ?? 0;
                $rightDate = $right->memo?->tanggal_memo?->getTimestamp() ?? 0;

                if ($leftDate !== $rightDate) {
                    return $rightDate <=> $leftDate;
                }

                return (int) ($right->memo?->id_memo ?? 0) <=> (int) ($left->memo?->id_memo ?? 0);
            })
            ->values();

        $isSekretarisPendampingView = $user->isCurrentAssignmentSekretaris();

        return view(
            'kotakproses.memorandum.persetujuan_pemeriksa',
            compact('list', 'isSekretarisPendampingView', 'allowedIds')
        );
    }

    /**
     * ==================================================
     * APPROVE PEMERIKSA ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ LANJUT KE PENANDATANGAN
     * ==================================================
     */
    public function approvePemeriksa(Request $request, $id)
    {
        $forwardedToPenandatangan = false;

        try {
            DB::transaction(function () use ($id, $request, &$forwardedToPenandatangan) {
                $chainService = app(MemoPemeriksaChainService::class);
                $userId = (int) Auth::user()->id_karyawan;

                $memo = Memo::where('id_memo', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($memo->status_memo !== Memo::STATUS_MENUNGGU_PERSETUJUAN) {
                    abort(403, 'Memo tidak berada pada tahap Pemeriksa (status harus: menunggu_persetujuan).');
                }

                abort_if(
                    Auth::user()->isCurrentAssignmentSekretaris(),
                    403,
                    'Sekretaris tidak memiliki akses untuk menyetujui memorandum.'
                );

                $approval = $chainService->assertUserIsActivePemeriksa(
                    $memo,
                    $userId,
                    (int) $request->input('approval_id', 0),
                    (int) (Auth::user()->current_assignment_id ?? 0)
                );

                $forwardedToPenandatangan = $chainService->completePemeriksaApproval($memo, $approval);

                $this->dispatchMemorandumNotificationRefresh($memo);
            });
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() === 403) {
                return redirect()
                    ->route('memorandum.pemeriksa')
                    ->with('warning', $exception->getMessage() ?: 'Memorandum ini belum dapat diproses oleh Anda pada tahap saat ini.');
            }

            throw $exception;
        }

        return redirect()
            ->route('memorandum.pemeriksa')
            ->with('success', 'Pemeriksa berhasil menyetujui memorandum.');
    }

    /**
     * ==================================================
     * KEMBALIKAN KE KONSEPTOR (REVISI)
     * ==================================================
     */
    public function returnKonseptor(Request $request, $id)
    {
        $request->validate([
            'catatan' => ['required', 'string', 'max:500'],
        ]);

        try {
            $result = DB::transaction(function () use ($request, $id) {

                $userId = Auth::user()->id_karyawan;

                // ÃƒÂ°Ã…Â¸Ã¢â‚¬ÂÃ¢â‚¬â„¢ Lock memo
                $memo = Memo::where('id_memo', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    Auth::user()->isCurrentAssignmentSekretaris()
                    && in_array($memo->status_memo, [Memo::STATUS_MENUNGGU_PERSETUJUAN, Memo::STATUS_MENUNGGU_TTD], true)
                ) {
                    abort(
                        403,
                        $memo->status_memo === Memo::STATUS_MENUNGGU_TTD
                            ? 'Sekretaris tidak memiliki akses untuk mengembalikan memorandum pada tahap penandatangan.'
                            : 'Sekretaris tidak memiliki akses untuk mengembalikan memorandum pada tahap pemeriksa.'
                    );
                }

                $fallbackRole = MemoApproval::query()
                    ->where('memo_id', $memo->id_memo)
                    ->where('karyawan_id', $userId)
                    ->whereIn('role', ['pemeriksa', 'penandatangan'])
                    ->orderByRaw("CASE WHEN role = 'penandatangan' THEN 0 ELSE 1 END")
                    ->value('role') ?? 'pemeriksa';

                // Tentukan role mana yang sedang me-return berdasarkan status memo
                // - Jika memo masih "dikirim" => tahap pemeriksa
                // - Jika memo "menunggu_ttd" => tahap penandatangan
                $chainService = app(MemoPemeriksaChainService::class);

                if ($memo->status_memo === Memo::STATUS_MENUNGGU_PERSETUJUAN) {
                    $role = MemoApproval::ROLE_PEMERIKSA;
                    $statusBaruMemo = Memo::STATUS_REVISI;

                    $approval = $chainService->assertUserIsActivePemeriksa(
                        $memo,
                        (int) $userId,
                        null,
                        (int) (Auth::user()->current_assignment_id ?? 0)
                    );
                    $returnedAt = now();

                    $cleanCatatan = MemoHtmlSanitizer::cleanPlainText((string) $request->catatan);

                    $approval->update([
                        'status' => MemoApproval::STATUS_DITOLAK,
                        'catatan' => $cleanCatatan,
                        'tanggal' => $returnedAt,
                    ]);

                    MemoCatatan::create([
                        'memo_id' => $memo->id_memo,
                        'karyawan_id' => $userId,
                        'catatan' => $cleanCatatan,
                        'jenis' => 'revisi',
                        'visibility' => 'approval',
                        'created_at' => $returnedAt,
                        'updated_at' => $returnedAt,
                    ]);

                    // Reset seluruh pemeriksa dan penandatangan ke status pending (belum selesai periksa)
                    // agar setelah konseptor selesai merevisi, naskah diperiksa ulang dari awal.
                    MemoApproval::query()
                        ->where('memo_id', $memo->id_memo)
                        ->where('role', MemoApproval::ROLE_PEMERIKSA)
                        ->update([
                            'status' => MemoApproval::STATUS_PENDING,
                            'catatan' => null,
                            'tanggal' => null,
                            'updated_at' => now(),
                        ]);

                    MemoApproval::query()
                        ->where('memo_id', $memo->id_memo)
                        ->where('role', MemoApproval::ROLE_PENANDATANGAN)
                        ->update([
                            'status' => MemoApproval::STATUS_PENDING,
                            'catatan' => null,
                            'tanggal' => null,
                            'updated_at' => now(),
                        ]);

                    $memo->persistBackdatedAttributes([
                        'status_memo' => $statusBaruMemo,
                    ], $returnedAt);

                    $this->dispatchMemorandumNotificationRefresh($memo);

                    return [
                        'ok' => true,
                        'role' => $role,
                        'message' => 'Memo dikembalikan ke Konseptor untuk revisi.',
                    ];
                } elseif ($memo->status_memo === Memo::STATUS_MENUNGGU_TTD) {
                    $role = 'penandatangan';
                    $statusBaruMemo = Memo::STATUS_REVISI;
                } else {
                    return [
                        'ok' => false,
                        'role' => $fallbackRole,
                        'message' => $fallbackRole === 'penandatangan'
                            ? 'Memorandum ini sudah tidak dapat diproses oleh Anda pada tahap saat ini.'
                            : 'Memorandum ini sudah tidak berada pada tahap yang dapat dikembalikan ke konseptor.',
                    ];
                }

                // ÃƒÂ°Ã…Â¸Ã¢â‚¬ÂÃ¢â‚¬â„¢ Lock approval yang sesuai role & user login & masih pending
                $approval = MemoApproval::where('memo_id', $memo->id_memo)
                    ->where('role', $role)
                    ->where('karyawan_id', $userId)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->first();

                if ($approval === null) {
                    return [
                        'ok' => false,
                        'role' => $role,
                        'message' => $role === 'penandatangan'
                            ? 'Memorandum ini sudah tidak dapat diproses oleh Anda pada tahap saat ini.'
                            : 'Aksi tidak dapat diproses karena memorandum ini sudah berubah status atau sudah diproses sebelumnya.',
                    ];
                }

                // Update approval jadi "dikembalikan/ditolak"
                $returnedAt = now();
                $cleanCatatan = MemoHtmlSanitizer::cleanPlainText((string) $request->catatan);

                $approval->update([
                    'status' => 'ditolak',     // atau pakai 'dikembalikan' jika kamu mau status khusus
                    'catatan' => $cleanCatatan,
                    'tanggal' => $returnedAt,
                ]);

                MemoCatatan::create([
                    'memo_id' => $memo->id_memo,
                    'karyawan_id' => $userId,
                    'catatan' => $cleanCatatan,
                    'jenis' => 'revisi',
                    'visibility' => 'approval',
                    'created_at' => $returnedAt,
                    'updated_at' => $returnedAt,
                ]);

                // Reset seluruh persetujuan pemeriksa dan penandatangan ke status pending (belum selesai periksa)
                // agar setelah konseptor selesai merevisi, naskah diperiksa ulang secara sah dari awal.
                MemoApproval::where('memo_id', $memo->id_memo)
                    ->where('role', MemoApproval::ROLE_PEMERIKSA)
                    ->update([
                        'status' => MemoApproval::STATUS_PENDING,
                        'catatan' => null,
                        'tanggal' => null,
                        'updated_at' => now(),
                    ]);

                MemoApproval::where('memo_id', $memo->id_memo)
                    ->where('role', MemoApproval::ROLE_PENANDATANGAN)
                    ->update([
                        'status' => MemoApproval::STATUS_PENDING,
                        'catatan' => null,
                        'tanggal' => null,
                        'updated_at' => now(),
                    ]);

                // Update status memo ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ revisi (balik konseptor)
                $memo->persistBackdatedAttributes([
                    'status_memo' => $statusBaruMemo,
                ], $returnedAt);

                $this->dispatchMemorandumNotificationRefresh($memo);

                return [
                    'ok' => true,
                    'role' => $role,
                    'message' => 'Memo dikembalikan ke Konseptor untuk revisi.',
                ];
            });
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() === 403 && $request->routeIs('memorandum.pemeriksa.return')) {
                return redirect()
                    ->route('memorandum.pemeriksa')
                    ->with('warning', $exception->getMessage() ?: 'Anda belum mendapat giliran untuk memproses memorandum ini.');
            }

            if ($exception->getStatusCode() === 403 && $request->routeIs('memorandum.penandatangan.return')) {
                return $this->redirectPenandatanganWarning();
            }

            throw $exception;
        }

        $redirectRoute = ($result['role'] ?? 'pemeriksa') === 'penandatangan'
            ? 'memorandum.penandatangan'
            : 'memorandum.pemeriksa';

        $flashKey = ($result['role'] ?? 'pemeriksa') === 'penandatangan' && ! ($result['ok'] ?? false)
            ? 'warning'
            : (($result['ok'] ?? false) ? 'success' : 'error');

        return redirect()
            ->route($redirectRoute)
            ->with($flashKey, $result['message'] ?? 'Aksi tidak dapat diproses.');
    }

    /**
     * ==================================================
     * HALAMAN PERSETUJUAN PENANDATANGAN
     * ==================================================
     */
    public function penandatangan()
    {
        $user = Auth::user();
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $isSecretaryMonitoring = $scope->isSekretaris();

        $allowedIds = $isSecretaryMonitoring
            ? array_values(array_unique(array_merge(
                [(int) $user->id_karyawan],
                $scope->getAllowedSuperiorKaryawanIds()
            )))
            : [(int) $user->id_karyawan];

        $userAssignmentIds = $this->allUserAssignmentIds($user);

        $allowedAssignmentIds = $isSecretaryMonitoring
            ? array_values(array_unique(array_merge($userAssignmentIds, $scope->getAllowedSuperiorAssignmentIds())))
            : $userAssignmentIds;

        $list = MemoApproval::with([
            'memo.pembuat.jabatan',
            'memo.documentActors',
            'memo.pemeriksaApprovals.karyawan.jabatan',
            'memo.penandatanganKaryawan.jabatan',
            'memo.penerima.karyawan.jabatan',
            'memo', // Added to ensure memo is loaded for filtering
        ])
            ->where('role', 'penandatangan')
            ->where('status', 'pending')
            ->where(function ($query) use ($allowedAssignmentIds, $allowedIds): void {
                if ($allowedAssignmentIds !== []) {
                    $query->whereIn('tb_memo_approval.assignment_id', $allowedAssignmentIds)
                        ->orWhereHas('memo.documentActors', function ($actorQuery) use ($allowedAssignmentIds): void {
                            $actorQuery
                                ->where('actor_role', DocumentActor::ROLE_SIGNER)
                                ->whereIn('assignment_id', $allowedAssignmentIds);
                        });
                }

                $query->orWhere(function ($legacyQuery) use ($allowedIds): void {
                    $legacyQuery
                        ->whereDoesntHave('memo.documentActors', function ($actorQuery): void {
                            $actorQuery->where('actor_role', DocumentActor::ROLE_SIGNER);
                        })
                        ->whereIn('karyawan_id', $allowedIds);
                });
            })
            ->whereHas('memo', function ($q) {
                $q->excludeNotaDinas()->where('status_memo', Memo::STATUS_MENUNGGU_TTD);
            })
            ->latest()
            ->get()
            ->sort(function (MemoApproval $left, MemoApproval $right): int {
                $leftDate = $left->memo?->tanggal_memo?->getTimestamp() ?? 0;
                $rightDate = $right->memo?->tanggal_memo?->getTimestamp() ?? 0;

                if ($leftDate !== $rightDate) {
                    return $rightDate <=> $leftDate;
                }

                return (int) ($right->memo?->id_memo ?? 0) <=> (int) ($left->memo?->id_memo ?? 0);
            })
            ->values();

        $isSekretarisPendampingView = $user->isCurrentAssignmentSekretaris();

        return view(
            'kotakproses.memorandum.persetujuan_penandatangan',
            compact('list', 'isSekretarisPendampingView', 'allowedIds')
        );
    }

    /**
     * ==================================================
     * APPROVE PENANDATANGAN ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ FINALKAN MEMO
     * ==================================================
     */
    public function approveTtd($id)
    {
        $actorId = (int) Auth::user()->id_karyawan;
        $memoId = (int) $id;
        $currentAssignmentId = (int) (Auth::user()->current_assignment_id ?? 0);

        try {
            DB::transaction(function () use ($id, $currentAssignmentId) {
                $userId = Auth::user()->id_karyawan;

                // ===============================
                // LOCK MEMO
                // ===============================
                $memo = Memo::where('id_memo', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($memo->status_memo !== Memo::STATUS_MENUNGGU_TTD) {
                    abort(403, 'Memo belum berada pada tahap Penandatangan.');
                }

                abort_if(
                    Auth::user()->isCurrentAssignmentSekretaris(),
                    403,
                    'Sekretaris tidak memiliki akses untuk finalisasi memorandum.'
                );

                app(MemoPemeriksaChainService::class)->abortIfPemeriksaBelumSelesai($memo);

                // Pastikan baris approval penandatangan sinkron sebelum di-lock
                app(MemoPemeriksaChainService::class)->selfHealPenandatanganApproval($memo);

                // ===============================
                // LOCK APPROVAL PENANDATANGAN
                // ===============================
                $approvalTtd = MemoApproval::where('memo_id', $memo->id_memo)
                    ->where('role', 'penandatangan')
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->first();

                abort_if(
                    $approvalTtd === null,
                    403,
                    'Memorandum ini sudah tidak dapat diproses oleh Anda pada tahap saat ini.'
                );

                abort_unless(
                    (int) $approvalTtd->karyawan_id === (int) $userId,
                    403,
                    'Anda tidak memiliki akses untuk menyetujui memorandum ini sebagai penandatangan.'
                );

                $signerActor = $memo->documentActorForApproval($approvalTtd);
                $signerTargetAssignmentId = (int) ($signerActor?->assignment_id ?: ($approvalTtd->assignment_id ?? 0));

                if ($signerTargetAssignmentId > 0) {
                    $isAssignmentActive = $currentAssignmentId > 0 && JabatanAssignment::whereKey($currentAssignmentId)
                        ->where('karyawan_id', $userId)
                        ->where('status', JabatanAssignment::STATUS_AKTIF)
                        ->exists();

                    abort_unless(
                        SignerAccessService::canSignMemo($signerTargetAssignmentId, $currentAssignmentId, $isAssignmentActive),
                        403,
                        'Memorandum ini ditujukan untuk penugasan jabatan lain.'
                    );
                }

                $finalizedAt = now();
                $officialTanggalMemo = (bool) $memo->is_backdate
                    ? $memo->memoDateString($finalizedAt)
                    : $finalizedAt->toDateString();
                $memo->tanggal_memo = $officialTanggalMemo;

                $kodeJabatanPenandatangan = $this->resolveMemoPenandatanganKodeJabatanForApproval($approvalTtd);

                if ($kodeJabatanPenandatangan === null || ! GenerateNomorMemo::isValidKodeJabatan($kodeJabatanPenandatangan)) {
                    throw new \RuntimeException('Nomor memorandum tidak dapat diterbitkan karena Kode Jabatan Penandatangan belum tersedia. Silakan lengkapi master kode jabatan terlebih dahulu.');
                }

                // ===============================
                // GENERATE / GET QR PENANDATANGAN
                // ===============================
                $penandatangan = Karyawan::with('jabatan')
                    ->where('id_karyawan', $approvalTtd->karyawan_id)
                    ->first();

                if ($penandatangan) {
                    KaryawanQrService::generateOrGet($penandatangan);
                }

                // ===============================
                // UPDATE APPROVAL
                // ===============================
                $approvalTtd->update([
                    'status' => 'disetujui',
                    'tanggal' => $finalizedAt,
                ]);

                // ===============================
                // GENERATE NOMOR & FINALISASI MEMO
                // ===============================
                $persisted = false;

                if (empty($memo->nomor_memo) || $memo->nomor_memo === 'DRAFT') {
                    $baseUrut = GenerateNomorMemo::nextUrutForPenandatangan(
                        (int) $approvalTtd->karyawan_id,
                        $memo->tanggal_memo
                    );

                    $nomorMemo = null;
                    $nomorUrut = null;
                    $maxAttempts = 5;

                    for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
                        $candidateUrut = $baseUrut + $attempt;
                        $candidateNomor = GenerateNomorMemo::formatNomor(
                            $memo->kodenaskah_id,
                            $memo->kodearsip_id,
                            $kodeJabatanPenandatangan,
                            $memo->tanggal_memo,
                            $candidateUrut
                        );

                        if (GenerateNomorMemo::nomorExists($candidateNomor)) {
                            continue;
                        }

                        try {
                            $memo->nomor_memo = $candidateNomor;
                            $memo->nomor_urut = $candidateUrut;

                            $memo->persistBackdatedAttributes([
                                'nomor_memo' => $candidateNomor,
                                'nomor_urut' => $candidateUrut,
                                'tanggal_memo' => $memo->tanggal_memo,
                                'status_memo' => Memo::STATUS_SELESAI,
                            ], $finalizedAt);

                            $nomorMemo = $candidateNomor;
                            $nomorUrut = $candidateUrut;
                            $persisted = true;
                            break;
                        } catch (QueryException $e) {
                            if (! $this->isNomorMemoDuplicate($e)) {
                                throw $e;
                            }

                            Log::warning('AUDIT_NOMOR_MEMO_DUPLICATE_RETRY', [
                                'id_memo' => (int) $memo->id_memo,
                                'candidate_nomor' => $candidateNomor,
                                'candidate_urut' => $candidateUrut,
                                'attempt' => $attempt,
                            ]);
                        }
                    }

                    if (! $persisted || $nomorMemo === null || $nomorUrut === null) {
                        throw new \RuntimeException('Nomor memorandum tidak dapat diterbitkan karena terjadi bentrok nomor. Silakan coba beberapa saat lagi.');
                    }

                    Log::info('AUDIT_NOMOR_MEMO_DITERBITKAN', [
                        'id_memo' => (int) $memo->id_memo,
                        'nomor_memo' => (string) $nomorMemo,
                        'tanggal_memo' => (string) $memo->tanggal_memo,
                        'kode_jabatan_scope' => (string) $kodeJabatanPenandatangan,
                        'nomor_urut' => (int) $nomorUrut,
                    ]);
                }

                // ===============================
                // FINALISASI MEMO (JIKA BELUM DIPERSIST DI LOOP)
                // ===============================
                if (! $persisted) {
                    $memo->persistBackdatedAttributes([
                        'nomor_memo' => $memo->nomor_memo,
                        'nomor_urut' => $memo->nomor_urut,
                        'tanggal_memo' => $memo->tanggal_memo,
                        'status_memo' => Memo::STATUS_SELESAI,
                    ], $finalizedAt);
                }

                $memo->loadMissing([
                    'penerima.karyawan.jabatan',
                    'tembusanMemo.karyawan.jabatan',
                    'documentActors.assignment.assignmentType',
                    'documentActors.assignment.jabatan',
                    'documentActors.assignment.karyawan',
                    'documentRecipients.assignment.assignmentType',
                    'documentRecipients.assignment.jabatan',
                    'documentRecipients.assignment.karyawan',
                    'penandatanganKaryawan.jabatan',
                    'penandatangan.karyawan.jabatan',
                    'disposisiDetail',
                ]);

                $memoId = (int) $memo->id_memo;
                $safeNomor = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $memo->nomor_memo);
                $safeNomor = trim((string) $safeNomor, '-');
                if ($safeNomor === '') {
                    throw new \RuntimeException('Nomor memorandum tidak valid untuk nama file final.');
                }

                $filename = 'memo-'.$safeNomor.'.pdf';
                $directory = StoragePathService::targetMemorandumFinalDirectory($memoId);
                $relativePath = $directory.'/'.$filename;

                $this->dispatchMemorandumNotificationRefresh($memo);

                dispatch(static function () use ($memoId, $relativePath, $filename, $userId): void {
                    $memoForPdf = Memo::query()->with([
                        'pembuat.jabatan',
                        'penandatangan.jabatan',
                        'penerima.jabatan',
                        'penerima.karyawan',
                        'approval.karyawan',
                        'approval.assignment.jabatan',
                        'tembusan.karyawan',
                        'tembusan.jabatan',
                        'disposisiDetail',
                    ])->find($memoId);

                    if (! $memoForPdf) {
                        return;
                    }

                    $pdfContent = Pdf::loadView('kotakproses.memorandum.pdf.cetak_memo', ['memo' => $memoForPdf])
                        ->setPaper('A4', 'portrait')
                        ->output();

                    if (Storage::disk('public')->put($relativePath, $pdfContent)) {
                        FileMemo::firstOrCreate(
                            ['memo_id' => $memoId, 'jenis_file' => 'final'],
                            [
                                'nama_file' => $filename,
                                'path_file' => $relativePath,
                                'mime_type' => 'application/pdf',
                                'ukuran_file' => strlen($pdfContent),
                                'created_by' => $userId,
                            ]
                        );
                    }
                })->afterResponse();
            });
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() === 403) {
                return $this->redirectPenandatanganWarning($exception->getMessage());
            }

            throw $exception;
        } catch (\RuntimeException $exception) {
            if (in_array($exception->getMessage(), [
                'Nomor memorandum tidak dapat diterbitkan karena Kode Jabatan Penandatangan belum tersedia. Silakan lengkapi master kode jabatan terlebih dahulu.',
                'Nomor memorandum tidak dapat diterbitkan karena terjadi bentrok nomor. Silakan coba beberapa saat lagi.',
            ], true)) {
                return $this->redirectPenandatanganWarning($exception->getMessage());
            }

            throw $exception;
        }

        try {
            app(ArsipSipadiService::class)->archiveMemorandum($memoId, $actorId);
        } catch (\Throwable $archiveException) {
            Log::error('Auto archive Memorandum final failed', [
                'memo_id' => $memoId,
                'actor_id' => $actorId,
                'error_message' => $archiveException->getMessage(),
                'trace' => $archiveException->getTraceAsString(),
            ]);
        }

        return redirect()
            ->route('memorandum.penandatangan')
            ->with('success', 'Memorandum berhasil ditandatangani dan nomor resmi diterbitkan.');
    }

    private function dispatchMemorandumNotificationRefresh(Memo $memo): void
    {
        $realtimeEnabled = (bool) config('sipadi.realtime_enabled', false);

        foreach ($this->memoNotificationAudienceIds($memo) as $targetUserId) {
            \App\View\Composers\NavbarNotificationComposer::flushCache((string) $targetUserId.'_0');
            if ($realtimeEnabled) {
                rescue(static fn () => event(new MemorandumNotificationUpdated($targetUserId)), report: false);
            }
        }
    }

    private function redirectPenandatanganWarning(?string $message = null)
    {
        return redirect()
            ->route('memorandum.penandatangan')
            ->with('warning', $message ?: 'Memorandum ini sudah tidak dapat diproses oleh Anda pada tahap saat ini.');
    }

    /**
     * @return list<int>
     */
    private function memoNotificationAudienceIds(Memo $memo): array
    {
        $pemeriksaIds = $this->memoPemeriksaAudienceIds($memo);

        return collect([
            (int) $memo->pembuat_id,
            ...$pemeriksaIds,
            (int) $memo->penandatangan_id,
        ])
            ->filter(static fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<int>
     */
    private function allowedMonitoringActorIdsForSecretary(Karyawan $user): array
    {
        $allowedIds = [(int) $user->id_karyawan];

        if ($user->isCurrentAssignmentSekretaris()) {
            $allowedIds = array_merge($allowedIds, $user->getAtasanIdsForSekretaris());
        }

        return array_values(array_unique(array_map('intval', $allowedIds)));
    }

    /**
     * @return list<int>
     */
    private function memoPemeriksaAudienceIds(Memo $memo): array
    {
        $approvals = $memo->relationLoaded('pemeriksaApprovals')
            ? $memo->pemeriksaApprovals
            : $memo->pemeriksaApprovals()->get();

        $pemeriksaIds = $approvals
            ->pluck('karyawan_id')
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($pemeriksaIds !== []) {
            return $pemeriksaIds;
        }

        return filled($memo->pemeriksa_id)
            ? [(int) $memo->pemeriksa_id]
            : [];
    }

    private function resolveMemoPenandatanganKodeJabatan(int $penandatanganId): ?string
    {
        if ($penandatanganId <= 0) {
            return null;
        }

        $penandatangan = Karyawan::with(['jabatan.kodeJabatan', 'level'])
            ->where('id_karyawan', $penandatanganId)
            ->first();

        if (! $penandatangan instanceof Karyawan) {
            return null;
        }

        if ((int) ($penandatangan->status_id ?? 0) !== 1 || $penandatangan->isSuperAdmin()) {
            return null;
        }

        $jabatan = $penandatangan->jabatan;
        $namaJabatan = trim((string) ($jabatan?->nama_jabatan ?? ''));

        if ($namaJabatan === '' || $namaJabatan === '-') {
            return null;
        }

        if (! $jabatan || (int) ($jabatan->status_id ?? 0) !== 1) {
            return null;
        }

        if (in_array(strtolower($namaJabatan), ['superadmin', 'super admin', 'non aktif'], true)) {
            return null;
        }

        $kodeJabatan = $jabatan->kodeJabatan
            ->first(static fn ($row) => (int) ($row->status_id ?? 0) === 1 && filled($row->kode_jabatan));

        $kode = trim((string) ($kodeJabatan->kode_jabatan ?? ''));

        return $kode !== '' ? $kode : null;
    }

    private function resolveMemoPenandatanganKodeJabatanForApproval(MemoApproval $approval): ?string
    {
        $actor = $approval->documentActor();
        $assignmentId = (int) ($actor?->assignment_id ?? 0);

        if ($assignmentId > 0) {
            $assignment = JabatanAssignment::query()
                ->with('jabatan.kodeJabatan')
                ->whereKey($assignmentId)
                ->first();

            $kodeJabatan = $assignment?->jabatan?->kodeJabatan
                ?->first(static fn ($row) => (int) ($row->status_id ?? 0) === 1 && filled($row->kode_jabatan));
            $kode = trim((string) ($kodeJabatan->kode_jabatan ?? ''));

            if ($kode !== '') {
                return $kode;
            }
        }

        return $this->resolveMemoPenandatanganKodeJabatan((int) $approval->karyawan_id);
    }

    private function allUserAssignmentIds(Karyawan $user): array
    {
        $ids = JabatanAssignment::query()
            ->where('karyawan_id', (int) $user->id_karyawan)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->all();

        if (filled($user->current_assignment_id)) {
            $ids[] = (int) $user->current_assignment_id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Cek apakah QueryException disebabkan oleh duplikasi nomor_memo (MySQL 1062 / SQLSTATE 23000).
     */
    public function isNomorMemoDuplicate(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;
        $message = $exception->getMessage();

        if ($driverCode === 1062) {
            return true;
        }

        if ($sqlState === '23000' && str_contains(strtolower($message), 'nomor_memo')) {
            return true;
        }

        return $sqlState === '23000' && str_contains(strtolower($message), 'unique');
    }
}
