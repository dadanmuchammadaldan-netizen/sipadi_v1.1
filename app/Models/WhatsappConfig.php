<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ============================================================
 * MODEL: WhatsappConfig
 * ============================================================
 *
 * Menyimpan konfigurasi API WhatsApp provider.
 * Mendukung multi-provider (Fonnte, Twilio, dll).
 *
 * CARA PAKAI:
 * 1. Insert data config via tinker atau admin panel:
 *    WhatsappConfig::create([
 *        'provider'  => 'fonnte',
 *        'label'     => 'WA Notif SIPADI',
 *        'api_key'   => 'TOKEN_DARI_FONNTE',
 *        'api_url'   => 'https://api.fonnte.com/send',
 *        'is_active' => false, // <-- ubah ke true jika sudah siap
 *    ]);
 *
 * 2. Untuk mengaktifkan, set is_active = true
 *
 * ============================================================
 */
class WhatsappConfig extends Model
{
    protected $table = 'tb_whatsapp_config';

    protected $primaryKey = 'id_config';

    protected $fillable = [
        'provider',
        'label',
        'api_key',
        'api_url',
        'sender_number',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Ambil config yang aktif
     */
    public static function getActive()
    {
        return self::where('is_active', true)->first();
    }
}
