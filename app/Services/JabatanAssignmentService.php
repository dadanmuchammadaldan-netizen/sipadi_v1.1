<?php

namespace App\Services;

use App\Models\AssignmentLifecycleEvent;
use App\Models\AssignmentType;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\WorkflowAssignmentSnapshot;
use App\Services\AssignmentLifecycle\AssignmentEndProcessor;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class JabatanAssignmentService
{
    public function endAssignment(JabatanAssignment $assignment, ?CarbonInterface $endedAt = null): AssignmentLifecycleEvent
    {
        if ($endedAt !== null) {
            $assignment->forceFill(['selesai_at' => $endedAt])->save();
        }

        $event = app(AssignmentEndProcessor::class)->process($assignment);

        $remaining = JabatanAssignment::query()
            ->where('karyawan_id', $assignment->karyawan_id)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->pluck('id');

        $karyawan = Karyawan::query()->find($assignment->karyawan_id);
        if ($karyawan && (int) $karyawan->current_assignment_id === (int) $assignment->id) {
            $next = $remaining->count() === 1
                ? JabatanAssignment::query()->with('jabatan')->find($remaining->first())
                : null;

            $karyawan->forceFill($next ? [
                'current_assignment_id' => $next->id,
                'jabatan_id' => $next->jabatan_id,
                'direktorat_id' => $next->jabatan?->direktorat_id ?? $karyawan->direktorat_id,
                'lvjabatan_id' => $next->jabatan?->lvjabatan_id ?? $karyawan->lvjabatan_id,
            ] : [
                'current_assignment_id' => null,
            ])->save();
        }

        return $event;
    }
    public function ensureCurrentAssignment(Karyawan $karyawan): ?JabatanAssignment
    {
        if (! Schema::hasTable('tb_jabatan_assignment')) {
            return null;
        }

        $karyawanId = (int) ($karyawan->id_karyawan ?? 0);
        $jabatanId = (int) ($karyawan->jabatan_id ?? 0);

        if ($karyawanId <= 0 || $jabatanId <= 0) {
            return null;
        }

        $current = JabatanAssignment::query()
            ->where('karyawan_id', $karyawanId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->orderByDesc('mulai_at')
            ->orderByDesc('id')
            ->first();

        if ($current && (int) $current->jabatan_id === $jabatanId) {
            $this->syncCurrentAssignmentId($karyawan, $current);

            return $current;
        }

        return $this->changeJabatan($karyawan, $jabatanId);
    }

    public function changeJabatan(Karyawan $karyawan, int $jabatanId, ?int $assignmentTypeId = null, ?int $replacedAssignmentId = null): ?JabatanAssignment
    {
        if (! Schema::hasTable('tb_jabatan_assignment')) {
            $karyawan->forceFill(['jabatan_id' => $jabatanId])->save();

            return null;
        }

        $karyawanId = (int) ($karyawan->id_karyawan ?? 0);

        if ($karyawanId <= 0 || $jabatanId <= 0) {
            return null;
        }

        return DB::transaction(function () use ($karyawan, $jabatanId, $assignmentTypeId, $replacedAssignmentId): JabatanAssignment {
            $now = now();
            $assignmentType = $this->resolveAssignmentType($assignmentTypeId);
            $preserveExistingAssignments = $this->allowsConcurrentAssignments($assignmentType);

            if (! $preserveExistingAssignments) {
                $existingActiveAssignments = JabatanAssignment::query()
                    ->where('karyawan_id', (int) $karyawan->id_karyawan)
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->get();

                foreach ($existingActiveAssignments as $existingAssignment) {
                    $this->endAssignment($existingAssignment, $now);
                }
            }

            $jabatan = \App\Models\Jabatan::query()->find($jabatanId);

            $targetReplacedAssignmentId = $replacedAssignmentId;
            if ($targetReplacedAssignmentId === null && $preserveExistingAssignments) {
                $targetReplacedAssignmentId = JabatanAssignment::query()
                    ->where('jabatan_id', $jabatanId)
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->whereHas('assignmentType', fn ($q) => $q->where('code', 'DEFINITIF'))
                    ->value('id');
            }

            $assignment = JabatanAssignment::query()->create([
                'karyawan_id' => (int) $karyawan->id_karyawan,
                'jabatan_id' => $jabatanId,
                'assignment_type_id' => (int) $assignmentType->id_assignment_type,
                'status' => JabatanAssignment::STATUS_AKTIF,
                'is_primary' => ! $preserveExistingAssignments,
                'mulai_at' => $now,
                'replaced_assignment_id' => $targetReplacedAssignmentId,
            ]);

            $payload = [
                'jabatan_id' => $jabatanId,
                'direktorat_id' => $jabatan?->direktorat_id ?? $karyawan->direktorat_id,
                'lvjabatan_id' => $jabatan?->lvjabatan_id ?? $karyawan->lvjabatan_id,
            ];

            if (Schema::hasColumn('tb_karyawan', 'current_assignment_id')) {
                $payload['current_assignment_id'] = $assignment->id;
            }

            $karyawan->forceFill($payload)->save();

            $this->catchUpUnresolvedWork($assignment);

            return $assignment;
        });
    }

    /**
     * Menyusulkan pengalihan naskah dinas/pekerjaan yang sempat tertahan (unresolved)
     * saat pejabat sebelumnya dinonaktifkan/dimutasi sebelum ada pengganti.
     */
    public function catchUpUnresolvedWork(JabatanAssignment $newActiveAssignment): int
    {
        if ($newActiveAssignment->status !== JabatanAssignment::STATUS_AKTIF) {
            return 0;
        }

        $jabatanId = (int) $newActiveAssignment->jabatan_id;
        if ($jabatanId <= 0) {
            return 0;
        }

        $reassignmentEngine = app(\App\Services\AssignmentLifecycle\WorkReassignmentEngine::class);
        $unresolvedEvents = \App\Models\AssignmentLifecycleEvent::query()
            ->where('event_type', 'ASSIGNMENT_ENDED')
            ->whereIn('result', ['unresolved', 'conflict', 'reassignment_blocked', 'reassignment_partial'])
            ->where(function ($query) use ($jabatanId) {
                $query->whereHas('assignment', function ($q) use ($jabatanId) {
                    $q->where('jabatan_id', $jabatanId);
                })->orWhereHas('sourceAssignment', function ($q) use ($jabatanId) {
                    $q->where('jabatan_id', $jabatanId);
                });
            })
            ->get();

        $transferredCount = 0;
        foreach ($unresolvedEvents as $event) {
            $preview = $reassignmentEngine->preview((int) $event->source_assignment_id, (int) $newActiveAssignment->id);
            if ($preview['status'] !== 'eligible') {
                continue;
            }

            $results = $reassignmentEngine->reassign(
                (int) $event->source_assignment_id,
                (int) $newActiveAssignment->id,
                'catchup:' . $newActiveAssignment->id,
                'Penyusulan pengalihan pekerjaan tertahan ke pejabat baru'
            );

            $event->update(['result' => ! empty($results) ? 'resolved_catchup' : 'resolved_catchup_empty']);
            $transferredCount += count($results);
        }

        return $transferredCount;
    }

    public function allowsConcurrentAssignments(?AssignmentType $assignmentType): bool
    {
        return in_array(strtoupper(trim((string) ($assignmentType?->code ?? ''))), [
            'PLH',
            'PLT',
            'PJS',
        ], true);
    }

    public function buildSnapshot(Karyawan $karyawan, ?int $jabatanId = null, ?AssignmentType $assignmentType = null): array
    {
        $jabatan = $jabatanId !== null && (int) ($karyawan->jabatan_id ?? 0) !== $jabatanId
            ? \App\Models\Jabatan::query()->find($jabatanId)
            : ($karyawan->relationLoaded('jabatan') ? $karyawan->getRelation('jabatan') : $karyawan->jabatan);

        if (! $assignmentType && $karyawan->relationLoaded('activeAssignment')) {
            $assignmentType = $karyawan->activeAssignment?->assignmentType;
        }

        return [
            'karyawan_id' => (int) ($karyawan->id_karyawan ?? 0),
            'nama_karyawan' => $karyawan->nama_karyawan,
            'jabatan_id' => $jabatanId ?? $karyawan->jabatan_id,
            'nama_jabatan' => $jabatan?->nama_jabatan,
            'alias_jabatan' => $jabatan?->alias_jabatan,
            'assignment_type_id' => $assignmentType?->id_assignment_type,
            'assignment_type_code' => $assignmentType?->code,
            'assignment_type_label' => $assignmentType?->display_name,
            'direktorat_id' => $jabatan?->direktorat_id ?? $karyawan->direktorat_id,
            'lvjabatan_id' => $jabatan?->lvjabatan_id ?? $karyawan->lvjabatan_id,
        ];
    }

    public function snapshotWorkflow(
        string $sourceType,
        int $sourceId,
        string $workflowCode,
        string $workflowRole,
        Karyawan $karyawan
    ): WorkflowAssignmentSnapshot {
        $assignment = $this->selectedAssignmentFor($karyawan);

        return app(AssignmentSnapshotService::class)->createFromAssignment(
            $assignment,
            $sourceType,
            $sourceId,
            $workflowCode,
            $workflowRole
        );
    }

    public function selectedAssignmentFor(Karyawan $karyawan): JabatanAssignment
    {
        $currentAssignmentId = (int) ($karyawan->current_assignment_id ?? 0);

        if ($currentAssignmentId <= 0) {
            throw new \RuntimeException('Assignment First requires selected active assignment before producing workflow snapshot.');
        }

        $assignment = $karyawan->relationLoaded('currentAssignment')
            ? $karyawan->getRelation('currentAssignment')
            : $karyawan->currentAssignment()
                ->with(['assignmentType', 'jabatan.direktorat', 'karyawan'])
                ->first();

        if (! $assignment instanceof JabatanAssignment) {
            throw new \RuntimeException('Selected assignment does not exist for workflow snapshot producer.');
        }

        if ((int) $assignment->karyawan_id !== (int) $karyawan->id_karyawan) {
            throw new \RuntimeException('Selected assignment does not belong to authenticated karyawan.');
        }

        if ($assignment->status !== JabatanAssignment::STATUS_AKTIF) {
            throw new \RuntimeException('Selected assignment is not active for workflow snapshot producer.');
        }

        return $assignment;
    }

    private function syncCurrentAssignmentId(Karyawan $karyawan, JabatanAssignment $assignment): void
    {
        if (! Schema::hasColumn('tb_karyawan', 'current_assignment_id')) {
            return;
        }

        if ((int) ($karyawan->current_assignment_id ?? 0) === (int) $assignment->id) {
            return;
        }

        $karyawan->forceFill([
            'current_assignment_id' => $assignment->id,
        ])->save();
    }

    private function resolveAssignmentType(?int $assignmentTypeId): ?AssignmentType
    {
        if (! Schema::hasTable('tb_assignment_type')) {
            return null;
        }

        if ($assignmentTypeId && $assignmentTypeId > 0) {
            $type = AssignmentType::query()->find($assignmentTypeId);

            if ($type) {
                return $type;
            }
        }

        return AssignmentType::query()
            ->where('code', 'DEFINITIF')
            ->first()
            ?? AssignmentType::query()
                ->where('is_active', AssignmentType::STATUS_AKTIF)
                ->orderBy('display_order')
                ->orderBy('display_name')
                ->first();
    }
}
