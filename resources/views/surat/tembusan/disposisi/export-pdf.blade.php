<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ddd;padding:6px}th{background:#f5f5f5;text-align:left}</style></head>
<body>
<h3>Daftar Tembusan Disposisi Surat</h3>
<table><thead><tr><th>Tanggal</th><th>Nomor Surat</th><th>Perihal</th><th>Dari</th><th>Status</th></tr></thead><tbody>
@forelse($tembusanDisposisi as $d)<tr><td>{{ optional($d->disposisiSuratMasuk?->tanggal_mulai ?? $d->created_at)->format('d/m/Y') ?? '-' }}</td><td>{{ $d->disposisiSuratMasuk?->suratMasuk?->nomor_surat ?? '-' }}</td><td>{{ $d->disposisiSuratMasuk?->suratMasuk?->perihal ?? '-' }}</td><td>{{ $d->disposisiSuratMasuk?->pembuat_label ?? '-' }}</td><td>{{ $d->dilihat_at ? 'Sudah dilihat' : 'Belum dilihat' }}</td></tr>
@empty<tr><td colspan="5" style="text-align:center">Tidak ada data.</td></tr>@endforelse
</tbody></table>
</body></html>
