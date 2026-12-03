{{-- ===================================================== --}}
{{-- MODAL: HAPUS PENANDATANGAN LAIN (SSOT STANDARDIZED) --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalHapusPenandatanganLainSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalHapusPenandatanganLainSuratKeluarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('kotakproses.suratkeluar.updatePenandatanganLain', $surat->id_surat_keluar) }}"
            onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menghapus...'; } }, 10); }">
            @csrf
            @method('PUT')

            <input type="hidden" name="penandatangan_lain_id" value="">

            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold" id="modalHapusPenandatanganLainSuratKeluarLabel">
                        <i class="fas fa-trash-alt mr-1"></i> Hapus Penandatangan Lain
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p class="mb-0">
                        Apakah Anda yakin ingin menghapus penandatangan lain dari surat keluar ini?
                    </p>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold">
                        <i class="fas fa-trash-alt mr-1"></i> Ya, Hapus
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
