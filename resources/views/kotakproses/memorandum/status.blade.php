@extends('layouts.app')

@section('title', 'SIPADI SHS - Status Memorandum')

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

    #tableStatus_wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }

    #tableStatus_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0.5rem;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #tableStatus_wrapper .dataTables_scrollHead,
    #tableStatus_wrapper .dataTables_scrollBody {
        width: 100% !important;
        max-width: 100% !important;
    }

    #tableStatus,
    #tableStatus_wrapper table,
    #tableStatus_wrapper .dataTables_scrollHeadInner,
    #tableStatus_wrapper .dataTables_scrollHeadInner table,
    #tableStatus_wrapper .dataTables_scrollBody table {
        width: 100% !important;
        min-width: 941px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-bottom: 0 !important;
    }

    #tableStatus thead th,
    #tableStatus_wrapper .dataTables_scrollHead thead th {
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

    #tableStatus tbody td {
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

    .memo-status-col-date {
        width: 85px !important;
        min-width: 85px !important;
        text-align: center;
        white-space: nowrap !important;
    }

    .memo-status-col-number {
        width: 190px !important;
        min-width: 190px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .memo-status-col-subject {
        width: 340px !important;
        min-width: 340px !important;
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        line-height: 1.4;
    }

    .memo-status-col-status {
        width: 250px !important;
        min-width: 250px !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    .memo-status-col-action {
        width: 76px !important;
        min-width: 76px !important;
        max-width: 76px !important;
        white-space: nowrap !important;
        text-align: center !important;
    }

    #tableStatus .memo-action-stack {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    #tableStatus .memo-date-stack {
        display: inline-block;
        line-height: 1.15;
        white-space: normal;
    }

    #tableStatus .memo-status-number,
    #tableStatus .memo-status-subject,
    #tableStatus .memo-status-meta {
        color: inherit;
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
    }

    #tableStatus .memo-status-meta {
        font-size: 0.8125rem;
    }

    #tableStatus .memo-pemeriksa-status-badge.is-approved {
        background-color: #28a745 !important;
        border-color: #28a745 !important;
        color: #ffffff !important;
    }
</style>
@endpush

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Status Memorandum</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Kotak Proses</li>
                    <li class="breadcrumb-item">Memorandum</li>
                    <li class="breadcrumb-item active">Status</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif
        <div class="card">
            <div class="card-header card-header-bumn">
                <h3 class="card-title">Daftar Status Memorandum</h3>
                <div class="card-tools ml-auto d-inline-flex align-items-center" style="gap: 6px;">
                    <a href="{{ route('memorandum.status.export.excel', request()->query()) }}" class="btn btn-success btn-sm font-weight-bold">
                        <i class="fas fa-file-excel mr-1"></i> Export Excel
                    </a>
                    <a href="{{ route('memorandum.status.export.zip', request()->query()) }}" class="btn btn-primary btn-sm font-weight-bold">
                        <i class="fas fa-file-archive mr-1"></i> Download Rekap ZIP
                    </a>
                    <button type="button" id="statusMemoExportPdf" class="btn btn-danger btn-sm">
                        <i class="fas fa-file-pdf mr-1"></i> Export PDF
                    </button>
                </div>
            </div>
            <div class="card-body">
                @include('kotakproses.components.status-filter-bar', [
                    'action' => route('memorandum.status'),
                    'filterStatus' => $filterStatus ?? '',
                    'filterTanggalDari' => $filterTanggalDari ?? '',
                    'filterTanggalSampai' => $filterTanggalSampai ?? '',
                ])
                <table id="tableStatus" class="table table-bordered table-hover table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th class="memo-status-col-date">Tgl</th>
                            <th class="memo-status-col-number">No. Memo</th>
                            <th class="memo-status-col-subject">Perihal</th>
                            <th class="memo-status-col-status">Status</th>
                            <th class="text-center memo-status-col-action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($memos as $memo)
                            @php
                                $rowStatus = (string) $memo->status_memo;
                                $rowDate = $memo->tanggal_memo?->format('Y-m-d') ?? ($memo->created_at?->format('Y-m-d') ?? '');
                                $isCancelled = in_array(strtolower($rowStatus), ['dibatalkan', 'batal', \App\Models\Memo::STATUS_BATAL, \App\Models\Memo::STATUS_FINAL_DIBATALKAN], true);

                                $badge = match ($rowStatus) {
                                    'draft' => ['Draft', 'badge-secondary'],
                                    'revisi', 'revisi_ttd' => ['Perlu Perbaikan', 'badge-danger'],
                                    'dikirim', 'menunggu_persetujuan' => ['Menunggu Persetujuan', 'badge-info'],
                                    'menunggu_ttd' => ['Menunggu Penandatanganan', 'badge-primary'],
                                    'selesai' => ['Selesai', 'badge-success'],
                                    'dibatalkan', 'batal' => ['DIBATALKAN', 'badge-danger'],
                                    default => $isCancelled ? ['DIBATALKAN', 'badge-danger'] : [$rowStatus, 'badge-light'],
                                };

                                $statusLabel = match ($rowStatus) {
                                    'draft' => 'Draft',
                                    'revisi', 'revisi_ttd' => 'Perlu Perbaikan',
                                    'dikirim', 'menunggu_persetujuan' => 'Menunggu Persetujuan',
                                    'menunggu_ttd' => 'Menunggu Penandatanganan',
                                    'selesai' => 'Selesai',
                                    'dibatalkan' => 'DIBATALKAN',
                                    'batal' => 'Batal',
                                    default => ucfirst(str_replace('_', ' ', $rowStatus)),
                                };

                                $refDate = $memo->tanggal_memo ?? $memo->created_at;
                                $pemeriksaRows = $memo->approval->where('role', 'pemeriksa')->sortBy('urutan')->values();
                                $pemeriksaUtama = $pemeriksaRows->first();
                                $pemeriksaJabatanLabel = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                    karyawan: $pemeriksaUtama?->karyawan,
                                    assignment: $pemeriksaUtama?->assignment,
                                    referenceDate: $refDate
                                );
                                $pemeriksaLabel = ($pemeriksaJabatanLabel !== '' && $pemeriksaJabatanLabel !== '-')
                                    ? $pemeriksaJabatanLabel
                                    : ($pemeriksaUtama ? ($pemeriksaUtama->assignmentDisplayLabel() ?? '-') : '-');

                                $penandatangan = $memo->approval->where('role', 'penandatangan')->first();
                                $penandatanganJabatanLabel = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                    karyawan: $memo->penandatanganKaryawan ?? $penandatangan?->karyawan,
                                    assignment: $memo->penandatanganAssignment ?? $penandatangan?->assignment,
                                    snapshotLabel: $memo->penandatangan_jabatan_snapshot ?? null,
                                    referenceDate: $refDate
                                );
                                $penandatanganLabel = ($penandatanganJabatanLabel !== '' && $penandatanganJabatanLabel !== '-')
                                    ? $penandatanganJabatanLabel
                                    : ($penandatangan?->assignmentDisplayLabel() ?? '-');
                            @endphp
                            <tr data-status="{{ $rowStatus }}" data-date="{{ $rowDate }}">
                                {{-- 1. Tanggal --}}
                                <td class="memo-status-col-date" data-order="{{ $rowDate }}">
                                    <span class="memo-date-stack">
                                        {{ $memo->tanggal_memo ? $memo->tanggal_memo->format('d-m-') : '-' }}<br>
                                        {{ $memo->tanggal_memo ? $memo->tanggal_memo->format('Y') : '-' }}
                                    </span>
                                </td>

                                {{-- 2. No. Memo --}}
                                <td class="memo-status-col-number">
                                    @if (($rowStatus === 'selesai' || ($isCancelled && $memo->nomor_memo)) && $memo->nomor_memo)
                                        <span>{{ $memo->nomor_memo }}</span>
                                    @else
                                        @php
                                            $previewNo = \App\Services\PreviewNomorMemo::makeForMemo($memo);
                                        @endphp
                                        <div class="memo-status-meta text-muted small">{{ $previewNo }}</div>
                                        <div class="memo-status-meta text-danger small">No. memo didapat setelah penandatangan menyetujui</div>
                                    @endif

                                    @if ($isCancelled)
                                        <br><span class="badge badge-danger mt-1">DIBATALKAN</span>
                                    @endif
                                </td>

                                {{-- 3. Perihal --}}
                                <td class="memo-status-col-subject">
                                    {{ $memo->perihal ?? '-' }}
                                    <span class="d-none">{{ $memo->pembuat?->nama_karyawan ?? '' }}</span>
                                </td>

                                {{-- 4. Status --}}
                                <td class="memo-status-col-status">
                                    <div class="memo-status-meta small text-muted mt-1">
                                        <div><strong>Status:</strong> <span class="badge {{ $badge[1] }}">{{ $statusLabel }}</span></div>
                                        <div class="mt-1"><strong>Pemeriksa:</strong> <span class="text-muted">{{ $pemeriksaLabel }}</span></div>
                                        <div class="mt-1"><strong>TTD:</strong> <span class="text-muted">{{ $penandatanganLabel }}</span></div>
                                    </div>
                                </td>

                                {{-- 5. Aksi --}}
                                <td class="text-center memo-status-col-action">
                                    <div class="memo-action-stack">
                                        <a href="{{ route('memorandum.status.show', $memo->id_memo) }}" class="btn btn-info btn-sm" title="Detail Memorandum">
                                            <i class="fas fa-file-alt"></i>
                                        </a>
                                        @if ($rowStatus === 'selesai')
                                            <a href="{{ route('kotakproses.memorandum.cetak', $memo->id_memo) }}" target="_blank" class="btn btn-success btn-sm" title="Download PDF">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada memorandum</td>
                            </tr>
                        @endforelse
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
    var table = $('#tableStatus').DataTable({
        serverSide: false, // NO AJAX! Instant client-side
        responsive: false,
        autoWidth: false,
        scrollX: true,
        scrollCollapse: true,
        pageLength: 10,
        lengthMenu: [10, 20, 50, 100],
        order: [
            [0, 'desc']
        ],
        language: {
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            zeroRecords: 'Tidak ada data memorandum yang cocok',
            emptyTable: 'Belum ada memorandum',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ dokumen',
            infoEmpty: 'Menampilkan 0 - 0 dari 0 dokumen',
            infoFiltered: '(difilter dari _MAX_ total dokumen)',
            paginate: {
                first: 'Awal',
                last: 'Akhir',
                next: 'Berikutnya',
                previous: 'Sebelumnya'
            }
        },
        dom: '<"row align-items-center mb-2"<"col-md-6"l><"col-md-6 text-md-right"f>>rt<"row mt-2"<"col-md-6"i><"col-md-6"p>>',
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

    // Otomatis scroll ke atas card saat klik next page / ganti halaman (HP & Desktop)
    table.on('page.dt', function() {
        const cardTop = $('#tableStatus').closest('.card').offset().top - 70;
        $('html, body').animate({ scrollTop: cardTop }, 200);
    });

    var $searchInput = $('#tableStatus_filter input[type="search"]');
    if ($searchInput.length) {
        $searchInput.attr('id', 'memorandum-search');
        $searchInput.attr('name', 'memorandum_search');
    }

    var $lengthSelect = $('#tableStatus_length select');
    if ($lengthSelect.length) {
        $lengthSelect.attr('id', 'memorandum-length');
        $lengthSelect.attr('name', 'memorandum_length');
    }

    $('#statusMemoExportPdf').on('click', function() {
        const title = 'Daftar Status Memorandum';
        const win = window.open('', '_blank');
        if (!win) return;

        const headers = [];
        $('#tableStatus thead th').each(function(index) {
            if (index < $('#tableStatus thead th').length - 1) {
                headers.push($(this).text().trim());
            }
        });

        let html = '<h3>' + title + '</h3><table border="1"><thead><tr>';
        headers.forEach(function(header) {
            html += '<th>' + header + '</th>';
        });
        html += '</tr></thead><tbody>';

        $('#tableStatus tbody tr').each(function() {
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
        html += '</tbody></table>';

        win.document.write('<html><head><title>' + title + '</title><style>body{font-family:Arial,sans-serif;font-size:12px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #444;padding:6px;text-align:left}th{background:#f2f2f2}h3{text-align:center}</style></head><body>' + html + '</body></html>');
        win.document.close();
        win.focus();
        win.print();
    });
});
</script>
@endpush
