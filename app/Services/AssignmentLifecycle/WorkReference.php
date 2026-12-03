<?php

namespace App\Services\AssignmentLifecycle;

final readonly class WorkReference
{
    public function __construct(
        public string $module,
        public string $workType,
        public int|string $workId,
        public string $role,
        public int $sourceAssignmentId,
        public bool $actionable = true,
        public array $metadata = [],
    ) {}

    public function identity(): string
    {
        return implode(':', [$this->module, $this->workType, (string) $this->workId, $this->role]);
    }
}
