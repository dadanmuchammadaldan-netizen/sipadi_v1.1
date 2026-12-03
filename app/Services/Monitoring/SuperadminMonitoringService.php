<?php

namespace App\Services\Monitoring;

use App\Models\Direktorat\Direktorat;
use App\Models\DisposisiMemo;
use App\Models\DisposisiSuratMasuk;
use App\Models\Jabatan;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Models\KlasifikasiArsip\KlasifikasiArsip;
use App\Models\KodeJabatan\KodeJabatan;
use App\Models\KodeNaskah\KodeNaskah;
use App\Models\LevelJabatan\LevelJabatan;
use App\Models\Memo;
use App\Models\PerintahDisposisi\PerintahDisposisi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\UserActivityLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SuperadminMonitoringService
{
    /**
     * Dapatkan semua data monitoring untuk Dashboard Superadmin.
     */
    public function getDashboardData(): array
    {
        return [
            'kpi' => $this->getKpiData(),
            'chartTren7Hari' => $this->getChartTren7Hari(),
            'chartDokumenJenis' => $this->getChartDokumenJenis(),
            'aktivitasTerbaru' => $this->getAktivitasTerbaru(),
            'perluPerhatian' => $this->getPerluPerhatian(),
            'statusAssignment' => $this->getStatusAssignment(),
            'masterData' => $this->getMasterDataSummary(),
            'securityMonitoring' => $this->getSecurityMonitoringData(),
        ];
    }

    /**
     * 5 KPI Utama di baris paling atas.
     */
    public function getKpiData(): array
    {
        $now = Carbon::now();
        $today = Carbon::today();
        $subDay = Carbon::today()->subDay();

        // 1. User Aktif
        $totalUser = Karyawan::query()->count();
        $userAktif = Karyawan::query()->where('status_id', 1)->count();
        $userTidakAktif = max(0, $totalUser - $userAktif);
        $userAktifPct = $totalUser > 0 ? (int) round(($userAktif / $totalUser) * 100) : 0;

        // 2. Assignment Aktif
        $totalAssignment = JabatanAssignment::query()->count();
        $assignmentAktif = JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->where(function ($q) use ($now): void {
                $q->whereNull('selesai_at')->orWhere('selesai_at', '>=', $now);
            })
            ->count();
        $assignmentAktifPct = $totalAssignment > 0 ? (int) round(($assignmentAktif / $totalAssignment) * 100) : 0;

        // 3. Total Dokumen Bulan Ini
        $suratMasukBulanIni = SuratMasuk::query()
            ->whereMonth('created_at', $now->month)
            ->whereYear('created_at', $now->year)
            ->count();
        $suratKeluarBulanIni = SuratKeluar::query()
            ->whereMonth('created_at', $now->month)
            ->whereYear('created_at', $now->year)
            ->count();
        $memoBulanIni = Memo::query()
            ->whereMonth('created_at', $now->month)
            ->whereYear('created_at', $now->year)
            ->count();
        $totalDokumenBulanIni = $suratMasukBulanIni + $suratKeluarBulanIni + $memoBulanIni;

        // Komparasi Dokumen Bulan Lalu
        $lastMonth = Carbon::now()->subMonth();
        $totalDokumenBulanLalu = SuratMasuk::query()
            ->whereMonth('created_at', $lastMonth->month)
            ->whereYear('created_at', $lastMonth->year)
            ->count()
            + SuratKeluar::query()
            ->whereMonth('created_at', $lastMonth->month)
            ->whereYear('created_at', $lastMonth->year)
            ->count()
            + Memo::query()
            ->whereMonth('created_at', $lastMonth->month)
            ->whereYear('created_at', $lastMonth->year)
            ->count();

        $dokumenGrowthPct = 0;
        $dokumenGrowthUp = true;
        if ($totalDokumenBulanLalu > 0) {
            $diff = $totalDokumenBulanIni - $totalDokumenBulanLalu;
            $dokumenGrowthPct = (int) round(($diff / $totalDokumenBulanLalu) * 100);
            $dokumenGrowthUp = $dokumenGrowthPct >= 0;
        }

        // 4. Perlu Perhatian
        $perluPerhatian = $this->getPerluPerhatian();
        $totalPerluPerhatian = $perluPerhatian['total'];

        // 5. Aktivitas Hari Ini
        $aktivitasHariIni = UserActivityLog::query()->whereDate('created_at', $today)->count();
        $aktivitasKemarin = UserActivityLog::query()->whereDate('created_at', $subDay)->count();
        $aktivitasGrowthPct = 0;
        $aktivitasGrowthUp = true;
        if ($aktivitasKemarin > 0) {
            $diffAktivitas = $aktivitasHariIni - $aktivitasKemarin;
            $aktivitasGrowthPct = (int) round(($diffAktivitas / $aktivitasKemarin) * 100);
            $aktivitasGrowthUp = $aktivitasGrowthPct >= 0;
        }

        return [
            'user' => [
                'aktif' => $userAktif,
                'total' => $totalUser,
                'tidak_aktif' => $userTidakAktif,
                'percent' => $userAktifPct,
            ],
            'assignment' => [
                'aktif' => $assignmentAktif,
                'total' => $totalAssignment,
                'percent' => $assignmentAktifPct,
            ],
            'dokumen' => [
                'total' => $totalDokumenBulanIni,
                'growth_pct' => abs($dokumenGrowthPct),
                'is_up' => $dokumenGrowthUp,
            ],
            'perhatian' => [
                'total' => $totalPerluPerhatian,
            ],
            'aktivitas' => [
                'total' => $aktivitasHariIni,
                'growth_pct' => abs($aktivitasGrowthPct),
                'is_up' => $aktivitasGrowthUp,
            ],
        ];
    }

    /**
     * Tren Dokumen (Line / Area Spline).
     *
     * @param int $days Rentang hari (default: 7, opsi: 7, 14, 30)
     */
    public function getChartTren(int $days = 7): array
    {
        $days = in_array($days, [7, 14, 30], true) ? $days : 7;
        $startDate = Carbon::today()->subDays($days - 1)->startOfDay();

        // Tanggal ke belakang
        $dates = collect(range($days - 1, 0))->map(function ($daysBack) {
            $c = Carbon::today()->subDays($daysBack);
            return [
                'date_key' => $c->toDateString(),
                'label' => $c->translatedFormat('d M'),
            ];
        });

        $dateKeys = $dates->pluck('date_key')->all();
        $categories = $dates->pluck('label')->all();

        // Agregasi 5 model dengan single GROUP BY DATE (bebas N+1)
        $sm = SuratMasuk::query()
            ->selectRaw('DATE(created_at) as tgl, count(*) as total')
            ->where('created_at', '>=', $startDate)
            ->groupBy('tgl')
            ->pluck('total', 'tgl')
            ->all();

        $sk = SuratKeluar::query()
            ->selectRaw('DATE(created_at) as tgl, count(*) as total')
            ->where('created_at', '>=', $startDate)
            ->groupBy('tgl')
            ->pluck('total', 'tgl')
            ->all();

        $dispSurat = DisposisiSuratMasuk::query()
            ->selectRaw('DATE(created_at) as tgl, count(*) as total')
            ->where('created_at', '>=', $startDate)
            ->groupBy('tgl')
            ->pluck('total', 'tgl')
            ->all();

        $memo = Memo::query()
            ->selectRaw('DATE(created_at) as tgl, count(*) as total')
            ->where('created_at', '>=', $startDate)
            ->groupBy('tgl')
            ->pluck('total', 'tgl')
            ->all();

        $dispMemo = DisposisiMemo::query()
            ->selectRaw('DATE(created_at) as tgl, count(*) as total')
            ->where('created_at', '>=', $startDate)
            ->groupBy('tgl')
            ->pluck('total', 'tgl')
            ->all();

        return [
            'days' => $days,
            'label' => $days . ' Hari Terakhir',
            'categories' => $categories,
            'series' => [
                [
                    'name' => 'Surat Masuk',
                    'data' => array_map(fn ($k) => (int) ($sm[$k] ?? 0), $dateKeys),
                ],
                [
                    'name' => 'Surat Keluar',
                    'data' => array_map(fn ($k) => (int) ($sk[$k] ?? 0), $dateKeys),
                ],
                [
                    'name' => 'Disposisi Surat Masuk',
                    'data' => array_map(fn ($k) => (int) ($dispSurat[$k] ?? 0), $dateKeys),
                ],
                [
                    'name' => 'Memorandum',
                    'data' => array_map(fn ($k) => (int) ($memo[$k] ?? 0), $dateKeys),
                ],
                [
                    'name' => 'Disposisi Memorandum',
                    'data' => array_map(fn ($k) => (int) ($dispMemo[$k] ?? 0), $dateKeys),
                ],
            ],
        ];
    }

    /**
     * Tren Dokumen 7 Hari Terakhir (Backward compatibility).
     */
    public function getChartTren7Hari(): array
    {
        return $this->getChartTren(7);
    }

    /**
     * Jumlah Dokumen per Jenis Berdasarkan Periode (Bar Chart).
     *
     * @param string $period 'bulan_ini' | 'bulan_lalu' | 'tahun_ini'
     */
    public function getChartDokumenJenis(string $period = 'bulan_ini'): array
    {
        $now = Carbon::now();
        $allowedPeriods = ['bulan_ini', 'bulan_lalu', 'tahun_ini'];
        if (!in_array($period, $allowedPeriods, true)) {
            $period = 'bulan_ini';
        }

        $applyPeriodFilter = function ($query) use ($period, $now) {
            if ($period === 'bulan_lalu') {
                $lastMonth = Carbon::now()->subMonth();
                return $query->whereMonth('created_at', $lastMonth->month)
                    ->whereYear('created_at', $lastMonth->year);
            }

            if ($period === 'tahun_ini') {
                return $query->whereYear('created_at', $now->year);
            }

            // default: bulan_ini
            return $query->whereMonth('created_at', $now->month)
                ->whereYear('created_at', $now->year);
        };

        $sm = $applyPeriodFilter(SuratMasuk::query())->count();
        $sk = $applyPeriodFilter(SuratKeluar::query())->count();
        $dispSurat = $applyPeriodFilter(DisposisiSuratMasuk::query())->count();
        $memo = $applyPeriodFilter(Memo::query())->count();
        $dispMemo = $applyPeriodFilter(DisposisiMemo::query())->count();

        $labels = [
            'bulan_ini' => 'Bulan Ini',
            'bulan_lalu' => 'Bulan Lalu (' . Carbon::now()->subMonth()->translatedFormat('F') . ')',
            'tahun_ini' => 'Tahun Ini (' . $now->year . ')',
        ];

        return [
            'period' => $period,
            'periodLabel' => $labels[$period] ?? 'Bulan Ini',
            'categories' => ['Surat Masuk', 'Surat Keluar', 'Disposisi Surat Masuk', 'Memorandum', 'Disposisi Memo'],
            'data' => [$sm, $sk, $dispSurat, $memo, $dispMemo],
        ];
    }

    /**
     * Aktivitas Sistem Terbaru (Limit 6 feed terbaru).
     */
    public function getAktivitasTerbaru(): Collection
    {
        return UserActivityLog::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(function (UserActivityLog $log) {
                // Resolusi icon & warna modul
                $modul = strtolower((string) $log->modul);
                $aksi = strtolower((string) $log->aksi);

                $icon = 'fas fa-info';
                $colorBg = '#f1f5f9';
                $colorText = '#475569';

                if (str_contains($modul, 'assignment') || str_contains($aksi, 'assignment')) {
                    $icon = 'fas fa-plus';
                    $colorBg = '#ecfdf5';
                    $colorText = '#10b981';
                } elseif (str_contains($modul, 'user') || str_contains($modul, 'karyawan') || str_contains($aksi, 'user')) {
                    $icon = 'fas fa-user-plus';
                    $colorBg = '#eff6ff';
                    $colorText = '#2563eb';
                } elseif (str_contains($modul, 'jabatan')) {
                    $icon = 'fas fa-building';
                    $colorBg = '#f5f3ff';
                    $colorText = '#8b5cf6';
                } elseif (str_contains($modul, 'surat') || str_contains($aksi, 'surat')) {
                    $icon = 'fas fa-file-invoice';
                    $colorBg = '#fffbeb';
                    $colorText = '#f59e0b';
                } elseif (str_contains($modul, 'memo') || str_contains($modul, 'disposisi')) {
                    $icon = 'fas fa-comments';
                    $colorBg = '#e0e7ff';
                    $colorText = '#4f46e5';
                } elseif (str_contains($modul, 'backup')) {
                    $icon = 'fas fa-database';
                    $colorBg = '#f1f5f9';
                    $colorText = '#475569';
                }

                $actor = $log->nama_karyawan_snapshot ?: 'Sistem';
                $title = trim($actor . ' ' . $log->aksi);
                $desc = $log->deskripsi ?: ($log->modul . ' - ' . $log->aksi);

                return [
                    'time' => $log->created_at ? $log->created_at->format('H:i') : '-',
                    'title' => $title,
                    'sub' => $desc,
                    'icon' => $icon,
                    'bg' => $colorBg,
                    'color' => $colorText,
                ];
            });
    }

    /**
     * 5 Item Perlu Perhatian (Integritas Data Sistem).
     */
    public function getPerluPerhatian(): array
    {
        $now = Carbon::now();

        // 1. Assignment tanpa User
        $assignmentTanpaUser = JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereNull('karyawan_id')
            ->count();

        // 2. User tanpa Assignment aktif
        $userTanpaAssignment = Karyawan::query()
            ->where('status_id', 1)
            ->whereDoesntHave('jabatanAssignments', function ($q): void {
                $q->where('status', JabatanAssignment::STATUS_AKTIF);
            })
            ->count();

        // 3. Assignment akan berakhir (< 30 hari)
        $assignmentAkanBerakhir = JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereNotNull('selesai_at')
            ->whereBetween('selesai_at', [$now, $now->copy()->addDays(30)])
            ->count();

        // 4. Jabatan tanpa Assignment
        $jabatanTanpaAssignment = Jabatan::query()
            ->where('status_id', 1)
            ->whereDoesntHave('assignments', function ($q): void {
                $q->where('status', JabatanAssignment::STATUS_AKTIF);
            })
            ->count();

        // 5. Data master tidak lengkap (User aktif tanpa NIK atau tanpa jabatan)
        $dataMasterRumpang = Karyawan::query()
            ->where('status_id', 1)
            ->where(function ($q): void {
                $q->whereNull('nik')
                    ->orWhere('nik', '')
                    ->orWhereNull('jabatan_id');
            })
            ->count();

        // Total hanya menghitung isu operasional riil yang memerlukan tindakan admin
        $total = $assignmentTanpaUser + $userTanpaAssignment + $assignmentAkanBerakhir + $dataMasterRumpang;

        return [
            'total' => $total,
            'assignment_tanpa_user' => $assignmentTanpaUser,
            'user_tanpa_assignment' => $userTanpaAssignment,
            'assignment_akan_berakhir' => $assignmentAkanBerakhir,
            'jabatan_tanpa_assignment' => $jabatanTanpaAssignment,
            'data_master_rumpang' => $dataMasterRumpang,
        ];
    }

    /**
     * Breakdown Status Assignment Jabatan (Donut Chart).
     */
    public function getStatusAssignment(): array
    {
        $now = Carbon::now();

        $total = JabatanAssignment::query()->count();

        // Aktif & belum berakhir & ada user
        $aktif = JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereNotNull('karyawan_id')
            ->where(function ($q) use ($now): void {
                $q->whereNull('selesai_at')->orWhere('selesai_at', '>=', $now);
            })
            ->count();

        // Akan berakhir dalam 30 hari
        $akanBerakhir = JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereNotNull('selesai_at')
            ->whereBetween('selesai_at', [$now, $now->copy()->addDays(30)])
            ->count();

        // Sudah berakhir
        $sudahBerakhir = JabatanAssignment::query()
            ->where(function ($q) use ($now): void {
                $q->where('status', '!=', JabatanAssignment::STATUS_AKTIF)
                    ->orWhere(function ($sub) use ($now): void {
                        $sub->whereNotNull('selesai_at')->where('selesai_at', '<', $now);
                    });
            })
            ->count();

        // Tanpa User (status aktif tapi karyawan_id null)
        $tanpaUser = JabatanAssignment::query()
            ->where('status', JabatanAssignment::STATUS_AKTIF)
            ->whereNull('karyawan_id')
            ->count();

        $calcPct = fn ($val) => $total > 0 ? (int) round(($val / $total) * 100) : 0;

        return [
            'total' => $total,
            'aktif' => $aktif,
            'aktif_pct' => $calcPct($aktif),
            'akan_berakhir' => $akanBerakhir,
            'akan_berakhir_pct' => $calcPct($akanBerakhir),
            'sudah_berakhir' => $sudahBerakhir,
            'sudah_berakhir_pct' => $calcPct($sudahBerakhir),
            'tanpa_user' => $tanpaUser,
            'tanpa_user_pct' => $calcPct($tanpaUser),
            'series' => [$aktif, $akanBerakhir, $sudahBerakhir, $tanpaUser],
        ];
    }

    /**
     * Ringkasan 8 Master Data Sistem.
     */
    public function getMasterDataSummary(): array
    {
        return [
            'direktorat' => Direktorat::query()->count(),
            'level_jabatan' => LevelJabatan::query()->count(),
            'jabatan' => Jabatan::query()->count(),
            'kode_jabatan' => KodeJabatan::query()->count(),
            'perintah_disposisi' => PerintahDisposisi::query()->count(),
            'kode_naskah' => KodeNaskah::query()->count(),
            'klasifikasi_arsip' => KlasifikasiArsip::query()->count(),
            'user' => Karyawan::query()->count(),
        ];
    }

    /**
     * Data Monitoring Keamanan & Alarm Percobaan Akses Sistem.
     */
    public function getSecurityMonitoringData(): array
    {
        $today = Carbon::today();
        $windowMinutes = 60;
        $windowStart = now()->subMinutes($windowMinutes)->timestamp;

        // Login Gagal Hari Ini
        $failedLoginsToday = UserActivityLog::query()
            ->where('modul', 'Auth')
            ->where('is_success', false)
            ->whereDate('created_at', $today)
            ->count();

        // Login Berhasil Hari Ini
        $successLoginsToday = UserActivityLog::query()
            ->where('modul', 'Auth')
            ->where('aksi', 'Login')
            ->where('is_success', true)
            ->whereDate('created_at', $today)
            ->count();

        // Total User Online (1 jam terakhir)
        $totalOnline = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $windowStart)
            ->distinct('user_id')
            ->count('user_id');

        // Log Autentikasi / Percobaan Akses Terbaru (5 Terakhir)
        $recentAuthLogs = UserActivityLog::query()
            ->where('modul', 'Auth')
            ->latest('id')
            ->take(5)
            ->get();

        // Tentukan Status Alarm Keamanan
        if ($failedLoginsToday >= 10) {
            $alarmStatus = 'BAHAYA';
            $alarmBadgeClass = 'danger';
            $alarmMessage = 'Terdeteksi ' . $failedLoginsToday . ' kali percobaan login gagal hari ini. Harap periksa log aktivitas!';
        } elseif ($failedLoginsToday >= 3) {
            $alarmStatus = 'SIAGA';
            $alarmBadgeClass = 'warning';
            $alarmMessage = 'Terdeteksi ' . $failedLoginsToday . ' kali percobaan login gagal hari ini.';
        } else {
            $alarmStatus = 'AMAN';
            $alarmBadgeClass = 'success';
            $alarmMessage = 'Sistem beroperasi normal. Tidak ada anomali atau ancaman keamanan terdeteksi.';
        }

        return [
            'status' => $alarmStatus,
            'badge_class' => $alarmBadgeClass,
            'message' => $alarmMessage,
            'failed_logins_today' => $failedLoginsToday,
            'success_logins_today' => $successLoginsToday,
            'total_online' => $totalOnline,
            'recent_auth_logs' => $recentAuthLogs,
        ];
    }
}
