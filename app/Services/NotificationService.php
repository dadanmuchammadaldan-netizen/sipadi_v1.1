<?php

/**
 * SIPADI ENTERPRISE RELEASE
 * PATCH_ID: 20261104-CUMULATIVE-SSOT-DISPOSISI
 * MODULE: Services\NotificationService (SSOT Pure Read & Dual-Resolution Sync)
 */

namespace App\Services;

use App\Models\DisposisiDetail;
use App\Models\DocumentInbox;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\MemoApproval;
use App\Models\SuratKeluar;
use App\Models\SuratKeluarPemeriksa;
use App\Models\SuratTugas;
use App\Models\SuratTugasPemeriksa;
use App\Models\TembusanDisposisiMemo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    private static array $countsCache = [];

    private static array $schemaTableCache = [];

    private static array $schemaColumnCache = [];

    private static array $actorIdsCache = [];

    private static array $assignmentSuratMasukCache = [];

    private static array $assignmentWorkflowCache = [];

    public static function flushCache(): void
    {
        self::$countsCache = [];
        self::$schemaTableCache = [];
        self::$schemaColumnCache = [];
        self::$actorIdsCache = [];
        self::$assignmentSuratMasukCache = [];
        self::$assignmentWorkflowCache = [];
    }

    private function hasTable(string $table): bool
    {
        return self::$schemaTableCache[$table] ??= Schema::hasTable($table);
    }

    private function hasColumn(string $table, string $column): bool
    {
        return self::$schemaColumnCache[$table.'.'.$column] ??= Schema::hasColumn($table, $column);
    }

    /**
     * @return array<int>
     */
    private function notificationActorIdsForInfo(Karyawan $user): array
    {
        $cacheKey = (int) $user->id_karyawan.'_'.(int) ($user->current_assignment_id ?? 0);
        if (isset(self::$actorIdsCache[$cacheKey])) {
            return self::$actorIdsCache[$cacheKey];
        }

        $actorIds = [(int) $user->id_karyawan];

        if (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris() && method_exists($user, 'getAtasanIdsForSekretaris')) {
            $actorIds = array_merge($actorIds, array_map('intval', $user->getAtasanIdsForSekretaris()));
        }

        return self::$actorIdsCache[$cacheKey] = array_values(array_unique(array_filter($actorIds, static fn (int $id): bool => $id > 0)));
    }

    /**
     * @return array<int>
     */
    private function notificationAssignmentIdsForSuratMasuk(Karyawan $user): array
    {
        $cacheKey = (int) $user->id_karyawan.'_'.(int) ($user->current_assignment_id ?? 0);
        if (isset(self::$assignmentSuratMasukCache[$cacheKey])) {
            return self::$assignmentSuratMasukCache[$cacheKey];
        }

        if (filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0) {
            $assignmentIds = [(int) $user->current_assignment_id];
        } else {
            $assignmentIds = [];
            if ($this->hasTable('tb_jabatan_assignment') || $this->hasTable('tb_jabatan_assignments')) {
                $tableName = $this->hasTable('tb_jabatan_assignment') ? 'tb_jabatan_assignment' : 'tb_jabatan_assignments';
                $assignmentIds = DB::table($tableName)
                    ->where('karyawan_id', $user->id_karyawan)
                    ->pluck('id')
                    ->map(fn ($value): int => (int) $value)
                    ->filter(fn (int $value): bool => $value > 0)
                    ->all();
            }
        }

        if ((method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris())
            || (method_exists($user, 'isSekretaris') && $user->isSekretaris())) {
            $assignmentIds = array_merge(
                $assignmentIds,
                $user->getAtasanAssignmentIdsForSekretaris()
            );
        }

        $assignmentIds = array_values(array_unique(array_filter($assignmentIds, fn ($v) => (int) $v > 0)));

        return self::$assignmentSuratMasukCache[$cacheKey] = $assignmentIds;
    }

    /**
     * @return array<int>
     */
    private function notificationPersonalAssignmentIds(Karyawan $user): array
    {
        if (filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0) {
            return [(int) $user->current_assignment_id];
        }

        $assignmentIds = [];
        if ($this->hasTable('tb_jabatan_assignment') || $this->hasTable('tb_jabatan_assignments')) {
            $tableName = $this->hasTable('tb_jabatan_assignment') ? 'tb_jabatan_assignment' : 'tb_jabatan_assignments';
            $assignmentIds = DB::table($tableName)
                ->where('karyawan_id', $user->id_karyawan)
                ->pluck('id')
                ->map(fn ($value): int => (int) $value)
                ->filter(fn (int $value): bool => $value > 0)
                ->all();
        }

        return array_values(array_unique(array_filter($assignmentIds, fn ($v) => (int) $v > 0)));
    }

    /**
     * Assignment First scope for workflow notifications.
     *
     * @return array<int>
     */
    private function notificationAssignmentIdsForWorkflow(Karyawan $user): array
    {
        $cacheKey = (int) $user->id_karyawan.'_'.(int) ($user->current_assignment_id ?? 0);
        if (isset(self::$assignmentWorkflowCache[$cacheKey])) {
            return self::$assignmentWorkflowCache[$cacheKey];
        }

        $userAssignments = $this->notificationPersonalAssignmentIds($user);

        if (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris()) {
            $atasanAssignments = array_map('intval', $user->getAtasanAssignmentIdsForSekretaris());

            return self::$assignmentWorkflowCache[$cacheKey] = array_values(array_unique(array_filter(array_merge(
                $userAssignments,
                $atasanAssignments
            ))));
        }

        return self::$assignmentWorkflowCache[$cacheKey] = $userAssignments;
    }

    /**
     * @return list<string>
     */
    private function memoApprovalStatuses(): array
    {
        return [
            Memo::STATUS_MENUNGGU_PERSETUJUAN,
            'dikirim',
        ];
    }

    /**
     * @return list<string>
     */
    private function suratApprovalStatuses(): array
    {
        return [
            SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
            'dikirim',
            'menunggu_pemeriksa',
        ];
    }

    /**
     * @return list<string>
     */
    private function suratFinalisasiStatuses(): array
    {
        return [
            SuratKeluar::STATUS_MENUNGGU_TTD,
            SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
            'menunggu_penandatangan',
        ];
    }

    /**
     * @return list<string>
     */
    private function suratMenungguTtdAsliStatuses(): array
    {
        return [
            SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
        ];
    }

    /**
     * Get Plh/Plt assignment IDs for the user's active definitive jabatan.
     * When a definitive official returns to duty, they inherit read access
     * to documents received by Plh/Plt for that exact same jabatan.
     *
     * @return array<int>
     */
    private function plhJabatanAssignmentIdsForUser(Karyawan $user): array
    {
        // When active in Plh/Plt role, do not inherit another definitive role's documents
        $currentAssignment = $user->currentAssignment;
        if ($currentAssignment && (int) $currentAssignment->assignment_type_id !== 1) {
            return [];
        }

        $userId = (int) $user->id_karyawan;
        $isSekretaris = (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris())
            || (method_exists($user, 'isSekretaris') && $user->isSekretaris());
        $superiorUserIds = $isSekretaris ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_filter(array_merge([$userId], $superiorUserIds))));

        $definitiveJabatanIds = JabatanAssignment::query()
            ->whereIn('karyawan_id', $allowedUserIds)
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->where('assignment_type_id', 1)
            ->pluck('jabatan_id')
            ->filter()
            ->unique()
            ->all();

        if (empty($definitiveJabatanIds)) {
            return [];
        }

        return JabatanAssignment::query()
            ->whereIn('jabatan_id', $definitiveJabatanIds)
            ->whereIn('assignment_type_id', [2, 3])
            ->pluck('id')
            ->map(fn ($val): int => (int) $val)
            ->all();
    }

    private function tembusanMasukUnreadCountForUser(Karyawan $user): int
    {
        if (! $this->hasTable('tb_surat_masuk') || ! $this->hasTable('tb_tembusan_suratmasuk')) {
            return 0;
        }

        $userId = (int) $user->id_karyawan;
        $isSekretaris = (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris())
            || (method_exists($user, 'isSekretaris') && $user->isSekretaris());
        $superiorUserIds = $isSekretaris ? $user->getAtasanKaryawanIdsForSekretaris() : [];
        $allowedUserIds = array_values(array_unique(array_filter(array_merge([$userId], $superiorUserIds))));

        $activeAssignmentIds = $this->notificationAssignmentIdsForSuratMasuk($user);
        $plhAssignmentIds = $this->plhJabatanAssignmentIdsForUser($user);
        $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

        $query = \App\Models\TembusanSuratMasuk::query()
            ->where(function ($q) use ($allowedUserIds, $activeAssignmentIds, $plhAssignmentIds, $hasActiveAssignment): void {
                $hasClause = false;
                if (! empty($activeAssignmentIds)) {
                    $assignmentClause = function ($sub) use ($activeAssignmentIds, $allowedUserIds): void {
                        $sub->whereIn('assignment_id', $activeAssignmentIds);
                        if (! empty($allowedUserIds)) {
                            $sub->where(function ($kQ) use ($allowedUserIds): void {
                                $kQ->whereNull('id_karyawan')
                                    ->orWhereIn('id_karyawan', $allowedUserIds);
                            });
                        }
                    };
                    $hasClause ? $q->orWhere($assignmentClause) : $q->where($assignmentClause);
                    $hasClause = true;
                }
                if (! empty($allowedUserIds)) {
                    $userClause = function ($uQ) use ($allowedUserIds, $hasActiveAssignment): void {
                        $uQ->whereIn('id_karyawan', $allowedUserIds);
                        if ($hasActiveAssignment) {
                            $uQ->whereNull('assignment_id');
                        }
                    };
                    $hasClause ? $q->orWhere($userClause) : $q->where($userClause);
                    $hasClause = true;
                }
                if (! empty($plhAssignmentIds)) {
                    $q->orWhereIn('assignment_id', $plhAssignmentIds);
                    $hasClause = true;
                }
                if (! $hasClause) {
                    $q->whereRaw('0 = 1');
                }
            })
            ->whereNull('dilihat_tembusan_at');

        if ($this->hasTable('tb_document_inbox')) {
            $query->whereNotExists(function ($sub): void {
                $sub->selectRaw('1')
                    ->from('tb_document_inbox')
                    ->where('tb_document_inbox.inbox_type', DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK)
                    ->where('tb_document_inbox.inbox_role', DocumentInbox::ROLE_SURAT_MASUK_CC)
                    ->where(function ($originQ): void {
                        $originQ->whereColumn('tb_document_inbox.origin_id', 'tb_tembusan_suratmasuk.id_tembusan_suratmasuk')
                            ->orWhereColumn('tb_document_inbox.origin_id', 'tb_tembusan_suratmasuk.id_surat_masuk');
                    })
                    ->where('tb_document_inbox.status', DocumentInbox::STATUS_READ);
            });
        }

        if ($this->hasTable('tb_surat_keluar')) {
            $query->whereNotExists(function ($sub): void {
                $sub->selectRaw('1')
                    ->from('tb_surat_masuk')
                    ->join('tb_surat_keluar', 'tb_surat_keluar.id_surat_keluar', '=', 'tb_surat_masuk.surat_keluar_id')
                    ->whereColumn('tb_surat_masuk.id_surat_masuk', 'tb_tembusan_suratmasuk.id_surat_masuk')
                    ->whereIn('tb_surat_keluar.status_surat', [
                        SuratKeluar::STATUS_BATAL,
                        SuratKeluar::STATUS_FINAL_DIBATALKAN,
                        'batal',
                        'dibatalkan',
                    ]);
            });
        }

        return $query->count();
    }

    private function documentInboxUnreadCount(Karyawan $user, string $inboxType, string $inboxRole): int
    {
        if (! Schema::hasTable('tb_document_inbox')) {
            return 0;
        }

        $assignmentIds = $this->notificationAssignmentIdsForSuratMasuk($user);

        if ($assignmentIds === []) {
            return 0;
        }

        $query = DocumentInbox::query()
            ->where('inbox_type', $inboxType)
            ->where('inbox_role', $inboxRole)
            ->whereIn('recipient_assignment_id', $assignmentIds)
            ->where('status', DocumentInbox::STATUS_UNREAD);

        if (in_array($inboxType, [DocumentInbox::TYPE_SURAT_MASUK, DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK], true)
            && $this->hasTable('tb_surat_masuk') && $this->hasTable('tb_surat_keluar')) {
            $query->whereNotExists(function ($sub) use ($inboxType): void {
                $sub->selectRaw('1')
                    ->from('tb_surat_masuk')
                    ->join('tb_surat_keluar', 'tb_surat_keluar.id_surat_keluar', '=', 'tb_surat_masuk.surat_keluar_id')
                    ->where(function ($joinOrigin) use ($inboxType): void {
                        $joinOrigin->whereColumn('tb_surat_masuk.id_surat_masuk', 'tb_document_inbox.origin_id');
                        if ($inboxType === DocumentInbox::TYPE_TEMBUSAN_SURAT_MASUK && $this->hasTable('tb_tembusan_suratmasuk')) {
                            $joinOrigin->orWhereExists(function ($subT): void {
                                $subT->selectRaw('1')
                                    ->from('tb_tembusan_suratmasuk')
                                    ->whereColumn('tb_tembusan_suratmasuk.id_tembusan_suratmasuk', 'tb_document_inbox.origin_id')
                                    ->whereColumn('tb_tembusan_suratmasuk.id_surat_masuk', 'tb_surat_masuk.id_surat_masuk');
                            });
                        }
                    })
                    ->whereIn('tb_surat_keluar.status_surat', [
                        SuratKeluar::STATUS_BATAL,
                        SuratKeluar::STATUS_FINAL_DIBATALKAN,
                        'batal',
                        'dibatalkan',
                    ]);
            });
        }

        if ($inboxType === DocumentInbox::TYPE_DISPOSISI_MASUK
            && $this->hasTable('tb_disposisi_suratmasuk_detail')
            && $this->hasTable('tb_disposisi_suratmasuk')) {
            $query->whereExists(function ($detailExists): void {
                $detailExists->selectRaw('1')
                    ->from('tb_disposisi_suratmasuk_detail as d')
                    ->join('tb_disposisi_suratmasuk as p', 'p.id_disposisi_suratmasuk', '=', 'd.disposisi_suratmasuk_id')
                    ->whereColumn('d.id_disposisi_suratmasuk_detail', 'tb_document_inbox.origin_id')
                    ->where('d.status_detail', 'didisposisi')
                    ->where(function ($guard): void {
                        $guard->whereNull('d.tanggapan')
                            ->orWhere('d.tanggapan', '');
                    })
                    ->where('p.status', 'aktif')
                    ->where('p.workflow_context', \App\Models\DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK)
                    ->whereNotExists(function ($sub): void {
                        $sub->selectRaw('1')
                            ->from('tb_disposisi_suratmasuk as c')
                            ->whereColumn('c.surat_masuk_id', 'p.surat_masuk_id')
                            ->where('c.status', 'aktif')
                            ->where('c.workflow_context', \App\Models\DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK)
                            ->whereColumn('c.id_disposisi_suratmasuk', '!=', 'd.disposisi_suratmasuk_id')
                            ->where(function ($actorMatch): void {
                                $actorMatch->whereColumn('c.assignment_id', 'd.kepada_assignment_id')
                                    ->orWhereColumn('c.dibuat_oleh', 'd.kepada_id');
                            });
                    });

                if ($this->hasTable('tb_surat_masuk') && $this->hasTable('tb_surat_keluar')) {
                    $detailExists->whereNotExists(function ($subK): void {
                        $subK->selectRaw('1')
                            ->from('tb_surat_masuk as sm')
                            ->join('tb_surat_keluar as sk', 'sk.id_surat_keluar', '=', 'sm.surat_keluar_id')
                            ->whereColumn('sm.id_surat_masuk', 'p.surat_masuk_id')
                            ->whereIn('sk.status_surat', [
                                SuratKeluar::STATUS_BATAL,
                                SuratKeluar::STATUS_FINAL_DIBATALKAN,
                                'batal',
                                'dibatalkan',
                            ]);
                    });
                }
            });
        }

        if ($inboxType === DocumentInbox::TYPE_TEMBUSAN_DISPOSISI
            && $this->hasTable('tb_tembusan_disposisi_suratmasuk')
            && $this->hasTable('tb_disposisi_suratmasuk')) {
            $userKaryawanId = (int) $user->id_karyawan;
            $hasTdAssignmentCol = $this->hasColumn('tb_tembusan_disposisi_suratmasuk', 'assignment_id');
            $query->whereExists(function ($tembusanExists) use ($userKaryawanId, $assignmentIds, $hasTdAssignmentCol): void {
                $tembusanExists->selectRaw('1')
                    ->from('tb_tembusan_disposisi_suratmasuk as td')
                    ->join('tb_disposisi_suratmasuk as p', 'p.id_disposisi_suratmasuk', '=', 'td.disposisi_suratmasuk_id')
                    ->where(function ($originMatch): void {
                        $originMatch->whereColumn('td.disposisi_suratmasuk_id', 'tb_document_inbox.origin_id')
                            ->orWhereColumn('td.id_tembusan_disposisi_suratmasuk', 'tb_document_inbox.origin_id');
                    })
                    ->where(function ($actorMatch) use ($userKaryawanId, $assignmentIds, $hasTdAssignmentCol): void {
                        $actorMatch->where('td.id_karyawan', $userKaryawanId);
                        if (! empty($assignmentIds) && $hasTdAssignmentCol) {
                            $actorMatch->orWhereIn('td.assignment_id', $assignmentIds);
                        }
                    })
                    ->whereNull('td.dilihat_at')
                    ->where('p.status', 'aktif')
                    ->where('p.workflow_context', \App\Models\DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK);

                if ($this->hasTable('tb_surat_masuk') && $this->hasTable('tb_surat_keluar')) {
                    $tembusanExists->whereNotExists(function ($subK): void {
                        $subK->selectRaw('1')
                            ->from('tb_surat_masuk as sm')
                            ->join('tb_surat_keluar as sk', 'sk.id_surat_keluar', '=', 'sm.surat_keluar_id')
                            ->whereColumn('sm.id_surat_masuk', 'p.surat_masuk_id')
                            ->whereIn('sk.status_surat', [
                                SuratKeluar::STATUS_BATAL,
                                SuratKeluar::STATUS_FINAL_DIBATALKAN,
                                'batal',
                                'dibatalkan',
                            ]);
                    });
                }
            });
        }

        return $query->count();
    }

    /**
     * Get comprehensive notification counts for navbar display.
     *
     * Returns array with:
     * - memo_draft: Draft memo milik pembuat
     * - memo_revisi: Memo awaiting revisi from creator
     * - memo_persetujuan: Memo awaiting approval from reviewer
     * - memo_ttd: Memo awaiting signature from singer
     * - surat_draft: Draft Surat Keluar
     * - surat_tugas_draft: Draft Surat Tugas
     * - surat_tugas_persetujuan: Surat Tugas awaiting approval from reviewer
     * - surat_tugas_finalisasi: Surat Tugas awaiting signature from signer
     * - surat_tugas_status: Surat Tugas selesai owned or handled by current user
     * - surat_revisi: Revisi Surat Keluar
     * - surat_persetujuan: Surat Keluar awaiting approval from reviewer
     * - surat_finalisasi: Surat Keluar awaiting signature from singer
     * - surat_menunggu_ttd_asli: legacy subset count for backward-compatible payloads
     * - surat_masuk: Surat Masuk baru untuk tujuan_id user atau CC user
     * - surat_disposisi_masuk: Disposisi masuk untuk kepada_id user
     * - total: Sum of workflow and info notifications shown in the navbar bell
     *
     * @return array{memo_draft:int, memo_revisi:int, memo_persetujuan:int, memo_ttd:int, surat_draft:int, surat_tugas_draft:int, surat_tugas_persetujuan:int, surat_tugas_finalisasi:int, surat_tugas_status:int, surat_revisi:int, surat_persetujuan:int, surat_persetujuan_menunggu_giliran:int, surat_finalisasi:int, surat_menunggu_ttd_asli:int, surat_masuk:int, surat_disposisi_masuk:int, surat_tembusan_masuk:int, surat_tembusan_disposisi:int, memorandum_masuk:int, memorandum_tembusan:int, memorandum_tembusan_disposisi:int, memorandum_disposisi_masuk:int, memorandum:int, surat_keluar:int, total:int}
     */
    public function countsFor(?Karyawan $user): array
    {
        if (! $user || (method_exists($user, 'hasAdminPrivileges') && $user->hasAdminPrivileges())) {
            return [
                'memo_draft' => 0,
                'memo_revisi' => 0,
                'memo_persetujuan' => 0,
                'memo_ttd' => 0,
                'surat_draft' => 0,
                'surat_tugas_draft' => 0,
                'surat_tugas_persetujuan' => 0,
                'surat_tugas_finalisasi' => 0,
                'surat_tugas_status' => 0,
                'surat_revisi' => 0,
                'surat_persetujuan' => 0,
                'surat_persetujuan_menunggu_giliran' => 0,
                'surat_finalisasi' => 0,
                'surat_menunggu_ttd_asli' => 0,
                'surat_masuk' => 0,
                'surat_disposisi_masuk' => 0,
                'surat_tembusan_masuk' => 0,
                'surat_tembusan_disposisi' => 0,
                'memorandum_masuk' => 0,
                'memorandum_tembusan' => 0,
                'memorandum_tembusan_disposisi' => 0,
                'memorandum_disposisi_masuk' => 0,
                'memorandum' => 0,
                'surat_keluar' => 0,
                'total' => 0,
            ];
        }

        $cacheKey = (int) $user->id_karyawan.'_'.(int) ($user->current_assignment_id ?? 0);
        if (isset(self::$countsCache[$cacheKey])) {
            return self::$countsCache[$cacheKey];
        }

        $userId = $user->id_karyawan;
        $infoActorIds = $this->notificationActorIdsForInfo($user);

        $memoDraftCount = 0;
        if ($this->hasTable('tb_memo')) {
            $memoDraftCount = Memo::query()
                ->excludeNotaDinas()
                ->whereIn('pembuat_id', $infoActorIds)
                ->where('status_memo', Memo::STATUS_DRAFT)
                ->count();
        }

        // Memo: Revisi (for creator)
        $memoRevisiCount = 0;
        if ($this->hasTable('tb_memo')) {
            $memoRevisiCount = Memo::query()
                ->excludeNotaDinas()
                ->whereIn('pembuat_id', $infoActorIds)
                ->where('status_memo', Memo::STATUS_REVISI)
                ->count();
        }

        // Memo: Persetujuan (for reviewer)
        $memoPersetujuanCount = 0;
        if ($this->hasTable('tb_memo')) {
            $allowedAssignmentIds = $this->notificationAssignmentIdsForWorkflow($user);

            if ($this->hasTable('tb_memo_approval')) {
                $approvalRows = MemoApproval::query()
                    ->with(['memo.documentActors'])
                    ->where('role', 'pemeriksa')
                    ->where('status', 'pending')
                    ->whereHas('memo', function ($query) {
                        $query->excludeNotaDinas()->whereIn('status_memo', $this->memoApprovalStatuses());
                    })
                    ->get();

                $approvalMemoIds = $approvalRows
                    ->filter(function (MemoApproval $approval) use ($allowedAssignmentIds, $infoActorIds): bool {
                        if (in_array((int) $approval->assignment_id, $allowedAssignmentIds, true)) {
                            return true;
                        }

                        $actor = $approval->documentActor();

                        if ($actor !== null) {
                            return in_array((int) $actor->assignment_id, $allowedAssignmentIds, true);
                        }

                        $hasCanonicalReviewer = $approval->memo?->documentActors?->contains(
                            static fn ($candidate): bool => $candidate->actor_role === 'reviewer'
                        ) ?? false;

                        return ! $hasCanonicalReviewer
                            && in_array((int) $approval->karyawan_id, $infoActorIds, true);
                    })
                    ->pluck('memo_id')
                    ->unique()
                    ->all();

                $legacyMemoIds = Memo::query()
                    ->excludeNotaDinas()
                    ->whereIn('status_memo', $this->memoApprovalStatuses())
                    ->whereIn('pemeriksa_id', $infoActorIds)
                    ->whereDoesntHave('approval', function ($query) {
                        $query->where('role', 'pemeriksa');
                    })
                    ->pluck('id_memo')
                    ->all();

                $memoPersetujuanCount = count(array_unique(array_merge($legacyMemoIds, $approvalMemoIds)));
            } else {
                $memoPersetujuanCount = Memo::query()
                    ->excludeNotaDinas()
                    ->whereIn('status_memo', $this->memoApprovalStatuses())
                    ->whereIn('pemeriksa_id', $infoActorIds)
                    ->count();
            }
        }

        // Memo: TTD (for signer)
        $memoTtdCount = 0;
        if ($this->hasTable('tb_memo_approval')) {
            $allowedAssignmentIds = $this->notificationAssignmentIdsForWorkflow($user);
            $approvalRows = MemoApproval::query()
                ->with(['memo.documentActors'])
                ->where('role', 'penandatangan')
                ->where('status', 'pending')
                ->whereHas('memo', function ($query) {
                    $query->excludeNotaDinas()->where('status_memo', Memo::STATUS_MENUNGGU_TTD);
                })
                ->get();

            $memoTtdCount = $approvalRows
                ->filter(function (MemoApproval $approval) use ($allowedAssignmentIds, $infoActorIds): bool {
                    if (in_array((int) $approval->assignment_id, $allowedAssignmentIds, true)) {
                        return true;
                    }

                    $actor = $approval->documentActor();

                    if ($actor !== null) {
                        return in_array((int) $actor->assignment_id, $allowedAssignmentIds, true);
                    }

                    $hasCanonicalSigner = $approval->memo?->documentActors?->contains(
                        static fn ($candidate): bool => $candidate->actor_role === 'signer'
                    ) ?? false;

                    return ! $hasCanonicalSigner
                        && in_array((int) $approval->karyawan_id, $infoActorIds, true);
                })
                ->count();
        }

        // Surat: Draft
        $suratDraftCount = 0;
        if ($this->hasTable('tb_surat_keluar')) {
            $suratDraftCount = SuratKeluar::query()
                ->where('status_surat', SuratKeluar::STATUS_DRAFT)
                ->where('pembuat_id', $userId)
                ->count();
        }

        $suratTugasDraftCount = 0;
        $suratTugasRevisiCount = 0;
        $suratTugasPersetujuanCount = 0;
        $suratTugasFinalisasiCount = 0;
        $suratTugasStatusCount = 0;
        if ($this->hasTable('tb_surat_tugas')) {
            $suratTugasDraftCount = SuratTugas::query()
                ->whereIn('status_surat', [SuratTugas::STATUS_DRAFT, SuratTugas::STATUS_REVISI])
                ->where('pembuat_id', $userId)
                ->count();

            $assignmentId = (int) ($user->current_assignment_id ?? 0);
            $allowedAssignmentIds = $this->notificationAssignmentIdsForWorkflow($user);
            $allowedAssignmentIds = array_values(array_unique(array_filter(array_merge(
                $allowedAssignmentIds,
                $assignmentId > 0 ? [$assignmentId] : []
            ))));

            $suratTugasPersetujuanCount = SuratTugas::query()
                ->where('status_surat', SuratTugas::STATUS_MENUNGGU_PERSETUJUAN)
                ->where(function ($query) use ($userId, $assignmentId) {
                    if ($this->hasTable('tb_surat_tugas_pemeriksa')) {
                        $query->whereHas('pemeriksaRelasi', function ($reviewerQuery) use ($userId, $assignmentId) {
                            $reviewerQuery->where('status_pemeriksa', SuratTugasPemeriksa::STATUS_PENDING)
                                ->where(function ($identityQuery) use ($userId, $assignmentId) {
                                    $identityQuery->where('karyawan_id', $userId);
                                    if ($assignmentId > 0) {
                                        $identityQuery->orWhere(function ($assignSub) use ($userId, $assignmentId) {
                                            $assignSub->where('assignment_id', $assignmentId)
                                                ->where(function ($kQ) use ($userId) {
                                                    $kQ->where('karyawan_id', $userId)
                                                        ->orWhereNull('karyawan_id');
                                                });
                                        });
                                    }
                                })
                                ->whereRaw(
                                    'NOT EXISTS (SELECT 1 FROM tb_surat_tugas_pemeriksa prev WHERE prev.surat_tugas_id = tb_surat_tugas_pemeriksa.surat_tugas_id AND prev.urutan < tb_surat_tugas_pemeriksa.urutan AND prev.status_pemeriksa <> ?)',
                                    [SuratTugasPemeriksa::STATUS_APPROVED]
                                );
                        });
                    } else {
                        $query->where('pemeriksa_id', $userId);
                    }

                    if (! $this->hasTable('tb_surat_tugas_pemeriksa') && $this->hasColumn('tb_surat_tugas', 'pemeriksa_assignment_id') && $assignmentId > 0) {
                        $query->orWhere('pemeriksa_assignment_id', $assignmentId);
                    }
                })
                ->count();

            $suratTugasFinalisasiCount = SuratTugas::query()
                ->where('status_surat', SuratTugas::STATUS_MENUNGGU_TTD)
                ->where(function ($query) use ($userId, $allowedAssignmentIds) {
                    $query->where('penandatangan_id', $userId);

                    if ($this->hasColumn('tb_surat_tugas', 'penandatangan_assignment_id') && $allowedAssignmentIds !== []) {
                        $query->orWhereIn('penandatangan_assignment_id', $allowedAssignmentIds);
                    }
                })
                ->count();

            // Status 'selesai' adalah dokumen arsip tuntas, bukan pending inbox/tindakan.
            $suratTugasStatusCount = 0;
        }

        // Surat: Revisi (for creator)
        $suratRevisiCount = 0;
        if ($this->hasTable('tb_surat_keluar')) {
            $suratRevisiCount = SuratKeluar::query()
                ->where('status_surat', SuratKeluar::STATUS_REVISI)
                ->where('pembuat_id', $userId)
                ->count();
        }

        // Surat: Persetujuan (for reviewer)
        $suratPersetujuanCount = 0;
        $suratPersetujuanMenungguGiliranCount = 0;
        if ($this->hasTable('tb_surat_keluar')) {
            $allowedActorIds = [$userId];
            $currentAssignmentId = (int) ($user->current_assignment_id ?? 0);
            $allowedAssignmentIds = $this->notificationAssignmentIdsForWorkflow($user);

            if ($user->isCurrentAssignmentSekretaris()) {
                $allowedActorIds = array_values(array_unique(array_merge(
                    $allowedActorIds,
                    $user->getAtasanIdsForSekretaris()
                )));
            }

            $suratPersetujuanCount = SuratKeluar::query()
                ->whereIn('status_surat', $this->suratApprovalStatuses())
                ->where(function ($query) use ($allowedActorIds) {
                    if ($this->hasTable('tb_surat_keluar_pemeriksa')) {
                        $query->whereHas('pemeriksaRelasi', function ($chainQuery) use ($allowedActorIds) {
                            $chainQuery
                                ->whereIn('karyawan_id', $allowedActorIds)
                                ->where('status_pemeriksa', SuratKeluarPemeriksa::STATUS_PENDING);
                        })->orWhere(function ($legacyQuery) use ($allowedActorIds) {
                            $legacyQuery
                                ->doesntHave('pemeriksaRelasi')
                                ->whereIn('pemeriksa_id', $allowedActorIds);
                        });

                        return;
                    }

                    $query->whereIn('pemeriksa_id', $allowedActorIds);
                })
                ->count();

            if ($this->hasTable('tb_surat_keluar_pemeriksa') && $allowedActorIds !== []) {
                $suratPersetujuanMenungguGiliranCount = SuratKeluar::query()
                    ->whereIn('status_surat', $this->suratApprovalStatuses())
                    ->whereHas('pemeriksaRelasi', function ($chainQuery) use ($allowedActorIds) {
                        $chainQuery
                            ->whereIn('karyawan_id', $allowedActorIds)
                            ->where('status_pemeriksa', SuratKeluarPemeriksa::STATUS_PENDING)
                            ->whereRaw(
                                'EXISTS (
                                    SELECT 1
                                    FROM tb_surat_keluar_pemeriksa prev
                                    WHERE prev.surat_keluar_id = tb_surat_keluar_pemeriksa.surat_keluar_id
                                      AND prev.urutan < tb_surat_keluar_pemeriksa.urutan
                                      AND prev.status_pemeriksa <> ?
                                )',
                                [SuratKeluarPemeriksa::STATUS_APPROVED]
                            );
                    })
                    ->count();
            }
        }

        // Surat: Finalisasi (for signer)
        $suratFinalisasiCount = 0;
        if ($this->hasTable('tb_surat_keluar')) {
            $allowedActorIds = [$userId];
            $allowedAssignmentIds = $this->notificationAssignmentIdsForWorkflow($user);

            if ($user->isCurrentAssignmentSekretaris()) {
                $allowedActorIds = array_values(array_unique(array_merge(
                    $allowedActorIds,
                    $user->getAtasanIdsForSekretaris()
                )));
            }

            $suratFinalisasiCount = SuratKeluar::query()
                ->whereIn('status_surat', $this->suratFinalisasiStatuses())
                ->where(function ($query) use ($allowedActorIds, $allowedAssignmentIds) {
                    if ($this->hasColumn('tb_surat_keluar', 'penandatangan_assignment_id')) {
                        $query->whereIn('penandatangan_assignment_id', $allowedAssignmentIds)
                            ->orWhereIn('penandatangan_id', $allowedActorIds);

                        return;
                    }

                    $query->whereIn('penandatangan_id', $allowedActorIds);
                })
                ->count();
        }

        $suratMenungguTtdAsliCount = 0;
        if ($this->hasTable('tb_surat_keluar')) {
            $allowedActorIds = [$userId];

            if ($user->isCurrentAssignmentSekretaris()) {
                $allowedActorIds = array_values(array_unique(array_merge(
                    $allowedActorIds,
                    $user->getAtasanIdsForSekretaris()
                )));
            }

            $suratMenungguTtdAsliCount = SuratKeluar::query()
                ->whereIn('status_surat', $this->suratMenungguTtdAsliStatuses())
                ->whereIn('penandatangan_id', $allowedActorIds)
                ->count();
        }

        $suratMasukCount = 0;
        if ($this->hasTable('tb_surat_masuk')) {
            $superiorUserIds = (method_exists($user, 'isCurrentAssignmentSekretaris') && $user->isCurrentAssignmentSekretaris())
                ? $user->getAtasanKaryawanIdsForSekretaris()
                : [];
            $allowedUserIds = array_values(array_unique(array_filter(array_merge([$userId], $superiorUserIds))));

            $assignmentAccessIds = $this->notificationAssignmentIdsForSuratMasuk($user);
            $personalAssignmentIds = $this->notificationPersonalAssignmentIds($user);

            $inboxIds = [];
            if ($this->hasTable('tb_document_inbox') && ! empty($assignmentAccessIds)) {
                $inboxIds = DocumentInbox::query()
                    ->where('inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
                    ->where('inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
                    ->whereIn('recipient_assignment_id', $assignmentAccessIds)
                    ->pluck('origin_id')
                    ->map(fn ($v): int => (int) $v)
                    ->all();
            }

            $hasCcTable = $this->hasTable('tb_surat_masuk_cc');

            $query = \App\Models\SuratMasuk::query();

            if ($this->hasTable('tb_surat_keluar')) {
                $query->whereNotExists(function ($sub): void {
                    $sub->selectRaw('1')
                        ->from('tb_surat_keluar')
                        ->whereColumn('tb_surat_keluar.id_surat_keluar', 'tb_surat_masuk.surat_keluar_id')
                        ->whereIn('tb_surat_keluar.status_surat', [
                            SuratKeluar::STATUS_BATAL,
                            SuratKeluar::STATUS_FINAL_DIBATALKAN,
                            'batal',
                            'dibatalkan',
                        ]);
                });
            }

            $query->where(function ($q) use ($inboxIds, $assignmentAccessIds, $allowedUserIds, $user, $hasCcTable): void {
                $q->where(function ($recipientQ) use ($allowedUserIds, $assignmentAccessIds, $inboxIds): void {
                    $recipientQ->where(function ($direct) use ($allowedUserIds, $assignmentAccessIds): void {
                        $direct->whereIn('tb_surat_masuk.tujuan_id', $allowedUserIds);
                        if (! empty($assignmentAccessIds)) {
                            $direct->where(function ($sub) use ($assignmentAccessIds): void {
                                $sub->whereIn('tb_surat_masuk.tujuan_assignment_id', $assignmentAccessIds)
                                    ->orWhereNull('tb_surat_masuk.tujuan_assignment_id');
                            });
                        }
                    });

                    if (! empty($inboxIds)) {
                        $recipientQ->orWhereIn('tb_surat_masuk.id_surat_masuk', $inboxIds);
                    }
                });

                if (! empty($assignmentAccessIds)) {
                    $q->orWhere(function ($assignOnlyQ) use ($assignmentAccessIds): void {
                        $assignOnlyQ->whereNull('tb_surat_masuk.tujuan_id')
                            ->whereIn('tb_surat_masuk.tujuan_assignment_id', $assignmentAccessIds);
                    });
                }

                if ($hasCcTable) {
                    $q->orWhereExists(function ($sub) use ($user, $assignmentAccessIds): void {
                        $sub->selectRaw('1')
                            ->from('tb_surat_masuk_cc')
                            ->whereColumn('tb_surat_masuk_cc.surat_masuk_id', 'tb_surat_masuk.id_surat_masuk')
                            ->where(function ($cc) use ($user, $assignmentAccessIds): void {
                                $cc->where('tb_surat_masuk_cc.karyawan_id', $user->id_karyawan);
                                if (! empty($assignmentAccessIds)) {
                                    $cc->orWhere(function ($acc) use ($assignmentAccessIds, $user): void {
                                        $acc->whereIn('tb_surat_masuk_cc.assignment_id', $assignmentAccessIds)
                                            ->where('tb_surat_masuk_cc.karyawan_id', $user->id_karyawan);
                                    });
                                }
                            });
                    });
                }

                if (! empty($assignmentAccessIds) && $this->hasColumn('tb_surat_masuk', 'is_broadcast')) {
                    $q->orWhere(function ($broadcastQ): void {
                        $broadcastQ->where('is_broadcast', 1)
                            ->where(function ($subB): void {
                                $subB->where('tujuan_display_label', \App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES)
                                    ->orWhere('tujuan_display_label', 'LIKE', '%'.\App\Services\Surat\BroadcastInboxService::TARGET_BROADCAST_ALL_EMPLOYEES.'%');
                            });
                    });
                }
            });

            // Unread condition:
            $query->where(function ($unreadQ) use ($assignmentAccessIds, $personalAssignmentIds): void {
                if (! empty($assignmentAccessIds) && $this->hasTable('tb_document_inbox')) {
                    $unreadQ->whereExists(function ($sub) use ($assignmentAccessIds, $personalAssignmentIds): void {
                        $sub->selectRaw('1')
                            ->from('tb_document_inbox')
                            ->where('tb_document_inbox.inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
                            ->where('tb_document_inbox.inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
                            ->whereColumn('tb_document_inbox.origin_id', 'tb_surat_masuk.id_surat_masuk')
                            ->where('tb_document_inbox.status', DocumentInbox::STATUS_UNREAD);

                        // Broadcast dihitung khusus personal assignment user itu sendiri
                        $sub->where(function ($scopeQ) use ($assignmentAccessIds, $personalAssignmentIds): void {
                            $scopeQ->where(function ($bQ) use ($personalAssignmentIds): void {
                                $bQ->where('tb_surat_masuk.is_broadcast', 1);
                                if (! empty($personalAssignmentIds)) {
                                    $bQ->whereIn('tb_document_inbox.recipient_assignment_id', $personalAssignmentIds);
                                } else {
                                    $bQ->whereRaw('1 = 0');
                                }
                            })->orWhere(function ($nonBQ) use ($assignmentAccessIds): void {
                                $nonBQ->where(function ($nb): void {
                                    $nb->whereNull('tb_surat_masuk.is_broadcast')
                                        ->orWhere('tb_surat_masuk.is_broadcast', 0);
                                });
                                if (! empty($assignmentAccessIds)) {
                                    $nonBQ->whereIn('tb_document_inbox.recipient_assignment_id', $assignmentAccessIds);
                                }
                            });
                        });
                    })->orWhere(function ($broadcastUnreadQ) use ($personalAssignmentIds): void {
                        if (! empty($personalAssignmentIds)) {
                            $broadcastUnreadQ->where('tb_surat_masuk.is_broadcast', 1)
                                ->whereNotExists(function ($sub) use ($personalAssignmentIds): void {
                                    $sub->selectRaw('1')
                                        ->from('tb_document_inbox')
                                        ->where('tb_document_inbox.inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
                                        ->where('tb_document_inbox.inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
                                        ->whereColumn('tb_document_inbox.origin_id', 'tb_surat_masuk.id_surat_masuk')
                                        ->whereIn('tb_document_inbox.recipient_assignment_id', $personalAssignmentIds);
                                });
                        } else {
                            $broadcastUnreadQ->whereRaw('1 = 0');
                        }
                    })->orWhere(function ($fallbackQ) use ($assignmentAccessIds): void {
                        $fallbackQ->where(function ($nb): void {
                            $nb->whereNull('tb_surat_masuk.is_broadcast')
                                ->orWhere('tb_surat_masuk.is_broadcast', 0);
                        });
                        $fallbackQ->whereNotExists(function ($sub) use ($assignmentAccessIds): void {
                            $sub->selectRaw('1')
                                ->from('tb_document_inbox')
                                ->where('tb_document_inbox.inbox_type', DocumentInbox::TYPE_SURAT_MASUK)
                                ->where('tb_document_inbox.inbox_role', DocumentInbox::ROLE_SURAT_MASUK_RECIPIENT)
                                ->whereColumn('tb_document_inbox.origin_id', 'tb_surat_masuk.id_surat_masuk')
                                ->whereIn('tb_document_inbox.recipient_assignment_id', $assignmentAccessIds);
                        });
                        if ($this->hasColumn('tb_surat_masuk', 'dilihat_tujuan_at')) {
                            $fallbackQ->whereNull('tb_surat_masuk.dilihat_tujuan_at');
                        }
                    });
                } elseif ($this->hasColumn('tb_surat_masuk', 'dilihat_tujuan_at')) {
                    $unreadQ->whereNull('tb_surat_masuk.dilihat_tujuan_at');
                }
            });

            if ($this->hasTable('tb_disposisi_suratmasuk')) {
                $query->whereDoesntHave('disposisiSuratMasuk', function ($dispQuery) use ($infoActorIds, $assignmentAccessIds): void {
                    $dispQuery->where('status', 'aktif')
                        ->where('workflow_context', \App\Models\DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK)
                        ->where(function ($actorQ) use ($infoActorIds, $assignmentAccessIds): void {
                            $actorQ->whereIn('dibuat_oleh', $infoActorIds);
                            if (! empty($assignmentAccessIds)) {
                                $actorQ->orWhereIn('assignment_id', $assignmentAccessIds);
                            }
                        });
                });
            }

            $suratMasukCount = $query->count();
        }

        $suratDisposisiMasukCount = $this->documentInboxUnreadCount(
            $user,
            DocumentInbox::TYPE_DISPOSISI_MASUK,
            DocumentInbox::ROLE_DISPOSITION_RECIPIENT
        );

        if ($this->hasTable('tb_disposisi_suratmasuk_detail')) {
            $dispAssignmentIds = $this->notificationAssignmentIdsForSuratMasuk($user);
            $hasAssignmentCol = $this->hasColumn('tb_disposisi_suratmasuk_detail', 'kepada_assignment_id');
            $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

            $suratDisposisiMasukCount += \App\Models\DisposisiSuratMasukDetail::query()
                ->where(function ($recipientQ) use ($infoActorIds, $dispAssignmentIds, $hasAssignmentCol, $hasActiveAssignment): void {
                    if ($hasAssignmentCol && ! empty($dispAssignmentIds)) {
                        $recipientQ->whereIn('tb_disposisi_suratmasuk_detail.kepada_assignment_id', $dispAssignmentIds);
                        if ($hasActiveAssignment) {
                            $recipientQ->orWhere(function ($fallbackQ) use ($infoActorIds): void {
                                $fallbackQ->whereNull('tb_disposisi_suratmasuk_detail.kepada_assignment_id')
                                    ->whereIn('tb_disposisi_suratmasuk_detail.kepada_id', $infoActorIds);
                            });
                        } else {
                            $recipientQ->orWhereIn('tb_disposisi_suratmasuk_detail.kepada_id', $infoActorIds);
                        }
                    } else {
                        $recipientQ->whereIn('tb_disposisi_suratmasuk_detail.kepada_id', $infoActorIds);
                    }
                })
                ->where('tb_disposisi_suratmasuk_detail.status_detail', 'didisposisi')
                ->where(function ($guard): void {
                    $guard->whereNull('tb_disposisi_suratmasuk_detail.tanggapan')
                        ->orWhere('tb_disposisi_suratmasuk_detail.tanggapan', '');
                })
                ->whereHas('disposisiSuratMasuk', function ($query): void {
                    $query->where('status', 'aktif')
                        ->where('workflow_context', \App\Models\DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK)
                        ->whereNotExists(function ($sub): void {
                            $sub->select(DB::raw(1))
                                ->from('tb_disposisi_suratmasuk as c')
                                ->whereColumn('c.surat_masuk_id', 'tb_disposisi_suratmasuk.surat_masuk_id')
                                ->where('c.status', 'aktif')
                                ->where('c.workflow_context', \App\Models\DisposisiSuratMasuk::WORKFLOW_SURAT_MASUK)
                                ->whereColumn('c.id_disposisi_suratmasuk', '!=', 'tb_disposisi_suratmasuk_detail.disposisi_suratmasuk_id')
                                ->where(function ($actorMatch): void {
                                    $actorMatch->whereColumn('c.assignment_id', 'tb_disposisi_suratmasuk_detail.kepada_assignment_id')
                                        ->orWhereColumn('c.dibuat_oleh', 'tb_disposisi_suratmasuk_detail.kepada_id');
                                });
                        });
                })
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('tb_document_inbox')
                        ->where(function ($originQuery) {
                            $originQuery->whereColumn('tb_document_inbox.origin_id', 'tb_disposisi_suratmasuk_detail.id_disposisi_suratmasuk_detail')
                                ->orWhereColumn('tb_document_inbox.origin_id', 'tb_disposisi_suratmasuk_detail.disposisi_suratmasuk_id');
                        })
                        ->where('tb_document_inbox.inbox_type', DocumentInbox::TYPE_DISPOSISI_MASUK)
                        ->where('tb_document_inbox.inbox_role', DocumentInbox::ROLE_DISPOSITION_RECIPIENT);
                })
                ->count();
        }

        $suratTembusanMasukCount = 0;
        if (! $user->isSuperAdmin()) {
            $suratTembusanMasukCount = $this->tembusanMasukUnreadCountForUser($user);
        }

        $suratTembusanDisposisiCount = 0;
        if (! $user->isSuperAdmin()) {
            $suratTembusanDisposisiCount = $this->documentInboxUnreadCount(
                $user,
                DocumentInbox::TYPE_TEMBUSAN_DISPOSISI,
                DocumentInbox::ROLE_DISPOSITION_CC
            );

            if ($this->hasTable('tb_tembusan_disposisi_suratmasuk') && $this->hasTable('tb_disposisi_suratmasuk')) {
                $assignmentIds = $this->notificationAssignmentIdsForSuratMasuk($user);
                $hasDispKaryawanCol = $this->hasColumn('tb_tembusan_disposisi_suratmasuk', 'id_karyawan');
                $hasDispAssignmentCol = $this->hasColumn('tb_tembusan_disposisi_suratmasuk', 'assignment_id');
                $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

                $suratTembusanDisposisiCount += \App\Models\TembusanDisposisiSuratMasuk::query()
                    ->where(function ($q) use ($infoActorIds, $assignmentIds, $hasDispKaryawanCol, $hasDispAssignmentCol, $hasActiveAssignment): void {
                        if ($hasDispAssignmentCol && ! empty($assignmentIds)) {
                            $q->whereIn('assignment_id', $assignmentIds);
                            if ($hasDispKaryawanCol) {
                                if ($hasActiveAssignment) {
                                    $q->orWhere(function ($fallbackQ) use ($infoActorIds): void {
                                        $fallbackQ->whereNull('assignment_id')
                                            ->whereIn('id_karyawan', $infoActorIds);
                                    });
                                } else {
                                    $q->orWhereIn('id_karyawan', $infoActorIds);
                                }
                            }
                        } elseif ($hasDispKaryawanCol) {
                            $q->whereIn('id_karyawan', $infoActorIds);
                        } else {
                            $q->whereRaw('0 = 1');
                        }
                    })
                    ->whereNull('dilihat_at')
                    ->whereHas('disposisiSuratMasuk', function ($query): void {
                        $query->where('status', 'aktif')
                            ->whereHas('suratMasuk', function ($suratMasukQuery): void {
                                $suratMasukQuery->where(function ($statusQuery): void {
                                    $statusQuery->where('asal', '!=', \App\Models\SuratMasuk::ASAL_SURAT_KELUAR)
                                        ->orWhereHas('suratKeluar', function ($suratKeluarQuery): void {
                                            $suratKeluarQuery->where('status_surat', SuratKeluar::STATUS_SELESAI);
                                        });
                                });
                            });
                    })
                    ->whereNotExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('tb_document_inbox')
                            ->where(function ($originQuery) {
                                $originQuery->whereColumn('tb_document_inbox.origin_id', 'tb_tembusan_disposisi_suratmasuk.id_tembusan_disposisi_suratmasuk')
                                    ->orWhereColumn('tb_document_inbox.origin_id', 'tb_tembusan_disposisi_suratmasuk.disposisi_suratmasuk_id');
                            })
                            ->where('tb_document_inbox.inbox_type', DocumentInbox::TYPE_TEMBUSAN_DISPOSISI)
                            ->where('tb_document_inbox.inbox_role', DocumentInbox::ROLE_DISPOSITION_CC);
                    })
                    ->count();
            }
        }

        $memorandumMasukCount = 0;
        if ($this->hasTable('tb_memo') && $this->hasTable('tb_memo_penerima')) {
            $hasMemoAssignmentCol = $this->hasColumn('tb_memo_penerima', 'assignment_id');
            $memoAssignmentIds = $this->notificationAssignmentIdsForWorkflow($user);
            $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

            $memorandumMasukCount = Memo::query()
                ->excludeNotaDinas()
                ->where('status_memo', Memo::STATUS_SELESAI)
                ->whereHas('penerima', function ($query) use ($infoActorIds, $memoAssignmentIds, $hasMemoAssignmentCol, $hasActiveAssignment) {
                    // Sidebar unread Memorandum Masuk follows the same read source of truth as the list/detail flow.
                    $query->where('tipe', 'kepada');

                    if ($hasMemoAssignmentCol && ! empty($memoAssignmentIds)) {
                        $query->where(function ($sub) use ($infoActorIds, $memoAssignmentIds, $hasActiveAssignment): void {
                            $sub->whereIn('assignment_id', $memoAssignmentIds);
                            if ($hasActiveAssignment) {
                                $sub->orWhere(function ($fallback) use ($infoActorIds): void {
                                    $fallback->whereNull('assignment_id')
                                        ->whereIn('karyawan_id', $infoActorIds);
                                });
                            } else {
                                $sub->orWhereIn('karyawan_id', $infoActorIds);
                            }
                        });
                    } else {
                        $query->whereIn('karyawan_id', $infoActorIds);
                    }

                    if ($this->hasColumn('tb_memo_penerima', 'dilihat_penerima_at')) {
                        $query->whereNull('dilihat_penerima_at');
                    }
                })
                ->whereDoesntHave('disposisiMemo', function ($query) use ($infoActorIds) {
                    $query
                        ->whereIn('dibuat_oleh', $infoActorIds)
                        ->where('status', 'aktif')
                        ->where(function ($detailQuery): void {
                            $detailQuery
                                ->whereHas('detail')
                                ->orWhereHas('tembusanDisposisiMemo');
                        });
                })
                ->count();
        }

        $memorandumTembusanCount = 0;
        if ($this->hasTable('tb_memo') && $this->hasTable('tb_tembusan_memo')) {
            $hasTembusanAssignmentCol = $this->hasColumn('tb_tembusan_memo', 'assignment_id');
            $memoAssignmentIds = $this->notificationAssignmentIdsForWorkflow($user);
            $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

            $memorandumTembusanCount = Memo::query()
                ->excludeNotaDinas()
                ->where('status_memo', Memo::STATUS_SELESAI)
                ->whereHas('tembusanMemo', function ($query) use ($infoActorIds, $memoAssignmentIds, $hasTembusanAssignmentCol, $hasActiveAssignment) {
                    // Sidebar unread Tembusan Memorandum must follow the same base query as the list.
                    if ($hasTembusanAssignmentCol && ! empty($memoAssignmentIds)) {
                        $query->where(function ($sub) use ($infoActorIds, $memoAssignmentIds, $hasActiveAssignment): void {
                            $sub->whereIn('assignment_id', $memoAssignmentIds);
                            if ($hasActiveAssignment) {
                                $sub->orWhere(function ($fallback) use ($infoActorIds): void {
                                    $fallback->whereNull('assignment_id')
                                        ->whereIn('id_karyawan', $infoActorIds);
                                });
                            } else {
                                $sub->orWhereIn('id_karyawan', $infoActorIds);
                            }
                        });
                    } else {
                        $query->whereIn('id_karyawan', $infoActorIds);
                    }

                    if ($this->hasColumn('tb_tembusan_memo', 'dilihat_tembusan_at')) {
                        $query->whereNull('dilihat_tembusan_at');
                    }
                })
                ->count();
        }

        $memorandumDisposisiMasukCount = 0;
        if ($this->hasTable('tb_disposisi_detail') && $this->hasTable('tb_disposisi_memo')) {
            $memoAssignmentIds = $this->notificationAssignmentIdsForWorkflow($user);
            $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

            $disposisiMasukQuery = DisposisiDetail::query()
                ->whereIn('kepada_id', $infoActorIds)
                ->when(
                    $this->hasColumn('tb_disposisi_detail', 'dilihat_penerima_at'),
                    fn ($query) => $query->whereNull('dilihat_penerima_at')
                )
                ->whereHas('disposisiMemo', function ($query) {
                    $query->where('status', 'aktif');
                })
                ->whereHas('disposisiMemo.memo', function ($memoQuery) {
                    $memoQuery->excludeNotaDinas()->where('status_memo', Memo::STATUS_SELESAI);
                });

            if (! empty($memoAssignmentIds)) {
                $disposisiMasukQuery->where(function ($q) use ($memoAssignmentIds, $hasActiveAssignment) {
                    $q->whereIn(DB::raw("CAST(JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) AS UNSIGNED)"), $memoAssignmentIds);
                    if ($hasActiveAssignment) {
                        $q->orWhere(function ($fallbackQ) {
                            $fallbackQ->whereNull('tb_disposisi_detail.kepada_assignment_snapshot')
                                ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) IS NULL")
                                ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = '0'")
                                ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = ''");
                        });
                    } else {
                        $q->orWhereNull('tb_disposisi_detail.kepada_assignment_snapshot')
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) IS NULL")
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = '0'")
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(tb_disposisi_detail.kepada_assignment_snapshot, '$.assignment_id')) = ''");
                    }
                });
            }

            $memorandumDisposisiMasukCount = $disposisiMasukQuery->count();
        }

        $memorandumTembusanDisposisiCount = 0;
        if ($this->hasTable('tb_tembusan_disposisi_memo') && $this->hasTable('tb_disposisi_memo')) {
            $hasTembusanDispAssignmentCol = $this->hasColumn('tb_tembusan_disposisi_memo', 'assignment_id');
            $memoAssignmentIds = $this->notificationAssignmentIdsForWorkflow($user);
            $hasActiveAssignment = filled($user->current_assignment_id) && (int) $user->current_assignment_id > 0;

            $tembusanDisposisiQuery = TembusanDisposisiMemo::query()
                ->whereHas('disposisiMemo', function ($query) {
                    $query->where('status', 'aktif')
                        ->whereHas('memo', function ($memoQuery) {
                            $memoQuery->excludeNotaDinas()->where('status_memo', Memo::STATUS_SELESAI);
                        });
                });

            if ($hasTembusanDispAssignmentCol && ! empty($memoAssignmentIds)) {
                $tembusanDisposisiQuery->where(function ($sub) use ($infoActorIds, $memoAssignmentIds, $hasActiveAssignment): void {
                    $sub->whereIn('assignment_id', $memoAssignmentIds);
                    if ($hasActiveAssignment) {
                        $sub->orWhere(function ($fallback) use ($infoActorIds): void {
                            $fallback->whereNull('assignment_id')
                                ->whereIn('id_karyawan', $infoActorIds);
                        });
                    } else {
                        $sub->orWhereIn('id_karyawan', $infoActorIds);
                    }
                });
            } else {
                $tembusanDisposisiQuery->whereIn('id_karyawan', $infoActorIds);
            }

            if ($this->hasColumn('tb_tembusan_disposisi_memo', 'dilihat_tembusan_at')) {
                $tembusanDisposisiQuery->whereNull('dilihat_tembusan_at');
            }

            $memorandumTembusanDisposisiCount = $tembusanDisposisiQuery->count();
        }

        $ndCounts = $this->computeNotaDinasCounts($user);

        $total = $memoDraftCount + $memoRevisiCount + $memoPersetujuanCount + $memoTtdCount
            + $memorandumMasukCount + $memorandumTembusanCount + $memorandumTembusanDisposisiCount + $memorandumDisposisiMasukCount
            + $ndCounts['nota_dinas']
            + $suratDraftCount + $suratTugasDraftCount + $suratTugasPersetujuanCount + $suratTugasFinalisasiCount
            + $suratRevisiCount + $suratPersetujuanCount + $suratFinalisasiCount
            + $suratMasukCount + $suratDisposisiMasukCount + $suratTembusanMasukCount + $suratTembusanDisposisiCount;

        $memorandumTotal = $memoDraftCount + $memoRevisiCount + $memoPersetujuanCount + $memoTtdCount
            + $memorandumMasukCount + $memorandumTembusanCount + $memorandumTembusanDisposisiCount + $memorandumDisposisiMasukCount;

        $suratKeluarTotal = $suratDraftCount + $suratRevisiCount + $suratPersetujuanCount + $suratFinalisasiCount;

        return self::$countsCache[$cacheKey] = [
            'memo_draft' => $memoDraftCount,
            'memo_revisi' => $memoRevisiCount,
            'memo_persetujuan' => $memoPersetujuanCount,
            'memo_ttd' => $memoTtdCount,
            'nd_draft' => $ndCounts['nd_draft'],
            'nd_revisi' => $ndCounts['nd_revisi'],
            'nd_persetujuan' => $ndCounts['nd_persetujuan'],
            'nd_ttd' => $ndCounts['nd_ttd'],
            'nd_masuk' => $ndCounts['nd_masuk'],
            'nd_tembusan' => $ndCounts['nd_tembusan'],
            'nd_disposisi_masuk' => $ndCounts['nd_disposisi_masuk'],
            'nota_dinas' => $ndCounts['nota_dinas'],
            'surat_draft' => $suratDraftCount,
            'surat_tugas_draft' => $suratTugasDraftCount,
            'surat_tugas_persetujuan' => $suratTugasPersetujuanCount,
            'surat_tugas_finalisasi' => $suratTugasFinalisasiCount,
            'surat_tugas_status' => $suratTugasStatusCount,
            'surat_revisi' => $suratRevisiCount,
            'surat_persetujuan' => $suratPersetujuanCount,
            'surat_persetujuan_menunggu_giliran' => $suratPersetujuanMenungguGiliranCount,
            'surat_finalisasi' => $suratFinalisasiCount,
            'surat_menunggu_ttd_asli' => $suratMenungguTtdAsliCount,
            'surat_masuk' => $suratMasukCount,
            'surat_disposisi_masuk' => $suratDisposisiMasukCount,
            'surat_tembusan_masuk' => $suratTembusanMasukCount,
            'surat_tembusan_disposisi' => $suratTembusanDisposisiCount,
            'memorandum_masuk' => $memorandumMasukCount,
            'memorandum_tembusan' => $memorandumTembusanCount,
            'memorandum_tembusan_disposisi' => $memorandumTembusanDisposisiCount,
            'memorandum_disposisi_masuk' => $memorandumDisposisiMasukCount,
            'memorandum' => $memorandumTotal,
            'surat_keluar' => $suratKeluarTotal,
            'total' => $total,
        ];
    }

    /**
     * Hitung notifikasi khusus modul Nota Dinas (ND) berbasis JabatanAssignment.
     *
     * @return array{nd_draft:int, nd_revisi:int, nd_persetujuan:int, nd_ttd:int, nd_masuk:int, nd_tembusan:int, nd_disposisi_masuk:int, nota_dinas:int}
     */
    private function computeNotaDinasCounts(Karyawan $user): array
    {
        $zero = [
            'nd_draft' => 0,
            'nd_revisi' => 0,
            'nd_persetujuan' => 0,
            'nd_ttd' => 0,
            'nd_masuk' => 0,
            'nd_tembusan' => 0,
            'nd_disposisi_masuk' => 0,
            'nota_dinas' => 0,
        ];

        $assignmentIds = \App\Models\NotaDinas\NotaDinas::allowedAssignmentIdsForUser($user);
        if (! $this->hasTable('tb_dokumen_naskah') || (empty($assignmentIds) && ! $user->isSuperAdmin())) {
            return $zero;
        }

        $ndDraft = \App\Models\DokumenNaskah\DokumenNaskah::query()
            ->where('status', \App\Models\DokumenNaskah\DokumenNaskah::STATUS_DRAFT)
            ->when(! $user->isSuperAdmin(), static fn ($q) => $q->whereIn('pembuat_assignment_id', $assignmentIds))
            ->count();

        $ndRevisi = \App\Models\DokumenNaskah\DokumenNaskah::query()
            ->where('status', \App\Models\DokumenNaskah\DokumenNaskah::STATUS_REVISI)
            ->when(! $user->isSuperAdmin(), static fn ($q) => $q->whereIn('pembuat_assignment_id', $assignmentIds))
            ->count();

        $ndPersetujuan = 0;
        $ndTtd = 0;
        if ($this->hasTable('tb_dokumen_naskah_approval')) {
            $ndPersetujuan = \App\Models\DokumenNaskah\DokumenNaskahApproval::query()
                ->where('role', \App\Models\DokumenNaskah\DokumenNaskahApproval::ROLE_PEMERIKSA)
                ->where('status', \App\Models\DokumenNaskah\DokumenNaskahApproval::STATUS_PENDING)
                ->when(! $user->isSuperAdmin(), static fn ($q) => $q->whereIn('assignment_id', $assignmentIds))
                ->whereHas('dokumen', static fn ($q) => $q->where('status', \App\Models\DokumenNaskah\DokumenNaskah::STATUS_MENUNGGU_PERSETUJUAN))
                ->distinct('dokumen_id')
                ->count('dokumen_id');

            $ndTtd = \App\Models\DokumenNaskah\DokumenNaskahApproval::query()
                ->where('role', \App\Models\DokumenNaskah\DokumenNaskahApproval::ROLE_PENANDATANGAN)
                ->where('status', \App\Models\DokumenNaskah\DokumenNaskahApproval::STATUS_PENDING)
                ->when(! $user->isSuperAdmin(), static fn ($q) => $q->whereIn('assignment_id', $assignmentIds))
                ->whereHas('dokumen', static fn ($q) => $q->where('status', \App\Models\DokumenNaskah\DokumenNaskah::STATUS_MENUNGGU_TTD))
                ->distinct('dokumen_id')
                ->count('dokumen_id');
        }

        $ndMasuk = 0;
        $ndTembusan = 0;
        if ($this->hasTable('tb_dokumen_naskah_penerima') && ! empty($assignmentIds)) {
            $ndMasuk = \App\Models\DokumenNaskah\DokumenNaskah::query()
                ->where('status', \App\Models\DokumenNaskah\DokumenNaskah::STATUS_SELESAI)
                ->whereHas('penerima', static function ($q) use ($assignmentIds): void {
                    $q->where('tipe', \App\Models\DokumenNaskah\DokumenNaskahPenerima::TIPE_KEPADA)
                        ->whereIn('assignment_id', $assignmentIds)
                        ->whereNull('dilihat_at');
                })
                ->count();

            $ndTembusan = \App\Models\DokumenNaskah\DokumenNaskah::query()
                ->where('status', \App\Models\DokumenNaskah\DokumenNaskah::STATUS_SELESAI)
                ->whereHas('penerima', static function ($q) use ($assignmentIds): void {
                    $q->where('tipe', \App\Models\DokumenNaskah\DokumenNaskahPenerima::TIPE_TEMBUSAN)
                        ->whereIn('assignment_id', $assignmentIds)
                        ->whereNull('dilihat_at');
                })
                ->count();
        }

        $ndDisposisiMasuk = 0;
        if ($this->hasTable('tb_dokumen_naskah_disposisi_detail') && ! empty($assignmentIds)) {
            $ndDisposisiMasuk = \App\Models\DokumenNaskah\DokumenNaskahDisposisiDetail::query()
                ->whereIn('kepada_assignment_id', $assignmentIds)
                ->whereNull('dilihat_at')
                ->count();
        }

        $totalNd = $ndDraft + $ndRevisi + $ndPersetujuan + $ndTtd + $ndMasuk + $ndTembusan + $ndDisposisiMasuk;

        return [
            'nd_draft' => $ndDraft,
            'nd_revisi' => $ndRevisi,
            'nd_persetujuan' => $ndPersetujuan,
            'nd_ttd' => $ndTtd,
            'nd_masuk' => $ndMasuk,
            'nd_tembusan' => $ndTembusan,
            'nd_disposisi_masuk' => $ndDisposisiMasuk,
            'nota_dinas' => $totalNd,
        ];
    }
}
