<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratTugasPemeriksa extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    protected $table = 'tb_surat_tugas_pemeriksa';

    protected $fillable = [
        'surat_tugas_id',
        'karyawan_id',
        'assignment_id',
        'urutan',
        'is_primary',
        'status_pemeriksa',
        'catatan_pemeriksa',
        'tanggal_keputusan',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'tanggal_keputusan' => 'datetime',
    ];

    public function suratTugas(): BelongsTo
    {
        return $this->belongsTo(SuratTugas::class, 'surat_tugas_id', 'id_surat_tugas');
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
