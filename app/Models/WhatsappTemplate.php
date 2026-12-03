<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ============================================================
 * MODEL: WhatsappTemplate
 * ============================================================
 *
 * Template pesan untuk setiap event notifikasi.
 * Placeholder yang didukung (otomatis diganti saat kirim):
 *
 *   {nama}        = Nama penerima
 *   {perihal}     = Perihal memo/surat
 *   {nomor}       = Nomor memo/surat
 *   {dari}        = Nama/jabatan pengirim
 *   {tanggal}     = Tanggal memo/surat
 *   {instruksi}   = Instruksi disposisi
 *   {status}      = Status memo/surat
 *   {app_name}    = Nama aplikasi (SIPADI SHS)
 *
 * CONTOH TEMPLATE:
 * "Halo {nama}, ada memo baru dari {dari} perihal: {perihal}.
 *  Silakan cek di {app_name}."
 *
 * ============================================================
 */
class WhatsappTemplate extends Model
{
    protected $table = 'tb_whatsapp_template';

    protected $primaryKey = 'id_template';

    protected $fillable = [
        'event_code',
        'event_name',
        'template_pesan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Ambil template berdasarkan kode event
     */
    public static function getByEvent(string $eventCode)
    {
        return self::where('event_code', $eventCode)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Render template dengan data placeholder
     *
     * @param  array  $data  ['nama' => 'John', 'perihal' => 'Rapat', ...]
     */
    public function render(array $data): string
    {
        $pesan = $this->template_pesan;

        $data['app_name'] = $data['app_name'] ?? 'SIPADI SHS';

        foreach ($data as $key => $value) {
            $pesan = str_replace('{'.$key.'}', (string) $value, $pesan);
        }

        return $pesan;
    }
}
