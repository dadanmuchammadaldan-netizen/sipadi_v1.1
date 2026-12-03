<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\Memo;
use App\Services\Mobile\FcmPushService;

/**
 * ============================================================
 * SERVICE: WhatsAppEventHelper
 * ============================================================
 *
 * Helper untuk memicu notifikasi WhatsApp di setiap event workflow.
 *
 * STATUS: BELUM DIAKTIFKAN
 * - Semua method di sini sudah siap dipanggil
 * - Tapi pengiriman bergantung pada tb_whatsapp_config.is_active
 * - Jika config belum aktif, pesan TIDAK dikirim (hanya dicatat log)
 *
 * CARA MENGGUNAKAN:
 * Panggil method static di controller setelah aksi berhasil.
 *
 * CONTOH:
 * // Di MemoApprovalController::approvePemeriksa()
 * // setelah update status:
 * // WhatsAppEventHelper::memoDisetujuiPemeriksa($memo);
 *
 * DAFTAR EVENT:
 * ============================================================
 * EVENT CODE                  | TRIGGER POINT
 * ============================================================
 * memo_dikirim                | Konseptor kirim memo ke pemeriksa
 * memo_disetujui_pemeriksa    | Pemeriksa setujui → ke penandatangan
 * memo_ditandatangani         | Penandatangan tandatangan → selesai
 * memo_dikembalikan           | Pemeriksa/Penandatangan kembalikan
 * memo_selesai_penerima       | Memo selesai → notif ke penerima
 * surat_masuk_baru            | Surat masuk baru direkam
 * surat_keluar_baru           | Surat keluar baru direkam
 * disposisi_memo_baru         | Disposisi memo baru dibuat
 * ============================================================
 */
class WhatsAppEventHelper
{
    // ======================================================
    // MEMORANDUM EVENTS
    // ======================================================

    /**
     * EVENT: Konseptor mengirim memo ke pemeriksa
     * TRIGGER: RekamMemorandumController::store() saat tombolsubmit = 'kirim'
     *          atau KotakMemoController::kirim()
     *
     * CONTOH PANGGIL:
     * WhatsAppEventHelper::memoDikirim($memo);
     */
    public static function memoDikirim(Memo $memo): void
    {
        // Kirim notifikasi ke pemeriksa
        $pemeriksa = Karyawan::find($memo->pemeriksa_id);
        if (!$pemeriksa) return;

        $konseptor = Karyawan::find($memo->pembuat_id);

        WhatsAppNotificationService::send(
            $pemeriksa,
            'memo_dikirim',
            [
                'perihal' => $memo->perihal,
                'dari'    => $konseptor->nama_karyawan ?? '-',
                'tanggal' => optional($memo->tanggal_memo)->format('d/m/Y') ?? '-',
            ],
            $memo->id_memo,
            'memo'
        );

        self::push($pemeriksa, 'Memo Menunggu Persetujuan', 'Memo baru menunggu pemeriksaan Anda.', route('memorandum.persetujuan.show', ['id' => $memo->id_memo]), 'memo_dikirim');
    }

    /**
     * EVENT: Pemeriksa menyetujui memo → lanjut ke penandatangan
     * TRIGGER: MemoApprovalController::approvePemeriksa()
     *
     * CONTOH PANGGIL:
     * WhatsAppEventHelper::memoDisetujuiPemeriksa($memo);
     */
    public static function memoDisetujuiPemeriksa(Memo $memo): void
    {
        // Notif ke penandatangan: memo siap ditandatangani
        $penandatangan = Karyawan::find($memo->penandatangan_id);
        if (!$penandatangan) return;

        $pemeriksa = Karyawan::find($memo->pemeriksa_id);

        WhatsAppNotificationService::send(
            $penandatangan,
            'memo_disetujui_pemeriksa',
            [
                'perihal' => $memo->perihal,
                'dari'    => $pemeriksa->nama_karyawan ?? '-',
            ],
            $memo->id_memo,
            'memo'
        );
        self::push($penandatangan, 'Memo Menunggu TTD', 'Memo siap ditandatangani.', route('memorandum.finalisasi.show', ['id' => $memo->id_memo]), 'memo_disetujui_pemeriksa');

        // Notif ke konseptor: memo sudah disetujui pemeriksa
        $konseptor = Karyawan::find($memo->pembuat_id);
        if ($konseptor) {
            WhatsAppNotificationService::send(
                $konseptor,
                'memo_disetujui_pemeriksa',
                [
                    'perihal' => $memo->perihal,
                    'dari'    => $pemeriksa->nama_karyawan ?? '-',
                    'status'  => 'Disetujui pemeriksa, menunggu tanda tangan',
                ],
                $memo->id_memo,
                'memo'
            );

            self::push($konseptor, 'Memo Disetujui', 'Memo Anda sudah disetujui pemeriksa.', route('memorandum.show', ['id' => $memo->id_memo]), 'memo_disetujui_pemeriksa');
        }
    }

    /**
     * EVENT: Penandatangan menandatangani memo → memo selesai
     * TRIGGER: MemoApprovalController::approveTtd()
     *
     * CONTOH PANGGIL:
     * WhatsAppEventHelper::memoDitandatangani($memo);
     */
    public static function memoDitandatangani(Memo $memo): void
    {
        // Notif ke konseptor: memo selesai
        $konseptor = Karyawan::find($memo->pembuat_id);
        if ($konseptor) {
            WhatsAppNotificationService::send(
                $konseptor,
                'memo_ditandatangani',
                [
                    'perihal' => $memo->perihal,
                    'nomor'   => $memo->nomor_memo ?? '-',
                ],
                $memo->id_memo,
                'memo'
            );

            self::push($konseptor, 'Memo Selesai', 'Memo Anda sudah ditandatangani.', route('memorandum.show', ['id' => $memo->id_memo]), 'memo_ditandatangani');
        }

        // Notif ke semua penerima memo
        $penerima = $memo->penerima()
            ->where('tipe', 'kepada')
            ->with('karyawan')
            ->get();

        foreach ($penerima as $p) {
            if ($p->karyawan) {
                WhatsAppNotificationService::send(
                    $p->karyawan,
                    'memo_selesai_penerima',
                    [
                        'perihal' => $memo->perihal,
                        'nomor'   => $memo->nomor_memo ?? '-',
                        'dari'    => Karyawan::find($memo->penandatangan_id)?->jabatan?->nama_jabatan ?? '-',
                    ],
                    $memo->id_memo,
                    'memo'
                );

                self::push($p->karyawan, 'Memo Selesai', 'Memo yang Anda terima sudah selesai.', route('memorandum.show', ['id' => $memo->id_memo]), 'memo_selesai_penerima');
            }
        }
    }

    /**
     * EVENT: Memo dikembalikan (revisi) oleh pemeriksa/penandatangan
     * TRIGGER: MemoApprovalController::returnKonseptor()
     *
     * CONTOH PANGGIL:
     * WhatsAppEventHelper::memoDikembalikan($memo, $catatan, $oleh);
     */
    public static function memoDikembalikan(Memo $memo, string $catatan = '', string $olehNama = ''): void
    {
        $konseptor = Karyawan::find($memo->pembuat_id);
        if (!$konseptor) return;

        WhatsAppNotificationService::send(
            $konseptor,
            'memo_dikembalikan',
            [
                'perihal'  => $memo->perihal,
                'catatan'  => $catatan ?: '-',
                'dari'     => $olehNama ?: '-',
            ],
            $memo->id_memo,
            'memo'
        );

        self::push($konseptor, 'Memo Dikembalikan', 'Memo Anda dikembalikan untuk revisi.', route('memorandum.show', ['id' => $memo->id_memo]), 'memo_dikembalikan');
    }

    // ======================================================
    // SURAT MASUK EVENTS
    // ======================================================

    /**
     * EVENT: Surat masuk baru direkam
     * TRIGGER: RekamSuratMasukController::store()
     *
     * CONTOH PANGGIL:
     * WhatsAppEventHelper::suratMasukBaru($suratMasuk, $penerimaKaryawan);
     *
     * @param \App\Models\SuratMasuk $suratMasuk
     * @param Karyawan|null $penerima Karyawan yang dituju
     */
    public static function suratMasukBaru($suratMasuk, ?Karyawan $penerima = null): void
    {
        if (!$penerima) return;

        WhatsAppNotificationService::send(
            $penerima,
            'surat_masuk_baru',
            [
                'perihal' => $suratMasuk->perihal ?? '-',
                'dari'    => $suratMasuk->asal_surat ?? '-',
                'tanggal' => $suratMasuk->tanggal_surat ?? '-',
            ],
            $suratMasuk->id_surat_masuk ?? null,
            'surat_masuk'
        );

        self::push($penerima, 'Surat Masuk', 'Ada surat masuk baru.', route('surat.masuk.show', ['suratMasuk' => $suratMasuk->id_surat_masuk]), 'surat_masuk_baru');
    }

    // ======================================================
    // SURAT KELUAR EVENTS
    // ======================================================

    /**
     * EVENT: Surat keluar baru direkam
     * TRIGGER: RekamSuratKeluarController::store()
     *
     * CONTOH PANGGIL:
     * WhatsAppEventHelper::suratKeluarBaru($suratKeluar, $pemeriksaKaryawan);
     */
    public static function suratKeluarBaru($suratKeluar, ?Karyawan $penerima = null): void
    {
        if (!$penerima) return;

        WhatsAppNotificationService::send(
            $penerima,
            'surat_keluar_baru',
            [
                'perihal' => $suratKeluar->perihal ?? '-',
                'tanggal' => $suratKeluar->tanggal_surat ?? '-',
            ],
            $suratKeluar->id_surat_keluar ?? null,
            'surat_keluar'
        );

        self::push($penerima, 'Surat Keluar', 'Ada surat keluar baru.', route('suratkeluar.show', ['id' => $suratKeluar->id_surat_keluar]), 'surat_keluar_baru');
    }

    // ======================================================
    // DISPOSISI EVENTS
    // ======================================================

    /**
     * EVENT: Disposisi memo baru dibuat
     * TRIGGER: DisposisiMemoController::createFromMemo()
     *
     * CONTOH PANGGIL:
     * WhatsAppEventHelper::disposisiMemoBaru($memo, $kepadaKaryawan, $instruksi, $dariNama);
     */
    public static function disposisiMemoBaru(
        Memo $memo,
        Karyawan $kepada,
        string $instruksi = '',
        string $dariNama = ''
    ): void {
        WhatsAppNotificationService::send(
            $kepada,
            'disposisi_memo_baru',
            [
                'perihal'   => $memo->perihal,
                'nomor'     => $memo->nomor_memo ?? '-',
                'instruksi' => $instruksi ?: '-',
                'dari'      => $dariNama ?: '-',
            ],
            $memo->id_memo,
            'disposisi'
        );

        self::push($kepada, 'Disposisi Memorandum', 'Ada disposisi memorandum baru.', route('memorandum.disposisi.detail.show', ['detailId' => $memo->id_memo]), 'disposisi_memo_baru');
    }

    private static function push(Karyawan $karyawan, string $title, string $body, string $url, string $type): void
    {
        app(FcmPushService::class)->send($karyawan, $title, $body, [
            'url' => $url,
            'type' => $type,
            'route' => $url,
        ]);
    }
}
