@extends('layouts.app')

@section('title', 'Surat Masuk')

@push('styles')
<style>
    :root {
        --surat-masuk-col-priority: 0px;
        --surat-masuk-col-date: 84px;
        --surat-masuk-col-agenda: 170px;
        --surat-masuk-col-number: 210px;
        --surat-masuk-col-subject: 400px;
        --surat-masuk-col-sender: 320px;
        --surat-masuk-col-target: 260px;
        --surat-masuk-col-action: 144px;
    }

    .surat-masuk-list-body {
        overflow-x: hidden;
    }

    #suratMasukTable_wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }

    #suratMasukTable_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }

    #suratMasukTable,
    #suratMasukTable_wrapper table {
        width: 100% !important;
        table-layout: fixed;
        min-width: 1588px;
    }

    @media (max-width: 767.98px) {
        .surat-masuk-list-header {
            flex-direction: column;
            align-items: flex-start !important;
            gap: 0.75rem;
        }

        .surat-masuk-list-actions {
            margin-left: 0 !important;
            width: 100%;
            justify-content: flex-start;
            flex-wrap: wrap;
        }

        .surat-masuk-list-body {
            padding: 0.75rem !important;
        }
    }

    .surat-masuk-list-table thead th,
    .surat-masuk-list-table tbody td {
        box-sizing: border-box;
        font-size: 0.875rem;
        font-weight: 400;
        vertical-align: top;
        padding: 0.6rem 0.55rem;
        white-space: normal;
        word-break: normal;
        overflow-wrap: anywhere;
    }

    .surat-masuk-list-table thead th {
        font-size: 0.8rem;
        line-height: 1.2;
        font-weight: 700;
        vertical-align: middle;
    }

    .surat-masuk-list-table tbody td small,
    .surat-masuk-list-table tbody td strong,
    .surat-masuk-list-table tbody td b {
        font-size: 0.875rem;
        font-weight: 400;
    }

    .surat-masuk-col-priority,
    #suratMasukTable_wrapper .surat-masuk-col-priority,
    #suratMasukTable_wrapper th.d-none,
    #suratMasukTable_wrapper td.d-none {
        display: none !important;
        width: 0 !important;
        min-width: 0 !important;
        max-width: 0 !important;
        padding: 0 !important;
        border: 0 !important;
    }

    .surat-masuk-col-date {
        width: var(--surat-masuk-col-date);
        min-width: var(--surat-masuk-col-date);
        white-space: normal;
        text-align: center;
    }

    .surat-masuk-col-agenda {
        width: var(--surat-masuk-col-agenda);
        min-width: var(--surat-masuk-col-agenda);
    }

    .surat-masuk-col-number {
        width: var(--surat-masuk-col-number);
        min-width: var(--surat-masuk-col-number);
    }

    .surat-masuk-col-subject {
        width: var(--surat-masuk-col-subject);
        min-width: var(--surat-masuk-col-subject);
    }

    .surat-masuk-col-sender {
        width: var(--surat-masuk-col-sender);
        min-width: var(--surat-masuk-col-sender);
    }

    .surat-masuk-col-target {
        width: var(--surat-masuk-col-target);
        min-width: var(--surat-masuk-col-target);
    }

    .surat-masuk-col-action {
        width: var(--surat-masuk-col-action);
        min-width: var(--surat-masuk-col-action);
        white-space: nowrap;
        text-align: center;
    }

    #suratMasukTable_wrapper .dataTables_scrollHeadInner,
    #suratMasukTable_wrapper .dataTables_scrollHeadInner table,
    #suratMasukTable_wrapper .dataTables_scrollBody table {
        min-width: 1588px !important;
    }

    #suratMasukTable_wrapper .surat-masuk-col-date {
        width: var(--surat-masuk-col-date) !important;
        min-width: var(--surat-masuk-col-date) !important;
    }

    #suratMasukTable_wrapper .surat-masuk-col-agenda {
        width: var(--surat-masuk-col-agenda) !important;
        min-width: var(--surat-masuk-col-agenda) !important;
    }

    #suratMasukTable_wrapper .surat-masuk-col-number {
        width: var(--surat-masuk-col-number) !important;
        min-width: var(--surat-masuk-col-number) !important;
    }

    #suratMasukTable_wrapper .surat-masuk-col-subject {
        width: var(--surat-masuk-col-subject) !important;
        min-width: var(--surat-masuk-col-subject) !important;
    }

    #suratMasukTable_wrapper .surat-masuk-col-sender {
        width: var(--surat-masuk-col-sender) !important;
        min-width: var(--surat-masuk-col-sender) !important;
    }

    #suratMasukTable_wrapper .surat-masuk-col-target {
        width: var(--surat-masuk-col-target) !important;
        min-width: var(--surat-masuk-col-target) !important;
    }

    #suratMasukTable_wrapper .surat-masuk-col-action {
        width: var(--surat-masuk-col-action) !important;
        min-width: var(--surat-masuk-col-action) !important;
    }

    .surat-masuk-date-stack {
        display: inline-block;
        min-width: 3.5rem;
        line-height: 1.2;
        text-align: center;
        white-space: normal;
        word-break: keep-all;
    }

    .surat-masuk-date-stack span {
        display: block;
        white-space: nowrap;
    }

    .surat-masuk-text-clamp-2,
    .surat-masuk-text-clamp-3 {
        display: -webkit-box;
        overflow: hidden;
        -webkit-box-orient: vertical;
        word-break: break-word;
        line-height: 1.4;
    }

    .surat-masuk-text-clamp-2 {
        -webkit-line-clamp: 2;
        line-clamp: 2;
    }

    .surat-masuk-text-clamp-3 {
        -webkit-line-clamp: 3;
        line-clamp: 3;
    }

    .surat-masuk-text-wrap {
        display: block;
        overflow-wrap: anywhere;
        word-break: break-word;
        white-space: normal;
        line-height: 1.4;
    }

    .surat-masuk-target {
        font-size: 0.875rem;
        font-weight: 400;
        line-height: 1.3;
        color: #212529;
    }

    .surat-masuk-target-role {
        display: block;
    }

    .surat-masuk-target-list {
        margin: 0;
        padding-left: 1.1rem;
        line-height: 1.35;
    }

    .surat-masuk-target-more {
        display: block;
        margin-top: 0.15rem;
        color: #6c757d;
    }

    .surat-masuk-target-name {
        display: block;
        margin-top: 0.15rem;
        font-size: 0.875rem;
        font-weight: 400;
        line-height: 1.3;
        color: #212529;
    }

    .surat-status-text {
        display: inline-block;
        margin-top: 0.25rem;
        font-size: 0.875rem;
        font-weight: 400;
    }

    .surat-status-text.is-seen {
        color: #198754;
    }

    .surat-status-text.is-unseen {
        color: #dc3545;
    }

    .surat-masuk-target-separator {
        color: #212529;
        font-weight: 400;
    }

    .surat-action-group {
        display: inline-flex;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        max-width: 100%;
    }

    .surat-masuk-list-table thead th.surat-masuk-col-action,
    .surat-masuk-list-table tbody td.surat-masuk-col-action {
        width: var(--surat-masuk-col-action);
        min-width: var(--surat-masuk-col-action);
        white-space: nowrap;
    }

    .surat-masuk-list-table .surat-masuk-action-cell .btn {
        width: 36px;
        height: 36px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.45rem;
        flex: 0 0 36px;
    }

    .surat-masuk-list-table .surat-masuk-action-cell .btn i {
        margin: 0 !important;
    }

    .surat-masuk-th-compact {
        display: inline-block;
        line-height: 1.15;
    }

    .surat-masuk-list-card {
        border: 0;
        border-radius: 0.5rem;
        overflow: hidden;
    }

    .surat-masuk-list-header {
        background: #0067ac;
        color: #fff;
        border-bottom: 0;
        padding: 0.9rem 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .surat-masuk-list-header .card-title {
        color: #fff;
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 1.1rem;
        font-weight: 700;
    }

    .surat-masuk-list-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.5rem;
        margin-left: auto;
    }

    .surat-masuk-list-accent {
        height: 4px;
        background: #84c725;
    }

    .surat-masuk-list-body {
        padding: 1.4rem;
    }

    .surat-masuk-list-body .dataTables_wrapper .row:first-child {
        margin-bottom: 0.75rem;
    }

    .surat-masuk-list-body .dataTables_wrapper .row:last-child {
        margin-top: 0.75rem;
    }

    .surat-masuk-list-body .dataTables_filter,
    .surat-masuk-list-body .dataTables_length {
        margin-bottom: 0.25rem;
    }

    .surat-masuk-list-table thead.thead-light th {
        background-color: #f1f3f5;
    }

    .surat-masuk-resizable-table thead th {
        position: relative;
        user-select: none;
    }

    .surat-masuk-resizable-table thead th .resize-handle {
        position: absolute;
        top: 0;
        right: -4px;
        width: 8px;
        height: 100%;
        cursor: col-resize;
        z-index: 2;
    }

    .surat-masuk-resizable-table thead th .resize-handle::after {
        content: '';
        position: absolute;
        top: 20%;
        bottom: 20%;
        left: 50%;
        width: 2px;
        transform: translateX(-50%);
        background: rgba(0, 103, 172, 0.18);
        border-radius: 999px;
    }

    .surat-masuk-resizable-table.is-resizing,
    .surat-masuk-resizable-table.is-resizing * {
        cursor: col-resize !important;
        user-select: none !important;
    }


    /* [PATCH] Nonaktifkan handle column resize manual. */
    table thead th .resize-handle {
        display: none !important;
        pointer-events: none !important;
        cursor: default !important;
    }
    </style>
@endpush

@section('content')

<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Surat Masuk</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Surat</li>
                    <li class="breadcrumb-item active">Surat Masuk</li>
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
                    <!-- Filter Aksi -->
                    <div class="col-12 col-md-auto my-1">
                        <div class="d-flex align-items-center">
                            <label for="suratMasukActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Aksi</label>
                            <select id="suratMasukActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
                                <option value="">Semua</option>
                                <option value="read:unread">Belum Dibaca</option>
                                <option value="read:read">Sudah Dibaca</option>
                                <option value="disposition:undone">Belum Disposisi</option>
                                <option value="disposition:done">Sudah Disposisi</option>
                            </select>
                        </div>
                    </div>

                    <!-- Filter Tanggal -->
                    <div class="col-12 col-md-auto my-1">
                        <div class="d-flex align-items-center">
                            <label for="suratMasukDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 55px;">Tanggal</label>
                            <select id="suratMasukDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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
                    <div id="customDateRangeWrapper_suratMasuk" class="col-12 col-md-auto my-1 d-none">
                        <div class="d-flex align-items-center">
                            <input type="date" id="filterDateStart_suratMasuk" class="form-control form-control-sm mr-1" style="width: 140px;" title="Tanggal Mulai" />
                            <span class="text-muted small mx-1">s/d</span>
                            <input type="date" id="filterDateEnd_suratMasuk" class="form-control form-control-sm" style="width: 140px;" title="Tanggal Selesai" />
                        </div>
                    </div>

                    <!-- Tombol Reset Filter -->
                    <div class="col-12 col-md my-1 text-md-right ml-auto">
                        <button type="button" id="btnResetFilter_suratMasuk" class="btn btn-secondary btn-sm" title="Kembalikan semua filter ke awal">
                            <i class="fas fa-undo mr-1"></i> Reset Filter
                        </button>
                    </div>
                </div>
                <div id="filterDateError_suratMasuk" class="text-danger small mt-1 d-none font-weight-bold">
                    <i class="fas fa-exclamation-circle mr-1"></i> Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.
                </div>
            </div>
        </div>

        <div class="card shadow-sm surat-masuk-list-card">
            <div class="card-header surat-masuk-list-header">
                <h3 class="card-title">
                    <i class="fas fa-inbox" aria-hidden="true"></i>
                    <span>Surat Masuk</span>
                </h3>
                <div class="surat-masuk-list-actions">
                    <a href="{{ route('surat.masuk.export.excel') }}" class="btn btn-success btn-sm">
                        <i class="fas fa-file-excel mr-1"></i>Export Excel
                    </a>
                    <a href="{{ route('surat.masuk.export.pdf') }}" class="btn btn-danger btn-sm" target="_blank"
                        rel="noopener">
                        <i class="fas fa-file-pdf mr-1"></i>Export PDF
                    </a>
                </div>
            </div>
            <div class="surat-masuk-list-accent"></div>
            <div class="card-body surat-masuk-list-body">
                {{-- Desktop Table Start --}}
                <table id="suratMasukTable"
                    class="table table-bordered table-striped table-hover surat-masuk-list-table surat-masuk-resizable-table">
                    <colgroup>
                        <col class="surat-masuk-col-priority">
                        <col class="surat-masuk-col-date">
                        <col class="surat-masuk-col-agenda">
                        <col class="surat-masuk-col-number">
                        <col class="surat-masuk-col-subject">
                        <col class="surat-masuk-col-sender">
                        <col class="surat-masuk-col-target">
                        <col class="surat-masuk-col-action">
                    </colgroup>
                    <thead class="thead-light">
                        <tr>
                            <th class="d-none">Prioritas</th>
                            <th class="surat-masuk-col-date" title="Tanggal Terima">
                                <span class="surat-masuk-th-compact">Tgl</span>
                            </th>
                            <th class="surat-masuk-col-agenda" title="Nomor Agenda">No. Agenda</th>
                            <th class="surat-masuk-col-number" title="Nomor Surat">No. Surat</th>
                            <th class="surat-masuk-col-subject">Perihal</th>
                            <th class="surat-masuk-col-sender">Dari</th>
                            <th class="surat-masuk-col-target">Kepada</th>
                            <th class="text-center surat-masuk-col-action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(!empty($initialRows))
                            @foreach($initialRows as $row)
                                <tr data-read-status="{{ $row['read_status'] ?? '' }}" data-disposition-status="{{ $row['disposition_status'] ?? '' }}" data-date="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">
                                    <td class="surat-masuk-col-priority d-none">{!! $row['priority'] ?? '' !!}</td>
                                    <td class="surat-masuk-col-date" data-order="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">{!! $row['date'] ?? '' !!}</td>
                                    <td class="surat-masuk-col-agenda">{!! $row['agenda'] ?? '' !!}</td>
                                    <td class="surat-masuk-col-number">{!! $row['number'] ?? '' !!}</td>
                                    <td class="surat-masuk-col-subject">{!! $row['subject'] ?? '' !!}</td>
                                    <td class="surat-masuk-col-sender">{!! $row['sender'] ?? '' !!}</td>
                                    <td class="surat-masuk-col-target">{!! $row['target'] ?? '' !!}</td>
                                    <td class="text-center surat-masuk-action-cell surat-masuk-col-action">{!! $row['action'] ?? '' !!}</td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
                {{-- Desktop Table End --}}
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    $(function() {
        const table = $('#suratMasukTable').DataTable({
            serverSide: false, // Instant client-side (Non-AJAX)
            processing: false,
            responsive: false,
            autoWidth: false,
            scrollX: true,
            order: [
                [0, 'asc'],
                [1, 'desc']
            ],
            pageLength: 10,
            lengthMenu: [10, 20, 50, 100],
            columnDefs: [
                {
                    targets: 0,
                    visible: false,
                    searchable: false
                },
                {
                    targets: 7,
                    orderable: false,
                    searchable: false
                }
            ],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                emptyTable: "Belum ada surat masuk",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ surat",
                infoEmpty: "Menampilkan 0 - 0 dari 0 surat",
                infoFiltered: "(disaring dari _MAX_ total surat)",
                zeroRecords: "Tidak ditemukan surat yang sesuai",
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
            const cardTop = $('#suratMasukTable').closest('.card').offset().top - 70;
            $('html, body').animate({ scrollTop: cardTop }, 200);
        });

        function matchDateSurat(rowDateStr, period, customStart, customEnd) {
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
            if (settings.nTable.id !== 'suratMasukTable') {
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

            const selectedAction = $('#suratMasukActionFilter').val();
            const selectedPeriod = $('#suratMasukDatePeriod').val();
            const customStart = $('#filterDateStart_suratMasuk').val();
            const customEnd = $('#filterDateEnd_suratMasuk').val();

            if (selectedAction) {
                if (selectedAction === 'read:unread' && rowRead !== 'unread') return false;
                if (selectedAction === 'read:read' && rowRead !== 'read') return false;
                if (selectedAction === 'disposition:undone' && rowDisp !== 'undone') return false;
                if (selectedAction === 'disposition:done' && rowDisp !== 'done') return false;
            }

            if (!matchDateSurat(rowDate, selectedPeriod, customStart, customEnd)) {
                return false;
            }

            return true;
        });



        function appendResizeHandles() {
            const $headers = $('#suratMasukTable thead th');
            $headers.each(function(index) {
                if (index === $headers.length - 1) {
                    return;
                }

                if (!$(this).find('.resize-handle').length) {
                    $(this).append('<span class="resize-handle" aria-hidden="true"></span>');
                }
            });

        }


        function syncWidthsFromStorage() {
            const raw = window.localStorage.getItem('sipadi.suratMasuk.columnWidths');
            if (!raw) {
                return;
            }

            try {
                const widths = JSON.parse(raw);
                const keys = ['date', 'agenda', 'number', 'subject', 'sender', 'target', 'action'];

                keys.forEach(function(key) {
                    if (!widths[key]) {
                        return;
                    }

                    document.documentElement.style.setProperty('--surat-masuk-col-' + key, widths[key] + 'px');
                });
            } catch (error) {
                window.localStorage.removeItem('sipadi.suratMasuk.columnWidths');
            }
        }

        function persistWidths() {
            const styles = getComputedStyle(document.documentElement);
            const widths = {
                date: parseInt(styles.getPropertyValue('--surat-masuk-col-date'), 10),
                agenda: parseInt(styles.getPropertyValue('--surat-masuk-col-agenda'), 10),
                number: parseInt(styles.getPropertyValue('--surat-masuk-col-number'), 10),
                subject: parseInt(styles.getPropertyValue('--surat-masuk-col-subject'), 10),
                sender: parseInt(styles.getPropertyValue('--surat-masuk-col-sender'), 10),
                target: parseInt(styles.getPropertyValue('--surat-masuk-col-target'), 10),
                action: parseInt(styles.getPropertyValue('--surat-masuk-col-action'), 10)
            };

            window.localStorage.setItem('sipadi.suratMasuk.columnWidths', JSON.stringify(widths));
        }

        function bindResizeHandles() {
            const minWidths = {
                date: 80,
                agenda: 150,
                number: 170,
                subject: 300,
                sender: 260,
                target: 220,
                action: 144
            };
            const keys = ['date', 'agenda', 'number', 'subject', 'sender', 'target'];
            let active = null;

            $('#suratMasukTable thead').on('mousedown', '.resize-handle', function(event) {
                const $th = $(this).closest('th');
                const index = $th.index();
                const key = keys[index];

                if (!key) {
                    return;
                }

                const styles = getComputedStyle(document.documentElement);

                active = {
                    key: key,
                    startX: event.pageX,
                    startWidth: parseInt(styles.getPropertyValue('--surat-masuk-col-' + key), 10)
                };

                $('#suratMasukTable').addClass('is-resizing');
                event.preventDefault();
            });

            $(document).on('mousemove.suratMasukResize', function(event) {
                if (!active) {
                    return;
                }

                const delta = event.pageX - active.startX;
                const nextWidth = Math.max(minWidths[active.key], active.startWidth + delta);
                document.documentElement.style.setProperty('--surat-masuk-col-' + active.key, nextWidth + 'px');
                table.columns.adjust();
            });

            $(document).on('mouseup.suratMasukResize', function() {
                if (!active) {
                    return;
                }

                active = null;
                $('#suratMasukTable').removeClass('is-resizing');
                persistWidths();
                table.columns.adjust().draw(false);
            });
        }

        let suratMasukAdjustTimer;
        const adjustSuratMasukTable = function() {
            table.columns.adjust();
        };

        $(window).on('resize orientationchange', function() {
            window.clearTimeout(suratMasukAdjustTimer);
            suratMasukAdjustTimer = window.setTimeout(adjustSuratMasukTable, 120);
        });

        if (window.visualViewport) {
            $(window.visualViewport).on('resize', function() {
                window.clearTimeout(suratMasukAdjustTimer);
                suratMasukAdjustTimer = window.setTimeout(adjustSuratMasukTable, 120);
            });
        }

        const $actionMasuk = $('#suratMasukActionFilter');
        const $periodMasuk = $('#suratMasukDatePeriod');
        const $startMasuk = $('#filterDateStart_suratMasuk');
        const $endMasuk = $('#filterDateEnd_suratMasuk');
        const $customWrapperMasuk = $('#customDateRangeWrapper_suratMasuk');
        const $dateErrorMasuk = $('#filterDateError_suratMasuk');
        const $btnResetMasuk = $('#btnResetFilter_suratMasuk');

        function validateCustomDatesSuratMasuk() {
            if ($periodMasuk.val() === 'custom') {
                const s = $startMasuk.val();
                const e = $endMasuk.val();
                if (s && e && s > e) {
                    $startMasuk.addClass('is-invalid');
                    $endMasuk.addClass('is-invalid');
                    $dateErrorMasuk.removeClass('d-none');
                    return false;
                }
            }
            $startMasuk.removeClass('is-invalid');
            $endMasuk.removeClass('is-invalid');
            $dateErrorMasuk.addClass('d-none');
            return true;
        }

        $actionMasuk.on('change', function() {
            table.draw();
            setTimeout(function() {
                table.columns.adjust();
            }, 0);
        });

        $periodMasuk.on('change', function() {
            const val = $(this).val();
            if (val === 'custom') {
                $customWrapperMasuk.removeClass('d-none');
            } else {
                $customWrapperMasuk.addClass('d-none');
                $startMasuk.val('').removeClass('is-invalid');
                $endMasuk.val('').removeClass('is-invalid');
                $dateErrorMasuk.addClass('d-none');
                table.draw();
                setTimeout(function() {
                    table.columns.adjust();
                }, 0);
            }
        });

        $startMasuk.add($endMasuk).on('change', function() {
            if (!validateCustomDatesSuratMasuk()) {
                return;
            }
            table.draw();
            setTimeout(function() {
                table.columns.adjust();
            }, 0);
        });

        $btnResetMasuk.on('click', function() {
            $actionMasuk.val('');
            $periodMasuk.val('');
            $startMasuk.val('').removeClass('is-invalid');
            $endMasuk.val('').removeClass('is-invalid');
            $customWrapperMasuk.addClass('d-none');
            $dateErrorMasuk.addClass('d-none');
            table.search('').draw();
            setTimeout(function() {
                table.columns.adjust();
            }, 0);
        });


        window.setTimeout(adjustSuratMasukTable, 0);
        window.setTimeout(adjustSuratMasukTable, 250);

        const ENABLE_COLUMN_RESIZE = false;
        table.columns.adjust().draw(false);
        if (!ENABLE_COLUMN_RESIZE) {
            return;
        }
        syncWidthsFromStorage();
        appendResizeHandles();
        bindResizeHandles();

    });
</script>
@endpush
