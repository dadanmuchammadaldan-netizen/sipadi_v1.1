@extends('layouts.app')

@section('title', 'SIPADI SHS - Draft Memorandum')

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

    #memoDraftTable_wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }

    #memoDraftTable_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0.5rem;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #memoDraftTable_wrapper .dataTables_scrollHead,
    #memoDraftTable_wrapper .dataTables_scrollBody {
        width: 100% !important;
        max-width: 100% !important;
    }

    #memoDraftTable,
    #memoDraftTable_wrapper table,
    #memoDraftTable_wrapper .dataTables_scrollHeadInner,
    #memoDraftTable_wrapper .dataTables_scrollHeadInner table,
    #memoDraftTable_wrapper .dataTables_scrollBody table {
        width: 100% !important;
        min-width: 851px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-bottom: 0 !important;
    }

    #memoDraftTable thead th,
    #memoDraftTable_wrapper .dataTables_scrollHead thead th {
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

    #memoDraftTable tbody td {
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
        line-height: 1.4;
    }

    .memo-draft-col-status {
        width: 160px !important;
        min-width: 160px !important;
        white-space: normal !important;
    }

    .memo-draft-col-action {
        width: 76px !important;
        min-width: 76px !important;
        max-width: 76px !important;
        white-space: nowrap !important;
        text-align: center !important;
    }

    #memoDraftTable .memo-action-stack {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    #memoDraftTable .memo-date-stack {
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
                    <li class="breadcrumb-item">Memorandum</li>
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
                <h3 class="card-title">Draft Memorandum</h3>
                <div class="card-tools ml-auto d-inline-flex align-items-center">
                    <button type="button" id="draftMemoExportExcel" class="btn btn-success btn-sm mr-1">
                        <i class="fas fa-file-excel mr-1"></i>Export Excel
                    </button>
                    <button type="button" id="draftMemoExportPdf" class="btn btn-danger btn-sm">
                        <i class="fas fa-file-pdf mr-1"></i>Export PDF
                    </button>
                </div>
            </div>
            <div class="card-body">
                <table id="memoDraftTable" class="table table-bordered table-hover table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th class="memo-draft-col-date">Tgl</th>
                            <th class="memo-draft-col-number">No. Memo</th>
                            <th class="memo-draft-col-subject">Perihal</th>
                            <th class="memo-draft-col-status">Status</th>
                            <th class="text-center memo-draft-col-action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(!empty($initialRows))
                            @foreach($initialRows as $row)
                                <tr>
                                    <td class="memo-draft-col-date">{!! $row['tanggal_html'] !!}</td>
                                    <td class="memo-draft-col-number">{!! $row['nomor_html'] !!}</td>
                                    <td class="memo-draft-col-subject">{!! $row['perihal'] !!}</td>
                                    <td class="memo-draft-col-status">{!! $row['status_html'] !!}</td>
                                    <td class="text-center memo-draft-col-action">{!! $row['action_html'] !!}</td>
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
    const table = $('#memoDraftTable').DataTable({
        serverSide: false, // Instant client-side (Non-AJAX)
        processing: false,
        responsive: false,
        autoWidth: false,
        scrollX: true,
        scrollCollapse: true,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [
            [0, 'desc']
        ],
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
            emptyTable: "Belum ada draft memorandum",
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ entri",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 entri",
            infoFiltered: "(disaring dari _MAX_ entri keseluruhan)",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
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

    $('#draftMemoExportExcel').on('click', function() {
        exportDataTableExcel(table, 'Draft Memorandum');
    });

    $('#draftMemoExportPdf').on('click', function() {
        exportDataTablePdf(table, 'Draft Memorandum');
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
        $('#memoDraftTable thead th').each(function(index) {
            if (index < $('#memoDraftTable thead th').length - 1) {
                headers.push($(this).text().trim());
            }
        });

        let html = '<h3>' + title + '</h3><table border="1"><thead><tr>';
        headers.forEach(function(header) {
            html += '<th>' + header + '</th>';
        });
        html += '</tr></thead><tbody>';

        $('#memoDraftTable tbody tr').each(function() {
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

        return html + '</tbody></table>';
    }

    // [PATCH] Matikan fitur column resize manual pada header.
    const ENABLE_COLUMN_RESIZE = false;
    if (!ENABLE_COLUMN_RESIZE) {
        return;
    }

    const storageKey = 'sipadi.memoDraft.columnWidths';
    const minWidths = [74, 180, 220, 130, 88];

    function getColumnCells(index) {
        return $('#memoDraftTable tr').map(function() {
            return $(this).children().eq(index).get(0);
        }).get().filter(Boolean);
    }

    function applyColumnWidth(index, width) {
        const safeWidth = Math.max(minWidths[index] || 60, width);

        getColumnCells(index).forEach(function(cell) {
            cell.style.width = safeWidth + 'px';
            cell.style.minWidth = safeWidth + 'px';
            cell.style.maxWidth = safeWidth + 'px';
        });
    }

    function appendResizeHandles() {
        const $headers = $('#memoDraftTable thead th');

        $headers.each(function(index) {
            if (index === $headers.length - 1) {
                return;
            }

            if (!$(this).find('.resize-handle').length) {
                $(this).append('<span class="resize-handle" aria-hidden="true"></span>');
            }
        });
    }

    function syncWidthsFromStorage() {
        const raw = window.localStorage.getItem(storageKey);
        if (!raw) {
            return;
        }

        try {
            const widths = JSON.parse(raw);
            if (!Array.isArray(widths)) {
                return;
            }

            widths.forEach(function(width, index) {
                if (typeof width === 'number' && width > 0) {
                    applyColumnWidth(index, width);
                }
            });
        } catch (error) {
            window.localStorage.removeItem(storageKey);
        }
    }

    function persistWidths() {
        const widths = $('#memoDraftTable thead th').map(function(index) {
            const cell = getColumnCells(index)[0];
            return cell ? Math.round($(cell).outerWidth()) : null;
        }).get();

        window.localStorage.setItem(storageKey, JSON.stringify(widths));
    }

    function bindResizeHandles() {
        let active = null;

        $('#memoDraftTable thead').on('mousedown', '.resize-handle', function(event) {
            const $th = $(this).closest('th');
            const index = $th.index();

            active = {
                index: index,
                startX: event.pageX,
                startWidth: Math.round($th.outerWidth())
            };

            $('#memoDraftTable').addClass('is-resizing');
            event.preventDefault();
        });

        $(document).on('mousemove.memoDraftResize', function(event) {
            if (!active) {
                return;
            }

            const delta = event.pageX - active.startX;
            const nextWidth = Math.max(minWidths[active.index] || 60, active.startWidth + delta);

            applyColumnWidth(active.index, nextWidth);
            table.columns.adjust();
        });

        $(document).on('mouseup.memoDraftResize', function() {
            if (!active) {
                return;
            }

            active = null;
            $('#memoDraftTable').removeClass('is-resizing');
            persistWidths();
            table.columns.adjust().draw(false);
        });
    }

    syncWidthsFromStorage();
    appendResizeHandles();
    bindResizeHandles();
    table.columns.adjust().draw(false);
});
</script>
@endpush
