<?php

namespace App\Services\SuratKeluar;

use App\Models\DocumentActor;
use App\Models\DocumentRecipient;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\SuratKeluar;
use App\Services\DocumentActorService;
use App\Services\DocumentRecipientService;
use Illuminate\Support\Collection;

class SuratKeluarEnterpriseProducer
{
    public const DOCUMENT_TYPE = 'surat_keluar';

    public function __construct(
        private DocumentActorService $documentActorService,
        private DocumentRecipientService $documentRecipientService
    ) {}

    /**
     * Producer canonical Assignment First untuk Surat Keluar.
     *
     * Mulai EF-013, actor/recipient diproduksi dari assignment_id eksplisit.
     * Consumer existing belum dipindahkan pada tahap ini agar workflow UAT yang
     * sudah berjalan tidak berubah.
     *
     * @param  array<int, int|string>  $internalRecipientAssignmentIds
     * @param  array<int, string>  $manualRecipientLabels
     * @param  array<int, int|string>  $ccAssignmentIds
     * @param  array<int, string>  $manualCcLabels
     * @param  array<int, int|string>  $reviewerAssignmentIds
     */
    public function syncDraftFoundation(
        SuratKeluar $surat,
        Karyawan $creator,
        array $reviewerAssignmentIds,
        int $signerAssignmentId,
        array $internalRecipientAssignmentIds,
        array $manualRecipientLabels,
        array $ccAssignmentIds,
        array $manualCcLabels = []
    ): void {
        $this->syncActors($surat, $creator, $reviewerAssignmentIds, $signerAssignmentId);
        $this->syncRecipients($surat, $internalRecipientAssignmentIds, $manualRecipientLabels);
        $this->syncCc($surat, $ccAssignmentIds, $manualCcLabels);
    }

    /**
     * @param  array<int, int|string>  $reviewerAssignmentIds
     */
    public function syncActors(
        SuratKeluar $surat,
        Karyawan $creator,
        array $reviewerAssignmentIds,
        int $signerAssignmentId
    ): void {
        $documentId = $this->documentId($surat);

        DocumentActor::query()
            ->where('document_type', self::DOCUMENT_TYPE)
            ->where('document_id', $documentId)
            ->whereIn('actor_role', [
                DocumentActor::ROLE_CREATOR,
                DocumentActor::ROLE_REVIEWER,
                DocumentActor::ROLE_SIGNER,
            ])
            ->delete();

        $this->documentActorService->record(
            self::DOCUMENT_TYPE,
            $documentId,
            DocumentActor::ROLE_CREATOR,
            $this->selectedAssignmentForCreator($creator),
            1
        );

        foreach ($this->uniquePositiveIds($reviewerAssignmentIds)->values() as $index => $reviewerAssignmentId) {
            $this->documentActorService->record(
                self::DOCUMENT_TYPE,
                $documentId,
                DocumentActor::ROLE_REVIEWER,
                $this->activeAssignmentById((int) $reviewerAssignmentId, 'pemeriksa'),
                $index + 1
            );
        }

        $this->documentActorService->record(
            self::DOCUMENT_TYPE,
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
        SuratKeluar $surat,
        array $internalRecipientAssignmentIds,
        array $manualRecipientLabels
    ): void {
        $documentId = $this->documentId($surat);

        DocumentRecipient::query()
            ->where('document_type', self::DOCUMENT_TYPE)
            ->where('document_id', $documentId)
            ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
            ->delete();

        $sequence = 1;

        foreach ($this->uniquePositiveIds($internalRecipientAssignmentIds) as $assignmentId) {
            $this->documentRecipientService->recordAssignment(
                self::DOCUMENT_TYPE,
                $documentId,
                DocumentRecipient::GROUP_KEPADA,
                DocumentRecipient::ROLE_DOCUMENT_RECIPIENT,
                $this->activeAssignmentById((int) $assignmentId, 'kepada'),
                $sequence++
            );
        }

        foreach ($this->uniqueLabels($manualRecipientLabels) as $label) {
            $this->documentRecipientService->recordManual(
                self::DOCUMENT_TYPE,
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
    public function syncCc(SuratKeluar $surat, array $ccAssignmentIds, array $manualCcLabels = []): void
    {
        $documentId = $this->documentId($surat);

        DocumentRecipient::query()
            ->where('document_type', self::DOCUMENT_TYPE)
            ->where('document_id', $documentId)
            ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
            ->delete();

        $sequence = 1;

        foreach ($this->uniquePositiveIds($ccAssignmentIds) as $ccAssignmentId) {
            $this->documentRecipientService->recordAssignment(
                self::DOCUMENT_TYPE,
                $documentId,
                DocumentRecipient::GROUP_TEMBUSAN,
                DocumentRecipient::ROLE_DOCUMENT_CC,
                $this->activeAssignmentById((int) $ccAssignmentId, 'tembusan'),
                $sequence++
            );
        }

        foreach ($this->uniqueLabels($manualCcLabels) as $label) {
            $this->documentRecipientService->recordManual(
                self::DOCUMENT_TYPE,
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
            throw new \RuntimeException('Producer Surat Keluar membutuhkan assignment aktif terpilih untuk pembuat.');
        }

        $assignment = $creator->relationLoaded('currentAssignment')
            ? $creator->getRelation('currentAssignment')
            : $creator->currentAssignment()
                ->with(['assignmentType', 'jabatan.direktorat', 'karyawan'])
                ->first();

        if (! $assignment instanceof JabatanAssignment) {
            throw new \RuntimeException('Assignment aktif pembuat tidak ditemukan untuk producer Surat Keluar.');
        }

        if ((int) $assignment->karyawan_id !== (int) $creator->id_karyawan) {
            throw new \RuntimeException('Assignment aktif pembuat tidak sesuai dengan akun login.');
        }

        if ($assignment->status !== JabatanAssignment::STATUS_AKTIF) {
            throw new \RuntimeException('Assignment pembuat tidak aktif untuk producer Surat Keluar.');
        }

        return $assignment;
    }

    private function activeAssignmentById(int $assignmentId, string $context): JabatanAssignment
    {
        if ($assignmentId <= 0) {
            throw new \RuntimeException("Producer Surat Keluar membutuhkan assignment valid untuk {$context}.");
        }

        $assignment = JabatanAssignment::query()
            ->with(['assignmentType', 'jabatan.direktorat', 'karyawan'])
            ->whereKey($assignmentId)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->first();

        if (! $assignment instanceof JabatanAssignment) {
            throw new \RuntimeException("Producer Surat Keluar tidak menemukan assignment aktif untuk {$context}.");
        }

        return $assignment;
    }

    public function documentId(SuratKeluar $surat): int
    {
        $documentId = (int) ($surat->id_surat_keluar ?? 0);

        if ($documentId <= 0) {
            throw new \RuntimeException('Producer Surat Keluar membutuhkan id_surat_keluar valid.');
        }

        return $documentId;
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
