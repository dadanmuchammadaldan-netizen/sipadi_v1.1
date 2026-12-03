<?php

namespace App\Services;

use App\Models\JabatanAssignment;
use Carbon\CarbonInterface;

final class LegacyAssignmentResolution
{
    private function __construct(
        public readonly string $status,
        public readonly int $karyawanId,
        public readonly CarbonInterface $eventTime,
        public readonly ?JabatanAssignment $assignment = null,
        public readonly array $candidates = [],
        public readonly string $code = '',
        public readonly ?string $reason = null,
    ) {}

    public static function resolved(int $karyawanId, CarbonInterface $eventTime, JabatanAssignment $assignment): self
    {
        return new self('resolved', $karyawanId, $eventTime, $assignment, [$assignment], 'ASSIGNMENT_RESOLVED');
    }

    public static function ambiguous(int $karyawanId, CarbonInterface $eventTime, array $candidates): self
    {
        return new self('ambiguous', $karyawanId, $eventTime, candidates: $candidates, code: 'ASSIGNMENT_OVERLAP', reason: 'More than one Assignment is valid at the event time.');
    }

    public static function unresolved(int $karyawanId, CarbonInterface $eventTime): self
    {
        return new self('unresolved', $karyawanId, $eventTime, code: 'NO_ASSIGNMENT_IN_PERIOD', reason: 'No Assignment is valid at the event time.');
    }

    public static function conflict(int $karyawanId, CarbonInterface $eventTime, array $candidates, string $reason): self
    {
        return new self('conflict', $karyawanId, $eventTime, candidates: $candidates, code: 'INVALID_ASSIGNMENT_HISTORY', reason: $reason);
    }

    public function isResolved(): bool
    {
        return $this->status === 'resolved' && $this->assignment !== null;
    }
}
