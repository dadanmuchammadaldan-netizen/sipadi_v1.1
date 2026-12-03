@extends('layouts.app')

@section('title', 'Detail Tembusan Surat Masuk')

@push('styles')
    <style>
        .tembusan-simple-shell {
            background: #fff;
            border-radius: 4px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        }

        .tembusan-simple-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding: 18px 20px 16px;
            background: linear-gradient(135deg, #0b5ed7 0%, #0d6efd 56%, #1f7ae0 100%);
            color: #fff;
            border-radius: 4px 4px 0 0;
        }

        .tembusan-simple-title {
            margin: 0;
            font-size: 1.2rem;
            line-height: 1.2;
            font-weight: 700;
            color: #fff;
        }

        .tembusan-simple-readonly {
            display: block;
            margin-top: 2px;
            font-size: 0.8rem;
            line-height: 1;
            color: rgba(255, 255, 255, 0.8);
        }

        .tembusan-simple-divider {
            margin: 0 20px;
            border-top: 1px solid #dde3ea;
        }

        .tembusan-simple-row {
            padding: 12px 20px;
            border-bottom: 1px solid #eef1f4;
        }

        .tembusan-simple-row:last-child {
            border-bottom: 0;
        }

        .tembusan-simple-label {
            font-weight: 700;
            color: #334155;
        }

        .tembusan-simple-value {
            color: #66778b;
            line-height: 1.7;
            white-space: pre-line;
        }

        .tembusan-simple-lampiran-list {
            margin-bottom: 0;
            padding-left: 1.25rem;
            list-style-type: decimal;
        }

        .tembusan-simple-lampiran-list li+li {
            margin-top: 0.25rem;
        }

        .tembusan-simple-tabs {
            margin-bottom: 0;
            border-bottom: 1px solid #dfe5ec;
        }

        .tembusan-simple-tabs .nav-item {
            margin-bottom: -1px;
        }

        .tembusan-simple-tabs .nav-link {
            margin-right: 0.35rem;
            padding: 0.7rem 1rem;
            border: 1px solid transparent;
            border-top-left-radius: 0.45rem;
            border-top-right-radius: 0.45rem;
            color: #667788;
            background: #eef2f6;
            font-weight: 500;
        }

        .tembusan-simple-tabs .nav-link:hover {
            border-color: #dfe5ec #dfe5ec #dfe5ec;
            color: #0067ac;
        }

        .tembusan-simple-tabs .nav-link.active {
            color: #0067ac;
            background: #ffffff;
            border-color: #dfe5ec #dfe5ec #ffffff;
            font-weight: 600;
        }

        .tembusan-simple-tab-content {
            background: #f7f9fc;
            padding-top: 1rem;
        }

        .tembusan-simple-tab-card {
            border: 1px solid #dfe5ec;
            border-radius: 0.5rem;
            background: #ffffff;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.03);
        }

        .tembusan-simple-tab-header {
            background-color: #0067ac;
            color: #ffffff;
            font-weight: 600;
            padding: 0.75rem 1.25rem;
        }

        .tembusan-simple-preview-frame {
            width: 100%;
            min-height: 75vh;
            border: 1px solid #dfe5ec;
            border-radius: 0.5rem;
            background: #f8fafc;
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

        .lampiran-preview-switcher {
            margin-bottom: 1rem;
        }

        .lampiran-preview-list {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .lampiran-preview-item {
            width: 100%;
            text-align: left;
            border: 1px solid #dfe5ec;
            background: #fff;
            border-radius: 0.5rem;
            padding: 0.75rem 0.9rem;
            transition: all 0.2s ease;
        }

        .lampiran-preview-item:hover {
            border-color: #9ec5fe;
            background: #f8fbff;
        }

        .lampiran-preview-item.active {
            border-color: #0d6efd;
            background: #eef6ff;
            box-shadow: inset 0 0 0 1px rgba(13, 110, 253, 0.08);
        }

        .lampiran-preview-item-name {
            display: block;
            font-weight: 600;
            color: #1f2937;
        }

        .lampiran-preview-item-meta {
            display: block;
            margin-top: 0.2rem;
            font-size: 0.85rem;
            color: #6b7280;
        }
    </style>
@endpush

@section('content')
    @php
        $documentFields = $documentPresentation['fields'] ?? [];
        $cleanNumberPrefix = static fn($v) => trim(preg_replace('/^\s*(\d+[\.\)]\s*)+/', '', trim((string) $v)));
        $tujuanSuratDisplay = collect($documentFields['kepada'] ?? [])->map($cleanNumberPrefix)->filter()->values();
        $sekretarisSuratDisplay = $documentFields['sekretaris'] ?? '-';
        $isInternal = ($documentPresentation['source_type'] ?? null)
            === \App\Support\Surat\DocumentSourceType::INTERNAL;
        $sk = ($isInternal && $suratMasuk->relationLoaded('suratKeluar')) ? $suratMasuk->suratKeluar : null;
        $isExternalSuratKeluarSource = $isInternal && $sk;
        $tembusanSuratDisplay = collect($documentFields['tembusan'] ?? [])->map($cleanNumberPrefix)->filter()->values();
        $hasDisposisiHistory = $suratMasuk->relationLoaded('disposisiSuratMasuk')
            ? $suratMasuk->disposisiSuratMasuk->isNotEmpty() 
            : $suratMasuk->disposisiSuratMasuk()->exists();
        $statusDisposisiAda = (bool) ($hasActiveDisposisiSurat ?? false);

        $lampiranFiles = $suratMasuk->lampiranFile ?? collect();
        if ($lampiranFiles->isEmpty() && $isInternal && $sk) {
            $lampiranFiles = $sk->relationLoaded('lampiranFile') ? $sk->lampiranFile : collect();
        }

        $previewLampiranPertama = $lampiranFiles->first();
        $previewLampiranLabel = $previewLampiranPertama
            ? ($previewLampiranPertama->nama_file ?? basename((string) $previewLampiranPertama->path_file))
            : '';
        $previewLampiranUrl = null;
        if ($previewLampiranPertama && filled($previewLampiranPertama->path_file)) {
            if ($isInternal) {
                $previewLampiranUrl = route('surat.masuk.lampiran.sk.preview', [
                    'suratMasuk' => $suratMasuk->id_surat_masuk,
                    'lampiranId' => $previewLampiranPertama->id_lampiran_surat_keluar ?? $previewLampiranPertama->id,
                    'source' => 'tembusan',
                ]);
            } else {
                $previewLampiranUrl = route('surat.masuk.lampiran.preview', [
                    'suratMasuk' => $suratMasuk->id_surat_masuk,
                    'lampiran' => $previewLampiranPertama->id,
                    'source' => 'tembusan',
                ]);
            }
        }
        $previewLampiranDownloadUrl = $previewLampiranUrl ? ($previewLampiranUrl . '?download=1') : null;
        $previewLampiranExt = strtolower((string) pathinfo(
            (string) ($previewLampiranPertama->nama_file ?? $previewLampiranPertama->path_file ?? ''),
            PATHINFO_EXTENSION
        ));
        $isPreviewLampiranPdf = $previewLampiranExt === 'pdf';
        $previewableLampiranExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'bmp'];
        $previewLampiranItems = $lampiranFiles
            ->values()
            ->map(static function ($lampiran) use ($suratMasuk, $isInternal, $previewableLampiranExtensions): array {
                $label = $lampiran->nama_file ?? basename((string) $lampiran->path_file);
                $url = null;

                if (filled($lampiran->path_file)) {
                    if ($isInternal) {
                        $url = route('surat.masuk.lampiran.sk.preview', [
                            'suratMasuk' => $suratMasuk->id_surat_masuk,
                            'lampiranId' => $lampiran->id_lampiran_surat_keluar ?? $lampiran->id,
                            'source' => 'tembusan',
                        ]);
                    } else {
                        $url = route('surat.masuk.lampiran.preview', [
                            'suratMasuk' => $suratMasuk->id_surat_masuk,
                            'lampiran' => $lampiran->id,
                            'source' => 'tembusan',
                        ]);
                    }
                }

                $ext = strtolower((string) pathinfo((string) ($lampiran->nama_file ?? $lampiran->path_file ?? ''), PATHINFO_EXTENSION));

                return [
                    'label' => $label,
                    'preview_url' => $url,
                    'download_url' => $url ? ($url . '?download=1') : null,
                    'is_previewable' => $url !== null && in_array($ext, $previewableLampiranExtensions, true),
                    'type_label' => strtoupper($ext !== '' ? $ext : 'FILE'),
                ];
            });
        $activePreviewLampiran = $previewLampiranItems->first();
        $lampiranDisplayItems = $lampiranFiles
            ->values()
            ->map(static function ($lampiran) use ($suratMasuk, $isInternal): array {
                $label = $lampiran->nama_file ?? basename((string) $lampiran->path_file);
                $previewUrl = null;

                if (filled($lampiran->path_file)) {
                    $previewUrl = $isInternal
                        ? route('surat.masuk.lampiran.sk.preview', [
                            'suratMasuk' => $suratMasuk->id_surat_masuk,
                            'lampiranId' => $lampiran->id_lampiran_surat_keluar ?? $lampiran->id,
                            'source' => 'tembusan',
                        ])
                        : route('surat.masuk.lampiran.preview', [
                            'suratMasuk' => $suratMasuk->id_surat_masuk,
                            'lampiran' => $lampiran->id,
                            'source' => 'tembusan',
                        ]);
                }

                return [
                    'label' => $label,
                    'preview_url' => $previewUrl,
                    'download_url' => $previewUrl
                        ? $previewUrl . (str_contains($previewUrl, '?') ? '&' : '?') . 'download=1'
                        : null,
                    'size_bytes' => (int) ($lampiran->ukuran_file ?? 0),
                ];
            })
            ->values();
        $catatanPenerima = $isExternalSuratKeluarSource
            ? collect($sk->catatan ?? [])
                ->filter(static fn ($catatan) => method_exists($catatan, 'isVisibleForPenerima') && $catatan->isVisibleForPenerima())
                ->values()
            : collect();
        $historyDetails = collect($historyDetails ?? []);
        if ($historyDetails->isEmpty() && $hasDisposisiHistory) {
            foreach ($suratMasuk->disposisiSuratMasuk as $disposisi) {
                if ($disposisi->relationLoaded('detail') && $disposisi->detail) {
                    $historyDetails = $historyDetails->merge($disposisi->detail);
                }
            }
            $historyDetails = $historyDetails->sortBy(function ($historyDetail) {
                $tanggal = $historyDetail->tanggal?->format('Y-m-d') ?? '0000-00-00';
                $createdAt = $historyDetail->created_at?->format('Y-m-d H:i:s') ?? '0000-00-00 00:00:00';
                return $tanggal . ' ' . $createdAt;
            })->values();
        }
    @endphp

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h4>Tembusan Surat Masuk</h4>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('surat.tembusan.masuk') }}">Tembusan Surat Masuk</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @php
                $isBatalTembusanMasuk = ($sk && in_array((string) ($sk->status_surat ?? ''), [
                    \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN,
                    \App\Models\SuratKeluar::STATUS_BATAL,
                    'dibatalkan',
                    'batal',
                ], true));
            @endphp
            @if ($isBatalTembusanMasuk)
            @php
                $pembatalFinalActor = $sk->pembatalFinal;
                $pembatalFinalAssignment = $pembatalFinalActor?->activeAssignment ?? $pembatalFinalActor?->currentAssignment;
                $pembatalFinalJabatan = $pembatalFinalAssignment?->displayJabatanLabel() ?: ($pembatalFinalActor?->jabatan?->nama_jabatan ?? '');
                $pembatalFinalLabel = $pembatalFinalJabatan ? ($pembatalFinalJabatan . ' - ' . $pembatalFinalActor->nama_karyawan) : ($pembatalFinalActor?->nama_karyawan ?? '-');
                $alasanBatalText = $sk->alasan_pembatalan ?? $sk->alasan_batal;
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
                    @if ($sk->dibatalkan_pada)
                    <div class="col-md-5 mb-1">
                        <span class="batal-meta-label">Tanggal pembatalan:</span> 
                        <span class="batal-meta-value">{{ $sk->dibatalkan_pada->format('d-m-Y H:i') }}</span>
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

            <div class="card shadow-sm surat-masuk-detail-card">
                <div class="card-header card-header-bumn d-flex justify-content-between align-items-center w-100">
                    <div class="surat-masuk-detail-header-left font-weight-bold d-flex align-items-center">
                        <i class="fas fa-envelope-open-text mr-2" aria-hidden="true"></i>
                        <span>Tembusan Surat Masuk</span>
                    </div>
                    <div class="surat-masuk-detail-header-actions ml-auto d-flex align-items-center">
                        @if ($isInternal && $sk)
                            <a href="{{ route('kotakproses.suratkeluar.cetak', $sk->id_surat_keluar) }}"
                                class="btn btn-success btn-sm mr-2" target="_blank" rel="noopener noreferrer">
                                <i class="fas fa-print mr-1"></i> Cetak
                            </a>
                        @endif

                        @if (($canCreateDisposisiSurat ?? false) && !($hasActiveDisposisiSurat ?? false))
                            <a href="{{ route('surat.disposisi.masuk.create', [
                                'suratMasuk' => $suratMasuk->id_surat_masuk,
                                'workflow_context' => 'tembusan_surat_masuk',
                                'return_url' => url()->full(),
                            ]) }}"
                                class="btn btn-warning btn-sm mr-2">
                                <i class="fas fa-share-square mr-1"></i> Buat Tembusan Disposisi
                            </a>
                        @endif

                        @if ($hasDisposisiHistory)
                        <button type="button" class="btn btn-info btn-sm" data-toggle="modal"
                            data-target="#modalHistoryDisposisi">
                            <i class="fas fa-list mr-1"></i> Riwayat Disposisi
                        </button>
                        @endif
                    </div>
                </div>
                <div class="card-body p-3">
                    @if ($isExternalSuratKeluarSource)
                        <ul class="nav nav-tabs suratkeluar-detail-tabs">
                            <li class="nav-item">
                                <a class="nav-link active" data-toggle="tab" href="#tembusan-sk-info">Informasi Surat</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#tembusan-sk-isi">Isi Surat</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#tembusan-sk-catatan">Catatan Surat</a>
                            </li>
                        </ul>

                        <div class="tab-content suratkeluar-detail-tab-content">
                            <div class="tab-pane fade show active" id="tembusan-sk-info">
                                <div class="card suratkeluar-tab-card surat-detail-info-card">
                                    <div class="card-header suratkeluar-detail-card-header">Informasi Surat</div>
                                    <div class="card-body p-0">
                                        <div class="row surat-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-info-label">Nomor Agenda</div>
                                            <div class="col-md-9">{{ $suratMasuk->nomor_agenda ?? '-' }}</div>
                                        </div>
                                        <div class="row surat-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-info-label">Nomor Surat</div>
                                            <div class="col-md-9">{{ $suratMasuk->nomor_surat ?? '-' }}</div>
                                        </div>
                                        <div class="row surat-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-info-label">Tanggal Surat</div>
                                            <div class="col-md-9">{{ $suratMasuk->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                                        </div>
                                        <div class="row surat-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-info-label">Tanggal Surat Masuk</div>
                                            <div class="col-md-9">
                                                {{ $suratMasuk->tanggal_diterima?->format('d-m-Y') ?? ($suratMasuk->created_at?->format('d-m-Y') ?? '-') }}
                                            </div>
                                        </div>
                                        <div class="row surat-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-info-label">Dari</div>
                                            <div class="col-md-9">{{ $documentFields['dari'] ?? '-' }}</div>
                                        </div>
                                        <div class="row surat-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-info-label">Penandatangan Surat</div>
                                            <div class="col-md-9">{{ $documentFields['penandatangan'] ?? '-' }}</div>
                                        </div>
                                        <div class="row surat-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-info-label">Perihal</div>
                                            <div class="col-md-9">{{ $suratMasuk->perihal ?? '-' }}</div>
                                        </div>
                                        <div class="row surat-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-info-label">Kepada</div>
                                            <div class="col-md-9">
                                                @if ($tujuanSuratDisplay->isEmpty())
                                                    -
                                                @elseif ($tujuanSuratDisplay->count() > 1)
                                                    <ol class="mb-0 pl-3">
                                                        @foreach ($tujuanSuratDisplay as $tujuan)
                                                            <li>{{ $tujuan }}</li>
                                                        @endforeach
                                                    </ol>
                                                @else
                                                    {{ $tujuanSuratDisplay->first() }}
                                                @endif
                                            </div>
                                        </div>
                                        <div class="row surat-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-info-label">Tembusan</div>
                                            <div class="col-md-9">
                                                @if ($tembusanSuratDisplay->isEmpty())
                                                    -
                                                @elseif ($tembusanSuratDisplay->count() > 1)
                                                    <ol class="mb-0 pl-3">
                                                        @foreach ($tembusanSuratDisplay as $tembusan)
                                                            <li>{{ $tembusan }}</li>
                                                        @endforeach
                                                    </ol>
                                                @else
                                                    {{ $tembusanSuratDisplay->first() }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card suratkeluar-tab-card surat-status-card mt-3">
                                    <div class="card-header suratkeluar-detail-card-header">
                                        <i class="fas fa-tasks mr-2" aria-hidden="true"></i>
                                        Status
                                    </div>
                                    <div class="card-body p-0">
                                        <div class="row surat-info-row px-4">
                                            <div class="col-md-3 font-weight-bold surat-info-label">Disposisi</div>
                                            <div class="col-md-9">
                                                <span class="badge {{ $statusDisposisiAda ? 'badge-success' : 'badge-secondary' }}">
                                                    {{ $statusDisposisiAda ? 'Sudah Disposisi' : 'Belum ada disposisi' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tembusan-sk-isi">
                                <div class="card suratkeluar-tab-card">
                                    <div class="card-header suratkeluar-detail-card-header">Isi Surat</div>
                                    <div class="card-body">
                                        @include('components.surat.paged-isi-surat', [
                                            'isiSurat' => $sk->isi_surat,
                                        ])

                                        @include('components.surat.lampiran-surat', [
                                            'lampiranItems' => $lampiranDisplayItems,
                                            'lampiranJumlah' => $suratMasuk->lampiran ?? ($sk->lampiran ?? null),
                                            'lampiranZipUrl' => route('surat.tembusan.masuk.lampiran.zip', $suratMasuk->id_surat_masuk),
                                        ])
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tembusan-sk-catatan">
                                <div class="card suratkeluar-tab-card">
                                    <div class="card-header suratkeluar-detail-card-header d-flex justify-content-between align-items-center">
                                        <span>Catatan Surat</span>
                                    </div>
                                    <div class="card-body">
                                        @forelse ($catatanPenerima as $catatan)
                                            <div class="alert alert-light border mb-3">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <b>{{ $catatan->jabatan_snapshot ?? $catatan->karyawan?->jabatan?->nama_jabatan ?? '-' }}</b>
                                                    <span class="badge badge-secondary">Catatan</span>
                                                </div>
                                                <small class="text-muted d-block">{{ $catatan->created_at?->format('d M Y H:i') }}</small>
                                                <div class="mt-2">{!! nl2br(e($catatan->catatan)) !!}</div>
                                            </div>
                                        @empty
                                            <p class="text-muted text-center mb-0">Belum ada catatan surat.</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                    </div>
                    @else
                        <ul class="nav nav-tabs suratkeluar-detail-tabs">
                            <li class="nav-item">
                                <a class="nav-link active" data-toggle="tab" href="#tembusan-external-info">Informasi Surat</a>
                            </li>
                        </ul>
                        <div class="tab-content suratkeluar-detail-tab-content">
                            <div class="tab-pane fade show active" id="tembusan-external-info">
                        <div class="card tembusan-simple-tab-card">
                            <div class="tembusan-simple-tab-header">Informasi Surat</div>
                            <div class="card-body p-0">
                                        <div class="tembusan-simple-row row">
                                            <div class="col-md-3 tembusan-simple-label">Nomor Agenda</div>
                                            <div class="col-md-9 tembusan-simple-value">{{ $suratMasuk->nomor_agenda ?? '-' }}</div>
                                        </div>
                                        <div class="tembusan-simple-row row">
                                            <div class="col-md-3 tembusan-simple-label">Nomor Surat</div>
                                            <div class="col-md-9 tembusan-simple-value">{{ $suratMasuk->nomor_surat ?? '-' }}</div>
                                        </div>
                                        <div class="tembusan-simple-row row">
                                            <div class="col-md-3 tembusan-simple-label">Tanggal Surat Masuk</div>
                                            <div class="col-md-9 tembusan-simple-value">
                                                {{ $suratMasuk->tanggal_diterima?->format('d-m-Y') ?? ($suratMasuk->created_at?->format('d-m-Y') ?? '-') }}
                                            </div>
                                        </div>
                                        <div class="tembusan-simple-row row">
                                            <div class="col-md-3 tembusan-simple-label">Dari</div>
                                            <div class="col-md-9 tembusan-simple-value">{{ $documentFields['dari'] ?? '-' }}</div>
                                        </div>
                                        <div class="tembusan-simple-row row">
                                            <div class="col-md-3 tembusan-simple-label">Perihal</div>
                                            <div class="col-md-9 tembusan-simple-value">{{ $suratMasuk->perihal ?? '-' }}</div>
                                        </div>
                                        <div class="tembusan-simple-row row">
                                            <div class="col-md-3 tembusan-simple-label">Kepada</div>
                                            <div class="col-md-9 tembusan-simple-value">
                                                @if ($tujuanSuratDisplay->isEmpty())
                                                    -
                                                @elseif ($tujuanSuratDisplay->count() > 1)
                                                    <ol class="mb-0 pl-3">
                                                        @foreach ($tujuanSuratDisplay as $tujuan)
                                                            <li>{{ $tujuan }}</li>
                                                        @endforeach
                                                    </ol>
                                                @else
                                                    {{ $tujuanSuratDisplay->first() }}
                                                @endif
                                            </div>
                                        </div>
                                        <div class="tembusan-simple-row row">
                                            <div class="col-md-3 tembusan-simple-label">Tembusan</div>
                                            <div class="col-md-9 tembusan-simple-value">
                                                @if ($tembusanSuratDisplay->isEmpty())
                                                    -
                                                @elseif ($tembusanSuratDisplay->count() > 1)
                                                    <ol class="mb-0 pl-3">
                                                        @foreach ($tembusanSuratDisplay as $tembusan)
                                                            <li>{{ $tembusan }}</li>
                                                        @endforeach
                                                    </ol>
                                                @else
                                                    {{ $tembusanSuratDisplay->first() }}
                                                @endif
                                            </div>
                                        </div>
                                        @if (!$isInternal)
                                            <div class="tembusan-simple-row row">
                                                <div class="col-md-3 tembusan-simple-label">Sekretaris</div>
                                                <div class="col-md-9 tembusan-simple-value">{{ $sekretarisSuratDisplay }}</div>
                                            </div>
                                        @endif
                                        <div class="tembusan-simple-row row">
                                            <div class="col-md-3 tembusan-simple-label">Tanggal Tertera Dalam Surat</div>
                                            <div class="col-md-9 tembusan-simple-value">
                                                {{ $suratMasuk->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                                        </div>
                                        @if (filled($suratMasuk->catatan))
                                            <div class="tembusan-simple-row row">
                                                <div class="col-md-3 tembusan-simple-label">Keterangan</div>
                                                <div class="col-md-9 tembusan-simple-value">{{ $suratMasuk->catatan }}</div>
                                            </div>
                                        @endif
                                        <div class="tembusan-simple-row row">
                                            <div class="col-md-3 tembusan-simple-label">Jumlah Lampiran</div>
                                            <div class="col-md-9 tembusan-simple-value">{{ $suratMasuk->lampiran ?? '-' }}</div>
                                        </div>
                                        <div class="tembusan-simple-row row align-items-start">
                                            <div class="col-md-3 tembusan-simple-label pt-1">File Lampiran</div>
                                            <div class="col-md-9 tembusan-simple-value d-flex flex-wrap align-items-center pt-0">
                                                @if ($lampiranFiles->isEmpty())
                                                    -
                                                @else
                                                    <div class="d-flex flex-wrap align-items-center">
                                                        @foreach ($lampiranFiles as $lampiran)
                                                            @php
                                                                $fileLabel = $lampiran->nama_file ?? basename((string) $lampiran->path_file);

                                                                if ($isInternal) {
                                                                    $lampId = $lampiran->id_lampiran_surat_keluar ?? $lampiran->id;
                                                                    $fileUrl = route('surat.masuk.lampiran.sk.preview', [
                                                                        'suratMasuk' => $suratMasuk->id_surat_masuk,
                                                                        'lampiranId' => $lampId,
                                                                        'source' => 'tembusan'
                                                                    ]);
                                                                } else {
                                                                    $fileUrl = route('surat.masuk.lampiran.preview', [
                                                                        'suratMasuk' => $suratMasuk->id_surat_masuk,
                                                                        'lampiran' => $lampiran->id,
                                                                        'source' => 'tembusan'
                                                                    ]);
                                                                }

                                                                $fileExt = strtolower(pathinfo((string) $lampiran->path_file, PATHINFO_EXTENSION));

                                                                $iconClass = 'fa-file-alt';
                                                                $iconColor = '#6c757d';
                                                                if (in_array($fileExt, ['pdf'])) {
                                                                    $iconClass = 'fa-file-pdf';
                                                                    $iconColor = '#dc3545';
                                                                } elseif (in_array($fileExt, ['doc', 'docx'])) {
                                                                    $iconClass = 'fa-file-word';
                                                                    $iconColor = '#0061f2';
                                                                } elseif (in_array($fileExt, ['xls', 'xlsx'])) {
                                                                    $iconClass = 'fa-file-excel';
                                                                    $iconColor = '#10b981';
                                                                } elseif (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif', 'svg'])) {
                                                                    $iconClass = 'fa-file-image';
                                                                    $iconColor = '#f59e0b';
                                                                }
                                                            @endphp
                                                            <a href="{{ $fileUrl }}" rel="noopener" 
                                                               class="d-inline-flex align-items-center bg-white text-dark border rounded px-2 py-1 mr-2 mb-2 text-decoration-none shadow-sm"
                                                               style="transition: all 0.2s ease; font-weight: 500; font-size: 0.85rem; border-color: #cbd5e1 !important;"
                                                               onmouseover="this.style.background='#f1f5f9'; this.style.borderColor='#94a3b8';"
                                                               onmouseout="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';">
                                                                <i class="fas {{ $iconClass }} mr-2" style="color: {{ $iconColor }};"></i>
                                                                <span class="text-truncate" style="max-width: 250px;" title="{{ $fileLabel }}">{{ $fileLabel }}</span>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="tembusan-simple-row row">
                                            <div class="col-md-3 tembusan-simple-label">Status Disposisi</div>
                                            <div class="col-md-9 tembusan-simple-value">
                                                <span class="badge {{ $statusDisposisiAda ? 'badge-success' : 'badge-secondary' }}">
                                                    {{ $statusDisposisiAda ? 'Sudah Disposisi' : 'Belum ada disposisi' }}
                                                </span>
                                            </div>
                                        </div>
                            </div>
                        </div>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="card-footer d-flex justify-content-end p-3 bg-white">
                    <a href="{{ route('surat.tembusan.masuk') }}"
                        class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </section>

    @if ($hasDisposisiHistory)
        @include('surat.disposisi.modals.modal-history-disposisi', [
            'historyDetails' => $historyDetails,
            'detail' => $historyDetails->first(),
            'isDisposisiKeluarView' => true,
        ])
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-preview-select]');
        if (!trigger) {
            return;
        }

        const root = trigger.closest('[data-preview-root]');
        if (!root) {
            return;
        }

        root.querySelectorAll('[data-preview-select]').forEach((item) => item.classList.remove('active'));
        trigger.classList.add('active');

        const previewable = trigger.dataset.previewable === '1';
        const previewUrl = trigger.dataset.previewUrl || '';
        const downloadUrl = trigger.dataset.downloadUrl || '';
        const label = trigger.dataset.previewLabel || 'Lampiran';

        const labelNode = root.querySelector('[data-preview-label]');
        const helpNode = root.querySelector('[data-preview-help]');
        const openNode = root.querySelector('[data-preview-open]');
        const downloadNode = root.querySelector('[data-preview-download]');
        const messageNode = root.querySelector('[data-preview-message]');
        const frameNode = root.querySelector('[data-preview-frame]');

        if (labelNode) {
            labelNode.textContent = label;
        }

        if (helpNode) {
            helpNode.textContent = previewable
                ? 'Preview menggunakan file lampiran existing Surat Masuk.'
                : 'Preview tidak tersedia untuk lampiran ini. Gunakan tombol Buka atau Download.';
        }

        if (openNode) {
            openNode.href = previewUrl || '#';
            openNode.classList.toggle('d-none', previewUrl === '');
        }

        if (downloadNode) {
            downloadNode.href = downloadUrl || '#';
            downloadNode.classList.toggle('d-none', downloadUrl === '');
        }

        if (messageNode) {
            messageNode.classList.toggle('d-none', previewable);
        }

        if (frameNode) {
            frameNode.classList.toggle('d-none', !previewable);
            frameNode.src = previewable && previewUrl ? previewUrl : 'about:blank';
        }
    });
</script>
@endpush
