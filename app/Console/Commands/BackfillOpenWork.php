<?php

namespace App\Console\Commands;

use App\Models\JabatanAssignment;
use App\Services\AssignmentLifecycle\CurrentHolderResolver;
use App\Services\AssignmentLifecycle\OpenWorkResolver;
use App\Services\AssignmentLifecycle\WorkReassignmentEngine;
use Illuminate\Console\Command;

class BackfillOpenWork extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assignments:backfill-open-work 
                            {--apply : Eksekusi pemindahan data nyata (bawaan: dry-run / simulasi)} 
                            {--assignment= : Filter assignment ID sumber spesifik dipisah koma (misal: 853,4)} 
                            {--module= : Filter modul tertentu (misal: memorandum,surat_keluar,surat_tugas,document_inbox)} 
                            {--force : Lewati konfirmasi interaktif saat menjalankan --apply} 
                            {--csv= : Simpan laporan hasil ke file CSV (path file)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memeriksa dan memindahkan pekerjaan/naskah dinas yang tersangkut pada assignment non-aktif secara aman dan idempoten';

    /**
     * Execute the console command.
     */
    public function handle(
        WorkReassignmentEngine $engine,
        CurrentHolderResolver $resolver,
        OpenWorkResolver $open
    ): int {
        $apply = (bool) $this->option('apply');
        $assignmentOpt = (string) ($this->option('assignment') ?? '');
        $moduleOpt = (string) ($this->option('module') ?? '');
        $csvPath = (string) ($this->option('csv') ?? '');

        $allowedModules = $moduleOpt !== ''
            ? array_map('trim', explode(',', strtolower($moduleOpt)))
            : [];

        $ids = $assignmentOpt !== ''
            ? array_map('intval', explode(',', $assignmentOpt))
            : JabatanAssignment::query()
                ->where('status', '<>', JabatanAssignment::STATUS_AKTIF)
                ->pluck('id')
                ->all();

        $this->info($apply
            ? '>>> MENJALANKAN MODE APLIKASI NYATA (--apply)'
            : '>>> MENJALANKAN MODE SIMULASI / DRY-RUN (Tidak ada data yang diubah)'
        );
        $this->line("Memeriksa " . count($ids) . " assignment non-aktif...\n");

        if ($apply && ! $this->option('force') && ! $this->confirm('Pekerjaan nyata akan dipindahkan. Lanjutkan?')) {
            $this->warn('Eksekusi dibatalkan oleh pengguna.');
            return self::FAILURE;
        }

        $rows = [];
        $csvRows = [];
        $csvRows[] = ['Assignment Lama', 'Jabatan ID', 'Nama Jabatan', 'Jumlah Pekerjaan', 'Rincian Modul', 'Target ID', 'Target Nama', 'Status'];

        foreach ($ids as $sourceId) {
            $work = $open->resolve((int) $sourceId);
            if (! empty($allowedModules)) {
                $work = array_values(array_filter($work, fn ($w) => in_array(strtolower($w->module), $allowedModules, true)));
            }

            if (empty($work)) {
                continue;
            }

            $source = JabatanAssignment::with('jabatan')->find($sourceId);
            if (! $source) {
                continue;
            }

            $jabatanNama = $source->jabatan?->nama_jabatan ?? "Jabatan #{$source->jabatan_id}";
            $countWork = count($work);
            $breakdown = collect($work)->groupBy(fn ($w) => $w->module)->map->count();
            $breakdownStr = $breakdown->map(fn ($n, $m) => "$m=$n")->implode(', ');

            $holder = $resolver->resolve((int) $source->jabatan_id, now(), excludeAssignmentId: $sourceId);

            if (! $holder->isResolved()) {
                $statusMsg = "dilewati: {$holder->status}";
                $rows[] = [$sourceId, "{$source->jabatan_id} ({$jabatanNama})", $countWork, $breakdownStr, '-', '-', $statusMsg];
                $csvRows[] = [$sourceId, $source->jabatan_id, $jabatanNama, $countWork, $breakdownStr, '-', '-', $statusMsg];
                continue;
            }

            $target = $holder->assignment;
            $targetId = (int) $target->id;
            $targetNama = $target->karyawan?->nama_karyawan ?? "User #{$target->karyawan_id}";

            $preview = $engine->preview((int) $sourceId, $targetId, now());
            if (($preview['status'] ?? null) !== 'eligible') {
                $reason = $preview['reason'] ?? 'tidak eligible';
                $statusMsg = "dilewati: {$reason}";
                $rows[] = [$sourceId, "{$source->jabatan_id} ({$jabatanNama})", $countWork, $breakdownStr, $targetId, $targetNama, $statusMsg];
                $csvRows[] = [$sourceId, $source->jabatan_id, $jabatanNama, $countWork, $breakdownStr, $targetId, $targetNama, $statusMsg];
                continue;
            }

            $statusMsg = 'akan dipindah';
            if ($apply) {
                $events = $engine->reassign(
                    (int) $sourceId,
                    $targetId,
                    'backfill:' . now()->format('Ymd'),
                    'Backfill pekerjaan tersangkut sebelum rilis',
                    now()
                );

                $failed = collect($events)->filter(fn ($e) => ($e->result ?? null) !== 'transferred')->count();
                $statusMsg = $failed > 0 ? "sebagian ({$failed} gagal)" : 'dipindah';
            }

            $rows[] = [$sourceId, "{$source->jabatan_id} ({$jabatanNama})", $countWork, $breakdownStr, $targetId, $targetNama, $statusMsg];
            $csvRows[] = [$sourceId, $source->jabatan_id, $jabatanNama, $countWork, $breakdownStr, $targetId, $targetNama, $statusMsg];
        }

        if (empty($rows)) {
            $this->info('Tidak ditemukan assignment non-aktif dengan pekerjaan terbuka.');
            return self::SUCCESS;
        }

        $this->table(
            ['Assignment Lama', 'Jabatan', 'Jml Pekerjaan', 'Rincian Modul', 'Target ID', 'Target Nama', 'Status'],
            $rows
        );

        if ($csvPath !== '') {
            $dir = dirname($csvPath);
            if (! is_dir($dir) && $dir !== '.' && $dir !== '') {
                mkdir($dir, 0755, true);
            }
            $fp = fopen($csvPath, 'w');
            if ($fp) {
                foreach ($csvRows as $line) {
                    fputcsv($fp, $line);
                }
                fclose($fp);
                $this->info("Laporan CSV berhasil disimpan ke: {$csvPath}");
            } else {
                $this->warn("Gagal menulis laporan CSV ke path: {$csvPath}");
            }
        }

        return self::SUCCESS;
    }
}
