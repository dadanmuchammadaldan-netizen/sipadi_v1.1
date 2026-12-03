<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KodeNaskah extends Model
{
    /**
     * MASTER: Kode Naskah
     * - Tabel sudah ada & terisi
     * - Model hanya untuk relasi & read
     */
    protected $table = 'tb_kodenaskah';

    protected $primaryKey = 'id_kodenaskah';

    protected $fillable = [
        'kode_naskah',
        'nama_kodenaskah',
        'deskripsi',
        'status_id',
    ];

    public function memo()
    {
        return $this->hasMany(Memo::class, 'kodenaskah_id', 'id_kodenaskah');
    }
}
