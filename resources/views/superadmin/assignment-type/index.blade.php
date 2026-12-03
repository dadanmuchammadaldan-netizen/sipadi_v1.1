@extends('layouts.app')

@section('title', 'Master Assignment Type')

@push('styles')
    <style>
        .assignment-type-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #assignmentTypeTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }
    </style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Master Assignment Type</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Assignment Type</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <h5><i class="icon fas fa-check"></i> Berhasil!</h5>
                    {{ session('success') }}
                </div>
            @endif

            <div class="card">
                <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Daftar Assignment Type</h3>
                    <div class="card-tools ml-auto d-flex align-items-center">
                        <div class="dropdown mr-2">
                            <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold" type="button" id="dropdownExportAssignmentType" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-file-export mr-1"></i> Export Data
                            </button>
                            <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportAssignmentType" style="min-width: 200px;">
                                <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('superadmin.assignment-type.export', ['format' => 'xlsx']) }}">
                                    <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                    <div>
                                        <div class="font-weight-bold text-dark">Excel (.xlsx)</div>
                                        <small class="text-muted">Rapi & berkolom</small>
                                    </div>
                                </a>
                                <div class="dropdown-divider my-1"></div>
                                <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('superadmin.assignment-type.export', ['format' => 'csv']) }}">
                                    <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                    <div>
                                        <div class="font-weight-bold text-dark">CSV (.csv)</div>
                                        <small class="text-muted">Format teks universal</small>
                                    </div>
                                </a>
                            </div>
                        </div>
                        <a href="{{ route('superadmin.assignment-type.create') }}" class="btn btn-primary btn-sm font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Tambah Assignment Type
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="assignmentTypeTable" class="table table-bordered table-striped table-sm">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th>Status</th>
                                <th style="width: 110px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($assignmentTypes as $assignmentType)
                                <tr>
                                    <td data-order="{{ $loop->iteration }}">{{ $loop->iteration }}</td>
                                    <td><code>{{ $assignmentType->code }}</code></td>
                                    <td>{{ $assignmentType->display_name }}</td>
                                    <td>
                                        <span class="badge {{ $assignmentType->is_active ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $assignmentType->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('superadmin.assignment-type.edit', $assignmentType->id_assignment_type) }}" class="btn btn-warning btn-sm" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Belum ada data assignment type.</td>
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
            $('#assignmentTypeTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'assignment-type-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                order: [[0, 'asc']],
                columnDefs: [
                    { orderable: false, targets: 4 }
                ],
                lengthMenu: [10, 25, 50, 100],
                paging: true,
                ordering: true,
                responsive: false,
                autoWidth: false,
                scrollX: false,
                info: true,
                pageLength: 10,
                searching: true,
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    emptyTable: 'Belum ada data assignment type',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });
        });
    </script>
@endpush
