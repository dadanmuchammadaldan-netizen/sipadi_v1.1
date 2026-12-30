{{-- ===================================================== --}}
{{-- MODAL: TANDA TANGAN MEMORANDUM (PENANDATANGAN) --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalTtdPenandatangan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">

        <div class="modal-content">

            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fas fa-signature"></i>
                    Tanda Tangani Memorandum
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <form method="POST" action="{{ route(($modPrefix ?? 'memorandum.').'penandatangan.approve', $memo->id_memo) }}">
                @csrf

                <div class="modal-body">

                    <div class="alert alert-warning">
                        <b>PERNYATAAN PERSETUJUAN</b>
                        <ul class="mb-0 mt-2">
                            <li>Dokumen ini akan <b>difinalisasi</b></li>
                            <li>Tanda tangan bersifat <b>resmi & mengikat</b></li>
                            <li>Dokumen masuk arsip memorandum</li>
                        </ul>
                    </div>

                    <p class="mb-0">
                        Dengan ini saya menyatakan telah membaca dan
                        <b>menyetujui seluruh isi memorandum</b>.
                    </p>

                </div>

                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i>
                        Setujui & Tanda Tangani
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>
{{-- ===================================================== --}}
{{-- END MODAL: TANDA TANGAN MEMORANDUM (PENANDATANGAN) --}}
{{-- ===================================================== --}}
