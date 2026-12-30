<?php

namespace App\Models\SuratMasuk;

use App\Models\Karyawan;
use App\Models\SuratMasuk;

use Illuminate\Database\Eloquent\Model;

class SuratMasukLampiran extends Model
{
    protected $table = 'tb_surat_masuk_lampiran';

    protected $fillable = [
        'surat_masuk_id',
        'nama_file',
        'path_file',
        'tipe_file',
        'ukuran_file',
        'uploaded_by',
    ];

    public function suratMasuk()
    {
        return $this->belongsTo(SuratMasuk::class, 'surat_masuk_id', 'id_surat_masuk');
    }

    public function uploader()
    {
        return $this->belongsTo(Karyawan::class, 'uploaded_by', 'id_karyawan');
    }
}
