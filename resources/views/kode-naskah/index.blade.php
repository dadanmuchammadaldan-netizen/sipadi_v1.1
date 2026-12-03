@extends('layouts.app')

@section('title', 'Daftar Kode Naskah')

@push('styles')
    <style>
        .kode-naskah-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            width: 100%;
        }

        .kode-naskah-toolbar .card-title {
            margin-bottom: 0;
        }

        .kode-naskah-action-cell {
            white-space: nowrap;
        }

        .kode-naskah-action-buttons {
            display: inline-flex;
            gap: 6px;
            align-items: center;
            justify-content: center;
        }

        .kode-naskah-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #kodeNaskahTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }
    </style>
@endpush

@section('content')
    @php
        $editFormData = (object) [
            'kode_naskah' => old('modal_mode') === 'edit' ? old('kode_naskah', '') : '',
            'nama_kodenaskah' => old('modal_mode') === 'edit' ? old('nama_kodenaskah', '') : '',
            'deskripsi' => old('modal_mode') === 'edit' ? old('deskripsi', '') : '',
            'status_id' => old('modal_mode') === 'edit' ? old('status_id') : 1,
        ];
    @endphp

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Daftar Kode Naskah</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Kode Naskah</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <div class="kode-naskah-toolbar">
                        <h3 class="card-title">Daftar Kode Naskah</h3>
                        <div class="card-tools d-flex align-items-center">
                            <div class="dropdown mr-2">
                                <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold" type="button" id="dropdownExportKodeNaskah" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-file-export mr-1"></i> Export Data
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportKodeNaskah" style="min-width: 200px;">
                                    <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('kode-naskah.export.excel', ['format' => 'xlsx']) }}">
                                        <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">Excel (.xlsx)</div>
                                            <small class="text-muted">Rapi & berkolom</small>
                                        </div>
                                    </a>
                                    <div class="dropdown-divider my-1"></div>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('kode-naskah.export.excel', ['format' => 'csv']) }}">
                                        <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">CSV (.csv)</div>
                                            <small class="text-muted">Format teks universal</small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <a href="{{ route('kode-naskah.create') }}" class="btn btn-primary btn-sm font-weight-bold">
                                <i class="fas fa-plus mr-1"></i> Tambah
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <table id="kodeNaskahTable" class="table table-bordered table-striped table-sm">
                        <thead>
                            <tr>
                                <th style="width: 90px;">ID Naskah</th>
                                <th style="width: 140px;">Kode Naskah</th>
                                <th>Nama Kode Naskah</th>
                                <th style="width: 140px;">Status</th>
                                <th style="width: 140px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($kodeNaskahs as $kodeNaskah)
                                @php
                                    $statusName = $kodeNaskah->status?->nama_status ?? '-';
                                    $isActive = strcasecmp($statusName, 'Aktif') === 0;
                                @endphp
                                <tr>
                                    <td data-order="{{ $kodeNaskah->id_kodenaskah }}">{{ $kodeNaskah->id_kodenaskah }}</td>
                                    <td>{{ $kodeNaskah->kode_naskah }}</td>
                                    <td>
                                        <div class="font-weight-semibold">{{ $kodeNaskah->nama_kodenaskah }}</div>
                                        @if (filled($kodeNaskah->deskripsi))
                                            <small class="text-muted">{{ $kodeNaskah->deskripsi }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $isActive ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $statusName }}
                                        </span>
                                    </td>
                                    <td class="text-center kode-naskah-action-cell">
                                        <div class="kode-naskah-action-buttons">
                                            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                                data-target="#modalEditKodeNaskah"
                                                data-id="{{ $kodeNaskah->id_kodenaskah }}"
                                                data-kode-naskah="{{ $kodeNaskah->kode_naskah }}"
                                                data-nama-kodenaskah="{{ $kodeNaskah->nama_kodenaskah }}"
                                                data-deskripsi="{{ $kodeNaskah->deskripsi }}"
                                                data-status-id="{{ $kodeNaskah->status_id }}"
                                                data-page="1"
                                                data-per-page="10">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm" data-toggle="modal"
                                                data-target="#modalStatusKodeNaskah"
                                                data-id="{{ $kodeNaskah->id_kodenaskah }}"
                                                data-label="{{ $kodeNaskah->kode_naskah }} - {{ $kodeNaskah->nama_kodenaskah }}"
                                                data-status-id="{{ $kodeNaskah->status_id }}"
                                                data-page="1"
                                                data-per-page="10">
                                                <i class="fas fa-bell"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Belum ada data kode naskah.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal fade" id="modalEditKodeNaskah" tabindex="-1" role="dialog"
                aria-labelledby="modalEditKodeNaskahLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalEditKodeNaskahLabel">Edit Kode Naskah</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="modalEditKodeNaskahForm" action="" method="POST">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="modal_mode" value="edit">
                            <input type="hidden" id="modalEditTargetId" name="modal_target_id"
                                value="{{ old('modal_target_id') }}">
                            <input type="hidden" id="modalEditPage" name="page"
                                value="{{ old('page', 1) }}">
                            <input type="hidden" id="modalEditPerPage" name="per_page"
                                value="{{ old('per_page', 10) }}">
                            @include('kode-naskah._form', [
                                'kodeNaskah' => $editFormData,
                                'statusOptions' => $statusOptions,
                                'formIdPrefix' => 'edit-',
                                'showBackButton' => false,
                                'submitLabel' => 'Simpan Perubahan',
                            ])
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="modalStatusKodeNaskah" tabindex="-1" role="dialog"
                aria-labelledby="modalStatusKodeNaskahLabel" aria-hidden="true">
                <div class="modal-dialog modal-sm" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalStatusKodeNaskahLabel">Ubah Status Kode Naskah</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="modalStatusKodeNaskahForm" action="" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="modal_mode" value="status">
                            <input type="hidden" id="modalStatusTargetId" name="modal_target_id"
                                value="{{ old('modal_target_id') }}">
                            <input type="hidden" id="modalStatusPage" name="page"
                                value="{{ old('page', 1) }}">
                            <input type="hidden" id="modalStatusPerPage" name="per_page"
                                value="{{ old('per_page', 10) }}">
                            <input type="hidden" name="kode_naskah_label" id="status-kode-naskah-hidden"
                                value="{{ old('kode_naskah_label') }}">
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Kode Naskah</label>
                                    <input type="text" id="status-kode-naskah" class="form-control"
                                        value="{{ old('modal_mode') === 'status' ? old('kode_naskah_label') : '' }}"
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
            $('#kodeNaskahTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'kode-naskah-table-scroll'tr>>>" +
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
                    emptyTable: 'Belum ada data kode naskah',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });

            const updateRouteTemplate = @json(route('kode-naskah.update', ['kodeNaskah' => '__ID__']));
            const updateStatusRouteTemplate = @json(route('kode-naskah.update-status', ['kodeNaskah' => '__ID__']));

            function buildRoute(template, id) {
                return template.replace('__ID__', id);
            }

            function normalizeValue(value) {
                return value === undefined || value === null ? '' : String(value);
            }

            $(document).on('click', '[data-target="#modalEditKodeNaskah"]', function() {
                const button = $(this);
                const kodeNaskahId = button.data('id');

                $('#modalEditKodeNaskahForm').attr('action', buildRoute(updateRouteTemplate, kodeNaskahId));
                $('#modalEditTargetId').val(kodeNaskahId);
                $('#modalEditPage').val(button.data('page'));
                $('#modalEditPerPage').val(button.data('per-page'));
                $('#edit-kode_naskah').val(normalizeValue(button.data('kode-naskah')));
                $('#edit-nama_kodenaskah').val(normalizeValue(button.data('nama-kodenaskah')));
                $('#edit-deskripsi').val(normalizeValue(button.data('deskripsi')));
                $('#edit-status_id').val(normalizeValue(button.data('status-id')));
            });

            $(document).on('click', '[data-target="#modalStatusKodeNaskah"]', function() {
                const button = $(this);
                const kodeNaskahId = button.data('id');
                const kodeNaskahLabel = button.data('label');

                $('#modalStatusKodeNaskahForm').attr('action', buildRoute(updateStatusRouteTemplate,
                    kodeNaskahId));
                $('#modalStatusTargetId').val(kodeNaskahId);
                $('#modalStatusPage').val(button.data('page'));
                $('#modalStatusPerPage').val(button.data('per-page'));
                $('#status-kode-naskah').val(kodeNaskahLabel);
                $('#status-kode-naskah-hidden').val(kodeNaskahLabel);
                $('#status-only').val(normalizeValue(button.data('status-id')));
            });

            @if ($errors->any() && old('modal_mode') === 'edit' && filled(old('modal_target_id')))
                $('#modalEditKodeNaskahForm').attr('action', buildRoute(updateRouteTemplate, $('#modalEditTargetId')
                    .val()));
                $('#modalEditKodeNaskah').modal('show');
            @endif

            @if ($errors->any() && old('modal_mode') === 'status' && filled(old('modal_target_id')))
                $('#modalStatusKodeNaskahForm').attr('action', buildRoute(updateStatusRouteTemplate, $(
                    '#modalStatusTargetId').val()));
                $('#modalStatusKodeNaskah').modal('show');
            @endif
        });
    </script>
@endpush
