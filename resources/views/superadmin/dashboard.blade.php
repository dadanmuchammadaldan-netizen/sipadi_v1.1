@extends('layouts.app')

@section('title', 'Kelola Master Data Sistem')

@push('styles')
    <style>
        .master-hub-container {
            padding: 0.5rem 0 2rem 0;
            color: #0f172a;
        }

        /* Breadcrumb styling */
        .master-hub-breadcrumb {
            background: transparent;
            padding: 0 0 0.75rem 0;
            margin: 0;
            font-size: 0.85rem;
        }
        .master-hub-breadcrumb a {
            color: #0284c7;
            text-decoration: none;
        }
        .master-hub-breadcrumb a:hover {
            text-decoration: underline;
        }
        .master-hub-breadcrumb .active {
            color: #64748b;
        }

        /* Top Header Row */
        .master-hub-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .master-hub-title-group {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }
        .master-hub-title-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 4px 10px rgba(2, 132, 199, 0.25);
            flex-shrink: 0;
        }
        .master-hub-title-group h1 {
            font-size: 1.6rem;
            font-weight: 800;
            margin: 0;
            color: #0f172a;
            letter-spacing: -0.02em;
        }
        .master-hub-title-group p {
            margin: 0.15rem 0 0 0;
            font-size: 0.875rem;
            color: #64748b;
        }
        .master-hub-back-btn {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none !important;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }
        .master-hub-back-btn:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a;
            transform: translateY(-1px);
        }

        /* Banner Ringkasan Master Data */
        .master-summary-banner {
            background: #edf6fd;
            border: 1px solid #d4eaf7;
            border-radius: 14px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.25rem;
        }
        .master-summary-left {
            display: flex;
            align-items: center;
            gap: 1rem;
            max-width: 420px;
        }
        .master-summary-left-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            background: #d8ecfb;
            color: #0284c7;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            flex-shrink: 0;
        }
        .master-summary-left h3 {
            font-size: 1.05rem;
            font-weight: 700;
            margin: 0 0 0.2rem 0;
            color: #0f172a;
        }
        .master-summary-left p {
            font-size: 0.825rem;
            margin: 0;
            color: #64748b;
            line-height: 1.35;
        }
        .master-summary-metrics {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            flex-wrap: wrap;
        }
        .master-metric-pill {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.6rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 135px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }
        .master-metric-icon {
            width: 38px;
            height: 38px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .master-metric-icon.blue { background: #e0f2fe; color: #0284c7; }
        .master-metric-icon.green { background: #dcfce7; color: #16a34a; }
        .master-metric-icon.teal { background: #ccfbf1; color: #0d9488; }
        .master-metric-icon.purple { background: #f3e8ff; color: #9333ea; }
        .master-metric-info {
            display: flex;
            flex-direction: column;
        }
        .master-metric-val {
            font-size: 1.1rem;
            font-weight: 700;
            line-height: 1.2;
            color: #0f172a;
        }
        .master-metric-lbl {
            font-size: 0.725rem;
            color: #64748b;
            margin-top: 0.1rem;
            white-space: nowrap;
        }

        /* Pillars Section */
        .master-pillar-block {
            margin-bottom: 2rem;
        }
        .master-pillar-header {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            margin-bottom: 1rem;
        }
        .master-pillar-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }
        .master-pillar-icon.blue { background: #e0f2fe; color: #0284c7; }
        .master-pillar-icon.green { background: #dcfce7; color: #16a34a; }
        .master-pillar-icon.orange { background: #ffedd5; color: #ea580c; }
        .master-pillar-icon.purple { background: #f3e8ff; color: #9333ea; }
        .master-pillar-header h2 {
            font-size: 1.15rem;
            font-weight: 700;
            margin: 0;
            color: #0f172a;
        }
        .master-pillar-header p {
            margin: 0.15rem 0 0 0;
            font-size: 0.825rem;
            color: #64748b;
        }

        /* Grid Cards */
        .master-card-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
        }
        @media (max-width: 1200px) {
            .master-card-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 640px) {
            .master-card-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Individual Master Module Card */
        .master-module-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.15rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 145px;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
            position: relative;
        }
        .master-module-card:hover {
            transform: translateY(-2px);
            border-color: #93c5fd;
            box-shadow: 0 6px 16px rgba(2, 132, 199, 0.08);
        }
        .master-module-top {
            display: flex;
            align-items: flex-start;
            gap: 0.85rem;
            margin-bottom: 1rem;
        }
        .master-module-icon-wrap {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .master-module-text {
            flex-grow: 1;
        }
        .master-module-text h4 {
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 0.25rem 0;
            line-height: 1.25;
        }
        .master-module-text p {
            font-size: 0.775rem;
            color: #64748b;
            margin: 0;
            line-height: 1.35;
        }

        /* Footer Row: Badge on left, Button on right */
        .master-module-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 0.5rem;
            border-top: 1px solid #f1f5f9;
        }
        .master-data-badge {
            display: inline-flex;
            align-items: center;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.25rem 0.65rem;
            border-radius: 6px;
            background: #f0f7ff;
            color: #0284c7;
            border: 1px solid #bae6fd;
            white-space: nowrap;
        }
        .master-btn-kelola {
            background: #0284c7;
            color: #ffffff !important;
            padding: 0.35rem 0.85rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            text-decoration: none !important;
            transition: all 0.15s ease;
        }
        .master-btn-kelola:hover {
            background: #0369a1;
            color: #ffffff !important;
            transform: translateX(2px);
        }

        /* Icon Colors */
        .bg-icon-blue { background: #e0f2fe; color: #0284c7; }
        .bg-icon-purple { background: #ede9fe; color: #7c3aed; }
        .bg-icon-pink { background: #ffe4e6; color: #e11d48; }
        .bg-icon-green { background: #dcfce7; color: #16a34a; }
        .bg-icon-amber { background: #fef3c7; color: #d97706; }
        .bg-icon-teal { background: #ccfbf1; color: #0d9488; }
        .bg-icon-orange { background: #ffedd5; color: #ea580c; }
        .bg-icon-red { background: #fee2e2; color: #dc2626; }
        .bg-icon-violet { background: #f5d0fe; color: #9333ea; }

        /* Responsive Optimization for Mobile / HP */
        @media (max-width: 768px) {
            .master-hub-header {
                flex-direction: column;
                align-items: stretch;
                gap: 0.85rem;
            }
            .master-hub-title-group h1 {
                font-size: 1.35rem;
            }
            .master-hub-back-btn {
                width: 100%;
                justify-content: center;
                text-align: center;
            }
            .master-summary-banner {
                padding: 1rem;
                flex-direction: column;
                align-items: stretch;
                gap: 1rem;
            }
            .master-summary-left {
                max-width: 100%;
                width: 100%;
            }
            .master-summary-metrics {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 0.65rem;
                width: 100%;
            }
            .master-metric-pill {
                min-width: 0;
                width: 100%;
                padding: 0.55rem 0.75rem;
            }
            .master-metric-val {
                font-size: 1rem;
            }
            .master-metric-lbl {
                font-size: 0.7rem;
            }
            .master-pillar-header h2 {
                font-size: 1.05rem;
            }
        }

        @media (max-width: 480px) {
            .master-hub-title-icon {
                width: 40px;
                height: 40px;
                font-size: 1.25rem;
            }
            .master-hub-title-group h1 {
                font-size: 1.2rem;
            }
            .master-summary-left-icon {
                width: 44px;
                height: 44px;
                font-size: 1.3rem;
            }
            .master-summary-metrics {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }
            .master-metric-pill {
                padding: 0.5rem 0.75rem;
            }
            .master-module-card {
                padding: 1rem;
            }
        }
    </style>
@endpush

@section('content')
<div class="container-fluid master-hub-container">

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb master-hub-breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('superadmin.dashboard') }}">Super Admin</a></li>
            <li class="breadcrumb-item active" aria-current="page">Kelola Master Data</li>
        </ol>
    </nav>

    {{-- Page Title Row --}}
    <div class="master-hub-header">
        <div class="master-hub-title-group">
            <div class="master-hub-title-icon">
                <i class="fas fa-database"></i>
            </div>
            <div>
                <h1>Kelola Master Data Sistem</h1>
                <p>Pusat konfigurasi dan pengelolaan seluruh data referensi sistem SIPADI</p>
            </div>
        </div>
        <div>
            <a href="{{ route('superadmin.dashboard') }}" class="master-hub-back-btn">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

    {{-- 1. Banner Ringkasan Master Data --}}
    <div class="master-summary-banner">
        <div class="master-summary-left">
            <div class="master-summary-left-icon">
                <i class="fas fa-database"></i>
            </div>
            <div>
                <h3>Ringkasan Master Data</h3>
                <p>Total modul master data dan jumlah data yang dikelola pada sistem SIPADI.</p>
            </div>
        </div>

        <div class="master-summary-metrics">
            {{-- Modul Master Data --}}
            <div class="master-metric-pill">
                <div class="master-metric-icon blue">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="master-metric-info">
                    <span class="master-metric-val">{{ $totalModul ?? 15 }}</span>
                    <span class="master-metric-lbl">Modul Master Data</span>
                </div>
            </div>

            {{-- Total Data --}}
            <div class="master-metric-pill">
                <div class="master-metric-icon green">
                    <i class="fas fa-database"></i>
                </div>
                <div class="master-metric-info">
                    <span class="master-metric-val">{{ number_format($totalData ?? 0, 0, ',', '.') }}</span>
                    <span class="master-metric-lbl">Total Data</span>
                </div>
            </div>

            {{-- Data Terintegrasi --}}
            <div class="master-metric-pill">
                <div class="master-metric-icon teal">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="master-metric-info">
                    <span class="master-metric-val">100%</span>
                    <span class="master-metric-lbl">Data Terintegrasi</span>
                </div>
            </div>

            {{-- Terakhir Diperbarui --}}
            <div class="master-metric-pill">
                <div class="master-metric-icon purple">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="master-metric-info">
                    <span class="master-metric-lbl" style="margin-top: 0; margin-bottom: 0.15rem;">Terakhir Diperbarui</span>
                    <span class="master-metric-val" style="font-size: 0.85rem;">{{ \Carbon\Carbon::now()->translatedFormat('d M Y, H:i') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Pilar 1: Struktur Organisasi & Jabatan --}}
    <div class="master-pillar-block">
        <div class="master-pillar-header">
            <div class="master-pillar-icon blue">
                <i class="fas fa-sitemap"></i>
            </div>
            <div>
                <h2>Struktur Organisasi & Jabatan</h2>
                <p>Kelola struktur organisasi, direktorat, level jabatan dan hirarki.</p>
            </div>
        </div>

        <div class="master-card-grid">
            {{-- Direktorat --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-blue">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Direktorat</h4>
                        <p>Master data unit kerja dan direktorat organisasi.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">{{ $masterData['direktorat'] ?? 0 }} Data</span>
                    <a href="{{ route('direktorat.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Level Jabatan --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-purple">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Level Jabatan</h4>
                        <p>Tingkatan dan hierarki eselon jabatan.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">{{ $masterData['level_jabatan'] ?? 0 }} Data</span>
                    <a href="{{ route('level-jabatan.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Master Jabatan --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-pink">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Master Jabatan</h4>
                        <p>Daftar seluruh jabatan struktural dan fungsional.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">{{ number_format($masterData['jabatan'] ?? 0, 0, ',', '.') }} Data</span>
                    <a href="{{ route('jabatan.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Master Hirarki --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-green">
                        <i class="fas fa-project-diagram"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Master Hirarki</h4>
                        <p>Pohon relasi hirarkis pelaporan antar jabatan.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">Struktur Pohon</span>
                    <a href="{{ route('superadmin.hirarki.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Pilar 2: Personel & Penugasan --}}
    <div class="master-pillar-block">
        <div class="master-pillar-header">
            <div class="master-pillar-icon green">
                <i class="fas fa-users-cog"></i>
            </div>
            <div>
                <h2>Personel & Penugasan</h2>
                <p>Kelola data karyawan, penugasan, tipe penugasan dan hak akses.</p>
            </div>
        </div>

        <div class="master-card-grid">
            {{-- Master Karyawan --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-blue">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Master Karyawan</h4>
                        <p>Data user, profil akun, dan identitas kepegawaian.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">{{ number_format($masterData['user'] ?? 0, 0, ',', '.') }} Data</span>
                    <a href="{{ route('superadmin.karyawan.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Assignment Jabatan --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-green">
                        <i class="fas fa-id-badge"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Assignment Jabatan</h4>
                        <p>Penugasan resmi personel pada jabatan struktural.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">Penugasan Aktif</span>
                    <a href="{{ route('superadmin.jabatan-assignment.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Assignment Type --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-amber">
                        <i class="fas fa-tags"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Assignment Type</h4>
                        <p>Tipe penugasan (Definitif, Plt, Plh, Pj, dsb).</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">Tipe Jabatan</span>
                    <a href="{{ route('superadmin.assignment-type.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Atur Hak Akses (Sementara di-hide) --}}
            {{--
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-pink">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Atur Hak Akses</h4>
                        <p>Matriks perizinan modul dan hak akses peran.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">Privilege</span>
                    <a href="{{ route('superadmin.hak-akses.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>
            --}}
        </div>
    </div>

    {{-- 4. Pilar 3: Tata Naskah & Klasifikasi Arsip --}}
    <div class="master-pillar-block">
        <div class="master-pillar-header">
            <div class="master-pillar-icon orange">
                <i class="fas fa-file-signature"></i>
            </div>
            <div>
                <h2>Tata Naskah & Klasifikasi Arsip</h2>
                <p>Kelola kode, klasifikasi, format dan template tata naskah serta arsip.</p>
            </div>
        </div>

        <div class="master-card-grid">
            {{-- Kode Jabatan --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-teal">
                        <i class="fas fa-hashtag"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Kode Jabatan</h4>
                        <p>Singkatan kode penomoran surat kedinasan.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">{{ $masterData['kode_jabatan'] ?? 0 }} Data</span>
                    <a href="{{ route('kode-jabatan.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Kode Naskah --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-purple">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Kode Naskah</h4>
                        <p>Klasifikasi naskah surat masuk dan keluar.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">{{ $masterData['kode_naskah'] ?? 0 }} Data</span>
                    <a href="{{ route('kode-naskah.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Klasifikasi Arsip --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-orange">
                        <i class="fas fa-archive"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Klasifikasi Arsip</h4>
                        <p>Sistem pengelompokan arsip digital BUMN.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">{{ $masterData['klasifikasi_arsip'] ?? 0 }} Data</span>
                    <a href="{{ route('klasifikasi-arsip.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Perintah Disposisi --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-blue">
                        <i class="fas fa-comment-dots"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Perintah Disposisi</h4>
                        <p>Template opsi instruksi tindakan disposisi.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">{{ $masterData['perintah_disposisi'] ?? 0 }} Data</span>
                    <a href="{{ route('perintah-disposisi.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Sifat Agenda --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-red">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Sifat Agenda</h4>
                        <p>Tingkat urgensi persuratan (Biasa, Kilat, Rahasia).</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">Tingkat Urgensi</span>
                    <a href="{{ route('sifat-agenda.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Format Surat Keluar --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-green">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Format Surat Keluar</h4>
                        <p>Standarisasi penomoran surat keluar.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">Penomoran</span>
                    <a href="{{ route('superadmin.format-surat.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Template Kop Surat --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-violet">
                        <i class="fas fa-stamp"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Template Kop Surat</h4>
                        <p>Desain logo dan kop surat resmi instansi.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">Header Dokumen</span>
                    <a href="{{ route('superadmin.kop-surat.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- 5. Pilar 4: Kuota Backdate --}}
    <div class="master-pillar-block">
        <div class="master-pillar-header">
            <div class="master-pillar-icon purple">
                <i class="fas fa-history"></i>
            </div>
            <div>
                <h2>Kuota Backdate</h2>
                <p>Konfigurasi dan alokasi kuota tanggal lampau penomoran dokumen kedinasan.</p>
            </div>
        </div>

        <div class="master-card-grid">
            {{-- Kuota Memorandum --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-blue">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Kuota Memorandum</h4>
                        <p>Alokasi kuota backdate nomor memorandum per jabatan.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">{{ $masterData['kuota_memo'] ?? 0 }} Data</span>
                    <a href="{{ route('kuota-backdate.memorandum.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Kuota Surat Keluar --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-green">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Kuota Surat Keluar</h4>
                        <p>Alokasi kuota backdate nomor surat keluar kedinasan.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">{{ $masterData['kuota_surat_keluar'] ?? 0 }} Data</span>
                    <a href="{{ route('kuota-backdate.surat-keluar.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Kuota Surat Masuk --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-amber">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Kuota Surat Masuk</h4>
                        <p>Alokasi kuota agenda tanggal lampau surat masuk.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">{{ $masterData['kuota_surat_masuk'] ?? 0 }} Data</span>
                    <a href="{{ route('kuota-backdate.surat-masuk.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Riwayat Kuota Backdate --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-purple">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Riwayat Kuota</h4>
                        <p>Log perubahan, penambahan, dan pengurangan kuota backdate.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="master-data-badge">{{ $masterData['kuota_history'] ?? 0 }} Log</span>
                    <a href="{{ route('kuota-backdate.history.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- 6. Pilar 5: Konfigurasi Sistem --}}
    @if(auth()->user()->isSuperAdmin())
    <div class="master-pillar-block">
        <div class="master-pillar-header">
            <div class="master-pillar-icon purple">
                <i class="fas fa-sliders-h"></i>
            </div>
            <div>
                <h2>Konfigurasi Sistem</h2>
                <p>Pengaturan preferensi teknis aplikasi, versi rilis, notifikasi suara, dan pengkinian kontak.</p>
            </div>
        </div>

        <div class="master-card-grid">
            {{-- Versi Rilis --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-purple">
                        <i class="fas fa-code-branch"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Versi Rilis</h4>
                        <p>Pengaturan nomor versi aplikasi, teks footer hak cipta, dan histori rilis.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="badge badge-primary px-2 py-1 font-weight-bold" style="font-size: 0.75rem;">
                        <i class="fas fa-tag mr-1"></i> {{ $currentAppVersion ?? config('app.version', 'v1.0.dma') }}
                    </span>
                    <a href="{{ route('superadmin.konfigurasi-sistem.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Suara Notifikasi Global --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-blue">
                        <i class="fas fa-volume-up"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Notifikasi Suara</h4>
                        <p>Pengaturan karakter suara notifikasi global bawaan sistem SIPADI.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    <span class="badge badge-info px-2 py-1 font-weight-bold" style="font-size: 0.75rem;">
                        <i class="fas fa-music mr-1"></i> {{ $defaultSuaraLabel ?? 'Arpeggio Harmoni' }}
                    </span>
                    <a href="{{ route('superadmin.suara-notifikasi.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>

            {{-- Pengkinian Kontak --}}
            <div class="master-module-card">
                <div class="master-module-top">
                    <div class="master-module-icon-wrap bg-icon-green">
                        <i class="bi bi-whatsapp"></i>
                    </div>
                    <div class="master-module-text">
                        <h4>Pengkinian Kontak</h4>
                        <p>Aktivasi pop-up verifikasi kontak WhatsApp &amp; email pegawai.</p>
                    </div>
                </div>
                <div class="master-module-footer">
                    @if ($isPengkinianActive ?? false)
                        <span class="badge badge-success px-2 py-1 font-weight-bold" style="font-size: 0.75rem;">
                            <i class="fas fa-check-circle mr-1"></i> Aktif
                        </span>
                    @else
                        <span class="badge badge-secondary px-2 py-1 font-weight-bold" style="font-size: 0.75rem;">
                            <i class="fas fa-power-off mr-1"></i> Nonaktif
                        </span>
                    @endif
                    <a href="{{ route('superadmin.pengkinian-kontak.index') }}" class="master-btn-kelola">
                        Kelola &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endif

</div>
@endsection
