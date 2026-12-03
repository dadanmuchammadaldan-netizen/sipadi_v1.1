@extends('layouts.app')

@section('title', 'Arsip Surat Tugas')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Arsip Surat Tugas</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Arsip</li>
                        <li class="breadcrumb-item active">Surat Tugas</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Arsip Surat Tugas Selesai</h3>
                </div>
                <div class="card-body table-responsive">
                    <table id="arsipSuratTugasTable" class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="100">Tanggal</th>
                                <th width="180">Nomor Surat</th>
                                <th>Perihal</th>
                                <th width="200">Pembuat</th>
                                <th width="200">Penandatangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($suratTugas as $surat)
                                <tr>
                                    <td>{{ optional($surat->tanggal_surat)->format('d-m-Y') ?? '-' }}</td>
                                    <td><small class="font-weight-bold">{{ $surat->nomor_surat ?? '-' }}</small></td>
                                    <td>{{ $surat->perihal ?? '-' }}</td>
                                    <td>
                                        <small>{{ $surat->pembuat->nama_karyawan ?? '-' }}</small><br>
                                        <small class="text-muted">{{ $surat->pembuat->jabatan->nama_jabatan ?? '' }}</small>
                                    </td>
                                    <td>
                                        <small>{{ $surat->penandatangan->nama_karyawan ?? '-' }}</small><br>
                                        <small
                                            class="text-muted">{{ $surat->penandatangan->jabatan->nama_jabatan ?? '' }}</small>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada arsip surat tugas</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('#arsipSuratTugasTable').DataTable({
                order: [
                    [0, 'desc']
                ],
                pageLength: 10,
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada arsip surat tugas",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ surat tugas",
                }
            });
        });
    </script>
@endpush
