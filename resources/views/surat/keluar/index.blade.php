@extends('layouts.app')

@section('title', 'Surat Keluar')

@push('styles')
<style>
    #suratKeluarTable,
    #suratKeluarTable_wrapper table {
        width: 100% !important;
        table-layout: fixed;
        min-width: 1216px;
    }

    .surat-keluar-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .surat-keluar-card-tools {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .surat-keluar-list-table thead th,
    .surat-keluar-list-table tbody td,
    #suratKeluarTable thead th,
    #suratKeluarTable tbody td {
        font-size: 0.875rem;
        font-weight: 400;
        vertical-align: top;
        padding: 0.6rem 0.55rem !important;
        white-space: normal;
        word-break: break-word;
        color: #212529;
    }

    .surat-keluar-list-table thead th,
    #suratKeluarTable thead th {
        font-size: 0.8rem;
        line-height: 1.2;
        font-weight: 700;
        vertical-align: middle;
    }

    .surat-keluar-list-table tbody td small,
    .surat-keluar-list-table tbody td strong,
    .surat-keluar-list-table tbody td b {
        font-size: 0.875rem;
        font-weight: 400;
    }

    .surat-keluar-col-date {
        width: 104px;
        min-width: 104px;
        white-space: normal;
        }

    .surat-keluar-col-number {
        width: 180px;
        min-width: 180px;
        }

    .surat-keluar-col-subject {
        width: 360px;
        min-width: 360px;
        }

    .surat-keluar-col-distribution {
        width: 240px;
        min-width: 240px;
        }

    .surat-keluar-col-from {
        width: 220px;
        min-width: 220px;
        }

    .surat-keluar-col-action {
        width: 76px;
        min-width: 76px;
        white-space: nowrap;
        text-align: center;
    }

    .surat-keluar-date-stack {
        display: inline-block;
        line-height: 1.15;
        white-space: normal;
        word-break: break-word;
    }

    .surat-keluar-text-clamp-2,
    .surat-keluar-text-clamp-3 {
        display: -webkit-box;
        overflow: hidden;
        -webkit-box-orient: vertical;
        word-break: break-word;
        line-height: 1.4;
    }

    .surat-keluar-text-clamp-2 {
        -webkit-line-clamp: 2;
        line-clamp: 2;
    }

    .surat-keluar-text-clamp-3 {
        -webkit-line-clamp: 3;
        line-clamp: 3;
    }

    #suratKeluarTable .surat-cell-compact {
        font-size: 0.875rem;
        font-weight: 400;
        line-height: 1.4;
        color: #212529;
    }

    .surat-keluar-number-text {
        display: block;
        white-space: normal;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .surat-keluar-distribution-stack {
        display: grid;
        gap: 0.1rem;
        line-height: 1.35;
    }

    .surat-keluar-status-stack {
        display: grid;
        gap: 0.45rem;
        justify-items: center;
    }

    .surat-keluar-status-meta {
        font-size: 0.8125rem;
        line-height: 1.35;
        color: #6c757d;
    }

    .surat-keluar-status-meta b {
        color: #495057;
        font-weight: 600;
    }

    #suratKeluarTable .surat-from-name {
        display: block;
        font-weight: 400;
        line-height: 1.4;
        color: #212529;
    }

    .surat-keluar-action-group {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        max-width: 100%;
    }

    .surat-keluar-action-group .btn {
        width: 32px;
        height: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 32px;
        border-radius: 0.35rem;
    }

    #suratKeluarTable .surat-action-cell {
        white-space: nowrap;
    }

    .surat-keluar-list-table thead th.surat-keluar-col-action,
    .surat-keluar-list-table tbody td.surat-keluar-col-action {
        width: 76px;
        white-space: nowrap;
    }

    @media (min-width: 1280px) {
        #suratKeluarTable,
        #suratKeluarTable_wrapper table {
            min-width: 0 !important;
            width: 100% !important;
        }

        .table-responsive,
        #suratKeluarTable_wrapper .table-responsive,
        #suratKeluarTable_wrapper .dataTables_scrollBody {
            overflow-x: hidden !important;
        }

        #suratKeluarTable th:nth-child(1), #suratKeluarTable td:nth-child(1) { width: 7% !important; }
        #suratKeluarTable th:nth-child(2), #suratKeluarTable td:nth-child(2) { width: 13% !important; }
        #suratKeluarTable th:nth-child(3), #suratKeluarTable td:nth-child(3) { width: 20% !important; }
        #suratKeluarTable th:nth-child(4), #suratKeluarTable td:nth-child(4) { width: 32% !important; }
        #suratKeluarTable th:nth-child(5), #suratKeluarTable td:nth-child(5) { width: 20% !important; }
        #suratKeluarTable th:nth-child(6), #suratKeluarTable td:nth-child(6) { width: 8% !important; }

        #suratKeluarTable td {
            overflow-wrap: anywhere;
            white-space: normal;
        }
    }

    .surat-keluar-status-badge {
        font-weight: 600;
        letter-spacing: 0.01em;
    }

    .surat-keluar-status-badge.badge-secondary {
        background-color: #6c757d;
    }

    .surat-keluar-status-badge.badge-info {
        background-color: #17a2b8;
    }

    .surat-keluar-status-badge.badge-danger {
        background-color: #dc3545;
    }

    .surat-keluar-status-badge.badge-light {
        background-color: #f8f9fa;
        color: #495057;
        border: 1px solid #dee2e6;
    }

    #suratKeluarTable_wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }

    #suratKeluarTable_wrapper .dataTables_scroll {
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
                <h1>Surat Keluar</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Surat</li>
                    <li class="breadcrumb-item active">Surat Keluar</li>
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
                            <label for="suratKeluarActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Aksi</label>
                            <select id="suratKeluarActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
                                <option value="">Semua</option>
                                <option value="selesai">Selesai</option>
                                <option value="final_dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                    </div>

                    <!-- Filter Tanggal -->
                    <div class="col-12 col-md-auto my-1">
                        <div class="d-flex align-items-center">
                            <label for="suratKeluarDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 55px;">Tanggal</label>
                            <select id="suratKeluarDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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
                    <div id="customDateRangeWrapper_suratKeluar" class="col-12 col-md-auto my-1 d-none">
                        <div class="d-flex align-items-center">
                            <input type="date" id="filterDateStart_suratKeluar" class="form-control form-control-sm mr-1" style="width: 140px;" title="Tanggal Mulai" />
                            <span class="text-muted small mx-1">s/d</span>
                            <input type="date" id="filterDateEnd_suratKeluar" class="form-control form-control-sm" style="width: 140px;" title="Tanggal Selesai" />
                        </div>
                    </div>

                    <!-- Tombol Reset Filter -->
                    <div class="col-12 col-md my-1 text-md-right ml-auto">
                        <button type="button" id="btnResetFilter_suratKeluar" class="btn btn-secondary btn-sm" title="Kembalikan semua filter ke awal">
                            <i class="fas fa-undo mr-1"></i> Reset Filter
                        </button>
                    </div>
                </div>
                <div id="filterDateError_suratKeluar" class="text-danger small mt-1 d-none font-weight-bold">
                    <i class="fas fa-exclamation-circle mr-1"></i> Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.
                </div>
            </div>
        </div>

        <div class="card">
        <div class="card-header card-header-bumn surat-keluar-card-header">
            <div>
                    <h3 class="card-title mb-0">Daftar Surat Keluar</h3>
                </div>
                <div class="card-tools surat-keluar-card-tools ml-auto">
                    <a href="{{ route('surat.keluar.export.excel') }}" class="btn btn-success btn-sm">
                        <i class="fas fa-file-excel mr-1"></i>Export Excel
                    </a>
                    <a href="{{ route('surat.keluar.export.pdf') }}" class="btn btn-danger btn-sm" target="_blank">
                        <i class="fas fa-file-pdf mr-1"></i>Export PDF
                    </a>
                </div>
        </div>
        <div class="card-body">
            <table id="suratKeluarTable"
                class="table table-bordered table-striped table-hover surat-keluar-list-table">
                <thead class="thead-light">
                    <tr>
                        <th class="surat-keluar-col-date">Tgl</th>
                        <th class="surat-keluar-col-number">No. Surat</th>
                        <th class="surat-keluar-col-from">Dari</th>
                        <th class="surat-keluar-col-subject">Perihal</th>
                        <th class="surat-keluar-col-distribution">Kepada</th>
                        <th class="text-center surat-keluar-col-action">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if(!empty($initialRows))
                        @foreach($initialRows as $row)
                            <tr data-status-surat="{{ $row['status_surat'] ?? 'selesai' }}" data-date="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">
                                <td class="surat-keluar-col-date" data-order="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">{!! $row['date'] ?? '' !!}</td>
                                <td class="surat-keluar-col-number">{!! $row['number'] ?? '' !!}</td>
                                <td class="surat-keluar-col-from">{!! $row['from'] ?? '' !!}</td>
                                <td class="surat-keluar-col-subject">{!! $row['subject'] ?? '' !!}</td>
                                <td class="surat-cell-compact surat-keluar-col-distribution">{!! $row['to'] ?? '' !!}</td>
                                <td class="text-center surat-action-cell surat-keluar-col-action">{!! $row['action'] ?? '' !!}</td>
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
        const table = $('#suratKeluarTable').DataTable({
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
                { targets: [2, 4, 5], orderable: false },
                { targets: [5], searchable: false }
            ],
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                emptyTable: "Belum ada surat keluar",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ surat",
                infoEmpty: "Menampilkan 0 - 0 dari 0 surat",
                infoFiltered: "(disaring dari _MAX_ total surat)",
                zeroRecords: "Tidak ditemukan surat keluar yang sesuai",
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
            const cardTop = $('#suratKeluarTable').closest('.card').offset().top - 70;
            $('html, body').animate({ scrollTop: cardTop }, 200);
        });

        function matchDateSuratKeluar(rowDateStr, period, customStart, customEnd) {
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
            if (settings.nTable.id !== 'suratKeluarTable') {
                return true;
            }

            const trNode = settings.aoData && settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
            let rowStatus = '';
            let rowDate = '';

            if (trNode) {
                rowStatus = trNode.getAttribute('data-status-surat') || '';
                rowDate = trNode.getAttribute('data-date') || '';
                if (!rowDate) {
                    const dateEl = trNode.querySelector('[data-order]');
                    if (dateEl) {
                        rowDate = dateEl.getAttribute('data-order') || '';
                    }
                }
            }

            const selectedAction = $('#suratKeluarActionFilter').val();
            const selectedPeriod = $('#suratKeluarDatePeriod').val();
            const customStart = $('#filterDateStart_suratKeluar').val();
            const customEnd = $('#filterDateEnd_suratKeluar').val();

            if (selectedAction) {
                if (selectedAction === 'selesai' && rowStatus !== 'selesai') return false;
                if (selectedAction === 'final_dibatalkan' && rowStatus !== 'final_dibatalkan') return false;
            }

            if (!matchDateSuratKeluar(rowDate, selectedPeriod, customStart, customEnd)) {
                return false;
            }

            return true;
        });

        const $actionKeluar = $('#suratKeluarActionFilter');
        const $periodKeluar = $('#suratKeluarDatePeriod');
        const $startKeluar = $('#filterDateStart_suratKeluar');
        const $endKeluar = $('#filterDateEnd_suratKeluar');
        const $customWrapperKeluar = $('#customDateRangeWrapper_suratKeluar');
        const $dateErrorKeluar = $('#filterDateError_suratKeluar');
        const $btnResetKeluar = $('#btnResetFilter_suratKeluar');

        function validateCustomDatesSuratKeluar() {
            if ($periodKeluar.val() === 'custom') {
                const s = $startKeluar.val();
                const e = $endKeluar.val();
                if (s && e && s > e) {
                    $startKeluar.addClass('is-invalid');
                    $endKeluar.addClass('is-invalid');
                    $dateErrorKeluar.removeClass('d-none');
                    return false;
                }
            }
            $startKeluar.removeClass('is-invalid');
            $endKeluar.removeClass('is-invalid');
            $dateErrorKeluar.addClass('d-none');
            return true;
        }

        $actionKeluar.on('change', function() {
            table.draw();
            setTimeout(function() {
                table.columns.adjust();
            }, 0);
        });

        $periodKeluar.on('change', function() {
            const val = $(this).val();
            if (val === 'custom') {
                $customWrapperKeluar.removeClass('d-none');
            } else {
                $customWrapperKeluar.addClass('d-none');
                $startKeluar.val('').removeClass('is-invalid');
                $endKeluar.val('').removeClass('is-invalid');
                $dateErrorKeluar.addClass('d-none');
                table.draw();
                setTimeout(function() {
                    table.columns.adjust();
                }, 0);
            }
        });

        $startKeluar.add($endKeluar).on('change', function() {
            if (!validateCustomDatesSuratKeluar()) {
                return;
            }
            table.draw();
            setTimeout(function() {
                table.columns.adjust();
            }, 0);
        });

        $btnResetKeluar.on('click', function() {
            $actionKeluar.val('');
            $periodKeluar.val('');
            $startKeluar.val('').removeClass('is-invalid');
            $endKeluar.val('').removeClass('is-invalid');
            $customWrapperKeluar.addClass('d-none');
            $dateErrorKeluar.addClass('d-none');
            table.search('').draw();
            setTimeout(function() {
                table.columns.adjust();
            }, 0);
        });
        table.columns.adjust().draw(false);

        let suratKeluarAdjustTimer;
        const adjustSuratKeluarTable = function() {
            table.columns.adjust();
        };

        $(window).on('load resize orientationchange', function() {
            window.clearTimeout(suratKeluarAdjustTimer);
            suratKeluarAdjustTimer = window.setTimeout(adjustSuratKeluarTable, 120);
        });

        if (window.visualViewport) {
            $(window.visualViewport).on('resize', function() {
                window.clearTimeout(suratKeluarAdjustTimer);
                suratKeluarAdjustTimer = window.setTimeout(adjustSuratKeluarTable, 120);
            });
        }

        window.setTimeout(adjustSuratKeluarTable, 250);
    });
</script>
@endpush
