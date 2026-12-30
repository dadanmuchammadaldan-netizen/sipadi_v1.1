@extends('layouts.app')

@section('title', 'Riwayat Kuota Backdate')

@push('styles')
<style>
    .kuota-backdate-card-custom {
        border-top: 3px solid #84C725;
    }

    .kuota-backdate-card-header-bumn {
        background-color: #0067AC;
        color: #fff;
    }

    .kuota-backdate-card-header-bumn::after {
        display: none;
    }

    .kuota-backdate-card-header-bumn .card-title,
    .kuota-backdate-card-header-bumn .btn-tool,
    .kuota-backdate-card-header-bumn .close {
        color: #fff;
    }

    .kuota-backdate-card-title {
        font-size: 1rem;
        font-weight: 700;
    }

    .kuota-backdate-card-body {
        padding: 1rem 1rem 0.75rem;
    }

    .kuota-backdate-table thead th,
    .kuota-backdate-table tbody td {
        vertical-align: middle;
        font-size: 0.875rem;
        padding: 0.55rem 0.75rem;
    }

    .kuota-backdate-table thead th {
        white-space: nowrap;
    }

    #historyKuotaBackdateTable thead th.text-center,
    #historyKuotaBackdateTable tbody td.text-center {
        padding-left: 10px !important;
        padding-right: 10px !important;
        text-align: center !important;
    }

    .kuota-backdate-col-tanggal {
        width: 120px;
    }

    .kuota-backdate-col-modul,
    .kuota-backdate-col-aksi {
        width: 95px;
    }

    .kuota-backdate-col-kuota {
        width: 95px;
    }

    .kuota-backdate-col-jabatan {
        min-width: 160px;
    }

    .kuota-backdate-col-pengguna {
        min-width: 140px;
    }

    .kuota-history-table-scroll {
        width: 100%;
    }

    .kuota-history-table-scroll .dataTables_wrapper {
        padding: 0 2px;
    }

    #historyKuotaBackdateTable {
        display: table !important;
        width: 100% !important;
        margin: 0 !important;
        border-collapse: collapse !important;
    }
    #historyKuotaBackdateTable thead {
        display: table-header-group !important;
        position: static !important;
    }
    #historyKuotaBackdateTable tbody {
        display: table-row-group !important;
    }
    #historyKuotaBackdateTable thead th {
        white-space: normal !important;
        vertical-align: middle !important;
        position: relative !important;
        padding-right: 24px !important;
    }
    #historyKuotaBackdateTable th,
    #historyKuotaBackdateTable td {
        border: 1px solid #dee2e6 !important;
        box-sizing: border-box !important;
        vertical-align: middle !important;
    }
</style>
@endpush

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Riwayat Kuota Backdate</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Kuota Backdate</li>
                    <li class="breadcrumb-item active">Riwayat Backdate</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content pb-3">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm kuota-backdate-card kuota-backdate-card-custom">
                    <div class="card-header kuota-backdate-card-header-bumn d-flex align-items-center">
                        <h3 class="card-title kuota-backdate-card-title mb-0">Riwayat Kuota Backdate</h3>
                        <div class="card-tools ml-auto">
                            <div class="dropdown">
                                <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold" type="button" id="dropdownExportHistoryKuota" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-file-export mr-1"></i> Export Data
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportHistoryKuota" style="min-width: 230px;">
                                    <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                    <a id="exportXlsxFiltered" class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('kuota-backdate.history.export', ['format' => 'xlsx', 'scope' => 'filtered', 'modul' => $modul, 'q' => $search]) }}">
                                        <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">Excel (.xlsx) — Sesuai Filter</div>
                                            <small class="text-muted">Ikuti filter modul & pencarian</small>
                                        </div>
                                    </a>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('kuota-backdate.history.export', ['format' => 'xlsx', 'scope' => 'all']) }}">
                                        <i class="fas fa-file-excel text-success mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">Excel (.xlsx) — Semua Data</div>
                                            <small class="text-muted">Seluruh riwayat tanpa filter</small>
                                        </div>
                                    </a>
                                    <div class="dropdown-divider my-1"></div>
                                    <a id="exportCsvFiltered" class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('kuota-backdate.history.export', ['format' => 'csv', 'scope' => 'filtered', 'modul' => $modul, 'q' => $search]) }}">
                                        <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">CSV (.csv) — Sesuai Filter</div>
                                            <small class="text-muted">Format teks universal</small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-body kuota-backdate-card-body">
                        <div class="bg-light border rounded p-3 mb-3">
                            <div class="row align-items-end">
                                <div class="col-md-4 col-sm-6 col-12">
                                    <label for="filterModulHistory" class="mb-1 small font-weight-bold">Filter Modul</label>
                                    <select id="filterModulHistory" class="form-control form-control-sm">
                                        <option value="" @selected($modul === '')>Semua Modul</option>
                                        <option value="nota_dinas" @selected($modul === 'nota_dinas')>Nota Dinas</option>
                                        <option value="memorandum" @selected($modul === 'memorandum')>Memorandum</option>
                                        <option value="surat_keluar" @selected($modul === 'surat_keluar')>Surat Keluar</option>
                                        <option value="surat_masuk" @selected($modul === 'surat_masuk')>Surat Masuk</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="kuota-history-table-scroll">
                            <table id="historyKuotaBackdateTable" class="table table-sm table-bordered table-hover mb-0 kuota-backdate-table">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="kuota-backdate-col-tanggal">Tanggal</th>
                                        <th class="kuota-backdate-col-modul">Modul</th>
                                        <th class="kuota-backdate-col-aksi">Aksi</th>
                                        <th class="kuota-backdate-col-jabatan">Jabatan</th>
                                        <th class="text-center kuota-backdate-col-kuota">Kuota Sebelum</th>
                                        <th class="text-center kuota-backdate-col-kuota">Perubahan</th>
                                        <th class="text-center kuota-backdate-col-kuota">Kuota Sesudah</th>
                                        <th class="kuota-backdate-col-pengguna">Pengguna</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end">
                        <a href="javascript:history.back()" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i>Kembali
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    $(function() {
        const exportBaseUrl = @json(route('kuota-backdate.history.export'));
        const dataUrl = @json(route('kuota-backdate.history.data'));
        const $filterModul = $('#filterModulHistory');

        function updateExportLinks(searchVal) {
            const modulVal = $filterModul.val() || '';
            const qVal = (searchVal ?? '').trim();

            const xlsxParams = new URLSearchParams({
                format: 'xlsx',
                scope: 'filtered',
                modul: modulVal,
                q: qVal,
            });
            const csvParams = new URLSearchParams({
                format: 'csv',
                scope: 'filtered',
                modul: modulVal,
                q: qVal,
            });

            $('#exportXlsxFiltered').attr('href', exportBaseUrl + '?' + xlsxParams.toString());
            $('#exportCsvFiltered').attr('href', exportBaseUrl + '?' + csvParams.toString());
        }

        const table = $('#historyKuotaBackdateTable').DataTable({
            processing: true,
            serverSide: true,
            responsive: false,
            autoWidth: false,
            scrollX: false,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            order: [[0, 'desc']],
            search: {
                search: @json($search ?? ''),
            },
            ajax: {
                url: dataUrl,
                data: function(d) {
                    d.modul = $filterModul.val() || '';
                },
            },
            columns: [
                { data: 'tanggal' },
                { data: 'modul' },
                { data: 'aksi' },
                {
                    data: 'jabatan_short',
                    render: function(data, type, row) {
                        const title = $('<div>').text(row.jabatan_full || '-').html();
                        const text = $('<div>').text(data || '-').html();
                        return '<span title="' + title + '">' + text + '</span>';
                    },
                },
                { data: 'kuota_sebelum', className: 'text-center' },
                { data: 'jumlah_perubahan', className: 'text-center' },
                { data: 'kuota_sesudah', className: 'text-center' },
                { data: 'pengguna' },
            ],
            language: {
                processing: 'Memuat data...',
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data tersedia',
                infoFiltered: '(difilter dari _MAX_ total data)',
                zeroRecords: 'Data tidak ditemukan',
                paginate: {
                    first: 'Pertama',
                    last: 'Terakhir',
                    previous: 'Sebelumnya',
                    next: 'Berikutnya',
                },
            },
        });

        table.on('search.dt', function() {
            updateExportLinks(table.search());
        });

        $filterModul.on('change', function() {
            updateExportLinks(table.search());
            table.ajax.reload();
        });

        updateExportLinks(table.search());
    });
</script>
@endpush
