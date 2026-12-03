<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BackfillTembusanMemo extends Command
{
    protected $signature = 'app:backfill-tembusan-memo';

    protected $description = 'Backfill tb_tembusan_memo dari tb_memo_penerima untuk data tembusan memorandum secara idempotent';

    public function handle(): int
    {
        if (! $this->requiredTablesExist()) {
            return self::FAILURE;
        }

        $rows = DB::table('tb_memo_penerima')
            ->select(['memo_id', 'karyawan_id'])
            ->where('tipe', 'tembusan')
            ->whereNotNull('karyawan_id')
            ->distinct()
            ->orderBy('memo_id')
            ->orderBy('karyawan_id')
            ->get();

        if ($rows->isEmpty()) {
            $this->info('Tidak ada data tembusan memorandum untuk dibackfill.');

            return self::SUCCESS;
        }

        $now = now();
        $inserted = 0;

        $rows->chunk(500)->each(function (Collection $chunk) use ($now, &$inserted): void {
            $payload = $chunk->map(function ($row) use ($now): array {
                return [
                    'id_memo' => (int) $row->memo_id,
                    'id_karyawan' => (int) $row->karyawan_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })->all();

            $inserted += DB::table('tb_tembusan_memo')->insertOrIgnore($payload);
        });

        $this->info('Backfill tb_tembusan_memo selesai.');
        $this->line('Sumber: tb_memo_penerima (tipe = tembusan)');
        $this->line('Diproses: '.$rows->count());
        $this->line('Baris baru ditambahkan: '.$inserted);

        return self::SUCCESS;
    }

    private function requiredTablesExist(): bool
    {
        if (! Schema::hasTable('tb_memo_penerima')) {
            $this->error('Table tb_memo_penerima tidak ditemukan.');

            return false;
        }

        if (! Schema::hasTable('tb_tembusan_memo')) {
            $this->error('Table tb_tembusan_memo tidak ditemukan. Jalankan migrasi terlebih dahulu.');

            return false;
        }

        foreach (['memo_id', 'karyawan_id', 'tipe'] as $column) {
            if (! Schema::hasColumn('tb_memo_penerima', $column)) {
                $this->error("Kolom wajib tidak ditemukan di tb_memo_penerima: {$column}");

                return false;
            }
        }

        foreach (['id_memo', 'id_karyawan'] as $column) {
            if (! Schema::hasColumn('tb_tembusan_memo', $column)) {
                $this->error("Kolom wajib tidak ditemukan di tb_tembusan_memo: {$column}");

                return false;
            }
        }

        return true;
    }
}
