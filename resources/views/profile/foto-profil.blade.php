@extends('layouts.app')

@section('title', 'Ubah Foto Profil')

@section('content')
@php
$defaultAvatar = asset('assets/img/default-avatar.png');
$foto = trim((string) (auth()->user()->foto_profil ?? ''));
$hasValidFotoProfil = $foto !== '' &&
    strtolower($foto) !== 'null' &&
    \Illuminate\Support\Str::startsWith($foto, ['foto_profil/', 'data-karyawan/foto-profil/']) &&
    \Illuminate\Support\Facades\Storage::disk('public')->exists($foto);

if ($hasValidFotoProfil) {
    $fotoPath = public_path('storage/' . $foto);
    $canServeFoto = is_file($fotoPath) && is_readable($fotoPath);
    $fotoVersion = $canServeFoto ? (filemtime($fotoPath) ?: time()) : time();
    $fotoSaatIni = $canServeFoto
        ? asset('storage/' . $foto) . '?v=' . $fotoVersion
        : $defaultAvatar;
} else {
    $fotoSaatIni = $defaultAvatar;
}
@endphp

<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Ubah Foto Profil</h1>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header card-header-bumn">
                <h3 class="card-title">Foto Profil Saya</h3>
            </div>

            <form action="{{ route('profil.foto.update') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="card-body">
                    <div class="row mb-4 justify-content-center text-center">
                        <div class="col-md-4">
                            <div class="font-weight-bold mb-2">Foto Saat Ini</div>
                            <div class="rounded-circle elevation-1 mx-auto"
                                style="width: 120px; height: 120px; overflow: hidden;">
                                <img id="foto-saat-ini" src="{{ $fotoSaatIni }}" alt="Foto Saat Ini"
                                    style="width: 100%; height: 100%; object-fit: cover; object-position: center;">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="font-weight-bold mb-2">Preview Foto Baru</div>
                            <div class="rounded-circle elevation-1 mx-auto"
                                style="width: 120px; height: 120px; overflow: hidden;">
                                <img id="foto-preview-baru" src="{{ $fotoSaatIni }}" alt="Preview Foto Baru"
                                    style="width: 100%; height: 100%; object-fit: cover; object-position: center;">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="foto_profil">Upload Foto Profil</label>
                        <input type="file" class="form-control @error('foto_profil') is-invalid @enderror"
                            id="foto_profil" name="foto_profil" accept=".jpg,.jpeg,.png,.webp,image/*" required>
                        <small class="form-text text-muted">Format: jpg, jpeg, png, webp. Maksimal 2MB.</small>

                        @error('foto_profil')
                        <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputFoto = document.getElementById('foto_profil');
    const previewBaru = document.getElementById('foto-preview-baru');

    if (!inputFoto || !previewBaru) return;

    inputFoto.addEventListener('change', function(event) {
        const file = event.target.files && event.target.files[0];
        if (!file) return;

        const objectUrl = URL.createObjectURL(file);
        previewBaru.src = objectUrl;
    });
});
</script>
@endpush
