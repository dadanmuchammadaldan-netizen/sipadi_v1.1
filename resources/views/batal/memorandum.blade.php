@extends('layouts.app')

@section('title', 'Batal Memorandum')

@push('styles')
<style>
    .batal-table-container {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    #batalMemoTable {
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
                    <h1>Batal Memorandum</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Batal</li>
                        <li class="breadcrumb-item active">Memorandum</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Memorandum yang Dibatalkan</h3>
                    <div class="card-tools ml-auto">
                        <span class="badge badge-danger">{{ $memos->count() }} Memo</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive batal-table-container">
                        <table id="batalMemoTable" class="table table-bordered table-striped table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th width="100">Tanggal</th>
                                    <th width="180">Nomor Memo</th>
                                    <th>Perihal</th>
                                    <th width="180">Pembuat</th>
                                    <th width="180">Penandatangan</th>
                                    <th width="80" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($memos as $memo)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($memo->tanggal_memo)->format('d-m-Y') }}</td>
                                        <td><small class="font-weight-bold">{{ $memo->nomor_memo ?? '-' }}</small></td>
                                        <td>{{ $memo->perihal }}</td>
                                        <td>
                                            <small>{{ $memo->pembuat->nama_karyawan ?? '-' }}</small><br>
                                            <small
                                                class="text-muted">{{ $memo->pembuat->jabatan->nama_jabatan ?? '' }}</small>
                                        </td>
                                        <td>
                                            <small>{{ $memo->penandatanganKaryawan->nama_karyawan ?? '-' }}</small>
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('kotakproses.memorandum.show', $memo->id_memo) }}"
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
            $('#batalMemoTable').DataTable({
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
                    emptyTable: "Tidak ada memorandum yang dibatalkan",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ memo",
                }
            });
        });
    </script>
@endpush
