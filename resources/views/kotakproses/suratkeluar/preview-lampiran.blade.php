@extends('layouts.app')

@section('title', 'Preview Lampiran - ' . ($lampiran->nama_file ?? 'Lampiran'))

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h4>Preview Lampiran</h4>
                <small class="text-muted">
                    Surat Keluar #{{ $surat->id_surat_keluar }} &mdash; {{ $lampiran->nama_file }}
                </small>
            </div>
            <div class="col-sm-6 text-right">
                <a href="{{ route('kotakproses.suratkeluar.show', $surat->id_surat_keluar) }}"
                    class="btn btn-secondary btn-sm">
                    Kembali ke Detail Surat
                </a>
                <a href="{{ $downloadUrl }}" class="btn btn-primary btn-sm">
                    Download File Asli
                </a>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header bg-navy text-white">
                {{ $lampiran->nama_file }}
            </div>
            <div class="card-body" style="min-height: 70vh;">
                @if ($isPdf)
                <iframe src="{{ $filePreviewUrl }}" style="width: 100%; height: 80vh; border: none;"></iframe>
                @elseif ($isImage)
                <div class="text-center">
                    <img src="{{ $filePreviewUrl }}" alt="{{ $lampiran->nama_file }}"
                        style="max-width: 100%; max-height: 80vh;">
                </div>
                @else
                @if ($hasConvertedPdf && $convertedUrl)
                <iframe src="{{ $convertedUrl }}" style="width: 100%; height: 80vh; border: none;"></iframe>
                @else
                <div class="alert alert-warning">
                    <strong>Pratinjau tidak tersedia.</strong><br>
                    {{ $convertError ?? 'File ini tidak dapat ditampilkan langsung.' }}
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <a href="{{ request()->fullUrlWithQuery(['preview_retry' => 1]) }}" class="btn btn-warning btn-sm">
                        Refresh Halaman
                    </a>
                    <a href="{{ $downloadUrl }}" class="btn btn-primary btn-sm">
                        Download File Asli
                    </a>
                </div>
                @if (!empty($isPreparingPreview) && !empty($autoRefreshFallback))
                <script>
                    setTimeout(function() {
                        window.location.href = @json(request()->fullUrlWithQuery(['preview_retry' => 1]));
                    }, 2500);
                </script>
                @endif
                @endif
                @endif
            </div>
        </div>
    </div>
</section>
@endsection