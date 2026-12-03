@extends('layouts.app')

@section('title',
request()->routeIs('surat.tembusan.keluar.show')
? 'SIPADI SHS - Tembusan Surat Keluar'
: 'SIPADI SHS
- Detail Surat Keluar')

@push('styles')
<style>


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

    .surat-info-row {
        padding: 1rem 0;
    }

    @media (min-width: 768px) {
        .surat-info-row > .col-md-3 {
            flex: 0 0 260px;
            max-width: 260px;
            padding-right: 8px;
        }
        .surat-info-row > .col-md-9 {
            flex: 1;
            max-width: calc(100% - 260px);
            padding-left: 8px;
        }
    }

    .surat-info-label {
        margin-bottom: 0;
        display: flex;
        justify-content: space-between;
    }

    .surat-info-label::after {
        content: ":";
        margin-left: 0.5rem;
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

    .surat-recipient-status-section {
        padding-top: 1rem;
        padding-bottom: 1rem;
    }

    .surat-recipient-status-heading {
        margin-bottom: 0.75rem;
        color: #343a40;
        font-size: 0.95rem;
        font-weight: 700;
    }

    .surat-recipient-status-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.7rem 0;
        border-top: 1px solid #e9ecef;
    }

    .surat-recipient-status-item:first-child {
        border-top: 0;
    }

    .surat-recipient-status-recipient {
        display: flex;
        align-items: center;
        min-width: 0;
        color: #343a40;
        line-height: 1.4;
    }

    .surat-recipient-status-recipient i {
        flex: 0 0 auto;
        color: #6c757d;
    }

    .surat-recipient-status-recipient span {
        overflow-wrap: anywhere;
    }

    .surat-recipient-status-item .badge {
        flex: 0 0 auto;
        white-space: nowrap;
    }

    @media (max-width: 575.98px) {
        .surat-recipient-status-item {
            align-items: flex-start;
            flex-direction: column;
            gap: 0.45rem;
        }
    }
</style>
@endpush

@section('content')
@php
$documentFields = $documentPresentation['fields'] ?? [];
$cleanNumberPrefix = static fn($v) => trim(preg_replace('/^\s*(\d+[\.\)]\s*)+/', '', trim((string) $v)));
$documentKepada = collect($documentFields['kepada'] ?? [])->map($cleanNumberPrefix)->filter()->values();
$documentTembusan = collect($documentFields['tembusan'] ?? [])->map($cleanNumberPrefix)->filter()->values();
$documentDari = $documentFields['dari'] ?? '-';
$documentPenandatangan = $documentFields['penandatangan'] ?? '-';
$isTembusanRoute = request()->routeIs('surat.tembusan.keluar.show');
$canEdit =
!$isTembusanRoute &&
in_array(
$surat->status_surat,
[\App\Models\SuratKeluar::STATUS_DRAFT, \App\Models\SuratKeluar::STATUS_REVISI_KONSEPTOR],
true,
);
$isExternal = in_array(
$surat->format_surat,
['external', 'Surat kepada External', 'Surat kepada Eksternal'],
true,
);
$formatLabel = match (true) {
in_array($surat->format_surat, ['external', 'Surat kepada External', 'Surat kepada Eksternal'], true)
=> 'Surat kepada Eksternal',
in_array($surat->format_surat, ['internal', 'Surat kepada Internal'], true) => 'Surat kepada Internal',
    default => $surat->kodeNaskah?->nama_kodenaskah,
};
$statusClass = match ($surat->status_surat) {
    'selesai' => 'badge-success',
    'draft' => 'badge-secondary',
    'dikirim', 'menunggu_persetujuan' => 'badge-info',
    'dibatalkan', 'batal' => 'badge-danger',
    default => 'badge-light',
};
$statusLabel = match ($surat->status_surat) {
    'menunggu_persetujuan' => 'Pending',
    'dibatalkan' => 'DIBATALKAN',
    default => ucfirst($surat->status_surat ?? 'draft'),
};
$pemeriksaanSelesai = in_array($surat->status_surat, [
    \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD,
    \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
    \App\Models\SuratKeluar::STATUS_SELESAI,
    \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN,
], true);
$lampiranDisplayItems = collect($surat->lampiranFile ?? [])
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
    })
    ->values();

$statusDisposisiAda = false;
$historyDetails = collect($historyDetails ?? []);

if ($historyDetails->isEmpty()) {
    $suratMasukList = $surat->suratMasuk ?? \App\Models\SuratMasuk::where('surat_keluar_id', $surat->id_surat_keluar)->with(['disposisiSuratMasuk.pembuat.jabatan', 'disposisiSuratMasuk.detail.kepada.jabatan'])->get();
    foreach ($suratMasukList as $suratMasuk) {
    $disposisiList = $suratMasuk->relationLoaded('disposisiSuratMasuk') ? $suratMasuk->disposisiSuratMasuk : $suratMasuk->disposisiSuratMasuk()->with(['pembuat.jabatan', 'detail.kepada.jabatan'])->get();
    foreach ($disposisiList as $disposisi) {
        $statusDisposisiAda = true;
        $details = $disposisi->relationLoaded('detail') ? $disposisi->detail : $disposisi->detail()->with('kepada.jabatan')->get();
        
        foreach ($details as $detail) {
            $detail->setRelation('disposisiSurat', $disposisi);
        }
        
        $historyDetails = $historyDetails->merge($details);
    }
}
}
$statusDisposisiAda = $historyDetails->isNotEmpty();

$historyDetails = $historyDetails->sortBy(function ($historyDetail) {
    $tanggal = $historyDetail->tanggal?->format('Y-m-d') ?? '0000-00-00';
    $createdAt = $historyDetail->created_at?->format('Y-m-d H:i:s') ?? '0000-00-00 00:00:00';
    return $tanggal . ' ' . $createdAt;
})->values();
@endphp

<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h4>{{ $isTembusanRoute ? 'Tembusan Surat Keluar' : 'Surat Keluar' }}</h4>
                <small class="text-muted">
                    {{ $isTembusanRoute ? 'Home / Tembusan Surat Keluar / Detail' : 'Home / Detail Surat Keluar' }}
                </small>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        @php
            $isBatalTembusan = in_array((string) ($surat->status_surat ?? ''), [
                \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN,
                \App\Models\SuratKeluar::STATUS_BATAL,
                'dibatalkan',
                'batal',
            ], true);
        @endphp

        @if ($isBatalTembusan)
        @php
            $pembatalFinalActor = $surat->pembatalFinal;
            $pembatalFinalAssignment = $pembatalFinalActor?->activeAssignment ?? $pembatalFinalActor?->currentAssignment;
            $pembatalFinalJabatan = $pembatalFinalAssignment?->displayJabatanLabel() ?: ($pembatalFinalActor?->jabatan?->nama_jabatan ?? '');
            $pembatalFinalLabel = $pembatalFinalJabatan ? ($pembatalFinalJabatan . ' - ' . $pembatalFinalActor->nama_karyawan) : ($pembatalFinalActor?->nama_karyawan ?? '-');
            $alasanBatalText = $surat->alasan_pembatalan ?? $surat->alasan_batal;
        @endphp
        <div class="sipadi-batal-card-alert mb-3">
            <div class="d-flex align-items-center mb-1">
                <i class="fas fa-ban fa-2x mr-3 text-danger"></i>
                <div>
                    <div class="batal-title">
                        STATUS DOKUMEN: TELAH DIBATALKAN
                    </div>
                    <div class="batal-subtitle">Dokumen surat ini telah dibatalkan secara resmi dan segala ketentuan/instruksi di dalamnya dinyatakan tidak berlaku.</div>
                </div>
            </div>
            <div class="batal-divider"></div>
            <div class="row">
                @if ($pembatalFinalActor?->nama_karyawan)
                <div class="col-md-7 mb-1">
                    <span class="batal-meta-label">Dibatalkan oleh:</span> 
                    <span class="batal-meta-value">{{ $pembatalFinalLabel }}</span>
                </div>
                @endif
                @if ($surat->dibatalkan_pada)
                <div class="col-md-5 mb-1">
                    <span class="batal-meta-label">Tanggal pembatalan:</span> 
                    <span class="batal-meta-value">{{ $surat->dibatalkan_pada->format('d-m-Y H:i') }}</span>
                </div>
                @endif
                @if ($alasanBatalText)
                <div class="col-md-12 mt-1">
                    <span class="batal-meta-label">Alasan Pembatalan:</span> 
                    <span class="batal-meta-value font-italic">{{ $alasanBatalText }}</span>
                </div>
                @endif
            </div>
        </div>
        @endif

        {{-- TAB --}}
        <ul class="nav nav-tabs mb-3">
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

        @php
        @endphp

        <div class="tab-content">
            <div class="tab-pane fade show active" id="tab-info">
                <div class="card surat-detail-info-card">
                    <div class="card-header card-header-bumn d-flex justify-content-between align-items-center w-100">
                        <div class="font-weight-bold d-flex align-items-center">
                            <i class="fas fa-envelope-open-text mr-2" aria-hidden="true"></i>
                            <span>Informasi Surat</span>
                        </div>
                        <div class="ml-auto d-flex align-items-center">
                            @if ($isTembusanRoute && $statusDisposisiAda)
                            <button type="button" class="btn btn-info btn-sm mr-2" data-toggle="modal"
                                data-target="#modalHistoryDisposisi">
                                <i class="fas fa-list mr-1"></i> Riwayat Disposisi
                            </button>
                            @endif

                            <a href="{{ route('kotakproses.suratkeluar.cetak', $surat->id_surat_keluar) }}"
                                class="btn btn-success btn-sm mr-2" target="_blank">
                                <i class="fas fa-print mr-1"></i> Cetak
                            </a>

                            @if (
                            !$isTembusanRoute &&
                            $surat->isWorkflowSelesai() &&
                            $isExternal)
                            <a href="{{ route('suratkeluar.upload.signed.form', $surat->id_surat_keluar) }}"
                                class="btn btn-warning btn-sm mr-2">
                                <i class="fas fa-upload mr-1"></i> Upload TTD Asli
                            </a>
                            @endif

                            @if (!empty($surat->file_signed))
                            <a href="{{ route('suratkeluar.signed.preview', $surat->id_surat_keluar) }}" class="btn btn-info btn-sm"
                                target="_blank">
                                <i class="fas fa-file-pdf mr-1"></i> Lihat File Final
                            </a>
                            @endif
                        </div>
                    </div>

                    <div class="card-body p-0">

                        {{-- Nomor Surat --}}
                        <div class="row surat-info-row border-bottom px-4">
                            <div class="col-md-3 font-weight-bold surat-info-label">Nomor Surat</div>
                            <div class="col-md-9">
                                @if ($surat->status_surat === 'draft')
                                <span class="text-muted">
                                    [Nomor]/SE/{{ $surat->kode_klasifikasi ?? 'HKP.10.2/SHS.02.04.02' }}/[Tanggal]/[Bulan]/[Tahun]
                                </span>
                                <div class="text-danger small">
                                    No. Surat Keluar didapat setelah penandatangan menyetujui
                                </div>
                                @else
                                <strong>{{ $surat->nomor_surat }}</strong>
                                @endif
                            </div>
                        </div>

                        {{-- Tanggal Surat Keluar --}}
                        <div class="row surat-info-row border-bottom px-4">
                            <div class="col-md-3 font-weight-bold surat-info-label">Tanggal Surat Keluar</div>
                            <div class="col-md-9">
                                @if ($surat->isWorkflowSelesai())
                                {{ $surat->tanggal_surat?->format('d-m-Y') ?? '-' }}
                                @else
                                -
                                @endif
                            </div>
                        </div>

                        {{-- Tanggal Draft Surat --}}
                        <div class="row surat-info-row border-bottom px-4">
                            <div class="col-md-3 font-weight-bold surat-info-label">Tanggal Draft Surat</div>
                            <div class="col-md-9">
                                {{ $surat->created_at?->format('d-m-Y') ?? '-' }}
                            </div>
                        </div>

                        {{-- Lokasi --}}
                        <div class="row surat-info-row border-bottom px-4">
                            <div class="col-md-3 font-weight-bold surat-info-label">Lokasi</div>
                            <div class="col-md-9">
                                {{ $surat->lokasi ?? '-' }}
                            </div>
                        </div>

                        {{-- Sifat Surat --}}
                        <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                            <div class="col-md-3 font-weight-bold surat-info-label">Sifat Surat</div>
                            <div class="col-md-9 d-flex justify-content-between">
                                <span>{{ $surat->sifat_surat ?? '-' }}</span>
                                @if ($canEdit)
                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                    data-target="#modalSifatSuratKeluar">Ubah</button>
                                @endif
                            </div>
                        </div>

                        {{-- Template Format Surat --}}
                        <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                            <div class="col-md-3 font-weight-bold surat-info-label">Template Format Surat</div>
                            <div class="col-md-9 d-flex justify-content-between">
                                <span>{{ $formatLabel ?? '-' }}</span>
                                @if ($canEdit)
                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                    data-target="#modalTemplateSuratKeluar">Ubah</button>
                                @endif
                            </div>
                        </div>

                        {{-- Konseptor --}}
                        <div class="row surat-info-row border-bottom px-4">
                            <div class="col-md-3 font-weight-bold surat-info-label">Konseptor Surat</div>
                            <div class="col-md-9 suratkeluar-info-person">
                                <div class="suratkeluar-info-person-line">
                                    {{ $documentDari }}
                                </div>
                            </div>
                        </div>

                        {{-- Penandatangan --}}
                        <div class="row surat-info-row border-bottom px-4">
                            <div class="col-md-3 font-weight-bold surat-info-label">Dari</div>
                            <div class="col-md-9 suratkeluar-info-person">
                                <div class="suratkeluar-info-person-line">
                                    {{ $documentPenandatangan }}
                                </div>
                            </div>
                        </div>

                        @if ($isExternal)
                        {{-- Alamat Tujuan --}}
                        <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                            <div class="col-md-3 font-weight-bold surat-info-label">Alamat Tujuan Surat</div>
                            <div class="col-md-9 d-flex justify-content-between">
                                <span>{{ $surat->alamat_tujuan ?? '-' }}</span>
                                @if ($canEdit)
                                <div>
                                    <button class="btn btn-warning btn-sm" data-toggle="modal"
                                        data-target="#modalAlamatTujuanSuratKeluar">Ubah</button>
                                    <button class="btn btn-danger btn-sm" data-toggle="modal"
                                        data-target="#modalHapusAlamatTujuanSuratKeluar">Hapus</button>
                                </div>
                                @endif
                            </div>
                        </div>

                        {{-- Nama Tempat --}}
                        <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                            <div class="col-md-3 font-weight-bold surat-info-label">Nama Tempat/Gedung Tujuan Surat
                            </div>
                            <div class="col-md-9 d-flex justify-content-between">
                                <span>{{ $surat->nama_tempat_tujuan ?? '-' }}</span>
                                @if ($canEdit)
                                <div>
                                    <button class="btn btn-warning btn-sm" data-toggle="modal"
                                        data-target="#modalNamaTempatSuratKeluar">Ubah</button>
                                    <button class="btn btn-danger btn-sm" data-toggle="modal"
                                        data-target="#modalHapusNamaTempatSuratKeluar">Hapus</button>
                                </div>
                                @endif
                            </div>
                        </div>

                        {{-- Kota --}}
                        <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                            <div class="col-md-3 font-weight-bold surat-info-label">Kota Tujuan Surat</div>
                            <div class="col-md-9 d-flex justify-content-between">
                                <span>{{ $surat->kota_tujuan ?? '-' }}</span>
                                @if ($canEdit)
                                <div>
                                    <button class="btn btn-warning btn-sm" data-toggle="modal"
                                        data-target="#modalKotaTujuanSuratKeluar">Ubah</button>
                                    <button class="btn btn-danger btn-sm" data-toggle="modal"
                                        data-target="#modalHapusKotaTujuanSuratKeluar">Hapus</button>
                                </div>
                                @endif
                            </div>
                        </div>
                        @endif

                        {{-- Kepada --}}
                        <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                            <div class="col-md-3 font-weight-bold surat-info-label">Kepada</div>
                            <div class="col-md-9 d-flex justify-content-between">
                                <div>
                                    @if ($documentKepada->isEmpty())
                                        -
                                    @elseif ($documentKepada->count() > 1)
                                        <ol class="mb-0 pl-3">
                                            @foreach ($documentKepada as $tujuan)
                                                <li>{{ $tujuan }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        {{ $documentKepada->first() }}
                                    @endif
                                </div>
                                @if ($canEdit)
                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                    data-target="#modalTujuanSuratKeluar">Ubah</button>
                                @endif
                            </div>
                        </div>

                        {{-- Tembusan (informasi penerima, tanpa status baca) --}}
                        <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                            <div class="col-md-3 font-weight-bold surat-info-label">Tembusan (Internal/Custom)</div>
                            <div class="col-md-9 d-flex justify-content-between">
                                <div>
                                    @if ($documentTembusan->isEmpty())
                                        -
                                    @elseif ($documentTembusan->count() > 1)
                                        <ol class="mb-0 pl-3">
                                            @foreach ($documentTembusan as $tembusan)
                                                <li>{{ $tembusan }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        {{ $documentTembusan->first() }}
                                    @endif
                                </div>
                                @if ($canEdit)
                                <div>
                                    <button class="btn btn-warning btn-sm" data-toggle="modal"
                                        data-target="#modalTembusanSuratKeluar">Ubah</button>
                                    <button class="btn btn-danger btn-sm" data-toggle="modal"
                                        data-target="#modalHapusTembusanSuratKeluar">Hapus</button>
                                </div>
                                @endif
                            </div>
                        </div>

                        {{-- Perihal --}}
                        <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                            <div class="col-md-3 font-weight-bold surat-info-label">Perihal</div>
                            <div class="col-md-9 d-flex justify-content-between">
                                <span>{{ $surat->perihal ?? '-' }}</span>
                                @if ($canEdit)
                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                    data-target="#modalPerihalSuratKeluar">Ubah</button>
                                @endif
                            </div>
                        </div>

                        {{-- Keterangan --}}
                        <div class="row surat-info-row border-bottom px-4">
                            <div class="col-md-3 font-weight-bold surat-info-label">Keterangan</div>
                            <div class="col-md-9">
                                {{ $surat->keterangan ?? '-' }}
                            </div>
                        </div>

                    </div>
                    <div class="card-footer">
                        @include('components.aksi-surat')
                    </div>
                </div>

                <div class="card surat-status-card mt-3">
                    <div class="card-header card-header-bumn">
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
                            @if ($isTembusanRoute && !empty($recipientStatuses))
                            <div class="surat-recipient-status-section border-top px-4">
                                <div class="surat-recipient-status-heading">Penerima Tembusan</div>
                                <div class="surat-recipient-status-list">
                                    @foreach ($recipientStatuses as $recipientStatus)
                                    <div class="surat-recipient-status-item">
                                        <div class="surat-recipient-status-recipient">
                                            <i class="fas {{ $recipientStatus['custom'] ? 'fa-eye-slash text-secondary' : ($recipientStatus['read'] ? 'fa-eye text-success' : 'fa-eye-slash text-danger') }} mr-2" aria-hidden="true"></i>
                                            <span>{{ $recipientStatus['label'] }}</span>
                                        </div>
                                        <span class="badge {{ $recipientStatus['custom'] ? 'badge-secondary' : ($recipientStatus['read'] ? 'badge-success' : 'badge-danger') }}">
                                            {{ $recipientStatus['custom'] ? 'Custom' : ($recipientStatus['read'] ? 'Sudah dibaca' : 'Belum dibaca') }}
                                        </span>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

            <div class="tab-pane fade" id="tab-isi">
                <div class="card">
                    <div class="card-header card-header-bumn d-flex justify-content-between align-items-center w-100">
                        <div class="font-weight-bold d-flex align-items-center">
                            <i class="fas fa-file-alt mr-2" aria-hidden="true"></i>
                            <span>Isi Surat</span>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="text-right mb-3">
                            @if ($canEdit)
                            <a href="{{ route('suratkeluar.edit.isi', $surat->id_surat_keluar) }}"
                                class="btn btn-warning btn-sm">
                                <i class="bi bi-clipboard"></i> Ubah
                            </a>
                            <button class="btn btn-danger btn-sm" data-toggle="modal"
                                data-target="#modalHapusIsiSuratKeluar">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                            @endif
                        </div>

                        @include('components.surat.paged-isi-surat', [
                            'isiSurat' => $surat->isi_surat,
                        ])

                        @include('components.surat.lampiran-surat', [
                            'lampiranItems' => $lampiranDisplayItems,
                            'lampiranJumlah' => $surat->lampiran,
                            'lampiranZipUrl' => route('surat.tembusan.keluar.lampiran.zip', $surat->id_surat_keluar),
                        ])

                    </div>
                    <div class="card-footer">
                        @include('components.aksi-surat')
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tab-catatan">
                <div class="card">
                    <div class="card-header card-header-bumn d-flex justify-content-between align-items-center w-100">
                        <div class="font-weight-bold d-flex align-items-center">
                            <i class="fas fa-comments mr-2" aria-hidden="true"></i>
                            <span>Catatan Surat</span>
                        </div>
                    </div>

                    <div class="card-body">
                        @php
                        $currentUserId = auth()->user()?->id_karyawan;
                        $canSeeCatatanRevisi = in_array(
                        (int) $currentUserId,
                        [
                        (int) ($surat->pembuat_id ?? 0),
                        (int) ($surat->pemeriksa_id ?? 0),
                        (int) ($surat->penandatangan_id ?? 0),
                        ],
                        true,
                        );
                        @endphp

                        @if ($canSeeCatatanRevisi && filled($surat->catatan_pemeriksa))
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
                                <b>{{ $catatan->karyawan?->jabatan?->nama_jabatan ?? '-' }}</b>
                                <span class="badge badge-secondary">Catatan</span>
                            </div>
                            <small class="text-muted d-block">
                                • {{ $catatan->created_at?->format('d M Y H:i') }}
                            </small>
                            <div class="mt-2">
                                {!! nl2br(e($catatan->catatan)) !!}
                            </div>
                        </div>
                        @empty
                        @if (!($canSeeCatatanRevisi && filled($surat->catatan_pemeriksa)))
                        <p class="text-muted text-center">Belum ada catatan surat.</p>
                        @endif
                        @endforelse
                    </div>
                    <div class="card-footer">
                        @include('components.aksi-surat')
                    </div>
                </div>
            </div>

        </div>

    </div>
</section>

@include('kotakproses.suratkeluar.modals.modal-kepada')
@include('kotakproses.suratkeluar.modals.modal-tembusan')
@include('kotakproses.suratkeluar.modals.modal-catatan')
@include('kotakproses.suratkeluar.modals.modal-isi')
@include('kotakproses.suratkeluar.modals.modal-lampiran')
@include('kotakproses.suratkeluar.modals.modal-sifat')
@include('kotakproses.suratkeluar.modals.modal-perihal')
@include('kotakproses.suratkeluar.modals.modal-pemeriksa')
@include('kotakproses.suratkeluar.modals.modal-template')
@include('kotakproses.suratkeluar.modals.modal-penandatangan-lain')
@include('kotakproses.suratkeluar.modals.modal-alamat-tujuan')
@include('kotakproses.suratkeluar.modals.modal-nama-tempat')
@include('kotakproses.suratkeluar.modals.modal-kota-tujuan')
@include('kotakproses.suratkeluar.modals.modal-hapus-penandatangan-lain')
@include('kotakproses.suratkeluar.modals.modal-hapus-alamat')
@include('kotakproses.suratkeluar.modals.modal-hapus-nama-tempat')
@include('kotakproses.suratkeluar.modals.modal-hapus-kota')
@include('kotakproses.suratkeluar.modals.modal-hapus-tembusan')
@include('kotakproses.suratkeluar.modals.modal-hapus-isi')
@include('kotakproses.suratkeluar.modals.modal-setuju')
@include('kotakproses.suratkeluar.modals.modal-kirim')
@include('kotakproses.suratkeluar.modals.modal-return-konseptor')
@include('kotakproses.suratkeluar.modals.modal-batalkan')
@include('kotakproses.suratkeluar.modals.modal-ttd-penandatangan')

@if ($statusDisposisiAda)
    @include('surat.disposisi.modals.modal-history-disposisi', [
        'historyDetails' => $historyDetails,
        'detail' => $historyDetails->first(),
        'isDisposisiKeluarView' => true,
    ])
@endif

@endsection
@push('scripts')
<script>
    $(document).ready(function() {
        const activeTabHash = window.location.hash;

        if (activeTabHash) {
            const $activeTab = $('a[data-toggle="tab"][href="' + activeTabHash + '"]');

            if ($activeTab.length) {
                $activeTab.tab('show');
            }
        }

        $('a[data-toggle="tab"]').on('shown.bs.tab', function(event) {
            if (event.target.hash) {
                history.replaceState(null, '', event.target.hash);
            }
        });

        $('.select2').each(function() {
            const $select = $(this);
            const isMultiple = $select.prop('multiple') === true;

            $select.select2({
                width: '100%',
                placeholder: $select.data('placeholder') || 'Cari dan pilih...',
                allowClear: !isMultiple,
                closeOnSelect: !isMultiple,
                minimumResultsForSearch: 0,
                minimumInputLength: 0,
                language: {
                    noResults: function() {
                        return 'Data tidak ditemukan';
                    },
                    searching: function() {
                        return 'Mencari...';
                    }
                }
            });
        });

        $(document).on('select2:open', function() {
            const searchField = document.querySelector(
                '.select2-container--open .select2-search__field'
            );

            if (searchField) {
                searchField.focus();
            }
        });

    });
</script>
@endpush
