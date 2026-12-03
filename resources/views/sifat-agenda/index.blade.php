@extends('layouts.app')

@section('title', 'Daftar Sifat Agenda')

@push('styles')
    <style>
        .sifat-agenda-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            width: 100%;
        }

        .sifat-agenda-toolbar .card-title {
            margin-bottom: 0;
        }

        .sifat-agenda-action-cell {
            white-space: nowrap;
        }

        .sifat-agenda-action-buttons {
            display: inline-flex;
            gap: 6px;
            align-items: center;
            justify-content: center;
        }

        .sifat-agenda-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #sifatAgendaTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }
    </style>
@endpush

@section('content')
    @php
        $editFormData = (object) [
            'nama_sifatagenda' => old('modal_mode') === 'edit' ? old('nama_sifatagenda', '') : '',
            'status_id' => old('modal_mode') === 'edit' ? old('status_id') : 1,
        ];
    @endphp

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Daftar Sifat Agenda</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Sifat Agenda</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <div class="sifat-agenda-toolbar">
                        <h3 class="card-title">Daftar Sifat Agenda</h3>
                        <div class="card-tools d-flex align-items-center">
                            <div class="dropdown mr-2">
                                <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold" type="button" id="dropdownExportSifatAgenda" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-file-export mr-1"></i> Export Data
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportSifatAgenda" style="min-width: 200px;">
                                    <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('sifat-agenda.export', ['format' => 'xlsx']) }}">
                                        <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">Excel (.xlsx)</div>
                                            <small class="text-muted">Rapi & berkolom</small>
                                        </div>
                                    </a>
                                    <div class="dropdown-divider my-1"></div>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('sifat-agenda.export', ['format' => 'csv']) }}">
                                        <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">CSV (.csv)</div>
                                            <small class="text-muted">Format teks universal</small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <a href="{{ route('sifat-agenda.create') }}" class="btn btn-primary btn-sm font-weight-bold">
                                <i class="fas fa-plus mr-1"></i> Tambah
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <table id="sifatAgendaTable" class="table table-bordered table-striped table-sm">
                        <thead>
                            <tr>
                                <th style="width: 70px;">Nomor</th>
                                <th>Nama Sifat Agenda</th>
                                <th style="width: 140px;">Status</th>
                                <th style="width: 140px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sifatAgendas as $sifatAgenda)
                                @php
                                    $statusName = $sifatAgenda->status?->nama_status ?? '-';
                                    $isActive = strcasecmp($statusName, 'Aktif') === 0;
                                @endphp
                                <tr>
                                    <td data-order="{{ $loop->iteration }}">{{ $loop->iteration }}</td>
                                    <td>{{ $sifatAgenda->nama_sifatagenda }}</td>
                                    <td>
                                        <span class="badge {{ $isActive ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $statusName }}
                                        </span>
                                    </td>
                                    <td class="text-center sifat-agenda-action-cell">
                                        <div class="sifat-agenda-action-buttons">
                                            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                                data-target="#modalEditSifatAgenda"
                                                data-id="{{ $sifatAgenda->id_sifatagenda }}"
                                                data-nama-sifatagenda="{{ $sifatAgenda->nama_sifatagenda }}"
                                                data-status-id="{{ $sifatAgenda->status_id }}"
                                                data-page="1"
                                                data-per-page="10">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm" data-toggle="modal"
                                                data-target="#modalStatusSifatAgenda"
                                                data-id="{{ $sifatAgenda->id_sifatagenda }}"
                                                data-label="{{ $sifatAgenda->nama_sifatagenda }}"
                                                data-status-id="{{ $sifatAgenda->status_id }}"
                                                data-page="1"
                                                data-per-page="10">
                                                <i class="fas fa-bell"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Belum ada data sifat agenda.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal fade" id="modalEditSifatAgenda" tabindex="-1" role="dialog"
                aria-labelledby="modalEditSifatAgendaLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalEditSifatAgendaLabel">Edit Sifat Agenda</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="modalEditSifatAgendaForm" action="" method="POST">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="modal_mode" value="edit">
                            <input type="hidden" id="modalEditTargetId" name="modal_target_id"
                                value="{{ old('modal_target_id') }}">
                            <input type="hidden" id="modalEditPage" name="page"
                                value="{{ old('page', 1) }}">
                            <input type="hidden" id="modalEditPerPage" name="per_page"
                                value="{{ old('per_page', 10) }}">
                            @include('sifat-agenda._form', [
                                'sifatAgenda' => $editFormData,
                                'statusOptions' => $statusOptions,
                                'formIdPrefix' => 'edit-',
                                'showBackButton' => false,
                                'submitLabel' => 'Simpan Perubahan',
                            ])
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="modalStatusSifatAgenda" tabindex="-1" role="dialog"
                aria-labelledby="modalStatusSifatAgendaLabel" aria-hidden="true">
                <div class="modal-dialog modal-sm" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalStatusSifatAgendaLabel">Ubah Status Sifat Agenda</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="modalStatusSifatAgendaForm" action="" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="modal_mode" value="status">
                            <input type="hidden" id="modalStatusTargetId" name="modal_target_id"
                                value="{{ old('modal_target_id') }}">
                            <input type="hidden" id="modalStatusPage" name="page"
                                value="{{ old('page', 1) }}">
                            <input type="hidden" id="modalStatusPerPage" name="per_page"
                                value="{{ old('per_page', 10) }}">
                            <input type="hidden" name="nama_sifatagenda_label" id="status-nama-sifatagenda-hidden"
                                value="{{ old('nama_sifatagenda_label') }}">
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Sifat Agenda</label>
                                    <input type="text" id="status-nama-sifatagenda" class="form-control"
                                        value="{{ old('modal_mode') === 'status' ? old('nama_sifatagenda_label') : '' }}"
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
            $('#sifatAgendaTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'sifat-agenda-table-scroll'tr>>>" +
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
                    emptyTable: 'Belum ada data sifat agenda',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });

            const updateRouteTemplate = @json(route('sifat-agenda.update', ['sifatAgenda' => '__ID__']));
            const updateStatusRouteTemplate = @json(route('sifat-agenda.update-status', ['sifatAgenda' => '__ID__']));

            function buildRoute(template, id) {
                return template.replace('__ID__', id);
            }

            function normalizeValue(value) {
                return value === undefined || value === null ? '' : String(value);
            }

            $(document).on('click', '[data-target="#modalEditSifatAgenda"]', function() {
                const button = $(this);
                const sifatAgendaId = button.data('id');

                $('#modalEditSifatAgendaForm').attr('action', buildRoute(updateRouteTemplate,
                    sifatAgendaId));
                $('#modalEditTargetId').val(sifatAgendaId);
                $('#modalEditPage').val(button.data('page'));
                $('#modalEditPerPage').val(button.data('per-page'));
                $('#edit-nama_sifatagenda').val(normalizeValue(button.data('nama-sifatagenda')));
                $('#edit-status_id').val(normalizeValue(button.data('status-id')));
            });

            $(document).on('click', '[data-target="#modalStatusSifatAgenda"]', function() {
                const button = $(this);
                const sifatAgendaId = button.data('id');
                const sifatAgendaLabel = button.data('label');

                $('#modalStatusSifatAgendaForm').attr('action', buildRoute(updateStatusRouteTemplate,
                    sifatAgendaId));
                $('#modalStatusTargetId').val(sifatAgendaId);
                $('#modalStatusPage').val(button.data('page'));
                $('#modalStatusPerPage').val(button.data('per-page'));
                $('#status-nama-sifatagenda').val(sifatAgendaLabel);
                $('#status-nama-sifatagenda-hidden').val(sifatAgendaLabel);
                $('#status-only').val(normalizeValue(button.data('status-id')));
            });

            @if ($errors->any() && old('modal_mode') === 'edit' && filled(old('modal_target_id')))
                $('#modalEditSifatAgendaForm').attr('action', buildRoute(updateRouteTemplate, $(
                        '#modalEditTargetId')
                    .val()));
                $('#modalEditSifatAgenda').modal('show');
            @endif

            @if ($errors->any() && old('modal_mode') === 'status' && filled(old('modal_target_id')))
                $('#modalStatusSifatAgendaForm').attr('action', buildRoute(updateStatusRouteTemplate, $(
                    '#modalStatusTargetId').val()));
                $('#modalStatusSifatAgenda').modal('show');
            @endif
        });
    </script>
@endpush
