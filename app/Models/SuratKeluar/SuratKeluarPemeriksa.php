<?php

namespace App\Models\SuratKeluar;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\SuratKeluar;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratKeluarPemeriksa extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $table = 'tb_surat_keluar_pemeriksa';

    protected $fillable = [
        'surat_keluar_id',
        'karyawan_id',
        'assignment_id',
        'nama_snapshot',
        'jabatan_snapshot',
        'assignment_snapshot',
        'jabatan_id',
        'urutan',
        'is_primary',
        'status_pemeriksa',
        'catatan_pemeriksa',
        'tanggal_keputusan',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'assignment_snapshot' => 'array',
        'tanggal_keputusan' => 'datetime',
    ];

    public function suratKeluar(): BelongsTo
    {
        return $this->belongsTo(SuratKeluar::class, 'surat_keluar_id', 'id_surat_keluar');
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
