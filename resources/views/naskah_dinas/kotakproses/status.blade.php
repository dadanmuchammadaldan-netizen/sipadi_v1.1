@extends('layouts.app')

@section('title', 'SIPADI SHS - Status Nota Dinas')

@push('styles')
<style>
    .card { overflow: hidden !important; }
    .card-body { overflow: hidden !important; max-width: 100% !important; padding: 1.25rem; }

    #tableNdStatus_wrapper { width: 100% !important; max-width: 100% !important; }
    #tableNdStatus_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0.5rem;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #tableNdStatus,
    #tableNdStatus_wrapper table,
    #tableNdStatus_wrapper .dataTables_scrollHeadInner,
    #tableNdStatus_wrapper .dataTables_scrollHeadInner table,
    #tableNdStatus_wrapper .dataTables_scrollBody table {
        width: 100% !important;
        min-width: 941px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-bottom: 0 !important;
    }

    #tableNdStatus thead th,
    #tableNdStatus_wrapper .dataTables_scrollHead thead th {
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

    #tableNdStatus tbody td {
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

    .memo-status-col-date { width: 85px !important; min-width: 85px !important; text-align: center; white-space: nowrap !important; }
    .memo-status-col-number { width: 190px !important; min-width: 190px !important; }
    .memo-status-col-subject { width: 340px !important; min-width: 340px !important; }
    .memo-status-col-status { width: 250px !important; min-width: 250px !important; }
    .memo-status-col-action { width: 76px !important; min-width: 76px !important; max-width: 76px !important; white-space: nowrap !important; text-align: center !important; }
    #tableNdStatus .memo-action-stack { display: flex; flex-direction: column; align-items: center; gap: 6px; }
    #tableNdStatus .memo-date-stack { display: inline-block; line-height: 1.15; white-space: normal; }
    #tableNdStatus .memo-status-meta { font-size: 0.8125rem; }
</style>
@endpush

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Status Nota Dinas</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Kotak Proses</li>
                    <li class="breadcrumb-item">Nota Dinas</li>
                    <li class="breadcrumb-item active">Status</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header card-header-bumn">
                <h3 class="card-title">Daftar Status Nota Dinas</h3>
                <div class="card-tools ml-auto d-inline-flex align-items-center" style="gap: 6px;">
                    <button type="button" id="statusNdExportExcel" class="btn btn-success btn-sm font-weight-bold">
                        <i class="fas fa-file-excel mr-1"></i> Export Excel
                    </button>
                    <a href="{{ route('naskah-dinas.kotakproses.status.export.zip', request()->query()) }}" class="btn btn-primary btn-sm font-weight-bold">
                        <i class="fas fa-file-archive mr-1"></i> Download Rekap ZIP
                    </a>
                    <button type="button" id="statusNdExportPdf" class="btn btn-danger btn-sm">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF
                    </button>
                </div>
            </div>
            <div class="card-body">
                @include('kotakproses.components.status-filter-bar', [
                    'action' => route('naskah-dinas.kotakproses.status'),
                    'filterStatus' => $filterStatus ?? '',
                    'filterTanggalDari' => $filterTanggalDari ?? '',
                    'filterTanggalSampai' => $filterTanggalSampai ?? '',
                ])

                <table id="tableNdStatus" class="table table-bordered table-hover table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th class="memo-status-col-date">Tgl</th>
                            <th class="memo-status-col-number">No. Naskah</th>
                            <th class="memo-status-col-subject">Perihal</th>
                            <th class="memo-status-col-status">Status</th>
                            <th class="text-center memo-status-col-action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php
                                $rowStatus = (string) $row->status;
                                $tgl = $row->tanggal_dokumen ?? $row->tanggal_draft ?? $row->created_at;
                                $rowDate = $tgl ? \Carbon\Carbon::parse($tgl)->format('Y-m-d') : '';
                                $badge = match ($rowStatus) {
                                    'draft' => ['Draft', 'badge-secondary'],
                                    'revisi' => ['Perlu Perbaikan', 'badge-danger'],
                                    'menunggu_persetujuan' => ['Menunggu Persetujuan', 'badge-info'],
                                    'menunggu_ttd' => ['Menunggu TTE', 'badge-primary'],
                                    'selesai' => ['Selesai', 'badge-success'],
                                    'batal' => ['DIBATALKAN', 'badge-danger'],
                                    default => [ucfirst(str_replace('_', ' ', $rowStatus)), 'badge-light'],
                                };
                                $pemeriksaUtama = $row->approvals->where('role', 'pemeriksa')->sortBy('urutan')->first();
                                $pemeriksaLabel = $pemeriksaUtama?->assignment?->displayJabatanLabel() ?? '-';
                                $penandatanganLabel = $row->penandatanganAssignment?->displayJabatanLabel() ?? '-';
                            @endphp
                            <tr data-status="{{ $rowStatus }}" data-date="{{ $rowDate }}">
                                <td class="memo-status-col-date" data-order="{{ $rowDate }}">
                                    <span class="memo-date-stack">
                                        {{ $tgl ? \Carbon\Carbon::parse($tgl)->format('d-m-') : '-' }}<br>
                                        {{ $tgl ? \Carbon\Carbon::parse($tgl)->format('Y') : '' }}
                                    </span>
                                </td>
                                <td class="memo-status-col-number">
                                    @if ($rowStatus === 'selesai' && $row->nomor_dokumen)
                                        <span>{{ $row->nomor_dokumen }}</span>
                                    @else
                                        <div class="memo-status-meta text-muted small">{{ \App\Services\DokumenNaskah\GenerateNomorDokumenNaskah::preview($row) }}</div>
                                        <div class="memo-status-meta text-danger small">No. resmi didapat setelah penandatangan menyetujui</div>
                                    @endif
                                </td>
                                <td class="memo-status-col-subject">
                                    {{ $row->perihal ?? '-' }}
                                </td>
                                <td class="memo-status-col-status">
                                    <div class="memo-status-meta small text-muted mt-1">
                                        <div><strong>Status:</strong> <span class="badge {{ $badge[1] }}">{{ $badge[0] }}</span></div>
                                        <div class="mt-1"><strong>Pemeriksa:</strong> <span class="text-muted">{{ $pemeriksaLabel }}</span></div>
                                        <div class="mt-1"><strong>TTE:</strong> <span class="text-muted">{{ $penandatanganLabel }}</span></div>
                                    </div>
                                </td>
                                <td class="text-center memo-status-col-action">
                                    <div class="memo-action-stack">
                                        <a href="{{ route('naskah-dinas.kotakproses.show', $row->id_dokumen) }}"
                                            class="btn btn-info btn-sm" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('naskah-dinas.kotakproses.cetak', $row->id_dokumen) }}" target="_blank"
                                            class="btn btn-success btn-sm" title="Cetak PDF">
                                            <i class="fas fa-print"></i>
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
    const table = $('#tableNdStatus').DataTable({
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
            { width: '250px' },
            { width: '76px' }
        ],
        language: {
            emptyTable: "Belum ada data status nota dinas",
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
        $('#tableNdStatus thead th').each(function(index) {
            if (index < $('#tableNdStatus thead th').length - 1) headers.push($(this).text().trim());
        });
        let html = '<h3>' + title + '</h3><table border="1"><thead><tr>';
        headers.forEach(function(h) { html += '<th>' + h + '</th>'; });
        html += '</tr></thead><tbody>';
        $('#tableNdStatus tbody tr').each(function() {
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

    $('#statusNdExportExcel').on('click', function() {
        const blob = new Blob(['\ufeff' + buildExportHtml('Status Nota Dinas')], { type: 'application/vnd.ms-excel' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'status-nota-dinas.xls';
        link.click();
        URL.revokeObjectURL(link.href);
    });

    $('#statusNdExportPdf').on('click', function() {
        const win = window.open('', '_blank');
        if (!win) return;
        win.document.write('<html><head><title>Status Nota Dinas</title><style>body{font-family:Arial,sans-serif;font-size:12px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #444;padding:6px;text-align:left}th{background:#f2f2f2}h3{text-align:center}</style></head><body>' + buildExportHtml('Status Nota Dinas') + '</body></html>');
        win.document.close();
        win.focus();
        win.print();
    });
});
</script>
@endpush
