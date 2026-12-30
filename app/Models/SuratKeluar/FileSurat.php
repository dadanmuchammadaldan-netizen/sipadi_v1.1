<?php

namespace App\Models\SuratKeluar;

use App\Models\SuratKeluar;

use Illuminate\Database\Eloquent\Model;

class FileSurat extends Model
{
    protected $table = 'tb_file_surat';

    protected $fillable = [
        'surat_keluar_id',
        'jenis_file',
        'nama_file',
        'path_file',
        'mime_type',
        'ukuran_file',
        'created_by',
    ];

    public function suratKeluar()
    {
        return $this->belongsTo(SuratKeluar::class, 'surat_keluar_id', 'id_surat_keluar');
    }
}
