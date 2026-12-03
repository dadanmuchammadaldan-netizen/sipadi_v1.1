@extends('layouts.app')

@section('title', 'Master Hirarki')

@push('styles')
    <style>
        .hirarki-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #hirarkiTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }
    </style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Master Hirarki</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Hirarki</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <h5><i class="icon fas fa-check"></i> Berhasil!</h5>
                    {{ session('success') }}
                </div>
            @endif

            <div class="card">
                <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Daftar Hirarki Jabatan</h3>
                    <div class="card-tools ml-auto d-flex align-items-center">
                        <div class="dropdown mr-2">
                            <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold" type="button" id="dropdownExportHirarki" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-file-export mr-1"></i> Export Data
                            </button>
                            <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportHirarki" style="min-width: 200px;">
                                <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('superadmin.hirarki.export', ['format' => 'xlsx']) }}">
                                    <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                    <div>
                                        <div class="font-weight-bold text-dark">Excel (.xlsx)</div>
                                        <small class="text-muted">Rapi & berkolom</small>
                                    </div>
                                </a>
                                <div class="dropdown-divider my-1"></div>
                                <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('superadmin.hirarki.export', ['format' => 'csv']) }}">
                                    <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                    <div>
                                        <div class="font-weight-bold text-dark">CSV (.csv)</div>
                                        <small class="text-muted">Format teks universal</small>
                                    </div>
                                </a>
                            </div>
                        </div>
                        <a href="{{ route('superadmin.hirarki.create') }}" class="btn btn-primary btn-sm font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Tambah Hirarki
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="hirarkiTable" class="table table-bordered table-striped table-sm">
                        <thead>
                            <tr>
                                <th style="width: 70px;">ID</th>
                                <th>Jabatan Atasan</th>
                                <th>Jabatan Bawahan</th>
                                <th>Direktorat</th>
                                <th style="width: 150px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($hirarkis as $hirarki)
                                @php
                                    $namaDirektorat = $hirarki->jabatanBawah?->direktorat?->nama_direktorat
                                        ?? $hirarki->jabatanAtas?->direktorat?->nama_direktorat
                                        ?? 'N/A';
                                @endphp
                                <tr>
                                    <td data-order="{{ $hirarki->id_hirarki }}">{{ $hirarki->id_hirarki }}</td>
                                    <td>{{ $hirarki->jabatanAtas?->nama_jabatan ?? 'N/A' }}</td>
                                    <td>{{ $hirarki->jabatanBawah?->nama_jabatan ?? 'N/A' }}</td>
                                    <td>{{ $namaDirektorat }}</td>
                                    <td class="text-center">
                                        @if ($hirarki->id_hirarki)
                                            <a href="{{ route('superadmin.hirarki.edit', $hirarki->id_hirarki) }}" class="btn btn-warning btn-sm mr-3" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('superadmin.hirarki.destroy', $hirarki->id_hirarki) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus hirarki ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted font-italic">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Belum ada data hirarki.</td>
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
            $('#hirarkiTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'hirarki-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                order: [[0, 'asc']],
                columnDefs: [
                    { orderable: false, targets: 4 }
                ],
                lengthMenu: [10, 25, 50, 100],
                paging: true,
                ordering: true,
                responsive: false,
                autoWidth: false,
                scrollX: false,
                info: true,
                pageLength: 10,
                searching: true,
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    emptyTable: 'Belum ada data hirarki',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });
        });
    </script>
@endpush
