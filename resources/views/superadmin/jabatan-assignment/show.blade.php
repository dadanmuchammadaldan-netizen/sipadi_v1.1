@extends('layouts.app')

@section('title', 'Detail Assignment Jabatan #' . $assignment->id)

{{-- Detail Assignment Jabatan — halaman READ-ONLY --}}

@php
    $karyawan        = $assignment->karyawan;
    $jabatan         = $assignment->jabatan;
    $assignmentType  = $assignment->assignmentType;

    /* ── Avatar / foto profil ────────────────────────────────────── */
    $fotoProfil      = trim((string) ($karyawan?->foto_profil ?? ''));
    $hasValidFoto    = $fotoProfil !== ''
        && strtolower($fotoProfil) !== 'null'
        && \Illuminate\Support\Str::startsWith($fotoProfil, ['foto_profil/', 'data-karyawan/foto-profil/'])
        && \Illuminate\Support\Facades\Storage::disk('public')->exists($fotoProfil);
    $fotoUrl         = $hasValidFoto
        ? asset('storage/' . $fotoProfil)
        : asset('assets/img/default-profil.png');

    /* ── Kode Jabatan (pertama jika ada dari relasi model) ───────── */
    $kodeJabatan     = $jabatan?->kodeJabatan?->first()?->kode_jabatan ?? null;

    /* ── Document SK ─────────────────────────────────────────────── */
    $documentPath       = trim((string) ($assignment->document_path ?? ''));
    $hasDocument        = $documentPath !== ''
        && \Illuminate\Support\Facades\Storage::disk('public')->exists($documentPath);
    $documentPreviewUrl = $hasDocument
        ? route('superadmin.jabatan-assignment.sk.preview', $assignment->id)
        : null;
    $documentDownloadUrl = $hasDocument
        ? route('superadmin.jabatan-assignment.sk.download', $assignment->id)
        : null;

    /* ── Role Akses (level akun karyawan) ────────────────────────── */
    $roleAkses       = trim((string) ($karyawan?->level?->nama ?? ''));

    /* ── Status styling ──────────────────────────────────────────── */
    $isAktif         = $assignment->status === \App\Models\JabatanAssignment::STATUS_AKTIF;
    $statusLabel     = $isAktif ? 'Aktif' : 'Tidak Aktif';
    $statusClass     = $isAktif ? 'ad-badge-green' : 'ad-badge-red';

    /* ── Riwayat Karyawan Fallback ────────────────────────────────── */
    $historyList     = $assignmentTimeline ?? $karyawanHistory ?? collect([$assignment]);
@endphp

@push('styles')
<style>
/* ══════════════════════════════════════════════════════════════════════
   Detail Assignment Jabatan — Refined UI
   Menggunakan komponen AdminLTE/Bootstrap & warna palet SIPADI
   ══════════════════════════════════════════════════════════════════════ */

.ad-page-wrap {
    max-width: 1280px;
    margin: 0 auto;
}

/* ── Hero Card ── */
.ad-hero-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05), 0 1px 2px 0 rgba(0, 0, 0, 0.03);
    padding: 1.25rem 1.75rem;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.ad-hero-profile {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    flex: 1 1 340px;
    min-width: 0;
}

.ad-hero-avatar {
    width: 76px;
    height: 76px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #e2e8f0;
    flex-shrink: 0;
}

.ad-hero-avatar-fallback {
    width: 76px;
    height: 76px;
    border-radius: 50%;
    background: #e0f2fe;
    color: #0284c7;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    border: 2px solid #e2e8f0;
    flex-shrink: 0;
}

.ad-hero-id {
    font-size: 0.825rem;
    color: #0284c7;
    font-weight: 700;
    letter-spacing: 0.02em;
    margin-bottom: 2px;
}

.ad-hero-name {
    font-size: 1.35rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 2px 0;
    line-height: 1.3;
}

.ad-hero-jabatan {
    font-size: 0.95rem;
    color: #475569;
    font-weight: 500;
    margin: 0 0 8px 0;
}

/* ── Pill Badges ── */
.ad-badge {
    display: inline-flex;
    align-items: center;
    padding: 3px 12px;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    line-height: 1.25;
    margin-right: 4px;
    white-space: nowrap;
}

.ad-badge-blue {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
}

.ad-badge-green {
    background: #f0fdf4;
    color: #15803d;
    border: 1px solid #bbf7d0;
}

.ad-badge-red {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
}

.ad-badge-gray {
    background: #f8fafc;
    color: #475569;
    border: 1px solid #e2e8f0;
}

/* ── Hero Dates ── */
.ad-hero-dates {
    display: flex;
    align-items: center;
    gap: 1.75rem;
    flex: 0 0 auto;
}

.ad-date-box {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 130px;
}

.ad-date-icon-box {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    background: #eff6ff;
    color: #2563eb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
}

.ad-date-label {
    display: block;
    font-size: 0.75rem;
    color: #64748b;
    font-weight: 600;
    margin-bottom: 1px;
}

.ad-date-main {
    display: block;
    font-size: 0.95rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.2;
}

.ad-date-sub {
    display: block;
    font-size: 0.775rem;
    color: #64748b;
    margin-top: 1px;
}

/* ── Hero Actions ── */
.ad-hero-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 0 0 auto;
}

.btn-hero-kembali {
    background: #ffffff;
    color: #1e40af !important;
    border: 1px solid #cbd5e1;
    font-weight: 600;
    font-size: 0.875rem;
    padding: 7px 16px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    transition: all 0.15s ease-in-out;
}

.btn-hero-kembali:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    color: #1e3a8a !important;
}

.btn-hero-edit {
    background: #f59e0b;
    color: #0f172a !important;
    border: 1px solid #d97706;
    font-weight: 700;
    font-size: 0.875rem;
    padding: 7px 16px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    transition: all 0.15s ease-in-out;
}

.btn-hero-edit:hover {
    background: #d97706;
    color: #ffffff !important;
    border-color: #b45309;
}

/* ── Section Cards ── */
.ad-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.04);
    margin-bottom: 1.5rem;
    overflow: hidden;
}

.ad-card-header-blue {
    background: #eff6ff;
    color: #1d4ed8;
    font-weight: 700;
    font-size: 0.95rem;
    padding: 10px 16px;
    border-bottom: 1px solid #dbeafe;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.ad-card-header-green {
    background: #f0fdf4;
    color: #15803d;
    font-weight: 700;
    font-size: 0.95rem;
    padding: 10px 16px;
    border-bottom: 1px solid #dcfce7;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.ad-card-header-plain {
    background: #ffffff;
    color: #1d4ed8;
    font-weight: 700;
    font-size: 0.95rem;
    padding: 12px 16px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.ad-card-title {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
    font-size: 0.95rem;
    font-weight: 700;
}

.ad-card-body {
    padding: 14px 18px;
}

/* ── Info Rows (Jabatan & Pemegang) ── */
.ad-info-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #f1f5f9;
    gap: 16px;
}

.ad-info-row:last-child {
    border-bottom: none;
    padding-bottom: 2px;
}

.ad-info-label-group {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 140px;
}

.ad-info-icon {
    width: 20px;
    text-align: center;
    color: #0284c7;
    font-size: 0.95rem;
    flex-shrink: 0;
}

.ad-info-label {
    color: #475569;
    font-size: 0.875rem;
    font-weight: 500;
}

.ad-info-value {
    color: #0f172a;
    font-size: 0.925rem;
    font-weight: 700;
    text-align: right;
    word-break: break-word;
}

/* ── Informasi Assignment (6-Column Grid) ── */
.ad-grid-6 {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 12px;
}

.ad-grid-item {
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding-right: 12px;
    border-right: 1px solid #f1f5f9;
}

.ad-grid-item:last-child {
    border-right: none;
    padding-right: 0;
}

.ad-grid-label-line {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.75rem;
    color: #64748b;
    font-weight: 600;
    margin-bottom: 6px;
    white-space: nowrap;
}

.ad-grid-icon {
    color: #0284c7;
    font-size: 0.85rem;
}

.ad-grid-value-line {
    font-size: 0.95rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
}

/* ── Riwayat Table ── */
.ad-table {
    width: 100%;
    margin-bottom: 0;
    border-collapse: collapse;
}

.ad-table th {
    background: #f8fafc;
    color: #475569;
    font-size: 0.8rem;
    font-weight: 700;
    padding: 10px 14px;
    border-top: none;
    border-bottom: 1px solid #e2e8f0;
    border-left: 1px solid #e2e8f0;
    border-right: 1px solid #e2e8f0;
    white-space: nowrap;
}

.ad-table td {
    padding: 10px 14px;
    border: 1px solid #e2e8f0;
    color: #0f172a;
    font-size: 0.875rem;
    vertical-align: middle;
    background: #ffffff;
}

.ad-table tbody tr:hover td {
    background: #fbfdff;
}

.ad-table tr.row-current td {
    background: #eff6ff;
}

.ad-table td.col-jabatan {
    word-break: break-word;
    min-width: 180px;
    max-width: 320px;
}

.ad-assignment-timeline tbody tr td:first-child {
    position: relative;
}

.ad-assignment-timeline tbody tr:not(:last-child) td:first-child::after {
    content: '';
    position: absolute;
    top: 70%;
    bottom: -70%;
    left: 50%;
    border-left: 2px solid #cbd5e1;
}

.btn-table-action {
    width: 32px;
    height: 32px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    color: #2563eb;
    background: #ffffff;
    transition: all 0.15s ease-in-out;
}

.btn-table-action:hover {
    background: #eff6ff;
    border-color: #93c5fd;
    color: #1d4ed8;
}

/* ── Arsip SK Penugasan ── */
.ad-empty-box {
    padding: 2.25rem 1.5rem;
    text-align: center;
}

.ad-empty-icon {
    font-size: 2.25rem;
    color: #94a3b8;
    margin-bottom: 0.6rem;
    display: block;
}

.ad-empty-text {
    color: #64748b;
    font-size: 0.925rem;
    font-weight: 500;
    margin: 0;
}

/* ── Responsive Rules ── */
@media (max-width: 1199.98px) {
    .ad-grid-6 {
        grid-template-columns: repeat(3, 1fr);
        row-gap: 16px;
    }
    .ad-grid-item:nth-child(3) {
        border-right: none;
    }
}

@media (max-width: 991.98px) {
    .ad-hero-card {
        flex-direction: column;
        align-items: flex-start;
        gap: 1.25rem;
    }
    .ad-hero-dates {
        width: 100%;
        justify-content: flex-start;
        gap: 2rem;
    }
    .ad-hero-actions {
        width: 100%;
        justify-content: flex-start;
    }
}

@media (max-width: 767.98px) {
    .ad-grid-6 {
        grid-template-columns: repeat(2, 1fr);
    }
    .ad-grid-item:nth-child(even) {
        border-right: none;
    }
    .ad-hero-dates {
        flex-wrap: wrap;
        gap: 1rem;
    }
}

@media (max-width: 575.98px) {
    .ad-hero-card {
        padding: 1rem;
    }
    .ad-grid-6 {
        grid-template-columns: 1fr;
    }
    .ad-grid-item {
        border-right: none;
        padding-right: 0;
        border-bottom: 1px solid #f1f5f9;
        padding-bottom: 8px;
    }
    .ad-grid-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .ad-info-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
    }
    .ad-info-value {
        text-align: left;
    }
}
</style>
@endpush

@section('content')

{{-- ── A. PAGE HEADER ────────────────────────────────────────────────── --}}
<section class="content-header">
    <div class="container-fluid ad-page-wrap">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-6">
                <h1 class="m-0 text-dark" style="font-weight: 700; font-size: 1.6rem;">Detail Assignment Jabatan</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right" style="font-size: 0.875rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" style="color: #2563eb;">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('superadmin.jabatan-assignment.index') }}" style="color: #2563eb;">Assignment Jabatan</a></li>
                    <li class="breadcrumb-item active text-muted">Detail</li>
                </ol>
            </div>
        </div>
    </div>
</section>

{{-- ── MAIN CONTENT ─────────────────────────────────────────────────── --}}
<section class="content">
<div class="container-fluid ad-page-wrap">

    {{-- ── B. HERO / HEADER ASSIGNMENT ── --}}
    <div class="ad-hero-card">
        {{-- Profile info (Left) --}}
        <div class="ad-hero-profile">
            @if ($hasValidFoto)
                <img src="{{ $fotoUrl }}" alt="{{ $karyawan?->nama_karyawan ?? '' }}" class="ad-hero-avatar">
            @else
                <div class="ad-hero-avatar-fallback">
                    <i class="fas fa-user"></i>
                </div>
            @endif

            <div class="min-w-0">
                <div class="ad-hero-id">Assignment #{{ $assignment->id }} &bull; NIK: {{ $karyawan?->nik ?: '-' }}</div>
                <h2 class="ad-hero-name">{{ $karyawan?->nama_karyawan ?? '-' }}</h2>
                <div class="ad-hero-jabatan">{{ $jabatan?->nama_jabatan ?? '-' }}</div>
                <div>
                    <span class="ad-badge ad-badge-blue">{{ $assignmentType?->display_name ?? '-' }}</span>
                    <span class="ad-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                </div>
            </div>
        </div>

        {{-- Dates (Middle) --}}
        <div class="ad-hero-dates">
            <div class="ad-date-box">
                <div class="ad-date-icon-box">
                    <i class="far fa-calendar-alt"></i>
                </div>
                <div>
                    <span class="ad-date-label">Mulai</span>
                    <span class="ad-date-main">
                        {{ $assignment->mulai_at?->translatedFormat('d F Y') ?? '-' }}
                    </span>
                    <span class="ad-date-sub">
                        {{ $assignment->mulai_at?->format('H:i') ?? '-' }}
                    </span>
                </div>
            </div>

            <div class="ad-date-box">
                <div class="ad-date-icon-box">
                    <i class="far fa-calendar-check"></i>
                </div>
                <div>
                    <span class="ad-date-label">Berakhir</span>
                    <span class="ad-date-main">
                        {{ $assignment->selesai_at?->translatedFormat('d F Y') ?? 'Belum diisi' }}
                    </span>
                    <span class="ad-date-sub">
                        {{ $assignment->selesai_at?->format('H:i') ?? '-' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Actions (Right) --}}
        <div class="ad-hero-actions">
            <a href="{{ route('superadmin.jabatan-assignment.index') }}"
               class="btn btn-hero-kembali">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
            <a href="{{ route('superadmin.jabatan-assignment.edit', $assignment->id) }}"
               class="btn btn-hero-edit">
                <i class="fas fa-edit"></i> Edit Assignment
            </a>
        </div>
    </div>

    {{-- ── TABS ASSIGNMENT DETAIL ── --}}
    <div class="card card-primary card-outline card-outline-tabs mt-3">
        <div class="card-header p-0 border-bottom-0">
            <ul class="nav nav-tabs" id="assignmentShowTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-bold" id="show-tab-info-link" data-toggle="pill" href="#show-tab-info" role="tab" aria-controls="show-tab-info" aria-selected="true">
                        <i class="fas fa-id-card mr-1 text-primary"></i> Detail Penugasan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" id="show-tab-sk-link" data-toggle="pill" href="#show-tab-sk" role="tab" aria-controls="show-tab-sk" aria-selected="false">
                        <i class="far fa-folder-open mr-1 text-info"></i> Dokumen SK Penugasan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" id="show-tab-riwayat-link" data-toggle="pill" href="#show-tab-riwayat" role="tab" aria-controls="show-tab-riwayat" aria-selected="false">
                        <i class="far fa-clock mr-1 text-warning"></i> Riwayat Penugasan Jabatan
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content" id="assignmentShowTabsContent">
                {{-- ── TAB 1: DETAIL PENUGASAN ── --}}
                <div class="tab-pane fade show active" id="show-tab-info" role="tabpanel" aria-labelledby="show-tab-info-link">
                    {{-- Informasi Jabatan & Pemegang Assignment (Dua Kolom) --}}
                    <div class="row">
                        {{-- Informasi Jabatan (Kiri) --}}
                        <div class="col-lg-6 mb-4">
                            <div class="ad-card h-100">
                                <div class="ad-card-header-blue">
                                    <h3 class="ad-card-title">
                                        <i class="fas fa-building"></i> Informasi Jabatan
                                    </h3>
                                </div>
                                <div class="ad-card-body">
                                    <div class="ad-info-row">
                                        <div class="ad-info-label-group">
                                            <i class="fas fa-building ad-info-icon"></i>
                                            <span class="ad-info-label">Jabatan</span>
                                        </div>
                                        <span class="ad-info-value">{{ $jabatan?->nama_jabatan ?? '-' }}</span>
                                    </div>

                                    @if ($kodeJabatan)
                                    <div class="ad-info-row">
                                        <div class="ad-info-label-group">
                                            <i class="fas fa-code ad-info-icon"></i>
                                            <span class="ad-info-label">Kode Jabatan</span>
                                        </div>
                                        <span class="ad-info-value">{{ $kodeJabatan }}</span>
                                    </div>
                                    @endif

                                    <div class="ad-info-row">
                                        <div class="ad-info-label-group">
                                            <i class="fas fa-sitemap ad-info-icon"></i>
                                            <span class="ad-info-label">Direktorat</span>
                                        </div>
                                        <span class="ad-info-value">
                                            {{ $jabatan?->direktorat?->nama_direktorat
                                               ?? $karyawan?->direktorat?->nama_direktorat
                                               ?? '-' }}
                                        </span>
                                    </div>

                                    <div class="ad-info-row">
                                        <div class="ad-info-label-group">
                                            <i class="fas fa-layer-group ad-info-icon"></i>
                                            <span class="ad-info-label">Level Jabatan</span>
                                        </div>
                                        <span class="ad-info-value">
                                            {{ $jabatan?->lvjabatan?->nama_lvjabatan
                                               ?? $karyawan?->lvjabatan?->nama_lvjabatan
                                               ?? '-' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Pemegang Assignment (Kanan) --}}
                        <div class="col-lg-6 mb-4">
                            <div class="ad-card h-100">
                                <div class="ad-card-header-green">
                                    <h3 class="ad-card-title">
                                        <i class="fas fa-user"></i> Pemegang Assignment
                                    </h3>
                                </div>
                                <div class="ad-card-body">
                                    <div class="ad-info-row">
                                        <div class="ad-info-label-group">
                                            <i class="fas fa-user ad-info-icon"></i>
                                            <span class="ad-info-label">Nama</span>
                                        </div>
                                        <span class="ad-info-value">{{ $karyawan?->nama_karyawan ?? '-' }}</span>
                                    </div>

                                    <div class="ad-info-row">
                                        <div class="ad-info-label-group">
                                            <i class="fas fa-id-badge ad-info-icon"></i>
                                            <span class="ad-info-label">ID Karyawan</span>
                                        </div>
                                        <span class="ad-info-value">{{ $karyawan?->id_karyawan ?? '-' }}</span>
                                    </div>

                                    <div class="ad-info-row">
                                        <div class="ad-info-label-group">
                                            <i class="fas fa-address-card ad-info-icon"></i>
                                            <span class="ad-info-label">NIK</span>
                                        </div>
                                        <span class="ad-info-value">{{ $karyawan?->nik ?: '-' }}</span>
                                    </div>

                                    @if ($roleAkses !== '')
                                    <div class="ad-info-row">
                                        <div class="ad-info-label-group">
                                            <i class="fas fa-shield-alt ad-info-icon"></i>
                                            <span class="ad-info-label">Role Akses</span>
                                        </div>
                                        <span class="ad-info-value">
                                            <span class="ad-badge ad-badge-blue">{{ $roleAkses }}</span>
                                        </span>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Informasi Assignment (6-Grid) --}}
                    <div class="ad-card mb-0">
                        <div class="ad-card-header-blue">
                            <h3 class="ad-card-title">
                                <i class="fas fa-file-alt"></i> Parameter Assignment
                            </h3>
                        </div>
                        <div class="ad-card-body">
                            <div class="ad-grid-6">
                                <div class="ad-grid-item">
                                    <div class="ad-grid-label-line">
                                        <i class="fas fa-id-card ad-grid-icon"></i>
                                        <span>ID Assignment</span>
                                    </div>
                                    <div class="ad-grid-value-line">{{ $assignment->id }}</div>
                                </div>

                                <div class="ad-grid-item">
                                    <div class="ad-grid-label-line">
                                        <i class="fas fa-tag ad-grid-icon"></i>
                                        <span>Jenis Assignment</span>
                                    </div>
                                    <div class="ad-grid-value-line">
                                        <span class="ad-badge ad-badge-blue">{{ $assignmentType?->display_name ?? '-' }}</span>
                                    </div>
                                </div>

                                <div class="ad-grid-item">
                                    <div class="ad-grid-label-line">
                                        <i class="fas fa-cog ad-grid-icon"></i>
                                        <span>Status Assignment</span>
                                    </div>
                                    <div class="ad-grid-value-line">
                                        <span class="ad-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                    </div>
                                </div>

                                <div class="ad-grid-item">
                                    <div class="ad-grid-label-line">
                                        <i class="fas fa-star ad-grid-icon"></i>
                                        <span>Primary Assignment</span>
                                    </div>
                                    <div class="ad-grid-value-line">
                                        <span class="ad-badge {{ $assignment->is_primary ? 'ad-badge-green' : 'ad-badge-gray' }}">
                                            {{ $assignment->is_primary ? 'Ya' : 'Tidak' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="ad-grid-item">
                                    <div class="ad-grid-label-line">
                                        <i class="far fa-calendar-alt ad-grid-icon"></i>
                                        <span>Tanggal Mulai</span>
                                    </div>
                                    <div class="ad-grid-value-line">
                                        <div>{{ $assignment->mulai_at?->translatedFormat('d F Y') ?? '-' }}</div>
                                        <div style="font-size: 0.775rem; font-weight: 500; color: #64748b;">
                                            {{ $assignment->mulai_at?->format('H:i') ?? '' }}
                                        </div>
                                    </div>
                                </div>

                                <div class="ad-grid-item">
                                    <div class="ad-grid-label-line">
                                        <i class="far fa-calendar-check ad-grid-icon"></i>
                                        <span>Tanggal Selesai</span>
                                    </div>
                                    <div class="ad-grid-value-line">
                                        <div>{{ $assignment->selesai_at?->translatedFormat('d F Y') ?? 'Belum diisi' }}</div>
                                        <div style="font-size: 0.775rem; font-weight: 500; color: #64748b;">
                                            {{ $assignment->selesai_at?->format('H:i') ?? '-' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── TAB 2: DOKUMEN SK PENUGASAN ── --}}
                <div class="tab-pane fade" id="show-tab-sk" role="tabpanel" aria-labelledby="show-tab-sk-link">
                    <div class="ad-card mb-0">
                        <div class="ad-card-header-plain">
                            <h3 class="ad-card-title">
                                <i class="fas fa-folder text-primary"></i> Berkas SK Penugasan
                            </h3>
                        </div>
                        <div class="p-0">
                            <div class="table-responsive">
                                <table class="ad-table">
                                    <thead>
                                        <tr>
                                            <th>Nama Dokumen</th>
                                            <th style="width: 160px;">Jenis SK</th>
                                            <th style="width: 180px;">Nomor SK</th>
                                            <th style="width: 140px;">Tanggal Terbit</th>
                                            <th style="width: 130px;">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @if ($hasDocument)
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                                        <a href="{{ $documentPreviewUrl }}"
                                                           target="_blank"
                                                           class="font-weight-bold text-primary"
                                                           title="Preview SK"
                                                           style="word-break: break-all;">
                                                            <i class="far fa-file-pdf text-danger mr-1"></i>{{ basename($documentPath) }}
                                                        </a>
                                                        <a href="{{ $documentDownloadUrl }}"
                                                           class="btn btn-outline-primary btn-xs py-0 px-2"
                                                           title="Unduh Berkas SK"
                                                           style="border-radius: 4px; font-size: 0.75rem;">
                                                            <i class="fas fa-download mr-1"></i>Unduh
                                                        </a>
                                                    </div>
                                                </td>
                                                <td>{{ $assignment->jenis_sk ?: '-' }}</td>
                                                <td>{{ $assignment->nomor_sk ?: '-' }}</td>
                                                <td>{{ $assignment->tanggal_sk?->format('d/m/Y') ?? '-' }}</td>
                                                <td>
                                                    <span class="ad-badge ad-badge-green"><i class="fas fa-check-circle mr-1"></i>Tersedia</span>
                                                </td>
                                            </tr>
                                        @else
                                            <tr>
                                                <td class="text-muted">
                                                    <i class="far fa-file mr-1"></i>- <span class="font-italic small">(Dokumen fisik belum diunggah)</span>
                                                </td>
                                                <td>{{ $assignment->jenis_sk ?: '-' }}</td>
                                                <td>{{ $assignment->nomor_sk ?: '-' }}</td>
                                                <td>{{ $assignment->tanggal_sk?->format('d/m/Y') ?? '-' }}</td>
                                                <td>
                                                    <span class="ad-badge ad-badge-red">Belum Ada File</span>
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── TAB 3: RIWAYAT PENUGASAN JABATAN ── --}}
                <div class="tab-pane fade" id="show-tab-riwayat" role="tabpanel" aria-labelledby="show-tab-riwayat-link">
                    <div class="ad-card mb-0">
                        <div class="ad-card-header-plain">
                            <h3 class="ad-card-title">
                                <i class="fas fa-route text-warning mr-1"></i> Riwayat Penugasan Jabatan
                            </h3>
                        </div>
                        <div class="p-0">
                            <div class="table-responsive">
                                <table class="ad-table ad-assignment-timeline">
                                    <thead>
                                        <tr>
                                            <th class="text-center" style="width: 50px;">No</th>
                                            <th style="width: 120px;">Assignment ID</th>
                                            <th>Jabatan</th>
                                            <th>Karyawan</th>
                                            <th style="width: 130px;">Jenis Assignment</th>
                                            <th style="width: 140px;">Mulai</th>
                                            <th style="width: 140px;">Berakhir</th>
                                            <th style="width: 110px;">Status</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($historyList as $idx => $hist)
                                            @php
                                                $isCurrent = (int) $hist->id === (int) $assignment->id;
                                                $histAktif = $hist->status === \App\Models\JabatanAssignment::STATUS_AKTIF;
                                            @endphp
                                            <tr class="{{ $isCurrent ? 'row-current' : '' }}">
                                                <td class="text-center text-muted">{{ $idx + 1 }}</td>
                                                <td style="font-weight: 600;">
                                                    {{ $hist->id }}
                                                </td>
                                                <td class="col-jabatan font-weight-bold">
                                                    {{ $hist->jabatan?->nama_jabatan ?? '-' }}
                                                </td>
                                                <td>{{ $hist->karyawan?->nama_karyawan ?? '-' }}</td>
                                                <td>
                                                    {{ $hist->assignmentType?->display_name ?? '-' }}
                                                </td>
                                                <td style="font-size: 0.825rem;">
                                                    {{ $hist->mulai_at?->format('d/m/Y H:i') ?? '-' }}
                                                </td>
                                                <td style="font-size: 0.825rem;">
                                                    {{ $hist->selesai_at?->format('d/m/Y H:i') ?? '-' }}
                                                </td>
                                                <td>
                                                    <span class="ad-badge {{ $histAktif ? 'ad-badge-green' : 'ad-badge-red' }}">
                                                        {{ $histAktif ? 'Aktif' : 'Tidak Aktif' }}
                                                    </span>
                                                </td>
                                                <td style="font-size: 0.825rem; color: #475569; max-width: 250px;">
                                                    @if ($hist->jenis_sk)
                                                        <div>{{ $hist->jenis_sk }}</div>
                                                    @endif
                                                    @if ($hist->nomor_sk)
                                                        <div class="text-muted"><small>SK: <code>{{ $hist->nomor_sk }}</code></small></div>
                                                    @endif
                                                    @if (!$hist->jenis_sk && !$hist->nomor_sk)
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="9" class="text-muted text-center py-4">
                                                    Belum ada data riwayat assignment untuk karyawan ini.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
</section>
@endsection

