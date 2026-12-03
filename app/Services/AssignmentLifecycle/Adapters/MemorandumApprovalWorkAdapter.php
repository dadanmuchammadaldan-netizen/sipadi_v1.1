<?php

namespace App\Services\AssignmentLifecycle\Adapters;

use App\Models\DocumentActor;
use App\Models\JabatanAssignment;
use App\Models\Memo;
use App\Models\MemoApproval;
use App\Services\AssignmentLifecycle\WorkAdapter;
use App\Services\AssignmentLifecycle\WorkReference;
use Illuminate\Support\Facades\Schema;

class MemorandumApprovalWorkAdapter implements WorkAdapter
{
    private static ?bool $hasPenandatanganAssignmentCol = null;
    private static ?bool $hasPemeriksaAssignmentCol = null;
    public function discover(int $sourceAssignmentId): iterable
    {
        return MemoApproval::query()
            ->where('assignment_id', $sourceAssignmentId)
            ->whereIn('status', ['pending', 'menunggu_giliran'])
            ->whereNull('tanggal')
            ->whereHas('memo', fn ($query) => $query->whereIn('status_memo', ['draft', 'revisi', 'menunggu_persetujuan', 'menunggu_ttd']))
            ->get(['id', 'status'])
            ->map(fn (MemoApproval $row): WorkReference => new WorkReference(
                'memorandum', 'approval', $row->id, 'approver', $sourceAssignmentId,
                true, ['status' => $row->status]
            ));
    }

    public function transfer(WorkReference $work, int $targetAssignmentId): void
    {
        $target = JabatanAssignment::query()->find($targetAssignmentId);
        if (! $target) {
            return;
        }

        $approval = MemoApproval::query()->find($work->workId);
        if (! $approval) {
            return;
        }

        $approval->update([
            'assignment_id' => $targetAssignmentId,
            'karyawan_id' => $target->karyawan_id,
        ]);

        $actorRole = $approval->role === MemoApproval::ROLE_PENANDATANGAN
            ? DocumentActor::ROLE_SIGNER
            : DocumentActor::ROLE_REVIEWER;
        $actorSequence = $approval->role === MemoApproval::ROLE_PENANDATANGAN
            ? 1
            : (int) ($approval->urutan ?: 1);

        DocumentActor::query()
            ->where('document_type', 'memorandum')
            ->where('document_id', $approval->memo_id)
            ->where('actor_role', $actorRole)
            ->where('actor_sequence', $actorSequence)
            ->update([
                'assignment_id' => $targetAssignmentId,
            ]);

        $memoUpdate = [];
        if ($approval->role === MemoApproval::ROLE_PENANDATANGAN) {
            $memoUpdate['penandatangan_id'] = $target->karyawan_id;
            self::$hasPenandatanganAssignmentCol ??= Schema::hasColumn('tb_memo', 'penandatangan_assignment_id');
            if (self::$hasPenandatanganAssignmentCol) {
                $memoUpdate['penandatangan_assignment_id'] = $targetAssignmentId;
            }
        } else {
            $memoUpdate['pemeriksa_id'] = $target->karyawan_id;
            self::$hasPemeriksaAssignmentCol ??= Schema::hasColumn('tb_memo', 'pemeriksa_assignment_id');
            if (self::$hasPemeriksaAssignmentCol) {
                $memoUpdate['pemeriksa_assignment_id'] = $targetAssignmentId;
            }
        }

        if (! empty($memoUpdate)) {
            Memo::query()->whereKey($approval->memo_id)->update($memoUpdate);
        }
    }
}

