<?php

namespace App\Services;

use App\Exports\ArrayExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class RekapZipService
{
    public const MAX_ITEMS = 150;

    /**
     * Build and stream a ZIP archive containing an Excel index + per-document PDF/files.
     *
     * @param  iterable<int, mixed>  $items
     * @param  array<int, array<int, mixed>>  $excelRows
     * @param  array<int, string>  $excelHeadings
     * @param  callable(mixed): array{folder: string, files: array<int, array{name: string, path?: ?string, content?: ?string}>}  $documentResolver
     */
    public function download(
        iterable $items,
        string $zipFilename,
        string $excelFilename,
        array $excelRows,
        array $excelHeadings,
        callable $documentResolver
    ): BinaryFileResponse|RedirectResponse {
        $collection = collect($items);

        if ($collection->isEmpty()) {
            return back()->with('error', 'Tidak ada data yang sesuai filter untuk diunduh.');
        }

        if ($collection->count() > self::MAX_ITEMS) {
            return back()->with('error', 'Maksimal '.self::MAX_ITEMS.' dokumen per sekali unduh Rekap ZIP. Silakan persempit filter tanggal atau status.');
        }

        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $safeZipName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $zipFilename) ?: ('Rekap_'.now()->format('Ymd-His').'.zip');
        $zipPath = $tempDir.DIRECTORY_SEPARATOR.$safeZipName;

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Gagal membuat arsip ZIP rekap.');
        }

        $addedFilesCount = 0;

        foreach ($collection as $item) {
            try {
                $resolved = $documentResolver($item);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('RekapZipService skip item: '.$e->getMessage());
                continue;
            }
            $folder = trim((string) ($resolved['folder'] ?? ''), '/');
            $prefix = $folder !== '' ? $folder.'/' : '';

            foreach ($resolved['files'] ?? [] as $file) {
                $name = basename((string) ($file['name'] ?? 'dokumen.pdf'));
                $entryName = $prefix.Str::limit($name, 120, '');
                $absPath = $file['path'] ?? null;
                $rawContent = $file['content'] ?? null;

                if (is_string($absPath) && $absPath !== '' && is_file($absPath)) {
                    $zip->addFile($absPath, $entryName);
                    $addedFilesCount++;
                } elseif (is_string($rawContent) && $rawContent !== '') {
                    $zip->addFromString($entryName, $rawContent);
                    $addedFilesCount++;
                }
            }
        }

        $zip->close();

        if ($addedFilesCount === 0) {
            @unlink($zipPath);

            return back()->with('error', 'Tidak ada file PDF atau lampiran yang tersedia untuk diunduh.');
        }

        return response()->download($zipPath, $safeZipName)->deleteFileAfterSend(true);
    }

    public static function extractKodeJabatan(mixed $jabatan, string $fallback = 'UMUM'): string
    {
        $kodeRel = $jabatan?->kodeJabatan ?? null;
        $kode = $kodeRel instanceof \Illuminate\Support\Collection
            ? ($kodeRel->first()?->kode_jabatan ?? '')
            : ($kodeRel?->kode_jabatan ?? '');

        return self::sanitizeSegment((string) $kode, $fallback);
    }

    public static function sanitizeSegment(?string $value, string $fallback = 'dokumen'): string
    {
        $clean = preg_replace('/[^A-Za-z0-9._-]+/', '-', trim((string) $value));
        $clean = trim((string) $clean, '-');

        return $clean !== '' ? $clean : $fallback;
    }
}
