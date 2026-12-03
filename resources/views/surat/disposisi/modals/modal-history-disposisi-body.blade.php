@php
    $history = collect($historyDetails ?? [])
        ->sortBy(function ($historyDetail) {
            $tanggal = $historyDetail->tanggal?->format('Y-m-d')
                ?? $historyDetail->created_at?->format('Y-m-d')
                ?? '9999-12-31';
            $createdAt = $historyDetail->created_at?->format('H:i:s') ?? '23:59:59';

            return $tanggal . ' ' . $createdAt;
        })
        ->values();

    $historyPrintParams = [];
    $canPrintHistory = $detail instanceof \Illuminate\Database\Eloquent\Model
        && filled($detail->getKey());

    if ($canPrintHistory) {
        $historyPrintParams['disposisiSuratDetail'] = $detail;
    }

    if (($isDisposisiKeluarView ?? false) && $canPrintHistory) {
        $historyPrintParams['source'] = 'keluar';
    }

    $assignmentPresenter = new \App\Support\Surat\SuratDocumentPresenter();
@endphp

<style>
    .history-disposisi-modal-root .history-disposisi-modal-header {
        background: linear-gradient(135deg, #0067ac 0%, #0f7fc6 100%);
        color: #fff;
        border-bottom: 0;
        align-items: center;
    }

    .history-disposisi-modal-root .history-disposisi-modal-header .modal-title {
        color: #fff;
        font-weight: 700;
    }

    .history-disposisi-modal-root .history-disposisi-modal-header .close {
        color: #fff;
        opacity: 0.92;
        text-shadow: none;
    }

    .history-disposisi-modal-root .history-disposisi-entry {
        position: relative;
        background: #fff;
        border: 1px solid #dbe7f3;
        border-left: 4px solid #0067ac;
        border-radius: 12px;
        margin-bottom: 14px;
        padding: 18px 18px 18px 72px;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05);
    }

    .history-disposisi-modal-root .history-disposisi-icon {
        position: absolute;
        left: 16px;
        top: 18px;
        width: 40px;
        height: 40px;
        border-radius: 9999px;
        background: linear-gradient(135deg, #0067ac 0%, #1f87c9 100%);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }

    .history-disposisi-modal-root .history-disposisi-recipient-box {
        margin-top: 10px;
        padding: 13px 14px;
        border: 1px solid #d7e5f1;
        border-radius: 10px;
        background: linear-gradient(180deg, #f8fbff 0%, #f2f8fd 100%);
        box-shadow: inset 0 0 0 1px rgba(0, 103, 172, 0.02);
    }

    .history-disposisi-modal-root .history-disposisi-status {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        margin-top: 8px;
    }

    .history-disposisi-modal-root .history-disposisi-status .badge {
        font-size: 0.74rem;
        font-weight: 600;
        padding: 0.38rem 0.62rem;
        border-radius: 999px;
    }

    .history-disposisi-modal-root .history-disposisi-response-box {
        margin-top: 12px;
        padding: 12px 14px;
        border: 1px solid #cfe0ee;
        border-radius: 10px;
        background: linear-gradient(180deg, #ffffff 0%, #f7fbff 100%);
        box-shadow: inset 0 0 0 1px rgba(0, 103, 172, 0.03);
    }
</style>

<div class="mb-3">
    @if (! empty($historyPrintParams))
        <a href="{{ route('surat.disposisi.history.cetak', $historyPrintParams) }}" target="_blank" rel="noopener"
            class="btn btn-success btn-sm">
            <i class="fas fa-print"></i> Cetak
        </a>
    @else
        <button type="button" class="btn btn-success btn-sm" disabled>
            <i class="fas fa-print"></i> Cetak
        </button>
    @endif
</div>

@if ($history->isEmpty())
    <div class="history-empty">Belum ada riwayat disposisi.</div>
@else
    <div class="history-list">
        @foreach ($history as $historyItem)
            @php
                $isTembusanHistory = $historyItem->getAttribute('history_type') === 'tembusan';
                $historyRefDate = $historyItem->tanggal ?? $historyItem->created_at;
                $historyFromSnapshot = $historyItem->disposisiSuratMasuk?->assignment_snapshot;
                $historyFrom = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $historyItem->disposisiSuratMasuk?->pembuat,
                    assignment: null,
                    snapshotLabel: is_array($historyFromSnapshot) ? data_get($historyFromSnapshot, 'display_label') : null,
                    legacyLabel: (string) ($historyItem->disposisiSuratMasuk?->pembuat_jabatan_snapshot
                        ?? $historyItem->disposisiSuratMasuk?->pembuat?->jabatan?->nama_jabatan
                        ?? ''),
                    referenceDate: $historyRefDate
                );
                $historyRecipientSnapshot = $historyItem->kepada_assignment_snapshot;
                $historyRecipient = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $historyItem->kepada,
                    assignment: null,
                    snapshotLabel: is_array($historyRecipientSnapshot) ? data_get($historyRecipientSnapshot, 'display_label') : null,
                    legacyLabel: (string) ($historyItem->kepada_jabatan_snapshot
                        ?? $historyItem->kepada?->jabatan?->nama_jabatan
                        ?? ''),
                    referenceDate: $historyRefDate
                );
                $historyRead =
                    $historyItem->status_detail === 'didisposisi' ? 'Belum Dibaca' : 'Sudah Dibaca';
                $historyFollowUp = (bool) ($historyItem->getAttribute('sudah_membuat_disposisi_lanjutan') ?? false);
                $historyDate = optional($historyItem->tanggal)->format('d-m-Y')
                    ?? optional($historyItem->created_at)->format('d-m-Y');
            @endphp
            <div class="history-disposisi-entry">
                <div class="history-disposisi-icon">
                    <i class="{{ $isTembusanHistory ? 'fas fa-copy' : 'far fa-comment-alt' }}"></i>
                </div>

                <div class="mb-2">
                    <span class="badge {{ $isTembusanHistory ? 'badge-info' : 'badge-primary' }}">
                        {{ $isTembusanHistory ? 'Penerima Tembusan Disposisi' : 'Penerima Disposisi Masuk' }}
                    </span>
                </div>

                <div class="font-weight-bold text-dark mb-3" style="font-size:18px; line-height:1.5;">
                    Dari: {{ $historyFrom !== '' ? $historyFrom : '-' }}
                </div>

                <div class="mb-3">
                    <div class="font-weight-bold text-dark mb-1" style="font-size:15px;">Perintah Disposisi:
                    </div>
                    <div class="text-muted" style="line-height: 1.75;">
                        @php($historyPerintahItems = $historyItem->perintahDisposisiItems())
                        @if (!empty($historyPerintahItems))
                            {{ implode(', ', $historyPerintahItems) }}
                        @else
                            -
                        @endif
                    </div>
                </div>

                <div class="mb-3">
                    <div class="font-weight-bold text-dark mb-1" style="font-size:15px;">Urgensi:</div>
                    <div class="text-muted" style="line-height: 1.75;">
                        {{ $historyItem->disposisiSuratMasuk?->urgensiDisposisi?->nama_urgensi ?? '-' }}
                    </div>
                </div>

                <div class="mb-3">
                    <div class="font-weight-bold text-dark mb-1" style="font-size:15px;">Catatan Disposisi:
                    </div>
                    <div class="text-muted" style="line-height: 1.75;">
                        {{ $historyItem->catatanDisposisiText() !== '' ? $historyItem->catatanDisposisiText() : '-' }}
                    </div>
                </div>

                <div class="history-disposisi-recipient-box">
                    <div class="font-weight-bold text-dark mb-1" style="font-size:15px;">
                        {{ $isTembusanHistory ? 'Penerima Tembusan Disposisi:' : 'Kepada:' }}
                    </div>
                    <div class="text-muted" style="line-height: 1.7;">
                        <div>
                            {{ $historyRecipient !== '' ? $historyRecipient : '-' }}
                        </div>
                        <div>Tanggal: {{ $historyDate ?? '-' }}</div>
                    </div>

                    <div class="history-disposisi-status">
                        <span class="badge badge-pill {{ $historyRead === 'Sudah Dibaca' ? 'badge-success' : 'badge-danger' }}">
                            {{ $historyRead }}
                        </span>
                        <span class="badge badge-pill {{ $historyFollowUp ? 'badge-success' : 'badge-warning' }}">
                            {{ $historyFollowUp ? 'Sudah Tindaklanjut' : 'Belum Tindaklanjut' }}
                        </span>
                    </div>

                    <div class="history-disposisi-response-box">
                        <div class="font-weight-bold text-dark">Tanggapan:</div>
                        @if (filled($historyItem->tanggapan))
                            <div class="text-muted mt-1" style="line-height: 1.75;">
                                {{ $historyItem->tanggapan }}</div>
                        @else
                            <div class="text-muted font-italic mt-1">Belum ada tanggapan disposisi.</div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
