@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        <div class="card card-outline mb-3" style="border-top: 4px solid #84C725;">
            <div class="card-header card-header-bumn">
                <h3 class="card-title mb-0">Arsip Legacy Nadira</h3>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">Arsip Legacy Nadira bersifat read-only dan dikelompokkan berdasarkan
                    direktorat hasil validasi migrasi.</p>
                <div class="row">
                    @foreach ($folders as $folder)
                        <div class="col-12 col-sm-6 col-lg-4 col-xl-3 mb-3">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-folder-fill text-warning mr-2" style="font-size: 1.6rem;"></i>
                                            <h6 class="mb-0 font-weight-bold">{{ $folder['nama'] }}</h6>
                                        </div>
                                    </div>
                                    <p class="mb-1 text-muted">Dokumen: {{ $folder['jumlah'] }}</p>
                                    <p class="mb-1 text-muted">Tahun: {{ $folder['tahun'] }}</p>
                                    <p class="mb-2 text-muted small">Jenis: Memo, SK Internal, SK External, Surat Masuk</p>
                                    <a href="{{ route('arsip-tes.legacy-nadira.show', ['direktorat' => \Illuminate\Support\Str::slug($folder['nama'])]) }}"
                                        class="btn btn-sm"
                                        style="background-color: #0067AC; border-color: #0067AC; color: #fff;">Lihat Arsip</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
