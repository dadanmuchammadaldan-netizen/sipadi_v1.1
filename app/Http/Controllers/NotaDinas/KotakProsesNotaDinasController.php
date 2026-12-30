<?php

namespace App\Http\Controllers\NotaDinas;

use App\Exports\ArrayExport;
use App\Http\Controllers\Kotakproses\MemorandumController as BaseMemorandumController;
use App\Models\FileMemo;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\KodeJabatan;
use App\Models\Memo;
use App\Models\MemoApproval;
use App\Models\NotaDinas\NotaDinas;
use App\Services\NotaDinas\PreviewNomorNotaDinas;
use App\Services\StoragePathService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use ZipArchive;

class KotakProsesNotaDinasController extends BaseMemorandumController
{
    private const MAX_REKAP_ZIP_ITEMS = 150;

    protected function documentLabel(): string
    {
        return 'Nota Dinas';
    }

    protected function statusRouteName(): string
    {
        return 'nota-dinas.status';
    }

    protected function showRouteName(): string
    {
        return 'nota-dinas.status.show';
    }

    protected function draftShowRouteName(): string
    {
        return 'kotakproses.notadinas.show';
    }

    protected function editIsiRouteName(): string
    {
        return 'kotakproses.notadinas.edit-isi';
    }

    protected function lampiranPreviewRouteName(): string
    {
        return 'kotakproses.notadinas.lampiran.preview';
    }

    protected function memoContextFallbackRoute(string $context): string
    {
        return match ($context) {
            'masuk' => 'nota-dinas.masuk',
            'keluar' => 'nota-dinas.keluar',
            'tembusan', 'tembusan_disposisi' => 'nota-dinas.tembusan',
            'disposisi_masuk' => 'nota-dinas.disposisi.masuk',
            'disposisi_keluar' => 'nota-dinas.disposisi.keluar',
            'status' => 'nota-dinas.status',
            'persetujuan' => 'nota-dinas.pemeriksa',
            'finalisasi' => 'nota-dinas.penandatangan',
            default => 'kotakproses.notadinas.draft',
        };
    }

    protected function memoDetailUrlForContext(\App\Models\Memo $memo, string $context): string
    {
        $routeName = match ($context) {
            'masuk' => 'nota-dinas.masuk.show',
            'keluar' => 'nota-dinas.keluar.show',
            'tembusan', 'tembusan_disposisi' => 'nota-dinas.tembusan.show',
            'disposisi_keluar' => 'nota-dinas.disposisi.keluar.show',
            'persetujuan' => 'nota-dinas.persetujuan.show',
            'finalisasi' => 'nota-dinas.finalisasi.show',
            'status' => 'nota-dinas.status.show',
            default => 'kotakproses.notadinas.show',
        };

        return route($routeName, [
            'id' => $memo->id_memo,
            'tab' => 'tab-catatan',
        ]);
    }

    /**
     * Konteks halaman detail Nota Dinas (judul + breadcrumb) tanpa menyentuh route Memorandum.
     *
     * @return array{title: string, heading: string, breadcrumbs: list<array<string, string>>}
     */
    protected function resolveShowPageContext(string $context): array
    {
        // [judul, grup breadcrumb, label daftar, route daftar]
        $config = [
            'masuk' => ['Nota Dinas Masuk', ['Nota Dinas'], 'Nota Dinas Masuk', 'nota-dinas.masuk'],
            'keluar' => ['Nota Dinas Keluar', ['Nota Dinas'], 'Nota Dinas Keluar', 'nota-dinas.keluar'],
            'tembusan' => ['Tembusan Nota Dinas', ['Nota Dinas'], 'Tembusan', 'nota-dinas.tembusan'],
            'tembusan_disposisi' => ['Tembusan Disposisi Nota Dinas', ['Nota Dinas'], 'Tembusan', 'nota-dinas.tembusan'],
            'disposisi_masuk' => ['Disposisi Masuk Nota Dinas', ['Nota Dinas'], 'Disposisi Masuk', 'nota-dinas.disposisi.masuk'],
            'disposisi_keluar' => ['Disposisi Keluar Nota Dinas', ['Nota Dinas'], 'Disposisi Keluar', 'nota-dinas.disposisi.keluar'],
            'persetujuan' => ['Persetujuan Nota Dinas', ['Kotak Proses', 'Nota Dinas'], 'Persetujuan', 'nota-dinas.pemeriksa'],
            'finalisasi' => ['Finalisasi Nota Dinas', ['Kotak Proses', 'Nota Dinas'], 'Finalisasi', 'nota-dinas.penandatangan'],
            'status' => ['Status Nota Dinas', ['Kotak Proses', 'Nota Dinas'], 'Status', 'nota-dinas.status'],
            'draft' => ['Draft Nota Dinas', ['Kotak Proses', 'Nota Dinas'], 'Draft', 'kotakproses.notadinas.draft'],
        ];

        [$title, $groups, $listLabel, $listRoute] = $config[$context] ?? $config['draft'];

        $breadcrumbs = [['label' => 'Home', 'url' => route('dashboard')]];
        foreach ($groups as $group) {
            $breadcrumbs[] = ['label' => $group];
        }
        $breadcrumbs[] = ['label' => $listLabel, 'url' => route($listRoute)];
        $breadcrumbs[] = ['label' => 'Detail'];

        return [
            'title' => $title,
            'heading' => 'Detail '.$title,
            'breadcrumbs' => $breadcrumbs,
        ];
    }

    public function draft()
    {
        /** @var Karyawan $user */
        $user = Auth::user();
        $allowedAssignmentIds = NotaDinas::allowedAssignmentIdsForUser($user);

        if (request()->ajax()) {
            return response()->json($this->buildNotaDinasDraftData(request(), $user, $allowedAssignmentIds, true));
        }

        $draftData = $this->buildNotaDinasDraftData(request(), $user, $allowedAssignmentIds, false);

        return view('nota_dinas.kotakproses.draft', [
            'initialRows' => $draftData['data'],
            'recordsTotal' => $draftData['recordsTotal'],
            'recordsFiltered' => $draftData['recordsFiltered'],
        ]);
    }

    /**
     * @param  list<int>  $allowedAssignmentIds
     * @return array<string, mixed>
     */
    private function buildNotaDinasDraftData(Request $request, Karyawan $user, array $allowedAssignmentIds, bool $isAjax = false): array
    {
        $baseQuery = NotaDinas::query()
            ->whereIn('status_memo', [NotaDinas::STATUS_DRAFT, NotaDinas::STATUS_REVISI])
            ->with(['documentActors'])
            ->when(! $user->isSuperAdmin(), static function ($query) use ($allowedAssignmentIds): void {
                if ($allowedAssignmentIds === []) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->where(static function ($q) use ($allowedAssignmentIds): void {
                    $q->whereIn('pembuat_assignment_id', $allowedAssignmentIds)
                        ->orWhereIn('pemeriksa_assignment_id', $allowedAssignmentIds)
                        ->orWhereIn('penandatangan_assignment_id', $allowedAssignmentIds);
                });
            });

        $recordsTotal = (clone $baseQuery)->count();
        $query = clone $baseQuery;

        $searchValue = trim((string) $request->input('search.value', ''));
        if ($searchValue !== '') {
            $query->where(static function ($q) use ($searchValue): void {
                $q->where('perihal', 'like', "%{$searchValue}%")
                    ->orWhere('nomor_memo', 'like', "%{$searchValue}%");
            });
        }

        $recordsFiltered = (clone $query)->count();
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
            'data' => $data->map(static function (NotaDinas $row): array {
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

                $previewNomor = PreviewNomorNotaDinas::makeForNotaDinas($row);
                $nomorHtml = '<div class="text-muted small">'.$previewNomor.'</div>'
                    .'<div class="text-danger small">No. Nota Dinas didapat setelah penandatangan menyetujui</div>';

                $actionHtml = '<div class="memo-action-stack">'
                    .'<a href="'.route('kotakproses.notadinas.show', ['id' => $row->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($row->nomor_memo)]).'" class="btn btn-info btn-sm" title="Detail Nota Dinas">'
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

    public function show(HttpRequest $request, int $id): \Illuminate\View\View|\Illuminate\Http\RedirectResponse
    {
        // Pastikan hanya dokumen ND yang boleh diakses melalui endpoint Nota Dinas
        NotaDinas::where('id_memo', $id)->firstOrFail();

        return parent::show($request, $id);
    }

    public function cetakPdf(int $id)
    {
        $notaDinas = NotaDinas::with([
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
            'lampiran',
            'disposisiDetail.perintah',
        ])->findOrFail($id);

        abort_unless(
            $notaDinas->canBePrintedBy(Auth::user()),
            403,
            'Anda tidak memiliki akses untuk melihat Nota Dinas ini.'
        );

        $pdf = Pdf::loadView(
            'nota_dinas.pdf.cetak_nota_dinas',
            ['memo' => $notaDinas]
        )->setPaper('A4', 'portrait');

        $filename = in_array((string) $notaDinas->status_memo, [NotaDinas::STATUS_SELESAI, NotaDinas::STATUS_FINAL_DIBATALKAN], true) && $notaDinas->nomor_memo
            ? 'nota-dinas-'.str_replace('/', '-', $notaDinas->nomor_memo).'.pdf'
            : 'nota-dinas-preview.pdf';

        return $pdf->stream($filename)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function cetakHistoryDisposisi(int $id)
    {
        $notaDinas = NotaDinas::with([
            'pembuat.jabatan',
            'pembuat.currentAssignment',
            'documentActors',
            'penerima.karyawan.jabatan',
            'penandatangan.karyawan.jabatan',
            'penandatanganAssignment.jabatan.kodeJabatan',
        ])->where('id_memo', $id)->firstOrFail();

        abort_unless($notaDinas->canBePrintedBy(Auth::user()), 403);

        $disposisiController = app(\App\Http\Controllers\Memorandum\DisposisiMemoController::class);
        $history = $disposisiController->prepareMemoDisposisiHistory($notaDinas);

        $pdf = Pdf::loadView(
            'kotakproses.memorandum.pdf.history-disposisi',
            [
                'memo' => $notaDinas,
                'history' => $history,
                'documentTitle' => 'Riwayat Disposisi Nota Dinas',
            ]
        );

        $filename = "history_disposisi_nd_{$notaDinas->id_memo}.pdf";

        try {
            $signerAssignment = $notaDinas->penandatanganAssignment
                ?? JabatanAssignment::with('jabatan.kodeJabatan')->find((int) ($notaDinas->penandatangan_assignment_id ?? 0));
            $directory = StoragePathService::targetNotaDinasDirectoryForAssignment(
                (int) $notaDinas->id_memo,
                $signerAssignment,
                $notaDinas->tanggal_memo,
                'disposisi'
            );
            $relativePath = $directory.'/'.$filename;
            $pdfOutput = $pdf->output();

            if (Storage::disk('public')->put($relativePath, $pdfOutput)) {
                FileMemo::updateOrCreate(
                    ['memo_id' => $notaDinas->id_memo, 'jenis_file' => 'history_disposisi'],
                    [
                        'nama_file' => $filename,
                        'path_file' => $relativePath,
                        'mime_type' => 'application/pdf',
                        'ukuran_file' => strlen($pdfOutput),
                        'created_by' => Auth::user()?->id_karyawan,
                    ]
                );
            }
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan PDF history disposisi Nota Dinas.', ['id' => $notaDinas->id_memo, 'error' => $e->getMessage()]);
        }

        return $pdf->stream($filename)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function status(Request $request)
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        if ($request->ajax()) {
            return response()->json($this->buildNotaDinasStatusData($request, $user));
        }

        $query = NotaDinas::query()
            ->visibleToStatus($user)
            ->orderByDesc('tanggal_memo')
            ->orderByDesc('id_memo')
            ->with([
                'pembuat:id_karyawan,nama_karyawan',
                'documentActors',
                'approval' => fn ($q) => $q->select('id', 'memo_id', 'role', 'urutan', 'karyawan_id', 'assignment_id', 'status'),
                'approval.karyawan:id_karyawan,nama_karyawan',
                'approval.assignment.jabatan',
                'approval.assignment.assignmentType',
                'penandatanganKaryawan.jabatanAssignments.jabatan',
                'penandatanganAssignment.jabatan.kodeJabatan',
                'penandatanganAssignment.assignmentType',
            ]);

        $this->applyStatusFilters($query, $request);
        $memos = $query->get();

        $kodeJabatanOptions = KodeJabatan::with('jabatan:id_jabatan,nama_jabatan')
            ->orderBy('kode_jabatan')
            ->get(['id_kodejabatan', 'kode_jabatan', 'pemilik_kode']);

        return view('nota_dinas.kotakproses.status', [
            'memos' => $memos,
            'kodeJabatanOptions' => $kodeJabatanOptions,
            'filterStatus' => trim((string) $request->query('filter_status', '')),
            'filterKodeJabatan' => trim((string) $request->query('filter_kode_jabatan', '')),
            'filterTanggalDari' => trim((string) $request->query('filter_tanggal_dari', '')),
            'filterTanggalSampai' => trim((string) $request->query('filter_tanggal_sampai', '')),
        ]);
    }

    public function exportStatusExcel(Request $request)
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $query = NotaDinas::with([
            'pembuat.jabatan',
            'approval.karyawan.jabatan',
            'approval.assignment.jabatan',
            'penandatanganAssignment.jabatan.kodeJabatan',
            'documentActors.assignment.jabatan',
        ])
            ->visibleToStatus($user)
            ->orderByDesc('tanggal_memo')
            ->orderByDesc('id_memo');

        $this->applyStatusFilters($query, $request);

        $rows = $this->mapStatusExcelRows($query->get());

        return Excel::download(
            new ArrayExport($rows, [
                'No', 'Tgl', 'No. Nota Dinas', 'Perihal', 'Status',
                'Pemeriksa', 'Status Pemeriksa', 'Penandatangan', 'Status TTD',
            ]),
            'status-nota-dinas-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function exportStatusZip(Request $request)
    {
        /** @var Karyawan $user */
        $user = Auth::user();

        $query = NotaDinas::with([
            'pembuat.jabatan',
            'penerima.karyawan.jabatan',
            'penerima.assignment.jabatan',
            'tembusanMemo.karyawan.jabatan',
            'tembusanMemo.assignment.jabatan',
            'pemeriksaKaryawan.jabatan',
            'penandatanganKaryawan.jabatan.kodeJabatan',
            'penandatanganAssignment.jabatan.kodeJabatan',
            'penandatanganAssignment.assignmentType',
            'approval.karyawan.jabatan',
            'approval.assignment.jabatan',
            'documentActors.assignment.jabatan',
            'fileMemo',
            'lampiran',
        ])
            ->visibleToStatus($user)
            ->orderByDesc('tanggal_memo')
            ->orderByDesc('id_memo');

        $this->applyStatusFilters($query, $request);
        $items = $query->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'Tidak ada Nota Dinas yang sesuai filter untuk diunduh.');
        }

        if ($items->count() > self::MAX_REKAP_ZIP_ITEMS) {
            return back()->with('error', 'Maksimal '.self::MAX_REKAP_ZIP_ITEMS.' Nota Dinas per sekali unduh Rekap ZIP. Silakan persempit filter tanggal atau kode jabatan.');
        }

        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $kodeFilter = trim((string) $request->query('filter_kode_jabatan', ''));
        $labelKode = $kodeFilter !== '' ? preg_replace('/[^A-Za-z0-9._-]/', '_', $kodeFilter) : 'Semua';
        $zipFilename = 'Rekap-NotaDinas_'.$labelKode.'_'.now()->format('Ymd-His').'.zip';
        $zipPath = $tempDir.DIRECTORY_SEPARATOR.$zipFilename;

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Gagal membuat arsip ZIP rekap Nota Dinas.');
        }

        foreach ($items as $nd) {
            $safeKodeJabatan = \App\Services\RekapZipService::extractKodeJabatan(
                $nd->penandatanganAssignment?->jabatan,
                'TANPA-KODE'
            );
            $tanggalLabel = $nd->tanggal_memo ? \Carbon\Carbon::parse($nd->tanggal_memo)->format('Y-m-d') : 'tanpa-tanggal';
            $rawNomor = $nd->nomor_memo ?: ('nd-'.$nd->id_memo);
            $safeNomor = preg_replace('/[^A-Za-z0-9._-]+/', '-', $rawNomor) ?: ('nd-'.$nd->id_memo);
            $docFolder = $safeKodeJabatan.'/'.$tanggalLabel.'_'.trim($safeNomor, '-').'/';

            $finalFile = $nd->fileMemo->firstWhere('jenis_file', 'final');
            $isNotaDinasFile = $finalFile !== null && str_starts_with((string) $finalFile->path_file, 'documents/nota-dinas/');
            $finalAbsolutePath = $isNotaDinasFile
                ? StoragePathService::resolveExistingAbsolutePath((string) $finalFile->path_file)
                : null;

            if ($finalAbsolutePath !== null && is_file($finalAbsolutePath)) {
                $zip->addFile($finalAbsolutePath, $docFolder.'Nota_Dinas_'.$safeNomor.'.pdf');
            } else {
                $pdf = Pdf::loadView('nota_dinas.pdf.cetak_nota_dinas', [
                    'memo' => $nd,
                    'isPreview' => $nd->status_memo !== Memo::STATUS_SELESAI,
                ])->setPaper('A4', 'portrait');
                $zip->addFromString($docFolder.'Nota_Dinas_'.$safeNomor.'.pdf', $pdf->output());
            }

            $lampiranRows = $nd->relationLoaded('lampiran') ? $nd->getRelation('lampiran') : $nd->lampiran()->get();
            foreach ($lampiranRows as $idx => $lampiran) {
                $lampiranPath = StoragePathService::resolveExistingAbsolutePath((string) $lampiran->path_file);
                if ($lampiranPath !== null && is_file($lampiranPath)) {
                    $baseName = basename((string) ($lampiran->nama_file ?: $lampiranPath));
                    $zip->addFile($lampiranPath, $docFolder.'Lampiran_'.($idx + 1).'_'.Str::limit($baseName, 80, ''));
                }
            }
        }

        $zip->close();

        return response()->download($zipPath, $zipFilename)->deleteFileAfterSend(true);
    }

    private function applyStatusFilters($query, Request $request): void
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

        $filterKodeJabatan = trim((string) $request->query('filter_kode_jabatan', ''));
        if ($filterKodeJabatan !== '') {
            $query->whereHas('penandatanganAssignment.jabatan.kodeJabatan', function ($q) use ($filterKodeJabatan): void {
                $q->where('kode_jabatan', $filterKodeJabatan);
            });
        }

        $filterTanggalDari = trim((string) $request->query('filter_tanggal_dari', ''));
        if ($filterTanggalDari !== '') {
            $query->whereDate('tanggal_memo', '>=', $filterTanggalDari);
        }

        $filterTanggalSampai = trim((string) $request->query('filter_tanggal_sampai', ''));
        if ($filterTanggalSampai !== '') {
            $query->whereDate('tanggal_memo', '<=', $filterTanggalSampai);
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, NotaDinas>  $items
     * @return array<int, array<int, mixed>>
     */
    private function mapStatusExcelRows($items): array
    {
        return $items->values()->map(static function (NotaDinas $nd, int $idx): array {
            $pemeriksa = $nd->approval->where('role', MemoApproval::ROLE_PEMERIKSA)->first();
            $penandatangan = $nd->approval->where('role', MemoApproval::ROLE_PENANDATANGAN)->first();

            return [
                $idx + 1,
                \Carbon\Carbon::parse($nd->tanggal_memo)->format('d-m-Y'),
                $nd->nomor_memo ?: PreviewNomorNotaDinas::makeForNotaDinas($nd),
                $nd->perihal,
                strtoupper((string) $nd->status_memo),
                $pemeriksa?->assignment?->displayJabatanLabel() ?: ($pemeriksa?->karyawan?->nama_karyawan ?: '-'),
                strtoupper((string) ($pemeriksa?->status ?? '-')),
                $nd->penandatanganAssignment?->displayJabatanLabel() ?: ($penandatangan?->karyawan?->nama_karyawan ?: '-'),
                strtoupper((string) ($penandatangan?->status ?? '-')),
            ];
        })->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildNotaDinasStatusData(Request $request, Karyawan $user): array
    {
        $baseQuery = NotaDinas::query()->visibleToStatus($user);
        $recordsTotal = (clone $baseQuery)->count();
        $query = clone $baseQuery;

        $filterStatus = trim((string) $request->input('filter_status', ''));
        if ($filterStatus !== '') {
            match ($filterStatus) {
                'draft' => $query->where('status_memo', Memo::STATUS_DRAFT),
                'revisi' => $query->whereIn('status_memo', [Memo::STATUS_REVISI, 'revisi_ttd', 'revisi_konseptor']),
                'menunggu_persetujuan' => $query->where('status_memo', Memo::STATUS_MENUNGGU_PERSETUJUAN),
                'menunggu_ttd' => $query->where('status_memo', Memo::STATUS_MENUNGGU_TTD),
                'selesai' => $query->where('status_memo', Memo::STATUS_SELESAI),
                'batal' => $query->whereIn('status_memo', [Memo::STATUS_BATAL, Memo::STATUS_FINAL_DIBATALKAN]),
                default => $query->where('status_memo', $filterStatus),
            };
        }

        $searchValue = trim((string) $request->input('search.value', ''));
        if ($searchValue !== '') {
            $query->where(static function ($q) use ($searchValue): void {
                $q->where('perihal', 'like', "%{$searchValue}%")
                    ->orWhere('nomor_memo', 'like', "%{$searchValue}%");
            });
        }

        $recordsFiltered = (clone $query)->count();
        $start = max(0, (int) $request->input('start', 0));
        $length = max(1, min(100, (int) $request->input('length', 10)));

        $items = $query->with([
            'documentActors.assignment.jabatan',
            'penandatanganAssignment.jabatan',
            'approval.assignment.jabatan',
            'approval.karyawan',
        ])
            ->orderByDesc('tanggal_memo')
            ->orderByDesc('id_memo')
            ->skip($start)
            ->take($length)
            ->get();

        $data = $items->map(static function (NotaDinas $nd): array {
            $tanggal = \Carbon\Carbon::parse($nd->tanggal_memo)->format('d-m-Y');
            $nomor = $nd->nomor_memo ?: PreviewNomorNotaDinas::makeForNotaDinas($nd);
            $badge = match ($nd->status_memo) {
                'draft' => ['Draft', 'badge-secondary'],
                'revisi' => ['Perlu Perbaikan', 'badge-danger'],
                'menunggu_persetujuan' => ['Menunggu Persetujuan', 'badge-warning'],
                'menunggu_ttd' => ['Menunggu TTD', 'badge-info'],
                'selesai' => ['Selesai', 'badge-success'],
                'batal', 'dibatalkan' => ['Batal', 'badge-dark'],
                default => [$nd->status_memo, 'badge-light'],
            };

            $action = '<a href="'.route('nota-dinas.status.show', $nd->id_memo).'" class="btn btn-info btn-sm" title="Detail Nota Dinas"><i class="fas fa-file-alt"></i></a>';

            return [
                'tanggal_html' => e($tanggal),
                'nomor_html' => e($nomor),
                'perihal' => e($nd->perihal),
                'status_html' => '<span class="badge '.$badge[1].'">'.e($badge[0]).'</span>',
                'action_html' => $action,
            ];
        })->values()->all();

        return [
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ];
    }
}
