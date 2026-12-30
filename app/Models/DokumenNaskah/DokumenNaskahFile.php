<?php

namespace App\Models\DokumenNaskah;

use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenNaskahFile extends Model
{
    public const JENIS_PDF_FINAL = 'pdf_final';
    public const JENIS_LAMPIRAN = 'lampiran';
    public const JENIS_HISTORY_DISPOSISI = 'history_disposisi';

    protected $table = 'tb_dokumen_naskah_file';

    protected $fillable = [
        'dokumen_id',
        'jenis',
        'nama_file',
        'path_file',
        'mime_type',
        'ukuran_file',
        'created_by',
    ];

    protected $casts = [
        'ukuran_file' => 'integer',
    ];

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(DokumenNaskah::class, 'dokumen_id', 'id_dokumen');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'created_by', 'id_karyawan');
    }
}
