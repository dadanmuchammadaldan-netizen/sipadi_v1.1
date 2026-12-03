@extends('layouts.app')

@section('title', 'Edit Karyawan')

@push('styles')
<style>
.select2-container {
    width: 100% !important;
    max-width: 500px !important;
    display: block;
}

.select2-container--default .select2-selection--single {
    border: 1px solid #ced4da !important;
    border-radius: 4px;
    min-height: 38px;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    padding: 4px 12px;
    line-height: 28px;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px;
}

.form-control-custom {
    max-width: 100%;
}

.employee-section {
    border: 1px solid #e9ecef;
    border-radius: 8px;
    margin-bottom: 1.25rem;
    overflow: hidden;
}

.employee-section-header {
    background: #f8fafc;
    border-bottom: 1px solid #e9ecef;
    padding: 14px 18px;
}

.employee-section-title {
    font-size: 1rem;
    font-weight: 700;
    margin: 0;
}

.employee-section-subtitle {
    color: #6c757d;
    font-size: .875rem;
    margin: 4px 0 0;
}

.employee-section-body {
    padding: 18px;
}

.profile-upload-group {
    margin-top: 2px;
}

.assignment-readonly-value {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 4px;
    min-height: 38px;
    padding: 8px 12px;
}

.assignment-card-list {
    display: grid;
    gap: 12px;
}

.assignment-card-item {
    border: 1px solid #e9ecef;
    border-left: 4px solid #ced4da;
    border-radius: 8px;
    padding: 14px 16px;
}

.assignment-card-item.is-current {
    border-left-color: #007bff;
    background: #f8fbff;
}

.assignment-card-title {
    font-weight: 700;
    margin-bottom: 6px;
}

.assignment-card-meta {
    color: #6c757d;
    font-size: .875rem;
}

.assignment-card-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 10px;
}
</style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Edit Karyawan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.manage') }}">Kelola Master Data</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.karyawan.index') }}">Karyawan</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @php
                $activeAssignment = $karyawan->currentAssignment;
                $activeAssignments = $activeAssignments ?? collect();
                $fotoProfil = trim((string) ($karyawan->foto_profil ?? ''));
                $hasValidFotoProfil = $fotoProfil !== ''
                    && strtolower($fotoProfil) !== 'null'
                    && \Illuminate\Support\Str::startsWith($fotoProfil, ['foto_profil/', 'data-karyawan/foto-profil/'])
                    && \Illuminate\Support\Facades\Storage::disk('public')->exists($fotoProfil);
                $fotoProfilUrl = asset('assets/img/default-profil.png');

                if ($hasValidFotoProfil) {
                    $fotoProfilPath = public_path('storage/' . $fotoProfil);
                    $fotoProfilVersion = is_file($fotoProfilPath) && is_readable($fotoProfilPath)
                        ? (filemtime($fotoProfilPath) ?: time())
                        : time();
                    $fotoProfilUrl = asset('storage/' . $fotoProfil) . '?v=' . $fotoProfilVersion;
                }
            @endphp

            <div class="card card-primary card-outline card-outline-tabs shadow-sm">
                <div class="card-header p-0 border-bottom-0">
                    <ul class="nav nav-tabs" id="karyawanEditTab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active font-weight-bold" id="tab-identitas-link" data-toggle="pill" href="#tab-identitas" role="tab" aria-controls="tab-identitas" aria-selected="true">
                                <i class="fas fa-user-edit mr-1"></i> Identitas & Akun Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-assignment-link" data-toggle="pill" href="#tab-assignment" role="tab" aria-controls="tab-assignment" aria-selected="false">
                                <i class="fas fa-briefcase mr-1"></i> Penugasan & Riwayat Jabatan
                                @if($activeAssignments->isNotEmpty())
                                    <span class="badge badge-info ml-1">{{ $activeAssignments->count() }}</span>
                                @endif
                            </a>
                        </li>
                    </ul>
                </div>
                <form action="{{ route('superadmin.karyawan.update', $karyawan->id_karyawan) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                                <h5><i class="icon fas fa-ban"></i> Error!</h5>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="tab-content" id="karyawanEditTabContent">
                            {{-- TAB 1: IDENTITAS & AKUN LOGIN --}}
                            <div class="tab-pane fade show active" id="tab-identitas" role="tabpanel" aria-labelledby="tab-identitas-link">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="nama_karyawan">Nama Karyawan <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control form-control-custom @error('nama_karyawan') is-invalid @enderror" id="nama_karyawan" name="nama_karyawan" value="{{ old('nama_karyawan', $karyawan->nama_karyawan) }}" required>
                                            @error('nama_karyawan')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="level_id">Level Akses <span class="text-danger">*</span></label>
                                            <select class="form-control select2 @error('level_id') is-invalid @enderror" id="level_id" name="level_id" required>
                                                <option value="">-- Pilih Level --</option>
                                                @foreach ($levels as $level)
                                                    <option value="{{ $level->id_level }}" @selected(old('level_id', $karyawan->level_id) == $level->id_level)>
                                                        {{ $level->nama }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('level_id')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="nik">NIK (Nomor Induk Karyawan) <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control form-control-custom @error('nik') is-invalid @enderror" id="nik" name="nik" value="{{ old('nik', $karyawan->nik) }}" required autocomplete="off">
                                            @error('nik')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            @php
                                                $selectedLvJabatanId = old('lvjabatan_id', $karyawan->lvjabatan_id ?? $activeAssignment?->jabatan?->lvjabatan_id ?? $karyawan->jabatan?->lvjabatan_id);
                                                $currentLvJabatanName = $lvJabatans->firstWhere('id_lvjabatan', $selectedLvJabatanId)?->nama_lvjabatan ?? ($karyawan->lvjabatan?->nama_lvjabatan ?? $activeAssignment?->jabatan?->lvjabatan?->nama_lvjabatan ?? '-');
                                            @endphp
                                            <label class="d-flex justify-content-between align-items-center mb-1">
                                                <span>Level Jabatan Aktif</span>
                                                <span class="badge badge-light border text-muted" style="font-weight: 500; font-size: 0.75rem;"><i class="fas fa-lock mr-1"></i>Otomatis dari Assignment</span>
                                            </label>
                                            <div class="p-2 bg-light rounded border d-flex align-items-center" style="min-height: 38px;">
                                                <i class="fas fa-layer-group text-primary mr-2"></i>
                                                <span class="font-weight-bold text-dark">{{ $currentLvJabatanName }}</span>
                                            </div>
                                            <input type="hidden" name="lvjabatan_id" value="{{ $selectedLvJabatanId }}">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="password">Password</label>
                                            <input type="password" class="form-control form-control-custom @error('password') is-invalid @enderror" id="password" name="password" autocomplete="new-password">
                                            <small class="form-text text-muted">Biarkan kosong jika tidak ingin mengubah password.</small>
                                            @error('password')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            @php
                                                $selectedDirektoratId = old('direktorat_id', $karyawan->direktorat_id ?? $activeAssignment?->jabatan?->direktorat_id ?? $karyawan->jabatan?->direktorat_id);
                                                $currentDirektoratName = $direktorats->firstWhere('id_direktorat', $selectedDirektoratId)?->nama_direktorat ?? ($karyawan->direktorat?->nama_direktorat ?? $activeAssignment?->jabatan?->direktorat?->nama_direktorat ?? '-');
                                            @endphp
                                            <label class="d-flex justify-content-between align-items-center mb-1">
                                                <span>Direktorat Aktif</span>
                                                <span class="badge badge-light border text-muted" style="font-weight: 500; font-size: 0.75rem;"><i class="fas fa-lock mr-1"></i>Otomatis dari Assignment</span>
                                            </label>
                                            <div class="p-2 bg-light rounded border d-flex align-items-center" style="min-height: 38px;">
                                                <i class="fas fa-sitemap text-info mr-2"></i>
                                                <span class="font-weight-bold text-dark">{{ $currentDirektoratName }}</span>
                                            </div>
                                            <input type="hidden" name="direktorat_id" value="{{ $selectedDirektoratId }}">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="email">Email</label>
                                            <input type="email" class="form-control form-control-custom @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $karyawan->email) }}" autocomplete="off">
                                            @error('email')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="no_hp">No. HP</label>
                                            <input type="text" class="form-control form-control-custom @error('no_hp') is-invalid @enderror" id="no_hp" name="no_hp" value="{{ old('no_hp', $karyawan->no_hp) }}" autocomplete="off">
                                            @error('no_hp')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-md-0">
                                            <label for="status_id">Status <span class="text-danger">*</span></label>
                                            <select class="form-control select2 @error('status_id') is-invalid @enderror" id="status_id" name="status_id" required>
                                                @foreach ($statuses as $status)
                                                    <option value="{{ $status->id_status }}" @selected(old('status_id', $karyawan->status_id) == $status->id_status)>
                                                        {{ $status->nama_status }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('status_id')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>

                                        <div class="form-group mb-md-0 profile-upload-group mt-3">
                                            <label for="foto_profil">Foto Profil</label>
                                            <input type="file" class="form-control form-control-custom @error('foto_profil') is-invalid @enderror" id="foto_profil" name="foto_profil" accept="image/*" style="padding: 3px 6px;">
                                            <small class="form-text text-muted">Format: jpeg, png, jpg, webp. Maksimal 2MB. Biarkan kosong jika tidak ingin mengubah foto.</small>
                                            @error('foto_profil')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-md-0">
                                            <label>Preview Foto Profil</label>
                                            <div>
                                                <img src="{{ $fotoProfilUrl }}" alt="Foto Profil" class="img-thumbnail" style="max-height: 120px;">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-4 pt-3 border-top d-flex align-items-center">
                                    <button type="submit" class="btn btn-primary mr-2">
                                        <i class="fas fa-save mr-1"></i> Perbarui Data Karyawan
                                    </button>
                                    <a href="{{ route('superadmin.karyawan.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-times mr-1"></i> Batal
                                    </a>
                                </div>
                            </div>

                            {{-- TAB 2: PENUGASAN & RIWAYAT JABATAN --}}
                            <div class="tab-pane fade" id="tab-assignment" role="tabpanel" aria-labelledby="tab-assignment-link">
                                <div class="alert alert-info d-flex align-items-center justify-content-between flex-wrap mb-4" style="gap: 12px;">
                                    <div style="flex: 1 1 300px;">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        <strong>Pemberitahuan:</strong>
                                        Form ini khusus untuk mengubah data diri &amp; akun pegawai. Penambahan mutasi, penunjukan Plh/Plt, dan pengarsipan SK jabatan dikelola terpusat di menu <strong>Assignment Jabatan</strong>.
                                    </div>
                                    <div>
                                        <a href="{{ route('superadmin.jabatan-assignment.index') }}" class="btn btn-light btn-sm text-primary font-weight-bold shadow-sm text-nowrap border">
                                            <i class="fas fa-external-link-alt mr-1"></i> Buka Assignment Jabatan
                                        </a>
                                    </div>
                                </div>

                                <ul class="nav nav-pills mb-3" id="karyawanAssignmentSubTabs" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active font-weight-bold" id="subtab-jabatan-aktif-link" data-toggle="pill" href="#subtab-jabatan-aktif" role="tab" aria-controls="subtab-jabatan-aktif" aria-selected="true">
                                            <i class="fas fa-user-check mr-1"></i> Jabatan Aktif
                                            @if($activeAssignments->isNotEmpty())
                                                <span class="badge badge-light border ml-1">{{ $activeAssignments->count() }}</span>
                                            @endif
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link font-weight-bold" id="subtab-riwayat-penugasan-link" data-toggle="pill" href="#subtab-riwayat-penugasan" role="tab" aria-controls="subtab-riwayat-penugasan" aria-selected="false">
                                            <i class="fas fa-history mr-1"></i> Riwayat Penugasan
                                            @if($assignmentHistory->isNotEmpty())
                                                <span class="badge badge-light border ml-1">{{ $assignmentHistory->count() }}</span>
                                            @endif
                                        </a>
                                    </li>
                                </ul>

                                <div class="tab-content" id="karyawanAssignmentSubTabsContent">
                                    {{-- SUB-TAB 1: JABATAN AKTIF --}}
                                    <div class="tab-pane fade show active" id="subtab-jabatan-aktif" role="tabpanel" aria-labelledby="subtab-jabatan-aktif-link">
                                        <div class="card mb-3 border shadow-none">
                                            <div class="card-header bg-light d-flex align-items-center justify-content-between">
                                                <h3 class="card-title font-weight-bold mb-0">
                                                    <i class="fas fa-user-tag text-primary mr-1"></i> Penugasan Aktif Saat Ini
                                                </h3>
                                                @if($activeAssignments->isNotEmpty())
                                                    <span class="badge badge-success">{{ $activeAssignments->count() }} Penugasan Aktif</span>
                                                @endif
                                            </div>
                                            <div class="card-body">
                                                @if ($activeAssignments->isEmpty())
                                                    <div class="text-muted text-center py-4">
                                                        <i class="fas fa-user-slash fa-2x text-muted mb-2 d-block"></i>
                                                        Belum ada assignment aktif untuk karyawan ini.
                                                    </div>
                                                @else
                                                    <div class="assignment-card-list">
                                                        @foreach ($activeAssignments as $assignmentItem)
                                                            @php
                                                                $isCurrentAssignment = (int) $assignmentItem->id === (int) ($karyawan->current_assignment_id ?? 0);
                                                                $assignmentTypeLabel = trim((string) ($assignmentItem->assignmentType?->display_name ?? ''));
                                                                $isDefinitifAssignment = strcasecmp($assignmentTypeLabel, 'Definitif') === 0;
                                                            @endphp
                                                            <div class="assignment-card-item {{ $isCurrentAssignment ? 'is-current' : '' }}">
                                                                <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap: 10px;">
                                                                    <div>
                                                                        <div class="assignment-card-title">
                                                                            @if ($assignmentTypeLabel !== '' && ! $isDefinitifAssignment)
                                                                                <span class="badge badge-info mr-1">{{ $assignmentTypeLabel }}</span>
                                                                            @endif
                                                                            <span class="font-weight-bold">{{ $assignmentItem->jabatan?->nama_jabatan ?? '-' }}</span>
                                                                            @if ($isDefinitifAssignment)
                                                                                <span class="text-muted font-weight-normal">(Definitif)</span>
                                                                            @endif
                                                                        </div>
                                                                        <div class="assignment-card-meta">
                                                                            {{ $assignmentItem->jabatan?->lvjabatan?->nama_lvjabatan ?? '-' }}
                                                                            &middot; {{ $assignmentItem->jabatan?->direktorat?->nama_direktorat ?? '-' }}
                                                                        </div>
                                                                        <div class="assignment-card-meta mt-1">
                                                                            Mulai: {{ $assignmentItem->mulai_at?->format('d-m-Y') ?? '-' }}
                                                                            @if ($assignmentItem->selesai_at)
                                                                                &middot; Selesai: {{ $assignmentItem->selesai_at->format('d-m-Y') }}
                                                                            @endif
                                                                        </div>
                                                                        <div class="mt-2">
                                                                            @if ($isCurrentAssignment)
                                                                                <span class="badge badge-primary">Sedang Dipilih</span>
                                                                            @endif
                                                                            @if ($assignmentItem->is_primary)
                                                                                <span class="badge badge-light border text-warning"><i class="fas fa-star mr-1"></i>Utama</span>
                                                                            @endif
                                                                            <span class="badge {{ $assignmentItem->status === 'aktif' ? 'badge-success' : 'badge-secondary' }} ml-1">
                                                                                {{ $assignmentItem->status === 'aktif' ? 'Aktif' : 'Tidak Aktif' }}
                                                                            </span>
                                                                        </div>
                                                                    </div>
                                                                    <div class="assignment-card-actions">
                                                                        <a href="{{ route('superadmin.jabatan-assignment.edit', $assignmentItem->id) }}" class="btn btn-outline-primary btn-sm">
                                                                            <i class="fas fa-edit mr-1"></i> Edit Assignment
                                                                        </a>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    {{-- SUB-TAB 2: RIWAYAT PENUGASAN (DATATABLE) --}}
                                    <div class="tab-pane fade" id="subtab-riwayat-penugasan" role="tabpanel" aria-labelledby="subtab-riwayat-penugasan-link">
                                        <div class="card mb-3 border shadow-none">
                                            <div class="card-header bg-light d-flex align-items-center justify-content-between">
                                                <h3 class="card-title font-weight-bold mb-0">
                                                    <i class="fas fa-history text-secondary mr-1"></i> Riwayat Penugasan Jabatan
                                                </h3>
                                                @if($assignmentHistory->isNotEmpty())
                                                    <span class="badge badge-secondary">{{ $assignmentHistory->count() }} Total Riwayat</span>
                                                @endif
                                            </div>
                                            <div class="card-body">
                                                <div class="table-responsive">
                                                    <table id="riwayatPenugasanTable" class="table table-bordered table-striped table-hover table-sm w-100">
                                                        <thead class="thead-light">
                                                            <tr>
                                                                <th style="width: 70px;" class="text-center">ID</th>
                                                                <th>Jabatan Penugasan</th>
                                                                <th style="width: 110px;" class="text-center">Type / Jenis</th>
                                                                <th style="width: 190px;">Periode & SK</th>
                                                                <th style="width: 90px;" class="text-center">Status</th>
                                                                <th style="width: 80px;" class="text-center">Aksi</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @forelse ($assignmentHistory as $historyItem)
                                                                @php
                                                                    $histType = $historyItem->assignmentType?->display_name ?? '-';
                                                                    $histAktif = $historyItem->status === 'aktif';
                                                                    $isCurrentAssignment = (int) $historyItem->id === (int) ($karyawan->current_assignment_id ?? 0);
                                                                @endphp
                                                                <tr class="{{ $isCurrentAssignment ? 'table-primary font-weight-bold' : '' }}">
                                                                    <td class="text-center font-weight-bold text-secondary">
                                                                        #{{ $historyItem->id }}
                                                                    </td>
                                                                    <td>
                                                                        <div class="font-weight-bold text-dark">{{ $historyItem->jabatan?->nama_jabatan ?? '-' }}</div>
                                                                        @if($historyItem->jabatan?->direktorat)
                                                                            <small class="text-muted"><i class="fas fa-sitemap mr-1"></i>{{ $historyItem->jabatan->direktorat->nama_direktorat }}</small>
                                                                        @endif
                                                                    </td>
                                                                    <td class="text-center">
                                                                        <span class="badge badge-info">{{ $histType }}</span>
                                                                    </td>
                                                                    <td>
                                                                        <div>
                                                                            {{ $historyItem->mulai_at?->format('d/m/Y') ?? '-' }}
                                                                            <span class="text-muted">s/d</span>
                                                                            {{ $historyItem->selesai_at ? $historyItem->selesai_at->format('d/m/Y') : 'Sekarang' }}
                                                                        </div>
                                                                        @if ($historyItem->document_path)
                                                                            <div class="mt-1">
                                                                                <a href="{{ route('superadmin.jabatan-assignment.sk.preview', $historyItem->id) }}" target="_blank" rel="noopener" class="badge badge-light border text-primary" title="Lihat Dokumen SK">
                                                                                    <i class="far fa-file-pdf text-danger mr-1"></i>{{ $historyItem->nomor_sk ?: 'Lihat SK' }}
                                                                                </a>
                                                                            </div>
                                                                        @elseif ($historyItem->nomor_sk)
                                                                            <div class="mt-1">
                                                                                <small class="text-muted"><i class="fas fa-file-alt mr-1"></i><code>{{ $historyItem->nomor_sk }}</code></small>
                                                                            </div>
                                                                        @elseif ($historyItem->jenis_sk)
                                                                            <div class="mt-1">
                                                                                <small class="text-muted">{{ $historyItem->jenis_sk }}</small>
                                                                            </div>
                                                                        @endif
                                                                    </td>
                                                                    <td class="text-center">
                                                                        <span class="badge {{ $histAktif ? 'badge-success' : 'badge-secondary' }}">
                                                                            {{ $histAktif ? 'Aktif' : 'Tidak Aktif' }}
                                                                        </span>
                                                                    </td>
                                                                    <td class="text-center">
                                                                        <a href="{{ route('superadmin.jabatan-assignment.edit', $historyItem->id) }}" class="btn btn-outline-primary btn-xs" title="Edit Assignment">
                                                                            <i class="fas fa-edit mr-1"></i> Edit
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                            @empty
                                                                <tr>
                                                                    <td colspan="6" class="text-muted text-center py-3">Belum ada riwayat penugasan untuk karyawan ini.</td>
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
                </form>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').each(function() {
        const $select = $(this);
        $select.select2({
            width: '100%',
            placeholder: 'Cari dan pilih...',
            allowClear: false,
            minimumResultsForSearch: 0,
            language: {
                noResults: function() {
                    return 'Data tidak ditemukan';
                }
            }
        });
    });

    if ($.fn.DataTable && $('#riwayatPenugasanTable').length) {
        $('#riwayatPenugasanTable').DataTable({
            dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                 "<'row'<'col-12'<'table-responsive'tr>>>" +
                 "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
            pageLength: 10,
            lengthMenu: [10, 25, 50],
            order: [[0, 'desc']],
            columnDefs: [
                { orderable: false, targets: 5 }
            ],
            responsive: false,
            autoWidth: false,
            scrollX: false,
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                infoEmpty: "Tidak ada data",
                infoFiltered: "(disaring dari _MAX_ total data)",
                zeroRecords: "Tidak ada riwayat penugasan yang cocok",
                paginate: {
                    first: "Awal",
                    last: "Akhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                }
            }
        });

        // Recalculate column widths when switching tabs or pills
        $('a[data-toggle="pill"], a[data-toggle="tab"]').on('shown.bs.tab', function () {
            $($.fn.dataTable.tables(true)).DataTable().columns.adjust();
        });
    }
});
</script>
@endpush
