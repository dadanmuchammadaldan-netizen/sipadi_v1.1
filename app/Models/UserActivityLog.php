<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserActivityLog extends Model
{
    protected $table = 'tb_user_activity_logs';

    protected $fillable = [
        'karyawan_id',
        'nama_karyawan_snapshot',
        'modul',
        'aksi',
        'deskripsi',
        'subject_type',
        'subject_id',
        'ip_address',
        'user_agent',
        'is_success',
    ];

    protected $casts = [
        'is_success' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'id_karyawan');
    }
}
