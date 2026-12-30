{{-- ===================================================== --}}
{{-- MODAL: UBAH SIFAT MEMO (FINAL SHS) --}}
{{-- Pilihan hanya: Umum / Rahasia --}}
{{-- ===================================================== --}}

<div class="modal fade" id="modalSifat" tabindex="-1" role="dialog" aria-labelledby="modalSifatLabel" aria-hidden="true">

    <div class="modal-dialog modal-md" role="document">

        <form method="POST" action="{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'updateSifat', $memo->id_memo) }}">

            @csrf
            @method('PUT')

            <div class="modal-content">

                {{-- HEADER --}}
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="modalSifatLabel">
                        Ubah Sifat Memorandum
                    </h5>

                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                {{-- BODY --}}
                <div class="modal-body">

                    <p class="text-muted mb-3">
                        Pilih sifat memorandum:
                    </p>

                    {{-- ===============================
                        RADIO OPTIONS (2 PILIHAN)
                    =============================== --}}

                    {{-- UMUM --}}
                    <div class="custom-control custom-radio mb-3">
                        <input type="radio" id="sifat_umum" name="sifat_memo" value="umum"
                            class="custom-control-input" {{ $memo->sifat_memo == 'umum' ? 'checked' : '' }}>

                        <label class="custom-control-label font-weight-bold" for="sifat_umum">
                            Umum
                            <span class="text-muted small d-block">
                                Memo biasa tanpa klasifikasi khusus.
                            </span>
                        </label>
                    </div>

                    {{-- RAHASIA --}}
                    <div class="custom-control custom-radio">
                        <input type="radio" id="sifat_rahasia" name="sifat_memo" value="rahasia"
                            class="custom-control-input" {{ $memo->sifat_memo == 'rahasia' ? 'checked' : '' }}>

                        <label class="custom-control-label font-weight-bold" for="sifat_rahasia">
                            Rahasia
                            <span class="text-muted small d-block">
                                Informasi terbatas dan tidak untuk umum.
                            </span>
                        </label>
                    </div>

                </div>

                {{-- FOOTER --}}
                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Simpan Sifat
                    </button>

                </div>

            </div>
        </form>
    </div>
</div>

{{-- ===================================================== --}}
{{-- END MODAL: UBAH SIFAT MEMO --}}
{{-- ===================================================== --}}
