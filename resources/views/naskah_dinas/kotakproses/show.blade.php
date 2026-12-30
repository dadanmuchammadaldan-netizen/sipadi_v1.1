@extends('layouts.app')

@section('title', 'SIPADI SHS - Detail ' . ($dokumen->kodeNaskah?->nama_kodenaskah ?? 'Nota Dinas'))

@push('styles')
<style>
.memo-detail-card > .card {
    border: 1px solid #dbe3ec;
    box-shadow: none;
    background: #ffffff;
}
.memo-detail-card > .card > .card-header.card-header-bumn {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
    background-color: #0067AC;
    color: #ffffff;
    border-top: 4px solid #84C725;
}
.memo-detail-card-header-actions {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-left: auto;
}
.memo-detail-card > .card > .card-body {
    background: #f7f9fc;
    padding: 1rem !important;
}
.memo-detail-card .nav-tabs {
    margin-bottom: 0 !important;
    border-bottom: 1px solid #dfe5ec;
}
.memo-detail-card .nav-tabs .nav-item {
    margin-bottom: -1px;
}
.memo-detail-card .nav-tabs .nav-link {
    margin-right: 0.35rem;
    padding: 0.7rem 1rem;
    border: 1px solid transparent;
    border-top-left-radius: 0.45rem;
    border-top-right-radius: 0.45rem;
    color: #667788;
    background: #eef2f6;
    font-weight: 500;
}
.memo-detail-card .nav-tabs .nav-link:hover {
    border-color: #dfe5ec;
    color: #1e5aa8;
}
.memo-detail-card .nav-tabs .nav-link.active {
    color: #1e5aa8;
    background: #ffffff;
    border-color: #dfe5ec #dfe5ec #ffffff;
    font-weight: 600;
    box-shadow: 0 -1px 0 #ffffff, 0 1px 0 rgba(30, 90, 168, 0.05);
}
.memo-detail-card .tab-content {
    background: #f7f9fc;
    padding-top: 1rem;
}
.memo-section-card {
    border: 1px solid #dfe5ec;
    box-shadow: none;
    background: #ffffff;
    margin-bottom: 1rem;
}
.memo-detail-subheader,
.memo-detail-card .section-title {
    background-color: #1e5aa8 !important;
    color: #ffffff !important;
    border-top: 0 !important;
    border-bottom: 0 !important;
    border-radius: 0 !important;
    padding: 0.75rem 1rem !important;
    font-weight: 600;
}
.info-row {
    padding: 0.85rem 0;
    border-bottom: 1px solid #edf1f5;
}
.info-row:last-child {
    border-bottom: 0;
}
.info-label {
    font-weight: 700;
    color: #212529;
}
.nd-inline-edit-wrap {
    display: flex;
    justify-content: flex-end;
    margin-top: 0.45rem;
    gap: 0.4rem;
}
.btn-nd-ubah {
    background-color: #f4b400;
    border-color: #f4b400;
    color: #212529;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.2rem 0.75rem;
    border-radius: 999px;
}
.btn-nd-ubah:hover {
    background-color: #e0a800;
    border-color: #d39e00;
    color: #212529;
}
.memo-static-viewer.surat-a4-sheet {
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    border-radius: 0.75rem;
    padding: 1.5rem 1rem;
    display: flex;
    justify-content: center;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.memo-static-viewer .surat-a4-sheet__content {
    width: 100%;
    max-width: 210mm;
    min-height: 297mm;
    margin: 0 auto;
    padding: 25mm 20mm 25mm;
    background: #ffffff;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
    border-radius: 0.25rem;
    box-sizing: border-box;
    word-wrap: break-word;
    overflow-wrap: break-word;
    color: #1e293b;
    font-size: 11pt;
    line-height: 1.6;
}
.memo-static-viewer .surat-a4-sheet__content p {
    margin: 0 0 8px 0;
}
.memo-static-viewer .surat-a4-sheet__content ol,
.memo-static-viewer .surat-a4-sheet__content ul {
    margin: 4px 0 10px 0;
    padding-left: 24px;
}
.memo-static-viewer .surat-a4-sheet__content table {
    border-collapse: collapse;
    max-width: 100%;
    margin: 8px 0;
}
.memo-static-viewer .surat-a4-sheet__content table td,
.memo-static-viewer .surat-a4-sheet__content table th {
    padding: 4px 8px;
    vertical-align: top;
}
.select2-container {
    width: 100% !important;
}
</style>
@endpush

@section('content')
@php
    $user = auth()->user();
    $allowedIds = \App\Models\NotaDinas\NotaDinas::allowedAssignmentIdsForUser($user);
    $activeTab = request()->query('tab', 'tab-info');
    $docTitle = $dokumen->kodeNaskah?->nama_kodenaskah ?? 'Nota Dinas';
    $statusVal = (string) $dokumen->status;

    $statusBadge = match ($statusVal) {
        'draft' => ['Draft', 'badge-secondary'],
        'revisi' => ['Perlu Perbaikan', 'badge-danger'],
        'menunggu_persetujuan' => ['Menunggu Persetujuan', 'badge-info'],
        'menunggu_ttd' => ['Menunggu TTE', 'badge-warning text-dark'],
        'selesai' => ['Selesai', 'badge-success'],
        'batal' => ['DIBATALKAN', 'badge-danger'],
        default => [ucfirst(str_replace('_', ' ', $statusVal)), 'badge-light'],
    };

    $canEdit = ! in_array($statusVal, ['selesai', 'batal'], true)
        && ($user->isSuperAdmin() || in_array((int) $dokumen->pembuat_assignment_id, $allowedIds, true));

    $pendingPemeriksa = $dokumen->approvals
        ->where('role', \App\Models\DokumenNaskah\DokumenNaskahApproval::ROLE_PEMERIKSA)
        ->where('status', \App\Models\DokumenNaskah\DokumenNaskahApproval::STATUS_PENDING)
        ->first();
    $canApprovePemeriksa = $statusVal === 'menunggu_persetujuan'
        && $pendingPemeriksa
        && ($user->isSuperAdmin() || in_array((int) $pendingPemeriksa->assignment_id, $allowedIds, true));

    $pendingTtd = $dokumen->approvals
        ->where('role', \App\Models\DokumenNaskah\DokumenNaskahApproval::ROLE_PENANDATANGAN)
        ->where('status', \App\Models\DokumenNaskah\DokumenNaskahApproval::STATUS_PENDING)
        ->first();
    $canApproveTtd = $statusVal === 'menunggu_ttd'
        && $pendingTtd
        && ($user->isSuperAdmin() || in_array((int) $pendingTtd->assignment_id, $allowedIds, true));

    $kepadaList = $dokumen->penerima->where('tipe', 'kepada')->values();
    $tembusanList = $dokumen->penerima->where('tipe', 'tembusan')->values();
    $pemeriksaList = $dokumen->approvals->where('role', 'pemeriksa')->sortBy('urutan')->values();
    $penandatanganApp = $dokumen->approvals->where('role', 'penandatangan')->first();
    $catatanRows = $dokumen->approvals->filter(static fn ($a) => trim((string) ($a->catatan ?? '')) !== '');

    $selectedKepadaKeys = $kepadaList->map(fn ($p) => $p->assignment_id ? 'assign:' . $p->assignment_id : (string) $p->nama_custom)->all();
    $selectedTembusanKeys = $tembusanList->map(fn ($p) => $p->assignment_id ? 'assign:' . $p->assignment_id : (string) $p->nama_custom)->all();
    $selectedPemeriksaIds = $pemeriksaList->pluck('assignment_id')->map(fn ($v) => (int) $v)->all();

    $breadcrumbStage = match ($statusVal) {
        'draft', 'revisi' => 'Draft',
        'menunggu_persetujuan' => 'Persetujuan',
        'menunggu_ttd' => 'Finalisasi',
        default => 'Status',
    };
@endphp

<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>{{ $docTitle }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    @if (request('from') === 'masuk')
                        <li class="breadcrumb-item">Nota Dinas</li>
                        <li class="breadcrumb-item"><a href="{{ route('naskah-dinas.menu.masuk') }}">Masuk</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    @elseif (request('from') === 'keluar')
                        <li class="breadcrumb-item">Nota Dinas</li>
                        <li class="breadcrumb-item"><a href="{{ route('naskah-dinas.menu.keluar') }}">Keluar</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    @elseif (request('from') === 'tembusan')
                        <li class="breadcrumb-item">Nota Dinas</li>
                        <li class="breadcrumb-item"><a href="{{ route('naskah-dinas.menu.tembusan') }}">Tembusan</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    @else
                        <li class="breadcrumb-item">Kotak Proses</li>
                        <li class="breadcrumb-item">Nota Dinas</li>
                        <li class="breadcrumb-item">{{ $breadcrumbStage }}</li>
                        <li class="breadcrumb-item active">Detail {{ $breadcrumbStage }}</li>
                    @endif
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show">
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif

        <div class="memo-detail-card">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title mb-0">Detail {{ $docTitle }}</h3>
                    <div class="memo-detail-card-header-actions">
                        @if($dokumen->status === \App\Models\DokumenNaskah\DokumenNaskah::STATUS_SELESAI && in_array(request('from'), ['masuk', 'tembusan'], true) && ! ($hasCreatedDisposisi ?? false))
                            <a href="{{ route('naskah-dinas.disposisi.create', ['id' => $dokumen->id_dokumen, 'from' => request('from')]) }}" class="btn btn-warning btn-sm">
                                <i class="fas fa-share"></i> Buat Disposisi
                            </a>
                        @endif
                        <a href="{{ route('naskah-dinas.kotakproses.cetak', $dokumen->id_dokumen) }}" target="_blank" class="btn btn-success btn-sm">
                            <i class="fas fa-print"></i> Cetak
                        </a>
                        @if($dokumen->status === \App\Models\DokumenNaskah\DokumenNaskah::STATUS_SELESAI && $dokumen->disposisi->isNotEmpty())
                            <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#modalRiwayatDisposisiNd">
                                <i class="fas fa-search"></i> Riwayat Disposisi
                            </button>
                        @endif
                    </div>
                </div>

                <div class="card-body pb-2">
                    <ul class="nav nav-tabs mb-3">
                        <li class="nav-item">
                            <a class="nav-link {{ $activeTab === 'tab-info' ? 'active' : '' }}" data-toggle="tab" href="#tab-info">
                                Informasi {{ $docTitle }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $activeTab === 'tab-isi' ? 'active' : '' }}" data-toggle="tab" href="#tab-isi">
                                Isi {{ $docTitle }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $activeTab === 'tab-catatan' ? 'active' : '' }}" data-toggle="tab" href="#tab-catatan">
                                Catatan {{ $docTitle }}
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{-- TAB 1: INFORMASI --}}
                        <div class="tab-pane fade {{ $activeTab === 'tab-info' ? 'show active' : '' }}" id="tab-info">
                            <div class="card memo-section-card">
                                <div class="card-body">
                                    {{-- 1. Nomor --}}
                                    <div class="row info-row">
                                        <div class="col-md-3 info-label">Nomor {{ $docTitle }}</div>
                                        <div class="col-md-9">
                                            @if ($statusVal === 'selesai' && $dokumen->nomor_dokumen)
                                                <b style="font-size:15px;">{{ $dokumen->nomor_dokumen }}</b><br>
                                                <small class="text-success"><i class="fas fa-check-circle"></i> Nomor {{ strtolower($docTitle) }} resmi</small>
                                            @else
                                                <span class="text-muted">{{ $previewNomor }}</span><br>
                                                <small style="color: #c24141; font-weight: 500;">Nomor final muncul setelah penandatangan menyetujui.</small>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- 2. Status --}}
                                    <div class="row info-row">
                                        <div class="col-md-3 info-label">Status {{ $docTitle }}</div>
                                        <div class="col-md-9">
                                            <span class="badge {{ $statusBadge[1] }}">{{ $statusBadge[0] }}</span>
                                        </div>
                                    </div>

                                    {{-- 3. Tanggal Dokumen --}}
                                    <div class="row info-row">
                                        <div class="col-md-3 info-label">Tanggal {{ $docTitle }}</div>
                                        <div class="col-md-9">
                                            @if ($statusVal === 'selesai' || $dokumen->is_backdate)
                                                {{ $dokumen->tanggal_dokumen ? \Carbon\Carbon::parse($dokumen->tanggal_dokumen)->format('d/m/Y') : '-' }}
                                                @if ($dokumen->is_backdate && ! ($statusVal === 'selesai' && in_array(request('from'), ['masuk', 'tembusan'], true)))
                                                    <span class="badge badge-info ml-1">Backdate</span>
                                                @endif
                                            @else
                                                -
                                            @endif
                                        </div>
                                    </div>

                                    {{-- 4. Tanggal Draft --}}
                                    <div class="row info-row">
                                        <div class="col-md-3 info-label">Tanggal Draft {{ $docTitle }}</div>
                                        <div class="col-md-9">
                                            {{ $dokumen->tanggal_draft ? \Carbon\Carbon::parse($dokumen->tanggal_draft)->format('d/m/Y') : ($dokumen->created_at?->format('d/m/Y') ?? '-') }}
                                        </div>
                                    </div>

                                    {{-- 5. Sifat --}}
                                    <div class="row info-row">
                                        <div class="col-md-3 info-label">Sifat {{ $docTitle }}</div>
                                        <div class="col-md-9">
                                            <strong>{{ strtoupper((string) ($dokumen->sifat ?? '-')) }}</strong>
                                            @if ($canEdit)
                                                <div class="nd-inline-edit-wrap">
                                                    <button type="button" class="btn btn-nd-ubah" data-toggle="modal" data-target="#modalUbahSifat">
                                                        <i class="fas fa-edit mr-1"></i>Ubah
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- 7. Konseptor (disembunyikan setelah selesai pada sisi penerima) --}}
                                    @if(!($dokumen->status === \App\Models\DokumenNaskah\DokumenNaskah::STATUS_SELESAI && in_array(request('from'), ['masuk', 'tembusan'], true)))
                                    <div class="row info-row">
                                        <div class="col-md-3 info-label">Konseptor</div>
                                        <div class="col-md-9">
                                            <strong>{{ $dokumen->pembuatAssignment?->displayJabatanLabel() ?? '-' }}</strong>
                                            @if ($dokumen->pembuat?->nama_karyawan)
                                                - {{ $dokumen->pembuat->nama_karyawan }}
                                            @endif
                                        </div>
                                    </div>
                                    @endif

                                    {{-- 8. Penandatangan --}}
                                    <div class="row info-row">
                                        <div class="col-md-3 info-label">Penandatangan</div>
                                        <div class="col-md-9">
                                            <strong>{{ $dokumen->penandatanganAssignment?->displayJabatanLabel() ?? '-' }}</strong>
                                            @if ($dokumen->penandatangan?->nama_karyawan)
                                                - {{ $dokumen->penandatangan->nama_karyawan }}
                                            @endif
                                            @if ($canEdit)
                                                <div class="nd-inline-edit-wrap">
                                                    <button type="button" class="btn btn-nd-ubah" data-toggle="modal" data-target="#modalUbahPenandatangan">
                                                        <i class="fas fa-edit mr-1"></i>Ubah
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- 9. Tujuan / Kepada --}}
                                    <div class="row info-row">
                                        <div class="col-md-3 info-label">Tujuan {{ $docTitle }}</div>
                                        <div class="col-md-9">
                                            @forelse ($kepadaList as $p)
                                                @php
                                                    $jab = $p->nama_custom ?: ($p->jabatan_snapshot ?: ($p->assignment?->displayJabatanLabel() ?? '-'));
                                                    $nama = $p->nama_custom ? '' : ($p->karyawan?->nama_karyawan ?? '');
                                                @endphp
                                                <div class="mb-1">
                                                    {{ $loop->iteration }}. <strong>{{ $jab }}</strong>@if($nama) - {{ $nama }}@endif
                                                </div>
                                            @empty
                                                <span class="text-muted">-</span>
                                            @endforelse
                                            @if ($canEdit)
                                                <div class="nd-inline-edit-wrap">
                                                    <button type="button" class="btn btn-nd-ubah" data-toggle="modal" data-target="#modalUbahKepada">
                                                        <i class="fas fa-edit mr-1"></i>Ubah
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- 10. Distribusi --}}
                                    <div class="row info-row">
                                        <div class="col-md-3 info-label">Distribusi {{ $docTitle }}</div>
                                        <div class="col-md-9">
                                            @if ($statusVal === 'selesai')
                                                <span class="badge badge-success">Sudah Terdistribusi</span>
                                                <div class="small text-muted mt-1">Dokumen telah didistribusikan ke penerima terkait.</div>
                                            @else
                                                <span class="badge badge-light border text-muted">Belum Terdistribusi</span>
                                                <div class="small text-muted mt-1">Distribusi berjalan setelah {{ strtolower($docTitle) }} berstatus selesai.</div>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- 11. Tembusan --}}
                                    <div class="row info-row">
                                        <div class="col-md-3 info-label">Tembusan</div>
                                        <div class="col-md-9">
                                            @forelse ($tembusanList as $p)
                                                @php
                                                    $jab = $p->nama_custom ?: ($p->jabatan_snapshot ?: ($p->assignment?->displayJabatanLabel() ?? '-'));
                                                    $nama = $p->nama_custom ? '' : ($p->karyawan?->nama_karyawan ?? '');
                                                @endphp
                                                <div class="mb-1">
                                                    {{ $loop->iteration }}. <strong>{{ $jab }}</strong>@if($nama) - {{ $nama }}@endif
                                                </div>
                                            @empty
                                                <span class="text-muted">-</span>
                                            @endforelse
                                            @if ($canEdit)
                                                <div class="nd-inline-edit-wrap">
                                                    <button type="button" class="btn btn-nd-ubah" data-toggle="modal" data-target="#modalUbahTembusan">
                                                        <i class="fas fa-edit mr-1"></i>Ubah
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- 12. Perihal --}}
                                    <div class="row info-row">
                                        <div class="col-md-3 info-label">Perihal</div>
                                        <div class="col-md-9">
                                            {{ $dokumen->perihal }}
                                            @if ($canEdit)
                                                <div class="nd-inline-edit-wrap">
                                                    <button type="button" class="btn btn-nd-ubah" data-toggle="modal" data-target="#modalUbahPerihal">
                                                        <i class="fas fa-edit mr-1"></i>Ubah
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- 13. Pemeriksa --}}
                                    <div class="row info-row">
                                        <div class="col-md-3 info-label">Pemeriksa</div>
                                        <div class="col-md-9">
                                            @forelse ($pemeriksaList as $app)
                                                @php
                                                    $appBadge = match ($app->status) {
                                                        'disetujui' => ['Sudah Disetujui', 'badge-success'],
                                                        'pending' => ['Menunggu Persetujuan', 'badge-warning text-dark'],
                                                        'menunggu_giliran' => ['Menunggu Pemeriksa Sebelumnya', 'badge-info'],
                                                        'dikembalikan' => ['Dikembalikan untuk Perbaikan', 'badge-danger'],
                                                        default => [ucfirst(str_replace('_', ' ', (string) $app->status)), 'badge-secondary'],
                                                    };
                                                @endphp
                                                <div class="mb-2">
                                                    {{ $app->urutan }}. <strong>{{ $app->assignment?->displayJabatanLabel() ?? '-' }}</strong>
                                                    @if ($app->karyawan?->nama_karyawan) - {{ $app->karyawan->nama_karyawan }} @endif
                                                    <br><span class="badge {{ $appBadge[1] }}">{{ $appBadge[0] }}</span>
                                                </div>
                                            @empty
                                                <span class="text-muted">-</span>
                                            @endforelse
                                            @if ($canEdit)
                                                <div class="nd-inline-edit-wrap">
                                                    <button type="button" class="btn btn-nd-ubah" data-toggle="modal" data-target="#modalUbahPemeriksa">
                                                        <i class="fas fa-edit mr-1"></i>Ubah Assignment Pemeriksa
                                                    </button>
                                                </div>
                                                @if ($pemeriksaList->isNotEmpty())
                                                    <div class="nd-inline-edit-wrap mt-1">
                                                        <button type="button" class="btn btn-outline-primary btn-xs rounded-pill px-3" data-toggle="modal" data-target="#modalUrutanPemeriksa">
                                                            <i class="fas fa-sort mr-1"></i>Ubah Urutan
                                                        </button>
                                                    </div>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- TAB 2: ISI --}}
                        <div class="tab-pane fade {{ $activeTab === 'tab-isi' ? 'show active' : '' }}" id="tab-isi">
                            <div class="card memo-section-card mb-4">
                                <div class="memo-detail-subheader d-flex justify-content-between align-items-center">
                                    <b>Isi {{ $docTitle }}</b>
                                    @if ($canEdit || $canApprovePemeriksa || $canApproveTtd)
                                        <a href="{{ route('naskah-dinas.kotakproses.edit-isi', $dokumen->id_dokumen) }}" class="btn btn-warning btn-sm px-3">
                                            <i class="fas fa-edit"></i> Ubah Isi {{ $docTitle }}
                                        </a>
                                    @endif
                                </div>
                                <div class="card-body">
                                    <div class="memo-static-viewer surat-a4-sheet">
                                        <div class="surat-a4-sheet__content">
                                            {!! \App\Services\DokumenNaskah\NaskahHtmlSanitizer::clean($dokumen->isi_dokumen) !!}
                                        </div>
                                    </div>

                                    @php
                                        $lampiranFiles = $dokumen->files
                                            ->where('jenis', \App\Models\DokumenNaskah\DokumenNaskahFile::JENIS_LAMPIRAN)
                                            ->values();
                                        $lampiranDisplayItems = $lampiranFiles->map(static function ($file) use ($dokumen, $canEdit): array {
                                            return [
                                                'label' => $file->nama_file ?? 'Lampiran',
                                                'preview_url' => asset('storage/' . $file->path_file),
                                                'download_url' => null,
                                                'size_bytes' => (int) ($file->ukuran_file ?? 0),
                                                'delete_url' => $canEdit
                                                    ? route('naskah-dinas.kotakproses.lampiran.destroy', [
                                                        'id' => $dokumen->id_dokumen,
                                                        'fileId' => $file->id,
                                                    ])
                                                    : null,
                                            ];
                                        })->values();
                                    @endphp

                                    @include('components.surat.lampiran-surat', [
                                        'lampiranItems' => $lampiranDisplayItems,
                                        'lampiranJumlah' => $lampiranFiles->isNotEmpty() ? $lampiranFiles->count() . ' file' : '-',
                                        'lampiranJudul' => 'Lampiran ' . $docTitle,
                                        'lampiranEditTarget' => $canEdit ? '#modalLampiran' : null,
                                    ])
                                </div>
                            </div>
                        </div>

                        {{-- TAB 3: CATATAN --}}
                        <div class="tab-pane fade {{ $activeTab === 'tab-catatan' ? 'show active' : '' }}" id="tab-catatan">
                            <div class="card memo-section-card">
                                <div class="memo-detail-subheader d-flex justify-content-between align-items-center">
                                    <b><i class="fas fa-sticky-note mr-1"></i> Catatan {{ $docTitle }}</b>
                                    @if ($canEdit || $canApprovePemeriksa || $canApproveTtd)
                                        <button type="button" class="btn btn-light btn-sm" data-toggle="modal" data-target="#modalCatatanDokumen">
                                            <i class="fas fa-reply mr-1"></i> {{ $canEdit ? 'Balas Catatan' : 'Tambah Catatan' }}
                                        </button>
                                    @endif
                                </div>
                                <div class="card-body">
                                    @forelse ($catatanRows as $item)
                                        <div class="border rounded p-3 mb-2 bg-white">
                                            <div class="d-flex justify-content-between align-items-start mb-1">
                                                <div>
                                                    <strong>{{ $item->assignment?->displayJabatanLabel() ?? ucfirst($item->role) }}</strong>
                                                    @if ($item->karyawan?->nama_karyawan)
                                                        <span class="text-muted"> - {{ $item->karyawan->nama_karyawan }}</span>
                                                    @endif
                                                    <div class="small text-muted">{{ ucfirst($item->role) }}</div>
                                                </div>
                                                <small class="text-muted text-nowrap ml-2">{{ ($item->approved_at ?? $item->updated_at) ? \Carbon\Carbon::parse($item->approved_at ?? $item->updated_at)->format('d-m-Y H:i') : '-' }}</small>
                                            </div>
                                            <div class="mt-2">{!! nl2br(e($item->catatan)) !!}</div>
                                        </div>
                                    @empty
                                        <p class="text-muted text-center mb-0">Belum ada catatan untuk {{ strtolower($docTitle) }} ini.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if ((in_array($statusVal, ['draft', 'revisi'], true) && $canEdit) || $canApprovePemeriksa || $canApproveTtd)
                    <div class="card-footer bg-white d-flex justify-content-end flex-wrap" style="gap: 8px;">
                        @if (in_array($statusVal, ['draft', 'revisi'], true) && $canEdit)
                            <form action="{{ route('naskah-dinas.kotakproses.kirim', $dokumen->id_dokumen) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm font-weight-bold px-3">
                                    <i class="fas fa-paper-plane mr-1"></i> Kirim ke Pemeriksa {{ $docTitle }}
                                </button>
                            </form>
                            <button type="button" class="btn btn-danger btn-sm font-weight-bold px-3" data-toggle="modal" data-target="#modalBatalkanDokumen">
                                <i class="fas fa-times-circle mr-1"></i> Batalkan {{ $docTitle }}
                            </button>
                        @endif

                        @if ($canApprovePemeriksa)
                            <button type="button" class="btn btn-success font-weight-bold px-3" data-toggle="modal" data-target="#modalApprovePemeriksa">
                                <i class="fas fa-check mr-1"></i> Setujui
                            </button>
                            <button type="button" class="btn btn-warning font-weight-bold px-3" data-toggle="modal" data-target="#modalReturnKonseptor">
                                <i class="fas fa-undo mr-1"></i> Kembali ke Konseptor
                            </button>
                            <button type="button" class="btn btn-info font-weight-bold px-3" data-toggle="modal" data-target="#modalCatatanDokumen">
                                <i class="fas fa-sticky-note mr-1"></i> Catatan {{ $docTitle }}
                            </button>
                            <button type="button" class="btn btn-danger font-weight-bold px-3" data-toggle="modal" data-target="#modalBatalkanDokumen">
                                <i class="fas fa-times-circle mr-1"></i> Batalkan {{ $docTitle }}
                            </button>
                        @endif

                        @if ($canApproveTtd)
                            <button type="button" class="btn btn-success font-weight-bold px-3" data-toggle="modal" data-target="#modalApproveTtd">
                                <i class="fas fa-signature mr-1"></i> Setujui
                            </button>
                            <button type="button" class="btn btn-warning font-weight-bold px-3" data-toggle="modal" data-target="#modalReturnKonseptor">
                                <i class="fas fa-undo mr-1"></i> Kembali ke Konseptor
                            </button>
                            <button type="button" class="btn btn-info font-weight-bold px-3" data-toggle="modal" data-target="#modalCatatanDokumen">
                                <i class="fas fa-sticky-note mr-1"></i> Catatan {{ $docTitle }}
                            </button>
                            <button type="button" class="btn btn-danger font-weight-bold px-3" data-toggle="modal" data-target="#modalBatalkanDokumen">
                                <i class="fas fa-times-circle mr-1"></i> Batalkan {{ $docTitle }}
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- MODALS EDIT INLINE (ADOPSI MEMORANDUM) --}}
@if ($canEdit)
    @include('naskah_dinas.kotakproses.modals.edit-modals')
@endif

{{-- MODAL BATALKAN (KONSEPTOR / PEMERIKSA / PENANDATANGAN) --}}
@if ($canEdit || $canApprovePemeriksa || $canApproveTtd)
<div class="modal fade" id="modalBatalkanDokumen" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.batalkan', $dokumen->id_dokumen) }}" method="POST">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle mr-2"></i>Batalkan {{ $docTitle }}</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin membatalkan <strong>{{ $dokumen->perihal }}</strong>?</p>
                    <div class="form-group mb-0">
                        <label>Alasan Pembatalan</label>
                        <textarea name="alasan_batal" class="form-control" rows="3" placeholder="Tuliskan alasan pembatalan (opsional)..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-danger">Ya, Batalkan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- MODAL APPROVE PEMERIKSA --}}
@if ($canApprovePemeriksa)
<div class="modal fade" id="modalApprovePemeriksa" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.approvePemeriksa', $dokumen->id_dokumen) }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-check-circle mr-2"></i>Konfirmasi Persetujuan</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Apakah Anda yakin ingin menyetujui <strong>{{ $docTitle }}</strong> ini?</p>
                    <p class="text-muted small mb-0">
                        Perihal: <strong>{{ $dokumen->perihal }}</strong><br>
                        Setelah disetujui, dokumen akan otomatis diteruskan ke tahap pemeriksaan/penandatanganan berikutnya.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-check mr-1"></i>Ya, Setujui</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- MODAL APPROVE TTD --}}
@if ($canApproveTtd)
<div class="modal fade" id="modalApproveTtd" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.approveTtd', $dokumen->id_dokumen) }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-signature mr-2"></i>Konfirmasi Penandatanganan</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Apakah Anda yakin ingin menyetujui dan menandatangani <strong>{{ $docTitle }}</strong> ini?</p>
                    <p class="text-muted small mb-0">
                        Perihal: <strong>{{ $dokumen->perihal }}</strong><br>
                        Nomor resmi akan diterbitkan secara otomatis dan dokumen dinyatakan selesai.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-signature mr-1"></i>Ya, Setujui &amp; Tanda Tangani</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- MODAL CATATAN --}}
@if ($canEdit || $canApprovePemeriksa || $canApproveTtd)
<div class="modal fade" id="modalCatatanDokumen" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.storeCatatan', $dokumen->id_dokumen) }}" method="POST">
                @csrf
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-sticky-note mr-2"></i>Catatan {{ $docTitle }}</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-0">
                        <label>Catatan <span class="text-danger">*</span></label>
                        <textarea name="catatan" class="form-control" rows="4" required placeholder="Tuliskan catatan untuk dokumen ini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info"><i class="fas fa-save mr-1"></i>Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- MODAL RETURN / REVISI --}}
@if ($canApprovePemeriksa || $canApproveTtd)
<div class="modal fade" id="modalReturnKonseptor" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.return', $dokumen->id_dokumen) }}" method="POST">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Kembalikan ke Konseptor</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Alasan / Catatan Perbaikan <span class="text-danger">*</span></label>
                        <textarea name="catatan" class="form-control" rows="3" required placeholder="Tuliskan bagian yang perlu diperbaiki..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Kembalikan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if($dokumen->status === \App\Models\DokumenNaskah\DokumenNaskah::STATUS_SELESAI && $dokumen->disposisi->isNotEmpty())
@php
    $perintahMap = \App\Models\PerintahDisposisi\PerintahDisposisi::query()
        ->pluck('nama_perintah', 'id_disposisi')
        ->all();
    $riwayatDetails = $dokumen->disposisi
        ->flatMap(static fn ($d) => $d->details->map(static function ($det) use ($d) {
            $det->setRelation('disposisi', $d);
            return $det;
        }))
        ->sortBy(static fn ($det): array => \App\Support\JabatanOrder::sortKey(
            (string) ($det->dariAssignment?->jabatan?->nama_jabatan ?? ''),
            (string) ($det->dari?->nama_karyawan ?? '')
        ))
        ->values();
@endphp
<div class="modal fade" id="modalRiwayatDisposisiNd" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-history mr-1"></i> Riwayat Disposisi
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="background: #f8fafc;">
                <div class="mb-3">
                    <a href="{{ route('naskah-dinas.disposisi.riwayat.cetak', $dokumen->id_dokumen) }}" target="_blank" class="btn btn-success btn-sm">
                        <i class="fas fa-print mr-1"></i> Cetak
                    </a>
                </div>
                @foreach($riwayatDetails as $idx => $det)
                    @php
                        $pIds = collect($det->perintah_ids ?? [])->map(fn ($id) => (int) $id)->all();
                        $pNames = collect($pIds)->map(fn ($id) => $perintahMap[$id] ?? null)->filter()->values();
                        $isRead = $det->dilihat_at !== null;
                        $isDone = $det->status === \App\Models\DokumenNaskah\DokumenNaskahDisposisiDetail::STATUS_SELESAI;
                        $dispDate = ($dokumen?->is_backdate && $dokumen?->tanggal_dokumen)
                            ? \Carbon\Carbon::parse($dokumen->tanggal_dokumen)->format('d-m-Y')
                            : optional($det->created_at)->format('d-m-Y');
                        $readDate = ($dokumen?->is_backdate && $dokumen?->tanggal_dokumen)
                            ? \Carbon\Carbon::parse($dokumen->tanggal_dokumen)->format('d-m-Y')
                            : optional($det->dilihat_at)->format('d-m-Y');
                    @endphp
                    <div class="bg-white border rounded p-3 shadow-sm mb-3">
                        <div class="d-flex">
                            <div class="mr-3 d-flex flex-column align-items-center">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white font-weight-bold"
                                      style="width: 34px; height: 34px; background: #0d6efd;">
                                    {{ $idx + 1 }}
                                </span>
                                @if(!$loop->last)
                                    <div style="width: 2px; flex: 1; background: #cbd5e1; margin-top: 6px;"></div>
                                @endif
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge font-weight-bold" style="background: #e7f1ff; color: #0d6efd;">
                                        DISPOSISI #{{ $idx + 1 }}
                                    </span>
                                    <small class="text-muted" style="font-size: 0.75rem;">
                                        <i class="far fa-clock mr-1"></i>Dibuat: {{ $dispDate }} {{ optional($det->created_at)->format('H:i') }} WIB
                                    </small>
                                </div>
                                <h6 class="font-weight-bold mb-2">
                                    Dari: {{ $det->dariAssignment?->jabatan?->nama_jabatan ?? $det->dari?->nama_karyawan ?? '-' }}
                                </h6>

                                <div class="mb-2">
                                    <div class="font-weight-bold small mb-1">Perintah Disposisi:</div>
                                    <div class="row">
                                        @forelse($perintahMap as $pId => $pLabel)
                                            <div class="col-md-4 col-sm-6 mb-1">
                                                <div class="custom-control custom-checkbox" style="padding-left: 1.75rem;">
                                                    <input type="checkbox"
                                                           class="custom-control-input"
                                                           id="riwayat_p_{{ $det->id }}_{{ $pId }}"
                                                           disabled
                                                           @checked(in_array((int) $pId, $pIds, true))>
                                                    <label class="custom-control-label font-weight-normal small"
                                                           for="riwayat_p_{{ $det->id }}_{{ $pId }}"
                                                           style="color: #1f2937 !important; line-height: 1.45;">
                                                        {{ $pLabel }}
                                                    </label>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="col-12 text-muted small">-</div>
                                        @endforelse
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <div class="font-weight-bold small">Urgensi:</div>
                                    <div class="small">{{ $det->disposisi?->urgensi?->nama_urgensi ?? '-' }}</div>
                                </div>

                                <div class="mb-2">
                                    <div class="font-weight-bold small">Catatan Disposisi:</div>
                                    <div class="small">{{ $det->catatan ?: '-' }}</div>
                                </div>

                                <div class="border rounded p-3 bg-white small mt-2">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <div class="font-weight-bold text-secondary">Kepada Penerima Disposisi:</div>
                                        @if($isRead)
                                            <small class="text-muted" style="font-size: 0.75rem;">
                                                <i class="far fa-clock mr-1"></i>Dibaca: {{ $readDate }} {{ $det->dilihat_at->format('H:i') }} WIB
                                            </small>
                                        @endif
                                    </div>
                                    <div class="mb-2">{{ $det->kepadaAssignment?->jabatan?->nama_jabatan ?? $det->kepada?->nama_karyawan ?? '-' }}</div>
                                    <div class="mb-2">
                                        @if($isRead)
                                            <span class="badge mr-1" style="background: #d1fae5; color: #065f46; padding: 4px 8px;">Sudah Dibaca</span>
                                        @else
                                            <span class="badge mr-1" style="background: #fee2e2; color: #991b1b; padding: 4px 8px;">Belum Dibaca</span>
                                        @endif
                                        @if($isDone)
                                            <span class="badge" style="background: #d1fae5; color: #065f46; padding: 4px 8px;">Sudah Tindaklanjut</span>
                                        @else
                                            <span class="badge" style="background: #fef3c7; color: #92400e; padding: 4px 8px;">Belum Tindaklanjut</span>
                                        @endif
                                    </div>
                                    <div class="text-muted mb-2">Tanggal {{ $dispDate }}</div>
                                    <div style="border: 1px dashed #cbd5e1; border-radius: 6px; padding: 10px 12px; background: #fafcff;">
                                        <div class="font-weight-bold mb-1">Tanggapan:</div>
                                        @if(filled($det->tanggapan))
                                            <div>{{ $det->tanggapan }}</div>
                                        @else
                                            <div class="text-muted font-italic">Belum ada tanggapan</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif
@endsection
