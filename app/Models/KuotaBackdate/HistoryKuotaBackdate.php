<?php

namespace App\Models\KuotaBackdate;

use App\Models\Jabatan;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoryKuotaBackdate extends Model
{
    protected $table = 'tb_history_kuota_backdate';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'jabatan_id' => 'integer',
            'kuota_sebelum' => 'integer',
            'jumlah_perubahan' => 'integer',
            'kuota_sesudah' => 'integer',
            'pelaku_id' => 'integer',
            'penandatangan_id' => 'integer',
        ];
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id', 'id_jabatan');
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'pelaku_id', 'id_karyawan');
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'penandatangan_id', 'id_karyawan');
    }
}
