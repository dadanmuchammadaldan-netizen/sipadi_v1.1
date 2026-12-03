@extends('layouts.app')

@section('title', 'SIPADI SHS - Detail Surat Tugas')

@php
$suratTugasWorkflowContext = request()->query('workflow');
$suratTugasWorkflowContext = in_array($suratTugasWorkflowContext, ['draft', 'persetujuan', 'finalisasi', 'status'], true)
    ? $suratTugasWorkflowContext
    : match ($surat->status_surat) {
        \App\Models\SuratTugas::STATUS_MENUNGGU_PERSETUJUAN => 'persetujuan',
        \App\Models\SuratTugas::STATUS_MENUNGGU_TTD => 'finalisasi',
        \App\Models\SuratTugas::STATUS_SELESAI,
        \App\Models\SuratTugas::STATUS_BATAL => 'status',
        default => 'draft',
    };
$suratTugasWorkflowLabel = match ($suratTugasWorkflowContext) {
    'persetujuan' => 'Persetujuan',
    'finalisasi' => 'Finalisasi',
    'status' => 'Status',
    default => 'Draft',
};
$suratTugasWorkflowUrl = match ($suratTugasWorkflowContext) {
    'persetujuan' => route('kotakproses.surattugas.persetujuan'),
    'finalisasi' => route('kotakproses.surattugas.finalisasi'),
    'status' => route('kotakproses.surattugas.status'),
    default => route('kotakproses.surattugas.draft'),
};
@endphp

@push('styles')
<style>
    .surattugas-detail-page { color: #172554; font-size: 15px; }
    .surattugas-detail-page .content-header { padding-bottom: .35rem; }
    .surattugas-detail-heading { margin: 0; color: #13234b; font-size: 1.6rem; font-weight: 700; }
    .surattugas-detail-subtitle { margin: .2rem 0 0; color: #71809b; font-size: .95rem; }
    .surattugas-page-actions { display: flex; align-items: center; justify-content: flex-end; gap: .6rem; height: 100%; }
    .surattugas-page-actions .btn { min-height: 2.25rem; border-radius: .35rem; font-size: .9rem; font-weight: 600; }
    .surattugas-page-actions .btn-outline-secondary { color: #263858; border-color: #cbd5e1; background: #f8fafc; }
    .surattugas-page-actions .btn-primary, .surattugas-action-primary { background: #0876cf; border-color: #0876cf; }
    .surattugas-detail-page .dropdown-menu { min-width: 13rem; padding: .4rem; border: 1px solid #dbe4f0; box-shadow: 0 .55rem 1.4rem rgba(25, 55, 95, .14); }
    .surattugas-detail-page .dropdown-item { border-radius: .25rem; color: #243554; font-size: .8rem; }
    .surattugas-detail-page .dropdown-item:hover, .surattugas-detail-page .dropdown-item:focus { color: #075ca6; background: #edf6ff; }

    .surattugas-detail-grid { display: grid; grid-template-columns: minmax(0, 1.03fr) minmax(0, 1fr); gap: .7rem; margin-bottom: .7rem; }
    .surattugas-panel, .surattugas-assignment-panel, .surattugas-content-panel, .surattugas-note-panel, .surattugas-action-panel { border: 1px solid #e0e8f1; border-radius: .55rem; background: #fff; box-shadow: 0 .2rem .7rem rgba(28, 68, 108, .045); }
    .surattugas-panel-header { display: flex; align-items: center; gap: .7rem; min-height: 3.1rem; padding: .65rem .9rem; border-bottom: 1px solid #e8eef5; }
    .surattugas-panel-icon { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 2rem; width: 2rem; height: 2rem; border-radius: .4rem; color: #0876cf; background: #e7f2ff; font-size: .95rem; }
    .surattugas-panel-icon.is-green { color: #159447; background: #e7f8ed; }
    .surattugas-panel-title { margin: 0; color: #17256e; font-size: .96rem; font-weight: 700; }
    .surattugas-panel-subtitle { margin: .08rem 0 0; color: #76839a; font-size: .74rem; }
    .surattugas-panel-body { padding: 0; }
    .surattugas-info-row { display: grid; grid-template-columns: 10.5rem minmax(0, 1fr); min-height: 2.02rem; border-bottom: 1px solid #edf1f5; }
    .surattugas-info-row:last-child { border-bottom: 0; }
    .surattugas-info-label, .surattugas-info-value { padding: .42rem .9rem; font-size: .82rem; line-height: 1.45; }
    .surattugas-info-label { color: #65738d; background: #f6f9fc; font-weight: 600; }
    .surattugas-info-value { min-width: 0; color: #1f2f51; overflow-wrap: anywhere; }
    .surattugas-person-line { display: block; line-height: 1.45; }
    .surattugas-person-name { display: block; color: #1c2c4c; font-weight: 600; }
    .surattugas-person-position { display: block; color: #6d7c95; font-size: .69rem; }

    .surattugas-assignment-panel { margin-bottom: .7rem; background: linear-gradient(100deg, #f0fbf7 0%, #fff 72%); }
    .surattugas-assignment-layout { display: grid; grid-template-columns: minmax(0, .82fr) minmax(0, 1.18fr); gap: .8rem; padding: .7rem .9rem .9rem; }
    .surattugas-assignment-meta { display: grid; align-content: center; gap: .25rem; }
    .surattugas-assignment-meta-row { display: grid; grid-template-columns: 9rem minmax(0, 1fr); min-height: 2rem; align-items: center; }
    .surattugas-assignment-meta-row + .surattugas-assignment-meta-row { border-top: 1px solid #e2f0ea; }
    .surattugas-assignment-meta-label { color: #64758c; font-size: .82rem; font-weight: 600; }
    .surattugas-assignment-meta-value { color: #1c2d4e; font-size: .82rem; font-weight: 600; }
    .surattugas-personil-table { margin: 0; border: 1px solid #e0e8f1; background: #fff; font-size: .8rem; }
    .surattugas-personil-table thead th { color: #1b2b4d; background: #f5f8fb; border-color: #e0e8f1; font-weight: 700; }
    .surattugas-personil-table td { color: #2d3d5b; border-color: #e0e8f1; vertical-align: top; }

    .surattugas-content-panel, .surattugas-note-panel { margin-bottom: .7rem; }
    .surattugas-panel-header-with-action { display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
    .surattugas-document-link { flex: 0 0 auto; color: #0869be; border-color: #99c9f3; font-size: .7rem; font-weight: 600; }
    .surattugas-content-box { min-height: 7rem; margin: .7rem .9rem .9rem; padding: .75rem .9rem; border: 1px solid #e3eaf2; border-radius: .35rem; color: #263656; background: #fff; font-size: .85rem; line-height: 1.65; overflow-wrap: anywhere; }
    .surattugas-content-box p:last-child { margin-bottom: 0; }
    .surattugas-note-body { min-height: 3rem; padding: .8rem .9rem; color: #697892; font-size: .82rem; }
    .surattugas-note-body.has-note { color: #6e5217; background: #fffaf0; }

    .surattugas-action-panel { display: flex; align-items: center; justify-content: space-between; gap: 10pt; margin-top: 10pt; margin-bottom: 10pt; padding: .8rem .95rem; border-color: #bfddfa; background: #edf6ff; }
    .surattugas-action-copy { display: flex; align-items: center; min-width: 0; gap: .65rem; }
    .surattugas-action-copy .surattugas-panel-icon { flex-basis: 2rem; flex-shrink: 0; }
    .surattugas-action-title { margin: 0; color: #075ca6; font-size: .96rem; font-weight: 700; }
    .surattugas-action-subtitle { margin: .1rem 0 0; color: #637696; font-size: .74rem; }
    .surattugas-action-buttons { display: flex; flex: 0 0 auto; flex-wrap: wrap; justify-content: flex-end; gap: .45rem; }
    .surattugas-action-buttons form { margin: 0; }
    .surattugas-action-buttons .btn { min-height: 2.25rem; border-radius: .35rem; font-size: .72rem; font-weight: 600; }
    .surattugas-action-buttons .btn-warning { color: #fff; background: #f39b0b; border-color: #f39b0b; }
    .surattugas-action-buttons .btn-danger { background: #e91e3d; border-color: #e91e3d; }
    .surattugas-empty-action { color: #687994; font-size: .73rem; }
    .surattugas-detail-page .modal-header { color: #fff; background: #0876cf; }
    .surattugas-detail-page .modal-title { font-size: .95rem; font-weight: 700; }
    .surattugas-detail-page .modal-body label { color: #344566; font-size: .75rem; font-weight: 600; }
    .surattugas-detail-page .modal-dialog {
        width: calc(100% - 2rem);
        max-width: 800px !important;
    }
    .surattugas-detail-page .select2-container {
        width: 100% !important;
        font-size: .9rem;
    }
    .surattugas-detail-page .select2-container--default .select2-selection--single {
        height: 44px;
        padding: .45rem .75rem;
        border: 1px solid #80bdff;
        border-radius: .3rem;
        background: #fff;
    }
    .surattugas-detail-page .select2-container--default .select2-selection--single .select2-selection__rendered {
        padding: 0 2rem 0 0;
        color: #59636e;
        line-height: 28px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .surattugas-detail-page .select2-container--default .select2-selection--single .select2-selection__arrow {
        top: 8px;
        right: 8px;
        width: 30px;
        height: 28px;
    }
    .surattugas-detail-page .select2-container--default.select2-container--focus .select2-selection--single,
    .surattugas-detail-page .select2-container--default.select2-container--open .select2-selection--single {
        border-color: #80bdff;
        box-shadow: 0 0 0 .2rem rgba(0, 123, 255, .18);
    }
    .surattugas-detail-page .select2-dropdown {
        z-index: 1060;
        border-color: #80bdff;
        box-shadow: 0 .35rem .9rem rgba(25, 55, 95, .14);
    }
    .surattugas-detail-page .select2-search--dropdown {
        padding: .55rem .7rem;
    }
    .surattugas-detail-page .select2-search--dropdown .select2-search__field {
        height: 38px;
        padding: .35rem .6rem;
        border: 1px solid #ced4da;
        border-radius: .25rem;
        font-size: .85rem;
    }
    .surattugas-detail-page .select2-results__option {
        padding: .55rem .7rem;
        color: #344566;
        font-size: .82rem;
        white-space: normal;
    }
    .surattugas-detail-page .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background: #0876cf;
        color: #fff;
    }
    #suratTugasModalTembusan .modal-dialog {
        max-width: 800px !important;
    }
    #suratTugasModalTembusan .modal-content {
        min-height: 520px;
    }
    #suratTugasModalTembusan .modal-body {
        min-height: 390px;
        padding-bottom: 2rem;
    }
    #suratTugasModalTembusan .select2-container--default .select2-selection--multiple {
        min-height: 48px;
        padding: .35rem .55rem;
        border: 1px solid #80bdff;
        border-radius: .3rem;
    }
    #suratTugasModalTembusan .select2-container--default .select2-selection--multiple .select2-selection__rendered {
        display: flex;
        flex-wrap: wrap;
        gap: .25rem;
    }
    #suratTugasModalTembusan .select2-container--default .select2-selection--multiple .select2-selection__choice {
        margin: .2rem .25rem .2rem 0;
        padding: .25rem .5rem;
        color: #fff;
        border: 0;
        border-radius: .25rem;
        background: #0876cf;
    }
    #suratTugasModalTembusan .select2-results__options {
        max-height: 360px;
        overflow-y: auto;
    }

    .surattugas-draft-layout {
        overflow: hidden;
        border: 1px solid #e0e8f1;
        border-radius: .55rem;
        background: #fff;
        box-shadow: 0 .2rem .7rem rgba(28, 68, 108, .045);
    }

    .surattugas-draft-tabs {
        display: flex;
        align-items: stretch;
        gap: 0;
        padding: 0 .9rem;
        border-bottom: 1px solid #dce5ef;
        background: #fff;
    }

    .surattugas-draft-tabs .nav-item + .nav-item {
        margin-left: .45rem;
        padding-left: .65rem;
        border-left: 1px solid #dce5ef;
    }

    .surattugas-draft-tabs .nav-link {
        display: inline-flex;
        align-items: center;
        gap: .55rem;
        min-height: 3rem;
        padding: .7rem 1.05rem;
        border: 0;
        border-bottom: 3px solid transparent;
        border-radius: 0;
        color: #53627c;
        font-size: .85rem;
        font-weight: 600;
    }

    .surattugas-draft-tabs .nav-link:hover,
    .surattugas-draft-tabs .nav-link:focus {
        color: #0876cf;
        background: #f6faff;
    }

    .surattugas-draft-tabs .nav-link.active {
        color: #0876cf;
        border-bottom-color: #0876cf;
        background: #fff;
    }

    .surattugas-draft-tab-content {
        padding: .8rem;
        background: #f8fbfe;
    }

    .surattugas-draft-main {
        display: block;
        min-height: 0;
    }

    .surattugas-draft-panel {
        overflow: hidden;
        border: 1px solid #e0e8f1;
        border-radius: .45rem;
        background: #fff;
    }

    .surattugas-draft-panel-header {
        display: flex;
        align-items: center;
        gap: .7rem;
        min-height: 3.1rem;
        padding: .65rem .85rem;
        border-bottom: 1px solid #e8eef5;
    }

    .surattugas-draft-panel-header.card-header-bumn {
        justify-content: flex-start !important;
        min-height: 3.35rem;
        padding: .75rem 1rem;
        border-bottom: 4px solid #84C725;
        background: #0067AC;
        color: #fff;
    }

    .surattugas-draft-panel-header.card-header-bumn > span:last-child {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        flex: 1 1 auto;
        min-width: 0;
        margin-right: auto;
        text-align: left;
    }

    .surattugas-draft-panel-header.card-header-bumn .surattugas-panel-icon {
        color: #fff;
        background: rgba(255, 255, 255, .18);
    }

    .surattugas-draft-panel-header.card-header-bumn .surattugas-draft-panel-title {
        color: #fff;
        font-size: 1rem;
    }

    .surattugas-draft-panel-header.card-header-bumn .surattugas-draft-panel-subtitle {
        color: rgba(255, 255, 255, .82);
        font-size: .8rem;
    }

    .surattugas-draft-panel-header.is-green {
        background: linear-gradient(90deg, #f0fbf7 0%, #fff 88%);
    }

    .surattugas-draft-panel-title {
        margin: 0;
        color: #172554;
        font-size: 1rem;
        font-weight: 700;
    }

    .surattugas-draft-panel-subtitle {
        margin: .08rem 0 0;
        color: #76839a;
        font-size: .8rem;
    }

    .surattugas-draft-info-row {
        display: grid;
        grid-template-columns: 11rem minmax(0, 1fr);
        min-height: 2.8rem;
        align-items: stretch;
        border-bottom: 1px solid #edf1f5;
    }

    .surattugas-draft-info-label,
    .surattugas-draft-info-value {
        padding: .65rem .9rem;
        font-size: 1rem;
        line-height: 1.45;
        display: flex;
        align-items: center;
        min-height: 2.8rem;
    }

    .surattugas-draft-info-label {
        color: #63728b;
        background: #f5f8fb;
        font-weight: 600;
        border-right: 1px solid #edf1f5;
        font-size: 1rem;
    }

    .surattugas-draft-info-value {
        min-width: 0;
        color: #273858;
        overflow-wrap: anywhere;
        background: #ffffff;
        font-size: 1rem;
        font-weight: 400;
    }

    .surattugas-draft-info-value.has-edit,
    .surattugas-draft-assignment-value.has-edit {
        justify-content: space-between;
        gap: .75rem;
    }

    .surattugas-edit-text {
        flex: 0 0 auto;
        padding: .18rem .45rem;
        border: 0;
        border-radius: .2rem;
        color: #111827;
        background: #f0ad00;
        font-size: .7rem;
        font-weight: 600;
        text-decoration: none;
    }

    .surattugas-edit-text:hover,
    .surattugas-edit-text:focus {
        color: #111827;
        background: #d99600;
        text-decoration: none;
    }

    .surattugas-edit-badge {
        flex: 0 0 auto;
        padding: .18rem .45rem;
        border: 0;
        border-radius: .2rem;
        color: #111827;
        background: #f0ad00;
        font-size: .7rem;
        font-weight: 600;
        line-height: 1.2;
    }

    .surattugas-edit-badge:hover,
    .surattugas-edit-badge:focus {
        color: #111827;
        background: #d99600;
        text-decoration: none;
    }

    .surattugas-draft-party-block {
        margin-top: .35rem;
        border-top: 1px solid #dfe7ef;
    }

    .surattugas-draft-party-heading {
        margin: 0;
        padding: .75rem .85rem .35rem;
        color: #172554;
        font-size: .9rem;
        font-weight: 700;
    }

    .surattugas-draft-person-name {
        display: block;
        color: #273858;
        font-size: 1rem;
        font-weight: 400;
        line-height: 1.45;
    }

    .surattugas-draft-person-position {
        display: block;
        margin-top: 0;
        color: #273858;
        font-size: 1rem;
        line-height: 1.45;
        font-weight: 400;
    }

    .surattugas-draft-assignment-body {
        padding: 0;
    }

    .surattugas-draft-assignment-row {
        display: grid;
        grid-template-columns: 11rem minmax(0, 1fr);
        min-height: 2.8rem;
        align-items: stretch;
        border-bottom: 1px solid #edf1f5;
    }

    .surattugas-draft-assignment-label,
    .surattugas-draft-assignment-value {
        padding: .65rem .9rem;
        font-size: 1rem;
        line-height: 1.45;
        display: flex;
        align-items: center;
        min-width: 0;
        min-height: 2.8rem;
    }

    .surattugas-draft-assignment-label {
        color: #63728b;
        background: #f5f8fb;
        font-weight: 600;
        border-right: 1px solid #edf1f5;
        margin-left: 0;
        font-size: 1rem;
    }

    .surattugas-draft-assignment-value {
        color: #273858;
        background: #ffffff;
        min-width: 0;
        overflow-wrap: anywhere;
        font-size: 1rem;
        font-weight: 400;
    }

    .surattugas-draft-personil-title {
        margin: .9rem .9rem .5rem;
        color: #172554;
        font-size: 1rem;
        font-weight: 700;
    }

    .surattugas-draft-personil-table {
        margin: 0;
        border: 1px solid #e0e8f1;
        font-size: 1rem;
    }

    .surattugas-draft-personil-table th {
        color: #243554;
        background: #f5f8fb;
        border-color: #e0e8f1;
        font-weight: 700;
    }

    .surattugas-draft-personil-table td {
        color: #2d3d5b;
        border-color: #e0e8f1;
        vertical-align: top;
    }

    .surattugas-panel-title {
        margin: 0;
        color: #17256e;
        font-size: .95rem;
        font-weight: 700;
    }

    .surattugas-panel-subtitle {
        margin: .08rem 0 0;
        color: #76839a;
        font-size: .85rem;
    }

    .surattugas-info-label,
    .surattugas-info-value {
        padding: .42rem .9rem;
        font-size: .85rem;
        line-height: 1.45;
    }

    .surattugas-assignment-meta-label,
    .surattugas-assignment-meta-value {
        font-size: .85rem;
        font-weight: 600;
    }

    .surattugas-assignment-meta-label {
        color: #64758c;
    }

    .surattugas-assignment-meta-value {
        color: #1c2d4e;
    }

    .surattugas-content-box {
        font-size: .85rem;
        line-height: 1.65;
    }

    .surattugas-isi-paper {
        overflow: hidden;
        border: 1px solid #dfe7ef;
        border-radius: .6rem;
        background: #ffffff;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .04);
    }

    .surattugas-isi-paper-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        padding: .85rem 1rem;
        border-bottom: 1px solid rgba(255, 255, 255, .18);
        background: linear-gradient(90deg, #0d4f9f 0%, #1366c5 100%);
        color: #fff;
    }

    .surattugas-isi-paper-header-left {
        display: flex;
        align-items: center;
        gap: .7rem;
        min-width: 0;
    }

    .surattugas-isi-paper-header .surattugas-panel-icon {
        background: rgba(255, 255, 255, .18);
        color: #fff;
        border: 1px solid rgba(255, 255, 255, .2);
    }

    .surattugas-isi-paper-title {
        margin: 0;
        color: #fff;
        font-size: .96rem;
        font-weight: 700;
    }

    .surattugas-isi-paper-subtitle {
        margin: .08rem 0 0;
        color: rgba(255, 255, 255, .8);
        font-size: .72rem;
    }

    .surattugas-isi-paper-body {
        padding: 1rem;
        background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
    }

    .surattugas-isi-document-sheet {
        background: #f3f5f8;
        border: 1px solid #d8dee8;
        border-radius: .55rem;
        padding: 1rem;
    }

    .surattugas-isi-document-sheet__content {
        width: 210mm;
        max-width: 100%;
        min-height: 297mm;
        margin: 0 auto;
        padding: 20mm 18mm 24mm;
        background: #ffffff;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        box-sizing: border-box;
        overflow-wrap: break-word;
    }

    .surattugas-isi-paper-body .surattugas-content-box {
        margin: 0;
        min-height: 0;
        padding: 0;
        border: 0;
        border-radius: 0;
        background: transparent;
        box-shadow: none;
        font-size: 1rem;
        line-height: 1.7;
        color: #1c2e4d;
    }

    .surattugas-isi-paper-body .surattugas-content-box p,
    .surattugas-isi-paper-body .surattugas-content-box li,
    .surattugas-isi-paper-body .surattugas-content-box div {
        line-height: 1.7;
    }

    .surattugas-isi-paper-body .surattugas-content-box p:last-child,
    .surattugas-isi-paper-body .surattugas-content-box ul:last-child,
    .surattugas-isi-paper-body .surattugas-content-box ol:last-child {
        margin-bottom: 0;
    }

    .surattugas-isi-paper-body .surattugas-content-box strong,
    .surattugas-isi-paper-body .surattugas-content-box b {
        color: #172554;
    }

    .surattugas-note-body {
        font-size: .85rem;
    }

    .surattugas-attachment-box {
        margin-top: 1rem;
        border: 1px solid #dfe7ef;
        border-radius: .45rem;
        background: #fff;
        overflow: hidden;
    }

    .surattugas-attachment-header {
        display: flex;
        align-items: center;
        gap: .55rem;
        padding: .7rem .9rem;
        background: #eef7ff;
        border-bottom: 1px solid #dfe7ef;
        color: #0f5eaa;
        font-weight: 700;
        font-size: .9rem;
    }

    .surattugas-attachment-body {
        padding: .9rem 1rem;
        color: #2d3d5b;
        font-size: 1rem;
        line-height: 1.6;
    }

    .surattugas-attachment-summary {
        display: flex;
        flex-wrap: wrap;
        gap: .45rem .8rem;
        margin-bottom: .8rem;
        padding: .55rem .7rem;
        border: 1px solid #e5edf8;
        border-radius: .35rem;
        background: #f7fbff;
        color: #49637d;
        font-size: .78rem;
        font-weight: 600;
    }

    .surattugas-attachment-list {
        display: grid;
        gap: .65rem;
    }

    .surattugas-attachment-item {
        display: flex;
        align-items: center;
        gap: .8rem;
        width: 100%;
        padding: .7rem .8rem;
        border: 1px solid #e5edf8;
        border-radius: .45rem;
        background: #fff;
        color: #1f2f51;
        text-decoration: none;
        transition: all .15s ease;
    }

    .surattugas-attachment-item:hover,
    .surattugas-attachment-item:focus {
        border-color: #bfdcff;
        background: #f8fbff;
        color: #0d4f9f;
        text-decoration: none;
    }

    .surattugas-attachment-file-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.2rem;
        height: 2.2rem;
        border-radius: .45rem;
        background: #edf6ff;
        color: #0d4f9f;
        flex-shrink: 0;
    }

    .surattugas-attachment-file-info {
        display: flex;
        flex-direction: column;
        min-width: 0;
        flex: 1 1 auto;
    }

    .surattugas-attachment-file-name {
        display: block;
        min-width: 0;
        overflow-wrap: anywhere;
        font-weight: 600;
        line-height: 1.35;
    }

    .surattugas-attachment-file-meta {
        display: block;
        color: #5e718c;
        font-size: .72rem;
        line-height: 1.35;
    }

    .surattugas-attachment-file-action {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2rem;
        height: 2rem;
        border-radius: .35rem;
        background: #eef8ef;
        color: #1d7a3e;
        font-size: .8rem;
    }

    .surattugas-attachment-text {
        color: #2d3d5b;
    }

    .surattugas-action-title {
        margin: 0;
        color: #075ca6;
        font-size: .95rem;
        font-weight: 700;
    }

    .surattugas-action-subtitle {
        margin: .1rem 0 0;
        color: #637696;
        font-size: .85rem;
    }

    .surattugas-empty-action {
        color: #687994;
        font-size: .85rem;
    }

    .surattugas-draft-tab-pane {
        min-height: 29rem;
        padding: .8rem;
        border: 1px solid #e0e8f1;
        border-radius: .45rem;
        background: #fff;
    }

    .surattugas-draft-tab-pane.surattugas-isi-tab-pane {
        min-height: 0;
        padding: 0;
        border: 0;
        border-radius: 0;
        background: transparent;
    }

    .surattugas-isi-tab-pane .surattugas-isi-paper {
        border: 0;
        border-radius: 0;
        box-shadow: none;
    }

    .surattugas-isi-tab-pane .surattugas-isi-paper-body {
        padding: .8rem 0 0;
        background: transparent;
    }

    @media (max-width: 991.98px) {
        .surattugas-assignment-layout { grid-template-columns: 1fr; }
    }
    @media (max-width: 767.98px) {
        .surattugas-detail-heading { font-size: 1.3rem; }
        .surattugas-page-actions { justify-content: flex-start; margin-top: .6rem; }
        .surattugas-detail-grid { grid-template-columns: 1fr; }
        .surattugas-detail-page .modal-dialog { width: calc(100% - 1rem); max-width: calc(100% - 1rem) !important; margin: .5rem auto; }
        .surattugas-info-row { grid-template-columns: 8.5rem minmax(0, 1fr); }
        .surattugas-assignment-meta-row { grid-template-columns: 7rem minmax(0, 1fr); }
        .surattugas-panel-header-with-action { align-items: flex-start; flex-direction: column; }
        .surattugas-action-panel { align-items: stretch; flex-direction: column; }
        .surattugas-action-buttons { justify-content: stretch; }
        .surattugas-action-buttons .btn { flex: 1 1 100%; width: 100%; }
        .surattugas-draft-tabs { overflow-x: auto; padding: 0 .35rem; }
        .surattugas-draft-tabs .nav-link { flex: 0 0 auto; padding-left: .7rem; padding-right: .7rem; }
        .surattugas-draft-tab-pane { min-height: 0; }
    }
    @media (max-width: 479.98px) {
        .surattugas-info-row, .surattugas-assignment-meta-row { grid-template-columns: 1fr; }
        .surattugas-info-label { padding-bottom: .15rem; background: #fff; }
        .surattugas-info-value { padding-top: .15rem; }
        .surattugas-draft-info-row, .surattugas-draft-assignment-row { grid-template-columns: 1fr; }
        .surattugas-draft-info-label { padding-bottom: .1rem; background: #fff; }
        .surattugas-draft-info-value { padding-top: .1rem; }
        .surattugas-draft-assignment-label { padding-bottom: .05rem; }
        .surattugas-draft-assignment-value { padding-top: .05rem; }
    }
</style>
@endpush

@section('content')
@php
$currentUserId = (int) (auth()->user()->id_karyawan ?? 0);
$currentAssignmentId = (int) (auth()->user()->current_assignment_id ?? 0);
$isPembuat = (int) ($surat->pembuat_id ?? 0) === $currentUserId;
$activePemeriksa = $surat->pemeriksaRelasi->first(function ($row) use ($surat, $currentUserId, $currentAssignmentId) {
    if ($row->status_pemeriksa !== \App\Models\SuratTugasPemeriksa::STATUS_PENDING) {
        return false;
    }

    $hasPreviousUnapproved = $surat->pemeriksaRelasi->contains(fn ($candidate) =>
        (int) $candidate->urutan < (int) $row->urutan
        && $candidate->status_pemeriksa !== \App\Models\SuratTugasPemeriksa::STATUS_APPROVED
    );

    return ! $hasPreviousUnapproved
        && ((int) $row->karyawan_id === $currentUserId
            || ($currentAssignmentId > 0 && (int) $row->assignment_id === $currentAssignmentId));
});
$isPemeriksa = $activePemeriksa !== null
    || (int) ($surat->pemeriksa_id ?? 0) === $currentUserId
    || ($currentAssignmentId > 0 && (int) ($surat->pemeriksa_assignment_id ?? 0) === $currentAssignmentId);
$isPenandatangan = (int) ($surat->penandatangan_id ?? 0) === $currentUserId || ($currentAssignmentId > 0 && (int) ($surat->penandatangan_assignment_id ?? 0) === $currentAssignmentId);
$canSend = $isPembuat && in_array($surat->status_surat, [\App\Models\SuratTugas::STATUS_DRAFT, \App\Models\SuratTugas::STATUS_REVISI], true);
$canApprovePemeriksa = $isPemeriksa && $surat->status_surat === \App\Models\SuratTugas::STATUS_MENUNGGU_PERSETUJUAN;
$canApprovePenandatangan = $isPenandatangan && $surat->status_surat === \App\Models\SuratTugas::STATUS_MENUNGGU_TTD;
$canReturn = ($isPemeriksa && $surat->status_surat === \App\Models\SuratTugas::STATUS_MENUNGGU_PERSETUJUAN) || ($isPenandatangan && $surat->status_surat === \App\Models\SuratTugas::STATUS_MENUNGGU_TTD);
$returnRoute = $surat->status_surat === \App\Models\SuratTugas::STATUS_MENUNGGU_TTD ? route('kotakproses.surattugas.finalisasi.return', $surat->id_surat_tugas) : route('kotakproses.surattugas.persetujuan.return', $surat->id_surat_tugas);
$canCancel = ($isPembuat || $isPemeriksa || $isPenandatangan) && in_array($surat->status_surat, [\App\Models\SuratTugas::STATUS_DRAFT, \App\Models\SuratTugas::STATUS_REVISI, \App\Models\SuratTugas::STATUS_MENUNGGU_PERSETUJUAN, \App\Models\SuratTugas::STATUS_MENUNGGU_TTD], true);
$suratTugasRefDate = $surat->tanggal_surat ?? $surat->created_at;
$personDisplay = static function ($person, $assignment = null, ?string $snapshotLabel = null) use ($suratTugasRefDate): array {
    $position = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
        karyawan: $person,
        assignment: $assignment,
        snapshotLabel: $snapshotLabel,
        referenceDate: $suratTugasRefDate
    );

    return ['name' => '', 'position' => ($position !== '' && $position !== '-') ? $position : null];
};
$pembuatDisplay = $personDisplay($surat->pembuat, $surat->pembuat?->currentAssignment);
$pemeriksaDisplay = $personDisplay($surat->pemeriksa, $surat->pemeriksaAssignment);
$pemeriksaDisplays = $surat->pemeriksaRelasi->map(fn ($row) => $personDisplay($row->karyawan, $row->assignment));
$penandatanganDisplay = $personDisplay($surat->penandatangan, $surat->penandatanganAssignment);
// Gunakan layout detail terbaru untuk seluruh tahapan Surat Tugas.
$isDraftDetailLayout = true;
$canEditDraftFields = in_array($surat->status_surat, [
    \App\Models\SuratTugas::STATUS_DRAFT,
    \App\Models\SuratTugas::STATUS_REVISI,
    \App\Models\SuratTugas::STATUS_MENUNGGU_PERSETUJUAN,
], true);
$isSuratTugasSelesai = $surat->status_surat === \App\Models\SuratTugas::STATUS_SELESAI;
$actionAvailable = $canSend || $canApprovePemeriksa || $canApprovePenandatangan || $canReturn || $canCancel;
$suratTugasAttachmentDirectories = collect([
    \App\Services\StoragePathService::targetSuratTugasAttachmentDirectory((int) ($surat->id_surat_tugas ?? 0)),
    \App\Services\StoragePathService::legacySuratTugasAttachmentDirectory((int) ($surat->id_surat_tugas ?? 0)),
])->filter()->unique()->values();

$suratTugasAttachmentFiles = collect();
if ((int) ($surat->id_surat_tugas ?? 0) > 0) {
    $suratTugasAttachmentFiles = $suratTugasAttachmentDirectories
        ->flatMap(fn (string $directory) => \Illuminate\Support\Facades\Storage::disk('public')->exists($directory)
            ? \Illuminate\Support\Facades\Storage::disk('public')->files($directory)
            : [])
        ->unique()
        ->map(function (string $path): array {
            $name = basename($path);
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $sizeBytes = \Illuminate\Support\Facades\Storage::disk('public')->size($path);

            return [
                'name' => $name,
                'path' => $path,
                'url' => \Illuminate\Support\Facades\Storage::disk('public')->url($path),
                'extension' => $extension,
                'size_bytes' => $sizeBytes,
            ];
        })
        ->sortBy('name')
        ->values();
}
@endphp

<div class="surattugas-detail-page">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-md-7">
                    <ol class="breadcrumb p-0 mb-1 bg-transparent">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Kotak Proses</li>
                        <li class="breadcrumb-item">Surat Tugas</li>
                        <li class="breadcrumb-item"><a href="{{ $suratTugasWorkflowUrl }}">{{ $suratTugasWorkflowLabel }}</a></li>
                        <li class="breadcrumb-item active">Detail {{ $suratTugasWorkflowLabel }}</li>
                    </ol>
                    <h1 class="surattugas-detail-heading">
                        Detail Surat Tugas
                    </h1>
                </div>
                <div class="col-md-5">
                    <div class="surattugas-page-actions">
                        <a href="{{ $suratTugasWorkflowUrl }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i>Kembali</a>
                        <a href="{{ route('kotakproses.surattugas.cetak', $surat->id_surat_tugas) }}" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="fas fa-print mr-1"></i>Cetak</a>
                        <div class="dropdown">
                            <button type="button" class="btn btn-primary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fas fa-bolt mr-1"></i>Aksi</button>
                            <div class="dropdown-menu dropdown-menu-right">
                                @if ($canSend)
                                    <button type="button" class="dropdown-item" data-toggle="modal" data-target="#suratTugasKirimModal"><i class="fas fa-paper-plane mr-2 text-primary"></i>Kirim ke Pemeriksa</button>
                                @endif
                                @if ($canApprovePemeriksa)
                                    <button type="button" class="dropdown-item" data-toggle="modal" data-target="#suratTugasSetujuiModal"><i class="fas fa-check mr-2 text-success"></i>Setujui Pemeriksaan</button>
                                @endif
                                @if ($canApprovePenandatangan)
                                    <button type="button" class="dropdown-item" data-toggle="modal" data-target="#suratTugasFinalisasiModal"><i class="fas fa-check-double mr-2 text-success"></i>Finalisasi Surat</button>
                                @endif
                                @if ($canReturn)
                                    <button type="button" class="dropdown-item" data-toggle="modal" data-target="#suratTugasCatatanModal"><i class="fas fa-undo mr-2 text-warning"></i>Kembali ke Konseptor</button>
                                @endif
                                @if ($canCancel)
                                    <div class="dropdown-divider"></div>
                                    <form action="{{ route('kotakproses.surattugas.batalkan', $surat->id_surat_tugas) }}" method="POST">@csrf<button type="submit" class="dropdown-item text-danger"><i class="fas fa-times mr-2"></i>Batalkan Surat</button></form>
                                @endif
                                @if (! $actionAvailable)<span class="dropdown-item text-muted">Tidak ada tindakan tersedia</span>@endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @if ($isDraftDetailLayout)
                <div class="surattugas-draft-layout">
                    <ul class="nav surattugas-draft-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="surattugas-info-tab" data-toggle="tab" href="#surattugas-info-pane" role="tab" aria-controls="surattugas-info-pane" aria-selected="true">
                                <i class="far fa-file-alt"></i>Informasi
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="surattugas-isi-tab" data-toggle="tab" href="#surattugas-isi-pane" role="tab" aria-controls="surattugas-isi-pane" aria-selected="false">
                                <i class="far fa-file-alt"></i>Isi Surat Tugas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="surattugas-catatan-tab" data-toggle="tab" href="#surattugas-catatan-pane" role="tab" aria-controls="surattugas-catatan-pane" aria-selected="false">
                                <i class="far fa-comment-alt"></i>Catatan
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content surattugas-draft-tab-content">
                        <div class="tab-pane fade show active" id="surattugas-info-pane" role="tabpanel" aria-labelledby="surattugas-info-tab">
                            <div class="surattugas-draft-main">
                                <article class="surattugas-draft-panel">
                                    <header class="surattugas-draft-panel-header card-header-bumn">
                                        <span class="surattugas-panel-icon"><i class="fas fa-file-alt"></i></span>
                                        <span>
                                            <h2 class="surattugas-draft-panel-title">Informasi Surat</h2>
                                            <p class="surattugas-draft-panel-subtitle">Detail informasi dan klasifikasi surat tugas</p>
                                        </span>
                                    </header>
                                    <div class="surattugas-panel-body">
                                        <div class="surattugas-draft-info-row"><div class="surattugas-draft-info-label">Nomor Surat</div><div class="surattugas-draft-info-value">{{ $surat->nomor_surat ?: 'DRAFT' }}</div></div>
                                        <div class="surattugas-draft-info-row"><div class="surattugas-draft-info-label">Tanggal Surat</div><div class="surattugas-draft-info-value">{{ optional($surat->tanggal_surat)->format('d-m-Y') ?? '-' }}</div></div>
                                        <div class="surattugas-draft-info-row"><div class="surattugas-draft-info-label">Lokasi Surat</div><div class="surattugas-draft-info-value{{ $canEditDraftFields ? ' has-edit' : '' }}"><span>{{ $surat->lokasi_surat ?: '-' }}</span>@if ($canEditDraftFields)<button type="button" class="btn btn-link surattugas-edit-text" data-toggle="modal" data-target="#suratTugasModalLokasiSurat">Ubah</button>@endif</div></div>
                                        <div class="surattugas-draft-info-row"><div class="surattugas-draft-info-label">Perihal</div><div class="surattugas-draft-info-value{{ $canEditDraftFields ? ' has-edit' : '' }}"><span>{{ $surat->perihal ?: '-' }}</span>@if ($canEditDraftFields)<button type="button" class="btn btn-link surattugas-edit-text" data-toggle="modal" data-target="#suratTugasModalPerihal">Ubah</button>@endif</div></div>
                                        <div class="surattugas-draft-info-row"><div class="surattugas-draft-info-label">Kode Naskah</div><div class="surattugas-draft-info-value">{{ $surat->kodeNaskah?->kode_naskah ?? '-' }} - {{ $surat->kodeNaskah?->nama_kodenaskah ?? '-' }}</div></div>
                                        <div class="surattugas-draft-info-row"><div class="surattugas-draft-info-label">Kode Arsip</div><div class="surattugas-draft-info-value{{ $canEditDraftFields ? ' has-edit' : '' }}"><span>{{ $surat->kodeArsip?->kode_arsip ?? '-' }} - {{ $surat->kodeArsip?->nama_kodearsip_display ?? '-' }}</span>@if ($canEditDraftFields)<button type="button" class="btn btn-link surattugas-edit-text" data-toggle="modal" data-target="#suratTugasModalKodeArsip">Ubah</button>@endif</div></div>
                                        <div class="surattugas-draft-info-row"><div class="surattugas-draft-info-label">Sifat Surat</div><div class="surattugas-draft-info-value">{{ $surat->sifat_surat ?: '-' }}</div></div>
                                    </div>
                                    <div class="surattugas-draft-party-block">
                                         <div class="surattugas-draft-info-row"><div class="surattugas-draft-info-label">Tembusan</div><div class="surattugas-draft-info-value{{ $canEditDraftFields ? ' has-edit' : '' }}"><span>{!! filled($surat->tembusan) ? nl2br(e($surat->tembusan)) : '-' !!}</span>@if ($canEditDraftFields)<button type="button" class="btn btn-link surattugas-edit-text" data-toggle="modal" data-target="#suratTugasModalTembusan">Ubah</button>@endif</div></div>
                                        @foreach ([['label' => 'Pembuat', 'people' => collect([$pembuatDisplay])], ['label' => 'Pemeriksa', 'people' => $pemeriksaDisplays->isNotEmpty() ? $pemeriksaDisplays : collect([$pemeriksaDisplay])], ['label' => 'Penandatangan', 'people' => collect([$penandatanganDisplay])]] as $relatedParty)
                                            @php
                                                $editPartyModal = match ($relatedParty['label']) {
                                                    'Pemeriksa' => '#suratTugasModalPemeriksa',
                                                    'Penandatangan' => '#suratTugasModalPenandatangan',
                                                    default => null,
                                                };
                                            @endphp
                                            <div class="surattugas-draft-info-row">
                                                <div class="surattugas-draft-info-label">{{ $relatedParty['label'] }}</div>
                                                <div class="surattugas-draft-info-value{{ $canEditDraftFields && $editPartyModal ? ' has-edit' : '' }}">
                                                    @foreach ($relatedParty['people'] as $person)
                                                        @if ($person['position'])
                                                            <span class="surattugas-draft-person-position">{{ $person['position'] }}</span>
                                                        @else
                                                            <span class="surattugas-draft-person-position text-muted">Jabatan belum ditentukan</span>
                                                        @endif
                                                    @endforeach
                                                    @if ($canEditDraftFields && $editPartyModal)
                                                        <button type="button" class="btn surattugas-edit-badge" data-toggle="modal" data-target="{{ $editPartyModal }}">Ubah</button>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="surattugas-draft-party-block">
                                        <div class="surattugas-draft-assignment-body">
                                            <div class="surattugas-draft-assignment-row"><div class="surattugas-draft-assignment-label">Tanggal Mulai</div><div class="surattugas-draft-assignment-value{{ $canEditDraftFields ? ' has-edit' : '' }}"><span>{{ optional($surat->tanggal_mulai)->format('d-m-Y') ?? '-' }}</span>@if ($canEditDraftFields)<button type="button" class="btn btn-link surattugas-edit-text" data-toggle="modal" data-target="#suratTugasModalTanggal">Ubah</button>@endif</div></div>
                                            <div class="surattugas-draft-assignment-row"><div class="surattugas-draft-assignment-label">Tanggal Selesai</div><div class="surattugas-draft-assignment-value">{{ optional($surat->tanggal_selesai)->format('d-m-Y') ?? '-' }}</div></div>
                                            <div class="surattugas-draft-assignment-row"><div class="surattugas-draft-assignment-label">Tempat Tugas</div><div class="surattugas-draft-assignment-value">{{ $surat->tempat_tugas ?: '-' }}</div></div>
                                            <h3 class="surattugas-draft-personil-title d-flex align-items-center">Personil yang Ditugaskan @if ($canEditDraftFields)<button type="button" class="btn btn-link surattugas-edit-text ml-auto" data-toggle="modal" data-target="#suratTugasModalPersonil">Ubah</button>@endif</h3>
                                            <div class="table-responsive">
                                                <table class="table table-bordered table-sm surattugas-draft-personil-table">
                                                    <thead><tr><th style="width: 3rem;">No</th><th>Assignment Jabatan</th></tr></thead>
                                                    <tbody>
                                                        @forelse ($surat->personil as $personil)
                                                            @php
                                                                $personilJabatanLabel = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                                                    karyawan: $personil->karyawan,
                                                                    assignment: $personil->assignment,
                                                                    snapshotLabel: $personil->jabatan_snapshot,
                                                                    referenceDate: $suratTugasRefDate
                                                                );
                                                                $personilNama = $personil->karyawan?->nama_karyawan;
                                                            @endphp
                                                            <tr>
                                                                <td>{{ $loop->iteration }}</td>
                                                                <td>
                                                                    <strong>{{ $personilJabatanLabel ?: '-' }}</strong>
                                                                    @if ($personilNama)
                                                                        <br><small class="text-muted"><i class="fas fa-user mr-1"></i>{{ $personilNama }}</small>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr><td colspan="2" class="text-center text-muted">Belum ada personil yang ditugaskan.</td></tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="surattugas-isi-pane" role="tabpanel" aria-labelledby="surattugas-isi-tab">
                            <div class="surattugas-draft-tab-pane surattugas-isi-tab-pane">
                                <div class="surattugas-isi-paper">
                                    <div class="surattugas-isi-paper-header">
                                        <div class="surattugas-isi-paper-header-left">
                                            <span class="surattugas-panel-icon"><i class="fas fa-file-alt"></i></span>
                                            <div>
                                                <h3 class="surattugas-isi-paper-title">Isi Surat Tugas</h3>
                                                <p class="surattugas-isi-paper-subtitle">Naskah utama surat tugas</p>
                                            </div>
                                        </div>
                                        @if ($canEditDraftFields)
                                            <a href="{{ route('kotakproses.surattugas.editIsi', $surat->id_surat_tugas) }}" class="btn surattugas-edit-text ml-auto">Ubah</a>
                                        @else
                                            <span class="badge badge-light text-primary font-weight-bold">Draft</span>
                                        @endif
                                    </div>
                                    <div class="surattugas-isi-paper-body">
                                        <div class="surattugas-isi-document-sheet">
                                            <div class="surattugas-isi-document-sheet__content">
                                                <div class="surattugas-content-box">
                                                    {!! filled($surat->isi_surat) ? \App\Services\MemoHtmlSanitizer::optimizeSuratKeluarForDisplay($surat->isi_surat) : '<span class="text-muted">Belum ada isi surat.</span>' !!}
                                                </div>
                                            </div>
                                        </div>

                                        <div class="surattugas-attachment-box">
                                            <div class="surattugas-attachment-header">
                                                <i class="fas fa-paperclip"></i>
                                                <span>Lampiran</span>
                                            </div>
                                            <div class="surattugas-attachment-body">
                                                <div class="surattugas-attachment-summary{{ $canEditDraftFields ? ' has-edit' : '' }}">
                                                    <span>Jumlah Lampiran</span>
                                                    <span>:</span>
                                                    <span>{{ filled($surat->lampiran) ? $surat->lampiran : 'Belum ada jumlah lampiran' }}</span>
                                                    @if ($canEditDraftFields)
                                                        <button type="button" class="btn surattugas-edit-text ml-auto" data-toggle="modal" data-target="#suratTugasModalLampiranJumlah">Ubah</button>
                                                    @endif
                                                </div>

                                                @if ($suratTugasAttachmentFiles->isNotEmpty())
                                                    @if ($suratTugasAttachmentFiles->count() > 3)
                                                        <a href="{{ route('kotakproses.surattugas.lampiran.zip', $surat->id_surat_tugas) }}" class="btn btn-success btn-sm mb-2">
                                                            <i class="fas fa-file-archive mr-1"></i>Download ZIP
                                                        </a>
                                                    @endif
                                                    <div class="surattugas-attachment-list">
                                                        @foreach ($suratTugasAttachmentFiles as $attachmentFile)
                                                            <a href="{{ $attachmentFile['url'] }}" target="_blank" rel="noopener" class="surattugas-attachment-item" title="Buka {{ $attachmentFile['name'] }}">
                                                                <span class="surattugas-attachment-file-icon"><i class="fas fa-file-alt"></i></span>
                                                                <span class="surattugas-attachment-file-info">
                                                                    <span class="surattugas-attachment-file-name">{{ $attachmentFile['name'] }}</span>
                                                                    <span class="surattugas-attachment-file-meta">{{ strtoupper($attachmentFile['extension'] ?: 'FILE') }} • {{ $attachmentFile['size_bytes'] > 0 ? number_format($attachmentFile['size_bytes'] / 1024, 1, ',', '.') . ' KB' : '0 KB' }}</span>
                                                                </span>
                                                                <span class="surattugas-attachment-file-action"><i class="fas fa-file-alt"></i></span>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                    @if ($canEditDraftFields)
                                                        <button type="button" class="btn btn-outline-secondary btn-sm mt-3" data-toggle="modal" data-target="#suratTugasModalLampiranFile">Tambah File Lampiran</button>
                                                    @endif
                                                @else
                                                    <div class="surattugas-attachment-text">
                                                        Belum ada file lampiran.
                                                    </div>
                                                    @if ($canEditDraftFields)
                                                        <button type="button" class="btn btn-outline-secondary btn-sm mt-3" data-toggle="modal" data-target="#suratTugasModalLampiranFile">Tambah File Lampiran</button>
                                                    @endif
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="surattugas-catatan-pane" role="tabpanel" aria-labelledby="surattugas-catatan-tab">
                            <div class="surattugas-draft-tab-pane">
                                @if (filled($surat->alasan_batal))
                                    <div class="surattugas-note-body has-note">
                                        <strong>Catatan Return/Revisi:</strong>
                                        <div class="mt-1">{{ $surat->alasan_batal }}</div>
                                    </div>
                                @else
                                    <div class="surattugas-note-body">Belum ada catatan atau riwayat proses.</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="surattugas-detail-grid">
                    <article class="surattugas-panel">
                        <header class="surattugas-panel-header"><span class="surattugas-panel-icon"><i class="fas fa-file-alt"></i></span><span><h2 class="surattugas-panel-title">Informasi Surat Tugas</h2><p class="surattugas-panel-subtitle">Detail informasi dan klasifikasi surat tugas</p></span></header>
                        <div class="surattugas-panel-body">
                            <div class="surattugas-info-row"><div class="surattugas-info-label">Nomor Surat</div><div class="surattugas-info-value">{{ $surat->nomor_surat ?: 'DRAFT' }}</div></div>
                            <div class="surattugas-info-row"><div class="surattugas-info-label">Tanggal Surat</div><div class="surattugas-info-value">{{ optional($surat->tanggal_surat)->format('d-m-Y') ?? '-' }}</div></div>
                            <div class="surattugas-info-row"><div class="surattugas-info-label">Lokasi Surat</div><div class="surattugas-info-value{{ $canEditDraftFields ? ' has-edit' : '' }}"><span>{{ $surat->lokasi_surat ?: '-' }}</span>@if ($canEditDraftFields)<button type="button" class="btn btn-link surattugas-edit-text" data-toggle="modal" data-target="#suratTugasModalLokasiSurat">Ubah</button>@endif</div></div>
                            <div class="surattugas-info-row"><div class="surattugas-info-label">Perihal</div><div class="surattugas-info-value">{{ $surat->perihal ?: '-' }}</div></div>
                            <div class="surattugas-info-row"><div class="surattugas-info-label">Kode Naskah</div><div class="surattugas-info-value">{{ $surat->kodeNaskah?->kode_naskah ?? '-' }} - {{ $surat->kodeNaskah?->nama_kodenaskah ?? '-' }}</div></div>
                            <div class="surattugas-info-row"><div class="surattugas-info-label">Kode Arsip</div><div class="surattugas-info-value">{{ $surat->kodeArsip?->kode_arsip ?? '-' }} - {{ $surat->kodeArsip?->nama_kodearsip_display ?? '-' }}</div></div>
                            <div class="surattugas-info-row"><div class="surattugas-info-label">Sifat Surat</div><div class="surattugas-info-value">{{ $surat->sifat_surat ?: '-' }}</div></div>
                        </div>
                    </article>

                    <article class="surattugas-panel">
                        <header class="surattugas-panel-header"><span class="surattugas-panel-icon is-green"><i class="fas fa-users"></i></span><span><h2 class="surattugas-panel-title">Pihak Terkait</h2><p class="surattugas-panel-subtitle">Pihak yang terlibat dalam surat tugas</p></span></header>
                        <div class="surattugas-panel-body">
                            <div class="surattugas-info-row"><div class="surattugas-info-label">Tembusan</div><div class="surattugas-info-value{{ $canEditDraftFields ? ' has-edit' : '' }}"><span>{!! filled($surat->tembusan) ? nl2br(e($surat->tembusan)) : '-' !!}</span>@if ($canEditDraftFields)<button type="button" class="btn btn-link surattugas-edit-text" data-toggle="modal" data-target="#suratTugasModalTembusan">Ubah</button>@endif</div></div>
                            @foreach ([['label' => 'Pembuat', 'people' => collect([$pembuatDisplay])], ['label' => 'Pemeriksa', 'people' => $pemeriksaDisplays->isNotEmpty() ? $pemeriksaDisplays : collect([$pemeriksaDisplay])], ['label' => 'Penandatangan', 'people' => collect([$penandatanganDisplay])]] as $relatedParty)
                                <div class="surattugas-info-row">
                                    <div class="surattugas-info-label">{{ $relatedParty['label'] }}</div>
                                    <div class="surattugas-info-value">
                                        @foreach ($relatedParty['people'] as $person)
                                            <span class="surattugas-person-line">@if ($person['position'])<span class="surattugas-person-position">{{ $person['position'] }}</span>@else<span class="surattugas-person-position text-muted">Jabatan belum ditentukan</span>@endif</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </article>
                </div>

                <article class="surattugas-assignment-panel">
                    <header class="surattugas-panel-header"><span class="surattugas-panel-icon is-green"><i class="fas fa-calendar-alt"></i></span><span><h2 class="surattugas-panel-title">Detail Penugasan</h2><p class="surattugas-panel-subtitle">Informasi waktu, tempat, dan personil yang ditugaskan</p></span></header>
                    <div class="surattugas-assignment-layout">
                        <div class="surattugas-assignment-meta">
                            <div class="surattugas-assignment-meta-row"><div class="surattugas-assignment-meta-label"><i class="far fa-calendar-alt mr-1 text-success"></i>Tanggal Mulai</div><div class="surattugas-assignment-meta-value">{{ optional($surat->tanggal_mulai)->format('d-m-Y') ?? '-' }}</div></div>
                            <div class="surattugas-assignment-meta-row"><div class="surattugas-assignment-meta-label"><i class="far fa-calendar-check mr-1 text-success"></i>Tanggal Selesai</div><div class="surattugas-assignment-meta-value">{{ optional($surat->tanggal_selesai)->format('d-m-Y') ?? '-' }}</div></div>
                            <div class="surattugas-assignment-meta-row"><div class="surattugas-assignment-meta-label"><i class="fas fa-map-marker-alt mr-1 text-success"></i>Tempat Tugas</div><div class="surattugas-assignment-meta-value">{{ $surat->tempat_tugas ?: '-' }}</div></div>
                        </div>
                        <div>
                            <h3 class="mb-2 text-primary" style="font-size: .82rem; font-weight: 700;"><i class="fas fa-users mr-1"></i>Personil yang Ditugaskan</h3>
                            <div class="table-responsive"><table class="table table-bordered table-sm surattugas-personil-table"><thead><tr><th style="width: 3rem;">No</th><th>Assignment Jabatan</th></tr></thead><tbody>
                                @forelse ($surat->personil as $personil)
                                    <tr><td>{{ $loop->iteration }}</td><td>{{ \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                        karyawan: $personil->karyawan,
                                        assignment: $personil->assignment,
                                        snapshotLabel: $personil->jabatan_snapshot,
                                        referenceDate: $suratTugasRefDate
                                    ) }}</td></tr>
                                @empty
                                    <tr><td colspan="2" class="text-center text-muted">Belum ada personil yang ditugaskan.</td></tr>
                                @endforelse
                            </tbody></table></div>
                        </div>
                    </div>
                </article>

                <article id="surattugas-isi-surat" class="surattugas-content-panel">
                    <header class="surattugas-panel-header surattugas-panel-header-with-action"><div class="d-flex align-items-center"><span class="surattugas-panel-icon mr-2"><i class="fas fa-file-alt"></i></span><span><h2 class="surattugas-panel-title">Isi Surat</h2><p class="surattugas-panel-subtitle">Isi naskah surat tugas</p></span></div><a href="#surattugas-isi-surat" class="btn btn-outline-primary btn-sm surattugas-document-link"><i class="fas fa-file-alt mr-1"></i>Lihat Dokumen</a></header>
                    <div class="surattugas-isi-paper">
                        <div class="surattugas-isi-paper-header">
                            <div class="surattugas-isi-paper-header-left">
                                <span class="surattugas-panel-icon"><i class="fas fa-file-alt"></i></span>
                                <div>
                                    <h3 class="surattugas-isi-paper-title">Naskah Surat Tugas</h3>
                                    <p class="surattugas-isi-paper-subtitle">Format dokumen siap cetak</p>
                                </div>
                            </div>
                            @if ($canEditDraftFields)
                                <a href="{{ route('kotakproses.surattugas.editIsi', $surat->id_surat_tugas) }}" class="btn surattugas-edit-text ml-auto">Ubah</a>
                            @else
                                <span class="badge badge-light text-primary font-weight-bold">Dokumen</span>
                            @endif
                        </div>
                        <div class="surattugas-isi-paper-body">
                            <div class="surattugas-isi-document-sheet">
                                <div class="surattugas-isi-document-sheet__content">
                                    <div class="surattugas-content-box">{!! filled($surat->isi_surat) ? \App\Services\MemoHtmlSanitizer::optimizeSuratKeluarForDisplay($surat->isi_surat) : '<span class="text-muted">Belum ada isi surat.</span>' !!}</div>
                                </div>
                            </div>
                            <div class="surattugas-attachment-box">
                                <div class="surattugas-attachment-header">
                                    <i class="fas fa-paperclip"></i>
                                    <span>Lampiran</span>
                                </div>
                                <div class="surattugas-attachment-body">
                                    <div class="surattugas-attachment-summary{{ $canEditDraftFields ? ' has-edit' : '' }}">
                                        <span>Jumlah Lampiran</span>
                                        <span>:</span>
                                        <span>{{ filled($surat->lampiran) ? $surat->lampiran : 'Belum ada jumlah lampiran' }}</span>
                                        @if ($canEditDraftFields)
                                            <button type="button" class="btn surattugas-edit-text ml-auto" data-toggle="modal" data-target="#suratTugasModalLampiranJumlah">Ubah</button>
                                        @endif
                                    </div>

                                    @if ($suratTugasAttachmentFiles->isNotEmpty())
                                        @if ($suratTugasAttachmentFiles->count() > 3)
                                            <a href="{{ route('kotakproses.surattugas.lampiran.zip', $surat->id_surat_tugas) }}" class="btn btn-success btn-sm mb-2">
                                                <i class="fas fa-file-archive mr-1"></i>Download ZIP
                                            </a>
                                        @endif
                                        <div class="surattugas-attachment-list">
                                            @foreach ($suratTugasAttachmentFiles as $attachmentFile)
                                                <a href="{{ $attachmentFile['url'] }}" target="_blank" rel="noopener" class="surattugas-attachment-item" title="Buka {{ $attachmentFile['name'] }}">
                                                    <span class="surattugas-attachment-file-icon"><i class="fas fa-file-alt"></i></span>
                                                    <span class="surattugas-attachment-file-info">
                                                        <span class="surattugas-attachment-file-name">{{ $attachmentFile['name'] }}</span>
                                                        <span class="surattugas-attachment-file-meta">{{ strtoupper($attachmentFile['extension'] ?: 'FILE') }} • {{ $attachmentFile['size_bytes'] > 0 ? number_format($attachmentFile['size_bytes'] / 1024, 1, ',', '.') . ' KB' : '0 KB' }}</span>
                                                    </span>
                                                    <span class="surattugas-attachment-file-action"><i class="fas fa-file-alt"></i></span>
                                                </a>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="surattugas-attachment-text">
                                            Belum ada file lampiran.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </article>

                <article class="surattugas-note-panel">
                    <header class="surattugas-panel-header"><span class="surattugas-panel-icon is-green"><i class="fas fa-comment-alt"></i></span><span><h2 class="surattugas-panel-title text-primary">Catatan/Status Proses</h2><p class="surattugas-panel-subtitle">Catatan return atau revisi surat tugas</p></span></header>
                    <div class="surattugas-note-body {{ filled($surat->alasan_batal) ? 'has-note' : '' }}">@if (filled($surat->alasan_batal))<strong>Catatan Return/Revisi:</strong><div class="mt-1">{{ $surat->alasan_batal }}</div>@else Belum ada catatan return/revisi.@endif</div>
                </article>
            @endif

            <article class="surattugas-action-panel">
                <div class="surattugas-action-copy"><span class="surattugas-panel-icon {{ $isSuratTugasSelesai ? 'is-green' : '' }}"><i class="fas {{ $isSuratTugasSelesai ? 'fa-check-circle' : 'fa-clipboard-check' }}"></i></span><span><h2 class="surattugas-action-title">Tindakan pada Surat Tugas</h2><p class="surattugas-action-subtitle">{{ $isSuratTugasSelesai ? 'Surat tugas sudah terdistribusi ke penerima.' : 'Pilih tindakan sesuai dengan proses dan kewenangan Anda.' }}</p></span></div>
                <div class="surattugas-action-buttons">
                    @if ($canSend)<button type="button" class="btn btn-success" data-toggle="modal" data-target="#suratTugasKirimModal"><i class="fas fa-paper-plane mr-1"></i>Kirim ke Pemeriksa</button>@endif
                    @if ($canApprovePemeriksa)<button type="button" class="btn btn-success" data-toggle="modal" data-target="#suratTugasSetujuiModal"><i class="fas fa-check mr-1"></i>Setujui</button>@endif
                    @if ($canApprovePenandatangan)<button type="button" class="btn btn-success" data-toggle="modal" data-target="#suratTugasFinalisasiModal"><i class="fas fa-check mr-1"></i>Finalisasi</button>@endif
                    @if ($canReturn)<button type="button" class="btn btn-primary" data-toggle="modal" data-target="#suratTugasCatatanModal"><i class="fas fa-undo mr-1"></i>Kembali ke Konseptor</button><button type="button" class="btn btn-warning" data-toggle="modal" data-target="#suratTugasCatatanModal"><i class="far fa-comment-alt mr-1"></i>Beri Catatan</button>@endif
                    @if ($canCancel)<form action="{{ route('kotakproses.surattugas.batalkan', $surat->id_surat_tugas) }}" method="POST">@csrf<button type="submit" class="btn btn-danger"><i class="fas fa-times mr-1"></i>Batalkan</button></form>@endif
                    @if ($isSuratTugasSelesai)
                        <span class="badge badge-success px-3 py-2"><i class="fas fa-check mr-1"></i>Selesai</span>
                    @elseif (! $actionAvailable)
                        <span class="surattugas-empty-action">Tidak ada tindakan yang dapat dilakukan pada tahap ini.</span>
                    @endif
                </div>
            </article>
        </div>
    </section>
</div>

@if ($canSend)
<div class="modal fade surattugas-detail-page" id="suratTugasKirimModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Kirim Surat Tugas</h5><button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">Kirim Surat Tugas ini ke pemeriksa?</div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><form action="{{ route('kotakproses.surattugas.kirim', $surat->id_surat_tugas) }}" method="POST">@csrf<button type="submit" class="btn btn-success">Kirim</button></form></div>
    </div></div>
</div>
@endif

@if ($canApprovePemeriksa)
<div class="modal fade surattugas-detail-page" id="suratTugasSetujuiModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Setujui Surat Tugas</h5><button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">Setujui pemeriksaan Surat Tugas ini dan lanjutkan ke proses berikutnya?</div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><form action="{{ route('kotakproses.surattugas.persetujuan.approve', $surat->id_surat_tugas) }}" method="POST">@csrf<button type="submit" class="btn btn-success">Setujui</button></form></div>
    </div></div>
</div>
@endif

@if ($canApprovePenandatangan)
<div class="modal fade surattugas-detail-page" id="suratTugasFinalisasiModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Finalisasi Surat Tugas</h5><button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">Apakah Anda yakin ingin memfinalisasi Surat Tugas ini?</div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><form action="{{ route('kotakproses.surattugas.finalisasi.approve', $surat->id_surat_tugas) }}" method="POST">@csrf<button type="submit" class="btn btn-success">Finalisasi</button></form></div>
    </div></div>
</div>
@endif

@if ($canReturn)
<div class="modal fade surattugas-detail-page" id="suratTugasCatatanModal" tabindex="-1" role="dialog" aria-labelledby="suratTugasCatatanModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="suratTugasCatatanModalLabel">Kembali ke Konseptor</h5><button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div><form action="{{ $returnRoute }}" method="POST">@csrf<div class="modal-body"><label for="suratTugasCatatan">Catatan untuk konseptor</label><textarea id="suratTugasCatatan" name="catatan" class="form-control" rows="4" maxlength="1000" required placeholder="Tuliskan catatan revisi atau alasan pengembalian..."></textarea></div><div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-warning btn-sm"><i class="fas fa-undo mr-1"></i>Simpan Catatan &amp; Kembalikan</button></div></form></div></div>
</div>
@endif

@if ($canEditDraftFields)
    <div class="modal fade surattugas-detail-page" id="suratTugasModalPerihal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('kotakproses.surattugas.updatePerihal', $surat->id_surat_tugas) }}">@csrf @method('PUT')
                <div class="modal-content"><div class="modal-header"><h5 class="modal-title">Ubah Perihal</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="form-group mb-0"><label class="font-weight-bold">Perihal</label><input type="text" name="perihal" class="form-control" required value="{{ old('perihal', $surat->perihal) }}"></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></div>
            </form>
        </div>
    </div>

    <div class="modal fade surattugas-detail-page" id="suratTugasModalKodeArsip" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('kotakproses.surattugas.updateKodeArsip', $surat->id_surat_tugas) }}">@csrf @method('PUT')
                <div class="modal-content"><div class="modal-header"><h5 class="modal-title">Ubah Kode Arsip</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="form-group mb-0"><label class="font-weight-bold">Kode Arsip</label><select name="kodearsip_id" class="form-control surattugas-kodearsip-select" data-placeholder="Cari kode arsip..." required>
                    <option value="">Pilih kode arsip</option>
                    @foreach ((\App\Models\KodeArsip::query()->orderBy('kode_arsip')->get() ?? collect()) as $kodeArsip)
                        <option value="{{ $kodeArsip->id_kodearsip }}" {{ old('kodearsip_id', $surat->kodearsip_id) == $kodeArsip->id_kodearsip ? 'selected' : '' }}>{{ $kodeArsip->kode_arsip }} - {{ $kodeArsip->nama_kodearsip_display }}</option>
                    @endforeach
                </select></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></div>
            </form>
        </div>
    </div>

    <div class="modal fade surattugas-detail-page" id="suratTugasModalPemeriksa" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('kotakproses.surattugas.updatePemeriksa', $surat->id_surat_tugas) }}">@csrf @method('PUT')
                <div class="modal-content"><div class="modal-header"><h5 class="modal-title">Ubah Pemeriksa</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="form-group mb-0"><label class="font-weight-bold">Pemeriksa</label><select name="pemeriksa_assignment_ids[]" class="form-control surattugas-select2-multiple" multiple required>
                    @foreach ($assignmentOptions as $assignment)
                        <option value="{{ $assignment->id }}" @selected($surat->pemeriksaRelasi->contains(fn ($row) => (int) $row->assignment_id === (int) $assignment->id) || (!$surat->pemeriksaRelasi->count() && (int) $surat->pemeriksa_assignment_id === (int) $assignment->id))>{{ $assignment->displayJabatanLabel() }} - {{ $assignment->karyawan?->nama_karyawan }}</option>
                    @endforeach
                </select></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></div>
            </form>
        </div>
    </div>

    <div class="modal fade surattugas-detail-page" id="suratTugasModalPenandatangan" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('kotakproses.surattugas.updatePenandatangan', $surat->id_surat_tugas) }}">@csrf @method('PUT')
                <div class="modal-content"><div class="modal-header"><h5 class="modal-title">Ubah Penandatangan</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="form-group mb-0"><label class="font-weight-bold">Penandatangan</label><select name="penandatangan_assignment_id" class="form-control surattugas-assignment-select" data-placeholder="Cari penandatangan..." required>
                    <option value="">Pilih penandatangan</option>
                    @foreach ($assignmentOptions as $assignment)
                        <option value="{{ $assignment->id }}" {{ old('penandatangan_assignment_id', $surat->penandatangan_assignment_id) == $assignment->id ? 'selected' : '' }}>{{ $assignment->displayJabatanLabel() }} - {{ $assignment->karyawan?->nama_karyawan }}</option>
                    @endforeach
                </select></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></div>
            </form>
        </div>
    </div>

    <div class="modal fade surattugas-detail-page" id="suratTugasModalTanggal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('kotakproses.surattugas.updateTanggal', $surat->id_surat_tugas) }}">@csrf @method('PUT')
                <div class="modal-content"><div class="modal-header"><h5 class="modal-title">Ubah Tanggal &amp; Tempat Tugas</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="form-group"><label class="font-weight-bold">Tanggal Mulai</label><input type="date" name="tanggal_mulai" class="form-control" required value="{{ old('tanggal_mulai', optional($surat->tanggal_mulai)->format('Y-m-d')) }}"></div><div class="form-group"><label class="font-weight-bold">Tanggal Selesai</label><input type="date" name="tanggal_selesai" class="form-control" required value="{{ old('tanggal_selesai', optional($surat->tanggal_selesai)->format('Y-m-d')) }}"></div><div class="form-group mb-0"><label class="font-weight-bold">Tempat Tugas</label><input type="text" name="tempat_tugas" class="form-control" value="{{ old('tempat_tugas', $surat->tempat_tugas) }}" placeholder="Lokasi penugasan"></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></div>
            </form>
        </div>
    </div>

    <div class="modal fade surattugas-detail-page" id="suratTugasModalLokasiSurat" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('kotakproses.surattugas.updateLokasiSurat', $surat->id_surat_tugas) }}">@csrf @method('PUT')
                <div class="modal-content"><div class="modal-header"><h5 class="modal-title">Ubah Lokasi Surat</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="form-group mb-0"><label class="font-weight-bold">Lokasi Surat</label><input type="text" name="lokasi_surat" class="form-control" value="{{ old('lokasi_surat', $surat->lokasi_surat) }}" placeholder="Contoh: Sukamandi" maxlength="255"></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></div>
            </form>
        </div>
    </div>

    <div class="modal fade surattugas-detail-page" id="suratTugasModalTembusan" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('kotakproses.surattugas.updateTembusan', $surat->id_surat_tugas) }}">@csrf @method('PUT')
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">Ubah Tembusan</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div>
                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label class="font-weight-bold">Tembusan</label>
                            @php
                                $legacyTembusan = collect(preg_split('/\r\n|\r|\n/', (string) ($surat->tembusan ?? '')))
                                    ->map(fn ($label) => trim($label))
                                    ->filter()
                                    ->all();
                            @endphp
                            <select name="tembusan_assignment_ids[]" class="form-control surattugas-assignment-select surattugas-select2-multiple surattugas-tembusan-select" multiple data-placeholder="Pilih tembusan...">
                                @foreach ($assignmentOptions as $assignment)
                                    @php
                                        $assignmentLabel = trim($assignment->displayJabatanLabel());
                                        $isSelectedTembusan = in_array((string) $assignment->id, old('tembusan_assignment_ids', []), true)
                                            || in_array($assignmentLabel, $legacyTembusan, true);
                                    @endphp
                                    <option value="{{ $assignment->id }}" data-search="{{ $assignmentLabel }} {{ $assignment->karyawan?->nama_karyawan }}" @selected($isSelectedTembusan)>
                                        {{ $assignmentLabel }} - {{ $assignment->karyawan?->nama_karyawan }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">Pilih satu atau lebih tembusan.</small>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade surattugas-detail-page" id="suratTugasModalPersonil" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document" style="max-width: 640px;">
            <form method="POST" action="{{ route('kotakproses.surattugas.updatePersonil', $surat->id_surat_tugas) }}">@csrf @method('PUT')
                <div class="modal-content"><div class="modal-header"><h5 class="modal-title">Ubah Personil yang Ditugaskan</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="form-group mb-0"><label class="font-weight-bold">Personil</label><select name="personil_assignment_ids[]" class="form-control" multiple size="8" required>
                    @foreach ($assignmentOptions as $assignment)
                        <option value="{{ $assignment->id }}" {{ in_array((string) $assignment->id, old('personil_assignment_ids', $surat->personil->pluck('assignment_id')->all()), true) ? 'selected' : '' }}>{{ $assignment->displayJabatanLabel() }} - {{ $assignment->karyawan?->nama_karyawan }}</option>
                    @endforeach
                </select><small class="form-text text-muted">Pilih satu atau lebih personil. Tekan Ctrl/Cmd untuk seleksi berganda.</small></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></div>
            </form>
        </div>
    </div>

    <div class="modal fade surattugas-detail-page" id="suratTugasModalLampiranJumlah" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('kotakproses.surattugas.updateLampiranJumlah', $surat->id_surat_tugas) }}">@csrf @method('PUT')
                <div class="modal-content"><div class="modal-header"><h5 class="modal-title">Ubah Jumlah Lampiran</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="form-group mb-0"><label class="font-weight-bold">Jumlah Lampiran</label><input type="text" name="lampiran" class="form-control" value="{{ old('lampiran', $surat->lampiran ?? '') }}" placeholder="Contoh: 2 bundel"></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></div>
            </form>
        </div>
    </div>

    <div class="modal fade surattugas-detail-page" id="suratTugasModalLampiranFile" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document" style="max-width: 560px;">
            <form method="POST" action="{{ route('kotakproses.surattugas.lampiran.store', $surat->id_surat_tugas) }}" enctype="multipart/form-data">@csrf
                <div class="modal-content"><div class="modal-header"><h5 class="modal-title">Tambah File Lampiran</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="form-group mb-0"><label class="font-weight-bold">Pilih File</label><input type="file" name="lampiran_file[]" class="form-control-file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.zip,.rar,.txt"><small class="form-text text-muted">File akan ditambahkan ke daftar lampiran surat tugas. Untuk lebih dari 3 file, sistem akan menampilkan ZIP download.</small></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Upload</button></div></div>
            </form>
        </div>
    </div>
@endif

@push('scripts')
    <script>
        $(function () {
            function initializeSuratTugasKodeArsip() {
                $('.surattugas-kodearsip-select, .surattugas-assignment-select').each(function () {
                    const $select = $(this);
                    const isMultiple = $select.prop('multiple') === true;
                    const manualOpenOnly = $select.hasClass('surattugas-tembusan-select');
                    let allowManualOpen = false;
                    let modalReadyForManualOpen = !manualOpenOnly;

                    if ($select.hasClass('select2-hidden-accessible')) {
                        return;
                    }

                    if (manualOpenOnly) {
                        $select.on('select2:opening.surattugasTembusan', function (event) {
                            if (!modalReadyForManualOpen || !allowManualOpen) {
                                event.preventDefault();
                            }
                        });
                    }

                    $select.select2({
                        width: '100%',
                        placeholder: $select.data('placeholder') || 'Cari dan pilih...',
                        allowClear: !isMultiple,
                        closeOnSelect: !isMultiple,
                        minimumResultsForSearch: 0,
                        dropdownParent: $select.closest('.modal').find('.modal-content'),
                        language: {
                            noResults: function () {
                                return 'Data tidak ditemukan';
                            },
                            searching: function () {
                                return 'Mencari...';
                            }
                        }
                    });

                    if (manualOpenOnly) {
                        $select.next('.select2-container').on('mousedown.surattugasTembusan keydown.surattugasTembusan', function () {
                            if (!modalReadyForManualOpen) {
                                return;
                            }

                            allowManualOpen = true;
                            window.setTimeout(function () {
                                allowManualOpen = false;
                            }, 250);
                        });

                        function closeAutoOpenedTembusanDropdown() {
                            if ($select.hasClass('select2-hidden-accessible')) {
                                $select.select2('close');
                                $select.next('.select2-container').find('.select2-search__field').blur();
                            }
                        }

                        closeAutoOpenedTembusanDropdown();
                        window.setTimeout(closeAutoOpenedTembusanDropdown, 0);
                        window.setTimeout(closeAutoOpenedTembusanDropdown, 80);
                        window.setTimeout(function () {
                            modalReadyForManualOpen = true;
                            closeAutoOpenedTembusanDropdown();
                        }, 250);
                    }
                });
            }

            $('.surattugas-detail-page').on('shown.bs.modal', initializeSuratTugasKodeArsip);
            $('.surattugas-detail-page').on('hidden.bs.modal', function () {
                const $select = $(this).find('.surattugas-kodearsip-select, .surattugas-assignment-select');

                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.off('.surattugasTembusan');
                    $select.next('.select2-container').off('.surattugasTembusan');
                    $select.select2('close').select2('destroy');
                }
            });
        });
    </script>
@endpush
@endsection
