{{-- ===================================================== --}}
{{-- MODAL: UBAH PERIHAL SURAT KELUAR --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalPerihalSuratKeluar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="{{ route('kotakproses.suratkeluar.updatePerihal', $surat->id_surat_keluar) }}"
                onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menyimpan...'; } }, 10); }">
                @csrf
                @method('PUT')

                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark">
                        <i class="fas fa-edit text-primary mr-1"></i> Ubah Perihal Surat Keluar
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body py-3">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark">Perihal Surat</label>
                        <input type="text" name="perihal" class="form-control" required
                            value="{{ old('perihal', $surat->perihal) }}"
                            placeholder="Tuliskan perihal surat keluar...">
                        <small class="text-muted d-block mt-2">
                            Perihal maksimal 255 karakter.
                        </small>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
{{-- ===================================================== --}}
