<?php

namespace App\Http\Controllers;

use App\Models\DashboardAlert;
use App\Models\Jabatan\Jabatan;
use App\Models\JabatanAssignment;
use App\Models\Karyawan;
use App\Services\Monitoring\SuperadminMonitoringService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SuperAdminController extends Controller
{
    public function index(Request $request, SuperadminMonitoringService $monitoringService): View
    {
        $days = (int) $request->get('days', 7);
        $period = (string) $request->get('period', 'bulan_ini');

        $monitoringData = $monitoringService->getDashboardData();

        if ($request->has('days')) {
            $monitoringData['chartTren7Hari'] = $monitoringService->getChartTren($days);
        }
        if ($request->has('period')) {
            $monitoringData['chartDokumenJenis'] = $monitoringService->getChartDokumenJenis($period);
        }

        $dashboardAlerts = DashboardAlert::query()
            ->with('creator.jabatan')
            ->activeForDisplay()
            ->get();

        return view('superadmin.superadmin', [
            ...$monitoringData,
            'dashboardAlerts' => $dashboardAlerts,
            'selectedDays' => $days,
            'selectedPeriod' => $period,
        ]);
    }

    public function chartTren(Request $request, SuperadminMonitoringService $monitoringService)
    {
        $days = (int) $request->get('days', 7);
        return response()->json($monitoringService->getChartTren($days));
    }

    public function chartJenis(Request $request, SuperadminMonitoringService $monitoringService)
    {
        $period = (string) $request->get('period', 'bulan_ini');
        return response()->json($monitoringService->getChartDokumenJenis($period));
    }

    public function manage(SuperadminMonitoringService $monitoringService): View
    {
        $baseMaster = $monitoringService->getMasterDataSummary();

        $kuotaMemoCount = \App\Models\KuotaBackdate\KuotaMemorandum::query()->count();
        $kuotaSkCount = \App\Models\KuotaBackdate\KuotaSuratKeluar::query()->count();
        $kuotaSmCount = \App\Models\KuotaBackdate\KuotaSuratMasuk::query()->count();
        $kuotaHistoryCount = \App\Models\KuotaBackdate\HistoryKuotaBackdate::query()->count();

        $masterData = array_merge($baseMaster, [
            'hirarki' => \App\Models\Hirarki::query()->count(),
            'assignment' => \App\Models\JabatanAssignment::query()->where('status', \App\Models\JabatanAssignment::STATUS_AKTIF)->count(),
            'assignment_type' => \App\Models\AssignmentType::query()->count(),
            'hak_akses' => \App\Models\Level::query()->count(),
            'sifat_agenda' => \App\Models\SifatAgenda\SifatAgenda::query()->count(),
            'format_surat' => \App\Models\FormatSurat::query()->count(),
            'kop_surat' => \App\Models\KopSurat::query()->count(),
            'kuota_memo' => $kuotaMemoCount,
            'kuota_surat_keluar' => $kuotaSkCount,
            'kuota_surat_masuk' => $kuotaSmCount,
            'kuota_history' => $kuotaHistoryCount,
        ]);

        $totalData = ($masterData['direktorat'] ?? 0)
            + ($masterData['level_jabatan'] ?? 0)
            + ($masterData['jabatan'] ?? 0)
            + ($masterData['hirarki'] ?? 0)
            + ($masterData['user'] ?? 0)
            + ($masterData['assignment'] ?? 0)
            + ($masterData['assignment_type'] ?? 0)
            + ($masterData['kode_jabatan'] ?? 0)
            + ($masterData['kode_naskah'] ?? 0)
            + ($masterData['klasifikasi_arsip'] ?? 0)
            + ($masterData['perintah_disposisi'] ?? 0)
            + ($masterData['sifat_agenda'] ?? 0)
            + ($masterData['format_surat'] ?? 0)
            + ($masterData['kop_surat'] ?? 0)
            + ($masterData['kuota_memo'] ?? 0)
            + ($masterData['kuota_surat_keluar'] ?? 0)
            + ($masterData['kuota_surat_masuk'] ?? 0);

        $pengkinianSettingPath = storage_path('app/settings/pengkinian_data.json');
        $isPengkinianActive = false;
        if (file_exists($pengkinianSettingPath)) {
            $settingData = json_decode((string) file_get_contents($pengkinianSettingPath), true);
            $isPengkinianActive = (bool) ($settingData['is_active'] ?? false);
        }

        $suaraSettingPath = public_path('notifikasi/suara_setting.json');
        $defaultSuara = 'arpeggio_harmoni';
        if (file_exists($suaraSettingPath)) {
            $suaraData = json_decode((string) file_get_contents($suaraSettingPath), true);
            $defaultSuara = $suaraData['default_suara'] ?? 'arpeggio_harmoni';
        }

        $soundLabels = [
            'mute' => 'Tanpa Suara',
            'arpeggio_harmoni' => 'Arpeggio Harmoni',
            'chime_elegan' => 'Chime Elegan',
            'glass_ping' => 'Glass Ping',
            'marimba_pop' => 'Marimba Pop',
            'crystal_bell' => 'Crystal Bell',
            'gentle_harp' => 'Gentle Harp',
            'radar_pulse' => 'Radar Pulse',
            'digital_blip' => 'Digital Blip',
            'warm_calypso' => 'Warm Calypso',
            'classic_desk_bell' => 'Classic Desk Bell',
        ];

        $versionService = app(\App\Services\SystemVersionService::class);
        $footerData = $versionService->getFooterData();

        return view('superadmin.dashboard', [
            'masterData' => $masterData,
            'totalData' => $totalData,
            'totalModul' => 20,
            'isPengkinianActive' => $isPengkinianActive,
            'defaultSuara' => $defaultSuara,
            'defaultSuaraLabel' => $soundLabels[$defaultSuara] ?? $defaultSuara,
            'currentAppVersion' => $footerData['app_version'],
        ]);
    }

    public function pengkinianKontakIndex(): View
    {
        $pengkinianSettingPath = storage_path('app/settings/pengkinian_data.json');
        $settingData = [];
        $isActive = false;

        if (file_exists($pengkinianSettingPath)) {
            $settingData = json_decode((string) file_get_contents($pengkinianSettingPath), true) ?? [];
            $isActive = (bool) ($settingData['is_active'] ?? false);
        }

        $totalKaryawanAktif = Karyawan::where('status_id', 1)->count();
        $dummyHpCount = Karyawan::where('status_id', 1)
            ->where(function ($query) {
                $query->whereNull('no_hp')
                    ->orWhere('no_hp', '')
                    ->orWhere('no_hp', '0');
            })
            ->count();
        $verifiedCount = max(0, $totalKaryawanAktif - $dummyHpCount);

        return view('superadmin.pengkinian-kontak.index', [
            'isActive' => $isActive,
            'settingData' => $settingData,
            'totalKaryawanAktif' => $totalKaryawanAktif,
            'dummyHpCount' => $dummyHpCount,
            'verifiedCount' => $verifiedCount,
        ]);
    }

    public function pengkinianKontakToggle(Request $request)
    {
        $dir = storage_path('app/settings');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filePath = $dir . '/pengkinian_data.json';
        $current = false;
        if (file_exists($filePath)) {
            $data = json_decode((string) file_get_contents($filePath), true);
            $current = (bool) ($data['is_active'] ?? false);
        }

        $newStatus = ! $current;
        file_put_contents($filePath, json_encode([
            'is_active' => $newStatus,
            'updated_at' => now()->toIso8601String(),
            'updated_by' => auth()->user()?->nama_karyawan ?? 'Superadmin',
        ], JSON_PRETTY_PRINT));

        $statusText = $newStatus ? 'diaktifkan (Auto pop-up aktif di dashboard pegawai).' : 'dinonaktifkan.';

        return back()->with('success', 'Fitur pop-up Pengkinian & Verifikasi Kontak berhasil ' . $statusText);
    }

    public function perluPerhatian(Request $request, SuperadminMonitoringService $monitoringService): View
    {
        $counts = $monitoringService->getPerluPerhatian();
        $kategori = (string) $request->query('kategori', 'semua');
        $validCategories = [
            'semua',
            'jabatan_tanpa_assignment',
            'assignment_tanpa_user',
            'user_tanpa_assignment',
            'assignment_akan_berakhir',
            'data_master_rumpang',
        ];

        if (!in_array($kategori, $validCategories, true)) {
            $kategori = 'semua';
        }

        $items = null;
        $now = Carbon::now();

        switch ($kategori) {
            case 'jabatan_tanpa_assignment':
                $items = Jabatan::query()
                    ->where('status_id', 1)
                    ->whereDoesntHave('assignments', function ($q): void {
                        $q->where('status', JabatanAssignment::STATUS_AKTIF);
                    })
                    ->with(['direktorat', 'levelJabatan'])
                    ->orderBy('nama_jabatan')
                    ->get();
                break;

            case 'assignment_tanpa_user':
                $items = JabatanAssignment::query()
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->whereNull('karyawan_id')
                    ->with(['jabatan.direktorat', 'assignmentType'])
                    ->orderByDesc('id')
                    ->get();
                break;

            case 'user_tanpa_assignment':
                $items = Karyawan::query()
                    ->where('status_id', 1)
                    ->whereDoesntHave('jabatanAssignments', function ($q): void {
                        $q->where('status', JabatanAssignment::STATUS_AKTIF);
                    })
                    ->with('status')
                    ->orderByDesc('id_karyawan')
                    ->get();
                break;

            case 'assignment_akan_berakhir':
                $items = JabatanAssignment::query()
                    ->where('status', JabatanAssignment::STATUS_AKTIF)
                    ->whereNotNull('selesai_at')
                    ->whereBetween('selesai_at', [$now, $now->copy()->addDays(30)])
                    ->with(['karyawan', 'jabatan.direktorat', 'assignmentType'])
                    ->orderBy('selesai_at')
                    ->get();
                break;

            case 'data_master_rumpang':
                $items = Karyawan::query()
                    ->where('status_id', 1)
                    ->where(function ($q): void {
                        $q->whereNull('nik')
                            ->orWhere('nik', '')
                            ->orWhereNull('jabatan_id');
                    })
                    ->with(['jabatan', 'status'])
                    ->orderByDesc('id_karyawan')
                    ->get();
                break;

            case 'semua':
            default:
                if (($counts['jabatan_tanpa_assignment'] ?? 0) > 0) {
                    $items = Jabatan::query()
                        ->where('status_id', 1)
                        ->whereDoesntHave('assignments', function ($q): void {
                            $q->where('status', JabatanAssignment::STATUS_AKTIF);
                        })
                        ->with(['direktorat', 'levelJabatan'])
                        ->orderBy('nama_jabatan')
                        ->get();
                }
                break;
        }

        return view('superadmin.perlu-perhatian.index', [
            'counts' => $counts,
            'kategori' => $kategori,
            'items' => $items,
        ]);
    }

    /**
     * Halaman Pengaturan Suara Notifikasi Global Sistem (Superadmin)
     */
    public function suaraNotifikasiIndex(): View
    {
        $filePath = public_path('notifikasi/suara_setting.json');
        $settingData = [
            'default_suara' => 'arpeggio_harmoni',
            'user_preferences' => [],
        ];

        if (file_exists($filePath)) {
            $data = json_decode((string) file_get_contents($filePath), true);
            if (is_array($data)) {
                $settingData = array_merge($settingData, $data);
            }
        }

        $currentDefault = $settingData['default_suara'] ?? 'arpeggio_harmoni';
        $userPrefs = $settingData['user_preferences'] ?? [];
        $totalUserCustom = count($userPrefs);
        $totalKaryawanAktif = Karyawan::where('status_id', 1)->count();
        $totalUserDefault = max(0, $totalKaryawanAktif - $totalUserCustom);

        $daftarPilihanSuara = [
            'mute' => ['label' => 'Tanpa Suara (Mute)', 'desc' => 'Hanya indikator visual tanpa efek suara', 'icon' => 'fas fa-volume-mute text-secondary'],
            'arpeggio_harmoni' => ['label' => 'Arpeggio Harmoni (Default)', 'desc' => 'Harmoni 4 nada A-Mayor hangat dan profesional', 'icon' => 'fas fa-music text-primary'],
            'chime_elegan' => ['label' => 'Chime Elegan', 'desc' => 'Duo-tone lembut dan jernih', 'icon' => 'fas fa-bell text-info'],
            'glass_ping' => ['label' => 'Glass Ping', 'desc' => 'Dentang kaca tunggal frekuensi tinggi bersih', 'icon' => 'fas fa-tint text-primary'],
            'marimba_pop' => ['label' => 'Marimba Pop', 'desc' => 'Ketukan marimba hangat 3 nada ramah', 'icon' => 'fas fa-drum text-warning'],
            'crystal_bell' => ['label' => 'Crystal Bell', 'desc' => 'Genta kristal ganda resonansi jernih', 'icon' => 'fas fa-gem text-info'],
            'gentle_harp' => ['label' => 'Gentle Harp', 'desc' => 'Petikan harpa lembut beruntun tenang', 'icon' => 'fas fa-feather-alt text-success'],
            'radar_pulse' => ['label' => 'Radar Pulse', 'desc' => 'Dua denyut radar tegas dan tanggap', 'icon' => 'fas fa-satellite-dish text-primary'],
            'digital_blip' => ['label' => 'Digital Blip', 'desc' => 'Sapuan nada futuristik modern', 'icon' => 'fas fa-microchip text-indigo'],
            'warm_calypso' => ['label' => 'Warm Calypso', 'desc' => 'Arpeggio 4 nada riang bersemangat', 'icon' => 'fas fa-sun text-warning'],
            'classic_desk_bell' => ['label' => 'Classic Desk Bell', 'desc' => 'Lonceng meja resepsionis klasik', 'icon' => 'fas fa-concierge-bell text-danger'],
        ];

        return view('superadmin.suara-notifikasi.index', [
            'currentDefault' => $currentDefault,
            'daftarPilihanSuara' => $daftarPilihanSuara,
            'totalUserCustom' => $totalUserCustom,
            'totalUserDefault' => $totalUserDefault,
            'totalKaryawanAktif' => $totalKaryawanAktif,
            'settingData' => $settingData,
        ]);
    }

    /**
     * Simpan Perubahan Suara Default Notifikasi Global
     */
    public function suaraNotifikasiUpdate(Request $request)
    {
        $validSounds = [
            'mute',
            'arpeggio_harmoni',
            'chime_elegan',
            'glass_ping',
            'marimba_pop',
            'crystal_bell',
            'gentle_harp',
            'radar_pulse',
            'digital_blip',
            'warm_calypso',
            'classic_desk_bell',
        ];

        $soundKey = $request->input('default_suara');
        if (! $soundKey || ! in_array($soundKey, $validSounds, true)) {
            return back()->with('error', 'Pilihan suara notifikasi tidak valid.');
        }

        $dir = public_path('notifikasi');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filePath = $dir . '/suara_setting.json';
        $settingData = [
            'default_suara' => 'arpeggio_harmoni',
            'user_preferences' => [],
        ];

        if (file_exists($filePath)) {
            $existing = json_decode((string) file_get_contents($filePath), true);
            if (is_array($existing)) {
                $settingData = array_merge($settingData, $existing);
            }
        }

        $settingData['default_suara'] = $soundKey;
        $settingData['updated_at'] = now()->toIso8601String();
        $settingData['updated_by'] = auth()->user()?->nama_karyawan ?? 'Superadmin';

        file_put_contents($filePath, json_encode($settingData, JSON_PRETTY_PRINT));

        return back()->with('success', 'Suara default notifikasi global sistem berhasil diperbarui.');
    }
}
