@extends('layouts.app')

@section('title', 'Detail Disposisi Keluar')

@push('styles')
    <style>
        .disposisi-keluar-section {
            margin-bottom: 24px;
        }

        .disposisi-keluar-surface {
            background: #fff;
            border-radius: 2px;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.04);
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
            margin: 0 32px;
            border-top: 1px solid #dde3ea;
        }

        .disposisi-keluar-source {
            padding: 14px 32px 18px;
            color: #68788e;
        }

        .disposisi-keluar-source-role {
            font-size: 17px;
            font-weight: 600;
            line-height: 1.6;
            color: #6f8197;
        }

        .disposisi-keluar-source-date {
            margin-top: 4px;
            font-size: 16px;
            font-style: italic;
            font-weight: 700;
            color: #7f90a6;
        }

        .disposisi-keluar-source-actions {
            margin-top: 10px;
        }

        .disposisi-keluar-body {
            padding: 18px 32px 26px;
        }

        .disposisi-summary {
            padding: 18px;
            border: 1px solid #e7ebf0;
            border-radius: 8px;
            background: #fbfcfe;
            margin-bottom: 18px;
        }

        .disposisi-section-title {
            margin: 0 0 16px;
            color: #34495e;
            font-size: 17px;
            font-weight: 700;
        }

        .disposisi-summary-group + .disposisi-summary-group {
            margin-top: 24px;
        }

        .disposisi-summary-group-title {
            margin: 0 0 10px;
            color: #55606d;
            font-size: 15px;
            font-weight: 700;
        }

        .disposisi-recipient-item {
            padding: 14px 0;
            border-top: 1px solid #e7ebf0;
        }

        .disposisi-recipient-item:first-child {
            padding-top: 0;
            border-top: 0;
        }

        .disposisi-recipient-heading {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 10px;
        }

        .disposisi-recipient-number {
            flex: 0 0 24px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #0d6efd;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            line-height: 24px;
            text-align: center;
        }

        .disposisi-recipient-label {
            padding-top: 1px;
            color: #34495e;
            font-weight: 700;
        }

        .disposisi-summary-row {
            display: grid;
            grid-template-columns: minmax(145px, 22%) 1fr;
            gap: 16px;
            padding: 7px 0 7px 34px;
        }

        .disposisi-summary-label {
            color: #55606d;
            font-weight: 600;
        }

        .disposisi-summary-value {
            min-width: 0;
        }

        .disposisi-summary-value .detail-list {
            padding-left: 18px;
        }

        .disposisi-tembusan-item {
            padding-left: 34px;
        }

        .disposisi-response-box {
            border: 1px solid #e7ebf0;
            border-radius: 8px;
            background: #fff;
            padding: 10px 14px;
            color: #495057;
        }

        @media (max-width: 767.98px) {
            .disposisi-summary-row {
                grid-template-columns: 1fr;
                gap: 2px;
                padding-left: 34px;
            }
        }

        .disposisi-keluar-row,
        .disposisi-shared-row {
            padding: 12px 0;
            border-bottom: 1px solid #eef2f5;
        }

        .disposisi-keluar-row:last-child,
        .disposisi-shared-row:last-child {
            border-bottom: 0;
        }

        .disposisi-keluar-label,
        .disposisi-shared-label {
            font-weight: 700;
            color: #223042;
        }

        .disposisi-keluar-value,
        .disposisi-shared-value {
            color: #6d7d92;
            line-height: 1.7;
            min-height: 24px;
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
            padding: 1.25rem 1.5rem 1.5rem;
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
            font-size: 1.9rem;
            font-weight: 700;
            color: #202938;
        }

        .disposisi-top-action {
            display: flex;
            justify-content: center;
        }

        .disposisi-source {
            margin-bottom: 18px;
            color: #5f6f85;
            line-height: 1.7;
        }

        .disposisi-source-title {
            font-size: 18px;
            font-weight: 600;
            color: #6d7f96;
        }

        .disposisi-source-date {
            font-style: italic;
            font-weight: 600;
            color: #7c8ca2;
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
            font-weight: 600;
            color: #55606d;
        }

        .detail-list {
            padding-left: 1.1rem;
        }

        .disposisi-file-list {
            padding-left: 0;
            list-style: none;
        }

        .detail-list li+li {
            margin-top: 0.35rem;
        }

        .suratkeluar-detail-tabs {
            margin-bottom: 0;
            border-bottom: 1px solid #dfe5ec;
        }

        .suratkeluar-detail-shell {
            border: 1px solid #dbe3ec;
            box-shadow: none;
        }

        .suratkeluar-detail-shell > .card-body,
        .suratkeluar-detail-shell > .card-footer {
            background: #f7f9fc;
        }

        .suratkeluar-detail-shell > .card-footer {
            border-top: 1px solid #e3e8ef;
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

        .disposisi-status-text {
            font-weight: 600;
        }

        .disposisi-status-text.is-success {
            color: #28a745;
        }

        .disposisi-status-text.is-muted {
            color: #6c757d;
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
                padding-left: 20px;
                padding-right: 20px;
            }

            .disposisi-card-titlebar {
                grid-template-columns: 1fr;
                justify-items: start;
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
        $isDisposisiKeluarView = true;
        $detailPageLabel = $isDisposisiKeluarView ? 'Detail Disposisi Keluar' : 'Detail Disposisi Masuk';
        $historyDetails = collect($historyDetails ?? []);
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
            $disposisiSurat?->created_at?->format('d-m-Y H:i \W\I\B')
            ?? $detail->created_at?->format('d-m-Y H:i \W\I\B')
            ?? $disposisiSurat?->tanggal_mulai?->format('d-m-Y')
            ?? ($detail->tanggal?->format('d-m-Y') ?? '-');
        $tanggalDisposisiMasuk =
            $detail->created_at?->format('d-m-Y H:i') ?? ($detail->tanggal?->format('d-m-Y') ?? '-');
        $tanggalDisposisiKeluar =
            $detail->created_at?->format('d-m-Y H:i')
            ?? $detail->tanggal?->format('d-m-Y')
            ?? ($disposisiSurat?->tanggal_mulai?->format('d-m-Y') ?? '-');
        $tanggapanDisposisi = trim((string) ($detail->getAttribute('tanggapan') ?? ''));
        $keteranganDisposisi = trim((string) ($detail->getAttribute('keterangan') ?? ''));
        $penerimaTembusanDisposisiItems = collect($disposisiSurat?->tembusanDisposisiSuratMasuk ?? [])
            ->map(fn($tembusanDisposisi) => (new \App\Support\Surat\SuratDocumentPresenter())->assignmentDisplayLabel(
                null,
                $tembusanDisposisi->assignment_snapshot,
                $tembusanDisposisi->jabatan_snapshot ?: $tembusanDisposisi->karyawan?->jabatan?->nama_jabatan
            ) ?? '-')
            ->filter(fn(string $value) => trim($value) !== '' && $value !== '-')
            ->values();
        $penerimaTembusanDisposisi = $penerimaTembusanDisposisiItems->isNotEmpty()
            ? $penerimaTembusanDisposisiItems->implode("\n")
            : trim((string) ($detail->getAttribute('penerima_tembusan_disposisi') ?? ''));
        $tanggapanTembusanDisposisi = trim((string) ($detail->getAttribute('tanggapan_tembusan_disposisi') ?? ''));

        $lampiranFiles = collect();
        if ($suratMasuk && $suratMasuk->lampiranFile) {
            $lampiranFiles = $lampiranFiles->merge($suratMasuk->lampiranFile);
        }
        $isInternal = $suratMasuk?->asal_is_internal ?? false;
        $sk = $suratMasuk?->suratKeluar;
        if ($isInternal && $sk && $sk->lampiranFile) {
            $lampiranFiles = $lampiranFiles->merge($sk->lampiranFile);
        }
        $lampiranFieldValue = trim((string) ($suratMasuk?->lampiran ?? '')) ?: '-';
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

        $disposisiSourceTitle = $disposisiSurat?->pembuat_label ?? '-';

        $documentFields = $documentPresentation['fields'] ?? [];
        $tujuanSuratDisplay = collect($documentFields['kepada'] ?? [])->filter()->values();
        $tembusanSuratDisplay = collect($documentFields['tembusan'] ?? [])->filter()->values();
        $isSuratKeluarSource = filled($suratMasuk?->surat_keluar_id) && $sk !== null;
        if ($isSuratKeluarSource) {
            $sk->loadMissing([
                'lampiranFile',
                'catatan.karyawan.jabatan',
                'tembusanKaryawan.jabatan',
                'penerima',
                'pembuat.jabatan',
                'penandatangan.jabatan',
                'penandatanganLain.jabatan',
                'pemeriksa.jabatan',
            ]);
        }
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
        $catatanSuratKeluar = $isSuratKeluarSource ? collect($sk->catatan ?? [])->values() : collect();
        $currentDisposisiDetails = collect($disposisiSurat?->detail ?? [])->values();
        $kepadaItems = $isDisposisiKeluarView
            ? $currentDisposisiDetails
                ->map(fn($currentDetail) => $currentDetail->kepada_label ?? '-')
                ->filter()
                ->unique()
                ->values()
                ->all()
            : array_values(
                array_filter([
                    $detail->kepada_label ?? null,
                ]),
            );
        $perintahItems = $isDisposisiKeluarView
            ? $currentDisposisiDetails
                ->flatMap(fn($currentDetail) => $currentDetail->perintahDisposisiItems())
                ->filter()
                ->unique()
                ->values()
                ->all()
            : $detail->perintahDisposisiItems();
        $perintahTembusanItems = collect($disposisiSurat?->tembusanDisposisiSuratMasuk ?? [])
            ->flatMap(fn($tembusanDisposisi): array => $tembusanDisposisi->perintahDisposisiItems())
            ->filter()
            ->unique()
            ->values()
            ->all();
        $urgensiDisposisiLabel = $disposisiSurat?->urgensiDisposisi?->nama_urgensi ?? '-';
    @endphp

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-md-4 col-sm-5">
                    <h4 class="mb-0">Detail Disposisi Keluar</h4>
                </div>
                <div class="col-md-8 col-sm-7">
                    <ol class="breadcrumb float-sm-right mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('surat.disposisi.keluar') }}">Disposisi Keluar</a></li>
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
                    <div class="disposisi-keluar-surface">
                        <div class="card-header card-header-bumn d-flex justify-content-between align-items-center w-100">
                            <div class="font-weight-bold d-flex align-items-center">
                                <i class="fas fa-folder-open mr-2" aria-hidden="true"></i>
                                <span>Ringkasan Disposisi</span>
                            </div>

                            @if ($canShowHistoryButton)
                                <button type="button" class="btn btn-success btn-sm" data-toggle="modal"
                                    data-target="#modalHistoryDisposisi">
                                    <i class="fas fa-search mr-1"></i> Riwayat Disposisi
                                </button>
                            @endif
                        </div>

                        <div class="disposisi-keluar-source">
                            <div class="disposisi-keluar-source-role">
                                {{ $disposisiSourceTitle !== '' ? $disposisiSourceTitle : '-' }}</div>


                            <div class="disposisi-keluar-source-date">{{ $tanggalDisposisi }}</div>

                            @if ($sk)
                                <div class="disposisi-keluar-source-actions">
                                    <a href="{{ route('kotakproses.suratkeluar.cetak', $sk->id_surat_keluar) }}"
                                        class="btn btn-success btn-sm" target="_blank" rel="noopener">
                                        <i class="fas fa-print mr-1"></i> Cetak Surat
                                    </a>
                                </div>
                            @endif
                        </div>

                        <div class="disposisi-keluar-divider"></div>

                        <div class="disposisi-keluar-body">
                            <div class="disposisi-summary">
                                <h4 class="disposisi-section-title">Ringkasan Distribusi Disposisi</h4>

                                <div class="disposisi-summary-group">
                                    <h5 class="disposisi-summary-group-title">Penerima Disposisi</h5>
                                    @php
                                        $displayDisposisiDetails = $currentDisposisiDetails->isNotEmpty() ? $currentDisposisiDetails : collect([$detail]);
                                    @endphp
                                    @forelse ($displayDisposisiDetails as $index => $recipientDetail)
                                        @php
                                            $recipientLabel = $recipientDetail->kepada_label
                                                ?: (new \App\Support\Surat\SuratDocumentPresenter())->assignmentDisplayLabel(
                                                    $recipientDetail->kepadaAssignment?->displayJabatanLabel() ?: $recipientDetail->kepada?->currentValidAssignment?->displayJabatanLabel(),
                                                    $recipientDetail->kepada_assignment_snapshot,
                                                    $recipientDetail->kepada_jabatan_snapshot ?: $recipientDetail->kepada?->jabatan?->nama_jabatan
                                                ) ?: '-';
                                            $recipientCommands = $recipientDetail->perintahDisposisiItems();
                                            $recipientNote = $recipientDetail->catatanDisposisiText();
                                            $recipientResponse = trim((string) ($recipientDetail->tanggapan ?? ''));
                                            $recipientStatus = in_array((string) $recipientDetail->status_detail, ['dibaca', 'selesai', 'didisposisi', 'sudah_disposisi'], true) && $recipientDetail->status_detail !== 'didisposisi'
                                                ? ['Selesai', 'is-success']
                                                : ($recipientDetail->status_detail === 'didisposisi'
                                                    ? ['Belum Dibaca', 'is-muted']
                                                    : [ucwords(str_replace(['_', '-'], ' ', (string) $recipientDetail->status_detail)), 'is-muted']);
                                        @endphp
                                        <div class="disposisi-recipient-item">
                                            <div class="disposisi-recipient-heading">
                                                <span class="disposisi-recipient-number">{{ $index + 1 }}</span>
                                                <div class="disposisi-recipient-label">{{ $recipientLabel }}</div>
                                            </div>
                                            <div class="disposisi-summary-row">
                                                <div class="disposisi-summary-label">Perintah Disposisi</div>
                                                <div class="disposisi-summary-value">
                                                    @if (!empty(array_filter($recipientCommands)))
                                                        <ol class="detail-list mb-0">
                                                            @foreach (array_filter($recipientCommands) as $recipientCommand)
                                                                <li>{{ $recipientCommand }}</li>
                                                            @endforeach
                                                        </ol>
                                                    @else
                                                        <span class="text-muted">Belum ada perintah disposisi.</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="disposisi-summary-row">
                                                <div class="disposisi-summary-label">Catatan</div>
                                                <div class="disposisi-summary-value">
                                                    {{ $recipientNote !== '' ? $recipientNote : '-' }}
                                                </div>
                                            </div>
                                            <div class="disposisi-summary-row">
                                                <div class="disposisi-summary-label">Tanggapan Disposisi</div>
                                                <div class="disposisi-summary-value">
                                                    @if ($recipientResponse !== '')
                                                        <div class="disposisi-response-box">{{ $recipientResponse }}</div>
                                                    @else
                                                        <span class="text-muted font-italic">Belum ada tanggapan disposisi.</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="disposisi-summary-row">
                                                <div class="disposisi-summary-label">Status Disposisi</div>
                                                <div class="disposisi-summary-value">
                                                    <span class="disposisi-status-text {{ $recipientStatus[1] }}">
                                                        {{ $recipientStatus[0] }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <span class="text-muted">Belum ada penerima disposisi.</span>
                                    @endforelse
                                </div>

                                @php
                                    $tembusanSuratList = collect($disposisiSurat?->tembusanDisposisiSuratMasuk ?? []);
                                @endphp
                                @if ($tembusanSuratList->isNotEmpty())
                                    <div class="disposisi-summary-group">
                                        <h5 class="disposisi-summary-group-title">Tembusan Disposisi</h5>
                                        @foreach ($tembusanSuratList as $index => $tembusanDisposisi)
                                            @php
                                                $tembusanLabel = $tembusanDisposisi->assignment_label
                                                    ?: (new \App\Support\Surat\SuratDocumentPresenter())->assignmentDisplayLabel(
                                                        $tembusanDisposisi->assignment?->displayJabatanLabel() ?: $tembusanDisposisi->karyawan?->currentValidAssignment?->displayJabatanLabel(),
                                                        $tembusanDisposisi->assignment_snapshot,
                                                        $tembusanDisposisi->jabatan_snapshot ?: $tembusanDisposisi->karyawan?->jabatan?->nama_jabatan
                                                    ) ?: '-';
                                                $tembusanCommands = $tembusanDisposisi->perintahDisposisiItems();
                                            @endphp
                                            <div class="disposisi-recipient-item disposisi-tembusan-item">
                                                <div class="disposisi-recipient-heading">
                                                    <span class="disposisi-recipient-number">{{ $index + 1 }}</span>
                                                    <div class="disposisi-recipient-label">{{ $tembusanLabel }}</div>
                                                </div>
                                                <div class="disposisi-summary-row">
                                                    <div class="disposisi-summary-label">Perintah Disposisi</div>
                                                    <div class="disposisi-summary-value">
                                                        @if (!empty(array_filter($tembusanCommands)))
                                                            <ol class="detail-list mb-0">
                                                                @foreach (array_filter($tembusanCommands) as $tembusanCommand)
                                                                    <li>{{ $tembusanCommand }}</li>
                                                                @endforeach
                                                            </ol>
                                                        @else
                                                            <span class="text-muted">Belum ada perintah disposisi.</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="disposisi-detail-list">
                                <div class="row detail-info-row">
                                    <div class="col-md-4 detail-info-label">Urgensi Disposisi</div>
                                    <div class="col-md-8">{{ $urgensiDisposisiLabel }}</div>
                                </div>
                                <div class="row detail-info-row">
                                    <div class="col-md-4 detail-info-label">Tanggal Disposisi Keluar</div>
                                    <div class="col-md-8">{{ $tanggalDisposisiKeluar }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="disposisi-keluar-section">
                    @if ($isSuratKeluarSource)
                        <div class="card suratkeluar-detail-shell">
                            <div class="card-header card-header-bumn d-flex align-items-center">
                                <h3 class="card-title mb-0 flex-grow-1">Detail Disposisi Keluar</h3>
                            </div>
                            <div class="card-body">
                                <ul class="nav nav-tabs suratkeluar-detail-tabs" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" data-toggle="tab" href="#disposisi-keluar-info" role="tab">Informasi Surat</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-toggle="tab" href="#disposisi-keluar-isi" role="tab">Isi Surat</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-toggle="tab" href="#disposisi-keluar-catatan" role="tab">Catatan Surat</a>
                                    </li>
                                </ul>

                                <div class="tab-content suratkeluar-detail-tab-content">
                                    <div class="tab-pane fade show active" id="disposisi-keluar-info" role="tabpanel">
                                        <div class="card suratkeluar-tab-card surat-detail-info-card">
                                            <div class="card-header suratkeluar-detail-card-header">Informasi Surat</div>
                                            <div class="card-body p-0">
                                                <div class="row surat-info-row border-bottom px-4">
                                                    <div class="col-md-3 font-weight-bold surat-info-label">Nomor Agenda</div>
                                                    <div class="col-md-9">{{ $suratMasuk?->nomor_agenda ?? '-' }}</div>
                                                </div>
                                                <div class="row surat-info-row border-bottom px-4">
                                                    <div class="col-md-3 font-weight-bold surat-info-label">Nomor Surat</div>
                                                    <div class="col-md-9">{{ $suratMasuk?->nomor_surat ?? '-' }}</div>
                                                </div>
                                                <div class="row surat-info-row border-bottom px-4">
                                                    <div class="col-md-3 font-weight-bold surat-info-label">Tanggal Surat</div>
                                                    <div class="col-md-9">{{ $suratMasuk?->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                                                </div>
                                                <div class="row surat-info-row border-bottom px-4">
                                                    <div class="col-md-3 font-weight-bold surat-info-label">Tanggal Surat Masuk</div>
                                                    <div class="col-md-9">{{ $suratMasuk?->tanggal_diterima?->format('d-m-Y') ?? '-' }}</div>
                                                </div>
                                                <div class="row surat-info-row border-bottom px-4">
                                                    <div class="col-md-3 font-weight-bold surat-info-label">Dari</div>
                                                    <div class="col-md-9">{{ $suratMasuk?->pengirim ?? '-' }}</div>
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
                                                <div class="row surat-info-row border-bottom px-4">
                                                    <div class="col-md-3 font-weight-bold surat-info-label">Perihal</div>
                                                    <div class="col-md-9">{{ $suratMasuk?->perihal ?? '-' }}</div>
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
                                                    <div class="col-md-3 font-weight-bold surat-info-label">Disposisi Pengirim</div>
                                                    <div class="col-md-9">
                                                        <span class="disposisi-status-text {{ $statusInformasiSuratClass }}">{{ $statusInformasiSuratLabel }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="tab-pane fade" id="disposisi-keluar-isi" role="tabpanel">
                                        <div class="card suratkeluar-tab-card">
                                            <div class="card-header suratkeluar-detail-card-header">Isi Surat</div>
                                            <div class="card-body">
                                                @include('components.surat.paged-isi-surat', [
                                                    'isiSurat' => $sk->isi_surat,
                                                ])

                                                @include('components.surat.lampiran-surat', [
                                                    'lampiranItems' => $lampiranDisplayItems,
                                                    'lampiranJumlah' => $lampiranFieldValue,
                                                    'lampiranZipUrl' => $sk ? route('surat.keluar.lampiran.zip', $sk->id_surat_keluar) : ($suratMasuk ? route('surat.masuk.lampiran.zip', $suratMasuk->id_surat_masuk) : null),
                                                ])
                                            </div>
                                        </div>
                                    </div>

                                    <div class="tab-pane fade" id="disposisi-keluar-catatan" role="tabpanel">
                                        <div class="card suratkeluar-tab-card">
                                            <div class="card-header suratkeluar-detail-card-header d-flex justify-content-between align-items-center">
                                                <span>Catatan Surat</span>
                                            </div>
                                            <div class="card-body">
                                                @if (filled($sk->catatan_pemeriksa))
                                                    <div class="alert alert-warning border mb-3">
                                                        <div class="d-flex justify-content-between align-items-start">
                                                            <b>{{ $sk->pemeriksa?->jabatan?->nama_jabatan ?? 'Pemeriksa' }}</b>
                                                            <span class="badge badge-warning">Catatan Revisi</span>
                                                        </div>
                                                        <div class="mt-2">{!! nl2br(e($sk->catatan_pemeriksa)) !!}</div>
                                                    </div>
                                                @endif

                                                @forelse ($catatanSuratKeluar as $catatan)
                                                    <div class="alert alert-light border mb-3">
                                                        <div class="d-flex justify-content-between align-items-start">
                                                            <b>{{ $catatan->karyawan?->jabatan?->nama_jabatan ?? '-' }}</b>
                                                            <span class="badge badge-secondary">Catatan</span>
                                                        </div>
                                                        <small class="text-muted d-block">{{ $catatan->created_at?->format('d M Y H:i') }}</small>
                                                        <div class="mt-2">{!! nl2br(e($catatan->catatan)) !!}</div>
                                                    </div>
                                                @empty
                                                    @if (!filled($sk->catatan_pemeriksa))
                                                        <p class="text-muted text-center mb-0">Belum ada catatan surat.</p>
                                                    @endif
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <ul class="nav nav-tabs suratkeluar-detail-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-toggle="tab" href="#disposisi-keluar-external-info" role="tab">Informasi Surat</a>
                            </li>
                        </ul>
                        <div class="tab-content suratkeluar-detail-tab-content">
                            <div class="tab-pane fade show active" id="disposisi-keluar-external-info" role="tabpanel">
                        <div class="card-header card-header-bumn d-flex justify-content-between align-items-center w-100">
                            <div class="font-weight-bold d-flex align-items-center">
                                <i class="fas fa-envelope mr-2" aria-hidden="true"></i>
                                <span>Informasi Surat</span>
                            </div>
                        </div>
                        <div class="disposisi-keluar-surface disposisi-keluar-info-body">
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">Nomor Agenda</div>
                                <div class="col-md-9 disposisi-shared-value">{{ $suratMasuk?->nomor_agenda ?? '-' }}</div>
                            </div>
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">Nomor Surat</div>
                                <div class="col-md-9 disposisi-shared-value">{{ $suratMasuk?->nomor_surat ?? '-' }}</div>
                            </div>
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">Tanggal Surat</div>
                                <div class="col-md-9 disposisi-shared-value">
                                    {{ $suratMasuk?->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                            </div>
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">Tanggal Surat Masuk</div>
                                <div class="col-md-9 disposisi-shared-value">
                                    {{ $suratMasuk?->tanggal_diterima?->format('d-m-Y') ?? '-' }}</div>
                            </div>
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">Dari</div>
                                <div class="col-md-9 disposisi-shared-value">{{ $suratMasuk?->pengirim ?? '-' }}</div>
                            </div>
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">Kepada</div>
                                <div class="col-md-9 disposisi-shared-value">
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
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">Tembusan</div>
                                <div class="col-md-9 disposisi-shared-value">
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
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">Perihal</div>
                                <div class="col-md-9 disposisi-shared-value">{{ $suratMasuk?->perihal ?? '-' }}</div>
                            </div>
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">Jumlah Lampiran</div>
                                <div class="col-md-9 disposisi-shared-value">{{ $lampiranFieldValue }}</div>
                            </div>
                            <div class="row disposisi-shared-row">
                                <div class="col-md-3 disposisi-shared-label">File Lampiran</div>
                                <div class="col-md-9 disposisi-shared-value">
                                    @if ($lampiranFiles->isEmpty())
                                        -
                                    @else
                                        <ul class="disposisi-shared-list disposisi-file-list">
                                            @foreach ($lampiranFiles as $lampiran)
                                                @php
                                                    $fileLabel =
                                                        $lampiran->nama_file ?? basename((string) $lampiran->path_file);
                                                    $fileIconClass = $fileIconClassForName($fileLabel);
                                                    $fileUrl = \App\Services\StoragePathService::resolvePublicUrl(
                                                        $lampiran->path_file,
                                                    );
                                                @endphp
                                                <li>
                                                    @if ($fileUrl)
                                                        <a href="{{ $fileUrl }}" target="_blank"
                                                            rel="noopener"><i class="{{ $fileIconClass }} mr-1" aria-hidden="true"></i>{{ $fileLabel }}</a>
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
                                <div class="col-md-3 disposisi-shared-label">Status Disposisi Pengirim</div>
                                <div class="col-md-9 disposisi-shared-value">
                                    <span class="disposisi-shared-status {{ $statusInformasiSuratClass }}">
                                        {{ $statusInformasiSuratLabel }}
                                    </span>
                                </div>
                            </div>
                        </div>
                            </div>
                        </div>
                    @endif
                </div>
            @else
                <div class="card">
                    <div class="card-body disposisi-card-body">
                        <div class="disposisi-card-titlebar">
                            <h5 class="disposisi-card-title">Disposisi</h5>
                            @if ($historyDetails->isNotEmpty())
                                <div class="disposisi-top-action">
                                    <button type="button" class="btn btn-success btn-sm" data-toggle="modal"
                                        data-target="#modalHistoryDisposisi">
                                        <i class="fas fa-search mr-1"></i> Riwayat Disposisi
                                    </button>
                                </div>
                            @else
                                <div></div>
                            @endif
                            <div></div>
                        </div>

                        <hr class="disposisi-divider">

                        <div class="disposisi-source">
                            <div class="disposisi-source-title">
                                {{ $disposisiSourceTitle !== '' ? $disposisiSourceTitle : '-' }}</div>
                            <div class="disposisi-source-date">{{ $tanggalDisposisi }}</div>
                        </div>

                        <hr class="disposisi-divider">

                        <div class="disposisi-detail-list">
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Kepada</div>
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
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Perintah Disposisi</div>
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
                                <div class="col-md-4 detail-info-label">Urgensi Disposisi</div>
                                <div class="col-md-8">{{ $urgensiDisposisiLabel }}</div>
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
                                    @if ($tanggapanDisposisi !== '')
                                        {{ $tanggapanDisposisi }}
                                    @else
                                        &nbsp;
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-navy text-white">
                        <span>Informasi Surat</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Nomor Agenda</div>
                            <div class="col-md-9">{{ $suratMasuk?->nomor_agenda ?? '-' }}</div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Nomor Surat</div>
                            <div class="col-md-9">{{ $suratMasuk?->nomor_surat ?? '-' }}</div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Tanggal Surat</div>
                            <div class="col-md-9">{{ $suratMasuk?->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Tanggal Surat Masuk</div>
                            <div class="col-md-9">{{ $suratMasuk?->tanggal_diterima?->format('d-m-Y') ?? '-' }}</div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Dari</div>
                            <div class="col-md-9">{{ $suratMasuk?->pengirim ?? '-' }}</div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Kepada</div>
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
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Tembusan</div>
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
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Perihal</div>
                            <div class="col-md-9">{{ $suratMasuk?->perihal ?? '-' }}</div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Jumlah Lampiran</div>
                            <div class="col-md-9">{{ $lampiranFieldValue }}</div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">File Lampiran</div>
                            <div class="col-md-9">
                                @if ($lampiranFiles->isEmpty())
                                    <span class="text-muted">-</span>
                                @else
                                    <ul class="detail-list disposisi-file-list mb-0">
                                        @foreach ($lampiranFiles as $lampiran)
                                            @php
                                                $fileLabel =
                                                    $lampiran->nama_file ?? basename((string) $lampiran->path_file);
                                                $fileIconClass = $fileIconClassForName($fileLabel);
                                                $fileUrl = \App\Services\StoragePathService::resolvePublicUrl(
                                                    $lampiran->path_file,
                                                );
                                            @endphp
                                            <li>
                                                @if ($fileUrl)
                                                    <a href="{{ $fileUrl }}" target="_blank"
                                                        rel="noopener"><i class="{{ $fileIconClass }} mr-1" aria-hidden="true"></i>{{ $fileLabel }}</a>
                                                @else
                                                    <i class="{{ $fileIconClass }} mr-1" aria-hidden="true"></i>{{ $fileLabel }}
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Status Disposisi Pengirim</div>
                            <div class="col-md-9">
                                <span
                                    class="disposisi-status-text {{ $statusInformasiSuratClass }}">{{ $statusInformasiSuratLabel }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($canShowHistoryButton)
                @include('surat.disposisi.modals.modal-history-disposisi')
            @endif
        </div>
    </section>
@endsection

@push('scripts')
@endpush
