<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemoApproval extends Model
{
    /**
     * MODEL: MemoApproval
     * - Menyimpan jejak pemeriksaan & persetujuan
     * - Status di sini ≠ status_memo
     */
    public const ROLE_PEMERIKSA = 'pemeriksa';

    public const ROLE_PENANDATANGAN = 'penandatangan';

    public const STATUS_PENDING = 'pending';

    public const STATUS_MENUNGGU_GILIRAN = 'menunggu_giliran';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $table = 'tb_memo_approval';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'memo_id',
        'karyawan_id',
        'assignment_id',
        'role',
        'status',
        'tanggal',
        'catatan',
        'urutan',
    ];

    protected $casts = [
        'assignment_id' => 'integer',
        'tanggal' => 'datetime',
    ];

    /**
     * @return list<string>
     */
    public static function pemeriksaStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_MENUNGGU_GILIRAN,
            self::STATUS_DISETUJUI,
            self::STATUS_DITOLAK,
            self::STATUS_DIBATALKAN,
        ];
    }

    public function isPemeriksaRole(): bool
    {
        return $this->role === self::ROLE_PEMERIKSA;
    }

    public function isPenandatanganRole(): bool
    {
        return $this->role === self::ROLE_PENANDATANGAN;
    }

    public function memo()
    {
        return $this->belongsTo(Memo::class, 'memo_id', 'id_memo');
    }

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'id_karyawan');
    }

    public function assignment()
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }

    /**
     * Resolve the canonical assignment actor for this legacy approval row.
     * Memo approvals still keep karyawan_id for workflow compatibility.
     */
    public function documentActor(): ?DocumentActor
    {
        $memo = $this->relationLoaded('memo')
            ? $this->getRelation('memo')
            : $this->memo()->with('documentActors')->first();

        if (! $memo instanceof Memo) {
            return null;
        }

        $actors = $memo->relationLoaded('documentActors')
            ? $memo->documentActors
            : $memo->documentActors()->get();

        $actorRole = $this->role === self::ROLE_PENANDATANGAN
            ? DocumentActor::ROLE_SIGNER
            : DocumentActor::ROLE_REVIEWER;

        $actorSequence = $this->role === self::ROLE_PENANDATANGAN
            ? 1
            : (int) ($this->urutan ?: 1);

        return $actors->first(function (DocumentActor $actor) use ($actorRole, $actorSequence): bool {
            return (string) $actor->actor_role === $actorRole
                && (int) $actor->actor_sequence === $actorSequence;
        });
    }

    public function assignmentDisplayLabel(): string
    {
        $actor = $this->documentActor();
        $snapshot = is_array($actor?->assignment_snapshot) ? $actor->assignment_snapshot : [];
        $label = trim((string) ($snapshot['display_label'] ?? $actor?->display_label ?? ''));

        if ($label !== '') {
            return $label;
        }

        return trim((string) ($this->karyawan?->jabatan?->nama_jabatan ?? '')) ?: '-';
    }

    public function assignmentPersonName(): string
    {
        $actor = $this->documentActor();
        $snapshot = is_array($actor?->assignment_snapshot) ? $actor->assignment_snapshot : [];
        $name = trim((string) ($snapshot['karyawan_nama_snapshot'] ?? ''));

        if ($name !== '') {
            return $name;
        }

        return trim((string) ($this->karyawan?->nama_karyawan ?? '')) ?: '-';
    }
}
