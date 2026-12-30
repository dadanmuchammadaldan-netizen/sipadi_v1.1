<?php

namespace App\View\Composers;

use Illuminate\View\View;
use App\Services\NotificationService;
use App\Models\SuratTugas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class NavbarNotificationComposer
{
    private static array $requestCache = [];

    public static function flushCache(?string $cacheKey = null): void
    {
        self::$requestCache = [];
        if ($cacheKey !== null) {
            Cache::forget('notif_counts_user_' . $cacheKey);
        }
    }

    public static function clearCacheForUser(?\App\Models\Karyawan $user): void
    {
        if (! $user) {
            return;
        }

        $userId = (int) $user->id_karyawan;
        $keys = [
            $userId . '_0',
            $userId . '_' . (int) ($user->current_assignment_id ?? 0),
        ];

        foreach ($keys as $cacheKey) {
            self::flushCache($cacheKey);
        }
    }

    public function compose(View $view): void
    {
        $user = Auth::user();

        if (!$user) {
            $view->with([
                'pendingTotal' => 0,
                'pendingRevisi' => 0,
                'pendingPemeriksa' => 0,
                'pendingTtd' => 0,
                'navbarDisplayTotal' => 0,
                'memoPendingTotal' => 0,
                'suratMasukCount' => 0,
                'suratDisposisiMasukCount' => 0,
                'suratTembusanMasukCount' => 0,
                'suratTembusanDisposisiCount' => 0,
                'memorandumMasukCount' => 0,
                'memorandumTembusanCount' => 0,
                'memorandumTembusanDisposisiCount' => 0,
                'memorandumDisposisiMasukCount' => 0,
                'memoDraftCount' => 0,
                'memoPersetujuanCount' => 0,
                'memoFinalisasiCount' => 0,
                'ndDraftCount' => 0,
                'ndRevisiCount' => 0,
                'ndPersetujuanCount' => 0,
                'ndFinalisasiCount' => 0,
                'ndMasukCount' => 0,
                'ndTembusanCount' => 0,
                'ndDisposisiMasukCount' => 0,
                'suratKeluarDraftCount' => 0,
                'suratTugasDraftCount' => 0,
                'suratTugasPersetujuanCount' => 0,
                'suratTugasFinalisasiCount' => 0,
                'suratTugasStatusCount' => 0,
                'suratKeluarRevisiCount' => 0,
                'suratKeluarPersetujuanCount' => 0,
                'suratKeluarPersetujuanMenungguGiliranCount' => 0,
                'suratKeluarFinalisasiCount' => 0,
                'suratKeluarMenungguTtdAsliCount' => 0,
            ]);
            return;
        }

        // Get all notification counts from single source with short 30-second cache
        $cacheKey = (int) $user->id_karyawan . '_' . (int) ($user->current_assignment_id ?? 0);
        if (! isset(self::$requestCache[$cacheKey])) {
            self::$requestCache[$cacheKey] = Cache::remember(
                'notif_counts_user_' . $cacheKey,
                30,
                static fn () => app(NotificationService::class)->countsFor($user)
            );
        }
        $counts = self::$requestCache[$cacheKey];

        /* ===============================
         * NAVBAR COUNTS (from service)
         * =============================== */
        $pendingTotal = $counts['total'];
        $pendingRevisi = $counts['memo_revisi'];
        $pendingPemeriksa = $counts['memo_persetujuan'];
        $pendingTtd = $counts['memo_ttd'];
        $navbarDisplayTotal = $pendingTotal;

        /* ===============================
         * MAIN SIDEBAR GROUP COUNTS
         * =============================== */
        $suratMasukCount = $counts['surat_masuk'];
        $suratDisposisiMasukCount = $counts['surat_disposisi_masuk'];
        $suratTembusanMasukCount = $counts['surat_tembusan_masuk'];
        $suratTembusanDisposisiCount = $counts['surat_tembusan_disposisi'];
        $memorandumMasukCount = $counts['memorandum_masuk'];
        $memorandumTembusanCount = $counts['memorandum_tembusan'];
        $memorandumTembusanDisposisiCount = $counts['memorandum_tembusan_disposisi'];
        $memorandumDisposisiMasukCount = $counts['memorandum_disposisi_masuk'];

        /* ===============================
         * SIDEBAR COUNTS (for badges)
         * =============================== */
        // Memo draft: angka dasar untuk dropdown/navbar.
        // Revisi tetap dipisah di notification payload dan digabung di sidebar Draft.
        $memoDraftCount = $counts['memo_draft'];

        // Nota Dinas counts (from service)
        $ndDraftCount = $counts['nd_draft'] ?? 0;
        $ndRevisiCount = $counts['nd_revisi'] ?? 0;
        $ndPersetujuanCount = $counts['nd_persetujuan'] ?? 0;
        $ndFinalisasiCount = $counts['nd_ttd'] ?? 0;
        $ndMasukCount = $counts['nd_masuk'] ?? 0;
        $ndTembusanCount = $counts['nd_tembusan'] ?? 0;
        $ndDisposisiMasukCount = $counts['nd_disposisi_masuk'] ?? 0;

        // Memo persetujuan (from service)
        $memoPersetujuanCount = $counts['memo_persetujuan'];

        // Memo finalisasi mengikuti sumber hitung notifikasi yang sama.
        $memoFinalisasiCount = $counts['memo_ttd'];

        // Surat keluar draft (from service)
        $suratKeluarDraftCount = $counts['surat_draft'];

        // Surat tugas draft (from service)
        $suratTugasDraftCount = $counts['surat_tugas_draft'] ?? 0;
        $suratTugasPersetujuanCount = $counts['surat_tugas_persetujuan'] ?? 0;
        $suratTugasFinalisasiCount = $counts['surat_tugas_finalisasi'] ?? 0;
        $suratTugasStatusCount = $counts['surat_tugas_status'] ?? 0;

        // Surat keluar revisi (from service)
        $suratKeluarRevisiCount = $counts['surat_revisi'];

        // Surat keluar persetujuan (from service)
        $suratKeluarPersetujuanCount = $counts['surat_persetujuan'];
        $suratKeluarPersetujuanMenungguGiliranCount = $counts['surat_persetujuan_menunggu_giliran'] ?? 0;

        // Surat keluar finalisasi (from service)
        $suratKeluarFinalisasiCount = $counts['surat_finalisasi'];

        // Surat keluar menunggu upload file asli (from service)
        $suratKeluarMenungguTtdAsliCount = $counts['surat_menunggu_ttd_asli'];

        // For backward compatibility with some views
        $memoPendingTotal = $pendingPemeriksa;

        $view->with(compact(
            'pendingTotal',
            'pendingRevisi',
            'pendingPemeriksa',
            'pendingTtd',
            'navbarDisplayTotal',
            'memoPendingTotal',
            'suratMasukCount',
            'suratDisposisiMasukCount',
            'suratTembusanMasukCount',
            'suratTembusanDisposisiCount',
            'memorandumMasukCount',
            'memorandumTembusanCount',
            'memorandumTembusanDisposisiCount',
            'memorandumDisposisiMasukCount',
            'memoDraftCount',
            'memoPersetujuanCount',
            'memoFinalisasiCount',
            'ndDraftCount',
            'ndRevisiCount',
            'ndPersetujuanCount',
            'ndFinalisasiCount',
            'ndMasukCount',
            'ndTembusanCount',
            'ndDisposisiMasukCount',
            'suratKeluarDraftCount',
            'suratTugasDraftCount',
            'suratTugasPersetujuanCount',
            'suratTugasFinalisasiCount',
            'suratTugasStatusCount',
            'suratKeluarRevisiCount',
            'suratKeluarPersetujuanCount',
            'suratKeluarPersetujuanMenungguGiliranCount',
            'suratKeluarFinalisasiCount',
            'suratKeluarMenungguTtdAsliCount'
        ));
    }
}
