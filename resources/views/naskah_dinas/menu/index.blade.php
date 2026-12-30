@extends('layouts.app')

@section('title', 'SIPADI SHS - ' . $title)

@push('styles')
<style>
    .card { overflow: hidden !important; }
    .card-body { overflow: hidden !important; max-width: 100% !important; padding: 1.25rem; }

    #ndMenuTable_wrapper { width: 100% !important; max-width: 100% !important; }
    #ndMenuTable_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0.5rem;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #ndMenuTable,
    #ndMenuTable_wrapper table,
    #ndMenuTable_wrapper .dataTables_scrollHeadInner,
    #ndMenuTable_wrapper .dataTables_scrollHeadInner table,
    #ndMenuTable_wrapper .dataTables_scrollBody table {
        width: 100% !important;
        min-width: 900px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-bottom: 0 !important;
    }

    #ndMenuTable thead th,
    #ndMenuTable_wrapper .dataTables_scrollHead thead th {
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

    #ndMenuTable tbody td {
        color: #495057;
        font-size: 0.875rem;
        vertical-align: top;
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        padding: 0.6rem 0.55rem !important;
        box-sizing: border-box;
    }

    .nd-col-date { width: 72px !important; min-width: 72px !important; text-align: center; white-space: nowrap !important; }
    .nd-col-number { width: 185px !important; min-width: 185px !important; }
    .nd-col-from { width: 180px !important; min-width: 180px !important; }
    .nd-col-subject { width: 220px !important; min-width: 220px !important; }
    .nd-col-party { width: 190px !important; min-width: 190px !important; }
    .nd-col-action { width: 112px !important; min-width: 112px !important; text-align: center !important; white-space: nowrap !important; }
</style>
@endpush

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>{{ $title }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Nota Dinas</li>
                    <li class="breadcrumb-item active">{{ ucfirst($mode) }}</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header card-header-bumn">
                <h3 class="card-title mb-0">Daftar {{ $title }}</h3>
                <div class="card-tools ml-auto d-inline-flex align-items-center" style="gap: 6px;">
                    <button type="button" id="ndMenuExportExcel" class="btn btn-success btn-sm font-weight-bold">
                        <i class="fas fa-file-excel mr-1"></i> Export Excel
                    </button>
                    <a href="{{ route('naskah-dinas.kotakproses.status.export.zip', array_merge(request()->query(), ['status' => 'selesai'])) }}" class="btn btn-primary btn-sm font-weight-bold">
                        <i class="fas fa-file-archive mr-1"></i> Download Rekap ZIP
                    </a>
                    <button type="button" id="ndMenuExportPdf" class="btn btn-danger btn-sm font-weight-bold">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF
                    </button>
                </div>
            </div>
            <div class="card-body">
                {{-- Filter Jenis Naskah & Tanggal --}}
                <form method="GET" action="{{ url()->current() }}" class="bg-light border rounded p-3 mb-3">
                    <div class="row align-items-end">
                        <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Status</label>
                            <select name="status" class="form-control form-control-sm">
                                <option value="">-- Semua --</option>
                                <option value="belum_dibaca" @selected($filterStatus === 'belum_dibaca')>Belum Dibaca</option>
                                <option value="sudah_dibaca" @selected($filterStatus === 'sudah_dibaca')>Sudah Dibaca</option>
                                <option value="belum_disposisi" @selected($filterStatus === 'belum_disposisi')>Belum Didisposisikan</option>
                                <option value="sudah_disposisi" @selected($filterStatus === 'sudah_disposisi')>Sudah Didisposisikan</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Tanggal Dari</label>
                            <input type="date" name="tanggal_dari" value="{{ $filterTanggalDari }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Tanggal Sampai</label>
                            <input type="date" name="tanggal_sampai" value="{{ $filterTanggalSampai }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3 col-sm-6 d-flex" style="gap: 6px;">
                            <button type="submit" class="btn btn-info btn-sm flex-grow-1 font-weight-bold"><i class="fas fa-filter mr-1"></i>Terapkan</button>
                            <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        </div>
                    </div>
                </form>

                <table id="ndMenuTable" class="table table-bordered table-hover table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th class="nd-col-date">Tgl</th>
                            <th class="nd-col-number">No. Naskah</th>
                            <th class="nd-col-from">Dari</th>
                            <th class="nd-col-subject">Perihal</th>
                            <th class="nd-col-party">Kepada</th>
                            <th class="text-center nd-col-action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php
                                $tgl = $row->tanggal_dokumen ?? $row->created_at;
                                $rowOrder = $tgl ? \Carbon\Carbon::parse($tgl)->format('Y-m-d') : '';
                                $isUnread = false;
                                if (in_array($mode, ['masuk', 'tembusan'], true) && ! empty($allowedAssignmentIds)) {
                                    $targetTipe = $mode === 'masuk' ? 'kepada' : 'tembusan';
                                    $isUnread = $row->penerima
                                        ->where('tipe', $targetTipe)
                                        ->whereIn('assignment_id', $allowedAssignmentIds)
                                        ->whereNull('dilihat_at')
                                        ->isNotEmpty();
                                }
                                $userDispList = $row->relationLoaded('disposisi')
                                    ? $row->disposisi
                                    : $row->disposisi()->get();
                                $expectedSumber = $mode === 'tembusan'
                                    ? \App\Models\DokumenNaskah\DokumenNaskahDisposisi::SUMBER_TEMBUSAN
                                    : \App\Models\DokumenNaskah\DokumenNaskahDisposisi::SUMBER_MASUK;
                                $hasDisposisi = $userDispList
                                    ->where('status', \App\Models\DokumenNaskah\DokumenNaskahDisposisi::STATUS_AKTIF)
                                    ->where('sumber', $expectedSumber)
                                    ->contains(static fn ($d) => (int) $d->dibuat_oleh === (int) auth()->id()
                                        || (! empty($allowedAssignmentIds) && in_array((int) $d->assignment_id, $allowedAssignmentIds, true)));
                                $dariLabel = $row->penandatanganAssignment?->displayJabatanLabel() ?? '-';
                                $kepadaList = $row->penerima->where('tipe', 'kepada')->values();
                            @endphp
                            <tr>
                                <td class="nd-col-date" data-order="{{ $rowOrder }}">
                                    {{ $tgl ? \Carbon\Carbon::parse($tgl)->format('d-m-') : '-' }}<br>
                                    {{ $tgl ? \Carbon\Carbon::parse($tgl)->format('Y') : '' }}
                                </td>
                                <td class="nd-col-number">
                                    {{ $row->nomor_dokumen ?: '-' }}
                                </td>
                                <td class="nd-col-from">
                                    {{ $dariLabel }}
                                </td>
                                <td class="nd-col-subject">
                                    {{ $row->perihal }}
                                </td>
                                <td class="nd-col-party">
                                    @forelse ($kepadaList->take(3) as $p)
                                        <div>{{ $loop->iteration }}. {{ $p->nama_custom ?: ($p->jabatan_snapshot ?: ($p->assignment?->displayJabatanLabel() ?? '-')) }}</div>
                                    @empty
                                        <span class="text-muted">-</span>
                                    @endforelse
                                    @if ($kepadaList->count() > 3)
                                        <div class="text-muted small">+{{ $kepadaList->count() - 3 }} lainnya</div>
                                    @endif
                                </td>
                                <td class="text-center nd-col-action">
                                    <div class="d-flex justify-content-center" style="gap: 4px;">
                                        <a href="{{ route('naskah-dinas.kotakproses.show', ['id' => $row->id_dokumen, 'from' => $mode]) }}"
                                            class="btn {{ $isUnread ? 'btn-danger' : 'btn-success' }} btn-sm"
                                            title="{{ $isUnread ? 'Lihat Detail (Belum Dibaca)' : 'Lihat Detail (Sudah Dibaca)' }}">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if (in_array($mode, ['masuk', 'tembusan'], true))
                                            @if ($hasDisposisi)
                                                <button type="button"
                                                    class="btn btn-success btn-sm"
                                                    data-toggle="modal"
                                                    data-target="#modalSudahDisposisiNd"
                                                    title="Sudah Didisposisikan">
                                                    <i class="fas fa-share-square"></i>
                                                </button>
                                            @else
                                                <a href="{{ route('naskah-dinas.disposisi.create', ['id' => $row->id_dokumen, 'from' => $mode]) }}"
                                                    class="btn btn-danger btn-sm"
                                                    title="Buat Disposisi">
                                                    <i class="fas fa-share-square"></i>
                                                </a>
                                            @endif
                                        @endif
                                        <a href="{{ route('naskah-dinas.kotakproses.cetak', $row->id_dokumen) }}" target="_blank"
                                            class="btn btn-outline-primary btn-sm" title="Download PDF">
                                            <i class="fas fa-download"></i>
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

<div class="modal fade" id="modalSudahDisposisiNd" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="fas fa-info-circle mr-1"></i> Informasi Disposisi</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                Maaf, Anda sebelumnya sudah membuat disposisi. Silakan klik <strong>Detail</strong> dan lihat pada tab <strong>Riwayat Disposisi</strong>.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    const table = $('#ndMenuTable').DataTable({
        serverSide: false,
        processing: false,
        responsive: false,
        autoWidth: false,
        scrollX: true,
        scrollCollapse: true,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [],
        columnDefs: [{ targets: [5], orderable: false, searchable: false }],
        language: {
            emptyTable: "Belum ada data {{ strtolower($title) }}",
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
        $('#ndMenuTable thead th').each(function(index) {
            if (index < $('#ndMenuTable thead th').length - 1) headers.push($(this).text().trim());
        });
        let html = '<h3>' + title + '</h3><table border="1"><thead><tr>';
        headers.forEach(function(h) { html += '<th>' + h + '</th>'; });
        html += '</tr></thead><tbody>';
        $('#ndMenuTable tbody tr').each(function() {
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

    $('#ndMenuExportExcel').on('click', function() {
        const blob = new Blob(['\ufeff' + buildExportHtml(@json($title))], { type: 'application/vnd.ms-excel' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = @json(str()->slug($title) . '.xls');
        link.click();
        URL.revokeObjectURL(link.href);
    });

    $('#ndMenuExportPdf').on('click', function() {
        const win = window.open('', '_blank');
        if (!win) return;
        win.document.write('<html><head><title>' + @json($title) + '</title><style>body{font-family:Arial,sans-serif;font-size:12px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #444;padding:6px;text-align:left}th{background:#f2f2f2}h3{text-align:center}</style></head><body>' + buildExportHtml(@json($title)) + '</body></html>');
        win.document.close();
        win.focus();
        win.print();
    });
});
</script>
@endpush
