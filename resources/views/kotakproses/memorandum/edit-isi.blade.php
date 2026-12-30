@extends('layouts.app')

@php
    $isNotaDinasDoc = $memo->isNotaDinas();
    $docLabel = $isNotaDinasDoc ? 'Nota Dinas' : 'Memorandum';
    $docLower = strtolower($docLabel);
    $kpPrefix = $isNotaDinasDoc ? 'kotakproses.notadinas.' : 'kotakproses.memorandum.';
@endphp

@section('title', 'Edit Isi '.$docLabel)

@push('styles')
    <style>
        .memo-isi-editor-page .content > .container-fluid {
            padding-left: clamp(0.5rem, 1.5vw, 1.25rem);
            padding-right: clamp(0.5rem, 1.5vw, 1.25rem);
        }
    </style>
@endpush


@section('content')

    <section class="content-header">
        <div class="container-fluid">
            <h4 class="mb-0">Edit Isi {{ $docLabel }}</h4>
            <small class="text-muted">
                Perbarui isi {{ $docLower }} draft dengan format surat resmi
            </small>
        </div>
    </section>

    <section class="content memo-isi-editor-page">
        <div class="container-fluid">

            <div class="card shadow-sm border-0">

                <div class="card-header bg-primary text-white">
                    <b><i class="fas fa-file-alt"></i> Edit Isi {{ $docLabel }}</b>
                </div>

                <div class="card-body">

                    <form method="POST" action="{{ route($kpPrefix.'updateIsi', $memo->id_memo) }}"
                        id="memo-edit-isi-form">
                        @csrf
                        @method('PUT')

                        <textarea name="isi_memo" id="editor" class="form-control @error('isi_memo') is-invalid @enderror">
{{ old('isi_memo', $memo->isi_memo) }}
</textarea>

                        @error('isi_memo')
                            <div class="invalid-feedback d-block mt-2">
                                {{ $message }}
                            </div>
                        @enderror


                        <div class="mt-4 d-flex justify-content-end">

                            <a href="{{ route($kpPrefix.'show', $memo->id_memo) }}"
                                class="btn btn-secondary px-4 mr-2">
                                <i class="fas fa-arrow-left"></i> Batal
                            </a>

                            <button type="submit" class="btn btn-success px-4">
                                <i class="fas fa-save"></i> Simpan Perubahan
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
        'tinymceSelector' => '#editor',
        'tinymceDisableDefaultTypography' => true,
        'tinymceLineHeight' => '1.4',
        'tinymcePreserveSuratSpacing' => true,
    ])

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('memo-edit-isi-form');

            if (!form) {
                return;
            }

            form.addEventListener('submit', function() {
                const editor = tinymce.get('editor');

                if (editor) {
                    editor.save();
                } else {
                    tinymce.triggerSave();
                }
            });
        });
    </script>
@endpush
