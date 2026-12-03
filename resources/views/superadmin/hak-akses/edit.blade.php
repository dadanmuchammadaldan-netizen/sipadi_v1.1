@extends('layouts.app')

@section('title', 'Ubah Hak Akses Karyawan')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Ubah Hak Akses</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.hak-akses.index') }}">Hak Akses</a></li>
                        <li class="breadcrumb-item active">Ubah</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Form Ubah Hak Akses - {{ $karyawan->nama_karyawan }}</h3>
                </div>
                <form action="{{ route('superadmin.hak-akses.update', $karyawan->id_karyawan) }}" method="POST">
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
                                    <label>Nama Karyawan</label>
                                    <input type="text" class="form-control" value="{{ $karyawan->nama_karyawan }}" disabled>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>NIK</label>
                                    <input type="text" class="form-control" value="{{ $karyawan->nik }}" disabled>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="level_id">Level Akses <span class="text-danger">*</span></label>
                                    <select class="form-control select2 @error('level_id') is-invalid @enderror" id="level_id" name="level_id" required>
                                        <option value="">-- Pilih Level Akses --</option>
                                        @foreach ($levels as $level)
                                            <option value="{{ $level->id_level }}" @selected(old('level_id', $karyawan->level_id) == $level->id_level)>
                                                {{ $level->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('level_id')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="lvjabatan_id">Level Jabatan <span class="text-danger">*</span></label>
                                    <select class="form-control select2 @error('lvjabatan_id') is-invalid @enderror" id="lvjabatan_id" name="lvjabatan_id" required>
                                        <option value="">-- Pilih Level Jabatan --</option>
                                        @foreach ($lvjabatans as $lvjabatan)
                                            <option value="{{ $lvjabatan->id_lvjabatan }}" @selected(old('lvjabatan_id', $karyawan->lvjabatan_id) == $lvjabatan->id_lvjabatan)>
                                                {{ $lvjabatan->nama_lvjabatan }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('lvjabatan_id')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        <a href="{{ route('superadmin.hak-akses.index') }}" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
