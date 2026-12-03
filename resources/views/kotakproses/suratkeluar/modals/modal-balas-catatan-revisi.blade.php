{{-- ===================================================== --}}
{{-- MODAL: BALAS CATATAN REVISI (SSOT STANDARDIZED) --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalBalasCatatanRevisiSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalBalasCatatanRevisiSuratKeluarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('kotakproses.suratkeluar.storeCatatan', $surat->id_surat_keluar) }}"
            onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Mengirim...'; } }, 10); }">
            @csrf
            <input type="hidden" name="jenis" value="balasan_revisi">

            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalBalasCatatanRevisiSuratKeluarLabel">
                        <i class="fas fa-reply text-primary mr-1"></i> Balas Catatan Revisi
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark mb-2">Balasan Konseptor <span class="text-danger">*</span></label>
                        <textarea name="catatan" rows="4" class="form-control @error('catatan') is-invalid @enderror"
                            placeholder="Tulis penjelasan atas perbaikan yang telah dilakukan..." required>{{ old('jenis') === 'balasan_revisi' ? old('catatan') : '' }}</textarea>
                        @error('catatan')
                            <div class="invalid-feedback mt-2">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success px-4 font-weight-bold">
                        <i class="fas fa-paper-plane mr-1"></i> Simpan Balasan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
