<?php

namespace App\Models\KodeJabatan;

use App\Models\Jabatan\Jabatan;
use App\Models\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KodeJabatan extends Model
{

    protected $table = 'tb_kodejabatan';

    protected $primaryKey = 'id_kodejabatan';

    public $timestamps = false;

    protected $fillable = [
        'kode_jabatan',
        'pemilik_kode',
        'status_id',
    ];

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'pemilik_kode', 'id_jabatan');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'status_id', 'id_status');
    }
}
