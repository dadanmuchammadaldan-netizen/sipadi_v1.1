@extends('layouts.app')

@section('title', 'SIPADI SHS - Draft Surat Tugas')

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

    #tableDraftSuratTugas_wrapper,
    .surattugas-table-wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }

    #tableDraftSuratTugas_wrapper .dataTables_scroll,
    .surattugas-table-wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0.5rem;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #tableDraftSuratTugas_wrapper .dataTables_scrollHead,
    #tableDraftSuratTugas_wrapper .dataTables_scrollBody,
    .surattugas-table-wrapper .dataTables_scrollHead,
    .surattugas-table-wrapper .dataTables_scrollBody {
        width: 100% !important;
        max-width: 100% !important;
    }

    #tableDraftSuratTugas,
    #tableDraftSuratTugas_wrapper table,
    #tableDraftSuratTugas_wrapper .dataTables_scrollHeadInner,
    #tableDraftSuratTugas_wrapper .dataTables_scrollHeadInner table,
    #tableDraftSuratTugas_wrapper .dataTables_scrollBody table {
        width: 100% !important;
        min-width: 1051px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-bottom: 0 !important;
    }

    #tableDraftSuratTugas thead th,
    #tableDraftSuratTugas_wrapper .dataTables_scrollHead thead th {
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

    #tableDraftSuratTugas tbody td {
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

    .surattugas-col-date {
        width: 100px !important;
        min-width: 100px !important;
        max-width: 100px !important;
        white-space: nowrap !important;
        text-align: center !important;
    }

    .surattugas-col-number {
        width: 180px !important;
        min-width: 180px !important;
        white-space: normal !important;
        word-break: break-word !important;
        font-weight: 600;
        color: #212529;
    }

    .surattugas-col-subject {
        width: 300px !important;
        min-width: 300px !important;
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.4;
    }

    .surattugas-col-personil {
        width: 250px !important;
        min-width: 250px !important;
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.4;
    }

    .surattugas-col-status {
        width: 150px !important;
        min-width: 150px !important;
        white-space: normal !important;
    }

    .surattugas-col-action {
        width: 76px !important;
        min-width: 76px !important;
        max-width: 76px !important;
        white-space: nowrap !important;
        text-align: center !important;
    }

    #tableDraftSuratTugas .surattugas-col-action .btn {
        width: 36px;
        height: 36px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.45rem;
    }

    #tableDraftSuratTugas .surattugas-col-action .btn i {
        margin: 0 !important;
    }
</style>
@endpush

@section('content')
@php
$statusBadge = static fn($status) => match ($status) {
    \App\Models\SuratTugas::STATUS_DRAFT => 'badge-secondary',
    \App\Models\SuratTugas::STATUS_REVISI => 'badge-warning',
    \App\Models\SuratTugas::STATUS_MENUNGGU_PERSETUJUAN => 'badge-info',
    \App\Models\SuratTugas::STATUS_MENUNGGU_TTD => 'badge-primary',
    \App\Models\SuratTugas::STATUS_SELESAI => 'badge-success',
    \App\Models\SuratTugas::STATUS_BATAL, 'batal', 'dibatalkan' => 'badge-danger',
    default => 'badge-light',
};

$statusLabel = static fn($status) => match ($status) {
    \App\Models\SuratTugas::STATUS_DRAFT => 'Draft',
    \App\Models\SuratTugas::STATUS_REVISI => 'Revisi',
    \App\Models\SuratTugas::STATUS_MENUNGGU_PERSETUJUAN => 'Menunggu Persetujuan',
    \App\Models\SuratTugas::STATUS_MENUNGGU_TTD => 'Menunggu TTD',
    \App\Models\SuratTugas::STATUS_SELESAI => 'Selesai',
    \App\Models\SuratTugas::STATUS_BATAL, 'batal', 'dibatalkan' => 'DIBATALKAN',
    default => $status ?? '-',
};

$personilHtml = static function ($surat) {
    $refDate = $surat->tanggal_surat ?? $surat->created_at;
    $items = $surat->personil?->map(function ($personil) use ($refDate) {
        $jabatan = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
            karyawan: $personil->karyawan,
            assignment: $personil->assignment,
            snapshotLabel: $personil->jabatan_snapshot,
            referenceDate: $refDate
        );
        $nama = $personil->karyawan?->nama_karyawan;
        if ($jabatan !== '' && $jabatan !== '-') {
            return $nama ? $jabatan . ' (' . $nama . ')' : $jabatan;
        }
        return $nama;
    })->filter()->values();

    if (!$items || $items->isEmpty()) {
        return '-';
    }

    if ($items->count() === 1) {
        return e($items->first());
    }

    $lines = [];
    foreach ($items->take(3) as $index => $item) {
        $lines[] = '<div style="line-height: 1.35; margin-bottom: 2px;">' . ($index + 1) . '. ' . e($item) . '</div>';
    }

    if ($items->count() > 3) {
        $lines[] = '<span class="badge badge-light border text-secondary mt-1" style="cursor: default; font-size: 0.75rem;">+ lihat detail</span>';
    }

    return implode('', $lines);
};
@endphp

<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Draft Surat Tugas</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Kotak Proses</li>
                    <li class="breadcrumb-item">Surat Tugas</li>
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
                <h3 class="card-title mb-0">Draft Surat Tugas</h3>
                <div class="card-tools ml-auto d-inline-flex align-items-center">
                    <button type="button" id="draftSuratTugasExportExcel" class="btn btn-success btn-sm mr-1">
                        <i class="fas fa-file-excel mr-1"></i>Export Excel
                    </button>
                    <button type="button" id="draftSuratTugasExportPdf" class="btn btn-danger btn-sm">
                        <i class="fas fa-file-pdf mr-1"></i>Export PDF
                    </button>
                </div>
            </div>
            <div class="card-body">
                <table id="tableDraftSuratTugas" class="table table-bordered table-striped table-hover table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th class="surattugas-col-date text-center">Tanggal</th>
                            <th class="surattugas-col-number">Nomor Surat</th>
                            <th class="surattugas-col-subject">Perihal</th>
                            <th class="surattugas-col-personil">Kepada</th>
                            <th class="surattugas-col-status">Status</th>
                            <th class="text-center surattugas-col-action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($list as $row)
                            @php
                                $tanggalTampil = $row->tanggal_surat ?? $row->created_at;
                            @endphp
                            <tr>
                                <td data-order="{{ $tanggalTampil?->format('Y-m-d') }}" class="surattugas-col-date text-center">
                                    {{ $tanggalTampil?->format('d-m-Y') ?? '-' }}
                                </td>
                                <td class="surattugas-col-number">{{ $row->nomor_surat ?? 'DRAFT' }}</td>
                                <td class="surattugas-col-subject">{{ $row->perihal ?? '-' }}</td>
                                <td class="surattugas-col-personil">{!! $personilHtml($row) !!}</td>
                                <td class="surattugas-col-status">
                                    <span class="badge {{ $statusBadge($row->status_surat) }}">{{ $statusLabel($row->status_surat) }}</span>
                                </td>
                                <td class="text-center surattugas-col-action">
                                    <a href="{{ route('kotakproses.surattugas.show', $row->id_surat_tugas) }}?workflow=draft"
                                        class="btn btn-info btn-sm" title="Detail Surat Tugas">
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
        initSuratTugasTable('#tableDraftSuratTugas', 'Draft Surat Tugas', 'Belum ada draft surat tugas.');
    });

    function initSuratTugasTable(selector, title, emptyMessage) {
        const table = $(selector).DataTable({
            responsive: false,
            autoWidth: false,
            scrollX: true,
            scrollCollapse: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [
                [0, 'desc']
            ],
            columns: [
                { width: '100px' },
                { width: '180px' },
                { width: '300px' },
                { width: '250px' },
                { width: '150px' },
                { width: '76px', orderable: false, searchable: false }
            ],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                emptyTable: emptyMessage,
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ surat tugas",
                paginate: {
                    next: "Berikutnya",
                    previous: "Sebelumnya"
                }
            },
            initComplete: function() {
                const dt = this.api();
                setTimeout(function() {
                    dt.columns.adjust();
                }, 50);
            }
        });

        $(window).on('resize', function() {
            table.columns.adjust();
        });

        table.on('draw.dt', function() {
            table.columns.adjust();
        });

        bindSuratTugasExportButtons(table, title);
    }

    function bindSuratTugasExportButtons(table, title) {
        $('#draftSuratTugasExportExcel').on('click', function() {
            exportSuratTugasExcel(table, title);
        });

        $('#draftSuratTugasExportPdf').on('click', function() {
            exportSuratTugasPdf(table, title);
        });
    }

    function exportSuratTugasExcel(table, title) {
        const html = buildSuratTugasExportTable(table, title);
        const blob = new Blob(['\ufeff' + html], { type: 'application/vnd.ms-excel' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = title.replace(/\s+/g, '-').toLowerCase() + '.xls';
        link.click();
        URL.revokeObjectURL(link.href);
    }

    function exportSuratTugasPdf(table, title) {
        const win = window.open('', '_blank');
        if (!win) return;
        win.document.write('<html><head><title>' + title + '</title><style>body{font-family:Arial,sans-serif;font-size:12px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #444;padding:6px;text-align:left}th{background:#f2f2f2}h3{text-align:center}</style></head><body>' + buildSuratTugasExportTable(table, title) + '</body></html>');
        win.document.close();
        win.focus();
        win.print();
    }

    function buildSuratTugasExportTable(table, title) {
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
</script>
@endpush
