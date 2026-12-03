@extends('layouts.app')

@section('title', 'Tembusan Memorandum')

@push('styles')
    <style>
        .tembusan-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #tembusanTable {
            width: 100% !important;
            table-layout: fixed;
            min-width: 1240px;
            margin-bottom: 0 !important;
        }

        #tembusanTable thead th,
        #tembusanTable tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem;
            color: #212529;
        }

        #tembusanTable thead th {
            font-size: 0.8rem;
            font-weight: 700;
            line-height: 1.2;
            white-space: normal;
        }

        #tembusanTable_wrapper {
            position: relative;
            width: 100% !important;
            max-width: 100% !important;
        }

        #tembusanTable_wrapper .dataTables_paginate {
            display: flex;
            justify-content: flex-end;
            padding-top: 0.25rem;
        }

        #tembusanTable_wrapper .dataTables_paginate .pagination {
            margin-bottom: 0;
        }

        #tembusanTable_wrapper .dataTables_paginate .page-link {
            padding: 0.3rem 0.65rem;
            font-size: 0.82rem;
        }

        #tembusanTable_wrapper .dataTables_info {
            font-size: 0.875rem;
            color: #495057;
            padding-top: 0.4rem;
        }

        @media (max-width: 767.98px) {
            #tembusanTable_wrapper .dataTables_length {
                width: 100% !important;
                margin-bottom: 0.35rem;
            }

            #tembusanTable_wrapper .dataTables_filter {
                width: 100% !important;
                justify-content: flex-start !important;
                margin-bottom: 0.65rem;
                text-align: left !important;
            }

            #tembusanTable_wrapper .dataTables_filter label {
                max-width: 100% !important;
            }

            #tembusanTable_wrapper .dataTables_info {
                text-align: center !important;
                font-size: 0.8rem !important;
                margin-bottom: 0.35rem;
                padding-top: 0;
            }

            #tembusanTable_wrapper .dataTables_paginate {
                justify-content: center !important;
                margin-top: 0.25rem;
            }

            #tembusanTable_wrapper .dataTables_paginate .pagination {
                flex-wrap: wrap !important;
                justify-content: center !important;
            }

            #tembusanTable_wrapper .dataTables_paginate .page-link {
                padding: 0.25rem 0.45rem !important;
                font-size: 0.74rem !important;
            }
        }

        .tembusan-list-table thead th,
        .tembusan-list-table tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem;
            color: #212529;
        }

        .tembusan-list-table thead th {
            font-size: 0.8rem;
            line-height: 1.2;
            white-space: normal;
            font-weight: 700;
        }

        .tembusan-list-table tbody td small,
        .tembusan-list-table tbody td strong,
        .tembusan-list-table tbody td b {
            font-size: 0.875rem;
            font-weight: 400;
        }

        .memo-col-date {
            width: 104px;
        }

        .memo-col-number {
            width: 210px;
        }

        .memo-col-subject {
            width: auto;
            min-width: 320px;
        }

        .memo-col-signer {
            width: 240px;
        }

        .memo-col-tujuan {
            width: 280px;
        }

        .memo-col-action {
            width: 76px;
            white-space: nowrap;
            text-align: center;
        }

        #tembusanTable .memo-text-clamp-2,
        #tembusanTable .memo-text-clamp-3 {
            display: -webkit-box;
            overflow: hidden;
            -webkit-box-orient: vertical;
            word-break: break-word;
            line-height: 1.4;
        }

        #tembusanTable .memo-text-clamp-2 {
            -webkit-line-clamp: 2;
            line-clamp: 2;
        }

        #tembusanTable .memo-text-clamp-3 {
            -webkit-line-clamp: 3;
            line-clamp: 3;
        }

        #tembusanTable tbody td:nth-child(3) {
            overflow: visible;
        }

        #tembusanTable .memo-signer-cell,
        #tembusanTable div.memo-col-signer,
        #tembusanTable td .memo-col-signer {
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
            font-size: 0.875rem;
            line-height: 1.45;
            overflow: visible !important;
            overflow-wrap: break-word !important;
            word-break: break-word !important;
            white-space: normal !important;
        }

        #tembusanTable .memo-signer-alias,
        #tembusanTable .memo-signer-cell .memo-text-clamp-2,
        #tembusanTable .memo-signer-cell .memo-signer-alias {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
            overflow: visible !important;
            white-space: normal !important;
            overflow-wrap: break-word !important;
            word-break: break-word !important;
            -webkit-line-clamp: unset !important;
            line-clamp: unset !important;
            -webkit-box-orient: initial !important;
            font-weight: 400;
            line-height: 1.4;
            color: #212529;
        }

        #tembusanTable .memo-signer-name {
            display: block;
            font-weight: 400;
            line-height: 1.4;
        }

        #tembusanTable .memo-tujuan-list {
            margin: 0;
            padding-left: 1.35rem;
            line-height: 1.4;
        }

        #tembusanTable .memo-tujuan-list li {
            margin-bottom: 8px;
            overflow-wrap: anywhere;
        }

        #tembusanTable .memo-tujuan-list li:last-child {
            margin-bottom: 0;
        }

        #tembusanTable .memo-date-text,
        #tembusanTable .memo-number-text,
        #tembusanTable .memo-subject-text {
            color: #212529;
            font-size: 0.875rem;
            font-weight: 400;
            line-height: 1.4;
        }

        #tembusanTable .memo-number-text {
            display: block !important;
            overflow: visible !important;
            white-space: normal !important;
            overflow-wrap: anywhere !important;
            word-break: break-word !important;
            -webkit-line-clamp: unset !important;
            line-clamp: unset !important;
        }

        #tembusanTable .memo-action-group {
            display: inline-flex;
            flex-direction: column;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            max-width: 100%;
        }

        #tembusanTable .memo-action-group .btn {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 32px;
        }

        .memo-tembusan-disposisi-modal-list {
            margin: 0;
            padding-left: 1.35rem;
            max-width: 100%;
            min-width: 0;
        }

        .memo-tembusan-disposisi-modal-list li {
            margin-bottom: 0.35rem;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .memo-tembusan-disposisi-modal-list li:last-child {
            margin-bottom: 0;
        }

        .memo-tembusan-disposisi-info-modal .modal-dialog {
            max-width: 560px;
        }

        .memo-tembusan-disposisi-info-modal .modal-content {
            border: 0;
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: 0 1.25rem 2.5rem rgba(15, 23, 42, 0.18);
        }

        .memo-tembusan-disposisi-info-modal .modal-header {
            padding: 1rem 1.25rem;
        }

        .memo-tembusan-disposisi-info-modal .modal-body {
            max-height: 70vh;
            overflow-y: auto;
            overflow-x: hidden;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .memo-tembusan-disposisi-more {
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .memo-tembusan-disposisi-info-modal .modal-footer {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem 1rem;
            border-top: 1px solid rgba(0, 0, 0, 0.06);
            background: rgba(248, 250, 252, 0.9);
        }

        .memo-tembusan-disposisi-info-modal .modal-footer .btn {
            min-width: 150px;
            white-space: normal;
            line-height: 1.2;
            text-align: center;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        @media (max-width: 576px) {
            .memo-tembusan-disposisi-info-modal .modal-footer {
                justify-content: stretch;
            }

            .memo-tembusan-disposisi-info-modal .modal-footer .btn {
                flex: 1 1 100%;
                min-width: 0;
            }
        }


        #tembusanTable_wrapper .dataTables_scrollHead table,
        #tembusanTable_wrapper .dataTables_scrollBody table {
            table-layout: fixed !important;
            margin: 0 !important;
        }

        #tembusanTable_wrapper .tembusan-list-table thead th,
        #tembusanTable_wrapper .tembusan-list-table tbody td {
            box-sizing: border-box;
            padding: 0.6rem 0.55rem !important;
        }

        #tembusanTable_wrapper .tembusan-list-table thead th.sorting,
        #tembusanTable_wrapper .tembusan-list-table thead th.sorting_asc,
        #tembusanTable_wrapper .tembusan-list-table thead th.sorting_desc {
            padding-left: 0.55rem !important;
            padding-right: 1.35rem !important;
            background-position: center right 0.45rem;
        }

        #tembusanTable_wrapper .memo-col-action,
        #tembusanTable_wrapper .tembusan-list-table thead th.memo-col-action,
        #tembusanTable_wrapper .tembusan-list-table tbody td.memo-col-action {
            text-align: center !important;
        }
        @media (min-width: 1280px) {
            #tembusanTable,
            #tembusanTable_wrapper table {
                min-width: 0 !important;
                width: 100% !important;
            }

            .table-responsive,
            #tembusanTable_wrapper .table-responsive,
            #tembusanTable_wrapper .dataTables_scrollBody {
                overflow-x: hidden !important;
            }

            #tembusanTable th:nth-child(1),
            #tembusanTable td:nth-child(1) { width: 7% !important; }
            #tembusanTable th:nth-child(2),
            #tembusanTable td:nth-child(2) { width: 10% !important; }
            #tembusanTable th:nth-child(3),
            #tembusanTable td:nth-child(3) { width: 20% !important; }
            #tembusanTable th:nth-child(4),
            #tembusanTable td:nth-child(4) { width: 27% !important; }
            #tembusanTable th:nth-child(5),
            #tembusanTable td:nth-child(5) { width: 26% !important; }
            #tembusanTable th:nth-child(6),
            #tembusanTable td:nth-child(6) { width: 10% !important; }

            #tembusanTable td {
                overflow-wrap: anywhere;
                white-space: normal;
            }
        }

        .tembusan-card-tools {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.4rem;
        }

        .memorandum-action-filter {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            width: auto;
        }


        .memorandum-action-filter-column {
            justify-content: center;
        }

        @media (max-width: 767.98px) {
            .memorandum-action-filter-column {
                justify-content: flex-end;
                margin-top: 0.35rem;
            }
        }
        .card-body .memorandum-action-filter label {
            margin-bottom: 0;
            color: #212529;
            font-size: 1rem;
            font-weight: 400 !important;
            line-height: 1.5;
            white-space: nowrap;
        }

        #tembusanTable_wrapper {
            width: 100% !important;
            max-width: 100% !important;
        }

        #tembusanTable_wrapper .dataTables_scroll {
            width: 100% !important;
            max-width: 100% !important;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
        }
    </style>
@endpush

@section('content')

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Tembusan Memorandum</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Memorandum</li>
                        <li class="breadcrumb-item active">Tembusan</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card mb-3">
                <div class="card-header card-header-bumn py-2">
                    <h3 class="card-title mb-0" style="font-size: 1rem; font-weight: 600;">
                        <i class="fas fa-filter mr-1"></i> Filter
                    </h3>
                </div>
                <div class="card-body py-2 px-3">
                    <div class="row align-items-center">
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="tembusanMemoActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Filter</label>
                                <select id="tembusanMemoActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
                                    <option value="">Semua</option>
                                    <option value="read:unread">Belum Dibaca</option>
                                    <option value="read:read">Sudah Dibaca</option>
                                    <option value="disposition:undone">Belum didisposisikan</option>
                                    <option value="disposition:done">Sudah didisposisikan</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="tembusanMemoDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Tanggal</label>
                                <select id="tembusanMemoDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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
                        <div class="col-12 col-md-auto my-1 d-none" id="customDateRangeWrapper_tembusanMemo">
                            <div class="d-flex align-items-center flex-wrap">
                                <div class="d-flex align-items-center mr-2 my-1">
                                    <label for="filterDateStart_tembusanMemo" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap">Mulai</label>
                                    <input type="date" id="filterDateStart_tembusanMemo" class="form-control form-control-sm" style="width: 140px;">
                                </div>
                                <div class="d-flex align-items-center mr-2 my-1">
                                    <label for="filterDateEnd_tembusanMemo" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap">Akhir</label>
                                    <input type="date" id="filterDateEnd_tembusanMemo" class="form-control form-control-sm" style="width: 140px;">
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-auto my-1">
                            <button type="button" id="btnResetFilter_tembusanMemo" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </button>
                        </div>
                    </div>
                    <div id="filterDateError_tembusanMemo" class="text-danger small mt-1 d-none">
                        Tanggal mulai tidak boleh lebih besar dari tanggal akhir.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Tembusan Memorandum</h3>
                    <div class="card-tools ml-auto">
                        <div class="tembusan-card-tools">
                            <a href="{{ route('memorandum.tembusan.export.excel') }}" class="btn btn-success btn-sm">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </a>
                            <a href="{{ route('memorandum.tembusan.export.pdf') }}" class="btn btn-danger btn-sm"
                                target="_blank">
                                <i class="fas fa-file-pdf"></i> Export PDF
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <table id="tembusanTable"
                        class="table table-bordered table-striped table-hover tembusan-list-table">
                        <thead class="thead-light">
                            <tr>
                                <th class="memo-col-date">Tgl</th>
                                <th class="memo-col-number">No. Memo</th>
                                <th class="memo-col-signer">Dari</th>
                                <th class="memo-col-subject">Perihal</th>
                                <th class="memo-col-tujuan">Kepada</th>
                                <th class="text-center memo-col-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(!empty($initialRows))
                                @foreach($initialRows as $row)
                                    <tr data-read-status="{{ $row['read_status'] ?? '' }}" data-disposition-status="{{ $row['disposition_status'] ?? '' }}" data-date="{{ $row['date_raw'] ?? '' }}">
                                        <td class="memo-col-date" data-order="{{ $row['date_raw'] ?? '' }}">{!! $row['date'] !!}</td>
                                        <td class="memo-cell-number">{!! $row['number'] !!}</td>
                                        <td class="memo-signer memo-col-signer">{!! $row['signer'] !!}</td>
                                        <td class="memo-col-subject">{!! $row['subject'] !!}</td>
                                        <td class="memo-col-tujuan">{!! $row['tujuan'] !!}</td>
                                        <td class="text-center memo-col-action">{!! $row['action'] !!}</td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    {{-- Global Modal for Lazy-Loaded Tembusan Disposisi Info & History --}}
    <div class="modal fade memo-tembusan-disposisi-info-modal" id="memoTembusanDisposisiGlobalModal" tabindex="-1"
        role="dialog" aria-labelledby="memoTembusanDisposisiGlobalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content" id="memoTembusanDisposisiGlobalModalContent">
                <!-- Content loaded via AJAX on demand -->
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            const table = $('#tembusanTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'tembusan-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                serverSide: false, // Instant client-side (Non-AJAX)
                processing: false,
                responsive: false,
                autoWidth: false,
                scrollX: false,
                order: [
                    [0, 'desc']
                ],
                pageLength: 10,
                lengthMenu: [10, 20, 50, 100],
                columnDefs: [
                    { targets: [2, 4, 5], orderable: false },
                    { targets: [5], searchable: false }
                ],
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada tembusan memorandum",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 - 0 dari 0 data",
                    infoFiltered: "(disaring dari _MAX_ total data)",
                    zeroRecords: "Tidak ditemukan memorandum yang sesuai",
                    paginate: {
                        first: "Awal",
                        last: "Akhir",
                        next: "Berikutnya",
                        previous: "Sebelumnya"
                    }
                }
            });

            // Otomatis scroll ke atas card saat ganti halaman (HP & Desktop)
            table.on('page.dt', function() {
                const cardTop = $('#tembusanTable').closest('.card').offset().top - 70;
                $('html, body').animate({ scrollTop: cardTop }, 200);
            });

            function matchDateMemo(rowDateStr, period, customStart, customEnd) {
                if (!period) return true;
                if (!rowDateStr) return false;

                const today = new Date();
                const yyyy = today.getFullYear();
                const mm = String(today.getMonth() + 1).padStart(2, '0');
                const dd = String(today.getDate()).padStart(2, '0');
                const todayStr = `${yyyy}-${mm}-${dd}`;

                if (period === 'today') {
                    return rowDateStr === todayStr;
                }

                if (period === '7_days') {
                    const past7 = new Date();
                    past7.setDate(today.getDate() - 7);
                    const past7Str = past7.getFullYear() + '-' + String(past7.getMonth() + 1).padStart(2, '0') + '-' + String(past7.getDate()).padStart(2, '0');
                    return rowDateStr >= past7Str && rowDateStr <= todayStr;
                }

                if (period === '30_days') {
                    const past30 = new Date();
                    past30.setDate(today.getDate() - 30);
                    const past30Str = past30.getFullYear() + '-' + String(past30.getMonth() + 1).padStart(2, '0') + '-' + String(past30.getDate()).padStart(2, '0');
                    return rowDateStr >= past30Str && rowDateStr <= todayStr;
                }

                if (period === 'this_month') {
                    const currentYearMonth = `${yyyy}-${mm}`;
                    return rowDateStr.startsWith(currentYearMonth);
                }

                if (period === 'last_month') {
                    const lastMonthDate = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                    const lastYear = lastMonthDate.getFullYear();
                    const lastMonth = String(lastMonthDate.getMonth() + 1).padStart(2, '0');
                    const lastYearMonth = `${lastYear}-${lastMonth}`;
                    return rowDateStr.startsWith(lastYearMonth);
                }

                if (period === 'custom') {
                    if (customStart && rowDateStr < customStart) return false;
                    if (customEnd && rowDateStr > customEnd) return false;
                    return true;
                }

                return true;
            }

            // Custom search filter client-side untuk Aksi & Tanggal
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                if (settings.nTable.id !== 'tembusanTable') {
                    return true;
                }

                const trNode = settings.aoData && settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
                let rowRead = '';
                let rowDisp = '';
                let rowDate = '';

                if (trNode) {
                    rowRead = trNode.getAttribute('data-read-status') || '';
                    rowDisp = trNode.getAttribute('data-disposition-status') || '';
                    rowDate = trNode.getAttribute('data-date') || '';
                    if (!rowDate) {
                        const dateEl = trNode.querySelector('[data-order]');
                        if (dateEl) {
                            rowDate = dateEl.getAttribute('data-order') || '';
                        }
                    }
                }

                const selectedAction = $('#tembusanMemoActionFilter').val();
                const selectedPeriod = $('#tembusanMemoDatePeriod').val();
                const customStart = $('#filterDateStart_tembusanMemo').val();
                const customEnd = $('#filterDateEnd_tembusanMemo').val();

                if (selectedAction) {
                    if (selectedAction === 'read:unread' && rowRead !== 'unread') return false;
                    if (selectedAction === 'read:read' && rowRead !== 'read') return false;
                    if (selectedAction === 'disposition:undone' && rowDisp !== 'undone') return false;
                    if (selectedAction === 'disposition:done' && rowDisp !== 'done') return false;
                }

                if (!matchDateMemo(rowDate, selectedPeriod, customStart, customEnd)) {
                    return false;
                }

                return true;
            });

            $('#tembusanMemoActionFilter').on('change', function() {
                table.draw();
                table.columns.adjust();
            });

            $('#tembusanMemoDatePeriod').on('change', function() {
                const val = $(this).val();
                $('#filterDateError_tembusanMemo').addClass('d-none');

                if (val === 'custom') {
                    $('#customDateRangeWrapper_tembusanMemo').removeClass('d-none');
                } else {
                    $('#customDateRangeWrapper_tembusanMemo').addClass('d-none');
                    $('#filterDateStart_tembusanMemo').val('').removeClass('is-invalid');
                    $('#filterDateEnd_tembusanMemo').val('').removeClass('is-invalid');
                    table.draw();
                    table.columns.adjust();
                }
            });

            $('#filterDateStart_tembusanMemo, #filterDateEnd_tembusanMemo').on('change', function() {
                const s = $('#filterDateStart_tembusanMemo').val();
                const e = $('#filterDateEnd_tembusanMemo').val();
                if (s && e && s > e) {
                    $('#filterDateError_tembusanMemo').removeClass('d-none');
                    return;
                }
                $('#filterDateError_tembusanMemo').addClass('d-none');
                table.draw();
                table.columns.adjust();
            });

            $('#btnResetFilter_tembusanMemo').on('click', function() {
                $('#tembusanMemoActionFilter').val('');
                $('#tembusanMemoDatePeriod').val('');
                $('#filterDateStart_tembusanMemo').val('').removeClass('is-invalid');
                $('#filterDateEnd_tembusanMemo').val('').removeClass('is-invalid');
                $('#customDateRangeWrapper_tembusanMemo').addClass('d-none');
                $('#filterDateError_tembusanMemo').addClass('d-none');

                table.search('').draw();
                table.columns.adjust();
            });

            // Lazy-load modal riwayat disposisi on demand via AJAX
            $(document).on('click', '.btn-show-tembusan-disposisi-info', function(e) {
                e.preventDefault();
                const url = $(this).data('url');
                const $modal = $('#memoTembusanDisposisiGlobalModal');
                const $modalContent = $('#memoTembusanDisposisiGlobalModalContent');

                $modalContent.html(`
                    <div class="modal-header card-header-bumn">
                        <h5 class="modal-title">Disposisi Tembusan Sudah Dibuat</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body text-center py-5">
                        <div class="spinner-border text-primary mb-2" role="status">
                            <span class="sr-only">Memuat...</span>
                        </div>
                        <p class="text-muted mb-0">Memuat riwayat disposisi...</p>
                    </div>
                `);

                $modal.modal('show');

                $.get(url, function(html) {
                    $modalContent.html(html);
                }).fail(function(xhr) {
                    let msg = 'Gagal memuat riwayat disposisi. Silakan coba kembali.';
                    if (xhr.status === 403) {
                        msg = 'Anda tidak memiliki akses ke riwayat disposisi ini.';
                    }
                    $modalContent.html(`
                        <div class="modal-header card-header-bumn">
                            <h5 class="modal-title text-danger">Peringatan</h5>
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body text-center py-4">
                            <p class="text-danger mb-0">${msg}</p>
                        </div>
                    `);
                });
            });

            // Toggle riwayat timeline inside modal
            $(document).on('click', '.btn-toggle-tembusan-history', function(e) {
                e.preventDefault();
                $('#memoTembusanAjaxHistorySection').slideToggle(200);
            });
            let tembusanMemoAdjustTimer;
            const adjustTembusanMemoTable = function() {
                table.columns.adjust();
            };

            $(window).on('resize orientationchange', function() {
                window.clearTimeout(tembusanMemoAdjustTimer);
                tembusanMemoAdjustTimer = window.setTimeout(adjustTembusanMemoTable, 120);
            });

            if (window.visualViewport) {
                $(window.visualViewport).on('resize', function() {
                    window.clearTimeout(tembusanMemoAdjustTimer);
                    tembusanMemoAdjustTimer = window.setTimeout(adjustTembusanMemoTable, 120);
                });
            }

            table.on('draw.dt', function() {
                adjustTembusanMemoTable();
            });

            window.setTimeout(adjustTembusanMemoTable, 0);
            window.setTimeout(adjustTembusanMemoTable, 250);
        });
    </script>
@endpush
