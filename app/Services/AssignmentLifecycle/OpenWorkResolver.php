<?php

namespace App\Services\AssignmentLifecycle;

class OpenWorkResolver
{
    /** @param iterable<WorkAdapter> $adapters */
    public function __construct(private iterable $adapters) {}

    /** @return list<WorkReference> */
    public function resolve(int $sourceAssignmentId): array
    {
        $work = [];
        foreach ($this->adapters as $adapter) {
            foreach ($adapter->discover($sourceAssignmentId) as $reference) {
                if ($reference instanceof WorkReference && $reference->actionable) {
                    $work[] = $reference;
                }
            }
        }

        return $work;
    }
}
