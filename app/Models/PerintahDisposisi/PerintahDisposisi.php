<?php

namespace App\Models\PerintahDisposisi;

use App\Models\DisposisiSuratMasukDetail;
use App\Models\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PerintahDisposisi extends Model
{
    /**
     * Model utama master perintah disposisi pada tabel tb_disposisi.
     */
    protected $table = 'tb_disposisi';

    protected $primaryKey = 'id_disposisi';

    protected $fillable = [
        'nama_perintah',
        'status_id',
    ];

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id', 'id_status');
    }

    /**
     * Fondasi relasi detail untuk transaksi disposisi Surat Masuk baru.
     */
    public function detailSuratMasuk(): HasMany
    {
        return $this->hasMany(DisposisiSuratMasukDetail::class, 'perintah_id', 'id_disposisi');
    }
}
