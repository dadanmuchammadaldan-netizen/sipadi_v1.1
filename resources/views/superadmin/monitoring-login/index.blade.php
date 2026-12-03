@extends('layouts.app')

@section('title', 'Monitoring Login')

@push('styles')
    <style>
        .monitoring-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }

        #monitoringLoginTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }

        #monitoringLoginTable th,
        #monitoringLoginTable td {
            vertical-align: middle;
        }
    </style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0">Monitoring User Online</h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Dashboard
                        </a>
                        <ol class="breadcrumb mb-0 bg-transparent p-0">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('superadmin.dashboard') }}">Super Admin</a></li>
                            <li class="breadcrumb-item active">Monitoring Login</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                    <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            {{-- Peringatan Akun Terkunci (Jika Ada) --}}
            @if (!empty($activeLockouts) && count($activeLockouts) > 0)
                <div class="card card-danger card-outline mb-3 shadow-sm border-danger">
                    <div class="card-header bg-danger text-white py-2 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                        <h6 class="card-title font-weight-bold mb-0">
                            <i class="fas fa-user-lock mr-2"></i> Akun Terkunci Sementara (Proteksi Brute-Force Rate Limiter)
                        </h6>
                        <span class="badge badge-light text-danger font-weight-bold px-2 py-1">
                            {{ count($activeLockouts) }} Akun Terkunci
                        </span>
                    </div>
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="bg-light text-dark">
                                <tr>
                                    <th class="px-3 py-2">NIK</th>
                                    <th class="py-2">Nama Pegawai</th>
                                    <th class="py-2">Alamat IP</th>
                                    <th class="py-2">Waktu Terkunci</th>
                                    <th class="py-2 text-center" style="width: 160px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($activeLockouts as $locked)
                                    <tr>
                                        <td class="px-3 py-2 font-weight-bold"><code>{{ $locked['nik'] }}</code></td>
                                        <td class="py-2 font-weight-bold text-dark">{{ $locked['nama'] }}</td>
                                        <td class="py-2"><code>{{ $locked['ip'] }}</code></td>
                                        <td class="py-2 text-muted small">
                                            <i class="far fa-clock mr-1"></i>
                                            {{ \Carbon\Carbon::parse($locked['locked_at'])->format('H:i:s d/m/Y') }}
                                        </td>
                                        <td class="py-2 text-center">
                                            <form action="{{ route('superadmin.monitoring-login.unlock') }}" method="POST" class="d-inline" onsubmit="return confirm('Buka kunci akun untuk NIK {{ $locked['nik'] }} sekarang?');">
                                                @csrf
                                                <input type="hidden" name="nik" value="{{ $locked['nik'] }}">
                                                <button type="submit" class="btn btn-sm btn-success font-weight-bold px-2 py-1">
                                                    <i class="fas fa-unlock-alt mr-1"></i> Buka Kunci
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- Metrik Atas --}}
            <div class="row mb-3">
                <div class="col-12 col-md-6 mb-2 mb-md-0">
                    <div class="card mb-0 shadow-sm border" style="border-left: 4px solid #0067AC !important;">
                        <div class="card-body py-3 px-3 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-muted small font-weight-bold text-uppercase">
                                    <span class="badge badge-success mr-1" style="width: 8px; height: 8px; padding: 0; border-radius: 50%; display: inline-block;"></span>
                                    Total User Online
                                </div>
                                <h3 class="font-weight-bold text-dark mb-0 mt-1">{{ number_format($totalOnline) }} <span class="small font-weight-normal text-muted">Pegawai</span></h3>
                                <small class="text-muted">Sesi terdeteksi aktif pada sistem saat ini</small>
                            </div>
                            <div class="text-primary" style="font-size: 2.2rem; opacity: 0.85;">
                                <i class="fas fa-user-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="card mb-0 shadow-sm border" style="border-left: 4px solid #84C725 !important;">
                        <div class="card-body py-3 px-3 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-muted small font-weight-bold text-uppercase">Batas Toleransi Sesi</div>
                                <h3 class="font-weight-bold text-dark mb-0 mt-1">1 Jam <span class="small font-weight-normal text-muted">(60 Menit Terakhir)</span></h3>
                                <small class="text-muted">Aktivitas dalam 1 jam terakhir dikategorikan online</small>
                            </div>
                            <div style="color: #84C725; font-size: 2.2rem; opacity: 0.85;">
                                <i class="fas fa-hourglass-half"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card Utama Standar Master Data --}}
            <div class="card">
                <div class="card-header card-header-bumn d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                    <h3 class="card-title">Daftar User Online</h3>
                    <div class="card-tools ml-auto d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <button type="button" class="btn btn-warning btn-sm font-weight-bold text-dark" data-toggle="modal" data-target="#modalBukaKunciAkun" title="Buka kunci akun karyawan yang terblokir Rate Limiter">
                            <i class="fas fa-unlock-alt mr-1"></i> Buka Kunci Akun
                        </button>
                        <span class="badge badge-light border text-dark font-weight-bold px-2 py-1" id="autoRefreshCountdown">
                            <i class="fas fa-clock mr-1 text-primary"></i> Auto-refresh: 35 mnt
                        </span>
                        <a href="{{ route('superadmin.monitoring-login.index') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="monitoringLoginTable" class="table table-bordered table-striped table-sm">
                        <thead>
                            <tr>
                                <th style="width: 50px;" class="text-center">No</th>
                                <th>Nama Karyawan</th>
                                <th>Jabatan &amp; Unit Kerja</th>
                                <th>IP &amp; Perangkat</th>
                                <th style="width: 150px;">Aktivitas Terakhir</th>
                                <th style="width: 130px;" class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sessions as $session)
                                <tr>
                                    {{-- 1. No --}}
                                    <td class="text-center font-weight-bold text-secondary" data-order="{{ $loop->iteration }}">
                                        {{ $loop->iteration }}
                                    </td>

                                    {{-- 2. Nama Karyawan & NIK --}}
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $session['nama_karyawan'] }}</div>
                                        <small class="text-muted"><i class="fas fa-id-card mr-1"></i>NIK: {{ $session['nik'] }}</small>
                                    </td>

                                    {{-- 3. Jabatan & Unit Kerja / Direktorat --}}
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $session['jabatan'] }}</div>
                                        <small class="text-muted"><i class="fas fa-sitemap mr-1"></i>Direktorat: {{ $session['direktorat'] }}</small>
                                    </td>

                                    {{-- 4. IP Address & Device --}}
                                    <td>
                                        <div>
                                            <span class="font-monospace font-weight-bold text-dark">
                                                <i class="fas fa-network-wired text-primary mr-1"></i>{{ $session['ip_address'] }}
                                            </span>
                                        </div>
                                        <small class="text-muted d-block mt-1">
                                            <i class="fas fa-laptop text-secondary mr-1"></i>{{ $session['user_agent'] }}
                                        </small>
                                    </td>

                                    {{-- 5. Aktivitas Terakhir --}}
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ \Carbon\Carbon::parse($session['last_activity_at'])->format('H:i:s') }}</div>
                                        <small class="text-muted"><i class="far fa-calendar-alt mr-1"></i>{{ \Carbon\Carbon::parse($session['last_activity_at'])->translatedFormat('d M Y') }}</small>
                                    </td>

                                    {{-- 6. Status --}}
                                    <td class="text-center">
                                        <span class="badge badge-success px-2 py-1 font-weight-bold">
                                            Aktif ({{ $session['idle_duration'] }})
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Belum ada user online saat ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Modal Manual Buka Kunci Akun --}}
            <div class="modal fade" id="modalBukaKunciAkun" tabindex="-1" role="dialog" aria-labelledby="modalBukaKunciAkunLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <form action="{{ route('superadmin.monitoring-login.unlock') }}" method="POST">
                            @csrf
                            <div class="modal-header bg-warning text-dark py-2">
                                <h6 class="modal-title font-weight-bold" id="modalBukaKunciAkunLabel">
                                    <i class="fas fa-unlock-alt mr-1"></i> Buka Kunci Akun Karyawan
                                </h6>
                                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <p class="small text-muted mb-3">
                                    Jika akun karyawan terblokir karena salah memasukkan password sebanyak 5 kali berturut-turut, Super Admin dapat langsung mereset kunci tanpa perlu menunggu waktu jeda 60 detik.
                                </p>
                                <div class="form-group mb-0">
                                    <label for="unlock_nik" class="small font-weight-bold text-dark">Nomor Induk Karyawan (NIK):</label>
                                    <input type="text" name="nik" id="unlock_nik" class="form-control form-control-sm" placeholder="Masukkan NIK yang ingin dibuka..." required autocomplete="off">
                                    <small class="form-text text-muted">Contoh: NIK karyawan yang menghubungi admin untuk reset kunci.</small>
                                </div>
                            </div>
                            <div class="modal-footer py-2">
                                <button type="button" class="btn btn-sm btn-secondary font-weight-bold" data-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-sm btn-primary font-weight-bold">
                                    <i class="fas fa-key mr-1"></i> Buka Kunci Sekarang
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('#monitoringLoginTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'monitoring-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                order: [[0, 'asc']],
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
                    emptyTable: 'Belum ada user online saat ini',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });

            // Hitung mundur auto refresh per 35 menit (35 * 60 = 2100 detik)
            let countdown = 35 * 60;
            const countdownElem = document.getElementById('autoRefreshCountdown');

            function updateCountdownText(sec) {
                if (!countdownElem) return;
                const m = Math.floor(sec / 60);
                const s = sec % 60;
                const text = m + ' mnt ' + (s < 10 ? '0' : '') + s + ' dtk';
                countdownElem.innerHTML = '<i class="fas fa-clock mr-1 text-primary"></i> Auto-refresh: ' + text;
            }

            updateCountdownText(countdown);

            setInterval(function() {
                countdown--;
                updateCountdownText(countdown);
                if (countdown <= 0) {
                    window.location.reload();
                }
            }, 1000);
        });
    </script>
@endpush
