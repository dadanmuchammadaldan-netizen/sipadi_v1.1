<?php

namespace App\Http\Controllers\Kotakproses;

use App\Events\MemorandumNotificationUpdated;
use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\DisposisiDetail;
use App\Models\DisposisiMemo;
use App\Models\DocumentActor;
use App\Models\FileMemo;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\MemoApproval;
use App\Models\MemoCatatan;
use App\Models\TembusanDisposisiMemo;
use App\Services\FinalDocumentCancellationService;
use App\Services\MemoHtmlSanitizer;
use App\Services\Memorandum\MemoPemeriksaChainService;
use App\Services\Memorandum\MemorandumEnterpriseProducer;
use App\Services\StoragePathService;
use App\Support\JabatanOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use ZipArchive;

class MemorandumController extends Controller
{
    private const EDITABLE_MEMO_STATUSES = [Memo::STATUS_DRAFT, Memo::STATUS_REVISI];

    private const MEMO_EDIT_LOCKED_WARNING = 'Memo sudah selesai dan tidak dapat diubah.';

    protected function documentLabel(): string
    {
        return 'Memorandum';
    }

    protected function statusRouteName(): string
    {
        return 'memorandum.status';
    }

    protected function showRouteName(): string
    {
        return 'memorandum.show';
    }

    protected function draftShowRouteName(): string
    {
        return 'kotakproses.memorandum.show';
    }

    protected function editIsiRouteName(): string
    {
        return 'kotakproses.memorandum.edit-isi';
    }

    protected function lampiranPreviewRouteName(): string
    {
        return 'kotakproses.memorandum.lampiran.preview';
    }

    public function draft()
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedActorIds = $this->allowedMonitoringActorIdsForSecretary($user);

        if (request()->ajax()) {
            return response()->json($this->buildDraftData(request(), $user, $allowedActorIds, true));
        }

        $draftData = $this->buildDraftData(request(), $user, $allowedActorIds, false);

        return view('kotakproses.memorandum.draft', [
            'initialRows' => $draftData['data'],
            'recordsTotal' => $draftData['recordsTotal'],
            'recordsFiltered' => $draftData['recordsFiltered'],
        ]);
    }

    private function buildDraftData(Request $request, Karyawan $user, array $allowedActorIds, bool $isAjax = false): array
    {
        $baseQuery = Memo::query()
            ->excludeNotaDinas()
            ->whereIn('status_memo', self::EDITABLE_MEMO_STATUSES)
            ->with(['documentActors'])
            ->when(! $user->isSuperAdmin(), function ($query) use ($allowedActorIds): void {
                $query->where(function ($q) use ($allowedActorIds) {
                    $q->whereIn('pembuat_id', $allowedActorIds)
                        ->orWhereIn('pemeriksa_id', $allowedActorIds)
                        ->orWhereIn('penandatangan_id', $allowedActorIds);
                });
            });

        $recordsTotal = (clone $baseQuery)->count();

        $query = clone $baseQuery;

        $searchValue = trim((string) $request->input('search.value', ''));
        if ($searchValue !== '') {
            $query->where(function ($q) use ($searchValue) {
                $q->where('perihal', 'like', "%{$searchValue}%")
                    ->orWhere('nomor_memo', 'like', "%{$searchValue}%");
            });
        }

        $recordsFiltered = $searchValue === '' ? $recordsTotal : (clone $query)->count();

        $orderColumnIndex = (int) $request->input('order.0.column', 0);
        $orderDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        match ($orderColumnIndex) {
            1 => $query->orderBy('nomor_memo', $orderDir)->orderBy('id_memo', $orderDir),
            2 => $query->orderBy('perihal', $orderDir)->orderBy('id_memo', $orderDir),
            3 => $query->orderBy('status_memo', $orderDir)->orderBy('id_memo', $orderDir),
            default => $query->orderBy('tanggal_memo', $orderDir)->orderBy('id_memo', $orderDir),
        };

        if ($isAjax) {
            $start = max(0, (int) $request->input('start', 0));
            $length = max(1, min(100, (int) $request->input('length', 10)));
            $data = $query->skip($start)->take($length)->get();
        } else {
            $data = $query->get();
        }

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data->map(function ($row) {
                $tanggal = \Carbon\Carbon::parse($row->tanggal_memo);
                $dateHtml = '<span class="memo-date-stack">'.e($tanggal->format('d-m-Y')).'</span>';

                $badge = match ($row->status_memo) {
                    'draft' => ['Draft', 'badge-secondary'],
                    'revisi', 'revisi_ttd' => ['Perlu Perbaikan', 'badge-danger'],
                    'menunggu_persetujuan' => ['Menunggu Persetujuan', 'badge-warning'],
                    'menunggu_ttd' => ['Menunggu TTD', 'badge-info'],
                    default => [$row->status_memo, 'badge-light'],
                };
                $statusHtml = '<span class="badge '.$badge[1].'">'.e($badge[0]).'</span>';

                $previewNomor = \App\Services\PreviewNomorMemo::makeForMemo($row);
                $nomorHtml = '<div class="text-muted small">'.$previewNomor.'</div>'
                    .'<div class="text-danger small">No. memo didapat setelah penandatangan menyetujui</div>';

                $actionHtml = '<div class="memo-action-stack">'
                    .'<a href="'.route('kotakproses.memorandum.show', $row->id_memo).'" class="btn btn-info btn-sm" title="Detail Memorandum">'
                    .'<i class="fas fa-file-alt"></i>'
                    .'</a></div>';

                return [
                    'tanggal_html' => $dateHtml,
                    'nomor_html' => $nomorHtml,
                    'perihal' => e($row->perihal),
                    'status_html' => $statusHtml,
                    'action_html' => $actionHtml,
                ];
            })->values()->all(),
        ];
    }

    public function cetakHistoryDisposisi(int $id)
    {
        $memo = Memo::with([
            'pembuat.jabatan',
            'pembuat.currentAssignment',
            'documentActors',
            'penerima.karyawan.jabatan',
            'penandatangan.karyawan.jabatan',
        ])->where('id_memo', $id)->firstOrFail();

        $this->authorizePrintDisposisiHistory($memo);

        // History disposisi boleh kosong; halaman cetak tetap harus terbuka
        // agar informasi memorandum tetap dapat dilihat tanpa error.
        $history = $this->prepareMemoDisposisiHistory($memo);

        $pdf = Pdf::loadView(
            'kotakproses.memorandum.pdf.history-disposisi',
            compact('memo', 'history')
        );

        $filename = "history_disposisi_{$memo->id_memo}.pdf";

        try {
            $this->persistHistoryDisposisiPdf($memo, $pdf->output());
        } catch (\Throwable $exception) {
            Log::error('Gagal menyimpan salinan PDF history disposisi memorandum dari kotak proses.', [
                'memo_id' => $memo->id_memo,
                'exception' => $exception,
            ]);
        }

        return $pdf->stream($filename);
    }

    private function persistHistoryDisposisiPdf(Memo $memo, string $pdfContent): void
    {
        $filename = "history_disposisi_{$memo->id_memo}.pdf";
        $directory = StoragePathService::targetMemorandumFinalDirectory((int) $memo->id_memo).'/disposisi';
        $relativePath = $directory.'/'.$filename;
        $stored = Storage::disk('public')->put($relativePath, $pdfContent);

        if (! $stored) {
            throw new \RuntimeException('Gagal menyimpan file history disposisi memorandum ke storage.');
        }

        $actorId = Auth::user()?->id_karyawan;

        FileMemo::updateOrCreate(
            [
                'memo_id' => $memo->id_memo,
                'jenis_file' => 'history_disposisi',
            ],
            [
                'nama_file' => $filename,
                'path_file' => $relativePath,
                'mime_type' => 'application/pdf',
                'ukuran_file' => strlen($pdfContent),
                'created_by' => $actorId ? (int) $actorId : null,
            ]
        );
    }

    public function show(HttpRequest $request, int $id): View|RedirectResponse
    {
        $context = (string) $request->route('memo_context', 'draft');
        $selectedDisposisiMemo = null;
        $selectedTembusanDisposisiRow = null;

        $relations = [
            'kodeNaskah',
            'kodeArsip',
            'pembuatAssignment.assignmentType',
            'pembuatAssignment.jabatan',
            'pemeriksaAssignment.assignmentType',
            'pemeriksaAssignment.jabatan',
            'penandatanganAssignment.assignmentType',
            'penandatanganAssignment.jabatan',
            'pembuat.jabatan',
            'pembuat.jabatanAssignments.assignmentType',
            'pembuat.jabatanAssignments.jabatan',
            'pembatalFinal.jabatan',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan.direktorat',
            'documentActors.assignment.karyawan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'documentRecipients.assignment.karyawan',
            'penerima.karyawan.jabatan',
            'penerima.karyawan.jabatanAssignments.assignmentType',
            'penerima.karyawan.jabatanAssignments.jabatan',
            'tembusanMemo.karyawan.jabatan',
            'tembusanMemo.karyawan.jabatanAssignments.assignmentType',
            'tembusanMemo.karyawan.jabatanAssignments.jabatan',
            'pemeriksa.karyawan.jabatan',
            'pemeriksaApprovals.karyawan.jabatan',
            'pemeriksaApprovals.karyawan.jabatanAssignments.assignmentType',
            'pemeriksaApprovals.karyawan.jabatanAssignments.jabatan',
            'pemeriksaApprovals.memo.documentActors',
            'penandatangan.karyawan.jabatan',
            'pemeriksaKaryawan.jabatan',
            'pemeriksaKaryawan.jabatanAssignments.assignmentType',
            'pemeriksaKaryawan.jabatanAssignments.jabatan',
            'penandatanganKaryawan.jabatan',
            'penandatanganKaryawan.jabatanAssignments.assignmentType',
            'penandatanganKaryawan.jabatanAssignments.jabatan',
            'approval.karyawan.jabatan',
            'catatan.karyawan.jabatan',
            'lampiran',
            'disposisiMemo.detail.perintah',
            'disposisiMemo.detail.dari.jabatan',
            'disposisiMemo.detail.dari.jabatanAssignments.assignmentType',
            'disposisiMemo.detail.dari.jabatanAssignments.jabatan',
            'disposisiMemo.detail.kepada.jabatan',
            'disposisiMemo.pembuat.jabatanAssignments.assignmentType',
            'disposisiMemo.pembuat.jabatanAssignments.jabatan',
            'disposisiMemo.detail.kepada.jabatanAssignments.assignmentType',
            'disposisiMemo.detail.kepada.jabatanAssignments.jabatan',
            'disposisiMemo.detail.disposisiMemo.tembusanDisposisiMemo.karyawan.jabatan',
            'disposisiMemo.detail.disposisiMemo.tembusanDisposisiMemo.assignment.assignmentType',
            'disposisiMemo.detail.disposisiMemo.tembusanDisposisiMemo.assignment.jabatan',
        ];

        $tembusanDisposisiReady = Schema::hasTable('tb_tembusan_disposisi_memo');

        if ($tembusanDisposisiReady) {
            $relations[] = 'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatanAssignments.assignmentType';
            $relations[] = 'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatanAssignments.jabatan';
            $relations[] = 'disposisiMemo.tembusanDisposisiMemo.assignment.assignmentType';
            $relations[] = 'disposisiMemo.tembusanDisposisiMemo.assignment.jabatan';
        }

        $memo = Memo::with($relations)
            ->where('id_memo', $id)
            ->firstOrFail();

        $memoTembusanRecipients = $memo->documentRecipients()
            ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_TEMBUSAN)
            ->with([
                'assignment.assignmentType',
                'assignment.jabatan',
                'assignment.karyawan',
            ])
            ->orderBy('sequence')
            ->get();

        if ($context === 'disposisi_keluar') {
            $selectedDisposisiMemo = $this->resolveSelectedDisposisiMemo($request, $memo);
        }

        app(MemoPemeriksaChainService::class)->selfHealPenandatanganApproval($memo);

        if (! $this->canViewMemo($memo, $context)) {
            return $this->redirectBackWithWarning(
                $this->memoContextFallbackRoute($context),
                'Anda tidak memiliki akses ke '.strtolower($this->documentLabel()).' ini.'
            );
        }

        $user = Auth::user();

        if ($context === 'tembusan_disposisi') {
            $selectedTembusanDisposisiRow = $this->resolveSelectedTembusanDisposisiRow(
                $request,
                $memo,
                $user
            );

            if ($selectedTembusanDisposisiRow === null) {
                return $this->redirectBackWithWarning(
                    $this->memoContextFallbackRoute('tembusan_disposisi'),
                    'Header disposisi yang dipilih tidak ditemukan atau tidak dapat diakses.'
                );
            }

            $selectedDisposisiMemo = $selectedTembusanDisposisiRow->disposisiMemo;
        }

        $isActualDirectRecipient = $memo->penerima()
            ->where('tipe', 'kepada')
            ->where('karyawan_id', $user->id_karyawan)
            ->exists();

        $isSekretarisPendampingView = $context === 'masuk'
            && $user->isCurrentAssignmentSekretaris()
            && ! $isActualDirectRecipient
            && $memo->canBeViewedAsMasukBy($user);

        if ($context === 'masuk' && ! $isSekretarisPendampingView && ! $user->isCurrentAssignmentSekretaris() && Schema::hasColumn('tb_memo_penerima', 'dilihat_penerima_at')) {
            // Jika user adalah penerima langsung (meskipun memiliki peran admin), perbarui status baca miliknya
            if (! $user->hasAdminPrivileges() || $isActualDirectRecipient) {
                $memo->penerima()
                    ->where('karyawan_id', $user->id_karyawan)
                    ->where('tipe', 'kepada')
                    ->whereNull('dilihat_penerima_at')
                    ->update(['dilihat_penerima_at' => now()]);
            }
        }

        $isActualTembusanRecipient = $memo->tembusanMemo->contains(fn ($tembusan): bool => (int) $tembusan->id_karyawan === (int) $user->id_karyawan);

        $isSekretarisMonitoringTembusanAtasan = $context === 'tembusan'
            && $user->isCurrentAssignmentSekretaris()
            && ! $isActualTembusanRecipient
            && $memo->canBeViewedAsTembusanBy($user);

        if ($context === 'tembusan' && Schema::hasColumn('tb_tembusan_memo', 'dilihat_tembusan_at')) {
            // Update baca untuk row tembusan milik user login sendiri (termasuk jika user memiliki peran admin)
            if (! $isSekretarisMonitoringTembusanAtasan && (! $user->hasAdminPrivileges() || $isActualTembusanRecipient)) {
                $memo->tembusanMemo()
                    ->where('id_karyawan', $user->id_karyawan)
                    ->whereNull('dilihat_tembusan_at')
                    ->update(['dilihat_tembusan_at' => now()]);
            }
        } elseif (! $user->hasAdminPrivileges() && $context === 'tembusan_disposisi' && Schema::hasTable('tb_tembusan_disposisi_memo')) {
            $tembusanDisposisiRowId = (int) $request->query('tembusan_disposisi_row', 0);

            if (
                $tembusanDisposisiRowId > 0
                && $selectedTembusanDisposisiRow !== null
                && (int) $selectedTembusanDisposisiRow->id_tembusan_disposisi_memo === $tembusanDisposisiRowId
                && (int) $selectedTembusanDisposisiRow->id_karyawan === (int) $user->id_karyawan
            ) {
                $memo->tembusanDisposisiMemo()
                    ->where('id_tembusan_disposisi_memo', $tembusanDisposisiRowId)
                    ->where('id_karyawan', $user->id_karyawan)
                    ->whereNull('dilihat_tembusan_at')
                    ->update(['dilihat_tembusan_at' => now()]);
            }
        } elseif (! $user->hasAdminPrivileges() && in_array($context, ['tembusan', 'tembusan_disposisi'], true)) {
            $memo->tembusanMemo()
                ->where('id_karyawan', $user->id_karyawan)
                ->update(['updated_at' => now()]);
        }

        $canEditMemo = ! in_array($context, ['tembusan_disposisi'], true)
            && $this->canEditMemoMetadata($memo);

        if ($canEditMemo) {
            $karyawanList = Karyawan::with(['jabatan.kodeJabatan', 'jabatan.direktorat', 'direktorat', 'level'])
                ->aktifDenganJabatan()
                ->get()
                ->filter(fn (Karyawan $row): bool => $this->isEligibleMemoPemeriksa($row))
                ->sortBy(function (Karyawan $row): array {
                    $namaJabatan = trim((string) ($row->jabatan?->nama_jabatan ?? ''));
                    $namaKaryawan = trim((string) ($row->nama_karyawan ?? ''));

                    return JabatanOrder::sortKey($namaJabatan, $namaKaryawan);
                })
                ->values();

            $assignmentCandidateList = Cache::remember('memo_assignment_candidates_v1', 60, function () {
                return JabatanAssignment::query()
                    ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.direktorat', 'karyawan.level'])
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->whereHas('karyawan', function ($query): void {
                        $query->where('status_id', 1);
                    })
                    ->get()
                    ->filter(fn (JabatanAssignment $row): bool => $this->isEligibleMemoAssignment($row))
                    ->sortBy(function (JabatanAssignment $row): array {
                        $namaJabatan = trim((string) ($row->jabatan?->nama_jabatan ?? ''));
                        $namaKaryawan = trim((string) ($row->karyawan?->nama_karyawan ?? ''));

                        return JabatanOrder::sortKey($namaJabatan, $namaKaryawan);
                    })
                    ->values();
            });

            $pemeriksaCandidateList = $assignmentCandidateList;
            $pemeriksaList = $pemeriksaCandidateList;
            $penandatanganList = $assignmentCandidateList
                ->filter(fn (JabatanAssignment $row): bool => $this->isEligibleMemoPenandatanganAssignment($row))
                ->values();
        } else {
            $karyawanList = collect();
            $assignmentCandidateList = collect();
            $pemeriksaCandidateList = collect();
            $pemeriksaList = collect();
            $penandatanganList = collect();
        }

        $perintahList = collect();
        $disposisiKepadaList = collect();

        $pageContext = $this->resolveShowPageContext($context);
        $selectedDisposisiHistory = $memo->status_memo === Memo::STATUS_SELESAI
            ? $this->prepareMemoDisposisiHistory($memo)
            : collect();
        $selectedDisposisiHistoryPrintUrl = route(
            $memo->isNotaDinas() ? 'kotakproses.notadinas.history.cetak' : 'kotakproses.memorandum.history.cetak',
            $memo->id_memo
        );

        return view(
            'kotakproses.memorandum.show',
            compact(
                'memo',
                'pemeriksaList',
                'pemeriksaCandidateList',
                'penandatanganList',
                'assignmentCandidateList',
                'karyawanList',
                'perintahList',
                'disposisiKepadaList',
                'pageContext',
                'tembusanDisposisiReady',
                'isSekretarisPendampingView',
                'selectedDisposisiHistory',
                'selectedDisposisiHistoryPrintUrl',
                'selectedDisposisiMemo',
                'selectedTembusanDisposisiRow',
                'memoTembusanRecipients',
                'context',
                'canEditMemo'
            )
        );
    }

    public function editIsi(int $id)
    {
        $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
        $memo = Memo::where('id_memo', $id)
            ->whereIn('pembuat_id', $allowedCreatorIds)
            ->firstOrFail();

        if (! $this->canEditMemoMetadata($memo)) {
            return redirect()
                ->route($this->draftShowRouteName(), $id)
                ->with('warning', self::MEMO_EDIT_LOCKED_WARNING);
        }

        return view('kotakproses.memorandum.edit-isi', compact('memo'));
    }

    public function updateIsi(Request $request, int $id)
    {
        $request->validate([
            'isi_memo' => 'required|string',
        ]);

        try {
            return DB::transaction(function () use ($request, $id) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $memo = Memo::where('id_memo', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->abortIfMemoMetadataLocked($memo);

                $oldIsiMemo = (string) ($memo->isi_memo ?? '');
                $newIsiMemoSanitized = \App\Services\DokumenNaskah\NaskahHtmlSanitizer::clean((string) $request->input('isi_memo', ''));

                if ($newIsiMemoSanitized === '') {
                    return redirect()
                        ->route($this->editIsiRouteName(), $id)
                        ->withInput()
                        ->with('error', 'Isi '.strtolower($this->documentLabel()).' tidak boleh kosong.');
                }

                $changed = ! hash_equals(hash('sha256', $oldIsiMemo), hash('sha256', $newIsiMemoSanitized));

                Log::info('Memo isi update audit', [
                    'memo_id' => (int) $memo->id_memo,
                    'user_id' => (int) (Auth::user()->id_karyawan ?? 0),
                    'old_hash' => hash('sha256', $oldIsiMemo),
                    'new_hash_sanitized' => hash('sha256', $newIsiMemoSanitized),
                    'changed' => $changed,
                ]);

                $memo->persistBackdatedAttributes([
                    'isi_memo' => $newIsiMemoSanitized,
                ]);

                $memo->refresh();

                if (! hash_equals(hash('sha256', (string) ($memo->isi_memo ?? '')), hash('sha256', $newIsiMemoSanitized))) {
                    Log::warning('Memo isi update failed verification', [
                        'memo_id' => (int) $memo->id_memo,
                        'user_id' => (int) (Auth::user()->id_karyawan ?? 0),
                        'expected_hash' => hash('sha256', $newIsiMemoSanitized),
                        'stored_hash' => hash('sha256', (string) ($memo->isi_memo ?? '')),
                    ]);

                    return redirect()
                        ->route($this->editIsiRouteName(), $id)
                        ->withInput()
                        ->with('error', 'Isi '.strtolower($this->documentLabel()).' gagal diperbarui. Silakan coba lagi.');
                }

                return redirect()
                    ->route($this->draftShowRouteName(), $id)
                    ->with('success', 'Isi '.strtolower($this->documentLabel()).' berhasil diperbarui.');
            });
        } catch (\RuntimeException $exception) {
            return redirect()
                ->route($this->draftShowRouteName(), $id)
                ->with('warning', $exception->getMessage());
        }
    }

    public function storeCatatan(Request $request, int $id)
    {
        $memo = Memo::where('id_memo', $id)->firstOrFail();
        $memoContext = $this->normalizeMemoContext((string) $request->input('memo_context', 'draft'));

        $validator = Validator::make($request->all(), [
            'catatan' => ['required', 'string', 'max:1000'],
            'jenis' => ['required', 'string', 'in:umum,urgent,rahasia,balasan_revisi,balasan_penerima'],
            'memo_context' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return redirect()
                ->to($this->memoDetailUrlForContext($memo, $memoContext))
                ->withErrors($validator)
                ->withInput()
                ->with('active_tab', 'tab-catatan');
        }

        $user = Auth::user();
        $userId = $user->id_karyawan;
        $jenisCatatan = (string) $request->input('jenis', 'umum');
        $isBalasanRevisi = $jenisCatatan === 'balasan_revisi';
        $isBalasanPenerima = $jenisCatatan === 'balasan_penerima';

        Log::info('AUDIT_MEMO_CATATAN_SUBMIT', [
            'jenis' => $request->input('jenis'),
            'memo_context' => $request->input('memo_context'),
            'user_id' => (int) ($user->id_karyawan ?? $user->getAuthIdentifier() ?? 0),
            'memo_id' => $memo->id_memo ?? $id,
            'status_memo' => $memo->status_memo ?? null,
            'is_pembuat' => null,
            'is_approver' => null,
            'is_penerima_utama' => null,
        ]);

        if ($memo->status_memo === Memo::STATUS_SELESAI && ! $isBalasanPenerima) {
            abort(403, 'Memo sudah final/TTD. Catatan tidak dapat ditambahkan lagi.');
        }

        if (! $isBalasanPenerima && ! in_array($memo->status_memo, [
            Memo::STATUS_DRAFT,
            Memo::STATUS_MENUNGGU_PERSETUJUAN,
            Memo::STATUS_REVISI,
            Memo::STATUS_MENUNGGU_TTD,
        ], true)) {
            abort(403, 'Catatan hanya dapat ditambahkan saat memo masih dalam proses.');
        }

        $isPembuat = (int) $memo->pembuat_id === (int) $userId;
        $isApprover = MemoApproval::where('memo_id', $memo->id_memo)
            ->whereIn('role', ['pemeriksa', 'penandatangan'])
            ->where('karyawan_id', $userId)
            ->exists();

        if ($isBalasanRevisi) {
            abort_unless(
                $isPembuat && in_array((string) $memo->status_memo, [Memo::STATUS_DRAFT, Memo::STATUS_REVISI], true),
                403,
                'Anda tidak memiliki akses untuk membalas catatan revisi pada memo ini.'
            );
        } elseif ($isBalasanPenerima) {
            $isPenerimaUtama = $memo->penerima()
                ->where('tipe', 'kepada')
                ->where('karyawan_id', $userId)
                ->exists();

            Log::info('AUDIT_MEMO_CATATAN_SUBMIT_AUTH', [
                'jenis' => $request->input('jenis'),
                'memo_context' => $request->input('memo_context'),
                'user_id' => (int) ($user->id_karyawan ?? $user->getAuthIdentifier() ?? 0),
                'memo_id' => $memo->id_memo ?? $id,
                'status_memo' => $memo->status_memo ?? null,
                'is_pembuat' => $isPembuat,
                'is_approver' => $isApprover,
                'is_penerima_utama' => $isPenerimaUtama,
            ]);

            abort_unless(
                $isPenerimaUtama && ! $isPembuat && ! $isApprover,
                403,
                'Hanya penerima utama memorandum yang dapat membalas catatan penerima.'
            );
        } elseif (! $isApprover || $isPembuat) {
            abort(403, 'Hanya pemeriksa atau penandatangan yang dapat menambahkan catatan untuk penerima.');
        }

        MemoCatatan::create([
            'memo_id' => $memo->id_memo,
            'karyawan_id' => $userId,
            'catatan' => MemoHtmlSanitizer::cleanPlainText((string) $request->catatan),
            'jenis' => $jenisCatatan,
            'visibility' => $isBalasanRevisi ? 'approval' : 'penerima',
        ]);

        if ($isBalasanPenerima) {
            return redirect()
                ->to($this->memoDetailUrlForContext($memo, $memoContext))
                ->with('success', 'Balasan berhasil disimpan.')
                ->with('active_tab', 'tab-catatan');
        }

        return redirect()
            ->to($this->memoDetailUrlForContext($memo, $memoContext))
            ->with('success', 'Catatan berhasil disimpan.')
            ->with('active_tab', 'tab-catatan');
    }

    public function cetakPdf(int $id)
    {
        $memo = Memo::with([
            'pembuat.jabatan',
            'pembatalFinal.jabatan',
            'pemeriksaKaryawan.jabatan',
            'penerima.karyawan.jabatan',
            'tembusanMemo.karyawan.jabatan',
            'approval',
            'documentActors.assignment.assignmentType',
            'documentActors.assignment.jabatan',
            'documentActors.assignment.karyawan',
            'documentRecipients.assignment.assignmentType',
            'documentRecipients.assignment.jabatan',
            'documentRecipients.assignment.karyawan',
            'penandatangan.karyawan.jabatan',
            'penandatanganKaryawan.jabatan',
            'penandatanganAssignment.assignmentType',
            'penandatanganAssignment.jabatan',
            'pembuatAssignment.assignmentType',
            'pembuatAssignment.jabatan',
            'pembatalFinal.jabatan',
            'lampiran',
            'disposisiDetail.perintah',
        ])->findOrFail($id);

        abort_unless(
            $memo->canBePrintedBy(Auth::user()),
            403,
            'Anda tidak memiliki akses untuk melihat memo ini.'
        );

        $ndId = \App\Models\NotaDinas\NotaDinas::resolveKodeNaskahId();
        $isNotaDinas = $ndId !== null && (int) ($memo->kodenaskah_id ?? 0) === (int) $ndId;

        $pdf = Pdf::loadView(
            $isNotaDinas ? 'nota_dinas.pdf.cetak_nota_dinas' : 'kotakproses.memorandum.pdf.cetak_memo',
            compact('memo')
        )->setPaper('A4', 'portrait');

        $prefix = $isNotaDinas ? 'nota-dinas' : 'memo';
        $filename = in_array((string) $memo->status_memo, [Memo::STATUS_SELESAI, Memo::STATUS_FINAL_DIBATALKAN], true) && $memo->nomor_memo
            ? $prefix.'-'.str_replace('/', '-', $memo->nomor_memo).'.pdf'
            : $prefix.'-preview.pdf';

        return $pdf->stream($filename);
    }

    public function updatePemeriksa(Request $request, int $id)
    {
        $request->validate([
            'pemeriksa_assignment_ids' => ['nullable', 'array', 'min:1'],
            'pemeriksa_assignment_ids.*' => [
                'integer',
                Rule::exists('tb_jabatan_assignment', 'id')->where('status', JabatanAssignment::STATUS_AKTIF),
            ],
            'pemeriksa_assignment_ids_ordered' => ['nullable', 'array'],
            'pemeriksa_assignment_ids_ordered.*' => [
                'integer',
                Rule::exists('tb_jabatan_assignment', 'id')->where('status', JabatanAssignment::STATUS_AKTIF),
            ],
        ]);

        try {
            DB::transaction(function () use ($request, $id) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $memo = Memo::where('id_memo', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->abortIfMemoMetadataLocked($memo);

                $chainService = app(MemoPemeriksaChainService::class);
                $pemeriksaAssignmentIds = $chainService->collectOrderedPemeriksaAssignmentIds(
                    $memo,
                    $request->input(
                        'pemeriksa_assignment_ids_ordered',
                        $request->input('pemeriksa_assignment_ids', [])
                    )
                );

                $chainService->syncChainFromAssignments($memo, $pemeriksaAssignmentIds, true);

                if (! in_array((string) $memo->status_memo, [Memo::STATUS_DRAFT, Memo::STATUS_REVISI], true)) {
                    $memo->persistBackdatedAttributes([
                        'status_memo' => Memo::STATUS_MENUNGGU_PERSETUJUAN,
                    ]);
                }
            });
        } catch (\RuntimeException $exception) {
            return back()->with('warning', $exception->getMessage());
        } catch (\InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Pemeriksa berhasil diperbarui.');
    }

    public function updatePemeriksaUrutan(Request $request, int $id): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'pemeriksa_order_assignment_ids' => ['required', 'array', 'min:1'],
            'pemeriksa_order_assignment_ids.*' => ['integer'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Urutan pemeriksa gagal diperbarui.');
        }

        $requestedAssignmentIds = collect($validator->validated()['pemeriksa_order_assignment_ids'] ?? [])
            ->map(static fn ($assignmentId): int => (int) $assignmentId)
            ->filter(static fn (int $assignmentId): bool => $assignmentId > 0)
            ->values();

        if ($requestedAssignmentIds->isEmpty() || $requestedAssignmentIds->unique()->count() !== $requestedAssignmentIds->count()) {
            return back()
                ->withErrors(['pemeriksa_order_assignment_ids' => 'Urutan pemeriksa tidak valid.'])
                ->withInput()
                ->with('error', 'Urutan pemeriksa gagal diperbarui.');
        }

        try {
            $changed = DB::transaction(function () use ($id, $requestedAssignmentIds): bool {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $memo = Memo::where('id_memo', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array((string) $memo->status_memo, [
                    Memo::STATUS_DRAFT,
                    Memo::STATUS_REVISI,
                    Memo::STATUS_MENUNGGU_PERSETUJUAN,
                    Memo::STATUS_MENUNGGU_TTD,
                    'dikirim',
                ], true)) {
                    throw new \RuntimeException('Urutan pemeriksa tidak dapat diubah setelah dokumen selesai atau dibatalkan.');
                }

                $chainService = app(MemoPemeriksaChainService::class);

                $currentRows = MemoApproval::query()
                    ->where('memo_id', $memo->id_memo)
                    ->where('role', MemoApproval::ROLE_PEMERIKSA)
                    ->lockForUpdate()
                    ->orderBy('urutan')
                    ->get(['id', 'karyawan_id', 'urutan', 'status']);

                if ($currentRows->isEmpty()) {
                    throw new \InvalidArgumentException('Data pemeriksa belum tersedia di database.');
                }

                $assignmentMap = JabatanAssignment::query()
                    ->whereIn('id', $requestedAssignmentIds->all())
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->get(['id', 'karyawan_id'])
                    ->keyBy('id');

                if ($assignmentMap->count() !== $requestedAssignmentIds->count()) {
                    throw new \InvalidArgumentException('Urutan pemeriksa hanya dapat memakai assignment jabatan aktif.');
                }

                $currentActorsBySequence = $memo->documentActors()
                    ->where('actor_role', DocumentActor::ROLE_REVIEWER)
                    ->get(['assignment_id', 'actor_sequence'])
                    ->keyBy('actor_sequence');

                $currentRowsByAssignmentId = $currentRows->mapWithKeys(
                    static function (MemoApproval $row) use ($currentActorsBySequence): array {
                        $assignmentId = (int) ($currentActorsBySequence->get((int) $row->urutan)?->assignment_id ?? 0);

                        return $assignmentId > 0 ? [$assignmentId => $row] : [];
                    }
                );

                if ($currentRowsByAssignmentId->count() !== $currentRows->count()) {
                    // Older memos may not have document actors yet. Keep their
                    // legacy order usable when each employee has one current assignment.
                    if ($currentActorsBySequence->isNotEmpty()) {
                        throw new \InvalidArgumentException('Assignment pemeriksa belum tersimpan lengkap pada memorandum ini.');
                    }

                    $legacyAssignmentIds = app(MemoPemeriksaChainService::class)
                        ->collectOrderedPemeriksaAssignmentIds($memo);

                    if (
                        count($legacyAssignmentIds) !== $currentRows->count()
                        || count(array_unique($legacyAssignmentIds)) !== $currentRows->count()
                    ) {
                        throw new \InvalidArgumentException('Assignment pemeriksa belum tersimpan lengkap pada memorandum ini.');
                    }

                    $currentRowsByAssignmentId = $currentRows->values()->mapWithKeys(
                        static fn (MemoApproval $row, int $index): array => [
                            (int) $legacyAssignmentIds[$index] => $row,
                        ]
                    );
                }

                $currentAssignmentIds = $currentRowsByAssignmentId->keys()
                    ->map(static fn ($assignmentId): int => (int) $assignmentId)
                    ->sort()
                    ->values()
                    ->all();
                $requestedAssignmentIdSet = $requestedAssignmentIds
                    ->sort()
                    ->values()
                    ->all();

                if ($currentAssignmentIds !== $requestedAssignmentIdSet) {
                    throw new \InvalidArgumentException('Daftar pemeriksa tidak boleh diubah dari modal urutan.');
                }

                $currentOrder = $currentRowsByAssignmentId
                    ->sortBy(static fn (MemoApproval $row): int => (int) $row->urutan)
                    ->keys()
                    ->map(static fn ($assignmentId): int => (int) $assignmentId)
                    ->values()
                    ->all();
                $newOrder = $requestedAssignmentIds->values()->all();
                $orderChanged = $currentOrder !== $newOrder;

                if ($orderChanged) {
                    // Pindahkan penandatangan ke sequence tinggi agar tidak tabrakan
                    MemoApproval::query()
                        ->where('memo_id', $memo->id_memo)
                        ->where('role', MemoApproval::ROLE_PENANDATANGAN)
                        ->update(['urutan' => 9999]);

                    $temporaryOffset = ((int) MemoApproval::query()
                        ->where('memo_id', $memo->id_memo)
                        ->where('role', MemoApproval::ROLE_PEMERIKSA)
                        ->max('urutan')) + 10;

                    foreach ($newOrder as $index => $assignmentId) {
                        $row = $currentRowsByAssignmentId->get($assignmentId);

                        DB::table('tb_memo_approval')
                            ->where('id', $row->id)
                            ->update(['urutan' => $temporaryOffset + $index]);
                    }

                    foreach ($newOrder as $index => $assignmentId) {
                        $row = $currentRowsByAssignmentId->get($assignmentId);

                        DB::table('tb_memo_approval')
                            ->where('id', $row->id)
                            ->update(['urutan' => $index + 1]);
                    }

                    // Kembalikan penandatangan ke urutan setelah seluruh pemeriksa
                    MemoApproval::query()
                        ->where('memo_id', $memo->id_memo)
                        ->where('role', MemoApproval::ROLE_PENANDATANGAN)
                        ->update([
                            'urutan' => count($newOrder) + 1,
                            'status' => MemoApproval::STATUS_PENDING,
                            'catatan' => null,
                            'tanggal' => null,
                        ]);
                }

                $statusChanged = false;

                if (in_array((string) $memo->status_memo, [
                    Memo::STATUS_DRAFT,
                    Memo::STATUS_REVISI,
                    Memo::STATUS_MENUNGGU_PERSETUJUAN,
                    Memo::STATUS_MENUNGGU_TTD,
                ], true)) {
                    foreach ($newOrder as $index => $assignmentId) {
                        $row = $currentRowsByAssignmentId->get($assignmentId);
                        $targetStatus = $index === 0
                            ? MemoApproval::STATUS_PENDING
                            : MemoApproval::STATUS_MENUNGGU_GILIRAN;

                        DB::table('tb_memo_approval')
                            ->where('id', $row->id)
                            ->update([
                                'status' => $targetStatus,
                                'catatan' => null,
                                'tanggal' => null,
                            ]);

                        $statusChanged = true;
                    }

                    // Jika memo berada di status menunggu_ttd, tarik kembali ke menunggu_persetujuan
                    if (! in_array((string) $memo->status_memo, [Memo::STATUS_DRAFT, Memo::STATUS_REVISI], true)) {
                        $memo->persistBackdatedAttributes([
                            'status_memo' => Memo::STATUS_MENUNGGU_PERSETUJUAN,
                        ]);
                    }
                }

                app(MemoPemeriksaChainService::class)->syncEnterpriseActors(
                    $memo,
                    $requestedAssignmentIds->all()
                );

                return $orderChanged || $statusChanged;
            });
        } catch (\InvalidArgumentException|\RuntimeException $exception) {
            return back()
                ->withInput()
                ->with('warning', $exception->getMessage());
        } catch (\Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with('error', 'Urutan pemeriksa gagal diperbarui.');
        }

        if (! $changed) {
            return back()->with('info', 'Tidak ada perubahan urutan pemeriksa.');
        }

        return back()->with('success', 'Urutan pemeriksa berhasil diperbarui.');
    }

    public function updatePenandatangan(Request $request, int $id)
    {
        $request->validate([
            'penandatangan_assignment_id' => [
                'required',
                'integer',
                Rule::exists('tb_jabatan_assignment', 'id')->where('status', JabatanAssignment::STATUS_AKTIF),
            ],
        ]);

        try {
            $penandatanganAssignmentId = (int) $request->penandatangan_assignment_id;
            $penandatanganAssignment = $this->activeMemoAssignmentById($penandatanganAssignmentId);
            $kodeJabatanPenandatangan = $this->resolveMemoPenandatanganKodeJabatanByAssignment($penandatanganAssignmentId);

            if ($kodeJabatanPenandatangan === null) {
                return back()->with('warning', 'Kode jabatan belum tersedia untuk penandatangan yang dipilih.');
            }

            DB::transaction(function () use ($id, $penandatanganAssignmentId, $penandatanganAssignment) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $memo = Memo::where('id_memo', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->abortIfMemoMetadataLocked($memo);

                $memo->persistBackdatedAttributes([
                    'penandatangan_id' => (int) $penandatanganAssignment->karyawan_id,
                ]);

                app(MemoPemeriksaChainService::class)->syncEnterpriseActors(
                    $memo,
                    null,
                    $penandatanganAssignmentId
                );
            });
        } catch (\RuntimeException $exception) {
            return back()->with('warning', $exception->getMessage());
        }

        return back()->with('success', 'Penandatangan berhasil diperbarui.');
    }

    public function updateSifat(Request $request, int $id)
    {
        $request->validate([
            'sifat_memo' => 'required|in:umum,rahasia',
        ]);

        try {
            DB::transaction(function () use ($request, $id) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $memo = Memo::where('id_memo', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->abortIfMemoMetadataLocked($memo);

                $memo->persistBackdatedAttributes([
                    'sifat_memo' => $request->sifat_memo,
                ]);
            });
        } catch (\RuntimeException $exception) {
            return back()->with('warning', $exception->getMessage());
        }

        return back()->with('success', 'Sifat memo berhasil diperbarui.');
    }

    public function updatePerihal(Request $request, int $id)
    {
        $request->validate([
            'perihal' => 'required|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($request, $id) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $memo = Memo::where('id_memo', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->abortIfMemoMetadataLocked($memo);

                $memo->persistBackdatedAttributes([
                    'perihal' => $request->perihal,
                ]);
            });
        } catch (\RuntimeException $exception) {
            return back()->with('warning', $exception->getMessage());
        }

        return back()->with('success', 'Perihal berhasil diperbarui.');
    }

    public function storeLampiran(Request $request, int $id)
    {
        $request->validate([
            'lampiran' => ['nullable', 'string', 'max:255'],
            'lampiran_file' => ['nullable', 'array'],
            'lampiran_file.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,csv,txt,zip', 'max:30720'],
        ], [
            'lampiran_file.*.mimes' => 'Format file lampiran harus PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG, CSV, TXT, atau ZIP.',
            'lampiran_file.*.max' => 'Ukuran setiap lampiran maksimal 30MB.',
        ]);

        try {
            DB::transaction(function () use ($request, $id) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $memo = Memo::where('id_memo', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->abortIfMemoMetadataLocked($memo);

                $memo->persistBackdatedAttributes([
                    'lampiran' => $request->input('lampiran'),
                ]);

                $targetDir = StoragePathService::targetMemorandumAttachmentDirectory($memo->id_memo);
                $allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'csv', 'txt', 'zip'];
                $forbiddenExtensions = ['php', 'phtml', 'phar', 'html', 'htm', 'svg', 'js', 'exe', 'bat', 'cmd', 'sh'];

                foreach ($request->file('lampiran_file', []) as $file) {
                    if (! $file || ! $file->isValid()) {
                        continue;
                    }

                    $extension = strtolower((string) $file->getClientOriginalExtension());
                    if (! in_array($extension, $allowedExtensions, true) || in_array($extension, $forbiddenExtensions, true)) {
                        throw new \RuntimeException('Format file lampiran tidak diizinkan: '.$extension);
                    }

                    // Simpan dengan nama file acak (UUID) untuk mencegah saling menimpa
                    $randomFilename = Str::uuid()->toString().'.'.$extension;

                    // File baru disimpan di disk privat 'local'
                    $storedPath = $file->storeAs(
                        $targetDir,
                        $randomFilename,
                        'local'
                    );

                    // Nama asli file hanya di kolom nama_file untuk tampilan dan unduhan
                    $memo->lampiran()->create([
                        'nama_file' => $file->getClientOriginalName(),
                        'path_file' => $storedPath,
                        'tipe_file' => $extension,
                        'ukuran_file' => (int) $file->getSize(),
                        'uploaded_by' => Auth::user()->id_karyawan,
                    ]);
                }
            });
        } catch (\RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return back()->with('warning', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Lampiran berhasil diperbarui.',
            ]);
        }

        return back()->with('success', 'Lampiran berhasil diperbarui.');
    }

    public function destroyLampiran(int $id, int $lampiranId)
    {
        try {
            DB::transaction(function () use ($id, $lampiranId) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $memo = Memo::where('id_memo', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->abortIfMemoMetadataLocked($memo);

                $lampiran = $memo->lampiran()
                    ->where('id', $lampiranId)
                    ->firstOrFail();

                $lampiran->deleteStoredFile();

                $lampiran->delete();
            });
        } catch (\RuntimeException $exception) {
            return back()->with('warning', $exception->getMessage());
        }

        return back()->with('success', 'Lampiran berhasil dihapus.');
    }

    public function previewLampiran(Request $request, int $id, int $lampiranId)
    {
        $memo = Memo::with('penerima')
            ->where('id_memo', $id)
            ->firstOrFail();

        $context = (string) $request->query('memo_context', 'default');
        $allowedContexts = [
            'draft',
            'status',
            'masuk',
            'keluar',
            'tembusan',
            'disposisi_masuk',
            'disposisi_keluar',
            'tembusan_disposisi',
            'persetujuan',
            'finalisasi',
            'default',
        ];
        if (! in_array($context, $allowedContexts, true)) {
            $context = 'default';
        }

        $canView = $this->canViewMemo($memo, $context)
            || $memo->canBeViewedBy(Auth::user());

        abort_unless($canView, 403);

        $lampiran = $memo->lampiran()
            ->where('id', $lampiranId)
            ->firstOrFail();

        $filename = trim((string) ($lampiran->nama_file ?: basename((string) $lampiran->path_file)));
        if ($filename === '') {
            $filename = 'lampiran-memo';
        }

        $absolutePath = StoragePathService::resolveExistingAbsolutePath($lampiran->path_file);
        $fileExists = $absolutePath !== null && is_file($absolutePath);

        if (! $fileExists) {
            if ($request->boolean('download')) {
                return redirect()
                    ->back(fallback: route($this->draftShowRouteName(), $id))
                    ->with('warning', 'File fisik asli dokumen lampiran ini berada di repositori server produksi.');
            }

            $fileSizeFormatted = $lampiran->ukuran_file && $lampiran->ukuran_file > 0
                ? number_format($lampiran->ukuran_file / 1024, 1).' KB'
                : '-';

            return view('surat.masuk.preview-lampiran', [
                'suratId' => $id,
                'filename' => $filename,
                'downloadUrl' => route($this->lampiranPreviewRouteName(), [$id, $lampiranId]).'?download=1',
                'fileBytesUrl' => route($this->lampiranPreviewRouteName(), [$id, $lampiranId]),
                'isPdf' => str_ends_with(strtolower($filename), '.pdf'),
                'isImage' => in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                'backUrl' => route($this->draftShowRouteName(), $id),
                'fileExists' => false,
                'relativePath' => $lampiran->path_file,
                'fileSizeFormatted' => $fileSizeFormatted,
            ]);
        }

        if ($request->boolean('download')) {
            return response()->download($absolutePath, $filename, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION) ?: (string) $lampiran->tipe_file);
        $inlineAllowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];

        $disposition = in_array($extension, $inlineAllowedExtensions, true)
            ? 'inline; filename="'.addslashes($filename).'"'
            : 'attachment; filename="'.addslashes($filename).'"';

        return response()->file($absolutePath, [
            'Content-Disposition' => $disposition,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadLampiranZip(Request $request, int $id)
    {
        $memo = Memo::with('lampiran')
            ->where('id_memo', $id)
            ->firstOrFail();

        $context = (string) ($request->route('memo_context') ?: $request->query('context', 'tembusan'));
        $canView = $this->canViewMemo($memo, $context)
            || $memo->canBeViewedBy(Auth::user());

        abort_unless($canView, 403, 'Anda tidak memiliki akses untuk melihat memo ini.');

        $lampiranFiles = $memo->lampiran()->get()->values();
        if ($lampiranFiles->count() <= 3) {
            abort(404);
        }

        $existingFiles = [];
        foreach ($lampiranFiles as $index => $lampiran) {
            $absolutePath = StoragePathService::resolveExistingAbsolutePath($lampiran->path_file);
            if ($absolutePath !== null && is_file($absolutePath)) {
                $existingFiles[] = [
                    'path' => $absolutePath,
                    'name' => trim((string) ($lampiran->nama_file ?: 'lampiran-'.($index + 1))),
                ];
            }
        }

        if (empty($existingFiles)) {
            return redirect()->back(fallback: route($this->draftShowRouteName(), $id))->with('warning', 'File fisik asli dokumen lampiran ini berada di repositori server produksi.');
        }

        $zipPath = tempnam(storage_path('app'), 'memo-lampiran-');
        if ($zipPath === false) {
            abort(500, 'Gagal menyiapkan file ZIP.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($zipPath);
            abort(500, 'Gagal membuat file ZIP.');
        }

        foreach ($existingFiles as $file) {
            $zip->addFile($file['path'], $file['name']);
        }

        $zip->close();

        $downloadName = 'lampiran-memo-'.(int) $memo->id_memo.'.zip';

        return response()->download($zipPath, $downloadName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function updateKepadaCustom(Request $request, int $id)
    {
        $request->validate([
            'kepada_custom' => 'nullable|string|max:255',
        ]);

        $kepadaCustom = $request->kepada_custom;

        try {
            DB::transaction(function () use ($id, $kepadaCustom) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $memo = Memo::where('id_memo', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->abortIfMemoMetadataLocked($memo);

                $memo->persistBackdatedAttributes([
                    'kepada_custom' => $kepadaCustom,
                ]);

                if ($kepadaCustom === 'Seluruh Pegawai') {
                    $memo->penerima()->where('tipe', 'kepada')->delete();

                    $semuaKaryawan = Karyawan::aktifDenganJabatan()
                        ->pluck('id_karyawan')
                        ->all();

                    foreach ($semuaKaryawan as $karyawanId) {
                        $memo->penerima()->create([
                            'karyawan_id' => $karyawanId,
                            'tipe' => 'kepada',
                        ]);
                    }
                } else {
                    $memo->penerima()->where('tipe', 'kepada')->delete();
                }
            });
        } catch (\RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return back()->with('warning', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tujuan custom berhasil diperbarui.',
            ]);
        }

        return back()->with('success', 'Tujuan custom berhasil diperbarui.');
    }

    public function updateKepada(Request $request, int $id)
    {
        $request->validate([
            'kepada_assignment_ids' => ['required', 'array', 'min:1'],
            'kepada_assignment_ids.*' => [
                'required',
                function ($attribute, $value, $fail) {
                    if ((string) $value === 'ALL_EMPLOYEE_SHS') {
                        return;
                    }
                    if (! is_numeric($value) || ! JabatanAssignment::where('id', (int) $value)->where('status', JabatanAssignment::STATUS_AKTIF)->exists()) {
                        $fail('Assignment jabatan tujuan memo tidak valid atau tidak aktif.');
                    }
                },
            ],
        ]);

        try {
            $rawInputs = collect($request->input('kepada_assignment_ids', []))
                ->map(static fn ($val) => (string) $val);

            $hasAllEmployeeShs = $rawInputs->contains('ALL_EMPLOYEE_SHS');

            $assignmentIds = $rawInputs
                ->reject(static fn ($v) => $v === 'ALL_EMPLOYEE_SHS')
                ->map(static fn ($assignmentId): int => (int) $assignmentId)
                ->filter(static fn (int $assignmentId): bool => $assignmentId > 0)
                ->unique()
                ->values();

            $assignments = $assignmentIds
                ->map(fn (int $assignmentId): JabatanAssignment => $this->activeMemoAssignmentById($assignmentId))
                ->values();

            DB::transaction(function () use ($id, $assignmentIds, $assignments, $hasAllEmployeeShs) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $memo = Memo::where('id_memo', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->abortIfMemoMetadataLocked($memo);

                $memo->penerima()->where('tipe', 'kepada')->delete();

                if ($hasAllEmployeeShs) {
                    $memo->persistBackdatedAttributes([
                        'kepada_custom' => 'Seluruh Pegawai PT Sang Hyang Seri',
                    ]);
                } else {
                    $memo->persistBackdatedAttributes([
                        'kepada_custom' => null,
                    ]);
                }

                $savedKepadaKaryawanIds = [];
                $urutanKepada = 1;
                foreach ($assignments as $assignment) {
                    $karyawanId = (int) $assignment->karyawan_id;
                    if ($karyawanId <= 0 || in_array($karyawanId, $savedKepadaKaryawanIds, true)) {
                        continue;
                    }
                    $memo->penerima()->create([
                        'karyawan_id' => $karyawanId,
                        'assignment_id' => (int) $assignment->id,
                        'tipe' => 'kepada',
                        'urutan' => $urutanKepada++,
                    ]);
                    $savedKepadaKaryawanIds[] = $karyawanId;
                }

                $manualLabels = collect(explode(',', (string) $memo->kepada_custom))
                    ->map(static fn ($label): string => trim((string) $label))
                    ->filter()
                    ->values()
                    ->all();

                app(MemorandumEnterpriseProducer::class)->syncRecipients(
                    $memo,
                    $assignmentIds->all(),
                    $manualLabels
                );
            });
        } catch (\RuntimeException $exception) {
            return back()->with('warning', $exception->getMessage());
        }

        return back()->with('success', 'Tujuan memo berhasil diperbarui.');
    }

    public function updateTembusan(Request $request, int $id)
    {
        $request->validate([
            'tembusan_assignment_ids' => ['nullable', 'array'],
            'tembusan_assignment_ids.*' => [
                'integer',
                Rule::exists('tb_jabatan_assignment', 'id')->where('status', JabatanAssignment::STATUS_AKTIF),
            ],
        ]);

        try {
            $assignmentIds = collect($request->input('tembusan_assignment_ids', []))
                ->map(static fn ($assignmentId): int => (int) $assignmentId)
                ->filter(static fn (int $assignmentId): bool => $assignmentId > 0)
                ->unique()
                ->values();

            $assignments = $assignmentIds
                ->map(fn (int $assignmentId): JabatanAssignment => $this->activeMemoAssignmentById($assignmentId))
                ->values();

            DB::transaction(function () use ($id, $assignments) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
                $memo = Memo::where('id_memo', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->abortIfMemoMetadataLocked($memo);

                // Keep the assignments explicitly selected as tembusan. The
                // detail page must reflect the user's selection instead of
                // silently dropping an assignment that is also a memo tujuan.
                $tembusanAssignments = $assignments->values();
                $tembusanAssignmentIds = $tembusanAssignments
                    ->pluck('id')
                    ->map(static fn ($assignmentId): int => (int) $assignmentId)
                    ->values();
                $memo->tembusanMemo()->delete();

                $savedTembusanKaryawanIds = [];
                foreach ($tembusanAssignments as $assignment) {
                    $karyawanId = (int) $assignment->karyawan_id;
                    if ($karyawanId <= 0 || in_array($karyawanId, $savedTembusanKaryawanIds, true)) {
                        continue;
                    }
                    $memo->tembusanMemo()->create([
                        'id_karyawan' => $karyawanId,
                        'assignment_id' => (int) $assignment->id,
                    ]);
                    $savedTembusanKaryawanIds[] = $karyawanId;
                }

                app(MemorandumEnterpriseProducer::class)->syncCc(
                    $memo,
                    $tembusanAssignmentIds->all()
                );
            });
        } catch (\RuntimeException $exception) {
            return back()->with('warning', $exception->getMessage());
        }

        return back()->with('success', 'Tembusan berhasil diperbarui.');
    }

    public function kirim(Request $request, int $id)
    {
        if (! Auth::user()->canCreateMemo()) {
            return back()->with('error', 'Akun dengan jabatan non aktif tidak diperbolehkan membuat atau mengirim '.strtolower($this->documentLabel()).'.');
        }

        $user = Auth::user();

        try {

            DB::transaction(function () use ($id, $user, $request) {
                $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary($user);
                $memo = Memo::where('id_memo', $id)
                    ->whereIn('pembuat_id', $allowedCreatorIds)
                    ->whereIn('status_memo', [Memo::STATUS_DRAFT, Memo::STATUS_REVISI])
                    ->lockForUpdate()
                    ->first();

                if ($memo === null) {
                    throw new \Exception('Memorandum tidak ditemukan atau sudah tidak berada pada status draft/revisi.');
                }

                // Perihal dan isi memo wajib
                if (empty($memo->perihal) || empty($memo->isi_memo)) {
                    throw new \Exception('Perihal dan isi memorandum wajib diisi sebelum dikirim.');
                }

                $chainService = app(MemoPemeriksaChainService::class);
                $pemeriksaAssignmentIds = $chainService->collectOrderedPemeriksaAssignmentIds(
                    $memo,
                    $request->input(
                        'pemeriksa_assignment_ids_ordered',
                        $request->input('pemeriksa_assignment_ids', [])
                    )
                );

                if ($pemeriksaAssignmentIds === []) {
                    throw new \Exception('Pemeriksa belum ditentukan. Silakan tentukan pemeriksa terlebih dahulu.');
                }

                if ($this->resolveMemoPenandatanganKodeJabatanForMemo($memo) === null) {
                    throw new \Exception('Memo belum dapat dikirim karena Kode Jabatan Penandatangan belum tersedia. Silakan pilih penandatangan yang memiliki kode jabatan atau lengkapi master kode jabatan terlebih dahulu.');
                }

                // Reset status penandatangan (jika baris sudah ada dari siklus sebelumnya)
                MemoApproval::where('memo_id', $memo->id_memo)
                    ->where('role', MemoApproval::ROLE_PENANDATANGAN)
                    ->update([
                        'status' => MemoApproval::STATUS_PENDING,
                        'catatan' => null,
                    ]);

                $chainService->syncChainFromAssignments($memo, $pemeriksaAssignmentIds, true);

                // Update status memo with a direct query so updated_at is always written as the backdated timestamp.
                $memoUpdatedAt = $memo->memoTimestamp();

                Memo::query()
                    ->whereKey($memo->getKey())
                    ->update([
                        'status_memo' => Memo::STATUS_MENUNGGU_PERSETUJUAN,
                        'updated_at' => $memoUpdatedAt,
                    ]);

                $memo->forceFill([
                    'status_memo' => Memo::STATUS_MENUNGGU_PERSETUJUAN,
                    'updated_at' => $memoUpdatedAt,
                ]);

                $this->dispatchMemorandumNotificationRefresh($memo);
            });

            return redirect()
                ->route($this->statusRouteName())
                ->with('success', $this->documentLabel().' berhasil dikirim ke Pemeriksa.');
        } catch (\Exception $e) {

            return back()->with('error', $e->getMessage());
        }
    }

    public function batalkan(Request $request, int $id)
    {
        $request->validate([
            'alasan' => ['nullable', 'string', 'max:1000'],
        ]);

        $cancellableStatuses = [
            Memo::STATUS_DRAFT,
            Memo::STATUS_REVISI,
            Memo::STATUS_MENUNGGU_PERSETUJUAN,
            Memo::STATUS_MENUNGGU_TTD,
            'revisi_ttd',
            'revisi_konseptor',
            'dikirim',
            'menunggu_ttd_asli',
            'menunggu_penandatangan',
        ];

        try {
            DB::transaction(function () use ($request, $id, $cancellableStatuses) {
                $user = Auth::user();
                $userId = (int) $user->id_karyawan;

                $memo = Memo::where('id_memo', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Cek ulang status di dalam transaksi sebelum menjadi BATAL, agar tidak menimpa SELESAI
                if (! in_array((string) $memo->status_memo, $cancellableStatuses, true)) {
                    throw new \RuntimeException('Memo sudah selesai atau tidak dapat dibatalkan.');
                }

                $isSuperAdmin = $user->isSuperAdmin();
                $isPembuat = (int) $memo->pembuat_id === $userId;
                $isPemeriksa = in_array((string) $memo->status_memo, [Memo::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim'], true)
                    && MemoApproval::where('memo_id', $memo->id_memo)
                        ->where('karyawan_id', $userId)
                        ->where('role', 'pemeriksa')
                        ->where('status', 'pending')
                        ->exists();
                $isPenandatangan = in_array((string) $memo->status_memo, [Memo::STATUS_MENUNGGU_TTD, 'menunggu_ttd_asli', 'menunggu_penandatangan'], true)
                    && MemoApproval::where('memo_id', $memo->id_memo)
                        ->where('karyawan_id', $userId)
                        ->where('role', 'penandatangan')
                        ->where('status', 'pending')
                        ->exists();

                if (! $isSuperAdmin && ! $isPembuat && ! $isPemeriksa && ! $isPenandatangan) {
                    abort(403, 'Anda tidak memiliki akses untuk membatalkan memo ini.');
                }

                MemoApproval::where('memo_id', $memo->id_memo)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'dibatalkan',
                        'tanggal' => now(),
                    ]);

                $payload = [
                    'status_memo' => Memo::STATUS_BATAL,
                    'alasan_batal' => MemoHtmlSanitizer::cleanPlainText((string) $request->alasan),
                ];

                if (Schema::hasColumn($memo->getTable(), 'dibatalkan_oleh')) {
                    $payload['dibatalkan_oleh'] = $userId;
                }

                if (Schema::hasColumn($memo->getTable(), 'dibatalkan_pada')) {
                    $payload['dibatalkan_pada'] = now();
                }

                $memo->update($payload);

                $this->dispatchMemorandumNotificationRefresh($memo);
            });
        } catch (\RuntimeException $exception) {
            return redirect()
                ->back()
                ->with('warning', $exception->getMessage());
        }

        return redirect()
            ->back()
            ->with('success', $this->documentLabel().' berhasil dibatalkan.');
    }

    public function batalkanFinal(Request $request, int $id, FinalDocumentCancellationService $finalCancellationService): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'alasan_pembatalan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_pembatalan.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $memo = Memo::with(['pembatalFinal', 'pembuat', 'penandatanganKaryawan'])
            ->where('id_memo', $id)
            ->firstOrFail();

        $cancelled = $finalCancellationService->cancelMemo(
            $memo,
            Auth::user(),
            trim((string) $validated['alasan_pembatalan'])
        );

        $actorName = (string) (Auth::user()->nama_karyawan ?? 'Pengguna');
        $reason = trim((string) $validated['alasan_pembatalan']);

        foreach ($this->memoNotificationAudienceIds($cancelled) as $targetUserId) {
            rescue(static fn () => event(new MemorandumNotificationUpdated(
                userId: $targetUserId,
                title: 'Dokumen '.$this->documentLabel().' DIBATALKAN',
                message: 'Dokumen final dibatalkan oleh '.$actorName.'. Alasan: '.$reason,
                url: route($this->showRouteName(), $cancelled->id_memo)
            )), report: false);
        }

        return redirect()
            ->route($this->showRouteName(), $cancelled->id_memo)
            ->with('success', 'Dokumen final '.$this->documentLabel().' berhasil dibatalkan.');
    }

    public function kotakProsesKonseptor()
    {
        if (request()->ajax()) {
            $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
            $baseQuery = Memo::query()
                ->excludeNotaDinas()
                ->whereIn('pembuat_id', $allowedCreatorIds)
                ->whereIn('status_memo', [
                    Memo::STATUS_DRAFT,
                    Memo::STATUS_MENUNGGU_PERSETUJUAN,
                    Memo::STATUS_REVISI,
                    Memo::STATUS_MENUNGGU_TTD,
                ]);

            $recordsTotal = (clone $baseQuery)->count();

            $query = clone $baseQuery;

            $searchValue = trim((string) request('search.value', ''));
            if ($searchValue !== '') {
                $query->where(function ($q) use ($searchValue) {
                    $q->where('perihal', 'like', "%{$searchValue}%")
                        ->orWhere('nomor_memo', 'like', "%{$searchValue}%");
                });
            }

            $recordsFiltered = $searchValue === '' ? $recordsTotal : (clone $query)->count();

            $orderColumnIndex = (int) request('order.0.column', 0);
            $orderDir = strtolower((string) request('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

            match ($orderColumnIndex) {
                1 => $query->orderBy('nomor_memo', $orderDir)->orderBy('id_memo', $orderDir),
                2 => $query->orderBy('perihal', $orderDir)->orderBy('id_memo', $orderDir),
                3 => $query->orderBy('status_memo', $orderDir)->orderBy('id_memo', $orderDir),
                default => $query->orderBy('tanggal_memo', $orderDir)->orderBy('id_memo', $orderDir),
            };

            $start = max(0, (int) request('start', 0));
            $length = max(1, min(100, (int) request('length', 10)));

            $data = $query->skip($start)->take($length)->get();

            return response()->json([
                'draw' => (int) request('draw', 1),
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $data->map(function ($row) {
                    $tanggal = \Carbon\Carbon::parse($row->tanggal_memo);
                    $dateHtml = '<span class="memo-date-stack">'.e($tanggal->format('d-m-Y')).'</span>';

                    $badge = match ($row->status_memo) {
                        'draft' => ['Draft', 'badge-secondary'],
                        'revisi', 'revisi_ttd' => ['Perlu Perbaikan', 'badge-danger'],
                        'menunggu_persetujuan' => ['Menunggu Persetujuan', 'badge-warning'],
                        'menunggu_ttd' => ['Menunggu TTD', 'badge-info'],
                        default => [$row->status_memo, 'badge-light'],
                    };
                    $statusHtml = '<span class="badge '.$badge[1].'">'.e($badge[0]).'</span>';

                    $previewNomor = \App\Services\PreviewNomorMemo::makeForMemo($row);
                    $nomorHtml = '<div class="text-muted small">'.$previewNomor.'</div>'
                        .'<div class="text-danger small">No. memo didapat setelah penandatangan menyetujui</div>';

                    $actionHtml = '<div class="memo-action-stack">'
                        .'<a href="'.route('kotakproses.memorandum.show', $row->id_memo).'" class="btn btn-info btn-sm" title="Detail Memorandum">'
                        .'<i class="fas fa-file-alt"></i>'
                        .'</a></div>';

                    return [
                        'tanggal_html' => $dateHtml,
                        'nomor_html' => $nomorHtml,
                        'perihal' => e($row->perihal),
                        'status_html' => $statusHtml,
                        'action_html' => $actionHtml,
                    ];
                }),
            ]);
        }

        return view('kotakproses.memorandum.draft');
    }

    public function status(Request $request)
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        if ($request->ajax()) {
            return response()->json($this->buildStatusData($request, $user));
        }

        $query = Memo::query()
            ->excludeNotaDinas()
            ->visibleToStatus($user)
            ->orderByDesc('tanggal_memo')
            ->orderByDesc('id_memo')
            ->with([
                'pembuat:id_karyawan,nama_karyawan',
                'documentActors',
                'approval' => fn ($q) => $q->select('id', 'memo_id', 'role', 'urutan', 'karyawan_id', 'assignment_id', 'status'),
                'approval.karyawan:id_karyawan,nama_karyawan',
                'approval.karyawan.jabatanAssignments.jabatan',
                'approval.karyawan.jabatanAssignments.assignmentType',
                'approval.assignment.jabatan',
                'approval.assignment.assignmentType',
                'penandatanganKaryawan.jabatanAssignments.jabatan',
                'penandatanganKaryawan.jabatanAssignments.assignmentType',
                'penandatanganAssignment.jabatan',
                'penandatanganAssignment.assignmentType',
            ]);

        $filterTanggalDari = trim((string) $request->query('filter_tanggal_dari', ''));
        $filterTanggalSampai = trim((string) $request->query('filter_tanggal_sampai', ''));
        if ($user->isSuperAdmin() && $filterTanggalDari === '' && $filterTanggalSampai === '') {
            $filterTanggalDari = now()->subDays(29)->toDateString();
            $filterTanggalSampai = now()->toDateString();
            $request->merge([
                'filter_tanggal_dari' => $filterTanggalDari,
                'filter_tanggal_sampai' => $filterTanggalSampai,
            ]);
        }

        $this->applyMemoStatusFilters($query, $request);
        $memos = $query->get();

        return view('kotakproses.memorandum.status', [
            'memos' => $memos,
            'filterStatus' => trim((string) $request->query('filter_status', '')),
            'filterTanggalDari' => $filterTanggalDari,
            'filterTanggalSampai' => $filterTanggalSampai,
        ]);
    }

    private function buildStatusData(Request $request, Karyawan $user): array
    {
        $baseCountQuery = Memo::query()->excludeNotaDinas()->visibleToStatus($user);
        $recordsTotal = (clone $baseCountQuery)->count();

        $query = clone $baseCountQuery;

        // Filter Status
        $filterStatus = trim((string) $request->input('filter_status', ''));
        if ($filterStatus !== '') {
            match ($filterStatus) {
                'draft' => $query->where('status_memo', Memo::STATUS_DRAFT),
                'revisi' => $query->whereIn('status_memo', [Memo::STATUS_REVISI, 'revisi_ttd', 'revisi_konseptor']),
                'menunggu_persetujuan' => $query->whereIn('status_memo', [Memo::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim']),
                'menunggu_ttd' => $query->whereIn('status_memo', [Memo::STATUS_MENUNGGU_TTD, 'menunggu_ttd_asli', 'menunggu_penandatangan']),
                'selesai' => $query->where('status_memo', Memo::STATUS_SELESAI),
                'batal' => $query->whereIn('status_memo', [Memo::STATUS_BATAL, Memo::STATUS_FINAL_DIBATALKAN]),
                default => $query->where('status_memo', $filterStatus),
            };
        }

        // Filter Tanggal
        $filterPeriod = trim((string) $request->input('filter_period', ''));
        if ($filterPeriod === 'today') {
            $query->whereDate('tanggal_memo', now()->toDateString());
        } elseif ($filterPeriod === '7_days') {
            $query->whereBetween('tanggal_memo', [now()->subDays(6)->toDateString(), now()->toDateString()]);
        } elseif ($filterPeriod === '30_days') {
            $query->whereBetween('tanggal_memo', [now()->subDays(29)->toDateString(), now()->toDateString()]);
        } elseif ($filterPeriod === 'this_month') {
            $query->whereYear('tanggal_memo', now()->year)
                ->whereMonth('tanggal_memo', now()->month);
        } elseif ($filterPeriod === 'last_month') {
            $lastMonth = now()->subMonth();
            $query->whereYear('tanggal_memo', $lastMonth->year)
                ->whereMonth('tanggal_memo', $lastMonth->month);
        } elseif ($filterPeriod === 'custom') {
            $start = $request->input('filter_date_start');
            $end = $request->input('filter_date_end');
            if ($start && $end && $start <= $end) {
                $query->whereBetween('tanggal_memo', [$start, $end]);
            } elseif ($start) {
                $query->whereDate('tanggal_memo', '>=', $start);
            } elseif ($end) {
                $query->whereDate('tanggal_memo', '<=', $end);
            }
        }

        // Search (Global DataTables search input)
        $searchValue = trim((string) data_get($request->input('search'), 'value', ''));
        if ($searchValue !== '') {
            $query->where(function ($w) use ($searchValue): void {
                $w->where('nomor_memo', 'like', "%{$searchValue}%")
                    ->orWhere('perihal', 'like', "%{$searchValue}%")
                    ->orWhereHas('pembuat', function ($pw) use ($searchValue): void {
                        $pw->where('nama_karyawan', 'like', "%{$searchValue}%");
                    });
            });
        }

        $recordsFiltered = $searchValue === '' ? $recordsTotal : (clone $query)->count();

        // Order
        $orderColumnIndex = (int) data_get($request->input('order'), '0.column', 0);
        $orderDir = strtolower((string) data_get($request->input('order'), '0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        match ($orderColumnIndex) {
            1 => $query->orderBy('nomor_memo', $orderDir),
            2 => $query->orderBy('perihal', $orderDir),
            3 => $query->orderBy('status_memo', $orderDir),
            default => $query->orderBy('tanggal_memo', $orderDir)->orderBy('id_memo', $orderDir),
        };

        // Pagination
        $start = max(0, (int) $request->input('start', 0));
        $length = max(10, min(100, (int) $request->input('length', 10)));

        $data = $query->skip($start)->take($length)
            ->with([
                'pembuat:id_karyawan,nama_karyawan',
                'documentActors',
                'approval' => fn ($q) => $q->select('id', 'memo_id', 'role', 'urutan', 'karyawan_id', 'assignment_id', 'status'),
                'approval.karyawan:id_karyawan,nama_karyawan',
                'approval.karyawan.jabatanAssignments.jabatan',
                'approval.karyawan.jabatanAssignments.assignmentType',
                'approval.assignment.jabatan',
                'approval.assignment.assignmentType',
                'penandatanganKaryawan.jabatanAssignments.jabatan',
                'penandatanganKaryawan.jabatanAssignments.assignmentType',
                'penandatanganAssignment.jabatan',
                'penandatanganAssignment.assignmentType',
            ])
            ->get()
            ->map(function (Memo $memo) {
                $pemeriksaRows = $memo->approval->where('role', 'pemeriksa')->sortBy('urutan')->values();
                $refDate = $memo->tanggal_memo ?? $memo->created_at;
                $dateCarbon = $refDate ? \Illuminate\Support\Carbon::parse($refDate) : null;

                $penandatangan = $memo->approval->where('role', 'penandatangan')->first();
                $penandatanganKaryawan = $memo->penandatanganKaryawan ?? $penandatangan?->karyawan;
                $penandatanganAssignment = $memo->penandatanganAssignment ?? $penandatangan?->assignment;
                $penandatanganJabatanLabel = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $penandatanganKaryawan,
                    assignment: $penandatanganAssignment,
                    snapshotLabel: $memo->penandatangan_jabatan_snapshot ?? null,
                    referenceDate: $refDate
                );

                $penandatanganLabel = ($penandatanganJabatanLabel !== '' && $penandatanganJabatanLabel !== '-')
                    ? $penandatanganJabatanLabel
                    : ($penandatangan?->assignmentDisplayLabel() ?? '-');

                // Kolom Tanggal
                $tglCol = '<span class="memo-date-stack">'
                    .($memo->tanggal_memo ? $memo->tanggal_memo->format('d-m-') : '-')
                    .'<br>'
                    .($memo->tanggal_memo ? $memo->tanggal_memo->format('Y') : '-')
                    .'</span>';

                $isCancelledMemo = in_array(strtolower((string) $memo->status_memo), [
                    'dibatalkan',
                    'batal',
                    Memo::STATUS_BATAL,
                    Memo::STATUS_FINAL_DIBATALKAN,
                ], true);

                // Kolom Nomor Memo
                if (($memo->status_memo === 'selesai' || ($isCancelledMemo && $memo->nomor_memo)) && $memo->nomor_memo) {
                    $noCol = '<span>'.e($memo->nomor_memo).'</span>';
                } else {
                    $previewNo = \App\Services\PreviewNomorMemo::makeForMemo($memo);
                    $noCol = '<div class="memo-status-meta text-muted small">'.$previewNo.'</div>'
                        .'<div class="memo-status-meta text-danger small">No. memo didapat setelah penandatangan menyetujui</div>';
                }

                if ($isCancelledMemo) {
                    $noCol .= '<br><span class="badge badge-danger mt-1">DIBATALKAN</span>';
                }

                // Kolom Perihal
                $perihalCol = e($memo->perihal ?? '-')
                    .'<span class="d-none">'.e($memo->pembuat?->nama_karyawan ?? '').'</span>';

                // Kolom Status & Badge
                $badge = match ($memo->status_memo) {
                    'draft' => ['Draft', 'badge-secondary'],
                    'revisi', 'revisi_ttd' => ['Perlu Perbaikan', 'badge-danger'],
                    'dikirim', 'menunggu_persetujuan' => ['Menunggu Persetujuan', 'badge-info'],
                    'menunggu_ttd' => ['Menunggu Penandatanganan', 'badge-primary'],
                    'selesai' => ['Selesai', 'badge-success'],
                    'dibatalkan', Memo::STATUS_FINAL_DIBATALKAN, 'batal', Memo::STATUS_BATAL => ['DIBATALKAN', 'badge-danger'],
                    default => $isCancelledMemo ? ['DIBATALKAN', 'badge-danger'] : [$memo->status_memo, 'badge-light'],
                };

                $statusLabel = match ((string) $memo->status_memo) {
                    'draft' => 'Draft',
                    'revisi', 'revisi_ttd' => 'Perlu Perbaikan',
                    'dikirim', 'menunggu_persetujuan' => 'Menunggu Persetujuan',
                    'menunggu_ttd' => 'Menunggu Penandatanganan',
                    'selesai' => 'Selesai',
                    'dibatalkan' => 'DIBATALKAN',
                    'batal' => 'Batal',
                    default => ucfirst(str_replace('_', ' ', (string) $memo->status_memo)),
                };

                $pemeriksaUtama = $pemeriksaRows->first();
                $pemeriksaKaryawan = $pemeriksaUtama?->karyawan;
                $pemeriksaAssignment = $pemeriksaUtama?->assignment;
                $pemeriksaJabatanLabel = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $pemeriksaKaryawan,
                    assignment: $pemeriksaAssignment,
                    referenceDate: $refDate
                );
                $pemeriksaLabel = ($pemeriksaJabatanLabel !== '' && $pemeriksaJabatanLabel !== '-')
                    ? $pemeriksaJabatanLabel
                    : ($pemeriksaUtama ? ($pemeriksaUtama->assignmentDisplayLabel() ?? '-') : '-');

                $statusCol = '<div class="memo-status-meta small text-muted mt-1">'
                    .'<div><strong>Status:</strong> <span class="badge '.$badge[1].'">'.e($statusLabel).'</span></div>'
                    .'<div class="mt-1"><strong>Pemeriksa:</strong> <span class="text-muted">'.e($pemeriksaLabel).'</span></div>'
                    .'<div class="mt-1"><strong>TTD:</strong> <span class="text-muted">'.e($penandatanganLabel).'</span></div>'
                    .'</div>';

                // Kolom Aksi
                $actionCol = '<div class="memo-action-stack">'
                    .'<a href="'.route('memorandum.status.show', $memo->id_memo).'" class="btn btn-info btn-sm" title="Detail Memorandum">'
                    .'<i class="fas fa-file-alt"></i>'
                    .'</a>';

                if ($memo->status_memo === 'selesai') {
                    $actionCol .= '<a href="'.route('kotakproses.memorandum.cetak', $memo->id_memo).'" target="_blank" class="btn btn-success btn-sm" title="Download PDF">'
                        .'<i class="fas fa-download"></i>'
                        .'</a>';
                }
                $actionCol .= '</div>';

                return [
                    'tanggal' => $tglCol,
                    'nomor_memo' => $noCol,
                    'perihal' => $perihalCol,
                    'status' => $statusCol,
                    'action' => $actionCol,
                    'DT_RowAttr' => [
                        'data-status' => $memo->status_memo,
                        'data-date' => $memo->tanggal_memo?->format('Y-m-d') ?? ($memo->created_at?->format('Y-m-d') ?? ''),
                    ],
                ];
            });

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data->values()->all(),
        ];
    }

    public function exportStatusExcel(Request $request)
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $query = $this->statusQuery($user)
            ->orderByDesc('tanggal_memo')
            ->orderByDesc('id_memo');

        $this->applyMemoStatusFilters($query, $request);

        $rows = $query->get()
            ->values()
            ->map(fn (Memo $memo, int $index): array => $this->buildStatusExportRow($memo, $index))
            ->all();

        return Excel::download(
            new ArrayExport($rows, [
                'No',
                'Tgl',
                'No. Memo',
                'Perihal',
                'Status',
                'Pemeriksa',
                'Status Pemeriksa',
                'Penandatangan',
                'Status TTD',
            ]),
            'status-memorandum-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function exportStatusZip(Request $request)
    {
        $rekapZipService = app(\App\Services\RekapZipService::class);
        /** @var Karyawan $user */
        $user = Auth::user();

        $query = Memo::with([
            'pembuat.jabatan',
            'penerima.karyawan.jabatan',
            'tembusanMemo.karyawan.jabatan',
            'pemeriksaKaryawan.jabatan',
            'penandatanganKaryawan.jabatan.kodeJabatan',
            'penandatanganAssignment.jabatan.kodeJabatan',
            'approval.karyawan.jabatan',
            'approval.assignment.jabatan',
            'documentActors.assignment.jabatan',
            'fileMemo',
            'lampiran',
        ])
            ->excludeNotaDinas()
            ->visibleToStatus($user)
            ->orderByDesc('tanggal_memo')
            ->orderByDesc('id_memo');

        $this->applyMemoStatusFilters($query, $request);
        $items = $query->get();

        $excelRows = $items->values()
            ->map(fn (Memo $memo, int $index): array => $this->buildStatusExportRow($memo, $index))
            ->all();

        return $rekapZipService->download(
            $items,
            'Rekap-Memorandum_'.now()->format('Ymd-His').'.zip',
            '00_Rekap_Indeks_Memorandum.xlsx',
            $excelRows,
            ['No', 'Tgl', 'No. Memo', 'Perihal', 'Status', 'Pemeriksa', 'Status Pemeriksa', 'Penandatangan', 'Status TTD'],
            static function (Memo $memo): array {
                $kodeJabatan = \App\Services\RekapZipService::extractKodeJabatan(
                    $memo->penandatanganAssignment?->jabatan,
                    'UMUM'
                );
                $tgl = $memo->tanggal_memo ? \Carbon\Carbon::parse($memo->tanggal_memo)->format('Y-m-d') : 'tanpa-tanggal';
                $nomor = \App\Services\RekapZipService::sanitizeSegment($memo->nomor_memo ?: ('memo-'.$memo->id_memo), 'memo-'.$memo->id_memo);
                $folder = $kodeJabatan.'/'.$tgl.'_'.$nomor;
                $files = [];

                $finalFile = $memo->fileMemo->firstWhere('jenis_file', 'final');
                $finalPath = $finalFile ? \App\Services\StoragePathService::resolveExistingAbsolutePath((string) $finalFile->path_file) : null;
                if ($finalPath !== null && is_file($finalPath)) {
                    $files[] = ['name' => 'Memorandum_'.$nomor.'.pdf', 'path' => $finalPath];
                } else {
                    $pdf = Pdf::loadView('kotakproses.memorandum.pdf.cetak_memo', compact('memo'))->setPaper('A4', 'portrait');
                    $files[] = ['name' => 'Memorandum_'.$nomor.'.pdf', 'content' => $pdf->output()];
                }

                $lampiranRows = $memo->relationLoaded('lampiran') ? $memo->getRelation('lampiran') : $memo->lampiran()->get();
                foreach ($lampiranRows as $idx => $lampiran) {
                    $lampiranPath = \App\Services\StoragePathService::resolveExistingAbsolutePath((string) $lampiran->path_file);
                    if ($lampiranPath !== null && is_file($lampiranPath)) {
                        $files[] = ['name' => 'Lampiran_'.($idx + 1).'_'.basename((string) ($lampiran->nama_file ?: $lampiranPath)), 'path' => $lampiranPath];
                    }
                }

                return ['folder' => $folder, 'files' => $files];
            }
        );
    }

    private function applyMemoStatusFilters($query, Request $request): void
    {
        $filterStatus = trim((string) $request->query('filter_status', ''));
        if ($filterStatus !== '') {
            match ($filterStatus) {
                'draft' => $query->where('status_memo', Memo::STATUS_DRAFT),
                'revisi' => $query->where('status_memo', Memo::STATUS_REVISI),
                'menunggu_persetujuan' => $query->where('status_memo', Memo::STATUS_MENUNGGU_PERSETUJUAN),
                'menunggu_ttd' => $query->where('status_memo', Memo::STATUS_MENUNGGU_TTD),
                'selesai' => $query->where('status_memo', Memo::STATUS_SELESAI),
                'batal' => $query->whereIn('status_memo', [Memo::STATUS_BATAL, Memo::STATUS_FINAL_DIBATALKAN]),
                default => null,
            };
        }

        $dari = trim((string) $request->query('filter_tanggal_dari', ''));
        if ($dari !== '') {
            $query->whereDate('tanggal_memo', '>=', $dari);
        }

        $sampai = trim((string) $request->query('filter_tanggal_sampai', ''));
        if ($sampai !== '') {
            $query->whereDate('tanggal_memo', '<=', $sampai);
        }
    }

    private function statusQuery(Karyawan $user)
    {
        return Memo::with([
            'pembuat.jabatan',
            'pembuat.jabatanAssignments.jabatan',
            'pembuat.jabatanAssignments.assignmentType',
            'penerima.karyawan.jabatan',
            'approval.karyawan.jabatan',
            'approval.karyawan.jabatanAssignments.jabatan',
            'approval.karyawan.jabatanAssignments.assignmentType',
            'penandatanganKaryawan.jabatan',
            'penandatanganKaryawan.jabatanAssignments.jabatan',
            'penandatanganKaryawan.jabatanAssignments.assignmentType',
            'documentActors.assignment.jabatan',
            'documentActors.assignment.assignmentType',
            'approval.memo.documentActors',
        ])
            ->visibleToStatus($user);
    }

    private function buildStatusExportRow(Memo $memo, int $index): array
    {
        $pemeriksa = $memo->approval->where('role', MemoApproval::ROLE_PEMERIKSA)->first();
        $penandatangan = $memo->approval->where('role', MemoApproval::ROLE_PENANDATANGAN)->first();

        return [
            $index + 1,
            $memo->tanggal_memo?->format('d-m-Y') ?? '-',
            $this->buildStatusMemoNomorLabel($memo),
            trim((string) ($memo->perihal ?? '-')),
            $this->statusMemoLabel((string) ($memo->status_memo ?? '')),
            $this->approvalActorLabel($pemeriksa),
            $this->approvalStatusLabel($pemeriksa?->status),
            $this->approvalActorLabel($penandatangan),
            $this->approvalStatusLabel($penandatangan?->status, true),
        ];
    }

    private function buildStatusMemoNomorLabel(Memo $memo): string
    {
        if (in_array((string) $memo->status_memo, [Memo::STATUS_SELESAI, Memo::STATUS_FINAL_DIBATALKAN], true) && filled($memo->nomor_memo)) {
            return trim((string) $memo->nomor_memo);
        }

        return trim(strip_tags((string) \App\Services\PreviewNomorMemo::makeForMemo($memo)));
    }

    private function statusMemoLabel(string $status): string
    {
        return match ($status) {
            Memo::STATUS_DRAFT => 'Draft',
            Memo::STATUS_REVISI, 'revisi_ttd' => 'Revisi',
            'dikirim', Memo::STATUS_MENUNGGU_PERSETUJUAN => 'Menunggu Persetujuan',
            Memo::STATUS_MENUNGGU_TTD => 'Menunggu TTD',
            Memo::STATUS_SELESAI => 'Selesai',
            Memo::STATUS_FINAL_DIBATALKAN => 'DIBATALKAN',
            Memo::STATUS_BATAL => 'Batal',
            default => $status !== '' ? $status : '-',
        };
    }

    private function approvalActorLabel(?MemoApproval $approval): string
    {
        return $approval?->memo?->approvalActorLabel($approval) ?? '-';
    }

    private function approvalStatusLabel(?string $status, bool $isTtd = false): string
    {
        return match ($status) {
            MemoApproval::STATUS_DISETUJUI => $isTtd ? 'Selesai' : 'Disetujui',
            MemoApproval::STATUS_DITOLAK => 'Revisi',
            MemoApproval::STATUS_PENDING, MemoApproval::STATUS_MENUNGGU_GILIRAN => 'Pending',
            default => '-',
        };
    }

    private function authorizeViewMemo(Memo $memo, string $context = 'draft'): void
    {
        if (! $this->canViewMemo($memo, $context)) {
            abort(403, 'Anda tidak memiliki akses untuk melihat memo ini.');
        }
    }

    private function canViewMemo(Memo $memo, string $context = 'draft'): bool
    {
        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            return true;
        }

        $allowedSecretaryActorIds = $this->allowedMonitoringActorIdsForSecretary($user);

        return match ($context) {
            'draft' => (int) $memo->pembuat_id === (int) $user->id_karyawan
                || in_array((int) $memo->pembuat_id, $allowedSecretaryActorIds, true)
                || (int) ($memo->pemeriksa_id ?? 0) === (int) $user->id_karyawan
                || in_array((int) ($memo->pemeriksa_id ?? 0), $allowedSecretaryActorIds, true)
                || (int) ($memo->penandatangan_id ?? 0) === (int) $user->id_karyawan
                || in_array((int) ($memo->penandatangan_id ?? 0), $allowedSecretaryActorIds, true),
            'status' => Memo::query()
                ->where('id_memo', $memo->id_memo)
                ->visibleToStatus($user)
                ->exists(),
            'disposisi_masuk' => $user->isSuperAdmin()
                || $memo->disposisiDetail()
                    ->whereIn('kepada_id', $allowedSecretaryActorIds)
                    ->exists(),
            'masuk' => $memo->canBeViewedAsMasukBy($user),
            'keluar' => $memo->canBeViewedAsKeluarBy($user),
            'tembusan' => $memo->canBeViewedAsTembusanBy($user),
            'tembusan_disposisi' => $memo->canBeViewedAsTembusanDisposisiBy($user),
            'disposisi_keluar' => $user->isSuperAdmin()
                || DisposisiMemo::query()
                    ->where('memo_id', $memo->id_memo)
                    ->where('source', DisposisiMemo::SOURCE_MASUK)
                    ->whereIn('dibuat_oleh', $allowedSecretaryActorIds)
                    ->when((int) request()->query('disposisi_memo_id', 0) > 0, function ($query): void {
                        $query->whereKey((int) request()->query('disposisi_memo_id'));
                    })
                    ->exists(),
            'persetujuan' => MemoApproval::query()
                ->where('memo_id', $memo->id_memo)
                ->whereIn('karyawan_id', $allowedSecretaryActorIds)
                ->where('role', MemoApproval::ROLE_PEMERIKSA)
                ->whereIn('status', [
                    MemoApproval::STATUS_PENDING,
                    MemoApproval::STATUS_MENUNGGU_GILIRAN,
                ])
                ->whereHas('memo', function ($query) {
                    $query->where('status_memo', Memo::STATUS_MENUNGGU_PERSETUJUAN);
                })
                ->exists(),
            'finalisasi' => $this->canUserAccessFinalisasiMemo($memo, $user, $allowedSecretaryActorIds),
            default => $memo->canBeViewedBy($user),
        };
    }

    private function canUserAccessFinalisasiMemo(Memo $memo, Karyawan $user, array $allowedSecretaryActorIds): bool
    {
        if ($memo->status_memo !== Memo::STATUS_MENUNGGU_TTD) {
            return false;
        }

        // 1. Cek langsung baris approval penandatangan
        $hasApproval = MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->whereIn('karyawan_id', $allowedSecretaryActorIds)
            ->where('role', MemoApproval::ROLE_PENANDATANGAN)
            ->where('status', MemoApproval::STATUS_PENDING)
            ->exists();

        if ($hasApproval) {
            return true;
        }

        // 2. Cek kolom penandatangan_id pada header memo
        if (in_array((int) ($memo->penandatangan_id ?? 0), $allowedSecretaryActorIds, true)) {
            return true;
        }

        // 3. Cek aktor penandatangan berbasis multi-assignment (Definitif / Plh / Plt)
        $userAssignmentIds = $this->allUserAssignmentIds($user);
        if (! empty($userAssignmentIds)) {
            $hasSignerActor = $memo->documentActors()
                ->where('actor_role', DocumentActor::ROLE_SIGNER)
                ->whereIn('assignment_id', $userAssignmentIds)
                ->exists();

            if ($hasSignerActor) {
                return true;
            }
        }

        return false;
    }

    private function allUserAssignmentIds(Karyawan $user): array
    {
        $ids = JabatanAssignment::query()
            ->where('karyawan_id', (int) $user->id_karyawan)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->all();

        if (filled($user->current_assignment_id)) {
            $ids[] = (int) $user->current_assignment_id;
        }

        return array_values(array_unique($ids));
    }

    protected function memoContextFallbackRoute(string $context): string
    {
        return match ($context) {
            'masuk' => 'memorandum.masuk',
            'keluar' => 'memorandum.keluar',
            'tembusan' => 'memorandum.tembusan',
            'tembusan_disposisi' => 'memorandum.tembusan.disposisi',
            'disposisi_masuk' => 'memorandum.disposisi.masuk',
            'disposisi_keluar' => 'memorandum.disposisi.keluar',
            'status' => 'memorandum.status',
            'persetujuan' => 'memorandum.pemeriksa',
            'finalisasi' => 'memorandum.penandatangan',
            default => 'kotakproses.memorandum.draft',
        };
    }

    /**
     * @return array<int>
     */
    private function allowedMonitoringActorIdsForSecretary(Karyawan $user): array
    {
        $userId = (int) $user->id_karyawan;
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $allowedIds = [$userId];

        if ($scope->isSekretaris()) {
            $allowedIds = array_merge($allowedIds, $scope->getAllowedSuperiorKaryawanIds());
        }

        return array_values(array_unique(array_map('intval', $allowedIds)));
    }

    /**
     * @return array<int>
     */
    private function allowedTembusanRecipientIdsForSecretary(Karyawan $user): array
    {
        $userId = (int) $user->id_karyawan;
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $allowedIds = [$userId];

        if ($scope->isSekretaris()) {
            $allowedIds = array_merge($allowedIds, $scope->getAllowedSuperiorKaryawanIds());
        }

        return array_values(array_unique(array_map('intval', $allowedIds)));
    }

    private function authorizePrintDisposisiHistory(Memo $memo): void
    {
        $user = Auth::user();
        $userId = (int) $user->id_karyawan;

        $canView = $user->isSuperAdmin()
            || $memo->canBeViewedBy($user)
            || $memo->canBeViewedAsMasukBy($user)
            || $memo->canBeViewedAsKeluarBy($user)
            || $memo->canBeViewedAsTembusanBy($user)
            || $memo->canBeViewedAsTembusanDisposisiBy($user)
            || $memo->disposisiDetail()
                ->where(function ($query) use ($userId) {
                    $query->where('kepada_id', $userId)
                        ->orWhere('dari_id', $userId);
                })
                ->exists()
            || $memo->disposisiMemo()
                ->where('dibuat_oleh', $userId)
                ->exists();

        Log::info('AUDIT_CETAK_HISTORY_DISPOSISI_MEMO_AUTH', [
            'user_id' => $userId,
            'memo_id' => $memo->id_memo,
            'can_view' => $canView,
        ]);

        abort_unless($canView, 403, 'Anda tidak memiliki akses untuk mencetak history disposisi memo ini.');
    }

    private function resolveSelectedTembusanDisposisiRow(
        HttpRequest $request,
        Memo $memo,
        Karyawan $user
    ): ?TembusanDisposisiMemo {
        if (! Schema::hasTable('tb_tembusan_disposisi_memo')) {
            return null;
        }

        $tembusanDisposisiRowId = (int) $request->query('tembusan_disposisi_row', 0);

        if ($tembusanDisposisiRowId <= 0) {
            return null;
        }

        $allowedRecipientIds = $this->allowedTembusanRecipientIdsForSecretary($user);

        /*
         SIPADI LOCK

         Tembusan Disposisi Memorandum wajib render berdasarkan
         row tb_tembusan_disposisi_memo yang diklik.

         Jangan fallback ke memo->disposisiMemo singular pada context
         tembusan_disposisi karena satu memo dapat memiliki banyak
         header disposisi.

         Detail dan history harus header-specific berdasarkan
         disposisi_memo_id.

         Ref:
         Audit Grup Memorandum Tembusan Disposisi 2026-06
        */
        return TembusanDisposisiMemo::with([
            'disposisiMemo.pembuat.jabatan',
            'disposisiMemo.pembuat.jabatanAssignments.assignmentType',
            'disposisiMemo.pembuat.jabatanAssignments.jabatan',
            'disposisiMemo.detail.perintah',
            'disposisiMemo.detail.dari.jabatan',
            'disposisiMemo.detail.dari.jabatanAssignments.assignmentType',
            'disposisiMemo.detail.dari.jabatanAssignments.jabatan',
            'disposisiMemo.detail.kepada.jabatan',
            'disposisiMemo.detail.kepada.jabatanAssignments.assignmentType',
            'disposisiMemo.detail.kepada.jabatanAssignments.jabatan',
            'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatan',
            'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatanAssignments.assignmentType',
            'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatanAssignments.jabatan',
            'disposisiMemo.tembusanDisposisiMemo.assignment.assignmentType',
            'disposisiMemo.tembusanDisposisiMemo.assignment.jabatan',
        ])
            ->where('id_tembusan_disposisi_memo', $tembusanDisposisiRowId)
            ->whereIn('id_karyawan', $allowedRecipientIds)
            ->whereHas('disposisiMemo', function ($query) use ($memo) {
                $query->where('memo_id', $memo->id_memo);
            })
            ->first();
    }

    private function resolveSelectedDisposisiMemo(
        HttpRequest $request,
        Memo $memo
    ): ?DisposisiMemo {
        $disposisiMemoId = (int) $request->query('disposisi_memo_id', 0);

        if ($disposisiMemoId <= 0) {
            return null;
        }

        return DisposisiMemo::with([
            'pembuat.jabatan',
            'pembuat.jabatanAssignments.assignmentType',
            'pembuat.jabatanAssignments.jabatan',
            'detail.perintah',
            'detail.dari.jabatan',
            'detail.dari.jabatanAssignments.assignmentType',
            'detail.dari.jabatanAssignments.jabatan',
            'detail.kepada.jabatan',
            'detail.kepada.jabatanAssignments.assignmentType',
            'detail.kepada.jabatanAssignments.jabatan',
            'tembusanDisposisiMemo.karyawan.jabatan',
            'tembusanDisposisiMemo.karyawan.jabatanAssignments.assignmentType',
            'tembusanDisposisiMemo.karyawan.jabatanAssignments.jabatan',
            'tembusanDisposisiMemo.assignment.assignmentType',
            'tembusanDisposisiMemo.assignment.jabatan',
        ])
            ->whereKey($disposisiMemoId)
            ->where('memo_id', $memo->id_memo)
            ->where('source', DisposisiMemo::SOURCE_MASUK)
            ->first();
    }

    protected function resolveShowPageContext(string $context): array
    {
        $contexts = [
            'masuk' => [
                'title' => 'Memorandum Masuk',
                'heading' => 'Detail Memorandum Masuk',
                'breadcrumbs' => [
                    ['label' => 'Home', 'url' => route('dashboard')],
                    ['label' => 'Memorandum'],
                    ['label' => 'Memorandum Masuk', 'url' => route('memorandum.masuk')],
                    ['label' => 'Detail'],
                ],
            ],
            'keluar' => [
                'title' => 'Memorandum Keluar',
                'heading' => 'Detail Memorandum Keluar',
                'breadcrumbs' => [
                    ['label' => 'Home', 'url' => route('dashboard')],
                    ['label' => 'Memorandum'],
                    ['label' => 'Memorandum Keluar', 'url' => route('memorandum.keluar')],
                    ['label' => 'Detail'],
                ],
            ],
            'tembusan' => [
                'title' => 'Tembusan Memorandum',
                'heading' => 'Detail Tembusan Memorandum',
                'breadcrumbs' => [
                    ['label' => 'Home', 'url' => route('dashboard')],
                    ['label' => 'Memorandum'],
                    ['label' => 'Tembusan', 'url' => route('memorandum.tembusan')],
                    ['label' => 'Detail'],
                ],
            ],
            'disposisi_masuk' => [
                'title' => 'Disposisi Masuk Memorandum',
                'heading' => 'Detail Disposisi Masuk Memorandum',
                'breadcrumbs' => [
                    ['label' => 'Home', 'url' => route('dashboard')],
                    ['label' => 'Memorandum'],
                    ['label' => 'Disposisi Masuk', 'url' => route('memorandum.disposisi.masuk')],
                    ['label' => 'Detail'],
                ],
            ],
            'disposisi_keluar' => [
                'title' => 'Disposisi Keluar Memorandum',
                'heading' => 'Detail Disposisi Keluar Memorandum',
                'breadcrumbs' => [
                    ['label' => 'Home', 'url' => route('dashboard')],
                    ['label' => 'Memorandum'],
                    ['label' => 'Disposisi Keluar', 'url' => route('memorandum.disposisi.keluar')],
                    ['label' => 'Detail'],
                ],
            ],
            'tembusan_disposisi' => [
                'title' => 'Tembusan Disposisi Memorandum',
                'heading' => 'Detail Tembusan Disposisi Memorandum',
                'breadcrumbs' => [
                    ['label' => 'Home', 'url' => route('dashboard')],
                    ['label' => 'Memorandum'],
                    ['label' => 'Tembusan Disposisi', 'url' => route('memorandum.tembusan.disposisi')],
                    ['label' => 'Detail'],
                ],
            ],
            'persetujuan' => [
                'title' => 'Persetujuan Memorandum',
                'heading' => 'Detail Persetujuan Memorandum',
                'breadcrumbs' => [
                    ['label' => 'Home', 'url' => route('dashboard')],
                    ['label' => 'Kotak Proses'],
                    ['label' => 'Memorandum'],
                    ['label' => 'Persetujuan', 'url' => route('memorandum.pemeriksa')],
                    ['label' => 'Detail'],
                ],
            ],
            'finalisasi' => [
                'title' => 'Finalisasi Memorandum',
                'heading' => 'Detail Finalisasi Memorandum',
                'breadcrumbs' => [
                    ['label' => 'Home', 'url' => route('dashboard')],
                    ['label' => 'Kotak Proses'],
                    ['label' => 'Memorandum'],
                    ['label' => 'Finalisasi', 'url' => route('memorandum.penandatangan')],
                    ['label' => 'Detail'],
                ],
            ],
            'status' => [
                'title' => 'Status Memorandum',
                'heading' => 'Detail Status Memorandum',
                'breadcrumbs' => [
                    ['label' => 'Home', 'url' => route('dashboard')],
                    ['label' => 'Kotak Proses'],
                    ['label' => 'Memorandum'],
                    ['label' => 'Status', 'url' => route('memorandum.status')],
                    ['label' => 'Detail'],
                ],
            ],
            'draft' => [
                'title' => 'Draft Memorandum',
                'heading' => 'Detail Draft Memorandum',
                'breadcrumbs' => [
                    ['label' => 'Home', 'url' => route('dashboard')],
                    ['label' => 'Kotak Proses'],
                    ['label' => 'Memorandum'],
                    ['label' => 'Draft', 'url' => route('kotakproses.memorandum.draft')],
                    ['label' => 'Detail'],
                ],
            ],
        ];

        return $contexts[$context] ?? $contexts['draft'];
    }

    private function dispatchMemorandumNotificationRefresh(Memo $memo): void
    {
        if (! config('sipadi.realtime_enabled', false)) {
            return;
        }

        foreach ($this->memoNotificationAudienceIds($memo) as $targetUserId) {
            rescue(static fn () => event(new MemorandumNotificationUpdated($targetUserId)), report: false);
        }
    }

    private function normalizeMemoContext(string $context): string
    {
        $allowedContexts = [
            'draft',
            'masuk',
            'keluar',
            'tembusan',
            'tembusan_disposisi',
            'disposisi_keluar',
            'persetujuan',
            'finalisasi',
            'status',
        ];

        return in_array($context, $allowedContexts, true) ? $context : 'draft';
    }

    protected function memoDetailUrlForContext(Memo $memo, string $context): string
    {
        $routeName = match ($context) {
            'masuk' => 'memorandum.masuk.show',
            'keluar' => 'memorandum.keluar.show',
            'tembusan' => 'memorandum.tembusan.show',
            'tembusan_disposisi' => 'memorandum.tembusan.disposisi.show',
            'disposisi_keluar' => 'memorandum.disposisi.keluar.show',
            'persetujuan' => 'memorandum.persetujuan.show',
            'finalisasi' => 'memorandum.finalisasi.show',
            'status' => 'memorandum.status.show',
            default => 'kotakproses.memorandum.show',
        };

        return route($routeName, [
            'id' => $memo->id_memo,
            'tab' => 'tab-catatan',
        ]);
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

    private function isEligibleMemoPenandatangan(Karyawan $karyawan): bool
    {
        if (! $this->isEligibleMemoPemeriksa($karyawan)) {
            return false;
        }

        $jabatan = $karyawan->jabatan;

        $kodeJabatan = $jabatan->kodeJabatan
            ->first(static fn ($row) => (int) ($row->status_id ?? 0) === 1 && filled($row->kode_jabatan));

        return $kodeJabatan !== null;
    }

    private function isEligibleMemoPemeriksa(Karyawan $karyawan): bool
    {
        if ((int) ($karyawan->status_id ?? 0) !== 1) {
            return false;
        }

        if ($karyawan->isSuperAdmin()) {
            return false;
        }

        $jabatan = $karyawan->jabatan;
        $namaJabatan = trim((string) ($jabatan?->nama_jabatan ?? ''));

        if ($namaJabatan === '' || $namaJabatan === '-') {
            return false;
        }

        if (! $jabatan || (int) ($jabatan->status_id ?? 0) !== 1) {
            return false;
        }

        if (in_array(strtolower($namaJabatan), ['superadmin', 'super admin', 'non aktif'], true)) {
            return false;
        }

        return true;
    }

    private function isEligibleMemoAssignment(JabatanAssignment $assignment): bool
    {
        $karyawan = $assignment->karyawan;
        $jabatan = $assignment->jabatan;
        $assignmentType = $assignment->assignmentType;
        $namaJabatan = trim((string) ($jabatan?->nama_jabatan ?? ''));

        return (string) $assignment->status === JabatanAssignment::STATUS_AKTIF
            && $karyawan instanceof Karyawan
            && (int) ($karyawan->status_id ?? 0) === 1
            && ! $karyawan->isSuperAdmin()
            && $jabatan !== null
            && (int) ($jabatan->status_id ?? 0) === 1
            && $namaJabatan !== ''
            && $namaJabatan !== '-'
            && ! in_array(strtolower($namaJabatan), ['superadmin', 'super admin', 'non aktif'], true)
            && $assignmentType !== null
            && (int) ($assignmentType->id_assignment_type ?? 0) > 0
            && filled($assignmentType->code);
    }

    private function isEligibleMemoPenandatanganAssignment(JabatanAssignment $assignment): bool
    {
        if (! $this->isEligibleMemoAssignment($assignment)) {
            return false;
        }

        return $assignment->jabatan?->kodeJabatan?->contains(
            static fn ($kode): bool => (int) ($kode->status_id ?? 0) === 1 && filled($kode->kode_jabatan)
        ) === true;
    }

    private function activeMemoAssignmentById(int $assignmentId): JabatanAssignment
    {
        $assignment = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.kodeJabatan', 'jabatan.direktorat', 'karyawan.level'])
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        if (! $assignment instanceof JabatanAssignment || ! $this->isEligibleMemoAssignment($assignment)) {
            throw new \RuntimeException('Assignment jabatan aktif tidak ditemukan atau tidak valid.');
        }

        return $assignment;
    }

    private function resolveMemoPenandatanganKodeJabatanByAssignment(int $assignmentId): ?string
    {
        $assignment = JabatanAssignment::query()
            ->with(['jabatan.kodeJabatan', 'karyawan'])
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        if (! $assignment instanceof JabatanAssignment || ! $this->isEligibleMemoPenandatanganAssignment($assignment)) {
            return null;
        }

        $kodeJabatan = $assignment->jabatan?->kodeJabatan
            ?->first(static fn ($row) => (int) ($row->status_id ?? 0) === 1 && filled($row->kode_jabatan));

        $kode = trim((string) ($kodeJabatan->kode_jabatan ?? ''));

        return $kode !== '' ? $kode : null;
    }

    private function resolveMemoPenandatanganKodeJabatanForMemo(Memo $memo): ?string
    {
        $actors = $memo->relationLoaded('documentActors')
            ? $memo->documentActors
            : $memo->documentActors()->get();
        $signerAssignmentId = (int) $actors
            ->firstWhere('actor_role', \App\Models\DocumentActor::ROLE_SIGNER)
            ?->assignment_id;

        if ($signerAssignmentId > 0) {
            return $this->resolveMemoPenandatanganKodeJabatanByAssignment($signerAssignmentId);
        }

        return $this->resolveMemoPenandatanganKodeJabatan((int) $memo->penandatangan_id);
    }

    private function resolveMemoPenandatanganKodeJabatan(int $penandatanganId): ?string
    {
        if ($penandatanganId <= 0) {
            return null;
        }

        $penandatangan = Karyawan::with(['jabatan.kodeJabatan', 'level'])
            ->where('id_karyawan', $penandatanganId)
            ->first();

        if (! $penandatangan instanceof Karyawan || ! $this->isEligibleMemoPenandatangan($penandatangan)) {
            return null;
        }

        $kodeJabatan = $penandatangan->jabatan?->kodeJabatan
            ?->first(static fn ($row) => (int) ($row->status_id ?? 0) === 1 && filled($row->kode_jabatan));

        $kode = trim((string) ($kodeJabatan->kode_jabatan ?? ''));

        return $kode !== '' ? $kode : null;
    }

    /**
     * @return array{0:int,1:string,2:string}
     */
    public function prepareMemoDisposisiHistory(Memo $memo, ?int $disposisiMemoId = null): Collection
    {
        $allHeaders = DisposisiMemo::query()
            ->where('memo_id', $memo->id_memo)
            ->where(function ($query): void {
                $query
                    ->whereHas('detail')
                    ->orWhereHas('tembusanDisposisiMemo');
            })
            ->with($this->memoDisposisiHistoryHeaderRelations())
            ->orderBy('created_at')
            ->orderBy('id_disposisi_memo')
            ->get();

        // Keep the complete memo history available for matching tembusan
        // follow-ups, while optionally narrowing only the rendered rows.
        $headers = $allHeaders
            ->when($disposisiMemoId !== null, fn (Collection $headers): Collection => $headers
                ->filter(fn (DisposisiMemo $header): bool => (int) $header->id_disposisi_memo === $disposisiMemoId)
                ->values())
            ->filter(function (DisposisiMemo $header) use ($allHeaders, $disposisiMemoId): bool {
                if ($disposisiMemoId !== null) {
                    return true;
                }

                return (string) $header->source !== DisposisiMemo::SOURCE_TEMBUSAN
                    || ! $this->isMemoTembusanFollowUpHeader($header, $allHeaders);
            })
            ->values();

        $allTembusanRows = $allHeaders
            ->flatMap(fn (DisposisiMemo $header): Collection => collect($header->tembusanDisposisiMemo ?? []))
            ->values();

        $followUpHeaders = DisposisiMemo::query()
            ->where('memo_id', $memo->id_memo)
            ->where('status', 'aktif')
            ->where(function ($query): void {
                $query
                    ->whereHas('detail')
                    ->orWhereHas('tembusanDisposisiMemo');
            })
            ->with([
                'detail.perintah',
                'detail.kepada.jabatan',
                'detail.kepada.jabatanAssignments.assignmentType',
                'detail.kepada.jabatanAssignments.jabatan',
                'pembuat.jabatan',
                'pembuat.jabatanAssignments.assignmentType',
                'pembuat.jabatanAssignments.jabatan',
                'tembusanDisposisiMemo.karyawan.jabatan',
                'tembusanDisposisiMemo.karyawan.jabatanAssignments.assignmentType',
                'tembusanDisposisiMemo.karyawan.jabatanAssignments.jabatan',
                'tembusanDisposisiMemo.assignment.assignmentType',
                'tembusanDisposisiMemo.assignment.jabatan',
                'tembusanDisposisiMemo.perintah',
            ])
            ->orderBy('created_at')
            ->orderBy('id_disposisi_memo')
            ->get();

        $followUpHeadersByKey = $followUpHeaders
            ->sortByDesc('id_disposisi_memo')
            ->groupBy(function (DisposisiMemo $disposisiMemo): string {
                $assignmentId = (int) data_get($disposisiMemo->assignment_snapshot, 'assignment_id', 0);

                return (int) $disposisiMemo->dibuat_oleh.':'.$assignmentId.':'.(string) $disposisiMemo->source;
            })
            ->map(static fn (Collection $headers): ?DisposisiMemo => $headers->sortByDesc('id_disposisi_memo')->first())
            ->filter();

        $history = $headers->flatMap(function (DisposisiMemo $header): Collection {
            $directHistory = collect($header->detail ?? [])
                ->map(function (DisposisiDetail $detail) use ($header): DisposisiDetail {
                    $detail->setRelation('disposisiMemo', $header);

                    return $detail;
                })
                ->sortBy(fn (DisposisiDetail $detail): array => [
                    $detail->created_at?->getTimestamp() ?? PHP_INT_MAX,
                    (int) $detail->id_detail,
                ])
                ->values();

            $tembusanRows = collect($header->tembusanDisposisiMemo ?? [])
                ->sortBy(fn (TembusanDisposisiMemo $tembusan): array => [
                    $tembusan->created_at?->getTimestamp() ?? PHP_INT_MAX,
                    (int) $tembusan->id_tembusan_disposisi_memo,
                ])
                ->values();
            $tembusanHistory = $tembusanRows
                ->map(function (TembusanDisposisiMemo $tembusan) use ($header): DisposisiDetail {
                    $historyDetail = $this->memoTembusanHistoryDetail($header, $tembusan);

                    return $historyDetail;
                });

            return $directHistory->concat($tembusanHistory)->values();
        })->values();

        return DisposisiDetail::applyPerRowPerintahHistory(
            $history->map(function (DisposisiDetail $historyDetail) use ($followUpHeaders, $followUpHeadersByKey, $allTembusanRows): DisposisiDetail {
                if ((bool) $historyDetail->getAttribute('is_tembusan_history')) {
                    $tembusan = $historyDetail->getAttribute('tembusan_history_row');
                    $followUpHeader = $tembusan instanceof TembusanDisposisiMemo
                        ? $this->memoTembusanFollowUpHeader(
                            $tembusan,
                            $followUpHeaders,
                            (int) ($historyDetail->disposisi_memo_id ?? 0),
                            $allTembusanRows
                        )
                        : null;

                    $historyDetail->setAttribute('history_read', $historyDetail->dilihat_tembusan_at !== null);
                    $historyDetail->setAttribute('history_disposition_done', $followUpHeader instanceof DisposisiMemo);
                    $historyDetail->setAttribute('history_responded_at', null);
                    $historyDetail->setAttribute('follow_up_disposisi_memo', $followUpHeader);

                    return $historyDetail;
                }

                $historyRecipientId = (int) ($historyDetail->kepada_id ?? 0);
                $historyRecipientAssignmentId = (int) data_get($historyDetail->kepada_assignment_snapshot, 'assignment_id', 0);
                $historySource = (string) ($historyDetail->disposisiMemo?->source ?? DisposisiMemo::SOURCE_MASUK);
                $historyFollowUpKey = $historyRecipientId.':'.$historyRecipientAssignmentId.':'.$historySource;
                $historyRead = $historyDetail->dilihat_penerima_at !== null;
                $followUpHeader = $historyRecipientId > 0
                    ? ($followUpHeadersByKey[$historyFollowUpKey]
                        ?? $followUpHeadersByKey[$historyRecipientId.':0:'.$historySource]
                        ?? null)
                    : null;
                $sudahMembuatDisposisiLanjutan = $followUpHeader instanceof DisposisiMemo;

                $historyDetail->setAttribute('history_read', $historyRead);
                $historyDetail->setAttribute(
                    'sudah_membuat_disposisi_lanjutan',
                    $sudahMembuatDisposisiLanjutan
                );
                $historyDetail->setAttribute(
                    'history_disposition_done',
                    $sudahMembuatDisposisiLanjutan
                        || (string) $historyDetail->status === 'selesai'
                        || filled($historyDetail->tanggapan)
                );
                $historyDetail->setAttribute(
                    'history_responded_at',
                    $this->resolveHistoryRespondedAt($historyDetail)
                );

                return $historyDetail;
            })
        );
    }

    /**
     * Make a CC row look like a history detail so the existing timeline
     * contract can render primary recipients and CC recipients uniformly.
     */
    private function memoTembusanHistoryDetail(
        DisposisiMemo $header,
        TembusanDisposisiMemo $tembusan
    ): DisposisiDetail {
        $createdAt = $header->created_at ?? $tembusan->created_at;
        $tanggal = $header->tanggal_mulai?->toDateString()
            ?? $header->created_at?->toDateString()
            ?? $tembusan->created_at?->toDateString();
        $perintahItems = $tembusan->perintahDisposisiItems();
        $perintahIds = filled($tembusan->perintah_id) ? [(int) $tembusan->perintah_id] : [];

        $historyDetail = new DisposisiDetail;
        $historyDetail->forceFill([
            'disposisi_memo_id' => (int) $header->id_disposisi_memo,
            'dari_id' => (int) $header->dibuat_oleh,
            'dari_jabatan_id' => $header->dibuat_oleh_jabatan_id,
            'dari_nama_snapshot' => $header->nama_snapshot,
            'dari_jabatan_snapshot' => $header->jabatan_snapshot,
            'dari_assignment_snapshot' => $header->assignment_snapshot ?? [],
            'kepada_id' => (int) $tembusan->id_karyawan,
            'kepada_jabatan_id' => $tembusan->jabatan_id,
            'kepada_nama_snapshot' => $tembusan->nama_snapshot,
            'kepada_jabatan_snapshot' => $tembusan->jabatan_snapshot,
            'kepada_assignment_snapshot' => $tembusan->assignment_snapshot ?? [],
            'dilihat_tembusan_at' => $tembusan->dilihat_tembusan_at,
            'perintah_id' => $tembusan->perintah_id,
            'catatan' => DisposisiDetail::buildCatatanPayload($perintahIds, $perintahItems, null),
            'tanggal' => $tanggal,
            'created_at' => $createdAt,
            'updated_at' => $tembusan->updated_at ?? $createdAt,
        ]);
        $historyDetail->setRelation('disposisiMemo', $header);
        $historyDetail->setRelation('dari', $header->pembuat);
        $historyDetail->setRelation('kepada', $tembusan->karyawan);
        $historyDetail->setRelation('perintah', $tembusan->perintah);
        $historyDetail->setAttribute('is_tembusan_history', true);
        $historyDetail->setAttribute('tembusan_history_row', $tembusan);

        return $historyDetail;
    }

    private function memoTembusanFollowUpHeader(
        TembusanDisposisiMemo $tembusan,
        Collection $followUpHeaders,
        int $parentHeaderId,
        ?Collection $allTembusanRows = null
    ): ?DisposisiMemo {
        $employeeId = (int) ($tembusan->id_karyawan ?? 0);
        $assignmentId = (int) ($tembusan->assignment_id ?? 0);
        $jabatanId = (int) ($tembusan->jabatan_id ?? 0);
        $tembusanCreatedAt = $tembusan->created_at?->getTimestamp() ?? 0;
        $tembusanKey = [
            $tembusanCreatedAt,
            (int) $tembusan->id_tembusan_disposisi_memo,
        ];

        $sameRecipientAssignment = static function (TembusanDisposisiMemo $row) use ($employeeId, $assignmentId, $jabatanId): bool {
            if ((int) $row->id_karyawan !== $employeeId) {
                return false;
            }

            if ($assignmentId > 0) {
                return (int) ($row->assignment_id ?? 0) === $assignmentId;
            }

            return (int) ($row->assignment_id ?? 0) <= 0
                && ((int) ($row->jabatan_id ?? 0) <= 0
                    || (int) ($row->jabatan_id ?? 0) === $jabatanId);
        };

        // When the same assignment receives multiple tembusan rows, a follow-up
        // belongs to the nearest row before the next occurrence.
        $nextTembusan = collect($allTembusanRows ?? [$tembusan])
            ->filter(fn ($row): bool => $row instanceof TembusanDisposisiMemo && $sameRecipientAssignment($row))
            ->filter(function (TembusanDisposisiMemo $row) use ($tembusan, $tembusanKey): bool {
                if ((int) $row->id_tembusan_disposisi_memo === (int) $tembusan->id_tembusan_disposisi_memo) {
                    return false;
                }

                $rowCreatedAt = $row->created_at?->getTimestamp() ?? 0;

                $rowKey = [
                    $rowCreatedAt,
                    (int) $row->id_tembusan_disposisi_memo,
                ];

                return ($rowKey <=> $tembusanKey) > 0;
            })
            ->sortBy(fn (TembusanDisposisiMemo $row): array => [
                $row->created_at?->getTimestamp() ?? PHP_INT_MAX,
                (int) $row->id_tembusan_disposisi_memo,
            ])
            ->first();
        $nextTembusanKey = $nextTembusan instanceof TembusanDisposisiMemo
            ? [
                $nextTembusan->created_at?->getTimestamp() ?? 0,
                (int) $nextTembusan->id_tembusan_disposisi_memo,
            ]
            : null;

        return $followUpHeaders
            ->filter(function ($candidate) use ($employeeId, $assignmentId, $jabatanId, $parentHeaderId): bool {
                if (
                    ! $candidate instanceof DisposisiMemo
                    || (int) $candidate->dibuat_oleh !== $employeeId
                    || (string) $candidate->source !== DisposisiMemo::SOURCE_TEMBUSAN
                    || (int) $candidate->id_disposisi_memo === $parentHeaderId
                ) {
                    return false;
                }

                $candidateAssignmentId = (int) data_get($candidate->assignment_snapshot, 'assignment_id', 0);

                if ($assignmentId > 0) {
                    return $candidateAssignmentId === $assignmentId
                        || ($candidateAssignmentId <= 0
                            && $jabatanId > 0
                            && (int) $candidate->dibuat_oleh_jabatan_id === $jabatanId);
                }

                return $candidateAssignmentId <= 0
                    && ($jabatanId <= 0 || (int) $candidate->dibuat_oleh_jabatan_id === $jabatanId);
            })
            ->filter(function (DisposisiMemo $candidate) use ($tembusanKey, $nextTembusanKey): bool {
                $candidateKey = [
                    $candidate->created_at?->getTimestamp() ?? 0,
                    (int) $candidate->id_disposisi_memo,
                ];

                return ($candidateKey <=> $tembusanKey) >= 0
                    && ($nextTembusanKey === null || ($candidateKey <=> $nextTembusanKey) < 0);
            })
            ->sortBy(fn (DisposisiMemo $candidate): array => [
                $candidate->created_at?->getTimestamp() ?? PHP_INT_MAX,
                (int) $candidate->id_disposisi_memo,
            ])
            ->first();
    }

    /**
     * Match a CC disposition with the follow-up created by that same
     * employee and assignment in the tembusan workflow.
     */
    private function memoTembusanFollowUpRows(
        DisposisiDetail $historyDetail,
        Collection $followUpHeaders,
        ?Collection $allTembusanRows = null
    ): Collection {
        $parentHeaderId = (int) ($historyDetail->disposisi_memo_id ?? 0);

        return collect($historyDetail->disposisiMemo?->tembusanDisposisiMemo ?? [])
            ->map(function (TembusanDisposisiMemo $tembusan) use ($followUpHeaders, $parentHeaderId, $allTembusanRows): TembusanDisposisiMemo {
                $followUpHeader = $this->memoTembusanFollowUpHeader(
                    $tembusan,
                    $followUpHeaders,
                    $parentHeaderId,
                    $allTembusanRows
                );

                $tembusan->setAttribute('follow_up_disposisi_memo', $followUpHeader);
                $tembusan->setAttribute(
                    'follow_up_disposition_done',
                    $followUpHeader instanceof DisposisiMemo
                );

                return $tembusan;
            });
    }

    private function memoDisposisiHistoryRelations(): array
    {
        return [
            'dari.jabatan',
            'dari.jabatanAssignments.assignmentType',
            'dari.jabatanAssignments.jabatan',
            'disposisiMemo.pembuat.jabatan',
            'disposisiMemo.pembuat.jabatanAssignments.assignmentType',
            'disposisiMemo.pembuat.jabatanAssignments.jabatan',
            'disposisiMemo.detail.perintah',
            'kepada.jabatan',
            'kepada.jabatanAssignments.assignmentType',
            'kepada.jabatanAssignments.jabatan',
            'perintah',
            'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatan',
            'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatanAssignments.assignmentType',
            'disposisiMemo.tembusanDisposisiMemo.karyawan.jabatanAssignments.jabatan',
            'disposisiMemo.tembusanDisposisiMemo.assignment.assignmentType',
            'disposisiMemo.tembusanDisposisiMemo.assignment.jabatan',
        ];
    }

    private function memoDisposisiHistoryHeaderRelations(): array
    {
        return [
            'detail.dari.jabatan',
            'detail.dari.jabatanAssignments.assignmentType',
            'detail.dari.jabatanAssignments.jabatan',
            'detail.kepada.jabatan',
            'detail.kepada.jabatanAssignments.assignmentType',
            'detail.kepada.jabatanAssignments.jabatan',
            'detail.perintah',
            'pembuat.jabatan',
            'pembuat.jabatanAssignments.assignmentType',
            'pembuat.jabatanAssignments.jabatan',
            'tembusanDisposisiMemo.karyawan.jabatan',
            'tembusanDisposisiMemo.karyawan.jabatanAssignments.assignmentType',
            'tembusanDisposisiMemo.karyawan.jabatanAssignments.jabatan',
            'tembusanDisposisiMemo.assignment.assignmentType',
            'tembusanDisposisiMemo.assignment.jabatan',
            'tembusanDisposisiMemo.perintah',
            'urgensiDisposisi',
        ];
    }

    private function isMemoTembusanFollowUpHeader(DisposisiMemo $candidate, Collection $headers): bool
    {
        $candidateCreatedAt = $candidate->created_at?->getTimestamp() ?? 0;

        return $headers
            ->filter(fn (DisposisiMemo $parent): bool => (int) $parent->id_disposisi_memo !== (int) $candidate->id_disposisi_memo)
            ->flatMap(fn (DisposisiMemo $parent): Collection => collect($parent->tembusanDisposisiMemo ?? []))
            ->contains(function (TembusanDisposisiMemo $tembusan) use ($candidate, $candidateCreatedAt): bool {
                if ((int) $tembusan->id_karyawan !== (int) $candidate->dibuat_oleh) {
                    return false;
                }

                $tembusanAssignmentId = (int) ($tembusan->assignment_id ?? 0);
                $candidateAssignmentId = (int) data_get($candidate->assignment_snapshot, 'assignment_id', 0);
                $sameAssignment = $tembusanAssignmentId > 0
                    ? $candidateAssignmentId === $tembusanAssignmentId
                    : $candidateAssignmentId <= 0
                        && ((int) ($tembusan->jabatan_id ?? 0) <= 0
                            || (int) $candidate->dibuat_oleh_jabatan_id === (int) $tembusan->jabatan_id);

                if (! $sameAssignment) {
                    return false;
                }

                $parentCreatedAt = $tembusan->created_at?->getTimestamp() ?? 0;

                return $candidateCreatedAt >= $parentCreatedAt;
            });
    }

    private function resolveHistoryRespondedAt(DisposisiDetail $detail): ?\Illuminate\Support\Carbon
    {
        if (! filled($detail->tanggapan) || ! $detail->updated_at || ! $detail->created_at) {
            return null;
        }

        return $detail->updated_at->gt($detail->created_at)
            ? $detail->updated_at
            : null;
    }

    public function canEditMemoMetadata(Memo $memo): bool
    {
        $allowedCreatorIds = $this->allowedMonitoringActorIdsForSecretary(Auth::user());
        if (! in_array((int) $memo->pembuat_id, $allowedCreatorIds, true)) {
            return false;
        }

        $status = (string) $memo->status_memo;
        if (in_array($status, [Memo::STATUS_SELESAI, Memo::STATUS_BATAL, Memo::STATUS_FINAL_DIBATALKAN], true)) {
            return false;
        }

        // Selama penandatangan belum menyetujui (status belum selesai dan belum batal),
        // pembuat memo berhak melakukan perbaikan/perubahan metadata dan isi memo.
        return in_array($status, [
            Memo::STATUS_DRAFT,
            Memo::STATUS_REVISI,
            Memo::STATUS_MENUNGGU_PERSETUJUAN,
            Memo::STATUS_MENUNGGU_TTD,
            'dikirim',
            'revisi_ttd',
            'menunggu_penandatangan',
        ], true);
    }

    private function abortIfMemoMetadataLocked(Memo $memo): void
    {
        if (! $this->canEditMemoMetadata($memo)) {
            throw new \RuntimeException(self::MEMO_EDIT_LOCKED_WARNING);
        }
    }
}
