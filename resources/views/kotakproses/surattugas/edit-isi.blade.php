@extends('layouts.app')

@section('title', 'SIPADI SHS - Ubah Isi Surat Tugas')

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-7">
                <ol class="breadcrumb p-0 mb-1 bg-transparent">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Kotak Proses</li>
                    <li class="breadcrumb-item"><a href="{{ route('kotakproses.surattugas.show', $surat->id_surat_tugas) }}">Surat Tugas</a></li>
                    <li class="breadcrumb-item active">Ubah Isi</li>
                </ol>
                <h1 class="mb-0 text-dark font-weight-bold">Ubah Isi Surat Tugas</h1>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-primary text-white">
                <strong>Isi Surat Tugas</strong>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('kotakproses.surattugas.updateIsiSurat', $surat->id_surat_tugas) }}" id="surat-tugas-edit-isi-form">
                    @csrf
                    @method('PUT')
                    <textarea id="editor_isi_surat_tugas" name="isi_surat" class="form-control">{{ old('isi_surat', $surat->isi_surat) }}</textarea>
                    <div class="mt-3 d-flex justify-content-end">
                        <a href="{{ route('kotakproses.surattugas.show', $surat->id_surat_tugas) }}" class="btn btn-secondary mr-2">Batal</a>
                        <button type="submit" class="btn btn-primary">Simpan</button>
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
    'tinymceSelector' => '#editor_isi_surat_tugas',
    'tinymceHeight' => 720,
    'tinymceMinHeight' => 720,
    'tinymceToolbarSticky' => true,
])
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('surat-tugas-edit-isi-form');

        if (!form) {
            return;
        }

        form.addEventListener('submit', function () {
            if (typeof tinymce !== 'undefined') {
                tinymce.triggerSave();
            }
        });
    });
</script>
@endpush
