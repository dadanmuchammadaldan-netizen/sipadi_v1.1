<?php

namespace App\Models\SuratMasuk;

use App\Models\Jabatan;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\SuratMasuk;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TembusanSuratMasuk extends Model
{
    protected $table = 'tb_tembusan_suratmasuk';

    protected $primaryKey = 'id_tembusan_suratmasuk';

    protected $fillable = [
        'id_surat_masuk',
        'id_karyawan',
        'assignment_id',
        'assignment_snapshot_id',
        'jabatan_id',
        'nama_snapshot',
        'jabatan_snapshot',
        'assignment_snapshot',
        'display_label',
        'asal',
        'dilihat_tembusan_at',
    ];

    protected function casts(): array
    {
        return [
            'assignment_id' => 'integer',
            'assignment_snapshot_id' => 'integer',
            'jabatan_id' => 'integer',
            'assignment_snapshot' => 'array',
            'dilihat_tembusan_at' => 'datetime',
        ];
    }

    public function suratMasuk(): BelongsTo
    {
        return $this->belongsTo(SuratMasuk::class, 'id_surat_masuk', 'id_surat_masuk');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id_karyawan');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id', 'id_jabatan');
    }
}