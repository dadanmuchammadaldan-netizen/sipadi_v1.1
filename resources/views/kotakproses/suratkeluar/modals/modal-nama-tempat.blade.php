{{-- ===================================================== --}}
{{-- MODAL: UBAH NAMA TEMPAT/GEDUNG SURAT KELUAR --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalNamaTempatSuratKeluar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST"
                action="{{ route('kotakproses.suratkeluar.updateNamaTempatTujuan', $surat->id_surat_keluar) }}"
                onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menyimpan...'; } }, 10); }">
                @csrf
                @method('PUT')

                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark">
                        <i class="fas fa-building text-primary mr-1"></i> Ubah Nama Tempat / Gedung
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body py-3">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark">Nama Tempat / Gedung</label>
                        <input type="text" name="nama_tempat_tujuan" class="form-control"
                            value="{{ old('nama_tempat_tujuan', $surat->nama_tempat_tujuan) }}"
                            placeholder="Contoh: Gedung A Lt. 3 (kosongkan jika tidak ada)...">
                        <small class="text-muted d-block mt-2">
                            Kosongkan isian di atas jika ingin menghapus nama tempat/gedung.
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
