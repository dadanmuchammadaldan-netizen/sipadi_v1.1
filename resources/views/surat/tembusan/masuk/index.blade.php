@extends('layouts.app')

@section('title', 'Tembusan Surat Masuk')

@push('styles')
    <style>
        #tembusanMasukTable,
        #tembusanMasukTable_wrapper table {
            width: 100% !important;
            table-layout: fixed;
            min-width: 1260px;
        }

        .tembusan-masuk-list-table thead th,
        .tembusan-masuk-list-table tbody td,
        #tembusanMasukTable thead th,
        #tembusanMasukTable tbody td {
            font-size: 0.875rem;
            font-weight: 400;
            vertical-align: top;
            padding: 0.6rem 0.55rem !important;
            color: #212529;
        }

        .tembusan-masuk-list-table thead th,
        #tembusanMasukTable thead th {
            font-size: 0.8rem;
            line-height: 1.2;
            white-space: normal;
            font-weight: 700;
        }

        .tembusan-masuk-list-table tbody td small,
        .tembusan-masuk-list-table tbody td strong,
        .tembusan-masuk-list-table tbody td b {
            font-size: 0.875rem;
            font-weight: 400;
        }

        .tembusan-masuk-col-date { width: 104px; }
        .tembusan-masuk-col-number { width: 140px; }
        .tembusan-masuk-col-subject { width: auto; min-width: 380px; }
        .tembusan-masuk-col-target { width: 220px; }
        .tembusan-masuk-col-status { width: 108px; }
        .tembusan-masuk-col-action { width: 76px; white-space: nowrap; text-align: center; }

        .tembusan-masuk-text-clamp-2,
        .tembusan-masuk-text-clamp-3 {
            display: -webkit-box;
            overflow: hidden;
            -webkit-box-orient: vertical;
            word-break: break-word;
            line-height: 1.4;
            white-space: normal;
        }

        .tembusan-masuk-assignment-label {
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            line-height: 1.4;
        }

        .tembusan-masuk-text-clamp-2 { -webkit-line-clamp: 2; line-clamp: 2; }
        .tembusan-masuk-text-clamp-3 { -webkit-line-clamp: 3; line-clamp: 3; }

        .tembusan-masuk-action-group {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            max-width: 100%;
        }

        .tembusan-masuk-action-group .btn {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 32px;
            border-radius: 0.35rem;
        }

        .tembusan-masuk-list-table thead th:last-child,
        .tembusan-masuk-list-table tbody td:last-child {
            width: 76px;
            white-space: nowrap;
        }

        @media (min-width: 1280px) {
            #tembusanMasukTable,
            #tembusanMasukTable_wrapper table {
                min-width: 0 !important;
                width: 100% !important;
            }

            .table-responsive,
            #tembusanMasukTable_wrapper .table-responsive,
            #tembusanMasukTable_wrapper .dataTables_scrollBody {
                overflow-x: hidden !important;
            }

            #tembusanMasukTable th:nth-child(1), #tembusanMasukTable td:nth-child(1) { width: 7% !important; }
            #tembusanMasukTable th:nth-child(2), #tembusanMasukTable td:nth-child(2) { width: 10% !important; }
            #tembusanMasukTable th:nth-child(3), #tembusanMasukTable td:nth-child(3) { width: 13% !important; }
            #tembusanMasukTable th:nth-child(4), #tembusanMasukTable td:nth-child(4) { width: 18% !important; }
            #tembusanMasukTable th:nth-child(5), #tembusanMasukTable td:nth-child(5) { width: 28% !important; }
            #tembusanMasukTable th:nth-child(6), #tembusanMasukTable td:nth-child(6) { width: 16% !important; }
            #tembusanMasukTable th:nth-child(7), #tembusanMasukTable td:nth-child(7) { width: 8% !important; }

            #tembusanMasukTable td {
                overflow-wrap: anywhere;
                white-space: normal;
            }
        }

        #tembusanMasukTable_wrapper {
            width: 100% !important;
            max-width: 100% !important;
        }

        #tembusanMasukTable_wrapper .dataTables_scroll {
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
                    <h1>Tembusan Surat Masuk</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Surat</li>
                        <li class="breadcrumb-item active">Tembusan Surat Masuk</li>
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
                                <label for="tembusanMasukActionFilter" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Aksi</label>
                                <select id="tembusanMasukActionFilter" class="form-control form-control-sm" style="min-width: 170px;">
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
                                <label for="tembusanMasukDatePeriod" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 55px;">Tanggal</label>
                                <select id="tembusanMasukDatePeriod" class="form-control form-control-sm" style="min-width: 170px;">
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
                        <div id="customDateRangeWrapper_tembusanMasuk" class="col-12 col-md-auto my-1 d-none">
                            <div class="d-flex align-items-center">
                                <input type="date" id="filterDateStart_tembusanMasuk" class="form-control form-control-sm mr-1" style="width: 140px;" title="Tanggal Mulai" />
                                <span class="text-muted small mx-1">s/d</span>
                                <input type="date" id="filterDateEnd_tembusanMasuk" class="form-control form-control-sm" style="width: 140px;" title="Tanggal Selesai" />
                            </div>
                        </div>

                        <!-- Tombol Reset Filter -->
                        <div class="col-12 col-md my-1 text-md-right ml-auto">
                            <button type="button" id="btnResetFilter_tembusanMasuk" class="btn btn-secondary btn-sm" title="Kembalikan semua filter ke awal">
                                <i class="fas fa-undo mr-1"></i> Reset Filter
                            </button>
                        </div>
                    </div>
                    <div id="filterDateError_tembusanMasuk" class="text-danger small mt-1 d-none font-weight-bold">
                        <i class="fas fa-exclamation-circle mr-1"></i> Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Tembusan Surat Masuk</h3>
                    <div class="card-tools ml-auto d-inline-flex align-items-center">
                        <a href="{{ route('surat.tembusan.masuk.export.excel') }}" class="btn btn-success btn-sm mr-2">
                            <i class="fas fa-file-excel mr-1"></i>Export Excel
                        </a>
                        <a href="{{ route('surat.tembusan.masuk.export.pdf') }}" class="btn btn-danger btn-sm"
                            target="_blank" rel="noopener">
                            <i class="fas fa-file-pdf mr-1"></i>Export PDF
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="tembusanMasukTable"
                        class="table table-bordered table-striped table-hover tembusan-masuk-list-table">
                        <thead class="thead-light">
                            <tr>
                                <th class="tembusan-masuk-col-date">Tgl</th>
                                <th class="tembusan-masuk-col-number">No. Agenda</th>
                                <th class="tembusan-masuk-col-number">No. Surat</th>
                                <th class="tembusan-masuk-col-sender">Dari</th>
                                <th class="tembusan-masuk-col-subject">Perihal</th>
                                <th class="tembusan-masuk-col-target">Kepada</th>
                                <th class="text-center tembusan-masuk-col-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(!empty($initialRows))
                                @foreach($initialRows as $row)
                                    <tr data-read-status="{{ $row['read_status'] ?? '' }}" data-disposition-status="{{ $row['disposition_status'] ?? '' }}" data-date="{{ $row['date_raw'] ?? '' }}">
                                        <td class="tembusan-masuk-col-date" data-order="{{ $row['date_order'] ?? ($row['date_raw'] ?? '') }}">{!! $row['date'] ?? '' !!}</td>
                                        <td class="tembusan-masuk-col-number">{!! $row['agenda'] ?? '' !!}</td>
                                        <td class="tembusan-masuk-col-number">{!! $row['number'] ?? '' !!}</td>
                                        <td class="tembusan-masuk-col-sender">{!! $row['sender'] ?? '' !!}</td>
                                        <td class="tembusan-masuk-col-subject">{!! $row['subject'] ?? '' !!}</td>
                                        <td class="tembusan-masuk-col-target">{!! $row['target'] ?? '' !!}</td>
                                        <td class="text-center tembusan-masuk-col-action">{!! $row['action'] ?? '' !!}</td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
     </section>

    <div class="modal fade" id="modalTembusanMasukDisposisiDone" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header history-disposisi-modal-header">
                    <h5 class="modal-title"><i class="fas fa-info-circle mr-1"></i> Disposisi Sudah Dibuat</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Disposisi dari tembusan surat ini sudah ditindaklanjuti. Buka detail surat untuk melihat riwayat disposisi.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-dismiss="modal">Saya Mengerti</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTembusanMasukDisposisiUnavailable" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header history-disposisi-modal-header">
                    <h5 class="modal-title"><i class="fas fa-info-circle mr-1"></i> Disposisi Tidak Tersedia</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Anda sedang melihat tembusan sebagai pemantau. Tindak lanjut disposisi hanya dapat dibuat oleh penerima tembusan.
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
            const isDesktopTembusanMasuk = window.matchMedia('(min-width: 1280px)').matches;
            const table = $('#tembusanMasukTable').DataTable({
                serverSide: false, // Instant client-side (Non-AJAX)
                processing: false,
                responsive: false,
                autoWidth: false,
                scrollX: !isDesktopTembusanMasuk,
                order: [[0, 'desc']],
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                columnDefs: [
                    { targets: [6], orderable: false, searchable: false }
                ],
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada tembusan surat masuk",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 - 0 dari 0 data",
                    infoFiltered: "(disaring dari _MAX_ total data)",
                    zeroRecords: "Tidak ditemukan surat masuk yang sesuai",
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
                const cardTop = $('#tembusanMasukTable').closest('.card').offset().top - 70;
                $('html, body').animate({ scrollTop: cardTop }, 200);
            });

            function matchDateSuratMasuk(rowDateStr, period, customStart, customEnd) {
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
                if (settings.nTable.id !== 'tembusanMasukTable') {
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

                if (rowDate && rowDate.length > 10) {
                    rowDate = rowDate.substring(0, 10);
                }

                const selectedAction = $('#tembusanMasukActionFilter').val();
                const selectedPeriod = $('#tembusanMasukDatePeriod').val();
                const customStart = $('#filterDateStart_tembusanMasuk').val();
                const customEnd = $('#filterDateEnd_tembusanMasuk').val();

                if (selectedAction) {
                    if (selectedAction === 'read:unread' && rowRead !== 'unread') return false;
                    if (selectedAction === 'read:read' && rowRead !== 'read') return false;
                    if (selectedAction === 'disposition:undone' && rowDisp !== 'undone') return false;
                    if (selectedAction === 'disposition:done' && rowDisp !== 'done') return false;
                }

                if (!matchDateSuratMasuk(rowDate, selectedPeriod, customStart, customEnd)) {
                    return false;
                }

                return true;
            });

            const $actionTembusanMasuk = $('#tembusanMasukActionFilter');
            const $periodTembusanMasuk = $('#tembusanMasukDatePeriod');
            const $startTembusanMasuk = $('#filterDateStart_tembusanMasuk');
            const $endTembusanMasuk = $('#filterDateEnd_tembusanMasuk');
            const $customWrapperTembusanMasuk = $('#customDateRangeWrapper_tembusanMasuk');
            const $dateErrorTembusanMasuk = $('#filterDateError_tembusanMasuk');
            const $btnResetTembusanMasuk = $('#btnResetFilter_tembusanMasuk');

            function validateCustomDatesTembusanMasuk() {
                if ($periodTembusanMasuk.val() === 'custom') {
                    const s = $startTembusanMasuk.val();
                    const e = $endTembusanMasuk.val();
                    if (s && e && s > e) {
                        $startTembusanMasuk.addClass('is-invalid');
                        $endTembusanMasuk.addClass('is-invalid');
                        $dateErrorTembusanMasuk.removeClass('d-none');
                        return false;
                    }
                }
                $startTembusanMasuk.removeClass('is-invalid');
                $endTembusanMasuk.removeClass('is-invalid');
                $dateErrorTembusanMasuk.addClass('d-none');
                return true;
            }

            $actionTembusanMasuk.on('change', function() {
                table.draw();
                table.columns.adjust();
            });

            $periodTembusanMasuk.on('change', function() {
                const val = $(this).val();
                $('#filterDateError_tembusanMasuk').addClass('d-none');

                if (val === 'custom') {
                    $customWrapperTembusanMasuk.removeClass('d-none');
                } else {
                    $customWrapperTembusanMasuk.addClass('d-none');
                    $startTembusanMasuk.val('').removeClass('is-invalid');
                    $endTembusanMasuk.val('').removeClass('is-invalid');
                    table.draw();
                    table.columns.adjust();
                }
            });

            $startTembusanMasuk.add($endTembusanMasuk).on('change', function() {
                if (!validateCustomDatesTembusanMasuk()) {
                    return;
                }
                table.draw();
                table.columns.adjust();
            });

            $btnResetTembusanMasuk.on('click', function() {
                $actionTembusanMasuk.val('');
                $periodTembusanMasuk.val('');
                $startTembusanMasuk.val('').removeClass('is-invalid');
                $endTembusanMasuk.val('').removeClass('is-invalid');
                $customWrapperTembusanMasuk.addClass('d-none');
                $dateErrorTembusanMasuk.addClass('d-none');
                table.search('').draw();
                table.columns.adjust();
            });

            let tembusanMasukAdjustTimer;
            const adjustTembusanMasukTable = function() { table.columns.adjust(); };

            $(window).on('resize orientationchange', function() {
                window.clearTimeout(tembusanMasukAdjustTimer);
                tembusanMasukAdjustTimer = window.setTimeout(adjustTembusanMasukTable, 120);
            });

            if (window.visualViewport) {
                $(window.visualViewport).on('resize', function() {
                    window.clearTimeout(tembusanMasukAdjustTimer);
                    tembusanMasukAdjustTimer = window.setTimeout(adjustTembusanMasukTable, 120);
                });
            }

            window.setTimeout(adjustTembusanMasukTable, 0);
            window.setTimeout(adjustTembusanMasukTable, 250);
        });
    </script>
@endpush
