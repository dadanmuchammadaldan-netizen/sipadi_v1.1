<div class="modal fade" id="modalKirimMemo" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Kirim Memorandum</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                Kirim memorandum ini ke pemeriksa?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <form method="POST" action="{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'kirim', $memo->id_memo) }}"
                    class="form-kirim-memorandum">
                    @csrf
                    <button type="submit" class="btn btn-success btn-submit-kirim-memorandum">
                        <span class="submit-text">Kirim</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(function () {
    $('.form-kirim-memorandum').on('submit', function () {
        const $form = $(this);
        const $submitButton = $form.find('.btn-submit-kirim-memorandum');

        if ($submitButton.length) {
            $submitButton.prop('disabled', true);
            $submitButton.find('.submit-text').text('Memproses...');
        }
    });
});
</script>
@endpush
