@extends('layouts.app')

@section('title', 'Edit Hirarki')

@push('styles')
<style>
.select2-container {
    width: 100% !important;
    max-width: 500px !important;
    display: block;
}

.select2-container--default .select2-selection--single {
    border: 1px solid #ced4da !important;
    border-radius: 4px;
    min-height: 38px;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    padding: 4px 12px;
    line-height: 28px;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px;
}
</style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Edit Hirarki</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.hirarki.index') }}">Hirarki</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Form Edit Hirarki #{{ $hirarki->id_hirarki }}</h3>
                </div>
                <form action="{{ route('superadmin.hirarki.update', $hirarki->id_hirarki) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                                <h5><i class="icon fas fa-ban"></i> Error!</h5>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="id_atas">Jabatan Atasan <span class="text-danger">*</span></label>
                                    <select class="form-control select2 @error('id_atas') is-invalid @enderror" id="id_atas" name="id_atas">
                                        <option value="">-- Pilih Jabatan Atasan --</option>
                                        @foreach ($jabatans as $jabatan)
                                            <option value="{{ $jabatan->id_jabatan }}" {{ (old('id_atas', $hirarki->id_atas) == $jabatan->id_jabatan) ? 'selected' : '' }}>
                                                {{ $jabatan->nama_jabatan }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('id_atas')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="id_bawah">Jabatan Bawahan <span class="text-danger">*</span></label>
                                    <select class="form-control select2 @error('id_bawah') is-invalid @enderror" id="id_bawah" name="id_bawah">
                                        <option value="">-- Pilih Jabatan Bawahan --</option>
                                        @foreach ($jabatans as $jabatan)
                                            <option value="{{ $jabatan->id_jabatan }}" {{ (old('id_bawah', $hirarki->id_bawah) == $jabatan->id_jabatan) ? 'selected' : '' }}>
                                                {{ $jabatan->nama_jabatan }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('id_bawah')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">Perbarui</button>
                        <a href="{{ route('superadmin.hirarki.index') }}" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').each(function() {
        const $select = $(this);
        $select.select2({
            width: '100%',
            placeholder: 'Cari dan pilih...',
            allowClear: true,
            minimumResultsForSearch: 0,
            language: {
                noResults: function() {
                    return 'Data tidak ditemukan';
                }
            }
        });
    });
});
</script>
@endpush
