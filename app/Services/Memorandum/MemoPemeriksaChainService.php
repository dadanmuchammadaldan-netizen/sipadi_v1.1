<?php

namespace App\Services\Memorandum;

use App\Models\DocumentActor;
use App\Models\JabatanAssignment;
use App\Models\Memo;
use App\Models\MemoApproval;
use InvalidArgumentException;

class MemoPemeriksaChainService
{
    public function __construct(
        private MemorandumEnterpriseProducer $enterpriseProducer
    ) {}

    /**
     * Read the canonical reviewer assignment order stored on document actors.
     * The legacy approval rows remain the fallback for older memorandums.
     *
     * @param  array<int, int|string>|null  $requestAssignmentIds
     * @return list<int>
     */
    public function collectOrderedPemeriksaAssignmentIds(Memo $memo, ?array $requestAssignmentIds = null): array
    {
        $fromRequest = $this->normalizeIds($requestAssignmentIds ?? []);

        if ($fromRequest !== []) {
            return $fromRequest;
        }

        $actors = $memo->relationLoaded('documentActors')
            ? $memo->documentActors
            : $memo->documentActors()->get();

        $fromActors = $actors
            ->where('actor_role', DocumentActor::ROLE_REVIEWER)
            ->sortBy('actor_sequence')
            ->pluck('assignment_id')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($fromActors !== []) {
            return $fromActors;
        }

        return $this->resolveAssignmentIdsFromLegacyApprovals($memo);
    }

    /**
     * Synchronize approval rows from assignment IDs while retaining the
     * legacy employee foreign key used by the existing workflow tables.
     *
     * @param  list<int>  $orderedAssignmentIds
     */
    public function syncChainFromAssignments(Memo $memo, array $orderedAssignmentIds, bool $forSend = false): void
    {
        $assignments = $this->activeAssignmentsInOrder($orderedAssignmentIds);
        $employeeIds = $assignments
            ->map(static fn (JabatanAssignment $assignment): int => (int) $assignment->karyawan_id)
            ->values()
            ->all();

        // Approval rows still store karyawan_id for legacy compatibility, but
        // duplicate employee IDs are valid when assignment IDs differ.
        $this->syncChain($memo, $employeeIds, $forSend, true, $assignments->values()->all());
        $this->syncEnterpriseActors(
            $memo,
            $assignments->pluck('id')->map(static fn ($id): int => (int) $id)->all()
        );
    }

    /**
     * Refresh the canonical actor snapshots after an approval-side change.
     * Legacy rows are intentionally left untouched.
     *
     * @param  list<int>|null  $reviewerAssignmentIds
     */
    public function syncEnterpriseActors(Memo $memo, ?array $reviewerAssignmentIds = null, ?int $signerAssignmentId = null): void
    {
        $reviewerAssignmentIds ??= $this->collectOrderedPemeriksaAssignmentIds($memo);

        $actors = $memo->relationLoaded('documentActors')
            ? $memo->documentActors
            : $memo->documentActors()->get();

        $signerAssignmentId ??= (int) $actors
            ->firstWhere('actor_role', DocumentActor::ROLE_SIGNER)
            ?->assignment_id;

        if ($signerAssignmentId <= 0) {
            return;
        }

        $this->enterpriseProducer->syncActors(
            $memo,
            $memo->relationLoaded('pembuat') ? $memo->pembuat : $memo->pembuat()->firstOrFail(),
            $reviewerAssignmentIds,
            $signerAssignmentId
        );

        if ($signerAssignmentId > 0) {
            $this->syncPenandatanganApproval($memo, $signerAssignmentId);
        }
    }

    public function syncPenandatanganApproval(Memo $memo, int $signerAssignmentId): void
    {
        if ($signerAssignmentId <= 0) {
            return;
        }

        $assignment = JabatanAssignment::query()->whereKey($signerAssignmentId)->first();
        if (! $assignment) {
            return;
        }

        $penandatanganUrutan = $this->resolvePenandatanganUrutan($memo);

        $approval = MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PENANDATANGAN)
            ->first();

        if ($approval) {
            $approval->update([
                'karyawan_id' => (int) $assignment->karyawan_id,
                'assignment_id' => (int) $assignment->id,
                'urutan' => $penandatanganUrutan,
            ]);
        } elseif ($memo->status_memo === Memo::STATUS_MENUNGGU_TTD) {
            MemoApproval::create([
                'memo_id' => $memo->id_memo,
                'role' => MemoApproval::ROLE_PENANDATANGAN,
                'karyawan_id' => (int) $assignment->karyawan_id,
                'assignment_id' => (int) $assignment->id,
                'urutan' => $penandatanganUrutan,
                'status' => MemoApproval::STATUS_PENDING,
            ]);
        }
    }

    public function selfHealPenandatanganApproval(Memo $memo): void
    {
        if (blank($memo->penandatangan_id)) {
            return;
        }

        $signerActor = $memo->relationLoaded('documentActors')
            ? $memo->documentActors->firstWhere('actor_role', DocumentActor::ROLE_SIGNER)
            : $memo->documentActors()->where('actor_role', DocumentActor::ROLE_SIGNER)->first();

        $signerAssignmentId = (int) ($memo->penandatangan_assignment_id ?? 0)
            ?: (int) ($signerActor?->assignment_id ?? 0);

        $approval = MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PENANDATANGAN)
            ->first();

        if ($approval) {
            $needsUpdate = false;
            $updates = [];

            if ((int) $approval->karyawan_id !== (int) $memo->penandatangan_id) {
                $updates['karyawan_id'] = (int) $memo->penandatangan_id;
                $needsUpdate = true;
            }

            if ($signerAssignmentId > 0 && (int) ($approval->assignment_id ?? 0) !== $signerAssignmentId) {
                $updates['assignment_id'] = $signerAssignmentId;
                $needsUpdate = true;
            }

            if ($needsUpdate) {
                $approval->update($updates);
            }
        } elseif ($memo->status_memo === Memo::STATUS_MENUNGGU_TTD) {
            $this->activatePenandatangan($memo);
        }
    }

    /**
     * @param  array<int, int|string>|null  $requestPemeriksaIds
     * @return list<int>
     */
    public function collectOrderedPemeriksaIds(Memo $memo, ?array $requestPemeriksaIds = null): array
    {
        $fromRequest = $this->normalizeIds($requestPemeriksaIds ?? []);

        if ($fromRequest !== []) {
            return $fromRequest;
        }

        $fromApproval = MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PEMERIKSA)
            ->orderBy('urutan')
            ->pluck('karyawan_id')
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($fromApproval !== []) {
            return $fromApproval;
        }

        if (filled($memo->pemeriksa_id)) {
            return [(int) $memo->pemeriksa_id];
        }

        return [];
    }

    /**
     * Sinkronkan rantai pemeriksa (urutan 1..N) dan sesuaikan urutan penandatangan (N+1).
     *
     * @param  list<int>  $orderedPemeriksaIds
     */
    public function syncChain(
        Memo $memo,
        array $orderedPemeriksaIds,
        bool $forSend = false,
        bool $allowDuplicateEmployeeIds = false,
        ?array $assignments = null
    ): void {
        $rawPemeriksaIds = collect($orderedPemeriksaIds)
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
            ->values();

        if (! $allowDuplicateEmployeeIds && $rawPemeriksaIds->count() !== $rawPemeriksaIds->unique()->count()) {
            throw new InvalidArgumentException('Pemeriksa karyawan tidak boleh duplikat.');
        }

        $orderedPemeriksaIds = $rawPemeriksaIds->all();

        if ($orderedPemeriksaIds === []) {
            throw new InvalidArgumentException('Minimal satu pemeriksa wajib ditentukan.');
        }

        $memoUpdatedAt = $memo->memoTimestamp();

        $memo->persistAttributesWithoutTimestamps([
            'pemeriksa_id' => $orderedPemeriksaIds[0],
            'updated_at' => $memoUpdatedAt,
        ]);

        // Pindahkan urutan penandatangan sementara agar tidak terjadi duplicate entry 'memo_id-urutan'
        // saat baris pemeriksa baru disimpan ke database:
        MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PENANDATANGAN)
            ->update([
                'urutan' => 9999,
                'status' => MemoApproval::STATUS_PENDING,
                'catatan' => null,
                'tanggal' => null,
                'updated_at' => now(),
            ]);

        // Replace the reviewer chain completely so the detail view only reads the latest workflow.
        MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PEMERIKSA)
            ->delete();

        $keepIds = [];

        foreach ($orderedPemeriksaIds as $index => $pemeriksaId) {
            $urutan = $index + 1;
            $status = $this->resolvePemeriksaStatusForSync($forSend, $urutan);
            $assignment = $assignments[$index] ?? null;

            $approvalData = [
                'memo_id' => $memo->id_memo,
                'role' => MemoApproval::ROLE_PEMERIKSA,
                'karyawan_id' => $pemeriksaId,
            ];

            if ($assignment instanceof JabatanAssignment) {
                $approvalData['assignment_id'] = (int) $assignment->id;
            }

            $approval = new MemoApproval($approvalData);

            $approval->urutan = $urutan;
            $approval->status = $status;
            $approval->catatan = null;
            $approval->tanggal = null;

            $approval->save();

            $keepIds[] = (int) $approval->id;
        }

        MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PEMERIKSA)
            ->whereNotIn('id', $keepIds)
            ->delete();

        $this->syncPenandatanganUrutan($memo);
    }

    public function syncPenandatanganUrutan(Memo $memo): void
    {
        $penandatanganUrutan = $this->resolvePenandatanganUrutan($memo);

        MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PENANDATANGAN)
            ->update([
                'urutan' => $penandatanganUrutan,
                'updated_at' => now(),
            ]);
    }

    public function resolvePenandatanganUrutan(Memo $memo): int
    {
        $pemeriksaCount = MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PEMERIKSA)
            ->count();

        if ($pemeriksaCount < 1 && filled($memo->pemeriksa_id)) {
            $pemeriksaCount = 1;
        }

        return $pemeriksaCount + 1;
    }

    public function findActivePemeriksaApproval(Memo $memo, bool $lockForUpdate = false): ?MemoApproval
    {
        $query = MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PEMERIKSA)
            ->where('status', MemoApproval::STATUS_PENDING)
            ->orderBy('urutan');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function assertUserIsActivePemeriksa(
        Memo $memo,
        int $userId,
        ?int $approvalId = null,
        ?int $assignmentId = null
    ): MemoApproval {
        $activeApproval = $this->findActivePemeriksaApproval($memo, true);

        if (
            $activeApproval === null
            || ($approvalId !== null && $approvalId > 0 && (int) $activeApproval->id !== $approvalId)
            || (int) $activeApproval->karyawan_id !== $userId
        ) {
            abort(403, 'Anda tidak memiliki akses untuk memproses memorandum ini pada tahap pemeriksa saat ini.');
        }

        $actor = $memo->documentActorForApproval($activeApproval);
        $targetAssignmentId = (int) (($activeApproval->assignment_id ?? 0) ?: ($actor?->assignment_id ?? 0));

        abort_unless(
            \App\Services\SuratKeluar\SignerAccessService::canReviewMemo($targetAssignmentId, (int) ($assignmentId ?? 0)),
            403,
            'Memorandum ini ditujukan untuk penugasan jabatan lain. Silakan beralih meja kerja.'
        );

        return $activeApproval;
    }

    public function semuaPemeriksaDisetujui(Memo $memo): bool
    {
        $totalPemeriksa = MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PEMERIKSA)
            ->count();

        if ($totalPemeriksa < 1) {
            return filled($memo->pemeriksa_id);
        }

        $disetujuiCount = MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PEMERIKSA)
            ->where('status', MemoApproval::STATUS_DISETUJUI)
            ->count();

        return $disetujuiCount >= $totalPemeriksa;
    }

    /**
     * Setelah pemeriksa aktif menyetujui. Mengembalikan true jika memo diteruskan ke penandatangan.
     */
    public function completePemeriksaApproval(Memo $memo, MemoApproval $approval): bool
    {
        $approval->update([
            'status' => MemoApproval::STATUS_DISETUJUI,
            'tanggal' => now(),
        ]);

        $nextPemeriksa = MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PEMERIKSA)
            ->where('status', MemoApproval::STATUS_MENUNGGU_GILIRAN)
            ->orderBy('urutan')
            ->lockForUpdate()
            ->first();

        if ($nextPemeriksa !== null) {
            $nextPemeriksa->update([
                'status' => MemoApproval::STATUS_PENDING,
            ]);

            $memo->persistBackdatedAttributes([
                'status_memo' => Memo::STATUS_MENUNGGU_PERSETUJUAN,
            ]);

            return false;
        }

        if (empty($memo->penandatangan_id)) {
            abort(422, 'Penandatangan belum ditentukan. Silakan lengkapi dulu sebelum diteruskan.');
        }

        $this->activatePenandatangan($memo);

        $memo->persistBackdatedAttributes([
            'status_memo' => Memo::STATUS_MENUNGGU_TTD,
        ]);

        return true;
    }

    public function activatePenandatangan(Memo $memo): void
    {
        $penandatanganUrutan = $this->resolvePenandatanganUrutan($memo);

        $signerActor = $memo->relationLoaded('documentActors')
            ? $memo->documentActors->firstWhere('actor_role', DocumentActor::ROLE_SIGNER)
            : $memo->documentActors()->where('actor_role', DocumentActor::ROLE_SIGNER)->first();

        $assignmentId = (int) ($memo->penandatangan_assignment_id ?? 0)
            ?: ((int) ($signerActor?->assignment_id ?? 0) ?: null);

        MemoApproval::query()->updateOrCreate(
            [
                'memo_id' => $memo->id_memo,
                'role' => MemoApproval::ROLE_PENANDATANGAN,
            ],
            [
                'karyawan_id' => $memo->penandatangan_id,
                'assignment_id' => $assignmentId,
                'status' => MemoApproval::STATUS_PENDING,
                'urutan' => $penandatanganUrutan,
                'catatan' => null,
            ]
        );
    }

    public function abortIfPemeriksaBelumSelesai(Memo $memo): void
    {
        if ($this->semuaPemeriksaDisetujui($memo)) {
            return;
        }

        abort(403, 'Memorandum belum dapat ditandatangani karena masih ada pemeriksa yang belum menyetujui.');
    }

    public function cancelRemainingPemeriksaQueue(Memo $memo, int $exceptApprovalId): void
    {
        MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PEMERIKSA)
            ->where('id', '!=', $exceptApprovalId)
            ->whereIn('status', [
                MemoApproval::STATUS_PENDING,
                MemoApproval::STATUS_MENUNGGU_GILIRAN,
            ])
            ->update([
                'status' => MemoApproval::STATUS_DIBATALKAN,
                'updated_at' => now(),
            ]);
    }

    private function resolvePemeriksaStatusForSync(bool $forSend, int $urutan): string
    {
        return $urutan === 1
            ? MemoApproval::STATUS_PENDING
            : MemoApproval::STATUS_MENUNGGU_GILIRAN;
    }

    /**
     * @param  array<int, int|string>|null  $ids
     * @return list<int>
     */
    private function normalizeIds(?array $ids): array
    {
        return collect($ids ?? [])
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $assignmentIds
     * @return \Illuminate\Support\Collection<int, JabatanAssignment>
     */
    private function activeAssignmentsInOrder(array $assignmentIds)
    {
        $ids = $this->normalizeIds($assignmentIds);

        if ($ids === []) {
            throw new InvalidArgumentException('Minimal satu pemeriksa wajib ditentukan.');
        }

        $assignments = JabatanAssignment::query()
            ->with(['karyawan', 'jabatan', 'assignmentType'])
            ->whereIn('id', $ids)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->get()
            ->keyBy('id');

        if ($assignments->count() !== count($ids)) {
            throw new InvalidArgumentException('Semua pemeriksa harus berupa assignment jabatan aktif.');
        }

        return collect($ids)->map(static fn (int $id): JabatanAssignment => $assignments->get($id))->values();
    }

    /**
     * @return list<int>
     */
    private function resolveAssignmentIdsFromLegacyApprovals(Memo $memo): array
    {
        return MemoApproval::query()
            ->where('memo_id', $memo->id_memo)
            ->where('role', MemoApproval::ROLE_PEMERIKSA)
            ->orderBy('urutan')
            ->with('karyawan')
            ->get()
            ->map(static fn (MemoApproval $approval): int => (int) ($approval->karyawan?->current_assignment_id ?? 0))
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
    }
}
