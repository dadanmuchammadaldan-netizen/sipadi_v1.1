@extends('layouts.app')

@section('title', 'SIPADI SHS - Persetujuan Penandatangan')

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

    #tablePenandatangan_wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }

    #tablePenandatangan_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0.5rem;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #tablePenandatangan_wrapper .dataTables_scrollHead,
    #tablePenandatangan_wrapper .dataTables_scrollBody {
        width: 100% !important;
        max-width: 100% !important;
    }

    #tablePenandatangan,
    #tablePenandatangan_wrapper table,
    #tablePenandatangan_wrapper .dataTables_scrollHeadInner,
    #tablePenandatangan_wrapper .dataTables_scrollHeadInner table,
    #tablePenandatangan_wrapper .dataTables_scrollBody table {
        width: 100% !important;
        min-width: 1071px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-bottom: 0 !important;
    }

    #tablePenandatangan thead th,
    #tablePenandatangan_wrapper .dataTables_scrollHead thead th {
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

    #tablePenandatangan tbody td {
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

    .memo-penandatangan-col-date {
        width: 85px !important;
        min-width: 85px !important;
        white-space: nowrap !important;
        text-align: center;
    }

    .memo-penandatangan-col-from {
        width: 200px !important;
        min-width: 200px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .memo-penandatangan-col-subject {
        width: 340px !important;
        min-width: 340px !important;
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.4;
    }

    .memo-penandatangan-col-target {
        width: 220px !important;
        min-width: 220px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .memo-penandatangan-col-status {
        width: 150px !important;
        min-width: 150px !important;
        white-space: normal !important;
        overflow-wrap: normal;
        vertical-align: top;
        text-align: left;
    }

    .memo-penandatangan-col-action {
        width: 76px !important;
        min-width: 76px !important;
        max-width: 76px !important;
        white-space: nowrap !important;
        text-align: center !important;
    }

    #tablePenandatangan .memo-status-label {
        display: block;
        white-space: normal;
        line-height: 1.3;
        font-size: 13px;
        word-break: normal;
        overflow-wrap: normal;
        color: #0d6efd;
        font-weight: 600;
        text-align: left;
    }

    #tablePenandatangan .memo-date-stack {
        display: inline-block;
        line-height: 1.15;
        white-space: normal;
    }

    #tablePenandatangan .memo-action-stack {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    #tablePenandatangan td.memo-penandatangan-col-action {
        vertical-align: middle;
    }

    #tablePenandatangan .memo-action-stack .btn {
        width: 38px;
        height: 38px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 38px;
    }

    #tablePenandatangan .memo-person-line,
    #tablePenandatangan .memo-target-line {
        display: flex;
        align-items: flex-start;
        column-gap: 0.4rem;
        line-height: 1.35;
        white-space: normal;
        word-break: break-word;
    }

    #tablePenandatangan .memo-target-line + .memo-target-line {
        margin-top: 2px;
    }

    #tablePenandatangan .memo-target-bullet {
        flex: 0 0 5px;
        width: 5px;
        height: 5px;
        margin-top: 0.48rem;
        border-radius: 50%;
        background: #6c757d;
    }

    #tablePenandatangan .memo-target-label {
        min-width: 0;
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
                        <li class="breadcrumb-item active">Finalisasi</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @if ($message = Session::get('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Sukses!</strong> {{ $message }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            @endif

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title mb-0">Daftar Persetujuan Penandatangan</h3>
                    <div class="card-tools ml-auto d-inline-flex align-items-center">
                        <button type="button" id="penandatanganMemoExportExcel" class="btn btn-success btn-sm mr-1">
                            <i class="fas fa-file-excel mr-1"></i>Export Excel
                        </button>
                        <button type="button" id="penandatanganMemoExportPdf" class="btn btn-danger btn-sm">
                            <i class="fas fa-file-pdf mr-1"></i>Export PDF
                        </button>
                    </div>
                </div>
                <div class="card-body">

                    <table id="tablePenandatangan" class="table table-bordered table-striped table-sm">
                        <thead class="thead-light">
                            <tr>
                                <th class="memo-penandatangan-col-date">Tgl</th>
                                <th class="memo-penandatangan-col-from">Dari</th>
                                <th class="memo-penandatangan-col-subject">Perihal</th>
                                <th class="memo-penandatangan-col-target">Kepada</th>
                                <th class="memo-penandatangan-col-status">Status</th>
                                <th class="text-center memo-penandatangan-col-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($list as $row)
                                @php
                                    $memo = $row->memo;
                                    $penandatanganLabel = $memo->approvalActorLabel($row);
                                @endphp

                                <tr>
                                    <td class="memo-penandatangan-col-date" data-order="{{ $memo->tanggal_memo?->format('Y-m-d') ?? '' }}">
                                        <span class="memo-date-stack">
                                            {{ $memo->tanggal_memo?->format('d-m-Y') ?? '-' }}
                                        </span>
                                    </td>

                                    <td class="memo-penandatangan-col-from">
                                        <span class="memo-person-line">{{ $penandatanganLabel }}</span>
                                    </td>

                                    <td class="memo-penandatangan-col-subject">
                                        <div>{{ $memo->perihal }}</div>
                                    </td>

                                    @php
                                        $canonicalTujuanMemo = collect($memo->documentRecipients ?? [])
                                            ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
                                            ->sortBy('sequence')
                                            ->values();
                                        $usesCanonicalTujuan = $canonicalTujuanMemo->isNotEmpty();
                                        $tujuanMemo = $usesCanonicalTujuan
                                            ? $canonicalTujuanMemo
                                            : collect($memo->penerima ?? [])->where('tipe', 'kepada')->values();
                                    @endphp

                                    <td class="memo-penandatangan-col-target">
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

                                    <td class="memo-penandatangan-col-status">
                                        <span class="memo-status-label">Menunggu Penandatanganan</span>
                                        <div class="d-none">
                                            Pemeriksa: Disetujui<br>
                                            Konseptor: {{ $memo->pembuat->nama_karyawan ?? '-' }}
                                        </div>
                                    </td>

                                    <td class="text-center memo-penandatangan-col-action">
                                        <div class="memo-action-stack">
                                            <a href="{{ route('memorandum.finalisasi.show', $memo->id_memo) }}"
                                                class="btn btn-info btn-sm" title="Detail Memorandum">
                                                <i class="fas fa-file-alt"></i>
                                            </a>

                                            @if ($isSekretarisPendampingView)
                                                <button type="button" class="btn btn-secondary btn-sm" disabled
                                                    title="Hanya penandatangan yang dapat melakukan aksi ini.">
                                                    <i class="fas fa-signature"></i>
                                                </button>
                                                <button type="button" class="btn btn-secondary btn-sm" disabled
                                                    title="Hanya penandatangan yang dapat melakukan aksi ini.">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-success btn-sm"
                                                    title="Tanda Tangani" data-toggle="modal"
                                                    data-target="#modalApprove{{ $memo->id_memo }}">
                                                    <i class="fas fa-signature"></i>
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

                    @foreach ($list as $row)
                        @php
                            $memo = $row->memo;
                        @endphp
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
                                    <form action="{{ route('memorandum.penandatangan.return', $memo->id_memo) }}"
                                        method="POST">
                                        @csrf
                                        <div class="modal-body">
                                            <textarea name="catatan" class="form-control" rows="4" placeholder="Tuliskan catatan perbaikan..." required></textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary"
                                                data-dismiss="modal">Batal</button>
                                            <button class="btn btn-warning">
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
                                            <i class="fas fa-signature"></i> Tanda Tangani Memorandum
                                        </h5>
                                        <button type="button" class="close text-white" data-dismiss="modal">
                                            <span>&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <p class="mb-0">Setujui dan tanda tangani memorandum ini?</p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary"
                                            data-dismiss="modal">Batal</button>
                                        <form
                                            action="{{ route('memorandum.penandatangan.approve', $memo->id_memo) }}"
                                            method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-signature"></i> Setujui
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach

                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            const table = $('#tablePenandatangan').DataTable({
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
                    emptyTable: "Tidak ada memorandum yang menunggu tanda tangan Anda"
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

            $('#penandatanganMemoExportExcel').on('click', function() {
                exportDataTableExcel(table, 'Persetujuan Penandatangan Memorandum');
            });

            $('#penandatanganMemoExportPdf').on('click', function() {
                exportDataTablePdf(table, 'Persetujuan Penandatangan Memorandum');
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
                $('#tablePenandatangan thead th').each(function(index) {
                    if (index < $('#tablePenandatangan thead th').length - 1) {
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
        });
    </script>
@endpush
