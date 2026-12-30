{{-- ===================================================== --}}
{{-- MODAL: UBAH PERIHAL MEMO (ENTERPRISE FINAL) --}}
{{-- Input 1 baris + tampilkan perihal lama --}}
{{-- ===================================================== --}}

<div class="modal fade" id="modalPerihal" tabindex="-1" role="dialog" aria-labelledby="modalPerihalLabel"
    aria-hidden="true">

    <div class="modal-dialog modal-lg" role="document">

        <form method="POST" action="{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'updatePerihal', $memo->id_memo) }}">

            @csrf
            @method('PUT')

            <div class="modal-content">

                {{-- HEADER --}}
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="modalPerihalLabel">
                        Ubah Perihal Memorandum
                    </h5>

                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                {{-- BODY --}}
                <div class="modal-body">

                    <div class="form-group">
                        <label for="perihal_memo_input" class="font-weight-bold mb-2">
                            Perihal Memo
                        </label>

                        {{-- Input langsung tampilkan perihal lama --}}
                        <input id="perihal_memo_input" type="text" name="perihal" class="form-control" value="{{ $memo->perihal }}"
                            placeholder="Tulis perihal memorandum..." required>

                        <small class="text-muted d-block mt-2">
                            Perihal maksimal 255 karakter.
                        </small>
                    </div>

                </div>

                {{-- FOOTER --}}
                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Simpan Perihal
                    </button>

                </div>

            </div>
        </form>
    </div>
</div>

{{-- ===================================================== --}}
{{-- END MODAL: UBAH PERIHAL MEMO --}}
{{-- ===================================================== --}}
