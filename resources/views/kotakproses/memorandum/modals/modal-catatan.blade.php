{{-- ===================================================== --}}
{{-- MODAL: TAMBAH CATATAN MEMO (ENTERPRISE) --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalCatatanMemo" tabindex="-1">
    <div class="modal-dialog modal-md modal-dialog-centered">

        <div class="modal-content shadow-lg border-0">

            <form method="POST" action="{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'storeCatatan', $memo->id_memo) }}">
                @csrf
                <input type="hidden" name="memo_context" value="{{ $memoContext ?? 'draft' }}">

                {{-- HEADER --}}
                <div class="modal-header bg-primary text-white">
                    <h6 class="modal-title fw-bold">
                        <i class="fas fa-sticky-note"></i> Tambah Catatan Memo
                    </h6>

                    <button type="button" class="close text-white" data-dismiss="modal">
                        ×
                    </button>
                </div>

                {{-- BODY --}}
                <div class="modal-body">

                    <div class="form-group">
                        <label class="fw-bold d-block">Jenis Catatan</label>

                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" id="catatan_jenis_umum" name="jenis" value="umum"
                                class="custom-control-input @error('jenis') is-invalid @enderror"
                                {{ old('jenis', 'umum') === 'umum' ? 'checked' : '' }}>
                            <label class="custom-control-label" for="catatan_jenis_umum">Umum</label>
                        </div>

                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" id="catatan_jenis_urgent" name="jenis" value="urgent"
                                class="custom-control-input @error('jenis') is-invalid @enderror"
                                {{ old('jenis') === 'urgent' ? 'checked' : '' }}>
                            <label class="custom-control-label" for="catatan_jenis_urgent">Urgent</label>
                        </div>

                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" id="catatan_jenis_rahasia" name="jenis" value="rahasia"
                                class="custom-control-input @error('jenis') is-invalid @enderror"
                                {{ old('jenis') === 'rahasia' ? 'checked' : '' }}>
                            <label class="custom-control-label" for="catatan_jenis_rahasia">Rahasia</label>
                        </div>

                        @error('jenis')
                            <div class="text-danger small mt-2">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="catatan_memo_input" class="fw-bold">Catatan</label>

                        <textarea id="catatan_memo_input" name="catatan" rows="4" class="form-control @error('catatan') is-invalid @enderror"
                            placeholder="Tulis catatan untuk penerima memorandum..." required>{{ old('catatan') }}</textarea>

                        @error('catatan')
                            <div class="invalid-feedback mt-2">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                </div>

                {{-- FOOTER --}}
                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Simpan
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>
