<?php

namespace App\Console\Commands;

use App\Models\JabatanAssignment;
use App\Services\JabatanAssignmentService;
use Illuminate\Console\Command;

class EndExpiredAssignments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assignments:end-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Otomatis menyelesaikan penugasan jabatan (Plt/Plh) yang melewati batas waktu (selesai_at) dan memindahkan pekerjaannya secara sah';

    /**
     * Execute the console command.
     */
    public function handle(JabatanAssignmentService $assignmentService): int
    {
        $now = now();

        $expiredAssignments = JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereNotNull('selesai_at')
            ->where('selesai_at', '<=', $now)
            ->get();

        $count = 0;
        $hasError = false;
        foreach ($expiredAssignments as $assignment) {
            try {
                $assignmentService->endAssignment($assignment, $assignment->selesai_at ?? $now);
                $count++;
            } catch (\Throwable $e) {
                report($e);
                $this->error("Gagal mengakhiri assignment ID {$assignment->id}: " . $e->getMessage());
                $hasError = true;
            }
        }

        $this->info("Berhasil mengakhiri {$count} penugasan jabatan yang telah kedaluwarsa.");

        return $hasError ? self::FAILURE : self::SUCCESS;
    }
}
