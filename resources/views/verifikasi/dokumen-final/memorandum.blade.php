<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Halaman verifikasi Memorandum SIPADI">
    <title>Verifikasi Memorandum | SIPADI</title>
    @include('verifikasi.dokumen-final.partials.styles')
</head>
<body>
<main class="verification-page">
    <header class="verification-header">
        <div class="verification-top-row">
            <img
                class="verification-brand-logo verification-brand-logo--danantara"
                src="{{ asset('images/VERIFIKASI DOKUMEN/danantara.png') }}"
                alt="Danantara Indonesia"
            >
            <span class="verification-kicker">VERIFIKASI DOKUMEN</span>
            <img
                class="verification-brand-logo verification-brand-logo--shs"
                src="{{ asset('images/VERIFIKASI DOKUMEN/SHS_Verifikasi.png') }}"
                alt="Sang Hyang Seri Persero"
            >
        </div>
        <img class="sipadi-logo" src="{{ asset('images/VERIFIKASI DOKUMEN/SIPadi_Verifikasi.png') }}" alt="SIPADI">
        <div class="verification-status">
            <span class="status-icon {{ $isCancelled ? 'cancelled' : '' }}" aria-label="Status verifikasi">
                @if ($isCancelled)
                    @include('verifikasi.dokumen-final.partials.icon', ['name' => 'alert'])
                @else
                    @include('verifikasi.dokumen-final.partials.icon', ['name' => 'verified'])
                @endif
            </span>
        </div>
        <p class="status-title {{ $isCancelled ? 'cancelled' : '' }}">
            {{ $isCancelled ? 'Status memorandum dibatalkan' : 'Memorandum berhasil diverifikasi' }}
        </p>
        <p class="status-description">
            {{ $isCancelled ? 'Memorandum ini tidak lagi berstatus final aktif.' : 'Informasi memorandum berasal dari data resmi SIPADI.' }}
        </p>
    </header>

    <article class="verification-card">
        <header class="verification-card-header">
            <div class="verification-card-heading">
                <span class="verification-card-icon" aria-hidden="true">
                    @include('verifikasi.dokumen-final.partials.icon', ['name' => 'document'])
                </span>
                <div>
                    <h1 class="verification-card-title">{{ $cardTitle }}</h1>
                    <p class="verification-card-caption">Dokumen resmi terverifikasi secara digital</p>
                </div>
            </div>
        </header>

        <div class="verification-info">
            <div class="info-row">
                <div class="info-label"><span class="info-label-icon">@include('verifikasi.dokumen-final.partials.icon', ['name' => 'number'])</span>{{ $nomorLabel }}</div>
                <div class="info-separator">:</div>
                <div class="info-value">{{ $nomorDokumen }}</div>
            </div>
            <div class="info-row">
                <div class="info-label"><span class="info-label-icon">@include('verifikasi.dokumen-final.partials.icon', ['name' => 'calendar'])</span>{{ $tanggalLabel }}</div>
                <div class="info-separator">:</div>
                <div class="info-value">{{ $tanggalDokumen }}</div>
            </div>
            <div class="info-row">
                <div class="info-label"><span class="info-label-icon">@include('verifikasi.dokumen-final.partials.icon', ['name' => 'recipient'])</span>Kepada</div>
                <div class="info-separator">:</div>
                <div class="info-value">
                    @include('verifikasi.dokumen-final.partials.value-list', ['values' => $kepada])
                </div>
            </div>
            @if ($tembusan !== [])
                <div class="info-row">
                    <div class="info-label"><span class="info-label-icon">@include('verifikasi.dokumen-final.partials.icon', ['name' => 'copy'])</span>Tembusan</div>
                    <div class="info-separator">:</div>
                    <div class="info-value">
                        @include('verifikasi.dokumen-final.partials.value-list', ['values' => $tembusan])
                    </div>
                </div>
            @endif
            <div class="info-row">
                <div class="info-label"><span class="info-label-icon">@include('verifikasi.dokumen-final.partials.icon', ['name' => 'subject'])</span>Perihal</div>
                <div class="info-separator">:</div>
                <div class="info-value">{{ $perihal }}</div>
            </div>
            @if ($pemeriksa !== [])
                <div class="info-row">
                    <div class="info-label"><span class="info-label-icon">@include('verifikasi.dokumen-final.partials.icon', ['name' => 'review'])</span>Pemeriksa</div>
                    <div class="info-separator">:</div>
                    <div class="info-value">
                        @include('verifikasi.dokumen-final.partials.value-list', ['values' => $pemeriksa])
                    </div>
                </div>
            @endif
            <div class="info-row">
                <div class="info-label"><span class="info-label-icon">@include('verifikasi.dokumen-final.partials.icon', ['name' => 'verified'])</span>Penandatangan</div>
                <div class="info-separator">:</div>
                <div class="info-value">{{ $penandatangan }}</div>
            </div>
            <div class="info-row">
                <div class="info-label"><span class="info-label-icon">@include('verifikasi.dokumen-final.partials.icon', ['name' => 'verified'])</span>Status</div>
                <div class="info-separator">:</div>
                <div class="info-value">{{ $statusLabel }}</div>
            </div>
        </div>
    </article>

    @if ($isCancelled)
        <section class="verification-cancelled" aria-label="Informasi pembatalan">
            <strong>Informasi pembatalan memorandum</strong>
            <div class="cancelled-grid">
                <div><strong>Dibatalkan oleh</strong>{{ $dibatalkanOleh }}</div>
                <div><strong>Tanggal pembatalan</strong>{{ $dibatalkanPada }}</div>
                <div><strong>Alasan</strong>{{ $alasanPembatalan }}</div>
            </div>
        </section>
    @else
        <section class="verification-notice">
            <span class="notice-icon" aria-hidden="true">@include('verifikasi.dokumen-final.partials.icon', ['name' => 'lock'])</span>
            <div>
                <span class="notice-title">Memorandum ini telah diverifikasi secara digital</span>
                <span class="notice-text">Keaslian informasi memorandum dapat diverifikasi melalui SIPADI.</span>
            </div>
        </section>
    @endif

    <footer class="verification-footer">
        <p>SIPADI - Sistem Informasi Pengarsipan Digital</p>
        <p>PT Sang Hyang Seri (Persero)</p>
    </footer>
</main>
<div class="corporate-line"></div>
</body>
</html>
