<?php

namespace App\Models\SuratKeluar;

use App\Models\Karyawan;

use Illuminate\Database\Eloquent\Model;

class KopSurat extends Model
{
    protected $table = 'tb_kop_surat_template';

    protected $primaryKey = 'id';

    protected $fillable = [
        'nama_template',
        'header_path',
        'header_original_name',
        'footer_path',
        'footer_original_name',
        'status_aktif',
        'activated_at',
        'uploaded_by',
        'activated_by',
    ];

    protected $casts = [
        'status_aktif' => 'bool',
        'activated_at' => 'datetime',
    ];

    public function uploader()
    {
        return $this->belongsTo(Karyawan::class, 'uploaded_by', 'id_karyawan');
    }

    public function activator()
    {
        return $this->belongsTo(Karyawan::class, 'activated_by', 'id_karyawan');
    }
}
