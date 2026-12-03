<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Disposisi Memo Masuk</title>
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
    <h1>Disposisi Memo Masuk</h1>
    <div class="meta">Dicetak pada {{ now()->format('d/m/Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th style="width: 90px;">Tanggal</th>
                <th style="width: 160px;">Nomor Memo</th>
                <th style="width: 180px;">Dari</th>
                <th>Perihal</th>
                <th style="width: 110px;">Kepada</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($details as $detail)
                <tr>
                    <td>{{ filled($detail->tanggal) ? $detail->tanggal->format('d/m/Y') : '-' }}</td>
                    <td>{{ $detail->disposisiMemo?->memo?->nomor_memo ?? '-' }}</td>
                    <td>{{ $detail->dari?->nama_karyawan ?? '-' }}</td>
                    <td>{{ $detail->disposisiMemo?->memo?->perihal ?? '-' }}</td>
                    <td>{{ max(1, (int) ($detail->disposisiMemo?->detail?->count() ?? 1)) }} Penerima</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #666;">Belum ada disposisi memo masuk</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>
