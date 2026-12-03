{{-- ===================================================== --}}
{{-- MODAL: ISI SURAT KELUAR (SSOT STANDARDIZED) --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalIsiSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalIsiSuratKeluarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold text-dark" id="modalIsiSuratKeluarLabel">
                    <i class="fas fa-file-alt text-primary mr-1"></i> Isi Surat Keluar
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body px-4 py-3" style="max-height: 70vh; overflow-y: auto;">
                <div class="border rounded p-3 bg-white">
                    {!! \App\Services\MemoHtmlSanitizer::optimizeSuratKeluarForDisplay((string) ($surat->isi_surat ?? '<em>-</em>')) !!}
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary px-4" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
