<?php

namespace App\Models\KodeNaskah;

use App\Models\Status;
use Illuminate\Database\Eloquent\Model;

class KodeNaskah extends Model
{
    public const REKAM_MODULES = [
        'nota_dinas' => 'Rekam Nota Dinas',
        'memorandum' => 'Rekam Memorandum',
        'surat_tugas' => 'Rekam Surat Tugas',
        'surat_keluar' => 'Rekam Surat Keluar',
    ];

    protected $table = 'tb_kodenaskah';

    protected $primaryKey = 'id_kodenaskah';

    protected $fillable = [
        'kode_naskah',
        'nama_kodenaskah',
        'deskripsi',
        'status_id',
        'allowed_modules',
    ];

    protected $casts = [
        'allowed_modules' => 'array',
    ];

    public function scopeForRekamModule($query, string $moduleKey)
    {
        return $query
            ->where('status_id', 1)
            ->whereJsonContains('allowed_modules', $moduleKey);
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id', 'id_status');
    }
}
