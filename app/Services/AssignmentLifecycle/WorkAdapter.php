<?php

namespace App\Services\AssignmentLifecycle;

interface WorkAdapter
{
    /** @return iterable<WorkReference> */
    public function discover(int $sourceAssignmentId): iterable;

    public function transfer(WorkReference $work, int $targetAssignmentId): void;
}
