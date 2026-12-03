<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 20px 24px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #212529;
        }

        .header {
            margin-bottom: 14px;
        }

        .title {
            font-size: 16px;
            font-weight: 700;
            margin: 0 0 4px;
        }

        .subtitle {
            margin: 0;
            color: #6c757d;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #dee2e6;
            padding: 6px 8px;
            vertical-align: top;
            word-break: break-word;
        }

        th {
            background: #f8f9fa;
            font-weight: 700;
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .muted {
            color: #6c757d;
        }
    </style>
</head>

<body>
    <div class="header">
        <p class="title">Daftar Tembusan Surat Masuk</p>
        <p class="subtitle">Export data tembusan surat masuk sesuai akses pengguna aktif.</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 95px;">Tanggal Distribusi</th>
                <th style="width: 100px;">Nomor Agenda</th>
                <th style="width: 120px;">Nomor Surat</th>
                <th>Perihal</th>
                <th style="width: 160px;">Dari</th>
                <th style="width: 160px;">Kepada</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tembusanMasuk as $surat)
                <tr>
                    <td>{{ $surat->tanggal_distribusi_label ?? '-' }}</td>
                    <td>{{ $surat->nomor_agenda ?? '-' }}</td>
                    <td>{{ $surat->nomor_surat ?? '-' }}</td>
                    <td>{{ $surat->perihal ?? '-' }}</td>
                    <td>{{ $surat->pengirim_label ?? '-' }}</td>
                    <td>{{ $surat->tujuan_label ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td class="text-center muted" colspan="6">Tidak ada data tembusan surat masuk.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>
