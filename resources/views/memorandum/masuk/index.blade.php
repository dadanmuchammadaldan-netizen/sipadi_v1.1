@extends('layouts.app')

@section('title', 'Memorandum Masuk')

@push('styles')
    <style>
        .memo-masuk-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #memoMasukTable {
            width: 100% !important;
            table-layout: fixed;
            min-width: 1240px;
            margin-bottom: 0 !important;
        }

        #memoMasukTable thead th,
        #memoMasukTable tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem;
            color: #212529;
        }

        #memoMasukTable thead th {
            font-size: 0.8rem;
            font-weight: 700;
            line-height: 1.2;
            white-space: normal;
        }

        #memoMasukTable_wrapper {
            position: relative;
            width: 100% !important;
            max-width: 100% !important;
        }

        #memoMasukTable_wrapper .dataTables_paginate {
            display: flex;
            justify-content: flex-end;
            padding-top: 0.25rem;
        }

        #memoMasukTable_wrapper .dataTables_paginate .pagination {
            margin-bottom: 0;
        }

        #memoMasukTable_wrapper .dataTables_paginate .page-link {
            padding: 0.3rem 0.65rem;
            font-size: 0.82rem;
        }

        #memoMasukTable_wrapper .dataTables_info {
            font-size: 0.875rem;
            color: #495057;
            padding-top: 0.4rem;
        }

        @media (max-width: 767.98px) {
            #memoMasukTable_wrapper .dataTables_length {
                width: 100% !important;
                margin-bottom: 0.35rem;
            }

            #memoMasukTable_wrapper .dataTables_filter {
                width: 100% !important;
                justify-content: flex-start !important;
                margin-bottom: 0.65rem;
                text-align: left !important;
            }

            #memoMasukTable_wrapper .dataTables_filter label {
                max-width: 100% !important;
            }

            #memoMasukTable_wrapper .dataTables_info {
                text-align: center !important;
                font-size: 0.8rem !important;
                margin-bottom: 0.35rem;
                padding-top: 0;
            }

            #memoMasukTable_wrapper .dataTables_paginate {
                justify-content: center !important;
                margin-top: 0.25rem;
            }

            #memoMasukTable_wrapper .dataTables_paginate .pagination {
                flex-wrap: wrap !important;
                justify-content: center !important;
            }

            #memoMasukTable_wrapper .dataTables_paginate .page-link {
                padding: 0.25rem 0.45rem !important;
                font-size: 0.74rem !important;
            }
        }

        .memo-masuk-list-table thead th,
        .memo-masuk-list-table tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem;
            color: #212529;
        }

        .memo-masuk-list-table thead th {
            font-size: 0.8rem;
            line-height: 1.2;
            white-space: normal;
            font-weight: 700;
        }

        .memo-masuk-list-table tbody td small,
        .memo-masuk-list-table tbody td strong,
        .memo-masuk-list-table tbody td b {
            font-size: 0.875rem;
            font-weight: 400;
        }

        .memo-masuk-col-date {
            width: 104px;
        }

        .memo-masuk-col-number {
            width: 210px;
        }

        .memo-masuk-col-subject {
            width: auto;
            min-width: 320px;
        }

        .memo-masuk-col-signer {
            width: 230px;
        }

        .memo-masuk-col-tujuan {
            width: 260px;
        }

        .memo-masuk-col-action {
            width: 130px;
            white-space: nowrap;
            text-align: center;
        }

        .memo-masuk-text-clamp-2,
        .memo-masuk-text-clamp-3 {
            display: -webkit-box;
            overflow: hidden;
            -webkit-box-orient: vertical;
            word-break: break-word;
            line-height: 1.4;
        }

        .memo-masuk-text-clamp-2 {
            -webkit-line-clamp: 2;
            line-clamp: 2;
        }

        .memo-masuk-text-clamp-3 {
            -webkit-line-clamp: 3;
            line-clamp: 3;
        }

        .memo-masuk-signer {
            font-size: 0.875rem;
            line-height: 1.4;
            color: #212529;
        }

        .memo-masuk-signer-alias,
        .memo-masuk-signer-name {
            display: block;
            font-weight: 400;
            line-height: 1.4;
            color: #212529;
        }

        .memo-masuk-date-text,
        .memo-masuk-subject-text {
            color: #212529;
            font-size: 0.875rem;
            font-weight: 400;
            line-height: 1.4;
        }

        .memo-masuk-number-text {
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

        .memo-masuk-date-stack {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            line-height: 1.2;
            white-space: nowrap;
        }

        .memo-masuk-tujuan-list {
            margin: 0;
            padding-left: 1.35rem;
            list-style-type: decimal;
            list-style-position: outside;
            text-align: left;
        }

        .memo-masuk-tujuan-list li {
            display: list-item;
            margin-bottom: 10px;
            text-align: left;
            vertical-align: top;
        }

        .memo-masuk-tujuan-list li:last-child {
            margin-bottom: 0;
        }

        .memo-masuk-tujuan-list > li::marker {
            color: #212529;
            font-size: 0.875rem;
        }

        .memo-masuk-tujuan-more {
            display: inline-block;
            margin-top: 8px;
            white-space: nowrap;
        }

        .memo-masuk-action-group {
            display: inline-flex;
            flex-direction: row;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            max-width: 100%;
        }

        .memo-masuk-action-group .btn {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 32px;
        }

        .memo-masuk-disposisi-modal-list {
            margin: 0;
            padding-left: 1.35rem;
        }

        .memo-masuk-disposisi-modal-list li {
            margin-bottom: 0.35rem;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .memo-masuk-disposisi-modal-list li:last-child {
            margin-bottom: 0;
        }

        .memo-masuk-disposisi-more {
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .memo-masuk-disposisi-info-modal .modal-dialog {
            max-width: 560px;
        }

        .memo-masuk-disposisi-info-modal .modal-content {
            border: 0;
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: 0 1.25rem 2.5rem rgba(15, 23, 42, 0.18);
        }

        .memo-masuk-disposisi-info-modal .modal-header {
            padding: 1rem 1.25rem;
        }

        .memo-masuk-disposisi-info-modal .modal-body {
            max-height: 70vh;
            overflow-y: auto;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .memo-masuk-disposisi-info-modal .modal-footer {
            padding: 0.75rem 1.25rem 1rem;
            border-top: 1px solid rgba(0, 0, 0, 0.06);
            background: rgba(248, 250, 252, 0.9);
        }

        .memo-masuk-disposisi-info-modal .modal-footer .btn {
            min-width: 150px;
            white-space: normal;
            line-height: 1.2;
            text-align: center;
            overflow-wrap: anywhere;
            word-break: break-word;
        }


        .memo-masuk-card-tools {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.4rem;
        }
    </style>
@endpush

@section('content')

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Memorandum Masuk</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Memorandum Masuk</li>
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
                                <label for="memoMasukActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Aksi</label>
                                <select id="memoMasukActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
                                    <option value="">Semua</option>
                                    <option value="read:unread">Belum Dibaca</option>
                                    <option value="read:read">Sudah Dibaca</option>
                                    <option value="disposition:undone">Belum didisposisikan</option>
                                    <option value="disposition:done">Sudah didisposisikan</option>
                                </select>
                            </div>
                        </div>

                        <!-- Filter Tanggal -->
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="memoMasukDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 55px;">Tanggal</label>
                                <select id="memoMasukDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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
                        <div id="customDateRangeWrapper_memoMasuk" class="col-12 col-md-auto my-1 d-none">
                            <div class="d-flex align-items-center">
                                <input type="date" id="filterDateStart_memoMasuk" class="form-control form-control-sm mr-1" style="width: 140px;" title="Tanggal Mulai" />
                                <span class="text-muted small mx-1">s/d</span>
                                <input type="date" id="filterDateEnd_memoMasuk" class="form-control form-control-sm" style="width: 140px;" title="Tanggal Selesai" />
                            </div>
                        </div>

                        <!-- Tombol Reset Filter -->
                        <div class="col-12 col-md my-1 text-md-right ml-auto">
                            <button type="button" id="btnResetFilter_memoMasuk" class="btn btn-secondary btn-sm" title="Kembalikan semua filter ke awal">
                                <i class="fas fa-undo mr-1"></i> Reset Filter
                            </button>
                        </div>
                    </div>
                    <div id="filterDateError_memoMasuk" class="text-danger small mt-1 d-none font-weight-bold">
                        <i class="fas fa-exclamation-circle mr-1"></i> Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Memorandum Masuk</h3>
                    <div class="card-tools ml-auto">
                        <div class="memo-masuk-card-tools">
                            <a href="{{ route('memorandum.masuk.export.excel') }}" class="btn btn-success btn-sm">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </a>
                            <a href="{{ route('memorandum.masuk.export.pdf') }}" class="btn btn-danger btn-sm"
                                target="_blank">
                                <i class="fas fa-file-pdf"></i> Export PDF
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <table id="memoMasukTable"
                        class="table table-bordered table-striped table-hover memo-masuk-list-table">
                        <thead class="thead-light">
                            <tr>
                                <th class="memo-masuk-col-date" title="Tanggal">Tgl</th>
                                <th class="memo-masuk-col-number" title="Nomor Memo">No. Memo</th>
                                <th class="memo-masuk-col-signer">Dari</th>
                                <th class="memo-masuk-col-subject">Perihal</th>
                                <th class="memo-masuk-col-tujuan">Kepada</th>
                                <th class="text-center memo-masuk-col-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="memoMasukTableBody">
                            @if(!empty($initialRows))
                                @foreach($initialRows as $row)
                                    <tr data-read-status="{{ $row['read_status'] ?? '' }}" data-disposition-status="{{ $row['disposition_status'] ?? '' }}" data-date="{{ $row['date_raw'] ?? '' }}">
                                        <td class="memo-masuk-col-date" data-order="{{ $row['date_raw'] ?? '' }}">{!! $row['date'] !!}</td>
                                        <td class="memo-masuk-col-number">{!! $row['number'] !!}</td>
                                        <td class="memo-masuk-signer memo-masuk-col-signer">{!! $row['signer'] !!}</td>
                                        <td class="memo-masuk-col-subject">{!! $row['subject'] !!}</td>
                                        <td class="memo-masuk-col-tujuan">{!! $row['tujuan'] !!}</td>
                                        <td class="text-center memo-masuk-col-action">{!! $row['action'] !!}</td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- Global Modal for Lazy Loaded Disposisi Info -->
    <div class="modal fade memo-masuk-disposisi-info-modal" id="memoMasukDisposisiGlobalModal" tabindex="-1"
        role="dialog" aria-labelledby="memoMasukDisposisiGlobalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content" id="memoMasukDisposisiGlobalModalContent">
                <!-- Content loaded dynamically via AJAX -->
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            const table = $('#memoMasukTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'memo-masuk-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                serverSide: false, // Instant client-side (Non-AJAX)
                processing: false,
                responsive: false,
                autoWidth: false,
                scrollX: false,
                pageLength: 10,
                lengthMenu: [10, 20, 50, 100],
                order: [
                    [0, 'desc']
                ],
                columnDefs: [
                    { targets: [2, 4, 5], orderable: false },
                    { targets: 5, searchable: false }
                ],
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    zeroRecords: "Tidak ada data memorandum masuk yang cocok",
                    emptyTable: "Belum ada memorandum masuk",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ memo",
                    infoEmpty: "Menampilkan 0 - 0 dari 0 memo",
                    infoFiltered: "(difilter dari _MAX_ total memo)",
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
                const cardTop = $('#memoMasukTable').closest('.card').offset().top - 70;
                $('html, body').animate({ scrollTop: cardTop }, 200);
            });

            const $actionMemoMasuk = $('#memoMasukActionFilter');
            const $periodMemoMasuk = $('#memoMasukDatePeriod');
            const $startMemoMasuk = $('#filterDateStart_memoMasuk');
            const $endMemoMasuk = $('#filterDateEnd_memoMasuk');
            const $customWrapperMemoMasuk = $('#customDateRangeWrapper_memoMasuk');
            const $dateErrorMemoMasuk = $('#filterDateError_memoMasuk');
            const $btnResetMemoMasuk = $('#btnResetFilter_memoMasuk');

            function validateCustomDatesMemoMasuk() {
                if ($periodMemoMasuk.val() === 'custom') {
                    const s = $startMemoMasuk.val();
                    const e = $endMemoMasuk.val();
                    if (s && e && s > e) {
                        $startMemoMasuk.addClass('is-invalid');
                        $endMemoMasuk.addClass('is-invalid');
                        $dateErrorMemoMasuk.removeClass('d-none');
                        return false;
                    }
                }
                $startMemoMasuk.removeClass('is-invalid');
                $endMemoMasuk.removeClass('is-invalid');
                $dateErrorMemoMasuk.addClass('d-none');
                return true;
            }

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
                if (settings.nTable.id !== 'memoMasukTable') {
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

                const selectedAction = $actionMemoMasuk.val();
                const selectedPeriod = $periodMemoMasuk.val();
                const customStart = $startMemoMasuk.val();
                const customEnd = $endMemoMasuk.val();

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

            $actionMemoMasuk.on('change', function() {
                table.draw();
                table.columns.adjust();
            });

            $periodMemoMasuk.on('change', function() {
                const val = $(this).val();
                if (val === 'custom') {
                    $customWrapperMemoMasuk.removeClass('d-none');
                } else {
                    $customWrapperMemoMasuk.addClass('d-none');
                    $startMemoMasuk.val('').removeClass('is-invalid');
                    $endMemoMasuk.val('').removeClass('is-invalid');
                    $dateErrorMemoMasuk.addClass('d-none');
                    table.draw();
                    table.columns.adjust();
                }
            });

            $startMemoMasuk.add($endMemoMasuk).on('change', function() {
                if (!validateCustomDatesMemoMasuk()) {
                    return;
                }
                table.draw();
                table.columns.adjust();
            });

            $btnResetMemoMasuk.on('click', function() {
                $actionMemoMasuk.val('');
                $periodMemoMasuk.val('');
                $startMemoMasuk.val('').removeClass('is-invalid');
                $endMemoMasuk.val('').removeClass('is-invalid');
                $customWrapperMemoMasuk.addClass('d-none');
                $dateErrorMemoMasuk.addClass('d-none');
                table.search('').draw();
                table.columns.adjust();
            });

            // Lazy-load modal disposisi info on demand via AJAX
            $(document).on('click', '.btn-show-disposisi-info', function(e) {
                e.preventDefault();
                const url = $(this).data('url');
                const $modal = $('#memoMasukDisposisiGlobalModal');
                const $modalContent = $('#memoMasukDisposisiGlobalModalContent');

                $modalContent.html(`
                    <div class="modal-header card-header-bumn">
                        <h5 class="modal-title">Disposisi Sudah Dibuat</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body text-center py-5">
                        <div class="spinner-border text-primary mb-2" role="status">
                            <span class="sr-only">Memuat...</span>
                        </div>
                        <p class="text-muted mb-0">Memuat informasi disposisi...</p>
                    </div>
                `);

                $modal.modal('show');

                $.get(url, function(html) {
                    $modalContent.html(html);
                }).fail(function(xhr) {
                    let msg = 'Gagal memuat informasi disposisi. Silakan coba kembali.';
                    if (xhr.status === 403) {
                        msg = 'Anda tidak memiliki akses ke disposisi ini.';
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

            $(document).on('click', '.btn-toggle-disposisi-history', function(e) {
                e.preventDefault();
                $('#memoMasukAjaxHistorySection').slideToggle(200);
            });
        });
    </script>
@endpush
