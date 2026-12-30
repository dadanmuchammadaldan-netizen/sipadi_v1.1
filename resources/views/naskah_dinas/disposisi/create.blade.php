@extends('layouts.app')

@section('title', 'Buat Disposisi Nota Dinas')

@push('styles')
<style>
    .select2-container--default .select2-selection--multiple {
        min-height: 42px;
        padding: 6px 10px;
        border: 1px solid #ced4da;
        border-radius: 4px;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__rendered {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        padding: 0;
        margin: 0;
        width: 100%;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #0d6efd !important;
        border: 1px solid #0b5ed7 !important;
        color: #ffffff !important;
        border-radius: 4px;
        padding: 4px 10px;
        margin: 0 !important;
        display: inline-flex;
        align-items: center;
        font-size: 13px;
        line-height: 1.3;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #ffffff !important;
        border-right: 1px solid rgba(255, 255, 255, 0.35);
        margin-right: 8px !important;
        padding: 0 6px 0 0 !important;
        position: static !important;
        font-weight: 700;
        line-height: 1;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
        background: transparent !important;
        color: #ffe082 !important;
    }
    .select2-container--default.select2-container--focus .select2-selection--multiple {
        border-color: #ced4da;
        box-shadow: none;
    }
    .select2-container--default .select2-selection--multiple .select2-search--inline {
        display: inline-flex;
        align-items: center;
        margin: 0 !important;
        flex: 1 1 180px;
    }
    .select2-container--default .select2-selection--multiple .select2-search__field {
        margin: 0 !important;
        padding: 2px 4px !important;
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
        height: 28px !important;
        line-height: 28px !important;
        width: 100% !important;
    }
    .form-group-disposisi {
        position: relative;
    }
    .form-group-disposisi .select2-container,
    .form-group-disposisi .select2-dropdown {
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box;
    }
    .form-group-disposisi .select2-results__option {
        white-space: normal;
        word-break: break-word;
    }
</style>
@endpush

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Buat Disposisi Nota Dinas</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Nota Dinas</li>
                    <li class="breadcrumb-item active">Buat Disposisi</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card">
            <div class="card-header card-header-bumn d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">Form Disposisi Nota Dinas</h3>
                <a href="{{ route('naskah-dinas.kotakproses.show', $dokumen->id_dokumen) }}" class="btn btn-light btn-sm ml-auto">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Detail
                </a>
            </div>
            <form action="{{ route('naskah-dinas.disposisi.store', $dokumen->id_dokumen) }}" method="POST">
                @csrf
                <input type="hidden" name="from" value="{{ request('from') === 'tembusan' ? 'tembusan' : 'masuk' }}">
                <div class="card-body">
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-sm mb-0">
                            <tr>
                                <th style="width: 220px;" class="bg-light">Nomor Nota Dinas</th>
                                <td><strong>{{ $dokumen->nomor_dokumen }}</strong></td>
                            </tr>
                            <tr>
                                <th class="bg-light">Perihal</th>
                                <td>{{ $dokumen->perihal }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light">Tanggal</th>
                                <td>{{ optional($dokumen->tanggal_dokumen)->format('d/m/Y') ?? '-' }}</td>
                            </tr>
                        </table>
                    </div>

                    <div class="form-group">
                        <label for="urgensi_disposisi_id">Urgensi / Sifat Disposisi <span class="text-danger">*</span></label>
                        <select id="urgensi_disposisi_id" name="urgensi_disposisi_id" class="form-control" required>
                            <option value="" disabled selected>-- Pilih Urgensi / Sifat Disposisi --</option>
                            @foreach($urgensiOptions as $u)
                                <option value="{{ $u->id_urgensi_disposisi }}">{{ $u->nama_urgensi ?? $u->urgensi ?? '-' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group form-group-disposisi">
                        <label for="kepada_assignment_ids">Tujuan Disposisi (Kepada) <span class="text-danger">*</span></label>
                        <select id="kepada_assignment_ids" name="kepada_assignment_ids[]" class="form-control js-select2-disposisi" multiple required style="width: 100%;" data-placeholder="Cari dan pilih satu atau lebih tujuan disposisi...">
                            @foreach($assignmentOptions as $opt)
                                <option value="{{ $opt->id }}">
                                    {{ $opt->displayJabatanLabel() }} — {{ $opt->karyawan?->nama_karyawan ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Perintah Disposisi</label>
                        <div class="border rounded p-3 bg-light">
                            <div class="row">
                                @forelse($perintahOptions as $perintah)
                                    <div class="col-md-4 col-sm-6 mb-2">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox"
                                                   class="custom-control-input"
                                                   id="perintah_{{ $perintah->id_disposisi }}"
                                                   name="perintah_ids[]"
                                                   value="{{ $perintah->id_disposisi }}">
                                            <label class="custom-control-label font-weight-normal" for="perintah_{{ $perintah->id_disposisi }}">
                                                {{ $perintah->nama_perintah }}
                                            </label>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-muted small">Belum ada master perintah disposisi aktif.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="catatan">Catatan Disposisi</label>
                        <textarea id="catatan" name="catatan" class="form-control" rows="4" placeholder="Tulis instruksi atau catatan disposisi..."></textarea>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <a href="{{ route('naskah-dinas.kotakproses.show', $dokumen->id_dokumen) }}" class="btn btn-secondary mr-2">Batal</a>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-paper-plane mr-1"></i> Kirim Disposisi
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    $(function () {
        if ($.fn.select2) {
            $('.js-select2-disposisi').select2({
                width: '100%',
                allowClear: true,
                dropdownParent: $('.form-group-disposisi'),
                placeholder: 'Cari dan pilih satu atau lebih tujuan disposisi...'
            });
        }
    });
</script>
@endpush
