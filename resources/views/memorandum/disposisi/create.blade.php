@extends('layouts.app')

@php
    $isNotaDinasDoc = $isNotaDinasDoc ?? (isset($memo) && $memo->isNotaDinas());
    $docLabel = $isNotaDinasDoc ? 'Nota Dinas' : 'Memorandum';
    $shortDocLabel = $isNotaDinasDoc ? 'Nota Dinas' : 'Memo';
    $routePrefix = $isNotaDinasDoc ? 'nota-dinas' : 'memorandum';
    $disposisiCreateFrom = (string) request()->query('from', '');
    $disposisiCreateTitle = match ($disposisiCreateFrom) {
        'tembusan' => 'Buat Disposisi Tembusan',
        'tembusan_disposisi' => 'Buat Disposisi Lanjutan Tembusan',
        'disposisi_masuk' => 'Buat Disposisi Lanjutan ' . $docLabel,
        default => 'Buat Disposisi ' . $docLabel . ' Masuk',
    };
@endphp

@section('title', $disposisiCreateTitle)

@push('styles')
<style>
.disposisi-memo-form .select2-container {
    width: 100% !important;
    display: block;
}

.disposisi-memo-select2-dropdown {
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
    border: 1px solid #c0d1e5 !important;
    border-radius: 6px !important;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12) !important;
    z-index: 1060 !important;
}

.disposisi-memo-select2-dropdown.select2-dropdown--below {
    margin-top: 6px !important;
}

.disposisi-memo-select2-dropdown.select2-dropdown--above {
    margin-bottom: 6px !important;
}

.disposisi-memo-select2-dropdown .select2-results {
    max-width: 100% !important;
}

.disposisi-memo-select2-dropdown .select2-results__options {
    max-height: 220px;
    overflow-y: auto;
    overflow-x: hidden;
}

.disposisi-memo-select2-dropdown .select2-results__option {
    white-space: normal !important;
    word-break: break-word !important;
    overflow-wrap: anywhere !important;
    line-height: 1.4 !important;
    padding: 8px 12px !important;
    font-size: 0.84rem !important;
}

.disposisi-memo-select2-dropdown .select2-results__option--highlighted[aria-selected] {
    background-color: #0067ac !important;
    color: #fff !important;
}

.disposisi-create-page { padding-bottom: 2rem; }
.disposisi-create-header-title {
    margin-bottom: 0;
    font-size: 1.05rem;
    font-weight: 700;
    color: #0f172a;
}
.disposisi-panel .card-header h5 {
    font-size: 0.95rem;
    letter-spacing: 0.01em;
}
.disposisi-panel .card-header {
    background: linear-gradient(180deg, #0d6fb9 0%, #0b5ea7 100%);
    color: #fff;
    border-bottom: 1px solid rgba(255,255,255,0.12);
    padding: 0.9rem 1.1rem;
}
.card-header-bumn {
    background: linear-gradient(180deg, #0d6fb9 0%, #0b5ea7 100%);
    color: #fff;
    border-bottom: 1px solid rgba(255,255,255,0.12);
    padding: 0.75rem 1rem;
}
.disposisi-create-header-breadcrumb {
    margin-bottom: 0;
    justify-content: flex-end;
    flex-wrap: nowrap;
    white-space: nowrap;
}
.disposisi-create-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 1.25rem;
    align-items: start;
}
.disposisi-panel {
    border: 1px solid #e3e9f1;
    border-radius: 0.8rem;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 0.45rem 1.3rem rgba(15, 23, 42, 0.055);
}
.disposisi-panel-body { padding: 1.35rem; }
.disposisi-summary-badge {
    margin-left: auto;
    padding: 0.35rem 0.7rem;
    border-radius: 999px;
    background: #eaf3ff;
    color: #0865c0;
    font-size: 0.78rem;
    font-weight: 700;
    white-space: nowrap;
}
.disposisi-summary-list {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    overflow: hidden;
    border: 1px solid #edf1f5;
    border-radius: 0.65rem;
    background: #f8fafc;
}
.disposisi-summary-item {
    display: block;
    grid-column: span 3;
    min-width: 0;
    padding: 0.9rem 1rem;
    border-right: 1px solid #edf1f5;
    border-bottom: 1px solid #edf1f5;
}
.disposisi-summary-item:nth-child(2),
.disposisi-summary-item:nth-child(4) { border-right: 0; }
.disposisi-summary-item:nth-child(5) {
    grid-column: 1 / -1;
    border-right: 0;
    border-bottom: 0;
}
.disposisi-summary-item:last-child {
    padding-bottom: 0.9rem;
    border-bottom: 0;
}
.disposisi-summary-label,
.disposisi-field-label {
    display: block;
    margin-bottom: 0.35rem;
    color: #1f2937;
    font-weight: 700;
}
.disposisi-field-label {
    font-size: 0.88rem;
    line-height: 1.35;
}
.disposisi-summary-label {
    margin-bottom: 0.3rem;
    color: #212529;
    font-size: 15px;
    font-weight: 700;
}
.disposisi-summary-value {
    color: #17263d;
    font-size: 17px !important;
    font-weight: 500;
    line-height: 1.55;
    overflow-wrap: anywhere;
}
.disposisi-summary-recipient-list {
    display: grid;
    gap: 0.35rem;
    color: #17263d;
    font-size: 17px !important;
    font-weight: 500;
    line-height: 1.55;
}
.disposisi-summary-recipient-row {
    display: grid;
    grid-template-columns: 1.65rem minmax(0, 1fr);
    column-gap: 0.35rem;
    min-width: 0;
    font-size: 17px !important;
}
.disposisi-summary-recipient-number { color: #64748b; font-weight: 700; font-size: 17px !important; }
.disposisi-form-grid {
    --disposisi-add-button-width: 160px;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.1rem 1.25rem;
}
.disposisi-form-grid .form-group--full { grid-column: 1 / -1; }
.disposisi-form-grid .form-group { margin-bottom: 0; }
.disposisi-picker-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
    align-items: end;
}
.disposisi-picker-grid .form-group {
    margin-bottom: 0;
}
.disposisi-form-section {
    margin-top: 1.25rem;
    padding-top: 1.15rem;
    border-top: 1px solid #e6ebf1;
}
.disposisi-form-section:first-of-type {
    margin-top: 1.35rem;
    padding-top: 0.75rem;
    border-top: 0;
}
.disposisi-picker-alert {
    display: none;
    align-items: center;
    gap: 0.65rem;
    margin-bottom: 1rem;
    padding: 0.7rem 0.85rem;
    border: 1px solid #f5c2c7;
    border-radius: 0.45rem;
    background: #fff5f5;
    color: #842029;
    font-size: 0.82rem;
    line-height: 1.4;
}
.disposisi-picker-alert.is-visible {
    display: flex;
}
.disposisi-picker-alert-badge {
    flex: 0 0 auto;
    padding: 0.22rem 0.5rem;
    border-radius: 0.3rem;
    background: #dc3545;
    color: #fff;
    font-size: 0.7rem;
    font-weight: 700;
}
.disposisi-form-grid .form-group {
    margin-bottom: 0;
}
.disposisi-form-control {
    border: 1px solid #d9e1ea;
    border-radius: 0.55rem;
    box-shadow: none;
    font-size: 0.84rem;
    min-height: 42px;
}
.disposisi-form-control:focus {
    border-color: #8fc5f0;
    box-shadow: 0 0 0 0.16rem rgba(0, 103, 172, 0.12);
}
.disposisi-action-bar {
    border-top: 1px solid #e6ecf3;
    padding: 1.1rem 1.35rem 1.35rem;
    display: flex;
    justify-content: flex-end;
    gap: 0.6rem;
}
.disposisi-action-bar .btn {
    min-width: 128px;
    padding-top: 0.58rem;
    padding-bottom: 0.58rem;
    border-radius: 0.45rem;
    font-weight: 600;
    font-size: 0.84rem;
}
.disposisi-memo-form .form-helper-text {
    display: block;
    margin-top: 0.4rem;
    font-size: 0.74rem;
    color: #6c757d;
    line-height: 1.4;
}
.disposisi-memo-form .select2-container--default .select2-selection--multiple {
    min-height: 40px;
    max-height: 120px;
    border: 1px solid #0067ac;
    border-radius: 4px;
    padding: 4px 10px;
    display: flex;
    align-items: flex-start;
    flex-wrap: wrap;
    overflow: hidden;
    background: #fff;
}
.disposisi-memo-form .select2-container--default .select2-selection--multiple .select2-selection__rendered {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    padding: 0;
    margin: 0;
    align-items: center;
    width: 100%;
    max-width: 100%;
    font-size: 0.84rem;
    overflow: hidden;
}
.disposisi-memo-form .select2-container--default .select2-selection--multiple .select2-selection__choice {
    background: #0056a6;
    border: 1px solid #004b91 !important;
    color: #fff;
    border-radius: 4px;
    padding: 0.28rem 0.75rem 0.28rem 0.65rem;
    margin: 2px 4px 2px 0;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    line-height: 1.3;
    min-height: 28px;
    max-width: 100%;
    font-size: 0.8rem;
    white-space: normal;
    word-break: break-word;
}
.disposisi-memo-form .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
    color: rgba(255, 255, 255, 0.95);
    border-right: 0;
    position: static;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 1rem;
    padding: 0;
    margin: 0;
    font-size: 1.05em;
    line-height: 1;
}
.disposisi-memo-form .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
    color: #fff;
    opacity: 0.88;
}
.disposisi-memo-form .select2-container--default .select2-selection--multiple .select2-search--inline {
    display: inline-flex;
    flex: 1 1 auto;
    align-items: center;
    min-width: 90px;
    max-width: 100%;
}
.disposisi-memo-form .select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field {
    width: 100% !important;
    min-width: 90px;
    max-width: 100%;
    height: 24px;
    margin: 0;
    padding: 0;
    border: 0;
    background: transparent;
    box-shadow: none;
    outline: 0;
    line-height: 1.4;
    font-size: 0.84rem;
}
.disposisi-memo-form .select2-container--default.select2-container--focus .select2-selection--multiple,
.disposisi-memo-form .select2-container--default.select2-container--open .select2-selection--multiple {
    border-color: #0067ac;
    box-shadow: 0 0 0 0.18rem rgba(0, 103, 172, 0.18);
}
.disposisi-memo-form .select2-selection__clear,
.disposisi-memo-form .select2-container--default .select2-selection--single .select2-selection__clear,
.disposisi-memo-form .alert .close,
.disposisi-memo-form .alert button.close,
.disposisi-memo-form .alert .btn-close,
.disposisi-memo-form .alert-dismissible .close,
.disposisi-memo-form #urgensi_disposisi_id + .select2-container .select2-selection__clear {
    display: none !important;
}
.disposisi-memo-form #urgensi_disposisi_id + .select2-container .select2-selection--single {
    height: 40px;
    border: 1px solid #ced4da;
    border-radius: 6px;
}
.disposisi-memo-form #urgensi_disposisi_id + .select2-container .select2-selection--single .select2-selection__rendered {
    padding: 0 38px 0 12px;
    color: #1f2937;
    line-height: 38px;
}
.disposisi-memo-form #urgensi_disposisi_id + .select2-container .select2-selection--single .select2-selection__arrow {
    width: 32px;
    height: 38px;
}

.disposisi-form-section {
    background: linear-gradient(180deg, rgba(245, 249, 255, 0.9), rgba(255, 255, 255, 0.9));
    border: 1px solid #e5edf7;
    border-radius: 10px;
    padding: 1rem 1rem 0.8rem;
}

.selected-tembusan-list {
    border: 1px solid rgba(0, 103, 172, 0.65);
    border-radius: 8px;
    background: #fff;
    overflow: hidden;
    margin-top: 16px;
    box-shadow: inset 0 0 0 1px rgba(0, 103, 172, 0.04);
}

.selected-tembusan-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    background: #fff;
}

.selected-tembusan-table th,
.selected-tembusan-table td {
    border-right: 1px solid rgba(0, 103, 172, 0.12);
    border-bottom: 1px solid rgba(0, 103, 172, 0.16);
    padding: 12px 14px;
    vertical-align: middle;
    text-align: left;
    color: #1f2937;
    word-break: break-word;
    overflow-wrap: anywhere;
}

.selected-tembusan-table th:last-child,
.selected-tembusan-table td:last-child {
    border-right: 0;
}

.selected-tembusan-table thead th {
    background: linear-gradient(180deg, #edf5ff, #eaf3ff);
    color: #1f3a5f;
    font-weight: 700;
    font-size: 0.8rem;
    min-height: 55px;
    text-align: center;
    vertical-align: middle;
}

.selected-tembusan-table tbody tr:last-child td {
    border-bottom: 0;
}

.selected-tembusan-table tbody tr {
    background: #fff;
}

.selected-tembusan-table .selected-tembusan-empty td {
    padding: 1rem 0.75rem;
    background: #f8fbff;
    color: #475569;
    text-align: center;
    font-size: 0.88rem;
    font-weight: 500;
    min-height: 120px;
}

.empty-tembusan-state {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 0.45rem;
    min-height: 120px;
}

.empty-tembusan-state .empty-tembusan-illustration {
    font-size: 1.8rem;
    line-height: 1;
    opacity: 0.8;
}

.selected-tembusan-table th:nth-child(1),
.selected-tembusan-table td:nth-child(1) { width: 72px; text-align: center; }
.selected-tembusan-table th:nth-child(2),
.selected-tembusan-table td:nth-child(2) { width: 38%; }
.selected-tembusan-table th:nth-child(3),
.selected-tembusan-table td:nth-child(3) { width: 26%; }
.selected-tembusan-table th:nth-child(4),
.selected-tembusan-table td:nth-child(4) { width: 15%; text-align: center; }
.selected-tembusan-table th:nth-child(5),
.selected-tembusan-table td:nth-child(5) { width: 68px; text-align: center; }

.selected-tembusan-row:last-child {
    border-bottom: 0;
}

.selected-tembusan-row .btn-remove-item {
    border: 1px solid rgba(220, 53, 69, 0.45);
    color: #dc3545;
    background: #fff;
    border-radius: 5px;
    width: 34px;
    height: 34px;
    padding: 0;
    font-size: 14px;
    line-height: 1;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.selected-tembusan-row .btn-remove-item:hover {
    background: #dc3545;
    color: #fff;
}

.disposisi-picker-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(320px, 0.85fr);
    gap: 16px;
    align-items: start;
    margin-top: 8px;
    max-width: 100%;
}

.disposisi-picker-main,
.disposisi-picker-notes {
    min-width: 0;
}

.disposisi-picker-main {
    display: grid;
    gap: 12px;
}

.disposisi-picker-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 4px;
}

.disposisi-compose-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 1rem;
    align-items: start;
}

.disposisi-compose-controls,
.disposisi-compose-notes {
    min-width: 0;
}

.disposisi-compose-controls {
    display: grid;
    gap: 1.25rem;
}

.disposisi-compose-controls .form-group {
    position: relative;
    margin-bottom: 0;
}

.disposisi-compose-controls .urgensi-compact {
    max-width: 100%;
    margin-bottom: 0;
}

.disposisi-compose-controls .select2-container {
    width: 100% !important;
}

.disposisi-compose-controls .select2-container--default .select2-selection--single {
    height: auto;
    min-height: 38px;
    padding: 0 38px 0 0;
    border: 1px solid #0067ac;
    border-radius: 4px;
    display: flex;
    align-items: center;
    overflow: hidden;
}

.disposisi-compose-controls .select2-container--default .select2-selection--single .select2-selection__rendered {
    display: block;
    width: 100%;
    padding: 4px 12px;
    color: #212529;
    line-height: 28px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.disposisi-compose-controls .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px;
    top: 1px;
    right: 1px;
}

.disposisi-compose-controls .select2-container--default.select2-container--focus .select2-selection--single,
.disposisi-compose-controls .select2-container--default.select2-container--open .select2-selection--single {
    border-color: #0067ac;
    box-shadow: 0 0 0 0.18rem rgba(0, 103, 172, 0.18);
    background: #fff;
}

.disposisi-compose-controls .select2-container--default .select2-selection--multiple {
    min-height: 42px;
    border: 1px solid #0067ac;
    border-radius: 4px;
    padding: 3px 6px;
    background: #fff;
}

.disposisi-compose-controls .select2-container--default.select2-container--focus .select2-selection--multiple,
.disposisi-compose-controls .select2-container--default.select2-container--open .select2-selection--multiple {
    border-color: #0067ac;
    box-shadow: 0 0 0 0.18rem rgba(0, 103, 172, 0.18);
}

.disposisi-compose-controls .select2-container--default .select2-selection--multiple .select2-selection__choice {
    background-color: #0067ac;
    border-color: #005a96;
    color: #fff;
    border-radius: 4px;
    padding: 3px 8px;
    margin-top: 3px;
    margin-right: 5px;
    font-size: 0.85rem;
}

.disposisi-compose-controls .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
    color: #fff;
    margin-right: 5px;
    font-weight: bold;
}

.disposisi-compose-controls .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
    color: #fee2e2;
}

.disposisi-compose-controls textarea[name="catatan"] {
    min-height: 110px;
    resize: vertical;
}

.disposisi-compose-controls .disposisi-notes-group {
    margin-top: 0.35rem;
}

.disposisi-form-grid .urgensi-compact {
    max-width: 440px;
    width: 100%;
    margin-bottom: 12px;
}

.disposisi-form-grid .urgensi-compact .select2-container {
    width: 100% !important;
}

.disposisi-form-grid .urgensi-compact .select2-container .select2-selection--single {
    min-height: 40px;
    height: auto;
    padding: 0 38px 0 12px;
    border: 1px solid #d1dbe6;
    border-radius: 6px;
    display: flex;
    align-items: center;
    overflow: hidden;
}

.disposisi-form-grid .urgensi-compact .select2-selection__rendered {
    width: 100%;
    padding: 0;
    color: #1f2937;
    line-height: 1.6;
}

.disposisi-form-grid .urgensi-compact .select2-selection__arrow {
    top: 50%;
    right: 8px;
    transform: translateY(-50%);
}

.disposisi-memo-form .disposisi-form-grid .urgensi-compact #urgensi_disposisi_id + .select2-container .select2-selection--single {
    height: auto;
    min-height: 40px;
    padding: 0 38px 0 12px;
    display: flex;
    align-items: center;
    overflow: hidden;
}

.disposisi-memo-form .disposisi-form-grid .urgensi-compact #urgensi_disposisi_id + .select2-container .select2-selection__rendered {
    display: block;
    width: 100%;
    max-height: 3.2em;
    padding: 0;
    line-height: 1.6;
    white-space: normal;
    overflow: hidden;
    overflow-wrap: anywhere;
    word-break: break-word;
}

.disposisi-memo-form .disposisi-form-grid .urgensi-compact #urgensi_disposisi_id + .select2-container .select2-selection__arrow {
    top: 50%;
    right: 8px;
    width: auto;
    height: auto;
    transform: translateY(-50%);
}

.disposisi-picker-row .form-group {
    margin-bottom: 0;
}

.disposisi-picker-row .select2-container {
    width: 100% !important;
}

.disposisi-picker-row .select2-container .select2-selection {
    min-height: 40px;
    border-radius: 6px;
    border-color: #d1dbe6;
}
.disposisi-picker-row .select2-container--default .select2-selection--single {
    height: auto;
    min-height: 40px;
    padding: 0 38px 0 12px;
    overflow: hidden;
    display: flex;
    align-items: center;
}
.disposisi-picker-row .select2-container--default .select2-selection--single .select2-selection__rendered {
    display: block;
    width: 100%;
    max-height: 3.2em;
    padding: 0;
    color: #1f2937;
    line-height: 1.6;
    white-space: normal;
    overflow: hidden;
    overflow-wrap: anywhere;
    word-break: break-word;
}
.disposisi-picker-row .select2-container--default .select2-selection--single .select2-selection__arrow {
    top: 50%;
    right: 8px;
    transform: translateY(-50%);
}

.disposisi-picker-row .btn-add-disposisi,
.disposisi-picker-actions .btn-add-disposisi {
    height: 40px;
    width: auto;
    min-width: 0;
    padding: 0 18px;
    white-space: nowrap;
    border-radius: 6px;
    border: none;
    background: linear-gradient(180deg, #1d7ad3, #0b69c1);
    color: #fff;
    font-weight: 600;
    box-shadow: 0 4px 10px rgba(11, 105, 193, 0.22);
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.disposisi-picker-row .btn-add-disposisi:hover,
.disposisi-picker-actions .btn-add-disposisi:hover {
    background: linear-gradient(180deg, #196dc2, #0959a6);
}

.disposisi-command-checkboxes {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.45rem 0.75rem;
    min-height: 40px;
    max-height: 180px;
    overflow-y: auto;
    padding: 0.55rem 0.7rem;
    border: 1px solid #0067ac;
    border-radius: 4px;
    background: #fff;
}

.disposisi-command-checkbox {
    display: flex;
    align-items: flex-start;
    gap: 0.45rem;
    min-width: 0;
    margin: 0;
    color: #334155;
    font-size: 0.86rem;
    line-height: 1.35;
    cursor: pointer;
}

.disposisi-command-checkbox input {
    flex: 0 0 auto;
    width: 16px;
    height: 16px;
    margin-top: 0.1rem;
    accent-color: #0067ac;
}

.disposisi-command-checkbox span {
    min-width: 0;
    overflow-wrap: anywhere;
}

.disposisi-data-header {
    margin-top: 25px;
}

.selected-disposisi-table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e6edf4;
    border-radius: 0.55rem;
    background: #fff;
}

.selected-disposisi-table {
    width: 100%;
    min-width: 720px;
    border-collapse: collapse;
    table-layout: fixed;
    margin-top: 0;
    border-spacing: 0;
}

.selected-disposisi-table th,
.selected-disposisi-table td {
    padding: 0.72rem 0.8rem;
    border-bottom: 1px solid #edf1f5;
    border-right: 1px solid #edf1f5;
    font-size: 0.8rem;
    vertical-align: middle;
    line-height: 1.4;
    word-wrap: break-word;
    overflow-wrap: anywhere;
}

.selected-disposisi-table th:last-child,
.selected-disposisi-table td:last-child {
    border-right: 0;
}

.selected-disposisi-table thead th {
    background: #f2f7fc;
    color: #374151;
    font-weight: 700;
    text-align: left;
}

.selected-disposisi-table thead th:nth-child(1),
.selected-disposisi-table tbody td:nth-child(1) {
    text-align: center;
    width: 7%;
}

.selected-disposisi-table thead th:nth-child(2),
.selected-disposisi-table tbody td:nth-child(2) {
    width: 30%;
}

.selected-disposisi-table thead th:nth-child(3),
.selected-disposisi-table tbody td:nth-child(3) {
    width: 20%;
}

.selected-disposisi-table thead th:nth-child(4),
.selected-disposisi-table tbody td:nth-child(4) {
    width: 20%;
}

.selected-disposisi-table thead th:nth-child(5),
.selected-disposisi-table tbody td:nth-child(5) {
    text-align: center;
    width: 10%;
}

.selected-disposisi-table thead th:nth-child(6),
.selected-disposisi-table tbody td:nth-child(6) {
    text-align: center;
    width: 10%;
}

.selected-disposisi-table tbody tr:last-child td {
    border-bottom: 0;
}

.selected-disposisi-command-list {
    margin: 0;
    padding-left: 1.05rem;
}

.selected-disposisi-command-list li+li {
    margin-top: 0.25rem;
}

.selected-disposisi-empty {
    text-align: center;
    color: #6b7280;
}

.empty-disposisi-state {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 0.4rem;
    padding: 0.8rem;
    min-height: 90px;
}

.empty-disposisi-illustration {
    font-size: 1.5rem;
}

.btn-remove-item {
    border: 0;
    background: #fee2e2;
    color: #b91c1c;
    border-radius: 0.45rem;
    width: 30px;
    height: 30px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.btn-edit-item {
    border: 0;
    background: #e0f2fe;
    color: #0369a1;
    border-radius: 0.45rem;
    width: 30px;
    height: 30px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-right: 8px;
}

.btn-edit-item:hover {
    background: #0369a1;
    color: #fff;
}

@media (max-width: 767.98px) {
    .disposisi-command-checkboxes {
        grid-template-columns: 1fr;
        max-height: 170px;
        overflow-y: auto;
    }

    .disposisi-picker-row {
        grid-template-columns: 1fr;
    }

    .disposisi-create-header-title { margin-bottom: 0.35rem; }
    .disposisi-create-header-breadcrumb {
        justify-content: flex-start;
        flex-wrap: wrap;
        white-space: normal;
    }
    .disposisi-form-grid { grid-template-columns: 1fr; }
    .disposisi-summary-list { grid-template-columns: 1fr; }
    .disposisi-summary-item,
    .disposisi-summary-item:nth-child(3),
    .disposisi-summary-item:nth-child(4),
    .disposisi-summary-item:nth-child(5) {
        grid-column: 1;
        border-right: 0;
        border-bottom: 1px solid #edf1f5;
    }
    .disposisi-summary-item:last-child { border-bottom: 0; }
    .disposisi-action-bar { flex-direction: column-reverse; }
    .disposisi-action-bar .btn { width: 100%; }
}
</style>
@endpush

@section('content')
@php
    $disposisiSource = $disposisiSource ?? 'masuk';
    $createContext = (string) request()->query('from', '');
    if (! in_array($createContext, ['memorandum_masuk', 'nota_dinas_masuk', 'tembusan', 'disposisi_masuk', 'tembusan_disposisi'], true)) {
        $createContext = $disposisiSource === 'tembusan'
            ? 'tembusan'
            : ($isNotaDinasDoc ? 'nota_dinas_masuk' : 'memorandum_masuk');
    }
    $createContextConfig = match ($createContext) {
        'tembusan' => [
            'title' => 'Buat Disposisi Tembusan',
            'breadcrumb' => 'Tembusan',
            'breadcrumb_url' => route($routePrefix . '.tembusan'),
            'summary_badge' => 'Tembusan',
            'card_title' => 'Buat Disposisi Tembusan',
        ],
        'tembusan_disposisi' => [
            'title' => 'Buat Disposisi Lanjutan Tembusan',
            'breadcrumb' => 'Tembusan Disposisi',
            'breadcrumb_url' => $isNotaDinasDoc ? route('nota-dinas.tembusan') : route('memorandum.tembusan.disposisi'),
            'summary_badge' => 'Tembusan Disposisi',
            'card_title' => 'Buat Disposisi Tembusan',
        ],
        'disposisi_masuk' => [
            'title' => 'Buat Disposisi Lanjutan ' . $docLabel,
            'breadcrumb' => 'Disposisi Masuk',
            'breadcrumb_url' => route($routePrefix . '.disposisi.masuk'),
            'summary_badge' => 'Disposisi Masuk',
            'card_title' => 'Buat Disposisi Lanjutan',
        ],
        default => [
            'title' => 'Buat Disposisi ' . $docLabel . ' Masuk',
            'breadcrumb' => $docLabel . ' Masuk',
            'breadcrumb_url' => route($routePrefix . '.masuk'),
            'summary_badge' => $docLabel . ' Masuk',
            'card_title' => 'Buat Disposisi',
        ],
    };
    $createPageTitle = $createContextConfig['title'];
    $showTembusanDisposisiMemo = false;
    $assignmentOptionLabel = static function ($karyawan): string {
        $jabatan = trim((string) ($karyawan->activeAssignment?->displayJabatanLabel() ?? ''));
        $nama = trim((string) ($karyawan->nama_karyawan ?? ''));

        return trim($jabatan . ($nama !== '' ? ' - ' . $nama : '')) ?: '-';
    };
    $selectedKepadaIds = collect(old('kepada_ids', []))->map(fn($id) => (string) $id)->all();
    $selectedTembusanIds = collect(old('tembusan_disposisi_ids', []))->map(fn($id) => (string) $id)->all();
    $selectedPerintahIds = collect(old('perintah_disposisi', []))->map(fn($id) => (string) $id)->all();
    $selectedPerintahTembusanIds = collect(old('perintah_tembusan_disposisi', []))->map(fn($id) => (string) $id)->all();
    $selectedUrgensiId = (string) old(
        'urgensi_disposisi_id',
        $urgensiDisposisiList->first()?->id_urgensi_disposisi ?? ''
    );
    $assignmentLabel = static function ($assignment): string {
        return trim((string) ($assignment?->displayJabatanLabel() ?? ''));
    };
    $canonicalKepada = $memo->documentRecipients
        ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
        ->sortBy('sequence')
        ->map(function ($recipient) use ($assignmentLabel): string {
            return trim((string) (
                $recipient->display_label
                ?: data_get($recipient->assignment_snapshot, 'display_label')
                ?: $assignmentLabel($recipient->assignment)
                ?: $recipient->manual_label
                ?: ''
            ));
        })
        ->filter()
        ->values();
    $tujuanMemoList = $canonicalKepada->isNotEmpty()
        ? $canonicalKepada
        : $memo->penerima->where('tipe', 'kepada')->map(function ($penerima) use ($assignmentLabel): string {
            return trim((string) (
                $assignmentLabel($penerima->karyawan?->activeAssignment)
                ?: $penerima->karyawan?->jabatan?->nama_jabatan
                ?: $penerima->nama_custom
                ?: ''
            ));
        })->filter()->values();
    $signer = $memo->documentActors
        ->where('actor_role', \App\Models\DocumentActor::ROLE_SIGNER)
        ->sortBy('actor_sequence')
        ->first();
    $dariMemoLabel = trim((string) (
        $signer?->display_label
        ?: data_get($signer?->assignment_snapshot, 'display_label')
        ?: $assignmentLabel($signer?->assignment)
        ?: $assignmentLabel($memo->penandatanganKaryawan?->activeAssignment)
        ?: $memo->penandatanganKaryawan?->jabatan?->nama_jabatan
        ?: $memo->pembuat?->jabatan?->nama_jabatan
        ?: '-'
    )) ?: '-';
@endphp

<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-md-4 col-sm-5">
                <h4 class="disposisi-create-header-title">{{ $createPageTitle }}</h4>
            </div>
            <div class="col-md-8 col-sm-7">
                <ol class="breadcrumb float-sm-right disposisi-create-header-breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ $createContextConfig['breadcrumb_url'] }}">{{ $createContextConfig['breadcrumb'] }}</a></li>
                    <li class="breadcrumb-item active">{{ $createContextConfig['card_title'] }}</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content disposisi-create-page disposisi-memo-form">
    <div class="container-fluid">
        @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form method="POST" action="{{ route($routePrefix . '.disposisi.memo.store', ['memoId' => $memo->id_memo, 'from' => $createContext]) }}">
            @csrf
            <input type="hidden" name="source" value="{{ $disposisiSource }}">
            <input type="hidden" name="from" value="{{ $createContext }}">
            <div class="disposisi-create-grid">
                <aside class="disposisi-panel">
                    <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Ringkasan {{ $createContextConfig['summary_badge'] }}</h5>
                        <span class="disposisi-summary-badge">{{ $createContextConfig['summary_badge'] }}</span>
                    </div>
                    <div class="disposisi-panel-body">
                        <div class="disposisi-summary-list">
                            <div class="disposisi-summary-item">
                                <div><span class="disposisi-summary-label">Nomor {{ $shortDocLabel }}</span><div class="disposisi-summary-value">{{ $memo->nomor_memo ?? '-' }}</div></div>
                            </div>
                            <div class="disposisi-summary-item">
                                <div><span class="disposisi-summary-label">Tanggal {{ $shortDocLabel }}</span><div class="disposisi-summary-value">{{ filled($memo->tanggal_memo) ? \Carbon\Carbon::parse($memo->tanggal_memo)->locale('id')->translatedFormat('d F Y') : '-' }}</div></div>
                            </div>
                            <div class="disposisi-summary-item">
                                <div><span class="disposisi-summary-label">Dari</span><div class="disposisi-summary-value">{{ $dariMemoLabel }}</div></div>
                            </div>
                            <div class="disposisi-summary-item">
                                <div>
                                    <span class="disposisi-summary-label">Kepada</span>
                                    @if ($tujuanMemoList->isNotEmpty())
                                    <div class="disposisi-summary-recipient-list">
                                        @foreach ($tujuanMemoList as $index => $tujuanMemo)
                                        <div class="disposisi-summary-recipient-row"><span class="disposisi-summary-recipient-number">{{ $index + 1 }}.</span><span>{{ $tujuanMemo }}</span></div>
                                        @endforeach
                                    </div>
                                    @else
                                    <div class="disposisi-summary-value">-</div>
                                    @endif
                                </div>
                            </div>
                            <div class="disposisi-summary-item">
                                <div><span class="disposisi-summary-label">Perihal</span><div class="disposisi-summary-value">{{ $memo->perihal ?? '-' }}</div></div>
                            </div>
                        </div>
                    </div>
                </aside>

                <main class="disposisi-panel">
                    <div class="card-header card-header-bumn d-flex align-items-center">
                        <h5 class="mb-0"><i class="fas fa-paper-plane mr-2" aria-hidden="true"></i>{{ $createContextConfig['card_title'] }}</h5>
                    </div>
                    <div class="disposisi-panel-body">
                        <div id="disposisiPickerAlert" class="disposisi-picker-alert" role="alert" aria-live="polite">
                            <span class="disposisi-picker-alert-badge">Peringatan</span>
                            <span id="disposisiPickerAlertMessage"></span>
                        </div>
                        <section class="disposisi-form-section">
                            <div class="disposisi-compose-grid">
                                <div class="disposisi-compose-controls">
                                    <div class="form-group urgensi-compact">
                                        <label class="disposisi-field-label">Urgensi Disposisi <span class="text-danger">*</span></label>
                                        <input type="hidden" name="urgensi_disposisi_id" id="urgensi_disposisi_submit" value="{{ $selectedUrgensiId }}">
                                        <select name="urgensi_disposisi_id" id="urgensi_disposisi_id" class="form-control select2" data-placeholder="Pilih urgensi disposisi" required>
                                            <option value="">Pilih urgensi disposisi</option>
                                            @foreach($urgensiDisposisiList as $urgensi)
                                            <option value="{{ $urgensi->id_urgensi_disposisi }}" @selected((string) $urgensi->id_urgensi_disposisi === (string) $selectedUrgensiId)>{{ $urgensi->nama_urgensi }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                     <div class="form-group">
                                        <label class="disposisi-field-label">Penerima Disposisi Memo <span class="text-danger">*</span></label>
                                        <select name="kepada_ids[]" id="kepada_ids" class="form-control select2" multiple="multiple" data-placeholder="Pilih satu atau lebih penerima disposisi memo" required>
                                            @foreach($karyawanList as $k)
                                            <option value="{{ $k->id_karyawan }}" @selected(in_array((string) $k->id_karyawan, $selectedKepadaIds, true))>{{ $assignmentOptionLabel($k) }}</option>
                                            @endforeach
                                        </select>
                                        <small class="form-helper-text">Anda dapat memilih satu atau beberapa penerima disposisi sekaligus.</small>
                                    </div>

                                    <div class="form-group">
                                        <label class="disposisi-field-label">Perintah Disposisi Memo <span class="text-danger">*</span></label>
                                        <div id="perintah_picker" class="disposisi-command-checkboxes" role="group" aria-label="Perintah Disposisi Memo">
                                            @foreach($perintahList as $p)
                                            <label class="disposisi-command-checkbox">
                                                <input type="checkbox" name="perintah_disposisi[]" value="{{ $p->id_disposisi }}" @checked(in_array((string) $p->id_disposisi, $selectedPerintahIds, true))>
                                                <span>{{ $p->nama_perintah }}</span>
                                            </label>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="form-group disposisi-notes-group">
                                        <label class="disposisi-field-label">Catatan <span class="font-weight-normal">(opsional)</span></label>
                                        <textarea name="catatan" class="form-control disposisi-form-control" rows="4" placeholder="Catatan tambahan atau instruksi khusus">{{ old('catatan') }}</textarea>
                                        <small class="form-helper-text">Isi catatan tambahan bila diperlukan.</small>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>
                    <div class="disposisi-action-bar">
                        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left mr-1"></i>Kembali</a>
                        <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-paper-plane mr-1"></i>Kirim Disposisi</button>
                    </div>
                </main>
            </div>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    const $kepadaSelect = $('#kepada_ids');
    const $urgensiPicker = $('#urgensi_disposisi_id');
    const $urgensiSubmit = $('#urgensi_disposisi_submit');
    const $pickerAlert = $('#disposisiPickerAlert');
    const $pickerAlertMessage = $('#disposisiPickerAlertMessage');

    function showValidationAlert(message) {
        if ($pickerAlert.length && $pickerAlertMessage.length) {
            $pickerAlertMessage.text(message);
            $pickerAlert.addClass('is-visible');
            $('html, body').animate({
                scrollTop: $pickerAlert.offset().top - 100
            }, 200);
        } else {
            alert(message);
        }
    }

    function hideValidationAlert() {
        if ($pickerAlert.length) {
            $pickerAlert.removeClass('is-visible');
            $pickerAlertMessage.text('');
        }
    }

    // Inisialisasi Select2
    $('.disposisi-memo-form .select2').each(function () {
        const $select = $(this);
        const isMultiple = $select.prop('multiple');

        $select.select2({
            width: '100%',
            dropdownParent: $select.closest('.form-group'),
            dropdownCssClass: 'disposisi-memo-select2-dropdown',
            placeholder: $select.data('placeholder') || 'Cari dan pilih...',
            allowClear: !isMultiple,
            closeOnSelect: !isMultiple,
            language: {
                noResults: function () { return 'Data tidak ditemukan'; },
                searching: function () { return 'Mencari...'; }
            }
        });
    });

    $('form').on('submit', function (e) {
        hideValidationAlert();

        const urgencyVal = $urgensiPicker.val();
        const selectedRecipients = $kepadaSelect.val() || [];
        const checkedCommands = $('input[name="perintah_disposisi[]"]:checked').length;

        if (!urgencyVal) {
            e.preventDefault();
            showValidationAlert('Silakan pilih Urgensi Disposisi terlebih dahulu.');
            $urgensiPicker.select2('open');
            return false;
        }

        if (!selectedRecipients.length) {
            e.preventDefault();
            showValidationAlert('Silakan pilih minimal satu Penerima Disposisi Memo.');
            $kepadaSelect.select2('open');
            return false;
        }

        if (checkedCommands === 0) {
            e.preventDefault();
            showValidationAlert('Silakan centang minimal satu Perintah Disposisi Memo.');
            return false;
        }

        $urgensiSubmit.val(urgencyVal);
        return true;
    });

    $urgensiPicker.on('change', function () {
        $urgensiSubmit.val($(this).val());
        hideValidationAlert();
    });

    $kepadaSelect.on('change', function () {
        if (($kepadaSelect.val() || []).length > 0) {
            hideValidationAlert();
        }
    });

    $('input[name="perintah_disposisi[]"]').on('change', function () {
        if ($('input[name="perintah_disposisi[]"]:checked').length > 0) {
            hideValidationAlert();
        }
    });

    $(document).on('select2:open', function () {
        const searchField = document.querySelector('.select2-container--open .select2-search__field');
        if (searchField) searchField.focus();
    });
});
</script>
@endpush
