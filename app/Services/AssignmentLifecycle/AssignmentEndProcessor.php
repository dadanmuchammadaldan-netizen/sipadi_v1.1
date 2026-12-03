<?php

namespace App\Services\AssignmentLifecycle;

use App\Models\AssignmentLifecycleEvent;
use App\Models\JabatanAssignment;
use Illuminate\Support\Facades\DB;

class AssignmentEndProcessor
{
    public function __construct(
        private CurrentHolderResolver $holderResolver,
        private ?WorkReassignmentEngine $reassignmentEngine = null,
    ) {}

    public function process(JabatanAssignment $assignment): AssignmentLifecycleEvent
    {
        $key = 'assignment-end:' . $assignment->id . ':' . ($assignment->selesai_at?->toISOString() ?? 'open');
        $existing = AssignmentLifecycleEvent::query()->where('lifecycle_key', $key)->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($assignment, $key): AssignmentLifecycleEvent {
            $assignment->refresh();
            $now = now();
            $endAt = $assignment->selesai_at ?? $now;

            if ($assignment->status === JabatanAssignment::STATUS_AKTIF) {
                $assignment->forceFill([
                    'status' => JabatanAssignment::STATUS_SELESAI,
                    'selesai_at' => $endAt,
                ])->save();
            }

            $resolution = $this->holderResolver->resolve((int) $assignment->jabatan_id, $endAt, excludeAssignmentId: (int) $assignment->id);
            $result = $resolution->isResolved() ? 'resolved' : $resolution->status;
            $previewReason = null;

            $reassignmentEvents = [];
            if ($resolution->isResolved() && $this->reassignmentEngine !== null) {
                $preview = $this->reassignmentEngine->preview((int) $assignment->id, (int) $resolution->assignment->id, $endAt);
                if ($preview['status'] !== 'eligible') {
                    $result = 'reassignment_blocked';
                    $previewReason = $preview['reason'];
                } else {
                    $reassignmentEvents = $this->reassignmentEngine->reassign(
                        (int) $assignment->id,
                        (int) $resolution->assignment->id,
                        $key,
                        'automatic assignment end',
                        $endAt,
                    );
                    if (collect($reassignmentEvents)->contains(fn ($e) => $e->result !== 'transferred')) {
                        $result = 'reassignment_partial';
                    }
                }
            }

            return AssignmentLifecycleEvent::query()->create([
                'event_type' => 'ASSIGNMENT_ENDED',
                'result' => $result,
                'assignment_id' => $assignment->id,
                'source_assignment_id' => $assignment->id,
                'target_assignment_id' => $resolution->assignment?->id,
                'lifecycle_key' => $key,
                'payload' => [
                    'reason' => $resolution->reason,
                    'preview_reason' => $previewReason,
                    'candidate_ids' => $resolution->candidateIds,
                    'work_reassignment' => $this->reassignmentEngine === null ? 'not_configured' : ($previewReason ? 'blocked' : 'processed'),
                    'reassignment_event_ids' => collect($reassignmentEvents)->pluck('id')->values()->all(),
                ],
                'occurred_at' => $now,
            ]);
        });
    }
}
