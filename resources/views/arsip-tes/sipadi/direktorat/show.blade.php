@extends('layouts.app')

@php($arsipSipadiRouteBase = request()->routeIs('arsip.sipadi*') ? 'arsip.sipadi' : 'arsip-tes.sipadi')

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
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="card card-outline mb-3" style="border-top: 4px solid #84C725;">
        <div class="card-header card-header-bumn d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title mb-2 mb-md-0">Arsip SIPADI - Direktorat {{ $direktoratNama }}</h3>
            <div class="ml-auto d-flex align-items-center flex-wrap">
                <select id="filterTahunSipadi" class="form-control form-control-sm mb-2 mb-sm-0"
                    style="width: 140px; margin-right: 8px;">
                    <option value="">All Tahun</option>
                    @foreach (($tahunOptions ?? []) as $tahun)
                    <option>{{ $tahun }}</option>
                    @endforeach
                </select>
                <select id="filterJenisSipadi" class="form-control form-control-sm mb-2 mb-sm-0" style="width: 200px;">
                    <option value="">All Dokumen</option>
                    <option>Surat Masuk</option>
                    <option>Surat Keluar</option>
                    <option>Memorandum</option>
                </select>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-6 col-md col-lg mb-2">
                    <div class="summary-box">
                        <div class="summary-label">Total Dokumen</div>
                        <div class="summary-value">{{ $summary['total_dokumen'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-md col-lg mb-2">
                    <div class="summary-box">
                        <div class="summary-label">Surat Masuk</div>
                        <div class="summary-value">{{ $summary['surat_masuk'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-md col-lg mb-2">
                    <div class="summary-box">
                        <div class="summary-label">Surat Keluar</div>
                        <div class="summary-value">{{ $summary['surat_keluar'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-md col-lg mb-2">
                    <div class="summary-box">
                        <div class="summary-label">Memorandum</div>
                        <div class="summary-value">{{ $summary['memorandum'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-md col-lg mb-2">
                    <div class="summary-box">
                        <div class="summary-label">Tahun</div>
                        <div class="summary-value">{{ $summary['tahun'] }}</div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table id="tableArsipSipadi" class="table table-bordered table-hover table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>No</th>
                            <th>Modul</th>
                            <th>No. Dokumen</th>
                            <th>Perihal</th>
                            <th>Tgl Dok.</th>
                            <th>Tgl Arsip</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $row['jenis'] }}</td>
                            <td>{{ $row['nomor'] }}</td>
                            <td>{{ $row['perihal'] }}</td>
                            <td>{{ $row['tanggal_dokumen'] }}</td>
                            <td>{{ $row['tanggal_arsip'] }}</td>
                                    <td>{{ $row['status'] === 'archived_locked' ? 'Locked' : $row['status'] }}</td>
                            <td class="text-nowrap">
                                @if (!empty($row['file_id']))
                                <button type="button" class="btn btn-xs btn-open-arsip-password"
                                    style="background-color: #0067AC; border-color: #0067AC; color: #fff;"
                                    data-preview-url="{{ route($arsipSipadiRouteBase . '.file.preview', ['file' => $row['file_id']]) }}"
                                    data-download-url="{{ route($arsipSipadiRouteBase . '.file.download', ['file' => $row['file_id']]) }}"
                                    data-modul="{{ $row['jenis'] }}" data-nomor="{{ $row['nomor'] }}"
                                    data-perihal="{{ $row['perihal'] }}" data-tgl-dok="{{ $row['tanggal_dokumen'] }}"
                                    data-tgl-arsip="{{ $row['tanggal_arsip'] }}"
                                    data-status="{{ $row['status'] }}">Lihat</button>
                                @else
                                <span class="badge badge-secondary">File belum tersedia</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr class="js-arsip-empty-row">
                            <td colspan="8" class="text-center">Tidak ada arsip yang dapat dilihat.</td>
                        </tr>
                        @endforelse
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
                        style="background-color: #0067AC; border-color: #0067AC; color: #fff;">Preview</button>
                    <button type="submit" id="btnSubmitDownload" class="btn btn-outline-secondary">Download</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var $arsipTableBody = $('#tableArsipSipadi tbody');
    var hasEmptyStateRow = $arsipTableBody.find('tr.js-arsip-empty-row').length > 0;

    if (hasEmptyStateRow) {
        $arsipTableBody.empty();
    }

    var toolbar = $('<div class="row align-items-center mb-2"></div>');
    var left = $('<div class="col-md-6 mb-2 mb-md-0"></div>');
    var right = $('<div class="col-md-6 d-flex justify-content-md-end"></div>');

    toolbar.append(left, right);
    toolbar.insertBefore('#tableArsipSipadi');

    var tableSipadi = $('#tableArsipSipadi').DataTable({
        responsive: false,
        autoWidth: false,
        scrollX: true,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        ordering: true,
        searching: true,
        paging: true,
        info: true,
        language: {
            emptyTable: 'Tidak ada arsip yang dapat dilihat.',
            zeroRecords: 'Tidak ada arsip yang dapat dilihat.'
        },
        columnDefs: [{
            targets: -1,
            orderable: false
        }]
    });

    left.append($('#tableArsipSipadi_length'));
    right.append($('#tableArsipSipadi_filter'));

    $.fn.dataTable.ext.search.push(function(settings, data) {
        if (settings.nTable.id !== 'tableArsipSipadi') {
            return true;
        }

        var selectedYear = $('#filterTahunSipadi').val();
        var selectedJenis = $('#filterJenisSipadi').val();
        var jenis = data[1] || '';
        var tanggal = data[4] || '';

        var yearMatch = !selectedYear || tanggal.indexOf(selectedYear) !== -1;
        var jenisMatch = !selectedJenis || jenis === selectedJenis;

        return yearMatch && jenisMatch;
    });

    $('#filterTahunSipadi, #filterJenisSipadi').on('change', function() {
        tableSipadi.draw();
    });

    $(document).on('click', '.btn-open-arsip-password', function() {
        var previewUrl = $(this).data('preview-url');
        var downloadUrl = $(this).data('download-url');

        $('#formArsipPassword').attr('action', previewUrl);
        $('#formArsipPassword').data('preview-url', previewUrl);
        $('#formArsipPassword').data('download-url', downloadUrl);
        $('#modalArsipPasswordLabel').text('Detail Arsip');
        $('#arsipInfoModul').text($(this).data('modul') || '-');
        $('#arsipInfoNomor').text($(this).data('nomor') || '-');
        $('#arsipInfoPerihal').text($(this).data('perihal') || '-');
        $('#arsipInfoTglDok').text($(this).data('tgl-dok') || '-');
        $('#arsipInfoTglArsip').text($(this).data('tgl-arsip') || '-');
                var statusRaw = ($(this).data('status') || '').toString();
                var statusText = statusRaw === 'archived_locked' ? 'Locked' : (statusRaw || '-');
        var badgeClass = statusRaw === 'archived_locked' ? 'badge badge-success' :
            'badge badge-secondary';
        $('#arsipInfoStatusBadge').attr('class', badgeClass).text(statusText);
        $('#arsipActionPassword').val('');
        $('#modalArsipPassword').modal('show');
    });

    $('#btnSubmitPreview').on('click', function() {
        $('#formArsipPassword').attr('action', $('#formArsipPassword').data('preview-url'));
    });

    $('#btnSubmitDownload').on('click', function() {
        $('#formArsipPassword').attr('action', $('#formArsipPassword').data('download-url'));
    });
});
</script>
@endpush
