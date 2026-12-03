<?php

namespace App\Services\AssignmentLifecycle\Adapters;

use App\Models\JabatanAssignment;
use App\Models\SuratTugas;
use App\Services\AssignmentLifecycle\WorkAdapter;
use App\Services\AssignmentLifecycle\WorkReference;

class SuratTugasPenandatanganWorkAdapter implements WorkAdapter
{
    public function discover(int $sourceAssignmentId): iterable
    {
        return SuratTugas::query()
            ->where('penandatangan_assignment_id', $sourceAssignmentId)
            ->whereIn('status_surat', [
                'draft',
                'revisi',
                'menunggu_persetujuan',
                'menunggu_ttd',
            ])
            ->get(['id_surat_tugas', 'status_surat'])
            ->map(fn (SuratTugas $row): WorkReference => new WorkReference(
                'surat_tugas', 'penandatangan', $row->id_surat_tugas, 'penandatangan', $sourceAssignmentId,
                true, ['status' => $row->status_surat]
            ));
    }

    public function transfer(WorkReference $work, int $targetAssignmentId): void
    {
        $target = JabatanAssignment::query()->find($targetAssignmentId);
        if (! $target) {
            return;
        }

        SuratTugas::query()->whereKey($work->workId)->update([
            'penandatangan_assignment_id' => $targetAssignmentId,
            'penandatangan_id' => $target->karyawan_id,
        ]);
    }
}
