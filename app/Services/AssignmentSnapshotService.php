<?php

namespace App\Services;

use App\Models\AssignmentType;
use App\Models\Jabatan;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\WorkflowAssignmentSnapshot;
use Illuminate\Support\Str;

class AssignmentSnapshotService
{
    public function createFromAssignment(
        JabatanAssignment $assignment,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?string $workflowCode = null,
        ?string $workflowRole = null
    ): WorkflowAssignmentSnapshot {
        $payload = $this->buildPayload($assignment);

        return WorkflowAssignmentSnapshot::query()->create([
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'workflow_code' => $workflowCode,
            'workflow_role' => $workflowRole,
            'assignment_id' => $payload['assignment_id'],
            'karyawan_id_snapshot' => $payload['karyawan_id_snapshot'],
            'karyawan_nama_snapshot' => $payload['karyawan_nama_snapshot'],
            'jabatan_id_snapshot' => $payload['jabatan_id_snapshot'],
            'jabatan_nama_snapshot' => $payload['jabatan_nama_snapshot'],
            'assignment_type_id_snapshot' => $payload['assignment_type_id_snapshot'],
            'assignment_type_code_snapshot' => $payload['assignment_type_code_snapshot'],
            'assignment_type_name_snapshot' => $payload['assignment_type_name_snapshot'],
            'display_label' => $payload['display_label'],
            'direktorat_id_snapshot' => $payload['direktorat_id_snapshot'],
            'direktorat_nama_snapshot' => $payload['direktorat_nama_snapshot'],
            'direktorat_slug_snapshot' => $payload['direktorat_slug_snapshot'],
            'payload_json' => $payload,
        ]);
    }

    public function buildPayload(JabatanAssignment $assignment): array
    {
        $assignment->loadMissing([
            'assignmentType',
            'jabatan.direktorat',
            'karyawan',
        ]);

        $karyawan = $assignment->karyawan;
        $jabatan = $assignment->jabatan;
        $assignmentType = $assignment->assignmentType;

        $this->assertValidAssignmentSnapshotSource($assignment, $karyawan, $jabatan, $assignmentType);

        $direktorat = $jabatan->direktorat;
        $displayLabel = $this->buildDisplayLabel($jabatan, $assignmentType);
        $direktoratNama = $direktorat?->nama_direktorat;

        return [
            'assignment_id' => (int) $assignment->id,
            'assignment_status_snapshot' => (string) $assignment->status,
            'is_primary_snapshot' => (bool) $assignment->is_primary,
            'mulai_at_snapshot' => optional($assignment->mulai_at)->toDateTimeString(),
            'selesai_at_snapshot' => optional($assignment->selesai_at)->toDateTimeString(),
            'karyawan_id_snapshot' => (int) $karyawan->id_karyawan,
            'karyawan_nama_snapshot' => (string) $karyawan->nama_karyawan,
            'jabatan_id_snapshot' => (int) $jabatan->id_jabatan,
            'jabatan_nama_snapshot' => (string) $jabatan->nama_jabatan,
            'jabatan_alias_snapshot' => $jabatan->alias_jabatan,
            'assignment_type_id_snapshot' => (int) $assignmentType->id_assignment_type,
            'assignment_type_code_snapshot' => (string) $assignmentType->code,
            'assignment_type_name_snapshot' => (string) $assignmentType->display_name,
            'display_label' => $displayLabel,
            'direktorat_id_snapshot' => $direktorat?->id_direktorat ? (int) $direktorat->id_direktorat : null,
            'direktorat_nama_snapshot' => $direktoratNama,
            'direktorat_slug_snapshot' => $direktoratNama ? Str::slug($direktoratNama) : null,
        ];
    }

    private function assertValidAssignmentSnapshotSource(
        JabatanAssignment $assignment,
        ?Karyawan $karyawan,
        ?Jabatan $jabatan,
        ?AssignmentType $assignmentType
    ): void {
        if ((int) ($assignment->id ?? 0) <= 0) {
            throw new \InvalidArgumentException('Assignment snapshot requires a valid assignment id.');
        }

        if (! $karyawan || (int) ($karyawan->id_karyawan ?? 0) <= 0 || trim((string) $karyawan->nama_karyawan) === '') {
            throw new \InvalidArgumentException('Assignment snapshot requires a valid karyawan snapshot source.');
        }

        if (! $jabatan || (int) ($jabatan->id_jabatan ?? 0) <= 0 || trim((string) $jabatan->nama_jabatan) === '') {
            throw new \InvalidArgumentException('Assignment snapshot requires a valid jabatan snapshot source.');
        }

        if (! $assignmentType || (int) ($assignmentType->id_assignment_type ?? 0) <= 0 || trim((string) $assignmentType->code) === '') {
            throw new \InvalidArgumentException('Assignment snapshot requires a valid assignment type snapshot source.');
        }
    }

    private function buildDisplayLabel(Jabatan $jabatan, AssignmentType $assignmentType): string
    {
        $jabatanLabel = trim((string) $jabatan->nama_jabatan);
        $typeCode = strtoupper(trim((string) $assignmentType->code));
        $typeLabel = trim((string) $assignmentType->display_name);
        $normalizedTypeLabel = strtoupper(str_replace(['.', '-'], '', $typeLabel));
        $hiddenTypeCodes = ['DEFINITIF', 'NONAKTIF', 'NON AKTIF', 'TIDAK_AKTIF', 'TIDAK AKTIF'];
        $showPrefix = (bool) $assignmentType->is_prefix
            && $typeLabel !== ''
            && ! in_array($typeCode, $hiddenTypeCodes, true)
            && ! in_array($normalizedTypeLabel, $hiddenTypeCodes, true);

        if (! $showPrefix) {
            return $jabatanLabel;
        }

        return trim($typeLabel . ' ' . $jabatanLabel);
    }
}
