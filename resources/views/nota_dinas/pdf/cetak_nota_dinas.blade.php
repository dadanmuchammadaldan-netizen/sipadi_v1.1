<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Nota Dinas PDF</title>

    {{-- CSS KHUSUS CETAK MEMO --}}
    <link rel="icon" type="image/png" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ public_path('App/css/cetak-memo.css') }}">
    <style>
        @page {
            margin: 1.6cm 2.0cm 2.2cm 2.5cm;
        }
        .memo-judul {
            font-size: 19pt !important;
        }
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
        .memo-cancelled-info {
            color: #7f0016;
            width: 220px;
            float: right;
            margin-top: 25px;
            margin-right: 24px;
            text-align: center;
            font-size: 8.5pt;
            line-height: 1.3;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .memo-cancelled-verification {
            margin-top: 3px;
            font-size: 7pt;
            color: #7f0016;
        }
        .memo-cancelled-qr-img {
            width: 72px;
            height: 72px;
            display: block;
            margin: 0 auto;
        }
        .memo-cancelled-status {
            font-weight: bold;
            margin-top: 7px;
        }
        .memo-cancelled-meta {
            margin-top: 2px;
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
    $formatTanggalIndonesia = function ($tanggal, string $format = 'd F Y') use ($bulanIndonesia) {
        if (blank($tanggal)) {
            return '-';
        }

        $formatted = \Illuminate\Support\Carbon::parse($tanggal)->format($format);

        return strtr($formatted, $bulanIndonesia);
    };
    $printedAt = $formatTanggalIndonesia(now(), 'd F Y H:i');
    $isCancelledFinal = in_array((string) ($memo->status_memo ?? ''), [\App\Models\Memo::STATUS_FINAL_DIBATALKAN, 'dibatalkan'], true);
    $isCancelledBatal = in_array((string) ($memo->status_memo ?? ''), [\App\Models\Memo::STATUS_BATAL, 'batal'], true);
    $isDocumentCancelled = $isCancelledFinal || $isCancelledBatal;
    $isMemoFinal = in_array((string) ($memo->status_memo ?? ''), [
        \App\Models\Memo::STATUS_SELESAI,
        \App\Models\Memo::STATUS_FINAL_DIBATALKAN,
    ], true);
    $tanggalMemoResmi = $isMemoFinal
        ? $formatTanggalIndonesia($memo->tanggal_memo ?? null)
        : '-';
    $verificationQrDataUri = in_array((string) ($memo->status_memo ?? ''), [
        \App\Models\Memo::STATUS_SELESAI,
        \App\Models\Memo::STATUS_FINAL_DIBATALKAN,
    ], true)
        ? \App\Services\DocumentVerificationQrService::dataUri(\Illuminate\Support\Facades\URL::signedRoute('verifikasi.dokumen-final', [
            'jenis' => 'nota-dinas',
            'id' => $memo->id_memo,
        ]))
        : null;
    $nomorMemoCetak = (in_array((string) ($memo->status_memo ?? ''), ['selesai', \App\Models\Memo::STATUS_FINAL_DIBATALKAN], true) && ($memo->nomor_memo ?? null))
        ? $memo->nomor_memo
        : (($memo->nomor_urut ?? null)
            ? \App\Services\NotaDinas\PreviewNomorNotaDinas::makeForNotaDinas($memo)
            : 'DRAFT');
    $lampiranText = $memo->getAttribute('lampiran') ?? null;

    if (is_array($lampiranText) || is_object($lampiranText)) {
        $lampiranText = null;
    }

    if (is_string($lampiranText)) {
        $trimmedLampiran = trim($lampiranText);

        if ($trimmedLampiran !== '' && in_array(substr($trimmedLampiran, 0, 1), ['[', '{'], true)) {
            json_decode($trimmedLampiran, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                $lampiranText = null;
            }
        }
    }

    $lampiranCetak = trim((string) ($lampiranText ?? ''));
    if ($lampiranCetak === '' || in_array($lampiranCetak, ['*', '-', '--', 'null'], true)) {
        $lampiranCetak = '-';
    }

    $assignmentPresenter = app(\App\Support\Surat\SuratDocumentPresenter::class);
    $documentRecipients = $memo->relationLoaded('documentRecipients')
        ? $memo->documentRecipients
        : collect();
    $documentActors = $memo->relationLoaded('documentActors')
        ? $memo->documentActors
        : collect();
    $canonicalKepada = $documentRecipients
        ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
        ->sortBy('sequence')
        ->values();
    $canonicalTembusan = $documentRecipients
        ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_TEMBUSAN)
        ->sortBy('sequence')
        ->values();
    $legacyKepada = \App\Support\JabatanOrder::sortKaryawanCollection(
        $memo->penerima->where('tipe', 'kepada')->values(),
        function ($p): array {
            return [
                'jabatan' => $p->karyawan?->jabatan?->nama_jabatan ?? $p->nama_custom ?? '',
                'nama' => $p->karyawan?->nama_karyawan ?? $p->nama_custom ?? '',
            ];
        }
    );
    $memoCustomRaw = trim((string) ($memo->kepada_custom ?? ''));
    $customKepadaList = collect();
    if ($memoCustomRaw !== '' && $memoCustomRaw !== '-') {
        $customItems = preg_split('/[\r\n,;]+/', $memoCustomRaw) ?: [];
        foreach ($customItems as $item) {
            $cLabel = trim((string) $item);
            if ($cLabel !== '' && $cLabel !== '-') {
                $customKepadaList->push($cLabel);
            }
        }
    }
    $canonicalSigner = $documentActors->firstWhere('actor_role', \App\Models\DocumentActor::ROLE_SIGNER);
    $formatDocumentRecipient = static function ($recipient) use ($assignmentPresenter): string {
        return trim((string) $assignmentPresenter->assignmentDisplayLabel(
            $recipient->display_label,
            $recipient->assignment_snapshot,
            $recipient->manual_label ?: $recipient->assignment?->displayJabatanLabel()
        )) ?: '-';
    };
    $formatDocumentActor = static function ($actor) use ($assignmentPresenter): string {
        return trim((string) $assignmentPresenter->assignmentDisplayLabel(
            $actor->display_label,
            $actor->assignment_snapshot,
            $actor->assignment?->displayJabatanLabel()
        )) ?: '-';
    };
    $refDateCetak = $memo->tanggal_memo ?? $memo->created_at;
    $signerKaryawan = $memo->penandatanganKaryawan ?? $memo->penandatangan?->karyawan;
    $signerAssignment = $memo->penandatanganAssignment ?? $memo->penandatangan?->assignment;

    $signerLabel = $canonicalSigner
        ? $formatDocumentActor($canonicalSigner)
        : \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
            karyawan: $signerKaryawan,
            assignment: $signerAssignment,
            snapshotLabel: $memo->penandatangan_jabatan_snapshot ?? null,
            referenceDate: $refDateCetak
        );
    $signerName = $canonicalSigner
        ? trim((string) (
            data_get($canonicalSigner->assignment_snapshot, 'karyawan_nama_snapshot')
            ?: data_get($canonicalSigner->assignment_snapshot, 'nama_karyawan')
            ?: $canonicalSigner->assignment?->karyawan?->nama_karyawan
            ?: $memo->penandatanganKaryawan?->nama_karyawan
            ?: ''
        ))
        : trim((string) ($memo->penandatanganKaryawan?->nama_karyawan ?? ''));
    $signerJabatan = $signerLabel;
    if ($signerName === '' && $signerJabatan === '') {
        $signerName = '-';
    }
    @endphp

    {{-- ================= JUDUL ================= --}}
    <div class="memo-judul-wrapper">
        <span class="memo-judul">NOTA DINAS</span>
    </div>

    {{-- ================= NOMOR MEMO ================= --}}
    <div class="memo-nomor">
        <b>{{ $nomorMemoCetak ?: '-' }}</b>
    </div>

    {{-- ================= WATERMARK STATUS ================= --}}
    @if ($isDocumentCancelled)
    <div class="memo-cancelled-watermark">DIBATALKAN</div>
    @elseif (($memo->status_memo ?? null) !== 'selesai')
    <div class="memo-watermark">DRAFT</div>
    @endif


    {{-- ================= INFORMASI MEMO ================= --}}
    <table class="memo-meta">
        <tr>
            <td class="memo-label" style="font-weight: normal;">Kepada Yth</td>
            <td class="memo-titik">:</td>
            <td>
                @php
                    $allKepadaRows = collect();
                    if ($canonicalKepada->isNotEmpty() && $canonicalKepada->count() >= $legacyKepada->count()) {
                        foreach ($canonicalKepada as $recipient) {
                            $allKepadaRows->push($formatDocumentRecipient($recipient));
                        }
                    } else {
                        foreach ($legacyKepada as $p) {
                            $label = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                karyawan: $p->karyawan,
                                assignment: $p->assignment ?? null,
                                snapshotLabel: $p->nama_custom ?? null,
                                referenceDate: $refDateCetak
                            );
                            if ($label !== '' && $label !== '-') {
                                $allKepadaRows->push($label);
                            }
                        }
                    }
                    foreach ($customKepadaList as $cLabel) {
                        $cLower = mb_strtolower(trim($cLabel));
                        $exists = $allKepadaRows->contains(fn($item) => mb_strtolower(trim($item)) === $cLower);
                        if (! $exists) {
                            $allKepadaRows->push($cLabel);
                        }
                    }
                @endphp
                @if ($allKepadaRows->isNotEmpty())
                    @foreach ($allKepadaRows as $rowKepada)
                        {{ $rowKepada }}<br>
                    @endforeach
                @else
                    -<br>
                @endif
            </td>
        </tr>

        <tr>
            <td class="memo-label">Dari</td>
            <td class="memo-titik">:</td>
            <td>
                {{ $signerLabel }}
            </td>
        </tr>

        {{--
        <tr>
            <td class="memo-label">Tembusan Yth</td>
            <td class="memo-titik">:</td>
            <td>
                @forelse($memo->penerima->where('tipe','tembusan') as $t)
                {{ $t->karyawan?->jabatan?->nama_jabatan ?? '-' }}<br>
                @empty
                -
                @endforelse
            </td>
        </tr>
        --}}

        <tr>
            <td class="memo-label">Tanggal</td>
            <td class="memo-titik">:</td>
            <td>{{ $tanggalMemoResmi }}</td>
        </tr>

        <tr>
            <td class="memo-label">Lampiran</td>
            <td class="memo-titik">:</td>
            <td>{{ $lampiranCetak }}</td>
        </tr>

        <tr>
            <td class="memo-label" style="font-weight: bold;">Perihal</td>
            <td class="memo-titik">:</td>
            <td style="font-weight: bold;">{{ ($memo->perihal ?? null) ?: '-' }}</td>
        </tr>
    </table>

    <hr class="memo-line">

    {{-- ================= ISI MEMO ================= --}}
    <div class="memo-isi">
        {!! \App\Services\MemoHtmlSanitizer::optimizeForDisplay($memo->isi_memo) !!}
    </div>

    {{-- ================= TANDA TANGAN ================= --}}
    <div class="memo-ttd-wrapper">

        <div class="memo-ttd-label">
            Hormat Kami,
        </div>

        @if (in_array((string) ($memo->status_memo ?? ''), ['selesai', \App\Models\Memo::STATUS_FINAL_DIBATALKAN], true))
        @if ($verificationQrDataUri)
        <div class="memo-qr">
            <img src="{{ $verificationQrDataUri }}" class="memo-qr-img" alt="QR Verifikasi Dokumen">
        </div>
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
        @else
        <div class="memo-ttd-pending">
            (Menunggu Persetujuan)
        </div>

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
        @endif

    </div>

    @if ($isDocumentCancelled)
    <div class="memo-cancelled-info">
        @if ($verificationQrDataUri)
        <img src="{{ $verificationQrDataUri }}" class="memo-cancelled-qr-img" alt="QR Verifikasi Dokumen">
        <div class="memo-cancelled-verification">Verifikasi status dokumen</div>
        @endif
        <div class="memo-cancelled-status">DIBATALKAN</div>
        @php
            $pembatalMemoActor = $memo->pembatalFinal ?? ($memo->dibatalkan_oleh ? \App\Models\Karyawan::find($memo->dibatalkan_oleh) : null);
        @endphp
        <div class="memo-cancelled-meta">Dibatalkan oleh: {{ $pembatalMemoActor?->nama_karyawan ?? '-' }}</div>
        <div class="memo-cancelled-meta">Pada tanggal: {{ $memo->dibatalkan_pada?->format('d-m-Y H:i') ?? '-' }}</div>
        @if ($memo->alasan_pembatalan ?? $memo->alasan_batal)
        <div class="memo-cancelled-meta">Alasan: {{ $memo->alasan_pembatalan ?? $memo->alasan_batal }}</div>
        @endif
    </div>
    @endif

    @if ($canonicalTembusan->isNotEmpty() || $memo->tembusanMemo->isNotEmpty())
    <div class="memo-tembusan-wrapper">
        <div class="memo-tembusan-title">Tembusan Yth.:</div>
        @if ($canonicalTembusan->isNotEmpty())
        @foreach ($canonicalTembusan as $index => $tembusan)
        <div>
            {{ $index + 1 }}. {{ $formatDocumentRecipient($tembusan) }}
        </div>
        @endforeach
        @else
        @foreach (\App\Support\JabatanOrder::sortKaryawanCollection($memo->tembusanMemo->values(), function ($tembusan) use ($memo): array {
            $label = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $tembusan->karyawan,
                assignment: $tembusan->assignment ?? null,
                referenceDate: $memo->tanggal_memo ?? $memo->created_at
            );
            return [
                'jabatan' => $label,
                'nama' => $tembusan->karyawan?->nama_karyawan ?? '',
            ];
        }) as $index => $tembusan)
        @php
            $tembusanLabel = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $tembusan->karyawan,
                assignment: $tembusan->assignment ?? null,
                referenceDate: $memo->tanggal_memo ?? $memo->created_at
            );
        @endphp
        <div>
            {{ $index + 1 }}.
            @if ($tembusanLabel !== '' && $tembusanLabel !== '-')
            {{ $tembusanLabel }}
            @endif
        </div>
        @endforeach
        @endif
    </div>
    @endif


    {{-- ================= HALAMAN DISPOSISI ================= --}}
    {{--
    <div style="page-break-before: always;"></div>

    <h3 class="memo-disposisi-header">
        LEMBAR DISPOSISI
    </h3>

    <div class="memo-disposisi-info">
        Memo:
        {{ $nomorMemoCetak }}<br>
    <span style="font-weight:400;">
        Perihal: {{ $memo->perihal }}
    </span>
    </div>

    <table width="100%" border="1" cellpadding="6" cellspacing="0">
        <thead style="background:#f2f2f2;">
            <tr>
                <th width="30">No</th>
                <th>Dari</th>
                <th>Kepada</th>
                <th>Instruksi</th>
                <th>Tanggal</th>
            </tr>
        </thead>
        <tbody>
            @if ($memo->status_memo === 'selesai' && $memo->disposisiDetail->count())
            @foreach ($memo->disposisiDetail as $i => $d)
            <tr>
                <td align="center">{{ $i + 1 }}</td>
                <td>{{ $d->dari?->jabatan?->nama_jabatan ?? '-' }}</td>
                <td>{{ $d->kepada?->jabatan?->nama_jabatan ?? '-' }}</td>
                <td>{{ $d->perintah?->nama_perintah ?? '-' }}</td>
                <td align="center">
                    {{ $formatTanggalIndonesia($d->tanggal ?? $memo->tanggal_memo ?? null, 'd-m-Y') }}
                </td>
            </tr>
            @endforeach
            @else
            <tr>
                <td align="center">-</td>
                <td>-</td>
                <td>-</td>
                <td>-</td>
                <td align="center">-</td>
            </tr>
            @endif
        </tbody>
    </table>
    --}}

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
