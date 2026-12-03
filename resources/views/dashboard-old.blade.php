@extends('layouts.app')

@push('styles')
<style>
    .dashboard-section-title {
        margin-bottom: 0.75rem;
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .dashboard-card {
        background: #fff;
        border: 1.5px solid #4197ecca;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.39);
        padding: 14px 16px 12px;
        position: relative;
        overflow: hidden;
        min-height: 116px;
        transition: box-shadow 0.2s, border-color 0.2s;
        display: flex;
        flex-direction: column;
    }

    .dashboard-card:hover {
        border-color: #4197ecca;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.231);
    }

    .dashboard-card .inner {
        position: relative;
        padding-right: 48px;
    }

    .dashboard-card h3 {
        font-size: 1.65rem;
        font-weight: 800;
        margin-bottom: 2px;
        line-height: 1;
    }

    .dashboard-card p {
        font-size: 0.88rem;
        color: #555;
        margin-bottom: 0;
    }

    .dashboard-card .card-icon {
        position: absolute;
        right: 12px;
        top: 28px;
        transform: translateY(-50%);
        font-size: 1.85rem;
        opacity: 0.75;
        line-height: 1;
    }

    .dashboard-card .card-footer-link {
        display: block;
        text-align: center;
        padding: 6px 0 0;
        margin-top: auto;
        border-top: 1px solid #f0f0f0;
        font-size: 0.8rem;
        color: #666;
        text-decoration: none;
    }

    @media (min-width: 1200px) {
        .dashboard-section-title {
            margin-bottom: 0.6rem;
            font-size: 0.98rem;
        }

        .dashboard-card {
            padding: 12px 14px 10px;
            min-height: 108px;
        }

        .dashboard-card h3 {
            font-size: 1.5rem;
        }

        .dashboard-card p {
            font-size: 0.84rem;
        }

        .dashboard-card .card-icon {
            top: 26px;
            font-size: 1.7rem;
        }
    }

    .dashboard-card .card-footer-link:hover {
        color: #333;
    }

    .dashboard-card .card-footer-link.is-disabled,
    .dashboard-card .card-footer-link.is-disabled:hover {
        color: #adb5bd;
        cursor: not-allowed;
        pointer-events: none;
        text-decoration: none;
    }

    .text-info-bold {
        color: #17a2b8;
    }

    .text-success-bold {
        color: #28a745;
    }

    .text-warning-bold {
        color: #e6a817;
    }

    .text-danger-bold {
        color: #dc3545;
    }

    .text-primary-bold {
        color: #007bff;
    }

    .text-secondary-bold {
        color: #6c757d;
    }

    /* Trial kecil: dashboard desktop dibuat sedikit lebih rapat agar terasa zoom out
       tanpa memakai zoom/transform global. */
    @media (min-width: 1280px) {
        .dashboard-density-trial {
            max-width: 1460px;
            margin: 0 auto;
        }

        .dashboard-density-trial > .row {
            margin-left: -0.4rem;
            margin-right: -0.4rem;
        }

        .dashboard-density-trial > .row > [class*="col-"] {
            padding-left: 0.4rem;
            padding-right: 0.4rem;
        }

        .dashboard-density-trial > h4 {
            font-size: 1.45rem;
            margin-bottom: 0.4rem !important;
        }

        .dashboard-density-trial > .user-jabatan {
            font-size: 0.92rem;
            margin-bottom: 1rem !important;
        }

        .dashboard-density-trial .dashboard-section-title {
            font-size: 0.92rem;
            margin-bottom: 0.5rem;
        }

        .dashboard-density-trial .dashboard-card {
            padding: 10px 12px 9px;
            min-height: 96px;
            border-radius: 9px;
        }

        .dashboard-density-trial .dashboard-card .inner {
            padding-right: 40px;
        }

        .dashboard-density-trial .dashboard-card h3 {
            font-size: 1.33rem;
        }

        .dashboard-density-trial .dashboard-card p {
            font-size: 0.78rem;
        }

        .dashboard-density-trial .dashboard-card .card-icon {
            right: 10px;
            top: 23px;
            font-size: 1.45rem;
        }

        .dashboard-density-trial .dashboard-card .card-footer-link {
            font-size: 0.74rem;
            padding-top: 5px;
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
$disposisiMemoKeluarUrl = \Illuminate\Support\Facades\Route::has('memorandum.disposisi.keluar')
? route('memorandum.disposisi.keluar')
: null;

$memoDraftUrl = \Illuminate\Support\Facades\Route::has('kotakproses.memorandum.draft') ? route('kotakproses.memorandum.draft') : null;
$memoStatusUrl = \Illuminate\Support\Facades\Route::has('memorandum.status') ? route('memorandum.status') : null;
$memoPemeriksaUrl = \Illuminate\Support\Facades\Route::has('memorandum.pemeriksa') ? route('memorandum.pemeriksa') : null;
$memoPenandatanganUrl = \Illuminate\Support\Facades\Route::has('memorandum.penandatangan') ? route('memorandum.penandatangan') : null;
$memoArsipUrl = \Illuminate\Support\Facades\Route::has('arsip.memorandum') ? route('arsip.memorandum') : null;
@endphp

<div class="dashboard-density-trial">

<div class="d-flex align-items-start justify-content-between mb-3 flex-wrap" style="gap: 0.75rem;">
    <div>
        <h4 class="font-weight-bold mb-1">
            Selamat Datang, {{ auth()->user()->nama_karyawan }}
        </h4>
        @php
            $activeAssignment = auth()->user()->currentAssignment?->loadMissing('assignmentType', 'jabatan');
            $assignmentLabel = $activeAssignment?->assignmentType?->display_name;
            $assignmentCode = strtoupper((string) ($activeAssignment?->assignmentType?->code ?? ''));
            $showAssignmentLabel = $assignmentLabel && $assignmentCode !== 'DEFINITIF' && strtolower((string) $assignmentLabel) !== 'definitif';
            $activeJabatanName = $activeAssignment?->jabatan?->nama_jabatan ?? auth()->user()->jabatan?->nama_jabatan ?? '-';
            $dashboardJabatanLabel = trim(($showAssignmentLabel ? $assignmentLabel . ' ' : '') . $activeJabatanName);
        @endphp
        <p class="text-muted mb-0 user-jabatan">
            {{ $dashboardJabatanLabel }}
        </p>
    </div>
    <div class="d-flex align-items-center" style="gap: 0.65rem; flex-wrap: wrap;">
        <div class="bg-white border px-3 py-2 text-muted shadow-sm" style="font-size: 0.78rem; font-weight: 500; display: inline-flex; align-items: center; gap: 0.5rem; border-color: #cbd5e1 !important; border-radius: 0.65rem !important;">
            <i class="far fa-calendar-alt text-primary"></i>
            <span>{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</span>
        </div>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle bg-white shadow-sm" type="button" id="dashboardOldModeDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="font-size: 0.78rem; font-weight: 600; padding: 0.45rem 0.85rem; border-radius: 0.65rem; border-color: #cbd5e1;">
                <i class="fas fa-sliders-h mr-1 text-muted"></i> Mode: <span class="badge badge-secondary ml-1" style="font-size: 0.72rem;">Klasik</span>
            </button>
            <div class="dropdown-menu dropdown-menu-right shadow-sm" aria-labelledby="dashboardOldModeDropdown" style="font-size: 0.8rem; border-radius: 0.5rem; min-width: 190px;">
                <a class="dropdown-item py-2 d-flex align-items-center justify-content-between" href="{{ route('dashboard', ['mode' => 'modern']) }}">
                    <span><i class="fas fa-sparkles text-primary mr-2"></i> Modern</span>
                </a>
                <a class="dropdown-item py-2 active font-weight-bold d-flex align-items-center justify-content-between" href="{{ route('dashboard', ['mode' => 'klasik']) }}">
                    <span><i class="fas fa-history mr-2 text-muted"></i> Klasik</span>
                    <i class="fas fa-check text-primary"></i>
                </a>
            </div>
        </div>
    </div>
</div>
@if (($dashboardAlerts ?? collect())->isNotEmpty())
@include('partials.dashboard-alert-slider', ['alerts' => $dashboardAlerts])
@endif

{{-- ================= DASHBOARD SURAT ================= --}}
<h5 class="dashboard-section-title">Dashboard Surat</h5>

<div class="row">

    <div class="col-lg-3 col-6 mb-2">
        <div class="dashboard-card">
            <div class="inner">
                <h3>{{ $dashboardSuratMasukCount }}</h3>
                <p>Surat Masuk</p>
            </div>
            <div class="card-icon text-success-bold">
                <i class="fas fa-envelope"></i>
            </div>
            @if (filled($suratMasukUrl))
            <a href="{{ $suratMasukUrl }}" class="card-footer-link">
                Informasi selengkapnya <i class="fas fa-arrow-circle-right"></i>
            </a>
            @else
            <span class="card-footer-link is-disabled">Belum tersedia</span>
            @endif
        </div>
    </div>

    <div class="col-lg-3 col-6 mb-2">
        <div class="dashboard-card">
            <div class="inner">
                <h3>{{ $dashboardSuratKeluarCount }}</h3>
                <p>Surat Keluar</p>
            </div>
            <div class="card-icon text-danger-bold">
                <i class="fas fa-paper-plane"></i>
            </div>
            @if (filled($suratKeluarUrl))
            <a href="{{ $suratKeluarUrl }}" class="card-footer-link">
                Informasi selengkapnya <i class="fas fa-arrow-circle-right"></i>
            </a>
            @else
            <span class="card-footer-link is-disabled">Belum tersedia</span>
            @endif
        </div>
    </div>

    <div class="col-lg-3 col-6 mb-2">
        <div class="dashboard-card">
            <div class="inner">
                <h3>{{ $disposisiSuratMasuk }}</h3>
                <p>Disposisi Masuk</p>
            </div>
            <div class="card-icon text-success-bold">
                <i class="fas fa-arrow-down"></i>
            </div>
            @if (filled($disposisiSuratMasukUrl))
            <a href="{{ $disposisiSuratMasukUrl }}" class="card-footer-link">
                Informasi selengkapnya <i class="fas fa-arrow-circle-right"></i>
            </a>
            @else
            <span class="card-footer-link is-disabled">Belum tersedia</span>
            @endif
        </div>
    </div>

    <div class="col-lg-3 col-6 mb-2">
        <div class="dashboard-card">
            <div class="inner">
                <h3>{{ $disposisiSuratKeluar }}</h3>
                <p>Disposisi Keluar</p>
            </div>
            <div class="card-icon text-danger-bold">
                <i class="fas fa-arrow-up"></i>
            </div>
            @if (filled($disposisiSuratKeluarUrl))
            <a href="{{ $disposisiSuratKeluarUrl }}" class="card-footer-link">
                Informasi selengkapnya <i class="fas fa-arrow-circle-right"></i>
            </a>
            @else
            <span class="card-footer-link is-disabled">Belum tersedia</span>
            @endif
        </div>
    </div>

</div>

{{-- ================= DASHBOARD MEMORANDUM ================= --}}
<h5 class="dashboard-section-title mt-3">Dashboard Memorandum</h5>

<div class="row">

    <div class="col-lg-3 col-6 mb-2">
        <div class="dashboard-card">
            <div class="inner">
                <h3>{{ $memoMasuk }}</h3>
                <p>Memorandum Masuk</p>
            </div>
            <div class="card-icon text-success-bold">
                <i class="fas fa-envelope"></i>
            </div>
            @if (filled($memoMasukUrl))
            <a href="{{ $memoMasukUrl }}" class="card-footer-link">
                Informasi selengkapnya <i class="fas fa-arrow-circle-right"></i>
            </a>
            @else
            <span class="card-footer-link is-disabled">Belum tersedia</span>
            @endif
        </div>
    </div>

    <div class="col-lg-3 col-6 mb-2">
        <div class="dashboard-card">
            <div class="inner">
                <h3>{{ $memoKeluar }}</h3>
                <p>Memorandum Keluar</p>
            </div>
            <div class="card-icon text-danger-bold">
                <i class="fas fa-paper-plane"></i>
            </div>
            @if (filled($memoKeluarUrl))
            <a href="{{ $memoKeluarUrl }}" class="card-footer-link">
                Informasi selengkapnya <i class="fas fa-arrow-circle-right"></i>
            </a>
            @else
            <span class="card-footer-link is-disabled">Belum tersedia</span>
            @endif
        </div>
    </div>

    <div class="col-lg-3 col-6 mb-2">
        <div class="dashboard-card">
            <div class="inner">
                <h3>{{ $disposisiMemoMasuk }}</h3>
                <p>Disposisi Masuk</p>
            </div>
            <div class="card-icon text-success-bold">
                <i class="fas fa-arrow-down"></i>
            </div>
            @if (filled($disposisiMemoMasukUrl))
            <a href="{{ $disposisiMemoMasukUrl }}" class="card-footer-link">
                Informasi selengkapnya <i class="fas fa-arrow-circle-right"></i>
            </a>
            @else
            <span class="card-footer-link is-disabled">Belum tersedia</span>
            @endif
        </div>
    </div>

    <div class="col-lg-3 col-6 mb-2">
        <div class="dashboard-card">
            <div class="inner">
                <h3>{{ $disposisiMemoKeluar }}</h3>
                <p>Disposisi Keluar</p>
            </div>
            <div class="card-icon text-danger-bold">
                <i class="fas fa-arrow-up"></i>
            </div>
            @if (filled($disposisiMemoKeluarUrl))
            <a href="{{ $disposisiMemoKeluarUrl }}" class="card-footer-link">
                Informasi selengkapnya <i class="fas fa-arrow-circle-right"></i>
            </a>
            @else
            <span class="card-footer-link is-disabled">Belum tersedia</span>
            @endif
        </div>
    </div>

</div>

{{-- ================= KOTAK PROSES MEMORANDUM ================= --}}
<h5 class="dashboard-section-title mt-3">Dashboard Kotak Proses Memorandum</h5>

<div class="row">

    <div class="col-lg-3 col-6 mb-2">
        <div class="dashboard-card">
            <div class="inner">
                <h3>{{ $memoDraft }}</h3>
                <p>Draft / Revisi</p>
            </div>
            <div class="card-icon text-warning-bold">
                <i class="fas fa-edit"></i>
            </div>
            @if (filled($memoDraftUrl))
            <a href="{{ $memoDraftUrl }}" class="card-footer-link">
                Lihat Draft <i class="fas fa-arrow-circle-right"></i>
            </a>
            @else
            <span class="card-footer-link is-disabled">Belum tersedia</span>
            @endif
        </div>
    </div>

    <div class="col-lg-3 col-6 mb-2">
        <div class="dashboard-card">
            <div class="inner">
                <h3>{{ $memoDikirim }}</h3>
                <p>Dalam Proses</p>
            </div>
            <div class="card-icon text-info-bold">
                <i class="fas fa-spinner"></i>
            </div>
            @if (filled($memoStatusUrl))
            <a href="{{ $memoStatusUrl }}" class="card-footer-link">
                Lihat Status <i class="fas fa-arrow-circle-right"></i>
            </a>
            @else
            <span class="card-footer-link is-disabled">Belum tersedia</span>
            @endif
        </div>
    </div>

    <div class="col-lg-3 col-6 mb-2">
        <div class="dashboard-card">
            <div class="inner">
                <h3>{{ $pendingApproval }}</h3>
                <p>Perlu Disetujui</p>
            </div>
            <div class="card-icon text-danger-bold">
                <i class="fas fa-bell"></i>
            </div>
            @if ($pendingPemeriksa > 0 && $pendingPenandatangan > 0 && filled($memoPemeriksaUrl) && filled($memoPenandatanganUrl))
            <a href="{{ $memoPemeriksaUrl }}" class="card-footer-link"
                style="border-bottom: 1px solid #f0f0f0; margin-top: 10px; padding-bottom: 6px;">
                Pemeriksa ({{ $pendingPemeriksa }}) <i class="fas fa-arrow-circle-right"></i>
            </a>
            <a href="{{ $memoPenandatanganUrl }}" class="card-footer-link"
                style="margin-top: 4px; border-top: none;">
                Penandatangan ({{ $pendingPenandatangan }}) <i class="fas fa-arrow-circle-right"></i>
            </a>
            @elseif($pendingPenandatangan > 0 && filled($memoPenandatanganUrl))
            <a href="{{ $memoPenandatanganUrl }}" class="card-footer-link">
                Lihat Finalisasi <i class="fas fa-arrow-circle-right"></i>
            </a>
            @elseif (filled($memoPemeriksaUrl))
            <a href="{{ $memoPemeriksaUrl }}" class="card-footer-link">
                Lihat Persetujuan <i class="fas fa-arrow-circle-right"></i>
            </a>
            @else
            <span class="card-footer-link is-disabled">Belum tersedia</span>
            @endif
        </div>
    </div>

    <div class="col-lg-3 col-6 mb-2">
        <div class="dashboard-card">
            <div class="inner">
                <h3>{{ $memoSelesai }}</h3>
                <p>Memo Selesai</p>
            </div>
            <div class="card-icon text-success-bold">
                <i class="fas fa-check-circle"></i>
            </div>
            @if (filled($memoArsipUrl))
            <a href="{{ $memoArsipUrl }}" class="card-footer-link">
                Lihat Arsip <i class="fas fa-arrow-circle-right"></i>
            </a>
            @else
            <span class="card-footer-link is-disabled">Belum tersedia</span>
            @endif
        </div>
    </div>

</div>
</div>
@endsection
