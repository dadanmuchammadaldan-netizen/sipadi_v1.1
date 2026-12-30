<?php

namespace App\Models\DokumenNaskah;

use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenNaskahDisposisiDetail extends Model
{
    public const STATUS_DIDISPOSISI = 'didisposisi';
    public const STATUS_SELESAI = 'selesai';

    protected $table = 'tb_dokumen_naskah_disposisi_detail';

    protected $fillable = [
        'disposisi_id',
        'dari_id',
        'dari_assignment_id',
        'kepada_id',
        'kepada_assignment_id',
        'perintah_ids',
        'catatan',
        'tanggapan',
        'dilihat_at',
        'status',
    ];

    protected $casts = [
        'perintah_ids' => 'array',
        'dilihat_at' => 'datetime',
    ];

    public function disposisi(): BelongsTo
    {
        return $this->belongsTo(DokumenNaskahDisposisi::class, 'disposisi_id', 'id');
    }

    public function dari(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'dari_id', 'id_karyawan');
    }

    public function dariAssignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'dari_assignment_id', 'id');
    }

    public function kepada(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'kepada_id', 'id_karyawan');
    }

    public function kepadaAssignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'kepada_assignment_id', 'id');
    }
}
