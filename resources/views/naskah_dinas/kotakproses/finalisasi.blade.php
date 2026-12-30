@extends('layouts.app')

@section('title', 'SIPADI SHS - Finalisasi Nota Dinas')

@push('styles')
<style>
    .card { overflow: hidden !important; }
    .card-body { overflow: hidden !important; max-width: 100% !important; padding: 1.25rem; }

    #tableNdPenandatangan_wrapper { width: 100% !important; max-width: 100% !important; }
    #tableNdPenandatangan_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0.5rem;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #tableNdPenandatangan,
    #tableNdPenandatangan_wrapper table,
    #tableNdPenandatangan_wrapper .dataTables_scrollHeadInner,
    #tableNdPenandatangan_wrapper .dataTables_scrollHeadInner table,
    #tableNdPenandatangan_wrapper .dataTables_scrollBody table {
        width: 100% !important;
        min-width: 920px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-bottom: 0 !important;
    }

    #tableNdPenandatangan thead th,
    #tableNdPenandatangan_wrapper .dataTables_scrollHead thead th {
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

    #tableNdPenandatangan tbody td {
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

    .memo-penandatangan-col-date { width: 64px !important; min-width: 64px !important; max-width: 64px !important; text-align: center; white-space: nowrap !important; }
    .memo-penandatangan-col-from { width: 200px !important; min-width: 200px !important; }
    .memo-penandatangan-col-subject { width: 270px !important; min-width: 270px !important; }
    .memo-penandatangan-col-target { width: 195px !important; min-width: 195px !important; }
    .memo-penandatangan-col-status { width: 160px !important; min-width: 160px !important; }
    .memo-penandatangan-col-status .badge { white-space: normal !important; text-align: left; line-height: 1.3; display: inline-block; max-width: 100%; }
    .memo-penandatangan-col-action { width: 68px !important; min-width: 68px !important; max-width: 68px !important; text-align: center !important; white-space: nowrap !important; }
    .memo-date-stack { display: inline-block; line-height: 1.15; white-space: normal; font-size: 0.8125rem; }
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
                    <li class="breadcrumb-item active">Finalisasi</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header card-header-bumn">
                <h3 class="card-title mb-0">Daftar Persetujuan Penandatangan</h3>
                <div class="card-tools ml-auto d-inline-flex align-items-center">
                    <button type="button" id="penandatanganNdExportExcel" class="btn btn-success btn-sm mr-1">
                        <i class="fas fa-file-excel mr-1"></i>Export Excel
                    </button>
                    <button type="button" id="penandatanganNdExportPdf" class="btn btn-danger btn-sm">
                        <i class="fas fa-file-pdf mr-1"></i>Export PDF
                    </button>
                </div>
            </div>
            <div class="card-body">
                <table id="tableNdPenandatangan" class="table table-bordered table-striped table-sm">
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
                        @foreach ($rows as $row)
                            @php
                                $dok = $row->dokumen;
                                $tgl = $dok?->tanggal_dokumen ?? $dok?->tanggal_draft ?? $dok?->created_at;
                                $rowOrder = $tgl ? \Carbon\Carbon::parse($tgl)->format('Y-m-d') : '';
                                $pembuatLabel = $dok?->pembuatAssignment?->displayJabatanLabel()
                                    . ($dok?->pembuat?->nama_karyawan ? ' - ' . $dok->pembuat->nama_karyawan : '');
                                $kepadaList = collect($dok?->penerima ?? [])->where('tipe', 'kepada')->values();
                            @endphp
                            <tr>
                                <td class="memo-penandatangan-col-date" data-order="{{ $rowOrder }}">
                                    <span class="memo-date-stack">
                                        {{ $tgl ? \Carbon\Carbon::parse($tgl)->format('d-m-') : '-' }}<br>
                                        {{ $tgl ? \Carbon\Carbon::parse($tgl)->format('Y') : '' }}
                                    </span>
                                </td>
                                <td class="memo-penandatangan-col-from">
                                    <span>{{ trim($pembuatLabel, ' -') ?: '-' }}</span>
                                </td>
                                <td class="memo-penandatangan-col-subject">
                                    <div>{{ $dok?->perihal ?? '-' }}</div>
                                </td>
                                <td class="memo-penandatangan-col-target">
                                    @forelse ($kepadaList->take(3) as $tujuan)
                                        <div>{{ $loop->iteration }}. {{ $tujuan->nama_custom ?: ($tujuan->jabatan_snapshot ?: ($tujuan->assignment?->displayJabatanLabel() ?? '-')) }}</div>
                                    @empty
                                        <span class="text-muted">-</span>
                                    @endforelse
                                    @if ($kepadaList->count() > 3)
                                        <div class="text-muted">+{{ $kepadaList->count() - 3 }} lainnya</div>
                                    @endif
                                </td>
                                <td class="memo-penandatangan-col-status">
                                    <span class="badge badge-primary">Menunggu TTE</span>
                                </td>
                                <td class="text-center memo-penandatangan-col-action">
                                    <a href="{{ route('naskah-dinas.kotakproses.show', $dok?->id_dokumen ?? 0) }}"
                                        class="btn btn-info btn-sm" title="Detail & Tanda Tangan">
                                        <i class="fas fa-eye"></i>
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
    const table = $('#tableNdPenandatangan').DataTable({
        serverSide: false,
        processing: false,
        responsive: false,
        autoWidth: false,
        scrollX: true,
        scrollCollapse: true,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'desc']],
        columnDefs: [{ targets: [5], orderable: false, searchable: false }],
        language: {
            emptyTable: "Belum ada nota dinas menunggu tanda tangan",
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
        $('#tableNdPenandatangan thead th').each(function(index) {
            if (index < $('#tableNdPenandatangan thead th').length - 1) headers.push($(this).text().trim());
        });
        let html = '<h3>' + title + '</h3><table border="1"><thead><tr>';
        headers.forEach(function(h) { html += '<th>' + h + '</th>'; });
        html += '</tr></thead><tbody>';
        $('#tableNdPenandatangan tbody tr').each(function() {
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

    $('#penandatanganNdExportExcel').on('click', function() {
        const blob = new Blob(['\ufeff' + buildExportHtml('Finalisasi Penandatangan Nota Dinas')], { type: 'application/vnd.ms-excel' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'finalisasi-nota-dinas.xls';
        link.click();
        URL.revokeObjectURL(link.href);
    });

    $('#penandatanganNdExportPdf').on('click', function() {
        const win = window.open('', '_blank');
        if (!win) return;
        win.document.write('<html><head><title>Finalisasi Penandatangan Nota Dinas</title><style>body{font-family:Arial,sans-serif;font-size:12px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #444;padding:6px;text-align:left}th{background:#f2f2f2}h3{text-align:center}</style></head><body>' + buildExportHtml('Finalisasi Penandatangan Nota Dinas') + '</body></html>');
        win.document.close();
        win.focus();
        win.print();
    });
});
</script>
@endpush
