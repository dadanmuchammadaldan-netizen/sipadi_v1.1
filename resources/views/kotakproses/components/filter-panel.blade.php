<div class="card mb-3">
    <div class="card-header card-header-bumn py-2">
        <h3 class="card-title mb-0" style="font-size: 1rem; font-weight: 600;">
            <i class="fas fa-filter mr-1"></i> Filter
        </h3>
    </div>
    <div class="card-body py-2 px-3">
        <div class="row align-items-center">
            <!-- Filter Status -->
            <div class="col-12 col-md-auto my-1">
                <div class="d-flex align-items-center">
                    <label for="filterStatus_{{ $tableId }}" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 50px;">Status</label>
                    <select id="filterStatus_{{ $tableId }}" class="form-control form-control-sm" style="min-width: 170px;">
                        <option value="">Semua Status</option>
                        <option value="draft">Draft</option>
                        <option value="revisi">Revisi</option>
                        <option value="menunggu_persetujuan">Menunggu Persetujuan</option>
                        <option value="menunggu_ttd">Menunggu TTD</option>
                        <option value="selesai">Selesai</option>
                        <option value="batal">Batal / Dibatalkan</option>
                    </select>
                </div>
            </div>

            <!-- Filter Tanggal -->
            <div class="col-12 col-md-auto my-1">
                <div class="d-flex align-items-center">
                    <label for="filterDatePeriod_{{ $tableId }}" class="mb-0 mr-2 text-muted font-weight-bold small text-nowrap" style="min-width: 55px;">Tanggal</label>
                    <select id="filterDatePeriod_{{ $tableId }}" class="form-control form-control-sm" style="min-width: 170px;">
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

            <!-- Rentang Tanggal (Hanya aktif/muncul jika user memilih 'custom') -->
            <div id="customDateRangeWrapper_{{ $tableId }}" class="col-12 col-md-auto my-1 d-none">
                <div class="d-flex align-items-center">
                    <input type="date" id="filterDateStart_{{ $tableId }}" class="form-control form-control-sm mr-1" style="width: 140px;" title="Tanggal Mulai" />
                    <span class="text-muted small mx-1">s/d</span>
                    <input type="date" id="filterDateEnd_{{ $tableId }}" class="form-control form-control-sm" style="width: 140px;" title="Tanggal Selesai" />
                </div>
            </div>

            <!-- Tombol Reset Filter -->
            <div class="col-12 col-md my-1 text-md-right ml-auto">
                <button type="button" id="btnResetFilter_{{ $tableId }}" class="btn btn-secondary btn-sm" title="Kembalikan semua filter ke awal">
                    <i class="fas fa-undo mr-1"></i> Reset Filter
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(function() {
    const tableId = '{{ $tableId }}';
    const $status = $('#filterStatus_' + tableId);
    const $period = $('#filterDatePeriod_' + tableId);
    const $start = $('#filterDateStart_' + tableId);
    const $end = $('#filterDateEnd_' + tableId);
    const $customWrapper = $('#customDateRangeWrapper_' + tableId);
    const $btnReset = $('#btnResetFilter_' + tableId);

    function matchStatus(rowStatus, selectedStatus) {
        if (!selectedStatus) return true;
        rowStatus = (rowStatus || '').toLowerCase().trim();

        switch (selectedStatus) {
            case 'draft':
                return rowStatus === 'draft';
            case 'revisi':
                return rowStatus === 'revisi' || rowStatus === 'revisi_konseptor' || rowStatus === 'revisi_ttd';
            case 'menunggu_persetujuan':
                return rowStatus === 'menunggu_persetujuan' || rowStatus === 'dikirim';
            case 'menunggu_ttd':
                return rowStatus === 'menunggu_ttd' || rowStatus === 'menunggu_ttd_asli' || rowStatus === 'menunggu_penandatangan';
            case 'selesai':
                return rowStatus === 'selesai';
            case 'batal':
                return rowStatus === 'batal' || rowStatus === 'dibatalkan';
            default:
                return rowStatus === selectedStatus;
        }
    }

    function matchDate(rowDateStr, period, customStart, customEnd) {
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

    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        if (settings.nTable.id !== tableId) {
            return true;
        }

        // Jika tabel menggunakan Server-Side processing (AJAX), biarkan server yang memfilter
        if (settings.oFeatures && settings.oFeatures.bServerSide) {
            return true;
        }

        const trNode = settings.aoData && settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
        let rowStatus = '';
        let rowDate = '';

        if (trNode) {
            rowStatus = trNode.getAttribute('data-status') || '';
            rowDate = trNode.getAttribute('data-date') || '';
            if (!rowStatus) {
                const statusEl = trNode.querySelector('[data-status]');
                if (statusEl) {
                    rowStatus = statusEl.getAttribute('data-status') || '';
                }
            }
            if (!rowDate) {
                const dateEl = trNode.querySelector('[data-order]');
                if (dateEl) {
                    rowDate = dateEl.getAttribute('data-order') || '';
                }
            }
        }

        const selectedStatus = $status.val();
        const selectedPeriod = $period.val();
        const customStart = $start.val();
        const customEnd = $end.val();

        if (!matchStatus(rowStatus, selectedStatus)) {
            return false;
        }

        if (!matchDate(rowDate, selectedPeriod, customStart, customEnd)) {
            return false;
        }

        return true;
    });

    function getTable() {
        return $.fn.dataTable.isDataTable('#' + tableId) ? $('#' + tableId).DataTable() : null;
    }

    $status.on('change', function() {
        const dt = getTable();
        if (dt) dt.draw();
    });

    $period.on('change', function() {
        const val = $(this).val();
        if (val === 'custom') {
            $customWrapper.removeClass('d-none');
        } else {
            $customWrapper.addClass('d-none');
            $start.val('');
            $end.val('');
        }
        const dt = getTable();
        if (dt) dt.draw();
    });

    $start.add($end).on('change', function() {
        const dt = getTable();
        if (dt) dt.draw();
    });

    $btnReset.on('click', function() {
        $status.val('');
        $period.val('');
        $start.val('');
        $end.val('');
        $customWrapper.addClass('d-none');
        const dt = getTable();
        if (dt) {
            dt.search('').draw();
        }
    });
});
</script>
@endpush
