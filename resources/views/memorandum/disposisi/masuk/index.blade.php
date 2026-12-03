@extends('layouts.app')

@section('title', 'Disposisi Memo Masuk')

@push('styles')
    <style>
        .disposisi-masuk-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #disposisiMasukTable {
            width: 100% !important;
            table-layout: fixed;
            min-width: 1240px;
            margin-bottom: 0 !important;
        }

        #disposisiMasukTable thead th,
        #disposisiMasukTable tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem;
            color: #212529;
        }

        #disposisiMasukTable thead th {
            font-size: 0.8rem;
            font-weight: 700;
            line-height: 1.2;
            white-space: normal;
        }

        #disposisiMasukTable_wrapper {
            position: relative;
            width: 100% !important;
            max-width: 100% !important;
        }

        #disposisiMasukTable_wrapper .dataTables_paginate {
            display: flex;
            justify-content: flex-end;
            padding-top: 0.25rem;
        }

        #disposisiMasukTable_wrapper .dataTables_paginate .pagination {
            margin-bottom: 0;
        }

        #disposisiMasukTable_wrapper .dataTables_paginate .page-link {
            padding: 0.3rem 0.65rem;
            font-size: 0.82rem;
        }

        #disposisiMasukTable_wrapper .dataTables_info {
            font-size: 0.875rem;
            color: #495057;
            padding-top: 0.4rem;
        }

        @media (max-width: 767.98px) {
            #disposisiMasukTable_wrapper .dataTables_length {
                width: 100% !important;
                margin-bottom: 0.35rem;
            }

            #disposisiMasukTable_wrapper .dataTables_filter {
                width: 100% !important;
                justify-content: flex-start !important;
                margin-bottom: 0.65rem;
                text-align: left !important;
            }

            #disposisiMasukTable_wrapper .dataTables_filter label {
                max-width: 100% !important;
            }

            #disposisiMasukTable_wrapper .dataTables_info {
                text-align: center !important;
                font-size: 0.8rem !important;
                margin-bottom: 0.35rem;
                padding-top: 0;
            }

            #disposisiMasukTable_wrapper .dataTables_paginate {
                justify-content: center !important;
                margin-top: 0.25rem;
            }

            #disposisiMasukTable_wrapper .dataTables_paginate .pagination {
                flex-wrap: wrap !important;
                justify-content: center !important;
            }

            #disposisiMasukTable_wrapper .dataTables_paginate .page-link {
                padding: 0.25rem 0.45rem !important;
                font-size: 0.74rem !important;
            }
        }

        .disposisi-masuk-list-table thead th,
        .disposisi-masuk-list-table tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem;
            color: #212529;
        }

        .disposisi-masuk-list-table thead th {
            font-size: 0.8rem;
            line-height: 1.2;
            white-space: normal;
            font-weight: 700;
        }

        .disposisi-masuk-list-table tbody td small,
        .disposisi-masuk-list-table tbody td strong,
        .disposisi-masuk-list-table tbody td b {
            font-size: 0.875rem;
            font-weight: 400;
        }

        .disposisi-masuk-col-date {
            width: 104px;
        }

        .disposisi-masuk-col-number {
            width: 210px;
        }

        .disposisi-masuk-col-from {
            width: 230px;
        }

        .disposisi-masuk-col-subject {
            width: auto;
            min-width: 320px;
        }

        .disposisi-masuk-col-recipient {
            width: 260px;
        }

        .disposisi-masuk-col-action {
            width: 130px;
            white-space: nowrap;
            text-align: center;
        }



        .disposisi-masuk-text-clamp-2,
        .disposisi-masuk-text-clamp-3 {
            display: -webkit-box;
            overflow: hidden;
            -webkit-box-orient: vertical;
            word-break: break-word;
            line-height: 1.4;
        }

        .disposisi-masuk-text-clamp-2 {
            -webkit-line-clamp: 2;
            line-clamp: 2;
        }

        .disposisi-masuk-text-clamp-3 {
            -webkit-line-clamp: 3;
            line-clamp: 3;
        }

        .disposisi-masuk-date-text,
        .disposisi-masuk-subject-text,
        .disposisi-masuk-recipient-text {
            color: #212529;
            font-size: 0.875rem;
            font-weight: 400;
            line-height: 1.4;
        }

        .disposisi-masuk-number-text {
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

        .disposisi-masuk-recipient-list {
            margin: 0;
            padding-left: 1.25rem;
            line-height: 1.35;
        }

        .disposisi-masuk-recipient-list li {
            margin-bottom: 0.35rem;
            overflow-wrap: anywhere;
        }

        .disposisi-masuk-recipient-list li:last-child {
            margin-bottom: 0;
        }

        .disposisi-masuk-recipient-more {
            display: inline-block;
            margin-top: 0.45rem;
            white-space: nowrap;
        }

        .disposisi-masuk-subject-text {
            display: block;
            overflow: visible;
            -webkit-line-clamp: unset;
            line-clamp: unset;
            -webkit-box-orient: initial;
            white-space: normal;
            word-break: break-word;
        }

        .disposisi-masuk-from {
            font-size: 0.875rem;
            line-height: 1.4;
            color: #212529;
        }

        .disposisi-masuk-from-role,
        .disposisi-masuk-from-name {
            display: block;
            font-weight: 400;
            line-height: 1.4;
            color: #212529;
        }

        .disposisi-masuk-action-icons {
            display: inline-flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            white-space: nowrap;
            flex-wrap: nowrap;
            min-width: 120px;
        }

        .disposisi-masuk-action-icons .btn {
            width: 32px;
            height: 32px;
            padding: 0;
            flex: 0 0 32px;
        }

        .disposisi-masuk-indicator,
        .disposisi-masuk-detail-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .disposisi-masuk-indicator {
            color: #fff;
            font-size: 14px;
        }

        .disposisi-masuk-indicator.is-read,
        .disposisi-masuk-indicator.is-done {
            background: var(--success);
        }

        .disposisi-masuk-indicator.is-unread,
        .disposisi-masuk-indicator.is-pending {
            background: var(--danger);
        }

        .disposisi-masuk-detail-button {
            font-size: 14px;
        }

        .disposisi-masuk-disposisi-modal-list {
            margin: 0;
            padding-left: 1.35rem;
        }

        .disposisi-masuk-disposisi-modal-list li {
            margin-bottom: 0.35rem;
            overflow-wrap: anywhere;
        }

        .disposisi-masuk-disposisi-modal-list li:last-child {
            margin-bottom: 0;
        }

        .disposisi-masuk-card-tools {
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


    </style>
@endpush

@section('content')

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Disposisi Memo Masuk</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Memorandum</li>
                        <li class="breadcrumb-item active">Disposisi Masuk</li>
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
                                <label for="disposisiMasukActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Filter</label>
                                <select id="disposisiMasukActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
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
                                <label for="disposisiMasukMemoDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Tanggal</label>
                                <select id="disposisiMasukMemoDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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
                        <div class="col-12 col-md-auto my-1 d-none" id="customDateRangeWrapper_disposisiMasukMemo">
                            <div class="d-flex align-items-center flex-wrap">
                                <div class="d-flex align-items-center mr-2 my-1">
                                    <label for="filterDateStart_disposisiMasukMemo" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap">Mulai</label>
                                    <input type="date" id="filterDateStart_disposisiMasukMemo" class="form-control form-control-sm" style="width: 140px;">
                                </div>
                                <div class="d-flex align-items-center mr-2 my-1">
                                    <label for="filterDateEnd_disposisiMasukMemo" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap">Akhir</label>
                                    <input type="date" id="filterDateEnd_disposisiMasukMemo" class="form-control form-control-sm" style="width: 140px;">
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-auto my-1">
                            <button type="button" id="btnResetFilter_disposisiMasukMemo" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </button>
                        </div>
                    </div>
                    <div id="filterDateError_disposisiMasukMemo" class="text-danger small mt-1 d-none">
                        Tanggal mulai tidak boleh lebih besar dari tanggal akhir.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Disposisi Memo Masuk</h3>
                    <div class="card-tools ml-auto">
                        <div class="disposisi-masuk-card-tools">
                            <a href="{{ route('memorandum.disposisi.masuk.export.excel') }}" class="btn btn-success btn-sm">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </a>
                            <a href="{{ route('memorandum.disposisi.masuk.export.pdf') }}" class="btn btn-danger btn-sm"
                                target="_blank">
                                <i class="fas fa-file-pdf"></i> Export PDF
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <table id="disposisiMasukTable"
                        class="table table-bordered table-striped table-hover disposisi-masuk-list-table">
                        <thead class="thead-light">
                            <tr>
                                <th class="disposisi-masuk-col-date" title="Tanggal">Tgl</th>
                                <th class="disposisi-masuk-col-number" title="Nomor Memo">No. Memo</th>
                                <th class="disposisi-masuk-col-from">Dari</th>
                                <th class="disposisi-masuk-col-subject">Perihal</th>
                                <th class="disposisi-masuk-col-recipient">Kepada</th>
                                <th class="text-center disposisi-masuk-col-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(!empty($initialRows))
                                @foreach($initialRows as $row)
                                    <tr data-read-status="{{ $row['read_status'] ?? '' }}" data-disposition-status="{{ $row['disposition_status'] ?? '' }}" data-date="{{ $row['date_raw'] ?? '' }}">
                                        <td class="disposisi-masuk-col-date" data-order="{{ $row['date_raw'] ?? '' }}">{!! $row['date'] !!}</td>
                                        <td class="disposisi-masuk-col-number">{!! $row['number'] !!}</td>
                                        <td class="disposisi-masuk-col-from">{!! $row['from'] !!}</td>
                                        <td class="disposisi-masuk-col-subject">{!! $row['subject'] !!}</td>
                                        <td class="disposisi-masuk-col-recipient">{!! $row['recipient'] !!}</td>
                                        <td class="text-center disposisi-masuk-col-action">{!! $row['action'] !!}</td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    {{-- Global Modal for Lazy-Loaded Follow-Up Disposisi Info --}}
    <div class="modal fade" id="disposisiMasukMemoGlobalModal" tabindex="-1" role="dialog"
        aria-labelledby="disposisiMasukMemoGlobalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" id="disposisiMasukMemoGlobalModalContent">
                <!-- Content loaded via AJAX on demand -->
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            const table = $('#disposisiMasukTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'disposisi-masuk-table-scroll'tr>>>" +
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
                    { targets: 5, searchable: false }
                ],
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada disposisi memo masuk",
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
                const cardTop = $('#disposisiMasukTable').closest('.card').offset().top - 70;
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
                if (settings.nTable.id !== 'disposisiMasukTable') {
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

                const selectedAction = $('#disposisiMasukActionFilter').val();
                const selectedPeriod = $('#disposisiMasukMemoDatePeriod').val();
                const customStart = $('#filterDateStart_disposisiMasukMemo').val();
                const customEnd = $('#filterDateEnd_disposisiMasukMemo').val();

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

            $('#disposisiMasukActionFilter').on('change', function() {
                table.draw();
                table.columns.adjust();
            });

            $('#disposisiMasukMemoDatePeriod').on('change', function() {
                const val = $(this).val();
                $('#filterDateError_disposisiMasukMemo').addClass('d-none');

                if (val === 'custom') {
                    $('#customDateRangeWrapper_disposisiMasukMemo').removeClass('d-none');
                } else {
                    $('#customDateRangeWrapper_disposisiMasukMemo').addClass('d-none');
                    $('#filterDateStart_disposisiMasukMemo').val('').removeClass('is-invalid');
                    $('#filterDateEnd_disposisiMasukMemo').val('').removeClass('is-invalid');
                    table.draw();
                    table.columns.adjust();
                }
            });

            $('#filterDateStart_disposisiMasukMemo, #filterDateEnd_disposisiMasukMemo').on('change', function() {
                const s = $('#filterDateStart_disposisiMasukMemo').val();
                const e = $('#filterDateEnd_disposisiMasukMemo').val();
                if (s && e && s > e) {
                    $('#filterDateError_disposisiMasukMemo').removeClass('d-none');
                    return;
                }
                $('#filterDateError_disposisiMasukMemo').addClass('d-none');
                table.draw();
                table.columns.adjust();
            });

            $('#btnResetFilter_disposisiMasukMemo').on('click', function() {
                $('#disposisiMasukActionFilter').val('');
                $('#disposisiMasukMemoDatePeriod').val('');
                $('#filterDateStart_disposisiMasukMemo').val('').removeClass('is-invalid');
                $('#filterDateEnd_disposisiMasukMemo').val('').removeClass('is-invalid');
                $('#customDateRangeWrapper_disposisiMasukMemo').addClass('d-none');
                $('#filterDateError_disposisiMasukMemo').addClass('d-none');

                table.search('').draw();
                table.columns.adjust();
            });

            // Lazy-load modal follow-up info on demand via AJAX
            $(document).on('click', '.btn-show-disposisi-masuk-followup', function(e) {
                e.preventDefault();
                const url = $(this).data('url');
                const $modal = $('#disposisiMasukMemoGlobalModal');
                const $modalContent = $('#disposisiMasukMemoGlobalModalContent');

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
        });
    </script>
@endpush
