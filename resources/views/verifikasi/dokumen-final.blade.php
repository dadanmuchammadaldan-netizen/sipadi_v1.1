<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Dokumen Final SIPADI</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f9; color: #1f2937; }
        .wrap { max-width: 720px; margin: 0 auto; padding: 24px 14px; }
        .panel { background: #fff; border: 1px solid #d8dee9; border-radius: 8px; box-shadow: 0 8px 24px rgba(15, 23, 42, .08); overflow: hidden; }
        .head { padding: 18px 20px; background: #0067ac; color: #fff; }
        .head h1 { margin: 0; font-size: 20px; line-height: 1.3; }
        .body { padding: 20px; }
        .status { display: inline-block; padding: 8px 12px; border-radius: 4px; font-weight: 700; letter-spacing: .02em; }
        .status.cancelled { color: #7f0016; background: #fde8ec; border: 1px solid #f3b8c2; }
        .status.ok { color: #0f5132; background: #d1e7dd; border: 1px solid #badbcc; }
        .row { border-bottom: 1px solid #edf0f5; padding: 12px 0; }
        .row:last-child { border-bottom: 0; }
        .label { color: #6b7280; font-size: 13px; margin-bottom: 4px; }
        .value { font-size: 15px; line-height: 1.45; }
    </style>
</head>
<body>
    <main class="wrap">
        <section class="panel">
            <div class="head">
                <h1>Verifikasi Dokumen Final SIPADI</h1>
            </div>
            <div class="body">
                <div class="row">
                    <div class="label">Status</div>
                    <div class="value"><span class="status {{ $isCancelled ? 'cancelled' : 'ok' }}">{{ $statusLabel }}</span></div>
                </div>
                <div class="row">
                    <div class="label">Jenis Dokumen</div>
                    <div class="value">{{ $jenisLabel }}</div>
                </div>
                <div class="row">
                    <div class="label">Nomor Dokumen</div>
                    <div class="value">{{ $nomorDokumen ?: '-' }}</div>
                </div>
                <div class="row">
                    <div class="label">Perihal</div>
                    <div class="value">{{ $perihal ?: '-' }}</div>
                </div>
                <div class="row">
                    <div class="label">Penandatangan</div>
                    <div class="value">{{ $penandatangan ?: '-' }}</div>
                </div>
                @if ($isCancelled)
                <div class="row">
                    <div class="label">Dibatalkan oleh</div>
                    <div class="value">{{ $dibatalkanOleh }}</div>
                </div>
                <div class="row">
                    <div class="label">Tanggal pembatalan</div>
                    <div class="value">{{ $dibatalkanPada }}</div>
                </div>
                <div class="row">
                    <div class="label">Alasan pembatalan</div>
                    <div class="value">{{ $alasanPembatalan }}</div>
                </div>
                @endif
            </div>
        </section>
    </main>
</body>
</html>
