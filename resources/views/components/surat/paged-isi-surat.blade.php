@php
    $isiSurat = (string) ($isiSurat ?? '');
    $renderedIsiSurat = \App\Services\MemoHtmlSanitizer::optimizeForDisplay($isiSurat);
@endphp

@if (blank($isiSurat))
    <p class="text-muted">-</p>
@else
    <style>
        .suratkeluar-static-viewer .surat-a4-sheet__content img {
            max-width: 100% !important;
            height: auto !important;
        }
    </style>
    <div class="suratkeluar-static-viewer surat-a4-sheet">
        <div class="surat-a4-sheet__content">
            {!! $renderedIsiSurat !!}
        </div>
    </div>
@endif
