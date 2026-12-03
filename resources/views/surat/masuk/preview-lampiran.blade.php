@extends('layouts.app')

@section('title', 'Preview Lampiran - ' . ($filename ?? 'Lampiran'))

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h4>Preview Lampiran</h4>
                <small class="text-muted">
                    Lampiran &mdash; {{ $filename }}
                </small>
            </div>
            <div class="col-sm-6 text-right">
                <a href="{{ $backUrl ?? route('surat.masuk.show', $suratId) }}"
                    class="btn btn-secondary btn-sm">
                    Kembali
                </a>
                @if ($fileExists ?? true)
                    <a href="{{ $downloadUrl }}" class="btn btn-primary btn-sm">
                        Download File Asli
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header bg-navy text-white">
                {{ $filename }}
            </div>
            <div class="card-body" style="min-height: 50vh; display: flex; align-items: center; justify-content: center; flex-direction: column;">
                @if (! ($fileExists ?? true))
                    <div class="text-center p-4" style="max-width: 680px;">
                        <i class="fas fa-file-pdf text-primary mb-3" style="font-size: 3.5rem;"></i>
                        <h4 class="font-weight-bold text-dark">File Fisik Asli Tersimpan di Server Produksi</h4>
                        <p class="text-muted" style="line-height: 1.6; font-size: 0.95rem;">
                            Dokumen asli <strong>{{ $filename }}</strong> (ukuran tercatat: {{ $fileSizeFormatted ?? '-' }}) tersimpan utuh dan sah di server produksi.
                            Untuk menjaga keabsahan dan keaslian dokumen resmi, sistem tidak memodifikasi atau membuat dokumen tiruan.
                        </p>
                        <div class="alert alert-light border text-left p-3 mt-3 shadow-sm">
                            <small class="text-secondary d-block font-weight-bold mb-1">
                                <i class="fas fa-info-circle text-info mr-1"></i> Direktori Penyimpanan Dokumen Asli di Komputer Lokal:
                            </small>
                            <small class="text-muted">
                                Jika ingin melihat dan menguji file fisik asli di komputer lokal, salin file asli dari server ke:<br>
                                <code class="text-primary font-weight-bold">storage/app/public/{{ $relativePath ?? '' }}</code>
                            </small>
                        </div>
                    </div>
                @elseif ($isPdf)
                    <iframe src="{{ $fileBytesUrl }}" style="width: 100%; height: 80vh; border: none;"></iframe>
                @elseif ($isImage)
                    <div class="text-center">
                        <img src="{{ $fileBytesUrl }}" alt="{{ $filename }}"
                            style="max-width: 100%; max-height: 80vh;">
                    </div>
                @else
                    <div class="text-center p-5">
                        <i class="fas fa-file-word text-primary mb-3" style="font-size: 4rem;"></i>
                        <h4 class="font-weight-bold">Pratinjau Tidak Tersedia Langsung</h4>
                        <p class="text-muted">Untuk menjaga keamanan dan format dokumen, file Office tidak dapat dipratinjau langsung di browser.</p>
                        <a href="{{ $downloadUrl }}" class="btn btn-primary btn-lg mt-3 shadow-sm">
                            <i class="fas fa-download mr-2"></i> Download File Asli
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
