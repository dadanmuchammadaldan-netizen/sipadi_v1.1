@extends('layouts.app')

@section('title', 'Persetujuan Pemeriksa')

@push('styles')
<style>
.memorandum-table-responsive {
    overflow-x: auto;
    overflow-y: visible;
    -webkit-overflow-scrolling: touch;
}

.memorandum-persetujuan-resizable-table thead th {
    position: relative;
    user-select: none;
}

.memorandum-persetujuan-resizable-table thead th .resize-handle {
    position: absolute;
    top: 0;
    right: -4px;
    width: 8px;
    height: 100%;
    cursor: col-resize;
    z-index: 2;
}

.memorandum-persetujuan-resizable-table thead th .resize-handle::after {
    content: '';
    position: absolute;
    top: 20%;
    bottom: 20%;
    left: 50%;
    width: 2px;
    transform: translateX(-50%);
    background: rgba(0, 103, 172, 0.18);
    border-radius: 999px;
}

.memorandum-persetujuan-resizable-table.is-resizing,
.memorandum-persetujuan-resizable-table.is-resizing * {
    cursor: col-resize !important;
    user-select: none !important;
}

.memo-status-table {
    width: 100% !important;
    color: #495057;
    font-size: 0.875rem;
}

.memo-status-table thead th {
    font-weight: 700;
    color: #343a40;
    vertical-align: middle;
}

.memo-status-table tbody td {
    color: #495057;
    vertical-align: top;
    word-break: break-word;
}

.memo-status-table .memo-status-col-date {
    width: 120px;
    white-space: nowrap;
}

.memo-status-table .memo-status-col-number {
    width: 50px;
}

.memo-status-table .memo-status-col-status {
    width: 18%;
}

.memo-status-table .memo-status-col-action {
    width: 78px;
    white-space: nowrap;
}

.memo-status-table .memo-action-stack {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.memo-status-table .memo-action-stack .btn {
    width: 36px;
    height: 36px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.memo-status-table .memo-status-number,
.memo-status-table .memo-status-subject,
.memo-status-table .memo-status-meta {
    color: inherit;
    white-space: normal;
}

.memo-status-table .memo-status-meta {
    font-size: 0.8125rem;
}

.memo-status-table .memo-status-subject {
    min-width: 0;
}

.memo-status-table .memo-status-col-date,
.memo-status-table .memo-status-col-action {
    word-break: normal;
}

@media (max-width: 768px) {
    .memo-status-table {
        table-layout: auto !important;
        min-width: 750px !important;
    }
    .memorandum-table-responsive {
        width: 100% !important;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
        display: block;
    }
}
</style>
@endpush

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="m-0 font-weight-bold">
        <i class="fas fa-user-check text-primary"></i>
        Persetujuan Pemeriksa
    </h1>

    <span class="badge badge-danger px-3 py-2 shadow-sm">
        {{ $list->count() }} Pending
    </span>
</div>
@endsection


@section('content')

@php
$list = collect($list ?? []);
@endphp

<div class="card shadow-sm rounded-lg border-0">
    <div class="card-header card-header-bumn d-flex align-items-center justify-content-between">
        <h3 class="card-title mb-0">Persetujuan Memorandum</h3>
        <div class="card-tools">
            <span class="badge badge-danger px-3 py-2 shadow-sm">
                {{ $list->count() }} Pending
            </span>
            <div class="btn-group ml-2">
                <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-toggle="dropdown"
                    aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-download"></i> Export
                </button>
                <div class="dropdown-menu">
                    @if (Route::has('export.excel'))
                    <a class="dropdown-item" href="{{ route('export.excel', ['type' => 'memorandum-persetujuan']) }}"
                        target="_blank">
                        <i class="fas fa-file-excel"></i> Excel
                    </a>
                    @endif
                    @if (Route::has('export.pdf'))
                    <a class="dropdown-item" href="{{ route('export.pdf', ['type' => 'memorandum-persetujuan']) }}"
                        target="_blank">
                        <i class="fas fa-file-pdf"></i> PDF
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card-body p-3">

        <div class="table-responsive memorandum-table-responsive">

                <table id="tablePersetujuan" class="table memo-status-table table-bordered table-hover text-nowrap table-sm memorandum-persetujuan-resizable-table">

                <thead class="bg-primary text-white">
                    <tr>
                        <th class="memo-status-col-number">No</th>
                        <th class="memo-status-col-date">Tanggal</th>
                        <th class="memo-status-col-subject">Perihal</th>
                        <th class="memo-status-col-creator">Pembuat</th>
                        <th class="memo-status-col-status">Status</th>
                        <th class="text-center memo-status-col-action">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($list as $row)
                    @php $memo = $row->memo; @endphp

                    <tr>

                        <td class="text-center memo-status-col-action">
                            <div class="memo-action-stack">
                            <span class="badge badge-dark">
                                {{ $loop->iteration }}
                            </span>
                            </div>
                        </td>

                        <td>
                            <small class="text-muted">
                                {{ $memo?->tanggal_memo ? $memo->tanggal_memo->format('d-m-Y') : '-' }}
                            </small>
                        </td>

                        <td>
                            <b class="text-dark">
                                {{ $memo?->perihal ?? '-' }}
                            </b>

                            <br>

                            <small class="text-muted">
                                Kepada:
                                @foreach (collect($memo?->penerima ?? [])->where('tipe', 'kepada') as $p)
                                <span class="badge badge-info">
                                    {{ $p->karyawan?->nama_karyawan ?? '-' }}
                                </span>
                                @endforeach
                            </small>
                        </td>

                        <td>
                            <b>{{ $memo?->pembuat?->nama_karyawan ?? '-' }}</b>
                            <br>
                            <small class="text-muted">
                                {{ $memo?->pembuat?->jabatan?->nama_jabatan ?? '' }}
                            </small>
                        </td>

                        <td>
                            <span class="badge badge-warning px-3 py-2">
                                <i class="fas fa-clock"></i>
                                Pending Pemeriksa
                            </span>
                        </td>

                        <td class="text-center">

                            <div class="memo-action-stack">
                                <!-- DETAIL -->
                                @if ($memo?->id_memo)
                                <a href="{{ route('memorandum.persetujuan.show', $memo->id_memo) }}"
                                    class="btn btn-sm btn-outline-primary rounded-pill px-3" title="Detail Memorandum">
                                    <i class="fas fa-file-alt"></i>
                                </a>
                                @endif

                                <!-- APPROVE -->
                                @if ($memo?->id_memo)
                                <form action="{{ route('memorandum.pemeriksa.approve', $memo->id_memo) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3"
                                        onclick="return confirm('Setujui memorandum ini?')">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                                @endif

                                <!-- RETURN -->
                                @if ($memo?->id_memo)
                                <button class="btn btn-sm btn-warning rounded-pill px-3" data-toggle="modal"
                                    data-target="#modalReturn{{ $memo->id_memo }}">
                                    <i class="fas fa-undo"></i>
                                </button>
                                @endif
                            </div>

                        </td>
                    </tr>


                    <!-- MODAL KEMBALIKAN -->
                    @if ($memo?->id_memo)
                    <div class="modal fade" id="modalReturn{{ $memo->id_memo }}">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-lg shadow">

                                <div class="modal-header bg-warning text-dark">
                                    <h5 class="modal-title font-weight-bold">
                                        <i class="fas fa-undo"></i>
                                        Kembalikan ke Konseptor
                                    </h5>
                                    <button type="button" class="close" data-dismiss="modal">
                                        &times;
                                    </button>
                                </div>

                                <form action="{{ route('memorandum.pemeriksa.return', $memo->id_memo) }}" method="POST">
                                    @csrf

                                    <div class="modal-body">
                                        <textarea name="catatan" class="form-control" rows="4"
                                            placeholder="Tuliskan catatan perbaikan..." required></textarea>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary rounded-pill px-4"
                                            data-dismiss="modal">
                                            Batal
                                        </button>

                                        <button class="btn btn-warning rounded-pill px-4">
                                            <i class="fas fa-paper-plane"></i>
                                            Kembalikan
                                        </button>
                                    </div>
                                </form>

                            </div>
                        </div>
                    </div>
                    @endif
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted">Belum ada data</td>
                    </tr>
                    @endforelse
                </tbody>

            </table>

        </div>

    </div>
</div>

@endsection


@push('css')
<style>
table.dataTable tbody td {
    vertical-align: middle !important;
    padding: 14px !important;
}

.dataTables_filter input {
    border-radius: 20px;
    padding: 6px 15px;
    border: 1px solid #ddd;
}

.dataTables_length select {
    border-radius: 12px;
    padding: 4px 10px;
}


    /* [PATCH] Nonaktifkan handle column resize manual. */
    table thead th .resize-handle {
        display: none !important;
        pointer-events: none !important;
        cursor: default !important;
    }


    /* [PATCH] Nonaktifkan handle column resize manual. */
    table thead th .resize-handle {
        display: none !important;
        pointer-events: none !important;
        cursor: default !important;
    }
</style>
@endpush


@push('js')
<script>
$(function() {
    const table = $("#tablePersetujuan").DataTable({
        responsive: false,
        autoWidth: false,
        scrollX: false,
        columnDefs: [{
                targets: 0,
                width: '50px'
            },
            {
                targets: 1,
                width: '120px'
            },
            {
                targets: 2,
                width: 'auto'
            },
            {
                targets: 3,
                width: '220px'
            },
            {
                targets: 4,
                width: '160px'
            },
            {
                targets: 5,
                width: '180px',
                className: 'text-center'
            }
        ],
        order: [
            [1, 'desc']
        ],
        pageLength: 10,
        language: {
            search: "Cari Memo:",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Tidak ditemukan",
        }
    });

    // [PATCH] Matikan fitur column resize manual pada header.
    const ENABLE_COLUMN_RESIZE = false;
    if (!ENABLE_COLUMN_RESIZE) {
        return;
    }

    const storageKey = 'sipadi.memoPersetujuan.columnWidths';
    const minWidths = [50, 120, 220, 180, 160, 180];

    function getColumnCells(index) {
        return $('#tablePersetujuan tr').map(function() {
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
        const $headers = $('#tablePersetujuan thead th');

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
        const widths = $('#tablePersetujuan thead th').map(function(index) {
            const cell = getColumnCells(index)[0];
            return cell ? Math.round($(cell).outerWidth()) : null;
        }).get();

        window.localStorage.setItem(storageKey, JSON.stringify(widths));
    }

    function bindResizeHandles() {
        let active = null;

        $('#tablePersetujuan thead').on('mousedown', '.resize-handle', function(event) {
            const $th = $(this).closest('th');
            const index = $th.index();

            active = {
                index: index,
                startX: event.pageX,
                startWidth: Math.round($th.outerWidth())
            };

            $('#tablePersetujuan').addClass('is-resizing');
            event.preventDefault();
        });

        $(document).on('mousemove.memoPersetujuanResize', function(event) {
            if (!active) {
                return;
            }

            const delta = event.pageX - active.startX;
            const nextWidth = Math.max(minWidths[active.index] || 60, active.startWidth + delta);

            applyColumnWidth(active.index, nextWidth);
            table.columns.adjust();
        });

        $(document).on('mouseup.memoPersetujuanResize', function() {
            if (!active) {
                return;
            }

            active = null;
            $('#tablePersetujuan').removeClass('is-resizing');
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
