<?php

namespace App\Console\Commands;

use App\Models\DocumentInbox;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncDisposisiReadStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sipadi:sync-disposisi-read-status
        {--execute : Terapkan pembaruan status ke database (default: dry-run)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi status baca disposisi masuk yang secara riil sudah ditindaklanjuti/didisposisikan oleh penerima';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $execute = (bool) $this->option('execute');

        $this->info($execute
            ? '=== Menjalankan Sinkronisasi Status Baca Disposisi Masuk (MODE: EXECUTE) ==='
            : '=== Simulasi Sinkronisasi Status Baca Disposisi Masuk (MODE: DRY-RUN) ===');

        if (! Schema::hasTable('tb_disposisi_suratmasuk_detail') || ! Schema::hasTable('tb_disposisi_suratmasuk')) {
            $this->error('Tabel disposisi surat masuk tidak ditemukan.');
            return self::FAILURE;
        }

        $query = DB::table('tb_disposisi_suratmasuk_detail as d')
            ->join('tb_disposisi_suratmasuk as p', 'p.id_disposisi_suratmasuk', '=', 'd.disposisi_suratmasuk_id')
            ->leftJoin('tb_karyawan as k', 'k.id_karyawan', '=', 'd.kepada_id')
            ->where('d.status_detail', 'didisposisi')
            ->where(function ($q): void {
                $q->whereExists(function ($sub): void {
                    $sub->selectRaw(1)
                        ->from('tb_disposisi_suratmasuk as c')
                        ->whereColumn('c.surat_masuk_id', 'p.surat_masuk_id')
                        ->where('c.status', 'aktif')
                        ->where(function ($w): void {
                            $w->whereColumn('c.dibuat_oleh', 'd.kepada_id')
                                ->orWhereColumn('c.assignment_id', 'd.kepada_assignment_id');
                        });
                })
                ->orWhere(function ($sub): void {
                    $sub->whereNotNull('d.tanggapan')
                        ->where('d.tanggapan', '!=', '');
                });
            })
            ->select([
                'd.id_disposisi_suratmasuk_detail',
                'd.kepada_id',
                'd.kepada_assignment_id',
                'k.nama_karyawan',
                'p.surat_masuk_id',
                'd.tanggal',
            ]);

        $affectedRows = $query->get();
        $totalCount = $affectedRows->count();

        if ($totalCount === 0) {
            $this->info('Semua data disposisi masuk sudah sinkron. Tidak ada record unread yang tersangkut.');
            return self::SUCCESS;
        }

        $userGroups = $affectedRows->groupBy('nama_karyawan');

        $this->info("Ditemukan {$totalCount} record disposisi masuk dari {$userGroups->count()} pengguna yang sudah di-follow-up tetapi masih berstatus unread:");
        $tableData = [];
        foreach ($userGroups as $nama => $rows) {
            $tableData[] = [
                'Nama Pengguna' => $nama ?: 'ID: ' . $rows->first()->kepada_id,
                'Jumlah Record' => $rows->count(),
            ];
        }
        $this->table(['Nama Pengguna', 'Jumlah Record'], $tableData);

        if (! $execute) {
            $this->warn("\n[DRY-RUN] Tidak ada data yang diubah. Jalankan dengan opsi --execute untuk menerapkan pembaruan.");
            return self::SUCCESS;
        }

        $detailIds = $affectedRows->pluck('id_disposisi_suratmasuk_detail')->all();
        $now = now();

        $updatedCount = DB::table('tb_disposisi_suratmasuk_detail')
            ->whereIn('id_disposisi_suratmasuk_detail', $detailIds)
            ->where('status_detail', 'didisposisi')
            ->update([
                'status_detail' => 'dibaca',
                'updated_at' => $now,
            ]);

        // Sync corresponding DocumentInbox entries if any
        if (Schema::hasTable('tb_document_inbox')) {
            DB::table('tb_document_inbox')
                ->whereIn('origin_id', $detailIds)
                ->where('inbox_type', DocumentInbox::TYPE_DISPOSISI_MASUK)
                ->where('status', DocumentInbox::STATUS_UNREAD)
                ->update([
                    'status' => DocumentInbox::STATUS_READ,
                    'read_at' => $now,
                    'updated_at' => $now,
                ]);
        }

        $this->info("\n[BERHASIL] Sebanyak {$updatedCount} record disposisi masuk berhasil disinkronkan ke status 'dibaca'.");
        $this->info("Notifikasi badge untuk seluruh pengguna terkait kini telah bersih dan akurat.");

        return self::SUCCESS;
    }
}
