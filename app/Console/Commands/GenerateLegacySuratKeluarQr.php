<?php

namespace App\Console\Commands;

use App\Models\SuratKeluar;
use App\Services\SuratKeluarFinalQrService;
use Illuminate\Console\Command;

class GenerateLegacySuratKeluarQr extends Command
{
    protected $signature = 'app:generate-legacy-surat-keluar-qr
        {--execute : Simpan file final QR untuk kandidat yang ditemukan}
        {--id=* : Batasi ke satu atau lebih ID surat keluar}
        {--force : Regenerate walau file final QR sudah ada}';

    protected $description = 'Audit atau generate file final QR untuk surat keluar selesai yang belum memiliki final PDF QR';

    public function __construct(private SuratKeluarFinalQrService $finalQrService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $ids = collect((array) $this->option('id'))
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values();
        $execute = (bool) $this->option('execute');
        $force = (bool) $this->option('force');

        $query = SuratKeluar::query()
            ->with([
                'penandatangan.jabatan',
                'penandatangan.activeQr',
                'fileSurat',
            ])
            ->where('status_surat', SuratKeluar::STATUS_SELESAI)
            ->orderBy('id_surat_keluar');

        if ($ids->isNotEmpty()) {
            $query->whereIn('id_surat_keluar', $ids->all());
        }

        $suratList = $query->get();

        if ($suratList->isEmpty()) {
            $this->warn('Tidak ada surat keluar selesai yang cocok dengan filter.');

            return self::SUCCESS;
        }

        $candidates = $suratList->filter(function (SuratKeluar $surat) use ($force): bool {
            return $force || ! $this->finalQrService->hasGeneratedFinalQr($surat);
        })->values();

        $this->info('Mode: ' . ($execute ? 'EXECUTE' : 'DRY-RUN'));
        $this->line('Total selesai: ' . $suratList->count());
        $this->line('Kandidat generate: ' . $candidates->count());

        foreach ($candidates as $surat) {
            $hasWetSigned = filled($surat->file_signed) ? 'yes' : 'no';
            $hasQrFile = $this->finalQrService->hasGeneratedFinalQr($surat) ? 'yes' : 'no';

            $this->line(sprintf(
                '- ID %d | nomor: %s | penandatangan: %s | final_qr: %s | file_signed: %s',
                (int) $surat->id_surat_keluar,
                (string) ($surat->nomor_surat ?? '-'),
                (string) ($surat->penandatangan?->nama_karyawan ?? '-'),
                $hasQrFile,
                $hasWetSigned
            ));
        }

        if (! $execute) {
            $this->warn('DRY-RUN selesai. Tidak ada file yang dibuat.');

            return self::SUCCESS;
        }

        $success = 0;
        $failed = 0;

        foreach ($candidates as $surat) {
            try {
                $this->finalQrService->generate($surat, null, $force);
                $success++;
                $this->info('Generated final QR: ID ' . (int) $surat->id_surat_keluar);
            } catch (\Throwable $e) {
                $failed++;
                $this->error('Gagal generate ID ' . (int) $surat->id_surat_keluar . ': ' . $e->getMessage());
                report($e);
            }
        }

        $this->newLine();
        $this->line('Berhasil: ' . $success);
        $this->line('Gagal: ' . $failed);

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
