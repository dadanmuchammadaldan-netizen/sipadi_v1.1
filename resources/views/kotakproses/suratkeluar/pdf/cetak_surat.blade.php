<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Surat Keluar</title>

    @php
        $kopHeaderPath = (string) ($kopSurat['header_absolute_path'] ?? ($kopSurat['absolute_path'] ?? ''));
        $kopFooterPath = (string) ($kopSurat['footer_absolute_path'] ?? '');
        $hasKop = (bool) ($kopSurat['exists'] ?? false);
        $kopLayout = (string) ($kopSurat['layout'] ?? '');
        if ($kopLayout === '') {
            $kopLayout = ($kopHeaderPath !== '' && $kopHeaderPath === $kopFooterPath) ? 'single' : 'split';
        }
        $isSingleKop = $kopLayout === 'single';

        $kopHeaderImageSrc = $kopHeaderPath;
        $kopFooterImageSrc = $kopFooterPath;
        $kopPaddingCss = trim((string) ($kopSurat['content_padding_css'] ?? ''));
        if ($kopPaddingCss === '' || $kopPaddingCss === '340px 70px 300px 70px') {
            $kopPaddingCss = $isSingleKop ? '140px 70px 118px 70px' : '59px 70px 118px 70px';
        }
        $kopPaddingParts = preg_split('/\s+/', $kopPaddingCss, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $pageTopMargin = $kopPaddingParts[0] ?? ($isSingleKop ? '140px' : '59px');
        $pageSideMargin = '2cm';
        $rawBottomMarginPx = (int) filter_var($kopPaddingParts[2] ?? '95', FILTER_SANITIZE_NUMBER_INT);
        $pageBottomMargin = max(95, $rawBottomMarginPx) . 'px';
        $pageLeftMargin = '3cm';
        $pageContentPadding = $hasKop
            ? $pageTopMargin . ' ' . $pageSideMargin . ' ' . $pageBottomMargin . ' ' . $pageLeftMargin
            : '0';
        $pageMargin = $hasKop
            ? '0'
            : $pageTopMargin . ' ' . $pageSideMargin . ' ' . $pageBottomMargin . ' ' . $pageLeftMargin;
        $pageTopPx = (int) filter_var($pageTopMargin, FILTER_SANITIZE_NUMBER_INT);
        $pageFirstTop = $pageTopPx + 24;
        $pageFirstMargin = $hasKop
            ? $pageFirstTop . 'px ' . $pageSideMargin . ' ' . $pageBottomMargin . ' ' . $pageLeftMargin
            : $pageMargin;

        $normalizedFormat = trim((string) ($surat->format_surat ?? ''));
        $isExternal = in_array(
            $normalizedFormat,
            ['external', 'Surat kepada External', 'Surat kepada Eksternal'],
            true,
        );
        $isInternal = in_array($normalizedFormat, ['internal', 'Surat kepada Internal'], true);

        // The @page margin-top establishes the reference point (top: 0) for fixed header elements in DomPDF.
        // Keeping margin-top uniform across all pages ensures the fixed header logo does not shift or drop down on page 2+.
        // Untuk Surat Internal: margin-top continuation page dibuat 128px agar halaman 2+ tidak mepet dengan logo,
        // sedangkan halaman 1 ditarik ke atas sebesar 32px (margin efektif 96px) melalui .kop-blok-internal.
        // Untuk Surat Eksternal / lainnya: pertahankan ~148px untuk menampung Kop banner resmi & baris tanggal kanan atas.
        if ($isSingleKop) {
            $pageContinuationTop = $pageTopPx;
        } elseif ($isInternal) {
            $pageTopMarginValue = $hasKop ? 128 : $pageFirstTop;
            $pageContinuationTop = $pageTopMarginValue;
        } else {
            $pageTopMarginValue = $hasKop ? max(145, $pageFirstTop + 65) : $pageFirstTop;
            $pageContinuationTop = $pageTopMarginValue;
        }
        $pageContinuationMargin = $hasKop
            ? $pageContinuationTop . 'px ' . $pageSideMargin . ' ' . $pageBottomMargin . ' ' . $pageLeftMargin
            : $pageMargin;
    @endphp

    <style>
        @page {
            size: A4;
            /* Uniform top margin so fixed header logo coordinate is identical across page 1 and continuation pages */
            margin-top: {{ $pageContinuationTop }}px;
            margin-right: {{ $pageSideMargin }};
            margin-bottom: {{ $pageBottomMargin }};
            margin-left: {{ $pageLeftMargin }};
            background: #ffffff;
        }

        @page :first {
            margin-top: {{ $pageContinuationTop }}px;
            margin-right: {{ $pageSideMargin }};
            margin-bottom: {{ $pageBottomMargin }};
            margin-left: {{ $pageLeftMargin }};
        }

        html {
            background: #ffffff;
        }

        body {
            margin: 0;
            background: #ffffff;
            font-family: "Segoe UI", Arial, sans-serif;
            font-size: 12pt;
            line-height: 1.6;
        }

        .kop-bg {
            position: fixed;
            top: -{{ $pageContinuationTop }}px;
            left: -{{ $pageLeftMargin }};
            width: 210mm;
            height: 297mm;
            margin: 0;
            padding: 0;
            display: block;
            z-index: -1;
            overflow: hidden;
        }

        .kop-bg img,
        .kop-bg svg {
            display: block;
            width: 210mm;
            height: 297mm;
            max-width: none;
            margin: 0;
            padding: 0;
            object-fit: fill;
            background-color: #ffffff;
        }

        .kop-header {
            position: fixed;
            top: -{{ $pageContinuationTop - 12 }}px;
            left: -64px;
            width: 100%;
            height: auto;
            margin: 0;
            padding: 0;
            display: block;
            z-index: -1;
            overflow: visible;
        }

        .kop-footer {
            position: fixed;
            bottom: -{{ $pageBottomMargin }};
            left: -{{ $pageLeftMargin }};
            width: 210mm;
            height: auto;
            margin: 0;
            padding: 0;
            display: block;
            text-align: center;
            z-index: -1;
            overflow: visible;
        }

        .kop-header img {
            display: block;
            width: 140%;
            height: auto;
            max-width: none;
            margin: 0;
            padding: 0;
            object-fit: contain;
            background-color: #ffffff;
        }

        .kop-footer img {
            display: block;
            width: 210mm;
            height: auto;
            max-width: none;
            margin: 0 auto;
            padding: 0;
            object-fit: contain;
            background-color: #ffffff;
        }

        main.page-content {
            position: relative;
            z-index: 1;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* ================= BLOK NOMOR ================= */
        .kop-blok {
            margin-top: 24px;
            margin-bottom: 16px;
            font-size: 11pt;
            line-height: 1.5;
        }

        .surat-tugas-title {
            margin: 0 0 2px;
            position: relative;
            top: -15px;
            color: #000000;
            font-size: 19pt;
            font-weight: 400;
            line-height: 1.2;
            text-align: center;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .surat-tugas-title + .kop-blok {
            margin-top: 0;
        }

        .kop-blok-external {
            margin-top: 4px;
        }

        .kop-blok-internal {
            margin-top: {{ (! $isSingleKop && $hasKop) ? '-32px' : '4px' }};
        }

        .kop-blok table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 6px;
        }

        .kop-blok td {
            vertical-align: top;
            padding: 0;
        }

        .kop-blok td:first-child {
            width: 80px;
            font-weight: 500;
        }

        .kop-label {
            width: 80px;
            font-weight: 500;
            white-space: nowrap;
        }

        .kop-separator {
            width: 12px;
            text-align: center;
            white-space: nowrap;
        }

        .kop-value {
            word-wrap: break-word;
            overflow-wrap: anywhere;
        }

        .kop-value-perihal {
            text-align: justify;
            text-justify: inter-word;
        }

        .isi-surat {
            margin-top: 18px;
            margin-bottom: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            font-size: 12pt;
            line-height: 1.4;
            text-align: justify;
            overflow-wrap: anywhere;
            word-wrap: break-word;
        }
        .isi-surat p {
            orphans: 2;
            widows: 2;
        }
        .isi-surat li {
            page-break-inside: auto;
            orphans: 2;
            widows: 2;
        }
        .isi-surat ol,
        .isi-surat ul {
            page-break-inside: auto;
        }
        .isi-surat p:last-child {
            margin-bottom: 0;
        }

        .isi-surat img {
            max-width: 100% !important;
            height: auto !important;
        }

        .isi-surat table {
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
            table-layout: fixed;
            border-collapse: collapse;
        }

        .isi-surat td,
        .isi-surat th {
            overflow-wrap: break-word !important;
            word-wrap: break-word !important;
            word-break: break-word !important;
        }

        .isi-surat ol[type="a"],
        .isi-surat ol[style*="lower-alpha"] {
            list-style-type: lower-alpha;
        }

        .isi-surat ol[type="A"],
        .isi-surat ol[style*="upper-alpha"] {
            list-style-type: upper-alpha;
        }

        .isi-surat ol[type="i"],
        .isi-surat ol[style*="lower-roman"] {
            list-style-type: lower-roman;
        }

        .isi-surat ol[type="I"],
        .isi-surat ol[style*="upper-roman"] {
            list-style-type: upper-roman;
        }

        .isi-surat ul[style*="disc"] {
            list-style-type: disc;
        }

        .isi-surat ul[style*="circle"] {
            list-style-type: circle;
        }

        .isi-surat ul[style*="square"] {
            list-style-type: square;
        }

        /* ================= TANDA TANGAN ================= */
        .ttd-section {
            margin-top: 24px;
            text-align: right;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .penutup-table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .penutup-table td {
            vertical-align: top;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .penutup-left {
            width: 58%;
            text-align: left;
            padding-right: 16px;
            font-size: 11pt;
            line-height: 1.5;
        }

        .penutup-right {
            width: 42%;
            text-align: right;
        }

        .ttd-right {
            text-align: center;
            width: 250px;
            margin-left: auto;
            display: inline-block;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .tembusan-section {
            margin-top: 18px;
            font-size: 11pt;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .tembusan-title {
            font-weight: 700;
            margin-bottom: 6px;
            line-height: 1.3;
        }

        .tembusan-list {
            margin: 0;
            padding-left: 20px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .tembusan-list li {
            margin: 3px 0;
            line-height: 1.4;
        }

        .ttd-label {
            margin-bottom: 6px;
            font-size: 11pt;
            white-space: nowrap;
        }

        .ttd-qr img {
            width: 88px;
            height: 88px;
            display: block;
            margin: 0 auto 8px;
        }

        .ttd-space {
            width: 65px;
            height: 65px;
            margin: 0 auto 6px;
        }

        .ttd-nama {
            font-weight: bold !important;
            text-decoration: underline;
            margin-top: 0;
            font-size: 11pt;
            line-height: 1.35;
        }

        .ttd-jabatan {
            font-size: 11pt;
            font-weight: normal;
            margin-top: 2px;
            line-height: 1.35;
            color: #000;
        }

        .lembar-disposisi {
            page-break-before: always;
            padding-top: 20px;
        }

        .lembar-disposisi-title {
            text-align: center;
            font-weight: bold;
            margin: 0 0 14px;
            font-size: 12pt;
        }

        .lembar-disposisi-info {
            margin: 0 0 12px;
            line-height: 1.6;
            font-size: 11pt;
        }

        .lembar-disposisi-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11pt;
        }

        .lembar-disposisi-table th,
        .lembar-disposisi-table td {
            border: 1px solid #000;
            padding: 8px;
            vertical-align: top;
        }

        .lembar-disposisi-table tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .lembar-disposisi-table thead {
            display: table-header-group;
        }

        .cancelled-watermark {
            position: fixed;
            top: 40%;
            left: -10%;
            right: -10%;
            text-align: center;
            font-size: 60pt;
            font-weight: 800;
            letter-spacing: 6px;
            color: rgba(220, 53, 69, 0.20);
            transform: rotate(-30deg);
            z-index: 0;
            pointer-events: none;
            user-select: none;
        }

        .cancelled-info {
            border: 2px solid #dc3545;
            background-color: #fff5f5;
            color: #721c24;
            padding: 10px 14px;
            margin-bottom: 16px;
            font-size: 10pt;
            line-height: 1.45;
            border-radius: 4px;
        }

        .cancelled-info-title {
            font-size: 11pt;
            font-weight: 700;
            color: #b02a37;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .cancelled-verification {
            margin-top: 8px;
            font-size: 8.5pt;
            color: #7f0016;
        }

        .cancelled-verification img {
            width: 72px;
            height: 72px;
            display: block;
            margin-top: 4px;
        }
    </style>
</head>

@php
    $isSuratTugasMode = (bool) ($suratTugasMode ?? false);
@endphp

@php
    $statusSuratRaw = (string) ($surat->status_surat ?? '');
    $isCancelledFinal = in_array($statusSuratRaw, [\App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN, 'dibatalkan'], true);
    $isBatalDraftOrReview = in_array($statusSuratRaw, [\App\Models\SuratKeluar::STATUS_BATAL, 'batal'], true);
    $isDocumentCancelled = $isCancelledFinal || $isBatalDraftOrReview;
    $verificationQrDataUri = null;
    if ($isSuratTugasMode && ($surat->status_surat ?? null) === \App\Models\SuratTugas::STATUS_SELESAI) {
        $verificationQrDataUri = \App\Services\DocumentVerificationQrService::dataUri(
            \Illuminate\Support\Facades\URL::signedRoute('verifikasi.dokumen-final', [
                'jenis' => 'surat-tugas',
                'id' => $surat->id_surat_tugas,
            ])
        );
    } elseif (in_array((string) ($surat->status_surat ?? ''), [
        \App\Models\SuratKeluar::STATUS_SELESAI,
        \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN,
    ], true)) {
        $verificationQrDataUri = \App\Services\DocumentVerificationQrService::dataUri(
            \Illuminate\Support\Facades\URL::signedRoute('verifikasi.dokumen-final', [
                'jenis' => 'surat-keluar',
                'id' => $surat->id_surat_keluar,
            ])
        );
    }

    $rawIsi = (string) ($surat->isi_surat ?? '');
    // Sanitize using MemoHtmlSanitizer so web preview and PDF print have 100% consistent typography and clean characters
    $sanitizedIsiSurat = \App\Services\MemoHtmlSanitizer::cleanSuratKeluar($rawIsi);
    $suratRefDate = $surat->tanggal_surat ?? $surat->created_at;
@endphp

    <body>
        @if ($isDocumentCancelled)
            <div class="cancelled-watermark">DIBATALKAN</div>
        @endif
        @if ($hasKop)
                <div class="kop-header">
                    <img src="{{ $kopHeaderImageSrc }}" alt="Header Kop Surat" style="background-color: #ffffff;">
                </div>
                @if ($kopFooterImageSrc !== '')
                <div class="kop-footer">
                    <img src="{{ $kopFooterImageSrc }}" alt="Footer Kop Surat" style="background-color: #ffffff;">
                </div>
                @endif
        @endif
    <main class="page-content">
        @if ($isSuratTugasMode)
            @php
                $penandatanganNama = trim((string) ($surat->penandatangan?->nama_karyawan ?? ''));
                $penandatanganJabatan = trim((string) (
                    $surat->penandatanganAssignment?->displayJabatanLabel()
                    ?? $surat->penandatangan?->jabatan?->nama_jabatan
                    ?? '-'
                ));
                $penandatanganLabel = $penandatanganJabatan;
                $bulanSuratTugas = [
                    1 => 'Januari',
                    2 => 'Februari',
                    3 => 'Maret',
                    4 => 'April',
                    5 => 'Mei',
                    6 => 'Juni',
                    7 => 'Juli',
                    8 => 'Agustus',
                    9 => 'September',
                    10 => 'Oktober',
                    11 => 'November',
                    12 => 'Desember',
                ];
                $tanggalSuratTugas = $surat->tanggal_surat;
                $lokasiTanggalSuratTugas = trim((string) ($surat->lokasi_surat ?? ''));
                if ($tanggalSuratTugas !== null) {
                    $tanggalIndonesia = sprintf(
                        '%d %s %d',
                        (int) $tanggalSuratTugas->format('d'),
                        $bulanSuratTugas[(int) $tanggalSuratTugas->format('n')] ?? $tanggalSuratTugas->format('F'),
                        (int) $tanggalSuratTugas->format('Y'),
                    );
                    $lokasiTanggalSuratTugas = $lokasiTanggalSuratTugas !== ''
                        ? $lokasiTanggalSuratTugas . ', ' . $tanggalIndonesia
                        : $tanggalIndonesia;
                }
                $tembusanSuratTugasRows = collect(
                    preg_split('/\r\n|\r|\n/', (string) ($surat->tembusan ?? '')) ?: []
                )
                    ->map(fn ($item) => trim((string) $item))
                    ->filter()
                    ->unique()
                    ->values();
            @endphp

            <div class="surat-tugas-title">SURAT TUGAS</div>

            <div class="kop-blok">
                <table>
                    <tr><td class="kop-label">Nomor</td><td class="kop-separator">:</td><td class="kop-value">{{ $surat->nomor_surat ?: 'DRAFT' }}</td></tr>
                    <tr><td class="kop-label">Lampiran</td><td class="kop-separator">:</td><td class="kop-value">{{ $surat->lampiran ?: '-' }}</td></tr>
                    <tr><td class="kop-label" style="font-weight: bold;">Perihal</td><td class="kop-separator">:</td><td class="kop-value kop-value-perihal"><strong>{{ $surat->perihal ?: '-' }}</strong></td></tr>
                </table>
            </div>

            <div class="isi-surat">{!! $sanitizedIsiSurat !!}</div>

            {{-- Tabel Detail Penugasan ditiadakan agar lembar cetak mengalir bersih langsung dari isi teks ke tanda tangan --}}

            <section class="ttd-section" style="margin-top: 30px;">
                <div class="ttd-right">
                    <div class="ttd-label">{{ $lokasiTanggalSuratTugas ?: '-' }}</div>
                    @if ($verificationQrDataUri)
                        <div class="ttd-qr"><img src="{{ $verificationQrDataUri }}" alt="QR Verifikasi Surat Tugas"></div>
                    @else
                        <div class="ttd-space"></div>
                    @endif
                    @if ($penandatanganNama !== '')
                        <div class="ttd-nama">{{ $penandatanganNama }}</div>
                        @if ($penandatanganJabatan !== '' && $penandatanganJabatan !== $penandatanganNama)
                            <div class="ttd-jabatan">{{ $penandatanganJabatan }}</div>
                        @endif
                    @else
                        <div class="ttd-nama">{{ $penandatanganLabel }}</div>
                    @endif
                </div>
            </section>

            @if ($tembusanSuratTugasRows->isNotEmpty())
                <section class="tembusan-section">
                    <div class="tembusan-title">Tembusan Yth:</div>
                    <ol class="tembusan-list">
                        @foreach ($tembusanSuratTugasRows as $tembusanRow)
                            <li>{{ $tembusanRow }}</li>
                        @endforeach
                    </ol>
                </section>
            @endif
        @else

        @if ($isCancelledFinal)
        <div class="cancelled-info">
            <div class="cancelled-info-title"><i class="fas fa-exclamation-triangle"></i> PEMBERITAHUAN: DOKUMEN INI TELAH DIBATALKAN</div>
            <div><strong>Dibatalkan Oleh:</strong> {{ $surat->pembatalFinal?->nama_karyawan ?? '-' }}</div>
            <div><strong>Waktu Pembatalan:</strong> {{ $surat->dibatalkan_pada?->format('d-m-Y H:i') ?? '-' }}</div>
            <div><strong>Alasan Pembatalan:</strong> {{ $surat->alasan_pembatalan ?? $surat->alasan_batal ?? '-' }}</div>
            @if ($verificationQrDataUri)
            <div class="cancelled-verification">
                <div>Scan QR untuk verifikasi status penarikan/pembatalan resmi dokumen:</div>
                <img src="{{ $verificationQrDataUri }}" alt="QR Verifikasi Pembatalan Dokumen">
            </div>
            @endif
        </div>
        @elseif ($isBatalDraftOrReview)
        <div class="cancelled-info">
            <div class="cancelled-info-title">PEMBERITAHUAN: DOKUMEN BATAL / TIDAK BERLAKU</div>
            <div>Surat ini telah dibatalkan dalam proses dan dinyatakan tidak berlaku.</div>
            @php
                $pembatalSuratActor = $surat->pembatalFinal ?? ($surat->dibatalkan_oleh ? \App\Models\Karyawan::find($surat->dibatalkan_oleh) : null);
            @endphp
            @if ($pembatalSuratActor?->nama_karyawan)
            <div><strong>Dibatalkan Oleh:</strong> {{ $pembatalSuratActor->nama_karyawan }}</div>
            @endif
            @if ($surat->dibatalkan_pada)
            <div><strong>Waktu Pembatalan:</strong> {{ $surat->dibatalkan_pada->format('d-m-Y H:i') }}</div>
            @endif
            @if (filled($surat->alasan_batal ?? $surat->alasan_pembatalan ?? null))
            <div><strong>Alasan:</strong> {{ $surat->alasan_batal ?? $surat->alasan_pembatalan }}</div>
            @endif
        </div>
        @endif

        @php
            $isCancelledFinal = (string) ($surat->status_surat ?? '') === \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN;
            $isFinal = $isCancelledFinal || (method_exists($surat, 'isWorkflowSelesai')
                ? $surat->isWorkflowSelesai()
                : (string) ($surat->status_surat ?? '') === \App\Models\SuratKeluar::STATUS_SELESAI);
            $allEmployeeShsLabel = 'Seluruh Pegawai PT Sang Hyang Seri';
            $normalizePdfText = static function (?string $value): string {
                $value = trim((string) $value);

                if ($value === '') {
                    return '';
                }

                return preg_replace('/\s+/u', ' ', mb_strtolower($value)) ?? '';
            };
            $rankPdfSuratKeluar = static function ($item): int {
                $text = '';

                if (is_array($item)) {
                    $text = $item['jabatan']
                        ?? $item['label']
                        ?? $item['nama_jabatan']
                        ?? $item['nama']
                        ?? $item['tujuan']
                        ?? $item['text']
                        ?? '';
                } elseif (is_object($item)) {
                    $text = $item->jabatan
                        ?? $item->label
                        ?? $item->nama_jabatan
                        ?? $item->nama
                        ?? $item->tujuan
                        ?? $item->text
                        ?? '';
                } else {
                    $text = (string) $item;
                }

                return \App\Support\JabatanOrder::rankJabatan((string) $text);
            };
            $sortPdfSuratKeluarItems = static function ($items) use ($rankPdfSuratKeluar) {
                return collect($items)
                    ->values()
                    ->map(static function ($item, int $index): array {
                        return [
                            'item' => $item,
                            '_order' => $index,
                        ];
                    })
                    ->sortBy(function (array $row) use ($rankPdfSuratKeluar): array {
                        return [
                            $rankPdfSuratKeluar($row['item']),
                            $row['_order'],
                        ];
                    })
                    ->pluck('item')
                    ->values();
            };
            $resolvePdfInternalJabatanLabel = static function (?string $jabatanName, ?string $fallbackLabel = null): string {
                $jabatanName = trim((string) $jabatanName);

                if ($jabatanName !== '') {
                    return $jabatanName;
                }

                $fallbackLabel = trim((string) $fallbackLabel);

                if ($fallbackLabel === '') {
                    return '';
                }

                if (str_contains($fallbackLabel, ' - ')) {
                    $parts = explode(' - ', $fallbackLabel, 2);

                    return trim((string) ($parts[0] ?? ''));
                }

                return $fallbackLabel;
            };
            $uniquePdfRows = static function ($rows) use ($normalizePdfText) {
                $seen = [];

                return collect($rows)
                    ->filter(static fn($row): bool => trim((string) ($row['label'] ?? '')) !== '')
                    ->reject(function ($row) use (&$seen, $normalizePdfText): bool {
                        $key = $normalizePdfText($row['label'] ?? '');

                        if ($key === '') {
                            return true;
                        }

                        if (isset($seen[$key])) {
                            return true;
                        }

                        $seen[$key] = true;

                        return false;
                    })
                    ->values();
            };
            $signatureMode = trim((string) ($signatureMode ?? ''));
            $forceBlankSignatureArea = in_array($signatureMode, ['blank', 'tanpa_qr'], true);
            $workflowStatus = method_exists($surat, 'workflowStatus')
                ? $surat->workflowStatus()
                : trim((string) ($surat->status_surat ?? ''));
            $showQrSignatureArea = ! $forceBlankSignatureArea && in_array(
                $workflowStatus,
                [
                    \App\Models\SuratKeluar::STATUS_SELESAI,
                    \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN,
                ],
                true,
            );
            $canonicalSuratSigner = collect($surat->documentActors ?? [])
                ->where('actor_role', \App\Models\DocumentActor::ROLE_SIGNER)
                ->sortBy('actor_sequence')
                ->first();
            $suratSignerKaryawan = $canonicalSuratSigner?->karyawan ?? $surat->penandatangan;
            $suratSignerAssignment = $canonicalSuratSigner?->assignment ?? $surat->penandatanganAssignment ?? $suratSignerKaryawan?->activeAssignment ?? null;

            $suratPenandatanganNama = trim((string) (
                data_get($canonicalSuratSigner?->assignment_snapshot, 'nama_karyawan')
                ?: data_get($canonicalSuratSigner?->assignment_snapshot, 'karyawan_nama_snapshot')
                ?: $suratSignerKaryawan?->nama_karyawan
                ?: ''
            ));

            $suratPenandatanganJabatan = trim((string) (
                data_get($canonicalSuratSigner?->assignment_snapshot, 'display_label')
                ?: $canonicalSuratSigner?->assignment?->displayJabatanLabel()
                ?: ($suratSignerKaryawan
                    ? \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                        karyawan: $suratSignerKaryawan,
                        assignment: $suratSignerAssignment,
                        referenceDate: $suratRefDate
                    )
                    : '')
                ?: $suratSignerKaryawan?->jabatan?->nama_jabatan
                ?: ''
            ));

            $suratPenandatanganLabel = $suratPenandatanganJabatan ?: $suratPenandatanganNama;
            if ($suratPenandatanganNama === '' && $suratPenandatanganJabatan === '') {
                $suratPenandatanganNama = trim((string) ($surat->penandatangan?->nama_karyawan ?? '-'));
            }
            $normalizedFormat = trim((string) ($surat->format_surat ?? ''));
            $isExternal = in_array(
                $normalizedFormat,
                ['external', 'Surat kepada External', 'Surat kepada Eksternal'],
                true,
            );
            $isInternal = in_array($normalizedFormat, ['internal', 'Surat kepada Internal'], true);
            $normalizePdfLocation = static function (?string $value): string {
                $value = trim((string) $value);

                if ($value === '') {
                    return '';
                }

                $normalized = preg_replace('/\s+/u', ' ', mb_strtolower($value)) ?? '';

                return in_array($normalized, ['di tempat', 'ditempat'], true) ? '' : $value;
            };

            $lokasiText = $normalizePdfLocation($surat->lokasi ?? '');
            if ($lokasiText === '') {
                $lokasiText = $normalizePdfLocation($surat->kota_tujuan ?? '');
            }

            $officialTanggalSurat = \App\Support\SuratKeluarOfficialDate::resolveOfficialTanggalSurat($surat);
            $isExternalReadyForPrint = $isExternal && in_array($workflowStatus, [\App\Models\SuratKeluar::STATUS_MENUNGGU_TTD, \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD_ASLI], true) && filled($surat->nomor_surat ?? null) && ($surat->nomor_surat ?? '') !== 'DRAFT';
            $shouldShowOfficialTanggal = ($isFinal || $isExternalReadyForPrint) && $officialTanggalSurat !== null;
            $showExternalTanggal = $isExternal && $shouldShowOfficialTanggal;
            $bulanIndonesia = [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember',
            ];

            $formattedLokasiTanggal = '';

            if ($shouldShowOfficialTanggal) {
                $tanggalSurat = $officialTanggalSurat;
                $formattedTanggal = sprintf(
                    '%d %s %d',
                    (int) $tanggalSurat->format('d'),
                    $bulanIndonesia[(int) $tanggalSurat->format('n')] ?? $tanggalSurat->format('F'),
                    (int) $tanggalSurat->format('Y'),
                );

                $formattedLokasiTanggal =
                    $lokasiText !== '' ? $lokasiText . ', ' . $formattedTanggal : $formattedTanggal;
            }

            $tembusanCanonicalSource = collect($surat->documentRecipients ?? [])
                ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_TEMBUSAN)
                ->sortBy('sequence')
                ->values();

            $tembusanInternalSource = $tembusanCanonicalSource->isNotEmpty()
                ? $tembusanCanonicalSource
                : collect($surat->tembusanSuratKeluar ?? []);

            if ($tembusanInternalSource->isEmpty()) {
                $tembusanInternalSource = collect($surat->tembusanKaryawan ?? []);
            }

            $tembusanInternalSortedRows = $uniquePdfRows(
                $tembusanInternalSource
                    ->map(function ($tembusan) use ($rankPdfSuratKeluar, $suratRefDate) {
                        if ($tembusan instanceof \App\Models\DocumentRecipient) {
                            $karyawan = $tembusan->assignment?->karyawan;
                            $jabatan = $tembusan->display_label ?: ($tembusan->assignment?->displayJabatanLabel() ?: ($karyawan?->jabatan?->nama_jabatan ?? ''));
                            $nama = $karyawan?->nama_karyawan ?? ($tembusan->manual_label ?? '');
                            if ($tembusan->recipient_type === 'manual' || (! $tembusan->assignment_id && ! $karyawan)) {
                                $label = trim((string) ($tembusan->manual_label ?? $tembusan->display_label ?? $nama));
                            } else {
                                // Tembusan internal: hanya assignment jabatan tanpa nama karyawan
                                $label = trim((string) ($jabatan ?: ($nama ?: ($tembusan->manual_label ?? '-'))));
                            }
                        } else {
                            $karyawan = $tembusan->karyawan ?? $tembusan;
                            $jabatan = $karyawan instanceof \App\Models\Karyawan
                                ? \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                    karyawan: $karyawan,
                                    assignment: $tembusan->assignment ?? $karyawan->activeAssignment ?? null,
                                    snapshotLabel: $tembusan->display_label ?? null,
                                    referenceDate: $suratRefDate
                                )
                                : trim((string) ($karyawan?->jabatan?->nama_jabatan ?? ''));
                            $nama = trim((string) ($karyawan?->nama_karyawan ?? ''));
                            // Tembusan internal: hanya assignment jabatan tanpa nama karyawan
                            $label = $jabatan !== '' ? $jabatan : $nama;
                        }

                        // Bersihkan nama karyawan jika masih terbawa di label jabatan tembusan internal
                        if (! empty($nama) && $label !== $nama) {
                            $label = trim((string) preg_replace('/\s*-\s*' . preg_quote($nama, '/') . '$/i', '', $label));
                        }

                        return [
                            'label' => $label,
                            'rank' => $rankPdfSuratKeluar($label),
                            'jabatan' => strtolower($jabatan),
                            'nama' => strtolower($nama),
                        ];
                    })
                    ->filter(static fn(array $row): bool => trim((string) $row['label']) !== '')
            );

            $cleanLeadingNumberPdf = static fn(string $item): string => trim(preg_replace('/^\d+[\.\)]\s*/', '', trim($item)));

            $splitCustomLinesPdf = static function (?string $raw) use ($cleanLeadingNumberPdf, $normalizePdfText): \Illuminate\Support\Collection {
                if ($raw === null || trim($raw) === '') {
                    return collect();
                }
                $normalized = str_replace(['\r\n', '\n', '\r'], "\n", $raw);
                $lines = preg_split('/\r\n|\r|\n/', $normalized) ?: [];
                return collect($lines)
                    ->map(static fn(string $row): string => $cleanLeadingNumberPdf($row))
                    ->filter(static fn(string $row): bool => $row !== '')
                    ->unique($normalizePdfText)
                    ->values();
            };

            $tembusanExternalRows = $splitCustomLinesPdf((string) ($surat->tembusan_eksternal ?? ''));

            $tembusanInternalCustomRows = $splitCustomLinesPdf((string) ($surat->tembusan_internal ?? ''))
                ->map(function (string $label) use ($rankPdfSuratKeluar) {
                    $rank = $rankPdfSuratKeluar($label);
                    return [
                        'label' => $label,
                        'rank' => $rank,
                        'jabatan' => strtolower($label),
                        'nama' => strtolower($label),
                    ];
                })
                ->values();

            if ($tembusanCanonicalSource->isNotEmpty()) {
                $tembusanAllInternalSorted = $uniquePdfRows(
                    $tembusanInternalSortedRows
                        ->concat($tembusanInternalCustomRows)
                )->pluck('label')->map(static fn($lbl) => $cleanLeadingNumberPdf((string) $lbl))->values();
            } else {
                $tembusanAllInternalSorted = $sortPdfSuratKeluarItems(
                    $uniquePdfRows(
                        $tembusanInternalSortedRows
                            ->concat($tembusanInternalCustomRows)
                    )
                )->pluck('label')->map(static fn($lbl) => $cleanLeadingNumberPdf((string) $lbl))->values();
            }

            $tujuanCanonicalSource = collect($surat->documentRecipients ?? [])
                ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
                ->sortBy('sequence')
                ->values();

            $tujuanPenerimaRows = collect($surat->penerima ?? []);
            $tujuanRowsFinal = collect();

            $rawPdfTujuan = (string) ($surat->tujuan_surat ?? '');
            $splitPdfTujuan = preg_split('/\r\n|\r|\n|(?<=[^0-9]),\s*(?=[0-9]+\.\s*)/', $rawPdfTujuan) ?: [];

            $parsedTujuanSuratRows = collect($splitPdfTujuan)
                ->map(static fn(string $row): string => $cleanLeadingNumberPdf($row))
                ->filter(static fn(string $row): bool => $row !== '')
                ->unique($normalizePdfText)
                ->map(function (string $label) use ($rankPdfSuratKeluar, $isInternal) {
                    return [
                        'label' => $label,
                        'rank' => $isInternal ? $rankPdfSuratKeluar($label) : 999,
                        'jabatan' => '',
                        'nama' => strtolower($label),
                    ];
                })
                ->values();

            if ($tujuanCanonicalSource->isNotEmpty()) {
                $tujuanRowsFinal = $uniquePdfRows(
                    $tujuanCanonicalSource->map(function ($docRec) use ($resolvePdfInternalJabatanLabel, $suratRefDate, $rankPdfSuratKeluar, $isInternal) {
                        $karyawan = $docRec->assignment?->karyawan;
                        $jabatan = $docRec->display_label ?: ($docRec->assignment?->displayJabatanLabel() ?: ($karyawan?->jabatan?->nama_jabatan ?? ''));
                        $nama = $karyawan?->nama_karyawan ?? ($docRec->manual_label ?? '');

                        if ($docRec->recipient_type === 'manual' || (! $docRec->assignment_id && ! $karyawan)) {
                            $label = trim((string) ($docRec->manual_label ?? $docRec->display_label ?? $nama));
                        } elseif ($isInternal) {
                            $label = $resolvePdfInternalJabatanLabel($jabatan, $docRec->manual_label ?: $nama);
                        } else {
                            $label = trim(($jabatan ? $jabatan . ($nama && $nama !== $jabatan ? ' - ' . $nama : '') : $nama) ?: ($docRec->manual_label ?? '-'));
                        }

                        return [
                            'label' => $label,
                            'rank' => $rankPdfSuratKeluar($label),
                            'jabatan' => strtolower($jabatan),
                            'nama' => strtolower($nama),
                        ];
                    })
                )->values();
            } elseif ($tujuanPenerimaRows->isNotEmpty()) {
                $tujuanRowsFinal = $uniquePdfRows(
                    $tujuanPenerimaRows->map(function ($tujuan) use ($resolvePdfInternalJabatanLabel, $suratRefDate, $rankPdfSuratKeluar, $isInternal) {
                        $jenisPenerima = trim((string) ($tujuan->jenis_penerima ?? ''));
                        if ($jenisPenerima === 'internal') {
                            $karyawan = $tujuan->karyawan ?? null;
                            $jabatan = $karyawan
                                ? \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                    karyawan: $karyawan,
                                    assignment: $tujuan->assignment ?? $karyawan->activeAssignment ?? null,
                                    snapshotLabel: $tujuan->display_label ?? null,
                                    referenceDate: $suratRefDate
                                )
                                : trim((string) ($tujuan->karyawan?->jabatan?->nama_jabatan ?? ''));
                            $nama = trim((string) ($tujuan->karyawan?->nama_karyawan ?? $tujuan->nama_penerima ?? ''));
                            $label = $isInternal
                                ? $resolvePdfInternalJabatanLabel($jabatan, trim((string) ($tujuan->nama_penerima ?? $nama)))
                                : trim(($jabatan ? $jabatan . ($nama && $nama !== $jabatan ? ' - ' . $nama : '') : $nama) ?: ($tujuan->nama_penerima ?? '-'));
                        } else {
                            $label = trim((string) ($tujuan->nama_penerima ?? ''));
                        }

                        return [
                            'label' => $label,
                            'rank' => $rankPdfSuratKeluar($label),
                            'jabatan' => '',
                            'nama' => strtolower($label),
                        ];
                    })
                )->values();
            } elseif ($parsedTujuanSuratRows->isNotEmpty()) {
                $tujuanRowsFinal = $uniquePdfRows($parsedTujuanSuratRows)->values();
            }

            if ($tujuanRowsFinal->count() > 1) {
                $tujuanRowsFinal = $tujuanRowsFinal->map(function (array $row, int $idx) use ($cleanLeadingNumberPdf): array {
                    $cleaned = $cleanLeadingNumberPdf((string) ($row['label'] ?? ''));
                    $row['label'] = ($idx + 1) . '. ' . $cleaned;
                    return $row;
                })->values();
            }

            if ($tujuanRowsFinal->isEmpty()) {
                $tujuanRowsFinal = collect([
                    [
                        'label' => '-',
                        'rank' => 0,
                        'jabatan' => '',
                        'nama' => '',
                    ],
                ]);
            }

            $externalAddressLines = collect([
                trim((string) ($surat->nama_tempat_tujuan ?? '')),
                trim((string) ($surat->alamat_tujuan ?? '')),
            ])
                ->filter(static fn(string $row): bool => $row !== '')
                ->values();

            $externalKotaTujuan = trim((string) ($surat->kota_tujuan ?? ''));

            if ($externalKotaTujuan !== '') {
                $externalAddressLines->push($externalKotaTujuan);
            } elseif ($isExternal) {
                $externalAddressLines->push('di Tempat');
            }
        @endphp

        @if ($isExternal && $showExternalTanggal && $formattedLokasiTanggal !== '')
            <div style="text-align: right; margin-bottom: 0;">
                {{ $formattedLokasiTanggal }}
            </div>
        @endif

        <!-- BLOK NOMOR -->
        <div class="kop-blok {{ $isExternal ? 'kop-blok-external' : ($isInternal ? 'kop-blok-internal' : '') }}">
            <table>
                <tr>
                    <td class="kop-label">Nomor</td>
                    <td class="kop-separator">:</td>
                    <td class="kop-value">{{ $surat->nomor_surat ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="kop-label">Lampiran</td>
                    <td class="kop-separator">:</td>
                    <td class="kop-value">{{ $surat->lampiran ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="kop-label" style="font-weight: bold;">Perihal</td>
                    <td class="kop-separator">:</td>
                    <td class="kop-value kop-value-perihal"><strong>{{ $surat->perihal ?? '-' }}</strong></td>
                </tr>
            </table>

            <div style="margin-top: 12px; line-height: 1.55; font-size: 11pt;">
                Kepada Yth.<br>
                @foreach ($tujuanRowsFinal as $tujuanRow)
                    <strong>{{ $tujuanRow['label'] }}</strong><br>
                @endforeach
                @if ($isInternal)
                    di Tempat<br>
                @endif
                @if ($isExternal && $externalAddressLines->isNotEmpty())
                    @foreach ($externalAddressLines as $addressLine)
                        {{ $addressLine }}<br>
                    @endforeach
                @elseif ($isExternal)
                    di Tempat
                @endif
            </div>
        </div>

        <div class="isi-surat">
            {!! $sanitizedIsiSurat !!}
        </div>

        <!-- TTD -->
        <section class="ttd-section">
            <div class="ttd-right">
                            @if ($isExternal)
                                <div class="ttd-label" style="margin-bottom: 10px;">
                                    Hormat kami,
                                </div>
                            @elseif ($shouldShowOfficialTanggal && $formattedLokasiTanggal !== '')
                                <div class="ttd-label">
                                    {{ $formattedLokasiTanggal }}
                                </div>
                            @endif

                            @if ($showQrSignatureArea)
                                @php
                                    $qrVerifikasiDokumen = $verificationQrDataUri;
                                @endphp

                                @if ($qrVerifikasiDokumen)
                                    <div class="ttd-qr">
                                        <img src="{{ $qrVerifikasiDokumen }}" alt="QR Verifikasi Dokumen">
                                    </div>
                                @else
                                    <div class="ttd-space"></div>
                                @endif
                            @else
                                <div class="ttd-space"></div>
                            @endif

                            @if ($suratPenandatanganNama !== '')
                                <div class="ttd-nama" style="{{ $isExternal ? 'margin-top: 0;' : '' }}">
                                    {{ $suratPenandatanganNama }}
                                </div>
                                @if ($suratPenandatanganJabatan !== '' && $suratPenandatanganJabatan !== $suratPenandatanganNama)
                                    <div class="ttd-jabatan">
                                        {{ $suratPenandatanganJabatan }}
                                    </div>
                                @endif
                            @else
                                <div class="ttd-nama" style="{{ $isExternal ? 'margin-top: 0;' : '' }}">
                                    {{ $suratPenandatanganLabel }}
                                </div>
                            @endif
            </div>
        </section>

        <section class="tembusan-section">
            <div class="tembusan-title">Tembusan Yth:</div>
            @php
                $tembusanRows = $isExternal
                    ? $tembusanExternalRows->concat($tembusanAllInternalSorted)->values()
                    : $tembusanAllInternalSorted;
            @endphp
            @if ($tembusanRows->isNotEmpty())
                <ol class="tembusan-list">
                    @foreach ($tembusanRows as $tembusanRow)
                        <li>{{ $tembusanRow }}</li>
                    @endforeach
                </ol>
            @else
                <div>-</div>
            @endif
        </section>
        @endif

    </main>

    {{--
    @php
    $disposisiRows = \App\Models\SuratMasuk::query()
    ->with([
    'disposisiSuratMasuk.pembuat.jabatan',
    'disposisiSuratMasuk.detail.kepada.jabatan',
    'disposisiSuratMasuk.detail.perintah',
    ])
    ->where('surat_keluar_id', $surat->id_surat_keluar)
    ->get()
    ->flatMap(function ($suratMasuk) {
    return $suratMasuk->disposisiSuratMasuk->flatMap(function ($disposisi) {
    return $disposisi->detail->map(function ($detail) use ($disposisi) {
    return [
    'dari' => $disposisi->pembuat?->jabatan?->nama_jabatan ?? '-',
    'kepada' => $detail->kepada?->jabatan?->nama_jabatan ?? '-',
    'instruksi' => $detail->perintah?->nama_perintah ?? '-',
    'tanggal' => optional($detail->tanggal)->format('d-m-Y') ?? '-',
    ];
    });
    });
    })
    ->values();
    @endphp

    <div class="lembar-disposisi">
        <h3 class="lembar-disposisi-title">LEMBAR DISPOSISI</h3>

        <div class="lembar-disposisi-info">
            Nomor Surat: {{ $surat->nomor_surat ?? '-' }}<br>
    Perihal: {{ $surat->perihal ?? '-' }}
    </div>

    <table class="lembar-disposisi-table">
        <thead>
            <tr style="background:#f2f2f2;">
                <th width="36">No</th>
                <th>Dari</th>
                <th>Kepada</th>
                <th>Instruksi</th>
                <th width="100">Tanggal</th>
            </tr>
        </thead>
        <tbody>
            @if ($disposisiRows->isNotEmpty())
            @foreach ($disposisiRows as $index => $row)
            <tr>
                <td style="text-align:center;">{{ $index + 1 }}</td>
                <td>{{ $row['dari'] }}</td>
                <td>{{ $row['kepada'] }}</td>
                <td>{{ $row['instruksi'] }}</td>
                <td style="text-align:center;">{{ $row['tanggal'] }}</td>
            </tr>
            @endforeach
            @else
            <tr>
                <td style="text-align:center;">-</td>
                <td>-</td>
                <td>-</td>
                <td>-</td>
                <td style="text-align:center;">-</td>
            </tr>
            @endif
        </tbody>
    </table>
    </div>
    --}}

    <script type="text/php">
        if (isset($pdf)) {
            $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
                $font = $fontMetrics->getFont('Helvetica', 'normal');
                $canvas->text(520, 820, "Halaman {$pageNumber}/{$pageCount}", $font, 9, [0, 0, 0]);
            });
        }
    </script>

</body>

</html>
