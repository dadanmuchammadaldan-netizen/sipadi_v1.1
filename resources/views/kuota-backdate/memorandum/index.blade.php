@extends('layouts.app')

@section('title', 'Kuota Memorandum')

@push('styles')
<style>
.kuota-backdate-card-custom {
    border-top: 3px solid #84C725;
}

.kuota-backdate-card-header-bumn {
    background-color: #0067AC;
    color: #fff;
}

.kuota-backdate-card-header-bumn .card-title,
.kuota-backdate-card-header-bumn .btn-tool,
.kuota-backdate-card-header-bumn .close {
    color: #fff;
}

.kuota-backdate-card-tools {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.kuota-backdate-card {
    margin-bottom: 0;
}

.kuota-backdate-card-body {
    padding: 1rem 1rem 0.75rem;
}

.kuota-backdate-table-wrap {
    padding-top: 0.35rem;
}

.kuota-backdate-card-body .dataTables_wrapper .row:first-child {
    margin-bottom: 0.85rem;
}

.kuota-backdate-card-body .dataTables_wrapper .row:first-child > div:first-child {
    padding-left: 0;
}

.kuota-backdate-card-body .dataTables_wrapper .row:first-child > div:last-child {
    padding-right: 0;
}

.kuota-backdate-card-body .dataTables_filter {
    text-align: right;
}

.kuota-backdate-card-body .dataTables_filter label {
    margin-bottom: 0;
}

.kuota-backdate-card-body .dataTables_filter input {
    margin-left: 0.5rem;
}

.kuota-backdate-card-body .dataTables_wrapper .row:last-child {
    margin-top: 0.85rem;
}

.kuota-backdate-card-header {
    gap: 0.75rem;
}

.kuota-backdate-table thead th,
.kuota-backdate-table tbody td {
    vertical-align: middle;
    font-size: 0.875rem;
}

.kuota-backdate-col-no {
    width: 52px;
}

.kuota-backdate-col-pejabat {
    min-width: 240px;
}

.kuota-backdate-col-total {
    width: 108px;
}

.kuota-backdate-col-action {
    width: 126px;
}

.kuota-backdate-total-badge {
    min-width: 44px;
    font-size: 0.875rem;
    font-weight: 600;
}

.kuota-backdate-action-group {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
}

.kuota-backdate-action-btn {
    width: 28px;
    height: 28px;
    padding: 0;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
}

.kuota-backdate-card-title {
    font-size: 1rem;
    font-weight: 700;
}

.btn-kuota-hijau {
    background-color: #84C725;
    border-color: #84C725;
    color: #fff;
}

.btn-kuota-hijau:hover,
.btn-kuota-hijau:focus,
.btn-kuota-hijau:active {
    background-color: #6ea61d;
    border-color: #6ea61d;
    color: #fff;
}

.select2-container--default .select2-selection--single {
    height: calc(2.25rem + 2px);
    padding: 0.375rem 0.75rem;
    border-color: #ced4da;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 1.5;
    padding-left: 0;
    padding-right: 1.25rem;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: calc(2.25rem + 2px);
}

.select2-search--dropdown .select2-search__field {
    width: 100% !important;
    box-sizing: border-box;
}

.kuota-select2-parent {
    position: relative;
}

.kuota-select2-parent .select2-container {
    width: 100% !important;
}

.kuota-select2-parent .select2-container--default .select2-selection--single {
    border: 1px solid #0067AC !important;
    border-radius: 6px;
    height: 42px;
    display: flex;
    align-items: center;
    padding: 0 12px;
}

.kuota-select2-parent .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 40px;
    color: #212529;
    padding-left: 0;
}

.kuota-select2-parent .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 40px;
    right: 8px;
}

#modalTambahKuotaMemorandum .select2-dropdown {
    border: 1px solid #0067AC !important;
    border-radius: 0 0 6px 6px !important;
    box-shadow: 0 8px 20px rgba(0, 103, 172, 0.18) !important;
    z-index: 1070 !important;
}

@media (max-width: 767.98px) {
    .kuota-backdate-card-tools {
        display: flex;
        width: 100%;
    }

    .kuota-backdate-card-tools .btn {
        width: 100%;
    }
}

.kuota-table-scroll {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    margin-bottom: 0.75rem;
}
#kuotaMemorandumTable {
    width: 100% !important;
    margin-bottom: 0 !important;
}
</style>
@endpush

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Kuota Memorandum</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Kuota Backdate</li>
                    <li class="breadcrumb-item active">Memorandum</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content pb-3">
    <div class="container-fluid">
        @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Terjadi kesalahan:</strong>
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        @endif

        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm kuota-backdate-card kuota-backdate-card-custom">
                    <div
                        class="card-header kuota-backdate-card-header kuota-backdate-card-header-bumn d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                        <h3 class="card-title kuota-backdate-card-title mb-0">Daftar Kuota Memorandum</h3>
                        <div class="card-tools kuota-backdate-card-tools ml-md-auto mt-2 mt-md-0 d-flex align-items-center">
                            <div class="dropdown mr-2">
                                <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold" type="button" id="dropdownExportKuotaMemo" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-file-export mr-1"></i> Export Data
                                </button>
                                <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportKuotaMemo" style="min-width: 200px;">
                                    <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('kuota-backdate.memorandum.export', ['format' => 'xlsx']) }}">
                                        <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">Excel (.xlsx)</div>
                                            <small class="text-muted">Rapi & berkolom</small>
                                        </div>
                                    </a>
                                    <div class="dropdown-divider my-1"></div>
                                    <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('kuota-backdate.memorandum.export', ['format' => 'csv']) }}">
                                        <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                        <div>
                                            <div class="font-weight-bold text-dark">CSV (.csv)</div>
                                            <small class="text-muted">Format teks universal</small>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-kuota-hijau font-weight-bold" data-toggle="modal"
                                data-target="#modalTambahKuotaMemorandum">
                                <i class="fas fa-plus mr-1"></i>Tambah Kuota
                            </button>
                        </div>
                    </div>

                    <div class="card-body kuota-backdate-card-body">
                        <div class="kuota-backdate-table-wrap">
                            <table id="kuotaMemorandumTable"
                                class="table table-sm table-bordered table-hover mb-0 kuota-backdate-table">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-center kuota-backdate-col-no">No</th>
                                        <th class="kuota-backdate-col-pejabat">Pejabat Akses</th>
                                        <th class="text-center kuota-backdate-col-total">Total Kuota</th>
                                        <th class="text-center kuota-backdate-col-action">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($kuotaMemorandumRows as $index => $row)
                                    <tr>
                                        <td class="text-center" data-order="{{ $index + 1 }}">{{ $index + 1 }}</td>
                                        <td>
                                            <strong>{{ $row->pejabat }}</strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-info badge-pill kuota-backdate-total-badge">
                                                {{ $row->kuota }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="kuota-backdate-action-group">
                                                <button type="button"
                                                    class="btn btn-success btn-xs kuota-backdate-action-btn"
                                                    title="Tambah kuota" data-toggle="modal"
                                                    data-target="#modalTambahKuotaMemorandumRow"
                                                    data-jabatan-id="{{ $row->jabatan_id }}"
                                                    data-nama-jabatan="{{ $row->pejabat }}"
                                                    data-kuota="{{ $row->kuota }}">
                                                    +
                                                </button>
                                                <button type="button"
                                                    class="btn btn-warning btn-xs kuota-backdate-action-btn"
                                                    title="Kurangi kuota" data-toggle="modal"
                                                    data-target="#modalKurangKuotaMemorandum"
                                                    data-jabatan-id="{{ $row->jabatan_id }}"
                                                    data-nama-jabatan="{{ $row->pejabat }}"
                                                    data-kuota="{{ $row->kuota }}">
                                                    -
                                                </button>
                                                <button type="button"
                                                    class="btn btn-danger btn-xs kuota-backdate-action-btn"
                                                    title="Reset kuota" data-toggle="modal"
                                                    data-target="#modalResetKuotaMemorandum"
                                                    data-jabatan-id="{{ $row->jabatan_id }}"
                                                    data-nama-jabatan="{{ $row->pejabat }}"
                                                    data-kuota="{{ $row->kuota }}">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end">
                        <a href="javascript:history.back()" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i>Kembali
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="modalTambahKuotaMemorandum" tabindex="-1" role="dialog"
    aria-labelledby="modalTambahKuotaMemorandumLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <form action="{{ route('kuota-backdate.memorandum.tambah') }}" method="POST">
                @csrf
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalTambahKuotaMemorandumLabel">
                        <i class="fas fa-plus-circle text-success mr-1"></i> Tambah Kuota Memorandum
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-3" style="position: relative;">
                    <div class="form-group kuota-select2-parent">
                        <label for="tambahKuotaMemorandumJabatanId" class="font-weight-bold text-dark">Pejabat Akses <span class="text-danger">*</span></label>
                        <select id="tambahKuotaMemorandumJabatanId" name="jabatan_id" class="form-control select2-kuota-jabatan" required>
                            <option value="">Pilih jabatan</option>
                            @foreach ($jabatanOptions as $jabatan)
                            <option value="{{ $jabatan->id_jabatan }}">
                                {{ $jabatan->nama_jabatan }}{{ $jabatan->nama_karyawan ? ' - ' . $jabatan->nama_karyawan : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label for="tambahKuotaMemorandumJumlah" class="font-weight-bold text-dark">Jumlah Kuota <span class="text-danger">*</span></label>
                        <input type="number" id="tambahKuotaMemorandumJumlah" name="jumlah" class="form-control"
                            min="1" placeholder="Masukkan jumlah kuota" required>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save mr-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambahKuotaMemorandumRow" tabindex="-1" role="dialog"
    aria-labelledby="modalTambahKuotaMemorandumRowLabel" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <form action="{{ route('kuota-backdate.memorandum.tambah') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTambahKuotaMemorandumRowLabel">Tambah Kuota Memorandum</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="tambahKuotaMemorandumRowJabatanId" name="jabatan_id">
                    <div class="form-group">
                        <label for="tambahKuotaMemorandumRowPejabat">Pejabat Akses</label>
                        <input type="text" id="tambahKuotaMemorandumRowPejabat" class="form-control" readonly>
                    </div>
                    <div class="form-group mb-0">
                        <label for="tambahKuotaMemorandumRowJumlah">Jumlah Kuota</label>
                        <input type="number" id="tambahKuotaMemorandumRowJumlah" name="jumlah" class="form-control"
                            min="1" placeholder="Masukkan jumlah kuota">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalKurangKuotaMemorandum" tabindex="-1" role="dialog"
    aria-labelledby="modalKurangKuotaMemorandumLabel" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <form action="{{ route('kuota-backdate.memorandum.kurang') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalKurangKuotaMemorandumLabel">Kurang Kuota Memorandum</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="kurangKuotaMemorandumJabatanId" name="jabatan_id">
                    <div class="form-group">
                        <label for="kurangKuotaMemorandumPejabat">Pejabat Akses</label>
                        <input type="text" id="kurangKuotaMemorandumPejabat" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label for="kurangKuotaMemorandumTotal">Total Kuota Saat Ini</label>
                        <input type="text" id="kurangKuotaMemorandumTotal" class="form-control" readonly>
                    </div>
                    <div class="form-group mb-1">
                        <label for="kurangKuotaMemorandumJumlah">Jumlah Pengurangan</label>
                        <input type="number" id="kurangKuotaMemorandumJumlah" name="jumlah" class="form-control"
                            min="1" placeholder="Masukkan jumlah pengurangan">
                    </div>
                    <small class="text-muted">Pengurangan tidak boleh melebihi total kuota saat ini.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalResetKuotaMemorandum" tabindex="-1" role="dialog"
    aria-labelledby="modalResetKuotaMemorandumLabel" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <form action="{{ route('kuota-backdate.memorandum.reset') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalResetKuotaMemorandumLabel">Reset Kuota Memorandum</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="resetKuotaMemorandumJabatanId" name="jabatan_id">
                    <div class="form-group">
                        <label for="resetKuotaMemorandumPejabat">Pejabat Akses</label>
                        <input type="text" id="resetKuotaMemorandumPejabat" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label for="resetKuotaMemorandumTotal">Total Kuota Saat Ini</label>
                        <input type="text" id="resetKuotaMemorandumTotal" class="form-control" readonly>
                    </div>
                    <p class="mb-0">Kuota akan direset menjadi 0. Lanjutkan?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Reset</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    var tambahKuotaModal = $('#modalTambahKuotaMemorandum');
    var tambahKuotaJabatanSelect = $('.select2-kuota-jabatan');

    tambahKuotaModal.on('shown.bs.modal', function() {
        if (!tambahKuotaJabatanSelect.hasClass('select2-hidden-accessible')) {
            tambahKuotaJabatanSelect.select2({
                width: '100%',
                placeholder: 'Pilih jabatan',
                dropdownParent: tambahKuotaModal.find('.kuota-select2-parent')
            });
        }
    });

    tambahKuotaJabatanSelect.on('select2:open', function() {
        var searchField = document.querySelector('.select2-container--open .select2-search__field');
        if (searchField) {
            searchField.focus();
        }
    });

    tambahKuotaModal.on('hidden.bs.modal', function() {
        tambahKuotaJabatanSelect.val('').trigger('change');
    });

    $('#modalTambahKuotaMemorandumRow').on('show.bs.modal', function(event) {
        var trigger = $(event.relatedTarget);

        $('#tambahKuotaMemorandumRowJabatanId').val(trigger.data('jabatan-id') || '');
        $('#tambahKuotaMemorandumRowPejabat').val(trigger.data('nama-jabatan') || '');
    });

    $('#kuotaMemorandumTable').DataTable({
        dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
             "<'row'<'col-12'<'kuota-table-scroll'tr>>>" +
             "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
        order: [[0, 'asc']],
        responsive: false,
        autoWidth: false,
        scrollX: false,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        ordering: true,
        searching: true,
        paging: true,
        info: true,
        columnDefs: [{
            orderable: false,
            targets: 3
        }],
        language: {
            lengthMenu: "Tampilkan _MENU_ data",
            search: "Cari:",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 - 0 dari 0 data",
            zeroRecords: "Data tidak ditemukan",
            paginate: {
                previous: "Sebelumnya",
                next: "Selanjutnya"
            }
        }
    });

    $('#modalKurangKuotaMemorandum').on('show.bs.modal', function(event) {
        var trigger = $(event.relatedTarget);

        $('#kurangKuotaMemorandumJabatanId').val(trigger.data('jabatan-id') || '');
        $('#kurangKuotaMemorandumPejabat').val(trigger.data('nama-jabatan') || '');
        $('#kurangKuotaMemorandumTotal').val(trigger.data('kuota') || '');
    });

    $('#modalResetKuotaMemorandum').on('show.bs.modal', function(event) {
        var trigger = $(event.relatedTarget);

        $('#resetKuotaMemorandumJabatanId').val(trigger.data('jabatan-id') || '');
        $('#resetKuotaMemorandumPejabat').val(trigger.data('nama-jabatan') || '');
        $('#resetKuotaMemorandumTotal').val(trigger.data('kuota') || '');
    });
});
</script>
@endpush
