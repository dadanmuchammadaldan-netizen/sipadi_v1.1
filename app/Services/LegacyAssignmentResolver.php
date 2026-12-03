<?php

namespace App\Services;

use App\Models\JabatanAssignment;
use Carbon\CarbonInterface;
use Closure;

final class LegacyAssignmentResolver
{
    /** @var Closure(int): iterable<JabatanAssignment> */
    private Closure $assignmentSource;

    /**
     * The source can be injected for deterministic tests; production uses Assignment history.
     */
    public function __construct(?Closure $assignmentSource = null)
    {
        $this->assignmentSource = $assignmentSource ?? static fn (int $karyawanId): iterable =>
            JabatanAssignment::query()
                ->where('karyawan_id', $karyawanId)
                ->get();
    }

    public function resolve(int $karyawanId, CarbonInterface $eventTime): LegacyAssignmentResolution
    {
        if ($karyawanId <= 0) {
            return LegacyAssignmentResolution::unresolved($karyawanId, $eventTime);
        }

        $candidates = collect(($this->assignmentSource)($karyawanId))
            ->filter(fn ($assignment): bool => $assignment instanceof JabatanAssignment)
            ->values();

        $invalid = $candidates->filter(function (JabatanAssignment $assignment): bool {
            return $assignment->mulai_at !== null
                && $assignment->selesai_at !== null
                && $assignment->selesai_at->lt($assignment->mulai_at);
        });

        if ($invalid->isNotEmpty()) {
            return LegacyAssignmentResolution::conflict(
                $karyawanId,
                $eventTime,
                $invalid->all(),
                'Assignment history contains an invalid period.'
            );
        }

        $valid = $candidates->filter(function (JabatanAssignment $assignment) use ($eventTime): bool {
            return ($assignment->mulai_at === null || $assignment->mulai_at->lte($eventTime))
                && ($assignment->selesai_at === null || $assignment->selesai_at->gte($eventTime));
        })->values();

        if ($valid->count() === 1) {
            return LegacyAssignmentResolution::resolved($karyawanId, $eventTime, $valid->first());
        }

        if ($valid->count() > 1) {
            return LegacyAssignmentResolution::ambiguous($karyawanId, $eventTime, $valid->all());
        }

        return LegacyAssignmentResolution::unresolved($karyawanId, $eventTime);
    }
}
