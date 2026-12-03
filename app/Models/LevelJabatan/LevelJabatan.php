<?php

namespace App\Models\LevelJabatan;

use App\Models\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LevelJabatan extends Model
{
    protected $table = 'tb_lvjabatan';

    protected $primaryKey = 'id_lvjabatan';

    protected $fillable = [
        'nama_lvjabatan',
        'status_id',
        'squence_lvjabatan',
        'kel_lvjabatan',
    ];

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'status_id', 'id_status');
    }
}
