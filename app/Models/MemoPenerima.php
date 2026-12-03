<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemoPenerima extends Model
{
    /**
     * MODEL: MemoPenerima
     * - Menyimpan Kepada & Tembusan
     * - Satu baris = satu penerima
     */
    protected $table = 'tb_memo_penerima';

    protected $fillable = [
        'memo_id',
        'karyawan_id',
        'assignment_id',
        'nama_custom',
        'tipe',     // kepada | tembusan
        'dilihat_penerima_at',
        'urutan',
    ];

    protected $casts = [
        'dilihat_penerima_at' => 'datetime',
        'assignment_id' => 'integer',
    ];

    public function memo()
    {
        return $this->belongsTo(Memo::class, 'memo_id', 'id_memo');
    }

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id', 'id_karyawan');
    }

    public function assignment()
    {
        return $this->belongsTo(JabatanAssignment::class, 'assignment_id', 'id');
    }
}
