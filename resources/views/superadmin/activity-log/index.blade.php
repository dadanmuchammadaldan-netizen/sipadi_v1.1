@extends('layouts.app')

@section('title', 'Log Aktivitas User')

@push('styles')
    <style>
        .activity-log-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #activityLogTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }

        #activityLogTable th,
        #activityLogTable td {
            vertical-align: middle;
        }
    </style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0">Log Aktivitas User</h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Dashboard
                        </a>
                        <ol class="breadcrumb mb-0 bg-transparent p-0">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('superadmin.dashboard') }}">Super Admin</a></li>
                            <li class="breadcrumb-item active">Log Aktivitas</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif
            @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
                    <i class="fas fa-info-circle mr-1"></i> {{ session('info') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                    <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 8px;">
                <div class="btn-group btn-group-sm" role="group">
                    <a href="{{ route('superadmin.activity-log.index') }}" class="btn {{ empty($filters['periode']) ? 'btn-primary font-weight-bold' : 'btn-outline-secondary' }}">
                        <i class="fas fa-clock mr-1"></i> 24 Jam Terakhir
                    </a>
                    <a href="{{ route('superadmin.activity-log.index', ['periode' => 'today']) }}" class="btn {{ ($filters['periode'] ?? '') === 'today' ? 'btn-primary font-weight-bold' : 'btn-outline-secondary' }}">
                        <i class="fas fa-calendar-day mr-1"></i> Hari Ini
                    </a>
                    <a href="{{ route('superadmin.activity-log.index', ['periode' => '7days']) }}" class="btn {{ ($filters['periode'] ?? '') === '7days' ? 'btn-primary font-weight-bold' : 'btn-outline-secondary' }}">
                        <i class="fas fa-calendar-week mr-1"></i> 7 Hari Terakhir
                    </a>
                </div>

                <div class="text-muted small">
                    <i class="fas fa-shield-alt text-success mr-1"></i> Database terlindungi: Auto-clean setiap malam (retensi 7 hari).
                </div>
            </div>

            {{-- Card Utama dengan Card Header BUMN Standar Master Data --}}
            <div class="card">
                <div class="card-header card-header-bumn d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                    <h3 class="card-title">Daftar Log Aktivitas User</h3>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap: 8px;">
                        <span class="badge badge-light border text-dark font-weight-bold px-2 py-1">
                            Total: {{ number_format(count($logs)) }} Log
                        </span>
                        <button type="button" class="btn btn-xs btn-outline-light text-white font-weight-bold ml-1" data-toggle="modal" data-target="#modalPruneLog" title="Pembersihan manual data log lama">
                            <i class="fas fa-broom mr-1"></i> Bersihkan Log Usang
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    {{-- Form Filter Pencarian Log --}}
                    <form method="GET" action="{{ route('superadmin.activity-log.index') }}" class="mb-3">
                        <div class="row align-items-end">
                            <div class="col-12 col-md-3 mb-2">
                                <label for="modul" class="small font-weight-bold text-muted mb-1">Modul Sistem</label>
                                <select name="modul" id="modul" class="form-control form-control-sm">
                                    <option value="">Semua Modul</option>
                                    @foreach ($modulOptions as $option)
                                        <option value="{{ $option }}" @selected($filters['modul'] === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-3 mb-2">
                                <label for="aksi" class="small font-weight-bold text-muted mb-1">Aksi / Operasi</label>
                                <select name="aksi" id="aksi" class="form-control form-control-sm">
                                    <option value="">Semua Aksi</option>
                                    @foreach ($aksiOptions as $option)
                                        <option value="{{ $option }}" @selected($filters['aksi'] === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4 mb-2">
                                <label for="search" class="small font-weight-bold text-muted mb-1">Pencarian Nama Pengguna</label>
                                <div class="input-group input-group-sm">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-search text-muted"></i></span>
                                    </div>
                                    <input type="text" name="search" id="search" class="form-control"
                                        value="{{ $filters['search'] }}" placeholder="Ketik nama user...">
                                </div>
                            </div>
                            <div class="col-12 col-md-2 mb-2">
                                <div class="d-flex" style="gap: 4px;">
                                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1 font-weight-bold">
                                        <i class="fas fa-filter mr-1"></i> Filter
                                    </button>
                                    <a href="{{ route('superadmin.activity-log.index') }}" class="btn btn-sm btn-outline-secondary font-weight-bold" title="Reset Filter">
                                        Reset
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>

                    {{-- Kontainer Tabel Scroll Standar DataTables --}}
                    <table id="activityLogTable" class="table table-bordered table-striped table-sm">
                        <thead>
                            <tr>
                                <th style="width: 140px;">WAKTU &amp; TANGGAL</th>
                                <th style="min-width: 200px;">PENGGUNA &amp; JABATAN</th>
                                <th style="width: 160px;">MODUL &amp; AKSI</th>
                                <th>DESKRIPSI AKTIVITAS</th>
                                <th style="width: 200px;">JARINGAN &amp; PERANGKAT</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($logs as $log)
                                <tr>
                                    {{-- 1. Waktu & Tanggal --}}
                                    <td data-order="{{ $log['waktu'] }}">
                                        <div class="font-weight-bold text-dark" style="font-size: 0.88rem;">
                                            {{ \Carbon\Carbon::parse($log['waktu'])->format('H:i:s') }}
                                        </div>
                                        <small class="text-muted">
                                            <i class="far fa-calendar-alt mr-1"></i>{{ \Carbon\Carbon::parse($log['waktu'])->translatedFormat('d M Y') }}
                                        </small>
                                    </td>

                                    {{-- 2. Pengguna & Jabatan --}}
                                    <td>
                                        <div class="font-weight-bold text-dark" style="font-size: 0.9rem;">
                                            {{ $log['nama_user'] }}
                                        </div>
                                        @if ($log['historical_assignment']['status'] === 'resolved')
                                            <small class="text-primary d-block mt-1 font-weight-bold" style="line-height: 1.3;">
                                                <i class="fas fa-user-tag mr-1 text-info"></i> {{ $log['historical_assignment']['label'] }}
                                                <span class="badge badge-light border text-muted ml-1" style="font-size: 0.68rem;">#{{ $log['historical_assignment']['assignment_id'] }}</span>
                                            </small>
                                        @else
                                            <small class="text-muted d-block mt-1">
                                                <i class="fas fa-minus-circle mr-1"></i> {{ $log['historical_assignment']['label'] }}
                                            </small>
                                        @endif
                                    </td>

                                    {{-- 3. Modul & Aksi --}}
                                    <td>
                                        @php
                                            $modulLower = strtolower($log['modul']);
                                            $badgeBg = match(true) {
                                                str_contains($modulLower, 'auth') => 'badge-success',
                                                str_contains($modulLower, 'monitor') => 'badge-info',
                                                str_contains($modulLower, 'arsip') => 'badge-warning text-dark',
                                                str_contains($modulLower, 'pengaturan') => 'badge-dark',
                                                str_contains($modulLower, 'batal') => 'badge-danger',
                                                str_contains($modulLower, 'disposisi') => 'badge-info',
                                                str_contains($modulLower, 'proses') => 'badge-primary',
                                                str_contains($modulLower, 'rekam') => 'badge-success',
                                                str_contains($modulLower, 'surat') || str_contains($modulLower, 'memo') => 'badge-primary',
                                                default => 'badge-secondary'
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeBg }} px-2 py-1 mb-1 font-weight-bold" style="font-size: 0.74rem;">
                                            {{ $log['modul'] }}
                                        </span>
                                        <div class="font-weight-bold text-dark small">
                                            {{ $log['aksi'] }}
                                        </div>
                                    </td>

                                    {{-- 4. Deskripsi Aktivitas --}}
                                    <td>
                                        <div class="text-dark small" style="line-height: 1.45; word-break: break-word;">
                                            {{ $log['deskripsi'] }}
                                        </div>
                                    </td>

                                    {{-- 5. Jaringan & Perangkat --}}
                                    <td>
                                        <div>
                                            <span class="badge badge-light border text-dark font-monospace" style="font-size: 0.8rem;">
                                                <i class="fas fa-network-wired text-primary mr-1"></i>{{ $log['ip_address'] }}
                                            </span>
                                        </div>
                                        <small class="text-muted d-block mt-1">
                                            <i class="fas fa-laptop text-secondary mr-1"></i>{{ $log['browser_device'] }}
                                        </small>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-5">
                                        <i class="fas fa-inbox fa-3x text-light mb-2 d-block"></i>
                                        <strong>Tidak ada log aktivitas ditemukan.</strong>
                                        <p class="small mb-0 text-muted">Coba ubah kriteria filter atau rentang pencarian.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Modal Pembersihan Manual Log Aktivitas --}}
        <div class="modal fade" id="modalPruneLog" tabindex="-1" role="dialog" aria-labelledby="modalPruneLogLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <form action="{{ route('superadmin.activity-log.prune') }}" method="POST">
                        @csrf
                        <div class="modal-header bg-danger text-white py-2">
                            <h6 class="modal-title font-weight-bold" id="modalPruneLogLabel">
                                <i class="fas fa-trash-alt mr-1"></i> Pembersihan Log Aktivitas Usang
                            </h6>
                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted mb-3">
                                Pembersihan berkala menjaga ukuran database tetap efisien dan pencarian tetap responsif. Pilih rentang usia log yang ingin dihapus:
                            </p>
                            <div class="form-group mb-0">
                                <label for="prune_days" class="small font-weight-bold text-dark">Hapus log yang berusia lebih lama dari:</label>
                                <select name="days" id="prune_days" class="form-control form-control-sm">
                                    <option value="7" selected>Lebih lama dari 7 hari (Rekomendasi Standar)</option>
                                    <option value="14">Lebih lama dari 14 hari (2 Minggu)</option>
                                    <option value="30">Lebih lama dari 30 hari (1 Bulan)</option>
                                    <option value="1">Lebih lama dari 24 jam</option>
                                    <option value="all">Semua Riwayat Log (Kosongkan / Reset Total)</option>
                                </select>
                            </div>
                            <div class="alert alert-light border small text-muted p-2 mt-2 mb-0">
                                <i class="fas fa-info-circle text-info mr-1"></i>
                                <strong>Catatan:</strong> Saat ini seluruh data log di sistem masih baru (tercatat kurang dari 24 jam). Jika memilih opsi <em>Lebih lama dari 7 hari</em>, sistem tidak menghapus data karena belum ada data yang melebihi batas 7 hari.
                            </div>
                        </div>
                        <div class="modal-footer py-2">
                            <button type="button" class="btn btn-sm btn-secondary font-weight-bold" data-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-sm btn-danger font-weight-bold">
                                <i class="fas fa-broom mr-1"></i> Bersihkan Sekarang
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('#activityLogTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'activity-log-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                order: [[0, 'desc']],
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
                    emptyTable: 'Belum ada log aktivitas',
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
