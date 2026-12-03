@extends('layouts.app')

@section('title', 'Atur Hak Akses Karyawan')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Hak Akses Karyawan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Hak Akses</li>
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
                    <h3 class="card-title">Daftar Hak Akses</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="hakAksesTable" class="table table-bordered table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Karyawan</th>
                                    <th>NIK</th>
                                    <th>Level</th>
                                    <th>Level Jabatan</th>
                                    <th style="width: 100px;" class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($karyawans as $row)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $row->nama_karyawan }}</td>
                                        <td><code>{{ $row->nik }}</code></td>
                                        <td>
                                            @if ($row->level)
                                                <span class="badge badge-info">{{ $row->level->nama }}</span>
                                            @else
                                                <span class="badge badge-secondary">Belum Ditentukan</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($row->lvjabatan)
                                                <span class="badge badge-primary">{{ $row->lvjabatan->nama_lvjabatan }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('superadmin.hak-akses.edit', $row->id_karyawan) }}" class="btn btn-warning btn-sm" title="Ubah Hak Akses">
                                                <i class="fas fa-user-shield"></i> Atur
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">Belum ada data karyawan.</td>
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
        $('#hakAksesTable').DataTable({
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
