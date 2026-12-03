@extends('layouts.app')

@section('title', 'Disposisi Surat Masuk')

@php
    $hasAvailableKepada = $hasAvailableKepada ?? false;
@endphp

@push('styles')
<style>
    #disposisiMasukTable,
    #disposisiMasukTable_wrapper table {
        width: 100% !important;
        table-layout: fixed;
        min-width: 1292px;
    }

    .disposisi-masuk-list-table thead th,
    .disposisi-masuk-list-table tbody td,
    #disposisiMasukTable thead th,
    #disposisiMasukTable tbody td {
        font-size: 0.875rem;
        font-weight: 400;
        vertical-align: top;
        padding: 0.6rem 0.55rem !important;
        white-space: normal;
        word-break: break-word;
        color: #212529;
    }

    .disposisi-masuk-list-table thead th,
    #disposisiMasukTable thead th {
        font-size: 0.8rem;
        line-height: 1.2;
        font-weight: 700;
        vertical-align: middle;
    }

    .disposisi-masuk-list-table tbody td small,
    .disposisi-masuk-list-table tbody td strong,
    .disposisi-masuk-list-table tbody td b {
        font-size: 0.875rem;
        font-weight: 400;
    }

    .disposisi-masuk-action-group {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        max-width: 100%;
        width: 100%;
    }

    .disposisi-masuk-action-group .btn {
        width: 32px;
        height: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.35rem;
        flex: 0 0 32px;
    }

    .disposisi-masuk-action-group .btn i { margin: 0 !important; }

    @media (min-width: 1280px) {
        #disposisiMasukTable,
        #disposisiMasukTable_wrapper table {
            min-width: 0 !important;
            width: 100% !important;
        }

        .table-responsive,
        #disposisiMasukTable_wrapper .table-responsive,
        #disposisiMasukTable_wrapper .dataTables_scrollBody {
            overflow-x: hidden !important;
        }

        #disposisiMasukTable th:nth-child(1), #disposisiMasukTable td:nth-child(1) { width: 7% !important; }
        #disposisiMasukTable th:nth-child(2), #disposisiMasukTable td:nth-child(2) { width: 13% !important; }
        #disposisiMasukTable th:nth-child(3), #disposisiMasukTable td:nth-child(3) { width: 34% !important; }
        #disposisiMasukTable th:nth-child(4), #disposisiMasukTable td:nth-child(4) { width: 20% !important; }
        #disposisiMasukTable th:nth-child(5), #disposisiMasukTable td:nth-child(5) { width: 18% !important; }
        #disposisiMasukTable th:nth-child(6), #disposisiMasukTable td:nth-child(6) { width: 8% !important; }

        #disposisiMasukTable td {
            overflow-wrap: anywhere;
            white-space: normal;
        }
    }

    .surat-action-filter { display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem; width: 100%; }
    .surat-action-filter-column { justify-content: center; }

    @media (max-width: 767.98px) {
        .surat-action-filter-column { justify-content: flex-end; margin-top: 0.35rem; }
    }

    .card-body .surat-action-filter label {
        margin-bottom: 0; color: #212529; font-size: 1rem; font-weight: 400 !important; line-height: 1.5; white-space: nowrap;
    }

    .disposisi-masuk-recipient-text {
        color: #212529;
        font-size: 0.875rem;
        font-weight: 400;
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

    #disposisiMasukTable_wrapper {
        width: 100% !important;
        max-width: 100% !important;
    }

    #disposisiMasukTable_wrapper .dataTables_scroll {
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
                    <h1>Disposisi Surat Masuk</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Surat</li>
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
                        <!-- Filter Aksi -->
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="disposisiMasukActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Aksi</label>
                                <select id="disposisiMasukActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
                                    <option value="">Semua</option>
                                    <option value="read:unread">Belum Dibaca</option>
                                    <option value="read:read">Sudah Dibaca</option>
                                    <option value="disposition:undone">Belum Disposisi</option>
                                    <option value="disposition:done">Sudah Disposisi</option>
                                    <option value="disposition:not-needed">Tidak Perlu Tindak Lanjut</option>
                                </select>
                            </div>
                        </div>

                        <!-- Filter Tanggal -->
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="disposisiMasukDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 55px;">Tanggal</label>
                                <select id="disposisiMasukDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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
                        <div id="customDateRangeWrapper_disposisiMasuk" class="col-12 col-md-auto my-1 d-none">
                            <div class="d-flex align-items-center">
                                <input type="date" id="filterDateStart_disposisiMasuk" class="form-control form-control-sm mr-1" style="width: 140px;" title="Tanggal Mulai" />
                                <span class="text-muted small mx-1">s/d</span>
                                <input type="date" id="filterDateEnd_disposisiMasuk" class="form-control form-control-sm" style="width: 140px;" title="Tanggal Selesai" />
                            </div>
                        </div>

                        <!-- Tombol Reset Filter -->
                        <div class="col-12 col-md my-1 text-md-right ml-auto">
                            <button type="button" id="btnResetFilter_disposisiMasuk" class="btn btn-secondary btn-sm" title="Kembalikan semua filter ke awal">
                                <i class="fas fa-undo mr-1"></i> Reset Filter
                            </button>
                        </div>
                    </div>
                    <div id="filterDateError_disposisiMasuk" class="text-danger small mt-1 d-none font-weight-bold">
                        <i class="fas fa-exclamation-circle mr-1"></i> Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Disposisi Surat Masuk</h3>
                    <div class="card-tools ml-auto">
                        <a href="{{ route('surat.disposisi.masuk.export.excel') }}" class="btn btn-success btn-sm mr-2">
                            <i class="fas fa-file-excel mr-1"></i>Export Excel
                        </a>
                        <a href="{{ route('surat.disposisi.masuk.export.pdf') }}" class="btn btn-danger btn-sm mr-2" target="_blank">
                            <i class="fas fa-file-pdf mr-1"></i>Export PDF
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="disposisiMasukTable"
                        class="table table-bordered table-striped table-hover disposisi-masuk-list-table">
                        <thead class="thead-light">
                            <tr>
                                <th>Tgl</th>
                                <th>No. Surat</th>
                                <th>Perihal</th>
                                <th>Dari</th>
                                <th>Kepada</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(!empty($initialRows))
                                @foreach($initialRows as $row)
                                    <tr data-read-status="{{ $row['read_status'] ?? '' }}" data-disposition-status="{{ $row['disposition_status'] ?? '' }}" data-date="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">
                                        <td data-order="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">{!! $row['date'] ?? '' !!}</td>
                                        <td>{!! $row['number'] ?? '' !!}</td>
                                        <td>{!! $row['subject'] ?? '' !!}</td>
                                        <td>{!! $row['from'] ?? '' !!}</td>
                                        <td>{!! $row['to'] ?? '' !!}</td>
                                        <td class="text-center">{!! $row['action'] ?? '' !!}</td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    @if (!$hasAvailableKepada)
        <div class="modal fade" id="modalNoDisposisiTarget" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header history-disposisi-modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-info-circle mr-1"></i> Tidak Ada Tujuan Disposisi
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        Tidak ada bawahan aktif yang tersedia untuk menerima disposisi lanjutan. Anda tetap dapat
                        melihat detail surat, riwayat disposisi, dan informasi proses sesuai hak akses.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-dismiss="modal">Saya Mengerti</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="modal fade" id="modalDisposisiSudahDitindaklanjuti" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header history-disposisi-modal-header">
                    <h5 class="modal-title"><i class="fas fa-info-circle mr-1"></i> Surat Sudah Didisposisi</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Surat ini sudah didisposisi. Buka detail surat untuk melihat riwayat disposisi.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-dismiss="modal">Saya Mengerti</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            const hasAvailableKepada = @json($hasAvailableKepada);

            const initialUrlParams = new URLSearchParams(window.location.search);
            if (initialUrlParams.has('action_filter')) {
                $('#disposisiMasukActionFilter').val(initialUrlParams.get('action_filter'));
            }

            const table = $('#disposisiMasukTable').DataTable({
                serverSide: false, // Instant client-side (Non-AJAX)
                processing: false,
                responsive: false,
                autoWidth: false,
                scrollX: true,
                order: [[0, 'desc']],
                pageLength: 10,
                lengthMenu: [10, 20, 50, 100],
                columnDefs: [
                    { targets: [3, 4, 5], orderable: false },
                    { targets: [5], searchable: false }
                ],
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada disposisi surat masuk",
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
                const cardTop = $('#disposisiMasukTable').closest('.card').offset().top - 70;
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
                const selectedPeriod = $('#disposisiMasukDatePeriod').val();
                const customStart = $('#filterDateStart_disposisiMasuk').val();
                const customEnd = $('#filterDateEnd_disposisiMasuk').val();

                if (selectedAction) {
                    if (selectedAction === 'read:unread' && rowRead !== 'unread') return false;
                    if (selectedAction === 'read:read' && rowRead !== 'read') return false;
                    if (selectedAction === 'disposition:done' && rowDisp !== 'done') return false;
                    if (selectedAction === 'disposition:undone' && rowDisp !== 'undone') return false;
                    if (selectedAction === 'disposition:not-needed' && rowDisp !== 'not-needed') return false;
                }

                if (!matchDateSuratDisposisi(rowDate, selectedPeriod, customStart, customEnd)) {
                    return false;
                }

                return true;
            });

            const $actionDisposisiMasuk = $('#disposisiMasukActionFilter');
            const $periodDisposisiMasuk = $('#disposisiMasukDatePeriod');
            const $startDisposisiMasuk = $('#filterDateStart_disposisiMasuk');
            const $endDisposisiMasuk = $('#filterDateEnd_disposisiMasuk');
            const $customWrapperDisposisiMasuk = $('#customDateRangeWrapper_disposisiMasuk');
            const $dateErrorDisposisiMasuk = $('#filterDateError_disposisiMasuk');
            const $btnResetDisposisiMasuk = $('#btnResetFilter_disposisiMasuk');

            function validateCustomDatesDisposisiMasuk() {
                if ($periodDisposisiMasuk.val() === 'custom') {
                    const s = $startDisposisiMasuk.val();
                    const e = $endDisposisiMasuk.val();
                    if (s && e && s > e) {
                        $startDisposisiMasuk.addClass('is-invalid');
                        $endDisposisiMasuk.addClass('is-invalid');
                        $dateErrorDisposisiMasuk.removeClass('d-none');
                        return false;
                    }
                }
                $startDisposisiMasuk.removeClass('is-invalid');
                $endDisposisiMasuk.removeClass('is-invalid');
                $dateErrorDisposisiMasuk.addClass('d-none');
                return true;
            }

            $actionDisposisiMasuk.on('change', function() {
                table.draw();
                setTimeout(function() {
                    table.columns.adjust();
                }, 0);
            });

            $periodDisposisiMasuk.on('change', function() {
                const val = $(this).val();
                if (val === 'custom') {
                    $customWrapperDisposisiMasuk.removeClass('d-none');
                } else {
                    $customWrapperDisposisiMasuk.addClass('d-none');
                    $startDisposisiMasuk.val('').removeClass('is-invalid');
                    $endDisposisiMasuk.val('').removeClass('is-invalid');
                    $dateErrorDisposisiMasuk.addClass('d-none');
                    table.draw();
                    setTimeout(function() {
                        table.columns.adjust();
                    }, 0);
                }
            });

            $startDisposisiMasuk.add($endDisposisiMasuk).on('change', function() {
                if (!validateCustomDatesDisposisiMasuk()) {
                    return;
                }
                table.draw();
                setTimeout(function() {
                    table.columns.adjust();
                }, 0);
            });

            $btnResetDisposisiMasuk.on('click', function() {
                $actionDisposisiMasuk.val('');
                $periodDisposisiMasuk.val('');
                $startDisposisiMasuk.val('').removeClass('is-invalid');
                $endDisposisiMasuk.val('').removeClass('is-invalid');
                $customWrapperDisposisiMasuk.addClass('d-none');
                $dateErrorDisposisiMasuk.addClass('d-none');
                table.search('').draw();
                setTimeout(function() {
                    table.columns.adjust();
                }, 0);
            });

            let disposisiMasukAdjustTimer;
            const adjustDisposisiMasukTable = function() { table.columns.adjust(); };

            $(window).on('resize orientationchange', function() {
                window.clearTimeout(disposisiMasukAdjustTimer);
                disposisiMasukAdjustTimer = window.setTimeout(adjustDisposisiMasukTable, 120);
            });

            if (window.visualViewport) {
                $(window.visualViewport).on('resize', function() {
                    window.clearTimeout(disposisiMasukAdjustTimer);
                    disposisiMasukAdjustTimer = window.setTimeout(adjustDisposisiMasukTable, 120);
                });
            }

            window.setTimeout(adjustDisposisiMasukTable, 0);
            window.setTimeout(adjustDisposisiMasukTable, 250);
        });
    </script>
@endpush
