<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Memorandum Keluar</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #222;
        }

        h1 {
            font-size: 16px;
            margin: 0 0 12px;
        }

        .meta {
            margin-bottom: 12px;
            color: #666;
            font-size: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #d0d0d0;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f2f2f2;
            font-size: 10px;
        }
    </style>
</head>

<body>
    <h1>Memorandum Keluar</h1>
    <div class="meta">Dicetak pada {{ now()->format('d/m/Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th style="width: 90px;">Tanggal</th>
                <th style="width: 160px;">Nomor Memo</th>
                <th>Perihal</th>
                <th style="width: 180px;">Distribusi</th>
                <th style="width: 180px;">Penandatangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($memos as $memo)
                <tr>
                    <td>{{ filled($memo->tanggal_memo) ? \Carbon\Carbon::parse($memo->tanggal_memo)->format('d/m/Y') : '-' }}
                    </td>
                    <td>{{ $memo->nomor_memo ?? '-' }}</td>
                    <td>{{ $memo->perihal ?? '-' }}</td>
                    <td>
                        Penerima: {{ $memo->jumlah_penerima_utama ?? 0 }}<br>
                        Tembusan: {{ $memo->jumlah_tembusan ?? 0 }}
                        @if (($memo->penerima_utama_status_baca ?? null) !== null)
                            <br>
                            <span style="color: {{ $memo->penerima_utama_status_baca ? '#1d6f42' : '#c05621' }};">
                                {{ $memo->penerima_utama_status_baca ? 'Sudah dibaca penerima' : 'Belum dibaca penerima' }}
                            </span>
                        @endif
                    </td>
                    <td>
                        {{ $memo->penandatanganKaryawan->nama_karyawan ?? '-' }}
                        @if (!empty($memo->penandatanganKaryawan?->jabatan?->nama_jabatan))
                            <br>
                            <span style="color: #666;">{{ $memo->penandatanganKaryawan->jabatan->nama_jabatan }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #666;">Belum ada memorandum keluar</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>
