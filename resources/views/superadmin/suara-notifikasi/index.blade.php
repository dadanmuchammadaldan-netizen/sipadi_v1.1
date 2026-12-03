@extends('layouts.app')

@section('title', 'Kelola Suara Notifikasi Global')

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0 font-weight-bold" style="font-size: 1.5rem; color: #0f172a;">
                    <i class="fas fa-volume-up text-primary mr-2"></i> Pengaturan Suara Notifikasi Global
                </h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('superadmin.manage') }}">Kelola Master Data</a></li>
                    <li class="breadcrumb-item active">Suara Notifikasi</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="fas fa-check-circle mr-1"></i>
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                {{ session('error') }}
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

        {{-- Row Ringkasan --}}
        <div class="row mb-4">
            {{-- Card 1: Status Suara Global --}}
            <div class="col-lg-6 col-md-6 mb-3 mb-md-0">
                <div class="card h-100 shadow-sm border" style="border-radius: 12px; border-color: #bfdbfe !important;">
                    <div class="card-header py-3 px-4" style="background-color: #eff6ff; border-bottom: 1px solid #bfdbfe;">
                        <span class="font-weight-bold text-uppercase" style="font-size: 0.82rem; letter-spacing: 0.05em; color: #1e40af;">
                            <i class="fas fa-broadcast-tower mr-1"></i> Karakter Suara Bawaan Sistem (Default Global)
                        </span>
                    </div>
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center mb-3">
                                <div style="width: 52px; height: 52px; border-radius: 14px; background: #0284c7; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; box-shadow: 0 4px 10px rgba(2, 132, 199, 0.3); flex-shrink: 0;" class="mr-3">
                                    <i class="fas fa-music"></i>
                                </div>
                                <div>
                                    <h4 class="mb-1 font-weight-bold" style="font-size: 1.15rem; color: #0f172a;">
                                        {{ $daftarPilihanSuara[$currentDefault]['label'] ?? $currentDefault }}
                                    </h4>
                                    <span class="badge badge-primary px-2 py-1 font-weight-bold">
                                        <i class="fas fa-check-circle mr-1"></i> AKTIF SEBAGAI DEFAULT
                                    </span>
                                </div>
                            </div>
                            <p class="text-muted" style="font-size: 0.88rem; line-height: 1.55;">
                                Nada ini menjadi suara notifikasi resmi bagi seluruh pengguna baru atau pengguna yang belum mengatur preferensi nada suara pribadi di menu profil mereka.
                            </p>

                            @if (!empty($settingData['updated_at']))
                                <small class="text-muted d-block mt-2" style="font-size: 0.78rem;">
                                    <i class="fas fa-info-circle mr-1"></i> Terakhir diperbarui: {{ \Carbon\Carbon::parse($settingData['updated_at'])->translatedFormat('d M Y, H:i') }}
                                    @if (!empty($settingData['updated_by']))
                                        oleh <strong>{{ $settingData['updated_by'] }}</strong>
                                    @endif
                                </small>
                            @endif
                        </div>

                        <div class="mt-3 pt-3 border-top">
                            <button type="button" class="btn btn-outline-primary font-weight-bold btn-sm shadow-sm" onclick="playSipadiSound('{{ $currentDefault }}')">
                                <i class="fas fa-volume-up mr-1"></i> Tes Suara Default Saat Ini
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 2: Statistik Distribusi Pengguna --}}
            <div class="col-lg-6 col-md-6">
                <div class="card h-100 shadow-sm border" style="border-radius: 12px; border-color: #e2e8f0 !important;">
                    <div class="card-header py-3 px-4 bg-light border-bottom">
                        <span class="font-weight-bold text-uppercase text-secondary" style="font-size: 0.82rem; letter-spacing: 0.05em;">
                            <i class="fas fa-chart-pie mr-1"></i> Distribusi Preferensi Pengguna
                        </span>
                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-6 text-center border-right">
                                <div class="text-muted font-weight-bold text-uppercase mb-1" style="font-size: 0.76rem;">Menggunakan Default</div>
                                <h3 class="font-weight-bold text-primary mb-0">{{ number_format($totalUserDefault) }}</h3>
                                <small class="text-muted">Akun Pegawai</small>
                            </div>
                            <div class="col-6 text-center">
                                <div class="text-muted font-weight-bold text-uppercase mb-1" style="font-size: 0.76rem;">Kustom Pribadi</div>
                                <h3 class="font-weight-bold text-success mb-0">{{ number_format($totalUserCustom) }}</h3>
                                <small class="text-muted">Akun Pegawai</small>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top">
                            <div class="p-2 px-3 rounded border text-muted" style="background-color: #f8fafc; font-size: 0.82rem; line-height: 1.45;">
                                <i class="fas fa-shield-alt text-info mr-1"></i>
                                Pengaturan tersimpan secara aman di server pada berkas <code>public/notifikasi/suara_setting.json</code> tanpa memodifikasi skema basis data (*Strict Zero-Write DB*).
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Form Pemilihan Suara Default Global --}}
        <div class="card shadow-sm border mb-4" style="border-radius: 12px; border-color: #e2e8f0 !important;">
            <div class="card-header py-3 px-4 bg-white border-bottom d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="mb-0 font-weight-bold text-dark" style="font-size: 1.1rem;">
                        <i class="fas fa-sliders-h text-primary mr-2"></i> Pilih Karakter Suara Default Global
                    </h5>
                    <small class="text-muted">Pilih satu nada di bawah ini, lalu klik Simpan Sebagai Default Global Sistem.</small>
                </div>
            </div>

            <form action="{{ route('superadmin.suara-notifikasi.update') }}" method="POST" id="formSuaraGlobal">
                @csrf
                <div class="card-body p-4">
                    <div class="row">
                        @foreach ($daftarPilihanSuara as $sKey => $sItem)
                        <div class="col-lg-6 col-md-12 mb-3">
                            <div class="p-3 border rounded d-flex align-items-center justify-content-between suara-global-card {{ $currentDefault === $sKey ? 'border-primary bg-light shadow-sm' : '' }}" style="transition: all 0.15s ease-in-out; cursor: pointer;" onclick="document.getElementById('radio_global_{{ $sKey }}').checked = true; highlightGlobalCard(this);">
                                <div class="custom-control custom-radio flex-grow-1 mr-2">
                                    <input type="radio" id="radio_global_{{ $sKey }}" name="default_suara" value="{{ $sKey }}" class="custom-control-input radio-global-choice" {{ $currentDefault === $sKey ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-bold text-dark mb-0 d-block" for="radio_global_{{ $sKey }}" style="font-size: 0.9rem; cursor: pointer;">
                                        <i class="{{ $sItem['icon'] }} mr-1"></i> {{ $sItem['label'] }}
                                        <span class="d-block font-weight-normal text-muted mt-1" style="font-size: 0.78rem; line-height: 1.3;">
                                            {{ $sItem['desc'] }}
                                        </span>
                                    </label>
                                </div>
                                @if ($sKey !== 'mute')
                                <button type="button" class="btn btn-sm btn-outline-primary px-3 py-1 shadow-sm font-weight-bold btn-tes-suara" onclick="event.stopPropagation(); playSipadiSound('{{ $sKey }}')" title="Pratinjau Nada">
                                    <i class="fas fa-volume-up mr-1"></i> Tes
                                </button>
                                @else
                                <span class="badge badge-light border text-muted px-2 py-1" style="font-size: 0.75rem;">Mute</span>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="card-footer bg-light border-top py-3 px-4 d-flex justify-content-between align-items-center">
                    <a href="{{ route('superadmin.manage') }}" class="btn btn-outline-secondary font-weight-bold px-3">
                        Batal
                    </a>
                    <button type="submit" class="btn btn-primary font-weight-bold px-4 shadow-sm" id="btnSimpanGlobal">
                        <i class="fas fa-save mr-1"></i> Simpan Sebagai Default Global Sistem
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    // Sintesis Web Audio API
    let sipadiAudioCtx = null;
    function getSipadiAudioContext() {
        if (!sipadiAudioCtx) {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (AudioContextClass) {
                sipadiAudioCtx = new AudioContextClass();
            }
        }
        if (sipadiAudioCtx && sipadiAudioCtx.state === 'suspended') {
            sipadiAudioCtx.resume().catch(function() {});
        }
        return sipadiAudioCtx;
    }

    function playSipadiSound(soundKey) {
        try {
            if (!soundKey || soundKey === 'mute') return;
            const ctx = getSipadiAudioContext();
            if (!ctx) return;
            const now = ctx.currentTime;

            switch (soundKey) {
                case 'arpeggio_harmoni': {
                    const notes = [440.00, 554.37, 659.25, 880.00];
                    notes.forEach(function(freq, idx) {
                        const time = now + (idx * 0.08);
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(freq, time);
                        gain.gain.setValueAtTime(0.18, time);
                        gain.gain.exponentialRampToValueAtTime(0.0001, time + 0.6);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(time);
                        osc.stop(time + 0.6);
                    });
                    break;
                }
                case 'chime_elegan': {
                    const notes = [659.25, 880.00];
                    notes.forEach(function(freq, idx) {
                        const time = now + (idx * 0.12);
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(freq, time);
                        gain.gain.setValueAtTime(0.20, time);
                        gain.gain.exponentialRampToValueAtTime(0.0001, time + 0.8);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(time);
                        osc.stop(time + 0.8);
                    });
                    break;
                }
                case 'glass_ping': {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(880.00, now);
                    gain.gain.setValueAtTime(0.24, now);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.5);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now);
                    osc.stop(now + 0.5);
                    break;
                }
                case 'marimba_pop': {
                    const notes = [523.25, 659.25, 783.99];
                    notes.forEach(function(freq, idx) {
                        const time = now + (idx * 0.09);
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'triangle';
                        osc.frequency.setValueAtTime(freq, time);
                        gain.gain.setValueAtTime(0.22, time);
                        gain.gain.exponentialRampToValueAtTime(0.0001, time + 0.35);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(time);
                        osc.stop(time + 0.35);
                    });
                    break;
                }
                case 'crystal_bell': {
                    [1046.50, 2093.00].forEach(function(freq, idx) {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(freq, now);
                        gain.gain.setValueAtTime(idx === 0 ? 0.20 : 0.08, now);
                        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.9);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now);
                        osc.stop(now + 0.9);
                    });
                    break;
                }
                case 'gentle_harp': {
                    const notes = [587.33, 739.99, 880.00];
                    notes.forEach(function(freq, idx) {
                        const time = now + (idx * 0.07);
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'triangle';
                        osc.frequency.setValueAtTime(freq, time);
                        gain.gain.setValueAtTime(0.18, time);
                        gain.gain.exponentialRampToValueAtTime(0.0001, time + 0.5);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(time);
                        osc.stop(time + 0.5);
                    });
                    break;
                }
                case 'radar_pulse': {
                    [0, 0.10].forEach(function(delay) {
                        const time = now + delay;
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(987.77, time);
                        gain.gain.setValueAtTime(0.20, time);
                        gain.gain.exponentialRampToValueAtTime(0.0001, time + 0.18);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(time);
                        osc.stop(time + 0.18);
                    });
                    break;
                }
                case 'digital_blip': {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(600, now);
                    osc.frequency.exponentialRampToValueAtTime(1200, now + 0.12);
                    gain.gain.setValueAtTime(0.20, now);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.25);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now);
                    osc.stop(now + 0.25);
                    break;
                }
                case 'warm_calypso': {
                    const notes = [392.00, 523.25, 659.25, 783.99];
                    notes.forEach(function(freq, idx) {
                        const time = now + (idx * 0.07);
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'triangle';
                        osc.frequency.setValueAtTime(freq, time);
                        gain.gain.setValueAtTime(0.20, time);
                        gain.gain.exponentialRampToValueAtTime(0.0001, time + 0.3);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(time);
                        osc.stop(time + 0.3);
                    });
                    break;
                }
                case 'classic_desk_bell': {
                    [1200.00, 2400.00].forEach(function(freq, idx) {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(freq, now);
                        gain.gain.setValueAtTime(idx === 0 ? 0.22 : 0.07, now);
                        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.7);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now);
                        osc.stop(now + 0.7);
                    });
                    break;
                }
                default:
                    break;
            }
        } catch (err) {}
    }

    function highlightGlobalCard(selectedCard) {
        document.querySelectorAll('.suara-global-card').forEach(function(card) {
            card.classList.remove('border-primary', 'bg-light', 'shadow-sm');
        });
        if (selectedCard) {
            selectedCard.classList.add('border-primary', 'bg-light', 'shadow-sm');
        }
    }
</script>
@endpush
