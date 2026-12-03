{{-- ===================================================== --}}
{{-- MODAL: TANDA TANGAN SURAT KELUAR (PENANDATANGAN) --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalTtdPenandatanganSuratKeluar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title font-weight-bold text-white">
                    <i class="fas fa-signature mr-1"></i> Tanda Tangani Surat Keluar
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form method="POST"
                action="{{ route('kotakproses.suratkeluar.penandatangan.approve', $surat->id_surat_keluar) }}"
                onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Memproses...'; } }, 10); }">
                @csrf

                <div class="modal-body py-3">
                    <div class="alert alert-warning border-0 shadow-sm mb-3">
                        <b class="d-block mb-1 text-dark"><i class="fas fa-exclamation-triangle mr-1 text-warning"></i> PERNYATAAN PERSETUJUAN</b>
                        <ul class="mb-0 pl-3 text-dark">
                            <li>Dokumen ini akan <b>difinalisasi</b></li>
                            <li>Tanda tangan bersifat <b>resmi & mengikat</b></li>
                            <li>Dokumen masuk arsip surat keluar</li>
                        </ul>
                    </div>

                    <p class="mb-0 text-dark">
                        Dengan ini saya menyatakan telah membaca dan <b>menyetujui seluruh isi surat keluar</b>.
                    </p>
                </div>

                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-success px-4 font-weight-bold">
                        <i class="fas fa-check mr-1"></i> Setujui & Tanda Tangani
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
{{-- ===================================================== --}}
