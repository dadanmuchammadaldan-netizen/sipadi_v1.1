{{-- ===================================================== --}}
{{-- MODAL: KEMBALIKAN KE KONSEPTOR (PEMERIKSA) --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalReturnKonseptor" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">

        <div class="modal-content">

            @php
                $returnRoute = $memo->status_memo === 'menunggu_ttd'
                    ? route(($modPrefix ?? 'memorandum.').'penandatangan.return', $memo->id_memo)
                    : route(($modPrefix ?? 'memorandum.').'pemeriksa.return', $memo->id_memo);
            @endphp
            <form method="POST" action="{{ $returnRoute }}" onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Mengembalikan...'; } }, 10); }">
                @csrf

                {{-- HEADER --}}
                <div class="modal-header bg-warning">
                    <h6 class="modal-title font-weight-bold">
                        <i class="fas fa-undo"></i> Kembalikan ke Konseptor
                    </h6>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                {{-- BODY --}}
                <div class="modal-body">
                    <div class="form-group">
                        <label for="catatan_return_konseptor" class="font-weight-bold">
                            Catatan Perbaikan <span class="text-danger">*</span>
                        </label>
                        <textarea id="catatan_return_konseptor" name="catatan" class="form-control" rows="4" placeholder="Tuliskan catatan perbaikan untuk konseptor..."
                            required></textarea>
                    </div>
                </div>

                {{-- FOOTER --}}
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-paper-plane"></i> Kirim untuk Perbaikan
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>
{{-- ===================================================== --}}
