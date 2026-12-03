{{-- ===================================================== --}}
{{-- MODAL: TAMBAH CATATAN SURAT KELUAR --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalCatatanSuratKeluar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="{{ route('kotakproses.suratkeluar.storeCatatan', $surat->id_surat_keluar) }}"
                onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menyimpan...'; } }, 10); }">
                @csrf
                <input type="hidden" name="jenis" value="catatan_penerima">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold text-white">
                        <i class="fas fa-sticky-note mr-1"></i> Tambah Catatan Surat
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body py-3">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark">
                            Isi Catatan <span class="text-danger">*</span>
                        </label>
                        <textarea name="catatan" rows="4" class="form-control @error('catatan') is-invalid @enderror"
                            placeholder="Tulis catatan yang akan terlihat oleh penerima/pemeriksa surat..." required>{{ old('catatan') }}</textarea>
                        @error('catatan')
                            <div class="invalid-feedback mt-2">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Simpan Catatan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
{{-- ===================================================== --}}
