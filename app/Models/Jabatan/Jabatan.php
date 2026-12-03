<?php

namespace App\Models\Jabatan;

use App\Models\Direktorat\Direktorat;
use App\Models\LevelJabatan\LevelJabatan;
use App\Models\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Jabatan extends Model
{
    protected $table = 'tb_jabatan';

    protected $primaryKey = 'id_jabatan';

    public $timestamps = false;

    protected $fillable = [
        'nama_jabatan',
        'alias_jabatan',
        'status_id',
        'direktorat_id',
        'lvjabatan_id',
        'urutan',
    ];

    public function direktorat(): BelongsTo
    {
        return $this->belongsTo(Direktorat::class, 'direktorat_id', 'id_direktorat');
    }

    public function levelJabatan(): BelongsTo
    {
        return $this->belongsTo(LevelJabatan::class, 'lvjabatan_id', 'id_lvjabatan');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'status_id', 'id_status');
    }

    public function assignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\JabatanAssignment::class, 'jabatan_id', 'id_jabatan');
    }

    public function activeAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->assignments()->where('status', \App\Models\JabatanAssignment::STATUS_AKTIF);
    }
}

