<?php

namespace App\Models\SuratKeluar;

use App\Models\DisposisiSuratDetail;
use App\Models\Karyawan;
use App\Models\Status;
use App\Models\SuratMasuk;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DisposisiSurat extends Model
{
    protected $table = 'tb_disposisi_surat';

    protected $primaryKey = 'id_disposisi_surat';

    protected $fillable = [
        'surat_masuk_id',
        'dibuat_oleh',
        'tanggal_mulai',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
        ];
    }

    public function suratMasuk(): BelongsTo
    {
        return $this->belongsTo(SuratMasuk::class, 'surat_masuk_id', 'id_surat_masuk');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'dibuat_oleh', 'id_karyawan');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DisposisiSuratDetail::class, 'disposisi_surat_id', 'id_disposisi_surat');
    }
}
