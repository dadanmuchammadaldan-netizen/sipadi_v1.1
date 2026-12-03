@extends('layouts.app')

@php($arsipSipadiRouteBase = request()->routeIs('arsip.sipadi*') ? 'arsip.sipadi' : 'arsip-tes.sipadi')
@php($defaultYearValue = (string) ($defaultYear ?? now()->year))
@php($tahunOptionValues = collect($tahunOptions ?? [])->map(fn ($tahun) => (string) $tahun)->all())
@php($showDefaultYearOption = !in_array($defaultYearValue, $tahunOptionValues, true))
@php($displaySummary = $initialSummary ?? $summary)

@push('styles')
<style>
.summary-box {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 10px 12px;
    background: #f8fafc;
    height: 100%;
}

.summary-label {
    font-size: 12px;
    color: #6c757d;
    margin-bottom: 2px;
}

.summary-value {
    font-size: 18px;
    font-weight: 700;
    color: #212529;
    line-height: 1.2;
}

.dataTables_length label,
.dataTables_filter label {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 0;
}

.dataTables_length select {
    width: 80px !important;
    display: inline-block;
}

.dataTables_filter input {
    width: 220px !important;
    display: inline-block;
}

.dataTables_wrapper .row:first-child {
    align-items: center;
    margin-bottom: 12px;
}

#tableArsipSipadi {
    width: 100% !important;
    margin-bottom: 0 !important;
}

#tableArsipSipadi thead th {
    vertical-align: middle !important;
    text-align: center;
    font-size: 0.8125rem;
    font-weight: 700;
    white-space: nowrap;
    padding: 8px 6px !important;
    background-color: #f1f5f9 !important;
    color: #1e293b !important;
    border-bottom: 2px solid #cbd5e1 !important;
}

#tableArsipSipadi tbody td {
    vertical-align: middle !important;
    font-size: 0.8125rem;
    padding: 8px 6px !important;
}

#tableArsipSipadi tbody td:nth-child(1),
#tableArsipSipadi tbody td:nth-child(6),
#tableArsipSipadi tbody td:nth-child(7),
#tableArsipSipadi tbody td:nth-child(8),
#tableArsipSipadi tbody td:nth-child(9) {
    text-align: center;
}

#tableArsipSipadi tbody td:nth-child(3) {
    word-break: break-word;
    font-weight: 600;
    color: #0369a1;
}

.arsip-table-container {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.modal-arsip-header {
    background: #0067AC;
    color: #fff;
}

.modal-arsip-header .close {
    color: #fff;
    opacity: 1;
    text-shadow: none;
}

.arsip-summary-box {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #f8fafc;
    padding: 10px 12px;
}

.arsip-summary-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 4px 0;
    border-bottom: 1px dashed #e5e7eb;
}

.arsip-summary-row:last-child {
    border-bottom: 0;
}

.arsip-summary-label {
    font-size: 12px;
    color: #6c757d;
    min-width: 110px;
}

.arsip-summary-value {
    font-size: 13px;
    color: #212529;
    text-align: right;
    font-weight: 600;
}

.arsip-file-count {
    display: block;
    color: #0067AC;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 3px;
}

.arsip-module-format-label {
    display: block;
    margin-top: 2px;
    color: #6c757d;
    font-size: 13px;
    line-height: 1.2;
    font-weight: 500;
}

/* ==========================================================================
   Mobile Responsive Breakpoint (360px - 767.98px)
   Khusus mobile: Desktop/web di atas 768px tetap 100% tidak terpengaruh
   ========================================================================== */
@media (max-width: 767.98px) {
    .container-fluid {
        padding-left: 10px !important;
        padding-right: 10px !important;
    }

    /* Card List Header wrapping */
    .card-header-bumn .card-title {
        white-space: normal !important;
        word-break: break-word !important;
        line-height: 1.35 !important;
        font-size: 1.05rem !important;
    }

    /* Card Filter Mobile Stack */
    .arsip-filter-row {
        margin-left: -4px !important;
        margin-right: -4px !important;
    }

    .arsip-filter-row > .col-12,
    .arsip-filter-item {
        width: 100% !important;
        padding-left: 4px !important;
        padding-right: 4px !important;
        margin-top: 0.35rem !important;
        margin-bottom: 0.35rem !important;
    }

    .arsip-filter-field {
        flex-direction: column !important;
        align-items: stretch !important;
        width: 100% !important;
    }

    .arsip-filter-field label {
        margin-bottom: 0.3rem !important;
        margin-right: 0 !important;
        font-size: 0.8125rem !important;
        color: #495057 !important;
        text-align: left !important;
    }

    .arsip-filter-field select.form-control {
        width: 100% !important;
        min-width: 100% !important;
        min-height: 40px !important;
        height: 40px !important;
        font-size: 0.875rem !important;
        border-radius: 6px !important;
        padding: 0.375rem 0.75rem !important;
    }

    /* Custom Date Mobile: vertikal stack Mulai dan Akhir */
    .arsip-custom-date-container {
        flex-direction: column !important;
        align-items: stretch !important;
        width: 100% !important;
        gap: 0.7rem !important;
    }

    .arsip-date-field {
        flex-direction: column !important;
        align-items: stretch !important;
        width: 100% !important;
        margin-right: 0 !important;
        margin-top: 0 !important;
        margin-bottom: 0 !important;
    }

    .arsip-date-field label {
        margin-bottom: 0.3rem !important;
        margin-right: 0 !important;
        font-size: 0.8125rem !important;
        color: #495057 !important;
        text-align: left !important;
    }

    .arsip-date-field input[type="date"].form-control {
        width: 100% !important;
        min-width: 100% !important;
        min-height: 40px !important;
        height: 40px !important;
        font-size: 0.875rem !important;
        border-radius: 6px !important;
        padding: 0.375rem 0.75rem !important;
    }

    /* Reset Button Mobile */
    .arsip-filter-reset-col {
        margin-top: 0.45rem !important;
        margin-bottom: 0.25rem !important;
    }

    .arsip-btn-reset {
        min-height: 38px !important;
        height: 38px !important;
        padding: 0.4rem 1.25rem !important;
        font-size: 0.875rem !important;
        font-weight: 500 !important;
        border-radius: 6px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    /* DataTables Controls Mobile */
    .dataTables_wrapper .row:first-child {
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 0.65rem !important;
        margin-bottom: 0.75rem !important;
    }

    .dataTables_wrapper .row:first-child > div {
        width: 100% !important;
        max-width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        text-align: left !important;
    }

    /* Length control tetap sebaris: Tampilkan [10] data */
    .dataTables_length label {
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 0.45rem !important;
        font-size: 0.875rem !important;
        margin-bottom: 0 !important;
        white-space: nowrap !important;
    }

    .dataTables_length select {
        width: 72px !important;
        min-height: 38px !important;
        height: 38px !important;
        font-size: 0.875rem !important;
        border-radius: 6px !important;
        padding: 0.25rem 0.5rem !important;
    }

    /* Search control input width 100% */
    .dataTables_filter {
        width: 100% !important;
        text-align: left !important;
    }

    .dataTables_filter label {
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        width: 100% !important;
        margin-bottom: 0 !important;
        font-size: 0.875rem !important;
        gap: 0.35rem !important;
        text-align: left !important;
    }

    .dataTables_filter input {
        width: 100% !important;
        min-width: 100% !important;
        max-width: 100% !important;
        min-height: 38px !important;
        height: 38px !important;
        margin-left: 0 !important;
        font-size: 0.875rem !important;
        border-radius: 6px !important;
        padding: 0.375rem 0.75rem !important;
    }

    /* DataTables Footer & Pagination */
    .dataTables_wrapper .row:last-child {
        flex-direction: column !important;
        align-items: center !important;
        text-align: center !important;
        gap: 0.65rem !important;
        margin-top: 0.75rem !important;
    }

    .dataTables_wrapper .row:last-child > div {
        width: 100% !important;
        max-width: 100% !important;
        text-align: center !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }

    .dataTables_info {
        font-size: 0.8125rem !important;
        text-align: center !important;
        padding-top: 0 !important;
    }

    .dataTables_paginate {
        display: flex !important;
        justify-content: center !important;
        width: 100% !important;
    }

    .dataTables_paginate .pagination {
        flex-wrap: wrap !important;
        justify-content: center !important;
        gap: 3px !important;
        margin-bottom: 0 !important;
    }

    .dataTables_paginate .page-item .page-link {
        padding: 0.35rem 0.55rem !important;
        font-size: 0.8rem !important;
        min-width: 32px !important;
        text-align: center !important;
        border-radius: 4px !important;
    }
}
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="card mb-3">
        <div class="card-header card-header-bumn py-2">
            <h3 class="card-title mb-0" style="font-size: 1rem; font-weight: 600;">
                <i class="fas fa-filter mr-1"></i> Filter
            </h3>
        </div>
        <div class="card-body py-2 px-3">
            <div class="row align-items-center arsip-filter-row">
                <!-- Filter Tahun -->
                <div class="col-12 col-md-auto my-1 arsip-filter-item">
                    <div class="d-flex align-items-center arsip-filter-field">
                        <label for="filterTahunSipadi" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Tahun</label>
                        <select id="filterTahunSipadi" class="form-control form-control-sm"
                            style="min-width: 140px;" data-default-year="{{ $defaultYearValue }}">
                            <option value="">All Tahun</option>
                            @if ($showDefaultYearOption)
                            <option value="{{ $defaultYearValue }}" selected>{{ $defaultYearValue }}</option>
                            @endif
                            @foreach (($tahunOptions ?? []) as $tahun)
                            <option value="{{ $tahun }}" @selected((string) $tahun === $defaultYearValue)>{{ $tahun }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Filter Jenis Dokumen -->
                <div class="col-12 col-md-auto my-1 arsip-filter-item">
                    <div class="d-flex align-items-center arsip-filter-field">
                        <label for="filterJenisSipadi" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 95px;">Jenis Dokumen</label>
                        <select id="filterJenisSipadi" class="form-control form-control-sm" style="min-width: 170px;">
                            <option value="">All Dokumen</option>
                            <option>Surat Masuk</option>
                            <option>Surat Keluar</option>
                            <option>Memorandum</option>
                        </select>
                    </div>
                </div>

                <!-- Filter Tanggal -->
                <div class="col-12 col-md-auto my-1 arsip-filter-item">
                    <div class="d-flex align-items-center arsip-filter-field">
                        <label for="filterTanggalSipadi" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Tanggal</label>
                        <select id="filterTanggalSipadi" class="form-control form-control-sm" style="min-width: 170px;">
                            <option value="">Semua Tanggal</option>
                            <option value="today">Hari Ini</option>
                            <option value="7_days">7 Hari Terakhir</option>
                            <option value="30_days">30 Hari Terakhir</option>
                            <option value="this_month">Bulan Ini</option>
                            <option value="last_month">Bulan Lalu</option>
                            <option value="custom">Rentang Tanggal</option>
                        </select>
                    </div>
                </div>

                <!-- Rentang Tanggal Custom -->
                <div class="col-12 col-md-auto my-1 d-none arsip-custom-date-col" id="customDateRangeWrapper_arsipSipadi">
                    <div class="d-flex align-items-center flex-wrap arsip-custom-date-container">
                        <div class="d-flex align-items-center mr-md-2 my-1 arsip-date-field">
                            <label for="filterDateStart_arsipSipadi" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap">Mulai</label>
                            <input type="date" id="filterDateStart_arsipSipadi" class="form-control form-control-sm" style="width: 140px;">
                        </div>
                        <div class="d-flex align-items-center mr-md-2 my-1 arsip-date-field">
                            <label for="filterDateEnd_arsipSipadi" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap">Akhir</label>
                            <input type="date" id="filterDateEnd_arsipSipadi" class="form-control form-control-sm" style="width: 140px;">
                        </div>
                    </div>
                </div>

                <!-- Reset Filter -->
                <div class="col-12 col-md-auto my-1 arsip-filter-reset-col">
                    <button type="button" id="btnResetFilter_arsipSipadi" class="btn btn-outline-secondary btn-sm arsip-btn-reset">
                        <i class="fas fa-undo mr-1"></i> Reset
                    </button>
                </div>
            </div>
            <div id="filterDateError_arsipSipadi" class="text-danger small mt-1 d-none">
                Tanggal mulai tidak boleh lebih besar dari tanggal akhir.
            </div>
        </div>
    </div>

    <div class="card card-outline mb-3" style="border-top: 4px solid #84C725;">
        <div class="card-header card-header-bumn d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title mb-0">Arsip SIPADI - Direktorat {{ $direktoratNama }}</h3>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-6 col-md col-lg mb-2">
                    <div class="summary-box">
                        <div class="summary-label">Total Dokumen</div>
                        <div class="summary-value" id="summaryTotalDokumen">{{ $displaySummary['total_dokumen'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-md col-lg mb-2">
                    <div class="summary-box">
                        <div class="summary-label">Surat Masuk</div>
                        <div class="summary-value" id="summarySuratMasuk">{{ $displaySummary['surat_masuk'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-md col-lg mb-2">
                    <div class="summary-box">
                        <div class="summary-label">Surat Keluar</div>
                        <div class="summary-value" id="summarySuratKeluar">{{ $displaySummary['surat_keluar'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-md col-lg mb-2">
                    <div class="summary-box">
                        <div class="summary-label">Memorandum</div>
                        <div class="summary-value" id="summaryMemorandum">{{ $displaySummary['memorandum'] }}</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md col-lg mb-2">
                    <div class="summary-box">
                        <div class="summary-label">Tahun</div>
                        <div class="summary-value" id="summaryTahun">{{ $displaySummary['tahun'] }}</div>
                    </div>
                </div>
            </div>

            <div class="arsip-table-container">
                <table id="tableArsipSipadi" class="table table-bordered table-hover table-sm w-100">
                    <thead class="thead-light">
                        <tr>
                            <th>No</th>
                            <th>Modul</th>
                            <th>No. Dokumen</th>
                            <th>Perihal</th>
                            <th>Pejabat / Penandatangan</th>
                            <th>Tgl Dok.</th>
                            <th>Tgl Arsip</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (!empty($initialRows))
                            @foreach ($initialRows as $row)
                                <tr data-tahun="{{ $row['tahun'] ?? '' }}"
                                    data-modul="{{ $row['modul_key'] ?? '' }}"
                                    data-tanggal-dokumen="{{ $row['tanggal_dokumen_raw'] ?? '' }}"
                                    data-tanggal-arsip="{{ $row['tanggal_arsip_raw'] ?? '' }}">
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td>{!! $row['jenis'] ?? '' !!}</td>
                                    <td>{!! $row['nomor'] ?? '' !!}</td>
                                    <td>{!! $row['perihal'] ?? '' !!}</td>
                                    <td>{!! $row['pejabat'] ?? '' !!}</td>
                                    <td class="text-center" data-order="{{ $row['tanggal_dokumen_order'] ?? '' }}">{!! $row['tanggal_dokumen'] ?? '' !!}</td>
                                    <td class="text-center" data-order="{{ $row['tanggal_arsip_order'] ?? '' }}">{!! $row['tanggal_arsip'] ?? '' !!}</td>
                                    <td class="text-center">{!! $row['status'] ?? '' !!}</td>
                                    <td class="text-center">{!! $row['action'] ?? '' !!}</td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>

            <a href="{{ route($arsipSipadiRouteBase) }}" class="btn btn-sm mt-2"
                style="background-color: #0067AC; border-color: #0067AC; color: #fff;">Kembali</a>
        </div>
    </div>
</div>

<div class="modal fade" id="modalArsipPassword" tabindex="-1" role="dialog" aria-labelledby="modalArsipPasswordLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form id="formArsipPassword" method="POST" action="">
                @csrf
                <div class="modal-header modal-arsip-header">
                    <h5 class="modal-title" id="modalArsipPasswordLabel">Preview Arsip</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="arsip-summary-box mb-3">
                        <div class="arsip-summary-row">
                            <div class="arsip-summary-label">Modul</div>
                            <div class="arsip-summary-value" id="arsipInfoModul">-</div>
                        </div>
                        <div class="arsip-summary-row">
                            <div class="arsip-summary-label">No. Dokumen</div>
                            <div class="arsip-summary-value" id="arsipInfoNomor">-</div>
                        </div>
                        <div class="arsip-summary-row">
                            <div class="arsip-summary-label">Perihal</div>
                            <div class="arsip-summary-value" id="arsipInfoPerihal">-</div>
                        </div>
                        <div class="arsip-summary-row">
                            <div class="arsip-summary-label">Tgl Dok.</div>
                            <div class="arsip-summary-value" id="arsipInfoTglDok">-</div>
                        </div>
                        <div class="arsip-summary-row">
                            <div class="arsip-summary-label">Tgl Arsip</div>
                            <div class="arsip-summary-value" id="arsipInfoTglArsip">-</div>
                        </div>
                        <div class="arsip-summary-row">
                            <div class="arsip-summary-label">Jumlah File</div>
                            <div class="arsip-summary-value" id="arsipInfoFileCount">-</div>
                        </div>
                        <div class="arsip-summary-row" id="arsipAttachmentRow">
                            <div class="arsip-summary-label">Lampiran</div>
                            <div class="arsip-summary-value text-right">
                                <div class="d-flex align-items-center justify-content-end flex-wrap">
                                    <span id="arsipInfoAttachmentCount" class="mr-2">-</span>
                                    <button type="submit" id="btnSubmitDownloadZip" class="btn btn-sm"
                                        style="background-color: #0067AC; border-color: #0067AC; color: #fff; display: none;">
                                        Download ZIP
                                    </button>
                                </div>
                                <div id="arsipAttachmentFiles" class="mt-2"></div>
                            </div>
                        </div>
                        <div class="arsip-summary-row">
                            <div class="arsip-summary-label">Status</div>
                            <div class="arsip-summary-value"><span id="arsipInfoStatusBadge"
                                    class="badge badge-secondary">-</span></div>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="mb-1 font-weight-semibold">Verifikasi Password</label>
                        <small class="form-text text-muted mb-2">Masukkan password akun Anda untuk melanjutkan.</small>
                        <label for="arsipActionPassword">Password</label>
                        <input id="arsipActionPassword" type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary mr-auto" data-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSubmitPreview" class="btn mr-1"
                        style="background-color: #0067AC; border-color: #0067AC; color: #fff;">Preview Dokumen</button>
                    <button type="submit" id="btnSubmitDownload" class="btn btn-outline-secondary">Download Dokumen</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    function formatYearRange(years) {
        if (!years.length) {
            return '-';
        }

        years.sort();

        return years[0] === years[years.length - 1]
            ? years[0]
            : years[0] + '-' + years[years.length - 1];
    }

    function updateSummaryFromTable(table) {
        var summary = {
            total: 0,
            suratMasuk: 0,
            suratKeluar: 0,
            memorandum: 0,
            years: []
        };

        $(table.rows({ filter: 'applied' }).nodes()).each(function() {
            var jenis = ($(this).data('jenis-filter') || '').toString();
            var tahun = ($(this).data('tahun-filter') || '').toString();

            summary.total += 1;

            if (jenis === 'surat_masuk') {
                summary.suratMasuk += 1;
            } else if (jenis === 'surat_keluar') {
                summary.suratKeluar += 1;
            } else if (jenis === 'memorandum') {
                summary.memorandum += 1;
            }

            if (tahun !== '') {
                summary.years.push(tahun);
            }
        });

        $('#summaryTotalDokumen').text(summary.total);
        $('#summarySuratMasuk').text(summary.suratMasuk);
        $('#summarySuratKeluar').text(summary.suratKeluar);
        $('#summaryMemorandum').text(summary.memorandum);
        $('#summaryTahun').text(formatYearRange(summary.years));
    }

    var $arsipTableBody = $('#tableArsipSipadi tbody');
    var hasEmptyStateRow = $arsipTableBody.find('tr.js-arsip-empty-row').length > 0;

    if (hasEmptyStateRow) {
        $arsipTableBody.empty();
    }

    var tableSipadi = $('#tableArsipSipadi').DataTable({
        serverSide: false, // Instant client-side (Non-AJAX)
        processing: false,
        responsive: false,
        autoWidth: false,
        scrollX: false,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        ordering: true,
        searching: true,
        paging: true,
        info: true,
        order: [[6, 'desc']],
        columnDefs: [
            { targets: [0], width: '35px', className: 'text-center', orderable: false, searchable: false },
            { targets: [1], width: '110px' },
            { targets: [2], width: '170px' },
            { targets: [3], width: 'auto' },
            { targets: [4], width: '190px' },
            { targets: [5], width: '85px', className: 'text-center' },
            { targets: [6], width: '110px', className: 'text-center' },
            { targets: [7], width: '80px', className: 'text-center' },
            { targets: [8], width: '65px', className: 'text-center', orderable: false, searchable: false }
        ],
        language: {
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            zeroRecords: 'Tidak ada data arsip yang cocok',
            emptyTable: 'Tidak ada arsip yang dapat dilihat.',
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
        dom: '<"row align-items-center mb-2"<"col-md-6"l><"col-md-6 text-md-right"f>>rt<"row mt-2"<"col-md-6"i><"col-md-6"p>>'
    });

    // Otomatis scroll ke atas card saat ganti halaman
    tableSipadi.on('page.dt', function() {
        const cardTop = $('#tableArsipSipadi').closest('.card').offset().top - 70;
        $('html, body').animate({ scrollTop: cardTop }, 200);
    });

    function matchDateArsipSipadi(rowDateStr, period, customStart, customEnd) {
        if (!period) return true;
        if (!rowDateStr) return false;

        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        const todayStr = `${yyyy}-${mm}-${dd}`;

        if (period === 'today') {
            return rowDateStr.startsWith(todayStr);
        }

        if (period === '7_days') {
            const d7 = new Date();
            d7.setDate(d7.getDate() - 6);
            const d7Str = `${d7.getFullYear()}-${String(d7.getMonth() + 1).padStart(2, '0')}-${String(d7.getDate()).padStart(2, '0')}`;
            return rowDateStr >= d7Str && rowDateStr <= todayStr;
        }

        if (period === '30_days') {
            const d30 = new Date();
            d30.setDate(d30.getDate() - 29);
            const d30Str = `${d30.getFullYear()}-${String(d30.getMonth() + 1).padStart(2, '0')}-${String(d30.getDate()).padStart(2, '0')}`;
            return rowDateStr >= d30Str && rowDateStr <= todayStr;
        }

        if (period === 'this_month') {
            const prefix = `${yyyy}-${mm}`;
            return rowDateStr.startsWith(prefix);
        }

        if (period === 'last_month') {
            const lm = new Date(today.getFullYear(), today.getMonth() - 1, 1);
            const lmPrefix = `${lm.getFullYear()}-${String(lm.getMonth() + 1).padStart(2, '0')}`;
            return rowDateStr.startsWith(lmPrefix);
        }

        if (period === 'custom') {
            if (customStart && customEnd) {
                return rowDateStr >= customStart && rowDateStr <= customEnd;
            }
            if (customStart) {
                return rowDateStr >= customStart;
            }
            if (customEnd) {
                return rowDateStr <= customEnd;
            }
            return true;
        }

        return true;
    }

    // Client-side filtering function
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        if (settings.nTable.id !== 'tableArsipSipadi') return true;

        const row = settings.aoData[dataIndex].nTr;
        if (!row) return true;

        const tahunFilter = ($('#filterTahunSipadi').val() || '').trim();
        const jenisFilter = ($('#filterJenisSipadi').val() || '').trim().toLowerCase();
        const tanggalFilter = ($('#filterTanggalSipadi').val() || '').trim();
        const customStart = ($('#filterDateStart_arsipSipadi').val() || '').trim();
        const customEnd = ($('#filterDateEnd_arsipSipadi').val() || '').trim();

        const rowTahun = (row.getAttribute('data-tahun') || '').trim();
        const rowModul = (row.getAttribute('data-modul') || '').trim().toLowerCase();
        const rowTglDok = (row.getAttribute('data-tanggal-dokumen') || '').trim();
        const rowTglArsip = (row.getAttribute('data-tanggal-arsip') || '').trim();
        const dateForFilter = rowTglDok || rowTglArsip;

        if (tahunFilter && rowTahun && rowTahun !== tahunFilter) {
            return false;
        }

        if (jenisFilter) {
            let expectedModul = jenisFilter;
            if (jenisFilter === 'surat masuk') expectedModul = 'surat_masuk';
            else if (jenisFilter === 'surat keluar') expectedModul = 'surat_keluar';
            else expectedModul = jenisFilter.replace(/\s+/g, '_');

            if (rowModul !== expectedModul) {
                return false;
            }
        }

        if (tanggalFilter) {
            if (!matchDateArsipSipadi(dateForFilter, tanggalFilter, customStart, customEnd)) {
                return false;
            }
        }

        return true;
    });

    // Update dynamic summary metrics from filtered rows
    function updateSipadiSummaryCards() {
        let total = 0;
        let masuk = 0;
        let keluar = 0;
        let memo = 0;

        tableSipadi.rows({ search: 'applied' }).every(function() {
            const node = this.node();
            if (node) {
                total++;
                const modul = (node.getAttribute('data-modul') || '').toLowerCase();
                if (modul === 'surat_masuk') masuk++;
                else if (modul === 'surat_keluar') keluar++;
                else if (modul === 'memorandum') memo++;
            }
        });

        $('#summaryTotalDokumen').text(total.toLocaleString('id-ID'));
        $('#summarySuratMasuk').text(masuk.toLocaleString('id-ID'));
        $('#summarySuratKeluar').text(keluar.toLocaleString('id-ID'));
        $('#summaryMemorandum').text(memo.toLocaleString('id-ID'));

        const tahunVal = ($('#filterTahunSipadi').val() || '').trim();
        $('#summaryTahun').text(tahunVal || 'Semua');
    }

    tableSipadi.on('draw', function() {
        updateSipadiSummaryCards();
    });

    // Initial draw to apply initial filter (e.g. default year) & update summary
    tableSipadi.draw();

    $('#filterTahunSipadi, #filterJenisSipadi').on('change', function() {
        tableSipadi.draw();
        tableSipadi.columns.adjust();
    });

    $('#filterTanggalSipadi').on('change', function() {
        var period = $(this).val();
        $('#filterDateError_arsipSipadi').addClass('d-none');

        if (period === 'custom') {
            $('#customDateRangeWrapper_arsipSipadi').removeClass('d-none');
            var startDate = $('#filterDateStart_arsipSipadi').val();
            var endDate = $('#filterDateEnd_arsipSipadi').val();
            if (startDate && endDate) {
                if (startDate > endDate) {
                    $('#filterDateError_arsipSipadi').removeClass('d-none');
                    return;
                }
                tableSipadi.draw();
                tableSipadi.columns.adjust();
            }
        } else {
            $('#customDateRangeWrapper_arsipSipadi').addClass('d-none');
            $('#filterDateStart_arsipSipadi').val('');
            $('#filterDateEnd_arsipSipadi').val('');
            tableSipadi.draw();
            tableSipadi.columns.adjust();
        }
    });

    $('#filterDateStart_arsipSipadi, #filterDateEnd_arsipSipadi').on('change', function() {
        var startDate = $('#filterDateStart_arsipSipadi').val();
        var endDate = $('#filterDateEnd_arsipSipadi').val();
        $('#filterDateError_arsipSipadi').addClass('d-none');

        if (startDate && endDate) {
            if (startDate > endDate) {
                $('#filterDateError_arsipSipadi').removeClass('d-none');
                return;
            }
            tableSipadi.draw();
            tableSipadi.columns.adjust();
        }
    });

    $('#btnResetFilter_arsipSipadi').on('click', function() {
        $('#filterTahunSipadi').val('');
        $('#filterJenisSipadi').val('');
        $('#filterTanggalSipadi').val('');
        $('#filterDateStart_arsipSipadi').val('');
        $('#filterDateEnd_arsipSipadi').val('');
        $('#customDateRangeWrapper_arsipSipadi').addClass('d-none');
        $('#filterDateError_arsipSipadi').addClass('d-none');

        tableSipadi.search('');
        tableSipadi.draw();
        tableSipadi.columns.adjust();
    });

    function fillArchiveSummary($btn) {
        var status = ($btn.data('status') || '').toString();
        var canDownload = Number($btn.data('can-download') || 0) === 1;

        $('#arsipInfoModul').text($btn.data('modul') || '-');
        $('#arsipInfoNomor').text($btn.data('nomor') || '-');
        $('#arsipInfoPerihal').text($btn.data('perihal') || '-');
        $('#arsipInfoTglDok').text($btn.data('tgl-dok') || '-');
        $('#arsipInfoTglArsip').text($btn.data('tgl-arsip') || '-');
        var attachmentCount = Number($btn.data('attachment-count') || 0);

        $('#arsipInfoFileCount').text('1 dokumen');
        $('#arsipInfoAttachmentCount').text(attachmentCount + ' file');
        var attachmentFiles = [];
        try {
            attachmentFiles = JSON.parse($btn.attr('data-attachment-files') || '[]');
        } catch (error) {
            attachmentFiles = [];
        }
        $('#arsipAttachmentFiles').empty();
        attachmentFiles.forEach(function(file) {
            if (canDownload && file.download_url) {
                $('<button type="submit" class="btn btn-link btn-sm d-block ml-auto p-0 js-download-attachment"></button>')
                    .text('Download ' + (file.name || 'file lampiran'))
                    .data('target-url', file.download_url)
                    .appendTo('#arsipAttachmentFiles');
            } else if (file.preview_url) {
                $('<button type="submit" class="btn btn-link btn-sm d-block ml-auto p-0 js-preview-attachment text-primary"></button>')
                    .text('Preview ' + (file.name || 'file lampiran'))
                    .data('target-url', file.preview_url)
                    .appendTo('#arsipAttachmentFiles');
            } else {
                $('<span class="text-muted d-block ml-auto small"></span>')
                    .text(file.name || 'file lampiran')
                    .appendTo('#arsipAttachmentFiles');
            }
        });
        $('#arsipInfoStatusBadge')
            .text(status === 'archived_locked' ? 'Locked' : (status || '-'))
            .removeClass('badge-secondary badge-success badge-warning')
            .addClass(status === 'aktif' ? 'badge-success' : 'badge-secondary');
    }

    function openArchivePasswordModal($btn) {
        var previewUrl = $btn.data('preview-url');
        var downloadUrl = $btn.data('download-url');
        var zipUrl = $btn.data('zip-url');
        var canDownload = Number($btn.data('can-download') || 0) === 1;
        var attachmentCount = Number($btn.data('attachment-count') || 0);
        var hasZip = attachmentCount > 0 && !!zipUrl && canDownload;

        fillArchiveSummary($btn);
        $('#modalArsipPasswordLabel').text(canDownload ? 'Akses Arsip' : 'Preview Arsip');
        $('#formArsipPassword').attr('action', previewUrl);
        $('#btnSubmitPreview').data('target-url', previewUrl);
        $('#btnSubmitDownload').data('target-url', downloadUrl);
        $('#btnSubmitDownloadZip').data('target-url', zipUrl);
        $('#btnSubmitDownload').toggle(canDownload).text('Download Dokumen');
        $('#btnSubmitDownloadZip').toggle(hasZip);
        $('#arsipAttachmentRow').toggle(attachmentCount > 0);
        $('#arsipActionPassword').val('');
        $('#modalArsipPassword').modal('show');
    }

    $(document).on('click', '.btn-open-arsip-password', function() {
        openArchivePasswordModal($(this));
    });

    $('#btnSubmitPreview').on('click', function() {
        $('#formArsipPassword').attr('action', $(this).data('target-url'));
    });

    $('#btnSubmitDownload').on('click', function() {
        $('#formArsipPassword').attr('action', $(this).data('target-url'));
    });

    $('#btnSubmitDownloadZip').on('click', function() {
        $('#formArsipPassword').attr('action', $(this).data('target-url'));
    });

    $(document).on('click', '.js-download-attachment', function() {
        $('#formArsipPassword').attr('action', $(this).data('target-url'));
    });

    $(document).on('click', '.js-preview-attachment', function() {
        $('#formArsipPassword').attr('action', $(this).data('target-url'));
    });
});
</script>
@endpush
