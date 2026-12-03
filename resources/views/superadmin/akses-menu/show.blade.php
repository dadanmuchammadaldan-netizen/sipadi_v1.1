@extends('layouts.app')

@section('title', 'Detail Akses Menu Karyawan')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Detail Akses Menu</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.akses-menu.index') }}">Akses Menu</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Pengaturan Menu Sidebar - {{ $karyawan->nama_karyawan }}</h3>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <strong>Nama Karyawan:</strong>
                            <p class="text-muted">{{ $karyawan->nama_karyawan }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>Jabatan:</strong>
                            <p class="text-muted">{{ $karyawan->jabatan->nama_jabatan ?? 'Tidak Ditentukan' }}</p>
                        </div>
                        <div class="col-md-4">
                            <strong>Status:</strong>
                            <p>
                                @if (($karyawan->status->nama_status ?? '') == 'Aktif')
                                    <span class="badge badge-success">Aktif</span>
                                @else
                                    <span class="badge badge-secondary">{{ $karyawan->status->nama_status ?? 'Tidak Aktif' }}</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    <hr>

                    <h5 class="mb-3"><i class="fas fa-list-ul mr-2"></i>Daftar Menu Sidebar</h5>
                    
                    <form onsubmit="event.preventDefault(); alert('Ini hanyalah konsep UI. Logic penyimpanan belum diaktifkan.');">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="bg-light">
                                    <tr>
                                        <th style="width: 50px;">No</th>
                                        <th>Nama Menu</th>
                                        <th style="width: 250px;" class="text-center">Akses Menu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($menus as $index => $menu)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td><strong>{{ $menu['name'] }}</strong></td>
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center">
                                                    <div class="custom-control custom-radio mr-4">
                                                        <input class="custom-control-input" type="radio" 
                                                            id="radio_aktif_{{ $index }}" 
                                                            name="menu[{{ $index }}]" 
                                                            value="1" 
                                                            @checked($menu['active'])>
                                                        <label for="radio_aktif_{{ $index }}" class="custom-control-label text-success">Aktif</label>
                                                    </div>
                                                    <div class="custom-control custom-radio">
                                                        <input class="custom-control-input" type="radio" 
                                                            id="radio_tidak_{{ $index }}" 
                                                            name="menu[{{ $index }}]" 
                                                            value="0" 
                                                            @checked(!$menu['active'])>
                                                        <label for="radio_tidak_{{ $index }}" class="custom-control-label text-danger">Tidak Aktif</label>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary" disabled>
                                <i class="fas fa-save mr-1"></i> Simpan (Concept Only)
                            </button>
                            <a href="{{ route('superadmin.akses-menu.index') }}" class="btn btn-secondary">Kembali</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
