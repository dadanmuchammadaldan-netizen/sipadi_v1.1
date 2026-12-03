<?php

namespace App\Console\Commands;

use App\Models\UserActivityLog;
use Illuminate\Console\Command;

class ActivityLogPrune extends Command
{
    protected $signature = 'activity-log:prune {--days=7 : Jumlah hari retensi log yang dipertahankan}';

    protected $description = 'Prune user activity logs older than retention period (default: 7 days)';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: 7);
        $cutoff = now()->subDays($days);

        $deleted = UserActivityLog::query()
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Berhasil membersihkan {$deleted} data log aktivitas yang berusia lebih dari {$days} hari.");

        return self::SUCCESS;
    }
}
