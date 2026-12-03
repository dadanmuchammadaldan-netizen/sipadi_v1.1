@extends('layouts.app')

@section('title', 'Disposisi Memo Keluar')

@push('styles')
    <style>
        .disposisi-keluar-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #disposisiKeluarTable {
            width: 100% !important;
            table-layout: fixed;
            min-width: 1230px;
            margin-bottom: 0 !important;
        }

        #disposisiKeluarTable thead th,
        #disposisiKeluarTable tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem;
            color: #212529;
        }

        #disposisiKeluarTable thead th {
            font-size: 0.8rem;
            font-weight: 700;
            line-height: 1.2;
            white-space: normal;
        }

        #disposisiKeluarTable_wrapper {
            position: relative;
            width: 100% !important;
            max-width: 100% !important;
        }

        #disposisiKeluarTable_wrapper .dataTables_paginate {
            display: flex;
            justify-content: flex-end;
            padding-top: 0.25rem;
        }

        #disposisiKeluarTable_wrapper .dataTables_paginate .pagination {
            margin-bottom: 0;
        }

        #disposisiKeluarTable_wrapper .dataTables_paginate .page-link {
            padding: 0.3rem 0.65rem;
            font-size: 0.82rem;
        }

        #disposisiKeluarTable_wrapper .dataTables_info {
            font-size: 0.875rem;
            color: #495057;
            padding-top: 0.4rem;
        }

        @media (max-width: 767.98px) {
            #disposisiKeluarTable_wrapper .dataTables_length {
                width: 100% !important;
                margin-bottom: 0.35rem;
            }

            #disposisiKeluarTable_wrapper .dataTables_filter {
                width: 100% !important;
                justify-content: flex-start !important;
                margin-bottom: 0.65rem;
                text-align: left !important;
            }

            #disposisiKeluarTable_wrapper .dataTables_filter label {
                max-width: 100% !important;
            }

            #disposisiKeluarTable_wrapper .dataTables_info {
                text-align: center !important;
                font-size: 0.8rem !important;
                margin-bottom: 0.35rem;
                padding-top: 0;
            }

            #disposisiKeluarTable_wrapper .dataTables_paginate {
                justify-content: center !important;
                margin-top: 0.25rem;
            }

            #disposisiKeluarTable_wrapper .dataTables_paginate .pagination {
                flex-wrap: wrap !important;
                justify-content: center !important;
            }

            #disposisiKeluarTable_wrapper .dataTables_paginate .page-link {
                padding: 0.25rem 0.45rem !important;
                font-size: 0.74rem !important;
            }
        }

        .disposisi-keluar-list-table thead th,
        .disposisi-keluar-list-table tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem;
            color: #212529;
        }

        .disposisi-keluar-list-table thead th {
            font-size: 0.8rem;
            line-height: 1.2;
            white-space: normal;
            font-weight: 700;
        }

        .disposisi-keluar-list-table tbody td small,
        .disposisi-keluar-list-table tbody td strong,
        .disposisi-keluar-list-table tbody td b {
            font-size: 0.875rem;
            font-weight: 400;
        }

        .disposisi-keluar-col-date {
            width: 104px;
        }

        .disposisi-keluar-col-number {
            width: 220px;
        }

        .disposisi-keluar-col-subject {
            width: auto;
            min-width: 340px;
        }

        .disposisi-keluar-col-recipient {
            width: 260px;
        }

        .disposisi-keluar-col-status {
            width: 140px;
            white-space: nowrap;
        }

        .disposisi-keluar-col-action {
            width: 130px;
            white-space: nowrap;
            text-align: center;
        }



        .disposisi-keluar-sender-stack,
        .disposisi-keluar-recipient-stack {
            display: flex;
            flex-direction: column;
            gap: 0.08rem;
            min-width: 0;
            line-height: 1.2;
        }

        .disposisi-keluar-sender-jabatan,
        .disposisi-keluar-recipient-jabatan {
            display: block;
            overflow: visible;
            text-overflow: clip;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            min-width: 0;
            color: #212529;
            font-size: 0.875rem;
            font-weight: 400;
            line-height: 1.4;
        }

        .disposisi-keluar-recipient-list {
            margin: 0;
            padding-left: 1.25rem;
            line-height: 1.4;
        }

        .disposisi-keluar-recipient-list li {
            margin-bottom: 0.35rem;
            overflow-wrap: anywhere;
        }

        .disposisi-keluar-recipient-list li:last-child {
            margin-bottom: 0;
        }

        .disposisi-keluar-text-clamp-2,
        .disposisi-keluar-text-clamp-3 {
            display: -webkit-box;
            overflow: hidden;
            -webkit-box-orient: vertical;
            word-break: break-word;
            line-height: 1.4;
        }

        .disposisi-keluar-text-clamp-2 {
            -webkit-line-clamp: 2;
            line-clamp: 2;
        }

        .disposisi-keluar-text-clamp-3 {
            -webkit-line-clamp: 3;
            line-clamp: 3;
        }

        .disposisi-keluar-date-text,
        .disposisi-keluar-subject-text,
        .disposisi-keluar-recipient-text,
        .disposisi-keluar-status-text {
            color: #212529;
            font-size: 0.875rem;
            font-weight: 400;
            line-height: 1.4;
        }

        .disposisi-keluar-number-text {
            color: #212529;
            font-size: 0.85rem;
            font-weight: 400;
            line-height: 1.35;
            word-break: break-word !important;
            overflow-wrap: anywhere !important;
            white-space: normal !important;
            overflow: visible !important;
            -webkit-line-clamp: unset !important;
            line-clamp: unset !important;
            display: block !important;
        }

        .disposisi-keluar-status-badge {
            display: inline-flex;
            align-items: center;
            width: auto;
            padding: 0.16rem 0.42rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1.25;
            white-space: nowrap;
            text-align: left;
            max-width: 100%;
        }

        .disposisi-keluar-status-badge.is-active,
        .disposisi-keluar-status-badge.is-done {
            background: rgba(40, 167, 69, 0.12);
            color: #1f7a35;
        }

        .disposisi-keluar-status-badge.is-cancelled,
        .disposisi-keluar-status-badge.is-pending {
            background: rgba(220, 53, 69, 0.12);
            color: #b02a37;
        }

        .disposisi-keluar-action-icons {
            display: inline-flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            white-space: nowrap;
            flex-wrap: nowrap;
            min-width: 120px;
        }

        .disposisi-keluar-action-icons .btn {
            width: 32px;
            height: 32px;
            padding: 0;
            flex: 0 0 32px;
        }

        .disposisi-keluar-indicator,
        .disposisi-keluar-detail-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .disposisi-keluar-indicator {
            color: #fff;
            font-size: 14px;
        }

        .disposisi-keluar-indicator.is-active,
        .disposisi-keluar-indicator.is-done {
            background: var(--success);
        }

        .disposisi-keluar-indicator.is-cancelled,
        .disposisi-keluar-indicator.is-pending {
            background: var(--danger);
        }

        .disposisi-keluar-indicator.is-muted {
            background: #adb5bd;
            color: #fff;
            cursor: not-allowed;
        }

        .disposisi-keluar-detail-button {
            font-size: 14px;
        }

        .disposisi-keluar-list-table thead th.disposisi-keluar-col-status,
        .disposisi-keluar-list-table tbody td.disposisi-keluar-col-status,
        .disposisi-keluar-list-table thead th.disposisi-keluar-col-action,
        .disposisi-keluar-list-table tbody td.disposisi-keluar-col-action {
            text-align: center;
        }

        .disposisi-keluar-legend-card .card-header {
            background: #f8f9fa;
        }

        .disposisi-keluar-legend-list {
            list-style: none;
            padding-left: 0;
            margin-bottom: 0;
        }

        .disposisi-keluar-legend-list li {
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
            margin-bottom: 0.55rem;
            color: #495057;
            line-height: 1.45;
        }

        .disposisi-keluar-legend-list li:last-child {
            margin-bottom: 0;
        }

        .disposisi-keluar-legend-marker {
            flex: 0 0 auto;
            margin-top: 0.05rem;
        }

        .disposisi-keluar-legend-text {
            flex: 1 1 auto;
        }

        .disposisi-keluar-legend-icon {
            width: 22px;
            height: 22px;
            border-radius: 0.2rem;
            font-size: 12px;
        }

        .disposisi-keluar-note-card {
            border: 1px solid #e3edf7;
            background: #f8fbff;
        }

        .disposisi-keluar-note-card .card-body {
            padding: 0.95rem 1rem;
        }

        .disposisi-keluar-note-list {
            margin: 0;
            padding-left: 1.15rem;
            color: #4b5b6a;
            line-height: 1.5;
        }

        .disposisi-keluar-page {
            width: 100%;
        }

        @media (max-width: 576px) {
            /* Baseline mobile list SIPADI mengikuti Kotak Proses Persetujuan Pemeriksa:
               padding mobile 2px, card full width, table horizontal scroll manual.
               Jangan ubah width kolom tabel di mobile. */
            .disposisi-keluar-page {
                padding-left: 1px !important;
                padding-right: 1px !important;
            }

            .disposisi-keluar-page > .container-fluid,
            .disposisi-keluar-page .container-fluid {
                padding-left: 1px !important;
                padding-right: 1px !important;
            }

            .disposisi-keluar-page .card {
                margin-left: 0 !important;
                margin-right: 0 !important;
                width: 100% !important;
                max-width: none !important;
            }

            .disposisi-keluar-page .card-header,
            .disposisi-keluar-page .card-body,
            .disposisi-keluar-page .card-footer {
                padding-left: 0.35rem !important;
                padding-right: 0.35rem !important;
            }

            .disposisi-keluar-page .card-header {
                flex-wrap: wrap;
                gap: 0.55rem;
                align-items: flex-start;
            }

            .disposisi-keluar-page .card-header .card-tools {
                margin-left: 0 !important;
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                gap: 0.45rem;
                justify-content: flex-start;
            }

            .disposisi-keluar-page .card-header .card-tools .btn {
                flex: 0 0 auto;
            }

            .disposisi-keluar-page .card-header .card-title {
                margin-right: 0 !important;
            }

            .disposisi-keluar-page .table-responsive {
                width: 100%;
            }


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

    <section class="content-header disposisi-keluar-page">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Disposisi Memo Keluar</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Memorandum</li>
                        <li class="breadcrumb-item active">Disposisi Keluar</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content disposisi-keluar-page">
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
                                <label for="disposisiKeluarActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Filter</label>
                                <select id="disposisiKeluarActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
                                    <option value="">Semua</option>
                                    <option value="read:unread">Belum Dibaca</option>
                                    <option value="read:read">Selesai</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="disposisiKeluarMemoDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Tanggal</label>
                                <select id="disposisiKeluarMemoDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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
                        <div class="col-12 col-md-auto my-1 d-none" id="customDateRangeWrapper_disposisiKeluarMemo">
                            <div class="d-flex align-items-center flex-wrap">
                                <div class="d-flex align-items-center mr-2 my-1">
                                    <label for="filterDateStart_disposisiKeluarMemo" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap">Mulai</label>
                                    <input type="date" id="filterDateStart_disposisiKeluarMemo" class="form-control form-control-sm" style="width: 140px;">
                                </div>
                                <div class="d-flex align-items-center mr-2 my-1">
                                    <label for="filterDateEnd_disposisiKeluarMemo" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap">Akhir</label>
                                    <input type="date" id="filterDateEnd_disposisiKeluarMemo" class="form-control form-control-sm" style="width: 140px;">
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-auto my-1">
                            <button type="button" id="btnResetFilter_disposisiKeluarMemo" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </button>
                        </div>
                    </div>
                    <div id="filterDateError_disposisiKeluarMemo" class="text-danger small mt-1 d-none">
                        Tanggal mulai tidak boleh lebih besar dari tanggal akhir.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Daftar Disposisi Memo Keluar</h3>
                    <div class="card-tools ml-auto">
                        <a href="{{ route('memorandum.disposisi.keluar.export.excel') }}" class="btn btn-success btn-sm">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </a>
                        <a href="{{ route('memorandum.disposisi.keluar.export.pdf') }}" class="btn btn-danger btn-sm" target="_blank">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="disposisiKeluarTable"
                        class="table table-bordered table-striped table-hover disposisi-keluar-list-table">
                        <thead class="thead-light">
                            <tr>
                                <th class="disposisi-keluar-col-date" title="Tanggal">Tgl</th>
                                <th class="disposisi-keluar-col-number">Dari</th>
                                <th class="disposisi-keluar-col-subject">Perihal</th>
                                <th class="disposisi-keluar-col-recipient">Kepada</th>
                                <th class="disposisi-keluar-col-status">Status</th>
                                <th class="text-center disposisi-keluar-col-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="disposisiKeluarTableBody">
                            @if(!empty($initialRows))
                                @foreach($initialRows as $row)
                                    <tr data-read-status="{{ $row['read_status'] ?? '' }}" data-date="{{ $row['date_order'] ?? '' }}">
                                        <td class="disposisi-keluar-col-date" data-order="{{ $row['date_order'] ?? '' }}">{!! $row['date'] !!}</td>
                                        <td class="disposisi-keluar-col-number">{!! $row['from'] !!}</td>
                                        <td class="disposisi-keluar-col-subject">{!! $row['subject'] !!}</td>
                                        <td class="disposisi-keluar-col-recipient">{!! $row['recipient'] !!}</td>
                                        <td class="disposisi-keluar-col-status">{!! $row['status'] !!}</td>
                                        <td class="text-center disposisi-keluar-col-action">{!! $row['action'] !!}</td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card disposisi-keluar-note-card mt-3 shadow-sm">
                <div class="card-body">
                    <div class="font-weight-bold text-primary mb-2">
                        <i class="fas fa-info-circle mr-1"></i> Keterangan Halaman
                    </div>
                    <ul class="disposisi-keluar-note-list mb-0">
                        <li>Halaman ini menampilkan daftar disposisi memorandum yang Anda buat.</li>
                        <li>Kolom Dari menunjukkan pembuat disposisi.</li>
                        <li>Kolom Kepada menunjukkan penerima utama disposisi.</li>
                        <li>Status menunjukkan apakah penerima disposisi sudah membaca disposisi.</li>
                        {{-- <li>Tembusan Disposisi bersifat salinan informasi dan bukan penerima utama perintah disposisi.</li> --}}
                    </ul>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            const table = $('#disposisiKeluarTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'disposisi-keluar-table-scroll'tr>>>" +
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
                    { targets: [1, 3, 5], orderable: false },
                    { targets: 5, searchable: false }
                ],
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada disposisi memo keluar",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 - 0 dari 0 data",
                    infoFiltered: "(disaring dari _MAX_ total data)",
                    zeroRecords: "Tidak ditemukan disposisi yang sesuai",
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
                const cardTop = $('#disposisiKeluarTable').closest('.card').offset().top - 70;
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
                if (settings.nTable.id !== 'disposisiKeluarTable') {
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

                const selectedAction = $('#disposisiKeluarActionFilter').val();
                const selectedPeriod = $('#disposisiKeluarMemoDatePeriod').val();
                const customStart = $('#filterDateStart_disposisiKeluarMemo').val();
                const customEnd = $('#filterDateEnd_disposisiKeluarMemo').val();

                if (selectedAction) {
                    if (selectedAction === 'read:unread' && rowRead !== 'unread') return false;
                    if (selectedAction === 'read:read' && rowRead !== 'read') return false;
                }

                if (!matchDateMemo(rowDate, selectedPeriod, customStart, customEnd)) {
                    return false;
                }

                return true;
            });

            $('#disposisiKeluarActionFilter').on('change', function() {
                table.draw();
                table.columns.adjust();
            });

            $('#disposisiKeluarMemoDatePeriod').on('change', function() {
                const val = $(this).val();
                $('#filterDateError_disposisiKeluarMemo').addClass('d-none');

                if (val === 'custom') {
                    $('#customDateRangeWrapper_disposisiKeluarMemo').removeClass('d-none');
                } else {
                    $('#customDateRangeWrapper_disposisiKeluarMemo').addClass('d-none');
                    $('#filterDateStart_disposisiKeluarMemo').val('').removeClass('is-invalid');
                    $('#filterDateEnd_disposisiKeluarMemo').val('').removeClass('is-invalid');
                    table.draw();
                    table.columns.adjust();
                }
            });

            $('#filterDateStart_disposisiKeluarMemo, #filterDateEnd_disposisiKeluarMemo').on('change', function() {
                const s = $('#filterDateStart_disposisiKeluarMemo').val();
                const e = $('#filterDateEnd_disposisiKeluarMemo').val();
                if (s && e && s > e) {
                    $('#filterDateError_disposisiKeluarMemo').removeClass('d-none');
                    return;
                }
                $('#filterDateError_disposisiKeluarMemo').addClass('d-none');
                table.draw();
                table.columns.adjust();
            });

            $('#btnResetFilter_disposisiKeluarMemo').on('click', function() {
                $('#disposisiKeluarActionFilter').val('');
                $('#disposisiKeluarMemoDatePeriod').val('');
                $('#filterDateStart_disposisiKeluarMemo').val('').removeClass('is-invalid');
                $('#filterDateEnd_disposisiKeluarMemo').val('').removeClass('is-invalid');
                $('#customDateRangeWrapper_disposisiKeluarMemo').addClass('d-none');
                $('#filterDateError_disposisiKeluarMemo').addClass('d-none');

                table.search('').draw();
                table.columns.adjust();
            });
        });
    </script>
@endpush
