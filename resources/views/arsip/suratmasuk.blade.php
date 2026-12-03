@extends('layouts.app')

@section('title', 'Arsip Surat Masuk')

@section('content')

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Arsip Surat Masuk</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Arsip</li>
                        <li class="breadcrumb-item active">Surat Masuk</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Arsip Surat Masuk</h3>
                    <div class="card-tools ml-auto">
                        <span class="badge badge-info">{{ $suratMasuk->count() }} Surat</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="arsipSuratMasukTable" class="table table-bordered table-striped table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th width="100">Tanggal Terima</th>
                                    <th width="100">Tanggal Surat</th>
                                    <th width="150">Nomor Surat</th>
                                    <th>Pengirim</th>
                                    <th>Perihal</th>
                                    <th width="180">Tujuan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($suratMasuk as $surat)
                                    <tr>
                                        <td>{{ $surat->tanggal_diterima ? $surat->tanggal_diterima->format('d-m-Y') : '-' }}
                                        </td>
                                        <td>{{ $surat->tanggal_surat ? $surat->tanggal_surat->format('d-m-Y') : '-' }}</td>
                                        <td><small class="font-weight-bold">{{ $surat->nomor_surat ?? '-' }}</small></td>
                                        <td><small>{{ $surat->pengirim ?? '-' }}</small></td>
                                        <td>{{ $surat->perihal }}</td>
                                        <td>
                                            <small>{{ $surat->tujuan->nama_karyawan ?? '-' }}</small>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('#arsipSuratMasukTable').DataTable({
                order: [
                    [1, 'desc']
                ],
                pageLength: 10,
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada arsip surat masuk",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ surat",
                }
            });
        });
    </script>
@endpush
