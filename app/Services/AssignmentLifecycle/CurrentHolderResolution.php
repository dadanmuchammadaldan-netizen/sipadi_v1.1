<?php

namespace App\Services\AssignmentLifecycle;

use App\Models\JabatanAssignment;

final class CurrentHolderResolution
{
    private function __construct(
        public readonly string $status,
        public readonly ?JabatanAssignment $assignment = null,
        public readonly array $candidateIds = [],
        public readonly ?string $reason = null,
    ) {}

    public static function resolved(JabatanAssignment $assignment): self
    {
        return new self('resolved', $assignment);
    }

    public static function unresolved(string $reason): self
    {
        return new self('unresolved', reason: $reason);
    }

    public static function conflict(array $candidateIds, string $reason): self
    {
        return new self('conflict', candidateIds: $candidateIds, reason: $reason);
    }

    public function isResolved(): bool
    {
        return $this->status === 'resolved' && $this->assignment !== null;
    }
}
