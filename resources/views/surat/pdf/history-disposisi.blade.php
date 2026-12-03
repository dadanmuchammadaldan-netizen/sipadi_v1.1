<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    @php
        $disposisiTitle = 'Riwayat Disposisi';
    @endphp
    <title>{{ $disposisiTitle }}</title>

    <style>
        @page {
            size: A4;
            margin: 2cm;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            line-height: 1.25;
        }

        .page-border {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            border: 1px solid #4a4a4a;
            z-index: 0;
        }

        .page {
            padding: 16px 18px;
            position: relative;
            z-index: 1;
        }

        .print-date {
            text-align: right;
            font-size: 9pt;
            margin: 0 0 6px;
        }

        .title {
            text-align: center;
            font-weight: bold;
            font-size: 14pt;
            margin: 0 0 2px;
        }

        .subtitle {
            text-align: center;
            font-size: 11pt;
            margin: 4px 0 0;
        }

        .substatus {
            text-align: left;
            font-size: 11pt;
            margin: 2px 0 0;
        }

        .document-meta {
            margin-top: 4px;
            font-size: 11pt;
            line-height: 1.25;
            text-align: left;
            margin-left: 0;
            margin-right: 0;
        }

        .document-meta-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }

        .document-meta-table td {
            padding: 1px 0;
            vertical-align: top;
        }

        .document-meta-label {
            width: 150px;
            white-space: nowrap;
        }

        .document-meta-separator {
            width: 12px;
            white-space: nowrap;
        }

        .document-meta-value {
            text-align: left;
            word-wrap: break-word;
            word-break: break-word;
        }

        .divider {
            border: none;
            border-top: 1.5px solid #000;
            margin: 7px 0 9px;
            margin-left: -18px;
            margin-right: -18px;
        }

        .block {
            padding: 10px 0;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .block+.block {
            border-top: 1.2px solid #000;
        }

        .row {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }

        .row td {
            vertical-align: top;
        }

        .label {
            font-weight: bold;
            width: 102px;
            padding-right: 4px;
        }

        .separator {
            width: 10px;
            padding-right: 4px;
        }

        .value {
            word-wrap: break-word;
            word-break: break-word;
            line-height: 1.5;
        }

        .muted {
            font-size: 10pt;
        }

        .empty {
            text-align: center;
            font-style: italic;
            margin-top: 25px;
        }
    </style>
</head>

<body>

    <div class="page-border"></div>

    <div class="page">
        <div class="print-date">
            printed date {{ now()->format('d-m-Y h:i:sa') }}
        </div>

        <h2 class="title">{{ $disposisiTitle }}</h2>
        <div class="document-meta">
            <table class="document-meta-table">
                <tr>
                    <td class="document-meta-label">Nomor Surat</td>
                    <td class="document-meta-separator">:</td>
                    <td class="document-meta-value">{{ $suratMasuk?->nomor_surat ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="document-meta-label">Perihal</td>
                    <td class="document-meta-separator">:</td>
                    <td class="document-meta-value">{{ $suratMasuk?->perihal ?? '-' }}</td>
                </tr>
            </table>
        </div>

        <hr class="divider">

        @if (($history ?? collect())->isEmpty())
        <div class="empty">Belum ada riwayat disposisi.</div>
        @else
        @foreach ($history as $index => $historyItem)
        @php
        $isTembusanHistory = $historyItem->getAttribute('history_type') === 'tembusan';
        $historyRead = $historyItem->status_detail === 'didisposisi' ? 'Belum Dilihat' : 'Sudah Dilihat';
        $historyDispositionDone =
            $historyItem->status_detail === 'didisposisi' ? 'Belum Disposisi' : 'Sudah Disposisi';
        $historyFrom = data_get($historyItem->disposisiSuratMasuk?->assignment_snapshot, 'display_label')
            ?: ($historyItem->disposisiSuratMasuk?->pembuat_jabatan_snapshot ?? '-');
        $historyTo = data_get($historyItem->kepada_assignment_snapshot, 'display_label')
            ?: ($historyItem->kepada_jabatan_snapshot ?? '-');
        $historyDate = optional($historyItem->tanggal)->format('d-m-Y')
            ?? optional($historyItem->created_at)->format('d-m-Y')
            ?? '-';
        @endphp
        <div class="block">
            <table class="row">
                <tr>
                    <td class="label">Dari</td>
                    <td class="separator">:</td>
                    <td class="value">{{ $historyFrom !== '' ? $historyFrom : '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Jenis Penerima</td>
                    <td class="separator">:</td>
                    <td class="value">{{ $isTembusanHistory ? 'Penerima Tembusan Disposisi' : 'Penerima Disposisi Masuk' }}</td>
                </tr>
                <tr>
                    <td class="label">{{ $isTembusanHistory ? 'Penerima Tembusan' : 'Kepada' }}</td>
                    <td class="separator">:</td>
                    <td class="value">
                        {{ $historyTo }}
                    </td>
                </tr>
                <tr>
                    <td class="label">Perintah</td>
                    <td class="separator">:</td>
                    <td class="value">{{ $historyItem->perintahLabelText() !== '' ? $historyItem->perintahLabelText() : '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Catatan</td>
                    <td class="separator">:</td>
                    <td class="value">{{ $historyItem->catatanDisposisiText() !== '' ? $historyItem->catatanDisposisiText() : '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Tanggal</td>
                    <td class="separator">:</td>
                    <td class="value">{{ $historyDate }}</td>
                </tr>
                <tr>
                    <td class="label">Status</td>
                    <td class="separator">:</td>
                    <td class="value">{{ $historyRead }} - {{ $historyDispositionDone }}</td>
                </tr>
                <tr>
                    <td class="label">Tanggapan</td>
                    <td class="separator">:</td>
                    <td class="value">{{ $historyItem->tanggapan ?: '-' }}</td>
                </tr>
            </table>
        </div>
        @endforeach
        @endif

    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $pdf->page_text(520, 820, "Halaman {PAGE_NUM}/{PAGE_COUNT}", null, 9, [0, 0, 0]);
        }
    </script>

</body>

</html>
