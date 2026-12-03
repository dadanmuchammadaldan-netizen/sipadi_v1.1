@extends('layouts.app')

@section('title', 'Detail Disposisi Masuk')

@push('styles')
<style>
    .disposisi-keluar-section {
        margin-bottom: 24px;
    }

    .disposisi-detail-page {
        padding-bottom: 3rem;
    }

    .disposisi-detail-page > .container-fluid {
        padding-bottom: 3rem;
    }

    .disposisi-detail-page .card {
        position: relative;
        z-index: 2;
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

    .disposisi-keluar-source-role,
    .disposisi-keluar-source-name {
        font-size: 15px;
        font-weight: 600;
        line-height: 1.6;
        color: #6f8197;
    }

    .disposisi-keluar-source-date {
        margin-top: 4px;
        font-size: 14px;
        font-style: italic;
        font-weight: 700;
        color: #7f90a6;
    }

    .disposisi-keluar-body {
        padding: 18px 32px 26px;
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
        padding: 1.35rem 1.55rem 1.55rem;
    }

    .disposisi-page-actions {
        display: flex;
        justify-content: flex-start;
        margin-bottom: 1rem;
    }

    .disposisi-detail-toolbar {
        display: flex;
        justify-content: flex-end;
        margin-top: 1rem;
    }

    .disposisi-info-source {
        margin-bottom: 0;
        color: #5f6f85;
        line-height: 1.7;
    }

    .disposisi-info-title {
        font-size: 15px;
        font-weight: 600;
        color: #212529;
    }

    .disposisi-info-date {
        font-size: 14px;
        font-style: italic;
        color: #212529;
    }

    .disposisi-divider {
        margin: 18px 0;
        border-top: 1px solid #d9dde3;
    }

    .disposisi-masuk-hero {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        padding: 1rem 1.1rem;
        border: 1px solid #e1ebf5;
        border-radius: 0.85rem;
        background: linear-gradient(135deg, #f8fbff 0%, #ffffff 100%);
    }

    .disposisi-masuk-hero-left {
        display: flex;
        align-items: flex-start;
        gap: 0.85rem;
        min-width: 0;
    }

    .disposisi-masuk-hero-icon {
        width: 42px;
        height: 42px;
        border-radius: 0.7rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #eaf4ff;
        color: #0067ac;
        flex: 0 0 auto;
    }

    .disposisi-masuk-hero-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.5rem;
        flex-wrap: wrap;
        flex: 0 0 auto;
    }

    .disposisi-masuk-hero-actions .btn {
        white-space: nowrap;
    }

    .disposisi-masuk-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        border-radius: 999px;
        background: #ecfdf3;
        padding: 0.35rem 0.75rem;
        font-size: 0.84rem;
        font-weight: 700;
        color: #1f9d2f;
        white-space: nowrap;
    }

    .disposisi-masuk-status-pill.is-muted {
        background: #f1f5f9;
        color: #64748b;
    }

    .disposisi-masuk-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.85rem;
    }

    .disposisi-masuk-info-item {
        border: 1px solid #edf1f5;
        border-radius: 0.7rem;
        background: #ffffff;
        padding: 0.9rem 1rem;
    }

    .disposisi-masuk-info-item.is-full {
        grid-column: 1 / -1;
    }

    .disposisi-masuk-info-item.is-recipients {
        grid-column: 1 / -1;
    }

    .disposisi-masuk-info-label {
        display: block;
        margin-bottom: 0.4rem;
        color: #111827;
        font-size: 0.82rem;
        font-weight: 700;
    }

    .disposisi-masuk-info-value {
        color: #1f2937;
        line-height: 1.55;
    }

    .disposisi-recipient-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 0.65rem;
        margin: 0;
        padding: 0;
        list-style: none;
        counter-reset: disposisi-recipient;
    }

    .disposisi-recipient-grid > li {
        counter-increment: disposisi-recipient;
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        gap: 0.55rem;
        align-items: flex-start;
        border: 1px solid #edf1f5;
        border-radius: 0.65rem;
        background: #f8fbff;
        padding: 0.75rem 0.85rem;
        min-width: 0;
    }

    .disposisi-recipient-grid > li::before {
        content: counter(disposisi-recipient);
        width: 1.45rem;
        height: 1.45rem;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #eaf4ff;
        color: #0067ac;
        font-size: 0.78rem;
        font-weight: 700;
        flex: 0 0 auto;
        margin-top: 0.05rem;
    }

    .disposisi-recipient-grid .recipient-label {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .recipient-command-list {
        margin: 0.45rem 0 0;
        padding-left: 1.15rem;
        color: #526277;
        font-size: 0.9rem;
    }

    .recipient-command-list li+li {
        margin-top: 0.25rem;
    }

    .recipient-urgency-label {
        margin-top: 0.45rem;
        color: #0067ac;
        font-size: 0.82rem;
        font-weight: 700;
    }

    .disposisi-masuk-response-card {
        margin-top: 0.95rem;
        border: 1px solid #e1ebf5;
        border-radius: 0.8rem;
        background: #fbfdff;
        padding: 1rem;
    }

    .disposisi-masuk-response-title {
        display: block;
        margin-bottom: 0.65rem;
        color: #1f2937;
        font-weight: 700;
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

    .disposisi-status-text {
        font-weight: 600;
    }

    .disposisi-status-text.is-success {
        color: #28a745;
    }

    .disposisi-status-text.is-muted {
        color: #6c757d;
    }

    .disposisi-response-box {
        border: 1px solid #d8e3ee;
        border-radius: 10px;
        background: linear-gradient(180deg, #ffffff 0%, #f7fbff 100%);
        padding: 14px 16px;
        color: #5f6f85;
        line-height: 1.7;
        box-shadow: inset 0 0 0 1px rgba(0, 103, 172, 0.03);
    }

    .disposisi-response-meta {
        margin-top: 8px;
        font-size: 0.85rem;
        color: #7a8aa0;
    }

    .disposisi-response-actions {
        margin-top: 12px;
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .disposisi-surat-tab-card .suratkeluar-paged-scroll {
        height: 52vh;
        min-height: 420px;
        max-height: 640px;
    }

    @media (max-width: 767.98px) {
        .disposisi-masuk-hero {
            flex-direction: column;
        }

        .disposisi-masuk-hero-actions {
            width: 100%;
            justify-content: flex-start;
        }

        .disposisi-masuk-info-grid {
            grid-template-columns: 1fr;
        }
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
        border-color: #dfe5ec #dfe5ec #dfe5ec;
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

    .suratmasuk-tab-card + .suratmasuk-tab-card {
        margin-top: 1rem;
    }

    .suratmasuk-tab-card-header {
        background-color: #0067ac;
        color: #ffffff;
        font-weight: 600;
        padding: 0.75rem 1.25rem;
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

    .lampiran-preview-frame {
        width: 100%;
        min-height: 75vh;
        border: 1px solid #dfe5ec;
        border-radius: 0.5rem;
        background: #f8fafc;
    }

    @media (max-width: 767.98px) {
        .disposisi-card-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .disposisi-page-actions,
        .disposisi-detail-toolbar {
            justify-content: flex-start;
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
$isDisposisiKeluarView = false;
$detailPageLabel = $isDisposisiKeluarView ? 'Detail Disposisi Keluar' : 'Detail Disposisi Masuk';
$historyDetails = collect($historyDetails ?? []);
if ($suratMasuk) {
    $suratMasuk->loadMissing([
        'disposisiSuratMasuk.pembuat.jabatan',
        'disposisiSuratMasuk.detail.kepada.jabatan',
        'disposisiSuratMasuk.detail.perintah',
    ]);

    if ($historyDetails->isEmpty()) {
        foreach ($suratMasuk->disposisiSuratMasuk ?? [] as $disposisi) {
            if ($disposisi->relationLoaded('detail') && $disposisi->detail) {
                $historyDetails = $historyDetails->merge($disposisi->detail);
            }
        }
    }

    $historyDetails = $historyDetails->sortBy(function ($historyDetail) {
        $tanggal = $historyDetail->tanggal?->format('Y-m-d') ?? '0000-00-00';
        $createdAt = $historyDetail->created_at?->format('Y-m-d H:i:s') ?? '0000-00-00 00:00:00';

        return $tanggal . ' ' . $createdAt;
    })->values();
}
$canShowHistoryButton = $isDisposisiKeluarView || $historyDetails->isNotEmpty();
$sudahMembuatDisposisiLanjutan = (bool) ($detail->getAttribute('sudah_membuat_disposisi_lanjutan') ?? false);
$hasTanggapan = filled($detail->tanggapan) || filled($detail->ditanggapi_pada);
$sudahDitindaklanjuti = (bool) ($detail->getAttribute('sudah_ditindaklanjuti') ?? ($sudahMembuatDisposisiLanjutan || $hasTanggapan));
$canCreateDisposisiButton = !$isDisposisiKeluarView
&& ($canCreateDisposisiSurat ?? false)
&& $suratMasuk
&& !$sudahMembuatDisposisiLanjutan;
$hasAvailableKepada = $hasAvailableKepada ?? false;
$statusDisposisiLabel = $sudahDitindaklanjuti
? 'Sudah Disposisi / Tindak Lanjut'
: 'Belum Disposisi / Tindak Lanjut';
$statusDisposisiClass = $sudahDitindaklanjuti ? 'is-success' : 'is-muted';
$statusLihatLabel = $detail->status_detail === 'didisposisi' ? 'Belum dilihat' : 'Sudah dilihat';
$statusSuratLabel = $suratMasuk?->dilihat_tujuan_at ? 'Sudah dilihat' : 'Belum dilihat';
$statusSuratClass = $suratMasuk?->dilihat_tujuan_at ? 'is-success' : 'is-muted';
$statusInformasiSuratLabel = $isDisposisiKeluarView ? $statusDisposisiLabel : $statusSuratLabel;
$statusInformasiSuratClass = $isDisposisiKeluarView ? $statusDisposisiClass : $statusSuratClass;
$tanggalDisposisi =
$detail->created_at?->format('d-m-Y H:i \W\I\B')
?? $disposisiSurat?->created_at?->format('d-m-Y H:i \W\I\B')
?? $disposisiSurat?->tanggal_mulai?->format('d-m-Y')
?? ($detail->tanggal?->format('d-m-Y') ?? '-');
$tanggalDisposisiMasuk =
$detail->created_at?->format('d-m-Y H:i \W\I\B')
?? $disposisiSurat?->created_at?->format('d-m-Y H:i \W\I\B')
?? ($detail->tanggal?->format('d-m-Y') ?? '-');
$tanggalDisposisiKeluar =
$detail->tanggal?->format('d-m-Y') ?? ($disposisiSurat?->tanggal_mulai?->format('d-m-Y') ?? '-');
$tanggapanDisposisi = trim((string) ($detail->getAttribute('tanggapan') ?? ''));
$keteranganDisposisi = trim((string) ($detail->getAttribute('keterangan') ?? ''));
$penerimaTembusanDisposisi = trim((string) ($detail->getAttribute('penerima_tembusan_disposisi') ?? ''));
$tanggapanTembusanDisposisi = trim((string) ($detail->getAttribute('tanggapan_tembusan_disposisi') ?? ''));
$isDetailRecipient =
    $isDetailRecipient ??
    ((int) ($detail->kepada_assignment_id ?? 0) === (int) ($currentUser?->current_assignment_id ?? 0));
$canFillTanggapan = !$isDisposisiKeluarView && $isDetailRecipient;
$lampiranFiles = $suratMasuk?->lampiranFile ?? collect();
$assignmentPresenter = new \App\Support\Surat\SuratDocumentPresenter();

$disposisiSourceTitle = $assignmentPresenter->assignmentDisplayLabel(
    null,
    $disposisiSurat?->assignment_snapshot,
    (string) ($disposisiSurat?->pembuat_jabatan_snapshot ?? $disposisiSurat?->pembuat?->jabatan?->nama_jabatan ?? '')
) ?? '-';
$kepadaItems = array_values(
array_filter([
$assignmentPresenter->assignmentDisplayLabel(
    null,
    $detail->kepada_assignment_snapshot,
    (string) ($detail->kepada_jabatan_snapshot ?? $detail->kepada?->jabatan?->nama_jabatan ?? '')
) ?? '-',
]),
);
$kepadaDetailItems = ($disposisiSurat?->detail ?? collect())
    ->map(function ($recipientDetail) use ($assignmentPresenter): array {
        return [
            'label' => $assignmentPresenter->assignmentDisplayLabel(
                null,
                $recipientDetail->kepada_assignment_snapshot,
                (string) ($recipientDetail->kepada_jabatan_snapshot ?? $recipientDetail->kepada?->jabatan?->nama_jabatan ?? '')
            ) ?? '-',
            'commands' => $recipientDetail->perintahDisposisiItems(),
            'urgency' => trim((string) (
                data_get($recipientDetail->catatanPayload(), 'urgency_label')
                ?: $recipientDetail->disposisiSuratMasuk?->urgensiDisposisi?->nama_urgensi
                ?: '-'
            )),
        ];
    })
    ->filter(fn(array $item): bool => $item['label'] !== '' && $item['label'] !== '-')
    ->values()
    ->all();
$tembusanDisposisiItems = ($disposisiSurat?->tembusanDisposisiSuratMasuk ?? collect())
    ->map(fn($tembusan): string => trim((string) (
        $tembusan->assignment_label
            ?? $assignmentPresenter->assignmentDisplayLabel(
                null,
                $tembusan->assignment_snapshot,
                (string) ($tembusan->jabatan_snapshot ?? '')
            )
            ?? ''
    )))
    ->filter(fn(string $label): bool => $label !== '' && $label !== '-')
    ->unique()
    ->values()
    ->all();
$perintahTembusanItems = ($disposisiSurat?->tembusanDisposisiSuratMasuk ?? collect())
    ->flatMap(fn($tembusan): array => $tembusan->perintahDisposisiItems())
    ->filter()
    ->unique()
    ->values()
    ->all();
$perintahItems = $isDisposisiKeluarView
? $historyDetails
->flatMap(fn($historyDetail) => $historyDetail->perintahDisposisiItems())
->filter()
->unique()
->values()
->all()
: $detail->perintahDisposisiItems();
$urgensiDisposisiLabel = $disposisiSurat?->urgensiDisposisi?->nama_urgensi ?? '-';

$tujuanSuratDisplay = $assignmentPresenter->assignmentDisplayLabel(
    null,
    $suratMasuk?->tujuan_assignment_snapshot,
    (string) ($suratMasuk?->tujuan_display_label ?? $suratMasuk?->tujuan_jabatan_snapshot ?? $suratMasuk?->tujuan?->jabatan?->nama_jabatan ?? '')
) ?? '-';
$dariSuratDisplay = trim((string) (data_get($documentPresentation, 'fields.dari') ?? ''))
    ?: trim((string) ($suratMasuk?->pengirim ?? ''))
    ?: '-';

$isInternal = ($documentPresentation['source_type'] ?? null)
    === \App\Support\Surat\DocumentSourceType::INTERNAL;
$asalSuratMasuk = (string) ($suratMasuk?->asal ?? '');
$isRekamSuratMasuk = $asalSuratMasuk === \App\Models\SuratMasuk::ASAL_REKAM_SURAT_MASUK
|| $asalSuratMasuk === 'rekam_surat_masuk'
|| (
    blank($suratMasuk?->asal ?? null)
    && blank($suratMasuk?->surat_keluar_id ?? null)
);
$sk = $suratMasuk?->suratKeluar;
$st = $suratMasuk?->suratTugas;
$isSuratTugas = $st !== null
    && ((string) ($suratMasuk?->asal ?? '') === \App\Models\SuratMasuk::ASAL_SURAT_TUGAS
        || filled($suratMasuk?->surat_tugas_id));
$isSuratKeluarSource = filled($suratMasuk?->surat_keluar_id)
    || $sk !== null
    || $asalSuratMasuk === \App\Models\SuratMasuk::ASAL_SURAT_KELUAR
    || $asalSuratMasuk === 'surat_keluar';

$tembusanSuratDisplay = collect(data_get($documentPresentation, 'fields.tembusan', []))
    ->map(static fn($label): string => trim((string) $label))
    ->filter(static fn(string $label): bool => $label !== '' && $label !== '-')
    ->implode("\n");

if ($tembusanSuratDisplay === '') {
    if ($isSuratKeluarSource && $sk && $sk->tembusanSuratKeluar->isNotEmpty()) {
        $tembusanSuratDisplay = $sk->tembusanSuratKeluar
            ->map(fn($tembusan): string => trim((string) ($assignmentPresenter->assignmentDisplayLabel(
                null,
                $tembusan->assignment_snapshot,
                (string) ($tembusan->jabatan_snapshot ?? '')
            ) ?? '')))
            ->filter(static fn(string $label): bool => $label !== '' && $label !== '-')
            ->implode("\n");
    } elseif ($suratMasuk?->tembusanSuratMasuk?->isNotEmpty()) {
        $tembusanSuratDisplay = $suratMasuk->tembusanSuratMasuk
            ->map(fn($tembusan): string => trim((string) ($assignmentPresenter->assignmentDisplayLabel(
                null,
                $tembusan->assignment_snapshot,
                (string) ($tembusan->jabatan_snapshot ?? '')
            ) ?? '')))
            ->filter(static fn(string $label): bool => $label !== '' && $label !== '-')
            ->implode("\n");
    }
}

if (empty(trim((string)$tembusanSuratDisplay))) {
$tembusanSuratDisplay = '-';
}

$suratDariItems = collect([data_get($documentPresentation, 'fields.dari') ?: $dariSuratDisplay])
    ->map(static fn($label): string => trim((string) $label))
    ->filter(static fn(string $label): bool => $label !== '' && $label !== '-')
    ->values();
$suratKepadaItems = collect(data_get($documentPresentation, 'fields.kepada', []))
    ->map(static fn($label): string => trim((string) $label))
    ->filter(static fn(string $label): bool => $label !== '' && $label !== '-')
    ->values();

if ($suratKepadaItems->isEmpty() && $tujuanSuratDisplay !== '-') {
    $suratKepadaItems = collect([$tujuanSuratDisplay]);
}

$suratTembusanItems = collect(preg_split('/\R+/', (string) $tembusanSuratDisplay) ?: [])
    ->map(static fn($label): string => trim((string) $label))
    ->filter(static fn(string $label): bool => $label !== '' && $label !== '-')
    ->values();
$suratTugasLampiranFiles = collect();
if ($isSuratTugas && $st) {
    $lampiranDirectories = [
        \App\Services\StoragePathService::targetSuratTugasAttachmentDirectory((int) $st->id_surat_tugas),
        \App\Services\StoragePathService::legacySuratTugasAttachmentDirectory((int) $st->id_surat_tugas),
    ];

    foreach (array_unique($lampiranDirectories) as $lampiranDirectory) {
        if (! \Illuminate\Support\Facades\Storage::disk('public')->exists($lampiranDirectory)) {
            continue;
        }

        foreach (\Illuminate\Support\Facades\Storage::disk('public')->files($lampiranDirectory) as $lampiranPath) {
            $suratTugasLampiranFiles->push([
                'label' => basename($lampiranPath),
                'url' => route('kotakproses.suratmasuk.surat-tugas-lampiran', [
                    'suratMasuk' => $suratMasuk->id_surat_masuk,
                    'filename' => basename($lampiranPath),
                ]),
            ]);
        }
    }

    $suratTugasLampiranFiles = $suratTugasLampiranFiles
        ->unique('label')
        ->values();
}
$suratTugasPemeriksaItems = $st
    ? $st->pemeriksaRelasi
        ->sortBy('urutan')
        ->map(static fn ($pemeriksa): string =>
            $pemeriksa->assignment?->displayJabatanLabel()
            ?? $pemeriksa->karyawan?->jabatan?->nama_jabatan
            ?? $pemeriksa->karyawan?->nama_karyawan
            ?? '-'
        )
        ->filter()
        ->values()
    : collect();
$suratTugasPenandatangan = $st
    ? ($st->penandatanganAssignment?->displayJabatanLabel()
        ?? $st->penandatangan?->jabatan?->nama_jabatan
        ?? $st->penandatangan?->nama_karyawan
        ?? '-')
    : '-';

$lampiranFiles = collect();
if ($suratMasuk && $suratMasuk->lampiranFile) {
$lampiranFiles = $lampiranFiles->merge($suratMasuk->lampiranFile);
}
if ($isSuratKeluarSource && $sk && $sk->lampiranFile) {
$lampiranFiles = $lampiranFiles->merge($sk->lampiranFile);
}

$previewLampiranPertama = $lampiranFiles->first();
$previewLampiranLabel = $previewLampiranPertama
? ($previewLampiranPertama->nama_file ?? basename((string) $previewLampiranPertama->path_file))
: '';
$previewLampiranUrl = $previewLampiranPertama && $suratMasuk
? route('surat.masuk.lampiran.preview', [
    'suratMasuk' => $suratMasuk->id_surat_masuk,
    'lampiran' => $previewLampiranPertama->id,
])
: null;
$previewLampiranDownloadUrl = $previewLampiranUrl ? ($previewLampiranUrl . '?download=1') : null;
$previewLampiranExt = strtolower((string) pathinfo(
    (string) ($previewLampiranPertama->nama_file ?? $previewLampiranPertama->path_file ?? ''),
    PATHINFO_EXTENSION,
));
$isPreviewLampiranPdf = $previewLampiranExt === 'pdf';
$previewableLampiranExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'bmp'];
$previewLampiranItems = $lampiranFiles
    ->values()
    ->map(static function ($lampiran) use ($suratMasuk, $previewableLampiranExtensions): array {
        $label = $lampiran->nama_file ?? basename((string) $lampiran->path_file);
        $url = $suratMasuk
            ? route('surat.masuk.lampiran.preview', [
                'suratMasuk' => $suratMasuk->id_surat_masuk,
                'lampiran' => $lampiran->id,
            ])
            : null;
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
$renderedSuratKeluarIsi = $isSuratKeluarSource
    ? \App\Services\MemoHtmlSanitizer::optimizeForDisplay((string) ($sk->isi_surat ?? ''))
    : '';
$catatanPenerima = $isSuratKeluarSource
    ? collect($sk->catatan ?? [])
        ->filter(static fn ($catatan) => method_exists($catatan, 'isVisibleForPenerima') && $catatan->isVisibleForPenerima())
        ->values()
    : collect();
$formatLampiranBytes = static function (int $bytes): string {
    if ($bytes <= 0) {
        return '-';
    }

    $units = ['B', 'KB', 'MB', 'GB'];
    $value = (float) $bytes;
    $unitIndex = 0;

    while ($value >= 1024 && $unitIndex < count($units) - 1) {
        $value /= 1024;
        $unitIndex++;
    }

    $formatted = $unitIndex === 0
        ? (string) (int) $value
        : rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');

    return $formatted . ' ' . $units[$unitIndex];
};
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
        $lampiranDisplayItems = collect($sk?->lampiranFile ?? [])
            ->values()
            ->map(static function ($lampiran) use ($suratMasuk): array {
                $label = $lampiran->nama_file ?? basename((string) $lampiran->path_file);
                $previewUrl = filled($lampiran->path_file)
                    ? route('surat.masuk.lampiran.sk.preview', [
                        'suratMasuk' => $suratMasuk->id_surat_masuk,
                        'lampiranId' => $lampiran->id_lampiran_surat_keluar ?? $lampiran->id,
                    ])
                    : null;

                return [
                    'label' => $label,
                    'preview_url' => $previewUrl,
                    'download_url' => $previewUrl ? $previewUrl . '?download=1' : null,
                    'size_bytes' => (int) ($lampiran->ukuran_file ?? 0),
                ];
            })
            ->values();
    @endphp

<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-md-4 col-sm-5">
                <h4 class="mb-0">Detail Disposisi Masuk</h4>
            </div>
            <div class="col-md-8 col-sm-7">
                <ol class="breadcrumb float-sm-right mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('surat.disposisi.masuk') }}">Disposisi Masuk</a></li>
                    <li class="breadcrumb-item active">{{ $detailPageLabel }}</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content disposisi-detail-page">
    <div class="container-fluid">
        @if ($isDisposisiKeluarView)
        <div class="disposisi-keluar-section">
            <div class="disposisi-keluar-surface">
                <div class="card-header card-header-bumn d-flex justify-content-between align-items-center w-100">
                    <div class="font-weight-bold d-flex align-items-center">
                        <i class="fas fa-folder-open mr-2" aria-hidden="true"></i>
                        <span>Ringkasan Disposisi</span>
                    </div>

                    <div class="d-flex align-items-center">
                        @if ($canShowHistoryButton)
                        <button type="button" class="btn btn-success btn-sm mr-2" data-toggle="modal"
                            data-target="#modalHistoryDisposisi">
                            <i class="fas fa-search mr-1"></i> Riwayat Disposisi
                        </button>
                        @endif

                        @if ($canCreateDisposisiButton)
                            @if ($hasAvailableKepada)
                            <a href="{{ route('surat.disposisi.masuk.create', [
                                'suratMasuk' => $suratMasuk->id_surat_masuk,
                                'return_url' => url()->full(),
                            ]) }}"
                                class="btn btn-warning btn-sm">
                                <i class="fas fa-share-square mr-1"></i> Buat Disposisi
                            </a>
                            @else
                            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                data-target="#modalNoDisposisiTarget">
                                <i class="fas fa-share-square mr-1"></i> Buat Disposisi
                            </button>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="disposisi-keluar-source">
                    <div class="disposisi-keluar-source-role">
                        {{ $disposisiSourceTitle !== '' ? $disposisiSourceTitle : '-' }}
                    </div>

                    <div class="disposisi-keluar-source-date">{{ $tanggalDisposisi }}</div>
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
                        <div class="col-md-4 disposisi-keluar-label">Perintah Disposisi</div>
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
                        {{ $suratMasuk?->tanggal_surat?->format('d-m-Y') ?? '-' }}
                    </div>
                </div>
                <div class="row disposisi-shared-row">
                    <div class="col-md-3 disposisi-shared-label">Tanggal Surat Masuk</div>
                    <div class="col-md-9 disposisi-shared-value">
                        {{ $suratMasuk?->tanggal_diterima?->format('d-m-Y') ?? '-' }}
                    </div>
                </div>
                <div class="row disposisi-shared-row">
                    <div class="col-md-3 disposisi-shared-label">Dari</div>
                    <div class="col-md-9 disposisi-shared-value">{{ $dariSuratDisplay }}</div>
                </div>
                <div class="row disposisi-shared-row">
                    <div class="col-md-3 disposisi-shared-label">Kepada</div>
                    <div class="col-md-9 disposisi-shared-value">
                        @if ($suratKepadaItems->isEmpty())
                            -
                        @elseif ($suratKepadaItems->count() > 1)
                            <ol class="mb-0 pl-3">
                                @foreach ($suratKepadaItems as $kepada)
                                    <li>{{ $kepada }}</li>
                                @endforeach
                            </ol>
                        @else
                            {{ $suratKepadaItems->first() }}
                        @endif
                    </div>
                </div>
                <div class="row disposisi-shared-row">
                    <div class="col-md-3 disposisi-shared-label">Tembusan</div>
                    <div class="col-md-9 disposisi-shared-value">
                        @if ($suratTembusanItems->isEmpty())
                            -
                        @elseif ($suratTembusanItems->count() > 1)
                            <ol class="mb-0 pl-3">
                                @foreach ($suratTembusanItems as $tembusan)
                                    <li>{{ $tembusan }}</li>
                                @endforeach
                            </ol>
                        @else
                            {{ $suratTembusanItems->first() }}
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
                                @if (class_basename($lampiran) === 'SuratKeluarLampiran')
                                <a href="{{ route('surat.masuk.lampiran.sk.preview', [
                                                            'suratMasuk' => $suratMasuk->id_surat_masuk,
                                                            'lampiranId' => $lampiran->id,
                                                        ]) }}"><i class="{{ $fileIconClass }} mr-1" aria-hidden="true"></i>{{ $fileLabel }}</a>
                                @else
                                <a href="{{ route('surat.masuk.lampiran.preview', [
                                                            'suratMasuk' => $suratMasuk->id_surat_masuk,
                                                            'lampiran' => $lampiran->id,
                                                        ]) }}"><i class="{{ $fileIconClass }} mr-1" aria-hidden="true"></i>{{ $fileLabel }}</a>
                                @endif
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
        @else
        <div class="card {{ $isSuratKeluarSource ? 'suratkeluar-detail-shell' : '' }}">
            @if ($isSuratKeluarSource)
            <div class="card-header card-header-bumn d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0 flex-grow-1">Ringkasan Disposisi</h3>
                <div class="d-flex align-items-center">
                    @if ($canShowHistoryButton)
                    <button type="button" class="btn btn-success btn-sm mr-2" data-toggle="modal"
                        data-target="#modalHistoryDisposisi">
                        <i class="fas fa-search mr-1"></i> Riwayat Disposisi
                    </button>
                    @endif

                    @if ($canCreateDisposisiButton)
                        @if ($hasAvailableKepada)
                        <a href="{{ route('surat.disposisi.masuk.create', [
                            'suratMasuk' => $suratMasuk->id_surat_masuk,
                            'return_url' => url()->full(),
                        ]) }}"
                            class="btn btn-warning btn-sm">
                            <i class="fas fa-share-square mr-1"></i> Buat Disposisi
                        </a>
                        @else
                        <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                            data-target="#modalNoDisposisiTarget">
                            <i class="fas fa-share-square mr-1"></i> Buat Disposisi
                        </button>
                        @endif
                    @endif
                </div>
            </div>
            @else
            <div class="card-header card-header-bumn d-flex align-items-center justify-content-between">
                <h5 class="mb-0">Ringkasan Disposisi</h5>
                <div class="d-flex align-items-center">
                    @if ($historyDetails->isNotEmpty())
                    <button type="button" class="btn btn-success btn-sm mr-2" data-toggle="modal"
                        data-target="#modalHistoryDisposisi">
                        <i class="fas fa-search mr-1"></i> Riwayat Disposisi
                    </button>
                    @endif

                    @if ($canCreateDisposisiButton)
                        @if ($hasAvailableKepada)
                        <a href="{{ route('surat.disposisi.masuk.create', [
                            'suratMasuk' => $suratMasuk->id_surat_masuk,
                            'return_url' => url()->full(),
                        ]) }}"
                            class="btn btn-warning btn-sm mr-2">
                            <i class="fas fa-share-square mr-1"></i> Buat Disposisi
                        </a>
                        @else
                        <button type="button" class="btn btn-warning btn-sm mr-2" data-toggle="modal"
                            data-target="#modalNoDisposisiTarget">
                            <i class="fas fa-share-square mr-1"></i> Buat Disposisi
                        </button>
                        @endif
                    @endif

                    @if ($canFillTanggapan)
                    <button type="button" class="btn btn-light text-primary btn-sm btn-edit-tanggapan-top">
                        <i class="fas fa-edit mr-1"></i> {{ $tanggapanDisposisi !== '' ? 'Ubah Tanggapan' : 'Isi Tanggapan' }}
                    </button>
                    @endif
                </div>
            </div>
            @endif

            <div class="card-body disposisi-card-body">
                <div class="disposisi-masuk-hero">
                    <div class="disposisi-masuk-hero-left">
                        <span class="disposisi-masuk-hero-icon">
                            <i class="fas fa-share-square" aria-hidden="true"></i>
                        </span>
                        <div class="disposisi-info-source">
                            <div class="disposisi-info-title">
                                {{ $disposisiSourceTitle !== '' ? $disposisiSourceTitle : '-' }}
                            </div>
                            <div class="disposisi-info-date">{{ $tanggalDisposisi }}</div>
                            @if ($sk)
                            <div class="mt-2">
                                <a href="{{ route('kotakproses.suratkeluar.cetak', $sk->id_surat_keluar) }}"
                                    class="btn btn-success btn-sm" target="_blank" rel="noopener">
                                    <i class="fas fa-print mr-1"></i> Cetak Surat
                                </a>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <hr class="disposisi-divider">

                <div class="disposisi-masuk-info-grid">
                    <div class="disposisi-masuk-info-item is-recipients">
                        <span class="disposisi-masuk-info-label">Penerima Disposisi Masuk</span>
                        <div class="disposisi-masuk-info-value">
                            @if (!empty($kepadaDetailItems))
                            <ol class="disposisi-recipient-grid">
                                @foreach ($kepadaDetailItems as $kepadaDetailItem)
                                <li>
                                    <div class="recipient-label">
                                        <strong>{{ $kepadaDetailItem['label'] }}</strong>
                                        @if (!empty($kepadaDetailItem['commands']))
                                        <ol class="recipient-command-list">
                                            @foreach ($kepadaDetailItem['commands'] as $recipientCommand)
                                            <li>{{ $recipientCommand }}</li>
                                            @endforeach
                                        </ol>
                                        @endif
                                        @if ($kepadaDetailItem['urgency'] !== '-')
                                        <div class="recipient-urgency-label">
                                            Urgensi: {{ $kepadaDetailItem['urgency'] }}
                                        </div>
                                        @endif
                                    </div>
                                </li>
                                @endforeach
                            </ol>
                            @elseif (!empty($kepadaItems))
                            <ol class="disposisi-recipient-grid">
                                @foreach ($kepadaItems as $kepadaItem)
                                <li><span class="recipient-label">{{ $kepadaItem }}</span></li>
                                @endforeach
                            </ol>
                            @else
                            <span class="text-muted">-</span>
                            @endif
                        </div>
                    </div>
                    @if (!empty($tembusanDisposisiItems))
                    <div class="disposisi-masuk-info-item is-recipients">
                        <span class="disposisi-masuk-info-label">Penerima Tembusan Disposisi</span>
                        <div class="disposisi-masuk-info-value">
                            <ol class="disposisi-recipient-grid">
                                @foreach ($tembusanDisposisiItems as $tembusanDisposisiItem)
                                <li><span class="recipient-label">{{ $tembusanDisposisiItem }}</span></li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                    @endif
                    @if (!empty($perintahTembusanItems))
                    <div class="disposisi-masuk-info-item is-recipients">
                        <span class="disposisi-masuk-info-label">Perintah Tembusan Disposisi Masuk</span>
                        <div class="disposisi-masuk-info-value">
                            <ol class="detail-list mb-0">
                                @foreach ($perintahTembusanItems as $perintahTembusanItem)
                                <li>{{ $perintahTembusanItem }}</li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                    @endif
                    <div class="disposisi-masuk-info-item">
                        <span class="disposisi-masuk-info-label">Perintah Disposisi Masuk</span>
                        <div class="disposisi-masuk-info-value">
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
                    <div class="disposisi-masuk-info-item">
                        <span class="disposisi-masuk-info-label">Urgensi Disposisi</span>
                        <div class="disposisi-masuk-info-value">{{ $urgensiDisposisiLabel }}</div>
                    </div>
                    <div class="disposisi-masuk-info-item">
                        <span class="disposisi-masuk-info-label">Tanggal Disposisi Masuk</span>
                        <div class="disposisi-masuk-info-value">{{ $tanggalDisposisiMasuk }}</div>
                    </div>
                    <div class="disposisi-masuk-info-item">
                        <span class="disposisi-masuk-info-label">Status Tindak Lanjut Penerima</span>
                        <div class="disposisi-masuk-info-value">
                            <span class="disposisi-masuk-status-pill {{ $statusDisposisiClass === 'is-success' ? '' : 'is-muted' }}">
                                <i class="fas fa-circle" style="font-size:0.45rem;" aria-hidden="true"></i>
                                {{ $statusDisposisiLabel }}
                            </span>
                        </div>
                    </div>
                    <div class="disposisi-masuk-info-item is-full">
                        <span class="disposisi-masuk-info-label">Catatan</span>
                        <div class="disposisi-masuk-info-value">{{ $detail->catatanDisposisiText() !== '' ? $detail->catatanDisposisiText() : '-' }}</div>
                    </div>
                </div>

                <div class="disposisi-masuk-response-card" id="tanggapan-disposisi-card">
                    <span class="disposisi-masuk-response-title">Tanggapan Disposisi</span>
                            @if ($canFillTanggapan)
                                @php
                                    $hasExistingTanggapan = $tanggapanDisposisi !== '';
                                    $isEditMode = old('tanggapan') !== null || ! $hasExistingTanggapan;
                                    $tanggapanValue = old('tanggapan', $tanggapanDisposisi);
                                @endphp

                                <div class="disposisi-response-view" @if ($isEditMode) style="display:none;" @endif>
                                    <div class="disposisi-response-box">
                                        {{ $tanggapanDisposisi }}
                                    </div>
                                    @if ($detail->ditanggapi_pada)
                                        <div class="disposisi-response-meta">
                                            Diperbarui pada {{ $detail->ditanggapi_pada->format('d-m-Y H:i \W\I\B') }}
                                        </div>
                                    @endif
                                </div>

                                <div class="disposisi-response-form" @if (! $isEditMode) style="display:none;" @endif>
                                    <form method="POST"
                                        action="{{ route('surat.disposisi.masuk.tanggapan.store', $detail->id_disposisi_surat_detail) }}">
                                        @csrf
                                        @method('PATCH')

                                        <textarea name="tanggapan" class="form-control mb-2" rows="4" maxlength="2000"
                                            placeholder="Tulis tanggapan disposisi...">{{ $tanggapanValue }}</textarea>

                                        @error('tanggapan')
                                        <div class="text-danger small mb-2">{{ $message }}</div>
                                        @enderror

                                        <div class="disposisi-response-actions">
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <i class="fas fa-save mr-1"></i> {{ $hasExistingTanggapan ? 'Simpan Perubahan' : 'Simpan Tanggapan' }}
                                            </button>
                                            @if ($hasExistingTanggapan)
                                                <button type="button" class="btn btn-outline-secondary btn-sm btn-cancel-tanggapan">
                                                    Batal
                                                </button>
                                            @endif
                                        </div>
                                    </form>
                                </div>
                            @elseif ($tanggapanDisposisi !== '')
                            <div class="disposisi-response-box">{{ $tanggapanDisposisi }}</div>
                            @if ($detail->ditanggapi_pada)
                                <div class="disposisi-response-meta">
                                    Diperbarui pada {{ $detail->ditanggapi_pada->format('d-m-Y H:i \W\I\B') }}
                                </div>
                            @endif
                            @else
                            &nbsp;
                            @endif
                </div>

            </div>
        </div>

        @if ($isSuratTugas && $st)
        <div class="card suratkeluar-detail-shell">
            <div class="card-header card-header-bumn d-flex align-items-center">
                <h3 class="card-title mb-0 flex-grow-1">Dokumen Surat Tugas</h3>
            </div>
            <div class="card-body">
                <ul class="nav nav-tabs suratkeluar-detail-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#disposisi-st-info" role="tab">Informasi Surat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#disposisi-st-isi" role="tab">Isi Surat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#disposisi-st-catatan" role="tab">Catatan Surat</a>
                    </li>
                </ul>

                <div class="tab-content suratkeluar-detail-tab-content">
                    <div class="tab-pane fade show active" id="disposisi-st-info" role="tabpanel">
                        <div class="card suratkeluar-tab-card surat-detail-info-card">
                            <div class="card-header suratkeluar-detail-card-header">Informasi Surat</div>
                            <div class="card-body p-0">
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Nomor Surat</div>
                                    <div class="col-md-9">{{ $st->nomor_surat ?: ($suratMasuk?->nomor_surat ?: '-') }}</div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Tanggal Surat</div>
                                    <div class="col-md-9">{{ $st->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Tanggal Surat Masuk</div>
                                    <div class="col-md-9">{{ $suratMasuk?->tanggal_diterima?->format('d-m-Y') ?? '-' }}</div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Dari</div>
                                    <div class="col-md-9">{{ data_get($documentPresentation, 'fields.dari') ?? $dariSuratDisplay }}</div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Perihal</div>
                                    <div class="col-md-9">{{ $st->perihal ?: ($suratMasuk?->perihal ?: '-') }}</div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Personil yang Ditugaskan</div>
                                    <div class="col-md-9">
                                        <ol class="disposisi-shared-list mb-0">
                                            @forelse ($st->personil->sortBy('id') as $personil)
                                            <li>{{ $personil->assignment?->displayJabatanLabel() ?? $personil->karyawan?->nama_karyawan ?? '-' }}</li>
                                            @empty
                                            <li>-</li>
                                            @endforelse
                                        </ol>
                                    </div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Tanggal Mulai</div>
                                    <div class="col-md-9">{{ $st->tanggal_mulai?->format('d-m-Y') ?? '-' }}</div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Tanggal Selesai</div>
                                    <div class="col-md-9">{{ $st->tanggal_selesai?->format('d-m-Y') ?? '-' }}</div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Tempat Tugas</div>
                                    <div class="col-md-9">{{ $st->tempat_tugas ?: '-' }}</div>
                                </div>
                                @if (filled($st->lokasi_surat))
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Lokasi Surat</div>
                                    <div class="col-md-9">{{ $st->lokasi_surat }}</div>
                                </div>
                                @endif
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Sifat Surat</div>
                                    <div class="col-md-9">{{ $st->sifat_surat ?: '-' }}</div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Tembusan</div>
                                    <div class="col-md-9">
                                        @if ($suratTembusanItems->isNotEmpty())
                                        <ol class="disposisi-shared-list mb-0">
                                            @foreach ($suratTembusanItems as $suratTembusanItem)
                                            <li>{{ $suratTembusanItem }}</li>
                                            @endforeach
                                        </ol>
                                        @else
                                        -
                                        @endif
                                    </div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Pemeriksa</div>
                                    <div class="col-md-9">
                                        @if ($suratTugasPemeriksaItems->isNotEmpty())
                                        <ol class="disposisi-shared-list mb-0">
                                            @foreach ($suratTugasPemeriksaItems as $pemeriksaItem)
                                            <li>{{ $pemeriksaItem }}</li>
                                            @endforeach
                                        </ol>
                                        @else
                                        -
                                        @endif
                                    </div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Penandatangan</div>
                                    <div class="col-md-9">{{ $suratTugasPenandatangan }}</div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Jumlah Lampiran</div>
                                    <div class="col-md-9">{{ $st->lampiran ?: ($suratMasuk?->lampiran ?: '-') }}</div>
                                </div>
                                <div class="row surat-info-row px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Status Disposisi</div>
                                    <div class="col-md-9">
                                        <span class="disposisi-status-text {{ $statusInformasiSuratClass }}">{{ $statusInformasiSuratLabel }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="disposisi-st-isi" role="tabpanel">
                        <div class="card suratkeluar-tab-card disposisi-surat-tab-card">
                            <div class="card-header suratkeluar-detail-card-header">Isi Surat</div>
                            <div class="card-body">
                                @include('components.surat.paged-isi-surat', [
                                    'isiSurat' => $st->isi_surat,
                                ])

                                <div class="mt-4">
                                    <div class="border rounded p-3 bg-light">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="font-weight-bold">Jumlah File</span>
                                            <div class="d-flex align-items-center">
                                                @if ($suratTugasLampiranFiles->count() > 3)
                                                <a href="{{ route('kotakproses.surattugas.lampiran.zip', $st->id_surat_tugas) }}"
                                                    class="btn btn-success btn-sm">
                                                    <i class="fas fa-file-archive mr-1"></i> Download ZIP
                                                </a>
                                                @endif
                                            </div>
                                        </div>
                                        @if ($suratTugasLampiranFiles->isNotEmpty())
                                        <ol class="disposisi-shared-list mb-0">
                                            @foreach ($suratTugasLampiranFiles as $lampiran)
                                            <li>
                                                <a href="{{ $lampiran['url'] }}" target="_blank" rel="noopener noreferrer">
                                                    <i class="fas fa-file-alt mr-1" aria-hidden="true"></i>
                                                    <span>{{ $lampiran['label'] }}</span>
                                                </a>
                                            </li>
                                            @endforeach
                                        </ol>
                                        @else
                                        <span class="text-muted">Belum ada file lampiran.</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="disposisi-st-catatan" role="tabpanel">
                        <div class="card suratkeluar-tab-card">
                            <div class="card-header suratkeluar-detail-card-header">Catatan Surat</div>
                            <div class="card-body">
                                <p class="text-muted text-center mb-0">Belum ada catatan surat.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @elseif ($isSuratKeluarSource)
        <div class="card suratkeluar-detail-shell">
            <div class="card-header card-header-bumn d-flex align-items-center">
                <h3 class="card-title mb-0 flex-grow-1">Dokumen Surat</h3>
            </div>
            <div class="card-body">
                <ul class="nav nav-tabs suratkeluar-detail-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-toggle="tab" href="#disposisi-sk-info" role="tab">Informasi Surat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#disposisi-sk-isi" role="tab">Isi Surat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="tab" href="#disposisi-sk-catatan" role="tab">Catatan Surat</a>
                    </li>
                </ul>

                <div class="tab-content suratkeluar-detail-tab-content">
                    <div class="tab-pane fade show active" id="disposisi-sk-info" role="tabpanel">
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
                                    <div class="col-md-9">
                                        @if ($suratDariItems->isNotEmpty())
                                        <ol class="disposisi-shared-list mb-0">
                                            @foreach ($suratDariItems as $suratDariItem)
                                            <li>{{ $suratDariItem }}</li>
                                            @endforeach
                                        </ol>
                                        @else
                                        -
                                        @endif
                                    </div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Kepada</div>
                                    <div class="col-md-9">
                                        @if ($suratKepadaItems->isNotEmpty())
                                        <ol class="disposisi-shared-list mb-0">
                                            @foreach ($suratKepadaItems as $suratKepadaItem)
                                            <li>{{ $suratKepadaItem }}</li>
                                            @endforeach
                                        </ol>
                                        @else
                                        -
                                        @endif
                                    </div>
                                </div>
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Tembusan</div>
                                    <div class="col-md-9">
                                        @if ($suratTembusanItems->isNotEmpty())
                                        <ol class="disposisi-shared-list mb-0">
                                            @foreach ($suratTembusanItems as $suratTembusanItem)
                                            <li>{{ $suratTembusanItem }}</li>
                                            @endforeach
                                        </ol>
                                        @else
                                        -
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
                                    <div class="col-md-3 font-weight-bold surat-info-label">Disposisi</div>
                                    <div class="col-md-9">
                                        <span class="disposisi-status-text {{ $statusInformasiSuratClass }}">{{ $statusInformasiSuratLabel }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="disposisi-sk-isi" role="tabpanel">
                        <div class="card suratkeluar-tab-card disposisi-surat-tab-card">
                            <div class="card-header suratkeluar-detail-card-header">Isi Surat</div>
                            <div class="card-body">
                                @if (blank($sk->isi_surat))
                                    <p class="text-muted">-</p>
                                @else
                                    @include('components.surat.paged-isi-surat', [
                                        'isiSurat' => $sk->isi_surat,
                                    ])
                                @endif

                                @include('components.surat.lampiran-surat', [
                                    'lampiranItems' => $lampiranDisplayItems,
                                    'lampiranJumlah' => $suratMasuk?->lampiran ?? ($sk->lampiran ?? null),
                                    'lampiranZipUrl' => route('surat.masuk.lampiran.zip', $suratMasuk->id_surat_masuk),
                                ])
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="disposisi-sk-catatan" role="tabpanel">
                        <div class="card suratkeluar-tab-card">
                            <div class="card-header suratkeluar-detail-card-header d-flex justify-content-between align-items-center">
                                <span>Catatan Surat</span>
                            </div>
                            <div class="card-body">
                                @forelse ($catatanPenerima as $catatan)
                                    <div class="alert alert-light border mb-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <b>{{ $catatan->karyawan?->jabatan?->nama_jabatan ?? '-' }}</b>
                                            <span class="badge badge-secondary">Catatan</span>
                                        </div>
                                        <small class="text-muted d-block">
                                            {{ $catatan->created_at?->format('d M Y H:i') }}
                                        </small>
                                        <div class="mt-2">{!! nl2br(e($catatan->catatan)) !!}</div>
                                    </div>
                                @empty
                                    <p class="text-muted text-center mb-0">Belum ada catatan surat.</p>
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
                <a class="nav-link active" data-toggle="tab" href="#disposisi-masuk-external-info" role="tab">Informasi Surat</a>
            </li>
        </ul>
        <div class="tab-content suratkeluar-detail-tab-content">
            <div class="tab-pane fade show active" id="disposisi-masuk-external-info" role="tabpanel">
        <div class="card">
            <div class="card-header card-header-bumn">
                <span>Informasi Surat</span>
            </div>
            @if ($isRekamSuratMasuk)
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
                            <div class="col-md-3 detail-info-label">Tanggal Tertera Dalam Surat</div>
                            <div class="col-md-9">{{ $suratMasuk?->tanggal_surat?->format('d-m-Y') ?? '-' }}</div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Dari</div>
                            <div class="col-md-9">
                                @if ($suratDariItems->isNotEmpty())
                                <ol class="detail-list mb-0">
                                    @foreach ($suratDariItems as $suratDariItem)
                                    <li>{{ $suratDariItem }}</li>
                                    @endforeach
                                </ol>
                                @else
                                -
                                @endif
                            </div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Kepada</div>
                            <div class="col-md-9">
                                @if ($suratKepadaItems->isNotEmpty())
                                <ol class="detail-list mb-0">
                                    @foreach ($suratKepadaItems as $suratKepadaItem)
                                    <li>{{ $suratKepadaItem }}</li>
                                    @endforeach
                                </ol>
                                @else
                                -
                                @endif
                            </div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Tembusan</div>
                            <div class="col-md-9">
                                @if ($suratTembusanItems->isNotEmpty())
                                <ol class="detail-list mb-0">
                                    @foreach ($suratTembusanItems as $suratTembusanItem)
                                    <li>{{ $suratTembusanItem }}</li>
                                    @endforeach
                                </ol>
                                @else
                                -
                                @endif
                            </div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Perihal</div>
                            <div class="col-md-9">{{ $suratMasuk?->perihal ?? '-' }}</div>
                        </div>
                        <div class="row detail-info-row px-4">
                            <div class="col-md-3 detail-info-label">Jumlah Lampiran</div>
                            <div class="col-md-9">{{ $suratMasuk?->lampiran ?? '-' }}</div>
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
                                        <a href="{{ route('surat.masuk.lampiran.preview', [
                                                                    'suratMasuk' => $suratMasuk->id_surat_masuk,
                                                                    'lampiran' => $lampiran->id,
                                                                ]) }}"><i class="{{ $fileIconClass }} mr-1" aria-hidden="true"></i>{{ $fileLabel }}</a>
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
                        <div class="col-md-3 detail-info-label">Status Surat</div>
                            <div class="col-md-9">
                                <span class="disposisi-status-text {{ $statusInformasiSuratClass }}">{{ $statusInformasiSuratLabel }}</span>
                            </div>
                        </div>
            </div>
            @else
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
                    <div class="col-md-9">{{ $dariSuratDisplay }}</div>
                </div>
                <div class="row detail-info-row px-4">
                    <div class="col-md-3 detail-info-label">Kepada</div>
                    <div class="col-md-9">
                        @if ($suratKepadaItems->isEmpty())
                            -
                        @elseif ($suratKepadaItems->count() > 1)
                            <ol class="mb-0 pl-3">
                                @foreach ($suratKepadaItems as $kepada)
                                    <li>{{ $kepada }}</li>
                                @endforeach
                            </ol>
                        @else
                            {{ $suratKepadaItems->first() }}
                        @endif
                    </div>
                </div>
                <div class="row detail-info-row px-4">
                    <div class="col-md-3 detail-info-label">Tembusan</div>
                    <div class="col-md-9">
                        @if ($suratTembusanItems->isEmpty())
                            -
                        @elseif ($suratTembusanItems->count() > 1)
                            <ol class="mb-0 pl-3">
                                @foreach ($suratTembusanItems as $tembusan)
                                    <li>{{ $tembusan }}</li>
                                @endforeach
                            </ol>
                        @else
                            {{ $suratTembusanItems->first() }}
                        @endif
                    </div>
                </div>
                <div class="row detail-info-row px-4">
                    <div class="col-md-3 detail-info-label">Perihal</div>
                    <div class="col-md-9">{{ $suratMasuk?->perihal ?? '-' }}</div>
                </div>
                <div class="row detail-info-row px-4">
                    <div class="col-md-3 detail-info-label">Jumlah Lampiran</div>
                    <div class="col-md-9">{{ $suratMasuk?->lampiran ?? '-' }}</div>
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
                                <a href="{{ route('surat.masuk.lampiran.preview', [
                                                            'suratMasuk' => $suratMasuk->id_surat_masuk,
                                                            'lampiran' => $lampiran->id,
                                                        ]) }}"><i class="{{ $fileIconClass }} mr-1" aria-hidden="true"></i>{{ $fileLabel }}</a>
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
                    <div class="col-md-3 detail-info-label">Status Surat</div>
                    <div class="col-md-9">
                        <span class="disposisi-status-text {{ $statusInformasiSuratClass }}">{{ $statusInformasiSuratLabel }}</span>
                    </div>
                </div>
            </div>
            @endif
            <div class="card-footer bg-light">
                <a href="{{ route('surat.disposisi.masuk') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
            </div>
        </div>
            </div>
        </div>
        @endif

        @if ($canShowHistoryButton)
        @include('surat.disposisi.modals.modal-history-disposisi')
        @endif
        @if ($canCreateDisposisiButton && ! $hasAvailableKepada)
        <div class="modal fade" id="modalNoDisposisiTarget" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header history-disposisi-modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-info-circle mr-1"></i> Tidak Ada Tujuan Disposisi
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        Tidak ada bawahan aktif yang tersedia untuk menerima disposisi lanjutan. Anda tetap dapat
                        melihat detail surat, riwayat disposisi, dan informasi proses sesuai hak akses.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-dismiss="modal">Saya Mengerti</button>
                    </div>
                </div>
                </div>
            </div>
            @endif
        </div>
        @endif
</section>
@endsection

@push('scripts')
<script>
    $(function() {
        $('.btn-edit-tanggapan-top').on('click', function() {
            const $container = $('#tanggapan-disposisi-card');
            $container.find('.disposisi-response-view').hide();
            $container.find('.disposisi-response-form').show();
            $('html, body').animate({
                scrollTop: Math.max($container.offset().top - 110, 0)
            }, 200);
            $container.find('textarea[name="tanggapan"]').trigger('focus');
        });

        $('.btn-cancel-tanggapan').on('click', function() {
            const $container = $(this).closest('.disposisi-masuk-response-card, .col-md-8');
            $container.find('.disposisi-response-form').hide();
            $container.find('.disposisi-response-view').show();
        });

        $(document).on('click', '[data-preview-select]', function() {
            const $trigger = $(this);
            const $root = $trigger.closest('[data-preview-root]');
            const previewable = $trigger.data('previewable') === 1 || $trigger.data('previewable') === '1';
            const previewUrl = $trigger.data('preview-url') || '';
            const downloadUrl = $trigger.data('download-url') || '';
            const label = $trigger.data('preview-label') || 'Lampiran';

            $root.find('[data-preview-select]').removeClass('active');
            $trigger.addClass('active');

            $root.find('[data-preview-label]').text(label);
            $root.find('[data-preview-help]').text(
                previewable
                    ? 'Preview menggunakan file lampiran existing Surat Masuk.'
                    : 'Preview tidak tersedia untuk lampiran ini. Gunakan tombol Buka atau Download.'
            );

            const $openNode = $root.find('[data-preview-open]');
            $openNode.attr('href', previewUrl || '#');
            $openNode.toggleClass('d-none', previewUrl === '');

            const $downloadNode = $root.find('[data-preview-download]');
            $downloadNode.attr('href', downloadUrl || '#');
            $downloadNode.toggleClass('d-none', downloadUrl === '');

            $root.find('[data-preview-message]').toggleClass('d-none', previewable);

            const $frame = $root.find('[data-preview-frame]');
            $frame.toggleClass('d-none', !previewable);
            $frame.attr('src', previewable && previewUrl ? previewUrl : 'about:blank');
        });
    });
</script>
@endpush
