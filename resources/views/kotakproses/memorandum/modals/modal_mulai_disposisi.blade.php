<div class="modal fade" id="modalMulaiDisposisi" tabindex="-1" role="dialog" aria-labelledby="modalMulaiDisposisiLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route(($isNotaDinasDoc ?? false) ? 'nota-dinas.disposisi.memo.buat' : 'disposisi.memo.buat', $memo->id_memo) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalMulaiDisposisiLabel">Mulai Disposisi</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">Mulai disposisi untuk {{ strtolower($docTitle ?? 'memorandum') }} ini?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">OK</button>
                </div>
            </form>
        </div>
    </div>
</div>
