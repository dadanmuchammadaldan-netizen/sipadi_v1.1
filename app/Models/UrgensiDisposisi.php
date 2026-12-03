<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UrgensiDisposisi extends Model
{
    protected $table = 'tb_urgensi_disposisi';

    protected $primaryKey = 'id_urgensi_disposisi';

    protected $fillable = [
        'kode',
        'nama_urgensi',
        'urutan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function disposisiSuratMasuk(): HasMany
    {
        return $this->hasMany(DisposisiSuratMasuk::class, 'urgensi_disposisi_id', 'id_urgensi_disposisi');
    }
}
