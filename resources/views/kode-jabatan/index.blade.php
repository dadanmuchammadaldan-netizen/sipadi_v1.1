@extends('layouts.app')

@section('title', 'Daftar Kode Jabatan')

@push('styles')
    <style>
        .kode-jabatan-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            width: 100%;
        }

        .kode-jabatan-toolbar .card-title {
            margin-bottom: 0;
        }

        .kode-jabatan-action-cell {
            white-space: nowrap;
        }

        .kode-jabatan-action-buttons {
            display: inline-flex;
            gap: 6px;
            align-items: center;
            justify-content: center;
        }

        .kode-jabatan-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #kodeJabatanTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }
    </style>
@endpush

@section('content')
    @php
        $editFormData = (object) [
            'kode_jabatan' => old('modal_mode') === 'edit' ? old('kode_jabatan', '') : '',
            'pemilik_kode' => old('modal_mode') === 'edit' ? old('pemilik_kode') : null,
            'status_id' => old('modal_mode') === 'edit' ? old('status_id') : 1,
        ];
    @endphp

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Daftar Kode Jabatan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Kode Jabatan</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <div class="kode-jabatan-toolbar">
                        <h3 class="card-title">Daftar Kode Jabatan</h3>
                        <div class="card-tools d-flex align-items-center">
                            <div class="dropdown mr-2">
                                <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold" type="button" id="dropdownExportKodeJabatan" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-file-export mr-1"></i> Export Data
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportKodeJabatan" style="min-width: 200px;">
                                    <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('kode-jabatan.export.excel', ['format' => 'xlsx']) }}">
                                        <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">Excel (.xlsx)</div>
                                            <small class="text-muted">Rapi & berkolom</small>
                                        </div>
                                    </a>
                                    <div class="dropdown-divider my-1"></div>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('kode-jabatan.export.excel', ['format' => 'csv']) }}">
                                        <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">CSV (.csv)</div>
                                            <small class="text-muted">Format teks universal</small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <a href="{{ route('kode-jabatan.create') }}" class="btn btn-primary btn-sm font-weight-bold">
                                <i class="fas fa-plus mr-1"></i> Tambah
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <table id="kodeJabatanTable" class="table table-bordered table-striped table-sm">
                        <thead>
                            <tr>
                                <th style="width: 90px;">ID</th>
                                <th>Kode Jabatan</th>
                                <th>Jabatan</th>
                                <th style="width: 140px;">Status</th>
                                <th style="width: 140px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($kodeJabatans as $kodeJabatan)
                                @php
                                    $statusName = $kodeJabatan->status?->nama_status ?? '-';
                                    $isActive = strcasecmp($statusName, 'Aktif') === 0;
                                @endphp
                                <tr>
                                    <td data-order="{{ $kodeJabatan->id_kodejabatan }}">{{ $kodeJabatan->id_kodejabatan }}</td>
                                    <td>{{ $kodeJabatan->kode_jabatan ?? '-' }}</td>
                                    <td>
                                        <div class="font-weight-semibold">
                                            {{ $kodeJabatan->jabatan?->nama_jabatan ?? '-' }}</div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $isActive ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $statusName }}
                                        </span>
                                    </td>
                                    <td class="text-center kode-jabatan-action-cell">
                                        <div class="kode-jabatan-action-buttons">
                                            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                                data-target="#modalEditKodeJabatan"
                                                data-id="{{ $kodeJabatan->id_kodejabatan }}"
                                                data-kode-jabatan="{{ $kodeJabatan->kode_jabatan }}"
                                                data-pemilik-kode="{{ $kodeJabatan->pemilik_kode }}"
                                                data-status-id="{{ $kodeJabatan->status_id }}"
                                                data-page="1"
                                                data-per-page="10">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <form action="{{ route('kode-jabatan.destroy', $kodeJabatan) }}"
                                                method="POST" class="d-inline"
                                                onsubmit="return confirm('Hapus kode jabatan ini? Data akan masuk ke soft delete.');">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="page" value="1">
                                                <input type="hidden" name="per_page" value="10">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Belum ada data kode jabatan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal fade" id="modalEditKodeJabatan" tabindex="-1" role="dialog"
                aria-labelledby="modalEditKodeJabatanLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalEditKodeJabatanLabel">Edit Kode Jabatan</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="modalEditKodeJabatanForm" action="" method="POST">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="modal_mode" value="edit">
                            <input type="hidden" id="modalEditTargetId" name="modal_target_id"
                                value="{{ old('modal_target_id') }}">
                            <input type="hidden" id="modalEditPage" name="page"
                                value="{{ old('page', 1) }}">
                            <input type="hidden" id="modalEditPerPage" name="per_page"
                                value="{{ old('per_page', 10) }}">
                            @include('kode-jabatan._form', [
                                'kodeJabatan' => $editFormData,
                                'jabatanOptions' => $jabatanOptions,
                                'statusOptions' => $statusOptions,
                                'formIdPrefix' => 'edit-',
                                'showBackButton' => false,
                                'submitLabel' => 'Simpan Perubahan',
                            ])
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
            $('#kodeJabatanTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'kode-jabatan-table-scroll'tr>>>" +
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
                    emptyTable: 'Belum ada data kode jabatan',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });

            const updateRouteTemplate = @json(route('kode-jabatan.update', ['kodeJabatan' => '__ID__']));
            function buildRoute(template, id) {
                return template.replace('__ID__', id);
            }

            function normalizeValue(value) {
                return value === undefined || value === null ? '' : String(value);
            }

            $(document).on('click', '[data-target="#modalEditKodeJabatan"]', function() {
                const button = $(this);
                const kodeJabatanId = button.data('id');

                $('#modalEditKodeJabatanForm').attr('action', buildRoute(updateRouteTemplate,
                    kodeJabatanId));
                $('#modalEditTargetId').val(kodeJabatanId);
                $('#modalEditPage').val(button.data('page'));
                $('#modalEditPerPage').val(button.data('per-page'));
                $('#edit-kode_jabatan').val(button.data('kode-jabatan'));
                $('#edit-pemilik_kode').val(normalizeValue(button.data('pemilik-kode')));
                $('#edit-status_id').val(normalizeValue(button.data('status-id')));
            });

            @if ($errors->any() && old('modal_mode') === 'edit' && filled(old('modal_target_id')))
                $('#modalEditKodeJabatanForm').attr('action', buildRoute(updateRouteTemplate, $(
                        '#modalEditTargetId')
                    .val()));
                $('#modalEditKodeJabatan').modal('show');
            @endif
        });
    </script>
@endpush
