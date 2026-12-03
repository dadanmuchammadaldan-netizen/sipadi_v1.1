@extends('layouts.app')

@section('title', 'SIPADI SHS - ' . ($pageTitle ?? 'Draft Surat Keluar'))

@php
use Illuminate\Support\Facades\Route;
@endphp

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

    #suratKeluarTable_wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }

    #suratKeluarTable_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0.5rem;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #suratKeluarTable_wrapper .dataTables_scrollHead,
    #suratKeluarTable_wrapper .dataTables_scrollBody {
        width: 100% !important;
        max-width: 100% !important;
    }

    #suratKeluarTable,
    #suratKeluarTable_wrapper table,
    #suratKeluarTable_wrapper .dataTables_scrollHeadInner,
    #suratKeluarTable_wrapper .dataTables_scrollHeadInner table,
    #suratKeluarTable_wrapper .dataTables_scrollBody table {
        width: 100% !important;
        min-width: 861px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-bottom: 0 !important;
    }

    #suratKeluarTable thead th,
    #suratKeluarTable_wrapper .dataTables_scrollHead thead th {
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

    #suratKeluarTable tbody td {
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

    .suratkeluar-col-date {
        width: 85px !important;
        min-width: 85px !important;
        white-space: nowrap !important;
        text-align: center;
    }

    .suratkeluar-col-number {
        width: 190px !important;
        min-width: 190px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .suratkeluar-col-subject {
        width: 340px !important;
        min-width: 340px !important;
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.4;
    }

    .suratkeluar-col-status {
        width: 170px !important;
        min-width: 170px !important;
        white-space: normal !important;
    }

    .suratkeluar-col-action {
        width: 76px !important;
        min-width: 76px !important;
        max-width: 76px !important;
        white-space: nowrap !important;
        text-align: center !important;
    }

    #suratKeluarTable .suratkeluar-col-action .btn {
        width: 36px;
        height: 36px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.45rem;
    }

    #suratKeluarTable .suratkeluar-col-action .btn i {
        margin: 0 !important;
    }
</style>
@endpush

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Kotak Proses</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Kotak Proses</li>
                    <li class="breadcrumb-item">Surat Keluar</li>
                    <li class="breadcrumb-item active">{{ $breadcrumbLabel ?? 'Draft' }}</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        @php
        $drafts = collect($drafts ?? []);
        @endphp
        <div class="card">
            <div class="card-header card-header-bumn">
                <h3 class="card-title">{{ $pageTitle ?? 'Draft Surat Keluar' }}</h3>
                <div class="card-tools ml-auto d-inline-flex align-items-center">
                    <button type="button" id="draftSuratKeluarExportExcel" class="btn btn-success btn-sm mr-1">
                        <i class="fas fa-file-excel mr-1"></i>Export Excel
                    </button>
                    <button type="button" id="draftSuratKeluarExportPdf" class="btn btn-danger btn-sm">
                        <i class="fas fa-file-pdf mr-1"></i>Export PDF
                    </button>
                </div>
            </div>
            <div class="card-body">
                <table id="suratKeluarTable" class="table table-bordered table-striped table-hover table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th class="suratkeluar-col-date text-center">Tanggal</th>
                            <th class="suratkeluar-col-number">No. Surat</th>
                            <th class="suratkeluar-col-subject">Perihal</th>
                            <th class="suratkeluar-col-status">Status</th>
                            <th class="text-center suratkeluar-col-action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($drafts as $row)
                        <tr>
                            <td data-order="{{ $row->tanggal_surat?->format('Y-m-d') }}" class="suratkeluar-col-date text-center">
                                {{ $row->tanggal_surat?->format('d-m-Y') ?? '-' }}
                            </td>
                            <td class="suratkeluar-col-number">{{ $row->nomor_surat ?? '-' }}</td>
                            <td class="suratkeluar-col-subject">{{ $row->perihal ?? '-' }}</td>
                            <td class="suratkeluar-col-status">
                                @php
                                $badge = match ($row->status_surat) {
                                'selesai' => ['Selesai', 'badge-success'],
                                'draft' => ['Draft', 'badge-secondary'],
                                'revisi' => ['Revisi', 'badge-warning'],
                                'dikirim', 'menunggu_persetujuan' => [
                                'Menunggu Persetujuan',
                                'badge-info',
                                ],
                                'dibatalkan' => ['DIBATALKAN', 'badge-danger'],
                                            'batal' => ['Batal', 'badge-danger'],
                                default => [$row->status_surat ?? '-', 'badge-light'],
                                };
                                @endphp
                                <span class="badge {{ $badge[1] }}">{{ $badge[0] }}</span>
                            </td>
                            <td class="text-center suratkeluar-col-action">
                                <a href="{{ route('kotakproses.suratkeluar.show', $row->id_surat_keluar) }}?workflow={{ strtolower($breadcrumbLabel ?? 'draft') }}"
                                    class="btn btn-info btn-sm rounded-circle" title="Detail Surat Keluar">
                                    <i class="fas fa-file-alt"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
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
        const table = $('#suratKeluarTable').DataTable({
            responsive: false,
            autoWidth: false,
            scrollX: true,
            scrollCollapse: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50],
            order: [
                [0, 'desc']
            ],
            columns: [
                { width: '85px' },
                { width: '190px' },
                { width: '340px' },
                { width: '170px' },
                { width: '76px', orderable: false, searchable: false }
            ],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                emptyTable: "Belum ada draft surat keluar"
            },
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

        $('#draftSuratKeluarExportExcel').on('click', function() {
            exportDataTableExcel(table, 'Draft Surat Keluar');
        });

        $('#draftSuratKeluarExportPdf').on('click', function() {
            exportDataTablePdf(table, 'Draft Surat Keluar');
        });

        function exportDataTableExcel(table, title) {
            const html = buildDataTableExportHtml(table, title);
            const blob = new Blob(['\ufeff' + html], { type: 'application/vnd.ms-excel' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = title.replace(/\s+/g, '-').toLowerCase() + '.xls';
            link.click();
            URL.revokeObjectURL(link.href);
        }

        function exportDataTablePdf(table, title) {
            const win = window.open('', '_blank');
            if (!win) return;
            win.document.write('<html><head><title>' + title + '</title><style>body{font-family:Arial,sans-serif;font-size:12px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #444;padding:6px;text-align:left}th{background:#f2f2f2}h3{text-align:center}</style></head><body>' + buildDataTableExportHtml(table, title) + '</body></html>');
            win.document.close();
            win.focus();
            win.print();
        }

        function buildDataTableExportHtml(table, title) {
            const headers = [];
            $(table.table().header()).find('th').each(function(index) {
                if (index < $(table.table().header()).find('th').length - 1) {
                    headers.push($(this).text().trim());
                }
            });

            let html = '<h3>' + title + '</h3><table border="1"><thead><tr>';
            headers.forEach(function(header) {
                html += '<th>' + header + '</th>';
            });
            html += '</tr></thead><tbody>';

            table.rows({ search: 'applied' }).every(function() {
                const cells = $(this.node()).find('td');
                if (cells.length <= 1) return;
                html += '<tr>';
                cells.each(function(index) {
                    if (index < headers.length) {
                        html += '<td>' + $('<div>').html($(this).html()).text().trim() + '</td>';
                    }
                });
                html += '</tr>';
            });

            return html + '</tbody></table>';
        }
    });
</script>
@endpush
