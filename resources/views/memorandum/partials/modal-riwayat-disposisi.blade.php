@php
    $history = collect($history ?? [])
        ->sortBy(function ($row) {
            $ts = $row->created_at?->getTimestamp()
                ?? ($row->tanggal ? \Illuminate\Support\Carbon::parse($row->tanggal)->getTimestamp() : 0);
            $id = (int) ($row->id_detail ?? $row->id_tembusan_disposisi_memo ?? $row->id_disposisi_memo ?? 0);
            return [$ts, $id];
        })
        ->values();
    $historyPrintUrl = $historyPrintUrl ?? null;
    $historyModalId = $historyModalId ?? 'modalHistoryDisposisi';
    $historyModalTitle = $historyModalTitle ?? 'Riwayat Disposisi';
    $memo = $memo ?? $history->first()?->disposisiMemo?->memo;
    $assignmentDisplayLabel = static function ($snapshot, $karyawan, ?string $legacyJabatan = null, $referenceDate = null): string {
        $snapshot = is_array($snapshot) ? $snapshot : [];
        $snapshotLabel = trim((string) data_get($snapshot, 'display_label', ''));

        if ($snapshotLabel !== '') {
            return $snapshotLabel;
        }

        $snapshotJabatan = trim((string) data_get($snapshot, 'jabatan_nama_snapshot', ''));
        $snapshotType = trim((string) data_get($snapshot, 'assignment_type_name_snapshot', ''));
        $snapshotTypeCode = strtoupper(trim((string) data_get($snapshot, 'assignment_type_code_snapshot', '')));
        $normalizedSnapshotType = strtoupper(str_replace(['.', '-', '_'], ' ', $snapshotType));
        $hiddenTypes = ['DEFINITIF', 'NONAKTIF', 'NON AKTIF', 'TIDAK AKTIF'];

        if ($snapshotJabatan !== '') {
            return in_array($snapshotTypeCode, ['PLH', 'PLT', 'PJS'], true)
                && $snapshotType !== ''
                && ! in_array($normalizedSnapshotType, $hiddenTypes, true)
                ? trim($snapshotType . ' ' . $snapshotJabatan)
                : $snapshotJabatan;
        }

        return \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
            karyawan: $karyawan,
            legacyLabel: $legacyJabatan,
            referenceDate: $referenceDate
        );
    };
@endphp

<style>
    .memo-history-foundation {
        text-align: left;
    }

    .memo-history-foundation .history-modal-dialog {
        max-width: 760px;
    }

    .memo-history-foundation .history-modal-content {
        border: 0;
        border-radius: 12px;
        overflow: hidden;
    }

    .memo-history-foundation .history-modal-header {
        padding: 16px 20px;
        border-bottom: 1px solid #e6ecf3;
        background: #f8fbff;
    }

    .memo-history-foundation .history-modal-title {
        color: #1f3550;
        font-weight: 700;
    }

    .memo-history-foundation .history-modal-body {
        padding: 20px;
        background: #f8fafc;
        text-align: left;
    }

    .memo-history-foundation .history-list {
        position: relative;
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .memo-history-foundation .history-item:not(:last-child)::after {
        content: '';
        position: absolute;
        left: 33px;
        top: 62px;
        bottom: -40px;
        width: 2px;
        background: #dfe5ec;
        z-index: 0;
    }

    .memo-history-foundation .history-item {
        position: relative;
        padding: 18px 18px 18px 72px;
        border: 1px solid #e4e9ef;
        border-radius: 10px;
        background: #fff;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
    }

    .memo-history-foundation .history-badge {
        position: absolute;
        left: 12px;
        top: 18px;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #0d6efd;
        color: #fff;
        font-size: 16px;
        font-weight: 700;
        z-index: 2;
        box-shadow: 0 4px 10px rgba(13, 110, 253, 0.25);
    }

    .memo-history-foundation .history-step-tag {
        display: inline-block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        background: #e7f1ff;
        color: #0d6efd;
        padding: 2px 8px;
        border-radius: 4px;
        margin-bottom: 6px;
    }

    .memo-history-foundation .history-title {
        margin-bottom: 12px;
        color: #2c3e55;
        font-size: 17px;
        font-weight: 700;
        line-height: 1.45;
    }

    .memo-history-foundation .history-label {
        display: block;
        margin: 14px 0 5px;
        color: #2c3e55;
        font-size: 14px;
        font-weight: 700;
    }

    .memo-history-foundation .history-value {
        color: #68788e;
        font-size: 14px;
        line-height: 1.7;
    }

    .memo-history-foundation .history-title,
    .memo-history-foundation .history-value,
    .memo-history-foundation .history-label,
    .memo-history-foundation .history-recipient-label,
    .memo-history-foundation .history-recipient-value {
        white-space: normal;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .memo-history-foundation .history-meta-box,
    .memo-history-foundation .history-response-box {
        border: 1px solid #e8eef5;
        border-radius: 8px;
        background: #f8fafc;
        padding: 12px 14px;
    }

    .memo-history-foundation .history-response-box {
        margin-top: 10px;
        background: #fff;
        border-style: dashed;
    }

    .memo-history-foundation .history-status {
        color: #68788e;
        font-size: 14px;
        line-height: 1.6;
    }

    .memo-history-foundation .history-recipient-label {
        display: block;
        margin-bottom: 2px;
        color: #68788e;
        font-weight: 700;
    }

    .memo-history-foundation .history-status-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }

    .memo-history-foundation .history-status-badge {
        display: inline-flex;
        align-items: center;
        padding: 6px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.2;
    }

    .memo-history-foundation .history-status-badge.is-success {
        background: rgba(40, 167, 69, 0.14);
        color: #1f7a34;
    }

    .memo-history-foundation .history-status-badge.is-danger {
        background: rgba(220, 53, 69, 0.12);
        color: #b32637;
    }

    .memo-history-foundation .history-status-badge.is-warning {
        background: rgba(255, 193, 7, 0.18);
        color: #8a6d00;
    }

    .memo-history-foundation .history-status-badge.is-info {
        background: rgba(13, 110, 253, 0.12);
        color: #0b5ed7;
    }

    .memo-history-foundation .history-empty {
        border: 1px dashed #d6dde5;
        border-radius: 8px;
        background: #fff;
        padding: 16px;
        text-align: center;
        color: #7a8aa0;
    }

    @media (max-width: 576px) {
        .memo-history-foundation .history-modal-body {
            padding: 14px;
        }

        .memo-history-foundation .history-item {
            padding: 16px 14px 16px 62px;
        }

        .memo-history-foundation .history-badge {
            left: 10px;
            width: 38px;
            height: 38px;
            font-size: 15px;
        }
    }
</style>

<div class="modal fade memo-history-foundation" id="{{ $historyModalId }}" tabindex="-1" role="dialog"
    aria-labelledby="{{ $historyModalId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable history-modal-dialog" role="document">
        <div class="modal-content history-modal-content">
            <div class="modal-header history-modal-header">
                <h4 class="modal-title history-modal-title" id="{{ $historyModalId }}Label">
                    <i class="fas fa-history mr-1"></i> {{ $historyModalTitle }}
                </h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body history-modal-body">
                @if ($historyPrintUrl)
                    <div class="history-modal-toolbar mb-3">
                        <a href="{{ $historyPrintUrl }}" class="btn btn-success btn-sm" target="_blank" rel="noopener">
                            <i class="fas fa-print mr-1"></i> Cetak
                        </a>
                    </div>
                @endif

                @if ($history->isEmpty())
                    <div class="history-empty">Belum ada riwayat disposisi.</div>
                @else
                    <div class="history-list">
                        @foreach ($history as $historyIndex => $historyRow)
                            @php
                                $isTembusanHistory = (bool) ($historyRow->is_tembusan_history ?? false);
                                $historyRead = (bool) ($historyRow->history_read ?? ($historyRow->dilihat_penerima_at !== null || $historyRow->dilihat_tembusan_at !== null));
                                $perintahRowItems = method_exists($historyRow, 'perintahDisposisiItems') ? $historyRow->perintahDisposisiItems() : [];
                                $isInformativeRow = $isTembusanHistory || collect($perintahRowItems)->contains(function ($item) {
                                    $norm = strtolower(trim((string) $item));
                                    return str_contains($norm, 'diketahui') || str_contains($norm, 'arsip') || str_contains($norm, 'pedoman');
                                });
                                $historyDispositionDone = (bool) (
                                    $historyRow->history_disposition_done
                                    ?? $historyRow->sudah_membuat_disposisi_lanjutan
                                    ?? ($isInformativeRow && $historyRead)
                                    ?? ((string) $historyRow->status === 'selesai' || filled($historyRow->tanggapan))
                                );
                                if ($isInformativeRow && $historyRead) {
                                    $historyDispositionDone = true;
                                }
                                $historyRespondedAt = $historyRow->history_responded_at ?? null;
                                $historyRowDate = $historyRow->tanggal ?? $historyRow->created_at ?? $memo?->tanggal_memo;
                                $historySourceSnapshot = is_array($historyRow->disposisiMemo?->assignment_snapshot ?? null)
                                    && $historyRow->disposisiMemo->assignment_snapshot !== []
                                    ? $historyRow->disposisiMemo->assignment_snapshot
                                    : $historyRow->dari_assignment_snapshot;
                                $historySourceLegacyJabatan = $historyRow->disposisiMemo?->jabatan_snapshot
                                    ?? $historyRow->dari_jabatan_snapshot;
                            @endphp

                            @if ($isTembusanHistory)
                                @php
                                    $tembusanRead = (bool) ($historyRow->dilihat_tembusan_at !== null);
                                    $tembusanPerintahItems = $historyRow->perintahDisposisiItems();
                                @endphp
                                <div class="history-item">
                                    <div class="history-badge" style="background:#0d6efd;">{{ $historyIndex + 1 }}</div>
                                    <div class="history-step-tag">Disposisi #{{ $historyIndex + 1 }} &bull; Tembusan</div>
                                    <div class="history-title">
                                        Dari: {{ $assignmentDisplayLabel($historySourceSnapshot, $historyRow->dari, $historySourceLegacyJabatan, $historyRowDate) }}
                                    </div>

                                    <span class="history-label">Perintah Tembusan Disposisi:</span>
                                    <div class="history-value">
                                        @if (!empty($tembusanPerintahItems))
                                            <ol class="mb-0 pl-3">
                                                @foreach ($tembusanPerintahItems as $tembusanCommand)
                                                    <li>{{ $tembusanCommand }}</li>
                                                @endforeach
                                            </ol>
                                        @else
                                            -
                                        @endif
                                    </div>

                                    <span class="history-label">Urgensi:</span>
                                    <div class="history-value">
                                        {{ $historyRow->disposisiMemo?->urgensiDisposisi?->nama_urgensi ?? ($memo->sifat_memo ?? '-') }}
                                    </div>

                                    <span class="history-label">Catatan Disposisi:</span>
                                    <div class="history-value">
                                        {{ $historyRow->catatanDisposisiText() !== '' ? $historyRow->catatanDisposisiText() : '-' }}
                                    </div>

                                    <div class="history-meta-box mt-3">
                                        <div class="history-status">
                                            <div class="history-recipient-label">Kepada Tembusan Disposisi:</div>
                                            <div class="history-recipient-value">{{ $assignmentDisplayLabel($historyRow->kepada_assignment_snapshot, $historyRow->kepada, $historyRow->kepada_jabatan_snapshot, $historyRowDate) }}</div>
                                            <div class="history-status-row">
                                                <span class="history-status-badge {{ $tembusanRead ? 'is-success' : 'is-danger' }}">
                                                    {{ $tembusanRead ? 'Sudah Dibaca' : 'Belum Dibaca' }}
                                                </span>
                                            </div>
                                            <div class="mt-2">
                                                @php
                                                    $displayTanggalRow = $historyRow->tanggal
                                                        ?? $historyRow->disposisiMemo?->tanggal_mulai
                                                        ?? $memo?->tanggal_memo
                                                        ?? $historyRow->created_at;
                                                @endphp
                                                Tanggal: {{ $displayTanggalRow ? \Illuminate\Support\Carbon::parse($displayTanggalRow)->format('d-m-Y') : '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="history-item">
                                    <div class="history-badge">{{ $historyIndex + 1 }}</div>
                                    <div class="history-step-tag">Disposisi #{{ $historyIndex + 1 }}</div>
                                    <div class="history-title">
                                        Dari: {{ $assignmentDisplayLabel($historySourceSnapshot, $historyRow->dari, $historySourceLegacyJabatan, $historyRowDate) }}
                                    </div>

                                    <span class="history-label">Perintah Disposisi:</span>
                                    <div class="history-value">
                                        @if (!empty($historyRow->perintahDisposisiItems()))
                                            <ol class="mb-0 pl-3">
                                                @foreach ($historyRow->perintahDisposisiItems() as $historyCommand)
                                                    <li>{{ $historyCommand }}</li>
                                                @endforeach
                                            </ol>
                                        @else
                                            -
                                        @endif
                                    </div>

                                    <span class="history-label">Urgensi:</span>
                                    <div class="history-value">
                                        {{ $historyRow->disposisiMemo?->urgensiDisposisi?->nama_urgensi ?? ($memo->sifat_memo ?? '-') }}
                                    </div>

                                    <span class="history-label">Catatan Disposisi:</span>
                                    <div class="history-value">
                                        {{ $historyRow->catatanDisposisiText() !== '' ? $historyRow->catatanDisposisiText() : '-' }}
                                    </div>

                                    <div class="history-meta-box mt-3">
                                        <div class="history-status">
                                            <div class="history-recipient-label">Kepada Penerima Disposisi:</div>
                                            <div class="history-recipient-value">{{ $assignmentDisplayLabel($historyRow->kepada_assignment_snapshot, $historyRow->kepada, $historyRow->kepada_jabatan_snapshot, $historyRowDate) }}</div>
                                            <div class="history-status-row">
                                                <span class="history-status-badge {{ $historyRead ? 'is-success' : 'is-danger' }}">
                                                    {{ $historyRead ? 'Sudah Dibaca' : 'Belum Dibaca' }}
                                                </span>
                                                <span class="history-status-badge {{ $historyDispositionDone ? 'is-success' : 'is-warning' }}">
                                                    {{ $historyDispositionDone ? 'Sudah Tindaklanjut' : 'Belum Tindaklanjut' }}
                                                </span>
                                            </div>
                                            <div class="mt-2">
                                                @php
                                                    $displayTanggalRow = $historyRow->tanggal
                                                        ?? $historyRow->disposisiMemo?->tanggal_mulai
                                                        ?? $memo?->tanggal_memo
                                                        ?? $historyRow->created_at;
                                                @endphp
                                                Tanggal: {{ $displayTanggalRow ? \Illuminate\Support\Carbon::parse($displayTanggalRow)->format('d-m-Y') : '-' }}
                                            </div>
                                            @if ($historyRespondedAt)
                                                <div>Tanggal Ditanggapi: {{ $historyRespondedAt->format('d-m-Y H:i') }}</div>
                                            @endif
                                        </div>

                                        <div class="history-response-box">
                                            <strong>Tanggapan:</strong>
                                            @if (filled($historyRow->tanggapan))
                                                <div class="mt-1">{{ $historyRow->tanggapan }}</div>
                                            @else
                                                <div class="text-muted font-italic mt-1">Belum ada tanggapan</div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
