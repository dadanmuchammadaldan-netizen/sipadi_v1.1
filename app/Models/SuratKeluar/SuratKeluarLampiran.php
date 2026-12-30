<?php

namespace App\Models\SuratKeluar;

use App\Models\Karyawan;
use App\Models\SuratKeluar;

use Illuminate\Database\Eloquent\Model;

class SuratKeluarLampiran extends Model
{
    protected $table = 'tb_surat_keluar_lampiran';

    protected $fillable = [
        'surat_keluar_id',
        'nama_file',
        'path_file',
        'tipe_file',
        'ukuran_file',
        'uploaded_by',
    ];

    public function suratKeluar()
    {
        return $this->belongsTo(SuratKeluar::class, 'surat_keluar_id', 'id_surat_keluar');
    }

    public function uploader()
    {
        return $this->belongsTo(Karyawan::class, 'uploaded_by', 'id_karyawan');
    }
}
