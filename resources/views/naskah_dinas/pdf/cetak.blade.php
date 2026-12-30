<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>{{ $dokumen->kodeNaskah?->nama_kodenaskah ?? 'Nota Dinas' }} PDF</title>

    {{-- CSS KHUSUS CETAK MEMO / NOTA DINAS (ADOPSI SSOT MEMORANDUM) --}}
    <link rel="icon" type="image/png" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ public_path('App/css/cetak-memo.css') }}">
    <style>
        .memo-cancelled-watermark {
            position: fixed;
            top: 42%;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 54pt;
            font-weight: 700;
            color: rgba(180, 0, 0, 0.18);
            transform: rotate(-28deg);
            z-index: 0;
        }
        .memo-ttd-wrapper {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .memo-tembusan-wrapper {
            clear: both !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .memo-nama-ttd {
            font-weight: bold !important;
            font-size: 11pt !important;
            text-decoration: underline;
            margin-top: 5px;
            text-align: center;
            line-height: 1.35;
        }
        .memo-jabatan-ttd {
            font-weight: normal !important;
            font-size: 11pt !important;
            margin-top: 2px;
            text-align: center;
            line-height: 1.35;
            color: #000;
        }
        .ttd-bast {
            width: 100%;
            border-collapse: collapse;
            margin-top: 28px;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .ttd-bast td {
            width: 50%;
            vertical-align: top;
            text-align: center;
        }
        .ttd-bast-space {
            height: 68px;
        }
    </style>
</head>

<body>
    @php
        $bulanIndonesia = [
            'January' => 'Januari',
            'February' => 'Februari',
            'March' => 'Maret',
            'April' => 'April',
            'May' => 'Mei',
            'June' => 'Juni',
            'July' => 'Juli',
            'August' => 'Agustus',
            'September' => 'September',
            'October' => 'Oktober',
            'November' => 'November',
            'December' => 'Desember',
        ];
        $formatTanggalIndonesia = static function ($tanggal, string $format = 'd F Y') use ($bulanIndonesia): string {
            if (blank($tanggal)) {
                return '-';
            }
            $formatted = \Illuminate\Support\Carbon::parse($tanggal)->format($format);

            return strtr($formatted, $bulanIndonesia);
        };

        $printedAt = $formatTanggalIndonesia(now(), 'd F Y H:i');
        $kode = strtoupper((string) ($dokumen->kodeNaskah?->kode_naskah ?? 'ND'));
        $isBast = in_array($kode, ['BAST', 'BA'], true);
        $judul = strtoupper((string) ($dokumen->kodeNaskah?->nama_kodenaskah ?? 'NOTA DINAS'));

        $statusVal = (string) ($dokumen->status ?? '');
        $isFinal = $statusVal === \App\Models\DokumenNaskah\DokumenNaskah::STATUS_SELESAI;
        $isCancelled = $statusVal === \App\Models\DokumenNaskah\DokumenNaskah::STATUS_BATAL;

        $nomorCetak = ($isFinal && ! empty($dokumen->nomor_dokumen))
            ? $dokumen->nomor_dokumen
            : 'DRAFT';

        $tanggalResmi = ($isFinal || $dokumen->is_backdate)
            ? $formatTanggalIndonesia($dokumen->tanggal_dokumen ?? null)
            : '-';

        $lampiranCount = $dokumen->files
            ? $dokumen->files->where('jenis', \App\Models\DokumenNaskah\DokumenNaskahFile::JENIS_LAMPIRAN)->count()
            : 0;
        $lampiranCetak = filled($dokumen->lampiran ?? null)
            ? trim((string) $dokumen->lampiran)
            : ($lampiranCount > 0 ? ($lampiranCount . ' berkas') : '-');

        $signerJabatan = trim((string) ($dokumen->penandatanganAssignment?->displayJabatanLabel() ?? ''));
        $signerName = trim((string) ($dokumen->penandatangan?->nama_karyawan ?? ''));
        $signerLabel = $signerJabatan !== '' ? $signerJabatan : ($signerName !== '' ? $signerName : '-');

        $kepadaList = $dokumen->penerima->where('tipe', 'kepada')->values();
        $tembusanList = $dokumen->penerima->where('tipe', 'tembusan')->values();
    @endphp

    {{-- ================= JUDUL ================= --}}
    <div class="memo-judul-wrapper">
        <span class="memo-judul">{{ $judul }}</span>
    </div>

    {{-- ================= NOMOR ================= --}}
    <div class="memo-nomor">
        <b>{{ $nomorCetak }}</b>
    </div>

    {{-- ================= WATERMARK STATUS ================= --}}
    @if ($isCancelled)
        <div class="memo-cancelled-watermark">DIBATALKAN</div>
    @elseif (! $isFinal)
        <div class="memo-watermark">DRAFT</div>
    @endif

    {{-- ================= INFORMASI ================= --}}
    @if (! $isBast)
        <table class="memo-meta">
            <tr>
                <td class="memo-label" style="font-weight: normal;">Kepada Yth</td>
                <td class="memo-titik">:</td>
                <td>
                    @forelse ($kepadaList as $p)
                        {{ $p->nama_custom ?: ($p->jabatan_snapshot ?: ($p->assignment?->displayJabatanLabel() ?? '-')) }}<br>
                    @empty
                        -<br>
                    @endforelse
                </td>
            </tr>
            <tr>
                <td class="memo-label">Dari</td>
                <td class="memo-titik">:</td>
                <td>{{ $signerLabel }}</td>
            </tr>
            <tr>
                <td class="memo-label">Tanggal</td>
                <td class="memo-titik">:</td>
                <td>{{ $tanggalResmi }}</td>
            </tr>
            <tr>
                <td class="memo-label">Lampiran</td>
                <td class="memo-titik">:</td>
                <td>{{ $lampiranCetak }}</td>
            </tr>
            <tr>
                <td class="memo-label" style="font-weight: bold;">Perihal</td>
                <td class="memo-titik">:</td>
                <td style="font-weight: bold;">{{ $dokumen->perihal ?: '-' }}</td>
            </tr>
        </table>
        <hr class="memo-line">
    @else
        <div style="text-align:center; font-weight:bold; margin-bottom:14px;">{{ $dokumen->perihal }}</div>
    @endif

    {{-- ================= ISI ================= --}}
    <div class="memo-isi">
        {!! \App\Services\DokumenNaskah\NaskahHtmlSanitizer::clean($dokumen->isi_dokumen) !!}
    </div>

    {{-- ================= TANDA TANGAN ================= --}}
    @if ($isBast)
        <table class="ttd-bast">
            <tr>
                <td>
                    <strong>PIHAK KEDUA</strong><br>
                    ....................................................
                    <div class="ttd-bast-space"></div>
                    (....................................................)<br>
                    Jabatan: ........................................
                </td>
                <td>
                    <strong>PIHAK PERTAMA</strong><br>
                    @if (! $isFinal)
                        <div class="memo-ttd-pending">(Menunggu Persetujuan)</div>
                    @else
                        <div class="ttd-bast-space"></div>
                    @endif
                    <div class="memo-nama-ttd">{{ $signerName !== '' ? $signerName : $signerLabel }}</div>
                    @if ($signerJabatan !== '' && $signerJabatan !== $signerName)
                        <div class="memo-jabatan-ttd">{{ $signerJabatan }}</div>
                    @endif
                </td>
            </tr>
        </table>
    @else
        <div class="memo-ttd-wrapper">
            <div class="memo-ttd-label">
                Hormat Kami,
            </div>

            @if (! $isFinal)
                <div class="memo-ttd-pending">
                    (Menunggu Persetujuan)
                </div>
            @else
                @php
                    $verifyUrl = \Illuminate\Support\Facades\URL::signedRoute('verifikasi.dokumen-final', [
                        'jenis' => 'nota-dinas',
                        'id' => $dokumen->id_dokumen,
                    ]);
                    $qrDataUri = null;
                    try {
                        $qrDataUri = \App\Services\DocumentVerificationQrService::dataUri($verifyUrl);
                    } catch (\Throwable) {
                        $qrDataUri = null;
                    }
                @endphp
                @if ($qrDataUri)
                    <div style="margin: 18px 0 12px 0; text-align: center;">
                        <a href="{{ $verifyUrl }}" target="_blank" style="text-decoration: none; display: inline-block;">
                            <img src="{{ $qrDataUri }}" alt="QR Verifikasi Dokumen" style="width: 78px; height: 78px; border: 0; display: block;">
                        </a>
                    </div>
                @else
                    <div style="height: 60px;"></div>
                @endif
            @endif

            @if ($signerName !== '')
                <div class="memo-nama-ttd">
                    {{ $signerName }}
                </div>
                @if ($signerJabatan !== '' && $signerJabatan !== $signerName)
                    <div class="memo-jabatan-ttd">
                        {{ $signerJabatan }}
                    </div>
                @endif
            @else
                <div class="memo-nama-ttd">
                    {{ $signerLabel }}
                </div>
            @endif
        </div>
    @endif

    {{-- ================= TEMBUSAN ================= --}}
    @if ($tembusanList->isNotEmpty())
        <div class="memo-tembusan-wrapper">
            <div class="memo-tembusan-title">Tembusan Yth.:</div>
            @foreach ($tembusanList as $index => $t)
                <div>
                    {{ $index + 1 }}. {{ $t->nama_custom ?: ($t->jabatan_snapshot ?: ($t->assignment?->displayJabatanLabel() ?? '-')) }}
                </div>
            @endforeach
        </div>
    @endif

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont('Poppins', 'normal');
            $size = 9;
            $y = $pdf->get_height() - 28;

            $pdf->page_text(40, $y, "Dicetak: {{ $printedAt }}", $font, $size);
            $pdf->page_text($pdf->get_width() - 140, $y, "Halaman {PAGE_NUM}/{PAGE_COUNT}", $font, $size);
        }
    </script>

</body>

</html>
