@extends('layouts.app')

@section('title', (auth()->user()?->isSuperAdmin() ? 'Dashboard Monitoring Super Admin' : 'Dashboard Monitoring Admin') . ' - SIPADI')

@push('styles')
    <!-- ApexCharts CSS via CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/apexcharts@3.37.1/dist/apexcharts.css">
    <style>
        :root {
            --sp-primary: #17365d;
            --sp-primary-hover: #0f2542;
            --sp-accent-blue: #1b75d0;
            --sp-success: #10b981;
            --sp-warning: #f59e0b;
            --sp-danger: #ef4444;
            --sp-purple: #8b5cf6;
            --sp-dark: #1e293b;
            --sp-muted: #64748b;
            --sp-border: #e2e8f0;
            --sp-bg-card: #ffffff;
            --sp-bg-soft: #f8fafc;
        }

        .superadmin-monitoring-container {
            padding-bottom: 2rem;
            color: var(--sp-dark);
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        /* HEADER SECTION */
        .sp-dash-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-bottom: 1.15rem;
            padding-top: 0.2rem;
        }

        .sp-dash-title-group h1 {
            font-size: 1.55rem;
            font-weight: 700;
            color: var(--sp-dark);
            margin: 0 0 0.15rem 0;
            letter-spacing: -0.02em;
        }

        .sp-dash-title-group .sp-dash-subtitle {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--sp-muted);
            margin: 0;
        }

        .sp-dash-datetime {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            flex-wrap: wrap;
        }

        .sp-time-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 9999px;
            padding: 0.4rem 0.9rem;
            font-size: 0.82rem;
            font-weight: 600;
            color: #334155;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .sp-time-badge i {
            color: var(--sp-accent-blue);
            font-size: 0.9rem;
        }

        /* KPI CARDS (5 IN A ROW) */
        .sp-kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0.75rem;
            margin-bottom: 1.15rem;
        }

        .sp-kpi-card {
            background: #ffffff;
            border: 1px solid #e8edf5;
            border-radius: 0.65rem;
            padding: 0.85rem 0.9rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            min-width: 0;
        }

        .sp-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
            border-color: #cbd5e1;
            color: inherit;
            text-decoration: none;
        }

        .sp-kpi-top {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 0.65rem;
        }

        .sp-kpi-icon-wrap {
            width: 38px;
            height: 38px;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .sp-kpi-icon-blue { background: #eff6ff; color: #2563eb; }
        .sp-kpi-icon-green { background: #ecfdf5; color: #10b981; }
        .sp-kpi-icon-purple { background: #f5f3ff; color: #8b5cf6; }
        .sp-kpi-icon-red { background: #fef2f2; color: #ef4444; }
        .sp-kpi-icon-amber { background: #fffbeb; color: #f59e0b; }

        .sp-kpi-label-group {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex: 1;
            min-width: 0;
        }

        .sp-kpi-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #475569;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sp-kpi-chevron {
            color: #94a3b8;
            font-size: 0.7rem;
            margin-left: 0.25rem;
            flex-shrink: 0;
        }

        .sp-kpi-value {
            font-size: 1.6rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.1;
            margin-bottom: 0.45rem;
            letter-spacing: -0.03em;
        }

        .sp-kpi-value.danger {
            color: #dc2626;
        }

        .sp-kpi-value.warning {
            color: #d97706;
        }

        .sp-kpi-progress-wrap {
            margin-top: auto;
        }

        .sp-progress-bar-bg {
            height: 5px;
            background: #e2e8f0;
            border-radius: 9999px;
            overflow: hidden;
            margin-bottom: 0.35rem;
        }

        .sp-progress-bar-fill {
            height: 100%;
            background: #10b981;
            border-radius: 9999px;
        }

        .sp-kpi-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.68rem;
            color: #64748b;
            font-weight: 500;
            gap: 0.25rem;
        }

        .sp-kpi-footer span:first-child {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sp-kpi-footer .percent {
            font-weight: 700;
            color: #10b981;
            flex-shrink: 0;
        }

        .sp-kpi-badge-trend {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.7rem;
            font-weight: 600;
            color: #10b981;
            line-height: 1.2;
        }

        .sp-kpi-subtext {
            font-size: 0.67rem;
            color: #94a3b8;
            margin-top: 0.2rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.2;
        }

        .sp-kpi-action-link {
            font-size: 0.72rem;
            font-weight: 600;
            color: #dc2626;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            line-height: 1.2;
        }

        /* CHART GRID (2 COLUMNS) */
        .sp-chart-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 0.85rem;
            margin-bottom: 1.15rem;
        }

        .sp-card {
            background: #ffffff;
            border: 1px solid #e8edf5;
            border-radius: 0.75rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .sp-card-header {
            padding: 0.85rem 1.15rem;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #ffffff;
        }

        .sp-card-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.55rem;
        }

        .sp-card-title i {
            font-size: 1rem;
            color: var(--sp-accent-blue);
        }

        .sp-card-filter-btn {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.45rem;
            padding: 0.25rem 0.6rem;
            font-size: 0.76rem;
            font-weight: 600;
            color: #475569;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            cursor: pointer;
            transition: all 0.15s ease;
            user-select: none;
        }

        .sp-card-filter-btn:hover,
        .sp-card-filter-btn:focus {
            background: #f1f5f9;
            border-color: #cbd5e1;
            color: #1e293b;
            outline: none;
            box-shadow: none;
        }

        .sp-card-filter-btn.dropdown-toggle::after {
            display: none;
        }

        .sp-filter-dropdown .dropdown-menu {
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -2px rgba(0, 0, 0, 0.04);
            font-size: 0.78rem;
            padding: 0.35rem 0;
            min-width: 155px;
        }

        .sp-filter-dropdown .dropdown-item {
            padding: 0.45rem 0.85rem;
            color: #475569;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: background 0.15s, color 0.15s;
        }

        .sp-filter-dropdown .dropdown-item:hover {
            background-color: #f8fafc;
            color: #0f172a;
        }

        .sp-filter-dropdown .dropdown-item.active {
            background-color: #eff6ff;
            color: #2563eb;
            font-weight: 600;
        }

        .sp-card-link {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--sp-accent-blue);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .sp-card-link:hover {
            color: var(--sp-primary-hover);
            text-decoration: none;
        }

        .sp-card-link.danger {
            color: #dc2626;
        }

        .sp-card-link.danger:hover {
            color: #b91c1c;
        }

        .sp-card-body {
            padding: 1.1rem;
            flex: 1;
        }

        /* 3-COLUMN MONITORING ROW */
        .sp-monitoring-grid {
            display: grid;
            grid-template-columns: 1.25fr 1.15fr 1.1fr;
            gap: 0.85rem;
            margin-bottom: 1.15rem;
        }

        /* ACTIVITY LIST */
        .sp-activity-list {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }

        .sp-activity-item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            position: relative;
        }

        .sp-activity-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            flex-shrink: 0;
            margin-top: 0.1rem;
        }

        .sp-activity-time {
            font-size: 0.75rem;
            font-weight: 600;
            color: #64748b;
            min-width: 40px;
            margin-top: 0.35rem;
            flex-shrink: 0;
        }

        .sp-activity-info {
            flex: 1;
            min-width: 0;
        }

        .sp-activity-text {
            font-size: 0.82rem;
            font-weight: 600;
            color: #1e293b;
            margin: 0 0 0.15rem 0;
            line-height: 1.35;
        }

        .sp-activity-sub {
            font-size: 0.72rem;
            color: #64748b;
            margin: 0;
            line-height: 1.3;
        }

        /* PERLU PERHATIAN LIST */
        .sp-attention-list {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }

        .sp-attention-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.6rem 0.8rem;
            background: #ffffff;
            border: 1px solid #f1f5f9;
            border-radius: 0.55rem;
            transition: all 0.15s ease;
            text-decoration: none;
            color: inherit;
        }

        .sp-attention-item:hover {
            background: #f8fafc;
            border-color: #e2e8f0;
            transform: translateX(2px);
            text-decoration: none;
            color: inherit;
        }

        .sp-attention-left {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            min-width: 0;
        }

        .sp-attention-badge {
            min-width: 32px;
            width: auto;
            height: 28px;
            padding: 0 0.45rem;
            border-radius: 0.45rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            font-size: 0.72rem;
            font-weight: 700;
            flex-shrink: 0;
            white-space: nowrap;
        }

        .sp-badge-danger { background: #fee2e2; color: #ef4444; }
        .sp-badge-warning { background: #fef3c7; color: #d97706; }
        .sp-badge-info { background: #e0f2fe; color: #0284c7; }

        .sp-attention-title {
            font-size: 0.8rem;
            font-weight: 600;
            color: #1e293b;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sp-attention-sub {
            font-size: 0.7rem;
            color: #64748b;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sp-attention-arrow {
            color: #94a3b8;
            font-size: 0.72rem;
            margin-left: 0.5rem;
            flex-shrink: 0;
        }

        /* STATUS ASSIGNMENT DONUT & BREAKDOWN */
        .sp-assignment-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            height: 100%;
        }

        .sp-donut-chart-box {
            flex: 1;
            min-width: 160px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sp-assignment-legend-list {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
            flex: 1.15;
        }

        .sp-legend-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.76rem;
        }

        .sp-legend-label-group {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            color: #334155;
            font-weight: 500;
        }

        .sp-legend-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .sp-legend-value-group {
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        .sp-legend-count {
            font-weight: 700;
            color: #0f172a;
        }

        .sp-legend-pct {
            color: #64748b;
            font-size: 0.7rem;
        }

        /* BOTTOM SECTION: MASTER DATA SUMMARY */
        .sp-master-summary-card {
            background: #ffffff;
            border: 1px solid #e8edf5;
            border-radius: 0.75rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
            padding: 0.95rem 1.15rem;
        }

        .sp-master-summary-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.8rem;
        }

        .sp-master-grid {
            display: grid;
            grid-template-columns: repeat(8, minmax(0, 1fr));
            gap: 0.65rem;
        }

        .sp-master-badge-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.6rem 0.55rem;
            display: flex;
            align-items: center;
            gap: 0.55rem;
            text-decoration: none;
            color: inherit;
            transition: all 0.15s ease;
            min-width: 0;
        }

        .sp-master-badge-item:hover {
            background: #eff6ff;
            border-color: #bfdbfe;
            transform: translateY(-1px);
            text-decoration: none;
            color: inherit;
        }

        .sp-master-badge-icon {
            font-size: 1.05rem;
            color: var(--sp-accent-blue);
            flex-shrink: 0;
        }

        .sp-master-badge-content {
            min-width: 0;
        }

        .sp-master-badge-count {
            font-size: 0.98rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.1;
        }

        .sp-master-badge-label {
            font-size: 0.67rem;
            font-weight: 600;
            color: #64748b;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* RESPONSIVE BREAKPOINTS */
        @media (max-width: 1200px) {
            .sp-kpi-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
            .sp-chart-grid {
                grid-template-columns: 1fr;
            }
            .sp-monitoring-grid {
                grid-template-columns: 1fr;
            }
            .sp-master-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        @media (max-width: 768px) {
            .sp-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .sp-master-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .sp-dash-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .sp-dash-title-group h1 {
                font-size: 1.35rem;
            }
            .sp-assignment-container {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .sp-kpi-grid {
                grid-template-columns: 1fr;
            }
            .sp-master-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
<div class="superadmin-monitoring-container container-fluid px-3 pt-2">

    <!-- HEADER MONITORING SUPERADMIN / ADMIN -->
    <div class="sp-dash-header">
        <div class="sp-dash-title-group">
            <h1>Selamat Datang, {{ auth()->user()?->isSuperAdmin() ? 'Super Admin' : (auth()->user()?->isAdmin() ? 'Admin' : (auth()->user()?->nama_karyawan ?? 'Pengguna')) }}</h1>
            <p class="sp-dash-subtitle">{{ auth()->user()?->isSuperAdmin() ? 'Monitoring Sistem SIPADI' : 'Panel Operasional & Monitoring Sistem SIPADI' }}</p>
        </div>
        <div class="sp-dash-datetime">
            <div class="sp-time-badge" style="background: {{ ($securityMonitoring['badge_class'] ?? 'success') === 'danger' ? '#fef2f2; border-color: #fecaca; color: #dc2626;' : (($securityMonitoring['badge_class'] ?? 'success') === 'warning' ? '#fffbeb; border-color: #fde68a; color: #d97706;' : '#f0fdf4; border-color: #bbf7d0; color: #16a34a;') }}; font-weight: 600;">
                <i class="fas fa-shield-alt"></i>
                <span>Keamanan: {{ $securityMonitoring['status'] ?? 'AMAN' }}</span>
            </div>
            <div class="sp-time-badge" id="spCurrentDateBadge">
                <i class="far fa-calendar-alt"></i>
                <span id="spCurrentDateText">Selasa, 06 Okt 2026</span>
            </div>
            <div class="sp-time-badge" id="spCurrentTimeBadge">
                <i class="far fa-clock"></i>
                <span id="spCurrentTimeText">11:00 WIB</span>
            </div>
        </div>
    </div>

    @if (isset($dashboardAlerts) && $dashboardAlerts->isNotEmpty())
        @include('partials.dashboard-alert-slider', ['alerts' => $dashboardAlerts])
    @endif

    <!-- KPI CARDS — 5 CARDS -->
    <div class="sp-kpi-grid">
        <!-- 1. User Aktif -->
        <a href="{{ route('superadmin.karyawan.index', ['status' => 'aktif']) }}" class="sp-kpi-card" id="kpiCardUser" title="Klik untuk melihat user aktif">
            <div>
                <div class="sp-kpi-top">
                    <div class="sp-kpi-icon-wrap sp-kpi-icon-blue">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="sp-kpi-label-group">
                        <span class="sp-kpi-label">User Aktif</span>
                        <i class="fas fa-chevron-right sp-kpi-chevron"></i>
                    </div>
                </div>
                <div class="sp-kpi-value">{{ number_format($kpi['user']['aktif']) }} / {{ number_format($kpi['user']['total']) }}</div>
            </div>
            <div class="sp-kpi-progress-wrap">
                <div class="sp-progress-bar-bg">
                    <div class="sp-progress-bar-fill" style="width: {{ $kpi['user']['percent'] }}%;"></div>
                </div>
                <div class="sp-kpi-footer">
                    <span>{{ number_format($kpi['user']['aktif']) }} aktif · {{ number_format($kpi['user']['tidak_aktif']) }} tidak aktif</span>
                    <span class="percent">{{ $kpi['user']['percent'] }}%</span>
                </div>
            </div>
        </a>

        <!-- 2. Assignment Aktif -->
        <a href="{{ route('superadmin.jabatan-assignment.index', ['status' => 'aktif']) }}" class="sp-kpi-card" id="kpiCardAssignment" title="Klik untuk melihat assignment aktif">
            <div>
                <div class="sp-kpi-top">
                    <div class="sp-kpi-icon-wrap sp-kpi-icon-green">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="sp-kpi-label-group">
                        <span class="sp-kpi-label">Assignment Aktif</span>
                        <i class="fas fa-chevron-right sp-kpi-chevron"></i>
                    </div>
                </div>
                <div class="sp-kpi-value">{{ number_format($kpi['assignment']['aktif']) }}</div>
            </div>
            <div class="sp-kpi-progress-wrap">
                <div class="sp-progress-bar-bg">
                    <div class="sp-progress-bar-fill" style="width: {{ $kpi['assignment']['percent'] }}%;"></div>
                </div>
                <div class="sp-kpi-footer">
                    <span>Total {{ number_format($kpi['assignment']['total']) }} assignment</span>
                    <span class="percent">{{ $kpi['assignment']['percent'] }}%</span>
                </div>
            </div>
        </a>

        <!-- 3. Total Dokumen Bulan Ini -->
        <div class="sp-kpi-card" id="kpiCardDokumen" role="button" tabindex="0" data-toggle="modal" data-target="#modalDetailDokumen" title="Klik untuk melihat rincian dokumen bulan ini">
            <div>
                <div class="sp-kpi-top">
                    <div class="sp-kpi-icon-wrap sp-kpi-icon-purple">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="sp-kpi-label-group">
                        <span class="sp-kpi-label">Total Dokumen Bulan Ini</span>
                        <i class="fas fa-chevron-right sp-kpi-chevron"></i>
                    </div>
                </div>
                <div class="sp-kpi-value">{{ number_format($kpi['dokumen']['total']) }}</div>
            </div>
            <div class="sp-kpi-progress-wrap">
                <div class="sp-kpi-badge-trend">
                    <i class="fas fa-arrow-{{ $kpi['dokumen']['is_up'] ? 'up' : 'down' }}"></i>
                    {{ $kpi['dokumen']['growth_pct'] }}% dari bulan lalu
                </div>
                <div class="sp-kpi-subtext">Surat Masuk, Surat Keluar, Memorandum</div>
            </div>
        </div>

        <!-- 4. Perlu Perhatian -->
        <a href="{{ route('superadmin.perlu-perhatian.index') }}" class="sp-kpi-card" id="kpiCardPerhatian" title="Klik untuk pemeriksaan seluruh alert sistem">
            <div>
                <div class="sp-kpi-top">
                    <div class="sp-kpi-icon-wrap sp-kpi-icon-red">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="sp-kpi-label-group">
                        <span class="sp-kpi-label">Perlu Perhatian</span>
                        <i class="fas fa-chevron-right sp-kpi-chevron"></i>
                    </div>
                </div>
                <div class="sp-kpi-value {{ $kpi['perhatian']['total'] > 0 ? 'warning' : '' }}">{{ number_format($kpi['perhatian']['total']) }}</div>
            </div>
            <div class="sp-kpi-progress-wrap">
                <span class="sp-kpi-action-link">
                    Lihat detail &rarr;
                </span>
                <div class="sp-kpi-subtext">Data yang perlu ditindaklanjuti</div>
            </div>
        </a>

        <!-- 5. Aktivitas Hari Ini -->
        <a href="{{ route('superadmin.activity-log.index', ['periode' => 'today']) }}" class="sp-kpi-card" id="kpiCardAktivitas" title="Klik untuk melihat aktivitas sistem hari ini">
            <div>
                <div class="sp-kpi-top">
                    <div class="sp-kpi-icon-wrap sp-kpi-icon-amber">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="sp-kpi-label-group">
                        <span class="sp-kpi-label">Aktivitas Hari Ini</span>
                        <i class="fas fa-chevron-right sp-kpi-chevron"></i>
                    </div>
                </div>
                <div class="sp-kpi-value">{{ number_format($kpi['aktivitas']['total']) }}</div>
            </div>
            <div class="sp-kpi-progress-wrap">
                <div class="sp-kpi-badge-trend">
                    <i class="fas fa-arrow-{{ $kpi['aktivitas']['is_up'] ? 'up' : 'down' }}"></i>
                    {{ $kpi['aktivitas']['growth_pct'] }}% dari kemarin
                </div>
                <div class="sp-kpi-subtext">Pembuatan, disposisi, persetujuan</div>
            </div>
        </a>
    </div>

    <!-- PUSAT MONITORING KEAMANAN & ALARM SISTEM (DITAIKKAN) -->
    <div class="sp-security-monitor-card mb-4" id="monitoring-keamanan" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.25rem 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: {{ ($securityMonitoring['badge_class'] ?? 'success') === 'danger' ? '#fef2f2' : (($securityMonitoring['badge_class'] ?? 'success') === 'warning' ? '#fffbeb' : '#f0fdf4') }}; color: {{ ($securityMonitoring['badge_class'] ?? 'success') === 'danger' ? '#dc2626' : (($securityMonitoring['badge_class'] ?? 'success') === 'warning' ? '#d97706' : '#16a34a') }}; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div>
                    <h3 class="sp-card-title mb-0" style="font-size: 1rem; font-weight: 700; color: #0f172a;">
                        Pusat Monitoring Keamanan & Alarm Sistem
                    </h3>
                    <p class="mb-0 text-muted" style="font-size: 0.78rem;">
                        Pemantauan anomali login, percobaan intrusi, dan integritas autentikasi real-time
                    </p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge badge-pill px-3 py-2" style="font-size: 0.8rem; font-weight: 600; background: {{ ($securityMonitoring['badge_class'] ?? 'success') === 'danger' ? '#fee2e2; color: #991b1b; border: 1px solid #fecaca;' : (($securityMonitoring['badge_class'] ?? 'success') === 'warning' ? '#fef3c7; color: #92400e; border: 1px solid #fde68a;' : '#dcfce7; color: #166534; border: 1px solid #bbf7d0;') }}">
                    <i class="fas {{ ($securityMonitoring['badge_class'] ?? 'success') === 'danger' ? 'fa-exclamation-circle' : (($securityMonitoring['badge_class'] ?? 'success') === 'warning' ? 'fa-exclamation-triangle' : 'fa-check-circle') }} mr-1"></i>
                    Status: {{ $securityMonitoring['status'] ?? 'AMAN' }}
                </span>
                <a href="{{ route('superadmin.activity-log.index') }}" class="sp-card-link" style="font-size: 0.8rem;" title="Lihat seluruh log aktivitas">
                    Log Lengkap &rarr;
                </a>
            </div>
        </div>

        <!-- Metric Grid -->
        <div class="row g-3 mb-3">
            <div class="col-md-3 col-sm-6 mb-2">
                <div class="p-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                    <div class="text-muted small font-weight-bold text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px;">Login Gagal Hari Ini</div>
                    <div class="d-flex align-items-baseline justify-content-between mt-1">
                        <span class="h4 font-weight-bold mb-0 {{ ($securityMonitoring['failed_logins_today'] ?? 0) > 0 ? 'text-danger' : 'text-dark' }}">
                            {{ number_format($securityMonitoring['failed_logins_today'] ?? 0) }}
                        </span>
                        <span class="badge {{ ($securityMonitoring['failed_logins_today'] ?? 0) > 0 ? 'badge-danger' : 'badge-light text-muted' }}" style="font-size: 0.7rem;">
                            {{ ($securityMonitoring['failed_logins_today'] ?? 0) > 0 ? 'Perlu Tinjau' : 'Nol Anomali' }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 mb-2">
                <div class="p-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                    <div class="text-muted small font-weight-bold text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px;">Login Sukses Hari Ini</div>
                    <div class="d-flex align-items-baseline justify-content-between mt-1">
                        <span class="h4 font-weight-bold text-success mb-0">
                            {{ number_format($securityMonitoring['success_logins_today'] ?? 0) }}
                        </span>
                        <span class="badge badge-light text-success border border-success" style="font-size: 0.7rem;">
                            Autentikasi Sah
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 mb-2">
                <div class="p-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                    <div class="text-muted small font-weight-bold text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px;">User Online (1 Jam)</div>
                    <div class="d-flex align-items-baseline justify-content-between mt-1">
                        <span class="h4 font-weight-bold text-primary mb-0">
                            {{ number_format($securityMonitoring['total_online'] ?? 0) }}
                        </span>
                        <a href="{{ route('superadmin.monitoring-login.index') }}" class="badge badge-light text-primary" style="font-size: 0.7rem;">
                            Pantau Sesi &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 mb-2">
                <div class="p-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                    <div class="text-muted small font-weight-bold text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px;">Proteksi Brute-Force</div>
                    <div class="d-flex align-items-baseline justify-content-between mt-1">
                        <span class="h5 font-weight-bold text-dark mb-0">
                            Rate Limiter
                        </span>
                        <span class="badge badge-success" style="font-size: 0.7rem;">
                            Aktif (Maks 5x)
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel 5 Aktivitas Autentikasi / Percobaan Akses Terakhir -->
        <div class="table-responsive rounded border">
            <table class="table table-hover table-sm mb-0" style="font-size: 0.8rem;">
                <thead style="background: #f1f5f9; color: #475569;">
                    <tr>
                        <th class="py-2 px-3" style="width: 140px;">Waktu</th>
                        <th class="py-2 px-3">Pengguna / Akun</th>
                        <th class="py-2 px-3">Alamat IP</th>
                        <th class="py-2 px-3">Status</th>
                        <th class="py-2 px-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($securityMonitoring['recent_auth_logs'] ?? [] as $log)
                        <tr>
                            <td class="py-2 px-3 text-muted">
                                <i class="far fa-clock mr-1 text-muted"></i>
                                {{ $log->created_at ? $log->created_at->format('H:i:s d/m/Y') : '-' }}
                            </td>
                            <td class="py-2 px-3 font-weight-bold text-dark">
                                {{ $log->nama_karyawan_snapshot ?: ($log->karyawan?->nama_karyawan ?? 'Tamu / Anonim') }}
                            </td>
                            <td class="py-2 px-3">
                                <code>{{ $log->ip_address ?: '-' }}</code>
                            </td>
                            <td class="py-2 px-3">
                                @if ($log->is_success)
                                    <span class="badge badge-success px-2 py-1" style="font-size: 0.72rem;">Sukses</span>
                                @else
                                    <span class="badge badge-danger px-2 py-1" style="font-size: 0.72rem;">Gagal</span>
                                @endif
                            </td>
                            <td class="py-2 px-3 text-muted">
                                {{ $log->deskripsi ?: $log->aksi }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-3 text-muted">
                                Belum ada log autentikasi tercatat hari ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ROW CHART: TREN & DOKUMEN PER JENIS (DI BAWAH MONITORING KEAMANAN) -->
    <div class="sp-chart-grid mb-4">
        <!-- Kiri: Tren Dokumen -->
        <div class="sp-card">
            <div class="sp-card-header">
                <h3 class="sp-card-title">
                    <i class="fas fa-chart-line"></i>
                    <span id="titleTrenDokumen">Tren Dokumen ({{ $chartTren7Hari['label'] ?? '7 Hari Terakhir' }})</span>
                </h3>
                <div class="dropdown sp-filter-dropdown">
                    <button class="sp-card-filter-btn dropdown-toggle" type="button" id="dropdownTrenDokumen" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span id="labelFilterTren">{{ $chartTren7Hari['label'] ?? '7 Hari Terakhir' }}</span>
                        <i class="fas fa-chevron-down text-muted"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownTrenDokumen">
                        <a class="dropdown-item filter-tren-btn {{ ($selectedDays ?? 7) == 7 ? 'active' : '' }}" href="javascript:void(0)" data-days="7">
                            <span>7 Hari Terakhir</span>
                            @if(($selectedDays ?? 7) == 7)<i class="fas fa-check text-primary"></i>@endif
                        </a>
                        <a class="dropdown-item filter-tren-btn {{ ($selectedDays ?? 7) == 14 ? 'active' : '' }}" href="javascript:void(0)" data-days="14">
                            <span>14 Hari Terakhir</span>
                            @if(($selectedDays ?? 7) == 14)<i class="fas fa-check text-primary"></i>@endif
                        </a>
                        <a class="dropdown-item filter-tren-btn {{ ($selectedDays ?? 7) == 30 ? 'active' : '' }}" href="javascript:void(0)" data-days="30">
                            <span>30 Hari Terakhir</span>
                            @if(($selectedDays ?? 7) == 30)<i class="fas fa-check text-primary"></i>@endif
                        </a>
                    </div>
                </div>
            </div>
            <div class="sp-card-body">
                <div id="chartTrenDokumen" style="min-height: 270px;"></div>
            </div>
        </div>

        <!-- Kanan: Jumlah Dokumen per Jenis -->
        <div class="sp-card">
            <div class="sp-card-header">
                <h3 class="sp-card-title">
                    <i class="fas fa-chart-bar"></i>
                    <span id="titleDokumenJenis">Jumlah Dokumen per Jenis (<span id="titleLabelJenis">{{ $chartDokumenJenis['periodLabel'] ?? 'Bulan Ini' }}</span>)</span>
                </h3>
                <div class="dropdown sp-filter-dropdown">
                    <button class="sp-card-filter-btn dropdown-toggle" type="button" id="dropdownDokumenJenis" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span id="labelFilterJenis">{{ $chartDokumenJenis['periodLabel'] ?? 'Bulan Ini' }}</span>
                        <i class="fas fa-chevron-down text-muted"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownDokumenJenis">
                        <a class="dropdown-item filter-jenis-btn {{ ($selectedPeriod ?? 'bulan_ini') === 'bulan_ini' ? 'active' : '' }}" href="javascript:void(0)" data-period="bulan_ini">
                            <span>Bulan Ini</span>
                            @if(($selectedPeriod ?? 'bulan_ini') === 'bulan_ini')<i class="fas fa-check text-primary"></i>@endif
                        </a>
                        <a class="dropdown-item filter-jenis-btn {{ ($selectedPeriod ?? 'bulan_ini') === 'bulan_lalu' ? 'active' : '' }}" href="javascript:void(0)" data-period="bulan_lalu">
                            <span>Bulan Lalu</span>
                            @if(($selectedPeriod ?? 'bulan_ini') === 'bulan_lalu')<i class="fas fa-check text-primary"></i>@endif
                        </a>
                        <a class="dropdown-item filter-jenis-btn {{ ($selectedPeriod ?? 'bulan_ini') === 'tahun_ini' ? 'active' : '' }}" href="javascript:void(0)" data-period="tahun_ini">
                            <span>Tahun Ini</span>
                            @if(($selectedPeriod ?? 'bulan_ini') === 'tahun_ini')<i class="fas fa-check text-primary"></i>@endif
                        </a>
                    </div>
                </div>
            </div>
            <div class="sp-card-body">
                <div id="chartDokumenJenis" style="min-height: 270px;"></div>
            </div>
        </div>
    </div>

    <!-- MODAL DETAIL DOKUMEN BULAN INI -->
    <div class="modal fade" id="modalDetailDokumen" tabindex="-1" role="dialog" aria-labelledby="modalDetailDokumenLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title font-weight-bold" id="modalDetailDokumenLabel">
                        <i class="fas fa-file-alt text-primary mr-2"></i>
                        Rincian Dokumen Bulan Ini
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="text-center mb-4">
                        <div class="text-muted small text-uppercase font-weight-bold">Total Dokumen Sistem</div>
                        <div class="display-4 font-weight-bold text-dark mt-1">{{ number_format($kpi['dokumen']['total']) }}</div>
                        <div class="badge badge-pill badge-light border px-3 py-2 mt-2">
                            <i class="fas fa-arrow-{{ $kpi['dokumen']['is_up'] ? 'up text-success' : 'down text-danger' }} mr-1"></i>
                            <strong>{{ $kpi['dokumen']['growth_pct'] }}%</strong> {{ $kpi['dokumen']['is_up'] ? 'meningkat' : 'menurun' }} dari bulan lalu
                        </div>
                    </div>

                    <div class="list-group list-group-flush border-top">
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                            <div>
                                <i class="fas fa-inbox text-primary mr-2" style="width: 18px;"></i>
                                <span class="font-weight-600">Surat Masuk</span>
                            </div>
                            <span class="badge badge-primary badge-pill font-weight-bold" style="font-size: 0.85rem;">
                                {{ number_format($chartDokumenJenis['data'][0] ?? 0) }}
                            </span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                            <div>
                                <i class="fas fa-paper-plane text-success mr-2" style="width: 18px;"></i>
                                <span class="font-weight-600">Surat Keluar</span>
                            </div>
                            <span class="badge badge-success badge-pill font-weight-bold" style="font-size: 0.85rem;">
                                {{ number_format($chartDokumenJenis['data'][1] ?? 0) }}
                            </span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                            <div>
                                <i class="fas fa-sticky-note text-warning mr-2" style="width: 18px;"></i>
                                <span class="font-weight-600">Memorandum</span>
                            </div>
                            <span class="badge badge-warning badge-pill font-weight-bold" style="font-size: 0.85rem;">
                                {{ number_format($chartDokumenJenis['data'][2] ?? 0) }}
                            </span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                            <div>
                                <i class="fas fa-share text-danger mr-2" style="width: 18px;"></i>
                                <span class="font-weight-600">Disposisi Surat</span>
                            </div>
                            <span class="badge badge-danger badge-pill font-weight-bold" style="font-size: 0.85rem;">
                                {{ number_format($chartDokumenJenis['data'][3] ?? 0) }}
                            </span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                            <div>
                                <i class="fas fa-comments text-info mr-2" style="width: 18px;"></i>
                                <span class="font-weight-600">Disposisi Memorandum</span>
                            </div>
                            <span class="badge badge-info badge-pill font-weight-bold" style="font-size: 0.85rem;">
                                {{ number_format($chartDokumenJenis['data'][4] ?? 0) }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
    <!-- ApexCharts JS via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.37.1/dist/apexcharts.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Live clock in WIB format
            function updateClock() {
                const now = new Date();
                const optionsDate = { weekday: 'long', day: '2-digit', month: 'short', year: 'numeric' };
                const dateStr = now.toLocaleDateString('id-ID', optionsDate);
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                
                const dateElem = document.getElementById('spCurrentDateText');
                const timeElem = document.getElementById('spCurrentTimeText');
                if (dateElem) dateElem.textContent = dateStr;
                if (timeElem) timeElem.textContent = hours + ':' + minutes + ' WIB';
            }
            updateClock();
            setInterval(updateClock, 30000);

            // 1. TREN DOKUMEN 7 HARI TERAKHIR (AREA SPLINE CHART)
            const optionsTren = {
                series: {!! json_encode($chartTren7Hari['series']) !!},
                chart: {
                    type: 'area',
                    height: 270,
                    toolbar: { show: false },
                    fontFamily: 'Poppins, sans-serif'
                },
                dataLabels: {
                    enabled: false
                },
                colors: ['#2563eb', '#10b981', '#06b6d4', '#f59e0b', '#8b5cf6'],
                fill: {
                    type: 'gradient',
                    gradient: {
                        shadeIntensity: 1,
                        opacityFrom: 0.22,
                        opacityTo: 0.02,
                        stops: [0, 90, 100]
                    }
                },
                stroke: {
                    curve: 'smooth',
                    width: 2.2
                },
                markers: {
                    size: 3.5,
                    strokeWidth: 2,
                    hover: { size: 6 }
                },
                xaxis: {
                    categories: {!! json_encode($chartTren7Hari['categories']) !!},
                    labels: {
                        style: {
                            colors: '#64748b',
                            fontSize: '11px',
                            fontWeight: 500
                        }
                    },
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: {
                    min: 0,
                    forceNiceScale: true,
                    labels: {
                        style: {
                            colors: '#64748b',
                            fontSize: '11px'
                        }
                    }
                },
                grid: {
                    borderColor: '#f1f5f9',
                    strokeDashArray: 3
                },
                legend: {
                    position: 'bottom',
                    horizontalAlign: 'center',
                    fontSize: '11px',
                    fontWeight: 500,
                    markers: { radius: 12 },
                    itemMargin: { horizontal: 8, vertical: 4 }
                },
                tooltip: {
                    theme: 'light',
                    shared: true,
                    intersect: false
                }
            };
            const chartTren = new ApexCharts(document.querySelector("#chartTrenDokumen"), optionsTren);
            chartTren.render();

            // 2. JUMLAH DOKUMEN PER JENIS (BAR CHART)
            const optionsJenis = {
                series: [{
                    name: 'Jumlah Dokumen',
                    data: {!! json_encode($chartDokumenJenis['data']) !!}
                }],
                chart: {
                    type: 'bar',
                    height: 270,
                    toolbar: { show: false },
                    fontFamily: 'Poppins, sans-serif'
                },
                plotOptions: {
                    bar: {
                        borderRadius: 6,
                        columnWidth: '45%',
                        distributed: true,
                        dataLabels: {
                            position: 'top'
                        }
                    }
                },
                colors: ['#2563eb', '#10b981', '#06b6d4', '#f59e0b', '#8b5cf6'],
                dataLabels: {
                    enabled: true,
                    offsetY: -20,
                    style: {
                        fontSize: '11px',
                        fontWeight: 700,
                        colors: ["#334155"]
                    }
                },
                xaxis: {
                    categories: {!! json_encode($chartDokumenJenis['categories']) !!},
                    labels: {
                        style: {
                            colors: '#64748b',
                            fontSize: '10.5px',
                            fontWeight: 500
                        }
                    },
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: {
                    min: 0,
                    forceNiceScale: true,
                    labels: {
                        style: {
                            colors: '#64748b',
                            fontSize: '11px'
                        }
                    }
                },
                grid: {
                    borderColor: '#f1f5f9',
                    strokeDashArray: 3
                },
                legend: { show: false },
                tooltip: {
                    theme: 'light',
                    y: {
                        formatter: function (val) {
                            return val + " Dokumen";
                        }
                    }
                }
            };
            const chartJenis = new ApexCharts(document.querySelector("#chartDokumenJenis"), optionsJenis);
            chartJenis.render();

            // ==========================================
            // FILTER DROPDOWN: TREN DOKUMEN (AJAX)
            // ==========================================
            document.querySelectorAll('.filter-tren-btn').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    const days = this.getAttribute('data-days');
                    const labelSpan = this.querySelector('span');
                    const labelText = labelSpan ? labelSpan.textContent.trim() : (days + ' Hari Terakhir');

                    // Update UI state
                    document.querySelectorAll('.filter-tren-btn').forEach(function (el) {
                        el.classList.remove('active');
                        const check = el.querySelector('.fa-check');
                        if (check) check.remove();
                    });
                    this.classList.add('active');
                    this.insertAdjacentHTML('beforeend', '<i class="fas fa-check text-primary"></i>');

                    const labelBtn = document.getElementById('labelFilterTren');
                    if (labelBtn) labelBtn.textContent = labelText;
                    const titleTren = document.getElementById('titleTrenDokumen');
                    if (titleTren) titleTren.textContent = 'Tren Dokumen (' + labelText + ')';

                    // Fetch data
                    fetch(`{{ route('superadmin.chart-tren') }}?days=${days}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                        .then(response => response.json())
                        .then(res => {
                            if (res && res.series && res.categories) {
                                chartTren.updateOptions({
                                    xaxis: {
                                        categories: res.categories
                                    },
                                    series: res.series
                                });
                            }
                        })
                        .catch(err => console.error('Error fetching chart tren:', err));
                });
            });

            // ==========================================
            // FILTER DROPDOWN: DOKUMEN PER JENIS (AJAX)
            // ==========================================
            document.querySelectorAll('.filter-jenis-btn').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    const period = this.getAttribute('data-period');
                    const labelSpan = this.querySelector('span');
                    const labelText = labelSpan ? labelSpan.textContent.trim() : '';

                    // Update UI state
                    document.querySelectorAll('.filter-jenis-btn').forEach(function (el) {
                        el.classList.remove('active');
                        const check = el.querySelector('.fa-check');
                        if (check) check.remove();
                    });
                    this.classList.add('active');
                    this.insertAdjacentHTML('beforeend', '<i class="fas fa-check text-primary"></i>');

                    // Fetch data
                    fetch(`{{ route('superadmin.chart-jenis') }}?period=${period}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                        .then(response => response.json())
                        .then(res => {
                            if (res && res.data) {
                                const periodLabel = res.periodLabel || labelText;
                                const labelBtn = document.getElementById('labelFilterJenis');
                                if (labelBtn) labelBtn.textContent = periodLabel;
                                const titleLabel = document.getElementById('titleLabelJenis');
                                if (titleLabel) titleLabel.textContent = periodLabel;

                                chartJenis.updateOptions({
                                    xaxis: {
                                        categories: res.categories
                                    },
                                    series: [{
                                        name: 'Jumlah Dokumen',
                                        data: res.data
                                    }]
                                });
                            }
                        })
                        .catch(err => console.error('Error fetching chart jenis:', err));
                });
            });

            // 3. STATUS ASSIGNMENT JABATAN (DONUT CHART) - GUARD JIKA ELEMEN ADA
            const chartStatusAssignmentEl = document.querySelector("#chartStatusAssignment");
            if (chartStatusAssignmentEl) {
                const totalAssignmentCount = {{ (int) ($statusAssignment['total'] ?? 0) }};
                const optionsStatus = {
                    series: {!! json_encode($statusAssignment['series'] ?? []) !!},
                    chart: {
                        type: 'donut',
                        height: 210,
                        fontFamily: 'Poppins, sans-serif'
                    },
                    labels: ['Aktif', 'Akan Berakhir (< 30 hari)', 'Sudah Berakhir', 'Tanpa User'],
                    colors: ['#10b981', '#f59e0b', '#ef4444', '#94a3b8'],
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '72%',
                                labels: {
                                    show: true,
                                    name: {
                                        show: true,
                                        fontSize: '11px',
                                        fontWeight: 500,
                                        color: '#64748b',
                                        offsetY: 20
                                    },
                                    value: {
                                        show: true,
                                        fontSize: '19px',
                                        fontWeight: 700,
                                        color: '#0f172a',
                                        offsetY: -15,
                                        formatter: function () {
                                            return totalAssignmentCount.toLocaleString('id-ID');
                                        }
                                    },
                                    total: {
                                        show: true,
                                        label: 'Total',
                                        formatter: function () {
                                            return totalAssignmentCount.toLocaleString('id-ID');
                                        }
                                    }
                                }
                            }
                        }
                    },
                    dataLabels: { enabled: false },
                    legend: { show: false },
                    tooltip: {
                        theme: 'light',
                        y: {
                            formatter: function (val) {
                                return val + " Assignment";
                            }
                        }
                    }
                };
                const chartStatus = new ApexCharts(chartStatusAssignmentEl, optionsStatus);
                chartStatus.render();
            }
        });
    </script>
@endpush
