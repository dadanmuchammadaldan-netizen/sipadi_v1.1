<?php

namespace App\Services\AssignmentLifecycle\Adapters;

use App\Models\JabatanAssignment;
use App\Models\SuratKeluarPemeriksa;
use App\Services\AssignmentLifecycle\WorkAdapter;
use App\Services\AssignmentLifecycle\WorkReference;

class SuratKeluarPemeriksaWorkAdapter implements WorkAdapter
{
    public function discover(int $sourceAssignmentId): iterable
    {
        return SuratKeluarPemeriksa::query()
            ->where('assignment_id', $sourceAssignmentId)
            ->where('status_pemeriksa', 'pending')
            ->whereNull('tanggal_keputusan')
            ->whereHas('suratKeluar', fn ($query) => $query->whereIn('status_surat', ['draft', 'revisi', 'menunggu_persetujuan', 'menunggu_ttd', 'menunggu_ttd_asli']))
            ->get(['id', 'status_pemeriksa'])
            ->map(fn (SuratKeluarPemeriksa $row): WorkReference => new WorkReference(
                'surat_keluar', 'pemeriksa', $row->id, 'pemeriksa', $sourceAssignmentId,
                true, ['status' => $row->status_pemeriksa]
            ));
    }

    public function transfer(WorkReference $work, int $targetAssignmentId): void
    {
        $target = JabatanAssignment::query()->find($targetAssignmentId);
        if (! $target) {
            return;
        }

        SuratKeluarPemeriksa::query()->whereKey($work->workId)->update([
            'assignment_id' => $targetAssignmentId,
            'karyawan_id' => $target->karyawan_id,
        ]);
    }
}
