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
        <p class="title">Daftar Surat Masuk</p>
        <p class="subtitle">Export data surat masuk sesuai akses pengguna aktif.</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 80px;">Tgl Terima</th>
                <th style="width: 100px;">No. Agenda</th>
                <th style="width: 80px;">Tgl Surat</th>
                <th style="width: 120px;">Nomor Surat</th>
                <th style="width: 160px;">Pengirim</th>
                <th>Perihal</th>
                <th style="width: 140px;">Kepada</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($suratMasuk as $surat)
                <tr>
                    <td>
                        {{ $surat->tanggal_diterima ? \Illuminate\Support\Carbon::parse($surat->tanggal_diterima)->format('d/m/Y') : '-' }}
                    </td>
                    <td>{{ $surat->nomor_agenda ?? '-' }}</td>
                    <td>
                        {{ $surat->tanggal_surat ? \Illuminate\Support\Carbon::parse($surat->tanggal_surat)->format('d/m/Y') : '-' }}
                    </td>
                    <td>{{ $surat->nomor_surat ?? '-' }}</td>
                    <td>{{ $surat->pengirim ?? '-' }}</td>
                    <td>{{ $surat->perihal ?? '-' }}</td>
                    <td>
                        {{ data_get($surat->tujuan?->jabatan, 'alias_jabatan') ?: data_get($surat->tujuan?->jabatan, 'nama_jabatan') ?: '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="text-center muted" colspan="7">Tidak ada data surat masuk.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>
