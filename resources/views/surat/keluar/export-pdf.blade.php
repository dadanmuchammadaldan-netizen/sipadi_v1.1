<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ddd;padding:6px}th{background:#f5f5f5;text-align:left}</style></head>
<body>
<h3>Daftar Surat Keluar</h3>
<table><thead><tr><th>Tanggal</th><th>Nomor Surat</th><th>Perihal</th><th>Kepada</th><th>Penandatangan</th><th>Status</th></tr></thead><tbody>
@forelse($suratKeluar as $s)<tr><td>{{ optional($s->tanggal_surat)->format('d/m/Y') ?? '-' }}</td><td>{{ $s->nomor_surat ?? '-' }}</td><td>{{ $s->perihal ?? '-' }}</td><td>{{ collect($s->document_presentation['fields']['kepada'] ?? [])->implode("\n") ?: '-' }}</td><td>{{ $s->document_presentation['fields']['penandatangan'] ?? '-' }}</td><td>{{ $s->status_surat ?? '-' }}</td></tr>
@empty<tr><td colspan="6" style="text-align:center">Tidak ada data.</td></tr>@endforelse
</tbody></table>
</body></html>
