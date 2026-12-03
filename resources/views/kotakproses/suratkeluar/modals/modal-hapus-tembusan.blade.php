{{-- ===================================================== --}}
{{-- MODAL: HAPUS TEMBUSAN (SSOT STANDARDIZED) --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalHapusTembusanSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalHapusTembusanSuratKeluarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('kotakproses.suratkeluar.updateTembusan', $surat->id_surat_keluar) }}"
            onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menghapus...'; } }, 10); }">
            @csrf
            @method('PUT')

            <input type="hidden" name="tembusan_ids" value="">
            <input type="hidden" name="tembusan_internal_custom" value="">
            <input type="hidden" name="tembusan_eksternal" value="">

            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold" id="modalHapusTembusanSuratKeluarLabel">
                        <i class="fas fa-trash-alt mr-1"></i> Hapus Seluruh Tembusan
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p class="mb-0">
                        Apakah Anda yakin ingin mengosongkan seluruh daftar tembusan surat keluar ini?
                    </p>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold">
                        <i class="fas fa-trash-alt mr-1"></i> Ya, Kosongkan Tembusan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
