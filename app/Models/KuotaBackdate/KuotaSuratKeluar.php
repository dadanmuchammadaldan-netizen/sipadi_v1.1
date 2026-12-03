<?php

namespace App\Models\KuotaBackdate;

use App\Models\Jabatan;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KuotaSuratKeluar extends Model
{
    protected $table = 'tb_kuota_surat_keluar';

    protected $primaryKey = 'id';

    protected $fillable = [
        'jabatan_id',
        'kuota',
        'created_by',
        'updated_by',
    ];

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id', 'id_jabatan');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'created_by', 'id_karyawan');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'updated_by', 'id_karyawan');
    }
}
