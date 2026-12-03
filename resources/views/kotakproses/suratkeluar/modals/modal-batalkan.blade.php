{{-- ===================================================== --}}
{{-- MODAL: BATALKAN SURAT KELUAR --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalBatalkanSuratKeluar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="{{ route('kotakproses.suratkeluar.batalkan', $surat->id_surat_keluar) }}"
                onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Membatalkan...'; } }, 10); }">
                @csrf
                @method('PUT')

                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold text-white">
                        <i class="fas fa-times-circle mr-1"></i> Batalkan Surat Keluar
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body py-3">
                    <p class="mb-3 text-dark font-weight-bold">Apakah Anda yakin ingin membatalkan surat keluar ini?</p>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark">Alasan Pembatalan (Opsional)</label>
                        <textarea name="alasan" rows="3" class="form-control" placeholder="Contoh: Salah tujuan surat atau draf dibatalkan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Tidak Jadi</button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold">
                        <i class="fas fa-trash-alt mr-1"></i> Ya, Batalkan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
{{-- ===================================================== --}}
