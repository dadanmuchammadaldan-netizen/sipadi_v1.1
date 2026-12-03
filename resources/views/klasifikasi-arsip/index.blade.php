@extends('layouts.app')

@section('title', 'Daftar Klasifikasi Arsip')

@push('styles')
    <style>
        .klasifikasi-arsip-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            width: 100%;
        }

        .klasifikasi-arsip-toolbar .card-title {
            margin-bottom: 0;
        }

        .klasifikasi-arsip-action-cell {
            white-space: nowrap;
        }

        .klasifikasi-arsip-action-buttons {
            display: inline-flex;
            gap: 6px;
            align-items: center;
            justify-content: center;
        }

        .klasifikasi-arsip-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #klasifikasiArsipTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }
    </style>
@endpush

@section('content')
    @php
        $editFormData = (object) [
            'kode_arsip' => old('modal_mode') === 'edit' ? old('kode_arsip', '') : '',
            'nama_kodearsip' => old('modal_mode') === 'edit' ? old('nama_kodearsip', '') : '',
            'deskripsi' => old('modal_mode') === 'edit' ? old('deskripsi', '') : '',
            'status_id' => old('modal_mode') === 'edit' ? old('status_id') : 1,
        ];
    @endphp

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Daftar Klasifikasi Arsip</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Klasifikasi Arsip</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <div class="klasifikasi-arsip-toolbar">
                        <h3 class="card-title">Daftar Klasifikasi Arsip</h3>
                        <div class="card-tools d-flex align-items-center">
                            <div class="dropdown mr-2">
                                <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold" type="button" id="dropdownExportKlasifikasiArsip" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-file-export mr-1"></i> Export Data
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportKlasifikasiArsip" style="min-width: 200px;">
                                    <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('klasifikasi-arsip.export.excel', ['format' => 'xlsx']) }}">
                                        <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">Excel (.xlsx)</div>
                                            <small class="text-muted">Rapi & berkolom</small>
                                        </div>
                                    </a>
                                    <div class="dropdown-divider my-1"></div>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('klasifikasi-arsip.export.excel', ['format' => 'csv']) }}">
                                        <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">CSV (.csv)</div>
                                            <small class="text-muted">Format teks universal</small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <a href="{{ route('klasifikasi-arsip.create') }}" class="btn btn-primary btn-sm font-weight-bold">
                                <i class="fas fa-plus mr-1"></i> Tambah
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <table id="klasifikasiArsipTable" class="table table-bordered table-striped table-sm">
                        <thead>
                            <tr>
                                <th style="width: 90px;">ID Arsip</th>
                                <th style="width: 160px;">Kode Arsip</th>
                                <th>Nama Klasifikasi Arsip</th>
                                <th style="width: 140px;">Status</th>
                                <th style="width: 140px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($klasifikasiArsips as $klasifikasiArsip)
                                @php
                                    $statusName = $klasifikasiArsip->status?->nama_status ?? '-';
                                    $isActive = strcasecmp($statusName, 'Aktif') === 0;
                                @endphp
                                <tr>
                                    <td data-order="{{ $klasifikasiArsip->id_kodearsip }}">{{ $klasifikasiArsip->id_kodearsip }}</td>
                                    <td>{{ $klasifikasiArsip->kode_arsip }}</td>
                                    <td>
                                        <div class="font-weight-semibold">{{ $klasifikasiArsip->nama_kodearsip_display }}</div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $isActive ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $statusName }}
                                        </span>
                                    </td>
                                    <td class="text-center klasifikasi-arsip-action-cell">
                                        <div class="klasifikasi-arsip-action-buttons">
                                            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                                data-target="#modalEditKlasifikasiArsip"
                                                data-id="{{ $klasifikasiArsip->id_kodearsip }}"
                                                data-kode-arsip="{{ $klasifikasiArsip->kode_arsip }}"
                                                data-nama-kodearsip="{{ $klasifikasiArsip->nama_kodearsip }}"
                                                data-deskripsi="{{ $klasifikasiArsip->deskripsi }}"
                                                data-status-id="{{ $klasifikasiArsip->status_id }}"
                                                data-page="1"
                                                data-per-page="10">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm" data-toggle="modal"
                                                data-target="#modalStatusKlasifikasiArsip"
                                                data-id="{{ $klasifikasiArsip->id_kodearsip }}"
                                                data-label="{{ $klasifikasiArsip->kode_arsip }} - {{ $klasifikasiArsip->nama_kodearsip_display }}"
                                                data-status-id="{{ $klasifikasiArsip->status_id }}"
                                                data-page="1"
                                                data-per-page="10">
                                                <i class="fas fa-bell"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Belum ada data klasifikasi arsip.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal fade" id="modalEditKlasifikasiArsip" tabindex="-1" role="dialog"
                aria-labelledby="modalEditKlasifikasiArsipLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalEditKlasifikasiArsipLabel">Edit Klasifikasi Arsip</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="modalEditKlasifikasiArsipForm" action="" method="POST">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="modal_mode" value="edit">
                            <input type="hidden" id="modalEditTargetId" name="modal_target_id"
                                value="{{ old('modal_target_id') }}">
                            <input type="hidden" id="modalEditPage" name="page"
                                value="{{ old('page', 1) }}">
                            <input type="hidden" id="modalEditPerPage" name="per_page"
                                value="{{ old('per_page', 10) }}">
                            @include('klasifikasi-arsip._form', [
                                'klasifikasiArsip' => $editFormData,
                                'statusOptions' => $statusOptions,
                                'formIdPrefix' => 'edit-',
                                'showBackButton' => false,
                                'submitLabel' => 'Simpan Perubahan',
                            ])
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="modalStatusKlasifikasiArsip" tabindex="-1" role="dialog"
                aria-labelledby="modalStatusKlasifikasiArsipLabel" aria-hidden="true">
                <div class="modal-dialog modal-sm" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalStatusKlasifikasiArsipLabel">Ubah Status Klasifikasi Arsip</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="modalStatusKlasifikasiArsipForm" action="" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="modal_mode" value="status">
                            <input type="hidden" id="modalStatusTargetId" name="modal_target_id"
                                value="{{ old('modal_target_id') }}">
                            <input type="hidden" id="modalStatusPage" name="page"
                                value="{{ old('page', 1) }}">
                            <input type="hidden" id="modalStatusPerPage" name="per_page"
                                value="{{ old('per_page', 10) }}">
                            <input type="hidden" name="kode_arsip_label" id="status-kode-arsip-hidden"
                                value="{{ old('kode_arsip_label') }}">
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Kode Arsip</label>
                                    <input type="text" id="status-kode-arsip" class="form-control"
                                        value="{{ old('modal_mode') === 'status' ? old('kode_arsip_label') : '' }}"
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
            $('#klasifikasiArsipTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'klasifikasi-arsip-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                order: [[0, 'asc']],
                columnDefs: [
                    { orderable: false, targets: 4 }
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
                    emptyTable: 'Belum ada data klasifikasi arsip',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });

            const updateRouteTemplate = @json(route('klasifikasi-arsip.update', ['klasifikasiArsip' => '__ID__']));
            const updateStatusRouteTemplate = @json(route('klasifikasi-arsip.update-status', ['klasifikasiArsip' => '__ID__']));

            function buildRoute(template, id) {
                return template.replace('__ID__', id);
            }

            function normalizeValue(value) {
                return value === undefined || value === null ? '' : String(value);
            }

            $(document).on('click', '[data-target="#modalEditKlasifikasiArsip"]', function() {
                const button = $(this);
                const klasifikasiArsipId = button.data('id');

                $('#modalEditKlasifikasiArsipForm').attr('action', buildRoute(updateRouteTemplate,
                    klasifikasiArsipId));
                $('#modalEditTargetId').val(klasifikasiArsipId);
                $('#modalEditPage').val(button.data('page'));
                $('#modalEditPerPage').val(button.data('per-page'));
                $('#edit-kode_arsip').val(normalizeValue(button.data('kode-arsip')));
                $('#edit-nama_kodearsip').val(normalizeValue(button.data('nama-kodearsip')));
                $('#edit-deskripsi').val(normalizeValue(button.data('deskripsi')));
                $('#edit-status_id').val(normalizeValue(button.data('status-id')));
            });

            $(document).on('click', '[data-target="#modalStatusKlasifikasiArsip"]', function() {
                const button = $(this);
                const klasifikasiArsipId = button.data('id');
                const klasifikasiArsipLabel = button.data('label');

                $('#modalStatusKlasifikasiArsipForm').attr('action', buildRoute(
                    updateStatusRouteTemplate, klasifikasiArsipId));
                $('#modalStatusTargetId').val(klasifikasiArsipId);
                $('#modalStatusPage').val(button.data('page'));
                $('#modalStatusPerPage').val(button.data('per-page'));
                $('#status-kode-arsip').val(klasifikasiArsipLabel);
                $('#status-kode-arsip-hidden').val(klasifikasiArsipLabel);
                $('#status-only').val(normalizeValue(button.data('status-id')));
            });

            @if ($errors->any() && old('modal_mode') === 'edit' && filled(old('modal_target_id')))
                $('#modalEditKlasifikasiArsipForm').attr('action', buildRoute(updateRouteTemplate, $(
                        '#modalEditTargetId')
                    .val()));
                $('#modalEditKlasifikasiArsip').modal('show');
            @endif

            @if ($errors->any() && old('modal_mode') === 'status' && filled(old('modal_target_id')))
                $('#modalStatusKlasifikasiArsipForm').attr('action', buildRoute(updateStatusRouteTemplate, $(
                    '#modalStatusTargetId').val()));
                $('#modalStatusKlasifikasiArsip').modal('show');
            @endif
        });
    </script>
@endpush
