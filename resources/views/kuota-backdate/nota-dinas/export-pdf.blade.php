<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuota Backdate Nota Dinas</title>
    <style>
        @page { margin: 16mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #1f2937; }
        h2 { margin: 0 0 4px 0; font-size: 13pt; color: #0b4a8b; }
        .meta { font-size: 8.5pt; color: #64748b; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        th { background: #e2e8f0; text-align: left; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <h2>Daftar Kuota Backdate Nota Dinas</h2>
    <div class="meta">Dicetak: {{ now()->format('d-m-Y H:i') }} WIB</div>
    <table>
        <thead>
            <tr>
                <th style="width: 45px;" class="text-center">No</th>
                <th>Jabatan</th>
                <th style="width: 80px;" class="text-center">Kuota</th>
                <th style="width: 130px;" class="text-center">Diperbarui</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $row)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $row->jabatan?->nama_jabatan ?? '-' }}</td>
                    <td class="text-center">{{ $row->kuota }}</td>
                    <td class="text-center">{{ optional($row->updated_at)->format('d-m-Y H:i') ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center">Belum ada data kuota backdate Nota Dinas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
