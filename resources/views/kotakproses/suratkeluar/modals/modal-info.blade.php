@php
    $isBackdateSurat = (bool) ($surat->is_backdate ?? false);
    $tanggalInfoLabel = $isBackdateSurat ? 'Tanggal Surat Backdate' : 'Tanggal';
@endphp

<div class="modal fade" id="modalInfoSuratKeluar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Informasi Surat</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">{{ $tanggalInfoLabel }}</dt>
                    <dd class="col-sm-8">{{ $surat->tanggal_surat?->format('d/m/Y') ?? '-' }}</dd>

                    <dt class="col-sm-4">Nomor Surat</dt>
                    <dd class="col-sm-8">{{ $displayNomorSurat ?? ($surat->nomor_surat ?? '-') }}</dd>

                    <dt class="col-sm-4">Perihal</dt>
                    <dd class="col-sm-8">{{ $surat->perihal ?? '-' }}</dd>

                    <dt class="col-sm-4">Sifat Surat</dt>
                    <dd class="col-sm-8">{{ $surat->sifat_surat ?? '-' }}</dd>

                    <dt class="col-sm-4">Tujuan</dt>
                    <dd class="col-sm-8">{{ $surat->tujuan_surat ?? '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>
