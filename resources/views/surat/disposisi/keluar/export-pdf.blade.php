<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Disposisi Surat Keluar</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #111;
            margin: 18px;
        }
        h2 {
            margin: 0 0 12px 0;
            text-align: center;
            font-size: 15px;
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
    <h2>DAFTAR DISPOSISI SURAT KELUAR</h2>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 12%;">Tanggal</th>
                <th style="width: 25%;">Dari</th>
                <th style="width: 28%;">Perihal</th>
                <th style="width: 20%;">Kepada</th>
                <th style="width: 10%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @forelse ($disposisiKeluar as $d)
                @php
                    $pembuatLabel = $d->pembuat_label ?? '-';
                    $tanggal = optional($d->tanggal_mulai)->format('d/m/Y') ?? '-';
                    $perihal = $d->suratMasuk?->perihal ?? '-';
                @endphp
                @if ($d->detail->isEmpty())
                    <tr>
                        <td class="num">{{ $no++ }}</td>
                        <td class="center">{{ $tanggal }}</td>
                        <td>{{ $pembuatLabel }}</td>
                        <td>{{ $perihal }}</td>
                        <td>Belum ada penerima</td>
                        <td class="center">Belum Dibaca</td>
                    </tr>
                @else
                    @foreach ($d->detail as $detail)
                        @php
                            $isRead = $detail->status_detail !== 'didisposisi';
                            $statusLabel = $isRead ? 'Selesai' : 'Belum Dibaca';
                            $kepadaLabel = $detail->kepada_label ?? '-';
                        @endphp
                        <tr>
                            <td class="num">{{ $no++ }}</td>
                            <td class="center">{{ $tanggal }}</td>
                            <td>{{ $pembuatLabel }}</td>
                            <td>{{ $perihal }}</td>
                            <td>{{ $kepadaLabel }}</td>
                            <td class="center">{{ $statusLabel }}</td>
                        </tr>
                    @endforeach
                @endif
            @empty
                <tr>
                    <td colspan="6" class="empty">Belum ada disposisi surat keluar</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
