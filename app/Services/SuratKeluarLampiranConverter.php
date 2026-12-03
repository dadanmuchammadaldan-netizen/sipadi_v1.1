<?php

namespace App\Services;

use App\Models\SuratKeluarLampiran;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

class SuratKeluarLampiranConverter
{
    private const OFFICE_CONVERTIBLE_EXTENSIONS = [
        'doc',
        'docx',
        'xls',
        'xlsx',
        'ppt',
        'pptx',
        'odt',
        'ods',
        'odp',
        'rtf',
    ];

    /**
     * Best-effort pre-convert for Office attachments. Returns false on any failure.
     */
    public function tryConvertOfficeToPdf(SuratKeluarLampiran $lampiran): bool
    {
        try {
            $originalFilename = (string) ($lampiran->nama_file ?: basename((string) $lampiran->path_file));
            $ext = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));

            if (! in_array($ext, self::OFFICE_CONVERTIBLE_EXTENSIONS, true)) {
                return false;
            }

            $relativeInputPath = ltrim((string) $lampiran->path_file, '/');

            if ($relativeInputPath === '') {
                return false;
            }

            $inputPath = storage_path('app/public/' . $relativeInputPath);

            if (! is_file($inputPath)) {
                return false;
            }

            $outputRelativePath = StoragePathService::targetSuratKeluarConvertedRelativePath((int) $lampiran->id);
            $outputDirRelative = dirname($outputRelativePath);
            $outputDir = storage_path('app/public/' . ltrim($outputDirRelative, '/'));

            if (! is_dir($outputDir)) {
                mkdir($outputDir, 0755, true);
            }

            $converterBinary = (new ExecutableFinder())->find('soffice')
                ?? (new ExecutableFinder())->find('libreoffice')
                ?? 'soffice';

            $process = new Process([
                $converterBinary,
                '--headless',
                '--convert-to',
                'pdf',
                '--outdir',
                $outputDir,
                $inputPath,
            ]);
            $process->setTimeout(120);
            $process->run();

            if (! $process->isSuccessful()) {
                return false;
            }

            $baseName = pathinfo($originalFilename, PATHINFO_FILENAME);
            $expectedPdf = $outputDir . DIRECTORY_SEPARATOR . $baseName . '.pdf';

            if (! is_file($expectedPdf)) {
                return false;
            }

            $targetPdfPath = storage_path('app/public/' . ltrim($outputRelativePath, '/'));

            if (is_file($targetPdfPath)) {
                @unlink($targetPdfPath);
            }

            if (!rename($expectedPdf, $targetPdfPath)) {
                return false;
            }

            return $this->waitUntilFileReady($targetPdfPath);
        } catch (Throwable) {
            return false;
        }
    }

    private function waitUntilFileReady(string $absolutePath): bool
    {
        $maxAttempts = 10;

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            clearstatcache(true, $absolutePath);

            if ($this->isPreviewFileReady($absolutePath)) {
                return true;
            }

            usleep(100000);
        }

        return false;
    }

    private function isPreviewFileReady(string $absolutePath): bool
    {
        return is_file($absolutePath)
            && is_readable($absolutePath)
            && filesize($absolutePath) > 0;
    }
}
