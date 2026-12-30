<?php

namespace App\Models\SuratKeluar;

use App\Models\Karyawan;
use App\Models\SuratKeluar;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratKeluarCatatan extends Model
{
    protected $table = 'tb_catatan_surat';

    protected $fillable = [
        'surat_keluar_id',
        'user_id',
        'catatan',
        'jenis',
        'visibility',
    ];

    public function isVisibleForPenerima(): bool
    {
        return (string) ($this->visibility ?? 'approval') === 'penerima';
    }

    public function isApprovalNote(): bool
    {
        return in_array((string) ($this->visibility ?? 'approval'), ['approval', 'internal'], true);
    }

    public function suratKeluar(): BelongsTo
    {
        return $this->belongsTo(SuratKeluar::class, 'surat_keluar_id', 'id_surat_keluar');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'user_id', 'id_karyawan');
    }
}
