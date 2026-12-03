<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hirarki extends Model
{
    protected $table = 'tb_hirarki';

    protected $primaryKey = 'id_hirarki';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id_hirarki',
        'id_atas',
        'id_bawah',
        'updateindb',
    ];

    public function jabatanAtas()
    {
        return $this->belongsTo(Jabatan::class, 'id_atas', 'id_jabatan');
    }

    public function jabatanBawah()
    {
        return $this->belongsTo(Jabatan::class, 'id_bawah', 'id_jabatan');
    }
}
