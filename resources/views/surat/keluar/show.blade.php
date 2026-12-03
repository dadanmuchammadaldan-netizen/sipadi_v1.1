@extends('layouts.app')

@section('title', 'Surat Keluar')

@push('styles')
<style>
    .suratkeluar-detail-shell {
        border: 1px solid #dbe3ec;
        box-shadow: none;
    }

    .suratkeluar-detail-shell>.card-body,
    .suratkeluar-detail-shell>.card-footer {
        background: #f7f9fc;
    }

    .suratkeluar-detail-shell>.card-footer {
        border-top: 1px solid #e3e8ef;
    }

    .suratkeluar-page-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .suratkeluar-page-actions .breadcrumb {
        margin-bottom: 0;
        padding: 0.35rem 0.75rem;
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 999px;
    }

    .suratkeluar-detail-tabs {
        margin-bottom: 0;
        border-bottom: 1px solid #dfe5ec;
    }

    .suratkeluar-detail-tabs .nav-item {
        margin-bottom: -1px;
    }

    .suratkeluar-detail-tabs .nav-link {
        margin-right: 0.35rem;
        padding: 0.7rem 1rem;
        border: 1px solid transparent;
        border-top-left-radius: 0.45rem;
        border-top-right-radius: 0.45rem;
        color: #667788;
        background: #eef2f6;
        font-weight: 500;
    }

    .suratkeluar-detail-tabs .nav-link:hover {
        border-color: #dfe5ec #dfe5ec #dfe5ec;
        color: #1e5aa8;
    }

    .suratkeluar-detail-tabs .nav-link.active {
        color: #1e5aa8;
        background: #ffffff;
        border-color: #dfe5ec #dfe5ec #ffffff;
        font-weight: 600;
        box-shadow: 0 -1px 0 #ffffff, 0 1px 0 rgba(30, 90, 168, 0.05);
    }

    .suratkeluar-detail-tab-content {
        background: #f7f9fc;
        padding-top: 1rem;
    }

    .suratkeluar-tab-card {
        border: 1px solid #dfe5ec;
        border-radius: 0.5rem;
        background: #ffffff;
        overflow: hidden;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.03);
    }

    .suratkeluar-tab-card+.suratkeluar-tab-card {
        margin-top: 1rem;
    }

    .suratkeluar-detail-card-header {
        background-color: #1e5aa8;
        color: #ffffff;
        font-weight: 600;
    }

    .surat-info-row {
        padding: 1.25rem 0;
    }

    .surat-info-label {
        margin-bottom: 0.25rem;
    }

    .suratkeluar-info-person {
        color: #212529;
        line-height: 1.55;
    }

    .suratkeluar-info-person-line {
        color: #212529;
        font-weight: 400;
        line-height: 1.5;
    }

    .suratkeluar-info-person-line+.suratkeluar-info-person-line {
        margin-top: 0.1rem;
    }

    .suratkeluar-info-person-item+.suratkeluar-info-person-item {
        margin-top: 0.6rem;
        padding-top: 0.6rem;
        border-top: 1px solid #e9ecef;
    }

    .suratkeluar-info-person-number {
        color: #212529;
        font-weight: 400;
        line-height: 1.35;
        margin-bottom: 0.1rem;
    }

    .suratkeluar-info-person-note {
        color: #212529;
        font-style: normal;
        line-height: 1.45;
    }

    .suratkeluar-review-status {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1rem;
        border: 1px solid #b7e4c7;
        border-left: 4px solid #28a745;
        border-radius: 0.35rem;
        color: #176b3a;
        background: #eaf7ef;
        font-weight: 600;
    }

    .suratkeluar-review-status.is-pending {
        border-color: #bee5eb;
        border-left-color: #17a2b8;
        color: #0c5460;
        background: #e8f7fa;
    }

    .history-disposisi-modal-root .history-disposisi-modal-header {
        background: linear-gradient(135deg, #0067ac 0%, #0f7fc6 100%);
        color: #fff;
        border-bottom: 0;
        align-items: center;
    }

    .history-disposisi-modal-root .history-disposisi-modal-header .modal-title {
        color: #fff;
        font-weight: 700;
    }

    .history-disposisi-modal-root .history-disposisi-modal-header .close {
        color: #fff;
        opacity: 0.92;
        text-shadow: none;
    }

    .history-disposisi-modal-root .history-disposisi-entry {
        position: relative;
        background: #fff;
        border: 1px solid #dbe7f3;
        border-left: 4px solid #0067ac;
        border-radius: 12px;
        margin-bottom: 14px;
        padding: 18px 18px 18px 72px;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05);
    }

    .history-disposisi-modal-root .history-disposisi-icon {
        position: absolute;
        left: 16px;
        top: 18px;
        width: 40px;
        height: 40px;
        border-radius: 9999px;
        background: linear-gradient(135deg, #0067ac 0%, #1f87c9 100%);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }

    .history-disposisi-modal-root .history-disposisi-recipient-box {
        margin-top: 10px;
        padding: 13px 14px;
        border: 1px solid #d7e5f1;
        border-radius: 10px;
        background: linear-gradient(180deg, #f8fbff 0%, #f2f8fd 100%);
        box-shadow: inset 0 0 0 1px rgba(0, 103, 172, 0.02);
    }

    .history-disposisi-modal-root .history-disposisi-status {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        margin-top: 8px;
    }

    .history-disposisi-modal-root .history-disposisi-status .badge {
        font-size: 0.74rem;
        font-weight: 600;
        padding: 0.38rem 0.62rem;
        border-radius: 999px;
    }

    .history-disposisi-modal-root .history-disposisi-response-box {
        margin-top: 12px;
        padding: 12px 14px;
        border: 1px solid #cfe0ee;
        border-radius: 10px;
        background: linear-gradient(180deg, #ffffff 0%, #f7fbff 100%);
        box-shadow: inset 0 0 0 1px rgba(0, 103, 172, 0.03);
    }
</style>
@endpush

@php
$statusClass = match ($surat->status_surat) {
'selesai' => 'badge-success',
'draft' => 'badge-secondary',
'dikirim', 'menunggu_persetujuan' => 'badge-info',
'menunggu_ttd', 'menunggu_ttd_asli' => 'badge-warning',
'dibatalkan', 'batal' => 'badge-danger',
default => 'badge-light',
};

$statusLabel = match ($surat->status_surat) {
'menunggu_persetujuan' => 'Pending',
'menunggu_ttd', 'menunggu_ttd_asli' => 'Menunggu TTD',
'dibatalkan' => 'DIBATALKAN',
default => ucfirst($surat->status_surat ?? 'draft'),
};

$documentPresentation = $documentPresentation ?? [];
$documentFields = $documentPresentation['fields'] ?? [];
$formatLabel = $documentPresentation['source_label'] ?? 'Surat Keluar';
$isExternal = ($documentPresentation['source_type'] ?? null)
    === \App\Support\Surat\DocumentSourceType::EXTERNAL;

$canEdit = false;
$tujuanList = $surat->penerima ?? collect();
$tembusanList = $surat->tembusanKaryawan ?? collect();
$lampiranList = $surat->lampiranFile ?? collect();
$lampiranDisplayItems = collect($lampiranList)
    ->map(static function ($file) use ($surat): array {
        $label = $file->nama_file ?? basename((string) $file->path_file);
        $previewUrl = filled($file->path_file)
            ? route('kotakproses.suratkeluar.lampiran.preview', [$surat->id_surat_keluar, $file->id])
            : null;

        return [
            'label' => $label,
            'preview_url' => $previewUrl,
            'download_url' => $previewUrl ? $previewUrl . '?download=1' : null,
            'size_bytes' => (int) ($file->ukuran_file ?? 0),
        ];
    });
$cleanNumberPrefix = static fn($v) => trim(preg_replace('/^\s*(\d+[\.\)]\s*)+/', '', trim((string) $v)));
$tujuanDisplayItems = collect($documentFields['kepada'] ?? [])->map($cleanNumberPrefix)->filter()->values();
$tembusanDisplayItems = collect($documentFields['tembusan'] ?? [])->map($cleanNumberPrefix)->filter()->values();
$dariDisplay = $documentFields['dari'] ?? '-';
$penandatanganDisplay = $documentFields['penandatangan'] ?? '-';
$penandatanganLainDisplay = $documentFields['penandatangan_lain'] ?? '-';
$pemeriksaanSelesai = in_array($surat->status_surat, [
    \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD,
    \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
    \App\Models\SuratKeluar::STATUS_SELESAI,
    \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN,
], true);

$keterangan = $surat->keterangan ?? '-';

@endphp

@section('content')
@php
    $officialTanggalSurat = \App\Support\SuratKeluarOfficialDate::resolveOfficialTanggalSurat($surat);
@endphp
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h4>Surat Keluar</h4>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item">Surat</li>
                    <li class="breadcrumb-item"><a href="{{ route('surat.keluar') }}">Surat Keluar</a></li>
                    <li class="breadcrumb-item active">Detail</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        @foreach (['warning' => 'alert-warning', 'success' => 'alert-success', 'error' => 'alert-danger', 'info' => 'alert-info'] as $flashKey => $flashClass)
            @if (session($flashKey))
            <div class="alert {{ $flashClass }} alert-dismissible fade show" role="alert">
                {{ session($flashKey) }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            @endif
        @endforeach

        <div class="card suratkeluar-detail-shell">
            <div class="card-header card-header-bumn d-flex align-items-center">
                <h3 class="card-title mb-0 flex-grow-1">
                    Detail Surat Keluar
                    <small class="ml-2">({{ $formatLabel }})</small>
                </h3>
                <div class="d-flex align-items-center ml-auto">
                    <button type="button" class="btn btn-info btn-sm mr-2" data-toggle="modal" data-target="#modalHistoryDisposisi">
                        <i class="fas fa-history mr-1"></i> Riwayat Disposisi
                    </button>
                    <a href="{{ route('kotakproses.suratkeluar.cetak', $surat->id_surat_keluar) }}"
                        class="btn btn-success btn-sm" target="_blank">
                        <i class="fas fa-print mr-1"></i> Cetak
                    </a>
                </div>
            </div>
            <div class="card-body">
                <ul class="nav nav-tabs suratkeluar-detail-tabs">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#tab-info">Informasi Surat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#tab-isi">Isi Surat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#tab-catatan">Catatan Surat</a>
                    </li>
                </ul>

                <div class="tab-content suratkeluar-detail-tab-content">
                    <div class="tab-pane fade show active" id="tab-info">
                        <div class="card suratkeluar-tab-card surat-detail-info-card">
                            <div class="card-header suratkeluar-detail-card-header">
                                Informasi Surat
                            </div>

                            <div class="card-body p-0">
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Nomor Surat</div>
                                    <div class="col-md-9">
                                        @if ($surat->status_surat === 'draft' && blank($surat->nomor_surat))
                                        <span class="text-muted">
                                            [Nomor]/SE/{{ $surat->kode_klasifikasi ?? 'HKP.10.2/SHS.02.04.02' }}/[Tanggal]/[Bulan]/[Tahun]
                                        </span>
                                        <div class="text-danger small">
                                            No. Surat Keluar didapat setelah penandatangan menyetujui
                                        </div>
                                        @else
                                        <strong>{{ $surat->nomor_surat ?? '-' }}</strong>
                                        @endif
                                    </div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Tanggal Surat Keluar</div>
                                    <div class="col-md-9">
                                        {{ $officialTanggalSurat?->format('d-m-Y') ?? ($surat->status_surat === \App\Models\SuratKeluar::STATUS_SELESAI ? $surat->tanggal_surat?->format('d-m-Y') : '-') }}
                                    </div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Tanggal Draft Surat</div>
                                    <div class="col-md-9">{{ $surat->created_at?->format('d-m-Y') ?? '-' }}</div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Lokasi</div>
                                    <div class="col-md-9">{{ $surat->lokasi ?? '-' }}</div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Sifat Surat</div>
                                    <div class="col-md-9">{{ $surat->sifat_surat ?? '-' }}</div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Template Format Surat</div>
                                    <div class="col-md-9">{{ $formatLabel ?? '-' }}</div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Konseptor Surat</div>
                                    <div class="col-md-9 suratkeluar-info-person">
                                        {{ $dariDisplay }}
                                    </div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Penandatangan Surat</div>
                                    <div class="col-md-9 suratkeluar-info-person">
                                        {{ $penandatanganDisplay }}
                                    </div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Penandatangan Lain Surat
                                    </div>
                                    <div class="col-md-9 suratkeluar-info-person">
                                        {{ $penandatanganLainDisplay }}
                                    </div>
                                </div>

                                @if ($isExternal)
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Alamat Tujuan Surat</div>
                                    <div class="col-md-9">{{ $documentFields['alamat_tujuan'] ?? '-' }}</div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Nama Tempat/Gedung Tujuan
                                        Surat</div>
                                    <div class="col-md-9">{{ $documentFields['nama_tempat_tujuan'] ?? '-' }}</div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Kota Tujuan Surat</div>
                                    <div class="col-md-9">{{ $documentFields['kota_tujuan'] ?? '-' }}</div>
                                </div>
                                @endif

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Perihal</div>
                                    <div class="col-md-9">{{ $documentFields['perihal'] ?? '-' }}</div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Kepada</div>
                                    <div class="col-md-9">
                                        @if ($tujuanDisplayItems->isEmpty())
                                        <span>-</span>
                                        @elseif ($tujuanDisplayItems->count() > 1)
                                        <ol class="mb-0 pl-3">
                                            @foreach ($tujuanDisplayItems as $tujuanDisplayItem)
                                            <li>{{ $tujuanDisplayItem }}</li>
                                            @endforeach
                                        </ol>
                                        @else
                                        <span>{{ $tujuanDisplayItems->first() }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Tembusan</div>
                                    <div class="col-md-9">
                                        @if ($tembusanDisplayItems->isEmpty())
                                        <span>-</span>
                                        @elseif ($tembusanDisplayItems->count() > 1)
                                        <ol class="mb-0 pl-3">
                                            @foreach ($tembusanDisplayItems as $tembusanDisplayItem)
                                            <li>{{ $tembusanDisplayItem }}</li>
                                            @endforeach
                                        </ol>
                                        @else
                                        <span>{{ $tembusanDisplayItems->first() }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Keterangan</div>
                                    <div class="col-md-9">{{ $keterangan }}</div>
                                </div>

                            </div>
                        </div>

                        <div class="card suratkeluar-tab-card surat-status-card mt-3">
                            <div class="card-header suratkeluar-detail-card-header">
                                <i class="fas fa-tasks mr-2" aria-hidden="true"></i>
                                Status
                            </div>
                            <div class="card-body p-0">
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Surat</div>
                                    <div class="col-md-9">
                                        <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                    </div>
                                </div>
                                <div class="row surat-info-row px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Pemeriksaan</div>
                                    <div class="col-md-9">
                                        <div class="suratkeluar-review-status {{ $pemeriksaanSelesai ? '' : 'is-pending' }}">
                                            <i class="fas {{ $pemeriksaanSelesai ? 'fa-check-circle' : 'fa-clock' }}" aria-hidden="true"></i>
                                            <span>{{ $pemeriksaanSelesai ? 'Surat telah melalui proses pemeriksaan' : 'Surat belum melalui proses pemeriksaan' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-isi">
                        <div class="card suratkeluar-tab-card">
                            <div class="card-header suratkeluar-detail-card-header">
                                Isi Surat
                            </div>

                            <div class="card-body">
                                @include('components.surat.paged-isi-surat', [
                                    'isiSurat' => $surat->isi_surat,
                                ])

                                @include('components.surat.lampiran-surat', [
                                    'lampiranItems' => $lampiranDisplayItems,
                                    'lampiranJumlah' => $surat->lampiran,
                                    'lampiranZipUrl' => route('surat.keluar.lampiran.zip', $surat->id_surat_keluar),
                                ])
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-catatan">
                        <div class="card suratkeluar-tab-card">
                            <div
                                class="card-header suratkeluar-detail-card-header d-flex justify-content-between align-items-center">
                                <span>Catatan Surat</span>
                            </div>

                            <div class="card-body">
                                @if (filled($surat->catatan_pemeriksa))
                                <div class="alert alert-warning border mb-3">
                                    <b>Catatan Revisi</b>
                                    <br>
                                    <small class="text-muted">
                                        {{ $surat->updated_at?->format('d M Y H:i') }}
                                    </small>
                                    <div class="mt-2">
                                        {!! nl2br(e($surat->catatan_pemeriksa)) !!}
                                    </div>
                                </div>
                                @endif

                                @forelse ($surat->catatan as $catatan)
                                <div class="alert alert-light border mb-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <b>{{ $catatan->jabatan_snapshot ?? $catatan->karyawan?->jabatan?->nama_jabatan ?? '-' }}</b>
                                        <span class="badge badge-secondary">Catatan</span>
                                    </div>
                                    <small class="text-muted d-block">
                                        {{ $catatan->created_at?->format('d M Y H:i') }}
                                    </small>
                                    <div class="mt-2">
                                        {!! nl2br(e($catatan->catatan)) !!}
                                    </div>
                                </div>
                                @empty
                                @if (!filled($surat->catatan_pemeriksa))
                                <p class="text-muted text-center">Belum ada catatan surat.</p>
                                @endif
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer text-right">
                <a href="{{ route('surat.keluar') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i>
                    Kembali ke daftar
                </a>
            </div>
        </div>
    </div>
</section>

@include('surat.disposisi.modals.modal-history-disposisi', [
    'historyDetails' => $historyDetails ?? collect(),
    'detail' => $historyDisposisiDetail ?? null,
    'suratMasuk' => $suratMasukHistory ?? null,
    'isDisposisiKeluarView' => true,
])
@endsection

@push('scripts')
@endpush
