@extends('layouts.app')

@section('title', 'SIPADI SHS - Ubah Isi Surat Keluar')

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h4>Ubah Isi Surat Keluar</h4>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item">
                        <a href="{{ route('dashboard') }}">Home</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('kotakproses.suratkeluar.show', $surat->id_surat_keluar) }}">Detail Surat</a>
                    </li>
                    <li class="breadcrumb-item active">Ubah Isi</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('suratkeluar.update.isi', $surat->id_surat_keluar) }}"
                    id="surat-keluar-edit-isi-form">
                    @csrf

                    <textarea id="editor_isi" name="isi_surat" class="form-control">{{ old('isi_surat', $surat->isi_surat) }}</textarea>

                    <div class="mt-3 d-flex justify-content-end">
                        <a href="{{ route('kotakproses.suratkeluar.show', $surat->id_surat_keluar) }}"
                            class="btn btn-secondary mr-2">
                            <i class="fas fa-arrow-left"></i> Batal
                        </a>

                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('assets/tinymce_8.3.1/tinymce/tinymce.min.js') }}"></script>
@include('partials.tinymce-surat-resmi', [
    'tinymceSelector' => '#editor_isi',
    'tinymceDisableDefaultTypography' => true,
    'tinymceLineHeight' => '1.4',
    'tinymcePreserveSuratSpacing' => true,
])
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('surat-keluar-edit-isi-form');

        if (!form) {
            return;
        }

        form.addEventListener('submit', function() {
            const editor = tinymce.get('editor_isi');

            if (editor) {
                editor.save();
            } else {
                tinymce.triggerSave();
            }
        });
    });
</script>
@endpush
