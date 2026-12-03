<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BackfillDisposisiSuratMasuk extends Command
{
    protected $signature = 'app:backfill-disposisi-suratmasuk';

    protected $description = 'Backfill idempotent data disposisi Surat Masuk dari tabel legacy ke tabel baru';

    public function handle(): int
    {
        if (! $this->requiredTablesExist()) {
            return self::FAILURE;
        }

        $headerInserted = 0;
        $headerSkipped = 0;
        $detailInserted = 0;
        $detailSkipped = 0;
        $detailInvalid = 0;

        DB::transaction(function () use (&$headerInserted, &$headerSkipped, &$detailInserted, &$detailSkipped, &$detailInvalid): void {
            $legacyHeaders = DB::table('tb_disposisi_surat')
                ->orderBy('id_disposisi_surat')
                ->get();

            foreach ($legacyHeaders as $legacyHeader) {
                $targetHeaderId = $this->findOrCreateTargetHeader($legacyHeader, $headerInserted, $headerSkipped);

                $legacyDetails = DB::table('tb_disposisi_surat_detail')
                    ->where('disposisi_surat_id', $legacyHeader->id_disposisi_surat)
                    ->orderBy('id_disposisi_surat_detail')
                    ->get();

                foreach ($legacyDetails as $legacyDetail) {
                    if ($legacyDetail->perintah_id === null || $legacyDetail->tanggal === null) {
                        $detailInvalid++;

                        continue;
                    }

                    // Backfill ini hanya untuk data legacy. Data baru tetap lewat dual-write.
                    if ($this->targetDetailExists($targetHeaderId, $legacyDetail)) {
                        $detailSkipped++;

                        continue;
                    }

                    DB::table('tb_disposisi_suratmasuk_detail')->insert([
                        'disposisi_suratmasuk_id' => $targetHeaderId,
                        'kepada_id' => $legacyDetail->kepada_id,
                        'perintah_id' => $legacyDetail->perintah_id,
                        'catatan' => $legacyDetail->catatan,
                        'tanggal' => $legacyDetail->tanggal,
                        'status_detail' => $legacyDetail->status_detail,
                        'created_at' => $legacyDetail->created_at,
                        'updated_at' => $legacyDetail->updated_at,
                    ]);

                    $detailInserted++;
                }
            }
        });

        $this->info('Backfill disposisi Surat Masuk selesai.');
        $this->line("Header inserted: {$headerInserted}");
        $this->line("Header skipped: {$headerSkipped}");
        $this->line("Detail inserted: {$detailInserted}");
        $this->line("Detail skipped: {$detailSkipped}");
        $this->line("Detail invalid skipped: {$detailInvalid}");
        $this->line('Belum switch read. Tabel legacy tetap dipertahankan.');

        return self::SUCCESS;
    }

    private function requiredTablesExist(): bool
    {
        $requiredTables = [
            'tb_disposisi_surat',
            'tb_disposisi_surat_detail',
            'tb_disposisi_suratmasuk',
            'tb_disposisi_suratmasuk_detail',
        ];

        foreach ($requiredTables as $table) {
            if (! Schema::hasTable($table)) {
                $this->error("Table wajib tidak ditemukan: {$table}");

                return false;
            }
        }

        return true;
    }

    private function findOrCreateTargetHeader(object $legacyHeader, int &$headerInserted, int &$headerSkipped): int
    {
        $targetHeaderId = DB::table('tb_disposisi_suratmasuk')
            ->where('surat_masuk_id', $legacyHeader->surat_masuk_id)
            ->where('dibuat_oleh', $legacyHeader->dibuat_oleh)
            ->where('tanggal_mulai', $legacyHeader->tanggal_mulai)
            ->where('status', $legacyHeader->status)
            ->where('created_at', $legacyHeader->created_at)
            ->where('updated_at', $legacyHeader->updated_at)
            ->value('id_disposisi_suratmasuk');

        if ($targetHeaderId !== null) {
            $headerSkipped++;

            return (int) $targetHeaderId;
        }

        $targetHeaderId = DB::table('tb_disposisi_suratmasuk')->insertGetId([
            'surat_masuk_id' => $legacyHeader->surat_masuk_id,
            'dibuat_oleh' => $legacyHeader->dibuat_oleh,
            'tanggal_mulai' => $legacyHeader->tanggal_mulai,
            'status' => $legacyHeader->status,
            'created_at' => $legacyHeader->created_at,
            'updated_at' => $legacyHeader->updated_at,
        ], 'id_disposisi_suratmasuk');

        $headerInserted++;

        return (int) $targetHeaderId;
    }

    private function targetDetailExists(int $targetHeaderId, object $legacyDetail): bool
    {
        return DB::table('tb_disposisi_suratmasuk_detail')
            ->where('disposisi_suratmasuk_id', $targetHeaderId)
            ->where('kepada_id', $legacyDetail->kepada_id)
            ->where('perintah_id', $legacyDetail->perintah_id)
            ->where('catatan', $legacyDetail->catatan)
            ->where('tanggal', $legacyDetail->tanggal)
            ->where('status_detail', $legacyDetail->status_detail)
            ->where('created_at', $legacyDetail->created_at)
            ->where('updated_at', $legacyDetail->updated_at)
            ->exists();
    }
}
