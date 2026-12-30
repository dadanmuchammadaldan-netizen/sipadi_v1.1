@extends('layouts.app')

@section('title', 'Kuota Backdate Nota Dinas')

@push('styles')
<style>
    #modalTambahKuotaNd .modal-content {
        border: 0;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.18);
    }
    #modalTambahKuotaNd .select2-container--default .select2-selection--single {
        height: 38px;
        border: 1px solid #ced4da;
        border-radius: 4px;
        display: flex;
        align-items: center;
    }
    #modalTambahKuotaNd .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px;
        padding-left: 10px;
        padding-right: 28px;
    }
    #modalTambahKuotaNd .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
    }
    #modalTambahKuotaNd .form-group-kuota-nd {
        position: relative;
    }
    #modalTambahKuotaNd .form-group-kuota-nd .select2-container,
    #modalTambahKuotaNd .form-group-kuota-nd .select2-dropdown {
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box;
        border-color: #ced4da;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    #modalTambahKuotaNd .select2-results__option {
        white-space: normal;
        word-break: break-word;
        font-size: 0.9rem;
    }
</style>
@endpush

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Kuota Backdate Nota Dinas</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Kuota Backdate</li>
                    <li class="breadcrumb-item active">Kuota Nota Dinas</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header card-header-bumn d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">Daftar Kuota Backdate Nota Dinas</h3>
                <div class="ml-auto d-flex align-items-center" style="gap: 8px;">
                    <div class="dropdown">
                        <button class="btn btn-success btn-sm dropdown-toggle" type="button" data-toggle="dropdown">
                            <i class="fas fa-file-export mr-1"></i> Export Data
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="{{ route('kuota-backdate.nota-dinas.export.excel') }}">
                                <i class="fas fa-file-excel text-success mr-2"></i> Export Excel
                            </a>
                            <a class="dropdown-item" href="{{ route('kuota-backdate.nota-dinas.export.pdf') }}" target="_blank">
                                <i class="fas fa-file-pdf text-danger mr-2"></i> Export PDF
                            </a>
                        </div>
                    </div>
                    <button type="button" class="btn btn-light btn-sm" data-toggle="modal" data-target="#modalTambahKuotaNd">
                        <i class="fas fa-plus mr-1"></i> Tambah Kuota
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="kuotaNdTable" class="table table-bordered table-hover table-sm align-middle mb-0" style="width: 100%;">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 55px;" class="text-center">No</th>
                                <th>Pejabat Akses</th>
                                <th style="width: 140px;" class="text-center">Total Kuota</th>
                                <th style="width: 150px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $idx => $row)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td class="font-weight-bold">{{ $row->jabatan?->nama_jabatan ?? '-' }}</td>
                                    <td class="text-center">
                                        <span class="badge badge-info px-3 py-1" style="border-radius: 999px; font-size: 0.9rem; min-width: 44px;">
                                            {{ $row->kuota }}
                                        </span>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <form action="{{ route('kuota-backdate.nota-dinas.adjust', $row->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="delta" value="1">
                                            <button type="submit" class="btn btn-success btn-sm rounded-circle" style="width: 32px; height: 32px; padding: 0;" title="Tambah 1 Kuota">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('kuota-backdate.nota-dinas.adjust', $row->id) }}" method="POST" class="d-inline ml-1">
                                            @csrf
                                            <input type="hidden" name="delta" value="-1">
                                            <button type="submit" class="btn btn-warning btn-sm rounded-circle" style="width: 32px; height: 32px; padding: 0;" title="Kurangi 1 Kuota">
                                                <i class="fas fa-minus"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('kuota-backdate.nota-dinas.destroy', $row->id) }}" method="POST" class="d-inline ml-1" onsubmit="return confirm('Hapus kuota jabatan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm rounded-circle" style="width: 32px; height: 32px; padding: 0;" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        Belum ada kuota backdate Nota Dinas. Klik <strong>Tambah Kuota</strong> untuk menambahkan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="modalTambahKuotaNd" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="{{ route('kuota-backdate.nota-dinas.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-white border-bottom">
                    <h5 class="modal-title font-weight-bold text-dark">
                        <i class="fas fa-plus-circle text-success mr-1"></i> Tambah Kuota Nota Dinas
                    </h5>
                    <button type="button" class="close text-muted" data-dismiss="modal" aria-label="Tutup">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group form-group-kuota-nd">
                        <label class="font-weight-bold">Pejabat Akses <span class="text-danger">*</span></label>
                        <select name="jabatan_id" class="form-control js-select2-kuota-nd" required style="width: 100%;">
                            <option value="" disabled selected>Pilih jabatan</option>
                            @foreach($jabatans as $jabatan)
                                <option value="{{ $jabatan->jabatan_id }}">{{ $jabatan->displayJabatanLabel() }} — {{ $jabatan->karyawan?->nama_karyawan ?? '-' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label>Jumlah Kuota <span class="text-danger">*</span></label>
                        <input type="number" name="kuota" class="form-control" min="0" max="9999" value="1" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-save mr-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    if ($.fn.select2) {
        $('#modalTambahKuotaNd').on('shown.bs.modal', function () {
            $('.js-select2-kuota-nd').select2({
                width: '100%',
                dropdownParent: $('.form-group-kuota-nd'),
                placeholder: 'Pilih jabatan'
            });
        });
    }
});
</script>
@endpush
