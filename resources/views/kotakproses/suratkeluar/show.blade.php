@extends('layouts.app')

@section('title', 'SIPADI SHS - Detail Surat Keluar')

@php
$allEmployeeShsLabel = 'Seluruh Pegawai PT Sang Hyang Seri';
$suratWorkflowContext = request()->query('workflow');
$suratWorkflowContext = in_array($suratWorkflowContext, ['draft', 'revisi', 'persetujuan', 'finalisasi', 'status'], true)
    ? $suratWorkflowContext
    : match ($surat->workflowStatus()) {
        \App\Models\SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN => 'persetujuan',
        \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD,
        \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD_ASLI => 'finalisasi',
        \App\Models\SuratKeluar::STATUS_SELESAI,
        \App\Models\SuratKeluar::STATUS_BATAL,
        \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN => 'status',
        default => 'draft',
    };
$suratWorkflowLabel = match ($suratWorkflowContext) {
    'revisi' => 'Revisi',
    'persetujuan' => 'Persetujuan',
    'finalisasi' => 'Finalisasi',
    'status' => 'Status',
    default => 'Draft',
};
$suratDetailBreadcrumbLabel = 'Detail ' . $suratWorkflowLabel;
$suratWorkflowUrl = match ($suratWorkflowContext) {
    'revisi' => route('kotakproses.suratkeluar.revisi'),
    'persetujuan' => route('kotakproses.suratkeluar.persetujuan'),
    'finalisasi' => route('kotakproses.suratkeluar.finalisasi'),
    'status' => route('kotakproses.suratkeluar.status'),
    default => route('kotakproses.suratkeluar.draft'),
};
$suratRefDate = $surat->tanggal_surat ?? $surat->created_at;
@endphp

@push('styles')
<style>

    .suratkeluar-detail-shell>.card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        background-color: #0067AC;
        color: #ffffff;
        border-top: 4px solid #84C725;
    }

    .suratkeluar-detail-card-actions {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .suratkeluar-detail-card-actions .btn {
        margin: 0;
    }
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

    .suratkeluar-revisi-alert {
        margin-bottom: 1rem;
        padding: 0.9rem 1rem;
        border: 1px solid #f4d48b;
        border-left: 4px solid #f0ad4e;
        border-radius: 0.5rem;
        background: #fff8e8;
        color: #6b4e16;
        line-height: 1.55;
    }

    .sipadi-batal-card-alert,
    .suratkeluar-batal-alert {
        margin-bottom: 1.25rem;
        padding: 1.15rem 1.4rem;
        border: 1px solid #f5c2c7;
        border-left: 5px solid #dc3545;
        border-radius: 0.5rem;
        background: #fff5f6;
        color: #58151c;
        box-shadow: 0 2px 6px rgba(220, 53, 69, 0.08);
    }

    .sipadi-batal-card-alert .batal-title,
    .suratkeluar-batal-alert .batal-title {
        color: #b02a37;
        font-weight: 700;
        font-size: 1.15rem;
        letter-spacing: 0.3px;
    }

    .sipadi-batal-card-alert .batal-subtitle,
    .suratkeluar-batal-alert .batal-subtitle {
        color: #495057;
        font-size: 13.5px;
        line-height: 1.5;
        margin-top: 3px;
    }

    .sipadi-batal-card-alert .batal-divider,
    .suratkeluar-batal-alert .batal-divider {
        border-top: 1px solid #f8d7da;
        margin: 0.85rem 0;
    }

    .sipadi-batal-card-alert .batal-meta-label,
    .suratkeluar-batal-alert .batal-meta-label {
        color: #842029;
        font-weight: 600;
        font-size: 13px;
    }

    .sipadi-batal-card-alert .batal-meta-value,
    .suratkeluar-batal-alert .batal-meta-value {
        color: #212529;
        font-size: 13px;
        line-height: 1.5;
    }

    #suratkeluarAjaxFlashContainer .alert {
        margin-left: 1rem;
        margin-right: 1rem;
    }

    .suratkeluar-revisi-alert strong {
        display: block;
        margin-bottom: 0.2rem;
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
        margin-top: 0.45rem;
        padding-top: 0.45rem;
        border-top: 1px solid #e9ecef;
    }

    .suratkeluar-info-person-heading {
        display: block;
        color: #212529;
        line-height: 1.4;
        margin-bottom: 0.2rem;
        word-break: break-word;
    }

    .surat-a4-sheet {
        background: #f3f5f8;
        border: 1px solid #d8dee8;
        border-radius: 0.5rem;
        padding: 1rem;
    }

    .surat-a4-sheet__content {
        width: 210mm;
        max-width: 100%;
        min-height: 297mm;
        margin: 0 auto;
        padding: 22mm 20mm 28mm;
        background: #ffffff;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        box-sizing: border-box;
        overflow-wrap: break-word;
        overflow-x: hidden;
    }

    .surat-a4-sheet__content table {
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
        border-collapse: collapse;
        margin: 0.75rem 0;
        table-layout: fixed;
    }

    .surat-a4-sheet__content th,
    .surat-a4-sheet__content td {
        overflow-wrap: break-word !important;
        word-break: break-word !important;
        box-sizing: border-box !important;
    }

    .surat-a4-sheet__content p,
    .surat-a4-sheet__content li {
        line-height: 1.45;
    }

    .suratkeluar-info-person-number {
        color: #212529;
        font-weight: 400;
        line-height: inherit;
        margin-bottom: 0;
        margin-right: 0.2rem;
    }

    .suratkeluar-info-person-note {
        color: #212529;
        font-style: normal;
        line-height: 1.45;
    }

    .suratkeluar-action-bar {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 1rem;
    }

    .suratkeluar-action-btn {
        margin: 0 !important;
    }

    .suratkeluar-action-status {
        margin-top: 0.5rem;
        text-align: right;
        font-size: 0.95rem;
    }

    .suratkeluar-status-badge-soft {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 0.28rem 0.7rem;
        font-size: 0.82rem;
        font-weight: 600;
        line-height: 1.2;
        border: 1px solid transparent;
    }

    .suratkeluar-status-badge-soft.is-draft {
        color: #5f6b7a;
        background: #f1f4f8;
        border-color: #d8e0ea;
    }

    .suratkeluar-status-badge-soft.is-review {
        color: #0f5f78;
        background: #e8f7fb;
        border-color: #bfe7f0;
    }

    .suratkeluar-status-badge-soft.is-sign {
        color: #5b4a91;
        background: #f1edff;
        border-color: #d7ccff;
    }

    .suratkeluar-status-badge-soft.is-done {
        color: #1f6b3a;
        background: #eaf7ef;
        border-color: #c8ead3;
    }

    .suratkeluar-status-badge-soft.is-cancelled {
        color: #8a1f2d;
        background: #fdecef;
        border-color: #f7c8d0;
    }

    .suratkeluar-status-badge-soft.is-muted {
        color: #4f5b67;
        background: #f5f6f8;
        border-color: #dee2e6;
    }

    .suratkeluar-inline-action {
        margin-left: 0.9rem;
        flex-shrink: 0;
    }

    .suratkeluar-isi-surat {
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .suratkeluar-isi-surat table {
        max-width: 100%;
    }

    .suratkeluar-value-with-actions {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: start;
        gap: 1rem;
        width: 100%;
    }

    .suratkeluar-value-main {
        min-width: 0;
    }

    .suratkeluar-recipient-line {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 1.25rem;
        align-items: start;
        gap: 0.5rem;
        min-width: 0;
    }

    .suratkeluar-recipient-line-label {
        min-width: 0;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .suratkeluar-recipient-line-status {
        width: 1.25rem;
        padding-top: 0.15rem;
        text-align: center;
    }

    .suratkeluar-info-value-actions {
        padding-right: 0 !important;
    }

    .suratkeluar-inline-actions {
        display: flex;
        align-items: flex-start;
        justify-content: flex-end;
        gap: 0.5rem;
        flex-shrink: 0;
        justify-self: end;
        margin-left: auto;
    }

    .suratkeluar-pemeriksa-edit {
        margin-top: 0;
    }

    .suratkeluar-lampiran-row {
        align-items: flex-start;
    }

    .suratkeluar-lampiran-content {
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        align-items: flex-start;
        gap: 0.75rem;
        min-width: 0;
        width: 100%;
    }

    .suratkeluar-lampiran-list {
        flex: 1 1 100%;
        min-width: 0;
        width: 100%;
    }

    .suratkeluar-lampiran-list--compact {
        display: grid;
        gap: 0.65rem;
    }

    .suratkeluar-lampiran-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        width: 100%;
        min-width: 0;
        border: 1px solid #e3e8ef;
        border-radius: 0.45rem;
        background: #ffffff;
        padding: 0.75rem 0.85rem;
    }

    .suratkeluar-lampiran-link {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        flex: 1 1 auto;
        min-width: 0;
        color: #0d6efd;
        font-weight: 600;
        text-decoration: none;
        line-height: 1.25;
    }

    .suratkeluar-lampiran-link i {
        flex: 0 0 auto;
    }

    .suratkeluar-lampiran-link:hover,
    .suratkeluar-lampiran-link:focus {
        color: #0a58ca;
        text-decoration: underline;
    }

    .suratkeluar-lampiran-link-name {
        display: block;
        min-width: 0;
        overflow-wrap: anywhere;
        word-break: normal;
    }

    .suratkeluar-lampiran-actions {
        flex: 0 0 auto;
        align-self: flex-start;
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.35rem;
    }

    .suratkeluar-lampiran-empty {
        color: #6c757d;
        margin-bottom: 0;
    }
    .suratkeluar-lampiran-actions .btn-sm {
        padding: 0.18rem 0.38rem;
    }

    .suratkeluar-attachment-card {
        margin-top: 1rem;
        border: 1px solid #dfe5ec;
        border-radius: 0.45rem;
        background: #ffffff;
        overflow: hidden;
    }

    .suratkeluar-attachment-card-header {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.85rem 1rem;
        font-weight: 700;
        border-bottom: 2px solid #28a745;
        background: #ffffff;
    }

    .suratkeluar-attachment-card-header i {
        color: #28a745;
    }

    .suratkeluar-attachment-card-body {
        padding: 1rem;
    }

    .suratkeluar-attachment-meta {
        display: grid;
        gap: 0.45rem;
        margin-bottom: 0.9rem;
    }

    .suratkeluar-attachment-meta-row {
        display: grid;
        grid-template-columns: 150px 1fr;
        gap: 0.5rem;
    }

    .suratkeluar-attachment-file-icon {
        width: 1.8rem;
        height: 1.8rem;
        border-radius: 0.35rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        background: #dc3545;
        flex: 0 0 auto;
    }

    .suratkeluar-attachment-note {
        margin-top: 0.75rem;
        color: #198754;
        font-size: 0.9rem;
        font-weight: 600;
    }

    @media (max-width: 767.98px) {
        .content > .container-fluid {
            padding-left: 0.75rem;
            padding-right: 0.75rem;
        }

        .suratkeluar-detail-tab-content {
            padding-top: 0.75rem;
        }

        .suratkeluar-tab-card .card-body,
        .suratkeluar-tab-card .card-footer {
            padding-left: 0.85rem;
            padding-right: 0.85rem;
        }

        .surat-info-row {
            padding: 0.9rem 0;
        }

        .suratkeluar-action-bar {
            justify-content: stretch;
            gap: 0.5rem;
            margin-top: 0.75rem;
        }

        .suratkeluar-action-btn {
            flex: 1 1 100%;
            width: 100%;
        }

        .suratkeluar-action-status {
            text-align: left;
        }

        .suratkeluar-lampiran-content {
            flex-direction: column;
            gap: 0.75rem;
        }

        .suratkeluar-lampiran-item {
            align-items: flex-start;
            flex-direction: column;
        }

        .suratkeluar-lampiran-actions {
            width: 100%;
            justify-content: flex-start;
        }

        .suratkeluar-attachment-meta-row {
            grid-template-columns: 1fr;
            gap: 0.15rem;
        }
    }
</style>
@endpush

@section('content')
@php
$nomorSuratFinal = trim((string) ($surat->nomor_surat ?? ''));
$isWorkflowCompleted = $surat->isWorkflowSelesai();
$isExternalFormat = method_exists($surat, 'isExternalFormat')
    ? $surat->isExternalFormat()
    : in_array((string) ($surat->format_surat ?? ''), ['external', 'Surat kepada External', 'Surat kepada Eksternal'], true);
$isExternalWithOfficialNumber = $isExternalFormat
    && in_array($surat->status_surat, [\App\Models\SuratKeluar::STATUS_MENUNGGU_TTD, \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD_ASLI], true)
    && $nomorSuratFinal !== ''
    && strtoupper($nomorSuratFinal) !== 'DRAFT';
$hasNomorSuratFinal = ($isWorkflowCompleted || $isExternalWithOfficialNumber) && $nomorSuratFinal !== '' && strtoupper($nomorSuratFinal) !== 'DRAFT';
$nomorSuratDraftBackdate = null;
$nomorSuratDraftPreview = null;

if (
    ! $hasNomorSuratFinal
    && filled($surat->nomor_urut)
    && filled($surat->tanggal_surat)
    && filled($surat->kodenaskah_id)
    && filled($surat->kodearsip_id)
    && filled($surat->kode_jabatan_penandatangan)
) {
    try {
        $nomorSuratDraftBackdate = preg_replace(
            '/^\d+\//',
            '[NO]/',
            \App\Services\GenerateNomorSurat::formatNomor(
                (int) $surat->kodenaskah_id,
                (int) $surat->kodearsip_id,
                (string) $surat->kode_jabatan_penandatangan,
                $surat->tanggal_surat->toDateString(),
                (int) $surat->nomor_urut,
            )
        );
    } catch (\Throwable $e) {
        $nomorSuratDraftBackdate = null;
    }
}

if (
    ! $hasNomorSuratFinal
    && filled($surat->tanggal_surat)
    && filled($surat->kodenaskah_id)
    && filled($surat->kodearsip_id)
    && filled($surat->kode_jabatan_penandatangan)
) {
    try {
        $nomorSuratDraftPreview = preg_replace(
            '/^\d+\//',
            '[NO]/',
            \App\Services\GenerateNomorSurat::formatNomor(
                (int) $surat->kodenaskah_id,
                (int) $surat->kodearsip_id,
                (string) $surat->kode_jabatan_penandatangan,
                $surat->tanggal_surat->toDateString(),
                0,
            )
        );
    } catch (\Throwable $e) {
        $nomorSuratDraftPreview = null;
    }
}

$displayNomorSurat = $hasNomorSuratFinal
    ? $nomorSuratFinal
    : ($nomorSuratDraftBackdate ?? $nomorSuratDraftPreview);
$effectiveWorkflowStatus = $surat->workflowStatus();
$officialTanggalSurat = \App\Support\SuratKeluarOfficialDate::resolveOfficialTanggalSurat($surat);
$tanggalSuratLabel = 'Tanggal Surat Keluar';
$tanggalSuratDisplay = ($isWorkflowCompleted || $isExternalWithOfficialNumber)
    ? ($officialTanggalSurat?->format('d-m-Y') ?? ($surat->tanggal_surat?->format('d-m-Y') ?? '-'))
    : '-';
$statusSuratLabel = match ($surat->status_surat) {
    \App\Models\SuratKeluar::STATUS_DRAFT => 'Draft',
    \App\Models\SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN => 'Persetujuan / Menunggu Pemeriksa',
    \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD,
    \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD_ASLI => 'Finalisasi / Menunggu TTD',
    \App\Models\SuratKeluar::STATUS_SELESAI => 'Selesai',
    \App\Models\SuratKeluar::STATUS_BATAL => 'BATAL',
    \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN => 'DIBATALKAN',
    default => ucwords(str_replace('_', ' ', (string) $surat->status_surat)),
};
$statusSuratBadgeClass = match ($surat->status_surat) {
    \App\Models\SuratKeluar::STATUS_DRAFT => 'is-draft',
    \App\Models\SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN => 'is-review',
    \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD,
    \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD_ASLI => 'is-sign',
    \App\Models\SuratKeluar::STATUS_SELESAI => 'is-done',
    \App\Models\SuratKeluar::STATUS_BATAL,
    \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN => 'is-cancelled',
    default => 'is-muted',
};

$isPembuatSurat = (int) $surat->pembuat_id === (int) (auth()->user()?->id_karyawan ?? 0);
$allowedCreatorIds = auth()->user() instanceof \App\Models\Karyawan && auth()->user()->isSekretaris()
    ? array_merge([(int) auth()->user()->id_karyawan], auth()->user()->getAtasanIdsForSekretaris())
    : [(int) (auth()->user()?->id_karyawan ?? 0)];
$isCreatorOrSecretary = in_array((int) $surat->pembuat_id, $allowedCreatorIds, true);

$canEdit = $isCreatorOrSecretary
&& ! in_array(
    $surat->status_surat,
    [
        \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
        \App\Models\SuratKeluar::STATUS_SELESAI,
        \App\Models\SuratKeluar::STATUS_BATAL,
        \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN,
    ],
    true,
);
$canShowDeleteActions = (bool) ($canShowDeleteActions ?? false);
$canEditPemeriksaUrutan = $canEdit
    && in_array($surat->status_surat, [
        \App\Models\SuratKeluar::STATUS_DRAFT,
        \App\Models\SuratKeluar::STATUS_REVISI,
        \App\Models\SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
        \App\Models\SuratKeluar::STATUS_MENUNGGU_PENANDATANGAN,
        \App\Models\SuratKeluar::STATUS_MENUNGGU_TTD,
    ], true)
    && collect($surat->pemeriksaRelasi ?? [])->count() > 0;
$canEditTujuanUrutan = $canEdit
    && ! $isSekretarisPendampingView
    && in_array($surat->status_surat, [
        \App\Models\SuratKeluar::STATUS_DRAFT,
        \App\Models\SuratKeluar::STATUS_REVISI,
    ], true);
$canEditTembusanUrutan = $canEdit
    && ! $isSekretarisPendampingView
    && in_array($surat->status_surat, [
        \App\Models\SuratKeluar::STATUS_DRAFT,
        \App\Models\SuratKeluar::STATUS_REVISI,
    ], true);
$currentUserId = (int) (auth()->user()->id_karyawan ?? 0);
$isPemeriksaViewer = (int) ($surat->pemeriksa_id ?? 0) === $currentUserId
    || collect($surat->pemeriksaRelasi ?? [])->contains(
        static fn ($row): bool => (int) ($row->karyawan_id ?? 0) === $currentUserId
    );
$isExternal = in_array(
$surat->format_surat,
['external', 'Surat kepada External', 'Surat kepada Eksternal'],
true,
);
$isInternal = in_array($surat->format_surat, ['internal', 'Surat kepada Internal'], true);
$isSekretarisPendampingView = (bool) ($isSekretarisPendampingView ?? false);
$canDeleteLampiran = $canShowDeleteActions && ! $isSekretarisPendampingView && ! $isPemeriksaViewer;
$canPrintWithoutQr = ! $isSekretarisPendampingView
    && ($effectiveWorkflowStatus === \App\Models\SuratKeluar::STATUS_SELESAI || $isExternalWithOfficialNumber);
$canCancelFinalSurat = ! $isSekretarisPendampingView
    && app(\App\Services\FinalDocumentCancellationService::class)->canCancelSuratKeluar($surat, auth()->user());
$formatLabel = match (true) {
in_array($surat->format_surat, ['external', 'Surat kepada External', 'Surat kepada Eksternal'], true)
=> 'Surat kepada Eksternal',
in_array($surat->format_surat, ['internal', 'Surat kepada Internal'], true) => 'Surat kepada Internal',
default => $surat->kodeNaskah?->nama_kodenaskah,
};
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
                    <li class="breadcrumb-item">Kotak Proses</li>
                    <li class="breadcrumb-item">Surat Keluar</li>
                    <li class="breadcrumb-item"><a href="{{ $suratWorkflowUrl }}">{{ $suratWorkflowLabel }}</a></li>
                    <li class="breadcrumb-item active">{{ $suratDetailBreadcrumbLabel }}</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        @if ((int) $surat->pembuat_id === (int) (auth()->user()?->id_karyawan ?? 0) && $surat->status_surat === \App\Models\SuratKeluar::STATUS_REVISI)
        <div class="suratkeluar-revisi-alert">
            <strong><i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i> Surat dikembalikan untuk revisi</strong>
            Silakan lihat Tab Catatan Surat untuk detail revisi, lakukan perbaikan yang diperlukan, lalu kirim kembali ke pemeriksa.
        </div>
        @endif


        @php
            $isSuratBatalState = in_array((string) $surat->status_surat, [\App\Models\SuratKeluar::STATUS_BATAL, \App\Models\SuratKeluar::STATUS_FINAL_DIBATALKAN, 'batal', 'dibatalkan'], true);
        @endphp

        @if ($isSuratBatalState)
        @php
            $pembatalFinalActor = $surat->pembatalFinal ?? ($surat->dibatalkan_oleh ? \App\Models\Karyawan::find($surat->dibatalkan_oleh) : null);
            $pembatalFinalAssignment = $pembatalFinalActor?->activeAssignment ?? $pembatalFinalActor?->currentAssignment;
            $pembatalFinalJabatan = $pembatalFinalAssignment?->displayJabatanLabel() ?: ($pembatalFinalActor?->jabatan?->nama_jabatan ?? '');
            $pembatalFinalLabel = $pembatalFinalJabatan ? ($pembatalFinalJabatan . ' - ' . $pembatalFinalActor->nama_karyawan) : ($pembatalFinalActor?->nama_karyawan ?? '-');
            $alasanBatalText = $surat->alasan_pembatalan ?? $surat->alasan_batal;
        @endphp
        <div class="sipadi-batal-card-alert">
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
                <div class="col-md-12 mt-1">
                    <span class="batal-meta-label">Alasan Pembatalan:</span> 
                    <span class="batal-meta-value font-italic">{{ $alasanBatalText ?? 'Tidak ada keterangan alasan pembatalan.' }}</span>
                </div>
            </div>
        </div>
        @endif

        <div id="suratkeluarAjaxFlashContainer">
            @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Data belum bisa disimpan.</strong>
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $errorMessage)
                    <li>{{ $errorMessage }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            @endif
        </div>

        @php
        $canonicalKepadaList = collect($surat->documentRecipients ?? [])
            ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
            ->sortBy('sequence')
            ->values();
        $usesCanonicalKepada = $canonicalKepadaList->isNotEmpty();
        $tujuanList = $usesCanonicalKepada
            ? $canonicalKepadaList
            : ($surat->penerima ?? collect());
        $legacyTujuanList = collect($surat->penerima ?? []);
        $canonicalTembusanList = collect($surat->documentRecipients ?? [])
            ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_TEMBUSAN)
            ->sortBy('sequence')
            ->values();
        $usesCanonicalTembusan = $canonicalTembusanList->isNotEmpty();
        $tembusanList = $usesCanonicalTembusan
            ? $canonicalTembusanList
            : ($surat->tembusanSuratKeluar ?? collect());
        $assignmentFirstActors = $assignmentFirstDisplay['actors'] ?? [];
        $assignmentFirstRecipients = $assignmentFirstDisplay['recipients'] ?? [];
        $assignmentFirstKepadaBySource = $assignmentFirstRecipients['kepada_by_source'] ?? [];
        $assignmentFirstTembusanBySource = $assignmentFirstRecipients['tembusan_by_source'] ?? [];
        $suratRefDate = $surat->tanggal_surat ?? $surat->created_at;

        if (empty($assignmentFirstActors[\App\Models\DocumentActor::ROLE_CREATOR]) || $assignmentFirstActors[\App\Models\DocumentActor::ROLE_CREATOR] === '-') {
            $pembuatKaryawan = $surat->pembuat ?? null;
            if ($pembuatKaryawan) {
                $jabatan = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $pembuatKaryawan,
                    assignment: $pembuatKaryawan->activeAssignment ?? null,
                    referenceDate: $suratRefDate
                );
                $nama = trim((string) ($pembuatKaryawan->nama_karyawan ?? '-')) ?: '-';
                $assignmentFirstActors[\App\Models\DocumentActor::ROLE_CREATOR] = trim($jabatan . ' - ' . $nama);
            }
        }

        if (empty($assignmentFirstActors[\App\Models\DocumentActor::ROLE_SIGNER]) || $assignmentFirstActors[\App\Models\DocumentActor::ROLE_SIGNER] === '-') {
            $signerKaryawan = $surat->penandatangan ?? null;
            if ($signerKaryawan) {
                $jabatan = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $signerKaryawan,
                    assignment: $surat->penandatanganAssignment ?? $signerKaryawan->activeAssignment ?? null,
                    referenceDate: $suratRefDate
                );
                $nama = trim((string) ($signerKaryawan->nama_karyawan ?? '-')) ?: '-';
                $assignmentFirstActors[\App\Models\DocumentActor::ROLE_SIGNER] = trim($jabatan . ' - ' . $nama);
            }
        }
        $formatAssignmentJabatan = static function ($karyawan, $assignment = null, ?string $snapshotLabel = null) use ($suratRefDate): string {
            return \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $karyawan,
                assignment: $assignment,
                snapshotLabel: $snapshotLabel,
                referenceDate: $suratRefDate
            );
        };
        $formatAssignmentPerson = static function ($karyawan, $assignment = null, ?string $snapshotLabel = null) use ($suratRefDate): string {
            $jabatan = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $karyawan,
                assignment: $assignment,
                snapshotLabel: $snapshotLabel,
                referenceDate: $suratRefDate
            );
            $nama = trim((string) ($karyawan?->nama_karyawan ?? '-')) ?: '-';

            return trim($jabatan . ' - ' . $nama);
        };
        $formatCatatanAssignmentJabatan = static function ($karyawan, $assignment = null, ?string $snapshotLabel = null) use ($suratRefDate): string {
            return \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $karyawan,
                assignment: $assignment,
                snapshotLabel: $snapshotLabel,
                referenceDate: $suratRefDate
            );
        };
        $karyawanTujuanMap = $legacyTujuanList->mapWithKeys(static function ($tujuan) use ($formatAssignmentJabatan): array {
        $karyawan = $tujuan->karyawan ?? null;
        $namaKaryawan = trim((string) ($karyawan?->nama_karyawan ?? $tujuan->nama_penerima ?? ''));

        if ($namaKaryawan === '') {
        return [];
        }

        $namaJabatan = $formatAssignmentJabatan($karyawan);
        $labelTujuan = $namaJabatan !== '' ? $namaJabatan . ' - ' . $namaKaryawan : $namaKaryawan;

        return [mb_strtolower($namaKaryawan) => $labelTujuan];
        });

        $formatTujuanPenerima = static function ($tujuan) use ($karyawanTujuanMap, $assignmentFirstKepadaBySource, $suratRefDate): string {
        $sourceId = (int) ($tujuan->id ?? 0);

        if ($sourceId > 0 && isset($assignmentFirstKepadaBySource[$sourceId])) {
        return (string) $assignmentFirstKepadaBySource[$sourceId];
        }

        $displayLabel = trim((string) ($tujuan->display_label ?? ''));

        if ($displayLabel !== '' && $displayLabel !== '-') {
        return $displayLabel;
        }

        $assignment = $tujuan->assignment ?? ($tujuan->karyawan?->activeAssignment ?? null);

        if ($tujuan->karyawan instanceof \App\Models\Karyawan) {
            $namaJabatan = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                karyawan: $tujuan->karyawan,
                assignment: $assignment,
                snapshotLabel: $displayLabel !== '' ? $displayLabel : null,
                referenceDate: $suratRefDate
            );
            $namaKaryawan = trim((string) ($tujuan->karyawan->nama_karyawan ?? $tujuan->nama_penerima ?? ''));

            return trim($namaJabatan . ' - ' . $namaKaryawan, ' -');
        }

        if ($assignment instanceof \App\Models\JabatanAssignment) {
            $namaJabatan = $assignment->displayJabatanLabel();
            $namaKaryawan = trim((string) ($assignment->karyawan?->nama_karyawan ?? ''));

            return trim($namaJabatan . ' - ' . $namaKaryawan, ' -');
        }

        $namaPenerima = trim((string) ($tujuan->nama_penerima ?? ''));

        if ($namaPenerima === '') {
            return '-';
        }

        if (($tujuan->jenis_penerima ?? null) === 'internal') {
            $labelInternal = $karyawanTujuanMap->get(mb_strtolower($namaPenerima));

            if ($labelInternal !== null) {
                return $labelInternal;
            }
        }

        return $namaPenerima;
        };

        $keterangan = $surat->keterangan ?? '-';
        $cleanLeadingNumber = static fn(string $item): string => trim(preg_replace('/^\d+[\.\)]\s*/', '', trim($item)));
        
        $rawTujuanLines = (string) ($surat->tujuan_surat ?? '');
        // Split by newlines, or by comma followed by numbering (e.g., '..., 2. ...')
        $splitTujuan = preg_split('/\r\n|\r|\n|(?<=[^0-9]),\s*(?=[0-9]+\.\s*)/', $rawTujuanLines) ?: [];

        $parsedTujuanSuratItems = collect($splitTujuan)
            ->map($cleanLeadingNumber)
            ->filter(static fn(string $item): bool => $item !== '')
            ->unique(static fn(string $item): string => mb_strtolower($item))
            ->values();
        $formattedTujuanItems = $tujuanList
            ->map(static fn($tujuan): string => $cleanLeadingNumber((string) $formatTujuanPenerima($tujuan)))
            ->filter(static fn(string $item): bool => $item !== '')
            ->unique(static fn(string $item): string => mb_strtolower($item))
            ->values();

        $tujuanEksternalItems = $formattedTujuanItems;

        if ($tujuanEksternalItems->isEmpty()) {
            $tujuanEksternalItems = $parsedTujuanSuratItems;
        }

        $tujuanInternalItems = $formattedTujuanItems;

        if ($parsedTujuanSuratItems->contains(static fn(string $item): bool => mb_strtolower($item) === mb_strtolower($allEmployeeShsLabel))) {
            $tujuanInternalItems = collect([$allEmployeeShsLabel])->merge($tujuanInternalItems);
        }

        if ($tujuanInternalItems->isEmpty()) {
            $tujuanInternalItems = $parsedTujuanSuratItems;
        }

        $tujuanInternalItems = $tujuanInternalItems
            ->map($cleanLeadingNumber)
            ->filter(static fn(string $item): bool => $item !== '')
            ->unique(static fn(string $item): string => mb_strtolower($item))
            ->values();

        $tembusanEksternalItems = $usesCanonicalTembusan
            ? collect()
            : collect(preg_split('/\r\n|\r|\n/', str_replace(['\r\n', '\n', '\r'], "\n", (string) ($surat->tembusan_eksternal ?? ''))))
            ->map($cleanLeadingNumber)
            ->filter(static fn(string $item): bool => $item !== '')
            ->values();
        $tembusanInternalCustomItems = $usesCanonicalTembusan
            ? collect()
            : collect(preg_split('/\r\n|\r|\n/', str_replace(['\r\n', '\n', '\r'], "\n", (string) ($surat->tembusan_internal ?? ''))))
            ->map($cleanLeadingNumber)
            ->filter(static fn(string $item): bool => $item !== '')
            ->unique(static fn(string $item): string => mb_strtolower($item))
            ->values();
        $formatTembusanAssignment = static function ($tembusan) use ($suratRefDate): string {
            $displayLabel = trim((string) ($tembusan->display_label ?? ''));

            if ($displayLabel !== '' && $displayLabel !== '-') {
                return $displayLabel;
            }

            $karyawan = $tembusan->karyawan ?? null;
            $assignment = $tembusan->assignment ?? ($karyawan?->activeAssignment ?? null);

            if ($karyawan instanceof \App\Models\Karyawan) {
                $jabatan = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $karyawan,
                    assignment: $assignment,
                    snapshotLabel: $displayLabel !== '' ? $displayLabel : null,
                    referenceDate: $suratRefDate
                );
                $nama = trim((string) ($karyawan->nama_karyawan ?? '-')) ?: '-';

                return $jabatan !== '' ? $jabatan : $nama;
            }

            if ($assignment instanceof \App\Models\JabatanAssignment) {
                $jabatan = $assignment->displayJabatanLabel();
                $nama = trim((string) ($assignment->karyawan?->nama_karyawan ?? '-')) ?: '-';

                return $jabatan !== '' ? $jabatan : $nama;
            }

            return '';
        };
        $validTembusanList = collect($tembusanList)
            ->filter(static function ($tembusan) use ($formatTembusanAssignment): bool {
                $label = $formatTembusanAssignment($tembusan);

                return $label !== '' && $label !== '-';
            })
            ->values();
        $tembusanDisplayItems = $validTembusanList
            ->map(fn ($tembusan): array => [
                'label' => $cleanLeadingNumber($formatTembusanAssignment($tembusan)),
                'source' => $tembusan,
            ])
            ->concat(
                ($isExternal ? $tembusanEksternalItems : $tembusanInternalCustomItems)
                    ->map(static fn (string $label): array => [
                        'label' => $cleanLeadingNumber($label),
                        'source' => $label,
                    ])
            )
            ->values();
        $tujuanReadIcon = static function ($tujuan) use ($readStatus, $surat): array {
            $karyawanId = is_object($tujuan)
                ? (int) ($tujuan->id_karyawan
                    ?? $tujuan->assignment?->karyawan_id
                    ?? $tujuan->assignment?->karyawan?->id_karyawan
                    ?? 0)
                : 0;
            $readById = $readStatus['tujuan_by_id'] ?? [];

            if ($karyawanId > 0 && array_key_exists($karyawanId, $readById)) {
                return $readById[$karyawanId]
                    ? ['class' => 'fa-eye text-success', 'title' => 'Sudah dibaca']
                    : ['class' => 'fa-eye-slash text-danger', 'title' => 'Belum dibaca'];
            }

            if (in_array((string) $surat->status_surat, ['draft', 'revisi'], true)) {
                return ['class' => 'fa-eye-slash text-muted', 'title' => 'Belum dikirim ke penerima'];
            }

            return ['class' => 'fa-eye-slash text-danger', 'title' => 'Belum dibaca'];
        };
        $tembusanReadIcon = static function ($tembusan) use ($readStatus, $surat): ?array {
            $karyawanId = is_object($tembusan)
                ? (int) ($tembusan->id_karyawan
                    ?? $tembusan->assignment?->karyawan_id
                    ?? $tembusan->assignment?->karyawan?->id_karyawan
                    ?? 0)
                : 0;

            if ($karyawanId <= 0) {
                return null;
            }

            $isRead = is_object($tembusan) && $tembusan->dilihat_tembusan_at !== null;

            if ($karyawanId > 0) {
                $isRead = $isRead || (bool) ($readStatus['tembusan_by_id'][$karyawanId] ?? false);

                if (! $isRead) {
                    foreach ($surat->suratMasuk as $suratMasukRow) {
                        $tembusanMasuk = $suratMasukRow->tembusanSuratMasuk
                            ->firstWhere('id_karyawan', $karyawanId);

                        if ($tembusanMasuk?->dilihat_tembusan_at !== null) {
                            $isRead = true;
                            break;
                        }
                    }
                }
            }

            if ($isRead) {
                return ['class' => 'fa-eye text-success', 'title' => 'Sudah dibaca'];
            }

            if (in_array((string) $surat->status_surat, ['draft', 'revisi'], true)) {
                return ['class' => 'fa-eye-slash text-muted', 'title' => 'Belum dikirim ke penerima tembusan'];
            }

            return ['class' => 'fa-eye-slash text-danger', 'title' => 'Belum dibaca'];
        };
        @endphp

        <div class="card suratkeluar-detail-shell">
            <div class="card-header">
                <h3 class="card-title mb-0">Detail Surat Keluar</h3>
                <div class="suratkeluar-detail-card-actions">
                    <a href="{{ route('kotakproses.suratkeluar.cetak', ['id' => $surat->id_surat_keluar]) }}" class="btn btn-success btn-sm"
                        target="_blank">
                        <i class="fas fa-print"></i> Cetak
                    </a>
                    @if ($canPrintWithoutQr)
                    <a href="{{ route('kotakproses.suratkeluar.cetak', ['id' => $surat->id_surat_keluar, 'signature' => 'blank']) }}" class="btn btn-light text-dark btn-sm"
                        target="_blank">
                        <i class="fas fa-file-pdf"></i> Cetak Tanpa QR
                    </a>
                    @endif
                    @if (!empty($hasDisposisiHistory))
                    <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#modalHistoryDisposisi">
                        <i class="fas fa-list mr-1"></i> Riwayat Disposisi
                    </button>
                    @endif
                    @if ($canCancelFinalSurat)
                    <button type="button" class="btn btn-danger btn-sm" data-toggle="modal" data-target="#modalBatalkanFinalSuratKeluar">
                        <i class="fas fa-ban"></i> Batalkan Dokumen
                    </button>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <ul class="nav nav-tabs suratkeluar-detail-tabs mb-3">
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
                        <div class="card suratkeluar-tab-card">
                            <div class="card-header suratkeluar-detail-card-header">
                                Informasi Surat
                            </div>
                            <div class="card-body">
                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Nomor Surat</div>
                                    <div class="col-md-9">
                                        @if ($displayNomorSurat !== null)
                                        <strong>{{ $displayNomorSurat }}</strong>
                                        @if (! $hasNomorSuratFinal)
                                        <div class="text-danger small">
                                            No. Surat final didapat setelah penandatangan menyetujui.
                                        </div>
                                        @endif
                                        @elseif ($surat->status_surat === \App\Models\SuratKeluar::STATUS_DRAFT && blank($surat->nomor_surat))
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
                                    <div class="col-md-3 font-weight-bold surat-info-label">{{ $tanggalSuratLabel }}</div>
                                    <div class="col-md-9">
                                        {{ $tanggalSuratDisplay }}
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
                                    <div class="col-md-3 font-weight-bold surat-info-label">Status Surat</div>
                                    <div class="col-md-9">
                                        <span class="suratkeluar-status-badge-soft {{ $statusSuratBadgeClass }}">
                                            {{ $statusSuratLabel }}
                                        </span>
                                        @if ($surat->status_surat === \App\Models\SuratKeluar::STATUS_SELESAI)
                                        <div class="text-success small mt-1">
                                            <i class="fas fa-check mr-1" aria-hidden="true"></i>Terdistribusi
                                        </div>
                                        @elseif ($isSuratBatalState)
                                        <div class="text-danger small mt-1">
                                            <i class="fas fa-ban mr-1" aria-hidden="true"></i>Dokumen telah dibatalkan dan proses dihentikan.
                                        </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Pembuat Surat</div>
                                    <div class="col-md-9 suratkeluar-info-person">
                                        <div class="suratkeluar-info-person-line">
                                            {{ $assignmentFirstActors[\App\Models\DocumentActor::ROLE_CREATOR] ?? '-' }}
                                        </div>
                                    </div>
                                </div>

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Penandatangan Surat</div>
                                    <div class="col-md-9 suratkeluar-info-person suratkeluar-info-value-actions">
                                        <div class="suratkeluar-value-with-actions">
                                            <div class="suratkeluar-info-person-line suratkeluar-value-main">
                                                {{ $assignmentFirstActors[\App\Models\DocumentActor::ROLE_SIGNER] ?? '-' }}
                                            </div>
                                            @if ($canEdit && ! $isSekretarisPendampingView)
                                            <div class="suratkeluar-inline-actions">
                                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                                    data-target="#modalPenandatanganSuratKeluar">Ubah</button>
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                @if (! $isInternal)
                                {{-- Penandatangan Lain Surat belum diperlukan --}}

                                <div class="row surat-info-row border-bottom px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Alamat Tujuan Surat</div>
                                    <div class="col-md-9 suratkeluar-info-value-actions">
                                        <div class="suratkeluar-value-with-actions">
                                            <span class="suratkeluar-value-main">{{ $surat->alamat_tujuan ?? '-' }}</span>
                                            @if ($canEdit && ! $isSekretarisPendampingView)
                                            <div class="suratkeluar-inline-actions">
                                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                                    data-target="#modalAlamatTujuanSuratKeluar">Ubah</button>
                                                @if ($canShowDeleteActions)
                                                <button class="btn btn-danger btn-sm" data-toggle="modal"
                                                    data-target="#modalHapusAlamatTujuanSuratKeluar">Hapus</button>
                                                @endif
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Nama Tempat --}}
                                <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Nama Tempat/Gedung
                                        Tujuan
                                        Surat
                                    </div>
                                    <div class="col-md-9 suratkeluar-info-value-actions">
                                        <div class="suratkeluar-value-with-actions">
                                            <span class="suratkeluar-value-main">{{ $surat->nama_tempat_tujuan ?? '-' }}</span>
                                            @if ($canEdit && ! $isSekretarisPendampingView)
                                            <div class="suratkeluar-inline-actions">
                                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                                    data-target="#modalNamaTempatSuratKeluar">Ubah</button>
                                                @if ($canShowDeleteActions)
                                                <button class="btn btn-danger btn-sm" data-toggle="modal"
                                                    data-target="#modalHapusNamaTempatSuratKeluar">Hapus</button>
                                                @endif
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Kota --}}
                                <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Kota Tujuan Surat</div>
                                    <div class="col-md-9 suratkeluar-info-value-actions">
                                        <div class="suratkeluar-value-with-actions">
                                            <span class="suratkeluar-value-main">{{ $surat->kota_tujuan ?? '-' }}</span>
                                            @if ($canEdit && ! $isSekretarisPendampingView)
                                            <div class="suratkeluar-inline-actions">
                                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                                    data-target="#modalKotaTujuanSuratKeluar">Ubah</button>
                                                @if ($canShowDeleteActions)
                                                <button class="btn btn-danger btn-sm" data-toggle="modal"
                                                    data-target="#modalHapusKotaTujuanSuratKeluar">Hapus</button>
                                                @endif
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                @endif

                                {{-- Tujuan Surat --}}
                                <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Tujuan Surat</div>
                                    <div class="col-md-9 suratkeluar-info-value-actions">
                                        <div class="suratkeluar-value-with-actions">
                                            <div class="suratkeluar-value-main">
                                            @if ($isExternal)
                                            @if ($tujuanEksternalItems->isEmpty())
                                            <span>-</span>
                                            @else
                                            <ol class="mb-0 pl-3">
                                                @foreach ($tujuanList->isNotEmpty() ? $tujuanList : $tujuanEksternalItems as $tujuan)
                                                <li>
                                                    @if (is_string($tujuan))
                                                    {{ $cleanLeadingNumber($tujuan) }}
                                                    @else
                                                    {{ $cleanLeadingNumber($formatTujuanPenerima($tujuan)) }}
                                                    @endif
                                                    @php $tujuanIcon = $tujuanReadIcon($tujuan); @endphp
                                                    <i class="fas {{ $tujuanIcon['class'] }} ml-2" title="{{ $tujuanIcon['title'] }}"
                                                        aria-label="{{ $tujuanIcon['title'] }}"></i>
                                                </li>
                                                @endforeach
                                            </ol>
                                            @endif
                                            @elseif ($tujuanInternalItems->isEmpty())
                                            <span>{{ $surat->tujuan_surat ?? '-' }}</span>
                                            @else
                                            <ol class="mb-0 pl-3">
                                                @foreach ($tujuanInternalItems as $tujuan)
                                                <li>
                                                    @if (is_string($tujuan))
                                                    {{ $cleanLeadingNumber($tujuan) }}
                                                    @else
                                                    {{ $cleanLeadingNumber($formatTujuanPenerima($tujuan)) }}
                                                    @endif
                                                    @php $tujuanIcon = $tujuanReadIcon($tujuan); @endphp
                                                    <i class="fas {{ $tujuanIcon['class'] }} ml-2" title="{{ $tujuanIcon['title'] }}"
                                                        aria-label="{{ $tujuanIcon['title'] }}"></i>
                                                </li>
                                                @endforeach
                                            </ol>
                                            @endif
                                            </div>
                                            @if ($canEdit && ! $isSekretarisPendampingView)
                                            <div class="suratkeluar-inline-actions">
                                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                                    data-target="#modalTujuanSuratKeluar">Ubah</button>
                                                @if ($canEditTujuanUrutan)
                                                <button class="btn btn-outline-primary btn-sm ml-1" data-toggle="modal"
                                                    data-target="#modalUrutanTujuanSuratKeluar">Ubah Urutan</button>
                                                @endif
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Tembusan Eksternal --}}
                                <div class="row surat-info-row border-bottom px-4 d-flex align-items-start">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Tembusan</div>
                                    <div class="col-md-9 suratkeluar-info-value-actions">
                                        <div class="suratkeluar-value-with-actions">
                                            <div class="suratkeluar-value-main">
                                            @if ($tembusanDisplayItems->isEmpty())
                                            <span>-</span>
                                            @else
                                                <ol class="mb-0 pl-3 suratkeluar-recipient-list">
                                                @foreach ($tembusanDisplayItems as $tembusanItem)
                                                @php $tembusanIcon = $tembusanReadIcon($tembusanItem['source']); @endphp
                                                <li>
                                                    <div class="suratkeluar-recipient-line">
                                                        <span class="suratkeluar-recipient-line-label">{{ $tembusanItem['label'] }}</span>
                                                        @if ($tembusanIcon !== null)
                                                        <span class="suratkeluar-recipient-line-status">
                                                            <i class="fas {{ $tembusanIcon['class'] }}" title="{{ $tembusanIcon['title'] }}"
                                                                aria-label="{{ $tembusanIcon['title'] }}"></i>
                                                        </span>
                                                        @endif
                                                    </div>
                                                </li>
                                                @endforeach
                                            </ol>
                                            @endif
                                            </div>
                                            @if ($canEdit && ! $isSekretarisPendampingView)
                                            <div class="suratkeluar-inline-actions">
                                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                                    data-target="#modalTembusanSuratKeluar">Ubah</button>
                                                @if ($canEditTembusanUrutan)
                                                <button class="btn btn-outline-primary btn-sm ml-1" data-toggle="modal"
                                                    data-target="#modalUrutanTembusanSuratKeluar">Ubah Urutan</button>
                                                @endif
                                                @if ($canShowDeleteActions)
                                                <button class="btn btn-danger btn-sm" data-toggle="modal"
                                                    data-target="#modalHapusTembusanSuratKeluar">Hapus</button>
                                                @endif
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Perihal --}}
                                <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Perihal</div>
                                    <div class="col-md-9 suratkeluar-info-value-actions">
                                        <div class="suratkeluar-value-with-actions">
                                            <span class="suratkeluar-value-main">{{ $surat->perihal ?? '-' }}</span>
                                            @if ($canEdit && ! $isSekretarisPendampingView)
                                            <div class="suratkeluar-inline-actions">
                                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                                    data-target="#modalPerihalSuratKeluar">Ubah</button>
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Status Disposisi Penerima (jika internal dan sudah selesai / ada riwayat disposisi) --}}
                                @if (!empty($hasDisposisiHistory) || ($surat->isWorkflowSelesai() && ! $isExternal))
                                <div class="row surat-info-row border-bottom px-4 d-flex align-items-center">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Status Disposisi Penerima</div>
                                    <div class="col-md-9 suratkeluar-info-value-actions">
                                        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                                            @if (!empty($hasDisposisiHistory))
                                            <span class="badge badge-success">
                                                Sudah Disposisi &amp; Ditindak Lanjut
                                            </span>
                                            <button type="button" class="btn btn-outline-info btn-xs" data-toggle="modal" data-target="#modalHistoryDisposisi">
                                                <i class="fas fa-list mr-1"></i> Lihat Riwayat
                                            </button>
                                            @else
                                            <span class="badge badge-secondary">
                                                Belum Ada Disposisi / Tindak Lanjut
                                            </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                @endif

                                {{-- Status Pemeriksa --}}
                                <div class="row surat-info-row px-4">
                                    <div class="col-md-3 font-weight-bold surat-info-label">Status Pemeriksa</div>
                                    <div class="col-md-9 suratkeluar-info-person suratkeluar-info-value-actions">
                                        <div class="suratkeluar-value-with-actions">
                                            <div class="suratkeluar-value-main">
                                                @forelse ($statusPemeriksaList ?? [] as $statusPemeriksa)
                                                <div class="suratkeluar-info-person-item">
                                                    <div class="suratkeluar-info-person-heading">
                                                        <span class="suratkeluar-info-person-number">{{ $statusPemeriksa['nomor'] ?? $loop->iteration }}.</span>
                                                        <span class="suratkeluar-info-person-line">{{ $statusPemeriksa['jabatan'] ?? '-' }} - {{ $statusPemeriksa['nama'] ?? '-' }}</span>
                                                    </div>
                                                    @if (!empty($statusPemeriksa['status']))
                                                    <div class="suratkeluar-info-person-note">
                                                        <i class="fas {{ $statusPemeriksa['status_icon_class'] ?? 'fa-eye text-muted' }} mr-1"
                                                            title="{{ $statusPemeriksa['status_icon_title'] ?? 'Status pemeriksa' }}"
                                                            aria-label="{{ $statusPemeriksa['status_icon_title'] ?? 'Status pemeriksa' }}"></i>
                                                        <span class="badge {{ $statusPemeriksa['badge_class'] ?? 'badge-light' }}">
                                                            {{ $statusPemeriksa['status'] }}
                                                        </span>
                                                    </div>
                                                    @endif
                                                </div>
                                                @empty
                                                <div class="suratkeluar-info-person-item">
                                                    <div class="suratkeluar-info-person-heading">
                                                        <span class="suratkeluar-info-person-number">1.</span>
                                                        <span class="suratkeluar-info-person-line">{{ $formatAssignmentPerson($surat->pemeriksa) }}</span>
                                                    </div>
                                                    @if ($isSuratBatalState)
                                                    <div class="suratkeluar-info-person-note">
                                                        <i class="fas fa-ban text-muted mr-1" title="Dibatalkan (surat dibatalkan)"
                                                            aria-label="Dibatalkan (surat dibatalkan)"></i>
                                                        <span class="badge badge-secondary">Tidak Diproses</span>
                                                    </div>
                                                    @elseif (in_array($surat->status_surat, ['draft', 'revisi'], true))
                                                    <div class="suratkeluar-info-person-note">
                                                        <i class="fas fa-eye text-info mr-1" title="Sedang menunggu persetujuan"
                                                            aria-label="Sedang menunggu persetujuan"></i>
                                                        <span class="badge badge-info">Menunggu Persetujuan</span>
                                                    </div>
                                                    @endif
                                                </div>
                                                @endforelse
                                            </div>
                                            @if ($canEdit && ! $isSekretarisPendampingView)
                                            <div class="suratkeluar-inline-actions">
                                                <button class="btn btn-warning btn-sm suratkeluar-pemeriksa-edit" data-toggle="modal"
                                                    data-target="#modalPemeriksaSuratKeluar">Ubah Pemeriksa</button>
                                                @if ($canEditPemeriksaUrutan)
                                                <button class="btn btn-outline-primary btn-sm" data-toggle="modal"
                                                    data-target="#modalUrutanPemeriksaSuratKeluar">Ubah Urutan</button>
                                                @endif
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                @unless ($isSekretarisPendampingView)
                                @include('components.aksi-surat')
                            @endunless
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-isi">
                        <div class="card suratkeluar-tab-card">
                            <div class="card-header suratkeluar-detail-card-header">
                                Dokumen Surat Keluar
                            </div>

                            <div class="card-body">
                                @php
                                    $lampiranFiles = collect($surat->lampiranFile ?? []);
                                    $totalLampiranBytes = $lampiranFiles->sum(static fn($file): int => (int) ($file->ukuran_file ?? 0));
                                    $formatLampiranBytes = static function (int $bytes): string {
                                        if ($bytes <= 0) {
                                            return '-';
                                        }

                                        $units = ['B', 'KB', 'MB', 'GB'];
                                        $size = (float) $bytes;
                                        $unitIndex = 0;

                                        while ($size >= 1024 && $unitIndex < count($units) - 1) {
                                            $size /= 1024;
                                            $unitIndex++;
                                        }

                                        $formatted = $unitIndex === 0
                                            ? (string) (int) $size
                                            : rtrim(rtrim(number_format($size, 2, ',', '.'), '0'), ',');

                                        return $formatted . ' ' . $units[$unitIndex];
                                    };
                                    $totalLampiranSize = $totalLampiranBytes > 0
                                        ? $formatLampiranBytes($totalLampiranBytes)
                                        : '-';
                                @endphp

                                @if ($canEdit && ! $isSekretarisPendampingView)
                                <div class="d-flex justify-content-end flex-wrap mb-2">
                                    <a href="{{ route('suratkeluar.edit.isi', $surat->id_surat_keluar) }}"
                                        class="btn btn-warning btn-sm mr-2">
                                        <i class="bi bi-clipboard"></i> Ubah Isi
                                    </a>
                                    @if ($canShowDeleteActions)
                                    <button class="btn btn-danger btn-sm" data-toggle="modal"
                                        data-target="#modalHapusIsiSuratKeluar">
                                        <i class="bi bi-trash"></i> Hapus Isi
                                    </button>
                                    @endif
                                </div>
                                @endif

                                @include('components.surat.paged-isi-surat', [
                                    'isiSurat' => $surat->isi_surat,
                                ])

                                <div class="suratkeluar-attachment-card">
                                    <div class="suratkeluar-attachment-card-header">
                                        <i class="fas fa-paperclip" aria-hidden="true"></i>
                                        <span>Lampiran Surat</span>
                                    </div>
                                    <div class="suratkeluar-attachment-card-body">
                                        <div class="suratkeluar-attachment-meta">
                                            <div class="suratkeluar-attachment-meta-row">
                                                <div class="font-weight-bold">Jumlah Lampiran</div>
                                                <div>: {{ $surat->lampiran ?? '-' }}</div>
                                            </div>
                                            <div class="suratkeluar-attachment-meta-row">
                                                <div class="font-weight-bold">Jumlah File</div>
                                                <div>: {{ $lampiranFiles->count() }} file</div>
                                            </div>
                                            <div class="suratkeluar-attachment-meta-row">
                                                <div class="font-weight-bold">Total Ukuran</div>
                                                <div>: {{ $totalLampiranSize }}</div>
                                            </div>
                                        </div>

                                        <div id="suratkeluarLampiranListDetail" class="suratkeluar-lampiran-list suratkeluar-lampiran-list--compact">
                                            @if ($surat->lampiranFile->isEmpty())
                                            <p class="suratkeluar-lampiran-empty">Belum ada file lampiran.</p>
                                            @else
                                                @foreach ($surat->lampiranFile as $file)
                                                <div class="suratkeluar-lampiran-item">
                                                    <a href="{{ route('kotakproses.suratkeluar.lampiran.preview', [$surat->id_surat_keluar, $file->id]) }}"
                                                        target="_blank" class="suratkeluar-lampiran-link" title="Lihat file lampiran">
                                                        <span class="suratkeluar-attachment-file-icon">
                                                            <i class="fas fa-file-pdf"></i>
                                                        </span>
                                                        <span class="suratkeluar-lampiran-link-name">{{ $loop->iteration }}. {{ $file->nama_file ?? basename((string) $file->path_file) }}</span>
                                                    </a>

                                                    <div class="suratkeluar-lampiran-actions">
                                                        @if (! empty($file->ukuran_file))
                                                        <span class="text-muted small mr-2">{{ $formatLampiranBytes((int) $file->ukuran_file) }}</span>
                                                        @endif
                                                        <a href="{{ route('kotakproses.suratkeluar.lampiran.preview', [$surat->id_surat_keluar, $file->id]) }}"
                                                            target="_blank" class="btn btn-outline-primary btn-sm" title="Buka dokumen">
                                                            <i class="fas fa-file-alt"></i>
                                                        </a>

                                                        @if ($canDeleteLampiran)
                                                        <button
                                                            type="button"
                                                            class="btn btn-outline-danger btn-sm js-open-hapus-lampiran-suratkeluar"
                                                            data-toggle="modal"
                                                            data-target="#modalKonfirmasiHapusLampiranSuratKeluar"
                                                            data-action="{{ route('kotakproses.suratkeluar.lampiran.destroy', [$surat->id_surat_keluar, $file->id]) }}"
                                                            data-filename="{{ $file->nama_file ?? basename((string) $file->path_file) }}"
                                                            title="Hapus file">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                        @endif
                                                    </div>
                                                </div>
                                                @endforeach
                                            @endif
                                        </div>
                                        @if ($canEdit && ! $isSekretarisPendampingView)
                                        <div class="suratkeluar-lampiran-actions mt-3">
                                            <button type="button" class="btn btn-warning btn-sm mr-2" data-toggle="modal"
                                                data-target="#modalLampiranJumlahSuratKeluar">
                                                Ubah Jumlah Lampiran
                                            </button>
                                            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                                data-target="#modalLampiranFileSuratKeluar">
                                                Ubah File Lampiran
                                            </button>
                                        </div>
                                        @endif
                                        <div class="suratkeluar-attachment-note">
                                            <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>
                                            Lampiran hanya dapat dilihat oleh pihak yang berwenang.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                @unless ($isSekretarisPendampingView)
                                @include('components.aksi-surat')
                            @endunless
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-catatan">
                        <div class="card suratkeluar-tab-card">
                            <div
                                class="card-header suratkeluar-detail-card-header d-flex justify-content-between align-items-center">
                                <span>Catatan Surat</span>
                                @if ((int) (auth()->user()?->id_karyawan ?? 0) === (int) ($surat->pembuat_id ?? 0) && $surat->status_surat === \App\Models\SuratKeluar::STATUS_REVISI)
                                <button class="btn btn-light btn-sm" data-toggle="modal" data-target="#modalBalasCatatanRevisiSuratKeluar">
                                    <i class="fas fa-reply mr-1"></i> Balas Catatan
                                </button>
                                @endif
                            </div>

                            <div class="card-body">
                                @php
                                $timelineCatatan = collect($surat->catatan ?? [])
                                    ->sortBy(static fn ($catatan) => $catatan->created_at?->timestamp ?? 0)
                                    ->values();
                                @endphp

                                @forelse ($timelineCatatan as $catatan)
                                <div class="border rounded p-3 mb-3 bg-white">
                                    <div class="d-flex justify-content-between align-items-start flex-wrap">
                                        @php
                                        $catatanBadge = match ((string) ($catatan->jenis ?? 'umum')) {
                                            'revisi' => ['Catatan Revisi', 'badge-warning'],
                                            'balasan_revisi' => ['Balasan Konseptor', 'badge-info'],
                                            'catatan_penerima' => ['Catatan Penerima', 'badge-secondary'],
                                            default => ['Catatan Surat', 'badge-secondary'],
                                        };
                                        @endphp
                                        <div class="font-weight-bold mr-2 mb-1">{{ $catatanBadge[0] }}</div>
                                        <span class="badge {{ $catatanBadge[1] }}">{{ $catatanBadge[0] }}</span>
                                    </div>
                                    <div class="font-weight-bold">
                                        {{ $formatCatatanAssignmentJabatan($catatan->karyawan) }}
                                    </div>
                                    <div class="text-muted small mb-2">
                                        {{ $catatan->karyawan?->nama_karyawan ?? '-' }}
                                        &bull; {{ $catatan->created_at?->format('d M Y H:i') }}
                                    </div>
                                    <div class="mt-2">
                                        {!! nl2br(e($catatan->catatan)) !!}
                                    </div>
                                </div>
                                @empty
                                <p class="text-muted text-center">Belum ada catatan surat.</p>
                                @endforelse
                            </div>
                            <div class="card-footer">
                                @unless ($isSekretarisPendampingView)
                                @include('components.aksi-surat')
                            @endunless
                            </div>
                        </div>
                    </div>
                </div>

            </div>
</section>

@include('kotakproses.suratkeluar.modals.modal-kepada')
@include('kotakproses.suratkeluar.modals.modal-tembusan')
@include('kotakproses.suratkeluar.modals.modal-catatan')
@include('kotakproses.suratkeluar.modals.modal-balas-catatan-revisi')
@include('kotakproses.suratkeluar.modals.modal-isi')
@include('kotakproses.suratkeluar.modals.modal-lampiran')
@include('kotakproses.suratkeluar.modals.modal-sifat')
@include('kotakproses.suratkeluar.modals.modal-perihal')
@include('kotakproses.suratkeluar.modals.modal-pemeriksa')
@include('kotakproses.suratkeluar.modals.modal-urutan-pemeriksa')
@include('kotakproses.suratkeluar.modals.modal-urutan-tujuan')
@include('kotakproses.suratkeluar.modals.modal-urutan-tembusan')
@include('kotakproses.suratkeluar.modals.modal-penandatangan')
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
@include('kotakproses.suratkeluar.modals.modal-batalkan-final')
@include('kotakproses.suratkeluar.modals.modal-ttd-penandatangan')

@if (!empty($hasDisposisiHistory))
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

        const suratKeluarCandidateCache = {};
        const suratKeluarCandidatePending = {};

        function appendSuratKeluarCandidateOptions($select, items) {
            let hasNew = false;
            items.forEach(function(item) {
                const value = String(item.id || '');

                if (value === '' || $select.find('option[value="' + value.replace(/"/g, '\\"') + '"]').length) {
                    return;
                }

                const option = new Option(item.text || value, value, false, false);
                const $option = $(option);
                $option.attr('data-search', item.search || item.text || '');

                if (item.sort_rank !== undefined) {
                    $option.attr('data-sort-rank', item.sort_rank);
                }

                if (item.sort_jabatan !== undefined) {
                    $option.attr('data-sort-jabatan', item.sort_jabatan);
                }

                if (item.sort_nama !== undefined) {
                    $option.attr('data-sort-nama', item.sort_nama);
                }

                if (item.kode_jabatan_penandatangan !== undefined) {
                    $option.attr('data-kode-jabatan-penandatangan', item.kode_jabatan_penandatangan || '');
                }

                $select.append(option);
                hasNew = true;
            });

            if (hasNew && $select.hasClass('select2-hidden-accessible')) {
                $select.trigger('change.select2');
            }
        }

        function loadSuratKeluarCandidates($select) {
            const url = $select.data('candidates-url');
            const type = $select.data('candidates-type') || 'internal';

            if (!url) {
                return $.Deferred().resolve().promise();
            }

            const cacheKey = url + '::' + type;

            if (suratKeluarCandidateCache[cacheKey]) {
                appendSuratKeluarCandidateOptions($select, suratKeluarCandidateCache[cacheKey]);
                return $.Deferred().resolve().promise();
            }

            if (suratKeluarCandidatePending[cacheKey]) {
                return suratKeluarCandidatePending[cacheKey].done(function(items) {
                    appendSuratKeluarCandidateOptions($select, items);
                });
            }

            suratKeluarCandidatePending[cacheKey] = $.getJSON(url, { type: type })
                .done(function(response) {
                    const items = response && Array.isArray(response.data) ? response.data : [];
                    suratKeluarCandidateCache[cacheKey] = items;
                    appendSuratKeluarCandidateOptions($select, items);
                    return items;
                })
                .then(function(response) {
                    return response && Array.isArray(response.data) ? response.data : [];
                })
                .always(function() {
                    delete suratKeluarCandidatePending[cacheKey];
                });

            return suratKeluarCandidatePending[cacheKey];
        }

        function alignModalSelect2Dropdown($select) {
            const $modal = $select.closest('.modal');
            if (!$modal.length) {
                return;
            }

            const parent = $modal.find('.modal-content')[0];
            const selection = $select.next('.select2-container')[0];
            const dropdown = $modal.find('.select2-container--open .select2-dropdown').last()[0];

            if (!parent || !selection || !dropdown) {
                return;
            }

            const $dropdownContainer = $(dropdown).closest('.select2-container');
            const dropdownHeight = $dropdownContainer.outerHeight() || 0;
            const parentRect = parent.getBoundingClientRect();
            const selectionRect = selection.getBoundingClientRect();
            const parentStyle = window.getComputedStyle(parent);
            const borderLeft = parseFloat(parentStyle.borderLeftWidth) || 0;
            const borderTop = parseFloat(parentStyle.borderTopWidth) || 0;
            const belowSpace = parentRect.bottom - selectionRect.bottom;
            const aboveSpace = selectionRect.top - parentRect.top;
            const openAbove = dropdownHeight > belowSpace && aboveSpace > dropdownHeight;
            const top = openAbove
                ? selectionRect.top - parentRect.top - borderTop - dropdownHeight + parent.scrollTop
                : selectionRect.bottom - parentRect.top - borderTop + parent.scrollTop;
            const left = selectionRect.left - parentRect.left - borderLeft + parent.scrollLeft;
            const width = selectionRect.width;
            const dropdownNode = $dropdownContainer[0];

            dropdownNode.style.setProperty('position', 'absolute', 'important');
            dropdownNode.style.setProperty('top', `${Math.max(0, top)}px`, 'important');
            dropdownNode.style.setProperty('left', `${Math.max(0, left)}px`, 'important');
            dropdownNode.style.setProperty('width', `${Math.max(0, width)}px`, 'important');
            dropdownNode.style.setProperty('transform', 'none', 'important');
            dropdownNode.style.setProperty('z-index', '1060', 'important');
        }

        $('.modal').on('show.bs.modal shown.bs.modal', function() {
            const $lazySelects = $(this).find('.suratkeluar-lazy-candidates');

            $lazySelects.each(function() {
                loadSuratKeluarCandidates($(this));
            });
        });

        $('.select2').each(function() {
            const $select = $(this);
            const isMultiple = $select.prop('multiple') === true;
            const isTagInput = $select.hasClass('suratkeluar-select2-tags');
            const isHybridInput = $select.hasClass('suratkeluar-select2-hybrid');
            const $modal = $select.closest('.modal');
            const dropdownParentSelector = $select.data('dropdown-parent');
            const dropdownParent = $modal.length
                ? $modal.find('.modal-content')
                : (dropdownParentSelector ? $(dropdownParentSelector) : null);

            function select2PersonMatcher(params, data) {
                const term = $.trim(params.term || '').toLowerCase();

                if (term === '') {
                    return data;
                }

                if (!data.element) {
                    return null;
                }

                const searchText = String($(data.element).data('search') || data.text || '').toLowerCase();

                return searchText.includes(term) ? data : null;
            }

            if ($select.hasClass('suratkeluar-modal-penandatangan-select')) {
                return;
            }

            $select.select2({
                width: '100%',
                placeholder: $select.data('placeholder') || 'Cari dan pilih...',
                allowClear: !isMultiple,
                closeOnSelect: (isTagInput || isHybridInput) ? false : !isMultiple,
                minimumResultsForSearch: 0,
                minimumInputLength: 0,
                tags: isTagInput || isHybridInput,
                matcher: $select.hasClass('suratkeluar-select2-person-search') ? select2PersonMatcher : undefined,
                tokenSeparators: (isTagInput || isHybridInput) ? ['\n', ';'] : [],
                dropdownParent: dropdownParent && dropdownParent.length ? dropdownParent : undefined,
                createTag: (isTagInput || isHybridInput) ? function(params) {
                    const term = String(params.term || '').replace(/\s+/g, ' ').trim();

                    if (term === '') {
                        return null;
                    }

                    return {
                        id: isHybridInput ? 'custom:' + term : term,
                        text: term,
                        newTag: true
                    };
                } : undefined,
                language: {
                    noResults: function() {
                        if (isTagInput) {
                            return 'Ketik tujuan lalu tekan Enter';
                        }
                        return 'Data tidak ditemukan';
                    },
                    searching: function() {
                        return 'Mencari...';
                    }
                }
            });

            if ($modal.length) {
                $select.on('select2:open', function() {
                    window.requestAnimationFrame(function() {
                        alignModalSelect2Dropdown($select);
                        window.setTimeout(function() {
                            alignModalSelect2Dropdown($select);
                        }, 10);
                    });
                });
            }

            if (isTagInput) {
                $select.on('change select2:select select2:unselect', function() {
                    syncTagSelectToHidden($select);
                });

                syncTagSelectToHidden($select);
            }

            if (isHybridInput) {
                $select.on('change select2:select select2:unselect', function() {
                    syncHybridSelectToHidden($select);
                });

                syncHybridSelectToHidden($select);
            }

            if (isTagInput || isHybridInput) {
                $select.on('select2:select', function() {
                    clearSelect2SearchTerm($select);

                    window.setTimeout(function() {
                        if ($select.hasClass('select2-hidden-accessible')) {
                            $select.select2('close');
                        }
                    }, 0);
                });
            }
        });

        $(document).on('select2:open', function() {
            const searchField = document.querySelector(
                '.select2-container--open .select2-search__field'
            );

            if (searchField) {
                searchField.focus();
            }
        });

        function clearSelect2SearchTerm($select) {
            window.setTimeout(function() {
                const $container = $select.next('.select2-container');
                $container.find('.select2-search__field').val('').trigger('input');
                $('.select2-container--open .select2-search__field').val('').trigger('input');
            }, 0);
        }

        function syncTagSelectToHidden($select) {
            const targetSelector = $select.data('target-input');

            if (!targetSelector) {
                return;
            }

            const hiddenField = document.querySelector(targetSelector);

            if (!hiddenField) {
                return;
            }

            const values = ($select.val() || [])
                .map(function(item) {
                    return String(item || '').replace(/\s+/g, ' ').trim();
                })
                .filter(function(item) {
                    return item !== '';
                });

            hiddenField.value = values.join('\n');
        }

        function parseHybridCustomValue(value) {
            const normalized = String(value || '').replace(/\s+/g, ' ').trim();

            if (!normalized.startsWith('custom:')) {
                return null;
            }

            const customValue = normalized.slice(7).replace(/\s+/g, ' ').trim();

            return customValue === '' ? null : customValue;
        }

        function collectHybridSelectState($select) {
            const values = ($select.val() || []).map(function(item) {
                return String(item || '').trim();
            }).filter(function(item) {
                return item !== '';
            });

            const customValues = [];
            const payloadValues = [];

            values.forEach(function(item) {
                const customValue = parseHybridCustomValue(item);

                if (customValue === null) {
                    if (!payloadValues.includes(item)) {
                        payloadValues.push(item);
                    }
                    return;
                }

                if (!customValues.includes(customValue)) {
                    customValues.push(customValue);
                }
            });

            return {
                customValues: customValues,
                payloadValues: payloadValues
            };
        }

        function syncHybridSelectToHidden($select) {
            const targetSelector = $select.data('target-input');

            if (!targetSelector) {
                return;
            }

            const hiddenField = document.querySelector(targetSelector);

            if (!hiddenField) {
                return;
            }

            const state = collectHybridSelectState($select);
            hiddenField.value = state.customValues.join('\n');
        }

        function prepareHybridSelectForSubmit($select) {
            const state = collectHybridSelectState($select);
            const targetSelector = $select.data('target-input');
            const hiddenField = targetSelector ? document.querySelector(targetSelector) : null;

            $select.val(state.payloadValues).trigger('change.select2');

            if (hiddenField) {
                hiddenField.value = state.customValues.join('\n');
            }
        }

        $('#modalTujuanSuratKeluar form').on('submit', function() {
            prepareHybridSelectForSubmit($(this).find('select[name="tujuan_internal[]"]'));
            syncTagSelectToHidden($(this).find('select#modal_tujuan_eksternal_tags'));
        });

        $('#modalTembusanSuratKeluar form').on('submit', function() {
            prepareHybridSelectForSubmit($(this).find('select[name="tembusan_ids[]"]'));
            syncTagSelectToHidden($(this).find('select#modal_tembusan_eksternal_tags'));
        });

        const $modalPenandatanganSelect = $('#modal_penandatangan_id');
        const $modalKodeJabatanInput = $('#modal_kode_jabatan_penandatangan');
        const $modalKodeJabatanInfo = $('#modal_kode_jabatan_penandatangan_info');
        const $modalPenandatangan = $('#modalPenandatanganSuratKeluar');
        let hasPenandatanganSelectionInteracted = false;

        function readSelectedKodeJabatanPenandatangan() {
            const $selectedOption = $modalPenandatanganSelect.find(':selected');

            return String(
                $selectedOption.data('kode-jabatan-penandatangan')
                || $selectedOption.attr('data-kode-jabatan-penandatangan')
                || ''
            ).trim();
        }

        function syncModalKodeJabatanPenandatangan(preserveExistingValue = false, showWarning = false) {
            if (! $modalPenandatanganSelect.length || ! $modalKodeJabatanInput.length) {
                return;
            }

            const selectedPenandatanganId = String($modalPenandatanganSelect.val() || '').trim();
            const selectedKodeJabatan = readSelectedKodeJabatanPenandatangan();
            const existingKodeJabatan = String(
                $modalKodeJabatanInput.val()
                || $modalKodeJabatanInput.data('existing-kode-jabatan-penandatangan')
                || $modalKodeJabatanInput.attr('data-existing-kode-jabatan-penandatangan')
                || ''
            ).trim();
            const kodeJabatan = preserveExistingValue
                ? (selectedKodeJabatan || existingKodeJabatan)
                : selectedKodeJabatan;

            $modalKodeJabatanInput.val(kodeJabatan);

            if ($modalKodeJabatanInfo.length) {
                const shouldShowWarning = showWarning
                    && selectedPenandatanganId !== ''
                    && kodeJabatan === '';

                $modalKodeJabatanInfo.toggleClass('d-none', ! shouldShowWarning);
            }
        }

        if ($modalPenandatanganSelect.length) {
            $modalPenandatanganSelect.select2({
                width: '100%',
                placeholder: $modalPenandatanganSelect.data('placeholder') || 'Ketik nama atau jabatan penandatangan...',
                allowClear: true,
                closeOnSelect: true,
                minimumResultsForSearch: 0,
                minimumInputLength: 0,
                dropdownParent: $modalPenandatangan,
                matcher: function(params, data) {
                    const term = $.trim(params.term || '').toLowerCase();

                    if (term === '') {
                        return data;
                    }

                    if (!data.element) {
                        return null;
                    }

                    const searchText = String($(data.element).data('search') || data.text || '').toLowerCase();

                    return searchText.includes(term) ? data : null;
                },
                language: {
                    noResults: function() {
                        return 'Data tidak ditemukan';
                    },
                    searching: function() {
                        return 'Mencari...';
                    }
                }
            });
        }

        $modalPenandatanganSelect.on('change', function() {
            hasPenandatanganSelectionInteracted = true;
            syncModalKodeJabatanPenandatangan(false, hasPenandatanganSelectionInteracted);
        });
        $modalPenandatangan.on('shown.bs.modal', function() {
            hasPenandatanganSelectionInteracted = false;
            loadSuratKeluarCandidates($modalPenandatanganSelect).always(function() {
                syncModalKodeJabatanPenandatangan(true, false);
                setTimeout(function() {
                    $modalPenandatanganSelect.select2('open');
                }, 100);
            });
        });
        syncModalKodeJabatanPenandatangan(true, false);

    });
</script>
@endpush



