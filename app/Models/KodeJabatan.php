<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KodeJabatan extends Model
{

    protected $table = 'tb_kodejabatan';

    protected $primaryKey = 'id_kodejabatan';

    public $timestamps = false;

    protected $fillable = [
        'kode_jabatan',
        'pemilik_kode',
    ];

    public function jabatan()
    {
        return $this->belongsTo(Jabatan::class, 'pemilik_kode', 'id_jabatan');
    }
}
