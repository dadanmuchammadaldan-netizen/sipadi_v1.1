<?php

namespace App\Services;

use App\Models\DocumentInbox;
use App\Models\DocumentRecipient;
use Illuminate\Support\Carbon;

class DocumentInboxService
{
    public function recordFromRecipient(
        DocumentRecipient $recipient,
        string $inboxType,
        string $originType,
        ?int $originId,
        string $originReference,
        Carbon|string|null $receivedAt = null
    ): DocumentInbox {
        $this->assertAssignmentRecipient($recipient);
        $this->assertValidInboxInput($inboxType, $originType, $originReference);

        $behavior = $this->behaviorForInboxType($inboxType, $recipient->recipient_role);

        return DocumentInbox::query()->updateOrCreate([
            'inbox_type' => $inboxType,
            'inbox_role' => $recipient->recipient_role,
            'origin_type' => $originType,
            'origin_id' => $originId,
            'recipient_assignment_id' => (int) $recipient->assignment_id,
        ], [
            'inbox_type' => $inboxType,
            'inbox_role' => $recipient->recipient_role,
            'origin_type' => $originType,
            'origin_id' => $originId,
            'origin_reference' => $originReference,
            'recipient_assignment_id' => (int) $recipient->assignment_id,
            'recipient_assignment_snapshot_id' => $recipient->assignment_snapshot_id,
            'recipient_assignment_snapshot' => $recipient->assignment_snapshot,
            'document_recipient_id' => $recipient->id,
            'display_label' => $recipient->display_label,
            'is_actionable' => $behavior['is_actionable'],
            'can_dispose' => $behavior['can_dispose'],
            'copy_behavior' => $behavior['copy_behavior'],
            'status' => DocumentInbox::STATUS_UNREAD,
            'received_at' => $receivedAt ? Carbon::parse($receivedAt) : now(),
            'read_at' => null,
        ]);
    }

    /**
     * Business rule EF-006/EF-008:
     * - Tembusan Surat Masuk remains actionable for disposition when the assignment has valid subordinates.
     * - Tembusan Disposisi remains actionable when the recipient has an allowed subordinate.
     */
    private function behaviorForInboxType(string $inboxType, string $recipientRole): array
    {
        if ($inboxType === DocumentInbox::TYPE_SURAT_MASUK && $recipientRole === DocumentRecipient::ROLE_SURAT_MASUK_RECIPIENT) {
            return [
                'is_actionable' => true,
                'can_dispose' => true,
                'copy_behavior' => null,
            ];
        }

        if ($inboxType === DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK && $recipientRole === DocumentRecipient::ROLE_SURAT_MASUK_CC) {
            return [
                'is_actionable' => true,
                'can_dispose' => true,
                'copy_behavior' => DocumentInbox::COPY_BEHAVIOR_ARCHIVE_COPY,
            ];
        }

        if ($inboxType === DocumentInbox::TYPE_DISPOSISI_MASUK && $recipientRole === DocumentRecipient::ROLE_DISPOSITION_RECIPIENT) {
            return [
                'is_actionable' => true,
                'can_dispose' => true,
                'copy_behavior' => null,
            ];
        }

        if ($inboxType === DocumentInbox::TYPE_TEMBUSAN_DISPOSISI && $recipientRole === DocumentRecipient::ROLE_DISPOSITION_CC) {
            return [
                'is_actionable' => true,
                'can_dispose' => true,
                'copy_behavior' => DocumentInbox::COPY_BEHAVIOR_ARCHIVE_COPY,
            ];
        }

        throw new \InvalidArgumentException('Inbox type and recipient role are not a valid Enterprise Foundation pair.');
    }

    private function assertAssignmentRecipient(DocumentRecipient $recipient): void
    {
        if ($recipient->recipient_type !== DocumentRecipient::TYPE_ASSIGNMENT) {
            throw new \InvalidArgumentException('Document inbox can only be produced from assignment recipients.');
        }

        if ((int) ($recipient->assignment_id ?? 0) <= 0) {
            throw new \InvalidArgumentException('Document inbox requires recipient assignment id.');
        }

        if (! is_array($recipient->assignment_snapshot) || empty($recipient->assignment_snapshot)) {
            throw new \InvalidArgumentException('Document inbox requires recipient assignment snapshot.');
        }

        if (trim((string) $recipient->display_label) === '') {
            throw new \InvalidArgumentException('Document inbox requires recipient display label.');
        }
    }

    private function assertValidInboxInput(string $inboxType, string $originType, string $originReference): void
    {
        if (! in_array($inboxType, $this->allowedInboxTypes(), true)) {
            throw new \InvalidArgumentException('Document inbox type is not registered in the foundation.');
        }

        if (trim($originType) === '') {
            throw new \InvalidArgumentException('Document inbox requires a valid origin type.');
        }

        if (trim($originReference) === '') {
            throw new \InvalidArgumentException('Document inbox requires a valid origin reference.');
        }
    }

    private function allowedInboxTypes(): array
    {
        return [
            DocumentInbox::TYPE_SURAT_MASUK,
            DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK,
            DocumentInbox::TYPE_DISPOSISI_MASUK,
            DocumentInbox::TYPE_TEMBUSAN_DISPOSISI,
        ];
    }

    /**
     * Mendistribusikan Surat Masuk Broadcast ("Seluruh Pegawai PT Sang Hyang Seri")
     * ke setiap active assignment di tb_document_inbox.
     */
    public function distributeBroadcast(\App\Models\SuratMasuk $suratMasuk, ?Carbon $receivedAt = null): int
    {
        return app(\App\Services\Surat\BroadcastInboxService::class)->distributeBroadcastSuratMasuk($suratMasuk, $receivedAt);
    }
}
