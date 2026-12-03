@extends('layouts.app')

@section('title', 'Batal Surat Keluar')

@push('styles')
<style>
    .batal-table-container {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    #batalSuratTable {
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
                    <h1>Batal Surat Keluar</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Batal</li>
                        <li class="breadcrumb-item active">Surat Keluar</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Surat Keluar yang Dibatalkan</h3>
                    <div class="card-tools ml-auto">
                        <span class="badge badge-danger">{{ $suratKeluar->count() }} Surat</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive batal-table-container">
                        <table id="batalSuratTable" class="table table-bordered table-striped table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th width="100">Tanggal</th>
                                    <th width="180">Nomor Surat</th>
                                    <th>Perihal</th>
                                    <th width="180">Tujuan</th>
                                    <th width="180">Penandatangan</th>
                                    <th width="80" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($suratKeluar as $surat)
                                    <tr>
                                        <td>{{ $surat->tanggal_surat ? $surat->tanggal_surat->format('d-m-Y') : '-' }}</td>
                                        <td><small class="font-weight-bold">{{ $surat->nomor_surat ?? '-' }}</small></td>
                                        <td>{{ $surat->perihal }}</td>
                                        <td><small>{{ $surat->tujuan_surat ?? '-' }}</small></td>
                                        <td>
                                            <small>{{ $surat->penandatangan->nama_karyawan ?? '-' }}</small>
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('kotakproses.suratkeluar.show', $surat->id_surat_keluar) }}"
                                                class="btn btn-sm btn-outline-primary" title="Detail Dokumen">
                                                <i class="fas fa-file-alt"></i>
                                            </a>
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
            $('#batalSuratTable').DataTable({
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
                    emptyTable: "Tidak ada surat keluar yang dibatalkan",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ surat",
                }
            });
        });
    </script>
@endpush
