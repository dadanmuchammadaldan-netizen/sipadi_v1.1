@extends('layouts.app')

@section('title', 'PoC Paged.js Preview')

@push('styles')
    @vite(['resources/css/dev/paged-preview.css'])
@endpush

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-7">
                <h1 class="m-0">PoC Paged.js Preview</h1>
                <small class="text-muted">
                    Isolated preview HTML TinyMCE ke halaman A4. Tidak mengubah workflow, TinyMCE, ataupun PDF resmi.
                </small>
            </div>
            <div class="col-sm-5 text-sm-right mt-3 mt-sm-0">
                <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Kembali
                </a>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        <div class="card paged-poc-shell">
            <div class="card-header">
                <h3 class="card-title mb-0">Demo Paged Preview</h3>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <strong>PoC only.</strong>
                    HTML di bawah dianggap sebagai output TinyMCE dan tidak dimodifikasi oleh business logic.
                </div>

                <div class="paged-poc-editor-card">
                    <label for="pagedPocHtmlInput" class="font-weight-bold">Sample HTML TinyMCE</label>
                    <textarea id="pagedPocHtmlInput" class="form-control paged-poc-textarea" spellcheck="false">{{ $sampleHtml }}</textarea>
                    <div class="mt-2">
                        <button type="button" class="btn btn-primary btn-sm" id="pagedPocRenderBtn">
                            <i class="fas fa-sync-alt mr-1" aria-hidden="true"></i>Render Preview
                        </button>
                    </div>
                </div>

                <div class="paged-poc-viewer mt-4" id="pagedPocViewer">
                    <div class="paged-poc-toolbar">
                        <div class="paged-poc-toolbar-group">
                            <button type="button" class="btn btn-light btn-sm" id="pagedPocZoomOut" title="Perkecil">
                                <i class="fas fa-search-minus" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="btn btn-light btn-sm" id="pagedPocZoomIn" title="Perbesar">
                                <i class="fas fa-search-plus" aria-hidden="true"></i>
                            </button>
                            <span class="paged-poc-zoom-label" id="pagedPocZoomLabel">100%</span>
                        </div>

                        <div class="paged-poc-toolbar-group paged-poc-page-nav">
                            <button type="button" class="btn btn-light btn-sm" id="pagedPocPrevPage" title="Halaman sebelumnya">
                                <i class="fas fa-chevron-left" aria-hidden="true"></i>
                            </button>
                            <span><span id="pagedPocCurrentPage">1</span> / <span id="pagedPocTotalPages">1</span></span>
                            <button type="button" class="btn btn-light btn-sm" id="pagedPocNextPage" title="Halaman berikutnya">
                                <i class="fas fa-chevron-right" aria-hidden="true"></i>
                            </button>
                        </div>

                        <div class="paged-poc-toolbar-group">
                            <button type="button" class="btn btn-light btn-sm" id="pagedPocPrint" title="Print">
                                <i class="fas fa-print" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="btn btn-light btn-sm" id="pagedPocFullscreen" title="Fullscreen">
                                <i class="fas fa-expand" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="paged-poc-preview-scroll" id="pagedPocPreviewScroll">
                        <div id="pagedPocPreviewOutput" class="paged-poc-preview-output"></div>
                    </div>
                </div>

                <div id="pagedPocSource" class="paged-poc-source" aria-hidden="true"></div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
    @vite(['resources/js/dev/paged-preview.js'])
@endpush
