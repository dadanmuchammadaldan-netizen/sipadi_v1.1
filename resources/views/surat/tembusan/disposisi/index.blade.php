@extends('layouts.app')

@section('title', 'Tembusan Disposisi Surat')

@push('styles')
    <style>
        #tembusanDisposisiTable,
        #tembusanDisposisiTable_wrapper table {
            width: 100% !important;
            table-layout: fixed;
            min-width: 1148px;
        }

        .tembusan-disposisi-list-table thead th,
        .tembusan-disposisi-list-table tbody td,
        #tembusanDisposisiTable thead th,
        #tembusanDisposisiTable tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem !important;
            color: #212529;
        }

        .tembusan-disposisi-list-table thead th,
        #tembusanDisposisiTable thead th {
            font-size: 0.8rem;
            line-height: 1.2;
            white-space: normal;
            font-weight: 700;
        }

        .tembusan-disposisi-list-table tbody td small,
        .tembusan-disposisi-list-table tbody td strong,
        .tembusan-disposisi-list-table tbody td b {
            font-size: 0.875rem;
            font-weight: 400;
        }

        .tembusan-disposisi-col-date { width: 104px; }
        .tembusan-disposisi-col-number { width: 180px; }
        .tembusan-disposisi-col-from { width: 240px; }
        .tembusan-disposisi-col-subject { width: auto; min-width: 380px; }
        .tembusan-disposisi-col-status { width: 132px; }
        .tembusan-disposisi-col-action { width: 76px; white-space: nowrap; text-align: center; }

        .tembusan-disposisi-action-group {
            display: inline-flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.4rem; max-width: 100%;
        }

        .tembusan-disposisi-action-group .btn {
            width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 32px;
            border-radius: 0.35rem;
        }

        .tembusan-disposisi-list-table thead th:last-child,
        .tembusan-disposisi-list-table tbody td:last-child { width: 76px; white-space: nowrap; }

        @media (min-width: 1280px) {
            #tembusanDisposisiTable,
            #tembusanDisposisiTable_wrapper table {
                min-width: 0 !important;
                width: 100% !important;
            }

            .table-responsive,
            #tembusanDisposisiTable_wrapper .table-responsive,
            #tembusanDisposisiTable_wrapper .dataTables_scrollBody {
                overflow-x: hidden !important;
            }

            #tembusanDisposisiTable th:nth-child(1), #tembusanDisposisiTable td:nth-child(1) { width: 7% !important; }
            #tembusanDisposisiTable th:nth-child(2), #tembusanDisposisiTable td:nth-child(2) { width: 13% !important; }
            #tembusanDisposisiTable th:nth-child(3), #tembusanDisposisiTable td:nth-child(3) { width: 36% !important; }
            #tembusanDisposisiTable th:nth-child(4), #tembusanDisposisiTable td:nth-child(4) { width: 22% !important; }
            #tembusanDisposisiTable th:nth-child(5), #tembusanDisposisiTable td:nth-child(5) { width: 14% !important; }
            #tembusanDisposisiTable th:nth-child(6), #tembusanDisposisiTable td:nth-child(6) { width: 8% !important; }

            #tembusanDisposisiTable td {
                overflow-wrap: anywhere;
                white-space: normal;
            }
        }

        #tembusanDisposisiTable_wrapper {
            width: 100% !important;
            max-width: 100% !important;
        }

        #tembusanDisposisiTable_wrapper .dataTables_scroll {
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
                    <h1>Tembusan Disposisi Surat</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Surat</li>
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
                        <!-- Filter Aksi -->
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="tembusanDisposisiActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Aksi</label>
                                <select id="tembusanDisposisiActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
                                    <option value="">Semua</option>
                                    <option value="read:unread">Belum Dibaca</option>
                                    <option value="read:read">Sudah Dibaca</option>
                                </select>
                            </div>
                        </div>

                        <!-- Filter Tanggal -->
                        <div class="col-12 col-md-auto my-1">
                            <div class="d-flex align-items-center">
                                <label for="tembusanDisposisiDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 55px;">Tanggal</label>
                                <select id="tembusanDisposisiDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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
                        <div id="customDateRangeWrapper_tembusanDisposisi" class="col-12 col-md-auto my-1 d-none">
                            <div class="d-flex align-items-center">
                                <input type="date" id="filterDateStart_tembusanDisposisi" class="form-control form-control-sm mr-1" style="width: 140px;" title="Tanggal Mulai" />
                                <span class="text-muted small mx-1">s/d</span>
                                <input type="date" id="filterDateEnd_tembusanDisposisi" class="form-control form-control-sm" style="width: 140px;" title="Tanggal Selesai" />
                            </div>
                        </div>

                        <!-- Tombol Reset Filter -->
                        <div class="col-12 col-md my-1 text-md-right ml-auto">
                            <button type="button" id="btnResetFilter_tembusanDisposisi" class="btn btn-secondary btn-sm" title="Kembalikan semua filter ke awal">
                                <i class="fas fa-undo mr-1"></i> Reset Filter
                            </button>
                        </div>
                    </div>
                    <div id="filterDateError_tembusanDisposisi" class="text-danger small mt-1 d-none font-weight-bold">
                        <i class="fas fa-exclamation-circle mr-1"></i> Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Tembusan Disposisi Surat</h3>
                    <div class="card-tools ml-auto">
                        <a href="{{ route('surat.tembusan.disposisi.export.excel') }}" class="btn btn-success btn-sm mr-2">
                            <i class="fas fa-file-excel mr-1"></i>Export Excel
                        </a>
                        <a href="{{ route('surat.tembusan.disposisi.export.pdf') }}" class="btn btn-danger btn-sm" target="_blank">
                            <i class="fas fa-file-pdf mr-1"></i>Export PDF
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="tembusanDisposisiTable"
                        class="table table-bordered table-striped table-hover tembusan-disposisi-list-table">
                        <thead class="thead-light">
                            <tr>
                                <th class="tembusan-disposisi-col-date">Tgl</th>
                                <th class="tembusan-disposisi-col-number">No. Surat</th>
                                <th class="tembusan-disposisi-col-subject">Perihal</th>
                                <th class="tembusan-disposisi-col-from">Dari</th>
                                <th class="tembusan-disposisi-col-status">Status</th>
                                <th class="text-center tembusan-disposisi-col-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(!empty($initialRows))
                                @foreach($initialRows as $row)
                                    <tr data-read-status="{{ $row['read_status'] ?? '' }}" data-date="{{ $row['date_raw'] ?? '' }}">
                                        <td class="tembusan-disposisi-col-date" data-order="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">{!! $row['date'] ?? '' !!}</td>
                                        <td class="tembusan-disposisi-col-number">{!! $row['number'] ?? '' !!}</td>
                                        <td class="tembusan-disposisi-col-subject">{!! $row['subject'] ?? '' !!}</td>
                                        <td class="tembusan-disposisi-col-from">{!! $row['from'] ?? '' !!}</td>
                                        <td class="tembusan-disposisi-col-status">{!! $row['status'] ?? '' !!}</td>
                                        <td class="text-center tembusan-disposisi-col-action">{!! $row['action'] ?? '' !!}</td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade" id="modalTembusanDisposisiDone" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header history-disposisi-modal-header">
                    <h5 class="modal-title"><i class="fas fa-info-circle mr-1"></i> Disposisi Sudah Ditindaklanjuti</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Tembusan disposisi ini sudah ditindaklanjuti. Buka detail surat untuk melihat riwayat disposisi.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-dismiss="modal">Saya Mengerti</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTembusanDisposisiUnavailable" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header history-disposisi-modal-header">
                    <h5 class="modal-title"><i class="fas fa-info-circle mr-1"></i> Tindak Lanjut Belum Tersedia</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Belum tersedia bawahan aktif untuk membuat tindak lanjut dari tembusan disposisi ini.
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
            const isDesktopTembusanDisposisi = window.matchMedia('(min-width: 1280px)').matches;
            const table = $('#tembusanDisposisiTable').DataTable({
                serverSide: false, // Instant client-side (Non-AJAX)
                processing: false,
                responsive: false,
                autoWidth: false,
                scrollX: !isDesktopTembusanDisposisi,
                order: [[0, 'desc']],
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                columnDefs: [
                    { targets: [5], orderable: false, searchable: false }
                ],
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada tembusan disposisi surat",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 - 0 dari 0 data",
                    infoFiltered: "(disaring dari _MAX_ total data)",
                    zeroRecords: "Tidak ditemukan disposisi surat yang sesuai",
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

            function matchDateTembusanDisposisi(rowDateStr, period, customStart, customEnd) {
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

                if (rowDate && rowDate.length > 10) {
                    rowDate = rowDate.substring(0, 10);
                }

                const selectedAction = $('#tembusanDisposisiActionFilter').val();
                const selectedPeriod = $('#tembusanDisposisiDatePeriod').val();
                const customStart = $('#filterDateStart_tembusanDisposisi').val();
                const customEnd = $('#filterDateEnd_tembusanDisposisi').val();

                if (selectedAction) {
                    if (selectedAction === 'read:unread' && rowRead !== 'unread') return false;
                    if (selectedAction === 'read:read' && rowRead !== 'read') return false;
                }

                if (!matchDateTembusanDisposisi(rowDate, selectedPeriod, customStart, customEnd)) {
                    return false;
                }

                return true;
            });

            const $actionTembusanDisposisi = $('#tembusanDisposisiActionFilter');
            const $periodTembusanDisposisi = $('#tembusanDisposisiDatePeriod');
            const $startTembusanDisposisi = $('#filterDateStart_tembusanDisposisi');
            const $endTembusanDisposisi = $('#filterDateEnd_tembusanDisposisi');
            const $customWrapperTembusanDisposisi = $('#customDateRangeWrapper_tembusanDisposisi');
            const $dateErrorTembusanDisposisi = $('#filterDateError_tembusanDisposisi');
            const $btnResetTembusanDisposisi = $('#btnResetFilter_tembusanDisposisi');

            function validateCustomDatesTembusanDisposisi() {
                if ($periodTembusanDisposisi.val() === 'custom') {
                    const s = $startTembusanDisposisi.val();
                    const e = $endTembusanDisposisi.val();
                    if (s && e && s > e) {
                        $startTembusanDisposisi.addClass('is-invalid');
                        $endTembusanDisposisi.addClass('is-invalid');
                        $dateErrorTembusanDisposisi.removeClass('d-none');
                        return false;
                    }
                }
                $startTembusanDisposisi.removeClass('is-invalid');
                $endTembusanDisposisi.removeClass('is-invalid');
                $dateErrorTembusanDisposisi.addClass('d-none');
                return true;
            }

            $actionTembusanDisposisi.on('change', function() {
                table.draw();
                table.columns.adjust();
            });

            $periodTembusanDisposisi.on('change', function() {
                const val = $(this).val();
                $('#filterDateError_tembusanDisposisi').addClass('d-none');

                if (val === 'custom') {
                    $customWrapperTembusanDisposisi.removeClass('d-none');
                } else {
                    $customWrapperTembusanDisposisi.addClass('d-none');
                    $startTembusanDisposisi.val('').removeClass('is-invalid');
                    $endTembusanDisposisi.val('').removeClass('is-invalid');
                    table.draw();
                    table.columns.adjust();
                }
            });

            $startTembusanDisposisi.add($endTembusanDisposisi).on('change', function() {
                if (!validateCustomDatesTembusanDisposisi()) {
                    return;
                }
                table.draw();
                table.columns.adjust();
            });

            $btnResetTembusanDisposisi.on('click', function() {
                $actionTembusanDisposisi.val('');
                $periodTembusanDisposisi.val('');
                $startTembusanDisposisi.val('').removeClass('is-invalid');
                $endTembusanDisposisi.val('').removeClass('is-invalid');
                $customWrapperTembusanDisposisi.addClass('d-none');
                $dateErrorTembusanDisposisi.addClass('d-none');
                table.search('').draw();
                table.columns.adjust();
            });

            let tembusanDisposisiAdjustTimer;
            const adjustTembusanDisposisiTable = function() { table.columns.adjust(); };

            $(window).on('resize orientationchange', function() {
                window.clearTimeout(tembusanDisposisiAdjustTimer);
                tembusanDisposisiAdjustTimer = window.setTimeout(adjustTembusanDisposisiTable, 120);
            });

            if (window.visualViewport) {
                $(window.visualViewport).on('resize', function() {
                    window.clearTimeout(tembusanDisposisiAdjustTimer);
                    tembusanDisposisiAdjustTimer = window.setTimeout(adjustTembusanDisposisiTable, 120);
                });
            }

            window.setTimeout(adjustTembusanDisposisiTable, 0);
            window.setTimeout(adjustTembusanDisposisiTable, 250);
        });
    </script>
@endpush
