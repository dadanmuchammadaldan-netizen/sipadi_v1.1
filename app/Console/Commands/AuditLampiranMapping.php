<?php

namespace App\Console\Commands;

use App\Services\StoragePathService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditLampiranMapping extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'files:audit-mapping';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audit pemetaan format path lampiran (baru, lama terpetakan, tidak dikenal) pada database';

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
        $this->info('Memulai audit pemetaan path berkas lampiran...');

        $legacyPrefixes = array_keys(StoragePathService::legacyToTargetPrefixes());
        $newPrefixes = ['documents/', 'signatures/', 'temp/'];

        $summaryRows = [];
        $unknownDetails = [];

        foreach ($this->targets as $table => $column) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                $summaryRows[] = [$table, 0, 0, 0, 0, 'Tabel/kolom tidak ditemukan'];

                continue;
            }

            $total = 0;
            $pathBaru = 0;
            $pathLamaTerpetakan = 0;
            $tidakDikenal = 0;
            $unknownPrefixes = [];

            // Menggunakan cursor() agar hemat memori (tidak memuat semua baris sekaligus)
            foreach (DB::table($table)->select($column)->cursor() as $row) {
                $raw = $row->$column;
                if ($raw === null || trim((string) $raw) === '') {
                    continue;
                }

                $total++;
                $normalized = $this->normalizePath((string) $raw);

                // Cek path baru
                $isNew = false;
                foreach ($newPrefixes as $prefix) {
                    if (str_starts_with($normalized, $prefix)) {
                        $isNew = true;
                        break;
                    }
                }

                if ($isNew) {
                    $pathBaru++;

                    continue;
                }

                // Cek path lama terpetakan
                $isLegacy = false;
                foreach ($legacyPrefixes as $prefix) {
                    if (str_starts_with($normalized, $prefix)) {
                        $isLegacy = true;
                        break;
                    }
                }

                if ($isLegacy) {
                    $pathLamaTerpetakan++;

                    continue;
                }

                // Path tidak dikenal
                $tidakDikenal++;
                $parts = explode('/', $normalized);
                $prefixSegment = count($parts) > 1 ? $parts[0].'/' : '[root]';
                $unknownPrefixes[$prefixSegment] = ($unknownPrefixes[$prefixSegment] ?? 0) + 1;
            }

            $summaryRows[] = [
                $table,
                number_format($total),
                number_format($pathBaru),
                number_format($pathLamaTerpetakan),
                number_format($tidakDikenal),
            ];

            if (! empty($unknownPrefixes)) {
                arsort($unknownPrefixes);
                $unknownDetails[$table] = array_slice($unknownPrefixes, 0, 5, true);
            }
        }

        $this->newLine();
        $this->table(
            ['Tabel', 'Total Baris', 'Path Baru', 'Path Lama Terpetakan', 'Tidak Dikenal'],
            $summaryRows
        );

        if (! empty($unknownDetails)) {
            $this->newLine();
            $this->warn('Daftar awalan path "Tidak Dikenal" (maksimal 5 teratas per tabel):');

            foreach ($unknownDetails as $table => $prefixes) {
                $this->line("<comment>[{$table}]</comment>");
                foreach ($prefixes as $prefix => $count) {
                    $this->line("  - {$prefix}: {$count} baris");
                }
            }
        } else {
            $this->newLine();
            $this->info('Tidak ditemukan awalan path "Tidak Dikenal" pada tabel yang diaudit.');
        }

        return self::SUCCESS;
    }

    /**
     * Normalisasi path seperti StoragePathService::normalizePath.
     */
    private function normalizePath(string $path): string
    {
        $normalized = trim(str_replace('\\', '/', $path));
        $normalized = ltrim($normalized, '/');

        if (str_starts_with($normalized, 'storage/app/public/')) {
            $normalized = substr($normalized, strlen('storage/app/public/'));
        } elseif (str_starts_with($normalized, 'storage/')) {
            $normalized = substr($normalized, strlen('storage/'));
        }

        return $normalized;
    }
}
