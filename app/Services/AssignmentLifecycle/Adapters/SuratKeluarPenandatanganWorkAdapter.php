<?php

namespace App\Services\AssignmentLifecycle\Adapters;

use App\Models\DocumentActor;
use App\Models\JabatanAssignment;
use App\Models\SuratKeluar;
use App\Services\AssignmentLifecycle\WorkAdapter;
use App\Services\AssignmentLifecycle\WorkReference;
use Illuminate\Support\Facades\Schema;

class SuratKeluarPenandatanganWorkAdapter implements WorkAdapter
{
    private static ?bool $hasPenandatanganCol = null;

    public function discover(int $sourceAssignmentId): iterable
    {
        self::$hasPenandatanganCol ??= Schema::hasColumn('tb_surat_keluar', 'penandatangan_assignment_id');
        $hasColumn = self::$hasPenandatanganCol;

        $query = SuratKeluar::query()
            ->whereIn('status_surat', [
                'draft',
                'revisi',
                'menunggu_persetujuan',
                'menunggu_ttd',
                'menunggu_ttd_asli',
            ]);

        if ($hasColumn) {
            $query->where(function ($q) use ($sourceAssignmentId) {
                $q->where('penandatangan_assignment_id', $sourceAssignmentId)
                    ->orWhereHas('documentActors', function ($sub) use ($sourceAssignmentId) {
                        $sub->where('actor_role', DocumentActor::ROLE_SIGNER)
                            ->where('assignment_id', $sourceAssignmentId);
                    });
            });
        } else {
            $sourceAssignment = JabatanAssignment::query()->find($sourceAssignmentId);
            $karyawanId = (int) ($sourceAssignment?->karyawan_id ?? 0);
            $jabatanId = (int) ($sourceAssignment?->jabatan_id ?? 0);

            $query->where(function ($q) use ($sourceAssignmentId, $karyawanId, $jabatanId) {
                $q->whereHas('documentActors', function ($sub) use ($sourceAssignmentId) {
                    $sub->where('actor_role', DocumentActor::ROLE_SIGNER)
                        ->where('assignment_id', $sourceAssignmentId);
                });

                if ($karyawanId > 0 && $jabatanId > 0) {
                    $q->orWhere(function ($legacy) use ($karyawanId, $jabatanId) {
                        $legacy->where('penandatangan_id', $karyawanId)
                            ->whereDoesntHave('documentActors', function ($sub) {
                                $sub->where('actor_role', DocumentActor::ROLE_SIGNER);
                            })
                            ->whereHas('penandatangan', function ($kQ) use ($jabatanId) {
                                $kQ->where('jabatan_id', $jabatanId);
                            });
                    });
                }
            });
        }

        return $query->get(['id_surat_keluar', 'status_surat'])
            ->map(fn (SuratKeluar $row): WorkReference => new WorkReference(
                'surat_keluar', 'penandatangan', $row->id_surat_keluar, 'penandatangan', $sourceAssignmentId,
                true, ['status' => $row->status_surat]
            ));
    }

    public function transfer(WorkReference $work, int $targetAssignmentId): void
    {
        $target = JabatanAssignment::query()->find($targetAssignmentId);
        if (! $target) {
            return;
        }

        $updateData = [
            'penandatangan_id' => $target->karyawan_id,
        ];

        self::$hasPenandatanganCol ??= Schema::hasColumn('tb_surat_keluar', 'penandatangan_assignment_id');
        if (self::$hasPenandatanganCol) {
            $updateData['penandatangan_assignment_id'] = $targetAssignmentId;
        }

        SuratKeluar::query()->whereKey($work->workId)->update($updateData);

        DocumentActor::query()
            ->where('document_type', 'surat_keluar')
            ->where('document_id', $work->workId)
            ->where('actor_role', DocumentActor::ROLE_SIGNER)
            ->update([
                'assignment_id' => $targetAssignmentId,
            ]);
    }
}

