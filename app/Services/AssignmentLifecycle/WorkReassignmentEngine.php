<?php

namespace App\Services\AssignmentLifecycle;

use App\Models\AssignmentLifecycleEvent;
use App\Models\JabatanAssignment;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class WorkReassignmentEngine
{
    /** @param iterable<WorkAdapter> $adapters */
    public function __construct(private OpenWorkResolver $resolver, private iterable $adapters) {}

    /** @return list<AssignmentLifecycleEvent> */
    public function reassign(int $sourceAssignmentId, int $targetAssignmentId, string $lifecycleKey, string $reason = 'automatic assignment end', ?CarbonInterface $effectiveAt = null): array
    {
        $preview = $this->preview($sourceAssignmentId, $targetAssignmentId, $effectiveAt);
        if ($preview['status'] !== 'eligible') {
            return [];
        }

        $adapters = [];
        foreach ($this->adapters as $adapter) {
            $adapters[$adapter::class] = $adapter;
        }
        $events = [];

        foreach ($preview['work'] as $work) {
            $key = implode('|', ['work-reassignment', $lifecycleKey, $sourceAssignmentId, $targetAssignmentId, $work->identity()]);
            $existing = AssignmentLifecycleEvent::query()->where('lifecycle_key', $key)->first();
            if ($existing) {
                $events[] = $existing;
                continue;
            }

            $adapter = $this->adapterFor($work, $adapters);
            if (! $adapter) {
                $events[] = $this->event($key, 'REASSIGNMENT_SKIPPED', 'unresolved', $work, $targetAssignmentId, $reason);
                continue;
            }

            try {
                DB::transaction(function () use ($adapter, $work, $targetAssignmentId): void {
                    $adapter->transfer($work, $targetAssignmentId);
                });
                $events[] = $this->event($key, 'AUTOMATIC_WORK_REASSIGNED', 'transferred', $work, $targetAssignmentId, $reason);
            } catch (\Throwable $exception) {
                $events[] = $this->event($key, 'REASSIGNMENT_FAILED', 'failed', $work, $targetAssignmentId, $exception->getMessage());
            }
        }

        return $events;
    }

    /** Read-only: work uses present record state; effectiveAt validates historical target eligibility. */
    public function preview(int $sourceAssignmentId, int $targetAssignmentId, ?CarbonInterface $effectiveAt = null): array
    {
        $source = $this->assignment($sourceAssignmentId);
        $target = $this->assignment($targetAssignmentId);
        $historical = $effectiveAt !== null && $effectiveAt->lt(now());
        $at = $effectiveAt ?? now();
        $reason = null;
        if (! $source || ! $target || $sourceAssignmentId === $targetAssignmentId) {
            $reason = 'INVALID_ASSIGNMENT';
        } elseif ((int) $source->jabatan_id !== (int) $target->jabatan_id) {
            $reason = 'JABATAN_MISMATCH';
        } elseif (($target->mulai_at !== null && $target->mulai_at->gt($at))
            || ($target->selesai_at !== null && $target->selesai_at->lt($at))) {
            $reason = 'TARGET_OUTSIDE_PERIOD';
        } elseif (! $historical && $target->status !== JabatanAssignment::STATUS_AKTIF) {
            $reason = 'TARGET_INACTIVE';
        } else {
            $holder = $this->holder((int) $source->jabatan_id, $at, excludeAssignmentId: $sourceAssignmentId);
            if (! $holder->isResolved() || (int) $holder->assignment->id !== $targetAssignmentId) {
                $reason = 'TARGET_NOT_UNIQUE_CURRENT_HOLDER';
            }
        }

        return [
            'status' => $reason === null ? 'eligible' : 'unresolved',
            'reason' => $reason,
            'source_assignment_id' => $sourceAssignmentId,
            'target_assignment_id' => $targetAssignmentId,
            'effective_at' => $at->toIso8601String(),
            'work_basis' => 'present_record_state',
            'work' => $reason === null ? $this->resolver->resolve($sourceAssignmentId) : [],
        ];
    }

    protected function assignment(int $id): ?JabatanAssignment
    {
        return JabatanAssignment::query()->find($id);
    }

    protected function holder(int $jabatanId, CarbonInterface $at, ?int $excludeAssignmentId = null): CurrentHolderResolution
    {
        return app(CurrentHolderResolver::class)->resolve($jabatanId, $at, excludeAssignmentId: $excludeAssignmentId);
    }

    private function adapterFor(WorkReference $work, array $adapters): ?WorkAdapter
    {
        foreach ($adapters as $adapter) {
            if (str_contains($adapter::class, 'DocumentInbox') && $work->module === 'document_inbox') return $adapter;
            if (str_contains($adapter::class, 'SuratKeluarPemeriksa') && $work->module === 'surat_keluar' && $work->workType === 'pemeriksa') return $adapter;
            if (str_contains($adapter::class, 'SuratKeluarPenandatangan') && $work->module === 'surat_keluar' && $work->workType === 'penandatangan') return $adapter;
            if (str_contains($adapter::class, 'SuratTugasPemeriksa') && $work->module === 'surat_tugas' && $work->workType === 'pemeriksa') return $adapter;
            if (str_contains($adapter::class, 'SuratTugasPenandatangan') && $work->module === 'surat_tugas' && $work->workType === 'penandatangan') return $adapter;
            if (str_contains($adapter::class, 'Memorandum') && $work->module === 'memorandum') return $adapter;
        }
        return null;
    }

    private function event(string $key, string $type, string $result, WorkReference $work, int $target, string $reason): AssignmentLifecycleEvent
    {
        return AssignmentLifecycleEvent::query()->create([
            'event_type' => $type,
            'result' => $result,
            'source_assignment_id' => $work->sourceAssignmentId,
            'target_assignment_id' => $target,
            'lifecycle_key' => $key,
            'payload' => [
                'module' => $work->module,
                'work_type' => $work->workType,
                'work_id' => $work->workId,
                'role' => $work->role,
                'reason' => $reason,
                'lifecycle_occurrence' => $key,
            ],
            'occurred_at' => now(),
        ]);
    }
}
