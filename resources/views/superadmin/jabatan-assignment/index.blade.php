@extends('layouts.app')

@section('title', 'Assignment Jabatan')

@push('styles')
    <style>
        .jabatan-assignment-actions {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 7px;
        }
        .assignment-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }
        #jabatanAssignmentTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }
    </style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0">Assignment Jabatan</h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right d-flex align-items-center">
                        <a href="{{ route('superadmin.manage') }}" class="btn btn-outline-secondary btn-sm mr-2">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Kelola Master Data
                        </a>
                        <ol class="breadcrumb mb-0 bg-transparent p-0">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('superadmin.manage') }}">Kelola Master Data</a></li>
                            <li class="breadcrumb-item active">Assignment Jabatan</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @if(!empty($statusFilter))
                <div class="alert alert-info d-flex justify-content-between align-items-center py-2 px-3 mb-3">
                    <div>
                        <i class="fas fa-filter mr-1"></i>
                        Menampilkan <strong>{{ count($assignments) }}</strong> assignment dengan filter status: <strong>{{ ucfirst(str_replace('_', ' ', $statusFilter)) }}</strong>
                    </div>
                    <a href="{{ route('superadmin.jabatan-assignment.index') }}" class="btn btn-sm btn-light font-weight-bold">
                        <i class="fas fa-times mr-1"></i> Reset Filter
                    </a>
                </div>
            @endif

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Filter Assignment Jabatan</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-md-0">
                                <label for="filter_jabatan">Jabatan</label>
                                <select id="filter_jabatan" class="form-control select2-filter">
                                    <option value="">Cari dan pilih...</option>
                                    @foreach ($jabatans as $jabatan)
                                        <option value="{{ $jabatan->nama_jabatan }}">{{ $jabatan->nama_jabatan }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-md-0">
                                <label for="filter_status">Status</label>
                                <select id="filter_status" class="form-control">
                                    <option value="">Semua Status</option>
                                    <option value="Aktif">Aktif</option>
                                    <option value="Tidak Aktif">Tidak Aktif</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-md-0">
                                <label for="filter_jenis">Jenis Assignment</label>
                                <select id="filter_jenis" class="form-control">
                                    <option value="">Semua Jenis</option>
                                    @foreach ($assignmentTypes as $assignmentType)
                                        <option value="{{ $assignmentType->display_name }}">{{ $assignmentType->display_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="button" id="btnFilter" class="btn btn-primary btn-sm">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <button type="button" id="btnReset" class="btn btn-secondary btn-sm">Reset</button>
                </div>
            </div>

            <div class="card">
                <div class="card-header card-header-bumn d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                    <h3 class="card-title mb-0">Daftar Assignment Jabatan</h3>
                    <div class="card-tools ml-auto d-flex align-items-center">
                        <div class="dropdown mr-2">
                            <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold" type="button" id="dropdownExportAssignment" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-file-export mr-1"></i> Export Data
                            </button>
                            <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportAssignment" style="min-width: 200px;">
                                <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('superadmin.jabatan-assignment.export', ['format' => 'xlsx', 'status' => request('status')]) }}">
                                    <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                    <div>
                                        <div class="font-weight-bold text-dark">Excel (.xlsx)</div>
                                        <small class="text-muted">Rapi & berkolom</small>
                                    </div>
                                </a>
                                <div class="dropdown-divider my-1"></div>
                                <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('superadmin.jabatan-assignment.export', ['format' => 'csv', 'status' => request('status')]) }}">
                                    <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                    <div>
                                        <div class="font-weight-bold text-dark">CSV (.csv)</div>
                                        <small class="text-muted">Format teks universal</small>
                                    </div>
                                </a>
                            </div>
                        </div>
                        <a href="{{ URL::signedRoute('superadmin.jabatan-assignment.create', ['return_context' => 'index_assignment']) }}" class="btn btn-primary btn-sm font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Tambah Assignment
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="jabatanAssignmentTable" class="table table-bordered table-striped table-sm">
                        <thead>
                                <tr>
                                    <th style="width: 60px;" class="text-center">ID</th>
                                    <th>Jabatan / Posisi</th>
                                    <th>Nama Pemegang</th>
                                    <th style="width: 140px;" class="text-center">Jenis</th>
                                    <th style="width: 100px;" class="text-center">Status</th>
                                    <th style="width: 180px;">Masa Berlaku</th>
                                    <th style="width: 80px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($assignments as $assignment)
                                    <tr>
                                        <td class="text-center font-weight-bold text-secondary" data-order="{{ $assignment->id }}">
                                            {{ $assignment->id }}
                                        </td>
                                        <td>
                                            <div class="font-weight-bold">{{ $assignment->jabatan?->nama_jabatan ?? '-' }}</div>
                                            @if ($assignment->jabatan?->kode_jabatan)
                                                <small class="text-muted"><i class="fas fa-tag mr-1"></i>{{ $assignment->jabatan->kode_jabatan }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="font-weight-bold">{{ $assignment->karyawan?->nama_karyawan ?? '-' }}</div>
                                            <small class="text-muted">NIK: {{ $assignment->karyawan?->nik ?: '-' }}</small>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-info">{{ $assignment->assignmentType?->display_name ?? '-' }}</span>
                                            @if ($assignment->is_primary)
                                                <div class="mt-1"><span class="badge badge-light border text-muted" style="font-size: 0.7rem;"><i class="fas fa-star text-warning mr-1"></i>Utama</span></div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $assignment->status === 'aktif' ? 'badge-success' : 'badge-secondary' }}">
                                                {{ $assignment->status === 'aktif' ? 'Aktif' : 'Tidak Aktif' }}
                                            </span>
                                        </td>
                                        <td data-order="{{ $assignment->mulai_at?->format('Y-m-d H:i:s') }}">
                                            <div>{{ $assignment->mulai_at?->format('d-m-Y') ?? '-' }}</div>
                                            <small class="text-muted">
                                                s/d {{ $assignment->selesai_at ? $assignment->selesai_at->format('d-m-Y') : 'Sekarang' }}
                                            </small>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="{{ route('superadmin.jabatan-assignment.show', $assignment->id) }}" class="btn btn-info" title="Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('superadmin.jabatan-assignment.edit', $assignment->id) }}" class="btn btn-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">Belum ada data assignment jabatan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('.select2-filter').select2({
                width: '100%',
                placeholder: 'Cari dan pilih...',
                allowClear: true
            });

            const table = $('#jabatanAssignmentTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'assignment-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                order: [[0, 'asc']],
                lengthMenu: [15, 25, 50, 100],
                paging: true,
                ordering: true,
                responsive: false,
                autoWidth: false,
                scrollX: false,
                info: true,
                pageLength: 15,
                searching: true,
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    emptyTable: 'Belum ada data assignment jabatan',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });

            $('#btnFilter').on('click', function() {
                table.column(1).search($('#filter_jabatan').val());
                table.column(3).search($('#filter_jenis').val());
                table.column(4).search($('#filter_status').val());
                table.draw();
            });

            $('#btnReset').on('click', function() {
                $('#filter_jabatan').val('').trigger('change');
                $('#filter_status').val('');
                $('#filter_jenis').val('');
                table.columns().search('');
                table.draw();
            });
        });
    </script>
@endpush
