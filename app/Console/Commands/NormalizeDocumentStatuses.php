<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class NormalizeDocumentStatuses extends Command
{
    protected $signature = 'app:normalize-document-statuses
        {--execute : Terapkan perubahan (default hanya dry-run)}
        {--no-backup : Lewati backup sebelum execute}';

    protected $description = 'Normalisasi status dokumen historis ke status kanonik SIPADI secara aman dan idempotent';

    /** @var array<string,string> */
    private array $mapping = [
        'dikirim' => 'menunggu_persetujuan',
        'menunggu_pemeriksa' => 'menunggu_persetujuan',
        'revisi_ttd' => 'revisi',
        'revisi_konseptor' => 'revisi',
        'menunggu_penandatangan' => 'menunggu_ttd',
        'menunggu_ttd_asli' => 'menunggu_ttd',
        'dibatalkan' => 'batal',
    ];

    /** @var array<int,string> */
    private array $canonical = [
        'draft',
        'menunggu_persetujuan',
        'revisi',
        'menunggu_ttd',
        'selesai',
        'batal',
    ];

    /**
     * @return array<int,array{label:string,table:string,column:string,primaryKey:string}>
     */
    private function tableConfigs(): array
    {
        return [
            [
                'label' => 'Memorandum',
                'table' => 'tb_memo',
                'column' => 'status_memo',
                'primaryKey' => 'id_memo',
            ],
            [
                'label' => 'Surat Keluar',
                'table' => 'tb_surat_keluar',
                'column' => 'status_surat',
                'primaryKey' => 'id_surat_keluar',
            ],
            [
                'label' => 'Surat Tugas',
                'table' => 'tb_surat_tugas',
                'column' => 'status_surat',
                'primaryKey' => 'id_surat_tugas',
            ],
        ];
    }

    public function handle(): int
    {
        $execute = (bool) $this->option('execute');
        $withBackup = ! $this->option('no-backup');
        $mode = $execute ? 'EXECUTE' : 'DRY-RUN';

        $this->info("Mode: {$mode}");
        $this->line('Status kanonik: '.implode(', ', $this->canonical));

        $report = [
            'mode' => $mode,
            'executed_at' => now()->toDateTimeString(),
            'mapping' => $this->mapping,
            'canonical' => $this->canonical,
            'tables' => [],
            'unknown_statuses' => [],
            'changed' => [],
            'backup' => [
                'enabled' => $execute && $withBackup,
                'tables' => [],
            ],
            'verification' => [],
        ];

        foreach ($this->tableConfigs() as $config) {
            $statuses = DB::table($config['table'])
                ->select($config['column'], DB::raw('COUNT(*) as total'))
                ->groupBy($config['column'])
                ->orderBy($config['column'])
                ->get();

            $found = [];
            $unknown = [];
            $planned = [];

            foreach ($statuses as $row) {
                $status = (string) ($row->{$config['column']} ?? '');
                $count = (int) ($row->total ?? 0);
                $found[$status] = $count;

                if (! in_array($status, $this->canonical, true) && ! array_key_exists($status, $this->mapping)) {
                    $unknown[$status] = $count;
                }

                if (array_key_exists($status, $this->mapping) && $count > 0) {
                    $new = $this->mapping[$status];
                    $planned["{$status} => {$new}"] = $count;
                }
            }

            $report['tables'][$config['table']] = [
                'label' => $config['label'],
                'found' => $found,
                'planned_changes' => $planned,
                'unknown' => $unknown,
            ];

            $report['unknown_statuses'][$config['table']] = $unknown;

            $this->newLine();
            $this->info("[{$config['label']}] status ditemukan:");
            if (empty($found)) {
                $this->line('- (kosong)');
            } else {
                foreach ($found as $status => $count) {
                    $this->line("- {$status}: {$count}");
                }
            }

            if (! empty($unknown)) {
                $this->warn("Status tidak dikenali di {$config['label']}: ".implode(', ', array_keys($unknown)));
            }

            if (! empty($planned)) {
                $this->line("Planned update {$config['label']}:");
                foreach ($planned as $map => $count) {
                    $this->line("- {$map} ({$count})");
                }
            }
        }

        if (! $execute) {
            $this->warn('DRY-RUN selesai. Tidak ada data yang diubah.');
            $this->saveReport($report);

            return self::SUCCESS;
        }

        if ($withBackup) {
            $backupSuffix = now()->format('Ymd_His');

            foreach ($this->tableConfigs() as $config) {
                $oldStatuses = array_keys($this->mapping);
                $toBackupCount = DB::table($config['table'])
                    ->whereIn($config['column'], $oldStatuses)
                    ->count();

                if ($toBackupCount <= 0) {
                    continue;
                }

                $backupTable = $config['table'].'_backup_status_'.$backupSuffix;
                DB::statement("CREATE TABLE {$backupTable} AS SELECT * FROM {$config['table']} WHERE 1 = 0");

                DB::table($config['table'])
                    ->whereIn($config['column'], $oldStatuses)
                    ->orderBy($config['primaryKey'])
                    ->chunkById(1000, function ($rows) use ($backupTable): void {
                        $payload = [];
                        foreach ($rows as $row) {
                            $payload[] = (array) $row;
                        }

                        if (! empty($payload)) {
                            DB::table($backupTable)->insert($payload);
                        }
                    }, $config['primaryKey']);

                $report['backup']['tables'][$config['table']] = [
                    'backup_table' => $backupTable,
                    'rows' => (int) $toBackupCount,
                ];

                $this->info("Backup {$config['table']} => {$backupTable} ({$toBackupCount} rows)");
            }
        }

        foreach ($this->tableConfigs() as $config) {
            foreach ($this->mapping as $old => $new) {
                $affected = DB::table($config['table'])
                    ->where($config['column'], $old)
                    ->update([$config['column'] => $new]);

                if ($affected > 0) {
                    $report['changed'][$config['table']]["{$old} => {$new}"] = $affected;
                    $this->info("Updated {$config['table']}: {$old} => {$new} ({$affected})");
                }
            }
        }

        foreach ($this->tableConfigs() as $config) {
            $nonCanonicalCount = DB::table($config['table'])
                ->whereNotIn($config['column'], $this->canonical)
                ->count();

            $report['verification'][$config['table']] = [
                'non_canonical_count' => (int) $nonCanonicalCount,
            ];

            $this->line("Verifikasi {$config['label']}: non-canonical = {$nonCanonicalCount}");
        }

        $this->saveReport($report);
        $this->info('Normalisasi status selesai.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string,mixed>  $report
     */
    private function saveReport(array $report): void
    {
        $path = 'backups/status-normalization/report-'.now()->format('Ymd_His').'.json';
        Storage::disk('local')->put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->line("Report saved: storage/app/{$path}");
    }
}
