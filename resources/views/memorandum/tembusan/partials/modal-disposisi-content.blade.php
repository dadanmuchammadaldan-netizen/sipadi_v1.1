@php
    $modalTembusan = collect($tembusanLabels ?? []);
@endphp

<div class="modal-header card-header-bumn">
    <h5 class="modal-title" id="memoTembusanDisposisiGlobalModalLabel">
        Disposisi Tembusan Sudah Dibuat
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
<div class="modal-body text-left">
    <p class="mb-3">
        Disposisi untuk tembusan memorandum ini sudah dibuat dan tidak dapat dibuat ulang.
    </p>
    <div class="border rounded p-3 bg-light">
        <div>
            <div class="font-weight-bold mb-2">1. Kepada Tembusan Disposisi :</div>
            @if ($modalTembusan->isNotEmpty())
                <ol class="memo-tembusan-disposisi-modal-list mb-0">
                    @foreach ($modalTembusan->take(3) as $tembusan)
                        <li>{{ $tembusan }}</li>
                    @endforeach
                </ol>
                @if ($modalTembusan->count() > 3)
                    <a href="javascript:void(0)" class="d-inline-block mt-2 memo-tembusan-disposisi-more btn-toggle-tembusan-history" role="button"
                        title="Lihat riwayat disposisi">
                        +{{ $modalTembusan->count() - 3 }} Lihat riwayat
                    </a>
                @endif
            @else
                <span class="text-muted">Tidak ada tembusan disposisi.</span>
            @endif
        </div>
    </div>

    <div id="memoTembusanAjaxHistorySection" class="mt-4 pt-3 border-top" style="display: none;">
        <h6 class="font-weight-bold mb-3 text-primary"><i class="fas fa-history mr-1"></i> Riwayat Perjalanan Disposisi</h6>
        @include('memorandum.partials.modal-riwayat-disposisi', [
            'history' => $disposisiHistory ?? collect(),
            'historyPrintUrl' => route('kotakproses.memorandum.history.cetak', $memo->id_memo),
            'historyModalId' => 'memoTembusanAjaxHistoryModal',
            'historyModalTitle' => 'Riwayat Disposisi',
            'memo' => $memo,
        ])
    </div>
</div>
<div class="modal-footer justify-content-between">
    <button type="button" class="btn btn-outline-primary btn-sm btn-toggle-tembusan-history">
        <i class="fas fa-history mr-1"></i> Riwayat Disposisi
    </button>
    <a href="{{ route('kotakproses.memorandum.history.cetak', $memo->id_memo) }}" class="btn btn-primary btn-sm" target="_blank" rel="noopener">
        <i class="fas fa-print mr-1"></i> Cetak Disposisi
    </a>
</div>
