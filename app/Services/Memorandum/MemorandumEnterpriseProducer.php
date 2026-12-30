<?php

namespace App\Services\Memorandum;

use App\Models\DocumentActor;
use App\Models\DocumentRecipient;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\NotaDinas\NotaDinas;
use App\Services\DocumentActorService;
use App\Services\DocumentRecipientService;
use Illuminate\Support\Collection;

class MemorandumEnterpriseProducer
{
    public function __construct(
        private DocumentActorService $documentActorService,
        private DocumentRecipientService $documentRecipientService
    ) {
    }

    /**
     * Canonical Assignment First producer for Memorandum.
     *
     * This stage only provides the foundation contract. Existing Memorandum
     * workflow consumers continue using their legacy tables until migrated.
     *
     * @param  array<int, int|string>  $reviewerAssignmentIds
     * @param  array<int, int|string>  $internalRecipientAssignmentIds
     * @param  array<int, string>  $manualRecipientLabels
     * @param  array<int, int|string>  $ccAssignmentIds
     * @param  array<int, string>  $manualCcLabels
     */
    public function syncDraftFoundation(
        Memo $memo,
        Karyawan $creator,
        array $reviewerAssignmentIds,
        int $signerAssignmentId,
        array $internalRecipientAssignmentIds,
        array $manualRecipientLabels = [],
        array $ccAssignmentIds = [],
        array $manualCcLabels = []
    ): void {
        $this->syncActors($memo, $creator, $reviewerAssignmentIds, $signerAssignmentId);
        $this->syncRecipients($memo, $internalRecipientAssignmentIds, $manualRecipientLabels);
        $this->syncCc($memo, $ccAssignmentIds, $manualCcLabels);
    }

    /**
     * @param  array<int, int|string>  $reviewerAssignmentIds
     */
    public function syncActors(
        Memo $memo,
        Karyawan $creator,
        array $reviewerAssignmentIds,
        int $signerAssignmentId
    ): void {
        $documentId = $this->documentId($memo);
        $documentType = $this->documentType($memo);

        DocumentActor::query()
            ->where('document_type', $documentType)
            ->where('document_id', $documentId)
            ->whereIn('actor_role', [
                DocumentActor::ROLE_CREATOR,
                DocumentActor::ROLE_REVIEWER,
                DocumentActor::ROLE_SIGNER,
            ])
            ->delete();

        $this->documentActorService->record(
            $documentType,
            $documentId,
            DocumentActor::ROLE_CREATOR,
            $this->selectedAssignmentForCreator($creator),
            1
        );

        foreach ($this->uniquePositiveIds($reviewerAssignmentIds)->values() as $index => $assignmentId) {
            $this->documentActorService->record(
                $documentType,
                $documentId,
                DocumentActor::ROLE_REVIEWER,
                $this->activeAssignmentById((int) $assignmentId, 'pemeriksa'),
                $index + 1
            );
        }

        $this->documentActorService->record(
            $documentType,
            $documentId,
            DocumentActor::ROLE_SIGNER,
            $this->activeAssignmentById($signerAssignmentId, 'penandatangan'),
            1
        );
    }

    /**
     * @param  array<int, int|string>  $internalRecipientAssignmentIds
     * @param  array<int, string>  $manualRecipientLabels
     */
    public function syncRecipients(
        Memo $memo,
        array $internalRecipientAssignmentIds,
        array $manualRecipientLabels = []
    ): void {
        $documentId = $this->documentId($memo);
        $documentType = $this->documentType($memo);

        DocumentRecipient::query()
            ->where('document_type', $documentType)
            ->where('document_id', $documentId)
            ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
            ->delete();

        $sequence = 1;

        foreach ($this->uniquePositiveIds($internalRecipientAssignmentIds) as $assignmentId) {
            $this->documentRecipientService->recordAssignment(
                $documentType,
                $documentId,
                DocumentRecipient::GROUP_KEPADA,
                DocumentRecipient::ROLE_DOCUMENT_RECIPIENT,
                $this->activeAssignmentById((int) $assignmentId, 'kepada'),
                $sequence++
            );
        }

        foreach ($this->uniqueLabels($manualRecipientLabels) as $label) {
            $this->documentRecipientService->recordManual(
                $documentType,
                $documentId,
                DocumentRecipient::GROUP_KEPADA,
                DocumentRecipient::ROLE_DOCUMENT_RECIPIENT,
                $label,
                $sequence++
            );
        }
    }

    /**
     * @param  array<int, int|string>  $ccAssignmentIds
     * @param  array<int, string>  $manualCcLabels
     */
    public function syncCc(
        Memo $memo,
        array $ccAssignmentIds,
        array $manualCcLabels = []
    ): void {
        $documentId = $this->documentId($memo);
        $documentType = $this->documentType($memo);

        DocumentRecipient::query()
            ->where('document_type', $documentType)
            ->where('document_id', $documentId)
            ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
            ->delete();

        $sequence = 1;

        foreach ($this->uniquePositiveIds($ccAssignmentIds) as $assignmentId) {
            $this->documentRecipientService->recordAssignment(
                $documentType,
                $documentId,
                DocumentRecipient::GROUP_TEMBUSAN,
                DocumentRecipient::ROLE_DOCUMENT_CC,
                $this->activeAssignmentById((int) $assignmentId, 'tembusan'),
                $sequence++
            );
        }

        foreach ($this->uniqueLabels($manualCcLabels) as $label) {
            $this->documentRecipientService->recordManual(
                $documentType,
                $documentId,
                DocumentRecipient::GROUP_TEMBUSAN,
                DocumentRecipient::ROLE_DOCUMENT_CC,
                $label,
                $sequence++
            );
        }
    }

    private function selectedAssignmentForCreator(Karyawan $creator): JabatanAssignment
    {
        $assignmentId = (int) ($creator->current_assignment_id ?? 0);

        if ($assignmentId <= 0) {
            throw new \RuntimeException('Producer Memorandum membutuhkan assignment aktif terpilih untuk pembuat.');
        }

        $assignment = $creator->currentAssignment()
            ->with(['assignmentType', 'jabatan.direktorat', 'karyawan'])
            ->whereKey($assignmentId)
            ->first();

        if (! $assignment instanceof JabatanAssignment || (int) $assignment->id !== $assignmentId) {
            throw new \RuntimeException('Assignment aktif pembuat tidak ditemukan untuk producer Memorandum.');
        }

        if ((int) $assignment->karyawan_id !== (int) $creator->id_karyawan) {
            throw new \RuntimeException('Assignment aktif pembuat tidak sesuai dengan akun login.');
        }

        if ($assignment->status !== JabatanAssignment::STATUS_AKTIF) {
            throw new \RuntimeException('Assignment pembuat tidak aktif untuk producer Memorandum.');
        }

        return $assignment;
    }

    private function activeAssignmentById(int $assignmentId, string $context): JabatanAssignment
    {
        if ($assignmentId <= 0) {
            throw new \RuntimeException("Producer Memorandum membutuhkan assignment valid untuk {$context}.");
        }

        $assignment = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.direktorat', 'karyawan'])
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        if (! $assignment instanceof JabatanAssignment) {
            throw new \RuntimeException("Producer Memorandum tidak menemukan assignment aktif untuk {$context}.");
        }

        return $assignment;
    }

    private function documentId(Memo $memo): int
    {
        $documentId = (int) ($memo->id_memo ?? 0);

        if ($documentId <= 0) {
            throw new \RuntimeException('Producer membutuhkan id_memo valid.');
        }

        return $documentId;
    }

    private function documentType(Memo $memo): string
    {
        return ($memo instanceof NotaDinas || $memo->isNotaDinas())
            ? NotaDinas::DOCUMENT_TYPE
            : Memo::DOCUMENT_TYPE;
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return Collection<int, int>
     */
    private function uniquePositiveIds(array $ids): Collection
    {
        return collect($ids)
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();
    }

    /**
     * @param  array<int, string>  $labels
     * @return Collection<int, string>
     */
    private function uniqueLabels(array $labels): Collection
    {
        $seen = [];

        return collect($labels)
            ->map(static fn ($label): string => trim((string) $label))
            ->filter(static fn (string $label): bool => $label !== '')
            ->filter(static function (string $label) use (&$seen): bool {
                $key = mb_strtolower($label);

                if (isset($seen[$key])) {
                    return false;
                }

                $seen[$key] = true;

                return true;
            })
            ->values();
    }
}
