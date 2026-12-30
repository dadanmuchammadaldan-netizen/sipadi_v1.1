<div id="modalHistoryDisposisiContainer">
    @include('memorandum.partials.modal-riwayat-disposisi', [
        'history' => $selectedDisposisiHistory ?? collect(),
        'historyPrintUrl' => $selectedDisposisiHistoryPrintUrl ?? null,
        'historyModalId' => 'modalHistoryDisposisi',
        'memo' => $memo ?? null,
    ])
</div>
