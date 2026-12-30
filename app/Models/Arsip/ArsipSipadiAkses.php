<?php

namespace App\Models\Arsip;

use App\Models\ArsipSipadi;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArsipSipadiAkses extends Model
{
    protected $table = 'tb_arsip_sipadi_akses';

    protected $primaryKey = 'id_arsip_akses';

    protected $fillable = [
        'arsip_id',
        'karyawan_id',
        'role_akses',
        'sumber_relasi',
        'can_view',
        'can_download',
        'nama_snapshot',
        'jabatan_snapshot',
        'direktorat_snapshot',
        'is_active',
    ];

    protected $casts = [
        'can_view' => 'boolean',
        'can_download' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function arsip(): BelongsTo
    {
        return $this->belongsTo(ArsipSipadi::class, 'arsip_id', 'id_arsip_sipadi');
    }
}
