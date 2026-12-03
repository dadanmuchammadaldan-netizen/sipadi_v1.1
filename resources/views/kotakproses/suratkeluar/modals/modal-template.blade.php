{{-- ===================================================== --}}
{{-- MODAL: UBAH TEMPLATE FORMAT SURAT (SSOT STANDARDIZED) --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalTemplateSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalTemplateSuratKeluarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('kotakproses.suratkeluar.updateKodenaskah', $surat->id_surat_keluar) }}"
            onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menyimpan...'; } }, 10); }">
            @csrf
            @method('PUT')

            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalTemplateSuratKeluarLabel">
                        <i class="fas fa-file-alt text-primary mr-1"></i> Ubah Template Format Surat
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark mb-2">Template Format Surat</label>
                        <select name="format_surat" class="form-control select2" required
                            data-placeholder="Cari format surat...">
                            <option value="">-- Pilih --</option>
                            <option value="external" @selected(in_array(old('format_surat', $surat->format_surat ?? ''), ['external', 'Surat kepada External', 'Surat kepada Eksternal'], true))>
                                Surat kepada Eksternal
                            </option>
                            <option value="internal" @selected(in_array(old('format_surat', $surat->format_surat ?? ''), ['internal', 'Surat kepada Internal'], true))>
                                Surat kepada Internal
                            </option>
                        </select>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle mr-1"></i> Pilih sasaran surat keluar (internal perusahaan atau pihak eksternal).
                        </small>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Simpan Format
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
