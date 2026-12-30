@extends('layouts.app')

@section('title', 'SIPADI SHS - ' . ($pageContext['title'] ?? 'Detail Memorandum'))

@push('styles')
@endpush

@push('styles')
<style>
/* ===================================================== */
/* TAB STYLE */
/* ===================================================== */
.nav-tabs .nav-link.active {
    background-color: #0d6efd;
    color: #fff;
    font-weight: 600;
}

.nav-tabs .nav-link {
    color: #0d6efd;
}

.memo-page-header {
    margin-bottom: 1rem;
}

.memo-page-header-main {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    margin-bottom: 0.75rem;
}

.memo-page-title {
    color: #212529;
    font-weight: 600;
    margin-bottom: 0;
}

.memo-page-breadcrumb {
    color: #6c757d;
}

.memo-page-breadcrumb .breadcrumb-item,
.memo-page-breadcrumb .breadcrumb-item a {
    color: #6c757d;
}

.memo-page-breadcrumb .breadcrumb-item.active {
    color: #0d6efd;
    font-weight: 700;
}

.memo-breadcrumb-rows {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.2rem;
}

.memo-breadcrumb-row {
    margin-bottom: 0;
    padding: 0;
    background: transparent;
}

.memo-page-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.memo-page-actions .btn {
    min-width: 0;
}

.memo-page-actions {
    margin-bottom: 0;
}

.disposisi-header-wrap {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    width: 100%;
    flex-wrap: nowrap;
}

.disposisi-header-actions {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    flex: 0 0 auto;
    white-space: nowrap;
}

.btn-buat-disposisi-soft {
    background: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.75);
    color: #0f4c81;
    font-weight: 600;
}

.btn-buat-disposisi-soft:hover,
.btn-buat-disposisi-soft:focus {
    background: #f4f8fc;
    color: #0b3d69;
}

.disposisi-readonly-card {
    width: 100%;
}

.disposisi-readonly-card .card-body {
    width: 100%;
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
    color: #7c8ca2;
}

.disposisi-divider {
    margin: 0 0 16px;
    border-top: 1px solid #d9dde3;
}

.disposisi-detail-list {
    margin-top: 0;
}

.disposisi-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.disposisi-actions .btn,
.disposisi-actions .disabled {
    border-radius: 4px;
}

.disposisi-print-row {
    margin-bottom: 14px;
}

.detail-info-row {
    padding: 12px 0;
    border-bottom: 1px solid #eef1f4;
}

.detail-info-row:last-child {
    border-bottom: 0;
}

.detail-list {
    margin: 0;
    padding-left: 18px;
}

.detail-list li+li {
    margin-top: 6px;
}

.disposisi-response-box {
    border: 1px solid #e7ebf0;
    border-radius: 8px;
    background: #fbfcfe;
    padding: 14px 16px;
}

.memo-section-card .card-body,
.memo-section-card .card-body .row,
.memo-section-card .card-body .col-md-9,
.memo-section-card .card-body .col-lg-8 {
    color: #212529;
}

.memo-section-card .card-body .text-muted {
    color: #212529 !important;
}

/* ===================================================== */
/* SECTION TITLE */
/* ===================================================== */
.section-title {
    background: #0d6efd;
    color: #fff;
    padding: 10px 15px;
    font-weight: 600;
    border-radius: 4px 4px 0 0;
}

/* ===================================================== */
/* ROW INFORMASI */
/* ===================================================== */
.info-row {
    padding: 12px 0;
    border-bottom: 1px solid #eee;
    word-wrap: break-word;
}

.info-label {
    font-weight: 600;
    color: #212529;
}

.info-row .col-md-8,
.info-row .col-lg-8,
.detail-info-row .col-md-8,
.detail-info-row .col-lg-8 {
    color: #212529;
    font-size: 0.98rem;
}

.detail-info-label {
    color: #212529;
    font-size: 0.98rem;
}

.memo-detail-value,
.memo-detail-value b,
.memo-detail-value strong,
.memo-detail-value small,
.memo-detail-value span {
    color: #212529;
    font-weight: 400 !important;
}

.memo-detail-muted {
    color: #212529 !important;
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
}

.surat-a4-sheet__content p,
.surat-a4-sheet__content li {
    line-height: 1.45;
}

.memo-person-display {
    display: inline !important;
    line-height: 1.5;
    word-break: normal;
}

.memo-person-display__role {
    display: inline !important;
    font-weight: 700 !important;
    color: #212529 !important;
}

.memo-person-display__separator {
    display: inline !important;
    color: #6c757d !important;
    margin: 0 4px !important;
    font-weight: normal !important;
}

.memo-person-display__name {
    display: inline !important;
    color: #495057 !important;
    font-size: 0.95rem !important;
    font-weight: 500 !important;
}

.memo-recipient-list {
    margin: 0;
    padding-left: 1.55rem;
}

.memo-recipient-list > li {
    padding-left: 0.35rem;
    margin-bottom: 0.75rem;
    word-break: break-word;
    overflow-wrap: anywhere;
}

.memo-recipient-list > li:last-child {
    margin-bottom: 0;
}

.memo-recipient-item {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 0.5rem;
    width: 100%;
}

.memo-recipient-item > .memo-person-display {
    flex: 1 1 auto;
    min-width: 0;
    word-break: break-word;
    overflow-wrap: anywhere;
}

.memo-recipient-status-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 1.5rem;
    padding: 0.2rem 0.6rem;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 600;
    line-height: 1.2;
    white-space: nowrap;
}

.memo-recipient-status-badge.is-read {
    background: #eaf6ee;
    color: #2f6b45;
    border: 1px solid #cfe7d7;
}

.memo-recipient-status-badge.is-unread {
    background: #fff1f2;
    color: #a4283a;
    border: 1px solid #f4c2ca;
}

.memo-recipient-status-badge.is-custom {
    background: #f1f3f5;
    color: #495057;
    border: 1px solid #ced4da;
}

.info-row .col-md-9,
.info-row .col-lg-8,
.info-row .col-md-9 b,
.info-row .col-md-9 strong,
.info-row .col-md-9 small,
.info-row .col-md-9 span {
    color: #212529 !important;
}

.info-row .col-md-9 .memo-person-display__role,
.info-row .col-lg-8 .memo-person-display__role,
.detail-info-row .memo-person-display__role {
    font-weight: 700 !important;
}

.info-row .col-md-9 .memo-person-display__name,
.info-row .col-lg-8 .memo-person-display__name,
.detail-info-row .memo-person-display__name {
    font-weight: 500 !important;
    color: #495057 !important;
}

.info-row > .col-md-9,
.detail-info-row > .col-md-9 {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.memo-section-card .section-title {
    background: #0067AC;
    border-top: 4px solid #84C725;
}

/* tombol kecil ubah */
.btn-ubah {
    display: inline-flex;
    align-items: center;
    align-self: flex-end;
    margin-top: 8px !important;
    margin-right: 0 !important;
    margin-bottom: 0;
    margin-left: auto !important;
    padding: 3px 12px;
    font-size: 12px;
    border-radius: 20px;
}

.memo-distribusi-badge {
    display: inline-flex;
    align-items: center;
    border-radius: 999px;
    padding: 0.38rem 0.7rem;
    font-size: 0.74rem;
    font-weight: 600;
    line-height: 1;
}

.memo-distribusi-badge--soft-success {
    background: #eaf6ee;
    color: #2f6b45;
    border: 1px solid #cfe7d7;
}

.memo-distribusi-badge--soft-muted {
    background: #f1f3f5;
    color: #6c757d;
    border: 1px solid #dee2e6;
}

.lampiran-list {
    display: grid;
    gap: 0.15rem;
}

.lampiran-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.1rem 0;
}

.lampiran-link {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    min-width: 0;
    color: #0d6efd;
    text-decoration: none;
    line-height: 1.25;
}

.lampiran-link:hover,
.lampiran-link:focus {
    color: #0a58ca;
    text-decoration: underline;
}

.lampiran-link__name {
    overflow-wrap: anywhere;
}

.lampiran-action {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    flex: 0 0 auto;
}

.lampiran-action .btn-sm {
    padding: 0.18rem 0.38rem;
}

/* ===================================================== */
/* BOX ISI MEMO */
/* ===================================================== */
.content-box {

    .detail-info-row:last-child {
        border-bottom: 0;
    }

    .detail-info-label {
        font-weight: 600;
        color: #55606d;
    }

    color: #2f3a45;
    line-height: 1.65;
}

.disposisi-tembusan-empty {
    color: #6c757d;
}

.disposisi-summary-card {
    border: 2px solid #5f6975;
    border-radius: 0.5rem;
    padding: 1rem 1.1rem;
    background: #fff;
}

.disposisi-summary-card+.disposisi-summary-card {
    margin-top: 0.75rem;
}

.disposisi-summary-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
    margin-bottom: 0.75rem;
}

.disposisi-summary-card-body {
    display: grid;
    gap: 0.45rem;
}

.disposisi-summary-line {
    line-height: 1.55;
    color: #2f3a45;
}

.disposisi-summary-line strong {
    color: #55606d;
}

.memo-main-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    align-items: center;
    gap: 0.75rem;
    padding: 0.5rem 1rem 1rem;
}

.disposisi-summary-date {
    color: #6c757d;
    font-size: 0.875rem;
    white-space: nowrap;
    text-align: right;
}

.select2-container--default .select2-selection--multiple.disposisi-select2-multiple {
    min-height: 38px;
    padding: 4px 8px;
    border: 1px solid #ced4da;
    border-radius: 0.25rem;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 4px;
}

.select2-container--default .select2-selection--multiple.disposisi-select2-multiple .select2-selection__rendered {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 4px;
    padding: 0;
    margin: 0;
    width: 100%;
}

.select2-container--default .select2-selection--multiple.disposisi-select2-multiple .select2-search--inline {
    display: inline-flex;
    align-items: center;
    min-height: 28px;
    margin: 0;
}

.select2-container--default .select2-selection--multiple.disposisi-select2-multiple .select2-search__field {
    min-width: 180px !important;
    height: 28px;
    margin-top: 0 !important;
    padding: 0 2px;
}

.select2-container--default .select2-selection--multiple.disposisi-select2-multiple .select2-selection__choice {
    margin-top: 0;
    margin-right: 4px;
}

.memo-note-section+.memo-note-section {
    margin-top: 1rem;
}

.memo-note-section-title {
    color: #495057;
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 0.6rem;
}

.memo-note-card {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
    margin-bottom: 12px;
    padding: 14px 16px;
    background: #fff;
}

.memo-note-card__top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
}

.memo-note-card__heading {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.65rem;
}

.memo-note-card__label {
    color: #1f2937;
    font-size: 0.98rem;
    font-weight: 700;
}

.memo-note-card__date {
    color: #6b7280;
    font-size: 0.84rem;
    line-height: 1.4;
    text-align: right;
    white-space: nowrap;
}

.memo-note-card__role {
    color: #4b5563;
    font-size: 0.85rem;
    font-weight: 600;
    margin-bottom: 0.15rem;
}

.memo-note-card__title {
    color: #111827;
    font-weight: 700;
    line-height: 1.35;
}

.memo-note-card__meta {
    color: #6b7280;
    font-size: 0.84rem;
    line-height: 1.4;
}

.memo-note-card__body {
    border-top: 1px solid #e5e7eb;
    color: #1f2937;
    line-height: 1.6;
    margin-top: 10px;
    padding-top: 10px;
}

.memo-note-card__badge {
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    font-size: 0.72rem;
    font-weight: 700;
    line-height: 1;
    padding: 0.28rem 0.5rem;
}

.memo-note-card__badge--warning {
    background: #fff3cd;
    color: #856404;
}

.memo-note-card__badge--primary {
    background: #dbeafe;
    color: #1d4ed8;
}

.memo-note-card__badge--secondary {
    background: #e5e7eb;
    color: #4b5563;
}

.memo-note-card__badge--danger {
    background: #fee2e2;
    color: #b91c1c;
}

.memo-note-card__badge--dark {
    background: #111827;
    color: #fff;
}

@media (max-width: 767.98px) {
    .content-wrapper,
    .memo-detail-mobile,
    .memo-detail-mobile .content-header,
    .memo-detail-mobile .content,
    .memo-detail-mobile .container-fluid,
    .memo-detail-mobile .memo-detail-shell,
    .memo-detail-mobile .memo-detail-shell > .container-fluid {
        padding-left: 6px !important;
        padding-right: 6px !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
        max-width: none !important;
        width: 100% !important;
    }

    .memo-page-header {
        margin-bottom: 0.75rem;
    }

    .memo-page-header-main {
        flex-direction: column;
        align-items: stretch;
        gap: 0.5rem;
        margin-bottom: 0.5rem;
    }

    .memo-page-title {
        font-size: 1.4rem;
        line-height: 1.2;
    }

    .memo-page-breadcrumb {
        font-size: 0.82rem;
        overflow-wrap: anywhere;
    }

    .memo-breadcrumb-rows {
        align-items: flex-start;
    }

    .memo-page-actions {
        justify-content: flex-start;
        gap: 0.45rem;
        margin-bottom: 0.75rem !important;
    }

    .memo-page-actions .btn {
        font-size: 0.82rem;
        padding: 0.42rem 0.7rem;
    }

    .memo-detail-card,
    .memo-detail-card > .card,
    .memo-detail-card .tab-content,
    .memo-detail-card .tab-pane,
    .card,
    .disposisi-readonly-card,
    .memo-section-card,
    .memo-section-card .card-body,
    .card.shadow-sm.border-0 {
        width: 100% !important;
        max-width: none !important;
    }

    .card {
        margin-left: 0;
        margin-right: 0;
    }

    .card-header,
    .card-body,
    .modal-body {
        padding-left: 0.75rem !important;
        padding-right: 0.75rem !important;
    }

    .card-body.pb-2 {
        padding-bottom: 0.75rem !important;
    }

    .memo-detail-shell section.content,
    .memo-detail-shell .container-fluid,
    .memo-detail-card,
    .memo-detail-card > .card {
        margin-left: 0 !important;
        margin-right: 0 !important;
    }

    .memo-detail-card .nav-tabs {
        display: flex;
        flex-wrap: nowrap !important;
        overflow-x: auto !important;
        overflow-y: hidden !important;
        white-space: nowrap !important;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        gap: 0.35rem;
        margin-left: -0.1rem;
        margin-right: -0.1rem;
        padding-bottom: 0.3rem;
    }

    .memo-detail-card .nav-tabs::-webkit-scrollbar {
        display: none;
    }

    .memo-detail-card .nav-tabs .nav-item {
        flex: 0 0 auto !important;
        min-width: max-content !important;
    }

    .memo-detail-card .nav-tabs .nav-link {
        white-space: nowrap !important;
        flex-shrink: 0 !important;
        font-size: 0.88rem;
        padding: 0.55rem 0.8rem;
        border-radius: 0.65rem 0.65rem 0 0;
    }

    .tab-content {
        overflow-x: hidden;
        width: 100% !important;
        max-width: none !important;
    }

    .info-row,
    .detail-info-row {
        padding: 0.8rem 0;
    }

    .info-row>[class*="col-"],
    .detail-info-row>[class*="col-"] {
        flex: 0 0 100%;
        max-width: 100%;
    }

    .info-label,
    .detail-info-label {
        margin-bottom: 0.3rem;
        font-size: 0.9rem;
    }

    .info-row .col-md-9,
    .info-row .col-lg-8,
    .info-row .col-md-9 b,
    .info-row .col-md-9 strong,
    .info-row .col-md-9 small,
    .info-row .col-md-9 span,
    .detail-info-row .col-md-8,
    .detail-info-row .col-lg-8 {
        font-size: 0.92rem;
        line-height: 1.55;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .memo-section-card .card-body {
        padding: 0.95rem;
    }

    .memo-note-card {
        padding: 0.9rem;
    }

    .memo-note-card__top {
        flex-direction: column;
        gap: 0.4rem;
    }

    .memo-note-card__date {
        text-align: left;
        white-space: normal;
    }

    .memo-detail-card .card-title,
    .memo-detail-card .card-header h3,
    .memo-detail-card .memo-page-title {
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .sipadi-helpdesk-float {
        right: 10px !important;
        bottom: 18px !important;
    }

    .sipadi-helpdesk-button-icon {
        width: 118px !important;
    }

    .sipadi-helpdesk-panel {
        right: 10px !important;
        bottom: 72px !important;
        max-width: calc(100vw - 20px) !important;
    }
}

@media (max-width: 576px) {
    .content-wrapper,
    .memo-detail-mobile,
    .memo-detail-mobile .content-header,
    .memo-detail-mobile .content,
    .memo-detail-mobile .container-fluid,
    .memo-detail-mobile .memo-detail-shell,
    .memo-detail-mobile .memo-detail-shell > .container-fluid {
        padding-left: 2px !important;
        padding-right: 2px !important;
    }

    .memo-detail-card,
    .memo-detail-card > .card,
    .memo-detail-card .tab-content,
    .memo-detail-card .tab-pane,
    .card,
    .disposisi-readonly-card,
    .memo-section-card,
    .memo-section-card .card-body,
    .card.shadow-sm.border-0 {
        width: 100% !important;
        max-width: none !important;
    }

    .memo-detail-card .nav-tabs {
        flex-wrap: nowrap !important;
        overflow-x: auto !important;
        overflow-y: hidden !important;
        white-space: nowrap !important;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }

    .memo-detail-card .nav-tabs .nav-item {
        flex: 0 0 auto !important;
        min-width: max-content !important;
    }

    .memo-detail-card .nav-tabs .nav-link {
        white-space: nowrap !important;
        padding: 0.5rem 0.75rem;
        font-size: 0.82rem;
    }

    .memo-page-actions {
        padding-left: 6px !important;
    }

    .memo-main-actions {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        padding: 0.5rem 10px 1rem;
        align-items: stretch;
        justify-content: initial !important;
    }

    .memo-main-actions .btn,
    .memo-main-actions form,
    .memo-main-actions form .btn {
        width: 100%;
    }

    .memo-main-actions form {
        margin: 0;
    }

    .memo-main-actions .alert {
        grid-column: 1 / -1;
        margin-bottom: 0;
    }

    .sipadi-helpdesk-float {
        right: 6px !important;
        bottom: 8px !important;
        transform: scale(0.85);
        transform-origin: bottom right;
    }

    .sipadi-helpdesk-button-icon {
        width: 96px !important;
    }

    .sipadi-helpdesk-panel {
        right: 6px !important;
        bottom: 64px !important;
        max-width: calc(100vw - 12px) !important;
    }
}

/* memo-ui-suratkeluar-standard */
.memo-detail-card > .card > .card-header.card-header-bumn {
    display: flex;
    align-items: center;
    justify-content: space-between;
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

.memo-detail-card-header-actions .btn,
.memo-detail-card-header-actions form {
    margin: 0;
}

@media (max-width: 767.98px) {
    .memo-detail-card-header-actions {
        margin-left: 0;
        width: 100%;
    }
}
.memo-detail-card > .card {
    border: 1px solid #dbe3ec;
    box-shadow: none;
    background: #ffffff;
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

.memo-section-card,
.memo-detail-card .tab-pane > .card,
.memo-detail-card .tab-pane .card.shadow-sm.border-0 {
    border: 1px solid #dfe5ec !important;
    border-radius: 0.5rem;
    background: #ffffff;
    overflow: hidden;
    box-shadow: 0 1px 2px rgba(16, 24, 40, 0.03) !important;
}

.memo-section-card > .card-body,
.memo-detail-card .tab-pane > .card > .card-body {
    padding: 1rem 1.25rem;
}

.memo-detail-card .section-title,
.memo-detail-subheader {
    background-color: #1e5aa8 !important;
    color: #ffffff !important;
    border-top: 0 !important;
    border-bottom: 0 !important;
    border-radius: 0 !important;
    padding: 0.75rem 1rem !important;
    font-weight: 600;
}

.info-row {
    padding: 1.25rem 0;
    border-bottom: 1px solid #e9ecef;
}

.info-label {
    font-weight: 700;
    color: #212529;
    margin-bottom: 0.25rem;
}

.memo-person-display__role,
.memo-person-display__name {
    display: block;
    color: #212529 !important;
    font-weight: 400 !important;
    line-height: 1.5;
}

.memo-distribusi-badge,
.memo-status-badge {
    display: inline-flex;
    align-items: center;
    border-radius: 0.25rem;
    padding: 0.35rem 0.55rem;
    font-size: 0.78rem;
    font-weight: 700;
    letter-spacing: 0;
}

.memo-status-badge.badge-warning {
    background-color: #ffc107 !important;
    border-color: #ffc107 !important;
    color: #212529 !important;
}

.memo-status-badge.badge-success,
.memo-pemeriksa-timeline .memo-approval-status-badge.badge-success {
    background-color: #28a745 !important;
    border-color: #28a745 !important;
    color: #ffffff !important;
}

.memo-pemeriksa-timeline .memo-approval-status-badge {
    color: #ffffff !important;
}

.memo-paper {
    border: 1px solid #e3e8ef;
    border-radius: 0.5rem;
    background: #ffffff;
    padding: 1rem;
}

.lampiran-list {
    display: grid;
    gap: 0.65rem;
}

.lampiran-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    border: 1px solid #e3e8ef;
    border-radius: 0.45rem;
    background: #ffffff;
    padding: 0.75rem 0.85rem;
}

.lampiran-link {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    min-width: 0;
    color: #1e5aa8;
    font-weight: 600;
}

.lampiran-link__name {
    overflow-wrap: anywhere;
}

.lampiran-action {
    display: inline-flex;
    gap: 0.35rem;
    flex-shrink: 0;
}

@media (max-width: 576px) {
    .memo-detail-card > .card > .card-body {
        padding: 0.75rem !important;
    }

    .lampiran-item {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
@endpush


@section('content')
@php
$memoContext = $memoContext ?? (string) request()->route('memo_context', 'draft');
$ndKodeNaskahId = \App\Models\NotaDinas\NotaDinas::resolveKodeNaskahId();
$isNotaDinasDoc = $ndKodeNaskahId !== null && (int) ($memo->kodenaskah_id ?? 0) === (int) $ndKodeNaskahId;
$docTitle = $isNotaDinasDoc ? 'Nota Dinas' : 'Memorandum';
$docShort = $isNotaDinasDoc ? 'Nota Dinas' : 'Memo';
$docLower = strtolower($docTitle);
$kpPrefix = $isNotaDinasDoc ? 'kotakproses.notadinas.' : 'kotakproses.memorandum.';
$modPrefix = $isNotaDinasDoc ? 'nota-dinas.' : 'memorandum.';
$memoBreadcrumbs = $pageContext['breadcrumbs'] ?? [];
$memoDetailBreadcrumbLabel = match ($memoContext) {
    'masuk' => "Detail {$docTitle} Masuk",
    'keluar' => "Detail {$docTitle} Keluar",
    'tembusan' => "Detail Tembusan {$docTitle}",
    'disposisi_masuk' => 'Detail Disposisi Masuk',
    'disposisi_keluar' => 'Detail Disposisi Keluar',
    'tembusan_disposisi' => 'Detail Tembusan Disposisi',
    'persetujuan' => 'Detail Persetujuan',
    'finalisasi' => 'Detail Finalisasi',
    'status' => 'Detail Status',
    default => 'Detail Draft',
};
$memoBreadcrumbItems = collect($memoBreadcrumbs)
    ->values()
    ->map(function (array $breadcrumb, int $index) use ($memoDetailBreadcrumbLabel, $memoBreadcrumbs, $isNotaDinasDoc): array {
        $breadcrumb['active'] = $index === count($memoBreadcrumbs) - 1;

        if ($index === count($memoBreadcrumbs) - 1) {
            $breadcrumb['label'] = $memoDetailBreadcrumbLabel;
            $breadcrumb['url'] = null;
        } elseif ($isNotaDinasDoc && isset($breadcrumb['label']) && is_string($breadcrumb['label'])) {
            $breadcrumb['label'] = str_replace('Memorandum', 'Nota Dinas', $breadcrumb['label']);
        }

        return $breadcrumb;
    })
    ->all();
$activeTab = $activeTab ?? (string) session('active_tab', request('tab', 'tab-info'));
$isTembusanDisposisiContext = $memoContext === 'tembusan_disposisi';
$isMemoGroupContext = in_array($memoContext, ['masuk', 'keluar', 'tembusan', 'disposisi_keluar', 'tembusan_disposisi'], true);
$showDisposisiReadOnlyContext = in_array($memoContext, ['disposisi_keluar', 'tembusan_disposisi'], true);
$currentUser = auth()->user();
$currentUserId = (int) $currentUser->id_karyawan;
$isSekretarisReadOnlyTembusanContext = $currentUser->isSekretaris()
    && in_array($memoContext, ['tembusan', 'tembusan_disposisi'], true);
$isPenerimaUtamaMemo = $memo->relationLoaded('penerima')
    ? $memo->penerima->contains(fn ($p) => (string) ($p->tipe ?? '') === 'kepada' && (int) ($p->karyawan_id ?? 0) === $currentUserId)
    : $memo->penerima()
        ->where('tipe', 'kepada')
        ->where('karyawan_id', $currentUserId)
        ->exists();
$userActiveAssignments = $currentUser->resolveActiveJabatanAssignment() ? [(int) $currentUser->resolveActiveJabatanAssignment()->id] : [];
$isPenerimaTembusanMemo = $memo->tembusanMemo->contains(function ($tembusan) use ($currentUserId, $userActiveAssignments): bool {
    if (filled($tembusan->assignment_id) && ! empty($userActiveAssignments) && in_array((int) $tembusan->assignment_id, $userActiveAssignments, true)) {
        return true;
    }
    return (int) ($tembusan->id_karyawan ?? 0) === $currentUserId;
});
$allowedMemoCreatorIds = auth()->user() instanceof \App\Models\Karyawan && auth()->user()->isSekretaris()
    ? array_merge([(int) auth()->user()->id_karyawan], auth()->user()->getAtasanIdsForSekretaris())
    : [(int) (auth()->user()?->id_karyawan ?? 0)];
$isPembuatMemo = in_array((int) $memo->pembuat_id, $allowedMemoCreatorIds, true);
$isSekretarisPendampingView = (bool) ($isSekretarisPendampingView ?? false);
$memoStatus = (string) $memo->status_memo;
$semuaPemeriksaDisetujui = app(\App\Services\Memorandum\MemoPemeriksaChainService::class)
    ->semuaPemeriksaDisetujui($memo);
$canEditMemo = $isPembuatMemo
    && ! in_array($memoStatus, [\App\Models\Memo::STATUS_SELESAI, \App\Models\Memo::STATUS_BATAL, \App\Models\Memo::STATUS_FINAL_DIBATALKAN], true)
    && in_array($memoStatus, [
        \App\Models\Memo::STATUS_DRAFT,
        \App\Models\Memo::STATUS_REVISI,
        \App\Models\Memo::STATUS_MENUNGGU_PERSETUJUAN,
        \App\Models\Memo::STATUS_MENUNGGU_TTD,
        'dikirim',
        'revisi_ttd',
        'menunggu_penandatangan',
    ], true)
    && ! $isTembusanDisposisiContext;
$canCancelFinalMemo = app(\App\Services\FinalDocumentCancellationService::class)->canCancelMemo($memo, auth()->user());
$canEditMemoPemeriksaUrutan = $canEditMemo
    && in_array((string) $memo->status_memo, [
        \App\Models\Memo::STATUS_DRAFT,
        \App\Models\Memo::STATUS_REVISI,
        \App\Models\Memo::STATUS_MENUNGGU_PERSETUJUAN,
        \App\Models\Memo::STATUS_MENUNGGU_TTD,
    ], true)
    && ($memo->relationLoaded('pemeriksaApprovals') ? $memo->pemeriksaApprovals : $memo->approval)
        ->where('role', \App\Models\MemoApproval::ROLE_PEMERIKSA)
        ->count() > 0;
$disposisiSourceForContext = $memoContext === 'tembusan'
    ? \App\Models\DisposisiMemo::SOURCE_TEMBUSAN
    : \App\Models\DisposisiMemo::SOURCE_MASUK;
$isEligibleContextForDisposisi = in_array($memoContext, ['masuk', 'tembusan'], true)
    && (string) $memo->status_memo === 'selesai'
    && ($isPenerimaUtamaMemo || $isPenerimaTembusanMemo);

if ($isEligibleContextForDisposisi) {
    $activeDisposisiMemoForUser = \App\Models\DisposisiMemo::query()
        ->where('memo_id', $memo->id_memo)
        ->where('dibuat_oleh', $currentUserId)
        ->where('source', $disposisiSourceForContext)
        ->where('status', 'aktif')
        ->first();
    $userHasDisposisiDetail = $activeDisposisiMemoForUser
        ? ($activeDisposisiMemoForUser->detail()->exists() || $activeDisposisiMemoForUser->tembusanDisposisiMemo()->exists())
        : false;
    $hasAllowedDisposisiKepadaCandidates = ! $userHasDisposisiDetail
        ? (bool) (collect($currentUser->directChildKaryawanIds())
            ->whenNotEmpty(fn ($ids) => \App\Models\Karyawan::query()
                ->aktifDenganJabatan()
                ->whereIn('id_karyawan', $ids->all())
                ->get()
                ->reject(fn (\App\Models\Karyawan $karyawan) => $karyawan->isSuperAdmin())
                ->isNotEmpty(), fn () => false))
        : false;
    $canCreateDisposisiMemoMasuk = ! $userHasDisposisiDetail && $hasAllowedDisposisiKepadaCandidates;
} else {
    $activeDisposisiMemoForUser = null;
    $userHasDisposisiDetail = false;
    $hasAllowedDisposisiKepadaCandidates = false;
    $canCreateDisposisiMemoMasuk = false;
}
$memoStatusLabel = match ((string) $memo->status_memo) {
    \App\Models\Memo::STATUS_DRAFT => 'Draft',
    \App\Models\Memo::STATUS_REVISI, 'revisi_ttd' => 'Perlu Perbaikan',
    \App\Models\Memo::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim' => 'Menunggu Persetujuan',
    \App\Models\Memo::STATUS_MENUNGGU_TTD => 'Menunggu Penandatanganan',
    \App\Models\Memo::STATUS_SELESAI => 'Selesai',
    \App\Models\Memo::STATUS_FINAL_DIBATALKAN => 'DIBATALKAN',
    \App\Models\Memo::STATUS_BATAL => 'Batal',
    default => filled($memo->status_memo) ? ucfirst(str_replace('_', ' ', (string) $memo->status_memo)) : '-',
};
$memoStatusBadgeClass = match ((string) $memo->status_memo) {
    \App\Models\Memo::STATUS_SELESAI => 'badge-success',
    \App\Models\Memo::STATUS_DRAFT => 'badge-secondary',
    \App\Models\Memo::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim' => 'badge-warning',
    \App\Models\Memo::STATUS_MENUNGGU_TTD => 'badge-warning',
    \App\Models\Memo::STATUS_REVISI, 'revisi_ttd' => 'badge-danger',
    \App\Models\Memo::STATUS_FINAL_DIBATALKAN, \App\Models\Memo::STATUS_BATAL => 'badge-danger',
    default => 'badge-light',
};
$isMemoWorkflowCompleted = in_array((string) $memo->status_memo, [
    \App\Models\Memo::STATUS_SELESAI,
    \App\Models\Memo::STATUS_FINAL_DIBATALKAN,
], true);
$tanggalMemoResmi = $isMemoWorkflowCompleted && filled($memo->tanggal_memo)
    ? \Illuminate\Support\Carbon::parse($memo->tanggal_memo)->format('d/m/Y')
    : '-';
$tanggalDraftMemo = filled($memo->created_at)
    ? \Illuminate\Support\Carbon::parse($memo->created_at)->format('d/m/Y')
    : '-';
$memoPreferredAssignmentLabel = static function ($karyawan = null, $assignment = null, ?string $snapshotLabel = null, ?string $legacyLabel = null, $documentDate = null) use ($memo): string {
    return \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
        karyawan: $karyawan,
        assignment: $assignment,
        snapshotLabel: $snapshotLabel,
        legacyLabel: $legacyLabel,
        referenceDate: $documentDate ?? $memo->tanggal_memo ?? $memo->created_at
    );
};
$renderMemoPersonBlock = static function (?string $jabatan, ?string $nama): \Illuminate\Support\HtmlString {
    $jabatanText = filled($jabatan) ? e($jabatan) : '-';
    $nameHtml = filled($nama) ? ' <span class="memo-person-display__separator text-muted">-</span> <span class="memo-person-display__name text-muted">' . e($nama) . '</span>' : '';

    return new \Illuminate\Support\HtmlString(
        '<div class="memo-person-display">'
        . '<span class="memo-person-display__role font-weight-bold">' . $jabatanText . '</span>'
        . $nameHtml
        . '</div>'
    );
};
$memoRecipientDisplay = static function ($recipient) use ($memo): array {
    $snapshot = is_array($recipient?->assignment_snapshot) ? $recipient->assignment_snapshot : [];
    $karyawan = $recipient?->assignment?->karyawan ?? $recipient?->karyawan;
    $assignment = $recipient?->assignment;
    $snapshotLabel = $recipient?->display_label ?? $snapshot['display_label'] ?? $recipient?->manual_label ?? null;
    $refDate = $memo->tanggal_memo ?? $memo->created_at;

    $label = \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
        karyawan: $karyawan,
        assignment: $assignment,
        snapshotLabel: $snapshotLabel,
        referenceDate: $refDate
    );

    $name = trim((string) (
        $snapshot['karyawan_nama_snapshot']
        ?? $karyawan?->nama_karyawan
        ?? ''
    ));

    return [$label ?: '-', $name ?: null];
};
$memoRecipientReadState = static function ($recipient) use ($memo): bool {
    if (! is_object($recipient)) {
        return false;
    }

    $directReadValue = $recipient->dilihat_penerima_at ?? null;
    if ($directReadValue !== null) {
        return true;
    }

    $candidateIds = array_filter([
        (int) ($recipient->karyawan_id ?? 0),
        (int) ($recipient->id_karyawan ?? 0),
        (int) ($recipient->assignment?->karyawan_id ?? 0),
        (int) ($recipient->assignment?->karyawan?->id_karyawan ?? 0),
    ]);

    foreach ($candidateIds as $candidateId) {
        $match = $memo->penerima->first(function ($row) use ($candidateId): bool {
            return (int) ($row->karyawan_id ?? 0) === $candidateId;
        });

        if ($match && ($match->dilihat_penerima_at ?? null) !== null) {
            return true;
        }
    }

    return false;
};
$memoTembusanReadState = static function ($recipient) use ($memo): bool {
    if (! is_object($recipient)) {
        return false;
    }

    $directReadValue = $recipient->dilihat_tembusan_at ?? null;
    if ($directReadValue !== null) {
        return true;
    }

    $candidateIds = array_filter([
        (int) ($recipient->id_karyawan ?? 0),
        (int) ($recipient->karyawan_id ?? 0),
        (int) ($recipient->assignment?->karyawan_id ?? 0),
        (int) ($recipient->assignment?->karyawan?->id_karyawan ?? 0),
    ]);

    foreach ($candidateIds as $candidateId) {
        $match = $memo->tembusanMemo->first(function ($row) use ($candidateId): bool {
            return (int) ($row->id_karyawan ?? 0) === $candidateId;
        });

        if ($match && ($match->dilihat_tembusan_at ?? null) !== null) {
            return true;
        }
    }

    return false;
};
$memoActorDisplay = static function ($actor) use ($memoPreferredAssignmentLabel): array {
    $snapshot = is_array($actor?->assignment_snapshot) ? $actor->assignment_snapshot : [];
    $label = trim((string) (
        $snapshot['display_label']
        ?? $actor?->display_label
        ?? ''
    ));
    $label = $memoPreferredAssignmentLabel(
        $actor?->assignment?->karyawan,
        $actor?->assignment,
        $label
    );
    $name = trim((string) ($snapshot['karyawan_nama_snapshot'] ?? ''));

    return [$label ?: '-', $name ?: null];
};

if ($isTembusanDisposisiContext) {
$activeTab = 'tab-info';
}
@endphp

{{-- ===================================================== --}}
{{-- HEADER PAGE --}}
{{-- ===================================================== --}}
<section class="content-header memo-detail-mobile">
    <div class="container-fluid">
        <div class="memo-page-header mb-3">
            <div class="memo-page-header-main d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="memo-page-title mb-0">
                    {{ $memoContext === 'tembusan_disposisi' ? "Tembusan Disposisi {$docTitle}" : $docTitle }}
                </h3>
                <div class="memo-breadcrumb-rows" aria-label="Breadcrumb">
                    @foreach (array_chunk($memoBreadcrumbItems, 3) as $breadcrumbRow)
                        <ol class="breadcrumb memo-page-breadcrumb memo-breadcrumb-row">
                            @foreach ($breadcrumbRow as $breadcrumb)
                                @php
                                    $isLastBreadcrumb = (bool) ($breadcrumb['active'] ?? false);
                                    $breadcrumbLabel = $breadcrumb['label'] ?? '-';
                                @endphp
                                <li class="breadcrumb-item {{ $isLastBreadcrumb ? 'active' : '' }}">
                                    @if (! $isLastBreadcrumb && ! empty($breadcrumb['url']))
                                        <a href="{{ $breadcrumb['url'] }}">{{ $breadcrumbLabel }}</a>
                                    @else
                                        {{ $breadcrumbLabel }}
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endforeach
                </div>
            </div>


            @php
                $isMemoBatalState = in_array((string) $memo->status_memo, [
                    \App\Models\Memo::STATUS_BATAL,
                    \App\Models\Memo::STATUS_FINAL_DIBATALKAN,
                    'batal',
                    'dibatalkan',
                ], true);
            @endphp

            @if ($isMemoBatalState)
            @php
                $pembatalMemoActor = $memo->pembatalFinal ?? ($memo->dibatalkan_oleh ? \App\Models\Karyawan::find($memo->dibatalkan_oleh) : null);
                $pembatalMemoAssignment = $pembatalMemoActor?->activeAssignment ?? $pembatalMemoActor?->currentAssignment;
                $pembatalMemoJabatan = $pembatalMemoAssignment?->displayJabatanLabel() ?: ($pembatalMemoActor?->jabatan?->nama_jabatan ?? '');
                $pembatalMemoLabel = $pembatalMemoJabatan ? ($pembatalMemoJabatan . ' - ' . $pembatalMemoActor->nama_karyawan) : ($pembatalMemoActor?->nama_karyawan ?? '-');
            @endphp
            <div class="sipadi-batal-card-alert">
                <div class="d-flex align-items-center mb-1">
                    <i class="fas fa-ban fa-2x mr-3 text-danger"></i>
                    <div>
                        <div class="batal-title">
                            STATUS DOKUMEN: TELAH DIBATALKAN
                        </div>
                        <div class="batal-subtitle">Dokumen memorandum ini telah dibatalkan secara resmi dan segala ketentuan/instruksi di dalamnya dinyatakan tidak berlaku.</div>
                    </div>
                </div>
                <div class="batal-divider"></div>
                <div class="row">
                    @if ($pembatalMemoActor?->nama_karyawan)
                    <div class="col-md-7 mb-1">
                        <span class="batal-meta-label">Dibatalkan oleh:</span> 
                        <span class="batal-meta-value">{{ $pembatalMemoLabel }}</span>
                    </div>
                    @endif
                    @if ($memo->dibatalkan_pada)
                    <div class="col-md-5 mb-1">
                        <span class="batal-meta-label">Tanggal pembatalan:</span> 
                        <span class="batal-meta-value">{{ $memo->dibatalkan_pada->format('d-m-Y H:i') }}</span>
                    </div>
                    @endif
                    @if ($memo->alasan_pembatalan ?? $memo->alasan_batal)
                    <div class="col-md-12 mt-1">
                        <span class="batal-meta-label">Alasan Pembatalan:</span> 
                        <span class="batal-meta-value font-italic">{{ $memo->alasan_pembatalan ?? $memo->alasan_batal }}</span>
                    </div>
                    @endif
                </div>
            </div>
            @endif
        </div>

        </div>
    </section>

        {{-- ===================================================== --}}
        {{-- MAIN CONTENT --}}
        {{-- ===================================================== --}}
        <section class="content memo-detail-shell">
            <div class="container-fluid">
                @php
                $pageDisposisiWarning = null;
                $returnNoteStatuses = ['ditolak', 'rejected', 'dikembalikan'];
                $resolveNoteTimestamp = static function ($value): int {
                if ($value instanceof \Carbon\CarbonInterface) {
                return $value->getTimestamp();
                }

                if ($value instanceof \DateTimeInterface) {
                return $value->getTimestamp();
                }

                if (is_string($value) && trim($value) !== '') {
                $timestamp = strtotime($value);

                return $timestamp !== false ? $timestamp : 0;
                }

                return 0;
                };
                $formatNoteTimestamp = static function ($value): string {
                if ($value instanceof \Carbon\CarbonInterface) {
                return $value->format('d M Y H:i');
                }

                if ($value instanceof \DateTimeInterface) {
                return $value->format('d M Y H:i');
                }

                if (is_string($value) && trim($value) !== '') {
                $timestamp = strtotime($value);

                return $timestamp !== false ? date('d M Y H:i', $timestamp) : '-';
                }

                return '-';
                };
                $returnApprovalNotes = $memo->approval
                ->filter(function ($approval) {
                return in_array((string) $approval->role, ['pemeriksa', 'penandatangan'], true) &&
                filled(trim((string) $approval->catatan));
                })
                ->sortByDesc(function ($approval) use ($resolveNoteTimestamp) {
                return $resolveNoteTimestamp($approval->tanggal) ?:
                $resolveNoteTimestamp($approval->updated_at) ?:
                $resolveNoteTimestamp($approval->created_at);
                })
                ->values();
                $isApprovalActorMemo = $memo->approval
                ->contains(function ($approval) use ($currentUserId) {
                return (int) $approval->karyawan_id === $currentUserId &&
                in_array((string) $approval->role, ['pemeriksa', 'penandatangan'], true);
                });
                $isPenerimaBiasaCatatanContext =
                in_array($memoContext, ['masuk', 'tembusan'], true) &&
                ! $isPembuatMemo &&
                ! $isApprovalActorMemo;
                $isPenerimaUtamaMemo = $memo->penerima
                ->contains(function ($penerima) use ($currentUserId) {
                return (string) ($penerima->tipe ?? '') === 'kepada' &&
                (int) ($penerima->karyawan_id ?? 0) === $currentUserId;
                });
                $canReplyRecipientNotes =
                $memoContext === 'masuk' &&
                $isPenerimaUtamaMemo &&
                ! $isPembuatMemo &&
                ! $isApprovalActorMemo;

                if ($isPenerimaBiasaCatatanContext) {
                $returnApprovalNotes = collect();
                }
                $latestReturnApprovalNote =
                $memo->status_memo === \App\Models\Memo::STATUS_REVISI
                ? $returnApprovalNotes->first()
                : null;
                $latestReturnTimestampValue = $latestReturnApprovalNote
                ? (
                $resolveNoteTimestamp($latestReturnApprovalNote->tanggal) ?:
                $resolveNoteTimestamp($latestReturnApprovalNote->updated_at) ?:
                $resolveNoteTimestamp($latestReturnApprovalNote->created_at)
                )
                : 0;
                $hasKonseptorReplyAfterLatestReturn = $latestReturnApprovalNote &&
                ($memo->catatan ?? collect())
                ->contains(function ($catatan) use ($latestReturnTimestampValue, $resolveNoteTimestamp) {
                return (string) ($catatan->jenis ?? 'umum') === 'balasan_revisi' &&
                (string) ($catatan->visibility ?? 'internal') === 'approval' &&
                $resolveNoteTimestamp($catatan->created_at) > $latestReturnTimestampValue;
                });

                if ($hasKonseptorReplyAfterLatestReturn) {
                $latestReturnApprovalNote = null;
                }
                $memoRawNotes = $memo->catatan ?? collect();
                $recipientNoteTypes = ['umum', 'urgent', 'rahasia', 'balasan_penerima'];
                $revisionNoteTypes = ['revisi', 'balasan_revisi'];
                $hasRevisionHistoryNotes = ! $isPenerimaBiasaCatatanContext &&
                $memoRawNotes->contains(function ($catatan) {
                return (string) ($catatan->jenis ?? 'umum') === 'revisi' &&
                (string) ($catatan->visibility ?? 'internal') === 'approval';
                });
                $sortNoteItems = static function ($items) {
                return $items
                ->sortBy(function ($item) {
                return sprintf('%020d-%010d-%s', (int) $item['timestamp'], (int) $item['id'], (string) $item['source']);
                })
                ->values();
                };
                $memoRecipientNoteItems = $memoRawNotes
                ->filter(function ($catatan) use ($recipientNoteTypes) {
                $jenis = (string) ($catatan->jenis ?? 'umum');
                $visibility = (string) ($catatan->visibility ?? 'internal');

                return in_array($jenis, $recipientNoteTypes, true) && $visibility === 'penerima';
                })
                ->map(function ($catatan) use ($resolveNoteTimestamp, $formatNoteTimestamp) {
                $jenis = (string) ($catatan->jenis ?? 'umum');
                $jabatan = trim((string) ($catatan->karyawan?->jabatan?->nama_jabatan ?? ''));
                $nama = trim((string) ($catatan->karyawan?->nama_karyawan ?? ''));

                return [
                'source' => 'memo_catatan',
                'id' => (int) ($catatan->id_catatan ?? 0),
                'jenis' => $jenis,
                'title' => match ($jenis) {
                'urgent' => 'Catatan Urgent',
                'rahasia' => 'Catatan Rahasia',
                'balasan_penerima' => 'Balasan Penerima',
                default => 'Catatan Memo Umum',
                },
                'badge' => match ($jenis) {
                'urgent' => 'Urgent',
                'rahasia' => 'Rahasia',
                'balasan_penerima' => 'Balasan',
                default => 'Umum',
                },
                'badge_class' => match ($jenis) {
                'urgent' => 'memo-note-card__badge--danger',
                'rahasia' => 'memo-note-card__badge--dark',
                'balasan_penerima' => 'memo-note-card__badge--primary',
                default => 'memo-note-card__badge--secondary',
                },
                'role' => $jenis === 'balasan_penerima' ? 'Penerima Utama' : 'Catatan untuk Penerima',
                'actor' => $jabatan !== '' && $nama !== '' ? $jabatan . ' - ' . $nama : ($jabatan !== '' ? $jabatan : ($nama !== '' ? $nama : '-')),
                'date' => $formatNoteTimestamp($catatan->created_at),
                'timestamp' => $resolveNoteTimestamp($catatan->created_at),
                'body' => (string) $catatan->catatan,
                ];
                })
                ->pipe($sortNoteItems);

                $memoRevisionHistoryItems = $isPenerimaBiasaCatatanContext
                ? collect()
                : $memoRawNotes
                ->filter(function ($catatan) use ($revisionNoteTypes) {
                $jenis = (string) ($catatan->jenis ?? 'umum');
                $visibility = (string) ($catatan->visibility ?? 'internal');

                return in_array($jenis, $revisionNoteTypes, true) && $visibility === 'approval';
                })
                ->map(function ($catatan) use ($memo, $resolveNoteTimestamp, $formatNoteTimestamp) {
                $jenis = (string) ($catatan->jenis ?? 'umum');
                $jabatan = trim((string) ($catatan->karyawan?->jabatan?->nama_jabatan ?? ''));
                $nama = trim((string) ($catatan->karyawan?->nama_karyawan ?? ''));
                $approvalActorRole = $memo->approval
                ->first(function ($approval) use ($catatan) {
                return (int) $approval->karyawan_id === (int) $catatan->karyawan_id &&
                in_array((string) $approval->role, ['pemeriksa', 'penandatangan'], true);
                })?->role;
                $revisionRole = $approvalActorRole === 'penandatangan' ? 'Penandatangan' : 'Pemeriksa';

                return [
                'source' => 'memo_catatan',
                'id' => (int) ($catatan->id_catatan ?? 0),
                'jenis' => $jenis,
                'title' => $jenis === 'balasan_revisi' ? 'Balasan Konseptor' : 'Catatan Return',
                'badge' => $jenis === 'balasan_revisi' ? 'Balasan' : 'Perbaikan',
                'badge_class' => $jenis === 'balasan_revisi'
                ? 'memo-note-card__badge--primary'
                : 'memo-note-card__badge--warning',
                'role' => $jenis === 'balasan_revisi' ? 'Konseptor' : $revisionRole,
                'actor' => $jabatan !== '' && $nama !== '' ? $jabatan . ' - ' . $nama : ($jabatan !== '' ? $jabatan : ($nama !== '' ? $nama : '-')),
                'date' => $formatNoteTimestamp($catatan->created_at),
                'timestamp' => $resolveNoteTimestamp($catatan->created_at),
                'body' => (string) $catatan->catatan,
                ];
                });

                if (! $isPenerimaBiasaCatatanContext && ! $hasRevisionHistoryNotes) {
                $legacyReturnItems = $returnApprovalNotes->map(function ($approvalNote) use ($resolveNoteTimestamp, $formatNoteTimestamp) {
                $jabatan = trim((string) ($approvalNote->karyawan?->jabatan?->nama_jabatan ?? ''));
                $nama = trim((string) ($approvalNote->karyawan?->nama_karyawan ?? ''));
                $timestampValue =
                $resolveNoteTimestamp($approvalNote->tanggal) ?:
                $resolveNoteTimestamp($approvalNote->updated_at) ?:
                $resolveNoteTimestamp($approvalNote->created_at);
                $dateValue = $approvalNote->tanggal ?? ($approvalNote->updated_at ?? $approvalNote->created_at);

                return [
                'source' => 'approval_legacy',
                'id' => (int) ($approvalNote->id ?? 0),
                'jenis' => 'revisi',
                'title' => 'Catatan Return',
                'badge' => 'Perbaikan',
                'badge_class' => 'memo-note-card__badge--warning',
                'role' => $approvalNote->role === 'penandatangan' ? 'Penandatangan' : 'Pemeriksa',
                'actor' => $jabatan !== '' && $nama !== '' ? $jabatan . ' - ' . $nama : ($jabatan !== '' ? $jabatan : ($nama !== '' ? $nama : '-')),
                'date' => $formatNoteTimestamp($dateValue),
                'timestamp' => $timestampValue,
                'body' => (string) $approvalNote->catatan,
                ];
                });

                $memoRevisionHistoryItems = $memoRevisionHistoryItems->concat($legacyReturnItems);
                }

                $memoRevisionHistoryItems = $memoRevisionHistoryItems->pipe($sortNoteItems);

                if (
                $memo->status_memo === 'selesai' &&
                $activeTab === 'tab-disposisi' &&
                $memoContext !== 'disposisi_keluar'
                ) {
                if (!($tembusanDisposisiReady ?? false)) {
                $pageDisposisiWarning =
                'Informasi: Komponen tembusan disposisi memorandum belum siap dibaca.';
                } elseif ($memo->disposisiMemo && $memo->disposisiMemo->detail->isEmpty()) {
                $pageDisposisiWarning = 'Informasi: Penerima disposisi belum ditambahkan.';
                }
                }
                @endphp

                @if ($pageDisposisiWarning)
                <div class="memo-warning-alert">
                    <i class="fas fa-exclamation-triangle"></i>{{ $pageDisposisiWarning }}
                </div>
                @endif

                @if ($latestReturnApprovalNote)
                @php
                $latestReturnRoleLabel =
                $latestReturnApprovalNote->role === 'penandatangan' ? 'Penandatangan' : 'Pemeriksa';
                $latestReturnJabatan = trim((string) ($latestReturnApprovalNote->karyawan?->jabatan?->nama_jabatan ?? ''));
                $latestReturnNama = trim((string) ($latestReturnApprovalNote->karyawan?->nama_karyawan ?? ''));
                $latestReturnActorLabel = $latestReturnJabatan !== '' && $latestReturnNama !== ''
                ? $latestReturnJabatan . ' - ' . $latestReturnNama
                : ($latestReturnJabatan !== '' ? $latestReturnJabatan : ($latestReturnNama !== '' ? $latestReturnNama : $latestReturnRoleLabel));
                $latestReturnTimestamp =
                $latestReturnApprovalNote->tanggal ??
                ($latestReturnApprovalNote->updated_at ?? $latestReturnApprovalNote->created_at);
                @endphp
                <div class="memo-warning-alert alert alert-warning alert-dismissible fade show" role="alert">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>

                    <div class="font-weight-bold mb-1">
                        <i class="fas fa-undo"></i>Memorandum ini dikembalikan untuk perbaikan.
                    </div>

                    <div>
                        Catatan return terakhir dari {{ $latestReturnRoleLabel }}
                        <strong>{{ $latestReturnActorLabel }}</strong>
                        @if ($latestReturnTimestamp)
                        pada {{ $formatNoteTimestamp($latestReturnTimestamp) }}
                        @endif
                        :
                    </div>

                    <div class="mt-2">
                        {!! nl2br(e($latestReturnApprovalNote->catatan)) !!}
                    </div>
                </div>
                @endif

                {{-- Blok khusus context disposisi read-only: buka ringkasan disposisi + card memorandum wrapper --}}
                @if ($showDisposisiReadOnlyContext)
                @php
                /*
                 SIPADI LOCK

                 Tembusan Disposisi Memorandum wajib render berdasarkan
                 row tb_tembusan_disposisi_memo yang diklik.

                 Jangan fallback ke memo->disposisiMemo singular pada context
                 tembusan_disposisi karena satu memo dapat memiliki banyak
                 header disposisi.

                 Detail dan history harus header-specific berdasarkan
                 disposisi_memo_id.

                 Ref:
                 Audit Grup Memorandum Tembusan Disposisi 2026-06
                */
                $disposisiMemo = $isTembusanDisposisiContext
                ? ($selectedDisposisiMemo ?? null)
                : ($memoContext === 'disposisi_keluar' && $selectedDisposisiMemo
                    ? $selectedDisposisiMemo
                    : $memo->disposisiMemo()
                        ->where('source', \App\Models\DisposisiMemo::SOURCE_MASUK)
                        ->first());
                $hasResolvedTembusanDisposisiHeader = ! $isTembusanDisposisiContext || ! empty($disposisiMemo);
                $disposisiDetails =
                $disposisiMemo?->detail
                ?->sortBy(fn($row) => $row->tanggal ?? $disposisiMemo?->tanggal_mulai ?? $memo?->tanggal_memo)
                ->values() ?? collect();
                $tanggalDisposisiKeluar = $disposisiMemo?->tanggal_mulai
                ? \Illuminate\Support\Carbon::parse($disposisiMemo->tanggal_mulai)->format('d-m-Y')
                : ($memo?->tanggal_memo
                ? \Illuminate\Support\Carbon::parse($memo->tanggal_memo)->format('d-m-Y')
                : '-');
                $penerimaDisposisi = $disposisiDetails
                ->map(function ($row) use ($memoPreferredAssignmentLabel) {
                return $memoPreferredAssignmentLabel(
                    $row->kepada,
                    null,
                    data_get($row->kepada_assignment_snapshot, 'display_label'),
                    $row->kepada_jabatan_snapshot
                );
                })
                ->filter()
                ->unique()
                ->values();
                $tembusanDisposisiList = ($disposisiMemo?->tembusanDisposisiMemo ?? collect())
                ->map(function ($row): string {
                return trim((string) $row->assignmentDisplayLabel());
                })
                ->filter()
                ->unique()
                ->values();
                $kepadaDisposisiDisplayList = $isTembusanDisposisiContext
                ? $tembusanDisposisiList
                : $penerimaDisposisi;
                $perintahDisposisiKeluar = $disposisiDetails
                ->flatMap(fn($row) => $row->perintahDisposisiItems())
                ->filter()
                ->unique()
                ->values();
                $catatanDisposisiKeluar = $disposisiDetails
                ->map(fn($row) => $row->catatanDisposisiText())
                ->filter()
                ->values();
                $tanggapanDisposisiKeluar = $disposisiDetails->pluck('tanggapan')->filter()->values();
                $detailTanggapanAktif = $memoContext === 'disposisi_keluar' ? $disposisiDetails->first(function ($row) {
                return $row->kepada_id == auth()->user()->id_karyawan &&
                $row->status === 'didisposisi';
                }) : null;
                $statusDisposisiKeluar = match ((string) ($disposisiMemo->status ?? '')) {
                'aktif' => 'Sudah didisposisikan',
                'batal' => 'Batal disposisi',
                default => $disposisiDetails->isNotEmpty()
                ? 'Sudah didisposisikan'
                : 'Belum didisposisikan',
                };
                $disposisiCardTitle = $memoContext === 'tembusan_disposisi'
                ? 'Tembusan Disposisi'
                : 'Disposisi Keluar';
                $tanggalDisposisiLabel = $memoContext === 'tembusan_disposisi' ? 'Tanggal Disposisi' : 'Tanggal Disposisi Keluar';
                $showDisposisiHeaderActions = in_array($memoContext, ['disposisi_keluar', 'tembusan_disposisi'], true);
                @endphp

                <div class="card mb-4 disposisi-readonly-card">
                    <div class="card-header {{ $showDisposisiHeaderActions ? 'card-header-bumn' : '' }}">
                        @if ($showDisposisiHeaderActions)
                        <div class="disposisi-header-wrap">
                            <h3 class="card-title mb-0">{{ $disposisiCardTitle }}</h3>
                            <div class="disposisi-header-actions">
                                @if ($hasResolvedTembusanDisposisiHeader)
                                <button type="button" class="btn btn-success btn-sm" data-toggle="modal"
                                    data-target="#modalHistoryDisposisi">
                                    <i class="fas fa-search"></i> Riwayat Disposisi
                                </button>
                                @endif
                            </div>
                        </div>
                        @else
                        <h3 class="card-title mb-0">{{ $disposisiCardTitle }}</h3>
                        @endif
                    </div>
                    <div class="card-body">
                        @if ($memoContext === 'tembusan_disposisi')
                        <div class="alert alert-info py-2 px-3 mb-3">
                            Anda menerima disposisi ini sebagai tembusan.
                        </div>
                        @endif

                        @if (! $hasResolvedTembusanDisposisiHeader)
                        <div class="alert alert-warning mb-0">
                            Header disposisi dari row tembusan yang dipilih tidak ditemukan.
                        </div>
                        @else

                        @if (! $showDisposisiHeaderActions)
                        <div class="disposisi-top-action">
                            <button type="button" class="btn btn-info btn-sm" data-toggle="modal"
                                data-target="#modalHistoryDisposisi">
                                <i class="fas fa-search"></i> Riwayat Disposisi
                            </button>
                        </div>
                        @endif

                        <div class="disposisi-source">
                            <div class="disposisi-source-title">
                                {{ $memoPreferredAssignmentLabel(
                                    $disposisiMemo?->pembuat ?? $memo->pembuat,
                                    null,
                                    data_get($disposisiMemo?->assignment_snapshot, 'display_label'),
                                    $disposisiMemo?->jabatan_snapshot
                                ) }}
                            </div>
                            <div class="disposisi-source-date">{{ $tanggalDisposisiKeluar }}</div>
                        </div>

                        @php
                            $ndKodeId = \App\Models\NotaDinas\NotaDinas::resolveKodeNaskahId();
                            $cetakRouteName = ($ndKodeId !== null && (int) ($memo->kodenaskah_id ?? 0) === (int) $ndKodeId)
                                ? 'kotakproses.notadinas.cetak'
                                : 'kotakproses.memorandum.cetak';
                        @endphp
                        <div class="disposisi-actions disposisi-print-row">
                            <a href="{{ route($cetakRouteName.'.slug', ['id' => $memo->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($memo->nomor_memo)]) }}" target="_blank"
                                class="btn btn-success btn-sm">
                                <i class="fas fa-print"></i> Cetak {{ $cetakRouteName === 'kotakproses.notadinas.cetak' ? 'Nota Dinas' : 'Memo' }}
                            </a>
                        </div>

                        <hr class="disposisi-divider">

                        <div class="disposisi-detail-list">
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Kepada</div>
                                <div class="col-md-8">
                                    @if ($kepadaDisposisiDisplayList->isNotEmpty())
                                    <ol class="detail-list mb-0">
                                        @foreach ($kepadaDisposisiDisplayList as $tujuan)
                                        <li>{{ $tujuan }}</li>
                                        @endforeach
                                    </ol>
                                    @else
                                    <span class="text-muted">
                                        {{ $isTembusanDisposisiContext ? 'Belum ada penerima tembusan disposisi.' : 'Belum ada penerima disposisi.' }}
                                    </span>
                                    @endif
                                </div>
                            </div>
                            @unless ($isTembusanDisposisiContext)
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Tembusan</div>
                                <div class="col-md-8">
                                    @if ($tembusanDisposisiList->isNotEmpty())
                                    <ol class="detail-list mb-0">
                                        @foreach ($tembusanDisposisiList as $tembusan)
                                        <li>{{ $tembusan }}</li>
                                        @endforeach
                                    </ol>
                                    @else
                                    <span class="text-muted">Tidak ada tembusan disposisi.</span>
                                    @endif
                                </div>
                            </div>
                            @endunless
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Urgensi</div>
                                <div class="col-md-8">{{ $memo->sifat_memo ?? '-' }}</div>
                            </div>
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Perintah Disposisi</div>
                                <div class="col-md-8">
                                    @if ($perintahDisposisiKeluar->isNotEmpty())
                                    <ol class="detail-list mb-0">
                                        @foreach ($perintahDisposisiKeluar as $perintah)
                                        <li>{{ $perintah }}</li>
                                        @endforeach
                                    </ol>
                                    @else
                                    <span class="text-muted">Belum ada perintah disposisi.</span>
                                    @endif
                                </div>
                            </div>
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Catatan</div>
                                <div class="col-md-8">
                                    @if ($catatanDisposisiKeluar->isNotEmpty())
                                    <ol class="detail-list mb-0">
                                        @foreach ($catatanDisposisiKeluar as $catatan)
                                        <li>{{ $catatan }}</li>
                                        @endforeach
                                    </ol>
                                    @else
                                    -
                                    @endif
                                </div>
                            </div>
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">{{ $tanggalDisposisiLabel }}</div>
                                <div class="col-md-8">{{ $tanggalDisposisiKeluar }}</div>
                            </div>
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Status Disposisi</div>
                                <div class="col-md-8">
                                    <span
                                        class="disposisi-status-text {{ $statusDisposisiKeluar === 'Sudah didisposisikan' ? 'is-success' : 'is-warning' }}">
                                        {{ $statusDisposisiKeluar }}
                                    </span>
                                </div>
                            </div>
                            @if ($memoContext === 'disposisi_keluar')
                            <div class="row detail-info-row">
                                <div class="col-md-4 detail-info-label">Tanggapan Disposisi</div>
                                <div class="col-md-8">
                                    <div class="disposisi-response-box">
                                        @if ($tanggapanDisposisiKeluar->isNotEmpty())
                                        <ol class="detail-list mb-0">
                                            @foreach ($tanggapanDisposisiKeluar as $tanggapan)
                                            <li>{{ $tanggapan }}</li>
                                            @endforeach
                                        </ol>
                                        @else
                                        <span class="text-muted font-italic">Belum ada tanggapan
                                            disposisi.</span>
                                        @endif
                                    </div>

                                    <div class="disposisi-response-trigger">
                                        @if ($detailTanggapanAktif)
                                        <button type="button" class="btn btn-primary btn-sm" data-toggle="modal"
                                            data-target="#modalSelesaiDisposisiKeluar{{ $detailTanggapanAktif->id_detail }}">
                                            <i class="fas fa-edit"></i> Tanggapan
                                        </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($detailTanggapanAktif)
                <div class="modal fade" id="modalSelesaiDisposisiKeluar{{ $detailTanggapanAktif->id_detail }}"
                    tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form
                                action="{{ route($modPrefix.'disposisi.detail.selesai', $detailTanggapanAktif->id_detail) }}"
                                method="GET">
                                
                                @method('PATCH')
                                <div class="modal-header">
                                    <h5 class="modal-title">Tanggapan Disposisi</h5>
                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                </div>
                                <div class="modal-body">
                                    <div class="form-group mb-0">
                                        <label for="tanggapan_disposisi_{{ $detailTanggapanAktif->id_detail }}">Tanggapan / Hasil Tindak Lanjut
                                            <small class="text-muted">(opsional)</small>
                                        </label>
                                        <textarea id="tanggapan_disposisi_{{ $detailTanggapanAktif->id_detail }}" name="tanggapan" class="form-control" rows="3" maxlength="1000"
                                            placeholder="Deskripsikan tindak lanjut yang sudah dilakukan..."></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-success">Tandai Selesai</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endif

                @endif {{-- /resolved selected header --}}
                @endif {{-- /Blok khusus context disposisi read-only --}}

                <div class="memo-detail-card">
                <div class="card">
                    <div class="card-header card-header-bumn">
                        <h3 class="card-title mb-0">Detail {{ $docTitle }}</h3>
                        @unless ($memoContext === 'tembusan_disposisi')
                        @php
                            $ndKodeId = \App\Models\NotaDinas\NotaDinas::resolveKodeNaskahId();
                            $cetakRouteName = ($ndKodeId !== null && (int) ($memo->kodenaskah_id ?? 0) === (int) $ndKodeId)
                                ? 'kotakproses.notadinas.cetak'
                                : 'kotakproses.memorandum.cetak';
                        @endphp
                        <div class="memo-detail-card-header-actions">
                            <a href="{{ route($cetakRouteName.'.slug', ['id' => $memo->id_memo, 'nomor' => \App\Support\PdfUrlHelper::nomorSlug($memo->nomor_memo)]) }}" target="_blank"
                                class="btn btn-success btn-sm">
                                <i class="fas fa-print"></i> Cetak
                            </a>
                            <button type="button" class="btn btn-info btn-sm" data-toggle="modal"
                                data-target="#modalHistoryDisposisi">
                                <i class="fas fa-search"></i> Riwayat Disposisi
                            </button>
                            @if ($canCreateDisposisiMemoMasuk && ! $isSekretarisPendampingView && ! $isSekretarisReadOnlyTembusanContext)
                            <form action="{{ route(($isNotaDinasDoc ?? false) ? 'nota-dinas.disposisi.memo.buat' : 'disposisi.memo.buat', $memo->id_memo) }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="source" value="{{ $memoContext === 'tembusan' ? 'tembusan' : 'masuk' }}">
                                <input type="hidden" name="from" value="{{ $memoContext === 'tembusan' ? 'tembusan' : (($isNotaDinasDoc ?? false) ? 'nota_dinas_masuk' : 'memorandum_masuk') }}">
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="fas fa-share"></i> Buat Disposisi
                                </button>
                            </form>
                            @endif
                            @if ($canCancelFinalMemo)
                            <button type="button" class="btn btn-danger btn-sm" data-toggle="modal" data-target="#modalBatalkanFinalMemo">
                                <i class="fas fa-ban"></i> Batalkan Dokumen
                            </button>
                            @endif
                        </div>
                        @endunless
                    </div>
                    <div class="card-body pb-2">
                        {{-- ===================================================== --}}
                        {{-- TAB MENU --}}
                        {{-- ===================================================== --}}
                        <ul class="nav nav-tabs mb-3">

                            <li class="nav-item">
                                <a class="nav-link {{ $activeTab === 'tab-info' ? 'active' : '' }}" data-toggle="tab"
                                    href="#tab-info">
                                    Informasi Memo
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link {{ $activeTab === 'tab-isi' ? 'active' : '' }}" data-toggle="tab"
                                    href="#tab-isi">
                                    Isi Memo
                                </a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link {{ $activeTab === 'tab-catatan' ? 'active' : '' }}" data-toggle="tab"
                                    href="#tab-catatan">
                                    Catatan Memo
                                </a>
                            </li>
                        </ul>


                        <div class="tab-content">

                            {{-- ===================================================== --}}
                            {{-- TAB 1 ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â INFORMASI MEMO --}}
                            {{-- ===================================================== --}}
                            <div class="tab-pane fade {{ $activeTab === 'tab-info' ? 'show active' : '' }}"
                                id="tab-info">
                                <div class="card memo-section-card">

                                    <div class="card-body">

                                        {{-- ================= NOMOR MEMO ================= --}}
                                        <div class="row info-row">
                                            <div class="col-md-3 info-label">Nomor {{ $docTitle }}</div>
                                            <div class="col-md-9">

                                                @if (in_array((string) $memo->status_memo, [\App\Models\Memo::STATUS_SELESAI, \App\Models\Memo::STATUS_FINAL_DIBATALKAN], true) && $memo->nomor_memo)
                                                {{-- NOMOR FINAL --}}
                                                <b style="font-size:15px;">
                                                    {{ $memo->nomor_memo }}
                                                </b>

                                                <br>
                                                <small class="text-success fst-italic">
                                                    <i class="fas fa-check-circle"></i>
                                                    Nomor {{ $docLower }} resmi
                                                </small>
                                                @else
                                                {{-- PREVIEW --}}
                                                <span class="text-muted">
                                                    {!! \App\Services\PreviewNomorMemo::makeForMemo($memo) !!}
                                                </span>

                                                <br>
                                                <small style="color: #c24141 !important; font-weight: 500;">
                                                    Nomor final muncul setelah penandatangan menyetujui.
                                                </small>
                                                @endif

                                            </div>
                                        </div>


                                        <div class="row info-row">
                                            <div class="col-md-3 info-label">Status {{ $docTitle }}</div>
                                            <div class="col-md-9">
                                                <span class="badge {{ $memoStatusBadgeClass }} memo-status-badge">{{ $memoStatusLabel }}</span>
                                            </div>
                                        </div>
                                        {{-- ================= TANGGAL MEMO ================= --}}
                                        <div class="row info-row">
                                            <div class="col-md-3 info-label">Tanggal {{ $docTitle }}</div>
                                            <div class="col-md-9">
                                                {{ $tanggalMemoResmi }}
                                            </div>
                                        </div>

                                        <div class="row info-row">
                                            <div class="col-md-3 info-label">Tanggal Draft {{ $docTitle }}</div>
                                            <div class="col-md-9">
                                                {{ $tanggalDraftMemo }}
                                            </div>
                                        </div>

                                        {{-- ================= SIFAT MEMO ================= --}}
                                        <div class="row info-row">
                                            <div class="col-md-3 info-label">Sifat {{ $docShort }}</div>

                                            <div class="col-md-9">

                                                @if (blank($memo->sifat_memo))
                                                <span class="text-muted">-</span>
                                                @else
                                                <b>{{ strtoupper($memo->sifat_memo) }}</b>
                                                @endif

                                                {{-- BUTTON UBAH (HANYA DRAFT) --}}
                                                @if ($canEditMemo)
                                                <button class="btn btn-warning btn-sm btn-ubah ml-2" data-toggle="modal"
                                                    data-target="#modalSifat">
                                                    <i class="fas fa-edit"></i> Ubah
                                                </button>
                                                @endif

                                            </div>
                                        </div>


                                        {{-- ================= KONSEPTOR (READONLY) ================= --}}
                                        <div class="row info-row">
                                            <div class="col-md-3 info-label">Konseptor</div>
                                            <div class="col-md-9">
                                                @php
                                                    $memoCreatorActor = ($memo->relationLoaded('documentActors') ? $memo->documentActors : collect())
                                                        ->firstWhere('actor_role', \App\Models\DocumentActor::ROLE_CREATOR);
                                                    [$memoCreatorLabel, $memoCreatorName] = $memoCreatorActor
                                                        ? $memoActorDisplay($memoCreatorActor)
                                                        : [
                                                            $memoPreferredAssignmentLabel($memo->pembuat, $memo->pembuatAssignment),
                                                            $memo->pembuat?->nama_karyawan,
                                                        ];
                                                    $memoCreatorName = $memoCreatorName ?: $memo->pembuat?->nama_karyawan;
                                                @endphp
                                                {!! $renderMemoPersonBlock(
                                                    $memoCreatorLabel,
                                                    $memoCreatorName
                                                ) !!}
                                            </div>
                                        </div>


                                        {{-- ================= PENANDATANGAN (READONLY) ================= --}}
                                        <div class="row info-row">
                                            <div class="col-md-3 info-label">Penandatangan</div>
                                            <div class="col-md-9">
                                                @php
                                                    $memoSignerActor = ($memo->relationLoaded('documentActors') ? $memo->documentActors : collect())
                                                        ->firstWhere('actor_role', \App\Models\DocumentActor::ROLE_SIGNER);
                                                    [$memoSignerLabel, $memoSignerName] = $memoSignerActor
                                                        ? $memoActorDisplay($memoSignerActor)
                                                        : [
                                                            $memoPreferredAssignmentLabel($memo->penandatanganKaryawan, $memo->penandatanganAssignment),
                                                            $memo->penandatanganKaryawan?->nama_karyawan,
                                                        ];
                                                    $memoSignerName = $memoSignerName ?: $memo->penandatanganKaryawan?->nama_karyawan;
                                                @endphp
                                                {!! $renderMemoPersonBlock(
                                                    $memoSignerLabel,
                                                    $memoSignerName
                                                ) !!}

                                                @if ($canEditMemo)
                                                <button class="btn btn-warning btn-sm btn-ubah ml-2" data-toggle="modal"
                                                    data-target="#modalPenandatangan">
                                                    <i class="fas fa-edit"></i> Ubah
                                                </button>
                                                @endif

                                            </div>
                                        </div>

                                        {{-- ================= KEPADA INTERNAL ================= --}}
                                        <div class="row info-row">
                                            <div class="col-md-3 info-label">Tujuan Memo</div>
                                            <div class="col-md-9">

                                                @php
                                                $canonicalKepada = collect($memo->documentRecipients ?? [])
                                                    ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
                                                    ->sortBy('sequence')
                                                    ->values();
                                                $usesCanonicalKepada = $canonicalKepada->isNotEmpty();
                                                $kepada = $usesCanonicalKepada
                                                    ? $canonicalKepada
                                                    : $memo->penerima->where('tipe', 'kepada');

                                                // Ambil custom recipients dari tb_memo.kepada_custom jika ada
                                                $memoCustomRaw = trim((string) ($memo->kepada_custom ?? ''));
                                                $customRecipientsList = collect();
                                                if ($memoCustomRaw !== '' && $memoCustomRaw !== '-') {
                                                    $customItems = preg_split('/[\r\n,;]+/', $memoCustomRaw) ?: [];
                                                    foreach ($customItems as $item) {
                                                        $cLabel = trim((string) $item);
                                                        if ($cLabel !== '' && $cLabel !== '-') {
                                                            $customRecipientsList->push([
                                                                'label' => $cLabel,
                                                                'is_custom' => true,
                                                            ]);
                                                        }
                                                    }
                                                }

                                                $showKepadaReadBadge = in_array((string) ($context ?? ''), ['keluar', 'status'], true);
                                                @endphp

                                                @if ($kepada->isNotEmpty() || $customRecipientsList->isNotEmpty())
                                                <ol class="memo-recipient-list">
                                                    @foreach ($kepada as $p)
                                                    @php
                                                    [$recipientLabel, $recipientName] = $usesCanonicalKepada
                                                        ? $memoRecipientDisplay($p)
                                                        : [
                                                            \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                                                karyawan: $p->karyawan,
                                                                assignment: $p->assignment ?? null,
                                                                snapshotLabel: $p->nama_custom ?? null,
                                                                referenceDate: $memo->tanggal_memo ?? $memo->created_at
                                                            ),
                                                            $p->karyawan?->nama_karyawan,
                                                        ];
                                                    $isCustomRow = ! $usesCanonicalKepada && empty($p->karyawan_id) && empty($p->assignment_id) && filled($p->nama_custom);
                                                    $recipientRead = $isCustomRow ? true : $memoRecipientReadState($p);
                                                    $recipientReadLabel = $isCustomRow ? 'Sudah baca' : ($recipientRead ? 'Sudah baca' : 'Belum dibaca');
                                                    $badgeClass = $isCustomRow ? 'is-custom' : ($recipientRead ? 'is-read' : 'is-unread');
                                                    @endphp
                                                    <li>
                                                        @if ($showKepadaReadBadge)
                                                        <div class="memo-recipient-item">
                                                            {!! $renderMemoPersonBlock($recipientLabel, $recipientName) !!}
                                                            <span class="memo-recipient-status-badge {{ $badgeClass }}">
                                                                {{ $recipientReadLabel }}
                                                            </span>
                                                        </div>
                                                        @else
                                                        {!! $renderMemoPersonBlock($recipientLabel, $recipientName) !!}
                                                        @endif
                                                    </li>
                                                    @endforeach

                                                    {{-- Tampilkan custom recipient dari kepada_custom jika belum ada di list --}}
                                                    @foreach ($customRecipientsList as $cItem)
                                                    @php
                                                        $cLabelLower = mb_strtolower($cItem['label']);
                                                        $alreadyShown = $kepada->contains(function ($p) use ($usesCanonicalKepada, $cLabelLower, $memoRecipientDisplay, $memoPreferredAssignmentLabel) {
                                                            [$lbl] = $usesCanonicalKepada ? $memoRecipientDisplay($p) : [$memoPreferredAssignmentLabel($p->karyawan)];
                                                            return mb_strtolower(trim($lbl)) === $cLabelLower;
                                                        });
                                                    @endphp
                                                    @if (! $alreadyShown)
                                                    <li>
                                                        @if ($showKepadaReadBadge)
                                                        <div class="memo-recipient-item">
                                                            {!! $renderMemoPersonBlock($cItem['label'], null) !!}
                                                            <span class="memo-recipient-status-badge is-custom">
                                                                Sudah baca
                                                            </span>
                                                        </div>
                                                        @else
                                                        {!! $renderMemoPersonBlock($cItem['label'], null) !!}
                                                        @endif
                                                    </li>
                                                    @endif
                                                    @endforeach
                                                </ol>
                                                @else
                                                <small class="memo-detail-muted">Belum ada tujuan memo</small>
                                                @endif

                                                {{-- BUTTON --}}
                                                @if ($canEditMemo)
                                                <button class="btn btn-warning btn-sm btn-ubah mt-2" data-toggle="modal"
                                                    data-target="#modalKepada">
                                                    <i class="fas fa-edit"></i> Ubah
                                                </button>
                                                @endif

                                            </div>
                                        </div>



                                        {{-- ================= TEMBUSAN ================= --}}
                                        <div class="row info-row">
                                            <div class="col-md-3 info-label">Distribusi Memorandum</div>
                                            <div class="col-md-9">
                                                @php
                                                $penerimaUtamaCount = $kepada->count();
                                                @endphp

                                                @if ($memo->status_memo === 'selesai')
                                                <span class="memo-distribusi-badge memo-distribusi-badge--soft-success">Terdistribusi</span>
                                                <div class="mt-2 memo-detail-muted">
                                                    Memorandum telah disalurkan ke {{ $penerimaUtamaCount }}
                                                    penerima
                                                    utama.
                                                </div>
                                                @if ($penerimaUtamaCount === 0)
                                                <div class="mt-2 text-warning">
                                                    Peringatan: memorandum berstatus selesai tetapi belum memiliki
                                                    penerima
                                                    utama.
                                                </div>
                                                @endif
                                                @else
                                                <span class="memo-distribusi-badge memo-distribusi-badge--soft-muted">Belum Terdistribusi</span>
                                                <div class="mt-2 memo-detail-muted">
                                                    Distribusi berjalan setelah memorandum berstatus selesai.
                                                </div>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- ================= TEMBUSAN ================= --}}
                                        <div class="row info-row">
                                            <div class="col-md-3 info-label">Tembusan</div>
                                            <div class="col-md-9">

                                                @php
                                                $canonicalTembusan = collect($memoTembusanRecipients ?? [])
                                                    ->sortBy('sequence')
                                                    ->values();
                                                $usesCanonicalTembusan = $canonicalTembusan->isNotEmpty();
                                                $tembusan = $usesCanonicalTembusan
                                                    ? $canonicalTembusan
                                                    : $memo->tembusanMemo;
                                                $showTembusanReadBadge = in_array((string) ($context ?? ''), ['keluar', 'status'], true);
                                                @endphp

                                                @if ($tembusan->isNotEmpty())
                                                <ol class="memo-recipient-list">
                                                    @foreach ($tembusan as $p)
                                                    @php
                                                    [$recipientLabel, $recipientName] = $usesCanonicalTembusan
                                                        ? $memoRecipientDisplay($p)
                                                        : [
                                                            \App\Support\TimeAwareAssignmentResolver::resolveDisplayLabel(
                                                                karyawan: $p->karyawan,
                                                                assignment: $p->assignment ?? null,
                                                                snapshotLabel: $p->nama_custom ?? null,
                                                                referenceDate: $memo->tanggal_memo ?? $memo->created_at
                                                            ),
                                                            $p->karyawan?->nama_karyawan,
                                                        ];
                                                    $isCustomTembusan = ! $usesCanonicalTembusan && empty($p->id_karyawan) && empty($p->assignment_id) && filled($p->nama_custom ?? null);
                                                    $recipientRead = $isCustomTembusan ? true : $memoTembusanReadState($p);
                                                    $recipientReadLabel = $isCustomTembusan ? 'Sudah baca' : ($recipientRead ? 'Sudah baca' : 'Belum dibaca');
                                                    $badgeClass = $isCustomTembusan ? 'is-custom' : ($recipientRead ? 'is-read' : 'is-unread');
                                                    @endphp
                                                    <li>
                                                        @if ($showTembusanReadBadge)
                                                        <div class="memo-recipient-item">
                                                            {!! $renderMemoPersonBlock($recipientLabel, $recipientName) !!}
                                                            <span class="memo-recipient-status-badge {{ $badgeClass }}">
                                                                {{ $recipientReadLabel }}
                                                            </span>
                                                        </div>
                                                        @else
                                                        {!! $renderMemoPersonBlock($recipientLabel, $recipientName) !!}
                                                        @endif
                                                    </li>
                                                    @endforeach
                                                </ol>
                                                @else
                                                -
                                                @endif



                                                {{-- BUTTON --}}
                                                @if ($canEditMemo)
                                                <button class="btn btn-warning btn-sm btn-ubah mt-2" data-toggle="modal"
                                                    data-target="#modalTembusan">
                                                    <i class="fas fa-edit"></i> Ubah
                                                </button>
                                                @endif

                                            </div>
                                        </div>



                                        {{-- ================= PERIHAL ================= --}}
                                        <div class="row info-row">
                                            <div class="col-md-3 info-label">Perihal</div>

                                            <div class="col-md-9">

                                                {{ $memo->perihal ?? '-' }}

                                                {{-- BUTTON UBAH (HANYA DRAFT) --}}
                                                @if ($canEditMemo)
                                                <button class="btn btn-warning btn-sm btn-ubah ml-2" data-toggle="modal"
                                                    data-target="#modalPerihal">
                                                    <i class="fas fa-edit"></i> Ubah
                                                </button>
                                                @endif

                                            </div>
                                        </div>


                                        {{-- ================= PEMERIKSA ================= --}}
                                        <div class="row info-row">
                                            <div class="col-md-3 info-label">{{ $isMemoGroupContext ? 'Status Pemeriksa' : 'Pemeriksa' }}</div>
                                            <div class="col-md-9">
                                                @if ($isMemoGroupContext)
                                                    @include('memorandum.partials.status-pemeriksa')
                                                @else
                                                    @include('kotakproses.memorandum.partials.pemeriksa-timeline')
                                                @endif

                                                @if ($canEditMemo)
                                                <button class="btn btn-warning btn-sm btn-ubah mt-2" data-toggle="modal"
                                                    data-target="#modalPemeriksa">
                                                    <i class="fas fa-edit"></i> Ubah Assignment Pemeriksa
                                                </button>
                                                @if ($canEditMemoPemeriksaUrutan)
                                                <button class="btn btn-outline-primary btn-sm btn-ubah mt-2 ml-1" data-toggle="modal"
                                                    data-target="#modalUrutanPemeriksaMemo">
                                                    <i class="fas fa-sort"></i> Ubah Urutan
                                                </button>
                                                @endif
                                                @endif
                                            </div>
                                        </div>



                                    </div>
                                </div>
                            </div>

                            {{-- ===================================================== --}}
                            {{-- TAB 2 ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ISI MEMO + LAMPIRAN (SIPADI STYLE FINAL) --}}
                            {{-- ===================================================== --}}
                            <div class="tab-pane fade {{ $activeTab === 'tab-isi' ? 'show active' : '' }}" id="tab-isi">
                                <div class="card memo-section-card mb-4">

                                            {{-- HEADER ISI MEMO --}}
                                            <div class="memo-detail-subheader d-flex justify-content-between align-items-center">

                                                <b>Isi {{ $docShort }}</b>

                                                @if ($canEditMemo)
                                                <a href="{{ route($kpPrefix.'edit-isi', $memo->id_memo) }}"
                                                    class="btn btn-warning btn-sm px-3">
                                                    <i class="fas fa-edit"></i> Ubah Isi {{ $docShort }}
                                                </a>
                                                @endif


                                            </div>

                                            {{-- BODY ISI MEMO --}}
                                            <div class="card-body">

                                                @include('components.memorandum.paged-isi-memo', [
                                                    'isiMemo' => $memo->isi_memo,
                                                ])

                                                @php
                                                    $bolehEdit = $canEditMemo;
                                                    $lampiranText = trim((string) ($memo->getAttribute('lampiran') ?? ''));
                                                    if ($lampiranText === '' || in_array($lampiranText, ['*', '-', '--', 'null'], true)) {
                                                        $lampiranText = '-';
                                                    }
                                                    $lampiranFiles = $memo->relationLoaded('lampiran')
                                                        ? $memo->getRelation('lampiran')
                                                        : collect();
                                                    $lampiranDisplayItems = $lampiranFiles
                                                        ->map(static function ($file) use ($memo, $memoContext, $bolehEdit, $kpPrefix): array {
                                                            return [
                                                                'label' => $file->nama_file ?? 'Lampiran Memo',
                                                                'preview_url' => route($kpPrefix.'lampiran.preview', [
                                                                    'id' => $memo->id_memo,
                                                                    'lampiranId' => $file->id,
                                                                    'memo_context' => $memoContext ?? 'draft',
                                                                ]),
                                                                'download_url' => null,
                                                                'size_bytes' => (int) ($file->ukuran_file ?? 0),
                                                                'delete_url' => $bolehEdit
                                                                    ? route($kpPrefix.'lampiran.destroy', [
                                                                        'id' => $memo->id_memo,
                                                                        'lampiranId' => $file->id,
                                                                    ])
                                                                    : null,
                                                                'delete_form_class' => 'js-memo-lampiran-delete-form',
                                                            ];
                                                        })
                                                        ->values();
                                            @endphp

                                                @include('components.surat.lampiran-surat', [
                                                    'lampiranItems' => $lampiranDisplayItems,
                                                    'lampiranJumlah' => $lampiranText,
                                                    'lampiranJudul' => 'Lampiran Memo',
                                                    'lampiranEditTarget' => $bolehEdit ? '#modalLampiran' : null,
                                                    'lampiranZipUrl' => route($kpPrefix.'lampiran.zip', [
                                                        'id' => $memo->id_memo,
                                                        'context' => $memoContext ?? 'draft',
                                                    ]),
                                                ])

                                            </div>
                                        </div>
                            </div> {{-- /.tab-pane #tab-isi --}}

                            {{-- ===================================================== --}}
                            {{-- TAB 3 ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â CATATAN MEMO (LIST ONLY) --}}
                            {{-- ===================================================== --}}
                            <div class="tab-pane fade {{ $activeTab === 'tab-catatan' ? 'show active' : '' }}"
                                id="tab-catatan">

                                <div class="card memo-section-card">

                                    {{-- HEADER --}}
                                    <div class="section-title d-flex justify-content-between align-items-center">
                                        <span>
                                            <i class="fas fa-sticky-note"></i> Catatan Memo
                                        </span>

                                        @if ($canEditMemo)
                                        <button type="button" class="btn btn-light btn-sm" data-toggle="modal"
                                            data-target="#modalBalasCatatanMemo">
                                            <i class="fas fa-reply"></i> Balas Catatan
                                        </button>
                                        @endif
                                    </div>

                                    {{-- BODY --}}
                                    <div class="card-body">
                                        @php
                                        $hasRecipientNoteItems = $memoRecipientNoteItems->isNotEmpty();
                                        $hasRevisionHistoryItems = $memoRevisionHistoryItems->isNotEmpty();
                                        @endphp

                                        @if ($hasRecipientNoteItems)
                                        <div class="memo-note-section">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                                                <div class="memo-note-section-title mb-0">Catatan untuk Penerima</div>

                                                @if ($canReplyRecipientNotes)
                                                <button type="button" class="btn btn-outline-primary btn-sm"
                                                    data-toggle="modal" data-target="#modalBalasanPenerimaMemo">
                                                    <i class="fas fa-reply"></i> Tambah Balasan
                                                </button>
                                                @endif
                                            </div>

                                            @foreach ($memoRecipientNoteItems as $historyItem)
                                            <div class="memo-note-card">
                                                <div class="memo-note-card__top">
                                                    <div>
                                                        <div class="memo-note-card__heading">
                                                            <span class="memo-note-card__label">{{ $historyItem['title'] }}</span>
                                                            <span class="memo-note-card__badge {{ $historyItem['badge_class'] }}">
                                                                {{ $historyItem['badge'] }}
                                                            </span>
                                                        </div>
                                                        <div class="memo-note-card__role">
                                                            {{ $historyItem['role'] }}
                                                        </div>
                                                        <div class="memo-note-card__meta">
                                                            {{ $historyItem['actor'] }}
                                                        </div>
                                                    </div>

                                                    <div class="memo-note-card__date">
                                                        {{ $historyItem['date'] }}
                                                    </div>
                                                </div>

                                                <div class="memo-note-card__body">
                                                    {!! nl2br(e($historyItem['body'])) !!}
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>
                                        @endif

                                        @if ($hasRevisionHistoryItems)
                                        <div class="memo-note-section">
                                            <div class="memo-note-section-title">Riwayat Catatan Perbaikan</div>

                                            @foreach ($memoRevisionHistoryItems as $historyItem)
                                            <div class="memo-note-card">
                                                <div class="memo-note-card__top">
                                                    <div>
                                                        <div class="memo-note-card__heading">
                                                            <span class="memo-note-card__label">{{ $historyItem['title'] }}</span>
                                                            <span class="memo-note-card__badge {{ $historyItem['badge_class'] }}">
                                                                {{ $historyItem['badge'] }}
                                                            </span>
                                                        </div>
                                                        <div class="memo-note-card__role">
                                                            {{ $historyItem['role'] }}
                                                        </div>
                                                        <div class="memo-note-card__meta">
                                                            {{ $historyItem['actor'] }}
                                                        </div>
                                                    </div>

                                                    <div class="memo-note-card__date">
                                                        {{ $historyItem['date'] }}
                                                    </div>
                                                </div>

                                                <div class="memo-note-card__body">
                                                    {!! nl2br(e($historyItem['body'])) !!}
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>
                                        @endif

                                        @if (! $hasRecipientNoteItems && ! $hasRevisionHistoryItems)
                                        <p class="text-muted text-center mb-0">
                                            Belum ada catatan memo.
                                        </p>
                                        @endif

                                    </div>
                                </div>
                            </div>

                            @if ($canEditMemo)
                            <div class="modal fade" id="modalBalasCatatanMemo" tabindex="-1" role="dialog"
                                aria-labelledby="modalBalasCatatanMemoLabel" aria-hidden="true">
                                <div class="modal-dialog modal-md modal-dialog-centered" role="document">
                                    <div class="modal-content">
                                        <form method="POST"
                                            action="{{ route($kpPrefix.'storeCatatan', $memo->id_memo) }}">
                                            @csrf
                                            <input type="hidden" name="jenis" value="balasan_revisi">
                                            <input type="hidden" name="memo_context" value="{{ $memoContext ?? 'draft' }}">

                                            <div class="modal-header bg-primary text-white">
                                                <h6 class="modal-title font-weight-bold"
                                                    id="modalBalasCatatanMemoLabel">
                                                    <i class="fas fa-reply"></i> Balas Catatan
                                                </h6>
                                                <button type="button" class="close text-white" data-dismiss="modal">
                                                    <span>&times;</span>
                                                </button>
                                            </div>

                                            <div class="modal-body">
                                                <div class="form-group mb-0">
                                                    <label for="catatan_balasan_konseptor" class="font-weight-bold">
                                                        Catatan Balasan Konseptor (Opsional)
                                                    </label>
                                                    <textarea id="catatan_balasan_konseptor" name="catatan" rows="4"
                                                        class="form-control @error('catatan') is-invalid @enderror"
                                                        placeholder="Contoh: Revisi sudah diperbaiki sesuai catatan pemeriksa."
                                                        required>{{ old('jenis') === 'balasan_revisi' ? old('catatan') : '' }}</textarea>

                                                    @error('catatan')
                                                    <div class="invalid-feedback mt-2">
                                                        {{ $message }}
                                                    </div>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                                    Batal
                                                </button>
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fas fa-save"></i> Simpan Catatan
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @endif

                            @if ($canReplyRecipientNotes)
                            <div class="modal fade" id="modalBalasanPenerimaMemo" tabindex="-1" role="dialog"
                                aria-labelledby="modalBalasanPenerimaMemoLabel" aria-hidden="true">
                                <div class="modal-dialog modal-md modal-dialog-centered" role="document">
                                    <div class="modal-content">
                                        <form method="POST"
                                            action="{{ route($kpPrefix.'storeCatatan', $memo->id_memo) }}">
                                            @csrf
                                            <input type="hidden" name="jenis" value="balasan_penerima">
                                            <input type="hidden" name="memo_context" value="{{ $memoContext ?? 'draft' }}">

                                            <div class="modal-header bg-primary text-white">
                                                <h6 class="modal-title font-weight-bold"
                                                    id="modalBalasanPenerimaMemoLabel">
                                                    <i class="fas fa-reply"></i> Tambah Balasan
                                                </h6>
                                                <button type="button" class="close text-white" data-dismiss="modal">
                                                    <span>&times;</span>
                                                </button>
                                            </div>

                                            <div class="modal-body">
                                                <div class="form-group mb-0">
                                                    <label for="catatan_balasan_penerima" class="font-weight-bold">
                                                        Balasan Penerima
                                                    </label>
                                                    <textarea id="catatan_balasan_penerima" name="catatan" rows="4"
                                                        class="form-control @error('catatan') is-invalid @enderror"
                                                        placeholder="Tulis balasan atau informasi tindak lanjut..."
                                                        required>{{ old('jenis') === 'balasan_penerima' ? old('catatan') : '' }}</textarea>

                                                    @error('catatan')
                                                    <div class="invalid-feedback mt-2">
                                                        {{ $message }}
                                                    </div>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                                    Batal
                                                </button>
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fas fa-save"></i> Simpan Balasan
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @endif

                        </div> {{-- /.tab-content --}}

                    </div> {{-- /.card-body.pb-2 atau /.container-fluid inner --}}

                    {{-- Tutup wrapper tambahan yang hanya dibuka untuk context disposisi read-only --}}
                    @if ($showDisposisiReadOnlyContext)
                </div> {{-- /.card memorandum wrapper --}}
            </div> {{-- /.memo-detail-card --}}
            @endif {{-- /Wrapper tambahan disposisi read-only --}}

            @php
            use App\Models\MemoApproval;
            use App\Services\Memorandum\MemoPemeriksaChainService;

            $userId = (int) auth()->user()->id_karyawan;
            $currentAssignmentId = (int) (auth()->user()->current_assignment_id ?? 0);
            $activePemeriksaApproval = app(MemoPemeriksaChainService::class)->findActivePemeriksaApproval($memo);
            $currentUserPemeriksaRow = $memo->approval
                ->where('role', MemoApproval::ROLE_PEMERIKSA)
                ->first(function ($approval) use ($memo, $currentAssignmentId, $userId) {
                    $actor = $memo->documentActorForApproval($approval);
                    $approvalAssignmentId = (int) ($actor?->assignment_id ?: ($approval->assignment_id ?? 0));

                    if ($currentAssignmentId > 0 && $approvalAssignmentId > 0) {
                        return $approvalAssignmentId === $currentAssignmentId
                            || (int) $approval->karyawan_id === $userId;
                    }

                    return (int) $approval->karyawan_id === $userId;
                });
            $isSekretarisMonitoringPersetujuanView = $memoContext === 'persetujuan' && auth()->user()->isSekretaris();
            $isSekretarisMonitoringStatusView = $memoContext === 'status' && auth()->user()->isSekretaris();
            $isSekretarisMonitoringFinalisasiView = $memoContext === 'finalisasi' && auth()->user()->isSekretaris();
            $activeActorAssignmentId = $activePemeriksaApproval
                ? (int) (data_get($memo->documentActorForApproval($activePemeriksaApproval), 'assignment_id') ?: ($activePemeriksaApproval->assignment_id ?? 0))
                : 0;
            $canActAsActivePemeriksa = $activePemeriksaApproval
                && (
                    ($currentAssignmentId > 0 && $activeActorAssignmentId > 0)
                        ? (
                            $activeActorAssignmentId === $currentAssignmentId
                            || \App\Models\JabatanAssignment::query()
                                ->where('karyawan_id', $userId)
                                ->where('id', $activeActorAssignmentId)
                                ->exists()
                        )
                        : (int) $activePemeriksaApproval->karyawan_id === $userId
                )
                && (string) $memo->status_memo === \App\Models\Memo::STATUS_MENUNGGU_PERSETUJUAN;
            $isWaitingPreviousPemeriksa = $currentUserPemeriksaRow
                && (string) $currentUserPemeriksaRow->status === MemoApproval::STATUS_MENUNGGU_GILIRAN
                && (string) $memo->status_memo === \App\Models\Memo::STATUS_MENUNGGU_PERSETUJUAN;
            $approvalAktif = $canActAsActivePemeriksa
                ? $activePemeriksaApproval
                : ($memo->status_memo === \App\Models\Memo::STATUS_MENUNGGU_TTD
                    ? $memo->approval
                        ->where('karyawan_id', $userId)
                        ->where('role', MemoApproval::ROLE_PENANDATANGAN)
                        ->where('status', MemoApproval::STATUS_PENDING)
                        ->first()
                    : null);
            $hideMainActionsForReadonlyContext = $isTembusanDisposisiContext
                || $isSekretarisPendampingView
                || ($isSekretarisMonitoringPersetujuanView && ! $isPembuatMemo && ! $canActAsActivePemeriksa)
                || ($isSekretarisMonitoringStatusView && ! $isPembuatMemo)
                || ($isSekretarisMonitoringFinalisasiView
                    && ! $isPembuatMemo
                    && ! (
                        $approvalAktif
                        && $approvalAktif->role === MemoApproval::ROLE_PENANDATANGAN
                        && $memo->status_memo === \App\Models\Memo::STATUS_MENUNGGU_TTD
                    ));
            @endphp
            {{-- ===================================================== --}}
            {{-- ACTION BUTTON --}}
            {{-- ===================================================== --}}
            @unless ($hideMainActionsForReadonlyContext)
            <div class="mt-4 memo-main-actions">

                {{-- ================= KONSEPTOR ================= --}}
                @if ($memo->pembuat_id == auth()->user()->id_karyawan)

                @if (in_array($memo->status_memo, ['draft', 'revisi']))
                <button type="button" class="btn btn-success" data-toggle="modal" data-target="#modalKirimMemo">
                    <i class="fas fa-paper-plane"></i> Kirim ke Pemeriksa Memo
                </button>
                @endif

                @if (in_array($memo->status_memo, ['draft', 'revisi', 'menunggu_persetujuan', 'menunggu_ttd', 'revisi_ttd', 'revisi_konseptor', 'dikirim', 'menunggu_ttd_asli', 'menunggu_penandatangan']))
                <button class="btn btn-danger" data-toggle="modal" data-target="#modalBatalkanMemo">
                    <i class="fas fa-times-circle"></i> Batalkan Memo
                </button>
                @endif

                @endif

                {{-- ================= SUPERADMIN (HANYA BATAL / EMERGENCY INTERVENTION) ================= --}}
                @if (auth()->user()->isSuperAdmin() && $memo->pembuat_id != auth()->user()->id_karyawan && ! $canActAsActivePemeriksa && ! ($approvalAktif && $approvalAktif->role === MemoApproval::ROLE_PENANDATANGAN))
                @if (in_array($memo->status_memo, ['draft', 'revisi', 'menunggu_persetujuan', 'menunggu_ttd', 'revisi_ttd', 'revisi_konseptor', 'dikirim', 'menunggu_ttd_asli', 'menunggu_penandatangan']))
                <button class="btn btn-danger" data-toggle="modal" data-target="#modalBatalkanMemo">
                    <i class="fas fa-times-circle"></i> Batalkan Memo
                </button>
                @endif
                @endif

                @if ($isWaitingPreviousPemeriksa)
                <div class="alert alert-info py-2 px-3 mb-3">
                    Menunggu giliran pemeriksaan.
                </div>
                @endif

                {{-- ================= PEMERIKSA ================= --}}
                @if ($canActAsActivePemeriksa)
                <form method="POST" action="{{ route($modPrefix.'pemeriksa.approve', $memo->id_memo) }}"
                    class="d-inline" onsubmit="var f = this; setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Memproses...'; } }, 10);">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check"></i> Setujui
                    </button>
                </form>


                <button class="btn btn-warning" data-toggle="modal" data-target="#modalReturnKonseptor">
                    <i class="fas fa-undo"></i> Kembali ke Konseptor
                </button>
                <button type="button" class="btn btn-info" data-toggle="modal" data-target="#modalCatatanMemo">
                    <i class="fas fa-sticky-note"></i> Catatan Memo
                </button>

                <button class="btn btn-danger" data-toggle="modal" data-target="#modalBatalkanMemo">
                    <i class="fas fa-times-circle"></i> Batalkan Memo
                </button>
                @endif

                {{-- ================= PENANDATANGAN ================= --}}
                @if ($approvalAktif && $approvalAktif->role === MemoApproval::ROLE_PENANDATANGAN && $memo->status_memo ===
                \App\Models\Memo::STATUS_MENUNGGU_TTD)
                <button type="button" class="btn btn-success" data-toggle="modal" data-target="#modalTtdPenandatangan">
                    <i class="fas fa-signature"></i>
                    Setujui
                </button>

                <button class="btn btn-warning" data-toggle="modal" data-target="#modalReturnKonseptor">
                    <i class="fas fa-undo"></i> Kembali ke Konseptor
                </button>

                <button type="button" class="btn btn-info" data-toggle="modal" data-target="#modalCatatanMemo">
                    <i class="fas fa-sticky-note"></i> Catatan
                </button>

                <button class="btn btn-danger" data-toggle="modal" data-target="#modalBatalkanMemo">
                    <i class="fas fa-times-circle"></i> Batalkan
                </button>
                @endif

                @if ($canCancelFinalMemo)
                <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#modalBatalkanFinalMemo">
                    <i class="fas fa-ban"></i> Batalkan Dokumen
                </button>
                @endif

            </div>

            @else
            {{-- Tombol Batal untuk Superadmin atau Konseptor jika membuka naskah dari konteks readonly --}}
            @if ($canCancelFinalMemo)
            <div class="mt-4 memo-main-actions">
                <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#modalBatalkanFinalMemo">
                    <i class="fas fa-ban"></i> Batalkan Dokumen
                </button>
            </div>
            @elseif ((auth()->user()->isSuperAdmin() || $memo->pembuat_id == auth()->user()->id_karyawan) && in_array($memo->status_memo, ['draft', 'revisi', 'menunggu_persetujuan', 'menunggu_ttd', 'revisi_ttd', 'revisi_konseptor', 'dikirim', 'menunggu_ttd_asli', 'menunggu_penandatangan']))
            <div class="mt-4 memo-main-actions">
                <button class="btn btn-danger" data-toggle="modal" data-target="#modalBatalkanMemo">
                    <i class="fas fa-times-circle"></i> Batalkan Memo
                </button>
            </div>
            @endif
            @endunless


    </div>
</section>

{{-- ===================================================== --}}
{{-- MODAL INCLUDE (WAJIB SEMUA DIMASUKKAN) --}}
{{-- ===================================================== --}}

@unless ($isTembusanDisposisiContext)
@if ($canEditMemo)
@include('kotakproses.memorandum.modals.modal-pemeriksa')
@include('kotakproses.memorandum.modals.modal-urutan-pemeriksa')

@include('kotakproses.memorandum.modals.modal-penandatangan')

@include('kotakproses.memorandum.modals.modal-sifat')

@include('kotakproses.memorandum.modals.modal-perihal')

@include('kotakproses.memorandum.modals.modal-kepada')

@include('kotakproses.memorandum.modals.modal-tembusan')

@include('kotakproses.memorandum.modals.modal-lampiran')
@endif

@include('kotakproses.memorandum.modals.modal-catatan')

@include('kotakproses.memorandum.modals.modal-batalkan')
@include('kotakproses.memorandum.modals.modal-batalkan-final')

@include('kotakproses.memorandum.modals.modal-kirim')

@include('kotakproses.memorandum.modals.modal-return-konseptor')

@include('kotakproses.memorandum.modals.modal-ttd-penandatangan')

@if ($memoContext === 'status')
@endif
@endunless

@include('kotakproses.memorandum.modals.modal-history-disposisi')



{{-- ===================================================== --}}
{{-- END MODAL INCLUDE --}}
{{-- ===================================================== --}}



@endsection

@push('scripts')
<script>
$(document).ready(function() {
    const $disposisiTab = $('#tab-disposisi');
    const $disposisiCard = $disposisiTab.find('.card-body').last();

    function initializeDisposisiSelect2(selector, options) {
        $(selector).each(function() {
            const $select = $(this);

            if ($select.hasClass('select2-hidden-accessible')) {
                $select.select2('destroy');
            }

            $select.select2($.extend({
                width: '100%',
                minimumResultsForSearch: 0,
                minimumInputLength: 0,
                dropdownAutoWidth: true,
                dropdownParent: $disposisiCard.length ? $disposisiCard : $disposisiTab,
                language: {
                    noResults: function() {
                        return 'Data tidak ditemukan';
                    },
                    searching: function() {
                        return 'Mencari...';
                    }
                }
            }, options));
        });
    }

    initializeDisposisiSelect2('.select2-disposisi-kepada', {
        placeholder: 'Cari penerima disposisi...',
        allowClear: true,
        closeOnSelect: true
    });

    initializeDisposisiSelect2('.select2-disposisi-tembusan', {
        placeholder: 'Cari tembusan disposisi...',
        allowClear: false,
        closeOnSelect: false,
        selectionCssClass: 'disposisi-select2-multiple'
    });

    $(document).on('select2:open', function() {
        const searchField = document.querySelector(
            '.select2-container--open .select2-search__field');

        if (searchField) {
            searchField.focus();
        }
    });

});

$(document).on('submit', '.js-memo-lampiran-delete-form', function(event) {
    const form = this;

    if (window.Swal && typeof window.Swal.fire === 'function') {
        event.preventDefault();

        window.Swal.fire({
            icon: 'warning',
            title: 'Hapus Lampiran?',
            text: 'File lampiran akan dihapus dari memorandum ini.',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc3545'
        }).then(function(result) {
            if (result.isConfirmed) {
                form.submit();
            }
        });

        return;
    }

    if (!confirm('Hapus file lampiran ini?')) {
        event.preventDefault();
    }
});

$(document).on('hidden.bs.modal', '#modalHistoryDisposisi', function () {
    $('.modal-backdrop').remove();
    $('body').removeClass('modal-open').css('padding-right', '');
});
</script>
@endpush
