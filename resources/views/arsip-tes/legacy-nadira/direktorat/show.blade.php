@extends('layouts.app')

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
    </style>
@endpush

@section('content')
    <div class="container-fluid">
        <div class="card card-outline mb-3" style="border-top: 4px solid #84C725;">
            <div class="card-header card-header-bumn d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title mb-2 mb-md-0">Arsip Legacy Nadira - Direktorat {{ $direktoratNama }}</h3>
                <div class="ml-auto d-flex align-items-center flex-wrap">
                    <select id="filterTahunLegacy" class="form-control form-control-sm mb-2 mb-sm-0"
                        style="width: 140px; margin-right: 8px;">
                        <option>Tahun</option>
                        <option>2023</option>
                        <option>2022</option>
                        <option>2021</option>
                    </select>
                    <select id="filterJenisLegacy" class="form-control form-control-sm mb-2 mb-sm-0" style="width: 200px;">
                        <option>Jenis Dokumen</option>
                        <option>Memo</option>
                        <option>SK Internal</option>
                        <option>SK External</option>
                        <option>Surat Masuk</option>
                    </select>
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-6 col-md col-lg mb-2">
                        <div class="summary-box">
                            <div class="summary-label">Total Legacy</div>
                            <div class="summary-value">{{ $summary['total_legacy'] }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md col-lg mb-2">
                        <div class="summary-box">
                            <div class="summary-label">Memo</div>
                            <div class="summary-value">{{ $summary['memo'] }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md col-lg mb-2">
                        <div class="summary-box">
                            <div class="summary-label">SK Internal</div>
                            <div class="summary-value">{{ $summary['sk_internal'] }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md col-lg mb-2">
                        <div class="summary-box">
                            <div class="summary-label">SK External</div>
                            <div class="summary-value">{{ $summary['sk_external'] }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md col-lg mb-2">
                        <div class="summary-box">
                            <div class="summary-label">Surat Masuk</div>
                            <div class="summary-value">{{ $summary['surat_masuk'] }}</div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="tableArsipLegacyNadira" class="table table-bordered table-hover table-sm">
                        <thead class="thead-light">
                            <tr>
                                <th>No</th>
                                <th>Jenis</th>
                                <th>Nomor Dokumen</th>
                                <th>Perihal</th>
                                <th>Tanggal</th>
                                <th>Penandatangan</th>
                                <th>Source</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $row['jenis'] }}</td>
                                    <td>{{ $row['nomor'] }}</td>
                                    <td>{{ $row['perihal'] }}</td>
                                    <td>{{ $row['tanggal'] }}</td>
                                    <td>{{ $row['penandatangan'] }}</td>
                                    <td>{{ $row['source'] }}</td>
                                    <td class="text-nowrap">
                                        <button class="btn btn-xs mr-1" style="background-color: #0067AC; border-color: #0067AC; color: #fff;"
                                            type="button">Preview</button>
                                        <button class="btn btn-xs btn-outline-secondary" type="button">Download</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <a href="{{ route('arsip-tes.legacy-nadira') }}" class="btn btn-sm mt-2"
                    style="background-color: #0067AC; border-color: #0067AC; color: #fff;">Kembali</a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            var toolbar = $('<div class="row align-items-center mb-2"></div>');
            var left = $('<div class="col-md-6 mb-2 mb-md-0"></div>');
            var right = $('<div class="col-md-6 d-flex justify-content-md-end"></div>');

            toolbar.append(left, right);
            toolbar.insertBefore('#tableArsipLegacyNadira');

            var tableLegacy = $('#tableArsipLegacyNadira').DataTable({
                responsive: false,
                autoWidth: false,
                scrollX: true,
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                ordering: true,
                searching: true,
                paging: true,
                info: true,
                columnDefs: [{
                    targets: -1,
                    orderable: false
                }]
            });

            left.append($('#tableArsipLegacyNadira_length'));
            right.append($('#tableArsipLegacyNadira_filter'));

            $.fn.dataTable.ext.search.push(function(settings, data) {
                if (settings.nTable.id !== 'tableArsipLegacyNadira') {
                    return true;
                }

                var selectedYear = $('#filterTahunLegacy').val();
                var selectedJenis = $('#filterJenisLegacy').val();
                var jenis = data[1] || '';
                var tanggal = data[4] || '';

                var yearMatch = selectedYear === 'Tahun' || tanggal.indexOf(selectedYear) !== -1;
                var jenisMatch = selectedJenis === 'Jenis Dokumen' || jenis === selectedJenis;

                return yearMatch && jenisMatch;
            });

            $('#filterTahunLegacy, #filterJenisLegacy').on('change', function() {
                tableLegacy.draw();
            });
        });
    </script>
@endpush
