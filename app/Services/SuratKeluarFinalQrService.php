<?php

namespace App\Services;

use App\Models\FileSurat;
use App\Models\SuratKeluar;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SuratKeluarFinalQrService
{
    public function __construct(
        private KopSuratService $kopSuratService
    ) {}

    /**
     * @return \Illuminate\Support\Collection<int, FileSurat>
     */
    private function generatedFinalFiles(SuratKeluar $surat)
    {
        return FileSurat::query()
            ->where('surat_keluar_id', $surat->id_surat_keluar)
            ->whereIn('jenis_file', ['final_qr', 'final_internal'])
            ->orderByRaw("CASE WHEN jenis_file = 'final_qr' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();
    }

    public function hasGeneratedFinalQrRecord(SuratKeluar $surat): bool
    {
        return $this->generatedFinalFiles($surat)->isNotEmpty();
    }

    public function resolveGeneratedFinalQrRelativePath(SuratKeluar $surat): ?string
    {
        $candidatePaths = [];
        $records = $this->generatedFinalFiles($surat);

        foreach ($records as $file) {
            if (filled($file->path_file)) {
                $candidatePaths[] = (string) $file->path_file;
            }
        }

        foreach (array_values(array_unique($candidatePaths)) as $candidatePath) {
            $absolutePath = StoragePathService::resolveExistingAbsolutePath($candidatePath);

            if ($absolutePath !== null) {
                Log::debug('Resolved Surat Keluar final QR path.', [
                    'surat_keluar_id' => (int) $surat->id_surat_keluar,
                    'relative_path' => $candidatePath,
                    'absolute_path' => $absolutePath,
                ]);

                return $candidatePath;
            }
        }

        if ($records->isNotEmpty()) {
            Log::warning('Surat Keluar final QR record found but file path could not be resolved.', [
                'surat_keluar_id' => (int) $surat->id_surat_keluar,
                'paths' => $records->pluck('path_file')->filter()->values()->all(),
            ]);
        }

        return null;
    }

    public function hasGeneratedFinalQr(SuratKeluar $surat): bool
    {
        return $this->resolveGeneratedFinalQrRelativePath($surat) !== null;
    }

    public function invalidateGeneratedFinalQr(SuratKeluar $surat): void
    {
        $surat->loadMissing('fileSurat');

        foreach ($surat->fileSurat->where('jenis_file', 'final_qr') as $existingFinalFile) {
            foreach (StoragePathService::candidateRelativePaths($existingFinalFile->path_file) as $candidatePath) {
                if (Storage::disk('public')->exists($candidatePath)) {
                    Storage::disk('public')->delete($candidatePath);
                }
            }

            $existingFinalFile->delete();
        }
    }

    public function generate(SuratKeluar $surat, ?int $userId = null, bool $force = false): void
    {
        $surat->loadMissing([
            'pembuat.jabatan',
            'pemeriksa.jabatan',
            'penandatangan.jabatan',
            'penandatangan.activeQr',
            'kodeNaskah',
            'kodeArsip',
            'lampiranFile',
            'penerima',
            'tembusanKaryawan.jabatan',
            'tembusanSuratKeluar.karyawan.jabatan',
            'tembusanSuratKeluar.assignment.jabatan',
            'tembusanSuratKeluar.assignment.assignmentType',
            'fileSurat',
        ]);

        if ((string) $surat->status_surat !== SuratKeluar::STATUS_SELESAI) {
            throw new RuntimeException('QR final hanya dapat dibuat untuk surat keluar berstatus selesai.');
        }

        if (! $force && $this->hasGeneratedFinalQr($surat)) {
            return;
        }

        if (! $surat->penandatangan) {
            throw new RuntimeException('Penandatangan surat tidak ditemukan.');
        }

        KaryawanQrService::generateOrGet($surat->penandatangan);
        $surat->load('penandatangan.activeQr');

        if (blank($surat->penandatangan?->activeQr?->qr_path)) {
            throw new RuntimeException('QR penandatangan tidak tersedia.');
        }

        $targetDirectory = StoragePathService::targetSuratKeluarFinalQrDirectoryForSurat($surat);
        $this->ensurePublicDirectoryExists($targetDirectory);
        $filename = $this->buildFinalQrFilename($surat);
        $relativePath = $targetDirectory.'/'.$filename;

        $targetKopDate = $surat->tanggal_surat
            ?? ((string) $surat->status_surat === SuratKeluar::STATUS_SELESAI ? ($surat->updated_at ?? $surat->created_at) : null);
        $kopSurat = $this->kopSuratService->resolveKopForDate($targetKopDate);

        // K8: Render PDF ke memori dan simpan ke file sementara terlebih dahulu
        $pdfContent = Pdf::loadView('kotakproses.suratkeluar.pdf.cetak_surat', compact('surat', 'kopSurat'))->output();
        $tempRelativePath = $targetDirectory.'/.tmp-'.uniqid('', true).'-'.$filename;
        $stored = Storage::disk('public')->put($tempRelativePath, $pdfContent);

        if (! $stored) {
            throw new RuntimeException('Gagal menyimpan file final QR surat keluar.');
        }

        if (Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
        Storage::disk('public')->move($tempRelativePath, $relativePath);

        // Update database secara atomik: jika berhasil, baru ganti baris tb_file_surat
        DB::transaction(function () use ($surat, $filename, $relativePath, $pdfContent, $userId) {
            $this->invalidateGeneratedFinalQr($surat);

            FileSurat::create([
                'surat_keluar_id' => $surat->id_surat_keluar,
                'jenis_file' => 'final_qr',
                'nama_file' => $filename,
                'path_file' => $relativePath,
                'mime_type' => 'application/pdf',
                'ukuran_file' => strlen($pdfContent),
                'created_by' => $userId,
            ]);
        });
    }

    private function ensurePublicDirectoryExists(string $relativeDirectory): void
    {
        $absoluteDirectory = Storage::disk('public')->path($relativeDirectory);

        if (File::exists($absoluteDirectory) && ! File::isDirectory($absoluteDirectory)) {
            throw new RuntimeException('Lokasi penyimpanan final surat bentrok dengan file yang sudah ada: '.$absoluteDirectory);
        }

        if (File::isDirectory($absoluteDirectory)) {
            return;
        }

        if (! Storage::disk('public')->makeDirectory($relativeDirectory)) {
            throw new RuntimeException(
                'Direktori final surat tidak dapat dibuat. Pastikan folder storage/app/public Hubungi PIC/ADMIN.'
            );
        }
    }

    public function buildFinalQrFilename(SuratKeluar $surat): string
    {
        $nomorSurat = trim((string) ($surat->nomor_surat ?? ''));
        $kopSignature = $this->currentKopFilenameSignature($surat);

        if ($nomorSurat === '' || strtoupper($nomorSurat) === 'DRAFT') {
            return 'surat-keluar-'.(int) $surat->id_surat_keluar.'-final-qr-'.$kopSignature.'.pdf';
        }

        $filename = str_replace('/', '-', $nomorSurat);
        $filename = preg_replace('/[^A-Za-z0-9.\-]+/', '-', $filename) ?? '';
        $filename = preg_replace('/-+/', '-', $filename) ?? '';
        $filename = trim($filename, '-.');

        if ($filename === '') {
            return 'surat-keluar-'.(int) $surat->id_surat_keluar.'-final-qr-'.$kopSignature.'.pdf';
        }

        return $filename.'-'.$kopSignature.'.pdf';
    }

    private function currentKopFilenameSignature(?SuratKeluar $surat = null): string
    {
        $targetDate = $surat?->tanggal_surat
            ?? ($surat && (string) $surat->status_surat === SuratKeluar::STATUS_SELESAI ? ($surat->updated_at ?? $surat->created_at) : null);
        $kop = $targetDate !== null
            ? $this->kopSuratService->resolveKopForDate($targetDate)
            : $this->kopSuratService->resolveActiveKop();

        if (($kop['is_default'] ?? false) === true) {
            return 'kop-default';
        }

        $kopId = (int) ($kop['id'] ?? 0);

        if ($kopId > 0) {
            return 'kop-'.$kopId;
        }

        $relativePath = trim((string) ($kop['relative_path'] ?? ''));

        return $relativePath !== ''
            ? 'kop-'.substr(md5($relativePath), 0, 8)
            : 'kop-default';
    }
}
