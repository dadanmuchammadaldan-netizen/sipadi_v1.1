<div class="modal fade" id="modalBatalkanFinalMemo" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <form method="POST" action="{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'batalkanFinal', $memo->id_memo) }}">
            @csrf
            @method('PUT')

            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-ban"></i> Batalkan Dokumen</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        Dokumen final akan dinyatakan <strong>DIBATALKAN</strong>. Dokumen tidak dihapus dan histori tetap tersimpan.
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold" for="memo_final_alasan_pembatalan">Alasan Pembatalan <span class="text-danger">*</span></label>
                        <textarea id="memo_final_alasan_pembatalan" name="alasan_pembatalan" rows="4" class="form-control" required minlength="5" maxlength="2000" placeholder="Tuliskan alasan pembatalan dokumen final..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-ban"></i> Ya, Batalkan Dokumen</button>
                </div>
            </div>
        </form>
    </div>
</div>