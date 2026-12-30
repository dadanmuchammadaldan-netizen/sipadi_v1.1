<?php

namespace App\Models\Arsip;

use App\Models\ArsipSipadi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArsipSipadiFile extends Model
{
    protected $table = 'tb_arsip_sipadi_file';

    protected $primaryKey = 'arsip_file_id';

    protected $fillable = [
        'arsip_id',
        'file_role',
        'is_legal_file',
        'is_sensitive',
        'can_preview_default',
        'can_download_default',
        'original_filename',
        'stored_filename',
        'file_path',
        'mime_type',
        'extension',
        'file_size',
        'checksum_sha256',
        'source_table',
        'source_file_id',
        'storage_disk',
        'storage_backend',
    ];

    protected $casts = [
        'is_legal_file' => 'boolean',
        'is_sensitive' => 'boolean',
        'can_preview_default' => 'boolean',
        'can_download_default' => 'boolean',
    ];

    public function arsip(): BelongsTo
    {
        return $this->belongsTo(ArsipSipadi::class, 'arsip_id', 'id_arsip_sipadi');
    }
}
