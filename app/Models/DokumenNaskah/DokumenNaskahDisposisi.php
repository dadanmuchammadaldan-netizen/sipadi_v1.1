<?php

namespace App\Models\DokumenNaskah;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\UrgensiDisposisi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DokumenNaskahDisposisi extends Model
{
    public const STATUS_AKTIF = 'aktif';
    public const STATUS_BATAL = 'batal';
    public const SUMBER_MASUK = 'masuk';
    public const SUMBER_TEMBUSAN = 'tembusan';

    protected $table = 'tb_dokumen_naskah_disposisi';

    protected $fillable = [
        'dokumen_id',
        'dibuat_oleh',
        'assignment_id',
        'urgensi_disposisi_id',
        'status',
        'sumber',
    ];

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(DokumenNaskah::class, 'dokumen_id', 'id_dokumen');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'dibuat_oleh', 'id_karyawan');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }

    public function urgensi(): BelongsTo
    {
        return $this->belongsTo(UrgensiDisposisi::class, 'urgensi_disposisi_id', 'id_urgensi_disposisi');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DokumenNaskahDisposisiDetail::class, 'disposisi_id', 'id');
    }
}
