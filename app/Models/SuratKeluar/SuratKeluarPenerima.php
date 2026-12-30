<?php

namespace App\Models\SuratKeluar;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\SuratKeluar;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratKeluarPenerima extends Model
{
    protected $table = 'tb_penerima_surat_keluar';

    protected $fillable = [
        'surat_keluar_id',
        'id_karyawan',
        'assignment_id',
        'recipient_type',
        'manual_label',
        'display_label',
        'nama_snapshot',
        'jabatan_snapshot',
        'assignment_snapshot',
        'jabatan_id',
        'nama_penerima',
        'jenis_penerima',
    ];

    protected $casts = [
        'assignment_id' => 'integer',
        'jabatan_id' => 'integer',
        'assignment_snapshot' => 'array',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id_karyawan');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }

    public function suratKeluar(): BelongsTo
    {
        return $this->belongsTo(SuratKeluar::class, 'surat_keluar_id', 'id_surat_keluar');
    }
}
