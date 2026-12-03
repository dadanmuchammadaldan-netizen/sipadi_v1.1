@extends('layouts.app')

@section('title', 'Detail Tembusan Disposisi')

@push('styles')
    <style>
        .disposisi-keluar-section {
            margin-bottom: 20px;
        }

        .disposisi-keluar-surface {
            background: #fff;
            border: 1px solid #dfe5ec;
            border-radius: 6px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        .disposisi-keluar-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding: 20px 20px 18px;
        }

        .disposisi-keluar-title {
            margin: 0;
            font-size: 1.95rem;
            font-weight: 700;
            color: #202938;
        }

        .disposisi-keluar-divider {
            margin: 0 28px;
            border-top: 1px solid #e5eaf0;
        }

        .disposisi-keluar-source {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
            padding: 16px 28px 18px;
            color: #68788e;
        }

        .disposisi-source-kicker,
        .disposisi-source-date-label {
            display: block;
            margin-bottom: 4px;
            color: #8794a5;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .disposisi-keluar-source-role,
        .disposisi-keluar-source-name {
            font-size: 0.98rem;
            font-weight: 700;
            line-height: 1.6;
            color: #34445a;
        }

        .disposisi-keluar-source-date {
            margin-top: 0;
            color: #34445a;
            font-size: 0.95rem;
            font-style: normal;
            font-weight: 700;
            text-align: right;
        }

        .disposisi-keluar-body {
            padding: 8px 28px 22px;
        }

        .disposisi-keluar-row,
        .disposisi-shared-row {
            display: grid;
            grid-template-columns: minmax(190px, 28%) minmax(0, 1fr);
            margin: 0;
            padding: 12px 0;
            border-bottom: 1px solid #edf1f5;
        }

        .disposisi-keluar-row:last-child,
        .disposisi-shared-row:last-child {
            border-bottom: 0;
        }

        .disposisi-keluar-label,
        .disposisi-shared-label {
            padding: 0;
            color: #68788e;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .disposisi-keluar-value,
        .disposisi-shared-value {
            min-width: 0;
            padding: 0;
            color: #2f3d50;
            line-height: 1.7;
        }

        .disposisi-keluar-row > [class*="col-"],
        .disposisi-shared-row > [class*="col-"] {
            width: auto;
            max-width: none;
            padding-right: 0;
            padding-left: 0;
        }

        .disposisi-keluar-list,
        .disposisi-shared-list {
            margin: 0;
            padding-left: 1.15rem;
        }

        .disposisi-keluar-list li+li,
        .disposisi-shared-list li+li {
            margin-top: 0.35rem;
        }

        .disposisi-shared-status {
            font-weight: 700;
        }

        .disposisi-shared-status.is-success {
            color: #1f9d2f;
        }

        .disposisi-shared-status.is-muted {
            color: #7b8795;
        }

        .disposisi-keluar-info-bar {
            background: #1f2f44;
            color: #fff;
            padding: 16px 20px;
            font-size: 1.25rem;
            font-weight: 600;
            border-radius: 2px 2px 0 0;
        }

        .disposisi-keluar-info-body {
            padding: 18px 32px 24px;
        }

        .disposisi-card-body {
            padding: 0 1.5rem 1.5rem;
        }

        .disposisi-card-titlebar {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .disposisi-card-title {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 700;
            color: #202938;
        }

        .disposisi-top-action {
            display: flex;
            justify-content: center;
        }

        .disposisi-source {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 18px;
            color: #5f6f85;
            line-height: 1.7;
        }

        .disposisi-source-title {
            color: #34445a;
            font-size: 0.98rem;
            font-weight: 700;
        }

        .disposisi-source-date {
            color: #34445a;
            font-style: normal;
            font-weight: 700;
            white-space: nowrap;
        }

        .disposisi-divider {
            margin: 0 0 18px;
            border-top: 1px solid #d9dde3;
        }

        .disposisi-detail-list {
            margin-top: 0;
        }

        .detail-info-row {
            padding: 12px 0;
            border-bottom: 1px solid #eef1f4;
        }

        .detail-info-row:last-child {
            border-bottom: 0;
        }

        .detail-info-label {
            color: #68788e;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .detail-info-row > [class*="col-"] {
            padding-right: 0;
            padding-left: 0;
        }

        .detail-list {
            padding-left: 1.1rem;
        }

        .detail-list li+li {
            margin-top: 0.35rem;
        }

        .disposisi-status-text {
            display: inline-flex;
            align-items: center;
            min-height: 28px;
            padding: 4px 10px;
            border: 1px solid currentColor;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .disposisi-status-text.is-success {
            color: #28a745;
        }

        .disposisi-status-text.is-muted {
            color: #6c757d;
        }

        .tembusan-response-form textarea {
            min-height: 110px;
            resize: vertical;
        }

        .tembusan-response-meta {
            margin-top: 6px;
            color: #7a8aa0;
            font-size: 0.78rem;
        }

        .disposisi-detail-card,
        .disposisi-information-card {
            overflow: hidden;
            border: 1px solid #dfe5ec;
            border-radius: 6px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        }

        .tembusan-incoming-layout {
            display: flex;
            flex-direction: column;
        }

        .tembusan-information-section {
            order: 2;
        }

        .tembusan-summary-card {
            order: 1;
        }

        .tembusan-readonly-notice {
            order: 3;
        }

        .disposisi-card-header-icon {
            margin-right: 8px;
            opacity: 0.9;
        }

        .surat-masuk-detail-body {
            padding: 1.4rem;
        }

        .suratmasuk-detail-tabs {
            margin-bottom: 0;
            border-bottom: 1px solid #dfe5ec;
        }

        .suratmasuk-detail-tabs .nav-item {
            margin-bottom: -1px;
        }

        .suratmasuk-detail-tabs .nav-link {
            margin-right: 0.35rem;
            padding: 0.7rem 1rem;
            border: 1px solid transparent;
            border-top-left-radius: 0.45rem;
            border-top-right-radius: 0.45rem;
            color: #667788;
            background: #eef2f6;
            font-weight: 500;
        }

        .suratmasuk-detail-tabs .nav-link:hover {
            border-color: #dfe5ec;
            color: #0067ac;
        }

        .suratmasuk-detail-tabs .nav-link.active {
            color: #0067ac;
            background: #ffffff;
            border-color: #dfe5ec #dfe5ec #ffffff;
            font-weight: 600;
        }

        .suratmasuk-detail-tab-content {
            background: #f7f9fc;
            padding-top: 1rem;
        }

        .suratmasuk-tab-card {
            border: 1px solid #dfe5ec;
            border-radius: 0.5rem;
            background: #ffffff;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.03);
        }

        .suratmasuk-tab-card-header {
            background-color: #0067ac;
            color: #ffffff;
            font-weight: 600;
            padding: 0.75rem 1.25rem;
        }

        .surat-masuk-info-row {
            display: flex;
            align-items: flex-start;
            margin: 0;
            padding: 0.85rem 0;
        }

        .surat-masuk-label {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.35rem;
            color: #495057;
            padding-right: 1rem;
        }

        .surat-masuk-label::after {
            content: ":";
            flex: 0 0 auto;
        }

        .surat-masuk-info-row .col-md-9 {
            min-width: 0;
            padding-left: 1rem;
            white-space: pre-line;
        }

        .surat-masuk-list-value {
            white-space: normal !important;
        }

        .surat-masuk-status-value {
            display: flex;
            align-items: flex-start;
            line-height: 1.2;
            padding-top: 0;
            white-space: normal !important;
        }

        .surat-masuk-numbered-list {
            margin: 0 !important;
            padding-left: 1.15rem;
            line-height: 1.55;
        }

        .surat-masuk-numbered-list li {
            margin: 0;
        }

        .surat-masuk-numbered-list li + li {
            margin-top: 0.55rem;
        }

        .history-modal-dialog {
            max-width: 760px;
        }

        .history-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .history-item {
            border: 1px solid #e4e9ef;
            border-radius: 12px;
            background: #fff;
            padding: 16px 18px;
        }

        .history-item-title {
            font-size: 16px;
            font-weight: 700;
            color: #2c3e55;
            margin-bottom: 8px;
        }

        .history-item-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #445266;
            margin-top: 10px;
        }

        .history-item-value {
            color: #7a8aa0;
            line-height: 1.65;
        }

        .history-empty {
            border: 1px dashed #d6dde5;
            border-radius: 8px;
            background: #fafbfd;
            padding: 16px;
            text-align: center;
            color: #7a8aa0;
        }

        @media (max-width: 767.98px) {
            .disposisi-keluar-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .disposisi-keluar-divider {
                margin: 0 20px;
            }

            .disposisi-keluar-source,
            .disposisi-keluar-body,
            .disposisi-keluar-info-body {
                padding-right: 18px;
                padding-left: 18px;
            }

            .disposisi-keluar-divider {
                margin-right: 18px;
                margin-left: 18px;
            }

            .disposisi-keluar-source {
                align-items: flex-start;
                flex-direction: column;
                gap: 12px;
            }

            .disposisi-keluar-source-date {
                text-align: left;
            }

            .disposisi-keluar-row,
            .disposisi-shared-row {
                grid-template-columns: 1fr;
                gap: 5px;
            }

            .disposisi-card-titlebar {
                grid-template-columns: 1fr;
                justify-items: start;
            }

            .disposisi-source {
                flex-direction: column;
                gap: 0.15rem;
            }

            .surat-masuk-detail-body {
                padding: 0.85rem;
            }

            .suratmasuk-detail-tabs {
                display: flex;
                flex-wrap: nowrap;
                overflow-x: auto;
                overflow-y: hidden;
                -webkit-overflow-scrolling: touch;
                white-space: nowrap;
            }

            .suratmasuk-detail-tabs .nav-link {
                margin-right: 0.3rem;
                padding: 0.65rem 0.8rem;
                font-size: 0.875rem;
                flex: 0 0 auto;
            }

            .suratmasuk-detail-tab-content {
                padding-top: 0.75rem;
            }

            .surat-masuk-info-row .col-md-9 {
                padding-left: 0.15rem;
                padding-right: 0.15rem;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $detail = $detail;
        $disposisiSurat = $detail->disposisiSuratMasuk;
        $suratMasuk = $disposisiSurat?->suratMasuk;
        $currentUser = auth()->user();
        $isDisposisiKeluarView =
            $currentUser && (int) ($disposisiSurat?->dibuat_oleh ?? 0) === (int) ($currentUser->id_karyawan ?? 0);
        $detailPageLabel = $isDisposisiKeluarView
            ? 'Detail Tembusan Disposisi Keluar'
            : 'Detail Tembusan Disposisi Masuk';
        $historyDetails = collect($historyDetails ?? []);
        if ($historyDetails->isEmpty()) {
            $historyDetails = collect($disposisiSurat?->detail ?? []);
        }
        $historyDetails = $historyDetails->sortBy(function ($historyDetail) {
                $tanggal = $historyDetail->tanggal?->format('Y-m-d') ?? '0000-00-00';
                $createdAt = $historyDetail->created_at?->format('Y-m-d H:i:s') ?? '0000-00-00 00:00:00';

                return $tanggal . ' ' . $createdAt;
            })
            ->values();
        $canShowHistoryButton = $isDisposisiKeluarView || $historyDetails->isNotEmpty();
        $statusDisposisiLabel = in_array((string) $detail->status_detail, ['didisposisi', 'dibaca'], true)
            ? 'Sudah Disposisi'
            : (filled($detail->status_detail)
                ? ucwords(str_replace(['_', '-'], ' ', (string) $detail->status_detail))
                : '-');
        $statusDisposisiClass = in_array((string) $detail->status_detail, ['didisposisi', 'dibaca'], true)
            ? 'is-success'
            : 'is-muted';
        $statusLihatLabel = $detail->status_detail === 'didisposisi' ? 'Belum dilihat' : 'Sudah dilihat';
        $statusSuratLabel = $suratMasuk?->dilihat_tujuan_at ? 'Sudah dilihat' : 'Belum dilihat';
        $statusSuratClass = $suratMasuk?->dilihat_tujuan_at ? 'is-success' : 'is-muted';
        $statusInformasiSuratLabel = $isDisposisiKeluarView ? $statusDisposisiLabel : $statusSuratLabel;
        $statusInformasiSuratClass = $isDisposisiKeluarView ? $statusDisposisiClass : $statusSuratClass;
        $tanggalDisposisi =
            $disposisiSurat?->tanggal_mulai?->format('d-m-Y') ?? ($detail->tanggal?->format('d-m-Y') ?? '-');
        $tanggalDisposisiMasuk = $detail->created_at?->format('d-m-Y') ?? ($detail->tanggal?->format('d-m-Y') ?? '-');
        $tanggalDisposisiKeluar =
            $detail->tanggal?->format('d-m-Y') ?? ($disposisiSurat?->tanggal_mulai?->format('d-m-Y') ?? '-');
        $tanggapanDisposisi = trim((string) ($detail->getAttribute('tanggapan') ?? ''));
        $keteranganDisposisi = trim((string) ($detail->getAttribute('keterangan') ?? ''));
        $penerimaTembusanDisposisi = trim((string) ($detail->getAttribute('penerima_tembusan_disposisi') ?? ''));
        $tanggapanTembusanDisposisi = trim((string) ($detail->getAttribute('tanggapan_tembusan_disposisi') ?? ''));
        $documentFields = $documentPresentation['fields'] ?? [];
        $assignmentPresenter = new \App\Support\Surat\SuratDocumentPresenter();
        $isInternal = ($documentPresentation['source_type'] ?? null)
            === \App\Support\Surat\DocumentSourceType::INTERNAL;
        $isTembusanWorkflow = in_array((string) ($disposisiSurat?->workflow_context ?? ''), [
            'tembusan_surat_masuk',
            'tembusan_disposisi',
        ], true);
        $sk = ($isInternal && $suratMasuk?->relationLoaded('suratKeluar'))
            ? $suratMasuk->suratKeluar
            : null;
        $isSuratKeluarExternal = $sk?->isExternalFormat() ?? false;
        $tujuanSuratItems = collect($documentFields['kepada'] ?? [])->filter()->values();
        $tembusanSuratItems = collect($documentFields['tembusan'] ?? [])->filter()->values();
        $penandatanganSuratDisplay = trim((string) ($documentFields['penandatangan'] ?? '')) ?: '-';
        $sekretarisSuratDisplay = trim((string) ($documentFields['sekretaris'] ?? '')) ?: '-';
        $lampiranFiles = $suratMasuk?->lampiranFile ?? collect();
        if ($sk && $sk->relationLoaded('lampiranFile')) {
            $lampiranFiles = $lampiranFiles->merge($sk->lampiranFile);
        }
        $fileIconClassForName = static function (string $fileName): string {
            $extension = strtolower((string) pathinfo($fileName, PATHINFO_EXTENSION));

            return match ($extension) {
                'pdf' => 'fas fa-file-pdf text-danger',
                'doc', 'docx' => 'fas fa-file-word text-primary',
                'xls', 'xlsx', 'csv' => 'fas fa-file-excel text-success',
                'ppt', 'pptx' => 'fas fa-file-powerpoint text-warning',
                'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'bmp' => 'fas fa-file-image text-info',
                'zip', 'rar', '7z' => 'fas fa-file-archive text-secondary',
                default => 'fas fa-paperclip text-muted',
            };
        };
        $lampiranDisplayItems = $lampiranFiles
            ->values()
            ->map(static function ($lampiran) use ($suratMasuk, $sk): array {
                $label = $lampiran->nama_file ?? basename((string) $lampiran->path_file);
                $previewUrl = null;
                if (filled($lampiran->path_file)) {
                    if ($sk && ($lampiran instanceof \App\Models\SuratKeluarLampiran || isset($lampiran->id_lampiran_surat_keluar))) {
                        $previewUrl = route('surat.masuk.lampiran.sk.preview', [
                            'suratMasuk' => $suratMasuk->id_surat_masuk,
                            'lampiranId' => $lampiran->id_lampiran_surat_keluar ?? $lampiran->id,
                        ]);
                    } elseif ($suratMasuk) {
                        $previewUrl = route('surat.masuk.lampiran.preview', [
                            'suratMasuk' => $suratMasuk->id_surat_masuk,
                            'lampiran' => $lampiran->id,
                        ]);
                    } else {
                        $previewUrl = \App\Services\StoragePathService::resolvePublicUrl($lampiran->path_file);
                    }
                }

                return [
                    'label' => $label,
                    'preview_url' => $previewUrl,
                    'download_url' => $previewUrl ? $previewUrl . '?download=1' : null,
                    'size_bytes' => (int) ($lampiran->ukuran_file ?? 0),
                ];
            })
            ->values();
        $disposisiSourceTitle = $assignmentPresenter->assignmentDisplayLabel(
            null,
            $disposisiSurat?->assignment_snapshot,
            $disposisiSurat?->pembuat_jabatan_snapshot ?: $disposisiSurat?->pembuat?->jabatan?->nama_jabatan
        ) ?? '-';
        $tembusanDisposisiItems = ($disposisiSurat?->tembusanDisposisiSuratMasuk ?? collect())
            ->map(fn($tembusanRow): string => $assignmentPresenter->assignmentDisplayLabel(
                null,
                $tembusanRow->assignment_snapshot,
                $tembusanRow->jabatan_snapshot ?: $tembusanRow->karyawan?->jabatan?->nama_jabatan
            ) ?? '-')
            ->filter()
            ->unique()
            ->values()
            ->all();
        $tembusanDisposisiRow = $tembusanDisposisiRow ?? null;
        $isTembusanRecipient = $isTembusanWorkflow || $tembusanDisposisiRow !== null;
        $kepadaItems = $isDisposisiKeluarView
            ? $historyDetails
                ->map(fn($historyDetail): string => $assignmentPresenter->assignmentDisplayLabel(
                    null,
                    $historyDetail->kepada_assignment_snapshot,
                    $historyDetail->kepada_jabatan_snapshot ?: $historyDetail->kepada?->jabatan?->nama_jabatan
                ) ?? '-')
                ->filter()
                ->unique()
                ->values()
                ->all()
            : ($tembusanDisposisiRow
                ? array_values(array_filter([
                    $assignmentPresenter->assignmentDisplayLabel(
                        null,
                        $tembusanDisposisiRow->assignment_snapshot,
                        $tembusanDisposisiRow->jabatan_snapshot ?: $tembusanDisposisiRow->karyawan?->jabatan?->nama_jabatan
                    ),
                ]))
                : array_values(
                array_filter([
                    $assignmentPresenter->assignmentDisplayLabel(
                        null,
                        $detail->kepada_assignment_snapshot,
                        $detail->kepada_jabatan_snapshot ?: $detail->kepada?->jabatan?->nama_jabatan
                    ),
                ]),
            ));
        $perintahItems = $isDisposisiKeluarView
            ? $historyDetails
                ->flatMap(fn($historyDetail) => $historyDetail->perintahDisposisiItems())
                ->filter()
                ->unique()
                ->values()
                ->all()
            : ($tembusanDisposisiRow?->perintahDisposisiItems() ?: $detail->perintahDisposisiItems());
        $tembusanRows = $disposisiSurat?->tembusanDisposisiSuratMasuk ?? collect();
        $perintahTembusanItems = $isDisposisiKeluarView
            ? $tembusanRows
                ->flatMap(fn($tembusan): array => $tembusan->perintahDisposisiItems())
                ->filter()
                ->unique()
                ->values()
                ->all()
            : ($tembusanDisposisiRow?->perintahDisposisiItems() ?: $detail->perintahDisposisiItems());
        $urgensiDisposisiLabel = $disposisiSurat?->urgensiDisposisi?->nama_urgensi ?? '-';
        $perintahLabel = $isDisposisiKeluarView
            ? ($isTembusanWorkflow ? 'Perintah Tembusan Disposisi' : 'Perintah Disposisi')
            : 'Perintah Tembusan Disposisi Masuk';
        $isTembusanDisposisiReadOnly = $isTembusanDisposisiReadOnly ?? true;
        $canCreateTembusanDisposisiFollowUp = (bool) ($canCreateTembusanDisposisiFollowUp ?? false);
        $canFillTanggapan = (bool) ($canFillTanggapan ?? false);
    @endphp

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-md-4 col-sm-5">
                    <h4 class="mb-0">Tembusan Disposisi</h4>
                </div>
                <div class="col-md-8 col-sm-7">
                    <ol class="breadcrumb float-sm-right mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('surat.tembusan.disposisi') }}">Tembusan Disposisi</a></li>
                        <li class="breadcrumb-item active">{{ $detailPageLabel }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @if ($isDisposisiKeluarView)
                <div class="disposisi-keluar-section">
                    <div class="card disposisi-keluar-surface">
                        <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                            <h3 class="card-title mb-0">
                                <i class="fas fa-share-alt disposisi-card-header-icon" aria-hidden="true"></i>
                                Ringkasan Disposisi
                            </h3>

                            @if ($canShowHistoryButton)
                                <div class="card-tools">
                                    <button type="button" class="btn btn-success btn-sm" data-toggle="modal"
                                        data-target="#modalHistoryDisposisi">
                                        <i class="fas fa-search mr-1"></i> Riwayat Disposisi
                                    </button>
                                </div>
                            @endif
                        </div>

                        <div class="disposisi-keluar-divider"></div>

                        <div class="disposisi-keluar-source">
                            <div>
                                <span class="disposisi-source-kicker">Dari</span>
                                <div class="disposisi-keluar-source-role">
                                    {{ $disposisiSourceTitle !== '' ? $disposisiSourceTitle : '-' }}
                                </div>
                            </div>
                            <div>
                                <span class="disposisi-source-date-label">Tanggal Disposisi</span>
                                <div class="disposisi-keluar-source-date">{{ $tanggalDisposisi }}</div>
                            </div>
                        </div>

                        <div class="disposisi-keluar-divider"></div>

                        <div class="disposisi-keluar-body">
                            <div class="row disposisi-keluar-row">
                                <div class="col-md-4 disposisi-keluar-label">Kepada</div>
                                <div class="col-md-8 disposisi-keluar-value">
                                    @if (!empty($kepadaItems))
                                        <ol class="disposisi-keluar-list">
                                            @foreach ($kepadaItems as $kepadaItem)
                                                <li>{{ $kepadaItem }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        &nbsp;
                                    @endif
                                </div>
                            </div>
                            <div class="row disposisi-keluar-row">
                                <div class="col-md-4 disposisi-keluar-label">{{ $perintahLabel }}</div>
                                <div class="col-md-8 disposisi-keluar-value">
                                    @if (!empty($perintahItems))
                                        <ol class="disposisi-keluar-list">
                                            @foreach ($perintahItems as $perintahItem)
                                                <li>{{ $perintahItem }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        &nbsp;
                                    @endif
                                </div>
                            </div>
                            <div class="row disposisi-keluar-row">
                                <div class="col-md-4 disposisi-keluar-label">Urgensi Disposisi</div>
                                <div class="col-md-8 disposisi-keluar-value">{{ $urgensiDisposisiLabel }}</div>
                            </div>
                            <div class="row disposisi-keluar-row">
                                <div class="col-md-4 disposisi-keluar-label">Catatan</div>
                                <div class="col-md-8 disposisi-keluar-value">
                                    @if ($detail->catatanDisposisiText() !== '')
                                        {{ $detail->catatanDisposisiText() }}
                                    @else
                                        &nbsp;
                                    @endif
                                </div>
                            </div>
                            <div class="row disposisi-keluar-row">
                                <div class="col-md-4 disposisi-keluar-label">Tanggal Disposisi Keluar</div>
                                <div class="col-md-8 disposisi-keluar-value">{{ $tanggalDisposisiKeluar }}</div>
                            </div>
                            <div class="row disposisi-keluar-row">
                                <div class="col-md-4 disposisi-keluar-label">Keterangan</div>
                                <div class="col-md-8 disposisi-keluar-value">
                                    @if ($keteranganDisposisi !== '')
                                        {{ $keteranganDisposisi }}
                                    @else
                                        &nbsp;
                                    @endif
                                </div>
                            </div>
                            <div class="row disposisi-keluar-row">
                                <div class="col-md-4 disposisi-keluar-label">Tanggapan Disposisi</div>
                                <div class="col-md-8 disposisi-keluar-value">
                                    @if ($tanggapanDisposisi !== '')
                                        {{ $tanggapanDisposisi }}
                                    @else
                                        &nbsp;
                                    @endif
                                </div>
                            </div>
                            <div class="row disposisi-keluar-row">
                                <div class="col-md-4 disposisi-keluar-label">Penerima Tembusan Disposisi</div>
                                <div class="col-md-8 disposisi-keluar-value">
                                    @if ($penerimaTembusanDisposisi !== '')
                                        {{ $penerimaTembusanDisposisi }}
                                    @else
                                        &nbsp;
                                    @endif
                                </div>
                            </div>
                            <div class="row disposisi-keluar-row">
                                <div class="col-md-4 disposisi-keluar-label">Tanggapan Tembusan Disposisi</div>
                                <div class="col-md-8 disposisi-keluar-value">
                                    @if ($tanggapanTembusanDisposisi !== '')
                                        {{ $tanggapanTembusanDisposisi }}
                                    @else
                                        &nbsp;
                                    @endif
                                </div>
                            </div>
                            <div class="row disposisi-keluar-row">
                                <div class="col-md-4 disposisi-keluar-label">Perintah Tembusan Disposisi Masuk</div>
                                <div class="col-md-8 disposisi-keluar-value">
                                    @if (!empty($perintahTembusanItems))
                                        <ol class="disposisi-keluar-list">
                                            @foreach ($perintahTembusanItems as $perintahTembusanItem)
                                                <li>{{ $perintahTembusanItem }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        &nbsp;
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="disposisi-keluar-section">
                    <div class="card disposisi-keluar-surface">
                        <div class="card-header card-header-bumn">
                            <h3 class="card-title mb-0">
                                <i class="fas fa-envelope disposisi-card-header-icon" aria-hidden="true"></i>
                                Informasi Surat
                            </h3>
                        </div>
                        <div class="disposisi-keluar-info-body">
                        <div class="row disposisi-shared-row">
                            <div class="col-md-3 disposisi-shared-label">Nomor Agenda</div>
                            <div class="col-md-9 disposisi-shared-value">{{ $suratMasuk?->nomor_agenda ?? '-' }}</div>
                        </div>
                        <div class="row disposisi-shared-row">
                            <div class="col-md-3 disposisi-shared-label">Nomor Surat</div>
                            <div class="col-md-9 disposisi-shared-value">{{ $suratMasuk?->nomor_surat ?? '-' }}</div>
                        </div>
                        @if ($isInternal)
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">Tanggal Surat</div>
                                <div class="col-md-9 disposisi-shared-value">
                                    {{ $suratMasuk?->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                            </div>
                        @endif
                        <div class="row disposisi-shared-row">
                            <div class="col-md-3 disposisi-shared-label">Tanggal Surat Masuk</div>
                            <div class="col-md-9 disposisi-shared-value">
                                {{ $suratMasuk?->tanggal_diterima?->format('d-m-Y') ?? '-' }}</div>
                        </div>
                        @if (! $isInternal)
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">Tanggal Tertera Dalam Surat</div>
                                <div class="col-md-9 disposisi-shared-value">
                                    {{ $suratMasuk?->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                            </div>
                        @endif
                        <div class="row disposisi-shared-row">
                            <div class="col-md-3 disposisi-shared-label">Dari</div>
                            <div class="col-md-9 disposisi-shared-value">{{ $documentFields['dari'] ?? '-' }}</div>
                        </div>
                        <div class="row disposisi-shared-row">
                            <div class="col-md-3 disposisi-shared-label">Penandatangan Surat</div>
                            <div class="col-md-9 disposisi-shared-value">{{ $documentFields['penandatangan'] ?? '-' }}</div>
                        </div>
                        <div class="row disposisi-shared-row">
                            <div class="col-md-3 disposisi-shared-label">Kepada</div>
                            <div class="col-md-9 disposisi-shared-value">
                                @php
                                    $kepadaItems = collect($documentFields['kepada'] ?? [])->filter()->values();
                                @endphp
                                @if ($kepadaItems->isEmpty())
                                    -
                                @elseif ($kepadaItems->count() > 1)
                                    <ol class="mb-0 pl-3">
                                        @foreach ($kepadaItems as $tujuan)
                                            <li>{{ $tujuan }}</li>
                                        @endforeach
                                    </ol>
                                @else
                                    {{ $kepadaItems->first() }}
                                @endif
                            </div>
                        </div>
                        <div class="row disposisi-shared-row">
                            <div class="col-md-3 disposisi-shared-label">Tembusan</div>
                            <div class="col-md-9 disposisi-shared-value">
                                @php
                                    $tembusanItems = collect($documentFields['tembusan'] ?? [])->filter()->values();
                                @endphp
                                @if ($tembusanItems->isEmpty())
                                    -
                                @elseif ($tembusanItems->count() > 1)
                                    <ol class="mb-0 pl-3">
                                        @foreach ($tembusanItems as $tembusan)
                                            <li>{{ $tembusan }}</li>
                                        @endforeach
                                    </ol>
                                @else
                                    {{ $tembusanItems->first() }}
                                @endif
                            </div>
                        </div>
                        <div class="row disposisi-shared-row">
                            <div class="col-md-3 disposisi-shared-label">Perihal</div>
                            <div class="col-md-9 disposisi-shared-value">{{ $suratMasuk?->perihal ?? '-' }}</div>
                        </div>
                        <div class="row disposisi-shared-row">
                            <div class="col-md-3 disposisi-shared-label">Jumlah Lampiran</div>
                            <div class="col-md-9 disposisi-shared-value">{{ $suratMasuk?->lampiran ?? '-' }}</div>
                        </div>
                        <div class="row disposisi-shared-row">
                            <div class="col-md-3 disposisi-shared-label">File Lampiran</div>
                            <div class="col-md-9 disposisi-shared-value">
                                @if ($lampiranFiles->isEmpty())
                                    -
                                @else
                                    <ul class="disposisi-shared-list">
                                        @foreach ($lampiranFiles as $lampiran)
                                            @php
                                                $fileLabel = $lampiran->nama_file ?? basename((string) $lampiran->path_file);
                                                $fileIconClass = $fileIconClassForName($fileLabel);
                                                $fileUrl = \App\Services\StoragePathService::resolvePublicUrl($lampiran->path_file);
                                            @endphp
                                            <li>
                                                @if ($fileUrl)
                                                    <a href="{{ $fileUrl }}" target="_blank" rel="noopener">
                                                        <i class="{{ $fileIconClass }} mr-1" aria-hidden="true"></i>{{ $fileLabel }}
                                                    </a>
                                                @else
                                                    <i class="{{ $fileIconClass }} mr-1" aria-hidden="true"></i>{{ $fileLabel }}
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">Status Surat</div>
                                <div class="col-md-9 disposisi-shared-value">
                                    <span class="disposisi-shared-status {{ $statusInformasiSuratClass }}">
                                        {{ $statusInformasiSuratLabel }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="tembusan-incoming-layout">
                <div class="card disposisi-detail-card tembusan-summary-card">
                    <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-share-alt disposisi-card-header-icon" aria-hidden="true"></i>
                            Ringkasan Disposisi
                        </h3>
                            @if ($canShowHistoryButton || $canCreateTembusanDisposisiFollowUp)
                                <div class="disposisi-top-action d-flex align-items-center">
                                    @if ($canCreateTembusanDisposisiFollowUp)
                                        <a href="{{ route('surat.disposisi.masuk.create', [
                                            'suratMasuk' => $suratMasuk->id_surat_masuk,
                                            'workflow_context' => 'tembusan_disposisi',
                                            'parent_disposisi_id' => $disposisiSurat->id_disposisi_suratmasuk,
                                            'return_url' => url()->full(),
                                        ]) }}" class="btn btn-warning btn-sm mr-2">
                                            <i class="fas fa-share-square mr-1"></i> Buat Tembusan Disposisi
                                        </a>
                                    @endif
                                    @if ($canShowHistoryButton)
                                    <button type="button" class="btn btn-success btn-sm" data-toggle="modal"
                                        data-target="#modalHistoryDisposisi">
                                        <i class="fas fa-search mr-1"></i> Riwayat Disposisi
                                    </button>
                                    @endif
                                </div>
                            @else
                                <div></div>
                            @endif
                    </div>
                    <div class="card-body disposisi-card-body">

                        <hr class="disposisi-divider">

                        <div class="disposisi-source">
                            <div>
                                <span class="disposisi-source-kicker">Dari</span>
                                <div class="disposisi-source-title">
                                    {{ $disposisiSourceTitle !== '' ? $disposisiSourceTitle : '-' }}
                                </div>
                            </div>
                            <div>
                                <span class="disposisi-source-date-label">Tanggal Disposisi</span>
                                <div class="disposisi-source-date">{{ $tanggalDisposisi }}</div>
                            </div>
                        </div>

                        <hr class="disposisi-divider">

                        <div class="disposisi-detail-list">
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">
                                    {{ $isTembusanRecipient ? 'Penerima Tembusan Disposisi' : 'Kepada' }}
                                </div>
                                <div class="col-md-8">
                                    @if (!empty($kepadaItems))
                                        <ol class="detail-list mb-0">
                                            @foreach ($kepadaItems as $kepadaItem)
                                                <li>{{ $kepadaItem }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </div>
                            @if (! $isTembusanRecipient)
                                <div class="row detail-info-row">
                                    <div class="col-md-4 detail-info-label">Tembusan</div>
                                    <div class="col-md-8">
                                        @if (!empty($tembusanDisposisiItems))
                                            <ol class="detail-list mb-0">
                                                @foreach ($tembusanDisposisiItems as $tembusanDisposisiItem)
                                                    <li>{{ $tembusanDisposisiItem }}</li>
                                                @endforeach
                                            </ol>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Urgensi Disposisi</div>
                                <div class="col-md-8">{{ $urgensiDisposisiLabel }}</div>
                            </div>
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">{{ $perintahLabel }}</div>
                                <div class="col-md-8">
                                    @if (!empty($perintahItems))
                                        <ol class="detail-list mb-0">
                                            @foreach ($perintahItems as $perintahItem)
                                                <li>{{ $perintahItem }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </div>
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Catatan</div>
                                <div class="col-md-8">{{ $detail->catatanDisposisiText() !== '' ? $detail->catatanDisposisiText() : '' }}</div>
                            </div>
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Tanggal Disposisi Masuk</div>
                                <div class="col-md-8">{{ $tanggalDisposisiMasuk }}</div>
                            </div>
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Status Disposisi Pengirim</div>
                                <div class="col-md-8">
                                    <span
                                        class="disposisi-status-text {{ $statusDisposisiClass }}">{{ $statusDisposisiLabel }}</span>
                                </div>
                            </div>
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Tanggapan Disposisi</div>
                                <div class="col-md-8">
                                    @if ($canFillTanggapan)
                                        <form method="POST" class="tembusan-response-form"
                                            action="{{ route('surat.disposisi.masuk.tanggapan.store', $detail->id_disposisi_surat_detail) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="context" value="tembusan_disposisi">
                                            <textarea name="tanggapan" class="form-control mb-2" rows="4" maxlength="2000"
                                                placeholder="Tulis tanggapan disposisi...">{{ old('tanggapan', $tanggapanDisposisi) }}</textarea>
                                            @error('tanggapan')
                                                <div class="text-danger small mb-2">{{ $message }}</div>
                                            @enderror
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <i class="fas fa-save mr-1"></i>
                                                {{ $tanggapanDisposisi !== '' ? 'Simpan Perubahan' : 'Simpan Tanggapan' }}
                                            </button>
                                            @if ($detail->ditanggapi_pada)
                                                <div class="tembusan-response-meta">
                                                    Diperbarui pada {{ $detail->ditanggapi_pada->format('d-m-Y H:i \\W\\I\\B') }}
                                                </div>
                                            @endif
                                        </form>
                                    @elseif ($tanggapanDisposisi !== '')
                                        {{ $tanggapanDisposisi }}
                                        @if ($detail->ditanggapi_pada)
                                            <div class="tembusan-response-meta">
                                                Diperbarui pada {{ $detail->ditanggapi_pada->format('d-m-Y H:i \\W\\I\\B') }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tembusan-information-section">
                    <div class="card-body surat-masuk-detail-body">
                        @if ($isInternal && $sk)
                            <ul class="nav nav-tabs suratmasuk-detail-tabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" data-toggle="tab" href="#tembusan-disposisi-info" role="tab">Informasi Surat</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" data-toggle="tab" href="#tembusan-disposisi-isi" role="tab">Isi Surat</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" data-toggle="tab" href="#tembusan-disposisi-catatan" role="tab">Catatan Surat</a>
                                </li>
                            </ul>
                        @else
                            <ul class="nav nav-tabs suratmasuk-detail-tabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" data-toggle="tab" href="#tembusan-disposisi-info" role="tab">Informasi Surat</a>
                                </li>
                            </ul>
                        @endif

                        <div class="tab-content suratmasuk-detail-tab-content">
                            <div class="tab-pane fade show active" id="tembusan-disposisi-info" role="tabpanel">
                                <div class="card suratmasuk-tab-card{{ $isInternal && $sk ? ' surat-detail-info-card' : '' }}">
                                    <div class="suratmasuk-tab-card-header">
                                        <i class="fas fa-envelope disposisi-card-header-icon" aria-hidden="true"></i>
                                        Informasi Surat
                                    </div>
                                    <div class="card-body p-0">
                                        <div class="row surat-masuk-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-masuk-label">Nomor Agenda</div>
                                            <div class="col-md-9">{{ $suratMasuk?->nomor_agenda ?? '-' }}</div>
                                        </div>
                                        <div class="row surat-masuk-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-masuk-label">Nomor Surat</div>
                                            <div class="col-md-9">{{ $suratMasuk?->nomor_surat ?? '-' }}</div>
                                        </div>
                                        @if ($isInternal)
                                            <div class="row surat-masuk-info-row border-bottom px-4">
                                                <div class="col-md-3 font-weight-bold surat-masuk-label">Tanggal Surat</div>
                                                <div class="col-md-9">{{ $suratMasuk?->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                                            </div>
                                        @else
                                            <div class="row surat-masuk-info-row border-bottom px-4">
                                                <div class="col-md-3 font-weight-bold surat-masuk-label">Tanggal Surat Masuk</div>
                                                <div class="col-md-9">{{ $suratMasuk?->tanggal_diterima?->format('d-m-Y') ?? '-' }}</div>
                                            </div>
                                            <div class="row surat-masuk-info-row border-bottom px-4">
                                                <div class="col-md-3 font-weight-bold surat-masuk-label">Tanggal Tertera Dalam Surat</div>
                                                <div class="col-md-9">{{ $suratMasuk?->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                                            </div>
                                        @endif
                                        @if ($isInternal)
                                            <div class="row surat-masuk-info-row border-bottom px-4">
                                                <div class="col-md-3 font-weight-bold surat-masuk-label">Tanggal Surat Masuk</div>
                                                <div class="col-md-9">{{ $suratMasuk?->tanggal_diterima?->format('d-m-Y') ?? '-' }}</div>
                                            </div>
                                        @endif
                                        <div class="row surat-masuk-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-masuk-label">Dari</div>
                                            <div class="col-md-9">{{ $documentFields['dari'] ?? '-' }}</div>
                                        </div>
                                        <div class="row surat-masuk-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-masuk-label">Perihal</div>
                                            <div class="col-md-9">{{ $suratMasuk?->perihal ?? '-' }}</div>
                                        </div>
                                        <div class="row surat-masuk-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-masuk-label">Kepada</div>
                                            <div class="col-md-9 surat-masuk-list-value">
                                                @if ($tujuanSuratItems->isNotEmpty())
                                                    <ol class="surat-masuk-numbered-list">
                                                        @foreach ($tujuanSuratItems as $tujuanSuratItem)
                                                            <li>{{ $tujuanSuratItem }}</li>
                                                        @endforeach
                                                    </ol>
                                                @else
                                                    -
                                                @endif
                                            </div>
                                        </div>
                                        @if ($isSuratKeluarExternal)
                                            <div class="row surat-masuk-info-row border-bottom px-4">
                                                <div class="col-md-3 font-weight-bold surat-masuk-label">Alamat Tujuan Surat</div>
                                                <div class="col-md-9">{{ $documentFields['alamat_tujuan'] ?? '-' }}</div>
                                            </div>
                                            <div class="row surat-masuk-info-row border-bottom px-4">
                                                <div class="col-md-3 font-weight-bold surat-masuk-label">Nama Tempat/Gedung Tujuan Surat</div>
                                                <div class="col-md-9">{{ $documentFields['nama_tempat_tujuan'] ?? '-' }}</div>
                                            </div>
                                            <div class="row surat-masuk-info-row border-bottom px-4">
                                                <div class="col-md-3 font-weight-bold surat-masuk-label">Kota Tujuan Surat</div>
                                                <div class="col-md-9">{{ $documentFields['kota_tujuan'] ?? '-' }}</div>
                                            </div>
                                        @endif
                                        <div class="row surat-masuk-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-masuk-label">Tembusan</div>
                                            <div class="col-md-9 surat-masuk-list-value">
                                                @if ($tembusanSuratItems->isNotEmpty())
                                                    <ol class="surat-masuk-numbered-list">
                                                        @foreach ($tembusanSuratItems as $tembusanSuratItem)
                                                            <li>{{ $tembusanSuratItem }}</li>
                                                        @endforeach
                                                    </ol>
                                                @else
                                                    -
                                                @endif
                                            </div>
                                        </div>
                                        @if ($isInternal)
                                            <div class="row surat-masuk-info-row border-bottom px-4">
                                                <div class="col-md-3 font-weight-bold surat-masuk-label">Penandatangan Surat</div>
                                                <div class="col-md-9">{{ $documentFields['penandatangan'] ?? '-' }}</div>
                                            </div>
                                        @else
                                            <div class="row surat-masuk-info-row border-bottom px-4">
                                                <div class="col-md-3 font-weight-bold surat-masuk-label">Sekretaris</div>
                                                <div class="col-md-9">{{ $sekretarisSuratDisplay }}</div>
                                            </div>
                                        @endif
                                        <div class="row surat-masuk-info-row border-bottom px-4">
                                            <div class="col-md-3 font-weight-bold surat-masuk-label">Sifat Surat</div>
                                            <div class="col-md-9">{{ $suratMasuk?->sifat_surat ?? '-' }}</div>
                                        </div>
                                        @if (! ($isInternal && $sk))
                                            <div class="row surat-masuk-info-row px-4">
                                                <div class="col-md-3 font-weight-bold surat-masuk-label">Status Surat</div>
                                                <div class="col-md-9 surat-masuk-status-value">
                                                    <span class="disposisi-status-text {{ $statusInformasiSuratClass }}">{{ $statusInformasiSuratLabel }}</span>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @if ($isInternal && $sk)
                                <div class="card suratmasuk-tab-card surat-status-card mt-3">
                                    <div class="suratmasuk-tab-card-header">
                                        <i class="fas fa-tasks mr-2" aria-hidden="true"></i>
                                        Status
                                    </div>
                                    <div class="card-body p-0">
                                        <div class="row surat-masuk-info-row px-4">
                                            <div class="col-md-3 font-weight-bold surat-masuk-status-label">Disposisi</div>
                                            <div class="col-md-9 surat-masuk-status-value">
                                                <span class="disposisi-status-text {{ $statusInformasiSuratClass }}">{{ $statusInformasiSuratLabel }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if ($isInternal && $sk)
                                <div class="tab-pane fade" id="tembusan-disposisi-isi" role="tabpanel">
                                    <div class="card suratmasuk-tab-card">
                                        <div class="suratmasuk-tab-card-header">Isi Surat</div>
                                        <div class="card-body">
                                            @include('components.surat.paged-isi-surat', [
                                                'isiSurat' => $sk->isi_surat,
                                            ])

                                            @include('components.surat.lampiran-surat', [
                                                'lampiranItems' => $lampiranDisplayItems,
                                                'lampiranJumlah' => $suratMasuk?->lampiran ?? ($sk->lampiran ?? null),
                                                'lampiranZipUrl' => $suratMasuk ? route('surat.tembusan.masuk.lampiran.zip', $suratMasuk->id_surat_masuk) : ($sk ? route('surat.tembusan.keluar.lampiran.zip', $sk->id_surat_keluar) : null),
                                            ])
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="tembusan-disposisi-catatan" role="tabpanel">
                                    <div class="card suratmasuk-tab-card">
                                        <div class="suratmasuk-tab-card-header">Catatan Surat</div>
                                        <div class="card-body">
                                            @php
                                                $catatanPenerima = collect($sk->catatan ?? [])
                                                    ->filter(static fn($catatan): bool => method_exists($catatan, 'isVisibleForPenerima') && $catatan->isVisibleForPenerima())
                                                    ->values();
                                            @endphp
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
                            @endif
                        </div>
                    </div>
                </div>

                @if ($isTembusanDisposisiReadOnly)
                    <div class="alert alert-info py-2 px-3 mb-3 mt-2 tembusan-readonly-notice">
                        <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>
                        Mode baca saja. Penerima tembusan disposisi tidak dapat membuat disposisi lanjutan dari halaman ini.
                    </div>
                @endif
            @endif

            @if ($canShowHistoryButton)
                @include('surat.disposisi.modals.modal-history-disposisi', [
                    'historyDetails' => $historyDetails,
                    'detail' => $detail,
                    'suratMasuk' => $suratMasuk,
                    'disposisiSurat' => $disposisiSurat,
                    'isDisposisiKeluarView' => $isDisposisiKeluarView,
                ])
            @endif
        </div>
    </section>
@endsection

@push('scripts')
@endpush
