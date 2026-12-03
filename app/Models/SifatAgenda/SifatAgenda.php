<?php

namespace App\Models\SifatAgenda;

use App\Models\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SifatAgenda extends Model
{
    protected $table = 'tb_sifatagenda';

    protected $primaryKey = 'id_sifatagenda';

    protected $fillable = [
        'nama_sifatagenda',
        'status_id',
    ];

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'status_id', 'id_status');
    }
}
