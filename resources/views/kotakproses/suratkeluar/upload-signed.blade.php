@extends('layouts.app')

@section('title', 'SIPADI SHS - Upload TTD Basah')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h4>Upload TTD Asli</h4>
                    <small class="text-muted">Home / Detail Surat Keluar / Upload TTD Basah</small>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="{{ route('kotakproses.suratkeluar.show', $surat->id_surat_keluar) }}"
                        class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header bg-navy text-white">
                            Unggah Arsip TTD Basah
                        </div>
                        <form class="card-body" method="POST"
                            action="{{ route('suratkeluar.upload.signed', $surat->id_surat_keluar) }}"
                            enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label for="fileSignedInput">File Arsip TTD Basah</label>
                                <input type="file" name="file_signed"
                                    accept="{{ \App\Support\SuratKeluarLampiranUpload::acceptAttribute() }}" class="form-control"
                                    id="fileSignedInput" required>
                                <small class="text-muted d-block">
                                    Format file: {{ \App\Support\SuratKeluarLampiranUpload::allowedFormatsText() }}
                                </small>
                                <small class="text-muted d-block">
                                    Maksimal ukuran file: {{ \App\Support\SuratKeluarLampiranUpload::maxPerFileText() }} per file.
                                </small>
                                <small class="text-muted d-block">Upload ini hanya menambah arsip lampiran surat.</small>
                            </div>

                            @if ($signedFileExists)
                                <div class="text-right">
                                    <a href="{{ route('suratkeluar.signed.preview', $surat->id_surat_keluar) }}"
                                        target="_blank" class="btn btn-sm btn-outline-primary mb-2">
                                        Buka di Tab Baru
                                    </a>
                                </div>
                            @endif

                            <div class="border rounded p-2 bg-light" style="min-height: 360px;">
                                @if ($signedFileExists)
                                    <div id="existingPreviewWrapper">
                                        <div class="text-muted small mb-2" id="fileSignedName">File arsip saat ini</div>
                                        <iframe id="fileSignedPreview" title="Preview TTD Basah" class="w-100"
                                            style="height: 300px; border: 0;" src="{{ $signedFilePreviewUrl }}"></iframe>
                                    </div>
                                @else
                                    <div
                                        class="alert {{ $signedFileState === 'missing' ? 'alert-warning' : 'alert-info' }} mb-0">
                                        <div class="font-weight-bold text-dark mb-1">
                                            {{ $signedFileMessage }}
                                        </div>
                                        <div class="text-muted small">
                                            @if ($signedFileState === 'missing')
                                                File preview akan muncul kembali setelah upload ulang selesai.
                                            @else
                                                File preview akan muncul setelah file PDF dipilih.
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                <div class="mt-3" id="selectedPreviewWrapper" style="display: none;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="text-muted">Preview File</div>
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                            id="selectedOpenButton">
                                            Buka di Tab Baru
                                        </button>
                                    </div>
                                    <div class="text-muted small mb-2">
                                        File ini belum tersimpan sampai tombol Upload diklik.
                                    </div>
                                    <iframe id="selectedFilePreview" title="Preview File Arsip Terpilih" class="w-100"
                                        style="height: 300px; border: 0;" src="about:blank"></iframe>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end mt-3">
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-upload"></i> Upload
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header bg-light">
                            Informasi Surat
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="font-weight-bold">Nomor Surat</div>
                                <div>{{ $surat->nomor_surat }}</div>
                            </div>
                            <div class="mb-3">
                                <div class="font-weight-bold">Pembuat</div>
                                <div>{{ $surat->pembuat?->nama_karyawan ?? '-' }}</div>
                            </div>
                            <div class="mb-3">
                                <div class="font-weight-bold">Penandatangan</div>
                                <div>{{ $surat->penandatangan?->nama_karyawan ?? '-' }}</div>
                            </div>
                            @if ($signedFileExists)
                                <div class="mb-3">
                                    <div class="font-weight-bold">File Arsip TTD Basah</div>
                                    <a href="{{ route('suratkeluar.signed.preview', $surat->id_surat_keluar) }}"
                                        target="_blank">
                                        Lihat File Saat Ini
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            const fileInput = document.getElementById('fileSignedInput');
            const fileName = document.getElementById('fileSignedName');
            const filePreview = document.getElementById('fileSignedPreview');
            const existingPreviewWrapper = document.getElementById('existingPreviewWrapper');
            const selectedPreviewWrapper = document.getElementById('selectedPreviewWrapper');
            const selectedFilePreview = document.getElementById('selectedFilePreview');
            const selectedOpenButton = document.getElementById('selectedOpenButton');
            const existingFile = @json($signedFilePreviewUrl ?? null);
            let selectedObjectUrl = null;

            if (existingFile) {
                if (filePreview) {
                    filePreview.src = existingFile;
                }
                if (fileName) {
                    fileName.textContent = 'File saat ini';
                }
            }

            if (fileInput && fileName) {
                fileInput.addEventListener('change', function() {
                    const file = this.files && this.files[0] ? this.files[0] : null;

                    if (!file) {
                        fileName.textContent = existingFile ? 'File saat ini' : 'Belum ada file dipilih.';
                        if (filePreview) {
                            filePreview.src = existingFile || 'about:blank';
                        }
                        if (existingPreviewWrapper) {
                            existingPreviewWrapper.style.display = 'block';
                        }
                        if (selectedPreviewWrapper) {
                            selectedPreviewWrapper.style.display = 'none';
                        }
                        if (selectedFilePreview) {
                            selectedFilePreview.src = 'about:blank';
                        }
                        if (selectedObjectUrl) {
                            URL.revokeObjectURL(selectedObjectUrl);
                            selectedObjectUrl = null;
                        }
                        return;
                    }

                    fileName.textContent = file.name;
                    if (selectedObjectUrl) {
                        URL.revokeObjectURL(selectedObjectUrl);
                    }
                    selectedObjectUrl = URL.createObjectURL(file);
                    if (selectedFilePreview) {
                        selectedFilePreview.src = selectedObjectUrl;
                    }
                    if (existingPreviewWrapper) {
                        existingPreviewWrapper.style.display = 'none';
                    }
                    if (selectedOpenButton) {
                        selectedOpenButton.onclick = function() {
                            window.open(selectedObjectUrl, '_blank');
                        };
                    }
                    if (selectedPreviewWrapper) {
                        selectedPreviewWrapper.style.display = 'block';
                    }
                });
            }
        });
    </script>
@endpush
