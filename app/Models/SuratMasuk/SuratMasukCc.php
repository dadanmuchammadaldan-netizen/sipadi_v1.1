<?php

namespace App\Models\SuratMasuk;

use App\Models\Jabatan;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\SuratMasuk;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratMasukCc extends Model
{
    protected $table = 'tb_surat_masuk_cc';

    protected $primaryKey = 'id_surat_masuk_cc';

    protected $fillable = [
        'surat_masuk_id',
        'karyawan_id',
        'assignment_id',
        'jabatan_id',
        'nama_snapshot',
        'jabatan_snapshot',
        'assignment_snapshot',
        'dilihat_at',
    ];

    protected function casts(): array
    {
        return [
            'assignment_id' => 'integer',
            'jabatan_id' => 'integer',
            'assignment_snapshot' => 'array',
            'dilihat_at' => 'datetime',
        ];
    }

    public function suratMasuk(): BelongsTo
    {
        return $this->belongsTo(SuratMasuk::class, 'surat_masuk_id', 'id_surat_masuk');
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'id_karyawan');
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