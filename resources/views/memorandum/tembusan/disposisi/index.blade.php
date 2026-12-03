@extends('layouts.app')

@section('title', 'Tembusan Disposisi Memo')

@push('styles')
    <style>
        .tembusan-disposisi-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #tembusanDisposisiTable {
            width: 100% !important;
            table-layout: fixed;
            min-width: 1200px;
            margin-bottom: 0 !important;
        }

        #tembusanDisposisiTable thead th,
        #tembusanDisposisiTable tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem;
            color: #212529;
        }

        #tembusanDisposisiTable thead th {
            font-size: 0.8rem;
            font-weight: 700;
            line-height: 1.2;
            white-space: normal;
        }

        #tembusanDisposisiTable_wrapper {
            position: relative;
            width: 100% !important;
            max-width: 100% !important;
        }

        #tembusanDisposisiTable_wrapper .dataTables_paginate {
            display: flex;
            justify-content: flex-end;
            padding-top: 0.25rem;
        }

        #tembusanDisposisiTable_wrapper .dataTables_paginate .pagination {
            margin-bottom: 0;
        }

        #tembusanDisposisiTable_wrapper .dataTables_paginate .page-link {
            padding: 0.3rem 0.65rem;
            font-size: 0.82rem;
        }

        #tembusanDisposisiTable_wrapper .dataTables_info {
            font-size: 0.875rem;
            color: #495057;
            padding-top: 0.4rem;
        }

        @media (max-width: 767.98px) {
            #tembusanDisposisiTable_wrapper .dataTables_length {
                width: 100% !important;
                margin-bottom: 0.35rem;
            }

            #tembusanDisposisiTable_wrapper .dataTables_filter {
                width: 100% !important;
                justify-content: flex-start !important;
                margin-bottom: 0.65rem;
                text-align: left !important;
            }

            #tembusanDisposisiTable_wrapper .dataTables_filter label {
                max-width: 100% !important;
            }

            #tembusanDisposisiTable_wrapper .dataTables_info {
                text-align: center !important;
                font-size: 0.8rem !important;
                margin-bottom: 0.35rem;
                padding-top: 0;
            }

            #tembusanDisposisiTable_wrapper .dataTables_paginate {
                justify-content: center !important;
                margin-top: 0.25rem;
            }

            #tembusanDisposisiTable_wrapper .dataTables_paginate .pagination {
                flex-wrap: wrap !important;
                justify-content: center !important;
            }

            #tembusanDisposisiTable_wrapper .dataTables_paginate .page-link {
                padding: 0.25rem 0.45rem !important;
                font-size: 0.74rem !important;
            }
        }

        .tembusan-disposisi-list-table thead th,
        .tembusan-disposisi-list-table tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem;
            color: #212529;
        }

        .tembusan-disposisi-list-table thead th {
            font-size: 0.8rem;
            line-height: 1.2;
            white-space: normal;
            font-weight: 700;
        }

        .tembusan-disposisi-col-date {
            width: 104px;
        }

        .tembusan-disposisi-col-number {
            width: 210px;
        }

        .tembusan-disposisi-col-from {
            width: 240px;
        }

        .tembusan-disposisi-col-subject {
            width: auto;
            min-width: 380px;
        }

        .tembusan-disposisi-col-status {
            width: 132px;
            white-space: nowrap;
        }

        .tembusan-disposisi-col-action {
            width: 76px;
            white-space: nowrap;
        }

        .tembusan-disposisi-text-clamp-2,
        .tembusan-disposisi-text-clamp-3 {
            display: -webkit-box;
            overflow: hidden;
            -webkit-box-orient: vertical;
            word-break: break-word;
            line-height: 1.4;
        }

        .tembusan-disposisi-text-clamp-2 {
            -webkit-line-clamp: 2;
            line-clamp: 2;
        }

        .tembusan-disposisi-text-clamp-3 {
            -webkit-line-clamp: 3;
            line-clamp: 3;
        }

        .tembusan-disposisi-date-text,
        .tembusan-disposisi-number-text,
        .tembusan-disposisi-subject-text,
        .tembusan-disposisi-from-text {
            color: #212529;
            font-size: 0.875rem;
            font-weight: 400;
            line-height: 1.4;
        }

        .tembusan-disposisi-status-badge {
            display: inline-flex;
            align-items: center;
            width: auto;
            padding: 0.16rem 0.42rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1.25;
            white-space: normal;
            word-break: break-word;
            text-align: left;
        }

        .tembusan-disposisi-status-stack {
            display: inline-flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 0.28rem;
        }

        .tembusan-disposisi-status-badge.is-active {
            background: rgba(40, 167, 69, 0.12);
            color: #1f7a35;
        }

        .tembusan-disposisi-status-badge.is-unread,
        .tembusan-disposisi-status-badge.is-cancelled {
            background: rgba(220, 53, 69, 0.12);
            color: #b02a37;
        }

        .tembusan-disposisi-action-icons {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            white-space: nowrap;
        }

        .tembusan-disposisi-indicator,
        .tembusan-disposisi-detail-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        .tembusan-disposisi-indicator {
            color: #fff;
        }

        .tembusan-disposisi-indicator.is-read {
            background: var(--success);
        }

        .tembusan-disposisi-indicator.is-unread,
        .tembusan-disposisi-indicator.is-pending {
            background: var(--danger);
        }

        .tembusan-disposisi-col-number {
            width: 210px;
        }

        .tembusan-disposisi-number-text {
            display: block !important;
            overflow: visible !important;
            white-space: normal !important;
            overflow-wrap: anywhere !important;
            word-break: break-word !important;
            -webkit-line-clamp: unset !important;
            line-clamp: unset !important;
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

    </style>
@endpush

@section('content')

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Tembusan Disposisi Memo</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Memorandum</li>
                        <li class="breadcrumb-item active">Tembusan Disposisi</li>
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
                                <label for="tembusanDisposisiActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Filter</label>
                                <select id="tembusanDisposisiActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
                                    <option value="">Semua</option>
                                    <option value="read:unread">Belum Dibaca</option>
                                    <option value="read:read">Sudah Dibaca</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="tembusanDisposisiMemoDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Tanggal</label>
                                <select id="tembusanDisposisiMemoDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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
                        <div class="col-12 col-md-auto my-1 d-none" id="customDateRangeWrapper_tembusanDisposisiMemo">
                            <div class="d-flex align-items-center flex-wrap">
                                <div class="d-flex align-items-center mr-2 my-1">
                                    <label for="filterDateStart_tembusanDisposisiMemo" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap">Mulai</label>
                                    <input type="date" id="filterDateStart_tembusanDisposisiMemo" class="form-control form-control-sm" style="width: 140px;">
                                </div>
                                <div class="d-flex align-items-center mr-2 my-1">
                                    <label for="filterDateEnd_tembusanDisposisiMemo" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap">Akhir</label>
                                    <input type="date" id="filterDateEnd_tembusanDisposisiMemo" class="form-control form-control-sm" style="width: 140px;">
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-auto my-1">
                            <button type="button" id="btnResetFilter_tembusanDisposisiMemo" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </button>
                        </div>
                    </div>
                    <div id="filterDateError_tembusanDisposisiMemo" class="text-danger small mt-1 d-none">
                        Tanggal mulai tidak boleh lebih besar dari tanggal akhir.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Daftar Tembusan Disposisi Memo</h3>
                    <div class="card-tools ml-auto">
                        <a href="{{ route('memorandum.tembusan.disposisi.export.excel') }}" class="btn btn-success btn-sm">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </a>
                        <a href="{{ route('memorandum.tembusan.disposisi.export.pdf') }}" class="btn btn-danger btn-sm" target="_blank">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="tembusanDisposisiTable"
                        class="table table-bordered table-striped table-hover tembusan-disposisi-list-table">
                        <thead class="thead-light">
                            <tr>
                                <th class="tembusan-disposisi-col-date">Tgl</th>
                                <th class="tembusan-disposisi-col-number">No. Memo</th>
                                <th class="tembusan-disposisi-col-from">Dari</th>
                                <th class="tembusan-disposisi-col-subject">Perihal</th>
                                <th class="tembusan-disposisi-col-status">Status</th>
                                <th class="text-center tembusan-disposisi-col-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tembusanDisposisiTableBody">
                            @if(!empty($initialRows))
                                @foreach($initialRows as $row)
                                    <tr data-read-status="{{ $row['read_status'] ?? '' }}" data-date="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">
                                        <td class="tembusan-disposisi-col-date" data-order="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">{!! $row['date'] !!}</td>
                                        <td class="tembusan-disposisi-col-number">{!! $row['number'] !!}</td>
                                        <td class="tembusan-disposisi-col-from">{!! $row['from'] !!}</td>
                                        <td class="tembusan-disposisi-col-subject">{!! $row['subject'] !!}</td>
                                        <td class="tembusan-disposisi-col-status">{!! $row['status'] !!}</td>
                                        <td class="text-center tembusan-disposisi-col-action">{!! $row['action'] !!}</td>
                                    </tr>
                                @endforeach
                            @endif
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
            const table = $('#tembusanDisposisiTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'tembusan-disposisi-table-scroll'tr>>>" +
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
                    { targets: [2, 5], orderable: false },
                    { targets: [5], searchable: false }
                ],
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada tembusan disposisi memo",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 - 0 dari 0 data",
                    infoFiltered: "(disaring dari _MAX_ total data)",
                    zeroRecords: "Tidak ditemukan tembusan disposisi yang sesuai",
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
                const cardTop = $('#tembusanDisposisiTable').closest('.card').offset().top - 70;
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
                if (settings.nTable.id !== 'tembusanDisposisiTable') {
                    return true;
                }

                const trNode = settings.aoData && settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
                let rowRead = '';
                let rowDate = '';

                if (trNode) {
                    rowRead = trNode.getAttribute('data-read-status') || '';
                    rowDate = trNode.getAttribute('data-date') || '';
                    if (!rowDate) {
                        const dateEl = trNode.querySelector('[data-order]');
                        if (dateEl) {
                            rowDate = dateEl.getAttribute('data-order') || '';
                        }
                    }
                }

                const selectedAction = $('#tembusanDisposisiActionFilter').val();
                const selectedPeriod = $('#tembusanDisposisiMemoDatePeriod').val();
                const customStart = $('#filterDateStart_tembusanDisposisiMemo').val();
                const customEnd = $('#filterDateEnd_tembusanDisposisiMemo').val();

                if (selectedAction) {
                    if (selectedAction === 'read:unread' && rowRead !== 'unread') return false;
                    if (selectedAction === 'read:read' && rowRead !== 'read') return false;
                }

                if (!matchDateMemo(rowDate, selectedPeriod, customStart, customEnd)) {
                    return false;
                }

                return true;
            });

            $('#tembusanDisposisiActionFilter').on('change', function() {
                table.draw();
                setTimeout(function() {
                    table.columns.adjust();
                }, 0);
            });

            $('#tembusanDisposisiMemoDatePeriod').on('change', function() {
                const val = this.value;
                $('#filterDateError_tembusanDisposisiMemo').addClass('d-none');

                if (val === 'custom') {
                    $('#customDateRangeWrapper_tembusanDisposisiMemo').removeClass('d-none');
                    const startDateValue = $('#filterDateStart_tembusanDisposisiMemo').val();
                    const endDateValue = $('#filterDateEnd_tembusanDisposisiMemo').val();
                    if (startDateValue && endDateValue) {
                        if (startDateValue > endDateValue) {
                            $('#filterDateError_tembusanDisposisiMemo').removeClass('d-none');
                            return;
                        }
                        table.draw();
                    }
                } else {
                    $('#customDateRangeWrapper_tembusanDisposisiMemo').addClass('d-none');
                    $('#filterDateStart_tembusanDisposisiMemo').val('');
                    $('#filterDateEnd_tembusanDisposisiMemo').val('');
                    table.draw();
                }
                setTimeout(function() {
                    table.columns.adjust();
                }, 0);
            });

            $('#filterDateStart_tembusanDisposisiMemo, #filterDateEnd_tembusanDisposisiMemo').on('change', function() {
                const startDateValue = $('#filterDateStart_tembusanDisposisiMemo').val();
                const endDateValue = $('#filterDateEnd_tembusanDisposisiMemo').val();
                $('#filterDateError_tembusanDisposisiMemo').addClass('d-none');

                if (startDateValue && endDateValue) {
                    if (startDateValue > endDateValue) {
                        $('#filterDateError_tembusanDisposisiMemo').removeClass('d-none');
                        return;
                    }
                    table.draw();
                    setTimeout(function() {
                        table.columns.adjust();
                    }, 0);
                }
            });

            $('#btnResetFilter_tembusanDisposisiMemo').on('click', function() {
                $('#tembusanDisposisiActionFilter').val('');
                $('#tembusanDisposisiMemoDatePeriod').val('');
                $('#filterDateStart_tembusanDisposisiMemo').val('');
                $('#filterDateEnd_tembusanDisposisiMemo').val('');
                $('#customDateRangeWrapper_tembusanDisposisiMemo').addClass('d-none');
                $('#filterDateError_tembusanDisposisiMemo').addClass('d-none');

                table.search('');
                table.draw();
                setTimeout(function() {
                    table.columns.adjust();
                }, 0);
            });

            let tembusanDisposisiAdjustTimer;
            const adjustTembusanDisposisiTable = function() {
                table.columns.adjust();
            };

            $(window).on('resize orientationchange', function() {
                clearTimeout(tembusanDisposisiAdjustTimer);
                tembusanDisposisiAdjustTimer = setTimeout(adjustTembusanDisposisiTable, 120);
            });

            if (window.visualViewport) {
                $(window.visualViewport).on('resize', function() {
                    clearTimeout(tembusanDisposisiAdjustTimer);
                    tembusanDisposisiAdjustTimer = setTimeout(adjustTembusanDisposisiTable, 120);
                });
            }

            table.on('draw.dt', adjustTembusanDisposisiTable);
            setTimeout(adjustTembusanDisposisiTable, 0);
            setTimeout(adjustTembusanDisposisiTable, 250);
        });
    </script>
@endpush
