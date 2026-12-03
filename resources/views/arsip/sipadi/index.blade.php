@extends('layouts.app')

@php($arsipSipadiRouteBase = request()->routeIs('arsip.sipadi*') ? 'arsip.sipadi' : 'arsip-tes.sipadi')

@section('content')
<div class="container-fluid">
    <div class="card card-outline mb-3" style="border-top: 4px solid #84C725;">
        <div class="card-header card-header-bumn">
            <h3 class="card-title mb-0">Arsip SIPADI per Direktorat</h3>
        </div>
        <div class="card-body">
            <div class="row">
                @forelse ($folders as $folder)
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center mb-2">
                                <i class="bi bi-folder-fill text-warning mr-2" style="font-size: 1.6rem;"></i>
                                <h6 class="mb-0 font-weight-bold">{{ $folder['nama'] }}</h6>
                            </div>
                            <p class="mb-1 text-muted">Dokumen: {{ $folder['jumlah'] }}</p>
                            <p class="mb-2 text-muted">Tahun: {{ $folder['tahun'] }}</p>
                            <a href="{{ route($arsipSipadiRouteBase . '.show', ['direktorat' => $folder['slug']]) }}"
                                class="btn btn-sm"
                                style="background-color: #0067AC; border-color: #0067AC; color: #fff;">Lihat Arsip</a>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-12">
                    <div class="alert alert-light border mb-0">
                        Belum ada arsip SIPADI yang dapat Anda lihat.
                    </div>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
