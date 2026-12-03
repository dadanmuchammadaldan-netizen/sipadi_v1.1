<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Memorandum Masuk</title>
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
    <h1>Memorandum Masuk</h1>
    <div class="meta">Dicetak pada {{ now()->format('d/m/Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th style="width: 90px;">Tanggal</th>
                <th style="width: 160px;">Nomor Memo</th>
                <th>Perihal</th>
                <th style="width: 180px;">Dari</th>
                <th style="width: 220px;">Tujuan</th>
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
                        {{ $memo->penandatanganKaryawan->nama_karyawan ?? '-' }}
                        @if (!empty($memo->penandatanganKaryawan?->jabatan?->nama_jabatan))
                            <br>
                            <span style="color: #666;">{{ $memo->penandatanganKaryawan->jabatan->nama_jabatan }}</span>
                        @endif
                    </td>
                    <td>
                        @if (!empty($memo->tujuan_memo ?? []))
                            @foreach ($memo->tujuan_memo as $tujuan)
                                <div>{{ $tujuan }}</div>
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #666;">Belum ada memorandum masuk</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>
