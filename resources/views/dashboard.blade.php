@extends('layouts.app')

@push('styles')
<style>
    /* ================= GLOBAL DASHBOARD MODERN ================= */
    .dashboard-canvas {
        color: #0f172a;
        width: 100% !important;
        max-width: none !important;
        margin: 0 !important;
    }

    /* Welcome Header */
    .welcome-header-box {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        margin-bottom: 1.35rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .welcome-title {
        font-size: 1.45rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin-bottom: 0.2rem;
        line-height: 1.25;
    }

    .welcome-subtitle {
        font-size: 0.85rem;
        color: #64748b;
        font-weight: 500;
        margin-bottom: 0;
    }

    .header-right-badges {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
    }

    .header-date-badge {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        padding: 0.45rem 0.85rem;
        border-radius: 0.65rem;
        font-size: 0.76rem;
        font-weight: 500;
        color: #475569;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        box-shadow: 0 1px 2px rgba(0,0,0,0.03);
    }

    /* Dropdown Mode Dashboard */
    .dashboard-mode-dropdown {
        position: relative;
    }

    .btn-dashboard-mode {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        padding: 0.45rem 0.85rem;
        border-radius: 0.65rem;
        font-size: 0.76rem;
        font-weight: 600;
        color: #334155;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        box-shadow: 0 1px 2px rgba(0,0,0,0.03);
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .btn-dashboard-mode:hover,
    .btn-dashboard-mode:focus {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
        box-shadow: 0 2px 4px rgba(0,0,0,0.06);
    }

    .btn-dashboard-mode .mode-active-pill {
        background: #eff6ff;
        color: #0284c7;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.15rem 0.5rem;
        border-radius: 0.375rem;
        border: 1px solid #bae6fd;
    }

    .dashboard-mode-menu {
        min-width: 210px;
        padding: 0.45rem;
        border-radius: 0.75rem;
        border: 1px solid #e2e8f0;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.1), 0 8px 10px -6px rgba(15, 23, 42, 0.05);
        margin-top: 0.35rem;
    }

    .dashboard-mode-menu .dropdown-item {
        border-radius: 0.5rem;
        padding: 0.5rem 0.75rem;
        font-size: 0.8rem;
        font-weight: 500;
        color: #475569;
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: all 0.15s ease;
    }

    .dashboard-mode-menu .dropdown-item:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .dashboard-mode-menu .dropdown-item.active {
        background: #eff6ff;
        color: #0369a1;
        font-weight: 700;
    }

    .dashboard-mode-menu .dropdown-item .mode-item-left {
        display: flex;
        align-items: center;
        gap: 0.55rem;
    }

    .dashboard-mode-menu .dropdown-item .mode-item-left i {
        font-size: 0.85rem;
        width: 16px;
        text-align: center;
    }

    /* ================= HERO BANNER: AKSES CEPAT SURAT & MEMORANDUM ================= */
    .hero-banner-quick {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 1.15rem;
        padding: 1.35rem 1.45rem;
        margin-bottom: 1.5rem;
        position: relative;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
    }

    .hero-header {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        margin-bottom: 1.25rem;
        padding-bottom: 0.95rem;
        border-bottom: 1px solid #f1f5f9;
    }

    .hero-icon-box {
        width: 42px;
        height: 42px;
        border-radius: 0.75rem;
        background: #f1f5f9;
        color: #0284c7;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
        border: 1px solid #e2e8f0;
    }

    .hero-title-text h2 {
        font-size: 1.18rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
        margin-bottom: 0;
    }

    .hero-subgroup-label {
        font-size: 0.8rem;
        font-weight: 700;
        color: #475569;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        margin-bottom: 0.65rem;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    /* ================= MODERN QUICK STAT METRICS (SaaS STRIP STYLE) ================= */
    .metric-strip-group {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        padding: 0.75rem 1rem;
        margin-bottom: 0.85rem;
        transition: all 0.2s ease;
    }

    .metric-strip-group:hover {
        background: #ffffff;
        box-shadow: 0 4px 12px -2px rgba(15, 23, 42, 0.05);
    }

    .metric-strip-header {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 0.65rem;
        padding-bottom: 0.4rem;
        border-bottom: 1px solid #edf2f7;
    }

    .metric-strip-header i {
        font-size: 0.82rem;
        color: #0284c7;
    }

    .metric-strip-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 0.75rem;
    }

    .metric-strip-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.65rem 0.85rem;
        border-radius: 0.75rem;
        text-decoration: none !important;
        transition: all 0.2s ease;
        position: relative;
        overflow: hidden;
        border: 1px solid transparent;
    }

    .metric-strip-item:hover {
        transform: translateY(-2px);
    }

    .metric-strip-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.65rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
        transition: transform 0.18s ease;
    }

    .metric-strip-item:hover .metric-strip-icon {
        transform: scale(1.08);
    }

    .metric-strip-data {
        flex: 1;
        min-width: 0;
    }

    .metric-strip-value {
        font-size: 1.4rem;
        font-weight: 800;
        line-height: 1.1;
        letter-spacing: -0.02em;
        display: block;
    }

    .metric-strip-label {
        font-size: 0.74rem;
        font-weight: 600;
        white-space: normal;
        line-height: 1.25;
        display: block;
        margin-top: 0.15rem;
        letter-spacing: 0.01em;
    }

    /* Soft Translucent Masuk: Tinted Green with lighter subtle opacity */
    .metric-masuk {
        background: rgba(16, 185, 129, 0.05);
        border-color: rgba(16, 185, 129, 0.16);
    }
    .metric-masuk .metric-strip-icon {
        background: #10b981;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(16, 185, 129, 0.25);
    }
    .metric-masuk .metric-strip-value {
        color: #065f46;
    }
    .metric-masuk .metric-strip-label {
        color: #047857;
    }
    .metric-masuk:hover {
        background: rgba(16, 185, 129, 0.10);
        border-color: rgba(16, 185, 129, 0.4);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.10);
    }

    /* Soft Translucent Keluar: Tinted Red with lighter subtle opacity */
    .metric-keluar {
        background: rgba(239, 68, 68, 0.05);
        border-color: rgba(239, 68, 68, 0.16);
    }
    .metric-keluar .metric-strip-icon {
        background: #ef4444;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(239, 68, 68, 0.25);
    }
    .metric-keluar .metric-strip-value {
        color: #991b1b;
    }
    .metric-keluar .metric-strip-label {
        color: #b91c1c;
    }
    .metric-keluar:hover {
        background: rgba(239, 68, 68, 0.10);
        border-color: rgba(239, 68, 68, 0.4);
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.10);
    }

    /* Zero value: slightly muted tone */
    .metric-strip-value.is-zero {
        opacity: 0.65;
    }

    /* ================= LOWER SECTION (TRACKING DOKUMEN FULL WIDTH) ================= */
    .dash-row-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1.25rem;
        margin-bottom: 1.5rem;
    }

    .dash-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 1.05rem;
        padding: 1.25rem 1.35rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        display: flex;
        flex-direction: column;
    }

    .dash-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1rem;
    }

    .dash-card-title-group {
        display: flex;
        align-items: center;
        gap: 0.65rem;
    }

    .dash-card-title-icon {
        font-size: 1.15rem;
        color: #0284c7;
    }

    .dash-card-title {
        font-size: 0.98rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
        margin-bottom: 0.15rem;
    }

    .dash-card-subtitle {
        font-size: 0.76rem;
        color: #64748b;
        margin-bottom: 0;
    }

    .dash-card-link {
        font-size: 0.76rem;
        font-weight: 600;
        color: #0284c7;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        transition: color 0.15s;
    }

    .dash-card-link:hover {
        color: #0369a1;
        text-decoration: none;
    }

    /* ================= TRACKING ALUR NASKAH ================= */
    .tracking-flow-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .tracking-doc-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        padding: 0.9rem 1.15rem;
        transition: all 0.2s ease;
        position: relative;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    }

    .tracking-doc-card:hover {
        border-color: #0284c7;
        box-shadow: 0 4px 14px rgba(2, 132, 199, 0.08);
        transform: translateY(-1px);
    }

    .tracking-doc-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.85rem;
        margin-bottom: 0.55rem;
    }

    .tracking-doc-perihal {
        font-size: 0.92rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.35;
        margin-bottom: 0.2rem;
    }

    .tracking-doc-meta-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 1rem;
        font-size: 0.76rem;
        color: #64748b;
        margin-top: 0.35rem;
        padding-top: 0.45rem;
        border-top: 1px dashed #f1f5f9;
    }

    .tracking-meta-item {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }

    .tracking-meta-item i {
        color: #94a3b8;
        font-size: 0.78rem;
    }

    .tracking-meta-item strong {
        color: #334155;
        font-weight: 600;
    }

    .tracking-btn-view-all {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        padding: 0.65rem 1rem;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 0.65rem;
        font-size: 0.8rem;
        font-weight: 700;
        color: #0284c7;
        text-decoration: none !important;
        transition: all 0.18s ease;
        margin-top: 0.75rem;
    }

    .tracking-btn-view-all:hover {
        background: #e0f2fe;
        border-color: #0284c7;
        color: #0369a1;
    }

    .badge-step-draft { background: #f1f5f9; color: #475569; }
    .badge-step-review { background: #fef3c7; color: #92400e; }
    .badge-step-ttd { background: #e0f2fe; color: #0369a1; }
    .badge-step-done { background: #ecfdf5; color: #065f46; }

    /* Nav Tabs Workflow Tracking */
    .tracking-nav-pills {
        display: flex;
        align-items: center;
        gap: 0.35rem;
        background: #f1f5f9;
        padding: 0.3rem;
        border-radius: 0.75rem;
        margin-bottom: 0.85rem;
    }

    .tracking-tab-btn {
        flex: 1;
        text-align: center;
        padding: 0.45rem 0.65rem;
        font-size: 0.76rem;
        font-weight: 700;
        color: #64748b;
        background: transparent;
        border: none;
        border-radius: 0.55rem;
        cursor: pointer;
        transition: all 0.18s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        text-decoration: none !important;
    }

    .tracking-tab-btn:hover {
        color: #0f172a;
    }

    .tracking-tab-btn.active {
        background: #ffffff;
        color: #0284c7;
        box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    }

    .tracking-tab-btn .badge-pill-count {
        font-size: 0.65rem;
        padding: 0.1rem 0.45rem;
        border-radius: 1rem;
        background: #e2e8f0;
        color: #475569;
    }

    .tracking-tab-btn.active .badge-pill-count {
        background: #e0f2fe;
        color: #0284c7;
    }

    .tracking-tab-pane {
        display: none;
    }

    .tracking-tab-pane.active {
        display: block;
    }

    /* ================= NOTIFIKASI MODERN (COMPACT PILL CARDS) ================= */
    .notif-doc-list {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .notif-pill-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .notif-card-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.45rem 0.85rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 9999px;
        color: #334155;
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none !important;
        transition: all 0.18s ease;
        box-shadow: 0 1px 2px rgba(0,0,0,0.02);
    }

    .notif-card-pill:hover {
        background: #ffffff;
        border-color: #0284c7;
        color: #0284c7;
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.12);
        transform: translateY(-1px);
    }

    .notif-card-pill-icon {
        font-size: 0.85rem;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .notif-card-pill-title {
        white-space: nowrap;
    }

    .notif-card-pill-badge {
        font-size: 0.68rem;
        font-weight: 700;
        min-width: 1.25rem;
        height: 1.25rem;
        padding: 0 0.35rem;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #e2e8f0;
        color: #475569;
        transition: all 0.18s ease;
    }

    .notif-card-pill:hover .notif-card-pill-badge {
        background: #e0f2fe;
        color: #0284c7;
    }

    .notif-card-pill.rose .notif-card-pill-icon { color: #e11d48; }
    .notif-card-pill.amber .notif-card-pill-icon { color: #d97706; }
    .notif-card-pill.teal .notif-card-pill-icon { color: #0d9488; }
    .notif-card-pill.emerald .notif-card-pill-icon { color: #059669; }
    .notif-card-pill.blue .notif-card-pill-icon { color: #2563eb; }
    .notif-card-pill.purple .notif-card-pill-icon { color: #7c3aed; }

    /* Responsive */
    @media (max-width: 992px) {
        .modern-stat-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .dash-row-grid {
            grid-template-columns: 1fr;
        }
        .metric-strip-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 576px) {
        .modern-stat-grid {
            grid-template-columns: 1fr;
        }

        .hero-banner-quick {
            padding: 1rem 0.85rem;
            border-radius: 0.85rem;
        }

        .metric-strip-group {
            padding: 0.65rem 0.65rem;
        }

        .metric-strip-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 0.5rem;
        }

        .metric-strip-item {
            padding: 0.55rem 0.6rem;
            gap: 0.5rem;
        }

        .metric-strip-icon {
            width: 32px;
            height: 32px;
            font-size: 0.85rem;
            border-radius: 0.5rem;
        }

        .metric-strip-value {
            font-size: 1.15rem;
        }

        .metric-strip-label {
            font-size: 0.68rem;
            line-height: 1.2;
        }

        .tracking-nav-pills {
            flex-wrap: wrap;
        }

        .tracking-tab-btn {
            font-size: 0.72rem;
            padding: 0.4rem 0.5rem;
        }
    }
</style>
@endpush

@section('content')
@php
    $suratMasukUrl = \Illuminate\Support\Facades\Route::has('surat.masuk') ? route('surat.masuk') : null;
    $suratKeluarUrl = \Illuminate\Support\Facades\Route::has('surat.keluar') ? route('surat.keluar') : null;
    $disposisiSuratMasukUrl = \Illuminate\Support\Facades\Route::has('surat.disposisi.masuk') ? route('surat.disposisi.masuk') : null;
    $disposisiSuratKeluarUrl = \Illuminate\Support\Facades\Route::has('surat.disposisi.keluar') ? route('surat.disposisi.keluar') : null;

    $memoMasukUrl = \Illuminate\Support\Facades\Route::has('memorandum.masuk') ? route('memorandum.masuk') : null;
    $memoKeluarUrl = \Illuminate\Support\Facades\Route::has('memorandum.keluar') ? route('memorandum.keluar') : null;
    $disposisiMemoMasukUrl = \Illuminate\Support\Facades\Route::has('memorandum.disposisi.masuk') ? route('memorandum.disposisi.masuk') : null;
    $disposisiMemoKeluarUrl = \Illuminate\Support\Facades\Route::has('memorandum.disposisi.keluar') ? route('memorandum.disposisi.keluar') : null;

    $memoStatusUrl = \Illuminate\Support\Facades\Route::has('memorandum.status') ? route('memorandum.status') : null;
    $memoArsipUrl = \Illuminate\Support\Facades\Route::has('arsip.memorandum') ? route('arsip.memorandum') : null;

    $activeAssignment = auth()->user()->currentAssignment?->loadMissing('assignmentType', 'jabatan');
    $assignmentLabel = $activeAssignment?->assignmentType?->display_name;
    $assignmentCode = strtoupper((string) ($activeAssignment?->assignmentType?->code ?? ''));
    $showAssignmentLabel = $assignmentLabel && $assignmentCode !== 'DEFINITIF' && strtolower((string) $assignmentLabel) !== 'definitif';
    $activeJabatanName = $activeAssignment?->jabatan?->nama_jabatan ?? auth()->user()->jabatan?->nama_jabatan ?? '-';
    $dashboardJabatanLabel = trim(($showAssignmentLabel ? $assignmentLabel . ' ' : '') . $activeJabatanName);
@endphp

<div class="dashboard-canvas">

    <!-- WELCOME HEADER -->
    <div class="welcome-header-box">
        <div>
            <h1 class="welcome-title">Selamat Datang, {{ auth()->user()->nama_karyawan }}</h1>
            <p class="welcome-subtitle">{{ $dashboardJabatanLabel }}</p>
        </div>
        <div class="header-right-badges">
            <div class="header-date-badge">
                <i class="far fa-calendar-alt text-primary"></i>
                <span>{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</span>
            </div>
            <div class="dropdown dashboard-mode-dropdown">
                <button class="btn-dashboard-mode dropdown-toggle" type="button" id="dashboardModeDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-sliders-h text-muted"></i>
                    <span>Mode:</span>
                    <span class="mode-active-pill">Modern</span>
                </button>
                <div class="dropdown-menu dropdown-menu-right dashboard-mode-menu" aria-labelledby="dashboardModeDropdown">
                    <a class="dropdown-item active" href="{{ route('dashboard', ['mode' => 'modern']) }}">
                        <span class="mode-item-left">
                            <i class="fas fa-sparkles text-primary"></i>
                            <span>Modern</span>
                        </span>
                        <i class="fas fa-check text-primary"></i>
                    </a>
                    <a class="dropdown-item" href="{{ route('dashboard', ['mode' => 'klasik']) }}">
                        <span class="mode-item-left">
                            <i class="fas fa-history text-muted"></i>
                            <span>Klasik</span>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if (($dashboardAlerts ?? collect())->isNotEmpty())
        @include('partials.dashboard-alert-slider', ['alerts' => $dashboardAlerts])
    @endif

    <!-- ================= HERO BANNER: RINGKASAN DOKUMEN ================= -->
    <section class="hero-banner-quick">
        <div class="hero-header">
            <div class="hero-icon-box">
                <i class="fas fa-chart-pie"></i>
            </div>
            <div class="hero-title-text">
                <h2>Ringkasan Dokumen</h2>
            </div>
        </div>

        <!-- 1. GROUP: RINGKASAN SURAT -->
        <div class="metric-strip-group">
            <div class="metric-strip-header">
                <i class="fas fa-envelope-open-text"></i>
                <span>Ringkasan Surat</span>
            </div>
            <div class="metric-strip-grid">
                <!-- Surat Masuk (Hijau) -->
                <a href="{{ $suratMasukUrl ?? '#' }}" class="metric-strip-item metric-masuk">
                    <div class="metric-strip-icon">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <div class="metric-strip-data">
                        <span class="metric-strip-value {{ ($dashboardSuratMasukCount ?? 0) == 0 ? 'is-zero' : '' }}">
                            {{ $dashboardSuratMasukCount }}
                        </span>
                        <span class="metric-strip-label">Surat Masuk</span>
                    </div>
                </a>

                <!-- Surat Keluar (Merah) -->
                <a href="{{ $suratKeluarUrl ?? '#' }}" class="metric-strip-item metric-keluar">
                    <div class="metric-strip-icon">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <div class="metric-strip-data">
                        <span class="metric-strip-value {{ ($dashboardSuratKeluarCount ?? 0) == 0 ? 'is-zero' : '' }}">
                            {{ $dashboardSuratKeluarCount }}
                        </span>
                        <span class="metric-strip-label">Surat Keluar</span>
                    </div>
                </a>

                <!-- Disposisi Masuk (Hijau) -->
                <a href="{{ $disposisiSuratMasukUrl ?? '#' }}" class="metric-strip-item metric-masuk">
                    <div class="metric-strip-icon">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                    <div class="metric-strip-data">
                        <span class="metric-strip-value {{ ($disposisiSuratMasuk ?? 0) == 0 ? 'is-zero' : '' }}">
                            {{ $disposisiSuratMasuk }}
                        </span>
                        <span class="metric-strip-label">Disposisi Masuk</span>
                    </div>
                </a>

                <!-- Disposisi Keluar (Merah) -->
                <a href="{{ $disposisiSuratKeluarUrl ?? '#' }}" class="metric-strip-item metric-keluar">
                    <div class="metric-strip-icon">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                    <div class="metric-strip-data">
                        <span class="metric-strip-value {{ ($disposisiSuratKeluar ?? 0) == 0 ? 'is-zero' : '' }}">
                            {{ $disposisiSuratKeluar }}
                        </span>
                        <span class="metric-strip-label">Disposisi Keluar</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- 2. GROUP: RINGKASAN MEMORANDUM -->
        <div class="metric-strip-group">
            <div class="metric-strip-header">
                <i class="fas fa-file-signature"></i>
                <span>Ringkasan Memorandum</span>
            </div>
            <div class="metric-strip-grid">
                <!-- Memo Masuk (Hijau) -->
                <a href="{{ $memoMasukUrl ?? '#' }}" class="metric-strip-item metric-masuk">
                    <div class="metric-strip-icon">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <div class="metric-strip-data">
                        <span class="metric-strip-value {{ ($memoMasuk ?? 0) == 0 ? 'is-zero' : '' }}">
                            {{ $memoMasuk }}
                        </span>
                        <span class="metric-strip-label">Memorandum Masuk</span>
                    </div>
                </a>

                <!-- Memo Keluar (Merah) -->
                <a href="{{ $memoKeluarUrl ?? '#' }}" class="metric-strip-item metric-keluar">
                    <div class="metric-strip-icon">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <div class="metric-strip-data">
                        <span class="metric-strip-value {{ ($memoKeluar ?? 0) == 0 ? 'is-zero' : '' }}">
                            {{ $memoKeluar }}
                        </span>
                        <span class="metric-strip-label">Memorandum Keluar</span>
                    </div>
                </a>

                <!-- Disposisi Masuk (Hijau) -->
                <a href="{{ $disposisiMemoMasukUrl ?? '#' }}" class="metric-strip-item metric-masuk">
                    <div class="metric-strip-icon">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                    <div class="metric-strip-data">
                        <span class="metric-strip-value {{ ($disposisiMemoMasuk ?? 0) == 0 ? 'is-zero' : '' }}">
                            {{ $disposisiMemoMasuk }}
                        </span>
                        <span class="metric-strip-label">Disposisi Masuk</span>
                    </div>
                </a>

                <!-- Disposisi Keluar (Merah) -->
                <a href="{{ $disposisiMemoKeluarUrl ?? '#' }}" class="metric-strip-item metric-keluar">
                    <div class="metric-strip-icon">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                    <div class="metric-strip-data">
                        <span class="metric-strip-value {{ ($disposisiMemoKeluar ?? 0) == 0 ? 'is-zero' : '' }}">
                            {{ $disposisiMemoKeluar }}
                        </span>
                        <span class="metric-strip-label">Disposisi Keluar</span>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- ================= ROW BAWAH: TRACKING DOKUMEN & NOTIFIKASI DOKUMEN ================= -->
    <div class="dash-row-grid">
        <!-- KIRI: TRACKING WORKFLOW DOKUMEN ANDA (DIPISAH: SURAT, MEMORANDUM, SURAT TUGAS) -->
        <div class="dash-card">
            <div class="dash-card-header mb-2">
                <div class="dash-card-title-group">
                    <i class="fas fa-route dash-card-title-icon"></i>
                    <div>
                        <h3 class="dash-card-title">Tracking Kotak Proses</h3>
                        <p class="dash-card-subtitle">Alur proses persetujuan dan penerbitan dokumen yang dibuat</p>
                    </div>
                </div>
            </div>

            <!-- TAB NAVIGATION: SURAT, MEMORANDUM, SURAT TUGAS -->
            <div class="tracking-nav-pills">
                <button type="button" class="tracking-tab-btn active" onclick="switchTrackingTab('surat', this)">
                    <i class="fas fa-paper-plane"></i>
                    <span>Surat Keluar</span>
                    <span class="badge-pill-count">{{ ($suratKeluarDraftCount ?? 0) + ($suratKeluarRevisiCount ?? 0) + ($suratKeluarPersetujuanCount ?? 0) + ($suratKeluarFinalisasiCount ?? 0) }}</span>
                </button>
                <button type="button" class="tracking-tab-btn" onclick="switchTrackingTab('memo', this)">
                    <i class="fas fa-file-signature"></i>
                    <span>Memorandum</span>
                    <span class="badge-pill-count">{{ ($memoDraftCount ?? 0) + ($pendingRevisi ?? 0) + ($memoPersetujuanCount ?? $pendingPemeriksa ?? 0) + ($memoFinalisasiCount ?? $pendingTtd ?? 0) }}</span>
                </button>
                <button type="button" class="tracking-tab-btn" onclick="switchTrackingTab('tugas', this)">
                    <i class="fas fa-briefcase"></i>
                    <span>Surat Tugas</span>
                    <span class="badge-pill-count">{{ ($suratTugasDraftCount ?? 0) + ($suratTugasPersetujuanCount ?? 0) + ($suratTugasFinalisasiCount ?? 0) }}</span>
                </button>
            </div>

            <!-- 1. PANE SURAT KELUAR -->
            <div id="pane-tracking-surat" class="tracking-tab-pane active">
                <div class="tracking-flow-list">
                    @forelse ($trackingSuratKeluarList as $sk)
                        @php
                            $skStatus = $sk->status_surat;
                            $skBadgeClass = 'badge-step-draft';
                            $skStatusLabel = 'Draf';
                            $skRoute = route('kotakproses.suratkeluar.draft');

                            if ($skStatus === \App\Models\SuratKeluar::STATUS_REVISI) {
                                $skBadgeClass = 'badge-step-review';
                                $skStatusLabel = 'Revisi';
                                $skRoute = route('kotakproses.suratkeluar.revisi');
                            } elseif (in_array($skStatus, [\App\Models\SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim', 'menunggu_pemeriksa'])) {
                                $skBadgeClass = 'badge-step-review';
                                $skStatusLabel = 'Pemeriksaan';
                                $skRoute = route('kotakproses.suratkeluar.persetujuan');
                            } elseif (in_array($skStatus, [\App\Models\SuratKeluar::STATUS_MENUNGGU_TTD, \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD_ASLI, 'menunggu_penandatangan'])) {
                                $skBadgeClass = 'badge-step-ttd';
                                $skStatusLabel = 'Finalisasi TTD';
                                $skRoute = route('kotakproses.suratkeluar.finalisasi');
                            }

                            // Prioritas: Assignment Jabatan -> Jabatan -> Nama Karyawan
                            $creatorActor = $sk->documentActors?->firstWhere('actor_role', 'creator');
                            $skDari = $creatorActor?->assignment?->jabatan?->nama_jabatan
                                ?? $sk->pembuat?->currentAssignment?->jabatan?->nama_jabatan
                                ?? $sk->pembuat?->jabatan?->nama_jabatan
                                ?? $sk->pembuat?->nama_karyawan
                                ?? '-';

                            // Kepada / Tujuan: Jika ada custom (tujuan_surat / manual_label / custom), prioritaskan custom terlebih dahulu
                            $firstRecipient = $sk->documentRecipients?->firstWhere('recipient_group', 'kepada');
                            $manualRecipient = $sk->documentRecipients?->first(fn ($r) => filled($r->manual_label));
                            $customTujuan = filled($sk->tujuan_surat)
                                ? $sk->tujuan_surat
                                : ($manualRecipient?->manual_label
                                    ?: ($firstRecipient?->manual_label
                                        ?: ($sk->nama_tempat_tujuan ?: ($sk->alamat_tujuan ?: null))));

                            $recipientJabatan = $firstRecipient?->assignment?->jabatan?->nama_jabatan;
                            $skKepada = $customTujuan
                                ?: ($recipientJabatan ?: '-');

                            $skTanggal = $sk->tanggal_surat ? \Carbon\Carbon::parse($sk->tanggal_surat)->translatedFormat('d M Y') : ($sk->created_at ? $sk->created_at->translatedFormat('d M Y') : '-');
                        @endphp
                        <a href="{{ $skRoute }}" class="tracking-doc-card">
                            <div class="tracking-doc-top">
                                <div>
                                    <div class="tracking-doc-perihal">{{ $sk->perihal ?: '(Tanpa Perihal)' }}</div>
                                    <span class="tracking-doc-no">
                                        <i class="fas fa-hashtag text-muted mr-1"></i>{{ $sk->nomor_surat ?: 'Nomor Belum Terbit' }}
                                    </span>
                                </div>
                                <span class="tracking-step-badge {{ $skBadgeClass }}">{{ $skStatusLabel }}</span>
                            </div>
                            <div class="tracking-doc-meta-row">
                                <div class="tracking-meta-item">
                                    <i class="far fa-calendar-alt"></i>
                                    <span>Tgl: <strong>{{ $skTanggal }}</strong></span>
                                </div>
                                <div class="tracking-meta-item">
                                    <i class="far fa-user"></i>
                                    <span>Dari: <strong>{{ Str::limit($skDari, 32) }}</strong></span>
                                </div>
                                <div class="tracking-meta-item">
                                    <i class="far fa-paper-plane"></i>
                                    <span>Kepada: <strong>{{ Str::limit($skKepada, 36) }}</strong></span>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="text-center py-4 text-muted">
                            <i class="far fa-check-circle fa-2x mb-2 d-block" style="color: #cbd5e1;"></i>
                            <span style="font-size: 0.84rem; font-weight: 600;">Tidak ada surat keluar yang sedang diproses</span>
                            <p class="small text-muted mb-0">Tidak ada draf aktif, antrean persetujuan, atau tanda tangan.</p>
                        </div>
                    @endforelse

                    @php
                        $totalSuratKeluarActive = ($suratKeluarDraftCount ?? 0) + ($suratKeluarRevisiCount ?? 0) + ($suratKeluarPersetujuanCount ?? 0) + ($suratKeluarFinalisasiCount ?? 0);
                    @endphp
                    @if ($totalSuratKeluarActive > 0)
                        <a href="{{ route('kotakproses.suratkeluar.draft') }}" class="tracking-btn-view-all">
                            <span>Lihat Semua di Kotak Proses Surat Keluar ({{ $totalSuratKeluarActive }} Berkas)</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    @endif
                </div>
            </div>

            <!-- 2. PANE MEMORANDUM -->
            <div id="pane-tracking-memo" class="tracking-tab-pane">
                <div class="tracking-flow-list">
                    @forelse ($trackingMemoList as $mm)
                        @php
                            $memoStatus = $mm->status_memo;
                            $memoBadgeClass = 'badge-step-draft';
                            $memoStatusLabel = 'Draf';
                            $memoRoute = route('kotakproses.memorandum.draft');

                            if ($memoStatus === \App\Models\Memo::STATUS_REVISI) {
                                $memoBadgeClass = 'badge-step-review';
                                $memoStatusLabel = 'Perlu Revisi';
                                $memoRoute = route('kotakproses.memorandum.draft');
                            } elseif (in_array($memoStatus, [\App\Models\Memo::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim'])) {
                                $memoBadgeClass = 'badge-step-review';
                                $memoStatusLabel = 'Pemeriksaan';
                                $memoRoute = route('memorandum.pemeriksa');
                            } elseif ($memoStatus === \App\Models\Memo::STATUS_MENUNGGU_TTD) {
                                $memoBadgeClass = 'badge-step-ttd';
                                $memoStatusLabel = 'Finalisasi TTD';
                                $memoRoute = route('memorandum.penandatangan');
                            }

                            // Prioritas Dari: Assignment Jabatan -> Jabatan -> Nama Karyawan
                            $memoCreatorActor = $mm->documentActors?->firstWhere('actor_role', 'creator');
                            $memoDari = $memoCreatorActor?->assignment?->jabatan?->nama_jabatan
                                ?? $mm->pembuatAssignment?->jabatan?->nama_jabatan
                                ?? $mm->pembuat?->currentAssignment?->jabatan?->nama_jabatan
                                ?? $mm->pembuat?->jabatan?->nama_jabatan
                                ?? $mm->pembuat?->nama_karyawan
                                ?? '-';

                            // Prioritas Kepada: Jika ada custom (kepada_custom / manual_label), utamakan custom terlebih dahulu
                            $memoRecipientFirst = $mm->documentRecipients?->firstWhere('recipient_group', 'kepada');
                            $memoManualRecipient = $mm->documentRecipients?->first(fn ($r) => filled($r->manual_label));
                            $memoPenerimaRow = $mm->penerima?->first();

                            $memoCustomKepada = filled($mm->kepada_custom)
                                ? $mm->kepada_custom
                                : ($memoManualRecipient?->manual_label
                                    ?: ($memoRecipientFirst?->manual_label ?: null));

                            $memoKepada = $memoCustomKepada
                                ?: ($memoRecipientFirst?->assignment?->jabatan?->nama_jabatan
                                    ?? $memoPenerimaRow?->assignment?->jabatan?->nama_jabatan
                                    ?? $memoPenerimaRow?->karyawan?->currentAssignment?->jabatan?->nama_jabatan
                                    ?? $memoPenerimaRow?->karyawan?->jabatan?->nama_jabatan
                                    ?? $memoPenerimaRow?->karyawan?->nama_karyawan
                                    ?? '-');

                            $memoTanggal = $mm->tanggal_memo ? \Carbon\Carbon::parse($mm->tanggal_memo)->translatedFormat('d M Y') : ($mm->created_at ? $mm->created_at->translatedFormat('d M Y') : '-');
                        @endphp
                        <a href="{{ $memoRoute }}" class="tracking-doc-card">
                            <div class="tracking-doc-top">
                                <div>
                                    <div class="tracking-doc-perihal">{{ $mm->perihal ?: '(Tanpa Perihal)' }}</div>
                                    <span class="tracking-doc-no">
                                        <i class="fas fa-hashtag text-muted mr-1"></i>{{ $mm->nomor_memo ?: 'Nomor Belum Terbit' }}
                                    </span>
                                </div>
                                <span class="tracking-step-badge {{ $memoBadgeClass }}">{{ $memoStatusLabel }}</span>
                            </div>
                            <div class="tracking-doc-meta-row">
                                <div class="tracking-meta-item">
                                    <i class="far fa-calendar-alt"></i>
                                    <span>Tgl: <strong>{{ $memoTanggal }}</strong></span>
                                </div>
                                <div class="tracking-meta-item">
                                    <i class="far fa-user"></i>
                                    <span>Dari: <strong>{{ Str::limit($memoDari, 32) }}</strong></span>
                                </div>
                                <div class="tracking-meta-item">
                                    <i class="far fa-paper-plane"></i>
                                    <span>Kepada: <strong>{{ Str::limit($memoKepada, 36) }}</strong></span>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="text-center py-4 text-muted">
                            <i class="far fa-check-circle fa-2x mb-2 d-block" style="color: #cbd5e1;"></i>
                            <span style="font-size: 0.84rem; font-weight: 600;">Tidak ada memorandum yang sedang diproses</span>
                            <p class="small text-muted mb-0">Tidak ada draf aktif, antrean paraf, atau penandatanganan.</p>
                        </div>
                    @endforelse

                    @php
                        $totalMemoActive = ($memoDraftCount ?? 0) + ($pendingRevisi ?? 0) + ($memoPersetujuanCount ?? $pendingPemeriksa ?? 0) + ($memoFinalisasiCount ?? $pendingTtd ?? 0);
                    @endphp
                    @if ($totalMemoActive > 0)
                        <a href="{{ route('kotakproses.memorandum.draft') }}" class="tracking-btn-view-all">
                            <span>Lihat Semua di Kotak Proses Memorandum ({{ $totalMemoActive }} Berkas)</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    @endif
                </div>
            </div>

            <!-- 3. PANE SURAT TUGAS -->
            <div id="pane-tracking-tugas" class="tracking-tab-pane">
                <div class="tracking-flow-list">
                    @forelse ($trackingSuratTugasList as $st)
                        @php
                            $stStatus = $st->status_surat;
                            $stBadgeClass = 'badge-step-draft';
                            $stStatusLabel = 'Draf';
                            $stRoute = route('kotakproses.surattugas.draft');

                            if ($stStatus === \App\Models\SuratTugas::STATUS_REVISI) {
                                $stBadgeClass = 'badge-step-review';
                                $stStatusLabel = 'Revisi';
                                $stRoute = route('kotakproses.surattugas.draft');
                            } elseif (in_array($stStatus, [\App\Models\SuratTugas::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim'])) {
                                $stBadgeClass = 'badge-step-review';
                                $stStatusLabel = 'Pemeriksaan';
                                $stRoute = route('kotakproses.surattugas.persetujuan');
                            } elseif ($stStatus === \App\Models\SuratTugas::STATUS_MENUNGGU_TTD) {
                                $stBadgeClass = 'badge-step-ttd';
                                $stStatusLabel = 'Finalisasi TTD';
                                $stRoute = route('kotakproses.surattugas.finalisasi');
                            }

                            // Prioritas Dari: Assignment Jabatan Pembuat -> Jabatan -> Nama Karyawan
                            $stDari = $st->pembuat?->currentAssignment?->jabatan?->nama_jabatan
                                ?? $st->pembuat?->jabatan?->nama_jabatan
                                ?? $st->pembuat?->nama_karyawan
                                ?? '-';

                            // Prioritas Kepada: Jabatan Personil -> Tempat Tugas -> Nama Personil
                            $stPersonilFirst = $st->personil?->first();
                            $stKepada = $stPersonilFirst?->karyawan?->currentAssignment?->jabatan?->nama_jabatan
                                ?? $stPersonilFirst?->karyawan?->jabatan?->nama_jabatan
                                ?? ($st->tempat_tugas ?: ($stPersonilFirst?->karyawan?->nama_karyawan ?: '-'));

                            $stTanggal = $st->tanggal_surat ? \Carbon\Carbon::parse($st->tanggal_surat)->translatedFormat('d M Y') : ($st->created_at ? $st->created_at->translatedFormat('d M Y') : '-');
                        @endphp
                        <a href="{{ $stRoute }}" class="tracking-doc-card">
                            <div class="tracking-doc-top">
                                <div>
                                    <div class="tracking-doc-perihal">{{ $st->perihal ?: '(Tanpa Perihal)' }}</div>
                                    <span class="tracking-doc-no">
                                        <i class="fas fa-hashtag text-muted mr-1"></i>{{ $st->nomor_surat ?: 'Nomor Belum Terbit' }}
                                    </span>
                                </div>
                                <span class="tracking-step-badge {{ $stBadgeClass }}">{{ $stStatusLabel }}</span>
                            </div>
                            <div class="tracking-doc-meta-row">
                                <div class="tracking-meta-item">
                                    <i class="far fa-calendar-alt"></i>
                                    <span>Tgl: <strong>{{ $stTanggal }}</strong></span>
                                </div>
                                <div class="tracking-meta-item">
                                    <i class="far fa-user"></i>
                                    <span>Dari: <strong>{{ Str::limit($stDari, 32) }}</strong></span>
                                </div>
                                <div class="tracking-meta-item">
                                    <i class="far fa-map-marker-alt"></i>
                                    <span>Tugas/Kepada: <strong>{{ Str::limit($stKepada, 36) }}</strong></span>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="text-center py-4 text-muted">
                            <i class="far fa-check-circle fa-2x mb-2 d-block" style="color: #cbd5e1;"></i>
                            <span style="font-size: 0.84rem; font-weight: 600;">Tidak ada surat tugas yang sedang diproses</span>
                            <p class="small text-muted mb-0">Tidak ada draf aktif, antrean verifikasi, atau tanda tangan.</p>
                        </div>
                    @endforelse

                    @php
                        $totalSuratTugasActive = ($suratTugasDraftCount ?? 0) + ($suratTugasPersetujuanCount ?? 0) + ($suratTugasFinalisasiCount ?? 0);
                    @endphp
                    @if ($totalSuratTugasActive > 0)
                        <a href="{{ route('kotakproses.surattugas.draft') }}" class="tracking-btn-view-all">
                            <span>Lihat Semua di Kotak Proses Surat Tugas ({{ $totalSuratTugasActive }} Berkas)</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function switchTrackingTab(tabKey, element) {
        // Remove active class from all buttons
        document.querySelectorAll('.tracking-tab-btn').forEach(function(btn) {
            btn.classList.remove('active');
        });
        // Add active class to clicked button
        if (element) {
            element.classList.add('active');
        }

        // Hide all panes
        document.querySelectorAll('.tracking-tab-pane').forEach(function(pane) {
            pane.classList.remove('active');
        });

        // Show target pane
        var targetPane = document.getElementById('pane-tracking-' + tabKey);
        if (targetPane) {
            targetPane.classList.add('active');
        }
    }
</script>
@endpush

