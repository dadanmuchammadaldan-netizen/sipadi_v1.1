<?php

namespace App\Services\Surat;

use App\Models\ArsipSipadiFile;
use App\Models\DisposisiSuratMasuk;
use App\Models\SuratKeluar;
use App\Services\StoragePathService;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class StoredSuratFileService
{
    /**
     * @return array{absolute_path:string,filename:string,mime_type:string}|null
     */
    public function resolveFinalPdf(SuratKeluar $surat): ?array
    {
        $surat->loadMissing('fileSurat');

        foreach (['final_qr', 'final_internal', 'final_upload'] as $jenisFile) {
            $file = $surat->fileSurat
                ->where('jenis_file', $jenisFile)
                ->sortByDesc('id')
                ->first();

            if (! $file) {
                continue;
            }

            $absolutePath = StoragePathService::resolveExistingAbsolutePath($file->path_file);

            if (
                $absolutePath === null
                || strtolower((string) pathinfo($absolutePath, PATHINFO_EXTENSION)) !== 'pdf'
            ) {
                continue;
            }

            $filename = trim((string) ($file->nama_file ?: basename($absolutePath)));

            return [
                'absolute_path' => $absolutePath,
                'filename' => $filename !== '' ? basename($filename) : basename($absolutePath),
                'mime_type' => (string) ($file->mime_type ?: 'application/pdf'),
            ];
        }

        $legacyPath = trim((string) ($surat->file_signed ?? ''));
        $absolutePath = $legacyPath !== ''
            ? StoragePathService::resolveExistingAbsolutePath($legacyPath)
            : null;

        if (
            $absolutePath === null
            || strtolower((string) pathinfo($absolutePath, PATHINFO_EXTENSION)) !== 'pdf'
        ) {
            return null;
        }

        return [
            'absolute_path' => $absolutePath,
            'filename' => basename($absolutePath),
            'mime_type' => 'application/pdf',
        ];
    }

    /**
     * @return array<int,array{absolute_path:string,filename:string,archive_name:string,mime_type:string}>
     */
    public function resolveDisposisiFiles(DisposisiSuratMasuk $disposisi): array
    {
        $disposisi->loadMissing('lampiran');

        $files = [];
        $knownPaths = [];
        $archiveNames = [];

        $appendFile = function (?string $path, ?string $filename, ?string $mimeType) use (&$files, &$knownPaths, &$archiveNames): void {
            $absolutePath = StoragePathService::resolveExistingAbsolutePath($path);

            if ($absolutePath === null || isset($knownPaths[$absolutePath])) {
                return;
            }

            $downloadName = trim((string) ($filename ?: basename($absolutePath)));
            $downloadName = basename(str_replace('\\', '/', $downloadName));
            if ($downloadName === '' || $downloadName === '.') {
                $downloadName = basename($absolutePath);
            }

            $archiveName = $downloadName;
            if (isset($archiveNames[$archiveName])) {
                $archiveName = (count($files) + 1) . '-' . $archiveName;
            }

            $knownPaths[$absolutePath] = true;
            $archiveNames[$archiveName] = true;
            $files[] = [
                'absolute_path' => $absolutePath,
                'filename' => $downloadName,
                'archive_name' => $archiveName,
                'mime_type' => (string) ($mimeType ?: $this->mimeType($absolutePath)),
            ];
        };

        if (Schema::hasTable('tb_arsip_sipadi_file')) {
            ArsipSipadiFile::query()
                ->where('source_file_id', (int) $disposisi->getKey())
                ->where(function ($query): void {
                    $query
                        ->where('file_role', 'disp_history')
                        ->orWhere('source_table', 'generated_disposisi_suratmasuk_history');
                })
                ->orderBy('arsip_file_id')
                ->get()
                ->each(function (ArsipSipadiFile $file) use ($appendFile): void {
                    $appendFile(
                        $file->file_path,
                        $file->original_filename ?: $file->stored_filename,
                        $file->mime_type
                    );
                });
        }

        $disposisi->lampiran
            ->sortBy('id')
            ->each(function ($file) use ($appendFile): void {
                $appendFile($file->path_file, $file->nama_file, $file->mime_type);
            });

        return $files;
    }

    /**
     * Download one stored file directly or package multiple files into a ZIP.
     *
     * @param array<int,array{absolute_path:string,filename:string,archive_name:string,mime_type:string}> $files
     */
    public function downloadFiles(array $files, string $zipFilename): Response
    {
        if ($files === []) {
            abort(404, 'File disposisi tidak ditemukan di storage.');
        }

        if (count($files) === 1) {
            return response()->download(
                $files[0]['absolute_path'],
                $files[0]['filename'],
                ['Content-Type' => $files[0]['mime_type']]
            );
        }

        $zipPath = tempnam(storage_path('app'), 'surat-disposisi-');

        if ($zipPath === false) {
            abort(500, 'File ZIP sementara tidak dapat dibuat.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($zipPath);
            abort(500, 'File ZIP tidak dapat dibuat.');
        }

        foreach ($files as $file) {
            if (! $zip->addFile($file['absolute_path'], $file['archive_name'])) {
                $zip->close();
                @unlink($zipPath);
                abort(500, 'File ZIP tidak dapat memuat seluruh arsip disposisi.');
            }
        }

        $zip->close();

        return response()->download($zipPath, $zipFilename, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function downloadDisposisiFiles(DisposisiSuratMasuk $disposisi): Response
    {
        $disposisi->loadMissing('suratMasuk');

        $agenda = str_replace('/', '-', trim((string) $disposisi->suratMasuk?->nomor_agenda));
        $agenda = preg_replace('/[^A-Za-z0-9._-]+/', '-', $agenda) ?? '';
        $agenda = preg_replace('/-+/', '-', $agenda) ?? '';
        $agenda = trim($agenda, '-_.');

        $zipFilename = ($agenda !== '' ? $agenda : 'disposisi-' . (int) $disposisi->getKey())
            . '-disposisi-' . (int) $disposisi->getKey() . '.zip';

        return $this->downloadFiles($this->resolveDisposisiFiles($disposisi), $zipFilename);
    }

    private function mimeType(string $absolutePath): string
    {
        if (function_exists('mime_content_type')) {
            $mimeType = mime_content_type($absolutePath);

            if (is_string($mimeType) && $mimeType !== '') {
                return $mimeType;
            }
        }

        return 'application/octet-stream';
    }
}
