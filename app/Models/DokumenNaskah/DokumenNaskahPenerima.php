<?php

namespace App\Models\DokumenNaskah;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenNaskahPenerima extends Model
{
    public const TIPE_KEPADA = 'kepada';
    public const TIPE_TEMBUSAN = 'tembusan';

    protected $table = 'tb_dokumen_naskah_penerima';

    protected $fillable = [
        'dokumen_id',
        'tipe',
        'karyawan_id',
        'assignment_id',
        'nama_custom',
        'jabatan_snapshot',
        'dilihat_at',
    ];

    protected $casts = [
        'dilihat_at' => 'datetime',
    ];

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(DokumenNaskah::class, 'dokumen_id', 'id_dokumen');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'id_karyawan');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }
}
