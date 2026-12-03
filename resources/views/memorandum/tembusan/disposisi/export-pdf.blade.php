<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Daftar Tembusan Disposisi Memo</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 12px;
            color: #111;
            margin: 18px;
        }
        h2 {
            margin: 0 0 12px 0;
            text-align: center;
            font-size: 16px;
            letter-spacing: 0.4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #333;
            padding: 6px 8px;
            vertical-align: top;
        }
        th {
            background: #f2f2f2;
            text-align: center;
        }
        td.num {
            text-align: center;
            width: 34px;
        }
        td.center {
            text-align: center;
        }
        .empty {
            text-align: center;
        }
    </style>
</head>
<body>
    <h2>DAFTAR TEMBUSAN DISPOSISI MEMO</h2>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Nomor Memo</th>
                <th>Dari</th>
                <th>Perihal</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tembusanDisposisi as $item)
                @php
                    $memo = $item->disposisiMemo?->memo;
                    $detailDisposisi = $item->disposisiMemo?->detail?->first();
                    $tanggalTembusanDisposisi = $item->disposisiMemo?->tanggal_mulai
                        ?? $detailDisposisi?->tanggal
                        ?? $memo?->tanggal_memo
                        ?? null;
                    $tanggalTembusanDisposisiLabel = $tanggalTembusanDisposisi
                        ? \Illuminate\Support\Carbon::parse($tanggalTembusanDisposisi)->format('d/m/Y')
                        : '-';
                    $statusDisposisi = $item->disposisiMemo?->status === 'batal'
                        ? 'Batal disposisi'
                        : 'Sudah didisposisikan';
                @endphp
                <tr>
                    <td class="num">{{ $loop->iteration }}</td>
                    <td class="center">{{ $tanggalTembusanDisposisiLabel }}</td>
                    <td>{{ $memo?->nomor_memo ?? '-' }}</td>
                    <td>{{ $item->disposisiMemo?->pembuat?->nama_karyawan ?? ($memo?->pembuat?->nama_karyawan ?? '-') }}</td>
                    <td>{{ $memo?->perihal ?? '-' }}</td>
                    <td class="center">{{ $statusDisposisi }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty">Belum ada tembusan disposisi memo</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
