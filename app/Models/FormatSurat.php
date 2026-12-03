<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormatSurat extends Model
{
    protected $table = 'tb_format_surat';

    protected $primaryKey = 'id_format_surat';

    protected $fillable = [
        'kode_format',
        'nama_format',
        'keterangan',
    ];
}
