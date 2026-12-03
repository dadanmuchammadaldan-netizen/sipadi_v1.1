@extends('layouts.app')

@section('title', 'Daftar Jabatan')

@push('styles')
    <style>
        /* Card & Filter Header Styling */
        .filter-jabatan-card {
            border: 1px solid #e2e8f0;
            background: #ffffff;
            border-radius: 0.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .filter-jabatan-card .filter-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #475569;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        .jabatan-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            width: 100%;
        }

        .jabatan-toolbar .card-title {
            margin-bottom: 0;
            font-size: 1.05rem;
            font-weight: 600;
        }

        /* Modern Table Styling */
        .jabatan-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 1px solid #e2e8f0;
            border-radius: 0.45rem;
            margin-bottom: 0.75rem;
            background: #ffffff;
        }

        .jabatan-table-scroll::-webkit-scrollbar {
            height: 6px;
        }

        .jabatan-table-scroll::-webkit-scrollbar-track {
            background: #f8fafc;
        }

        .jabatan-table-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }

        .jabatan-table-scroll::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        .jabatan-table {
            min-width: 1060px;
            width: 100% !important;
            margin-bottom: 0 !important;
            border-collapse: collapse;
        }

        .jabatan-table thead th {
            background-color: #f8fafc !important;
            color: #334155 !important;
            font-weight: 600 !important;
            font-size: 0.82rem !important;
            text-transform: uppercase;
            letter-spacing: 0.025em;
            padding: 0.65rem 0.65rem !important;
            vertical-align: middle !important;
            border-top: none !important;
            border-bottom: 2px solid #cbd5e1 !important;
            white-space: nowrap;
        }

        .jabatan-table tbody td {
            vertical-align: middle !important;
            font-size: 0.86rem;
            padding: 0.6rem 0.65rem !important;
            color: #1e293b;
            border-bottom: 1px solid #f1f5f9;
        }

        .jabatan-table tbody tr:hover {
            background-color: #f8fafc !important;
        }

        /* Column Specific Min-Widths & Alignments */
        .col-jabatan-id {
            width: 85px !important;
            min-width: 85px !important;
            white-space: nowrap !important;
            text-align: center !important;
        }

        .col-jabatan-nama {
            min-width: 220px !important;
        }

        .col-jabatan-alias {
            min-width: 130px !important;
        }

        .col-jabatan-level {
            min-width: 150px !important;
        }

        .col-jabatan-direktorat {
            min-width: 150px !important;
        }

        .col-jabatan-status {
            width: 100px !important;
            min-width: 100px !important;
            white-space: nowrap !important;
            text-align: center !important;
        }

        .col-jabatan-assignment {
            width: 195px !important;
            min-width: 195px !important;
            white-space: nowrap !important;
            text-align: center !important;
        }

        .col-jabatan-action {
            width: 120px !important;
            min-width: 120px !important;
            white-space: nowrap !important;
            text-align: center !important;
        }

        /* Pill Badges */
        .badge-pill-custom {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            padding: 0.32rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1.25;
            white-space: nowrap;
        }

        .badge-status-aktif {
            background-color: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .badge-status-inaktif {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        .badge-asg-aktif {
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #6ee7b7;
        }

        .badge-asg-inaktif {
            background-color: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .badge-asg-none {
            background-color: #f8fafc;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }

        /* Action Buttons */
        .jabatan-action-cell {
            white-space: nowrap;
        }

        .jabatan-action-buttons {
            display: inline-flex;
            gap: 6px;
            align-items: center;
            justify-content: center;
        }

        .jabatan-action-buttons .btn {
            font-size: 0.78rem;
            padding: 0.28rem 0.55rem;
            line-height: 1.2;
            border-radius: 0.35rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        /* DataTables Controls Layout */
        #jabatanTable_wrapper .dataTables_length {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        #jabatanTable_wrapper .dataTables_length label {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            margin-bottom: 0;
            font-size: 0.85rem;
            color: #475569;
        }

        #jabatanTable_wrapper .dataTables_length select {
            border-radius: 0.35rem;
            border: 1px solid #cbd5e1;
            padding: 0.25rem 0.5rem;
            font-size: 0.85rem;
        }

        #jabatanTable_wrapper .dataTables_filter {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            margin-bottom: 0.5rem;
        }

        #jabatanTable_wrapper .dataTables_filter label {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            margin-bottom: 0;
            width: 100%;
            max-width: 320px;
            font-size: 0.85rem;
            color: #475569;
        }

        #jabatanTable_wrapper .dataTables_filter input {
            flex: 1;
            height: 35px;
            border-radius: 0.35rem;
            border: 1px solid #cbd5e1;
            padding: 0.3rem 0.65rem;
            font-size: 0.85rem;
            outline: none;
        }

        #jabatanTable_wrapper .dataTables_filter input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
        }

        #jabatanTable_wrapper .dataTables_info {
            font-size: 0.83rem;
            color: #64748b;
            padding-top: 0.4rem;
        }

        #jabatanTable_wrapper .dataTables_paginate {
            display: flex;
            justify-content: flex-end;
            padding-top: 0.25rem;
        }

        #jabatanTable_wrapper .dataTables_paginate .pagination {
            margin-bottom: 0;
        }

        #jabatanTable_wrapper .dataTables_paginate .page-link {
            padding: 0.3rem 0.65rem;
            font-size: 0.82rem;
        }

        @media (max-width: 767.98px) {
            .jabatan-toolbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }

            .jabatan-toolbar .card-tools {
                width: 100%;
            }

            .jabatan-toolbar .card-tools .btn {
                width: 100%;
                justify-content: center;
            }

            #jabatanTable_wrapper .dataTables_length {
                width: 100% !important;
                margin-bottom: 0.35rem;
            }

            #jabatanTable_wrapper .dataTables_filter {
                width: 100% !important;
                justify-content: flex-start !important;
                margin-bottom: 0.65rem;
            }

            #jabatanTable_wrapper .dataTables_filter label {
                max-width: 100% !important;
            }

            #jabatanTable_wrapper .dataTables_info {
                text-align: center !important;
                font-size: 0.8rem !important;
                margin-bottom: 0.35rem;
                padding-top: 0;
            }

            #jabatanTable_wrapper .dataTables_paginate {
                justify-content: center !important;
                margin-top: 0.25rem;
            }

            #jabatanTable_wrapper .dataTables_paginate .pagination {
                flex-wrap: wrap !important;
                justify-content: center !important;
            }

            #jabatanTable_wrapper .dataTables_paginate .page-link {
                padding: 0.25rem 0.45rem !important;
                font-size: 0.74rem !important;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $editFormData = (object) [
            'nama_jabatan' => old('modal_mode') === 'edit' ? old('nama_jabatan', '') : '',
            'alias_jabatan' => old('modal_mode') === 'edit' ? old('alias_jabatan', '') : '',
            'direktorat_id' => old('modal_mode') === 'edit' ? old('direktorat_id') : null,
            'lvjabatan_id' => old('modal_mode') === 'edit' ? old('lvjabatan_id') : null,
            'status_id' => old('modal_mode') === 'edit' ? old('status_id') : null,
        ];
    @endphp

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="font-weight-bold text-dark">Daftar Jabatan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Jabatan</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- Filter Status Assignment -->
            <div class="card filter-jabatan-card mb-3">
                <div class="card-body py-3 px-3">
                    <form method="GET" action="{{ route('jabatan.index') }}" id="filterJabatanForm">
                        <div class="row align-items-end">
                            <div class="col-lg-5 col-md-6 col-12 mb-2 mb-md-0">
                                <label for="filterSelect" class="filter-label mb-1">
                                    <i class="fas fa-filter text-primary"></i> Status Assignment
                                </label>
                                <select name="filter" id="filterSelect" class="form-control form-control-sm" onchange="this.form.submit()">
                                    <option value="">Semua Status Assignment</option>
                                    @if (($activeAssignmentFilter ?? '') === 'tanpa_assignment')
                                        <option value="tanpa_assignment" selected>Tanpa Assignment Aktif (Semua 296)</option>
                                    @endif
                                    <option value="belum_pernah" {{ ($activeAssignmentFilter ?? '') === 'belum_pernah' ? 'selected' : '' }}>
                                        Belum Pernah Ada Assignment (291)
                                    </option>
                                    <option value="tidak_aktif" {{ ($activeAssignmentFilter ?? '') === 'tidak_aktif' ? 'selected' : '' }}>
                                        Assignment Tidak Aktif (5)
                                    </option>
                                </select>
                            </div>
                            <div class="col-lg-7 col-md-6 col-12 d-flex align-items-center justify-content-md-end">
                                @if (!empty($activeAssignmentFilter))
                                    <a href="{{ route('jabatan.index') }}" class="btn btn-outline-secondary btn-sm" id="btnResetFilter">
                                        <i class="fas fa-undo mr-1"></i> Reset Filter
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            @if (!empty($activeAssignmentFilter))
                <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center p-2 px-3 mb-3 border-0 shadow-sm" style="border-radius: 0.5rem;" id="filterAssignmentAlertBanner" role="alert">
                    <i class="fas fa-info-circle mr-2 text-warning" style="font-size: 1.15rem;"></i>
                    <span class="small font-weight-medium">
                        @if ($activeAssignmentFilter === 'belum_pernah')
                            Menampilkan <strong>{{ count($jabatans) }}</strong> jabatan aktif yang <strong>Belum Pernah Ada Assignment</strong>.
                        @elseif ($activeAssignmentFilter === 'tidak_aktif')
                            Menampilkan <strong>{{ count($jabatans) }}</strong> jabatan aktif yang pernah memiliki assignment namun saat ini <strong>Assignment Tidak Aktif</strong>.
                        @elseif ($activeAssignmentFilter === 'tanpa_assignment')
                            Menampilkan <strong>{{ count($jabatans) }}</strong> jabatan aktif <strong>Tanpa Assignment Aktif</strong> (291 belum pernah ada, 5 tidak aktif).
                        @endif
                    </span>
                </div>
            @endif

            <div class="card shadow-sm border-0" style="border-radius: 0.5rem;">
                <div class="card-header card-header-bumn py-2 px-3">
                    <div class="jabatan-toolbar">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-id-badge mr-2 text-white" style="font-size: 1.1rem;"></i>
                            <h3 class="card-title font-weight-bold text-white">Daftar Master Jabatan</h3>
                        </div>
                        <div class="card-tools d-flex align-items-center">
                            <div class="dropdown mr-2">
                                <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold shadow-sm" type="button" id="dropdownExportJabatan" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-file-export mr-1"></i> Export Data
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportJabatan" style="min-width: 200px;">
                                    <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('jabatan.export', ['format' => 'xlsx', 'filter' => request('filter')]) }}">
                                        <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">Excel (.xlsx)</div>
                                            <small class="text-muted">Rapi & berkolom</small>
                                        </div>
                                    </a>
                                    <div class="dropdown-divider my-1"></div>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('jabatan.export', ['format' => 'csv', 'filter' => request('filter')]) }}">
                                        <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">CSV (.csv)</div>
                                            <small class="text-muted">Format teks universal</small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <a href="{{ route('jabatan.create') }}" class="btn btn-primary btn-sm shadow-sm font-weight-medium">
                                <i class="fas fa-plus mr-1"></i> Tambah Jabatan
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div class="d-block d-md-none text-muted small mb-2">
                        <i class="fas fa-arrows-alt-h text-primary mr-1"></i> Geser tabel ke samping untuk melihat seluruh kolom
                    </div>
                    <table id="jabatanTable" class="table table-bordered table-striped table-hover jabatan-table">
                        <thead>
                            <tr>
                                <th class="col-jabatan-id">ID Jabatan</th>
                                <th class="col-jabatan-nama">Nama Jabatan</th>
                                <th class="col-jabatan-alias">Alias</th>
                                <th class="col-jabatan-level">Level Jabatan</th>
                                <th class="col-jabatan-direktorat">Direktorat</th>
                                <th class="col-jabatan-status">Status</th>
                                <th class="col-jabatan-assignment">Status Assignment</th>
                                <th class="col-jabatan-action">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($jabatans as $jabatan)
                                @php
                                    $statusName = $jabatan->status?->nama_status ?? 'Tidak diketahui';
                                    $isActive = strcasecmp($statusName, 'Aktif') === 0;
                                @endphp
                                <tr>
                                    <td class="col-jabatan-id font-weight-bold text-secondary" data-order="{{ $jabatan->id_jabatan }}">{{ $jabatan->id_jabatan }}</td>
                                    <td class="col-jabatan-nama font-weight-semibold text-dark">{{ $jabatan->nama_jabatan }}</td>
                                    <td class="col-jabatan-alias text-muted">{{ $jabatan->alias_jabatan ?: '-' }}</td>
                                    <td class="col-jabatan-level text-dark">{{ $jabatan->levelJabatan?->nama_lvjabatan ?? '-' }}</td>
                                    <td class="col-jabatan-direktorat text-dark">{{ $jabatan->direktorat?->nama_direktorat ?? '-' }}</td>
                                    <td class="col-jabatan-status">
                                        @if ($isActive)
                                            <span class="badge-pill-custom badge-status-aktif">
                                                <i class="fas fa-check-circle mr-1"></i> Aktif
                                            </span>
                                        @else
                                            <span class="badge-pill-custom badge-status-inaktif">
                                                <i class="fas fa-times-circle mr-1"></i> {{ $statusName }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="col-jabatan-assignment">
                                        @if (($jabatan->active_assignments_count ?? 0) > 0)
                                            <span class="badge-pill-custom badge-asg-aktif">
                                                <i class="fas fa-check-circle mr-1"></i> Assignment Aktif
                                            </span>
                                        @elseif (($jabatan->total_assignments_count ?? 0) > 0)
                                            <span class="badge-pill-custom badge-asg-inaktif">
                                                <i class="fas fa-clock mr-1"></i> Assignment Tidak Aktif
                                            </span>
                                        @else
                                            <span class="badge-pill-custom badge-asg-none">
                                                <i class="fas fa-minus-circle mr-1"></i> Belum Pernah Ada
                                            </span>
                                        @endif
                                    </td>
                                    <td class="col-jabatan-action jabatan-action-cell">
                                        <div class="jabatan-action-buttons">
                                            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                                data-target="#modalEditJabatan" data-id="{{ $jabatan->id_jabatan }}"
                                                data-nama="{{ $jabatan->nama_jabatan }}"
                                                data-alias="{{ $jabatan->alias_jabatan }}"
                                                data-direktorat-id="{{ $jabatan->direktorat_id }}"
                                                data-lvjabatan-id="{{ $jabatan->lvjabatan_id }}"
                                                data-status-id="{{ $jabatan->status_id }}"
                                                data-page="1"
                                                data-per-page="10"
                                                title="Edit Jabatan">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm" data-toggle="modal"
                                                data-target="#modalStatusJabatan" data-id="{{ $jabatan->id_jabatan }}"
                                                data-nama="{{ $jabatan->nama_jabatan }}"
                                                data-level-jabatan="{{ $jabatan->levelJabatan?->nama_lvjabatan ?? '-' }}"
                                                data-direktorat="{{ $jabatan->direktorat?->nama_direktorat ?? '-' }}"
                                                data-status-id="{{ $jabatan->status_id }}"
                                                data-page="1"
                                                data-per-page="10"
                                                title="Ubah Status Jabatan">
                                                <i class="fas fa-bell"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-3">Belum ada data jabatan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal fade" id="modalEditJabatan" tabindex="-1" role="dialog"
                aria-labelledby="modalEditJabatanLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalEditJabatanLabel">Edit Jabatan</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="modalEditJabatanForm" action="" method="POST">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="modal_mode" value="edit">
                            <input type="hidden" id="modalEditTargetId" name="modal_target_id"
                                value="{{ old('modal_target_id') }}">
                            <input type="hidden" id="modalEditPage" name="page"
                                value="{{ old('page', 1) }}">
                            <input type="hidden" id="modalEditPerPage" name="per_page"
                                value="{{ old('per_page', 10) }}">
                            @include('jabatan._form', [
                                'jabatan' => $editFormData,
                                'direktoratOptions' => $direktoratOptions,
                                'levelJabatanOptions' => $levelJabatanOptions,
                                'statusOptions' => $statusOptions,
                                'formIdPrefix' => 'edit-',
                                'showBackButton' => false,
                                'submitLabel' => 'Simpan Perubahan',
                            ])
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="modalStatusJabatan" tabindex="-1" role="dialog"
                aria-labelledby="modalStatusJabatanLabel" aria-hidden="true">
                <div class="modal-dialog modal-sm" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalStatusJabatanLabel">Ubah Status Jabatan</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="modalStatusJabatanForm" action="" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="modal_mode" value="status">
                            <input type="hidden" id="modalStatusTargetId" name="modal_target_id"
                                value="{{ old('modal_target_id') }}">
                            <input type="hidden" id="modalStatusPage" name="page"
                                value="{{ old('page', 1) }}">
                            <input type="hidden" id="modalStatusPerPage" name="per_page"
                                value="{{ old('per_page', 10) }}">
                            <input type="hidden" name="jabatan_nama" id="status-jabatan-nama-hidden"
                                value="{{ old('jabatan_nama') }}">
                            <input type="hidden" name="jabatan_level" id="status-jabatan-level-hidden"
                                value="{{ old('jabatan_level') }}">
                            <input type="hidden" name="jabatan_direktorat" id="status-jabatan-direktorat-hidden"
                                value="{{ old('jabatan_direktorat') }}">
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Nama Jabatan</label>
                                    <input type="text" id="status-jabatan-nama" class="form-control"
                                        value="{{ old('modal_mode') === 'status' ? old('jabatan_nama') : '' }}" disabled>
                                </div>

                                <div class="form-group">
                                    <label>Level Jabatan</label>
                                    <input type="text" id="status-jabatan-level" class="form-control"
                                        value="{{ old('modal_mode') === 'status' ? old('jabatan_level') : '' }}" disabled>
                                </div>

                                <div class="form-group">
                                    <label>Direktorat</label>
                                    <input type="text" id="status-jabatan-direktorat" class="form-control"
                                        value="{{ old('modal_mode') === 'status' ? old('jabatan_direktorat') : '' }}"
                                        disabled>
                                </div>

                                <div class="form-group mb-0">
                                    <label for="status-only">Status</label>
                                    <select id="status-only" name="status_id"
                                        class="form-control @error('status_id') is-invalid @enderror" required>
                                        <option value="">Pilih Status</option>
                                        @foreach ($statusOptions as $status)
                                            <option value="{{ $status->id_status }}" @selected((string) old('status_id') === (string) $status->id_status)>
                                                {{ $status->nama_status }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('status_id')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">Simpan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            const table = $('#jabatanTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'jabatan-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                order: [[0, 'asc']],
                columnDefs: [
                    { orderable: false, targets: 7 }
                ],
                searching: true,
                paging: true,
                ordering: true,
                responsive: false,
                autoWidth: false,
                scrollX: false,
                info: true,
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                language: {
                    search: "Cari:",
                    searchPlaceholder: "Cari nama, alias, direktorat...",
                    lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 data",
                    infoFiltered: "(dari _MAX_ total data)",
                    zeroRecords: "Tidak ada data jabatan yang sesuai",
                    paginate: {
                        first: "Awal",
                        last: "Akhir",
                        next: "Berikutnya",
                        previous: "Sebelumnya"
                    }
                }
            });

            $(window).on('resize', function() {
                table.columns.adjust();
            });

            const updateRouteTemplate = @json(route('jabatan.update', ['jabatan' => '__ID__']));
            const updateStatusRouteTemplate = @json(route('jabatan.update-status', ['jabatan' => '__ID__']));

            function buildRoute(template, id) {
                return template.replace('__ID__', id);
            }

            function normalizeValue(value) {
                return value === undefined || value === null ? '' : String(value);
            }

            function populateEditModal(button) {
                const jabatanId = button.data('id');

                $('#modalEditJabatanForm').attr('action', buildRoute(updateRouteTemplate, jabatanId));
                $('#modalEditTargetId').val(jabatanId);
                $('#modalEditPage').val(button.data('page'));
                $('#modalEditPerPage').val(button.data('per-page'));
                $('#edit-nama_jabatan').val(button.data('nama'));
                $('#edit-alias_jabatan').val(normalizeValue(button.data('alias')));
                $('#edit-direktorat_id').val(normalizeValue(button.data('direktorat-id')));
                $('#edit-lvjabatan_id').val(normalizeValue(button.data('lvjabatan-id')));
                $('#edit-status_id').val(normalizeValue(button.data('status-id')));
            }

            function populateStatusModal(button) {
                const jabatanId = button.data('id');
                const nama = button.data('nama');
                const level = button.data('level-jabatan');
                const direktorat = button.data('direktorat');

                $('#modalStatusJabatanForm').attr('action', buildRoute(updateStatusRouteTemplate, jabatanId));
                $('#modalStatusTargetId').val(jabatanId);
                $('#modalStatusPage').val(button.data('page'));
                $('#modalStatusPerPage').val(button.data('per-page'));
                $('#status-jabatan-nama').val(nama);
                $('#status-jabatan-level').val(level);
                $('#status-jabatan-direktorat').val(direktorat);
                $('#status-jabatan-nama-hidden').val(nama);
                $('#status-jabatan-level-hidden').val(level);
                $('#status-jabatan-direktorat-hidden').val(direktorat);
                $('#status-only').val(normalizeValue(button.data('status-id')));
            }

            $(document).on('click', '[data-target="#modalEditJabatan"]', function() {
                populateEditModal($(this));
            });

            $(document).on('click', '[data-target="#modalStatusJabatan"]', function() {
                populateStatusModal($(this));
            });

            @if ($errors->any() && old('modal_mode') === 'edit' && filled(old('modal_target_id')))
                $('#modalEditJabatanForm').attr('action', buildRoute(updateRouteTemplate, $('#modalEditTargetId')
                    .val()));
                $('#modalEditJabatan').modal('show');
            @endif

            @if ($errors->any() && old('modal_mode') === 'status' && filled(old('modal_target_id')))
                $('#modalStatusJabatanForm').attr('action', buildRoute(updateStatusRouteTemplate, $(
                    '#modalStatusTargetId').val()));
                $('#modalStatusJabatan').modal('show');
            @endif
        });
    </script>
@endpush
