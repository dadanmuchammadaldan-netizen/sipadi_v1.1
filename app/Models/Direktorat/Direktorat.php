<?php

namespace App\Models\Direktorat;

use App\Models\Jabatan;
use App\Models\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Direktorat extends Model
{
    protected $table = 'tb_direktorat';

    protected $primaryKey = 'id_direktorat';

    protected $fillable = [
        'nama_direktorat',
        'status_id',
        'squence_direktorat',
    ];

    public function jabatan(): HasMany
    {
        return $this->hasMany(Jabatan::class, 'direktorat_id', 'id_direktorat');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'status_id', 'id_status');
    }
}
