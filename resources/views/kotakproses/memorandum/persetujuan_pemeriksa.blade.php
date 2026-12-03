@extends('layouts.app')

@section('title', 'SIPADI SHS - Persetujuan Pemeriksa')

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

        #tablePemeriksa_wrapper {
            width: 100% !important;
            max-width: 100% !important;
        }

        #tablePemeriksa_wrapper .dataTables_scroll {
            width: 100% !important;
            max-width: 100% !important;
            margin-bottom: 0.5rem;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
        }

        #tablePemeriksa_wrapper .dataTables_scrollHead,
        #tablePemeriksa_wrapper .dataTables_scrollBody {
            width: 100% !important;
            max-width: 100% !important;
        }

        #tablePemeriksa,
        #tablePemeriksa_wrapper table,
        #tablePemeriksa_wrapper .dataTables_scrollHeadInner,
        #tablePemeriksa_wrapper .dataTables_scrollHeadInner table,
        #tablePemeriksa_wrapper .dataTables_scrollBody table {
            width: 100% !important;
            min-width: 1071px !important;
            table-layout: fixed !important;
            border-collapse: collapse !important;
            margin-bottom: 0 !important;
        }

        #tablePemeriksa thead th,
        #tablePemeriksa_wrapper .dataTables_scrollHead thead th {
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

        #tablePemeriksa tbody td {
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

        .memo-col-date {
            width: 85px !important;
            min-width: 85px !important;
            white-space: nowrap !important;
            text-align: center;
        }

        .memo-col-from {
            width: 200px !important;
            min-width: 200px !important;
            white-space: normal !important;
            word-break: break-word !important;
        }

        .memo-col-subject {
            width: 340px !important;
            min-width: 340px !important;
            white-space: normal !important;
            word-break: break-word !important;
            line-height: 1.4;
        }

        .memo-col-target {
            width: 220px !important;
            min-width: 220px !important;
            white-space: normal !important;
            word-break: break-word !important;
        }

        .memo-col-status {
            width: 150px !important;
            min-width: 150px !important;
            white-space: normal !important;
        }

        .memo-col-action {
            width: 76px !important;
            min-width: 76px !important;
            max-width: 76px !important;
            white-space: nowrap !important;
            text-align: center !important;
        }

        #tablePemeriksa .memo-action-stack {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        #tablePemeriksa td.memo-col-action {
            vertical-align: middle;
        }

        #tablePemeriksa .memo-action-stack .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            padding: 0;
        }

        #tablePemeriksa .memo-action-stack .btn i {
            font-size: 1.1rem;
        }

        #tablePemeriksa .memo-subject-text {
            white-space: normal;
            word-break: break-word;
            line-height: 1.4;
        }

        #tablePemeriksa .memo-date-stack {
            display: inline-block;
            line-height: 1.05;
            white-space: normal;
            font-size: 0.84rem;
        }

        #tablePemeriksa .memo-person-line {
            display: block;
            line-height: 1.35;
            white-space: normal;
            word-break: break-word;
        }

        #tablePemeriksa .memo-target-line {
            display: flex;
            align-items: flex-start;
            column-gap: 0.4rem;
            line-height: 1.35;
            white-space: normal;
            word-break: break-word;
        }

        #tablePemeriksa .memo-target-line + .memo-target-line {
            margin-top: 2px;
        }

        #tablePemeriksa .memo-target-bullet {
            flex: 0 0 5px;
            width: 5px;
            height: 5px;
            margin-top: 0.48rem;
            border-radius: 50%;
            background: #6c757d;
        }

        #tablePemeriksa .memo-target-label {
            min-width: 0;
        }

        #tablePemeriksa thead th.memo-col-action,
        #tablePemeriksa tbody td.memo-col-action {
            background: #fff;
        }

        .memorandum-pemeriksa-resizable-table thead th {
            position: relative;
            user-select: none;
        }

        .memorandum-pemeriksa-resizable-table thead th .resize-handle {
            position: absolute;
            top: 0;
            right: -4px;
            width: 8px;
            height: 100%;
            cursor: col-resize;
            z-index: 2;
        }

        .memorandum-pemeriksa-resizable-table thead th .resize-handle::after {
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

        .memorandum-pemeriksa-resizable-table.is-resizing,
        .memorandum-pemeriksa-resizable-table.is-resizing * {
            cursor: col-resize !important;
            user-select: none !important;
        }

        @media (max-width: 576px) {
            .memorandum-table-responsive {
                overflow-x: auto;
            }

            .content-wrapper,
            .content,
            .content .container-fluid {
                padding-left: 2px !important;
                padding-right: 2px !important;
            }

            .content .card {
                margin-left: 0 !important;
                margin-right: 0 !important;
                width: 100% !important;
                max-width: none !important;
            }
        }
    

    /* [PATCH] Nonaktifkan handle column resize manual. */
    table thead th .resize-handle {
        display: none !important;
        pointer-events: none !important;
        cursor: default !important;
    }
</style>
@endpush

@section('content')
    @php
        $list = collect($list ?? []);
        $memoGroups = $list->groupBy('memo_id')->values();
    @endphp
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
                        <li class="breadcrumb-item active">Persetujuan</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title mb-0">Daftar Persetujuan Pemeriksa</h3>
                    <div class="card-tools ml-auto d-inline-flex align-items-center">
                        <button type="button" id="pemeriksaMemoExportExcel" class="btn btn-success btn-sm mr-1">
                            <i class="fas fa-file-excel mr-1"></i>Export Excel
                        </button>
                        <button type="button" id="pemeriksaMemoExportPdf" class="btn btn-danger btn-sm">
                            <i class="fas fa-file-pdf mr-1"></i>Export PDF
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <table id="tablePemeriksa" class="table table-bordered table-hover table-sm">
                        <thead class="thead-light">
                            <tr>
                                <th class="memo-col-date">Tgl</th>
                                <th class="memo-col-from">Dari</th>
                                <th class="memo-col-subject">Perihal</th>
                                <th class="memo-col-target">Kepada</th>
                                <th class="memo-col-status">Status</th>
                                <th class="text-center memo-col-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($memoGroups as $group)
                                @php
                                    $memo = $group->first()?->memo;
                                    $activeRow = $group->firstWhere('status', \App\Models\MemoApproval::STATUS_PENDING)
                                        ?? $group->firstWhere('status', \App\Models\MemoApproval::STATUS_MENUNGGU_GILIRAN)
                                        ?? $group->first();
                                    $isPendingReview = $activeRow && (string) $activeRow->status === \App\Models\MemoApproval::STATUS_PENDING;
                                    $isWaitingTurn = $activeRow && (string) $activeRow->status === \App\Models\MemoApproval::STATUS_MENUNGGU_GILIRAN;
                                    $penandatanganApproval = ($memo->relationLoaded('approval') ? $memo->approval : collect())
                                        ->firstWhere('role', \App\Models\MemoApproval::ROLE_PENANDATANGAN);
                                    $penandatanganLabel = $memo->approvalActorLabel($penandatanganApproval);
                                    if ($penandatanganLabel === '-') {
                                        $jabatanLabel = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                            karyawan: $memo->penandatanganKaryawan,
                                            assignment: $memo->penandatanganAssignment ?? null,
                                            snapshotLabel: $memo->penandatangan_jabatan_snapshot ?? null,
                                            referenceDate: $memo->tanggal_memo ?? $memo->created_at
                                        );
                                        $penandatanganNama = trim((string) (
                                            $memo->penandatanganKaryawan?->nama_karyawan
                                            ?? ''
                                        ));

                                        $penandatanganLabel = trim(
                                            ($jabatanLabel !== '-' ? $jabatanLabel : '') . ($penandatanganNama !== '' ? ' - ' . $penandatanganNama : '')
                                        ) ?: '-';
                                    }
                                    $canonicalTujuanMemo = collect($memo->documentRecipients ?? [])
                                        ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
                                        ->sortBy('sequence')
                                        ->values();
                                    $usesCanonicalTujuan = $canonicalTujuanMemo->isNotEmpty();
                                    $tujuanMemo = $usesCanonicalTujuan
                                        ? $canonicalTujuanMemo
                                        : collect($memo->penerima ?? [])->where('tipe', 'kepada')->values();
                                @endphp

                                <tr>
                                    <td class="memo-col-date" data-order="{{ $memo->tanggal_memo?->format('Y-m-d') ?? '' }}">
                                        <span class="memo-date-stack">
                                            {{ $memo->tanggal_memo?->format('d-m-Y') ?? '-' }}
                                        </span>
                                    </td>

                                    <td class="memo-col-from">
                                        <span class="memo-person-line">
                                            {{ $penandatanganLabel }}
                                        </span>
                                    </td>

                                    <td class="memo-col-subject">
                                        <div class="memo-subject-text">{{ $memo->perihal }}</div>
                                    </td>

                                    <td class="memo-col-target">
                                        @forelse ($tujuanMemo as $tujuan)
                                            @php
                                                if ($usesCanonicalTujuan) {
                                                    $tujuanSnapshot = is_array($tujuan->assignment_snapshot ?? null)
                                                        ? $tujuan->assignment_snapshot
                                                        : [];
                                                    $tujuanJabatan = trim((string) (
                                                        $tujuan->display_label
                                                        ?? $tujuanSnapshot['display_label']
                                                        ?? $tujuan->assignment?->displayJabatanLabel()
                                                        ?? $tujuan->manual_label
                                                        ?? ''
                                                    ));
                                                    $tujuanNama = trim((string) (
                                                        $tujuanSnapshot['karyawan_nama_snapshot']
                                                        ?? $tujuan->assignment?->karyawan?->nama_karyawan
                                                        ?? ''
                                                    ));
                                                } else {
                                                    $tujuanJabatan = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                                        karyawan: $tujuan->karyawan,
                                                        assignment: $tujuan->assignment ?? null,
                                                        referenceDate: $memo->tanggal_memo ?? $memo->created_at
                                                    );
                                                    $tujuanNama = trim((string) ($tujuan->karyawan?->nama_karyawan ?? $tujuan->nama_custom ?? '-'));
                                                }
                                                $tujuanLabel = trim(($tujuanJabatan !== '-' ? $tujuanJabatan : '') . ($tujuanNama !== '' ? ' - ' . $tujuanNama : '')) ?: '-';
                                            @endphp
                                            <span class="memo-target-line">
                                                <span class="memo-target-bullet" aria-hidden="true"></span>
                                                <span class="memo-target-label">{{ $tujuanLabel }}</span>
                                            </span>
                                        @empty
                                            <span class="memo-target-line">-</span>
                                        @endforelse
                                    </td>

                                    <td class="memo-col-status">
                                        @if ($isWaitingTurn)
                                            <span class="badge badge-secondary">Menunggu Giliran</span>
                                        @else
                                            <span class="badge badge-info">Menunggu Persetujuan</span>
                                        @endif
                                        <div class="d-none">
                                            Konseptor: {{ $memo->pembuat->nama_karyawan ?? '-' }}
                                        </div>
                                    </td>

                                    <td class="text-center memo-col-action">
                                        <div class="memo-action-stack">
                                            <a href="{{ route('memorandum.persetujuan.show', $memo->id_memo) }}"
                                                class="btn btn-info btn-sm" title="Detail Memorandum">
                                                <i class="fas fa-file-alt"></i>
                                            </a>

                                            @if ($isSekretarisPendampingView || $isWaitingTurn)
                                                <button type="button" class="btn btn-secondary btn-sm" disabled
                                                    title="{{ $isWaitingTurn ? 'Tunggu hingga giliran pemeriksaan aktif.' : 'Hanya pemeriksa yang dapat melakukan aksi ini.' }}">
                                                    <i class="fas fa-check"></i>
                                                </button>

                                                <button type="button" class="btn btn-secondary btn-sm" disabled
                                                    title="{{ $isWaitingTurn ? 'Tunggu hingga giliran pemeriksaan aktif.' : 'Hanya pemeriksa yang dapat melakukan aksi ini.' }}">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-success btn-sm" title="Setujui"
                                                    data-toggle="modal" data-target="#modalApprove{{ $memo->id_memo }}">
                                                    <i class="fas fa-check"></i>
                                                </button>

                                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                                    data-target="#modalReturn{{ $memo->id_memo }}" title="Kembalikan">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @foreach ($memoGroups as $group)
                        @php
                            $memo = $group->first()?->memo;
                            $activeRow = $group->firstWhere('status', \App\Models\MemoApproval::STATUS_PENDING)
                                ?? $group->firstWhere('status', \App\Models\MemoApproval::STATUS_MENUNGGU_GILIRAN)
                                ?? $group->first();
                            $isPendingReview = $activeRow && (string) $activeRow->status === \App\Models\MemoApproval::STATUS_PENDING;
                        @endphp
                        @if (! $isSekretarisPendampingView && $isPendingReview)
                            <div class="modal fade" id="modalReturn{{ $memo->id_memo }}" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header bg-warning">
                                            <h5 class="modal-title font-weight-bold">
                                                <i class="fas fa-undo"></i> Kembalikan ke Konseptor
                                            </h5>
                                            <button type="button" class="close" data-dismiss="modal">
                                                <span>&times;</span>
                                            </button>
                                        </div>
                                        <form action="{{ route('memorandum.pemeriksa.return', $memo->id_memo) }}"
                                            method="POST" onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Mengembalikan...'; } }, 10); }">
                                            @csrf
                                            <div class="modal-body">
                                                <textarea name="catatan" class="form-control" rows="4" placeholder="Tuliskan catatan perbaikan..." required></textarea>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                    data-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-warning">
                                                    <i class="fas fa-paper-plane"></i> Kembalikan
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="modalApprove{{ $memo->id_memo }}" tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header bg-success text-white">
                                            <h5 class="modal-title font-weight-bold">
                                                <i class="fas fa-check"></i> Setujui Memorandum
                                            </h5>
                                            <button type="button" class="close text-white" data-dismiss="modal">
                                                <span>&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="mb-0">Setujui memorandum ini?</p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary"
                                                data-dismiss="modal">Batal</button>
                                            <form action="{{ route('memorandum.pemeriksa.approve', $memo->id_memo) }}"
                                                method="POST" onsubmit="var f = this; setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Memproses...'; } }, 10);">
                                                @csrf
                                                <input type="hidden" name="approval_id" value="{{ $activeRow->id }}">
                                                <button type="submit" class="btn btn-success">
                                                    <i class="fas fa-check"></i> Setujui
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            const table = $('#tablePemeriksa').DataTable({
                responsive: false,
                autoWidth: false,
                scrollX: true,
                scrollCollapse: true,
                order: [
                    [0, 'desc']
                ],
                columns: [
                    { width: '85px' },
                    { width: '200px' },
                    { width: '340px' },
                    { width: '220px' },
                    { width: '150px' },
                    { width: '76px', orderable: false, searchable: false }
                ],
                language: {
                    emptyTable: "Tidak ada memorandum yang menunggu persetujuan Anda"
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

            $('#pemeriksaMemoExportExcel').on('click', function() {
                exportDataTableExcel(table, 'Persetujuan Pemeriksa Memorandum');
            });

            $('#pemeriksaMemoExportPdf').on('click', function() {
                exportDataTablePdf(table, 'Persetujuan Pemeriksa Memorandum');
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
                $('#tablePemeriksa thead th').each(function(index) {
                    if (index < $('#tablePemeriksa thead th').length - 1) {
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

            table.columns.adjust().draw(false);
            $(window).on('load resize', function() {
                table.columns.adjust();
            });

            // [PATCH] Matikan fitur column resize manual pada header.
            const ENABLE_COLUMN_RESIZE = false;
            if (!ENABLE_COLUMN_RESIZE) {
                return;
            }

            const storageKey = 'sipadi.memoPemeriksa.columnWidths';
            const minWidths = [78, 180, 220, 200, 130, 104];

            function getColumnCells(index) {
                return $('#tablePemeriksa tr').map(function() {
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
                const $headers = $('#tablePemeriksa thead th');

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
                const widths = $('#tablePemeriksa thead th').map(function(index) {
                    const cell = getColumnCells(index)[0];
                    return cell ? Math.round($(cell).outerWidth()) : null;
                }).get();

                window.localStorage.setItem(storageKey, JSON.stringify(widths));
            }

            function bindResizeHandles() {
                let active = null;

                $('#tablePemeriksa thead').on('mousedown', '.resize-handle', function(event) {
                    const $th = $(this).closest('th');
                    const index = $th.index();

                    active = {
                        index: index,
                        startX: event.pageX,
                        startWidth: Math.round($th.outerWidth())
                    };

                    $('#tablePemeriksa').addClass('is-resizing');
                    event.preventDefault();
                });

                $(document).on('mousemove.memoPemeriksaResize', function(event) {
                    if (!active) {
                        return;
                    }

                    const delta = event.pageX - active.startX;
                    const nextWidth = Math.max(minWidths[active.index] || 60, active.startWidth + delta);

                    applyColumnWidth(active.index, nextWidth);
                    table.columns.adjust();
                });

                $(document).on('mouseup.memoPemeriksaResize', function() {
                    if (!active) {
                        return;
                    }

                    active = null;
                    $('#tablePemeriksa').removeClass('is-resizing');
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
