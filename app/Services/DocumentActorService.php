<?php

namespace App\Services;

use App\Models\DocumentActor;
use App\Models\JabatanAssignment;
use Illuminate\Support\Carbon;

class DocumentActorService
{
    public function __construct(
        private AssignmentSnapshotService $assignmentSnapshotService
    ) {
    }

    public function record(
        string $documentType,
        int $documentId,
        string $actorRole,
        JabatanAssignment $assignment,
        int $actorSequence = 1,
        Carbon|string|null $actedAt = null
    ): DocumentActor {
        $this->assertValidDocumentActorInput($documentType, $documentId, $actorRole, $actorSequence);

        $snapshot = $this->assignmentSnapshotService->createFromAssignment(
            $assignment,
            $documentType,
            $documentId,
            $documentType,
            $actorRole
        );

        return DocumentActor::query()->create([
            'document_type' => $documentType,
            'document_id' => $documentId,
            'actor_role' => $actorRole,
            'actor_sequence' => $actorSequence,
            'assignment_id' => $snapshot->assignment_id,
            'assignment_snapshot_id' => $snapshot->id,
            'assignment_snapshot' => $snapshot->payload_json,
            'display_label' => $snapshot->display_label,
            'acted_at' => $actedAt ? Carbon::parse($actedAt) : null,
        ]);
    }

    private function assertValidDocumentActorInput(
        string $documentType,
        int $documentId,
        string $actorRole,
        int $actorSequence
    ): void {
        if (trim($documentType) === '') {
            throw new \InvalidArgumentException('Document actor requires a valid document type.');
        }

        if ($documentId <= 0) {
            throw new \InvalidArgumentException('Document actor requires a valid document id.');
        }

        if (trim($actorRole) === '') {
            throw new \InvalidArgumentException('Document actor requires a valid actor role.');
        }

        if ($actorSequence <= 0) {
            throw new \InvalidArgumentException('Document actor requires a positive actor sequence.');
        }
    }
}
