<?php

namespace App\Models\Arsip;

use App\Models\ArsipAccessLog;
use App\Models\ArsipSipadiAkses;
use App\Models\ArsipSipadiFile;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArsipSipadi extends Model
{
    protected $table = 'tb_arsip_sipadi';

    protected $primaryKey = 'id_arsip_sipadi';

    protected $fillable = [
        'arsip_uid',
        'jenis_dokumen',
        'sumber_modul',
        'sumber_id',
        'sumber_nomor',
        'nomor_dokumen',
        'perihal',
        'tanggal_dokumen',
        'tanggal_arsip',
        'penandatangan_id_snapshot',
        'penandatangan_nama_snapshot',
        'jabatan_penandatangan_snapshot',
        'direktorat_id_snapshot',
        'direktorat_nama_snapshot',
        'direktorat_slug_snapshot',
        'owner_direktorat_fallback',
        'arsip_status',
        'is_locked',
        'locked_at',
        'locked_by',
        'version_no',
        'superseded_by_arsip_id',
        'metadata_json',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal_dokumen' => 'date',
        'tanggal_arsip' => 'datetime',
        'owner_direktorat_fallback' => 'boolean',
        'is_locked' => 'boolean',
        'locked_at' => 'datetime',
        'metadata_json' => 'array',
    ];

    public function files(): HasMany
    {
        return $this->hasMany(ArsipSipadiFile::class, 'arsip_id', 'id_arsip_sipadi');
    }

    public function akses(): HasMany
    {
        return $this->hasMany(ArsipSipadiAkses::class, 'arsip_id', 'id_arsip_sipadi');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ArsipAccessLog::class, 'arsip_id', 'id_arsip_sipadi');
    }
}
