<?php

namespace App\Models\DokumenNaskah;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenNaskahApproval extends Model
{
    public const ROLE_PEMERIKSA = 'pemeriksa';
    public const ROLE_PENANDATANGAN = 'penandatangan';

    public const STATUS_PENDING = 'pending';
    public const STATUS_MENUNGGU_GILIRAN = 'menunggu_giliran';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DIKEMBALIKAN = 'dikembalikan';

    protected $table = 'tb_dokumen_naskah_approval';

    protected $fillable = [
        'dokumen_id',
        'role',
        'urutan',
        'karyawan_id',
        'assignment_id',
        'status',
        'catatan',
        'approved_at',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'approved_at' => 'datetime',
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
