@extends('layouts.app')

@section('title', 'Dashboard Alerts')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Dashboard Alerts</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Dashboard Alerts</li>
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
                    <h3 class="card-title">Daftar Alert Dashboard</h3>
                    <div class="card-tools ml-auto">
                        <a href="{{ route('superadmin.dashboard-alerts.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Tambah Alert
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="dashboardAlertsTable" class="table table-bordered table-striped table-sm">
                            <thead>
                                <tr>
                                    <th style="width: 60px;">ID</th>
                                    <th>Judul</th>
                                    <th style="width: 120px;">Tipe</th>
                                    <th style="width: 120px;">Status</th>
                                    <th style="width: 220px;">Periode Tayang</th>
                                    <th style="width: 180px;">Dibuat Oleh</th>
                                    <th style="width: 140px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($alerts as $alert)
                                    <tr>
                                        <td>{{ $alert->id }}</td>
                                        <td>
                                            <div class="font-weight-bold">{{ $alert->judul }}</div>
                                            <div class="text-muted small">{{ \Illuminate\Support\Str::limit($alert->pesan, 110) }}</div>
                                        </td>
                                        <td>
                                            @php
                                                $badgeClass = match ($alert->tipe) {
                                                    'warning' => 'warning',
                                                    'maintenance' => 'dark',
                                                    default => 'info',
                                                };
                                            @endphp
                                            <span class="badge badge-{{ $badgeClass }}">{{ ucfirst($alert->tipe) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge badge-{{ $alert->display_status_badge_class }}">
                                                {{ $alert->display_status }}
                                            </span>
                                        </td>
                                        <td>
                                            <div>{{ optional($alert->start_at)->format('d-m-Y H:i') ?? '-' }}</div>
                                            <div class="text-muted small">s/d {{ optional($alert->end_at)->format('d-m-Y H:i') ?? '-' }}</div>
                                        </td>
                                        <td>{{ $alert->creator?->nama_karyawan ?? '-' }}</td>
                                        <td class="text-center">
                                            <a href="{{ route('superadmin.dashboard-alerts.edit', $alert) }}" class="btn btn-warning btn-sm mr-1" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('superadmin.dashboard-alerts.destroy', $alert) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus alert dashboard ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">Belum ada alert dashboard.</td>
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
        $(function() {
            $('#dashboardAlertsTable').DataTable({
                order: [
                    [0, 'desc']
                ],
                lengthMenu: [15, 25, 50, 100],
                paging: true,
                ordering: true,
                responsive: false,
                autoWidth: false,
                scrollX: true,
                info: true,
                pageLength: 15,
                searching: true,
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    emptyTable: 'Belum ada alert dashboard',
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
