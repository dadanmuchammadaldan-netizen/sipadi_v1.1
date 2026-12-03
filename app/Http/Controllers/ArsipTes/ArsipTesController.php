<?php

namespace App\Http\Controllers\ArsipTes;

use App\Http\Controllers\Controller;
use App\Models\ArsipSipadi;
use App\Models\ArsipSipadiAkses;
use App\Models\ArsipSipadiFile;
use App\Models\Karyawan;
use App\Services\Arsip\ArsipAccessLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArsipTesController extends Controller
{
    private function resolveDirektoratName(string $direktorat): string
    {
        return ucwords(str_replace('-', ' ', $direktorat));
    }

    public function indexSipadi()
    {
        $user = Auth::user();
        abort_unless($user instanceof Karyawan, 403);

        $query = ArsipSipadi::query()
            ->selectRaw('direktorat_nama_snapshot as nama')
            ->selectRaw('direktorat_slug_snapshot as slug')
            ->selectRaw('COUNT(*) as jumlah')
            ->selectRaw('MIN(YEAR(tanggal_dokumen)) as tahun_min')
            ->selectRaw('MAX(YEAR(tanggal_dokumen)) as tahun_max');

        if (! $user->isSuperAdmin()) {
            $query->whereHas('akses', function ($q) use ($user): void {
                $q->where('karyawan_id', $user->id_karyawan)
                    ->where('can_view', true)
                    ->where('is_active', true);
            });
        }

        $folders = $query
            ->groupBy('direktorat_nama_snapshot', 'direktorat_slug_snapshot')
            ->orderBy('direktorat_nama_snapshot')
            ->get()
            ->map(function ($row): array {
                $nama = (string) ($row->nama ?: 'Khusus');
                $slug = (string) ($row->slug ?: Str::slug($nama ?: 'khusus'));

                $tahunMin = $row->tahun_min ? (string) $row->tahun_min : '-';
                $tahunMax = $row->tahun_max ? (string) $row->tahun_max : '-';
                $tahun = ($tahunMin !== '-' && $tahunMax !== '-')
                    ? ($tahunMin === $tahunMax ? $tahunMin : ($tahunMin . '-' . $tahunMax))
                    : '-';

                return [
                    'nama' => $nama,
                    'slug' => $slug,
                    'jumlah' => (int) $row->jumlah,
                    'tahun' => $tahun,
                ];
            })
            ->all();

        return view('arsip-tes.sipadi.index', compact('folders'));
    }

    public function indexLegacyNadira()
    {
        $folders = [
            ['nama' => 'Khusus', 'jumlah' => 57, 'tahun' => '2018-2023'],
            ['nama' => 'Utama', 'jumlah' => 163, 'tahun' => '2017-2023'],
            ['nama' => 'Keuangan & SDM', 'jumlah' => 121, 'tahun' => '2016-2023'],
            ['nama' => 'Operasi & Komersial', 'jumlah' => 149, 'tahun' => '2015-2023'],
            ['nama' => 'BOD', 'jumlah' => 73, 'tahun' => '2019-2023'],
        ];

        return view('arsip-tes.legacy-nadira.index', compact('folders'));
    }

    public function showSipadi(string $direktorat)
    {
        $user = Auth::user();
        abort_unless($user instanceof Karyawan, 403);

        $query = ArsipSipadi::query()
            ->where('direktorat_slug_snapshot', $direktorat)
            ->with(['files' => function ($q): void {
                $q->orderByDesc('is_legal_file')->orderBy('arsip_file_id');
            }])
            ->orderByDesc('tanggal_arsip')
            ->orderByDesc('id_arsip_sipadi');

        if (! $user->isSuperAdmin()) {
            $query->whereHas('akses', function ($q) use ($user): void {
                $q->where('karyawan_id', $user->id_karyawan)
                    ->where('can_view', true)
                    ->where('is_active', true);
            });
        }

        $archives = $query->get();

        $direktoratNama = (string) ($archives->first()?->direktorat_nama_snapshot ?: $this->resolveDirektoratName($direktorat));

        $summary = [
            'total_dokumen' => $archives->count(),
            'surat_masuk' => $archives->where('sumber_modul', 'surat_masuk')->count(),
            'surat_keluar' => $archives->where('sumber_modul', 'surat_keluar')->count(),
            'memorandum' => $archives->where('sumber_modul', 'memorandum')->count(),
            'tahun' => $this->formatYearRange($archives->pluck('tanggal_dokumen')->filter()->map(fn($d) => \Carbon\Carbon::parse($d)->year)->all()),
        ];

        $rows = $archives->map(function (ArsipSipadi $arsip): array {
            return [
                'id_arsip' => (int) $arsip->id_arsip_sipadi,
                'jenis' => $this->formatJenis($arsip->sumber_modul),
                'nomor' => (string) ($arsip->nomor_dokumen ?: $arsip->sumber_nomor ?: '-'),
                'perihal' => (string) ($arsip->perihal ?: '-'),
                'tanggal_dokumen' => optional($arsip->tanggal_dokumen)?->format('Y-m-d') ?: '-',
                'tanggal_arsip' => optional($arsip->tanggal_arsip)?->format('Y-m-d H:i') ?: '-',
                'status' => (string) ($arsip->arsip_status ?: '-'),
                'penandatangan' => (string) ($arsip->penandatangan_nama_snapshot ?: '-'),
                'file_id' => $arsip->files->first()?->arsip_file_id,
            ];
        })->all();

        $tahunOptions = $archives
            ->map(function (ArsipSipadi $arsip): ?int {
                if ($arsip->tanggal_dokumen) {
                    return (int) \Carbon\Carbon::parse($arsip->tanggal_dokumen)->year;
                }

                if ($arsip->tanggal_arsip) {
                    return (int) \Carbon\Carbon::parse($arsip->tanggal_arsip)->year;
                }

                if ($arsip->created_at) {
                    return (int) \Carbon\Carbon::parse($arsip->created_at)->year;
                }

                return null;
            })
            ->filter(fn($year) => is_int($year) && $year > 0)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return view('arsip-tes.sipadi.direktorat.show', compact('direktoratNama', 'summary', 'rows', 'tahunOptions'));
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

    public function showLegacyNadira(string $direktorat)
    {
        $direktoratNama = $this->resolveDirektoratName($direktorat);

        $summary = [
            'total_legacy' => 227,
            'memo' => 61,
            'sk_internal' => 58,
            'sk_external' => 44,
            'surat_masuk' => 64,
        ];

        $rows = [
            ['jenis' => 'Memo', 'nomor' => 'NDR/MEMO/220/2021', 'perihal' => 'Evaluasi Kinerja Triwulan', 'tanggal' => '2021-10-05', 'penandatangan' => 'Manajer Divisi', 'source' => 'Nadira Legacy'],
            ['jenis' => 'SK Internal', 'nomor' => 'NDR/SKI/019/2020', 'perihal' => 'Penyesuaian Prosedur Internal', 'tanggal' => '2020-07-19', 'penandatangan' => 'Direktur Utama', 'source' => 'Nadira Legacy'],
            ['jenis' => 'SK External', 'nomor' => 'NDR/SKE/073/2019', 'perihal' => 'Pemberitahuan Kerja Sama', 'tanggal' => '2019-11-27', 'penandatangan' => 'Direktur Komersial', 'source' => 'Nadira Legacy'],
            ['jenis' => 'Surat Masuk', 'nomor' => 'NDR/SM/145/2022', 'perihal' => 'Undangan Forum Koordinasi', 'tanggal' => '2022-05-14', 'penandatangan' => 'Instansi Mitra', 'source' => 'Nadira Legacy'],
        ];

        return view('arsip-tes.legacy-nadira.direktorat.show', compact('direktoratNama', 'summary', 'rows'));
    }

    public function previewSipadiFile(Request $request, int $file, ArsipAccessLogService $logService)
    {
        $user = Auth::user();
        abort_unless($user instanceof Karyawan, 403);

        $arsipFile = ArsipSipadiFile::query()->with('arsip')->find($file);
        if (! $arsipFile || ! $arsipFile->arsip) {
            abort(404);
        }

        $arsipId = (int) $arsipFile->arsip_id;
        $requestId = (string) Str::uuid();

        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check((string) $request->input('password'), (string) $user->password)) {
            $logService->logPreviewFailed($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, 'password_invalid', request()->ip(), (string) request()->userAgent(), $requestId);
            return back()->withErrors(['password' => 'Password tidak valid.']);
        }

        if (! $this->canPreviewFile($user, $arsipFile)) {
            $logService->logPreviewFailed($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, 'forbidden_preview', request()->ip(), (string) request()->userAgent(), $requestId);
            abort(403);
        }

        $disk = (string) ($arsipFile->storage_disk ?: 'public');
        $path = (string) $arsipFile->file_path;

        if (! Storage::disk($disk)->exists($path)) {
            $logService->logPreviewFailed($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, 'file_not_found', request()->ip(), (string) request()->userAgent(), $requestId);
            abort(404);
        }

        $content = Storage::disk($disk)->get($path);
        $mime = (string) ($arsipFile->mime_type ?: Storage::disk($disk)->mimeType($path) ?: 'application/octet-stream');
        $fileName = (string) ($arsipFile->original_filename ?: basename($path));

        $logService->logPreviewSuccess($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, request()->ip(), (string) request()->userAgent(), $requestId);

        return response($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . addslashes($fileName) . '"',
        ]);
    }

    public function downloadSipadiFile(Request $request, int $file, ArsipAccessLogService $logService)
    {
        $user = Auth::user();
        abort_unless($user instanceof Karyawan, 403);

        $arsipFile = ArsipSipadiFile::query()->with('arsip')->find($file);
        if (! $arsipFile || ! $arsipFile->arsip) {
            abort(404);
        }

        $arsipId = (int) $arsipFile->arsip_id;
        $requestId = (string) Str::uuid();

        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check((string) $request->input('password'), (string) $user->password)) {
            $logService->logDownloadFailed($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, 'password_invalid', request()->ip(), (string) request()->userAgent(), $requestId);
            return back()->withErrors(['password' => 'Password tidak valid.']);
        }

        if (! $this->canDownloadFile($user, $arsipFile)) {
            $logService->logDownloadFailed($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, 'forbidden_download', request()->ip(), (string) request()->userAgent(), $requestId);
            abort(403);
        }

        $disk = (string) ($arsipFile->storage_disk ?: 'public');
        $path = (string) $arsipFile->file_path;

        if (! Storage::disk($disk)->exists($path)) {
            $logService->logDownloadFailed($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, 'file_not_found', request()->ip(), (string) request()->userAgent(), $requestId);
            abort(404);
        }

        $downloadName = (string) ($arsipFile->original_filename ?: basename($path));
        $logService->logDownloadSuccess($arsipId, (int) $arsipFile->arsip_file_id, (int) $user->id_karyawan, request()->ip(), (string) request()->userAgent(), $requestId);

        return Storage::disk($disk)->download($path, $downloadName);
    }

    private function canPreviewFile(Karyawan $user, ArsipSipadiFile $file): bool
    {
        if (! (bool) $file->can_preview_default) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return ArsipSipadiAkses::query()
            ->where('arsip_id', $file->arsip_id)
            ->where('karyawan_id', $user->id_karyawan)
            ->where('can_view', true)
            ->where('is_active', true)
            ->exists();
    }

    private function canDownloadFile(Karyawan $user, ArsipSipadiFile $file): bool
    {
        if (! (bool) $file->can_download_default) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return ArsipSipadiAkses::query()
            ->where('arsip_id', $file->arsip_id)
            ->where('karyawan_id', $user->id_karyawan)
            ->where('can_download', true)
            ->where('is_active', true)
            ->exists();
    }
}
