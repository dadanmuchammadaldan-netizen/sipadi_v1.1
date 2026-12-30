<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Memo extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_MENUNGGU_PERSETUJUAN = 'menunggu_persetujuan';

    public const STATUS_REVISI = 'revisi';

    public const STATUS_MENUNGGU_TTD = 'menunggu_ttd';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_BATAL = 'batal';

    public const STATUS_FINAL_DIBATALKAN_SOURCE = self::STATUS_SELESAI;

    public const STATUS_FINAL_DIBATALKAN = 'dibatalkan';

    public const DOCUMENT_TYPE = 'memorandum';

    // Legacy aliases (old statuses used across existing code/data).
    public const STATUS_DIKIRIM = self::STATUS_MENUNGGU_PERSETUJUAN;

    public const STATUS_REVISI_TTD = self::STATUS_REVISI;

    public const STATUS_DIBATALKAN = self::STATUS_BATAL;

    protected $table = 'tb_memo';

    protected $primaryKey = 'id_memo';

    protected $fillable = [
        'nomor_memo',
        'nomor_urut',
        'tanggal_memo',
        'is_backdate',
        'created_at',
        'updated_at',
        'perihal',
        'lampiran',
        'isi_memo',
        'kodenaskah_id',
        'kodearsip_id',
        'sifat_memo',
        'status_memo',
        'alasan_batal',
        'dibatalkan_oleh',
        'dibatalkan_pada',
        'alasan_pembatalan',
        'pembuat_id',
        'pembuat_assignment_id',
        'pemeriksa_id',
        'pemeriksa_assignment_id',
        'penandatangan_id',
        'penandatangan_assignment_id',
        'kepada_custom',
    ];

    protected $casts = [
        'tanggal_memo' => 'date',
        'is_backdate' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'dibatalkan_pada' => 'datetime',
        'pembuat_assignment_id' => 'integer',
        'pemeriksa_assignment_id' => 'integer',
        'penandatangan_assignment_id' => 'integer',
    ];

    public static function normalizeMemoDate(mixed $value, mixed $fallback = null): string
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->toDateString();
        }

        if (filled($value)) {
            return Carbon::parse($value)->toDateString();
        }

        if ($fallback instanceof \DateTimeInterface) {
            return Carbon::instance($fallback)->toDateString();
        }

        if (filled($fallback)) {
            return Carbon::parse($fallback)->toDateString();
        }

        return now()->toDateString();
    }

    public static function timestampForMemoDate(mixed $tanggalMemo, mixed $reference = null): Carbon
    {
        $memoDate = Carbon::parse(self::normalizeMemoDate($tanggalMemo, $reference));
        $source = $reference instanceof \DateTimeInterface
            ? Carbon::instance($reference)
            : (filled($reference) ? Carbon::parse($reference) : now());

        return $memoDate->setTime(
            $source->hour,
            $source->minute,
            $source->second,
            $source->microsecond
        );
    }

    public function memoDateString(mixed $fallback = null): string
    {
        return self::normalizeMemoDate($this->tanggal_memo, $fallback);
    }

    public function memoTimestamp(mixed $reference = null): Carbon
    {
        return self::timestampForMemoDate(
            $this->tanggal_memo,
            $reference ?? now()
        );
    }

    public function persistAttributesWithoutTimestamps(array $attributes): void
    {
        if (! $this->exists) {
            throw new \LogicException('Cannot persist memo attributes before the model exists.');
        }

        self::query()
            ->whereKey($this->getKey())
            ->update($attributes);

        $this->forceFill($attributes);
        $this->syncOriginalAttributes(array_keys($attributes));
    }

    public function persistBackdatedAttributes(array $attributes, mixed $reference = null): void
    {
        $attributes['updated_at'] = $this->memoTimestamp($reference);

        $this->persistAttributesWithoutTimestamps($attributes);
    }

    public function kodeNaskah()
    {
        return $this->belongsTo(
            KodeNaskah::class,
            'kodenaskah_id',
            'id_kodenaskah'
        );
    }

    public function kodeArsip()
    {
        return $this->belongsTo(
            KodeArsip::class,
            'kodearsip_id',
            'id_kodearsip'
        );
    }

    public function pembuat()
    {
        return $this->belongsTo(
            Karyawan::class,
            'pembuat_id',
            'id_karyawan'
        );
    }

    public function penerima()
    {
        return $this->hasMany(
            MemoPenerima::class,
            'memo_id',
            'id_memo'
        );
    }

    public function tembusanMemo()
    {
        return $this->hasMany(
            TembusanMemo::class,
            'id_memo',
            'id_memo'
        );
    }

    public function pemeriksaKaryawan()
    {
        return $this->belongsTo(
            Karyawan::class,
            'pemeriksa_id',
            'id_karyawan'
        );
    }

    public function penandatanganKaryawan()
    {
        return $this->belongsTo(
            Karyawan::class,
            'penandatangan_id',
            'id_karyawan'
        );
    }

    public function pembuatAssignment()
    {
        return $this->belongsTo(
            JabatanAssignment::class,
            'pembuat_assignment_id',
            'id'
        );
    }

    public function pemeriksaAssignment()
    {
        return $this->belongsTo(
            JabatanAssignment::class,
            'pemeriksa_assignment_id',
            'id'
        );
    }

    public function penandatanganAssignment()
    {
        return $this->belongsTo(
            JabatanAssignment::class,
            'penandatangan_assignment_id',
            'id'
        );
    }

    public function pembatalFinal()
    {
        return $this->belongsTo(
            Karyawan::class,
            'dibatalkan_oleh',
            'id_karyawan'
        );
    }

    public function approval()
    {
        return $this->hasMany(
            MemoApproval::class,
            'memo_id',
            'id_memo'
        );
    }

    public function pemeriksaApprovals()
    {
        return $this->hasMany(
            MemoApproval::class,
            'memo_id',
            'id_memo'
        )
            ->where('role', MemoApproval::ROLE_PEMERIKSA)
            ->orderBy('urutan');
    }

    /**
     * Pemeriksa utama (urutan 1) ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â kompatibilitas tampilan & pemeriksa_id.
     */
    public function pemeriksa()
    {
        return $this->hasOne(
            MemoApproval::class,
            'memo_id',
            'id_memo'
        )
            ->where('role', MemoApproval::ROLE_PEMERIKSA)
            ->orderBy('urutan');
    }

    public function penandatangan()
    {
        return $this->hasOne(
            MemoApproval::class,
            'memo_id',
            'id_memo'
        )->where('role', 'penandatangan');
    }

    public function lampiran()
    {
        return $this->hasMany(
            MemoLampiran::class,
            'memo_id',
            'id_memo'
        );
    }

    public function disposisiMemo()
    {
        return $this->hasOne(
            DisposisiMemo::class,
            'memo_id',
            'id_memo'
        );
    }

    public function disposisiDetail()
    {
        return $this->hasManyThrough(
            DisposisiDetail::class,
            DisposisiMemo::class,
            'memo_id',
            'disposisi_memo_id',
            'id_memo',
            'id_disposisi_memo'
        );
    }

    public function tembusanDisposisiMemo()
    {
        return $this->hasManyThrough(
            TembusanDisposisiMemo::class,
            DisposisiMemo::class,
            'memo_id',
            'disposisi_memo_id',
            'id_memo',
            'id_disposisi_memo'
        );
    }

    public function catatan()
    {
        return $this->hasMany(MemoCatatan::class, 'memo_id', 'id_memo')
            ->orderByDesc('created_at');
    }

    public function fileMemo()
    {
        return $this->hasMany(FileMemo::class, 'memo_id', 'id_memo');
    }

    /**
     * Canonical assignment-first foundation; legacy workflow relations remain
     * available while Memorandum consumers migrate in later stages.
     */
    public function documentActors()
    {
        return $this->hasMany(DocumentActor::class, 'document_id', 'id_memo')
            ->where('document_type', self::DOCUMENT_TYPE)
            ->orderBy('actor_sequence');
    }

    public function documentRecipients()
    {
        return $this->hasMany(DocumentRecipient::class, 'document_id', 'id_memo')
            ->where('document_type', self::DOCUMENT_TYPE)
            ->orderBy('sequence');
    }

    public function documentActorForApproval(?MemoApproval $approval): ?DocumentActor
    {
        if ($approval === null) {
            return null;
        }

        $actors = $this->relationLoaded('documentActors')
            ? $this->documentActors
            : $this->documentActors()->get();

        $actorRole = $approval->role === MemoApproval::ROLE_PENANDATANGAN
            ? DocumentActor::ROLE_SIGNER
            : DocumentActor::ROLE_REVIEWER;

        $actorSequence = $approval->role === MemoApproval::ROLE_PENANDATANGAN
            ? 1
            : (int) ($approval->urutan ?: 1);

        return $actors->first(function (DocumentActor $actor) use ($actorSequence, $actorRole): bool {
            return (string) $actor->actor_role === $actorRole
                && (int) $actor->actor_sequence === $actorSequence;
        });
    }

    public function approvalActorLabel(?MemoApproval $approval): string
    {
        if (! $approval) {
            return '-';
        }

        $actor = $this->documentActorForApproval($approval);
        $snapshot = is_array($actor?->assignment_snapshot) ? $actor->assignment_snapshot : [];
        $assignmentLabel = trim((string) ($snapshot['display_label'] ?? $actor?->display_label ?? ''));
        $personName = trim((string) ($snapshot['karyawan_nama_snapshot'] ?? $approval->karyawan?->nama_karyawan ?? ''));

        if ($assignmentLabel !== '' && $personName !== '') {
            return $assignmentLabel.' - '.$personName;
        }

        $legacyName = trim((string) ($approval->karyawan?->nama_karyawan ?? ''));
        $legacyJabatan = trim((string) ($approval->karyawan?->jabatan?->nama_jabatan ?? ''));

        return trim($legacyJabatan.($legacyName !== '' ? ' - '.$legacyName : '')) ?: '-';
    }

    public function canBeViewedBy(Karyawan $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $userId = (int) $user->id_karyawan;
        $allowedUserIds = [$userId];
        if (method_exists($user, 'isSekretaris') && $user->isSekretaris()) {
            if (method_exists($user, 'getAtasanKaryawanIdsForSekretaris')) {
                $allowedUserIds = array_values(array_unique(array_merge($allowedUserIds, $user->getAtasanKaryawanIdsForSekretaris())));
            }
        }

        if (in_array((int) $this->pembuat_id, $allowedUserIds, true)) {
            return true;
        }

        foreach ($allowedUserIds as $actorId) {
            if ($this->isApprovalActor($actorId)) {
                return true;
            }
        }

        $isFinishedOrCancelled = in_array((string) $this->status_memo, [self::STATUS_SELESAI, self::STATUS_FINAL_DIBATALKAN], true);

        if ($isFinishedOrCancelled) {
            return $this->canBeViewedAsMasukBy($user)
                || $this->canBeViewedAsTembusanBy($user)
                || $this->canBeViewedAsTembusanDisposisiBy($user);
        }

        return false;
    }

    public function canBePrintedBy(Karyawan $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->canBeViewedBy($user)
            || $this->canBeViewedAsMasukBy($user)
            || $this->canBeViewedAsKeluarBy($user)
            || $this->canBeViewedAsTembusanBy($user)
            || $this->canBeViewedAsTembusanDisposisiBy($user);
    }

    public function canBeViewedAsTembusanBy(Karyawan $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! in_array((string) $this->status_memo, [self::STATUS_SELESAI, self::STATUS_FINAL_DIBATALKAN], true)) {
            return false;
        }

        $userId = (int) $user->id_karyawan;
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $userAssignmentId = (int) ($activeAssignment?->id ?? $user->current_assignment_id ?? 0);
        $hasActiveAssignment = $userAssignmentId > 0;

        $allowedIds = [$userId];
        if ($scope->isSekretaris()) {
            $allowedIds = array_values(array_unique(array_merge($allowedIds, $scope->getAllowedSuperiorKaryawanIds())));
        }

        if ($hasActiveAssignment) {
            $allowedAssignmentIds = [$userAssignmentId];
        } else {
            $allowedAssignmentIds = JabatanAssignment::query()
                ->whereIn('karyawan_id', $allowedIds)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        if ($scope->isSekretaris()) {
            $allowedAssignmentIds = array_merge(
                $allowedAssignmentIds,
                $scope->getAllowedSuperiorAssignmentIds()
            );
        }
        $allowedAssignmentIds = array_values(array_unique(array_filter($allowedAssignmentIds)));

        if ($this->relationLoaded('tembusanMemo')) {
            return $this->tembusanMemo->contains(function ($tembusan) use ($allowedIds, $allowedAssignmentIds, $hasActiveAssignment): bool {
                $assignmentId = (int) ($tembusan->assignment_id ?? 0);
                if ($assignmentId > 0) {
                    return in_array($assignmentId, $allowedAssignmentIds, true)
                        && (empty($tembusan->id_karyawan) || in_array((int) $tembusan->id_karyawan, $allowedIds, true));
                }

                if ($hasActiveAssignment) {
                    return empty($tembusan->assignment_id) && in_array((int) $tembusan->id_karyawan, $allowedIds, true);
                }

                return in_array((int) $tembusan->id_karyawan, $allowedIds, true);
            });
        }

        return $this->tembusanMemo()
            ->where(function ($query) use ($allowedIds, $allowedAssignmentIds, $hasActiveAssignment): void {
                if (! empty($allowedAssignmentIds)) {
                    $query->where(function ($assignQ) use ($allowedAssignmentIds, $allowedIds): void {
                        $assignQ->whereIn('assignment_id', $allowedAssignmentIds)
                            ->where(function ($kQ) use ($allowedIds): void {
                                $kQ->whereIn('id_karyawan', $allowedIds)
                                    ->orWhereNull('id_karyawan');
                            });
                    });
                    if ($hasActiveAssignment) {
                        $query->orWhere(function ($fallback) use ($allowedIds): void {
                            $fallback->whereNull('assignment_id')
                                ->whereIn('id_karyawan', $allowedIds);
                        });
                    } else {
                        $query->orWhereIn('id_karyawan', $allowedIds);
                    }
                } else {
                    $query->whereIn('id_karyawan', $allowedIds);
                }
            })
            ->exists();
    }

    public function canBeViewedAsTembusanDisposisiBy(Karyawan $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! in_array((string) $this->status_memo, [self::STATUS_SELESAI, self::STATUS_FINAL_DIBATALKAN], true)) {
            return false;
        }

        $userId = (int) $user->id_karyawan;
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $userAssignmentId = (int) ($activeAssignment?->id ?? $user->current_assignment_id ?? 0);
        $hasActiveAssignment = $userAssignmentId > 0;

        $allowedIds = [$userId];
        if ($scope->isSekretaris()) {
            $allowedIds = array_values(array_unique(array_merge($allowedIds, $scope->getAllowedSuperiorKaryawanIds())));
        }

        if ($hasActiveAssignment) {
            $allowedAssignmentIds = [$userAssignmentId];
        } else {
            $allowedAssignmentIds = JabatanAssignment::query()
                ->whereIn('karyawan_id', $allowedIds)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        if ($scope->isSekretaris()) {
            $allowedAssignmentIds = array_merge(
                $allowedAssignmentIds,
                $scope->getAllowedSuperiorAssignmentIds()
            );
        }
        $allowedAssignmentIds = array_values(array_unique(array_filter($allowedAssignmentIds)));

        $hasAssignmentCol = \Illuminate\Support\Facades\Schema::hasColumn('tb_tembusan_disposisi_memo', 'assignment_id');

        if ($this->relationLoaded('tembusanDisposisiMemo')) {
            return $this->tembusanDisposisiMemo->contains(function ($tembusan) use ($allowedIds, $allowedAssignmentIds, $hasActiveAssignment): bool {
                $assignmentId = (int) ($tembusan->assignment_id ?? 0);
                if ($assignmentId > 0) {
                    return in_array($assignmentId, $allowedAssignmentIds, true);
                }

                if ($hasActiveAssignment) {
                    return empty($tembusan->assignment_id) && in_array((int) ($tembusan->id_karyawan ?? $tembusan->karyawan_id ?? 0), $allowedIds, true);
                }

                return in_array((int) ($tembusan->id_karyawan ?? $tembusan->karyawan_id ?? 0), $allowedIds, true);
            });
        }

        // Source of truth akses Tembusan Disposisi Memorandum adalah tb_tembusan_disposisi_memo.
        return $this->tembusanDisposisiMemo()
            ->where(function ($query) use ($allowedIds, $allowedAssignmentIds, $hasAssignmentCol, $hasActiveAssignment): void {
                if ($hasAssignmentCol && ! empty($allowedAssignmentIds)) {
                    $query->whereIn('assignment_id', $allowedAssignmentIds);
                    if ($hasActiveAssignment) {
                        $query->orWhere(function ($fallback) use ($allowedIds): void {
                            $fallback->whereNull('assignment_id')
                                ->whereIn('id_karyawan', $allowedIds);
                        });
                    } else {
                        $query->orWhereIn('id_karyawan', $allowedIds);
                    }
                } else {
                    $query->whereIn('id_karyawan', $allowedIds);
                }
            })
            ->exists();
    }

    public function canBeViewedAsMasukBy(Karyawan $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $userId = (int) $user->id_karyawan;
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $userAssignmentId = (int) ($activeAssignment?->id ?? $user->current_assignment_id ?? 0);

        $hasActiveAssignment = $userAssignmentId > 0;
        if ($hasActiveAssignment) {
            $userAssignmentIds = [$userAssignmentId];
        } else {
            $userAssignmentIds = JabatanAssignment::query()
                ->where('karyawan_id', $userId)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }
        $userAssignmentIds = array_values(array_unique(array_filter($userAssignmentIds)));

        $superiorAssignmentIds = $scope->isSekretaris()
            ? $scope->getAllowedSuperiorAssignmentIds()
            : [];

        if (! in_array((string) $this->status_memo, [self::STATUS_SELESAI, self::STATUS_FINAL_DIBATALKAN], true)) {
            return false;
        }

        if ($this->relationLoaded('penerima')) {
            $canInLoaded = $this->penerima->contains(function ($penerima) use ($userId, $userAssignmentIds, $superiorAssignmentIds, $scope, $hasActiveAssignment): bool {
                if ((string) $penerima->tipe !== 'kepada') {
                    return false;
                }

                $penerimaAssignmentId = (int) ($penerima->assignment_id ?? 0);
                $penerimaKaryawanId = (int) ($penerima->karyawan_id ?? 0);

                if ($penerimaAssignmentId > 0) {
                    $isDirect = in_array($penerimaAssignmentId, $userAssignmentIds, true);
                } elseif ($hasActiveAssignment) {
                    $isDirect = empty($penerima->assignment_id) && ($penerimaKaryawanId === $userId);
                } else {
                    $isDirect = ($penerimaKaryawanId === $userId);
                }

                if ($isDirect) {
                    return true;
                }

                if ($scope->isSekretaris()) {
                    if ($penerimaAssignmentId > 0) {
                        return in_array($penerimaAssignmentId, $superiorAssignmentIds, true);
                    }

                    return in_array($penerimaKaryawanId, $scope->getAllowedSuperiorKaryawanIds(), true);
                }

                return false;
            });

            if ($canInLoaded) {
                return true;
            }
        }

        $hasAssignmentColumn = \Illuminate\Support\Facades\Schema::hasColumn('tb_memo_penerima', 'assignment_id');
        $isDirectRecipient = $this->penerima()
            ->where('tipe', 'kepada')
            ->where(function ($q) use ($userId, $userAssignmentIds, $hasAssignmentColumn, $hasActiveAssignment): void {
                if ($hasAssignmentColumn && ! empty($userAssignmentIds)) {
                    $q->whereIn('assignment_id', $userAssignmentIds);
                    if ($hasActiveAssignment) {
                        $q->orWhere(function ($fallbackQ) use ($userId): void {
                            $fallbackQ->whereNull('assignment_id')
                                ->where('karyawan_id', $userId);
                        });
                    } else {
                        $q->orWhere('karyawan_id', $userId);
                    }
                } else {
                    $q->where('karyawan_id', $userId);
                }
            })
            ->exists();

        if ($isDirectRecipient) {
            return true;
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('tb_document_recipients')) {
            $allCheckAssignmentIds = array_values(array_unique(array_merge($userAssignmentIds, $superiorAssignmentIds)));
            if (! empty($allCheckAssignmentIds)) {
                $hasDocRecipient = $this->documentRecipients()
                    ->where('recipient_group', 'kepada')
                    ->whereIn('assignment_id', $allCheckAssignmentIds)
                    ->exists();

                if ($hasDocRecipient) {
                    return true;
                }
            }
        }

        if (! $scope->isSekretaris()) {
            return false;
        }

        $atasanKaryawanIds = $scope->getAllowedSuperiorKaryawanIds();

        return $this->penerima()
            ->where('tipe', 'kepada')
            ->where(function ($q) use ($superiorAssignmentIds, $atasanKaryawanIds, $hasAssignmentColumn): void {
                if ($hasAssignmentColumn && ! empty($superiorAssignmentIds)) {
                    $q->whereIn('assignment_id', $superiorAssignmentIds);
                }
                if (! empty($atasanKaryawanIds)) {
                    $q->orWhereIn('karyawan_id', $atasanKaryawanIds);
                }
            })
            ->exists();
    }

    public function canBeViewedAsKeluarBy(Karyawan $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $userId = (int) $user->id_karyawan;
        $allowedUserIds = [$userId];
        if (method_exists($user, 'isSekretaris') && $user->isSekretaris()) {
            if (method_exists($user, 'getAtasanKaryawanIdsForSekretaris')) {
                $allowedUserIds = array_values(array_unique(array_merge($allowedUserIds, $user->getAtasanKaryawanIdsForSekretaris())));
            }
        }

        if (in_array((int) $this->pembuat_id, $allowedUserIds, true)) {
            return true;
        }

        foreach ($allowedUserIds as $actorId) {
            if ($this->isApprovalActor($actorId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int>
     */
    private function allowedTembusanRecipientIdsForSecretary(Karyawan $user): array
    {
        $allowedIds = [(int) $user->id_karyawan];

        if ($user->isCurrentAssignmentSekretaris()) {
            $allowedIds = array_merge($allowedIds, $user->getAtasanIdsForSekretaris());
        }

        return array_values(array_unique(array_map('intval', $allowedIds)));
    }

    private function isApprovalActor(int $userId): bool
    {
        if ((int) ($this->pemeriksa_id ?? 0) === $userId) {
            return true;
        }

        if ((int) ($this->penandatangan_id ?? 0) === $userId) {
            return true;
        }

        if ($this->relationLoaded('approval')) {
            return $this->approval->contains(function ($approval) use ($userId) {
                return in_array((string) $approval->role, [
                    MemoApproval::ROLE_PEMERIKSA,
                    MemoApproval::ROLE_PENANDATANGAN,
                ], true) && (int) $approval->karyawan_id === $userId;
            });
        }

        return $this->approval()
            ->whereIn('role', [
                MemoApproval::ROLE_PEMERIKSA,
                MemoApproval::ROLE_PENANDATANGAN,
            ])
            ->where('karyawan_id', $userId)
            ->exists();
    }

    /**
     * ==================================================
     * SCOPE VISIBILITY (HIRARKI + KETERLIBATAN)
     * ==================================================
     *
     * Tampilkan memo jika user:
     * 1. Pembuat (konseptor)
     * 2. Pemeriksa (diminta review)
     * 3. Penandatangan (diminta TTD)
     * 4. Bawahan hirarki (memo dari unit di bawahnya)
     *
     * CATATAN: Penerima/tembusan TIDAK termasuk di sini
     * karena sudah punya menu sendiri (Memo Masuk / Tembusan)
     */
    public function scopeVisibleTo($q, Karyawan $user)
    {
        if ($user->isSuperAdmin()) {
            return $q;
        }

        $userId = $user->id_karyawan;
        $allowedUserIds = [$userId];
        if (method_exists($user, 'isSekretaris') && $user->isSekretaris()) {
            if (method_exists($user, 'getAtasanKaryawanIdsForSekretaris')) {
                $allowedUserIds = array_values(array_unique(array_merge($allowedUserIds, $user->getAtasanKaryawanIdsForSekretaris())));
            }
        }
        $bawahanIds = $user->descendantKaryawanIds();

        $approvalMemoIds = MemoApproval::whereIn('karyawan_id', $allowedUserIds)
            ->pluck('memo_id')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->all();

        return $q->where(function ($w) use ($allowedUserIds, $bawahanIds, $approvalMemoIds) {
            $w->whereIn('pembuat_id', $allowedUserIds);

            $w->orWhereIn('pemeriksa_id', $allowedUserIds);

            $w->orWhereIn('penandatangan_id', $allowedUserIds);

            if (! empty($approvalMemoIds)) {
                $w->orWhereIn('id_memo', $approvalMemoIds);
            }

            if (! empty($bawahanIds)) {
                $w->orWhereIn('pembuat_id', $bawahanIds);
            }
        });
    }

    public function scopeVisibleToStatus($q, Karyawan $user)
    {
        if ($user->isSuperAdmin()) {
            return $q;
        }

        $userId = (int) $user->id_karyawan;
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $scope = \App\Services\Surat\SecretaryAccessScope::forAssignment($activeAssignment);
        $allowedAtasanIds = $scope->isSekretaris() ? $scope->getAllowedSuperiorKaryawanIds() : [];
        $allowedAtasanAssignmentIds = $scope->isSekretaris() ? $scope->getAllowedSuperiorAssignmentIds() : [];

        $userAssignmentIds = JabatanAssignment::query()
            ->where('karyawan_id', $userId)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        if (filled($user->current_assignment_id)) {
            $userAssignmentIds[] = (int) $user->current_assignment_id;
        }
        $allAllowedAssignmentIds = array_values(array_unique(array_filter(array_merge($userAssignmentIds, $allowedAtasanAssignmentIds))));

        $approvalMemoIds = MemoApproval::where('karyawan_id', $userId)
            ->pluck('memo_id')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->all();

        static $hasDocActors = null;
        if ($hasDocActors === null) {
            $hasDocActors = \Illuminate\Support\Facades\Schema::hasTable('tb_document_actors');
        }

        return $q->where(function ($w) use ($userId, $approvalMemoIds, $allowedAtasanIds, $allAllowedAssignmentIds, $hasDocActors) {
            $w->where('pembuat_id', $userId)
                ->orWhere('pemeriksa_id', $userId)
                ->orWhere('penandatangan_id', $userId);

            if (! empty($allowedAtasanIds)) {
                $w->orWhereIn('pembuat_id', $allowedAtasanIds)
                    ->orWhereIn('pemeriksa_id', $allowedAtasanIds)
                    ->orWhereIn('penandatangan_id', $allowedAtasanIds);
            }

            if ($hasDocActors && ! empty($allAllowedAssignmentIds)) {
                $w->orWhereHas('documentActors', function ($actorQuery) use ($allAllowedAssignmentIds): void {
                    $actorQuery->whereIn('assignment_id', $allAllowedAssignmentIds);
                });
            }

            if (! empty($approvalMemoIds)) {
                $w->orWhereIn('id_memo', $approvalMemoIds);
            }
        });
    }

    public function scopeExcludeNotaDinas($query)
    {
        $ndId = \App\Models\NotaDinas\NotaDinas::resolveKodeNaskahId();
        if ($ndId !== null) {
            $column = $this->getTable().'.kodenaskah_id';
            $query->where(function ($q) use ($column, $ndId): void {
                $q->whereNull($column)->orWhere($column, '!=', $ndId);
            });
        }

        return $query;
    }

    public function isNotaDinas(): bool
    {
        $ndId = \App\Models\NotaDinas\NotaDinas::resolveKodeNaskahId();

        return $ndId !== null && (int) $this->kodenaskah_id === $ndId;
    }

    public function getPerihalAttribute(?string $value): string
    {
        return \App\Services\MemoHtmlSanitizer::cleanPlainText($value);
    }
}
