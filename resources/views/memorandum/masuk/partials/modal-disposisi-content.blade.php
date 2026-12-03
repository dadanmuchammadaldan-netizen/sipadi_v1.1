@php
    $modalKepada = collect($kepadaLabels ?? []);
    $modalTembusan = collect($tembusanLabels ?? []);
@endphp

<div class="modal-header card-header-bumn">
    <h5 class="modal-title" id="memoMasukDisposisiGlobalModalLabel">
        Disposisi Sudah Dibuat
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
<div class="modal-body text-left">
    <p class="mb-3">Disposisi untuk memorandum ini sudah dibuat dan tidak dapat dibuat ulang.</p>
    <div class="border rounded p-3 bg-light">
        <div class="mb-3">
            <div class="font-weight-bold mb-2">1. Kepada Penerima disposisi :</div>
            @if ($modalKepada->isNotEmpty())
                <ol class="memo-masuk-disposisi-modal-list">
                    @foreach ($modalKepada->take(3) as $tujuan)
                        <li>{{ $tujuan }}</li>
                    @endforeach
                </ol>
                @if ($modalKepada->count() > 3)
                    <a href="javascript:void(0)" class="d-inline-block mt-2 memo-masuk-disposisi-more btn-toggle-disposisi-history" role="button"
                        title="Lihat riwayat disposisi">
                        +{{ $modalKepada->count() - 3 }} Lihat riwayat
                    </a>
                @endif
            @else
                <span class="text-muted">-</span>
            @endif
        </div>

        <div>
            <div class="font-weight-bold mb-2">2. Kepada Tembusan disposisi :</div>
            @if ($modalTembusan->isNotEmpty())
                <ol class="memo-masuk-disposisi-modal-list mb-0">
                    @foreach ($modalTembusan->take(3) as $tembusanLabel)
                        <li>{{ $tembusanLabel }}</li>
                    @endforeach
                </ol>
                @if ($modalTembusan->count() > 3)
                    <a href="javascript:void(0)" class="d-inline-block mt-2 memo-masuk-disposisi-more btn-toggle-disposisi-history" role="button"
                        title="Lihat riwayat disposisi">
                        +{{ count($modalTembusan) - 3 }} Lihat riwayat
                    </a>
                @endif
            @else
                <span class="text-muted">-</span>
            @endif
        </div>
    </div>

    <div id="memoMasukAjaxHistorySection" class="mt-4 pt-3 border-top" style="display: none;">
        <h6 class="font-weight-bold mb-3 text-primary"><i class="fas fa-history mr-1"></i> Riwayat Perjalanan Disposisi</h6>
        @include('memorandum.partials.modal-riwayat-disposisi', [
            'history' => $disposisiHistory ?? collect(),
            'historyPrintUrl' => route('kotakproses.memorandum.history.cetak', $memo->id_memo),
            'historyModalId' => 'memoMasukAjaxHistoryModal',
            'historyModalTitle' => 'Riwayat Disposisi',
            'memo' => $memo,
        ])
    </div>
</div>
<div class="modal-footer justify-content-between">
    <button type="button" class="btn btn-outline-primary btn-sm btn-toggle-disposisi-history">
        <i class="fas fa-history mr-1"></i> Riwayat Disposisi
    </button>
    <a href="{{ route('kotakproses.memorandum.history.cetak', $memo->id_memo) }}" class="btn btn-primary btn-sm" target="_blank" rel="noopener">
        <i class="fas fa-print mr-1"></i> Cetak Disposisi
    </a>
</div>
