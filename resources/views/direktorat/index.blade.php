@extends('layouts.app')

@section('title', 'Daftar Direktorat')

@push('styles')
    <style>
        .direktorat-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            width: 100%;
        }

        .direktorat-toolbar .card-title {
            margin-bottom: 0;
        }

        .direktorat-action-cell {
            white-space: nowrap;
        }

        .direktorat-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #direktoratTable {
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
                    <h1>Daftar Direktorat</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Direktorat</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <div class="direktorat-toolbar">
                        <h3 class="card-title">Daftar Direktorat</h3>
                        <div class="card-tools d-flex align-items-center">
                            <div class="dropdown mr-2">
                                <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold" type="button" id="dropdownExportDirektorat" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-file-export mr-1"></i> Export Data
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportDirektorat" style="min-width: 200px;">
                                    <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('direktorat.export', ['format' => 'xlsx']) }}">
                                        <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">Excel (.xlsx)</div>
                                            <small class="text-muted">Rapi & berkolom</small>
                                        </div>
                                    </a>
                                    <div class="dropdown-divider my-1"></div>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('direktorat.export', ['format' => 'csv']) }}">
                                        <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">CSV (.csv)</div>
                                            <small class="text-muted">Format teks universal</small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <a href="{{ route('direktorat.create') }}" class="btn btn-primary btn-sm font-weight-bold">
                                <i class="fas fa-plus mr-1"></i> Tambah
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <table id="direktoratTable" class="table table-bordered table-striped table-sm">
                        <thead>
                            <tr>
                                <th style="width: 70px;">Nomor</th>
                                <th>Nama Direktorat</th>
                                <th style="width: 140px;">Status</th>
                                <th style="width: 120px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($direktorats as $direktorat)
                                @php
                                    $statusName = $direktorat->status?->nama_status ?? 'Tidak diketahui';
                                    $isActive = strcasecmp($statusName, 'Aktif') === 0;
                                @endphp
                                <tr>
                                    <td data-order="{{ $loop->iteration }}">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="font-weight-semibold">{{ $direktorat->nama_direktorat }}</div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $isActive ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $statusName }}
                                        </span>
                                    </td>
                                    <td class="text-center direktorat-action-cell">
                                        <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                            data-target="#modalEditDirektorat{{ $direktorat->id_direktorat }}">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Belum ada data direktorat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @foreach ($direktorats as $direktorat)
                <div class="modal fade" id="modalEditDirektorat{{ $direktorat->id_direktorat }}" tabindex="-1"
                    role="dialog" aria-labelledby="modalEditDirektoratLabel{{ $direktorat->id_direktorat }}"
                    aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="modalEditDirektoratLabel{{ $direktorat->id_direktorat }}">
                                    Edit Direktorat
                                </h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <form action="{{ route('direktorat.update', $direktorat) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="modal_mode" value="edit">
                                <input type="hidden" name="modal_target_id" value="{{ $direktorat->id_direktorat }}">
                                @include('direktorat._form', [
                                    'direktorat' => $direktorat,
                                    'statusOptions' => $statusOptions,
                                    'formIdPrefix' => 'edit-' . $direktorat->id_direktorat . '-',
                                    'showBackButton' => false,
                                    'submitLabel' => 'Simpan Perubahan',
                                ])
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('#direktoratTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'direktorat-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                order: [[0, 'asc']],
                columnDefs: [
                    { orderable: false, targets: 3 }
                ],
                paging: true,
                ordering: true,
                responsive: false,
                autoWidth: false,
                scrollX: false,
                info: true,
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                searching: true,
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    emptyTable: 'Belum ada data direktorat',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });

            @if ($errors->any() && old('modal_mode') === 'edit' && filled(old('modal_target_id')))
                $('#modalEditDirektorat{{ old('modal_target_id') }}').modal('show');
            @endif
        });
    </script>
@endpush
