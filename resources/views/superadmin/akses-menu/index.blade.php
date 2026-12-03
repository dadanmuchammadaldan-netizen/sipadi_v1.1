@extends('layouts.app')

@section('title', 'Akses Menu User')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Akses Menu User</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Akses Menu</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Daftar Karyawan</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="aksesMenuTable" class="table table-bordered table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Karyawan</th>
                                    <th>Status</th>
                                    <th style="width: 150px;" class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($karyawans as $row)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $row->nama_karyawan }}</td>
                                        <td>
                                            @if (($row->status->nama_status ?? '') == 'Aktif')
                                                <span class="badge badge-success">Aktif</span>
                                            @else
                                                <span class="badge badge-secondary">{{ $row->status->nama_status ?? 'Tidak Aktif' }}</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('superadmin.akses-menu.show', $row->id_karyawan) }}" class="btn btn-primary btn-sm" title="Atur Menu">
                                                <i class="fas fa-eye"></i> Lihat / Atur Menu
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">Belum ada data karyawan.</td>
                                    </tr>
                                @endforelse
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
    $(document).ready(function() {
        $('#aksesMenuTable').DataTable({
            "paging": true,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": true,
            "lengthMenu": [15, 25, 50, 100],
            "pageLength": 15
        });
    });
</script>
@endpush
