@extends('layouts.app')

@section('title', 'Disposisi Surat Keluar')

@push('styles')
    <style>
        .surat-table-responsive {
            overflow-x: auto;
            overflow-y: visible;
            -webkit-overflow-scrolling: touch;
        }

        #disposisiKeluarTable,
        #disposisiKeluarTable_wrapper table {
            width: 100% !important;
            table-layout: fixed;
            min-width: 1252px;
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

        .disposisi-keluar-list-table thead th.disposisi-keluar-col-subject {
            width: auto;
            min-width: 420px;
        }

        .disposisi-keluar-list-table tbody td.disposisi-keluar-col-subject {
            width: auto;
            min-width: 420px;
        }

        .disposisi-keluar-col-date {
            width: 104px;
        }

        .disposisi-keluar-col-number {
            width: 240px;
        }

        .disposisi-keluar-col-subject {
            width: auto;
            min-width: 420px;
        }

        .disposisi-keluar-col-recipient {
            width: 220px;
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

        .disposisi-keluar-col-status {
            width: 132px;
            white-space: nowrap;
        }

        .disposisi-keluar-col-action {
            width: 76px;
            white-space: nowrap;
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
        .disposisi-keluar-number-text,
        .disposisi-keluar-subject-text,
        .disposisi-keluar-recipient-text,
        .disposisi-keluar-status-text {
            color: #212529;
            font-size: 0.875rem;
            font-weight: 400;
            line-height: 1.4;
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
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            white-space: nowrap;
            flex-wrap: nowrap;
            min-width: 76px;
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

            .disposisi-keluar-page .dataTables_wrapper .dataTables_length {
                margin-bottom: 0.35rem;
            }

            .disposisi-keluar-page .dataTables_wrapper .dataTables_length,
            .disposisi-keluar-page .dataTables_wrapper .dataTables_filter {
                width: 100%;
                float: none;
                text-align: left;
            }

            .disposisi-keluar-page .dataTables_wrapper .dataTables_filter {
                margin-top: 0.5rem;
            }

            .disposisi-keluar-page .dataTables_wrapper .dataTables_filter input {
                width: 100%;
                margin-left: 0;
            }

            .disposisi-keluar-page .dataTables_wrapper .dataTables_info,
            .disposisi-keluar-page .dataTables_wrapper .dataTables_paginate {
                float: none;
                text-align: center;
            }
        }

        @media (min-width: 1280px) {
            #disposisiKeluarTable,
            #disposisiKeluarTable_wrapper table {
                min-width: 0 !important;
                width: 100% !important;
            }

            #disposisiKeluarTable_wrapper .table-responsive,
            #disposisiKeluarTable_wrapper .dataTables_scrollBody {
                overflow-x: hidden !important;
            }

            #disposisiKeluarTable th:nth-child(1),
            #disposisiKeluarTable td:nth-child(1) { width: 8% !important; }
            #disposisiKeluarTable th:nth-child(2),
            #disposisiKeluarTable td:nth-child(2) { width: 20% !important; }
            #disposisiKeluarTable th:nth-child(3),
            #disposisiKeluarTable td:nth-child(3) { width: 32% !important; }
            #disposisiKeluarTable th:nth-child(4),
            #disposisiKeluarTable td:nth-child(4) { width: 20% !important; }
            #disposisiKeluarTable th:nth-child(5),
            #disposisiKeluarTable td:nth-child(5) { width: 10% !important; }
            #disposisiKeluarTable th:nth-child(6),
            #disposisiKeluarTable td:nth-child(6) { width: 10% !important; }

            #disposisiKeluarTable td {
                overflow-wrap: anywhere;
                white-space: normal;
            }
        }

        .surat-action-filter {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            width: auto;
        }

        .surat-action-filter-column {
            justify-content: center;
        }

        @media (max-width: 767.98px) {
            .surat-action-filter-column {
                justify-content: flex-end;
                margin-top: 0.35rem;
            }
        }
        .card-body .surat-action-filter label {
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
                    <h1>Disposisi Surat Keluar</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Surat</li>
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
                        <!-- Filter Aksi -->
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="disposisiKeluarActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Aksi</label>
                                <select id="disposisiKeluarActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
                                    <option value="">Semua</option>
                                    <option value="read:unread">Belum Dibaca</option>
                                    <option value="read:read">Selesai</option>
                                </select>
                            </div>
                        </div>

                        <!-- Filter Tanggal -->
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="disposisiKeluarDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 55px;">Tanggal</label>
                                <select id="disposisiKeluarDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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

                        <!-- Rentang Tanggal (Custom) -->
                        <div id="customDateRangeWrapper_disposisiKeluar" class="col-12 col-md-auto my-1 d-none">
                            <div class="d-flex align-items-center">
                                <input type="date" id="filterDateStart_disposisiKeluar" class="form-control form-control-sm mr-1" style="width: 140px;" title="Tanggal Mulai" />
                                <span class="text-muted small mx-1">s/d</span>
                                <input type="date" id="filterDateEnd_disposisiKeluar" class="form-control form-control-sm" style="width: 140px;" title="Tanggal Selesai" />
                            </div>
                        </div>

                        <!-- Tombol Reset Filter -->
                        <div class="col-12 col-md my-1 text-md-right ml-auto">
                            <button type="button" id="btnResetFilter_disposisiKeluar" class="btn btn-secondary btn-sm" title="Kembalikan semua filter ke awal">
                                <i class="fas fa-undo mr-1"></i> Reset Filter
                            </button>
                        </div>
                    </div>
                    <div id="filterDateError_disposisiKeluar" class="text-danger small mt-1 d-none font-weight-bold">
                        <i class="fas fa-exclamation-circle mr-1"></i> Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Daftar Disposisi Surat Keluar</h3>
                    <div class="card-tools ml-auto">
                        <a href="{{ route('surat.disposisi.keluar.export.excel') }}" class="btn btn-success btn-sm mr-2">
                            <i class="fas fa-file-excel mr-1"></i> Export Excel
                        </a>
                        <a href="{{ route('surat.disposisi.keluar.export.pdf') }}" class="btn btn-danger btn-sm" target="_blank">
                            <i class="fas fa-file-pdf mr-1"></i> Export PDF
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="disposisiKeluarTable"
                        class="table table-bordered table-striped table-hover disposisi-keluar-list-table">
                        <thead class="thead-light">
                            <tr>
                                <th class="disposisi-keluar-col-date">Tgl</th>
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
                                    <tr data-read-status="{{ $row['read_status'] ?? '' }}" data-date="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">
                                        <td class="disposisi-keluar-col-date" data-order="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">{!! $row['date'] ?? '' !!}</td>
                                        <td class="disposisi-keluar-col-number">{!! $row['from'] ?? '' !!}</td>
                                        <td class="disposisi-keluar-col-subject">{!! $row['subject'] ?? '' !!}</td>
                                        <td class="disposisi-keluar-col-recipient">{!! $row['recipient'] ?? ($row['to'] ?? '') !!}</td>
                                        <td class="disposisi-keluar-col-status">{!! $row['status'] ?? '' !!}</td>
                                        <td class="text-center disposisi-keluar-col-action">{!! $row['action'] ?? '' !!}</td>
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
                        <li>Halaman ini menampilkan daftar disposisi surat yang Anda buat.</li>
                        <li>Kolom Dari menunjukkan pembuat disposisi berdasarkan assignment jabatan.</li>
                        <li>Kolom Kepada menunjukkan penerima utama disposisi.</li>
                        <li>Status menunjukkan apakah penerima disposisi sudah membaca disposisi.</li>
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
                serverSide: false, // Instant client-side (Non-AJAX)
                processing: false,
                responsive: false,
                autoWidth: false,
                scrollX: true,
                order: [
                    [0, 'desc']
                ],
                pageLength: 10,
                lengthMenu: [10, 20, 50, 100],
                columnDefs: [
                    { targets: [1, 3, 5], orderable: false },
                    { targets: [5], searchable: false }
                ],
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada disposisi surat keluar",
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
                },
                dom: '<"row align-items-center mb-2"<"col-md-6"l><"col-md-6 text-md-right"f>>rt<"row mt-2"<"col-md-6"i><"col-md-6"p>>',
                initComplete: function() {
                    const dt = this.api();
                    setTimeout(function() {
                        dt.columns.adjust();
                    }, 100);
                }
            });

            // Otomatis scroll ke atas card saat ganti halaman (HP & Desktop)
            table.on('page.dt', function() {
                const cardTop = $('#disposisiKeluarTable').closest('.card').offset().top - 70;
                $('html, body').animate({ scrollTop: cardTop }, 200);
            });

            function matchDateSuratDisposisi(rowDateStr, period, customStart, customEnd) {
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
                const selectedPeriod = $('#disposisiKeluarDatePeriod').val();
                const customStart = $('#filterDateStart_disposisiKeluar').val();
                const customEnd = $('#filterDateEnd_disposisiKeluar').val();

                if (selectedAction) {
                    if (selectedAction === 'read:unread' && rowRead !== 'unread') return false;
                    if (selectedAction === 'read:read' && rowRead !== 'read') return false;
                }

                if (!matchDateSuratDisposisi(rowDate, selectedPeriod, customStart, customEnd)) {
                    return false;
                }

                return true;
            });

            const $actionDisposisiKeluar = $('#disposisiKeluarActionFilter');
            const $periodDisposisiKeluar = $('#disposisiKeluarDatePeriod');
            const $startDisposisiKeluar = $('#filterDateStart_disposisiKeluar');
            const $endDisposisiKeluar = $('#filterDateEnd_disposisiKeluar');
            const $customWrapperDisposisiKeluar = $('#customDateRangeWrapper_disposisiKeluar');
            const $dateErrorDisposisiKeluar = $('#filterDateError_disposisiKeluar');
            const $btnResetDisposisiKeluar = $('#btnResetFilter_disposisiKeluar');

            function validateCustomDatesDisposisiKeluar() {
                if ($periodDisposisiKeluar.val() === 'custom') {
                    const s = $startDisposisiKeluar.val();
                    const e = $endDisposisiKeluar.val();
                    if (s && e && s > e) {
                        $startDisposisiKeluar.addClass('is-invalid');
                        $endDisposisiKeluar.addClass('is-invalid');
                        $dateErrorDisposisiKeluar.removeClass('d-none');
                        return false;
                    }
                }
                $startDisposisiKeluar.removeClass('is-invalid');
                $endDisposisiKeluar.removeClass('is-invalid');
                $dateErrorDisposisiKeluar.addClass('d-none');
                return true;
            }

            $actionDisposisiKeluar.on('change', function() {
                table.draw();
                setTimeout(function() {
                    table.columns.adjust();
                }, 0);
            });

            $periodDisposisiKeluar.on('change', function() {
                const val = $(this).val();
                if (val === 'custom') {
                    $customWrapperDisposisiKeluar.removeClass('d-none');
                } else {
                    $customWrapperDisposisiKeluar.addClass('d-none');
                    $startDisposisiKeluar.val('').removeClass('is-invalid');
                    $endDisposisiKeluar.val('').removeClass('is-invalid');
                    $dateErrorDisposisiKeluar.addClass('d-none');
                    table.draw();
                    setTimeout(function() {
                        table.columns.adjust();
                    }, 0);
                }
            });

            $startDisposisiKeluar.add($endDisposisiKeluar).on('change', function() {
                if (!validateCustomDatesDisposisiKeluar()) {
                    return;
                }
                table.draw();
                setTimeout(function() {
                    table.columns.adjust();
                }, 0);
            });

            $btnResetDisposisiKeluar.on('click', function() {
                $actionDisposisiKeluar.val('');
                $periodDisposisiKeluar.val('');
                $startDisposisiKeluar.val('').removeClass('is-invalid');
                $endDisposisiKeluar.val('').removeClass('is-invalid');
                $customWrapperDisposisiKeluar.addClass('d-none');
                $dateErrorDisposisiKeluar.addClass('d-none');
                table.search('').draw();
                setTimeout(function() {
                    table.columns.adjust();
                }, 0);
            });

            let disposisiKeluarAdjustTimer;
            const adjustDisposisiKeluarTable = function() {
                table.columns.adjust();
            };

            $(window).on('resize orientationchange', function() {
                window.clearTimeout(disposisiKeluarAdjustTimer);
                disposisiKeluarAdjustTimer = window.setTimeout(adjustDisposisiKeluarTable, 120);
            });

            if (window.visualViewport) {
                $(window.visualViewport).on('resize', function() {
                    window.clearTimeout(disposisiKeluarAdjustTimer);
                    disposisiKeluarAdjustTimer = window.setTimeout(adjustDisposisiKeluarTable, 120);
                });
            }

            table.on('draw.dt', adjustDisposisiKeluarTable);

            window.setTimeout(adjustDisposisiKeluarTable, 0);
            window.setTimeout(adjustDisposisiKeluarTable, 250);
        });
    </script>
@endpush

