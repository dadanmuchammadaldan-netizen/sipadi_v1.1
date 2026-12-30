<!DOCTYPE html>
<html>

@php
    $isNotaDinasDoc = isset($memo) && method_exists($memo, 'isNotaDinas') && $memo->isNotaDinas();
    $historyDocLabel = $isNotaDinasDoc ? 'Nota Dinas' : 'Memorandum';
@endphp
<head>
    <meta charset="utf-8">
    <title>Riwayat Disposisi {{ $historyDocLabel }}</title>

    <style>
        @page {
            size: A4;
            margin: 2cm;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            line-height: 1.6;
        }

        .page-border {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            border: 1px solid #4a4a4a;
            z-index: 0;
        }

        .page {
            padding: 16px 18px;
            position: relative;
            z-index: 1;
        }

        .print-date {
            text-align: right;
            font-size: 9pt;
            margin: 0 0 10px;
        }

        .title {
            text-align: center;
            font-weight: bold;
            font-size: 14pt;
            margin: 0;
        }

        .subtitle {
            text-align: center;
            font-size: 11pt;
            margin: 6px 0 0;
            font-weight: bold;
        }

        .substatus {
            text-align: center;
            font-size: 10pt;
            margin: 2px 0 0;
        }

        .divider {
            border: none;
            border-top: 1.5px solid #000;
            margin: 12px 0 14px;
            margin-left: -18px;
            margin-right: -18px;
        }

        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 10px;
        }

        table.meta td {
            vertical-align: top;
            padding: 2px 0;
        }

        .meta-label {
            width: 72px;
            font-weight: bold;
        }

        .meta-sep {
            width: 12px;
        }

        .block {
            padding: 10px 0;
            page-break-inside: auto;
            break-inside: auto;
        }

        .block-lead {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .block+.block {
            border-top: 1.2px solid #000;
        }

        .row {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: auto;
            break-inside: auto;
        }

        .row td {
            vertical-align: top;
            page-break-inside: auto;
        }

        .label {
            font-weight: bold;
            width: 140px;
            padding-right: 8px;
        }

        .value {
            word-wrap: break-word;
        }

        .muted {
            font-size: 10pt;
        }

        .empty {
            text-align: center;
            font-style: italic;
            margin-top: 25px;
        }
    </style>
</head>

<body>

    @php
        $memoSignerActor = collect($memo->documentActors ?? [])
            ->where('actor_role', \App\Models\DocumentActor::ROLE_SIGNER)
            ->sortBy('actor_sequence')
            ->first();
        $penandatanganKaryawan = $memo->penandatanganKaryawan
            ?? $memoSignerActor?->assignment?->karyawan
            ?? $memo->penandatangan?->karyawan;
        $penandatanganAssignment = $memo->penandatanganAssignment
            ?? $memoSignerActor?->assignment
            ?? $memo->penandatangan?->assignment;

        $memoSignerSnapshotLabel = trim((string) data_get($memoSignerActor?->assignment_snapshot, 'display_label', ''));
        $memoSignerRefDate = $memo->tanggal_memo ?? $memo->created_at;

        $memoDariLabel = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
            karyawan: $penandatanganKaryawan,
            assignment: $penandatanganAssignment,
            snapshotLabel: $memoSignerSnapshotLabel,
            referenceDate: $memoSignerRefDate
        );

        $assignmentLabel = static function ($snapshot, $karyawan, $referenceDate = null, ?string $legacyJabatan = null): string {
            $snapshotLabel = trim((string) data_get($snapshot, 'display_label', ''));
            return \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $karyawan,
                snapshotLabel: $snapshotLabel,
                legacyLabel: $legacyJabatan,
                referenceDate: $referenceDate
            );
        };

        $history = collect($history ?? [])
            ->sortBy(function ($row) {
                $ts = $row->created_at?->getTimestamp()
                    ?? ($row->tanggal ? \Illuminate\Support\Carbon::parse($row->tanggal)->getTimestamp() : 0);
                $id = (int) ($row->id_detail ?? $row->id_tembusan_disposisi_memo ?? $row->id_disposisi_memo ?? 0);
                return [$ts, $id];
            })
            ->values();
    @endphp

    <div class="page-border"></div>

    <div class="page">
        <div class="print-date">
            printed date {{ now()->format('d-m-Y h:i:sa') }}
        </div>

        <h2 class="title">Riwayat Disposisi {{ $historyDocLabel }}</h2>
        <table class="meta">
            <tr>
                <td class="meta-label">Nomor</td>
                <td class="meta-sep">:</td>
                <td>{{ ($memo->status_memo ?? null) === 'selesai' ? (($memo->nomor_memo ?? null) ?: '-') : 'DRAFT' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Perihal</td>
                <td class="meta-sep">:</td>
                <td>{{ ($memo->perihal ?? null) ?: '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Dari</td>
                <td class="meta-sep">:</td>
                <td>{{ $memoDariLabel ?: '-' }}</td>
            </tr>
        </table>

        <hr class="divider">

        @if ($history->isEmpty())
            <div class="empty">Belum terdapat riwayat disposisi.</div>
        @else
            @foreach ($history as $index => $h)
                @php
                    $isTembusanHistory = (bool) ($h->is_tembusan_history ?? false);
                    $historyRead = (bool) ($h->history_read ?? ($h->dilihat_penerima_at !== null || $h->dilihat_tembusan_at !== null));
                    $perintahItems = method_exists($h, 'perintahDisposisiItems') ? $h->perintahDisposisiItems() : [];
                    $isInformativeCommand = $isTembusanHistory || collect($perintahItems)->contains(function ($item) {
                        $norm = strtolower(trim((string) $item));
                        return str_contains($norm, 'diketahui') || str_contains($norm, 'arsip') || str_contains($norm, 'pedoman');
                    });
                    $historyDispositionDone = (bool) (
                        $h->history_disposition_done
                        ?? $h->sudah_membuat_disposisi_lanjutan
                        ?? ($isInformativeCommand && $historyRead)
                        ?? ((string) $h->status === 'selesai' || filled($h->tanggapan))
                    );
                    if ($isInformativeCommand && $historyRead) {
                        $historyDispositionDone = true;
                    }
                    $historyRespondedAt = $h->history_responded_at ?? null;
                    $rowRefDate = $h->tanggal ?? $memo->tanggal_memo ?? $memo->created_at;
                @endphp
                <div class="block">
                    <div class="block-lead">
                        <table class="row">
                            <tr>
                                <td class="label">No</td>
                                <td class="value">{{ $index + 1 }}</td>
                            </tr>
                            <tr>
                                <td class="label">Dari</td>
                                <td class="value">
                                    {{ $assignmentLabel($h->dari_assignment_snapshot, $h->dari, $rowRefDate, $h->dari_jabatan_snapshot) }}
                                </td>
                            </tr>
                        </table>
                    </div>

                    <table class="row">
                        @if ($isTembusanHistory)
                        <tr>
                            <td class="label">Kepada Tembusan Disposisi</td>
                            <td class="value">
                                {{ $assignmentLabel($h->kepada_assignment_snapshot, $h->kepada, $rowRefDate, $h->kepada_jabatan_snapshot) }}
                            </td>
                        </tr>
                        <tr>
                            <td class="label">Perintah Tembusan Disposisi</td>
                            <td class="value">
                                @if (!empty($h->perintahDisposisiItems()))
                                    @foreach ($h->perintahDisposisiItems() as $perintahHistory)
                                        - {{ $perintahHistory }}<br>
                                    @endforeach
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="label">Urgensi</td>
                            <td class="value">{{ $h->disposisiMemo?->urgensiDisposisi?->nama_urgensi ?? ($memo->sifat_memo ?? '-') }}</td>
                        </tr>
                        <tr>
                            <td class="label">Tanggal Disposisi</td>
                            <td class="value">{{ optional($h->tanggal)->format('d-m-Y') ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Status Baca</td>
                            <td class="value">{{ $historyRead ? 'Sudah Dibaca' : 'Belum Dibaca' }}</td>
                        </tr>
                        @else
                        <tr>
                            <td class="label">Kepada Penerima Disposisi</td>
                            <td class="value">
                                {{ $assignmentLabel($h->kepada_assignment_snapshot, $h->kepada, $rowRefDate, $h->kepada_jabatan_snapshot) }}
                            </td>
                        </tr>
                        <tr>
                            <td class="label">Perintah Disposisi</td>
                            <td class="value">
                                @if (!empty($h->perintahDisposisiItems()))
                                    @foreach ($h->perintahDisposisiItems() as $perintahHistory)
                                        - {{ $perintahHistory }}<br>
                                    @endforeach
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="label">Catatan</td>
                            <td class="value">{{ $h->catatanDisposisiText() !== '' ? $h->catatanDisposisiText() : '-' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Tanggal Disposisi</td>
                            <td class="value">{{ optional($h->tanggal)->format('d-m-Y') ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Status Baca</td>
                            <td class="value">{{ $historyRead ? 'Sudah Dibaca' : 'Belum Dibaca' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Tindak Lanjut</td>
                            <td class="value">{{ $historyDispositionDone ? 'Sudah Ditindaklanjuti' : 'Belum Ditindaklanjuti' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Tanggapan</td>
                            <td class="value">{{ $h->tanggapan ?: '-' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Tanggal Ditanggapi</td>
                            <td class="value">{{ $historyRespondedAt ? $historyRespondedAt->format('d-m-Y H:i') : '-' }}</td>
                        </tr>
                        @endif
                    </table>
                </div>
            @endforeach
        @endif

    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $pdf->page_text(520, 820, "Halaman {PAGE_NUM}/{PAGE_COUNT}", null, 9, [0, 0, 0]);
        }
    </script>

</body>

</html>
