@extends('layouts.app')

@section('title', 'Memorandum Keluar')

@push('styles')
    <style>
        .memo-keluar-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #memoKeluarTable {
            width: 100% !important;
            table-layout: fixed;
            min-width: 1240px;
            margin-bottom: 0 !important;
        }

        #memoKeluarTable thead th,
        #memoKeluarTable tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem;
            color: #212529;
        }

        #memoKeluarTable thead th {
            font-size: 0.8rem;
            font-weight: 700;
            line-height: 1.2;
            white-space: normal;
        }

        #memoKeluarTable_wrapper {
            position: relative;
            width: 100% !important;
            max-width: 100% !important;
        }

        #memoKeluarTable_wrapper .dataTables_paginate {
            display: flex;
            justify-content: flex-end;
            padding-top: 0.25rem;
        }

        #memoKeluarTable_wrapper .dataTables_paginate .pagination {
            margin-bottom: 0;
        }

        #memoKeluarTable_wrapper .dataTables_paginate .page-link {
            padding: 0.3rem 0.65rem;
            font-size: 0.82rem;
        }

        #memoKeluarTable_wrapper .dataTables_info {
            font-size: 0.875rem;
            color: #495057;
            padding-top: 0.4rem;
        }

        @media (max-width: 767.98px) {
            #memoKeluarTable_wrapper .dataTables_length {
                width: 100% !important;
                margin-bottom: 0.35rem;
            }

            #memoKeluarTable_wrapper .dataTables_filter {
                width: 100% !important;
                justify-content: flex-start !important;
                margin-bottom: 0.65rem;
                text-align: left !important;
            }

            #memoKeluarTable_wrapper .dataTables_filter label {
                max-width: 100% !important;
            }

            #memoKeluarTable_wrapper .dataTables_info {
                text-align: center !important;
                font-size: 0.8rem !important;
                margin-bottom: 0.35rem;
                padding-top: 0;
            }

            #memoKeluarTable_wrapper .dataTables_paginate {
                justify-content: center !important;
                margin-top: 0.25rem;
            }

            #memoKeluarTable_wrapper .dataTables_paginate .pagination {
                flex-wrap: wrap !important;
                justify-content: center !important;
            }

            #memoKeluarTable_wrapper .dataTables_paginate .page-link {
                padding: 0.25rem 0.45rem !important;
                font-size: 0.74rem !important;
            }
        }

        .memo-keluar-list-table thead th,
        .memo-keluar-list-table tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem;
            color: #212529;
        }

        .memo-keluar-list-table thead th {
            font-size: 0.8rem;
            line-height: 1.2;
            white-space: normal;
            font-weight: 700;
        }

        .memo-keluar-list-table tbody td small,
        .memo-keluar-list-table tbody td strong,
        .memo-keluar-list-table tbody td b {
            font-size: 0.875rem;
            font-weight: 400;
        }

        .memo-keluar-col-date {
            width: 104px;
        }

        .memo-keluar-col-number {
            width: 210px;
        }

        .memo-keluar-col-signer {
            width: 230px;
        }

        .memo-keluar-col-subject {
            width: auto;
            min-width: 320px;
        }

        .memo-keluar-col-tujuan {
            width: 260px;
        }

        .memo-keluar-col-action {
            width: 130px;
            white-space: nowrap;
            text-align: center;
        }



        .memo-keluar-text-clamp-2,
        .memo-keluar-text-clamp-3 {
            display: -webkit-box;
            overflow: hidden;
            -webkit-box-orient: vertical;
            word-break: break-word;
            line-height: 1.4;
        }

        .memo-keluar-text-clamp-2 {
            -webkit-line-clamp: 2;
            line-clamp: 2;
        }

        .memo-keluar-text-clamp-3 {
            -webkit-line-clamp: 3;
            line-clamp: 3;
        }

        .memo-keluar-signer {
            font-size: 0.875rem;
            line-height: 1.4;
            color: #212529;
        }

        .memo-keluar-signer-alias,
        .memo-keluar-signer-name {
            display: block;
            font-weight: 400;
            line-height: 1.4;
            color: #212529;
        }

        .memo-keluar-date-text,
        .memo-keluar-subject-text,
        .memo-keluar-distribution-text {
            color: #212529;
            font-size: 0.875rem;
            font-weight: 400;
            line-height: 1.4;
        }

        .memo-keluar-number-text {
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

        .memo-keluar-tujuan-list {
            margin: 0;
            padding-left: 1.35rem;
            line-height: 1.4;
        }

        .memo-keluar-tujuan-list li {
            margin-bottom: 8px;
            overflow-wrap: anywhere;
        }

        .memo-keluar-tujuan-list li:last-child {
            margin-bottom: 0;
        }

        .memo-keluar-tujuan-list .badge.badge-secondary {
            background-color: #6c757d !important;
            color: #ffffff !important;
        }

        .memo-keluar-tujuan-more {
            display: inline-block;
            margin-top: 8px;
        }

        .memo-keluar-action-group {
            display: inline-flex;
            flex-direction: row;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            max-width: 100%;
        }

        .memo-keluar-action-group .btn {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 32px;
        }

        .memo-keluar-card-tools {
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
                    <h1>Memorandum Keluar</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Memorandum Keluar</li>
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
                                <label for="memoKeluarActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Aksi</label>
                                <select id="memoKeluarActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
                                    <option value="">Semua</option>
                                    <option value="read:unread">Belum Dibaca</option>
                                    <option value="read:read">Sudah Dibaca</option>
                                    <option value="distribution:undone">Belum Distribusi</option>
                                    <option value="distribution:done">Sudah Distribusi</option>
                                </select>
                            </div>
                        </div>

                        <!-- Filter Tanggal -->
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="memoKeluarDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 55px;">Tanggal</label>
                                <select id="memoKeluarDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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
                        <div id="customDateRangeWrapper_memoKeluar" class="col-12 col-md-auto my-1 d-none">
                            <div class="d-flex align-items-center">
                                <input type="date" id="filterDateStart_memoKeluar" class="form-control form-control-sm mr-1" style="width: 140px;" title="Tanggal Mulai" />
                                <span class="text-muted small mx-1">s/d</span>
                                <input type="date" id="filterDateEnd_memoKeluar" class="form-control form-control-sm" style="width: 140px;" title="Tanggal Selesai" />
                            </div>
                        </div>

                        <!-- Tombol Reset Filter -->
                        <div class="col-12 col-md my-1 text-md-right ml-auto">
                            <button type="button" id="btnResetFilter_memoKeluar" class="btn btn-secondary btn-sm" title="Kembalikan semua filter ke awal">
                                <i class="fas fa-undo mr-1"></i> Reset Filter
                            </button>
                        </div>
                    </div>
                    <div id="filterDateError_memoKeluar" class="text-danger small mt-1 d-none font-weight-bold">
                        <i class="fas fa-exclamation-circle mr-1"></i> Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Memorandum Keluar</h3>
                    <div class="card-tools ml-auto">
                        <div class="memo-keluar-card-tools">
                            <a href="{{ route('memorandum.keluar.export.excel') }}" class="btn btn-success btn-sm">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </a>
                            <a href="{{ route('memorandum.keluar.export.pdf') }}" class="btn btn-danger btn-sm"
                                target="_blank">
                                <i class="fas fa-file-pdf"></i> Export PDF
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <table id="memoKeluarTable"
                        class="table table-bordered table-striped table-hover memo-keluar-list-table">
                        <thead class="thead-light">
                            <tr>
                                <th class="memo-keluar-col-date" title="Tanggal">Tgl</th>
                                <th class="memo-keluar-col-number" title="Nomor Memo">No. Memo</th>
                                <th class="memo-keluar-col-signer">Dari</th>
                                <th class="memo-keluar-col-subject">Perihal</th>
                                <th class="memo-keluar-col-tujuan">Kepada</th>
                                <th class="text-center memo-keluar-col-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="memoKeluarTableBody">
                            @if(!empty($initialRows))
                                @foreach($initialRows as $row)
                                    <tr data-read-status="{{ $row['read_status'] ?? '' }}" data-distribution-status="{{ $row['distribution_status'] ?? '' }}" data-date="{{ $row['date_raw'] ?? '' }}">
                                        <td class="memo-keluar-col-date" data-order="{{ $row['date_raw'] ?? '' }}">{!! $row['date'] !!}</td>
                                        <td class="memo-keluar-col-number">{!! $row['number'] !!}</td>
                                        <td class="memo-keluar-signer memo-keluar-col-signer">{!! $row['signer'] !!}</td>
                                        <td class="memo-keluar-col-subject">{!! $row['subject'] !!}</td>
                                        <td class="memo-keluar-col-tujuan">{!! $row['recipient'] !!}</td>
                                        <td class="text-center memo-keluar-col-action">{!! $row['action'] !!}</td>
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
            const table = $('#memoKeluarTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'memo-keluar-table-scroll'tr>>>" +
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
                    zeroRecords: "Tidak ada data memorandum keluar yang cocok",
                    emptyTable: "Belum ada memorandum keluar",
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
                const cardTop = $('#memoKeluarTable').closest('.card').offset().top - 70;
                $('html, body').animate({ scrollTop: cardTop }, 200);
            });

            const $actionMemoKeluar = $('#memoKeluarActionFilter');
            const $periodMemoKeluar = $('#memoKeluarDatePeriod');
            const $startMemoKeluar = $('#filterDateStart_memoKeluar');
            const $endMemoKeluar = $('#filterDateEnd_memoKeluar');
            const $customWrapperMemoKeluar = $('#customDateRangeWrapper_memoKeluar');
            const $dateErrorMemoKeluar = $('#filterDateError_memoKeluar');
            const $btnResetMemoKeluar = $('#btnResetFilter_memoKeluar');

            function validateCustomDatesMemoKeluar() {
                if ($periodMemoKeluar.val() === 'custom') {
                    const s = $startMemoKeluar.val();
                    const e = $endMemoKeluar.val();
                    if (s && e && s > e) {
                        $startMemoKeluar.addClass('is-invalid');
                        $endMemoKeluar.addClass('is-invalid');
                        $dateErrorMemoKeluar.removeClass('d-none');
                        return false;
                    }
                }
                $startMemoKeluar.removeClass('is-invalid');
                $endMemoKeluar.removeClass('is-invalid');
                $dateErrorMemoKeluar.addClass('d-none');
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
                if (settings.nTable.id !== 'memoKeluarTable') {
                    return true;
                }

                const trNode = settings.aoData && settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
                let rowRead = '';
                let rowDist = '';
                let rowDate = '';

                if (trNode) {
                    rowRead = trNode.getAttribute('data-read-status') || '';
                    rowDist = trNode.getAttribute('data-distribution-status') || '';
                    rowDate = trNode.getAttribute('data-date') || '';
                    if (!rowDate) {
                        const dateEl = trNode.querySelector('[data-order]');
                        if (dateEl) {
                            rowDate = dateEl.getAttribute('data-order') || '';
                        }
                    }
                }

                const selectedAction = $actionMemoKeluar.val();
                const selectedPeriod = $periodMemoKeluar.val();
                const customStart = $startMemoKeluar.val();
                const customEnd = $endMemoKeluar.val();

                if (selectedAction) {
                    if (selectedAction === 'read:unread' && rowRead !== 'unread') return false;
                    if (selectedAction === 'read:read' && rowRead !== 'read') return false;
                    if (selectedAction === 'distribution:undone' && rowDist !== 'undone') return false;
                    if (selectedAction === 'distribution:done' && rowDist !== 'done') return false;
                }

                if (!matchDateMemo(rowDate, selectedPeriod, customStart, customEnd)) {
                    return false;
                }

                return true;
            });

            $actionMemoKeluar.on('change', function() {
                table.draw();
                table.columns.adjust();
            });

            $periodMemoKeluar.on('change', function() {
                const val = $(this).val();
                if (val === 'custom') {
                    $customWrapperMemoKeluar.removeClass('d-none');
                } else {
                    $customWrapperMemoKeluar.addClass('d-none');
                    $startMemoKeluar.val('').removeClass('is-invalid');
                    $endMemoKeluar.val('').removeClass('is-invalid');
                    $dateErrorMemoKeluar.addClass('d-none');
                    table.draw();
                    table.columns.adjust();
                }
            });

            $startMemoKeluar.add($endMemoKeluar).on('change', function() {
                if (!validateCustomDatesMemoKeluar()) {
                    return;
                }
                table.draw();
                table.columns.adjust();
            });

            $btnResetMemoKeluar.on('click', function() {
                $actionMemoKeluar.val('');
                $periodMemoKeluar.val('');
                $startMemoKeluar.val('').removeClass('is-invalid');
                $endMemoKeluar.val('').removeClass('is-invalid');
                $customWrapperMemoKeluar.addClass('d-none');
                $dateErrorMemoKeluar.addClass('d-none');
                table.search('').draw();
            });
        });
    </script>
@endpush
