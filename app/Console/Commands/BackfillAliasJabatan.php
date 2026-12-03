<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BackfillAliasJabatan extends Command
{
    /** @var array<string,string> */
    private array $safePhraseMappings = [
        'general manager information technology' => 'GM IT',
        'general manager teknologi informasi' => 'GM IT',
        'koordinator pengawas pada divisi satuan pengawas internal pt sang hyang seri' => 'Koordinator Pengawas pada Divisi SPI PT SHS',
        'corporate secretary & risk management' => 'CS & RM',
        'corporate secretary and risk management' => 'CS & RM',
        'tanggung jawab sosial dan lingkungan' => 'TJSL',
        'tanggung jawab sosial & lingkungan' => 'TJSL',
        'assistant vice president' => 'AVP',
        'senior vice president' => 'SVP',
        'vice president' => 'VP',
        'assistant manager' => 'Asst Mgr',
        'corporate secretary' => 'CS',
        'risk management' => 'RM',
        'satuan pengawas internal' => 'SPI',
        'supply chain management' => 'SCM',
        'supply chain manage' => 'SCM',
        'pt sang hyang seri' => 'PT SHS',
        'sang hyang seri' => 'SHS',
        'teknologi informasi' => 'IT',
        'information technology' => 'IT',
        'human capital' => 'HC',
        'general manager' => 'GM',
        'administration' => 'ADM',
        'manager' => 'Mgr',
        'direktur utama' => 'Dirut',
        'direktur' => 'Dir',
        'supervisor' => 'SPV',
        'keuangan' => 'Keu',
        'operasional' => 'OPS',
        'operasi' => 'OPS',
        'pemasaran' => 'Pemasaran',
        'pengadaan' => 'Pengadaan',
        'komersial' => 'Komersial',
        'produksi' => 'Produksi',
        'logistik' => 'Logistik',
    ];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:backfill-alias-jabatan
        {--force : Timpa ulang alias_jabatan yang sudah terisi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backfill alias_jabatan dari nama_jabatan secara aman dan idempotent';

    public function handle(): int
    {
        if (! $this->requiredColumnsExist()) {
            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $usesUpdatedAt = Schema::hasColumn('tb_jabatan', 'updated_at');
        $processed = 0;
        $updated = 0;
        $skipped = 0;

        $this->info('Memulai backfill alias_jabatan...');
        $this->line('Mode: '.($force ? 'FORCE' : 'SAFE'));

        DB::table('tb_jabatan')
            ->select(['id_jabatan', 'nama_jabatan', 'alias_jabatan'])
            ->orderBy('id_jabatan')
            ->chunkById(100, function ($rows) use ($force, $usesUpdatedAt, &$processed, &$updated, &$skipped): void {
                foreach ($rows as $row) {
                    $processed++;

                    $currentAlias = trim((string) ($row->alias_jabatan ?? ''));
                    if (! $force && $currentAlias !== '') {
                        $skipped++;

                        continue;
                    }

                    $generatedAlias = $this->generateAlias((string) ($row->nama_jabatan ?? ''));

                    if ($generatedAlias === '' || $generatedAlias === $currentAlias) {
                        $skipped++;

                        continue;
                    }

                    $payload = ['alias_jabatan' => $generatedAlias];

                    if ($usesUpdatedAt) {
                        $payload['updated_at'] = now();
                    }

                    DB::table('tb_jabatan')
                        ->where('id_jabatan', $row->id_jabatan)
                        ->update($payload);

                    $updated++;
                    $this->line(sprintf('#%d | %s -> %s', $row->id_jabatan, $row->nama_jabatan, $generatedAlias));
                }
            }, 'id_jabatan', 'id_jabatan');

        $this->newLine();
        $this->info('Backfill alias_jabatan selesai.');
        $this->line("Processed: {$processed}");
        $this->line("Updated: {$updated}");
        $this->line("Skipped: {$skipped}");

        return self::SUCCESS;
    }

    private function requiredColumnsExist(): bool
    {
        if (! Schema::hasTable('tb_jabatan')) {
            $this->error('Table tb_jabatan tidak ditemukan.');

            return false;
        }

        foreach (['id_jabatan', 'nama_jabatan', 'alias_jabatan'] as $column) {
            if (! Schema::hasColumn('tb_jabatan', $column)) {
                $this->error("Kolom wajib tidak ditemukan: {$column}");

                return false;
            }
        }

        return true;
    }

    private function generateAlias(string $namaJabatan): string
    {
        $original = trim($namaJabatan);
        if ($original === '') {
            return '';
        }

        $alias = $original;

        foreach ($this->safePhraseMappings as $phrase => $replacement) {
            $pattern = '/(?<!\S)'.str_replace('\ ', '\s+', preg_quote($phrase, '/')).'(?!\S)/iu';
            $alias = preg_replace($pattern, $replacement, $alias) ?? $alias;
        }

        $alias = preg_replace('/\s+/', ' ', trim($alias)) ?? trim($alias);

        return $this->limitAlias($alias);
    }

    private function limitAlias(string $alias): string
    {
        return Str::limit(trim($alias), 50, '');
    }
}
