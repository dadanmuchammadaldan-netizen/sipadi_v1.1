@extends('layouts.app')

@section('title', 'Batal Surat Tugas')

@push('styles')
<style>
    .batal-table-container {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    #batalSuratTugasTable {
        width: 100% !important;
        min-width: 950px;
    }
    .dataTables_wrapper .dataTables_scroll {
        width: 100% !important;
        max-width: 100% !important;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }
    .dataTables_wrapper .dataTables_scrollBody {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
    }
</style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Batal Surat Tugas</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Batal</li>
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
                    <h3 class="card-title">Surat Tugas yang Dibatalkan</h3>
                    <div class="card-tools ml-auto">
                        <span class="badge badge-danger">{{ $suratTugas->count() }} Surat</span>
                    </div>
                </div>
                <div class="card-body table-responsive batal-table-container">
                    <table id="batalSuratTugasTable" class="table table-bordered table-striped table-hover">
                        <thead class="thead-light">
                            <tr>
                                <th width="100">Tanggal</th>
                                <th width="180">Nomor Surat</th>
                                <th>Perihal</th>
                                <th width="180">Pembuat</th>
                                <th width="180">Penandatangan</th>
                                <th width="80" class="text-center">Aksi</th>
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
                                    <td class="text-center">
                                        <a href="{{ route('kotakproses.surattugas.show', $surat->id_surat_tugas) }}"
                                            class="btn btn-sm btn-outline-primary" title="Detail Dokumen">
                                            <i class="fas fa-file-alt"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Tidak ada surat tugas yang
                                        dibatalkan</td>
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
            $('#batalSuratTugasTable').DataTable({
                order: [
                    [0, 'desc']
                ],
                pageLength: 10,
                responsive: false,
                autoWidth: false,
                scrollX: true,
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Tidak ada surat tugas yang dibatalkan",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ surat tugas",
                }
            });
        });
    </script>
@endpush
