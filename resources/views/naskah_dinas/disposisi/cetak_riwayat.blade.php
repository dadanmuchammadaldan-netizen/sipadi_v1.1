<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Disposisi - {{ $dokumen->nomor_dokumen }}</title>
    <style>
        @page { margin: 16mm 14mm; }
        body { font-family: "DejaVu Serif", Georgia, serif; font-size: 10pt; color: #000; line-height: 1.45; }
        .sheet { border: 1px solid #000; padding: 14px 18px; min-height: 920px; }
        .printed-date { text-align: right; font-size: 8.5pt; margin-bottom: 4px; }
        .title { text-align: center; font-size: 14pt; font-weight: bold; margin: 0; line-height: 1.25; }
        .subtitle { text-align: center; font-size: 12pt; font-weight: bold; margin: 0 0 12px 0; line-height: 1.25; }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.info td { padding: 2px 4px; vertical-align: top; border: none; }
        table.info td.lbl { width: 150px; }
        table.info td.col { width: 14px; text-align: center; }
        .divider { border-top: 1px solid #000; margin: 10px 0; }
        .item-block { page-break-inside: avoid; }
        .item-table { width: 100%; border-collapse: collapse; }
        .item-table td { padding: 2px 4px; vertical-align: top; border: none; }
        .item-table td.lbl { width: 150px; font-weight: bold; }
        .item-table td.col { width: 14px; text-align: center; }
        table.chk-grid { width: 100%; border-collapse: collapse; margin-top: 0; margin-bottom: 4px; }
        table.chk-grid td { width: 33.33%; padding: 2px 6px 5px 0; font-size: 8.6pt; vertical-align: middle; border: none; line-height: 1.3; }
        .chk-box { display: inline-block; width: 11px; height: 11px; border: 1px solid #000; background: #fff; color: #000; text-align: center; vertical-align: middle; margin-right: 4px; padding: 0; line-height: 8px; font-size: 8.5pt; font-family: "DejaVu Sans", sans-serif; font-weight: bold; }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="printed-date">printed date {{ now()->format('d-m-Y h:i:sa') }}</div>
        <div class="title">Riwayat Disposisi</div>
        <div class="subtitle">Nota Dinas</div>

        <table class="info">
            <tr>
                <td class="lbl">Nomor Nota Dinas</td>
                <td class="col">:</td>
                <td>{{ $dokumen->nomor_dokumen ?? '-' }}</td>
            </tr>
            <tr>
                <td class="lbl">Perihal</td>
                <td class="col">:</td>
                <td>{{ $dokumen->perihal ?? '-' }}</td>
            </tr>
        </table>

        <div class="divider"></div>

        @forelse($riwayatRows as $idx => $det)
            @php
                $pIds = collect($det->perintah_ids ?? [])->map(fn ($id) => (int) $id)->all();
                $selectedPerintah = collect($perintahMap)->filter(fn ($pLabel, $pId) => in_array((int) $pId, $pIds, true));
                $perintahChunks = $selectedPerintah->chunk(3);
                $isRead = $det->dilihat_at !== null;
                $isDone = $det->status === \App\Models\DokumenNaskah\DokumenNaskahDisposisiDetail::STATUS_SELESAI;
                $dispDate = ($dokumen?->is_backdate && $dokumen?->tanggal_dokumen)
                    ? \Carbon\Carbon::parse($dokumen->tanggal_dokumen)->format('d-m-Y')
                    : optional($det->created_at)->format('d-m-Y');
                $statusText = ($isRead ? 'Sudah Dilihat' : 'Belum Dilihat') . ' - ' . ($isDone ? 'Sudah Tindaklanjut' : 'Belum Tindaklanjut');
            @endphp
            <div class="item-block">
                <table class="item-table">
                    <tr>
                        <td class="lbl">Dari</td>
                        <td class="col">:</td>
                        <td>{{ $det->dariAssignment?->jabatan?->nama_jabatan ?? $det->dari?->nama_karyawan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Kepada</td>
                        <td class="col">:</td>
                        <td>{{ $det->kepadaAssignment?->jabatan?->nama_jabatan ?? $det->kepada?->nama_karyawan ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Perintah</td>
                        <td class="col">:</td>
                        <td>
                            @if($selectedPerintah->isNotEmpty())
                                <table class="chk-grid">
                                    @foreach($perintahChunks as $rowChunk)
                                        <tr>
                                            @foreach($rowChunk as $pId => $pLabel)
                                                <td>
                                                    <span class="chk-box">&#10003;</span>{{ $pLabel }}
                                                </td>
                                            @endforeach
                                            @for($i = $rowChunk->count(); $i < 3; $i++)
                                                <td></td>
                                            @endfor
                                        </tr>
                                    @endforeach
                                </table>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="lbl">Catatan</td>
                        <td class="col">:</td>
                        <td>{{ $det->catatan ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Tanggal</td>
                        <td class="col">:</td>
                        <td>{{ $dispDate }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Status</td>
                        <td class="col">:</td>
                        <td>{{ $statusText }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Tanggapan</td>
                        <td class="col">:</td>
                        <td>{{ $det->tanggapan ?: '-' }}</td>
                    </tr>
                </table>
            </div>
            @if(!$loop->last)
                <div class="divider"></div>
            @endif
        @empty
            <p style="text-align: center;">Belum ada riwayat disposisi.</p>
        @endforelse
    </div>
</body>
</html>
