<?php

namespace App\Models\SuratKeluar;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\SuratKeluar;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TembusanSuratKeluar extends Model
{
    protected $table = 'tb_tembusan_suratkeluar';

    protected $primaryKey = 'id_tembusan_suratkeluar';

    protected $guarded = [];

    protected $fillable = [
        'id_surat_keluar',
        'id_karyawan',
        'assignment_id',
        'recipient_type',
        'manual_label',
        'display_label',
        'nama_snapshot',
        'jabatan_snapshot',
        'assignment_snapshot',
        'jabatan_id',
    ];

    protected $casts = [
        'assignment_snapshot' => 'array',
    ];

    public function suratKeluar(): BelongsTo
    {
        return $this->belongsTo(SuratKeluar::class, 'id_surat_keluar', 'id_surat_keluar');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id_karyawan');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }
}
