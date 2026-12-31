@extends('layouts.app')

@section('title', 'Arsip Surat Keluar')

@section('content')

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Arsip Surat Keluar</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Arsip</li>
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
                    <h3 class="card-title">Arsip Surat Keluar Selesai</h3>
                    <div class="card-tools ml-auto">
                        <span class="badge badge-info">{{ $suratKeluar->count() }} Surat</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="arsipSuratKeluarTable" class="table table-bordered table-striped table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th width="100">Tanggal</th>
                                    <th width="150">Nomor Surat</th>
                                    <th>Perihal</th>
                                    <th width="180">Tujuan</th>
                                    <th width="180">Penandatangan</th>
                                    <th width="95" class="text-center">Aksi</th>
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
                                        <td class="text-center text-nowrap">
                                            <a href="{{ route('kotakproses.suratkeluar.show', $surat->id_surat_keluar) }}"
                                               class="btn btn-sm btn-info" title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('kotakproses.suratkeluar.cetak', $surat->id_surat_keluar) }}"
                                               target="_blank" class="btn btn-sm btn-danger" title="Cetak PDF">
                                                <i class="fas fa-file-pdf"></i>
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
            const dt = $('#arsipSuratKeluarTable').DataTable({
                autoWidth: false,
                scrollX: true,
                scrollCollapse: true,
                order: [
                    [0, 'desc']
                ],
                columnDefs: [
                    { targets: [5], orderable: false, searchable: false }
                ],
                pageLength: 10,
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada arsip surat keluar",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ surat",
                },
                initComplete: function() {
                    const api = this.api();
                    setTimeout(function() { api.columns.adjust(); }, 100);
                }
            });
            $(window).on('resize', function() { dt.columns.adjust(); });
            dt.on('draw.dt', function() { dt.columns.adjust(); });
        });
    </script>
@endpush
