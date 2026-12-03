<?php

namespace App\Services;

use App\Models\DocumentRecipient;
use App\Models\JabatanAssignment;

class DocumentRecipientService
{
    public function __construct(
        private AssignmentSnapshotService $assignmentSnapshotService
    ) {
    }

    public function recordAssignment(
        string $documentType,
        int $documentId,
        string $recipientGroup,
        string $recipientRole,
        JabatanAssignment $assignment,
        int $sequence = 1,
        ?string $sourceTable = null,
        ?int $sourceId = null
    ): DocumentRecipient {
        $this->assertValidBaseInput($documentType, $documentId, $recipientGroup, $recipientRole, $sequence);

        $snapshot = $this->assignmentSnapshotService->createFromAssignment(
            $assignment,
            $documentType,
            $documentId,
            $documentType,
            $recipientRole
        );

        $behavior = $this->behaviorForAssignmentRole($recipientRole);

        return DocumentRecipient::query()->create([
            'document_type' => $documentType,
            'document_id' => $documentId,
            'recipient_group' => $recipientGroup,
            'recipient_role' => $recipientRole,
            'recipient_type' => DocumentRecipient::TYPE_ASSIGNMENT,
            'sequence' => $sequence,
            'assignment_id' => $snapshot->assignment_id,
            'assignment_snapshot_id' => $snapshot->id,
            'assignment_snapshot' => $snapshot->payload_json,
            'manual_label' => null,
            'display_label' => $snapshot->display_label,
            'distribution_target' => $behavior['distribution_target'],
            'can_generate_inbox' => $behavior['can_generate_inbox'],
            'can_dispose' => $behavior['can_dispose'],
            'copy_behavior' => $behavior['copy_behavior'],
            'source_table' => $sourceTable,
            'source_id' => $sourceId,
        ]);
    }

    public function recordManual(
        string $documentType,
        int $documentId,
        string $recipientGroup,
        string $recipientRole,
        string $manualLabel,
        int $sequence = 1,
        ?string $sourceTable = null,
        ?int $sourceId = null
    ): DocumentRecipient {
        $this->assertValidBaseInput($documentType, $documentId, $recipientGroup, $recipientRole, $sequence);

        $label = trim($manualLabel);

        if ($label === '') {
            throw new \InvalidArgumentException('Manual document recipient requires a non-empty manual label.');
        }

        return DocumentRecipient::query()->create([
            'document_type' => $documentType,
            'document_id' => $documentId,
            'recipient_group' => $recipientGroup,
            'recipient_role' => $recipientRole,
            'recipient_type' => DocumentRecipient::TYPE_MANUAL,
            'sequence' => $sequence,
            'assignment_id' => null,
            'assignment_snapshot_id' => null,
            'assignment_snapshot' => null,
            'manual_label' => $label,
            'display_label' => $label,
            'distribution_target' => DocumentRecipient::TARGET_EXTERNAL,
            'can_generate_inbox' => false,
            'can_dispose' => false,
            'copy_behavior' => $recipientGroup === DocumentRecipient::GROUP_TEMBUSAN
                ? DocumentRecipient::COPY_BEHAVIOR_ARCHIVE_COPY
                : null,
            'source_table' => $sourceTable,
            'source_id' => $sourceId,
        ]);
    }

    /**
     * Business rule EF-006:
     * - Tembusan Surat Masuk is still a document copy and may start disposition when the assignment has valid subordinates.
     * - Tembusan Disposisi is terminal information and must not create a follow-up disposition.
     */
    private function behaviorForAssignmentRole(string $recipientRole): array
    {
        return match ($recipientRole) {
            DocumentRecipient::ROLE_DOCUMENT_RECIPIENT => [
                'distribution_target' => DocumentRecipient::TARGET_INTERNAL,
                'can_generate_inbox' => true,
                'can_dispose' => false,
                'copy_behavior' => null,
            ],
            DocumentRecipient::ROLE_DOCUMENT_CC => [
                'distribution_target' => DocumentRecipient::TARGET_INTERNAL,
                'can_generate_inbox' => true,
                'can_dispose' => false,
                'copy_behavior' => DocumentRecipient::COPY_BEHAVIOR_ARCHIVE_COPY,
            ],
            DocumentRecipient::ROLE_SURAT_MASUK_RECIPIENT => [
                'distribution_target' => DocumentRecipient::TARGET_INTERNAL,
                'can_generate_inbox' => true,
                'can_dispose' => true,
                'copy_behavior' => null,
            ],
            DocumentRecipient::ROLE_SURAT_MASUK_CC => [
                'distribution_target' => DocumentRecipient::TARGET_INTERNAL,
                'can_generate_inbox' => true,
                'can_dispose' => true,
                'copy_behavior' => DocumentRecipient::COPY_BEHAVIOR_ARCHIVE_COPY,
            ],
            DocumentRecipient::ROLE_DISPOSITION_RECIPIENT => [
                'distribution_target' => DocumentRecipient::TARGET_INTERNAL,
                'can_generate_inbox' => true,
                'can_dispose' => true,
                'copy_behavior' => null,
            ],
            DocumentRecipient::ROLE_DISPOSITION_CC => [
                'distribution_target' => DocumentRecipient::TARGET_INFORMATIONAL,
                'can_generate_inbox' => true,
                'can_dispose' => false,
                'copy_behavior' => DocumentRecipient::COPY_BEHAVIOR_TERMINAL_INFORMATION,
            ],
            default => throw new \InvalidArgumentException('Unsupported document recipient role.'),
        };
    }

    private function assertValidBaseInput(
        string $documentType,
        int $documentId,
        string $recipientGroup,
        string $recipientRole,
        int $sequence
    ): void {
        if (trim($documentType) === '') {
            throw new \InvalidArgumentException('Document recipient requires a valid document type.');
        }

        if ($documentId <= 0) {
            throw new \InvalidArgumentException('Document recipient requires a valid document id.');
        }

        if (! in_array($recipientGroup, [DocumentRecipient::GROUP_KEPADA, DocumentRecipient::GROUP_TEMBUSAN], true)) {
            throw new \InvalidArgumentException('Document recipient requires a valid recipient group.');
        }

        if (trim($recipientRole) === '') {
            throw new \InvalidArgumentException('Document recipient requires a valid recipient role.');
        }

        if (! in_array($recipientRole, $this->allowedRecipientRoles(), true)) {
            throw new \InvalidArgumentException('Document recipient role is not registered in the foundation.');
        }

        if ($sequence <= 0) {
            throw new \InvalidArgumentException('Document recipient requires a positive sequence.');
        }
    }

    private function allowedRecipientRoles(): array
    {
        return [
            DocumentRecipient::ROLE_DOCUMENT_RECIPIENT,
            DocumentRecipient::ROLE_DOCUMENT_CC,
            DocumentRecipient::ROLE_SURAT_MASUK_RECIPIENT,
            DocumentRecipient::ROLE_SURAT_MASUK_CC,
            DocumentRecipient::ROLE_DISPOSITION_RECIPIENT,
            DocumentRecipient::ROLE_DISPOSITION_CC,
        ];
    }
}
