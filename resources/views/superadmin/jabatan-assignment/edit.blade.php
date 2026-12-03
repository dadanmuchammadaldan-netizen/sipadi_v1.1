@extends('layouts.app')

@section('title', 'Edit Assignment Jabatan')

{{-- Enterprise Assignment: halaman ini berfungsi sebagai Edit + Detail assignment jabatan. --}}

@php
    $selectedJabatanId = (int) old('jabatan_id', $assignment->jabatan_id);
    $documentPath = trim((string) ($assignment->document_path ?? ''));
    $documentPreviewUrl = $documentPath !== '' ? route('superadmin.jabatan-assignment.sk.preview', $assignment->id) : null;
    $documentDownloadUrl = $documentPath !== '' ? route('superadmin.jabatan-assignment.sk.download', $assignment->id) : null;
@endphp

@push('styles')
    <style>
        .assignment-edit-page {
            max-width: 1280px;
        }

        .assignment-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .assignment-summary-card,
        .assignment-panel {
            border: 1px solid #dfe6f0;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .06);
        }

        .assignment-summary-card {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 2rem;
            align-items: center;
            padding: 1.5rem 2rem;
            margin-bottom: 1.5rem;
        }

        .assignment-profile {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            min-width: 0;
        }

        .assignment-avatar {
            position: relative;
            width: 92px;
            height: 92px;
            border-radius: 50%;
            background: #eef2f7;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #466281;
            font-size: 3rem;
            flex: 0 0 auto;
        }

        .assignment-avatar-image {
            display: block;
            width: 92px;
            height: 92px;
            border-radius: 50%;
            object-fit: cover;
        }

        .assignment-avatar::after {
            content: '';
            position: absolute;
            right: 8px;
            bottom: 10px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            border: 3px solid #fff;
            background: #28a745;
        }

        .assignment-profile h2 {
            margin: 0 0 .35rem;
            font-size: 1.35rem;
            font-weight: 700;
            color: #1f2937;
        }

        .assignment-profile p {
            margin: 0 0 .75rem;
            color: #334155;
        }

        .assignment-chip {
            display: inline-flex;
            align-items: center;
            padding: .25rem .8rem;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 700;
            margin-right: .4rem;
        }

        .assignment-chip-blue {
            color: #0d6efd;
            background: #e8f0ff;
            border: 1px solid #cfe0ff;
        }

        .assignment-chip-green {
            color: #168a35;
            background: #e9f8ec;
            border: 1px solid #bfe8c8;
        }

        .assignment-chip-red {
            color: #b42318;
            background: #feeceb;
            border: 1px solid #f8c9c5;
        }

        .summary-date {
            display: flex;
            align-items: center;
            gap: 1rem;
            min-width: 210px;
        }

        .summary-date-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #eef4ff;
            color: #0d6efd;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.45rem;
        }

        .summary-date-label {
            display: block;
            color: #64748b;
            font-weight: 700;
            margin-bottom: .15rem;
        }

        .summary-date-main {
            display: block;
            color: #1f2937;
            font-weight: 800;
        }

        .summary-date-sub {
            display: block;
            color: #64748b;
            margin-top: .25rem;
        }

        .assignment-panel {
            margin-bottom: 1.25rem;
            overflow: hidden;
        }

        .assignment-panel-header {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: 1rem 1.5rem;
            color: #0d6efd;
            border-bottom: 1px solid #dfe6f0;
            font-weight: 800;
            font-size: 1.05rem;
        }

        .assignment-panel-header i {
            font-size: 1.1rem;
        }

        .assignment-panel-body {
            padding: 1.5rem;
        }

        .assignment-panel label {
            font-weight: 700;
            color: #1f2937;
        }

        .holder-table {
            width: 100%;
            margin: 0;
            border: 1px solid #dfe6f0;
            border-collapse: collapse;
        }

        .holder-table th {
            color: #64748b;
            font-size: .88rem;
            border: 1px solid #dfe6f0;
            background: #f8fafc;
            white-space: nowrap;
        }

        .holder-table td {
            vertical-align: middle;
            border: 1px solid #dfe6f0;
            color: #1f2937;
            background: #fff;
        }

        .holder-table tbody tr:hover td {
            background: #fbfdff;
        }

        .assignment-sk-table {
            width: 100%;
            margin: 1rem 0 0;
            border: 1px solid #dfe6f0;
            border-collapse: collapse;
        }

        .assignment-sk-table th,
        .assignment-sk-table td {
            border: 1px solid #dfe6f0;
            vertical-align: middle;
            padding: .75rem;
        }

        .assignment-sk-table th {
            background: #f8fafc;
            color: #64748b;
            font-size: .88rem;
            white-space: nowrap;
        }

        .assignment-sk-table td {
            color: #1f2937;
            background: #fff;
        }

        .assignment-timeline {
            position: relative;
            padding-left: 1.5rem;
        }

        .assignment-timeline::before {
            content: '';
            position: absolute;
            top: .35rem;
            bottom: .35rem;
            left: .35rem;
            width: 2px;
            background: #dbe7f5;
        }

        .timeline-item {
            position: relative;
            padding: 0 0 1.25rem 1rem;
        }

        .timeline-item:last-child {
            padding-bottom: 0;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            top: .35rem;
            left: -1.23rem;
            width: .7rem;
            height: .7rem;
            border-radius: 50%;
            background: #0d6efd;
            border: 2px solid #fff;
            box-shadow: 0 0 0 2px #cfe0ff;
        }

        .timeline-card {
            border: 1px solid #dfe6f0;
            border-radius: 8px;
            background: #fbfdff;
            padding: 1rem;
        }

        .timeline-title {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .5rem;
            margin-bottom: .45rem;
        }

        .timeline-title strong {
            color: #1f2937;
        }

        .timeline-meta {
            color: #64748b;
            font-size: .92rem;
            line-height: 1.55;
        }

        .timeline-empty {
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            background: #fbfdff;
            color: #64748b;
            padding: 1rem;
        }

        .assignment-actions {
            display: flex;
            gap: .5rem;
            margin-top: 1rem;
            padding-bottom: 1rem;
        }

        @media (max-width: 1199.98px) {
            .assignment-summary-card {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 575.98px) {
            .assignment-summary-card,
            .assignment-panel-body {
                padding: 1rem;
            }

            .assignment-profile {
                align-items: flex-start;
            }

            .assignment-avatar {
                width: 72px;
                height: 72px;
                font-size: 2.25rem;
            }

            .summary-date {
                min-width: 0;
            }

            .assignment-actions {
                flex-direction: column;
            }
        }
    </style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid assignment-edit-page">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Edit Assignment Jabatan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.manage') }}">Kelola Master Data</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.jabatan-assignment.index') }}">Assignment Jabatan</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid assignment-edit-page">
            <form id="assignmentEditForm" action="{{ route('superadmin.jabatan-assignment.update', $assignment->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="assignment-summary-card">
                    <div class="assignment-profile">
                        <div class="assignment-avatar">
                            <x-avatar
                                :path="$assignment->karyawan?->foto_profil"
                                default="assets/img/default-avatar.png"
                                :alt="'Foto Profil ' . ($assignment->karyawan?->nama_karyawan ?? 'Karyawan')"
                                class="assignment-avatar-image"
                            />
                        </div>
                        <div class="min-w-0">
                            <h2>{{ $assignment->karyawan?->nama_karyawan ?? '-' }}</h2>
                            <small class="d-block text-muted mb-1">
                                NIK: <strong>{{ $assignment->karyawan?->nik ?: '-' }}</strong> &bull; Assignment ID: #{{ $assignment->id }}
                            </small>
                            <p class="mb-2 font-weight-bold text-dark">{{ $assignment->jabatan?->nama_jabatan ?? '-' }}</p>
                            <div>
                                <span class="assignment-chip assignment-chip-blue">{{ $assignment->assignmentType?->display_name ?? '-' }}</span>
                                <span class="assignment-chip {{ $assignment->status === 'aktif' ? 'assignment-chip-green' : 'assignment-chip-red' }}">{{ $assignment->status === 'aktif' ? 'Aktif' : 'Tidak Aktif' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="summary-date">
                        <div class="summary-date-icon">
                            <i class="far fa-calendar-alt"></i>
                        </div>
                        <div>
                            <span class="summary-date-label">Mulai</span>
                            <span class="summary-date-main">{{ $assignment->mulai_at?->translatedFormat('d F Y') ?? '-' }}</span>
                            <span class="summary-date-sub">{{ $assignment->mulai_at?->format('H:i') ?? '-' }}</span>
                        </div>
                    </div>

                    <div class="summary-date">
                        <div class="summary-date-icon">
                            <i class="far fa-calendar-check"></i>
                        </div>
                        <div>
                            <span class="summary-date-label">Berakhir</span>
                            <span class="summary-date-main">{{ $assignment->selesai_at?->translatedFormat('d F Y') ?? '-' }}</span>
                            <span class="summary-date-sub">{{ $assignment->selesai_at?->format('H:i') ?? 'Belum diisi' }}</span>
                        </div>
                    </div>
                </div>

                <div class="card card-primary card-outline card-outline-tabs mt-3">
                    <div class="card-header p-0 border-bottom-0">
                        <ul class="nav nav-tabs" id="assignmentEditTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active font-weight-bold" id="tab-info-link" data-toggle="pill" href="#tab-info" role="tab" aria-controls="tab-info" aria-selected="true">
                                    <i class="fas fa-tasks mr-1 text-primary"></i> Form Penugasan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link font-weight-bold" id="tab-sk-link" data-toggle="pill" href="#tab-sk" role="tab" aria-controls="tab-sk" aria-selected="false">
                                    <i class="far fa-folder-open mr-1 text-info"></i> Dokumen SK Penugasan
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="assignmentEditTabsContent">
                            {{-- TAB 1: FORM PENUGASAN --}}
                            <div class="tab-pane fade show active" id="tab-info" role="tabpanel" aria-labelledby="tab-info-link">
                                <div class="assignment-panel border-0 shadow-none mb-0">
                                    <div class="assignment-panel-body p-0">
                                        <div class="row">
                                            <div class="col-lg-6">
                                                <div class="form-group">
                                                    <label for="jabatan_id">Jabatan <span class="text-danger">*</span></label>
                                                    <select name="jabatan_id" id="jabatan_id" class="form-control select2 @error('jabatan_id') is-invalid @enderror" required>
                                                        @foreach ($jabatans as $jabatan)
                                                            <option value="{{ $jabatan->id_jabatan }}" @selected((string) old('jabatan_id', $assignment->jabatan_id) === (string) $jabatan->id_jabatan)>
                                                                {{ $jabatan->nama_jabatan }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    @error('jabatan_id')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="col-lg-6">
                                                <div class="form-group">
                                                    <label>Karyawan <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control bg-light" value="{{ $assignment->karyawan?->nama_karyawan ?? '-' }}" disabled>
                                                </div>
                                            </div>

                                            <div class="col-lg-3 col-md-6">
                                                <div class="form-group mb-lg-0">
                                                    <label for="assignment_type_id">Jenis Assignment <span class="text-danger">*</span></label>
                                                    <select name="assignment_type_id" id="assignment_type_id" class="form-control @error('assignment_type_id') is-invalid @enderror" required>
                                                        @foreach ($assignmentTypes as $assignmentType)
                                                            <option value="{{ $assignmentType->id_assignment_type }}" @selected((string) old('assignment_type_id', $assignment->assignmentType?->id_assignment_type) === (string) $assignmentType->id_assignment_type)>
                                                                {{ $assignmentType->display_name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    @error('assignment_type_id')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="col-lg-3 col-md-6">
                                                <div class="form-group mb-lg-0">
                                                    <label for="status">Status Assignment <span class="text-danger">*</span></label>
                                                    <select name="status" id="status" class="form-control @error('status') is-invalid @enderror" required>
                                                        <option value="aktif" @selected(old('status', $assignment->status) === 'aktif')>Aktif</option>
                                                        <option value="tidak_aktif" @selected(old('status', $assignment->status) === 'tidak_aktif')>Tidak Aktif</option>
                                                    </select>
                                                    @error('status')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="col-lg-3 col-md-6">
                                                <div class="form-group mb-md-0">
                                                    <label for="mulai_at">Mulai <span class="text-danger">*</span></label>
                                                    <input type="datetime-local" name="mulai_at" id="mulai_at" class="form-control @error('mulai_at') is-invalid @enderror" value="{{ old('mulai_at', $assignment->mulai_at?->format('Y-m-d\TH:i')) }}">
                                                    @error('mulai_at')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="col-lg-3 col-md-6">
                                                <div class="form-group mb-0">
                                                    <label for="selesai_at">Berakhir</label>
                                                    <input type="datetime-local" name="selesai_at" id="selesai_at" class="form-control @error('selesai_at') is-invalid @enderror" value="{{ old('selesai_at', $assignment->selesai_at?->format('Y-m-d\TH:i')) }}">
                                                    @error('selesai_at')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                        </div>

                                        <hr class="mt-4 mb-3">

                                        <div class="d-flex align-items-center">
                                            <button type="submit" class="btn btn-primary mr-2">
                                                <i class="far fa-save mr-1"></i> Simpan Perubahan
                                            </button>
                                            <a href="{{ route('superadmin.jabatan-assignment.index') }}" class="btn btn-outline-secondary">
                                                <i class="far fa-times-circle mr-1"></i> Batal
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- TAB 2: ARSIP SK PENUGASAN --}}
                            <div class="tab-pane fade" id="tab-sk" role="tabpanel" aria-labelledby="tab-sk-link">
                                <div class="assignment-panel border-0 shadow-none mb-0">
                                    <div class="assignment-panel-body p-0">
                                        <div class="table-responsive">
                                            <table class="table assignment-sk-table mt-0">
                                                <thead>
                                                    <tr>
                                                        <th>Nama Dokumen</th>
                                                        <th>Jenis SK</th>
                                                        <th>Nomor SK</th>
                                                        <th>Tanggal Terbit</th>
                                                        <th>Status</th>
                                                        <th class="text-right">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @if ($documentPath !== '')
                                                        <tr>
                                                            <td>{{ basename($documentPath) }}</td>
                                                            <td>{{ $assignment->jenis_sk ?: '-' }}</td>
                                                            <td>{{ $assignment->nomor_sk ?: '-' }}</td>
                                                            <td>{{ $assignment->tanggal_sk?->format('d/m/Y') ?? '-' }}</td>
                                                            <td><span class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i>Tersedia</span></td>
                                                            <td class="text-right">
                                                                <button type="button" class="btn btn-outline-primary btn-sm mr-1" data-toggle="modal" data-target="#editSkModal" title="Ubah SK" aria-label="Ubah SK">
                                                                    <i class="fas fa-edit mr-1"></i> Ubah SK
                                                                </button>
                                                                <a href="{{ $documentPreviewUrl }}" target="_blank" class="btn btn-outline-secondary btn-sm mr-1" title="Preview SK" aria-label="Preview SK">
                                                                    <i class="far fa-eye mr-1"></i> Preview
                                                                </a>
                                                                <a href="{{ $documentDownloadUrl }}" class="btn btn-outline-secondary btn-sm" title="Download SK" aria-label="Download SK">
                                                                    <i class="fas fa-download mr-1"></i> Download
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    @else
                                                        <tr>
                                                            <td>-</td>
                                                            <td>{{ $assignment->jenis_sk ?: '-' }}</td>
                                                            <td>{{ $assignment->nomor_sk ?: '-' }}</td>
                                                            <td>{{ $assignment->tanggal_sk?->format('d/m/Y') ?? '-' }}</td>
                                                            <td><span class="text-danger font-weight-bold"><i class="fas fa-exclamation-circle mr-1"></i>Belum Ada Dokumen</span></td>
                                                            <td class="text-right">
                                                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#editSkModal" title="Ubah SK" aria-label="Ubah SK">
                                                                    <i class="fas fa-edit mr-1"></i> Ubah SK
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    @endif
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <div class="modal fade" id="editSkModal" tabindex="-1" role="dialog" aria-labelledby="editSkModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editSkModalLabel">
                        <i class="far fa-file-alt text-primary mr-1"></i> Ubah Data SK Penugasan
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="border rounded p-3 mb-3">
                        <div class="font-weight-bold text-dark mb-3">
                            <i class="far fa-id-card text-primary mr-1"></i> Identitas SK
                        </div>
                        <div class="form-group">
                            <label for="jenis_sk">Jenis SK</label>
                            <textarea name="jenis_sk" id="jenis_sk" form="assignmentEditForm" rows="3" class="form-control @error('jenis_sk') is-invalid @enderror" placeholder="Isi sesuai jenis/keterangan pada dokumen SK">{{ old('jenis_sk', $assignment->jenis_sk) }}</textarea>
                            <small class="form-text text-muted">Diisi manual sesuai keterangan pada dokumen SK.</small>
                            @error('jenis_sk')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="nomor_sk">Nomor SK</label>
                            <input type="text" name="nomor_sk" id="nomor_sk" form="assignmentEditForm" class="form-control @error('nomor_sk') is-invalid @enderror" value="{{ old('nomor_sk', $assignment->nomor_sk) }}" placeholder="Contoh: SK/DIR/2026/001">
                            @error('nomor_sk')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group mb-0">
                            <label for="tanggal_sk">Tanggal SK Terbit</label>
                            <input type="date" name="tanggal_sk" id="tanggal_sk" form="assignmentEditForm" class="form-control @error('tanggal_sk') is-invalid @enderror" value="{{ old('tanggal_sk', $assignment->tanggal_sk?->format('Y-m-d')) }}">
                            @error('tanggal_sk')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="border rounded p-3">
                        <div class="font-weight-bold text-dark mb-3">
                            <i class="far fa-file-pdf text-danger mr-1"></i> Dokumen SK
                        </div>
                        @if ($documentPath !== '')
                            <div class="alert alert-light border py-2 mb-2 small text-muted">
                                <i class="fas fa-file-pdf text-danger mr-1"></i> File saat ini: <strong>{{ basename($documentPath) }}</strong>
                            </div>
                        @endif
                        <div class="form-group mb-0">
                            <label for="sk_file">Upload Dokumen SK (PDF)</label>
                            <input type="file" name="sk_file" id="sk_file" form="assignmentEditForm" class="form-control-file @error('sk_file') is-invalid @enderror" accept="application/pdf,.pdf">
                            <small class="form-text text-muted">Maks. 30 MB, format PDF. @if($documentPath !== '') Kosongkan jika tidak ingin mengganti file. @endif</small>
                            @error('sk_file')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" form="assignmentEditForm" class="btn btn-primary">
                        <i class="far fa-save mr-1"></i> Simpan Perubahan SK
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('.select2').select2({
                width: '100%'
            });

            @if ($errors->has('jenis_sk') || $errors->has('nomor_sk') || $errors->has('tanggal_sk') || $errors->has('sk_file'))
                $('#editSkModal').modal('show');
            @endif
        });
    </script>
@endpush
