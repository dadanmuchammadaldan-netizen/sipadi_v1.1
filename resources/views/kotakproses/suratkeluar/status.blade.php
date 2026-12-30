@extends('layouts.app')

@section('title', 'SIPADI SHS - Status Surat Keluar')

@push('styles')
<style>
    /* Card & Container Isolation - Prevent table spilling out of card */
    .card {
        overflow: hidden !important;
    }

    .card-body {
        overflow: hidden !important;
        max-width: 100% !important;
        padding: 1.25rem;
    }

    #tableStatusSuratKeluar_wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }

    #tableStatusSuratKeluar_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0.5rem;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #tableStatusSuratKeluar_wrapper .dataTables_scrollHead,
    #tableStatusSuratKeluar_wrapper .dataTables_scrollBody {
        width: 100% !important;
        max-width: 100% !important;
    }

    #tableStatusSuratKeluar,
    #tableStatusSuratKeluar_wrapper table,
    #tableStatusSuratKeluar_wrapper .dataTables_scrollHeadInner,
    #tableStatusSuratKeluar_wrapper .dataTables_scrollHeadInner table,
    #tableStatusSuratKeluar_wrapper .dataTables_scrollBody table {
        width: 100% !important;
        min-width: 1071px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-bottom: 0 !important;
    }

    #tableStatusSuratKeluar thead th,
    #tableStatusSuratKeluar_wrapper .dataTables_scrollHead thead th {
        font-size: 0.8rem;
        line-height: 1.2;
        font-weight: 700;
        color: #343a40 !important;
        vertical-align: middle !important;
        background-color: #f8f9fa !important;
        padding: 0.6rem 0.55rem !important;
        border-bottom: 2px solid #dee2e6 !important;
        box-sizing: border-box;
    }

    #tableStatusSuratKeluar tbody td {
        color: #495057;
        font-size: 0.875rem;
        font-weight: 400;
        vertical-align: top;
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        padding: 0.6rem 0.55rem !important;
        box-sizing: border-box;
    }

    /* Column Widths (Applied to BOTH th and td) */
    .suratkeluar-status-col-date {
        width: 85px !important;
        min-width: 85px !important;
        text-align: center;
        white-space: nowrap !important;
    }

    .suratkeluar-status-col-number {
        width: 180px !important;
        min-width: 180px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .suratkeluar-status-col-subject {
        width: 320px !important;
        min-width: 320px !important;
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.4;
    }

    .suratkeluar-status-col-tujuan {
        width: 220px !important;
        min-width: 220px !important;
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.4;
    }

    .suratkeluar-status-col-status {
        width: 190px !important;
        min-width: 190px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .suratkeluar-status-col-action {
        width: 76px !important;
        min-width: 76px !important;
        max-width: 76px !important;
        text-align: center !important;
        white-space: nowrap !important;
    }

    .suratkeluar-date-stack {
        display: inline-block;
        line-height: 1.15;
        white-space: normal;
        font-size: 0.8125rem;
    }

    .suratkeluar-status-subject {
        font-size: 0.875rem;
        line-height: 1.4;
        color: #212529;
    }

    .suratkeluar-status-tujuan-text {
        font-size: 0.8125rem;
        line-height: 1.35;
        color: #495057;
    }

    .suratkeluar-status-tujuan-list {
        margin-bottom: 0;
        padding-left: 1.15rem;
        font-size: 0.8125rem;
        line-height: 1.35;
        color: #495057;
    }

    .suratkeluar-status-tujuan-list li + li {
        margin-top: 0.2rem;
    }

    .suratkeluar-status-meta {
        font-size: 0.8125rem;
        line-height: 1.35;
    }

    .suratkeluar-status-meta strong {
        font-weight: 600;
        color: #343a40;
    }

    .suratkeluar-action-stack {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .suratkeluar-action-stack .btn {
        width: 32px;
        height: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.35rem;
    }

    .suratkeluar-action-stack .btn i {
        margin: 0 !important;
        font-size: 0.8125rem;
    }

    /* Nonaktifkan handle column resize manual */
    table thead th .resize-handle {
        display: none !important;
        pointer-events: none !important;
        cursor: default !important;
    }
</style>
@endpush

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Status Surat Keluar</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Kotak Proses</li>
                    <li class="breadcrumb-item">Surat Keluar</li>
                    <li class="breadcrumb-item active">Status</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif
        <div class="card">
            <div class="card-header card-header-bumn">
                <h3 class="card-title">Daftar Status Surat Keluar</h3>
                <div class="card-tools ml-auto d-inline-flex align-items-center" style="gap: 6px;">
                    <a href="{{ route('kotakproses.suratkeluar.status.export.excel', array_merge(array_filter(['stage' => $activeStage]), request()->query())) }}"
                        class="btn btn-success btn-sm font-weight-bold">
                        <i class="fas fa-file-excel mr-1"></i> Export Excel
                    </a>
                    <a href="{{ route('kotakproses.suratkeluar.status.export.zip', array_merge(array_filter(['stage' => $activeStage]), request()->query())) }}"
                        class="btn btn-primary btn-sm font-weight-bold">
                        <i class="fas fa-file-archive mr-1"></i> Download Rekap ZIP
                    </a>
                    <button type="button" id="statusSuratKeluarExportPdf" class="btn btn-danger btn-sm">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF
                    </button>
                </div>
            </div>
            <div class="card-body">
                @include('kotakproses.components.status-filter-bar', [
                    'action' => route('kotakproses.suratkeluar.status', array_filter(['stage' => $activeStage])),
                    'filterStatus' => $filterStatus ?? '',
                    'filterTanggalDari' => $filterTanggalDari ?? '',
                    'filterTanggalSampai' => $filterTanggalSampai ?? '',
                ])
                <table id="tableStatusSuratKeluar" class="table table-bordered table-striped table-hover table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th class="suratkeluar-status-col-date text-center">Tgl</th>
                            <th class="suratkeluar-status-col-number">No. Surat</th>
                            <th class="suratkeluar-status-col-subject">Perihal</th>
                            <th class="suratkeluar-status-col-tujuan">Tujuan Surat</th>
                            <th class="suratkeluar-status-col-status">Status</th>
                            <th class="text-center suratkeluar-status-col-action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(!empty($initialRows))
                            @foreach($initialRows as $row)
                                <tr data-status="{{ $row['DT_RowAttr']['data-status'] ?? '' }}" data-date="{{ $row['DT_RowAttr']['data-date'] ?? '' }}">
                                    <td class="suratkeluar-status-col-date text-center" data-order="{{ $row['DT_RowAttr']['data-date'] ?? '' }}">{!! $row['tanggal'] !!}</td>
                                    <td class="suratkeluar-status-col-number">{!! $row['nomor_surat'] !!}</td>
                                    <td class="suratkeluar-status-col-subject">{!! $row['perihal'] !!}</td>
                                    <td class="suratkeluar-status-col-tujuan">{!! $row['tujuan_surat'] !!}</td>
                                    <td class="suratkeluar-status-col-status">{!! $row['status'] !!}</td>
                                    <td class="text-center suratkeluar-status-col-action">{!! $row['action'] !!}</td>
                                </tr>
                            @endforeach
                        @endif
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
    const table = $('#tableStatusSuratKeluar').DataTable({
        serverSide: false, // NO AJAX! Instant client-side
        responsive: false,
        autoWidth: false,
        scrollX: true,
        scrollCollapse: true,
        order: [
            [0, 'desc']
        ],
        pageLength: 10,
        lengthMenu: [10, 20, 50, 100],
        columnDefs: [
            { orderable: false, searchable: false, targets: [3, 5] }
        ],
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ada data surat keluar yang cocok",
            emptyTable: "Belum ada data surat keluar",
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ dokumen',
            infoEmpty: 'Menampilkan 0 - 0 dari 0 dokumen',
            infoFiltered: '(difilter dari _MAX_ total dokumen)',
            paginate: {
                first: 'Awal',
                last: 'Akhir',
                next: 'Berikutnya',
                previous: 'Sebelumnya'
            }
        },
        dom: '<"row align-items-center mb-2"<"col-md-6"l><"col-md-6 text-md-right"f>>rt<"row mt-2"<"col-md-6"i><"col-md-6"p>>',
        initComplete: function() {
            const dt = this.api();
            setTimeout(function() {
                dt.columns.adjust();
            }, 100);
        }
    });

    $(window).on('resize', function() {
        table.columns.adjust();
    });

    table.on('draw.dt', function() {
        table.columns.adjust();
    });

    // Otomatis scroll ke atas card saat klik next page / ganti halaman (HP & Desktop)
    table.on('page.dt', function() {
        const cardTop = $('#tableStatusSuratKeluar').closest('.card').offset().top - 70;
        $('html, body').animate({ scrollTop: cardTop }, 200);
    });

    $('#statusSuratKeluarExportPdf').on('click', function() {
        const title = 'Daftar Status Surat Keluar';
        const win = window.open('', '_blank');
        if (!win) return;

        const headers = [];
        $('#tableStatusSuratKeluar thead th').each(function(index) {
            if (index < $('#tableStatusSuratKeluar thead th').length - 1) {
                headers.push($(this).text().trim());
            }
        });

        let html = '<h3>' + title + '</h3><table border="1"><thead><tr>';
        headers.forEach(function(header) {
            html += '<th>' + header + '</th>';
        });
        html += '</tr></thead><tbody>';

        $('#tableStatusSuratKeluar tbody tr').each(function() {
            const cells = $(this).find('td');
            if (cells.length <= 1) return;
            html += '<tr>';
            cells.each(function(index) {
                if (index < headers.length) {
                    html += '<td>' + $('<div>').html($(this).html()).text().trim() + '</td>';
                }
            });
            html += '</tr>';
        });
        html += '</tbody></table>';

        win.document.write('<html><head><title>' + title + '</title><style>body{font-family:Arial,sans-serif;font-size:12px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #444;padding:6px;text-align:left}th{background:#f2f2f2}h3{text-align:center}</style></head><body>' + html + '</body></html>');
        win.document.close();
        win.focus();
        win.print();
    });
});
</script>
@endpush
