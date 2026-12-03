<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Daftar Disposisi Keluar Memo</title>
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
        td.num, td.center {
            text-align: center;
        }
        .empty {
            text-align: center;
        }
    </style>
</head>
<body>
    <h2>DAFTAR DISPOSISI KELUAR MEMO</h2>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Nomor Memo</th>
                <th>Kepada</th>
                <th>Perihal</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @forelse ($disposisiList as $dm)
                @if ($dm->detail->isEmpty())
                    @php
                        $tanggalHeader = $dm->tanggal_mulai ?? $dm->memo?->tanggal_memo ?? null;
                        $tanggalLabel = $tanggalHeader ? \Illuminate\Support\Carbon::parse($tanggalHeader)->format('d/m/Y') : '-';
                        $statusLabel = 'Belum Dibaca';
                    @endphp
                    <tr>
                        <td class="num">{{ $no++ }}</td>
                        <td class="center">{{ $tanggalLabel }}</td>
                        <td>{{ $dm->memo?->nomor_memo ?? '-' }}</td>
                        <td>Belum ada penerima</td>
                        <td>{{ $dm->memo?->perihal ?? '-' }}</td>
                        <td class="center">{{ $statusLabel }}</td>
                    </tr>
                @else
                    @foreach ($dm->detail as $detail)
                        @php
                            $tanggal = $detail->tanggal ?? $dm->tanggal_mulai ?? $dm->memo?->tanggal_memo ?? null;
                            $tanggalLabel = $tanggal ? \Illuminate\Support\Carbon::parse($tanggal)->format('d/m/Y') : '-';
                            $statusLabel = $detail->dilihat_penerima_at !== null ? 'Selesai' : 'Belum Dibaca';
                            $kepadaLabel = $detail->kepada?->nama_karyawan ?? 'Penerima';
                        @endphp
                        <tr>
                            <td class="num">{{ $no++ }}</td>
                            <td class="center">{{ $tanggalLabel }}</td>
                            <td>{{ $dm->memo?->nomor_memo ?? '-' }}</td>
                            <td>{{ $kepadaLabel }}</td>
                            <td>{{ $dm->memo?->perihal ?? '-' }}</td>
                            <td class="center">{{ $statusLabel }}</td>
                        </tr>
                    @endforeach
                @endif
            @empty
                <tr>
                    <td colspan="6" class="empty">Belum ada disposisi keluar memo</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
