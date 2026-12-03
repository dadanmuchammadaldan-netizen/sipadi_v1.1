<?php

namespace App\Console\Commands;

use App\Models\SuratKeluar;
use App\Services\KopSuratService;
use App\Services\SuratKeluarFinalQrService;
use Illuminate\Console\Command;

class AuditKopSuratDokumenLama extends Command
{
    protected $signature = 'sipadi:audit-kop-surat
        {--dry-run : Menampilkan laporan audit tanpa mengubah data (baca-saja)}
        {--id=* : Batasi audit ke satu atau lebih ID surat keluar}
        {--only-mismatched : Hanya tampilkan dokumen yang signature kopnya berbeda}';

    protected $description = 'Audit read-only daftar dokumen final QR yang signature kopnya berbeda dari kop sesuai tanggal naskah';

    public function __construct(
        private KopSuratService $kopSuratService,
        private SuratKeluarFinalQrService $finalQrService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $ids = collect((array) $this->option('id'))
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values();

        $onlyMismatched = (bool) $this->option('only-mismatched');

        $query = SuratKeluar::query()
            ->with(['fileSurat'])
            ->where('status_surat', SuratKeluar::STATUS_SELESAI)
            ->orderBy('id_surat_keluar');

        if ($ids->isNotEmpty()) {
            $query->whereIn('id_surat_keluar', $ids->all());
        }

        $suratList = $query->get();

        if ($suratList->isEmpty()) {
            $this->warn('Tidak ada dokumen surat keluar berstatus selesai yang ditemukan.');

            return self::SUCCESS;
        }

        $templates = \App\Models\KopSurat::query()
            ->orderByRaw('COALESCE(activated_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();

        $resolveExpectedSig = function (?\Carbon\CarbonInterface $date) use ($templates): string {
            if ($templates->isEmpty()) {
                return 'kop-default';
            }

            if ($date === null) {
                $active = $templates->firstWhere('status_aktif', true) ?? $templates->first();

                return 'kop-'.$active->id;
            }

            $target = $date->copy()->endOfDay();
            $matched = $templates->first(function ($t) use ($target) {
                $activated = $t->activated_at ?? $t->created_at;

                return $activated !== null && $activated->lte($target);
            });

            if (! $matched) {
                $matched = $templates->sortBy(fn ($t) => ($t->activated_at ?? $t->created_at)?->timestamp ?? 0)->first();
            }

            return $matched ? 'kop-'.$matched->id : 'kop-default';
        };

        $this->info('=== AUDIT READ-ONLY KOP SURAT DOKUMEN FINAL ===');
        $this->line('Total dokumen selesai di DB: '.$suratList->count());

        $rows = [];
        $totalChecked = 0;
        $totalMatched = 0;
        $totalMismatched = 0;
        $totalNoFile = 0;

        foreach ($suratList as $surat) {
            $latestFinalFile = $surat->fileSurat
                ->whereIn('jenis_file', ['final_qr', 'final_internal'])
                ->sortByDesc('id')
                ->first();

            if (! $latestFinalFile) {
                $totalNoFile++;

                continue;
            }

            $totalChecked++;

            $targetDate = $surat->tanggal_surat ?? $surat->updated_at ?? $surat->created_at;
            $expectedSig = $resolveExpectedSig($targetDate);

            $actualFilename = trim((string) ($latestFinalFile->nama_file ?: basename((string) $latestFinalFile->path_file)));

            $actualSig = 'legacy';
            if (preg_match('/-(kop-[a-z0-9\-]+)\.pdf$/i', $actualFilename, $matches)) {
                $actualSig = $matches[1];
            }

            $isMatch = strcasecmp($actualSig, $expectedSig) === 0;

            if ($isMatch) {
                $totalMatched++;
            } else {
                $totalMismatched++;
            }

            if (! $onlyMismatched || ! $isMatch) {
                $rows[] = [
                    'id' => (int) $surat->id_surat_keluar,
                    'nomor' => (string) ($surat->nomor_surat ?? '-'),
                    'tanggal' => $targetDate ? $targetDate->format('Y-m-d') : '-',
                    'kop_aktual' => $actualSig,
                    'kop_seharusnya' => $expectedSig,
                    'status' => $isMatch ? 'SESUAI' : 'BERBEDA',
                    'file' => $actualFilename,
                ];
            }
        }

        $headers = ['ID', 'Nomor Surat', 'Tanggal', 'Kop Tersemat', 'Kop Sesuai Periode', 'Status', 'Nama File'];

        if (! empty($rows)) {
            $this->table($headers, array_slice($rows, 0, 100));
            if (count($rows) > 100) {
                $this->comment('Menampilkan 100 dari '.count($rows).' dokumen.');
            }
        } else {
            $this->info('Semua dokumen memiliki kop yang sesuai dengan periodenya.');
        }

        $this->newLine();
        $this->line('Ringkasan:');
        $this->line("- Total dokumen memiliki berkas final: {$totalChecked}");
        $this->line("- Sesuai periode: {$totalMatched}");
        $this->line("- Berbeda (perlu perhatian / tertimpa kop baru): {$totalMismatched}");
        if ($totalNoFile > 0) {
            $this->line("- Dokumen tanpa berkas final: {$totalNoFile}");
        }

        $this->info('Audit selesai (READ-ONLY: tidak ada database/file yang diubah).');

        return self::SUCCESS;
    }
}
