<div id="modalHistoryDisposisiContainer">
    @if (!empty($selectedDisposisiHistory) && $selectedDisposisiHistory->isNotEmpty())
        @include('memorandum.partials.modal-riwayat-disposisi', [
            'history' => $selectedDisposisiHistory,
            'historyPrintUrl' => $selectedDisposisiHistoryPrintUrl ?? null,
            'historyModalId' => 'modalHistoryDisposisi',
        ])
    @else
        <div class="modal fade memo-history-foundation" id="modalHistoryDisposisi" tabindex="-1" role="dialog"
            aria-labelledby="modalHistoryDisposisiLabel" aria-hidden="true"
            data-ajax-url="{{ route('memorandum.masuk.modal-disposisi', ['id' => $memo->id_memo, 'view' => 'history_modal']) }}">
            <div class="modal-dialog modal-dialog-scrollable history-modal-dialog" role="document">
                <div class="modal-content history-modal-content">
                    <div class="modal-header history-modal-header">
                        <h4 class="modal-title history-modal-title" id="modalHistoryDisposisiLabel">
                            <i class="fas fa-history mr-1"></i> Riwayat Disposisi
                        </h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body history-modal-body text-center py-5" id="modalHistoryDisposisiBody">
                        <div class="spinner-border text-primary mb-2" role="status">
                            <span class="sr-only">Memuat...</span>
                        </div>
                        <p class="text-muted mb-0">Memuat riwayat disposisi...</p>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
