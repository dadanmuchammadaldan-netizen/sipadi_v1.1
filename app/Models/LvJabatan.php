<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// app/Models/LvJabatan.php
class LvJabatan extends Model
{
    protected $table = 'tb_lvjabatan';

    protected $primaryKey = 'id_lvjabatan';

    protected $fillable = [
        'nama_lvjabatan',
        'status_id',
        'squence_lvjabatan',
        'kel_lvjabatan',
    ];
}
