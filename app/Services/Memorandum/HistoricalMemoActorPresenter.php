<?php

namespace App\Services\Memorandum;

use App\Models\Memo;
use App\Services\LegacyAssignmentResolver;
use Carbon\CarbonImmutable;

final class HistoricalMemoActorPresenter
{
    public function __construct(private readonly LegacyAssignmentResolver $resolver) {}

    public function context(Memo $memo, string $role): array
    {
        $actorId = (int) ($memo->{$role . '_id'} ?? 0);
        $explicitId = $memo->{$role . '_assignment_id'} ?? null;
        if ((int) $explicitId > 0) {
            return ['status' => 'resolved', 'assignment_id' => (int) $explicitId, 'label' => 'Assignment #' . (int) $explicitId, 'reason' => null];
        }
        if ($actorId <= 0 || $memo->created_at === null) {
            return ['status' => 'unresolved', 'assignment_id' => null, 'label' => 'Tanggal aksi tidak jelas', 'reason' => 'Actor event time is unavailable.'];
        }
        $result = $this->resolver->resolve($actorId, CarbonImmutable::instance($memo->created_at));
        return ['status' => $result->status, 'assignment_id' => $result->assignment?->id, 'label' => match ($result->status) {
            'resolved' => 'Assignment #' . $result->assignment?->id,
            'ambiguous' => 'Ambiguous',
            'conflict' => 'Conflict',
            default => 'Tidak ditemukan',
        }, 'reason' => $result->reason];
    }
}
