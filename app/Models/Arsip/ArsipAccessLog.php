<?php

namespace App\Models\Arsip;

use App\Models\ArsipSipadi;
use App\Models\ArsipSipadiFile;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArsipAccessLog extends Model
{
    protected $table = 'tb_arsip_access_log';

    protected $primaryKey = 'id_access_log';

    public $timestamps = false;

    protected $fillable = [
        'arsip_id',
        'arsip_file_id',
        'karyawan_id',
        'aksi',
        'is_success',
        'failure_reason',
        'ip_address',
        'user_agent',
        'request_id',
        'created_at',
    ];

    protected $casts = [
        'is_success' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function arsip(): BelongsTo
    {
        return $this->belongsTo(ArsipSipadi::class, 'arsip_id', 'id_arsip_sipadi');
    }

    public function arsipFile(): BelongsTo
    {
        return $this->belongsTo(ArsipSipadiFile::class, 'arsip_file_id', 'arsip_file_id');
    }
}
