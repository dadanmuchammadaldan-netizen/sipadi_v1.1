@extends('layouts.app')

@section('title', 'Arsip Memorandum')

@section('content')

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Arsip Memorandum</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Arsip</li>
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
                    <h3 class="card-title">Arsip Memorandum Selesai</h3>
                    <div class="card-tools ml-auto">
                        <span class="badge badge-info">{{ $memos->count() }} Memo</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="arsipMemoTable" class="table table-bordered table-striped table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th width="100">Tanggal</th>
                                    <th width="150">Nomor Memo</th>
                                    <th>Perihal</th>
                                    <th width="180">Pembuat</th>
                                    <th width="180">Penandatangan</th>
                                    <th width="100">Aksi</th>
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
                                            <small>{{ $memo->penandatanganKaryawan->nama_karyawan ?? '-' }}</small><br>
                                            <small
                                                class="text-muted">{{ $memo->penandatanganKaryawan->jabatan->nama_jabatan ?? '' }}</small>
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('kotakproses.memorandum.show', $memo->id_memo) }}"
                                                class="btn btn-sm btn-outline-primary" title="Detail Dokumen">
                                                <i class="fas fa-file-alt"></i>
                                            </a>
                                            <a href="{{ route('kotakproses.memorandum.cetak', $memo->id_memo) }}"
                                                class="btn btn-sm btn-outline-danger" target="_blank">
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
            $('#arsipMemoTable').DataTable({
                order: [
                    [0, 'desc']
                ],
                pageLength: 10,
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    emptyTable: "Belum ada arsip memorandum",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ memo",
                }
            });
        });
    </script>
@endpush
