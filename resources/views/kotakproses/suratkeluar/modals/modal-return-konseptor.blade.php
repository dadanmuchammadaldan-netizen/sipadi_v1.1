{{-- ===================================================== --}}
{{-- MODAL: KEMBALIKAN KE KONSEPTOR (SURAT KELUAR) --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalReturnKonseptorSuratKeluar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" action="{{ route('kotakproses.suratkeluar.persetujuan.return', $surat->id_surat_keluar) }}"
                onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Mengembalikan...'; } }, 10); }">
                @csrf

                {{-- HEADER --}}
                <div class="modal-header bg-warning">
                    <h6 class="modal-title font-weight-bold text-dark">
                        <i class="fas fa-undo mr-1"></i> Kembalikan ke Konseptor
                    </h6>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                {{-- BODY --}}
                <div class="modal-body py-3">
                    <div class="form-group mb-0">
                        <label for="catatan_return_konseptor_sk" class="font-weight-bold text-dark">
                            Catatan Perbaikan <span class="text-danger">*</span>
                        </label>
                        <textarea id="catatan_return_konseptor_sk" name="catatan" rows="4"
                            class="form-control @error('catatan') is-invalid @enderror"
                            placeholder="Tuliskan catatan perbaikan untuk konseptor..." required>{{ old('catatan', $surat->catatan_pemeriksa ?? '') }}</textarea>
                        @error('catatan')
                            <div class="invalid-feedback mt-2">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>
                </div>

                {{-- FOOTER --}}
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-warning px-4 font-weight-bold">
                        <i class="fas fa-paper-plane mr-1"></i> Kirim untuk Perbaikan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
{{-- ===================================================== --}}
