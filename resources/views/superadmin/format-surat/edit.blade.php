@extends('layouts.app')

@section('title', 'Edit Format Surat')

@push('styles')
<style>
.form-control-custom {
    max-width: 500px;
}
</style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Edit Format Surat</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.format-surat.index') }}">Format Surat</a></li>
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
                    <h3 class="card-title">Form Edit Format Surat Keluar</h3>
                </div>
                <form action="{{ route('superadmin.format-surat.update', $format->id_format_surat) }}" method="POST">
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
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="kode_format">Kode Format <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-custom @error('kode_format') is-invalid @enderror" id="kode_format" name="kode_format" value="{{ old('kode_format', $format->kode_format) }}" placeholder="Contoh: internal, external" required>
                                    <small class="form-text text-muted">Kode unik pendek tanpa spasi.</small>
                                    @error('kode_format')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="nama_format">Nama Format <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-custom @error('nama_format') is-invalid @enderror" id="nama_format" name="nama_format" value="{{ old('nama_format', $format->nama_format) }}" placeholder="Contoh: Surat kepada Internal" required>
                                    @error('nama_format')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="keterangan">Keterangan</label>
                                    <textarea class="form-control form-control-custom @error('keterangan') is-invalid @enderror" id="keterangan" name="keterangan" rows="3" placeholder="Opsional...">{{ old('keterangan', $format->keterangan) }}</textarea>
                                    @error('keterangan')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">Perbarui</button>
                        <a href="{{ route('superadmin.format-surat.index') }}" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
