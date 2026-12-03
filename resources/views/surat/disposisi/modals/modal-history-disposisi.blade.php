<div class="modal fade history-disposisi-modal-root" id="modalHistoryDisposisi" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header history-disposisi-modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-history"></i> Riwayat Disposisi
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body" style="max-height: calc(100vh - 210px); overflow-y: auto;">
                @include('surat.disposisi.modals.modal-history-disposisi-body', [
                    'historyDetails' => $historyDetails,
                    'detail' => $detail,
                    'suratMasuk' => $suratMasuk ?? null,
                    'disposisiSurat' => $disposisiSurat ?? null,
                    'isDisposisiKeluarView' => $isDisposisiKeluarView ?? false,
                ])
            </div>
        </div>
    </div>
</div>
