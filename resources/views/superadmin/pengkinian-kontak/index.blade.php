@extends('layouts.app')

@section('title', 'Kelola Pengkinian Kontak')

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0 font-weight-bold" style="font-size: 1.5rem; color: #0f172a;">
                    <i class="bi bi-whatsapp text-success mr-2"></i> Pengkinian Kontak Pegawai
                </h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('superadmin.manage') }}">Kelola Master Data</a></li>
                    <li class="breadcrumb-item active">Pengkinian Kontak</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle mr-1"></i>
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        {{-- Top Navigation: Tombol Kembali --}}
        <div class="mb-3">
            <a href="{{ route('superadmin.manage') }}" class="btn btn-outline-secondary btn-sm font-weight-bold shadow-sm">
                <i class="fas fa-arrow-left mr-1"></i> Kembali ke Kelola Master Data
            </a>
        </div>

        <div class="row">
            {{-- Card 1: Saklar Kontrol Fitur --}}
            <div class="col-lg-5 col-md-6 mb-4">
                <div class="card h-100 shadow-sm border" style="border-radius: 12px; border-color: {{ $isActive ? '#bbf7d0' : '#e2e8f0' }} !important;">
                    <div class="card-header py-3 px-4" style="background-color: {{ $isActive ? '#f0fdf4' : '#f8fafc' }}; border-bottom: 1px solid {{ $isActive ? '#bbf7d0' : '#e2e8f0' }};">
                        <span class="font-weight-bold text-uppercase" style="font-size: 0.82rem; letter-spacing: 0.05em; color: {{ $isActive ? '#166534' : '#475569' }};">
                            <i class="fas fa-power-off mr-1"></i> Saklar Aktivasi Kampanye
                        </span>
                    </div>
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center mb-3">
                                <div style="width: 52px; height: 52px; border-radius: 14px; background: {{ $isActive ? '#22c55e' : '#94a3b8' }}; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; box-shadow: 0 4px 10px {{ $isActive ? 'rgba(34, 197, 94, 0.3)' : 'rgba(148, 163, 184, 0.2)' }}; flex-shrink: 0;" class="mr-3">
                                    <i class="fas {{ $isActive ? 'fa-bell' : 'fa-bell-slash' }}"></i>
                                </div>
                                <div>
                                    <h4 class="mb-1 font-weight-bold" style="font-size: 1.1rem; color: #0f172a;">
                                        Auto Pop-up Dashboard
                                    </h4>
                                    @if ($isActive)
                                        <span class="badge badge-success px-2 py-1 font-weight-bold">
                                            <i class="fas fa-check-circle mr-1"></i> FITUR AKTIF (ON)
                                        </span>
                                    @else
                                        <span class="badge badge-secondary px-2 py-1 font-weight-bold">
                                            <i class="fas fa-times-circle mr-1"></i> FITUR NONAKTIF (OFF)
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <p class="text-muted" style="font-size: 0.88rem; line-height: 1.55;">
                                @if ($isActive)
                                    Saat fitur ini <strong>AKTIF</strong>, setiap pegawai yang membuka Dashboard dan belum memvalidasi nomor kontak WhatsApp akan otomatis ditampilkan pop-up pengkinian data.
                                @else
                                    Saat fitur ini <strong>NONAKTIF</strong>, pop-up tidak akan mengganggu pegawai saat membuka Dashboard. Pegawai tetap dapat memperbarui nomor WhatsApp secara mandiri melalui menu profil di navbar kanan atas.
                                @endif
                            </p>

                            @if (!empty($settingData['updated_at']))
                                <small class="text-muted d-block mt-2" style="font-size: 0.78rem;">
                                    <i class="fas fa-info-circle mr-1"></i> Terakhir diubah: {{ \Carbon\Carbon::parse($settingData['updated_at'])->translatedFormat('d M Y, H:i') }}
                                    @if (!empty($settingData['updated_by']))
                                        oleh <strong>{{ $settingData['updated_by'] }}</strong>
                                    @endif
                                </small>
                            @endif
                        </div>

                        <div class="mt-4 pt-3 border-top">
                            <form id="formTogglePengkinian" action="{{ route('superadmin.pengkinian-kontak.toggle') }}" method="POST">
                                @csrf
                                @if ($isActive)
                                    <button type="button" id="btnMatikanPopUp" class="btn btn-block btn-outline-danger font-weight-bold py-2 shadow-sm">
                                        <i class="fas fa-toggle-on mr-2 fa-lg text-success"></i> Matikan Fitur Pop-up
                                    </button>
                                @else
                                    <button type="button" id="btnAktifkanPopUp" class="btn btn-block btn-success font-weight-bold py-2 shadow-sm">
                                        <i class="fas fa-toggle-off mr-2 fa-lg"></i> Aktifkan Fitur Pop-up
                                    </button>
                                @endif
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 2: Ringkasan Statistik Pegawai --}}
            <div class="col-lg-7 col-md-6 mb-4">
                <div class="card h-100 shadow-sm border" style="border-radius: 12px; border-color: #e2e8f0 !important;">
                    <div class="card-header py-3 px-4 bg-light border-bottom">
                        <span class="font-weight-bold text-uppercase text-secondary" style="font-size: 0.82rem; letter-spacing: 0.05em;">
                            <i class="fas fa-chart-pie mr-1"></i> Ringkasan Status Kontak Pegawai
                        </span>
                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            {{-- Metrik 1: Total Karyawan Aktif --}}
                            <div class="col-12 col-sm-4 mb-3">
                                <div class="p-3 border rounded text-center" style="background-color: #f8fafc;">
                                    <div class="text-primary mb-1" style="font-size: 1.5rem;">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <h3 class="font-weight-bold text-dark mb-0" style="font-size: 1.6rem;">
                                        {{ number_format($totalKaryawanAktif, 0, ',', '.') }}
                                    </h3>
                                    <span class="small text-muted font-weight-bold">Total Pegawai Aktif</span>
                                </div>
                            </div>

                            {{-- Metrik 2: Kontak Terisi / Terverifikasi --}}
                            <div class="col-12 col-sm-4 mb-3">
                                <div class="p-3 border rounded text-center" style="background-color: #f0fdf4; border-color: #bbf7d0 !important;">
                                    <div class="text-success mb-1" style="font-size: 1.5rem;">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <h3 class="font-weight-bold text-success mb-0" style="font-size: 1.6rem;">
                                        {{ number_format($verifiedCount, 0, ',', '.') }}
                                    </h3>
                                    <span class="small text-muted font-weight-bold">Kontak Terisi</span>
                                </div>
                            </div>

                            {{-- Metrik 3: Belum Terisi / Dummy --}}
                            <div class="col-12 col-sm-4 mb-3">
                                <div class="p-3 border rounded text-center" style="background-color: #fffbeb; border-color: #fde68a !important;">
                                    <div class="text-warning mb-1" style="font-size: 1.5rem;">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                    <h3 class="font-weight-bold text-warning mb-0" style="font-size: 1.6rem;">
                                        {{ number_format($dummyHpCount, 0, ',', '.') }}
                                    </h3>
                                    <span class="small text-muted font-weight-bold">Belum Diisi / Dummy</span>
                                </div>
                            </div>
                        </div>

                        {{-- Progress Bar --}}
                        @php
                            $percentage = $totalKaryawanAktif > 0 ? round(($verifiedCount / $totalKaryawanAktif) * 100, 1) : 0;
                        @endphp
                        <div class="mt-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small font-weight-bold text-muted">Tingkat Kelengkapan Kontak:</span>
                                <span class="small font-weight-bold text-dark">{{ $percentage }}%</span>
                            </div>
                            <div class="progress" style="height: 10px; border-radius: 5px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $percentage }}%;" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>

                        <div class="alert alert-light border mt-4 mb-0" style="background-color: #f8fafc; font-size: 0.85rem; line-height: 1.5;">
                            <i class="fas fa-lightbulb text-warning mr-1"></i>
                            <strong>Petunjuk:</strong> Jika masih terdapat pegawai dengan kontak belum terisi, Anda dapat mengaktifkan Saklar Auto Pop-up selama 3–7 hari agar setiap pegawai melengkapi kontak saat login ke SIPADI.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function() {
    function submitToggle(isAktifkan) {
        var title = isAktifkan ? 'Aktifkan Auto Pop-up?' : 'Nonaktifkan Auto Pop-up?';
        var text = isAktifkan 
            ? 'Pop-up verifikasi nomor WhatsApp akan otomatis muncul saat pegawai membuka Dashboard.' 
            : 'Pop-up otomatis di Dashboard akan dimatikan. Pegawai tetap bisa memperbarui kontak via menu profil.';
        var confirmBtnText = isAktifkan ? '<i class="fas fa-check mr-1"></i> Ya, Aktifkan' : '<i class="fas fa-power-off mr-1"></i> Ya, Matikan';
        var confirmBtnColor = isAktifkan ? '#16a34a' : '#dc2626';

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                text: text,
                icon: isAktifkan ? 'question' : 'warning',
                showCancelButton: true,
                confirmButtonColor: confirmBtnColor,
                cancelButtonColor: '#64748b',
                confirmButtonText: confirmBtnText,
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { popup: 'rounded-lg' }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('formTogglePengkinian').submit();
                }
            });
        } else {
            if (confirm(title + '\n\n' + text)) {
                document.getElementById('formTogglePengkinian').submit();
            }
        }
    }

    $('#btnAktifkanPopUp').on('click', function(e) {
        e.preventDefault();
        submitToggle(true);
    });

    $('#btnMatikanPopUp').on('click', function(e) {
        e.preventDefault();
        submitToggle(false);
    });
});
</script>
@endpush

