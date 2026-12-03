<?php

namespace App\Models\KodeNaskah;

use App\Models\Status;
use Illuminate\Database\Eloquent\Model;

class KodeNaskah extends Model
{
    protected $table = 'tb_kodenaskah';

    protected $primaryKey = 'id_kodenaskah';

    protected $fillable = [
        'kode_naskah',
        'nama_kodenaskah',
        'deskripsi',
        'status_id',
    ];

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id', 'id_status');
    }
}
