<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ============================================================
 * MODEL: WhatsappLog
 * ============================================================
 *
 * Mencatat setiap pengiriman notifikasi WhatsApp.
 * Berguna untuk:
 * - Audit trail (siapa dapat notif apa)
 * - Troubleshooting (lihat response API jika gagal)
 * - Statistik pengiriman
 *
 * ============================================================
 */
class WhatsappLog extends Model
{
    protected $table = 'tb_whatsapp_log';

    protected $primaryKey = 'id_log';

    protected $fillable = [
        'nomor_tujuan',
        'nama_penerima',
        'pesan',
        'event',
        'ref_id',
        'ref_type',
        'status',
        'api_response',
        'config_id',
    ];

    public function config()
    {
        return $this->belongsTo(WhatsappConfig::class, 'config_id', 'id_config');
    }
}
