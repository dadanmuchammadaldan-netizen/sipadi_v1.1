@extends('layouts.app')

@section('title', 'Daftar Perintah Disposisi')

@push('styles')
    <style>
        .perintah-disposisi-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            width: 100%;
        }

        .perintah-disposisi-toolbar .card-title {
            margin-bottom: 0;
        }

        .perintah-disposisi-action-cell {
            white-space: nowrap;
        }

        .perintah-disposisi-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #perintahDisposisiTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }
    </style>
@endpush

@section('content')
    @php
        $editFormData = (object) [
            'nama_perintah' => old('modal_mode') === 'edit' ? old('nama_perintah', '') : '',
            'status_id' => old('modal_mode') === 'edit' ? old('status_id') : 1,
        ];
    @endphp

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Daftar Perintah Disposisi</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Perintah Disposisi</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <div class="perintah-disposisi-toolbar">
                        <h3 class="card-title">Daftar Perintah Disposisi</h3>
                        <div class="card-tools d-flex align-items-center">
                            <div class="dropdown mr-2">
                                <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold" type="button" id="dropdownExportPerintahDisposisi" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-file-export mr-1"></i> Export Data
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportPerintahDisposisi" style="min-width: 200px;">
                                    <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('perintah-disposisi.export.excel', ['format' => 'xlsx']) }}">
                                        <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">Excel (.xlsx)</div>
                                            <small class="text-muted">Rapi & berkolom</small>
                                        </div>
                                    </a>
                                    <div class="dropdown-divider my-1"></div>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('perintah-disposisi.export.excel', ['format' => 'csv']) }}">
                                        <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">CSV (.csv)</div>
                                            <small class="text-muted">Format teks universal</small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <a href="{{ route('perintah-disposisi.create') }}" class="btn btn-primary btn-sm font-weight-bold">
                                <i class="fas fa-plus mr-1"></i> Tambah
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <table id="perintahDisposisiTable" class="table table-bordered table-striped table-sm">
                        <thead>
                            <tr>
                                <th style="width: 90px;">ID Perintah</th>
                                <th>Nama Perintah</th>
                                <th style="width: 140px;">Status</th>
                                <th style="width: 140px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($perintahDisposisis as $perintahDisposisi)
                                @php
                                    $statusName = $perintahDisposisi->status?->nama_status ?? '-';
                                    $isActive = strcasecmp($statusName, 'Aktif') === 0;
                                @endphp
                                <tr>
                                    <td data-order="{{ $perintahDisposisi->id_disposisi }}">{{ $perintahDisposisi->id_disposisi }}</td>
                                    <td>{{ $perintahDisposisi->nama_perintah }}</td>
                                    <td>
                                        <span class="badge {{ $isActive ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $statusName }}
                                        </span>
                                    </td>
                                    <td class="text-center perintah-disposisi-action-cell">
                                        <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                                data-target="#modalEditPerintahDisposisi"
                                                data-id="{{ $perintahDisposisi->id_disposisi }}"
                                                data-nama-perintah="{{ $perintahDisposisi->nama_perintah }}"
                                                data-status-id="{{ $perintahDisposisi->status_id }}"
                                                data-page="1"
                                                data-per-page="10">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm" data-toggle="modal"
                                                data-target="#modalStatusPerintahDisposisi"
                                                data-id="{{ $perintahDisposisi->id_disposisi }}"
                                                data-nama-perintah="{{ $perintahDisposisi->nama_perintah }}"
                                                data-status-id="{{ $perintahDisposisi->status_id }}"
                                                data-page="1"
                                                data-per-page="10">
                                                <i class="fas fa-bell"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Belum ada data perintah disposisi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal fade" id="modalEditPerintahDisposisi" tabindex="-1" role="dialog"
                aria-labelledby="modalEditPerintahDisposisiLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalEditPerintahDisposisiLabel">Edit Perintah Disposisi</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="modalEditPerintahDisposisiForm" action="" method="POST">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="modal_mode" value="edit">
                            <input type="hidden" id="modalEditTargetId" name="modal_target_id"
                                value="{{ old('modal_target_id') }}">
                            <input type="hidden" id="modalEditPage" name="page"
                                value="{{ old('page', 1) }}">
                            <input type="hidden" id="modalEditPerPage" name="per_page"
                                value="{{ old('per_page', 10) }}">
                            @include('perintah-disposisi._form', [
                                'perintahDisposisi' => $editFormData,
                                'statusOptions' => $statusOptions,
                                'formIdPrefix' => 'edit-',
                                'showBackButton' => false,
                                'submitLabel' => 'Simpan Perubahan',
                            ])
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="modalStatusPerintahDisposisi" tabindex="-1" role="dialog"
                aria-labelledby="modalStatusPerintahDisposisiLabel" aria-hidden="true">
                <div class="modal-dialog modal-sm" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalStatusPerintahDisposisiLabel">Ubah Status Perintah Disposisi</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="modalStatusPerintahDisposisiForm" action="" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="modal_mode" value="status">
                            <input type="hidden" id="modalStatusTargetId" name="modal_target_id"
                                value="{{ old('modal_target_id') }}">
                            <input type="hidden" id="modalStatusPage" name="page"
                                value="{{ old('page', 1) }}">
                            <input type="hidden" id="modalStatusPerPage" name="per_page"
                                value="{{ old('per_page', 10) }}">
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Nama Perintah</label>
                                    <input type="text" id="status-nama-perintah" class="form-control"
                                        value="{{ old('modal_mode') === 'status' ? old('nama_perintah') : '' }}"
                                        disabled>
                                    <input type="hidden" name="nama_perintah" id="status-nama-perintah-hidden"
                                        value="{{ old('modal_mode') === 'status' ? old('nama_perintah') : '' }}">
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
            $('#perintahDisposisiTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'perintah-disposisi-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                order: [[0, 'asc']],
                columnDefs: [
                    { orderable: false, targets: 3 }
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
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    emptyTable: 'Belum ada data perintah disposisi',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });

            const updateRouteTemplate = @json(route('perintah-disposisi.update', ['perintahDisposisi' => '__ID__']));
            const updateStatusRouteTemplate = @json(route('perintah-disposisi.update-status', ['perintahDisposisi' => '__ID__']));

            function buildRoute(template, id) {
                return template.replace('__ID__', id);
            }

            $(document).on('click', '[data-target="#modalEditPerintahDisposisi"]', function() {
                const button = $(this);
                const perintahDisposisiId = button.data('id');

                $('#modalEditPerintahDisposisiForm').attr('action', buildRoute(updateRouteTemplate,
                    perintahDisposisiId));
                $('#modalEditTargetId').val(perintahDisposisiId);
                $('#modalEditPage').val(button.data('page'));
                $('#modalEditPerPage').val(button.data('per-page'));
                $('#edit-nama_perintah').val(button.data('nama-perintah'));
                $('#edit-status_id').val(String(button.data('status-id')));
            });

            $(document).on('click', '[data-target="#modalStatusPerintahDisposisi"]', function() {
                const button = $(this);
                const perintahDisposisiId = button.data('id');
                const namaPerintah = button.data('nama-perintah');

                $('#modalStatusPerintahDisposisiForm').attr('action', buildRoute(updateStatusRouteTemplate,
                    perintahDisposisiId));
                $('#modalStatusTargetId').val(perintahDisposisiId);
                $('#modalStatusPage').val(button.data('page'));
                $('#modalStatusPerPage').val(button.data('per-page'));
                $('#status-nama-perintah').val(namaPerintah);
                $('#status-nama-perintah-hidden').val(namaPerintah);
                $('#status-only').val(String(button.data('status-id')));
            });

            @if ($errors->any() && old('modal_mode') === 'edit' && filled(old('modal_target_id')))
                $('#modalEditPerintahDisposisiForm').attr('action', buildRoute(updateRouteTemplate, $(
                    '#modalEditTargetId').val()));
                $('#modalEditPerintahDisposisi').modal('show');
            @endif

            @if ($errors->any() && old('modal_mode') === 'status' && filled(old('modal_target_id')))
                $('#modalStatusPerintahDisposisiForm').attr('action', buildRoute(updateStatusRouteTemplate, $(
                    '#modalStatusTargetId').val()));
                $('#modalStatusPerintahDisposisi').modal('show');
            @endif
        });
    </script>
@endpush
