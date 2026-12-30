<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <style>
        .sidebar .nav-header.sidebar-section-header {
            margin: 1rem -0.5rem 0.75rem;
            padding: 0.7rem 1rem;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.9);
            border-top: 1px solid rgba(255, 255, 255, 0.16);
            border-bottom: 1px solid rgba(255, 255, 255, 0.16);
        }
    </style>

    @php
    $suratMasukCount = $suratMasukCount ?? 0;
    $suratDisposisiMasukCount = $suratDisposisiMasukCount ?? 0;
    $suratTembusanMasukCount = $suratTembusanMasukCount ?? 0;
    $suratTembusanDisposisiCount = $suratTembusanDisposisiCount ?? 0;
    $memorandumMasukCount = $memorandumMasukCount ?? 0;
    $memorandumTembusanCount = $memorandumTembusanCount ?? 0;
    $memorandumTembusanDisposisiCount = $memorandumTembusanDisposisiCount ?? 0;
    $memorandumDisposisiMasukCount = $memorandumDisposisiMasukCount ?? 0;
    $draftCount = $memoDraftCount ?? 0;
    $revisiCount = $pendingRevisi ?? 0;
    $persetujuanCount = $memoPersetujuanCount ?? 0;
    $finalisasiCount = $memoFinalisasiCount ?? 0;
    $ndDraftCount = $ndDraftCount ?? 0;
    $ndRevisiCount = $ndRevisiCount ?? 0;
    $ndPersetujuanCount = $ndPersetujuanCount ?? 0;
    $ndFinalisasiCount = $ndFinalisasiCount ?? 0;
    $ndMasukCount = $ndMasukCount ?? 0;
    $ndTembusanCount = $ndTembusanCount ?? 0;
    $ndDisposisiMasukCount = $ndDisposisiMasukCount ?? 0;
    $ndMainMenuCount = $ndMasukCount + $ndTembusanCount + $ndDisposisiMasukCount;
    $ndDraftSidebarCount = $ndDraftCount + $ndRevisiCount;
    $ndSidebarCount = $ndDraftSidebarCount + $ndPersetujuanCount + $ndFinalisasiCount;
    $suratKeluarDraftCount = $suratKeluarDraftCount ?? 0;
    $suratTugasDraftCount = $suratTugasDraftCount ?? 0;
    $suratTugasPersetujuanCount = $suratTugasPersetujuanCount ?? 0;
    $suratTugasFinalisasiCount = $suratTugasFinalisasiCount ?? 0;
    $suratTugasStatusCount = $suratTugasStatusCount ?? 0;
    $suratKeluarRevisiCount = $suratKeluarRevisiCount ?? 0;
    $suratKeluarPersetujuanCount = $suratKeluarPersetujuanCount ?? 0;
    $suratKeluarFinalisasiCount = $suratKeluarFinalisasiCount ?? 0;
    $suratMainMenuCount = $suratMasukCount + $suratDisposisiMasukCount + $suratTembusanMasukCount + $suratTembusanDisposisiCount;
    $memorandumMainMenuCount =
    $memorandumMasukCount +
    $memorandumTembusanCount +
    $memorandumTembusanDisposisiCount +
    $memorandumDisposisiMasukCount;
    $draftSidebarCount = $draftCount + $revisiCount;
    $memoSidebarCount = $draftSidebarCount + $persetujuanCount + $finalisasiCount;
    $suratKeluarDraftRevisiSidebarCount = $suratKeluarDraftCount + $suratKeluarRevisiCount;
    $suratTugasDraftSidebarCount = $suratTugasDraftCount;
    $suratTugasSidebarCount = $suratTugasDraftCount + $suratTugasPersetujuanCount + $suratTugasFinalisasiCount;
    $suratKeluarSidebarCount =
    $suratKeluarDraftRevisiSidebarCount +
    $suratKeluarPersetujuanCount +
    $suratKeluarFinalisasiCount;
    $kotakProsesCount = $memoSidebarCount + $ndSidebarCount + $suratKeluarSidebarCount + $suratTugasSidebarCount;
    $showKotakProses = $memoSidebarCount > 0;
    $showKotakMemo = $draftSidebarCount > 0 || $persetujuanCount > 0 || $finalisasiCount > 0;
    $suratKeluarContext = $suratKeluarContext ?? null;
    $suratKeluarStage = $suratKeluarStage ?? null;
    $isDisposisiMasukFromSuratMasuk = request()->routeIs('surat.disposisi.masuk.create')
        && request()->input('workflow_context', 'surat_masuk') === 'surat_masuk';
    $isDisposisiMasukFromTembusanMasuk = request()->routeIs('surat.disposisi.masuk.create')
        && request()->input('workflow_context') === 'tembusan_surat_masuk';
    $isDisposisiMasukFromTembusanDisposisi = request()->routeIs('surat.disposisi.masuk.create')
        && request()->input('workflow_context') === 'tembusan_disposisi';

    if (is_null($suratKeluarContext) && request()->is('kotakproses/*')) {
    $suratKeluarContext = 'kotakproses';
    }

    if (is_null($suratKeluarStage) && isset($surat) && $surat instanceof \App\Models\SuratKeluar) {
    $suratKeluarStage = match ($surat->status_surat) {
    'draft', 'revisi' => 'draft',
    'menunggu_persetujuan' => 'menunggu_persetujuan',
    'menunggu_penandatangan', 'menunggu_ttd', 'menunggu_ttd_asli' => 'menunggu_ttd',
    'selesai', 'batal', 'dibatalkan' => 'selesai',
    default => null,
    };
    }

    $isSuratKeluarDraftStage = in_array($suratKeluarStage, ['draft', 'revisi'], true);
    $isSuratKeluarPersetujuanStage = $suratKeluarStage === 'menunggu_persetujuan';
    $isSuratKeluarFinalisasiStage = $suratKeluarStage === 'menunggu_ttd';
    $isSuratKeluarStatusStage = in_array($suratKeluarStage, ['selesai', 'batal'], true);

    $isMemoWorkflow =
    request()->is('memorandum/pemeriksa*') ||
    request()->is('memorandum/penandatangan*') ||
    request()->is('memorandum/status*') ||
    request()->routeIs('memorandum.pemeriksa*') ||
    request()->routeIs('memorandum.persetujuan.show') ||
    request()->routeIs('memorandum.penandatangan*') ||
    request()->routeIs('memorandum.finalisasi.show') ||
    request()->routeIs('memorandum.status*');

    $isNotaDinasWorkflow =
    request()->is('nota-dinas/pemeriksa*') ||
    request()->is('nota-dinas/penandatangan*') ||
    request()->is('nota-dinas/status*') ||
    request()->routeIs('nota-dinas.pemeriksa*') ||
    request()->routeIs('nota-dinas.persetujuan.show') ||
    request()->routeIs('nota-dinas.penandatangan*') ||
    request()->routeIs('nota-dinas.finalisasi.show') ||
    request()->routeIs('nota-dinas.status*');

    $isNdFromMenu = request()->routeIs('naskah-dinas.kotakproses.show') && in_array(request('from'), ['masuk', 'tembusan', 'keluar'], true);
    $isNdKotakProsesRoute = request()->routeIs('naskah-dinas.kotakproses.*') && ! $isNdFromMenu;
    $isKotakprosesActive = (request()->is('kotakproses/*') || $isMemoWorkflow || $isNotaDinasWorkflow || $isNdKotakProsesRoute) && $suratKeluarContext !== 'surat';

    $isKotakMemoActive = request()->is('kotakproses/memorandum*') || $isMemoWorkflow;
    $isKotakNotaDinasActive = request()->is('kotakproses/nota-dinas*') || $isNotaDinasWorkflow || $isNdKotakProsesRoute;
    $isNotaDinasMenuActive = (request()->routeIs('nota-dinas.*') || request()->routeIs('naskah-dinas.menu.*') || request()->routeIs('naskah-dinas.disposisi.*') || $isNdFromMenu) && ! $isNotaDinasWorkflow;
    $isKotakSuratKeluarActive = request()->is('kotakproses/suratkeluar*') && $suratKeluarContext !== 'surat';
    $isKotakSuratTugasActive = request()->routeIs('kotakproses.surattugas.*');
    $isSuratKeluarSuratActive =
    request()->routeIs('surat.keluar*') ||
    ($suratKeluarContext === 'surat' && request()->routeIs('kotakproses.suratkeluar.show'));

    $isSuratActive = request()->routeIs('surat.*') || $isSuratKeluarSuratActive;
    $isMemoCreatePage = request()->routeIs('memorandum.disposisi.memo.create');
    $memoCreateFrom = (string) request()->query('from', '');
    if ($isMemoCreatePage && $memoCreateFrom === '') {
        $memoCreateFrom = request()->query('source') === 'tembusan'
            ? 'tembusan'
            : 'memorandum_masuk';
    }
    $memoDetailContext = (string) request()->query('context', '');
    $isMemoMasukActive = request()->routeIs('memorandum.masuk*')
        || ($isMemoCreatePage && $memoCreateFrom === 'memorandum_masuk');
    $isMemoTembusanActive = (request()->routeIs('memorandum.tembusan') || request()->routeIs('memorandum.tembusan.show'))
        || ($isMemoCreatePage && $memoCreateFrom === 'tembusan');
    $isMemoDisposisiMasukActive = request()->routeIs('memorandum.disposisi.masuk*')
        || (request()->routeIs('memorandum.disposisi.detail.show') && $memoDetailContext !== 'keluar')
        || ($isMemoCreatePage && $memoCreateFrom === 'disposisi_masuk');
    $isMemoDisposisiKeluarActive = request()->routeIs('memorandum.disposisi.keluar*')
        || (request()->routeIs('memorandum.disposisi.detail.show') && $memoDetailContext === 'keluar');
    $isMemoTembusanDisposisiActive = request()->routeIs('memorandum.tembusan.disposisi*')
        || ($isMemoCreatePage && $memoCreateFrom === 'tembusan_disposisi');
    $isMemoMenuActive =
    $isMemoMasukActive ||
    request()->routeIs('memorandum.keluar*') ||
    $isMemoTembusanActive ||
    $isMemoDisposisiMasukActive ||
    $isMemoDisposisiKeluarActive ||
    $isMemoTembusanDisposisiActive ||
    $isMemoCreatePage;
    $isDirektoratActive = request()->routeIs('direktorat.*');
    $isLevelJabatanActive = request()->routeIs('level-jabatan.*');
    $isJabatanActive = request()->routeIs('jabatan.*');
    $isJabatanAssignmentActive = request()->routeIs('superadmin.jabatan-assignment.*');
    $isAssignmentTypeActive = request()->routeIs('superadmin.assignment-type.*');
    $isHirarkiActive = request()->routeIs('superadmin.hirarki.*');
    $isKodeJabatanActive = request()->routeIs('kode-jabatan.*');
    $isPerintahDisposisiActive = request()->routeIs('perintah-disposisi.*');
    $isKodeNaskahActive = request()->routeIs('kode-naskah.*');
    $isKlasifikasiArsipActive = request()->routeIs('klasifikasi-arsip.*');
    $isSifatAgendaActive = request()->routeIs('sifat-agenda.*');
    $isFormatSuratActive = request()->routeIs('superadmin.format-surat.*');
    $isDashboardAlertsActive = request()->routeIs('superadmin.dashboard-alerts.*');
    $isKaryawanActive = request()->routeIs('superadmin.karyawan.*');
    $isHakAksesActive = request()->routeIs('superadmin.hak-akses.*');
    $isWorkflowActive = request()->routeIs('superadmin.workflow.*');
    $isAksesMenuConceptActive = request()->routeIs('superadmin.akses-menu.*');
    $isMonitoringLoginActive = request()->routeIs('superadmin.monitoring-login.*');
    $isActivityLogActive = request()->routeIs('superadmin.activity-log.*');
    $isMonitoringMenuActive = $isMonitoringLoginActive || $isActivityLogActive;
    $isBatalActive = request()->routeIs('batal.*');
    $isArsipActive = request()->routeIs('arsip.*');
    $isArsipTesSipadiActive = request()->routeIs('arsip.sipadi*') || request()->routeIs('arsip-tes.sipadi*');
    $isArsipTesLegacyActive = request()->routeIs('arsip-tes.legacy-nadira');
    $isArsipTesActive = $isArsipTesSipadiActive || $isArsipTesLegacyActive;
    $isKuotaBackdateMemorandumActive = request()->routeIs('kuota-backdate.memorandum.*');
    $isKuotaBackdateSuratKeluarActive = request()->routeIs('kuota-backdate.surat-keluar.*');
    $isKuotaBackdateSuratMasukActive = request()->routeIs('kuota-backdate.surat-masuk.*');
    $isKuotaBackdateHistoryActive = request()->routeIs('kuota-backdate.history.*');
    $isKuotaBackdateActive =
    $isKuotaBackdateMemorandumActive ||
    $isKuotaBackdateSuratKeluarActive ||
    $isKuotaBackdateSuratMasukActive ||
    $isKuotaBackdateHistoryActive;
    $isDashboardActive =
    request()->routeIs('dashboard') ||
    request()->routeIs('superadmin.dashboard') ||
    request()->routeIs('superadmin.manage');
    $currentUser = auth()->user();
    $currentUserWithLvJabatan = auth()->check() ? $currentUser?->loadMissing('lvjabatan') : null;
    $isBod4RestrictedRekam = $currentUserWithLvJabatan instanceof \App\Models\Karyawan
        && trim((string) optional($currentUserWithLvJabatan->lvjabatan)->nama_lvjabatan) === 'Bod-4';
    $canAccessRekamSuratMasuk = $currentUserWithLvJabatan instanceof \App\Models\Karyawan
        && $currentUserWithLvJabatan->canAccessRekamSuratMasuk();
    $rekamRestrictionTitle = 'Akses Rekam tidak tersedia untuk level Bod-4';

    $moduleLifecycle = app(\App\Services\ModuleLifecycleService::class);
    $canCreateNotaDinas = $moduleLifecycle->canCreate('nota_dinas');
    $canCreateMemorandum = $moduleLifecycle->canCreate('memorandum');
    $canCreateSuratTugas = $moduleLifecycle->canCreate('surat_tugas');
    $canCreateSuratKeluar = $moduleLifecycle->canCreate('surat_keluar');
    $canCreateSuratMasuk = $moduleLifecycle->canCreate('surat_masuk');
    $showNotaDinasMenu = $moduleLifecycle->isVisibleInSidebar('nota_dinas');
    $showMemorandumMenu = $moduleLifecycle->isVisibleInSidebar('memorandum');
    $showSuratTugasMenu = $moduleLifecycle->isVisibleInSidebar('surat_tugas');
    $showSuratKeluarMenu = $moduleLifecycle->isVisibleInSidebar('surat_keluar');
    $showSuratMasukMenu = $moduleLifecycle->isVisibleInSidebar('surat_masuk');
    $showSuratMenu = $showSuratKeluarMenu || $showSuratMasukMenu;
    @endphp

    @php
        $dashboardRoute = (auth()->check() && auth()->user()->hasAdminPrivileges())
            ? route('superadmin.dashboard')
            : route('dashboard');
    @endphp

    <a href="{{ $dashboardRoute }}" class="brand-link text-center">
        <img src="{{ asset('images/SiPadi_Normal_Fonts.png') }}" alt="SiPadi SHS" class="brand-logo-img">
    </a>

    <div class="sidebar" style="font-size: 13px;">
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu"
                data-accordion="true">

                <li class="nav-item">
                    <a href="{{ $dashboardRoute }}" class="nav-link {{ $isDashboardActive ? 'active' : '' }}">
                        <i class="nav-icon bi bi-speedometer2"></i>
                        <p>Dashboard</p>
                    </a>
                </li>


                @if (auth()->check() && auth()->user()->hasAdminPrivileges())
                {{-- Modul Master Data kini dikelola terpusat di "Kelola Data Master" (Pengaturan > Kelola Data Master) --}}
                {{--
                <li class="nav-header sidebar-section-header">DATABASE SISTEM</li>

                <li class="nav-item">
                    <a href="{{ route('direktorat.index') }}"
                        class="nav-link {{ $isDirektoratActive ? 'active' : '' }}">
                        <p>Direktorat</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('level-jabatan.index') }}"
                        class="nav-link {{ $isLevelJabatanActive ? 'active' : '' }}">
                        <p>Level Jabatan</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('jabatan.index') }}" class="nav-link {{ $isJabatanActive ? 'active' : '' }}">
                        <p>Master Jabatan</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('superadmin.jabatan-assignment.index') }}"
                        class="nav-link {{ $isJabatanAssignmentActive ? 'active' : '' }}">
                        <p>Assignment Jabatan</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('superadmin.assignment-type.index') }}" class="nav-link {{ $isAssignmentTypeActive ? 'active' : '' }}">
                        <p>Assignment Type</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('superadmin.hirarki.index') }}" class="nav-link {{ $isHirarkiActive ? 'active' : '' }}">
                        <p>Master Hirarki</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('superadmin.dashboard-alerts.index') }}"
                        class="nav-link {{ $isDashboardAlertsActive ? 'active' : '' }}">
                        <p>Dashboard Alerts</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('superadmin.karyawan.index') }}" class="nav-link {{ $isKaryawanActive ? 'active' : '' }}">
                        <p>Karyawan</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('kode-jabatan.index') }}"
                        class="nav-link {{ $isKodeJabatanActive ? 'active' : '' }}">
                        <p>Kode Jabatan</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('perintah-disposisi.index') }}"
                        class="nav-link {{ $isPerintahDisposisiActive ? 'active' : '' }}">
                        <p>Perintah Disposisi</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('kode-naskah.index') }}"
                        class="nav-link {{ $isKodeNaskahActive ? 'active' : '' }}">
                        <p>Kode Naskah</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('klasifikasi-arsip.index') }}"
                        class="nav-link {{ $isKlasifikasiArsipActive ? 'active' : '' }}">
                        <p>Klasifikasi Arsip</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('sifat-agenda.index') }}"
                        class="nav-link {{ $isSifatAgendaActive ? 'active' : '' }}">
                        <p>Sifat Agenda</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('superadmin.format-surat.index') }}"
                        class="nav-link {{ $isFormatSuratActive ? 'active' : '' }}">
                        <p>Format Surat</p>
                    </a>
                </li>
                --}}

                <li class="nav-header sidebar-section-header">SISTEM</li>

                {{--
                <li class="nav-item">
                    <a href="{{ route('superadmin.hak-akses.index') }}" class="nav-link {{ $isHakAksesActive ? 'active' : '' }}">
                        <p>Hak Akses Karyawan</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('superadmin.akses-menu.index') }}" class="nav-link {{ $isAksesMenuConceptActive ? 'active' : '' }}">
                        <p>Akses Menu</p>
                    </a>
                </li>

                <li class='nav-item'>
                    <a href={{ route('superadmin.workflow.index') }} @class(['nav-link', 'active' => $isWorkflowActive])>
                        <p>Workflow</p>
                    </a>
                </li>
                --}}

                <li class="nav-item {{ $isMonitoringMenuActive ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ $isMonitoringMenuActive ? 'active' : '' }}">
                        <i class="nav-icon fas fa-chart-line"></i>
                        <p>
                            Monitoring
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('superadmin.monitoring-login.index') }}"
                                class="nav-link {{ $isMonitoringLoginActive ? 'active' : '' }}">
                                <i class="nav-icon fas fa-user-clock"></i>
                                <p>User Online</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('superadmin.activity-log.index') }}"
                                class="nav-link {{ $isActivityLogActive ? 'active' : '' }}">
                                <i class="nav-icon fas fa-clipboard-list"></i>
                                <p>Log Aktivitas User</p>
                            </a>
                        </li>
                    </ul>
                </li>

                @php
                    $isKopSuratActive = request()->routeIs('superadmin.kop-surat.*');
                    $isKelolaDataMasterActive = request()->routeIs('superadmin.manage');
                    $isVersiRilisActive = request()->routeIs('superadmin.konfigurasi-sistem.*');
                    $isManajemenModulActive = request()->routeIs('superadmin.manajemen-modul.*');
                    $isSuaraNotifikasiActive = request()->routeIs('superadmin.suara-notifikasi.*');
                    $isPengkinianKontakActive = request()->routeIs('superadmin.pengkinian-kontak.*');
                    $isKonfigurasiSistemActive = $isVersiRilisActive || $isManajemenModulActive || $isSuaraNotifikasiActive || $isPengkinianKontakActive;
                    $isPengaturanActive = $isKopSuratActive || $isKelolaDataMasterActive || $isKonfigurasiSistemActive;
                @endphp
                <li class="nav-item {{ $isPengaturanActive ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ $isPengaturanActive ? 'active' : '' }}">
                        <p>
                            Pengaturan
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('superadmin.manage') }}"
                                class="nav-link {{ $isKelolaDataMasterActive ? 'active' : '' }}">
                                <p>Kelola Data Master</p>
                            </a>
                        </li>
                        @if(auth()->user()->isSuperAdmin())
                        <li class="nav-item">
                            <a href="{{ route('superadmin.kop-surat.index') }}"
                                class="nav-link {{ $isKopSuratActive ? 'active' : '' }}">
                                <p>Template Kop Surat</p>
                            </a>
                        </li>
                        <li class="nav-item has-treeview {{ $isKonfigurasiSistemActive ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $isKonfigurasiSistemActive ? 'active' : '' }}">
                                <p>
                                    Konfigurasi Sistem
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('superadmin.konfigurasi-sistem.index') }}"
                                        class="nav-link {{ $isVersiRilisActive ? 'active' : '' }}">
                                        <p>Versi Rilis</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('superadmin.manajemen-modul.index') }}"
                                        class="nav-link {{ $isManajemenModulActive ? 'active' : '' }}">
                                        <p>Manajemen Modul</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('superadmin.suara-notifikasi.index') }}"
                                        class="nav-link {{ $isSuaraNotifikasiActive ? 'active' : '' }}">
                                        <p>Notifikasi Suara</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('superadmin.pengkinian-kontak.index') }}"
                                        class="nav-link {{ $isPengkinianKontakActive ? 'active' : '' }}">
                                        <p>Pengkinian Kontak</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        @endif
                    </ul>
                </li>
                @endif

                <li class="nav-header sidebar-section-header">Agenda</li>

                <li class="nav-item has-treeview {{ request()->routeIs('rekam.*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->routeIs('rekam.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-journal-text"></i>
                        <p>
                            Rekam
                        </p>
                        <i class="right fas fa-angle-left"></i>
                    </a>
                    <ul class="nav nav-treeview">
                        @if ($canCreateNotaDinas)
                        <li class="nav-item">
                            <a href="{{ $isBod4RestrictedRekam ? 'javascript:void(0)' : route('rekam.naskah-dinas.create') }}"
                                class="nav-link {{ request()->routeIs('rekam.naskah-dinas.*') && ! $isBod4RestrictedRekam ? 'active' : '' }} {{ $isBod4RestrictedRekam ? 'disabled text-muted' : '' }}"
                                @if ($isBod4RestrictedRekam) title="{{ $rekamRestrictionTitle }}" style="pointer-events:none; opacity:.55;" aria-disabled="true" @endif>
                                <p>Nota Dinas</p>
                            </a>
                        </li>
                        @endif
                        @if ($canCreateMemorandum)
                        <li class="nav-item">
                            <a href="{{ $isBod4RestrictedRekam ? 'javascript:void(0)' : route('rekam.memorandum.create') }}"
                                class="nav-link {{ request()->routeIs('rekam.memorandum.*') && ! $isBod4RestrictedRekam ? 'active' : '' }} {{ $isBod4RestrictedRekam ? 'disabled text-muted' : '' }}"
                                @if ($isBod4RestrictedRekam) title="{{ $rekamRestrictionTitle }}" style="pointer-events:none; opacity:.55;" aria-disabled="true" @endif>
                                <p>Memorandum</p>
                            </a>
                        </li>
                        @endif
                        @if ($canCreateSuratTugas)
                        <li class="nav-item">
                            <a href="{{ $isBod4RestrictedRekam ? 'javascript:void(0)' : route('rekam.surattugas.create') }}"
                                class="nav-link {{ request()->routeIs('rekam.surattugas.*') && ! $isBod4RestrictedRekam ? 'active' : '' }} {{ $isBod4RestrictedRekam ? 'disabled text-muted' : '' }}"
                                @if ($isBod4RestrictedRekam) title="{{ $rekamRestrictionTitle }}" style="pointer-events:none; opacity:.55;" aria-disabled="true" @endif>
                                <p>Surat Tugas</p>
                            </a>
                        </li>
                        @endif
                        @if ($canCreateSuratKeluar)
                        <li class="nav-item">
                            <a href="{{ $isBod4RestrictedRekam ? 'javascript:void(0)' : route('rekam.suratkeluar.create') }}"
                                class="nav-link {{ request()->routeIs('rekam.suratkeluar.*') && ! $isBod4RestrictedRekam ? 'active' : '' }} {{ $isBod4RestrictedRekam ? 'disabled text-muted' : '' }}"
                                @if ($isBod4RestrictedRekam) title="{{ $rekamRestrictionTitle }}" style="pointer-events:none; opacity:.55;" aria-disabled="true" @endif>
                                <p>Surat Keluar</p>
                            </a>
                        </li>
                        @endif
                        @if ($canCreateSuratMasuk && ($canAccessRekamSuratMasuk || $isBod4RestrictedRekam))
                        <li class="nav-item">
                            <a href="{{ $isBod4RestrictedRekam ? 'javascript:void(0)' : route('rekam.suratmasuk.create') }}"
                                class="nav-link {{ request()->routeIs('rekam.suratmasuk.*') && ! $isBod4RestrictedRekam ? 'active' : '' }} {{ $isBod4RestrictedRekam ? 'disabled text-muted' : '' }}"
                                @if ($isBod4RestrictedRekam) title="{{ $rekamRestrictionTitle }}" style="pointer-events:none; opacity:.55;" aria-disabled="true" @endif>
                                <p>Surat Masuk</p>
                            </a>
                        </li>
                        @endif
                    </ul>
                </li>

                @if ($showSuratMenu)
                <li class="nav-item has-treeview {{ $isSuratActive ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ $isSuratActive ? 'active' : '' }}">
                        <i class="nav-icon bi bi-envelope"></i>
                        <p>
                            Surat
                            <span id="sidebar-surat-parent-count" class="badge badge-danger ml-1"
                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratMainMenuCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                {{ $suratMainMenuCount }}
                            </span>
                        </p>
                        <i class="right fas fa-angle-left"></i>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('surat.masuk') }}"
                                class="nav-link {{ request()->routeIs('surat.masuk', 'surat.masuk.show') || $isDisposisiMasukFromSuratMasuk ? 'active' : '' }}">
                                <p>
                                    Surat Masuk
                                    <span id="sidebar-surat-masuk-count" class="badge badge-danger ml-1"
                                        style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratMasukCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $suratMasukCount }}
                                    </span>
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('surat.tembusan.masuk') }}"
                                class="nav-link {{ request()->routeIs('surat.tembusan.masuk*') || $isDisposisiMasukFromTembusanMasuk ? 'active' : '' }}">
                                <p>
                                    Tembusan Surat Masuk
                                    <span id="sidebar-surat-tembusan-masuk-count" class="badge badge-danger ml-1"
                                        style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratTembusanMasukCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $suratTembusanMasukCount }}
                                    </span>
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('surat.keluar') }}"
                                class="nav-link {{ $isSuratKeluarSuratActive ? 'active' : '' }}">
                                <p>Surat Keluar</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('surat.tembusan.keluar') }}"
                                class="nav-link {{ request()->routeIs('surat.tembusan.keluar*') ? 'active' : '' }}">
                                <p>Tembusan Surat Keluar</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('surat.disposisi.masuk') }}"
                                class="nav-link {{ request()->routeIs('surat.disposisi.masuk*') && ! $isDisposisiMasukFromSuratMasuk && ! $isDisposisiMasukFromTembusanMasuk && ! $isDisposisiMasukFromTembusanDisposisi ? 'active' : '' }}">
                                <p>
                                    Disposisi Masuk
                                    <span id="sidebar-surat-disposisi-masuk-count" class="badge badge-danger ml-1"
                                        style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratDisposisiMasukCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $suratDisposisiMasukCount }}
                                    </span>
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('surat.disposisi.keluar') }}"
                                class="nav-link {{ request()->routeIs('surat.disposisi.keluar*') ? 'active' : '' }}">
                                <p>Disposisi Keluar</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('surat.tembusan.disposisi') }}"
                                class="nav-link {{ request()->routeIs('surat.tembusan.disposisi*') || $isDisposisiMasukFromTembusanDisposisi ? 'active' : '' }}">
                                <p>
                                    Tembusan Disposisi
                                    <span id="sidebar-surat-tembusan-disposisi-count" class="badge badge-danger ml-1"
                                        style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratTembusanDisposisiCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $suratTembusanDisposisiCount }}
                                    </span>
                                </p>
                            </a>
                        </li>
                    </ul>
                </li>
                @endif

                @if ($showNotaDinasMenu)
                <li class="nav-item has-treeview {{ $isNotaDinasMenuActive ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ $isNotaDinasMenuActive ? 'active' : '' }}">
                        <i class="nav-icon bi bi-file-earmark-text"></i>
                        <p>
                            Nota Dinas
                            <span id="sidebar-notadinas-parent-count" class="badge badge-danger ml-1"
                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $ndMainMenuCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                {{ $ndMainMenuCount }}
                            </span>
                        </p>
                        <i class="right fas fa-angle-left"></i>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('naskah-dinas.menu.masuk') }}"
                                class="nav-link {{ request()->routeIs('naskah-dinas.menu.masuk*') || (request()->routeIs('naskah-dinas.kotakproses.show') && request('from') === 'masuk') ? 'active' : '' }}">
                                <p>
                                    Nota Dinas Masuk
                                    <span id="sidebar-notadinas-masuk-count" class="badge badge-danger ml-1"
                                        style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $ndMasukCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $ndMasukCount }}
                                    </span>
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('naskah-dinas.menu.keluar') }}"
                                class="nav-link {{ request()->routeIs('naskah-dinas.menu.keluar*') || (request()->routeIs('naskah-dinas.kotakproses.show') && request('from') === 'keluar') ? 'active' : '' }}">
                                <p>Nota Dinas Keluar</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('naskah-dinas.menu.tembusan') }}"
                                class="nav-link {{ request()->routeIs('naskah-dinas.menu.tembusan*') || (request()->routeIs('naskah-dinas.kotakproses.show') && request('from') === 'tembusan') ? 'active' : '' }}">
                                <p>
                                    Tembusan Nota Dinas
                                    <span id="sidebar-notadinas-tembusan-count" class="badge badge-danger ml-1"
                                        style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $ndTembusanCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $ndTembusanCount }}
                                    </span>
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('naskah-dinas.disposisi.masuk') }}"
                                class="nav-link {{ request()->routeIs('naskah-dinas.disposisi.masuk*') || (request()->routeIs('naskah-dinas.disposisi.show') && request('from', 'masuk') === 'masuk') ? 'active' : '' }}">
                                <p>
                                    Disposisi Masuk
                                    <span id="sidebar-notadinas-disposisi-masuk-count" class="badge badge-danger ml-1"
                                        style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $ndDisposisiMasukCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $ndDisposisiMasukCount }}
                                    </span>
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('naskah-dinas.disposisi.keluar') }}"
                                class="nav-link {{ request()->routeIs('naskah-dinas.disposisi.keluar*') || (request()->routeIs('naskah-dinas.disposisi.show') && request('from') === 'keluar') ? 'active' : '' }}">
                                <p>Disposisi Keluar</p>
                            </a>
                        </li>
                    </ul>
                </li>
                @endif

                @if ($showMemorandumMenu)
                <li class="nav-item has-treeview {{ $isMemoMenuActive ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ $isMemoMenuActive ? 'active' : '' }}">
                        <i class="nav-icon bi bi-folder"></i>
                        <p>
                            Memorandum
                            <span id="sidebar-memorandum-parent-count" class="badge badge-danger ml-1"
                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $memorandumMainMenuCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                {{ $memorandumMainMenuCount }}
                            </span>
                        </p>
                        <i class="right fas fa-angle-left"></i>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('memorandum.masuk') }}"
                                class="nav-link {{ $isMemoMasukActive ? 'active' : '' }}">
                                <p>
                                    Memorandum Masuk
                                    <span id="sidebar-memorandum-masuk-count" class="badge badge-danger ml-1"
                                        style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $memorandumMasukCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $memorandumMasukCount }}
                                    </span>
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('memorandum.keluar') }}"
                                class="nav-link {{ request()->routeIs('memorandum.keluar*') ? 'active' : '' }}">
                                <p>Memorandum Keluar</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('memorandum.tembusan') }}"
                                class="nav-link {{ $isMemoTembusanActive ? 'active' : '' }}">
                                <p>
                                    Tembusan Memorandum
                                    <span id="sidebar-memorandum-tembusan-count" class="badge badge-danger ml-1"
                                        style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $memorandumTembusanCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $memorandumTembusanCount }}
                                    </span>
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('memorandum.disposisi.masuk') }}"
                                class="nav-link {{ $isMemoDisposisiMasukActive ? 'active' : '' }}">
                                <p>
                                    Disposisi Masuk
                                    <span id="sidebar-memorandum-disposisi-masuk-count"
                                        class="badge badge-danger ml-1"
                                        style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $memorandumDisposisiMasukCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $memorandumDisposisiMasukCount }}
                                    </span>
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('memorandum.disposisi.keluar') }}"
                                class="nav-link {{ $isMemoDisposisiKeluarActive ? 'active' : '' }}">
                                <p>Disposisi Keluar</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('memorandum.tembusan.disposisi') }}"
                                class="nav-link {{ $isMemoTembusanDisposisiActive ? 'active' : '' }}">
                                <p>
                                    Tembusan Disposisi
                                    <span id="sidebar-memorandum-tembusan-disposisi-count"
                                        class="badge badge-danger ml-1"
                                        style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $memorandumTembusanDisposisiCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $memorandumTembusanDisposisiCount }}
                                    </span>
                                </p>
                            </a>
                        </li>
                    </ul>
                </li>
                @endif

                <li class="nav-item has-treeview {{ $isKotakprosesActive ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ $isKotakprosesActive ? 'active' : '' }}">
                        <i class="nav-icon fas fa-tasks"></i>
                        <p>
                            Kotak Proses
                            @if ($kotakProsesCount >= 0)
                            <span id="sidebar-kotak-proses-count" class="badge badge-danger ml-1"
                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $kotakProsesCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                {{ $kotakProsesCount }}
                            </span>
                            @endif
                        </p>
                        <i class="right fas fa-angle-left"></i>
                    </a>

                    <ul class="nav nav-treeview">

                        {{-- ================= SURAT KELUAR ================= --}}
                        <li class="nav-item has-treeview {{ $isKotakSuratKeluarActive ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $isKotakSuratKeluarActive ? 'active' : '' }}">
                                <p>
                                    Surat Keluar
                                    <span id="sidebar-surat-keluar-parent-count" class="badge badge-danger ml-1" style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratKeluarSidebarCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $suratKeluarSidebarCount }}
                                    </span>
                                </p>
                                <i class="right fas fa-angle-left"></i>
                            </a>

                            <ul class="nav nav-treeview">

                                <li class="nav-item">
                                    <a href="{{ route('kotakproses.suratkeluar.draft') }}"
                                        class="nav-link {{ request()->routeIs('kotakproses.suratkeluar.draft') || request()->routeIs('kotakproses.suratkeluar.revisi') || ($suratKeluarContext === 'kotakproses' && $isSuratKeluarDraftStage) ? 'active' : '' }}">
                                        <p>
                                            Draft
                                            <span id="sidebar-surat-keluar-draft-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratKeluarDraftRevisiSidebarCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                                {{ $suratKeluarDraftRevisiSidebarCount }}
                                            </span>
                                        </p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('kotakproses.suratkeluar.persetujuan') }}"
                                        class="nav-link {{ request()->routeIs('kotakproses.suratkeluar.persetujuan') || ($suratKeluarContext === 'kotakproses' && $isSuratKeluarPersetujuanStage) ? 'active' : '' }}">
                                        <p>
                                            Persetujuan
                                            <span id="sidebar-surat-keluar-approve-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratKeluarPersetujuanCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                                {{ $suratKeluarPersetujuanCount }}
                                            </span>
                                        </p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('kotakproses.suratkeluar.finalisasi') }}"
                                        class="nav-link {{ request()->routeIs('kotakproses.suratkeluar.finalisasi') || ($suratKeluarContext === 'kotakproses' && $isSuratKeluarFinalisasiStage) ? 'active' : '' }}">
                                        <p>
                                            Finalisasi
                                            <span id="sidebar-surat-keluar-finalisasi-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratKeluarFinalisasiCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                                {{ $suratKeluarFinalisasiCount }}
                                            </span>
                                        </p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('kotakproses.suratkeluar.status') }}"
                                        class="nav-link {{ request()->routeIs('kotakproses.suratkeluar.status') || ($suratKeluarContext === 'kotakproses' && $isSuratKeluarStatusStage) ? 'active' : '' }}">
                                        <p>
                                            Status
                                            <span id="sidebar-surat-keluar-status-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: none !important;">
                                                0
                                            </span>
                                        </p>
                                    </a>
                                </li>


                            </ul>
                        </li>

                        {{-- ================= SURAT TUGAS ================= --}}
                        <li class="nav-item has-treeview {{ $isKotakSuratTugasActive ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $isKotakSuratTugasActive ? 'active' : '' }}">
                                <p>
                                    Surat Tugas
                                    <span id="sidebar-surat-tugas-parent-count" class="badge badge-danger ml-1" style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratTugasSidebarCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $suratTugasSidebarCount }}
                                    </span>
                                </p>
                                <i class="right fas fa-angle-left"></i>
                            </a>

                            <ul class="nav nav-treeview">

                                <li class="nav-item">
                                    <a href="{{ route('kotakproses.surattugas.draft') }}"
                                        class="nav-link {{ request()->routeIs('kotakproses.surattugas.draft') ? 'active' : '' }}">
                                        <p>
                                            Draft
                                            <span id="sidebar-surat-tugas-draft-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratTugasDraftCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                                {{ $suratTugasDraftCount }}
                                            </span>
                                        </p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('kotakproses.surattugas.persetujuan') }}"
                                        class="nav-link {{ request()->routeIs('kotakproses.surattugas.persetujuan') ? 'active' : '' }}">
                                        <p>
                                            Persetujuan
                                            <span id="sidebar-surat-tugas-approve-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratTugasPersetujuanCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                                {{ $suratTugasPersetujuanCount }}
                                            </span>
                                        </p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('kotakproses.surattugas.finalisasi') }}"
                                        class="nav-link {{ request()->routeIs('kotakproses.surattugas.finalisasi') ? 'active' : '' }}">
                                        <p>
                                            Finalisasi
                                            <span id="sidebar-surat-tugas-finalisasi-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $suratTugasFinalisasiCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                                {{ $suratTugasFinalisasiCount }}
                                            </span>
                                        </p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('kotakproses.surattugas.status') }}"
                                        class="nav-link {{ request()->routeIs('kotakproses.surattugas.status') ? 'active' : '' }}">
                                        <p>
                                            Status
                                        </p>
                                    </a>
                                </li>

                            </ul>
                        </li>

                        {{-- ================= SURAT MASUK ================= --}}
                        <li
                            class="nav-item has-treeview {{ request()->routeIs('kotakproses.suratmasuk.*') ? 'menu-open' : '' }}">
                            <a href="#"
                                class="nav-link {{ request()->routeIs('kotakproses.suratmasuk.*') ? 'active' : '' }}">
                                <p>
                                    Surat Masuk
                                </p>
                                <i class="right fas fa-angle-left"></i>
                            </a>

                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('kotakproses.suratmasuk.status') }}"
                                        class="nav-link {{ request()->routeIs('kotakproses.suratmasuk.*') ? 'active' : '' }}">
                                        <p>Status</p>
                                    </a>
                                </li>
                            </ul>
                        </li>

                        {{-- ================= NOTA DINAS ================= --}}
                        @if ($showNotaDinasMenu)
                        <li class="nav-item has-treeview {{ request()->routeIs('naskah-dinas.kotakproses.*') ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ request()->routeIs('naskah-dinas.kotakproses.*') ? 'active' : '' }}">
                                <p>
                                    Nota Dinas
                                    <span id="sidebar-kotak-proses-nd-count" class="badge badge-danger ml-1" style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $ndSidebarCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $ndSidebarCount }}
                                    </span>
                                </p>
                                <i class="right fas fa-angle-left"></i>
                            </a>

                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('naskah-dinas.kotakproses.draft') }}"
                                        class="nav-link {{ request()->routeIs('naskah-dinas.kotakproses.draft') || (request()->routeIs('naskah-dinas.kotakproses.show') && request('from') === 'draft') ? 'active' : '' }}">
                                        <p>
                                            Draft
                                            <span id="sidebar-notadinas-draft-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $ndDraftSidebarCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                                {{ $ndDraftSidebarCount }}
                                            </span>
                                        </p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('naskah-dinas.kotakproses.persetujuan') }}"
                                        class="nav-link {{ request()->routeIs('naskah-dinas.kotakproses.persetujuan') || (request()->routeIs('naskah-dinas.kotakproses.show') && request('from') === 'persetujuan') ? 'active' : '' }}">
                                        <p>
                                            Persetujuan
                                            <span id="sidebar-notadinas-approve-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $ndPersetujuanCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                                {{ $ndPersetujuanCount }}
                                            </span>
                                        </p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('naskah-dinas.kotakproses.finalisasi') }}"
                                        class="nav-link {{ request()->routeIs('naskah-dinas.kotakproses.finalisasi') || (request()->routeIs('naskah-dinas.kotakproses.show') && request('from') === 'finalisasi') ? 'active' : '' }}">
                                        <p>
                                            Finalisasi
                                            <span id="sidebar-notadinas-finalisasi-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $ndFinalisasiCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                                {{ $ndFinalisasiCount }}
                                            </span>
                                        </p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('naskah-dinas.kotakproses.status') }}"
                                        class="nav-link {{ request()->routeIs('naskah-dinas.kotakproses.status') || (request()->routeIs('naskah-dinas.kotakproses.show') && ! in_array(request('from'), ['draft', 'persetujuan', 'finalisasi', 'masuk', 'tembusan', 'keluar'], true)) ? 'active' : '' }}">
                                        <p>Status</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        @endif

                        {{-- ================= MEMORANDUM ================= --}}
                        @if ($showMemorandumMenu)
                        <li class="nav-item has-treeview {{ $isKotakMemoActive ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $isKotakMemoActive ? 'active' : '' }}">
                                <p>
                                    Memorandum
                                    <span id="sidebar-kotak-proses-memo-count" class="badge badge-danger ml-1" style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $memoSidebarCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                        {{ $memoSidebarCount }}
                                    </span>

                                </p>
                                <i class="right fas fa-angle-left"></i>
                            </a>

                            <ul class="nav nav-treeview">

                                <li class="nav-item">
                                    <a href="{{ route('kotakproses.memorandum.draft') }}"
                                        class="nav-link {{ request()->routeIs('kotakproses.memorandum.draft') || request()->routeIs('kotakproses.memorandum.show') ? 'active' : '' }}">
                                        <p>
                                            Draft
                                            <span id="sidebar-memorandum-draft-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $draftSidebarCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                                {{ $draftSidebarCount }}
                                            </span>
                                        </p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('memorandum.pemeriksa') }}"
                                        class="nav-link {{ request()->is('memorandum/pemeriksa*') || request()->routeIs('memorandum.pemeriksa*') || request()->routeIs('memorandum.persetujuan.show') ? 'active' : '' }}">
                                        <p>
                                            Persetujuan
                                            <span id="sidebar-memorandum-approve-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $persetujuanCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                                {{ $persetujuanCount }}
                                            </span>
                                        </p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('memorandum.penandatangan') }}"
                                        class="nav-link {{ request()->is('memorandum/penandatangan*') || request()->routeIs('memorandum.penandatangan*') || request()->routeIs('memorandum.finalisasi.show') ? 'active' : '' }}">
                                        <p>
                                            Finalisasi
                                            <span id="sidebar-memorandum-finalisasi-count" class="badge badge-danger ml-1"
                                                style="min-width:18px;height:18px;padding:2.5px 5px 0 5px;border-radius:999px;font-size:11px;display: {{ $finalisasiCount > 0 ? 'inline-flex' : 'none' }} !important;">
                                                {{ $finalisasiCount }}
                                            </span>
                                        </p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="{{ route('memorandum.status') }}"
                                        class="nav-link {{ request()->is('memorandum/status*') || request()->routeIs('memorandum.status*') ? 'active' : '' }}">
                                        <p>Status</p>
                                    </a>
                                </li>

                            </ul>
                        </li>
                        @endif

                    </ul>
                </li>

                @if (auth()->check() && (auth()->user()->loadMissing('lvjabatan')->isPicBackdate() || auth()->user()->isSuperAdmin()))
                <li class="nav-item has-treeview {{ $isKuotaBackdateActive ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ $isKuotaBackdateActive ? 'active' : '' }}">
                        <i class="nav-icon bi bi-folder"></i>
                        <p>
                            Kuota Backdate
                        </p>
                        <i class="right fas fa-angle-left"></i>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('kuota-backdate.nota-dinas.index') }}"
                                class="nav-link {{ request()->routeIs('kuota-backdate.nota-dinas.*') ? 'active' : '' }}">
                                <p>Kuota Nota Dinas</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('kuota-backdate.memorandum.index') }}"
                                class="nav-link {{ $isKuotaBackdateMemorandumActive ? 'active' : '' }}">
                                <p>Kuota Memo</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('kuota-backdate.surat-keluar.index') }}"
                                class="nav-link {{ $isKuotaBackdateSuratKeluarActive ? 'active' : '' }}">
                                <p>Kuota Surat Keluar</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('kuota-backdate.surat-masuk.index') }}"
                                class="nav-link {{ $isKuotaBackdateSuratMasukActive ? 'active' : '' }}">
                                <p>Kuota Surat Masuk</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('kuota-backdate.history.index') }}"
                                class="nav-link {{ $isKuotaBackdateHistoryActive ? 'active' : '' }}">
                                <p>Riwayat Backdate</p>
                            </a>
                        </li>
                    </ul>
                </li>
                @endif

                <li class="nav-item has-treeview {{ $isBatalActive ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ $isBatalActive ? 'active' : '' }}">
                        <i class="nav-icon bi bi-x-circle"></i>
                        <p>
                            Batal
                        </p>
                        <i class="right fas fa-angle-left"></i>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('batal.suratkeluar') }}"
                                class="nav-link {{ request()->routeIs('batal.suratkeluar') ? 'active' : '' }}">
                                <p>Surat Keluar</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('batal.memorandum') }}"
                                class="nav-link {{ request()->routeIs('batal.memorandum') ? 'active' : '' }}">
                                <p>Memorandum</p>
                            </a>
                        </li>
                    </ul>
                </li>

                {{-- Menu Arsip lama disembunyikan, gunakan menu ARSIP SIPADI di bawah --}}

                @if (auth()->check())
                <li class="nav-item has-treeview {{ $isArsipTesActive ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ $isArsipTesActive ? 'active' : '' }}">
                        <i class="nav-icon bi bi-archive-fill"></i>
                        <p>
                            ARSIP
                        </p>
                        <i class="right fas fa-angle-left"></i>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('arsip.sipadi') }}"
                                class="nav-link {{ $isArsipTesSipadiActive ? 'active' : '' }}">
                                <p>Arsip SIPADI</p>
                            </a>
                        </li>
                    </ul>
                </li>
                @endif

            </ul>
        </nav>
    </div>
</aside>
