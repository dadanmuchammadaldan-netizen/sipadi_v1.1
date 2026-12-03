<?php

namespace App\Http\Controllers\Arsip;

use App\Http\Controllers\Controller;
use App\Models\ArsipSipadi;
use App\Models\ArsipSipadiAkses;
use App\Models\ArsipSipadiFile;
use App\Models\Direktorat\Direktorat;
use App\Models\FileSurat;
use App\Models\Karyawan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Services\Arsip\ArsipAccessLogService;
use App\Services\Monitoring\UserActivityLogService;
use App\Services\StoragePathService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArsipSipadiController extends Controller
{
    private function resolveDirektoratName(string $direktorat): string
    {
        return ucwords(str_replace('-', ' ', $direktorat));
    }

    public function index()
    {
        $user = Auth::user();
        abort_unless($user instanceof Karyawan, 403);

        $visibleArchives = ArsipSipadi::query()
            ->selectRaw('direktorat_nama_snapshot as nama')
            ->selectRaw('direktorat_slug_snapshot as slug')
            ->selectRaw('COUNT(*) as jumlah')
            ->selectRaw('MIN(YEAR(tanggal_dokumen)) as tahun_min')
            ->selectRaw('MAX(YEAR(tanggal_dokumen)) as tahun_max');

        $isPrivileged = $user->isSuperAdmin() || $user->isPicBackdate();

        if (! $isPrivileged) {
            $allowedUserIds = array_values(array_unique(array_merge(
                [(int) $user->id_karyawan],
                $user->isSekretaris() ? $user->getAtasanKaryawanIdsForSekretaris() : []
            )));
            $visibleArchives->whereHas('akses', function ($q) use ($allowedUserIds): void {
                $q->whereIn('karyawan_id', $allowedUserIds)
                    ->where('can_view', true)
                    ->where('is_active', true);
            });
        }

        $visibleArchiveMap = $visibleArchives
            ->groupBy('direktorat_nama_snapshot', 'direktorat_slug_snapshot')
            ->get()
            ->mapWithKeys(function ($row): array {
                $slug = (string) ($row->slug ?: Str::slug((string) ($row->nama ?: 'khusus')));
                $tahunMin = $row->tahun_min ? (string) $row->tahun_min : '-';
                $tahunMax = $row->tahun_max ? (string) $row->tahun_max : '-';
                $tahun = ($tahunMin !== '-' && $tahunMax !== '-')
                    ? ($tahunMin === $tahunMax ? $tahunMin : ($tahunMin . '-' . $tahunMax))
                    : '-';

                return [
                    $slug => [
                        'jumlah' => (int) $row->jumlah,
                        'tahun' => $tahun,
                    ],
                ];
            });

        $folders = Direktorat::query()
            ->where('status_id', 1)
            ->orderBy('squence_direktorat')
            ->orderBy('nama_direktorat')
            ->get(['nama_direktorat'])
            ->map(function (Direktorat $direktorat) use ($visibleArchiveMap): array {
                $nama = (string) $direktorat->nama_direktorat;
                $slug = (string) Str::slug($nama);
                $visibleArchive = $visibleArchiveMap->get($slug, [
                    'jumlah' => 0,
                    'tahun' => '-',
                ]);

                return [
                    'nama' => $nama,
                    'slug' => $slug,
                    'jumlah' => (int) $visibleArchive['jumlah'],
                    'tahun' => (string) $visibleArchive['tahun'],
                ];
            })
            ->all();

        return view('arsip.sipadi.index', compact('folders'));
    }

    public function show(Request $request, string $direktorat)
    {
        $user = Auth::user();
        abort_unless($user instanceof Karyawan, 403);

        $baseQuery = ArsipSipadi::query()
            ->where('direktorat_slug_snapshot', $direktorat);

        $isPrivileged = $user->isSuperAdmin() || $user->isPicBackdate();
        $allowedUserIds = array_values(array_unique(array_merge(
            [(int) $user->id_karyawan],
            $user->isSekretaris() ? $user->getAtasanKaryawanIdsForSekretaris() : []
        )));

        if (! $isPrivileged) {
            $baseQuery->whereHas('akses', function ($q) use ($allowedUserIds): void {
                $q->whereIn('karyawan_id', $allowedUserIds)
                    ->where('can_view', true)
                    ->where('is_active', true);
            });
        }

        $archiveRouteBase = request()->routeIs('arsip-tes.sipadi*') ? 'arsip-tes.sipadi' : 'arsip.sipadi';

        // 1. JIKA REQUEST AJAX DATATABLES (SERVER-SIDE PROCESSING)
        if ($request->ajax()) {
            $totalRecords = (clone $baseQuery)->count();

            $query = clone $baseQuery;

            // Filter Tahun
            $filterTahun = trim((string) $request->input('filter_tahun', ''));
            if ($filterTahun !== '') {
                $query->where(function ($w) use ($filterTahun): void {
                    $w->whereYear('tanggal_dokumen', $filterTahun)
                        ->orWhere(function ($w2) use ($filterTahun): void {
                            $w2->whereNull('tanggal_dokumen')
                                ->whereYear('tanggal_arsip', $filterTahun);
                        });
                });
            }

            // Filter Jenis Dokumen / Modul
            $filterJenis = trim((string) $request->input('filter_jenis', ''));
            if ($filterJenis !== '') {
                $modulKey = match (strtolower($filterJenis)) {
                    'surat masuk' => 'surat_masuk',
                    'surat keluar' => 'surat_keluar',
                    'memorandum' => 'memorandum',
                    default => strtolower(str_replace(' ', '_', $filterJenis)),
                };
                $query->where('sumber_modul', $modulKey);
            }

            // Filter Tanggal
            $filterTanggal = trim((string) $request->input('filter_tanggal', ''));
            if ($filterTanggal === 'today') {
                $query->whereDate('tanggal_dokumen', now()->toDateString());
            } elseif ($filterTanggal === '7_days') {
                $query->whereBetween('tanggal_dokumen', [now()->subDays(6)->toDateString(), now()->toDateString()]);
            } elseif ($filterTanggal === '30_days') {
                $query->whereBetween('tanggal_dokumen', [now()->subDays(29)->toDateString(), now()->toDateString()]);
            } elseif ($filterTanggal === 'this_month') {
                $query->whereYear('tanggal_dokumen', now()->year)
                    ->whereMonth('tanggal_dokumen', now()->month);
            } elseif ($filterTanggal === 'last_month') {
                $lastMonth = now()->subMonth();
                $query->whereYear('tanggal_dokumen', $lastMonth->year)
                    ->whereMonth('tanggal_dokumen', $lastMonth->month);
            } elseif ($filterTanggal === 'custom') {
                $start = $request->input('filter_date_start');
                $end = $request->input('filter_date_end');
                if ($start && $end && $start <= $end) {
                    $query->whereBetween('tanggal_dokumen', [$start, $end]);
                }
            }

            // Search box
            $searchValue = trim((string) $request->input('search.value', ''));
            if ($searchValue !== '') {
                $query->where(function ($w) use ($searchValue): void {
                    $w->where('nomor_dokumen', 'like', "%{$searchValue}%")
                        ->orWhere('sumber_nomor', 'like', "%{$searchValue}%")
                        ->orWhere('perihal', 'like', "%{$searchValue}%")
                        ->orWhere('penandatangan_nama_snapshot', 'like', "%{$searchValue}%")
                        ->orWhere('jabatan_penandatangan_snapshot', 'like', "%{$searchValue}%");
                });
            }

            $filteredRecords = (clone $query)->count();

            // Hitung metrik dinamis berdasarkan filter yang sedang aktif
            $summaryFiltered = [
                'total_dokumen' => $filteredRecords,
                'surat_masuk' => (clone $query)->where('sumber_modul', 'surat_masuk')->count(),
                'surat_keluar' => (clone $query)->where('sumber_modul', 'surat_keluar')->count(),
                'memorandum' => (clone $query)->where('sumber_modul', 'memorandum')->count(),
            ];

            // Ordering
            $orderColIdx = (int) $request->input('order.0.column', 6);
            $orderDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

            $colMap = [
                0 => 'id_arsip_sipadi',
                1 => 'sumber_modul',
                2 => 'nomor_dokumen',
                3 => 'perihal',
                4 => 'penandatangan_nama_snapshot',
                5 => 'tanggal_dokumen',
                6 => 'tanggal_arsip',
                7 => 'arsip_status',
            ];
            $orderCol = $colMap[$orderColIdx] ?? 'tanggal_arsip';
            $query->orderBy($orderCol, $orderDir)->orderBy('id_arsip_sipadi', 'desc');

            // Pagination LIMIT OFFSET
            $start = max(0, (int) $request->input('start', 0));
            $length = max(10, min(100, (int) $request->input('length', 10)));
            $pageArchives = $query->skip($start)->take($length)->with([
                'files' => function ($q): void {
                    $q->orderByDesc('is_legal_file')->orderBy('arsip_file_id');
                },
                'akses' => function ($q) use ($allowedUserIds, $isPrivileged): void {
                    if (! $isPrivileged) {
                        $q->whereIn('karyawan_id', $allowedUserIds)
                            ->where('is_active', true);
                    }
                },
            ])->get();

            // Format modul surat keluar dan masuk untuk label format
            $skFormats = SuratKeluar::query()
                ->whereIn('id_surat_keluar', $pageArchives->where('sumber_modul', 'surat_keluar')->pluck('sumber_id')->filter()->unique())
                ->pluck('format_surat', 'id_surat_keluar');

            $smSources = SuratMasuk::query()
                ->leftJoin('tb_surat_keluar', 'tb_surat_keluar.id_surat_keluar', '=', 'tb_surat_masuk.surat_keluar_id')
                ->whereIn('tb_surat_masuk.id_surat_masuk', $pageArchives->where('sumber_modul', 'surat_masuk')->pluck('sumber_id')->filter()->unique())
                ->get([
                    'tb_surat_masuk.id_surat_masuk',
                    'tb_surat_masuk.asal',
                    'tb_surat_masuk.surat_keluar_id',
                    'tb_surat_keluar.format_surat as surat_keluar_format_surat',
                ])
                ->keyBy('id_surat_masuk');

            $data = [];
            foreach ($pageArchives as $i => $arsip) {
                $data[] = $this->buildArchiveRowData(
                    $arsip,
                    $start + $i,
                    $isPrivileged,
                    $archiveRouteBase,
                    $skFormats,
                    $smSources
                );
            }

            return response()->json([
                'draw' => (int) $request->input('draw', 1),
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $filteredRecords,
                'summary' => $summaryFiltered,
                'data' => $data,
            ]);
        }

        // 2. INITIAL PAGE LOAD (INSTANT CLIENT-SIDE DATATABLES)
        $archives = (clone $baseQuery)
            ->with([
                'files' => function ($q): void {
                    $q->orderByDesc('is_legal_file')->orderBy('arsip_file_id');
                },
                'akses' => function ($q) use ($allowedUserIds, $isPrivileged): void {
                    if (! $isPrivileged) {
                        $q->whereIn('karyawan_id', $allowedUserIds)
                            ->where('is_active', true);
                    }
                },
            ])
            ->orderBy('tanggal_arsip', 'desc')
            ->orderBy('id_arsip_sipadi', 'desc')
            ->get();

        $skFormats = SuratKeluar::query()
            ->whereIn('id_surat_keluar', $archives->where('sumber_modul', 'surat_keluar')->pluck('sumber_id')->filter()->unique())
            ->pluck('format_surat', 'id_surat_keluar');

        $smSources = SuratMasuk::query()
            ->leftJoin('tb_surat_keluar', 'tb_surat_keluar.id_surat_keluar', '=', 'tb_surat_masuk.surat_keluar_id')
            ->whereIn('tb_surat_masuk.id_surat_masuk', $archives->where('sumber_modul', 'surat_masuk')->pluck('sumber_id')->filter()->unique())
            ->get([
                'tb_surat_masuk.id_surat_masuk',
                'tb_surat_masuk.asal',
                'tb_surat_masuk.surat_keluar_id',
                'tb_surat_keluar.format_surat as surat_keluar_format_surat',
            ])
            ->keyBy('id_surat_masuk');

        $initialRows = [];
        foreach ($archives as $i => $arsip) {
            $initialRows[] = $this->buildArchiveRowData(
                $arsip,
                $i,
                $isPrivileged,
                $archiveRouteBase,
                $skFormats,
                $smSources
            );
        }

        $defaultYear = (int) now()->year;
        $direktoratNama = (string) ($archives->first()?->direktorat_nama_snapshot ?: $this->resolveDirektoratName($direktorat));

        $totalArchivesCount = $archives->count();
        $archivesDefaultYear = $archives->filter(function ($a) use ($defaultYear) {
            $thn = $a->tanggal_dokumen?->format('Y') ?? $a->tanggal_arsip?->format('Y');

            return (int) $thn === $defaultYear;
        });

        $initialSummary = [
            'total_dokumen' => $archivesDefaultYear->count(),
            'surat_masuk' => $archivesDefaultYear->where('sumber_modul', 'surat_masuk')->count(),
            'surat_keluar' => $archivesDefaultYear->where('sumber_modul', 'surat_keluar')->count(),
            'memorandum' => $archivesDefaultYear->where('sumber_modul', 'memorandum')->count(),
            'tahun' => (string) $defaultYear,
        ];
        $summary = [
            'total_dokumen' => $totalArchivesCount,
            'surat_masuk' => $archives->where('sumber_modul', 'surat_masuk')->count(),
            'surat_keluar' => $archives->where('sumber_modul', 'surat_keluar')->count(),
            'memorandum' => $archives->where('sumber_modul', 'memorandum')->count(),
            'tahun' => (string) $defaultYear,
        ];

        // Opsi Tahun Cepat dari Data yang Dimuat
        $tahunOptions = $archives
            ->map(fn ($a) => (int) ($a->tanggal_dokumen?->format('Y') ?? $a->tanggal_arsip?->format('Y')))
            ->filter(fn ($y) => $y > 0)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return view('arsip.sipadi.direktorat.show', compact(
            'defaultYear',
            'direktoratNama',
            'initialSummary',
            'summary',
            'tahunOptions',
            'initialRows'
        ));
    }

    private function buildArchiveRowData(
        ArsipSipadi $arsip,
        int $i,
        bool $isPrivileged,
        string $archiveRouteBase,
        Collection $skFormats,
        Collection $smSources
    ): array {
        $primaryFile = $arsip->files->first(fn ($f) => (string) $f->file_role === 'primary')
            ?? $arsip->files->first(fn ($f) => (bool) $f->is_legal_file)
            ?? $arsip->files->first();
        $attachmentFiles = $arsip->files->filter(fn ($f) => $primaryFile === null || $f->getKey() !== $primaryFile->getKey())->values();

        $canDownload = $isPrivileged || $arsip->akses->contains(function ($item): bool {
            return (bool) $item->can_download && (bool) $item->is_active;
        });

        $jenisFormatLabel = $this->formatArchiveModuleFormatLabel($arsip, $skFormats, $smSources);
        $jenisDisplay = $this->formatJenis($arsip->sumber_modul);
        if (! empty($jenisFormatLabel)) {
            $jenisDisplay .= ' <span class="arsip-module-format-label">( ' . e($jenisFormatLabel) . ' )</span>';
        }

        $nomor = (string) ($arsip->nomor_dokumen ?: $arsip->sumber_nomor ?: '-');
        $perihal = (string) ($arsip->perihal ?: '-');

        // Pejabat
        $pejabatHtml = '-';
        if (! empty($arsip->jabatan_penandatangan_snapshot) && $arsip->jabatan_penandatangan_snapshot !== '-' && ! empty($arsip->penandatangan_nama_snapshot) && $arsip->penandatangan_nama_snapshot !== '-') {
            $pejabatHtml = '<span class="font-weight-500 text-dark">' . e($arsip->jabatan_penandatangan_snapshot) . '</span>'
                . '<span class="text-muted mx-1">—</span>'
                . '<span class="text-secondary">' . e($arsip->penandatangan_nama_snapshot) . '</span>';
        } elseif (! empty($arsip->penandatangan_nama_snapshot) && $arsip->penandatangan_nama_snapshot !== '-') {
            $pejabatHtml = '<span class="text-secondary">' . e($arsip->penandatangan_nama_snapshot) . '</span>';
        }

        $tglDok = optional($arsip->tanggal_dokumen)?->format('Y-m-d') ?: '-';
        $tglArsip = optional($arsip->tanggal_arsip)?->format('Y-m-d H:i') ?: '-';

        // Status
        $statusHtml = '';
        if ($arsip->files->count() > 0) {
            $statusHtml .= '<span class="arsip-file-count">1 dokumen';
            if ($attachmentFiles->count() > 0) {
                $statusHtml .= ' + ' . $attachmentFiles->count() . ' lampiran';
            }
            $statusHtml .= '</span>';
        }
        $statusHtml .= ($arsip->arsip_status === 'archived_locked' ? 'Locked' : ($arsip->arsip_status ?: '-'));

        // Action button
        $actionHtml = '';
        if ($primaryFile) {
            $attData = e(json_encode($attachmentFiles->map(fn ($f) => [
                'id' => (int) $f->arsip_file_id,
                'name' => (string) ($f->original_filename ?: basename((string) $f->file_path)),
                'download_url' => route($archiveRouteBase . '.file.download', ['file' => $f->arsip_file_id]),
                'preview_url' => route($archiveRouteBase . '.file.preview', ['file' => $f->arsip_file_id]),
            ])->values()->all()));

            $zipAttr = ($attachmentFiles->count() > 0 && $canDownload)
                ? ' data-zip-url="' . e(route($archiveRouteBase . '.file.download-zip', ['arsip' => $arsip->id_arsip_sipadi])) . '"'
                : '';

            $modulData = ! empty($jenisFormatLabel) ? $this->formatJenis($arsip->sumber_modul) . ' ( ' . $jenisFormatLabel . ' )' : $this->formatJenis($arsip->sumber_modul);

            $actionHtml = '<button type="button" class="btn btn-xs btn-open-arsip-password"'
                . ' style="background-color: #0067AC; border-color: #0067AC; color: #fff;"'
                . ' data-preview-url="' . e(route($archiveRouteBase . '.file.preview', ['file' => $primaryFile->arsip_file_id])) . '"'
                . ' data-download-url="' . e(route($archiveRouteBase . '.file.download', ['file' => $primaryFile->arsip_file_id])) . '"'
                . ' data-can-download="' . ($canDownload ? '1' : '0') . '"'
                . ' data-file-count="' . $arsip->files->count() . '"'
                . ' data-attachment-count="' . $attachmentFiles->count() . '"'
                . ' data-attachment-files="' . $attData . '"'
                . $zipAttr
                . ' data-modul="' . e($modulData) . '"'
                . ' data-nomor="' . e($nomor) . '"'
                . ' data-perihal="' . e($perihal) . '"'
                . ' data-tgl-dok="' . e($tglDok) . '"'
                . ' data-tgl-arsip="' . e($tglArsip) . '"'
                . ' data-status="' . e($arsip->arsip_status) . '">Lihat</button>';
        } else {
            $actionHtml = '<span class="badge badge-secondary">File belum tersedia</span>';
        }

        $thn = (string) (optional($arsip->tanggal_dokumen)?->format('Y') ?? optional($arsip->tanggal_arsip)?->format('Y') ?? '');
        $tglDokRaw = optional($arsip->tanggal_dokumen)?->format('Y-m-d') ?? '';
        $tglArsipRaw = optional($arsip->tanggal_arsip)?->format('Y-m-d') ?? '';
        $tglArsipOrder = optional($arsip->tanggal_arsip)?->format('Y-m-d H:i:s') ?? '';

        return [
            'DT_RowIndex' => $i + 1,
            'jenis' => $jenisDisplay,
            'nomor' => e($nomor),
            'perihal' => e($perihal),
            'pejabat' => $pejabatHtml,
            'tanggal_dokumen' => $tglDok,
            'tanggal_arsip' => $tglArsip,
            'status' => $statusHtml,
            'action' => $actionHtml,
            'tahun' => $thn,
            'modul_key' => (string) $arsip->sumber_modul,
            'tanggal_dokumen_raw' => $tglDokRaw,
            'tanggal_dokumen_order' => $tglDokRaw,
            'tanggal_arsip_raw' => $tglArsipRaw,
            'tanggal_arsip_order' => $tglArsipOrder,
        ];
    }

    private function formatJenis(?string $module): string
    {
        return match ((string) $module) {
            'surat_masuk' => 'Surat Masuk',
            'surat_keluar' => 'Surat Keluar',
            'memorandum' => 'Memorandum',
            default => ucwords(str_replace('_', ' ', (string) $module)),
        };
    }

    private function formatArchiveModuleFormatLabel(ArsipSipadi $arsip, Collection $suratKeluarFormats, Collection $suratMasukSources): ?string
    {
        if ((string) $arsip->sumber_modul === 'surat_keluar') {
            $format = trim((string) ($arsip->metadata_json['format_surat'] ?? ''));

            if ($format === '') {
                $format = trim((string) ($suratKeluarFormats->get((int) $arsip->sumber_id) ?? ''));
            }

            return match (strtolower($format)) {
                'external', 'surat kepada external', 'surat kepada eksternal' => 'External',
                'internal', 'surat kepada internal' => 'Internal',
                default => null,
            };
        }

        if ((string) $arsip->sumber_modul !== 'surat_masuk') {
            return null;
        }

        $sourceType = trim((string) ($arsip->metadata_json['source_type'] ?? ''));

        if ($sourceType !== '') {
            return match (strtolower($sourceType)) {
                'external' => 'External',
                'internal' => 'Internal',
                default => null,
            };
        }

        $source = $suratMasukSources->get((int) $arsip->sumber_id);
        if (! $source) {
            return null;
        }

        if (filled($source->surat_keluar_id ?? null)) {
            $relatedFormat = strtolower(trim((string) ($source->surat_keluar_format_surat ?? '')));

            return match ($relatedFormat) {
                'external', 'surat kepada external', 'surat kepada eksternal' => 'External',
                'internal', 'surat kepada internal' => 'Internal',
                default => 'Internal',
            };
        }

        return (
            (string) ($source->asal ?? '') === SuratMasuk::ASAL_SURAT_KELUAR
            || filled($source->surat_keluar_id ?? null)
        )
            ? 'Internal'
            : 'External';
    }

    /**
     * @param array<int,int> $years
     */
    private function formatYearRange(array $years): string
    {
        if ($years === []) {
            return '-';
        }

        $min = min($years);
        $max = max($years);

        return $min === $max ? (string) $min : ($min . '-' . $max);
    }

    private function resolveArchiveYear(ArsipSipadi $arsip): ?int
    {
        if ($arsip->tanggal_dokumen) {
            return (int) $arsip->tanggal_dokumen->year;
        }

        if ($arsip->tanggal_arsip) {
            return (int) $arsip->tanggal_arsip->year;
        }

        if ($arsip->created_at) {
            return (int) $arsip->created_at->year;
        }

        return null;
    }

    private function buildArchiveSummary(Collection $archives): array
    {
        return [
            'total_dokumen' => $archives->count(),
            'surat_masuk' => $archives->where('sumber_modul', 'surat_masuk')->count(),
            'surat_keluar' => $archives->where('sumber_modul', 'surat_keluar')->count(),
            'memorandum' => $archives->where('sumber_modul', 'memorandum')->count(),
            'tahun' => $this->formatYearRange(
                $archives
                    ->map(fn(ArsipSipadi $arsip): ?int => $this->resolveArchiveYear($arsip))
                    ->filter(fn($year) => is_int($year) && $year > 0)
                    ->values()
                    ->all()
            ),
        ];
    }

    public function previewFile(Request $request, int $file, ArsipAccessLogService $logService)
    {
        $user = Auth::user();
        abort_unless($user instanceof Karyawan, 403);

        $arsipFile = ArsipSipadiFile::query()->with('arsip')->find($file);
        if (! $arsipFile || ! $arsipFile->arsip) {
            abort(404);
        }

        $arsipId = (int) $arsipFile->arsip_id;
        $requestId = (string) Str::uuid();

        if (! $this->canPreviewFile($user, $arsipFile)) {
            $logService->logPreviewFailed($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, 'forbidden_preview', request()->ip(), (string) request()->userAgent(), $requestId);
            abort(404);
        }

        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check((string) $request->input('password'), (string) $user->password)) {
            $logService->logPreviewFailed($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, 'password_invalid', request()->ip(), (string) request()->userAgent(), $requestId);
            return back()->withErrors(['password' => 'Password tidak valid.']);
        }

        $disk = (string) ($arsipFile->storage_disk ?: 'public');
        $path = (string) $arsipFile->file_path;
        $absolutePath = $this->resolveArchiveFilePath($arsipFile);

        if ($absolutePath === null && ! Storage::disk($disk)->exists($path)) {
            $logService->logPreviewFailed($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, 'file_not_found', request()->ip(), (string) request()->userAgent(), $requestId);
            abort(404);
        }

        $content = $absolutePath !== null
            ? file_get_contents($absolutePath)
            : Storage::disk($disk)->get($path);
        $mime = (string) ($arsipFile->mime_type
            ?: ($absolutePath !== null ? mime_content_type($absolutePath) : Storage::disk($disk)->mimeType($path))
            ?: 'application/octet-stream');
        $fileName = $absolutePath !== null
            ? basename($absolutePath)
            : (string) ($arsipFile->original_filename ?: basename($path));

        $logService->logPreviewSuccess($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, request()->ip(), (string) request()->userAgent(), $requestId);

        app(UserActivityLogService::class)->log(
            modul: 'Arsip SiPadi',
            aksi: 'Preview Dokumen',
            deskripsi: "Melihat pratinjau dokumen: {$fileName} (Arsip #{$arsipId} - " . ($arsipFile->arsip?->nomor_arsip ?? 'Non-Nomor') . ')',
            karyawan: $user,
            isSuccess: true,
            subjectType: ArsipSipadiFile::class,
            subjectId: (string) $arsipFile->arsip_file_id
        );

        return response($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
        ]);
    }

    public function downloadFile(Request $request, int $file, ArsipAccessLogService $logService)
    {
        $user = Auth::user();
        abort_unless($user instanceof Karyawan, 403);

        $arsipFile = ArsipSipadiFile::query()->with('arsip')->find($file);
        if (! $arsipFile || ! $arsipFile->arsip) {
            abort(404);
        }

        $arsipId = (int) $arsipFile->arsip_id;
        $requestId = (string) Str::uuid();

        if (! $this->canDownloadFile($user, $arsipFile)) {
            $logService->logDownloadFailed($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, 'forbidden_download', request()->ip(), (string) request()->userAgent(), $requestId);
            app(UserActivityLogService::class)->log(
                modul: 'Arsip SiPadi',
                aksi: 'Download File Ditolak',
                deskripsi: "Akses unduh ditolak (izin tidak mencukupi) untuk berkas ID #{$arsipFile->arsip_file_id} (Arsip #{$arsipId})",
                karyawan: $user,
                isSuccess: false,
                subjectType: ArsipSipadiFile::class,
                subjectId: (string) $arsipFile->arsip_file_id
            );
            abort(404);
        }

        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check((string) $request->input('password'), (string) $user->password)) {
            $logService->logDownloadFailed($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, 'password_invalid', request()->ip(), (string) request()->userAgent(), $requestId);
            app(UserActivityLogService::class)->log(
                modul: 'Arsip SiPadi',
                aksi: 'Download File Gagal',
                deskripsi: "Percobaan unduh gagal (password salah) untuk berkas ID #{$arsipFile->arsip_file_id} (Arsip #{$arsipId})",
                karyawan: $user,
                isSuccess: false,
                subjectType: ArsipSipadiFile::class,
                subjectId: (string) $arsipFile->arsip_file_id
            );
            return back()->withErrors(['password' => 'Password tidak valid.']);
        }

        $disk = (string) ($arsipFile->storage_disk ?: 'public');
        $path = (string) $arsipFile->file_path;
        $absolutePath = $this->resolveArchiveFilePath($arsipFile);

        if ($absolutePath === null && ! Storage::disk($disk)->exists($path)) {
            $logService->logDownloadFailed($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, 'file_not_found', request()->ip(), (string) request()->userAgent(), $requestId);
            abort(404);
        }

        $downloadName = $absolutePath !== null
            ? basename($absolutePath)
            : (string) ($arsipFile->original_filename ?: basename($path));
        $logService->logDownloadSuccess($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, request()->ip(), (string) request()->userAgent(), $requestId);

        app(UserActivityLogService::class)->log(
            modul: 'Arsip SiPadi',
            aksi: 'Download File',
            deskripsi: "Mengunduh file arsip: {$downloadName} (Arsip #{$arsipId} - " . ($arsipFile->arsip?->nomor_arsip ?? 'Non-Nomor') . ')',
            karyawan: $user,
            isSuccess: true,
            subjectType: ArsipSipadiFile::class,
            subjectId: (string) $arsipFile->arsip_file_id
        );

        if ($absolutePath !== null) {
            return response()->download($absolutePath, $downloadName);
        }

        return Storage::disk($disk)->download($path, $downloadName);
    }

    public function downloadZip(Request $request, int $arsip, ArsipAccessLogService $logService)
    {
        $user = Auth::user();
        abort_unless($user instanceof Karyawan, 403);

        $archive = ArsipSipadi::query()->with('files')->find($arsip);
        if (! $archive) {
            abort(404);
        }

        $primaryFile = $archive->files
            ->first(fn (ArsipSipadiFile $file): bool => (string) $file->file_role === 'primary')
            ?? $archive->files->first(fn (ArsipSipadiFile $file): bool => (bool) $file->is_legal_file)
            ?? $archive->files->first();
        $attachmentFiles = $archive->files
            ->filter(fn (ArsipSipadiFile $file): bool => $primaryFile === null || $file->getKey() !== $primaryFile->getKey())
            ->values();
        if ($attachmentFiles->isEmpty()) {
            abort(404);
        }

        $representativeFile = $attachmentFiles->first();
        $requestId = (string) Str::uuid();

        foreach ($attachmentFiles as $archiveFile) {
            if (! $this->canDownloadFile($user, $archiveFile)) {
                $logService->logDownloadFailed((int) $archive->id_arsip_sipadi, (int) $archiveFile->arsip_file_id, (int) $user->id_karyawan, 'forbidden_download', request()->ip(), (string) request()->userAgent(), $requestId);
                abort(404);
            }
        }

        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check((string) $request->input('password'), (string) $user->password)) {
            $logService->logDownloadFailed((int) $archive->id_arsip_sipadi, (int) $representativeFile->arsip_file_id, (int) $user->id_karyawan, 'password_invalid', request()->ip(), (string) request()->userAgent(), $requestId);
            return back()->withErrors(['password' => 'Password tidak valid.']);
        }

        $physicalFiles = [];
        foreach ($attachmentFiles as $archiveFile) {
            $disk = (string) ($archiveFile->storage_disk ?: 'public');
            $path = (string) $archiveFile->file_path;
            $absolutePath = $this->resolvePublicFilePath($disk, $path);

            if ($absolutePath === null) {
                $logService->logDownloadFailed((int) $archive->id_arsip_sipadi, (int) $archiveFile->arsip_file_id, (int) $user->id_karyawan, 'file_not_found', request()->ip(), (string) request()->userAgent(), $requestId);
                abort(404);
            }

            $physicalFiles[] = [
                'id' => (int) $archiveFile->arsip_file_id,
                'path' => $absolutePath,
                'name' => basename($absolutePath),
            ];
        }

        $zipPath = tempnam(storage_path('app'), 'arsip-sipadi-');
        if ($zipPath === false) {
            abort(500, 'File ZIP sementara tidak dapat dibuat.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($zipPath);
            abort(500, 'File ZIP tidak dapat dibuat.');
        }

        foreach ($physicalFiles as $physicalFile) {
            $zip->addFile($physicalFile['path'], $physicalFile['name']);
        }

        $zip->close();

        foreach ($physicalFiles as $physicalFile) {
            $logService->logDownloadSuccess((int) $archive->id_arsip_sipadi, $physicalFile['id'], (int) $user->id_karyawan, request()->ip(), (string) request()->userAgent(), $requestId);
        }

        $zipName = $this->archiveZipName($archive, $physicalFiles[0]['path']);

        app(UserActivityLogService::class)->log(
            modul: 'Arsip SiPadi',
            aksi: 'Download ZIP',
            deskripsi: "Mengunduh bundel ZIP lampiran: {$zipName} (Arsip #{$archive->id_arsip_sipadi} - " . ($archive->nomor_arsip ?: 'Non-Nomor') . ')',
            karyawan: $user,
            isSuccess: true,
            subjectType: ArsipSipadi::class,
            subjectId: (string) $archive->id_arsip_sipadi
        );

        return response()->download($zipPath, $zipName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    private function isExternalSuratMasukArchive(ArsipSipadi $archive): bool
    {
        if ((string) $archive->sumber_modul !== 'surat_masuk') {
            return false;
        }

        if (($archive->metadata_json['source_type'] ?? null) === 'external') {
            return true;
        }

        return $archive->files->contains(function (ArsipSipadiFile $archiveFile): bool {
            $path = trim(str_replace('\\', '/', (string) $archiveFile->file_path));

            return preg_match('#(?:^|/)agenda-[^/]+(?:/|$)#', $path) === 1;
        });
    }

    private function archiveZipName(ArsipSipadi $archive, string $firstFilePath): string
    {
        $directoryName = basename(dirname($firstFilePath));
        $safeDirectoryName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $directoryName) ?: '';

        if ($safeDirectoryName === '' || $safeDirectoryName === '.') {
            $safeDirectoryName = 'arsip-' . (int) $archive->id_arsip_sipadi;
        }

        return trim($safeDirectoryName, '-_.') . '.zip';
    }

    private function resolvePublicFilePath(string $disk, string $path): ?string
    {
        if ($disk !== 'public') {
            return null;
        }

        return StoragePathService::resolveExistingAbsolutePath($path);
    }

    private function resolveArchiveFilePath(ArsipSipadiFile $arsipFile): ?string
    {
        $disk = (string) ($arsipFile->storage_disk ?: 'public');
        $path = (string) $arsipFile->file_path;
        $absolutePath = $this->resolvePublicFilePath($disk, $path);

        if ($absolutePath !== null) {
            return $absolutePath;
        }

        $archive = $arsipFile->arsip;
        if (! $archive || (string) $archive->sumber_modul !== 'surat_keluar') {
            return null;
        }

        $sourceFile = FileSurat::query()
            ->where('surat_keluar_id', (int) $archive->sumber_id)
            ->when((string) $arsipFile->file_role === 'primary', function ($query): void {
                $query->whereIn('jenis_file', ['final_qr', 'final_internal', 'final_upload']);
            })
            ->orderByRaw("CASE WHEN jenis_file = 'final_qr' THEN 0 WHEN jenis_file = 'final_internal' THEN 1 WHEN jenis_file = 'final_upload' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->first();

        if ($sourceFile) {
            $sourcePath = (string) $sourceFile->path_file;
            $absolutePath = $this->resolvePublicFilePath('public', $sourcePath);

            if ($absolutePath !== null) {
                return $absolutePath;
            }
        }

        $surat = SuratKeluar::query()->find((int) $archive->sumber_id);
        if ($surat && filled($surat->file_signed)) {
            return $this->resolvePublicFilePath('public', (string) $surat->file_signed);
        }

        return null;
    }

    private function canPreviewFile(Karyawan $user, ArsipSipadiFile $file): bool
    {
        if ($user->isSuperAdmin() || $user->isPicBackdate()) {
            return true;
        }

        if (! (bool) $file->can_preview_default) {
            return false;
        }

        $allowedUserIds = array_values(array_unique(array_merge(
            [(int) $user->id_karyawan],
            $user->isSekretaris() ? $user->getAtasanKaryawanIdsForSekretaris() : []
        )));

        return ArsipSipadiAkses::query()
            ->where('arsip_id', $file->arsip_id)
            ->whereIn('karyawan_id', $allowedUserIds)
            ->where('can_view', true)
            ->where('is_active', true)
            ->exists();
    }

    private function canDownloadFile(Karyawan $user, ArsipSipadiFile $file): bool
    {
        if ($user->isSuperAdmin() || $user->isPicBackdate()) {
            return true;
        }

        if (! (bool) $file->can_download_default) {
            return false;
        }

        $allowedUserIds = array_values(array_unique(array_merge(
            [(int) $user->id_karyawan],
            $user->isSekretaris() ? $user->getAtasanKaryawanIdsForSekretaris() : []
        )));

        return ArsipSipadiAkses::query()
            ->where('arsip_id', $file->arsip_id)
            ->whereIn('karyawan_id', $allowedUserIds)
            ->where('can_download', true)
            ->where('is_active', true)
            ->exists();
    }
}
