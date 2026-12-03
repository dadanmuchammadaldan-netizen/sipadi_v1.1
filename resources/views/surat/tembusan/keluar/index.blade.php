@extends('layouts.app')

@section('title', 'Tembusan Surat Keluar')

@push('styles')
    <style>
        #tembusanKeluarTable,
        #tembusanKeluarTable_wrapper table {
            width: 100% !important;
            table-layout: fixed;
            min-width: 1256px;
        }

        .tembusan-keluar-list-table thead th,
        .tembusan-keluar-list-table tbody td,
        #tembusanKeluarTable thead th,
        #tembusanKeluarTable tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem !important;
            color: #212529;
        }

        .tembusan-keluar-list-table thead th,
        #tembusanKeluarTable thead th {
            font-size: 0.8rem;
            line-height: 1.2;
            white-space: normal;
            font-weight: 700;
        }

        .tembusan-keluar-list-table tbody td small,
        .tembusan-keluar-list-table tbody td strong,
        .tembusan-keluar-list-table tbody td b {
            font-size: 0.875rem;
            font-weight: 400;
        }

        .tembusan-keluar-col-date { width: 104px; }
        .tembusan-keluar-col-number { width: 180px; }
        .tembusan-keluar-col-subject { width: auto; min-width: 380px; }
        .tembusan-keluar-col-target { width: 240px; }

        .tembusan-keluar-col-signer {
            width: 240px;
            white-space: normal !important;
            overflow-wrap: anywhere;
            word-break: break-word;
            line-height: 1.35;
        }

        .tembusan-keluar-col-action { width: 76px; white-space: nowrap; text-align: center; }

        .tembusan-keluar-list-table thead th:last-child,
        .tembusan-keluar-list-table tbody td:last-child { width: 76px; white-space: nowrap; }

        .tembusan-keluar-action-group .btn {
            width: 32px; height: 32px; padding: 0;
            display: inline-flex; align-items: center; justify-content: center; flex: 0 0 32px;
            border-radius: 0.35rem;
        }

        .tembusan-keluar-action-group {
            display: inline-flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.4rem; max-width: 100%;
        }

        @media (min-width: 1280px) {
            #tembusanKeluarTable,
            #tembusanKeluarTable_wrapper table {
                min-width: 0 !important;
                width: 100% !important;
            }

            .table-responsive,
            #tembusanKeluarTable_wrapper .table-responsive,
            #tembusanKeluarTable_wrapper .dataTables_scrollBody {
                overflow-x: hidden !important;
            }

            #tembusanKeluarTable th:nth-child(1), #tembusanKeluarTable td:nth-child(1) { width: 7% !important; }
            #tembusanKeluarTable th:nth-child(2), #tembusanKeluarTable td:nth-child(2) { width: 13% !important; }
            #tembusanKeluarTable th:nth-child(3), #tembusanKeluarTable td:nth-child(3) { width: 34% !important; }
            #tembusanKeluarTable th:nth-child(4), #tembusanKeluarTable td:nth-child(4) { width: 20% !important; }
            #tembusanKeluarTable th:nth-child(5), #tembusanKeluarTable td:nth-child(5) { width: 18% !important; }
            #tembusanKeluarTable th:nth-child(6), #tembusanKeluarTable td:nth-child(6) { width: 8% !important; }

            #tembusanKeluarTable td {
                overflow-wrap: anywhere;
                white-space: normal;
            }
        }

        #tembusanKeluarTable_wrapper {
            width: 100% !important;
            max-width: 100% !important;
        }

        #tembusanKeluarTable_wrapper .dataTables_scroll {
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
                    <h1>Tembusan Surat Keluar</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Surat</li>
                        <li class="breadcrumb-item active">Tembusan Surat Keluar</li>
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
                                <label for="tembusanKeluarActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Aksi</label>
                                <select id="tembusanKeluarActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
                                    <option value="">Semua</option>
                                    <option value="read:unread">Belum Dibaca</option>
                                    <option value="read:read">Sudah Dibaca</option>
                                </select>
                            </div>
                        </div>

                        <!-- Filter Tanggal -->
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="tembusanKeluarDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 55px;">Tanggal</label>
                                <select id="tembusanKeluarDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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
                        <div id="customDateRangeWrapper_tembusanKeluar" class="col-12 col-md-auto my-1 d-none">
                            <div class="d-flex align-items-center">
                                <input type="date" id="filterDateStart_tembusanKeluar" class="form-control form-control-sm mr-1" style="width: 140px;" title="Tanggal Mulai" />
                                <span class="text-muted small mx-1">s/d</span>
                                <input type="date" id="filterDateEnd_tembusanKeluar" class="form-control form-control-sm" style="width: 140px;" title="Tanggal Selesai" />
                            </div>
                        </div>

                        <!-- Tombol Reset Filter -->
                        <div class="col-12 col-md my-1 text-md-right ml-auto">
                            <button type="button" id="btnResetFilter_tembusanKeluar" class="btn btn-secondary btn-sm" title="Kembalikan semua filter ke awal">
                                <i class="fas fa-undo mr-1"></i> Reset Filter
                            </button>
                        </div>
                    </div>
                    <div id="filterDateError_tembusanKeluar" class="text-danger small mt-1 d-none font-weight-bold">
                        <i class="fas fa-exclamation-circle mr-1"></i> Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Tembusan Surat Keluar</h3>
                    <div class="card-tools ml-auto">
                        <a href="{{ route('surat.tembusan.keluar.export.excel') }}" class="btn btn-success btn-sm mr-2">
                            <i class="fas fa-file-excel mr-1"></i>Export Excel
                        </a>
                        <a href="{{ route('surat.tembusan.keluar.export.pdf') }}" class="btn btn-danger btn-sm" target="_blank">
                            <i class="fas fa-file-pdf mr-1"></i>Export PDF
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="tembusanKeluarTable"
                        class="table table-bordered table-striped table-hover tembusan-keluar-list-table">
                        <thead class="thead-light">
                            <tr>
                                <th class="tembusan-keluar-col-date">Tgl</th>
                                <th class="tembusan-keluar-col-number">No. Surat</th>
                                <th class="tembusan-keluar-col-subject">Perihal</th>
                                <th class="tembusan-keluar-col-target">Kepada</th>
                                <th class="tembusan-keluar-col-signer">Dari</th>
                                <th class="text-center tembusan-keluar-col-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(!empty($initialRows))
                                @foreach($initialRows as $row)
                                    <tr data-read-status="{{ $row['read_status'] ?? '' }}" data-date="{{ $row['date_raw'] ?? '' }}">
                                        <td class="tembusan-keluar-col-date" data-order="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">{!! $row['date'] ?? '' !!}</td>
                                        <td class="tembusan-keluar-col-number">{!! $row['number'] ?? '' !!}</td>
                                        <td class="tembusan-keluar-col-subject">{!! $row['subject'] ?? '' !!}</td>
                                        <td class="tembusan-keluar-col-target">{!! $row['to'] ?? '' !!}</td>
                                        <td class="tembusan-keluar-col-signer">{!! $row['signer'] ?? '' !!}</td>
                                        <td class="text-center tembusan-keluar-col-action">{!! $row['action'] ?? '' !!}</td>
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
            const isDesktopTembusanKeluar = window.matchMedia('(min-width: 1280px)').matches;
            const table = $('#tembusanKeluarTable').DataTable({
                serverSide: false, // Instant client-side (Non-AJAX)
                processing: false,
                responsive: false,
                autoWidth: false,
                scrollX: !isDesktopTembusanKeluar,
                order: [[0, 'desc']],
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                columnDefs: [
                    { targets: [5], orderable: false, searchable: false }
                ],
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada tembusan surat keluar",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 - 0 dari 0 data",
                    infoFiltered: "(disaring dari _MAX_ total data)",
                    zeroRecords: "Tidak ditemukan surat keluar yang sesuai",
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
                const cardTop = $('#tembusanKeluarTable').closest('.card').offset().top - 70;
                $('html, body').animate({ scrollTop: cardTop }, 200);
            });

            function matchDateTembusanKeluar(rowDateStr, period, customStart, customEnd) {
                if (!period) return true;
                if (!rowDateStr) return false;

                const today = new Date();
                const yyyy = today.getFullYear();
                const mm = String(today.getMonth() + 1).padStart(2, '0');
                const dd = String(today.getDate()).padStart(2, '0');
                const todayStr = `${yyyy}-${mm}-${dd}`;

                if (period === 'today') return rowDateStr === todayStr;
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
                    return rowDateStr.startsWith(`${yyyy}-${mm}`);
                }
                if (period === 'last_month') {
                    const lastMonthDate = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                    const lastYearMonth = `${lastMonthDate.getFullYear()}-${String(lastMonthDate.getMonth() + 1).padStart(2, '0')}`;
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
                if (settings.nTable.id !== 'tembusanKeluarTable') {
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

                if (rowDate && rowDate.length > 10) {
                    rowDate = rowDate.substring(0, 10);
                }

                const selectedAction = $('#tembusanKeluarActionFilter').val();
                const selectedPeriod = $('#tembusanKeluarDatePeriod').val();
                const customStart = $('#filterDateStart_tembusanKeluar').val();
                const customEnd = $('#filterDateEnd_tembusanKeluar').val();

                if (selectedAction) {
                    if (selectedAction === 'read:unread' && rowRead !== 'unread') return false;
                    if (selectedAction === 'read:read' && rowRead !== 'read') return false;
                }

                if (!matchDateTembusanKeluar(rowDate, selectedPeriod, customStart, customEnd)) {
                    return false;
                }

                return true;
            });

            const $actionTembusanKeluar = $('#tembusanKeluarActionFilter');
            const $periodTembusanKeluar = $('#tembusanKeluarDatePeriod');
            const $startTembusanKeluar = $('#filterDateStart_tembusanKeluar');
            const $endTembusanKeluar = $('#filterDateEnd_tembusanKeluar');
            const $customWrapperTembusanKeluar = $('#customDateRangeWrapper_tembusanKeluar');
            const $dateErrorTembusanKeluar = $('#filterDateError_tembusanKeluar');
            const $btnResetTembusanKeluar = $('#btnResetFilter_tembusanKeluar');

            function validateCustomDatesTembusanKeluar() {
                if ($periodTembusanKeluar.val() === 'custom') {
                    const s = $startTembusanKeluar.val();
                    const e = $endTembusanKeluar.val();
                    if (s && e && s > e) {
                        $startTembusanKeluar.addClass('is-invalid');
                        $endTembusanKeluar.addClass('is-invalid');
                        $dateErrorTembusanKeluar.removeClass('d-none');
                        return false;
                    }
                }
                $startTembusanKeluar.removeClass('is-invalid');
                $endTembusanKeluar.removeClass('is-invalid');
                $dateErrorTembusanKeluar.addClass('d-none');
                return true;
            }

            $actionTembusanKeluar.on('change', function() {
                table.draw();
                table.columns.adjust();
            });

            $periodTembusanKeluar.on('change', function() {
                const val = $(this).val();
                $('#filterDateError_tembusanKeluar').addClass('d-none');

                if (val === 'custom') {
                    $customWrapperTembusanKeluar.removeClass('d-none');
                } else {
                    $customWrapperTembusanKeluar.addClass('d-none');
                    $startTembusanKeluar.val('').removeClass('is-invalid');
                    $endTembusanKeluar.val('').removeClass('is-invalid');
                    table.draw();
                    table.columns.adjust();
                }
            });

            $startTembusanKeluar.add($endTembusanKeluar).on('change', function() {
                if (!validateCustomDatesTembusanKeluar()) {
                    return;
                }
                table.draw();
                table.columns.adjust();
            });

            $btnResetTembusanKeluar.on('click', function() {
                $actionTembusanKeluar.val('');
                $periodTembusanKeluar.val('');
                $startTembusanKeluar.val('').removeClass('is-invalid');
                $endTembusanKeluar.val('').removeClass('is-invalid');
                $customWrapperTembusanKeluar.addClass('d-none');
                $dateErrorTembusanKeluar.addClass('d-none');
                table.search('').draw();
                table.columns.adjust();
            });

            let tembusanKeluarAdjustTimer;
            const adjustTembusanKeluarTable = function() { table.columns.adjust(); };

            $(window).on('resize orientationchange', function() {
                window.clearTimeout(tembusanKeluarAdjustTimer);
                tembusanKeluarAdjustTimer = window.setTimeout(adjustTembusanKeluarTable, 120);
            });

            if (window.visualViewport) {
                $(window.visualViewport).on('resize', function() {
                    window.clearTimeout(tembusanKeluarAdjustTimer);
                    tembusanKeluarAdjustTimer = window.setTimeout(adjustTembusanKeluarTable, 120);
                });
            }

            window.setTimeout(adjustTembusanKeluarTable, 0);
            window.setTimeout(adjustTembusanKeluarTable, 250);
        });
    </script>
@endpush
