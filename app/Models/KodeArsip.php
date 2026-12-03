<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KodeArsip extends Model
{
    /**
     * MASTER: Kode Arsip
     * - Tabel sudah ada & terisi
     * - Model hanya untuk relasi & read
     */
    protected $table = 'tb_kodearsip';

    protected $primaryKey = 'id_kodearsip';

    protected $fillable = [
        'kode_arsip',
        'nama_kodearsip',
        'deskripsi',
        'status_id',
    ];

    public function getNamaKodearsipDisplayAttribute(): string
    {
        $nama = (string) $this->nama_kodearsip;

        // Clean mojibake caused by UTF-8 characters (like en-dash, em-dash) decoded as latin1/windows-1252
        $nama = str_replace(['â€“', 'â€”', 'â€', '–', '—'], ' - ', $nama);
        $nama = str_replace(['â€™', 'â€˜'], "'", $nama);
        $nama = preg_replace('/\s*\?+\s*/', ' - ', $nama) ?? $nama;
        $nama = preg_replace('/(\s*-\s*){2,}/', ' - ', $nama) ?? $nama;

        return trim(preg_replace('/\s+/', ' ', $nama));
    }

    public function memo()
    {
        return $this->hasMany(Memo::class, 'kodearsip_id', 'id_kodearsip');
    }
}
