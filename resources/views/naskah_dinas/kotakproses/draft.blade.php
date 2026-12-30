@extends('layouts.app')

@section('title', 'SIPADI SHS - Draft Nota Dinas')

@push('styles')
<style>
    .card {
        overflow: hidden !important;
    }

    .card-body {
        overflow: hidden !important;
        max-width: 100% !important;
        padding: 1.25rem;
    }

    #ndDraftTable_wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }

    #ndDraftTable_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0.5rem;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #ndDraftTable_wrapper .dataTables_scrollHead,
    #ndDraftTable_wrapper .dataTables_scrollBody {
        width: 100% !important;
        max-width: 100% !important;
    }

    #ndDraftTable,
    #ndDraftTable_wrapper table,
    #ndDraftTable_wrapper .dataTables_scrollHeadInner,
    #ndDraftTable_wrapper .dataTables_scrollHeadInner table,
    #ndDraftTable_wrapper .dataTables_scrollBody table {
        width: 100% !important;
        min-width: 851px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-bottom: 0 !important;
    }

    #ndDraftTable thead th,
    #ndDraftTable_wrapper .dataTables_scrollHead thead th {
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

    #ndDraftTable tbody td {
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

    .memo-draft-col-date {
        width: 85px !important;
        min-width: 85px !important;
        text-align: center;
        white-space: nowrap !important;
    }

    .memo-draft-col-number {
        width: 190px !important;
        min-width: 190px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .memo-draft-col-subject {
        width: 340px !important;
        min-width: 340px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .memo-draft-col-status {
        width: 160px !important;
        min-width: 160px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .memo-draft-col-action {
        width: 76px !important;
        min-width: 76px !important;
        max-width: 76px !important;
        white-space: nowrap !important;
        text-align: center !important;
    }

    #ndDraftTable .memo-action-stack {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    #ndDraftTable .memo-date-stack {
        display: inline-block;
        line-height: 1.15;
        white-space: normal;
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
                    <li class="breadcrumb-item">Nota Dinas</li>
                    <li class="breadcrumb-item active">Draft</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header card-header-bumn">
                <h3 class="card-title">Draft Nota Dinas</h3>
                <div class="card-tools ml-auto d-inline-flex align-items-center">
                    <button type="button" id="draftNdExportExcel" class="btn btn-success btn-sm mr-1">
                        <i class="fas fa-file-excel mr-1"></i>Export Excel
                    </button>
                    <button type="button" id="draftNdExportPdf" class="btn btn-danger btn-sm">
                        <i class="fas fa-file-pdf mr-1"></i>Export PDF
                    </button>
                </div>
            </div>
            <div class="card-body">
                <table id="ndDraftTable" class="table table-bordered table-hover table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th class="memo-draft-col-date">Tgl</th>
                            <th class="memo-draft-col-number">No. Naskah</th>
                            <th class="memo-draft-col-subject">Perihal</th>
                            <th class="memo-draft-col-status">Status</th>
                            <th class="text-center memo-draft-col-action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php
                                $tgl = $row->tanggal_dokumen ?? $row->tanggal_draft ?? $row->created_at;
                                $rowOrder = $tgl ? \Carbon\Carbon::parse($tgl)->format('Y-m-d') : '';
                                $isRevisi = $row->status === \App\Models\DokumenNaskah\DokumenNaskah::STATUS_REVISI;
                            @endphp
                            <tr>
                                <td class="memo-draft-col-date" data-order="{{ $rowOrder }}">
                                    <span class="memo-date-stack">
                                        {{ $tgl ? \Carbon\Carbon::parse($tgl)->format('d-m-') : '-' }}<br>
                                        {{ $tgl ? \Carbon\Carbon::parse($tgl)->format('Y') : '' }}
                                    </span>
                                    @if ($row->is_backdate)
                                        <br><span class="badge badge-info mt-1">Backdate</span>
                                    @endif
                                </td>
                                <td class="memo-draft-col-number">
                                    <div class="small text-muted">{{ \App\Services\DokumenNaskah\GenerateNomorDokumenNaskah::preview($row) }}</div>
                                    <div class="small text-danger">No. resmi terbit setelah TTE</div>
                                </td>
                                <td class="memo-draft-col-subject">
                                    <strong>{{ $row->perihal }}</strong>
                                </td>
                                <td class="memo-draft-col-status">
                                    @if ($isRevisi)
                                        <span class="badge badge-danger">Perlu Perbaikan</span>
                                    @else
                                        <span class="badge badge-secondary">Draft</span>
                                    @endif
                                    <div class="small text-muted mt-1">
                                        <strong>TTE:</strong> {{ $row->penandatanganAssignment?->displayJabatanLabel() ?? '-' }}
                                    </div>
                                </td>
                                <td class="text-center memo-draft-col-action">
                                    <div class="memo-action-stack">
                                        <a href="{{ route('naskah-dinas.kotakproses.show', $row->id_dokumen) }}"
                                            class="btn btn-info btn-sm" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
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
    const table = $('#ndDraftTable').DataTable({
        serverSide: false,
        processing: false,
        responsive: false,
        autoWidth: false,
        scrollX: true,
        scrollCollapse: true,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'desc']],
        columnDefs: [
            { targets: [1], orderable: false },
            { targets: [4], orderable: false, searchable: false }
        ],
        columns: [
            { width: '85px' },
            { width: '190px' },
            { width: '340px' },
            { width: '160px' },
            { width: '76px' }
        ],
        language: {
            emptyTable: "Belum ada draft nota dinas",
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ entri",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 entri",
            infoFiltered: "(disaring dari _MAX_ entri keseluruhan)",
            paginate: { first: "Pertama", last: "Terakhir", next: "Selanjutnya", previous: "Sebelumnya" }
        },
        initComplete: function() {
            const dt = this.api();
            setTimeout(function() { dt.columns.adjust(); }, 100);
        }
    });

    $(window).on('resize', function() { table.columns.adjust(); });
    table.on('draw.dt', function() { table.columns.adjust(); });

    function buildExportHtml(title) {
        const headers = [];
        $('#ndDraftTable thead th').each(function(index) {
            if (index < $('#ndDraftTable thead th').length - 1) headers.push($(this).text().trim());
        });
        let html = '<h3>' + title + '</h3><table border="1"><thead><tr>';
        headers.forEach(function(h) { html += '<th>' + h + '</th>'; });
        html += '</tr></thead><tbody>';
        $('#ndDraftTable tbody tr').each(function() {
            const cells = $(this).find('td');
            if (cells.length <= 1) return;
            html += '<tr>';
            cells.each(function(index) {
                if (index < headers.length) html += '<td>' + $('<div>').html($(this).html()).text().trim() + '</td>';
            });
            html += '</tr>';
        });
        return html + '</tbody></table>';
    }

    $('#draftNdExportExcel').on('click', function() {
        const blob = new Blob(['\ufeff' + buildExportHtml('Draft Nota Dinas')], { type: 'application/vnd.ms-excel' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'draft-nota-dinas.xls';
        link.click();
        URL.revokeObjectURL(link.href);
    });

    $('#draftNdExportPdf').on('click', function() {
        const win = window.open('', '_blank');
        if (!win) return;
        win.document.write('<html><head><title>Draft Nota Dinas</title><style>body{font-family:Arial,sans-serif;font-size:12px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #444;padding:6px;text-align:left}th{background:#f2f2f2}h3{text-align:center}</style></head><body>' + buildExportHtml('Draft Nota Dinas') + '</body></html>');
        win.document.close();
        win.focus();
        win.print();
    });
});
</script>
@endpush
