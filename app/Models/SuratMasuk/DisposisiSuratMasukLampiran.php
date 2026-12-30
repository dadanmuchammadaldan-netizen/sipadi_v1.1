<?php

namespace App\Models\SuratMasuk;

use App\Models\DisposisiSuratMasuk;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisposisiSuratMasukLampiran extends Model
{
    protected $table = 'tb_disposisi_suratmasuk_lampiran';

    protected $fillable = [
        'disposisi_suratmasuk_id',
        'nama_file',
        'path_file',
        'mime_type',
        'ukuran_file',
        'created_by',
    ];

    protected $casts = [
        'disposisi_suratmasuk_id' => 'integer',
        'ukuran_file' => 'integer',
        'created_by' => 'integer',
    ];

    public function disposisiSuratMasuk(): BelongsTo
    {
        return $this->belongsTo(DisposisiSuratMasuk::class, 'disposisi_suratmasuk_id', 'id_disposisi_suratmasuk');
    }
}
