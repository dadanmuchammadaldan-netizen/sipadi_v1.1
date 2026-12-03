{{-- ===================================================== --}}
{{-- MODAL: BATALKAN DOKUMEN FINAL (SSOT STANDARDIZED) --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalBatalkanFinalSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalBatalkanFinalSuratKeluarLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('kotakproses.suratkeluar.batalkanFinal', $surat->id_surat_keluar) }}"
            onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Membatalkan...'; } }, 10); }">
            @csrf
            @method('PUT')

            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold" id="modalBatalkanFinalSuratKeluarLabel">
                        <i class="fas fa-ban mr-1"></i> Batalkan Dokumen Final
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="alert alert-warning py-2 mb-3">
                        <i class="fas fa-exclamation-triangle mr-1"></i> Dokumen final akan dinyatakan <strong>DIBATALKAN</strong>. Dokumen tidak dihapus dan histori tetap tersimpan.
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark mb-2" for="surat_final_alasan_pembatalan">
                            Alasan Pembatalan <span class="text-danger">*</span>
                        </label>
                        <textarea id="surat_final_alasan_pembatalan" name="alasan_pembatalan" rows="4" class="form-control"
                            required minlength="5" maxlength="2000" placeholder="Tuliskan alasan pembatalan dokumen final ini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold">
                        <i class="fas fa-ban mr-1"></i> Ya, Batalkan Dokumen
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
