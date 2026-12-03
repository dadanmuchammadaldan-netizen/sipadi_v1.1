<div class="modal-header card-header-bumn">
    <h5 class="modal-title" id="disposisiMasukMemoInfoLabel">
        Disposisi Sudah Dibuat
    </h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
<div class="modal-body text-left">
    <p class="mb-3">
        Disposisi lanjutan untuk memorandum ini sudah dibuat dan tidak dapat dibuat ulang.
    </p>
    <div class="border rounded p-3 bg-light">
        <div class="font-weight-bold mb-2">Kepada Disposisi Lanjutan</div>
        @if ($followUpPenerimaPreview->isNotEmpty())
            <ol class="disposisi-masuk-disposisi-modal-list">
                @foreach ($followUpPenerimaPreview as $penerimaLabel)
                    <li>{{ $penerimaLabel }}</li>
                @endforeach
            </ol>
            @if ($followUpPenerimaSisa > 0)
                <a href="{{ route('memorandum.disposisi.detail.show', ['detailId' => $detail->id_detail, 'context' => 'masuk']) }}"
                    class="d-inline-block mt-2">
                    +{{ $followUpPenerimaSisa }} Lihat detail
                </a>
            @endif
        @else
            <span class="text-muted">-</span>
        @endif
    </div>
</div>
<div class="modal-footer justify-content-between">
    <a href="{{ route('memorandum.disposisi.detail.history', $detail->id_detail) }}"
        class="btn btn-outline-primary btn-sm" target="_blank"
        rel="noopener">
        <i class="fas fa-history mr-1"></i> Riwayat Disposisi
    </a>
    <a href="{{ route('memorandum.disposisi.detail.cetak-memo', $detail->id_detail) }}"
        class="btn btn-primary btn-sm" target="_blank"
        rel="noopener">
        <i class="fas fa-print mr-1"></i> Cetak Disposisi
    </a>
</div>
