{{-- ===================================================== --}}
{{-- MODAL: BATALKAN MEMO --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalBatalkanMemo" tabindex="-1">
    <div class="modal-dialog modal-md modal-dialog-centered">

        <div class="modal-content border-0 shadow-lg">

            <form method="POST" action="{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'batalkan', $memo->id_memo) }}">
                @csrf
                @method('PUT')

                {{-- HEADER --}}
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title fw-bold">
                        <i class="fas fa-times-circle"></i> Batalkan Memorandum
                    </h6>
                    <button type="button" class="close text-white" data-dismiss="modal">
                        ×
                    </button>
                </div>

                {{-- BODY --}}
                <div class="modal-body">

                    <p class="mb-2">
                        Apakah Anda yakin ingin membatalkan memorandum ini?
                    </p>

                    <div class="form-group">
                        <label for="alasan_batalkan_memo" class="fw-bold">Alasan Pembatalan (Opsional)</label>
                        <textarea id="alasan_batalkan_memo" name="alasan" rows="3" class="form-control" placeholder="Contoh: Salah tujuan memo..."></textarea>
                    </div>

                </div>

                {{-- FOOTER --}}
                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        Tidak Jadi
                    </button>

                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-ban"></i> Ya, Batalkan
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>
