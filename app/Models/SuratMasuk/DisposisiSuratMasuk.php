<?php

namespace App\Models\SuratMasuk;

use App\Models\DisposisiSuratMasukDetail;
use App\Models\DisposisiSuratMasukLampiran;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\Status;
use App\Models\SuratMasuk;
use App\Models\TembusanDisposisiSuratMasuk;
use App\Models\UrgensiDisposisi;

use App\Models\PerintahDisposisi\PerintahDisposisi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class DisposisiSuratMasuk extends Model
{
    public const WORKFLOW_SURAT_MASUK = 'surat_masuk';

    public const WORKFLOW_TEMBUSAN_SURAT_MASUK = 'tembusan_surat_masuk';

    public const WORKFLOW_TEMBUSAN_DISPOSISI = 'tembusan_disposisi';

    protected $table = 'tb_disposisi_suratmasuk';

    protected $primaryKey = 'id_disposisi_suratmasuk';

    protected $fillable = [
        'surat_masuk_id',
        'dibuat_oleh',
        'assignment_id',
        'assignment_snapshot',
        'urgensi_disposisi_id',
        'workflow_context',
        'parent_disposisi_id',
        'tanggal_mulai',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'assignment_id' => 'integer',
            'urgensi_disposisi_id' => 'integer',
            'parent_disposisi_id' => 'integer',
            'assignment_snapshot' => 'array',
        ];
    }

    /**
     * Fondasi baru khusus transaksi disposisi Surat Masuk.
     */
    public function suratMasuk(): BelongsTo
    {
        return $this->belongsTo(SuratMasuk::class, 'surat_masuk_id', 'id_surat_masuk');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'dibuat_oleh', 'id_karyawan');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }

    public function urgensiDisposisi(): BelongsTo
    {
        return $this->belongsTo(UrgensiDisposisi::class, 'urgensi_disposisi_id', 'id_urgensi_disposisi');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DisposisiSuratMasukDetail::class, 'disposisi_suratmasuk_id', 'id_disposisi_suratmasuk');
    }

    public function tembusanDisposisiSuratMasuk(): HasMany
    {
        return $this->hasMany(TembusanDisposisiSuratMasuk::class, 'disposisi_suratmasuk_id', 'id_disposisi_suratmasuk');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(DisposisiSuratMasukLampiran::class, 'disposisi_suratmasuk_id', 'id_disposisi_suratmasuk');
    }

    public function perintah(): HasManyThrough
    {
        return $this->hasManyThrough(
            PerintahDisposisi::class,
            DisposisiSuratMasukDetail::class,
            'disposisi_suratmasuk_id',
            'id_disposisi',
            'id_disposisi_suratmasuk',
            'perintah_id'
        );
    }

    public function getPembuatJabatanSnapshotAttribute(): ?string
    {
        return $this->assignment_snapshot['display_label']
            ?? $this->assignment_snapshot['jabatan_nama_snapshot']
            ?? null;
    }

    public function getPembuatNamaSnapshotAttribute(): ?string
    {
        return $this->assignment_snapshot['karyawan_nama_snapshot'] ?? null;
    }

    public function getPembuatJabatanIdAttribute(): ?int
    {
        return isset($this->assignment_snapshot['jabatan_id_snapshot'])
            ? (int) $this->assignment_snapshot['jabatan_id_snapshot']
            : null;
    }

    /**
     * Alias transisi untuk kompatibilitas route/view lama.
     */
    public function getIdDisposisiSuratAttribute(): int
    {
        return (int) $this->id_disposisi_suratmasuk;
    }
}