<?php

namespace App\Services\AssignmentLifecycle;

use App\Models\JabatanAssignment;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class CurrentHolderResolver
{
    public function resolve(int $jabatanId, ?CarbonInterface $at = null, ?int $excludeAssignmentId = null): CurrentHolderResolution
    {
        $at ??= now();

        // Current status is mutable; historical holder checks use the effective period.
        $historical = $at->isPast();
        $assignments = JabatanAssignment::query()
            ->with('assignmentType')
            ->where('jabatan_id', $jabatanId)
            ->when($excludeAssignmentId !== null, fn ($query) => $query->where('id', '!=', $excludeAssignmentId))
            ->get()
            ->when(! $historical, fn (Collection $items): Collection => $items->filter(
                fn (JabatanAssignment $assignment): bool => $assignment->status === JabatanAssignment::STATUS_AKTIF
            ))
            ->filter(fn (JabatanAssignment $assignment): bool => $this->effectiveAt($assignment, $at))
            ->values();

        $endedReplacements = null;
        if ($assignments->isEmpty()) {
            $endedReplacements = JabatanAssignment::query()
                ->with(['assignmentType', 'replacedAssignment.assignmentType'])
                ->where('jabatan_id', $jabatanId)
                ->when($excludeAssignmentId !== null, fn ($query) => $query->where('id', '!=', $excludeAssignmentId))
                ->whereIn('status', [JabatanAssignment::STATUS_AKTIF, JabatanAssignment::STATUS_SELESAI])
                ->whereNotNull('replaced_assignment_id')
                ->whereNotNull('selesai_at')
                ->where('selesai_at', '<', $at)
                ->get();
        }

        return $this->decide($assignments, $at, $excludeAssignmentId, $endedReplacements);
    }

    /**
     * Pure in-memory decision logic based on candidates.
     *
     * @param Collection<int, JabatanAssignment> $assignments
     * @param Collection<int, JabatanAssignment>|null $endedReplacements
     */
    public function decide(
        Collection $assignments,
        CarbonInterface $at,
        ?int $excludeAssignmentId = null,
        ?Collection $endedReplacements = null
    ): CurrentHolderResolution {
        if ($excludeAssignmentId !== null) {
            $assignments = $assignments->reject(
                fn (JabatanAssignment $a): bool => (int) $a->id === $excludeAssignmentId
            )->values();
        }

        if ($assignments->isEmpty()) {
            $endedReplacement = ($endedReplacements ?? collect())
                ->filter(fn (JabatanAssignment $assignment): bool => $excludeAssignmentId === null || (int) $assignment->id !== $excludeAssignmentId)
                ->filter(fn (JabatanAssignment $assignment): bool => $this->isTemporary($assignment))
                ->filter(fn (JabatanAssignment $assignment): bool =>
                    $assignment->replacedAssignment instanceof JabatanAssignment
                    && ($excludeAssignmentId === null || (int) $assignment->replacedAssignment->id !== $excludeAssignmentId)
                    && $this->validReplacementTarget($assignment->replacedAssignment, $at)
                )
                ->values();

            if ($endedReplacement->count() === 1) {
                return CurrentHolderResolution::resolved($endedReplacement->first()->replacedAssignment);
            }

            if ($endedReplacement->count() > 1) {
                return CurrentHolderResolution::conflict(
                    $endedReplacement->pluck('replaced_assignment_id')->map(fn ($id): int => (int) $id)->all(),
                    'Multiple ended assignments point to valid replacement targets.'
                );
            }

            return CurrentHolderResolution::unresolved('No active assignment is effective for the jabatan.');
        }

        $temporary = $assignments->filter(fn (JabatanAssignment $assignment): bool => $this->isTemporary($assignment));
        $validTemporary = $temporary->filter(fn (JabatanAssignment $assignment): bool => $this->replacementIsValid($assignment, $at));

        if ($validTemporary->count() > 1) {
            return CurrentHolderResolution::conflict(
                $validTemporary->pluck('id')->map(fn ($id): int => (int) $id)->all(),
                'Multiple valid temporary replacement assignments exist.'
            );
        }

        if ($validTemporary->count() === 1) {
            return CurrentHolderResolution::resolved($validTemporary->first());
        }

        $definitive = $assignments->filter(fn (JabatanAssignment $assignment): bool => ! $this->isTemporary($assignment));

        if ($definitive->count() === 1) {
            return CurrentHolderResolution::resolved($definitive->first());
        }

        if ($definitive->count() > 1) {
            return CurrentHolderResolution::conflict(
                $definitive->pluck('id')->map(fn ($id): int => (int) $id)->all(),
                'Multiple definitive assignments are effective for the jabatan.'
            );
        }

        return CurrentHolderResolution::unresolved('No valid definitive replacement assignment exists.');
    }

    private function effectiveAt(JabatanAssignment $assignment, CarbonInterface $at): bool
    {
        return ($assignment->mulai_at === null || $assignment->mulai_at->lte($at))
            && ($assignment->selesai_at === null || $assignment->selesai_at->gte($at));
    }

    private function isTemporary(JabatanAssignment $assignment): bool
    {
        return in_array(strtoupper(trim((string) $assignment->assignmentType?->code)), ['PLH', 'PLT', 'PJS'], true);
    }

    private function replacementIsValid(JabatanAssignment $temporary, CarbonInterface $at): bool
    {
        $sourceId = (int) ($temporary->replaced_assignment_id ?? 0);

        if ($sourceId <= 0) {
            return false;
        }

        $source = $temporary->relationLoaded('replacedAssignment')
            ? $temporary->replacedAssignment
            : JabatanAssignment::query()->with('assignmentType')->find($sourceId);

        return $source instanceof JabatanAssignment
            && ! $this->isTemporary($source)
            && $this->effectiveAt($source, $at);
    }

    private function validReplacementTarget(?JabatanAssignment $target, CarbonInterface $at): bool
    {
        return $target instanceof JabatanAssignment
            && ! $this->isTemporary($target)
            && $target->status === JabatanAssignment::STATUS_AKTIF
            && ($target->mulai_at === null || $target->mulai_at->lte($at))
            && ($target->selesai_at === null || $target->selesai_at->gte($at));
    }
}
