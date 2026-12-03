@extends('layouts.app')

@section('title', 'Tambah Karyawan')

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
                    <h1>Tambah Karyawan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.manage') }}">Kelola Master Data</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.karyawan.index') }}">Karyawan</a></li>
                        <li class="breadcrumb-item active">Tambah</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Form Tambah Karyawan</h3>
                </div>
                <form action="{{ route('superadmin.karyawan.store') }}" method="POST">
                    @csrf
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

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle mr-1"></i>
                            <strong>Tambah Karyawan &amp; Penugasan Jabatan Sekaligus:</strong>
                            Masukkan identitas akun pegawai baru dan pilih jabatan awalnya. Karyawan dan assignment jabatan definitif akan otomatis tersimpan dan aktif dalam 1 langkah.
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="nama_karyawan">Nama Karyawan <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-custom @error('nama_karyawan') is-invalid @enderror" id="nama_karyawan" name="nama_karyawan" value="{{ old('nama_karyawan') }}" placeholder="Masukkan nama lengkap karyawan" required>
                                    @error('nama_karyawan')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="level_id">Level Akses <span class="text-danger">*</span></label>
                                    <select class="form-control select2 @error('level_id') is-invalid @enderror" id="level_id" name="level_id" required>
                                        <option value="">-- Pilih Level Akses --</option>
                                        @foreach ($levels as $level)
                                            <option value="{{ $level->id_level }}" @selected(old('level_id') == $level->id_level)>
                                                {{ $level->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('level_id')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="nik">NIK (Nomor Induk Karyawan) <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-custom @error('nik') is-invalid @enderror" id="nik" name="nik" value="{{ old('nik') }}" placeholder="Contoh: 19850101XXXX" required autocomplete="off">
                                    @error('nik')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="jabatan_id">Jabatan Awal (Definitif)</label>
                                    <select class="form-control select2 @error('jabatan_id') is-invalid @enderror" id="jabatan_id" name="jabatan_id">
                                        <option value="">-- Pilih Jabatan Awal (Opsional) --</option>
                                        @foreach ($jabatans as $jabatan)
                                            <option value="{{ $jabatan->id_jabatan }}" @selected(old('jabatan_id') == $jabatan->id_jabatan)>
                                                {{ $jabatan->nama_jabatan }} {{ $jabatan->direktorat ? '(' . $jabatan->direktorat->nama_direktorat . ')' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="form-text text-muted">Karyawan akan langsung ditugaskan pada jabatan ini secara definitif.</small>
                                    @error('jabatan_id')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="password">Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control form-control-custom @error('password') is-invalid @enderror" id="password" name="password" placeholder="Minimal 6 karakter" required autocomplete="new-password">
                                    @error('password')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="status_id">Status Akun <span class="text-danger">*</span></label>
                                    <select class="form-control select2 @error('status_id') is-invalid @enderror" id="status_id" name="status_id" required>
                                        @foreach ($statuses as $status)
                                            <option value="{{ $status->id_status }}" @selected(old('status_id', 1) == $status->id_status)>
                                                {{ $status->nama_status }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('status_id')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" class="form-control form-control-custom @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="karyawan@shs.co.id" autocomplete="off">
                                    @error('email')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="no_hp">No. HP</label>
                                    <input type="text" class="form-control form-control-custom @error('no_hp') is-invalid @enderror" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" placeholder="Contoh: 081234567890" autocomplete="off">
                                    @error('no_hp')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary mr-2">
                            <i class="fas fa-save mr-1"></i> Simpan Karyawan
                        </button>
                        <a href="{{ route('superadmin.karyawan.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times mr-1"></i> Batal
                        </a>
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
            allowClear: false,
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
