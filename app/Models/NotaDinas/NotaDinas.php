<?php

namespace App\Models\NotaDinas;

use App\Models\DocumentActor;
use App\Models\DocumentRecipient;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\KodeNaskah;
use App\Models\Memo;
use App\Models\MemoApproval;
use App\Services\Surat\SecretaryAccessScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class NotaDinas extends Memo
{
    public const KODE_NASKAH = 'ND';

    public const DOCUMENT_TYPE = 'nota_dinas';

    /** @var int|null */
    private static ?int $cachedKodeNaskahId = null;

    protected $table = 'tb_memo';

    protected $primaryKey = 'id_memo';

    protected static function booted(): void
    {
        static::addGlobalScope('nota_dinas_only', static function (Builder $builder): void {
            $kodeNaskahId = self::resolveKodeNaskahId();

            if ($kodeNaskahId !== null) {
                $builder->where($builder->qualifyColumn('kodenaskah_id'), $kodeNaskahId);
            } else {
                // Jika master kode ND belum ada di DB, pastikan query tidak pernah membocorkan data MM.
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(static function (self $model): void {
            $kodeNaskahId = self::resolveKodeNaskahId();
            if ($kodeNaskahId !== null) {
                $model->kodenaskah_id = $kodeNaskahId;
            }
        });
    }

    public static function resolveKodeNaskahId(): ?int
    {
        if (self::$cachedKodeNaskahId !== null) {
            return self::$cachedKodeNaskahId;
        }

        try {
            $id = KodeNaskah::query()
                ->where('kode_naskah', self::KODE_NASKAH)
                ->value('id_kodenaskah');

            return self::$cachedKodeNaskahId = $id ? (int) $id : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function flushKodeNaskahCache(): void
    {
        self::$cachedKodeNaskahId = null;
    }

    public function getMorphClass(): string
    {
        return Memo::class;
    }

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

    /**
     * Kumpulan assignment_id yang sah diakses oleh user saat ini
     * (assignment aktif milik user + assignment atasan apabila bertindak sebagai sekretaris).
     *
     * @return list<int>
     */
    public static function allowedAssignmentIdsForUser(Karyawan $user): array
    {
        $activeAssignment = $user->resolveActiveJabatanAssignment();
        $activeId = (int) ($activeAssignment?->id ?? $user->current_assignment_id ?? 0);

        $ids = $activeId > 0 ? [$activeId] : [];
        $scope = SecretaryAccessScope::forAssignment($activeAssignment);

        if ($scope->isSekretaris()) {
            $ids = array_merge($ids, $scope->getAllowedSuperiorAssignmentIds());
        }

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    /**
     * Hak lihat Nota Dinas 100% berbasis JabatanAssignment (tanpa fallback id_karyawan).
     */
    public function canBeViewedBy(Karyawan $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $allowedAssignmentIds = self::allowedAssignmentIdsForUser($user);
        if ($allowedAssignmentIds === []) {
            return false;
        }

        if ($this->isAssignmentActor($allowedAssignmentIds)) {
            return true;
        }

        if (in_array((string) $this->status_memo, [self::STATUS_SELESAI, self::STATUS_FINAL_DIBATALKAN], true)) {
            return $this->canBeViewedAsMasukBy($user)
                || $this->canBeViewedAsTembusanBy($user)
                || $this->canBeViewedAsTembusanDisposisiBy($user);
        }

        return false;
    }

    public function canBeViewedAsMasukBy(Karyawan $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! in_array((string) $this->status_memo, [self::STATUS_SELESAI, self::STATUS_FINAL_DIBATALKAN], true)) {
            return false;
        }

        $allowedAssignmentIds = self::allowedAssignmentIdsForUser($user);
        if ($allowedAssignmentIds === []) {
            return false;
        }

        if ($this->penerima()->where('tipe', 'kepada')->whereIn('assignment_id', $allowedAssignmentIds)->exists()) {
            return true;
        }

        if (Schema::hasTable('tb_document_recipients')) {
            return $this->documentRecipients()
                ->where('recipient_group', DocumentRecipient::GROUP_KEPADA)
                ->whereIn('assignment_id', $allowedAssignmentIds)
                ->exists();
        }

        return false;
    }

    public function canBeViewedAsTembusanBy(Karyawan $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! in_array((string) $this->status_memo, [self::STATUS_SELESAI, self::STATUS_FINAL_DIBATALKAN], true)) {
            return false;
        }

        $allowedAssignmentIds = self::allowedAssignmentIdsForUser($user);
        if ($allowedAssignmentIds === []) {
            return false;
        }

        if ($this->tembusanMemo()->whereIn('assignment_id', $allowedAssignmentIds)->exists()) {
            return true;
        }

        if (Schema::hasTable('tb_document_recipients')) {
            return $this->documentRecipients()
                ->where('recipient_group', DocumentRecipient::GROUP_TEMBUSAN)
                ->whereIn('assignment_id', $allowedAssignmentIds)
                ->exists();
        }

        return false;
    }

    public function canBeViewedAsTembusanDisposisiBy(Karyawan $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! in_array((string) $this->status_memo, [self::STATUS_SELESAI, self::STATUS_FINAL_DIBATALKAN], true)) {
            return false;
        }

        $allowedAssignmentIds = self::allowedAssignmentIdsForUser($user);
        if ($allowedAssignmentIds === []) {
            return false;
        }

        return $this->tembusanDisposisiMemo()
            ->whereIn('tb_tembusan_disposisi_memo.assignment_id', $allowedAssignmentIds)
            ->exists();
    }

    public function canBeViewedAsKeluarBy(Karyawan $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $allowedAssignmentIds = self::allowedAssignmentIdsForUser($user);

        return $allowedAssignmentIds !== [] && $this->isAssignmentActor($allowedAssignmentIds);
    }

    public function scopeVisibleToStatus($q, Karyawan $user)
    {
        if ($user->isSuperAdmin()) {
            return $q;
        }

        $allowedAssignmentIds = self::allowedAssignmentIdsForUser($user);
        if ($allowedAssignmentIds === []) {
            return $q->whereRaw('1 = 0');
        }

        return $q->where(function ($w) use ($allowedAssignmentIds): void {
            $w->whereIn('pembuat_assignment_id', $allowedAssignmentIds)
                ->orWhereIn('pemeriksa_assignment_id', $allowedAssignmentIds)
                ->orWhereIn('penandatangan_assignment_id', $allowedAssignmentIds)
                ->orWhereHas('approval', function ($appQ) use ($allowedAssignmentIds): void {
                    $appQ->whereIn('assignment_id', $allowedAssignmentIds);
                });

            if (Schema::hasTable('tb_document_actors')) {
                $w->orWhereHas('documentActors', function ($actorQ) use ($allowedAssignmentIds): void {
                    $actorQ->whereIn('assignment_id', $allowedAssignmentIds);
                });
            }
        });
    }

    /**
     * @param  list<int>  $allowedAssignmentIds
     */
    private function isAssignmentActor(array $allowedAssignmentIds): bool
    {
        if (in_array((int) ($this->pembuat_assignment_id ?? 0), $allowedAssignmentIds, true)
            || in_array((int) ($this->pemeriksa_assignment_id ?? 0), $allowedAssignmentIds, true)
            || in_array((int) ($this->penandatangan_assignment_id ?? 0), $allowedAssignmentIds, true)) {
            return true;
        }

        if ($this->approval()->whereIn('assignment_id', $allowedAssignmentIds)->exists()) {
            return true;
        }

        if (Schema::hasTable('tb_document_actors')) {
            return $this->documentActors()->whereIn('assignment_id', $allowedAssignmentIds)->exists();
        }

        return false;
    }
}
