@extends('layouts.app')

@section('title', 'Detail Karyawan - ' . $karyawan->nama_karyawan)

@push('styles')
<style>
    .employee-detail-wrap { max-width: 1280px; margin: 0 auto; }
    
    /* Hero Profile Card - BUMN Gradient Transparan (Opacity ~75%) */
    .employee-detail-hero {
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.75) 0%, rgba(240, 247, 255, 0.75) 50%, rgba(235, 245, 255, 0.75) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid rgba(0, 103, 172, 0.18);
        border-left: 5px solid #0067AC;
        border-radius: 12px;
        padding: 1.5rem 1.75rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.5rem;
        flex-wrap: wrap;
        box-shadow: 0 4px 16px rgba(0, 103, 172, 0.06);
    }
    .employee-detail-profile {
        display: flex;
        align-items: center;
        gap: 1.25rem;
        min-width: 0;
    }
    .employee-detail-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #e2e8f0;
        box-shadow: 0 2px 5px rgba(0,0,0,0.06);
    }
    .employee-detail-name {
        margin: 0;
        color: #0f172a;
        font-size: 1.45rem;
        font-weight: 700;
        line-height: 1.3;
    }
    .employee-detail-subtitle {
        margin: 0.25rem 0 0;
        color: #64748b;
        font-size: 0.925rem;
    }
    
    /* BUMN Section Cards */
    .employee-card-bumn {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        margin-bottom: 1.5rem;
        height: 100%;
    }
    .employee-card-bumn .card-header-bumn {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.85rem 1.25rem;
        background: #0067AC;
        color: #ffffff !important;
        border-bottom: 4px solid #84C725;
        font-weight: 700;
        font-size: 0.95rem;
    }
    .employee-card-bumn .card-header-bumn .card-title {
        margin: 0;
        font-size: 1rem;
        font-weight: 700;
        color: #ffffff !important;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    /* Info Rows */
    .employee-info-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .employee-info-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid #f1f5f9;
        gap: 16px;
    }
    .employee-info-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .employee-info-label-group {
        display: flex;
        align-items: center;
        gap: 10px;
        color: #64748b;
        font-size: 0.875rem;
        font-weight: 500;
    }
    .employee-info-icon {
        width: 20px;
        text-align: center;
        color: #0067AC;
        font-size: 0.95rem;
    }
    .employee-info-value {
        color: #0f172a;
        font-size: 0.925rem;
        font-weight: 600;
        text-align: right;
        word-break: break-word;
    }
    
    /* Badges */
    .ad-badge {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.25;
        white-space: nowrap;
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
    .ad-badge-blue {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }
    .ad-badge-gray {
        background: #f8fafc;
        color: #475569;
        border: 1px solid #e2e8f0;
    }
    .ad-badge-orange {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    
    /* Table Styling */
    .employee-history-table {
        margin-bottom: 0;
        border-collapse: collapse;
        width: 100%;
    }
    .employee-history-table th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.8rem;
        font-weight: 700;
        padding: 10px 14px;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .employee-history-table td {
        padding: 10px 14px;
        border: 1px solid #e2e8f0;
        color: #0f172a;
        font-size: 0.875rem;
        vertical-align: middle;
        background: #ffffff;
    }
    .employee-history-table tbody tr:hover td {
        background: #fbfdff;
    }
    .employee-history-table tr.row-active td {
        background: #f0fdf4;
    }
    .btn-hero-action {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 600;
        padding: 7px 16px;
        border-radius: 6px;
        font-size: 0.875rem;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        transition: all 0.15s ease-in-out;
    }
</style>
@endpush

@php
    $fotoProfil = trim((string) ($karyawan->foto_profil ?? ''));
    $hasFoto = $fotoProfil !== ''
        && strtolower($fotoProfil) !== 'null'
        && \Illuminate\Support\Str::startsWith($fotoProfil, ['foto_profil/', 'data-karyawan/foto-profil/'])
        && \Illuminate\Support\Facades\Storage::disk('public')->exists($fotoProfil);
    $fotoUrl = $hasFoto ? asset('storage/' . $fotoProfil) : asset('assets/img/default-profil.png');
    
    $isUserAktif = $karyawan->status_id == 1;

    // Resolve assignment aktif
    $activeAssignment = $assignments->firstWhere('status', \App\Models\JabatanAssignment::STATUS_AKTIF)
        ?: ($karyawan->currentAssignment ?: $karyawan->latestValidAssignment);
    $activeJabatanNama = $activeAssignment?->jabatan?->nama_jabatan;
@endphp

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-6">
                <h1 class="m-0">Detail Karyawan</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right bg-transparent p-0 mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('superadmin.manage') }}">Kelola Master Data</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('superadmin.karyawan.index') }}">Karyawan</a></li>
                    <li class="breadcrumb-item active">Detail</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid employee-detail-wrap">
        {{-- Profile Hero Card --}}
        <div class="employee-detail-hero">
            <div class="employee-detail-profile">
                <img src="{{ $fotoUrl }}" alt="Foto {{ $karyawan->nama_karyawan }}" class="employee-detail-avatar">
                <div>
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                        <span class="ad-badge ad-badge-blue">ID Karyawan {{ $karyawan->id_karyawan }}</span>
                        @if ($activeAssignment)
                            <span class="ad-badge {{ strtoupper(trim((string) ($activeAssignment->assignmentType?->code ?? ''))) === 'DEFINITIF' ? 'ad-badge-blue' : 'ad-badge-orange' }}">
                                {{ $activeAssignment->assignmentType?->display_name ?? 'Assignment' }}
                            </span>
                        @endif
                        <span class="ad-badge {{ $isUserAktif ? 'ad-badge-green' : 'ad-badge-red' }}">
                            {{ $isUserAktif ? 'User Aktif' : 'User Non Aktif' }}
                        </span>
                    </div>
                    <h2 class="employee-detail-name">{{ $karyawan->nama_karyawan }}</h2>
                    <div class="text-primary font-weight-bold" style="font-size: 0.975rem; margin-top: 2px;">
                        <i class="fas fa-briefcase mr-1"></i> {{ $activeJabatanNama ?: 'Belum ada jabatan aktif' }}
                    </div>
                    <p class="employee-detail-subtitle">
                        NIK: <strong class="text-dark">{{ $karyawan->nik ?: '-' }}</strong>
                        @if ($karyawan->email)
                            <span class="mx-2 text-muted">•</span>
                            <i class="far fa-envelope text-primary mr-1"></i> {{ $karyawan->email }}
                        @endif
                    </p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('superadmin.karyawan.index') }}" class="btn btn-outline-secondary btn-hero-action mr-2">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <a href="{{ route('superadmin.karyawan.edit', $karyawan->id_karyawan) }}" class="btn btn-warning btn-hero-action">
                    <i class="fas fa-edit"></i> Edit Karyawan
                </a>
            </div>
        </div>

        <div class="row mb-4">
            {{-- Informasi Karyawan Card --}}
            <div class="col-lg-6 mb-3 mb-lg-0">
                <div class="card employee-card-bumn">
                    <div class="card-header-bumn">
                        <h3 class="card-title">
                            <i class="fas fa-id-card"></i> Informasi Karyawan
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="employee-info-list">
                            <div class="employee-info-item">
                                <div class="employee-info-label-group">
                                    <i class="fas fa-user employee-info-icon"></i>
                                    <span>Nama Lengkap</span>
                                </div>
                                <span class="employee-info-value">{{ $karyawan->nama_karyawan }}</span>
                            </div>
                            <div class="employee-info-item">
                                <div class="employee-info-label-group">
                                    <i class="fas fa-hashtag employee-info-icon"></i>
                                    <span>NIK</span>
                                </div>
                                <span class="employee-info-value"><code>{{ $karyawan->nik ?: '-' }}</code></span>
                            </div>
                            <div class="employee-info-item">
                                <div class="employee-info-label-group">
                                    <i class="fas fa-sitemap employee-info-icon"></i>
                                    <span>Direktorat</span>
                                </div>
                                <span class="employee-info-value">{{ $karyawan->direktorat?->nama_direktorat ?? '-' }}</span>
                            </div>
                            <div class="employee-info-item">
                                <div class="employee-info-label-group">
                                    <i class="fas fa-shield-alt employee-info-icon"></i>
                                    <span>Level / Hak Akses</span>
                                </div>
                                <span class="employee-info-value">
                                    <span class="ad-badge ad-badge-gray">{{ $karyawan->level?->nama ?? '-' }}</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Status & Kontak Card --}}
            <div class="col-lg-6">
                <div class="card employee-card-bumn">
                    <div class="card-header-bumn">
                        <h3 class="card-title">
                            <i class="fas fa-info-circle"></i> Status & Kontak
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="employee-info-list">
                            <div class="employee-info-item">
                                <div class="employee-info-label-group">
                                    <i class="fas fa-user-check employee-info-icon"></i>
                                    <span>Status Karyawan</span>
                                </div>
                                <span class="employee-info-value">
                                    <span class="ad-badge {{ $isUserAktif ? 'ad-badge-green' : 'ad-badge-red' }}">
                                        {{ $isUserAktif ? 'Aktif' : ($karyawan->status?->nama_status ?? 'Non Aktif') }}
                                    </span>
                                </span>
                            </div>
                            <div class="employee-info-item">
                                <div class="employee-info-label-group">
                                    <i class="fas fa-envelope employee-info-icon"></i>
                                    <span>Email</span>
                                </div>
                                <span class="employee-info-value">{{ $karyawan->email ?: '-' }}</span>
                            </div>
                            <div class="employee-info-item">
                                <div class="employee-info-label-group">
                                    <i class="fas fa-phone employee-info-icon"></i>
                                    <span>No. Handphone</span>
                                </div>
                                <span class="employee-info-value">{{ $karyawan->no_hp ?: '-' }}</span>
                            </div>
                            <div class="employee-info-item">
                                <div class="employee-info-label-group">
                                    <i class="fas fa-briefcase employee-info-icon"></i>
                                    <span>Assignment Aktif</span>
                                </div>
                                <span class="employee-info-value text-primary font-weight-bold">
                                    {{ $activeJabatanNama ?: '-' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Riwayat Assignment Card --}}
        <div class="card employee-card-bumn">
            <div class="card-header-bumn d-flex justify-content-between align-items-center">
                <h3 class="card-title">
                    <i class="fas fa-history"></i> Riwayat Assignment Jabatan
                </h3>
                <div class="card-tools ml-auto">
                    <a href="{{ route('superadmin.jabatan-assignment.create', ['karyawan_id' => $karyawan->id_karyawan, 'return_context' => 'show_karyawan']) }}" class="btn btn-sm btn-light font-weight-bold" style="color: #0067AC !important;">
                        <i class="fas fa-plus mr-1"></i> Tambah Assignment
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table employee-history-table">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 50px;">No</th>
                                <th style="width: 120px;">Assignment ID</th>
                                <th>Jabatan</th>
                                <th style="width: 130px;">Jenis Assignment</th>
                                <th style="width: 140px;">Mulai</th>
                                <th style="width: 140px;">Berakhir</th>
                                <th style="width: 110px;">Status</th>
                                <th>Keterangan</th>
                                <th style="width: 80px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($assignments as $idx => $assignment)
                                @php
                                    $isAssignmentAktif = $assignment->status === \App\Models\JabatanAssignment::STATUS_AKTIF;
                                    $assignTypeCode = strtoupper(trim((string) ($assignment->assignmentType?->code ?? '')));
                                    $badgeTypeClass = match($assignTypeCode) {
                                        'PLH', 'PLT', 'PJS' => 'ad-badge-orange',
                                        'DEFINITIF' => 'ad-badge-blue',
                                        default => 'ad-badge-gray'
                                    };
                                @endphp
                                <tr class="{{ $isAssignmentAktif ? 'row-active' : '' }}">
                                    <td class="text-center text-muted">{{ $idx + 1 }}</td>
                                    <td><code>#{{ $assignment->id }}</code></td>
                                    <td class="font-weight-bold">
                                        {{ $assignment->jabatan?->nama_jabatan ?? '-' }}
                                        @if ($assignment->is_primary)
                                            <span class="ad-badge ad-badge-green ml-1" title="Primary Assignment">Primary</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="ad-badge {{ $badgeTypeClass }}">
                                            {{ $assignment->assignmentType?->display_name ?? '-' }}
                                        </span>
                                    </td>
                                    <td style="font-size: 0.825rem;">
                                        {{ $assignment->mulai_at?->format('d/m/Y H:i') ?? '-' }}
                                    </td>
                                    <td style="font-size: 0.825rem;">
                                        {{ $assignment->selesai_at?->format('d/m/Y H:i') ?? '-' }}
                                    </td>
                                    <td>
                                        <span class="ad-badge {{ $isAssignmentAktif ? 'ad-badge-green' : 'ad-badge-red' }}">
                                            {{ $isAssignmentAktif ? 'Aktif' : 'Tidak Aktif' }}
                                        </span>
                                    </td>
                                    <td style="font-size: 0.825rem; color: #475569; max-width: 250px;">
                                        @if ($assignment->jenis_sk)
                                            <div>{{ $assignment->jenis_sk }}</div>
                                        @endif
                                        @if ($assignment->nomor_sk)
                                            <div class="text-muted"><small>SK: <code>{{ $assignment->nomor_sk }}</code></small></div>
                                        @endif
                                        @if (!$assignment->jenis_sk && !$assignment->nomor_sk)
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('superadmin.jabatan-assignment.show', $assignment->id) }}" class="btn btn-outline-primary btn-xs py-1 px-2" title="Detail Assignment">
                                            <i class="far fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">Belum ada riwayat assignment untuk karyawan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
