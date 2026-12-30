<?php

namespace App\Services;

use App\Models\WhatsappConfig;
use App\Models\WhatsappLog;
use App\Models\WhatsappTemplate;
use App\Models\Karyawan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ============================================================
 * SERVICE: WhatsAppNotificationService
 * ============================================================
 *
 * Service utama untuk mengirim notifikasi WhatsApp.
 *
 * STATUS: BELUM DIAKTIFKAN
 * - Semua pengiriman dicek is_active di tb_whatsapp_config
 * - Jika config tidak aktif, pesan TIDAK dikirim
 * - Log tetap dicatat dengan status "disabled"
 *
 * CARA MENGAKTIFKAN:
 * 1. Insert config ke tb_whatsapp_config:
 *    INSERT INTO tb_whatsapp_config (provider, label, api_key, api_url, is_active)
 *    VALUES ('fonnte', 'WA SIPADI', 'TOKEN_ANDA', 'https://api.fonnte.com/send', 1);
 *
 * 2. Insert template ke tb_whatsapp_template:
 *    (Jalankan seeder WhatsappTemplateSeeder)
 *
 * 3. Pastikan karyawan sudah mengisi no_hp di profil
 *
 * PROVIDER YANG DIDUKUNG:
 * - fonnte  : API lokal Indonesia, murah, mudah
 * - twilio  : International, stabil, mahal
 * - wati    : WhatsApp Business API
 *
 * ============================================================
 */
class WhatsAppNotificationService
{
    /**
     * ========================================
     * KIRIM NOTIFIKASI KE SATU KARYAWAN
     * ========================================
     *
     * @param Karyawan $karyawan  Penerima notifikasi
     * @param string   $eventCode Kode event (memo_dikirim, dll)
     * @param array    $data      Data placeholder template
     * @param int|null $refId     ID referensi (id_memo, dll)
     * @param string|null $refType Tipe referensi (memo, surat_masuk, dll)
     *
     * CONTOH PENGGUNAAN:
     * WhatsAppNotificationService::send(
     *     $pemeriksa,
     *     'memo_dikirim',
     *     ['perihal' => $memo->perihal, 'dari' => $konseptor->nama_karyawan],
     *     $memo->id_memo,
     *     'memo'
     * );
     */
    public static function send(
        Karyawan $karyawan,
        string $eventCode,
        array $data = [],
        ?int $refId = null,
        ?string $refType = null
    ): bool {
        // -----------------------------------------------
        // CEK 1: Apakah karyawan punya nomor HP?
        // -----------------------------------------------
        if (empty($karyawan->no_hp)) {
            Log::info("[WA] Karyawan {$karyawan->nama_karyawan} tidak punya no_hp, skip.");
            return false;
        }

        // -----------------------------------------------
        // CEK 2: Ambil config API yang aktif
        // -----------------------------------------------
        $config = WhatsappConfig::getActive();

        if (!$config) {
            // Config belum diaktifkan — catat log "disabled"
            WhatsappLog::create([
                'nomor_tujuan'  => $karyawan->no_hp,
                'nama_penerima' => $karyawan->nama_karyawan,
                'pesan'         => "[DISABLED] Event: {$eventCode}",
                'event'         => $eventCode,
                'ref_id'        => $refId,
                'ref_type'      => $refType,
                'status'        => 'disabled',
                'api_response'  => 'WhatsApp config belum diaktifkan',
                'config_id'     => null,
            ]);

            Log::info("[WA] Config belum aktif, notifikasi {$eventCode} tidak dikirim.");
            return false;
        }

        // -----------------------------------------------
        // CEK 3: Ambil template pesan
        // -----------------------------------------------
        $template = WhatsappTemplate::getByEvent($eventCode);

        if (!$template) {
            Log::warning("[WA] Template untuk event '{$eventCode}' tidak ditemukan.");
            return false;
        }

        // -----------------------------------------------
        // RENDER PESAN
        // -----------------------------------------------
        $data['nama'] = $data['nama'] ?? $karyawan->nama_karyawan;
        $pesan = $template->render($data);

        // -----------------------------------------------
        // KIRIM VIA API PROVIDER
        // -----------------------------------------------
        try {
            $response = self::callApi($config, $karyawan->no_hp, $pesan);

            WhatsappLog::create([
                'nomor_tujuan'  => $karyawan->no_hp,
                'nama_penerima' => $karyawan->nama_karyawan,
                'pesan'         => $pesan,
                'event'         => $eventCode,
                'ref_id'        => $refId,
                'ref_type'      => $refType,
                'status'        => $response['success'] ? 'sent' : 'failed',
                'api_response'  => $response['raw'] ?? '',
                'config_id'     => $config->id_config,
            ]);

            return $response['success'];
        } catch (\Exception $e) {
            WhatsappLog::create([
                'nomor_tujuan'  => $karyawan->no_hp,
                'nama_penerima' => $karyawan->nama_karyawan,
                'pesan'         => $pesan,
                'event'         => $eventCode,
                'ref_id'        => $refId,
                'ref_type'      => $refType,
                'status'        => 'failed',
                'api_response'  => $e->getMessage(),
                'config_id'     => $config->id_config,
            ]);

            Log::error("[WA] Gagal kirim ke {$karyawan->no_hp}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * ========================================
     * KIRIM NOTIFIKASI KE BANYAK KARYAWAN
     * ========================================
     *
     * @param array|\Illuminate\Support\Collection $karyawanList
     * @param string $eventCode
     * @param array  $data
     * @param int|null $refId
     * @param string|null $refType
     */
    public static function sendBulk(
        $karyawanList,
        string $eventCode,
        array $data = [],
        ?int $refId = null,
        ?string $refType = null
    ): int {
        $sent = 0;
        foreach ($karyawanList as $karyawan) {
            if (self::send($karyawan, $eventCode, $data, $refId, $refType)) {
                $sent++;
            }
        }
        return $sent;
    }

    /**
     * ========================================
     * PANGGIL API PROVIDER
     * ========================================
     *
     * Mendukung:
     * - fonnte  : POST dengan header Authorization
     * - twilio  : POST dengan Basic Auth
     * - default : POST generic
     */
    private static function callApi(WhatsappConfig $config, string $nomor, string $pesan): array
    {
        switch (strtolower($config->provider)) {

            // =====================
            // FONNTE (api.fonnte.com)
            // =====================
            case 'fonnte':
                $response = Http::connectTimeout(2)->timeout(5)->withHeaders([
                    'Authorization' => $config->api_key,
                ])->post($config->api_url, [
                    'target'  => $nomor,
                    'message' => $pesan,
                ]);

                $body = $response->json();

                return [
                    'success' => ($body['status'] ?? false) === true,
                    'raw'     => $response->body(),
                ];

            // =====================
            // TWILIO
            // =====================
            case 'twilio':
                // Untuk Twilio, api_key = "AccountSID:AuthToken"
                $parts = explode(':', $config->api_key, 2);
                $sid   = $parts[0] ?? '';
                $token = $parts[1] ?? '';

                $response = Http::connectTimeout(2)->timeout(5)->withBasicAuth($sid, $token)
                    ->asForm()
                    ->post($config->api_url, [
                        'From' => 'whatsapp:' . $config->sender_number,
                        'To'   => 'whatsapp:' . $nomor,
                        'Body' => $pesan,
                    ]);

                return [
                    'success' => $response->successful(),
                    'raw'     => $response->body(),
                ];

            // =====================
            // GENERIC / CUSTOM
            // =====================
            default:
                $response = Http::connectTimeout(2)->timeout(5)->withHeaders([
                    'Authorization' => 'Bearer ' . $config->api_key,
                    'Content-Type'  => 'application/json',
                ])->post($config->api_url, [
                    'phone'   => $nomor,
                    'message' => $pesan,
                ]);

                return [
                    'success' => $response->successful(),
                    'raw'     => $response->body(),
                ];
        }
    }
}
