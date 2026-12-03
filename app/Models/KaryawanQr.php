<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanQr extends Model
{
    protected $table = 'tb_karyawan_qr';

    protected $fillable = [
        'karyawan_id',
        'qr_path',
        'payload',
        'is_active',
    ];
}
