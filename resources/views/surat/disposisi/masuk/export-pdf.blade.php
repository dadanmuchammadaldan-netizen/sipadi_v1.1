<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ddd;padding:6px}th{background:#f5f5f5;text-align:left}</style></head>
<body>
<h3>Daftar Disposisi Surat Masuk</h3>
<table><thead><tr><th>Tanggal</th><th>Nomor Surat</th><th>Perihal</th><th>Dari</th><th>Kepada</th></tr></thead><tbody>
@forelse($disposisiMasuk as $d)
@php
    $fromLabel = data_get($d->disposisiSuratMasuk?->assignment_snapshot, 'display_label')
        ?: ($d->disposisiSuratMasuk?->pembuat_jabatan_snapshot ?? $d->disposisiSuratMasuk?->pembuat?->jabatan?->nama_jabatan ?? '-');
    $toLabel = data_get($d->kepada_assignment_snapshot, 'display_label')
        ?: ($d->kepada_jabatan_snapshot ?? $d->kepada?->jabatan?->nama_jabatan ?? '-');
@endphp
<tr><td>{{ optional($d->tanggal)->format('d/m/Y') ?? '-' }}</td><td>{{ $d->disposisiSuratMasuk?->suratMasuk?->nomor_surat ?? '-' }}</td><td>{{ $d->disposisiSuratMasuk?->suratMasuk?->perihal ?? '-' }}</td><td>{{ $fromLabel }}</td><td>{{ $toLabel }}</td></tr>
@empty<tr><td colspan="5" style="text-align:center">Tidak ada data.</td></tr>@endforelse
</tbody></table>
</body></html>
