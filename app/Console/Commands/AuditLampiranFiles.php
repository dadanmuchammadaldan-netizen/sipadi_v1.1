<?php

namespace App\Console\Commands;

use App\Services\StoragePathService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditLampiranFiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'files:audit-lampiran {--limit-samples=10 : Jumlah maksimal contoh path hilang per tabel}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audit keberadaan fisik berkas lampiran pada penyimpanan menggunakan StoragePathService::resolveExistingAbsolutePath()';

    /**
     * Daftar tabel dan kolom path target.
     *
     * @var array<string,string>
     */
    private array $targets = [
        'tb_memo_lampiran' => 'path_file',
        'tb_surat_keluar_lampiran' => 'path_file',
        'tb_surat_masuk_lampiran' => 'path_file',
        'tb_disposisi_suratmasuk_lampiran' => 'path_file',
        'tb_file_memo' => 'path_file',
        'tb_file_surat' => 'path_file',
        'tb_arsip_sipadi_file' => 'file_path',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Memulai audit keberadaan fisik berkas lampiran...');
        $this->comment('Memeriksa path via StoragePathService::resolveExistingAbsolutePath()...');

        $maxSamples = (int) $this->option('limit-samples');
        if ($maxSamples <= 0) {
            $maxSamples = 10;
        }

        $summaryRows = [];
        $missingSamples = [];

        foreach ($this->targets as $table => $column) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                $summaryRows[] = [$table, 0, 0, 0, '0.0%', 'Tabel/kolom tidak ditemukan'];

                continue;
            }

            $total = 0;
            $ditemukan = 0;
            $hilang = 0;
            $samples = [];

            // Membaca path via cursor() agar memori efisien
            foreach (DB::table($table)->select($column)->cursor() as $row) {
                $raw = $row->$column;
                if ($raw === null || trim((string) $raw) === '') {
                    continue;
                }

                $total++;
                $resolved = StoragePathService::resolveExistingAbsolutePath((string) $raw);

                if ($resolved !== null && is_file($resolved)) {
                    $ditemukan++;
                } else {
                    $hilang++;
                    if (count($samples) < $maxSamples) {
                        $samples[] = (string) $raw;
                    }
                }
            }

            $pct = $total > 0 ? number_format(($ditemukan / $total) * 100, 1).'%' : '0.0%';

            $summaryRows[] = [
                $table,
                number_format($total),
                number_format($ditemukan),
                number_format($hilang),
                $pct,
            ];

            if (! empty($samples)) {
                $missingSamples[$table] = $samples;
            }
        }

        $this->newLine();
        $this->table(
            ['Tabel', 'Total Baris', 'Ditemukan', 'Hilang', 'Persentase Ada'],
            $summaryRows
        );

        if (! empty($missingSamples)) {
            $this->newLine();
            $this->warn("Contoh berkas hilang (maksimal {$maxSamples} per tabel):");

            foreach ($missingSamples as $table => $paths) {
                $this->line("<comment>[{$table}]</comment>");
                foreach ($paths as $idx => $path) {
                    $num = $idx + 1;
                    $this->line("  {$num}. {$path}");
                }
            }
        }

        $this->newLine();
        $this->comment('Catatan: Perintah ini ditujukan untuk dijalankan di SERVER produksi tempat berkas fisik berada.');
        $this->comment('Di lokal, angka "Hilang" yang tinggi merupakan kondisi wajar karena berkas fisik produksi tidak disinkronkan ke lokal.');

        return self::SUCCESS;
    }
}
