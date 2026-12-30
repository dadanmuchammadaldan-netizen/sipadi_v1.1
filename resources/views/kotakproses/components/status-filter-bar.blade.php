@props([
    'action',
    'statusOptions' => [
        'draft' => 'Draft',
        'revisi' => 'Perlu Perbaikan',
        'menunggu_persetujuan' => 'Menunggu Persetujuan',
        'menunggu_ttd' => 'Menunggu TTD',
        'selesai' => 'Selesai',
        'batal' => 'Batal / Dibatalkan',
    ],
    'filterStatus' => '',
    'filterTanggalDari' => '',
    'filterTanggalSampai' => '',
    'showStatus' => true,
])

<form method="GET" action="{{ $action }}" class="mb-3 p-3 bg-light border rounded">
    <div class="row align-items-end">
        @if ($showStatus)
            <div class="col-md-3 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Status</label>
                <select name="filter_status" class="form-control form-control-sm">
                    <option value="">-- Semua Status --</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected((string) $filterStatus === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="{{ $showStatus ? 'col-md-3' : 'col-md-4' }} mb-2 mb-md-0">
            <label class="small font-weight-bold mb-1">Tanggal Dari</label>
            <input type="date" name="filter_tanggal_dari" class="form-control form-control-sm" value="{{ $filterTanggalDari }}">
        </div>
        <div class="{{ $showStatus ? 'col-md-3' : 'col-md-4' }} mb-2 mb-md-0">
            <label class="small font-weight-bold mb-1">Tanggal Sampai</label>
            <input type="date" name="filter_tanggal_sampai" class="form-control form-control-sm" value="{{ $filterTanggalSampai }}">
        </div>
        <div class="{{ $showStatus ? 'col-md-3' : 'col-md-4' }} d-flex" style="gap: 6px;">
            <button type="submit" class="btn btn-info btn-sm font-weight-bold flex-fill">
                <i class="fas fa-filter mr-1"></i> Terapkan
            </button>
            <a href="{{ $action }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </div>
</form>
