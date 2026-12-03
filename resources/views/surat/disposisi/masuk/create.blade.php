@extends('layouts.app')

@section('title', ($workflowContext ?? 'surat_masuk') === 'surat_masuk'
    ? 'Buat Disposisi Masuk'
    : 'Buat Tembusan Disposisi')

@push('styles')
<style>
label.required::after,
b.required::after {
    content: " *";
    color: #dc3545;
    font-weight: bold;
}

.select2-container {
    width: 100% !important;
    display: block;
}

.select2-container--default .select2-selection--single {
    border: 1px solid #0067ac !important;
    border-radius: 4px;
    min-height: 38px;
    background: #fff !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    padding: 4px 12px;
    line-height: 28px;
    color: #212529;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px;
}

.select2-container--default .select2-selection--single .select2-selection__placeholder {
    color: #9aa6b2 !important;
}

.select2-container--default.select2-container--focus .select2-selection--single,
.select2-container--default.select2-container--open .select2-selection--single {
    border-color: #0067ac !important;
    box-shadow: 0 0 0 0.18rem rgba(0, 103, 172, 0.18);
    background: #fff !important;
}

#kepada_ids+.select2-container .select2-selection--multiple,
#tembusan_disposisi_ids+.select2-container .select2-selection--multiple {
    min-height: 40px;
    border: 1px solid #0067ac;
    border-radius: 4px;
    padding: 4px 10px 4px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    overflow: visible;
    background: #fff;
}

#kepada_ids+.select2-container--default.select2-container--focus .select2-selection--multiple,
#kepada_ids+.select2-container--default.select2-container--open .select2-selection--multiple,
#tembusan_disposisi_ids+.select2-container--default.select2-container--focus .select2-selection--multiple,
#tembusan_disposisi_ids+.select2-container--default.select2-container--open .select2-selection--multiple {
    border-color: #0067ac;
    box-shadow: 0 0 0 0.18rem rgba(0, 103, 172, 0.18);
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-selection__rendered,
#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-selection__rendered {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    padding: 0;
    margin: 0;
    align-items: center;
    width: 100%;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-selection__choice,
#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-selection__choice {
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
    font-size: 0.82rem;
    white-space: normal;
    word-break: break-word;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-selection__choice__display,
#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-selection__choice__display {
    display: inline-flex;
    align-items: center;
    line-height: 1.25;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-selection__choice__remove,
#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-selection__choice__remove {
    color: rgba(255, 255, 255, 0.95);
    border-right: 0;
    position: static;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    margin-left: 0;
    margin-right: 0;
    padding: 0;
    min-width: 1rem;
    font-size: 1.05em;
    line-height: 1;
    transform: none;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-selection__choice__remove:hover,
#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-selection__choice__remove:hover {
    color: #fff;
    opacity: 0.88;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-selection__clear,
#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-selection__clear {
    display: none !important;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-search--inline,
#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-search--inline {
    display: inline-flex;
    flex: 1 1 auto;
    align-items: center;
    min-width: 90px;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-search--inline .select2-search__field,
#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-search--inline .select2-search__field {
    width: 100% !important;
    min-width: 90px;
    height: 24px;
    margin: 0;
    padding: 0;
    border: 0;
    background: transparent;
    box-shadow: none;
    outline: 0;
    line-height: 1.4;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-search--inline .select2-search__field::placeholder,
#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-search--inline .select2-search__field::placeholder {
    color: #94a3b8;
}

.disposisi-surat-select2-dropdown {
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
    border: 1px solid #c0d1e5 !important;
    border-radius: 6px !important;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12) !important;
    z-index: 1060 !important;
}

.disposisi-surat-select2-dropdown.select2-dropdown--below {
    margin-top: 6px !important;
}

.disposisi-surat-select2-dropdown.select2-dropdown--above {
    margin-bottom: 6px !important;
}

.disposisi-surat-select2-dropdown .select2-results {
    max-width: 100% !important;
}

.disposisi-surat-select2-dropdown .select2-results__options {
    max-height: 220px;
    overflow-y: auto;
    overflow-x: hidden;
}

.disposisi-surat-select2-dropdown .select2-results__option {
    white-space: normal !important;
    word-break: break-word !important;
    overflow-wrap: anywhere !important;
    line-height: 1.4 !important;
    padding: 8px 12px !important;
    font-size: 0.84rem !important;
}

.disposisi-surat-select2-dropdown .select2-results__option--highlighted[aria-selected] {
    background-color: #0067ac !important;
    color: #fff !important;
}

.disposisi-form-grid--primary {
    display: grid;
    gap: 1.25rem;
}

.disposisi-form-grid--primary .form-group {
    position: relative;
    margin-bottom: 0;
}

#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-selection__rendered {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    padding: 0;
    margin: 0;
    align-items: center;
    width: 100%;
}

#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-selection__choice {
    background: #0067AC;
    border: 1px solid #005A96;
    color: #fff;
    border-radius: 999px;
    padding: 0.28rem 1rem 0.28rem 0.8rem;
    margin: 0;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    line-height: 1.25;
    min-height: 30px;
}

#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-selection__choice__display {
    display: inline-flex;
    align-items: center;
    line-height: 1.25;
}

#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-selection__choice__remove {
    color: rgba(255, 255, 255, 0.95);
    border-right: 0;
    position: static;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    margin-left: 0;
    margin-right: 0;
    padding: 0;
    min-width: 1rem;
    font-size: 1.05em;
    line-height: 1;
    transform: none;
}

#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-selection__choice__remove:hover {
    color: #fff;
    opacity: 0.88;
}

#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-selection__clear {
    display: none !important;
}

#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-search--inline {
    display: inline-flex;
    flex: 1 1 auto;
    align-items: center;
    min-width: 90px;
}

#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-search--inline .select2-search__field {
    width: 100% !important;
    min-width: 90px;
    height: 24px;
    margin: 0;
    padding: 0;
    border: 0;
    background: transparent;
    box-shadow: none;
    outline: 0;
    line-height: 1.4;
}

#tembusan_disposisi_ids+.select2-container .select2-selection--multiple .select2-search--inline .select2-search__field::placeholder {
    color: #94a3b8;
}

.disposisi-picker-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(140px, auto);
    gap: 0.8rem;
    align-items: stretch;
}

.disposisi-picker-stack {
    display: contents;
}

.disposisi-picker-row > .disposisi-picker-item:first-child {
    grid-column: 1 / -1;
}

.disposisi-picker-stack > .disposisi-picker-item:first-child {
    grid-column: 1 / -1;
}

.disposisi-picker-stack > .disposisi-picker-item:last-child {
    grid-column: 1;
}

.disposisi-picker-item {
    display: flex;
    flex-direction: column;
    gap: 0.42rem;
    min-width: 0;
    position: relative;
}

.disposisi-picker-label {
    margin: 0;
    color: #1f2937;
    font-size: 0.76rem;
    font-weight: 700;
    letter-spacing: 0.03em;
    text-transform: uppercase;
}

.disposisi-picker-row .select2-container {
    width: 100% !important;
    min-height: 40px;
    border-radius: 6px;
    border-color: #d1dbe6;
}

#urgensi_disposisi_id + .select2-container,
#disposisi_penerima_picker + .select2-container {
    width: 100% !important;
}

#urgensi_disposisi_id + .select2-container .select2-selection--single,
#disposisi_penerima_picker + .select2-container .select2-selection--single {
    height: 40px;
    min-height: 40px;
    display: flex;
    align-items: center;
    border-radius: 6px;
}

#urgensi_disposisi_id + .select2-container .select2-selection--single .select2-selection__rendered,
#disposisi_penerima_picker + .select2-container .select2-selection--single .select2-selection__rendered {
    flex: 1 1 auto;
    min-width: 0;
    padding: 0 2.5rem 0 0.85rem;
    line-height: 38px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

#urgensi_disposisi_id + .select2-container .select2-selection--single .select2-selection__arrow,
#disposisi_penerima_picker + .select2-container .select2-selection--single .select2-selection__arrow {
    top: 1px;
    right: 0.35rem;
    height: 38px;
}

#urgensi_disposisi_id + .select2-container .select2-selection--single .select2-selection__clear {
    position: absolute;
    right: 1.5rem;
    top: 50%;
    margin: 0;
    transform: translateY(-50%);
    z-index: 2;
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

@media (max-width: 767.98px) {
    .disposisi-command-checkboxes {
        grid-template-columns: 1fr;
    }
}

.disposisi-picker-item .select2-container--open,
.disposisi-picker-item .select2-container--open .select2-dropdown {
    width: 100% !important;
    max-width: 100% !important;
}

.disposisi-picker-item .select2-container--open .select2-dropdown {
    min-width: 0 !important;
}

.disposisi-picker-item .select2-container--open .select2-dropdown,
#urgensi_disposisi_id + .select2-container--open .select2-dropdown,
#disposisi_penerima_picker + .select2-container--open .select2-dropdown {
    width: 100% !important;
    max-width: 100% !important;
    left: 0 !important;
    right: auto !important;
}

.disposisi-picker-item .select2-results__option {
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: break-word;
}

.disposisi-picker-row .btn-add-disposisi {
    height: 40px;
    min-width: 140px;
    width: fit-content;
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
    margin-left: auto;
    grid-column: 2;
    align-self: end;
}

.disposisi-picker-row .btn-add-disposisi:hover {
    background: linear-gradient(180deg, #196dc2, #0959a6);
}

.btn-edit-disposisi,
.btn-remove-item {
    width: 32px;
    height: 32px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    border: 0;
    border-radius: 5px;
}

.btn-edit-disposisi {
    background: #fff4d6;
    color: #b7791f;
}

.btn-edit-disposisi:hover {
    background: #ffe8a3;
    color: #8b5e16;
}

.disposisi-data-header {
    margin: 1.5rem 0 0.75rem;
    padding-bottom: 0.45rem;
    border-bottom: 1px solid #e5edf4;
    color: #374151;
    font-size: 0.82rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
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
    width: 70px;
}

.selected-disposisi-table thead th:nth-child(4),
.selected-disposisi-table tbody td:nth-child(4) {
    text-align: center;
    width: 110px;
}

.selected-disposisi-table thead th:nth-child(5),
.selected-disposisi-table tbody td:nth-child(5) {
    text-align: center;
    width: 90px;
}

.selected-disposisi-table tbody td:last-child {
    white-space: nowrap;
}

.selected-disposisi-action-buttons {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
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

#kepada_ids,
#perintah_disposisi,
#tembusan_disposisi_ids,
#perintah_tembusan_disposisi {
    display: none !important;
}

#kepada_ids+.select2-container .select2-selection--multiple,
#perintah_disposisi+.select2-container .select2-selection--multiple,
#perintah_tembusan_disposisi+.select2-container .select2-selection--multiple {
    min-height: 40px;
    border: 1px solid #0067ac;
    border-radius: 4px;
    padding: 4px 10px 4px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    overflow: visible;
    background: #fff;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-selection__rendered,
#perintah_disposisi+.select2-container .select2-selection--multiple .select2-selection__rendered,
#perintah_tembusan_disposisi+.select2-container .select2-selection--multiple .select2-selection__rendered {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    padding: 0;
    margin: 0;
    align-items: center;
    width: 100%;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-selection__choice,
#perintah_disposisi+.select2-container .select2-selection--multiple .select2-selection__choice,
#perintah_tembusan_disposisi+.select2-container .select2-selection--multiple .select2-selection__choice {
    background: #0067AC;
    border: 1px solid #005A96;
    color: #fff;
    border-radius: 999px;
    padding: 0.28rem 1rem 0.28rem 0.8rem;
    margin: 0;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    line-height: 1.25;
    min-height: 30px;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-selection__choice__display,
#perintah_disposisi+.select2-container .select2-selection--multiple .select2-selection__choice__display,
#perintah_tembusan_disposisi+.select2-container .select2-selection--multiple .select2-selection__choice__display {
    display: inline-flex;
    align-items: center;
    line-height: 1.25;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-selection__choice__remove,
#perintah_disposisi+.select2-container .select2-selection--multiple .select2-selection__choice__remove,
#perintah_tembusan_disposisi+.select2-container .select2-selection--multiple .select2-selection__choice__remove {
    color: rgba(255, 255, 255, 0.95);
    border-right: 0;
    position: static;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    margin-left: 0;
    margin-right: 0;
    padding: 0;
    min-width: 1rem;
    font-size: 1.05em;
    line-height: 1;
    transform: none;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-selection__choice__remove:hover,
#perintah_disposisi+.select2-container .select2-selection--multiple .select2-selection__choice__remove:hover,
#perintah_tembusan_disposisi+.select2-container .select2-selection--multiple .select2-selection__choice__remove:hover {
    color: #fff;
    opacity: 0.88;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-selection__clear,
#perintah_disposisi+.select2-container .select2-selection--multiple .select2-selection__clear,
#perintah_tembusan_disposisi+.select2-container .select2-selection--multiple .select2-selection__clear {
    display: none !important;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-search--inline,
#perintah_disposisi+.select2-container .select2-selection--multiple .select2-search--inline,
#perintah_tembusan_disposisi+.select2-container .select2-selection--multiple .select2-search--inline {
    display: inline-flex;
    flex: 1 1 auto;
    align-items: center;
    min-width: 90px;
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-search--inline .select2-search__field,
#perintah_disposisi+.select2-container .select2-selection--multiple .select2-search--inline .select2-search__field,
#perintah_tembusan_disposisi+.select2-container .select2-selection--multiple .select2-search--inline .select2-search__field {
    width: 100% !important;
    min-width: 90px;
    height: 24px;
    margin: 0;
    padding: 0;
    border: 0;
    background: transparent;
    box-shadow: none;
    outline: 0;
    line-height: 1.4;
}

#kepada_ids+.select2-container--default.select2-container--focus .select2-selection--multiple,
#kepada_ids+.select2-container--default.select2-container--open .select2-selection--multiple,
#perintah_disposisi+.select2-container--default.select2-container--focus .select2-selection--multiple,
#perintah_disposisi+.select2-container--default.select2-container--open .select2-selection--multiple,
#perintah_tembusan_disposisi+.select2-container--default.select2-container--focus .select2-selection--multiple,
#perintah_tembusan_disposisi+.select2-container--default.select2-container--open .select2-selection--multiple {
    border-color: #0067ac;
    box-shadow: 0 0 0 0.18rem rgba(0, 103, 172, 0.18);
}

#kepada_ids+.select2-container .select2-selection--multiple .select2-search--inline .select2-search__field::placeholder,
#perintah_disposisi+.select2-container .select2-selection--multiple .select2-search--inline .select2-search__field::placeholder,
#perintah_tembusan_disposisi+.select2-container .select2-selection--multiple .select2-search--inline .select2-search__field::placeholder {
    color: #94a3b8;
}

.disposisi-create-page {
    padding-bottom: 2rem;
}

.disposisi-create-header-title {
    margin-bottom: 0;
    font-size: 1.2rem;
    font-weight: 700;
    color: #0f172a;
}
.disposisi-panel .card-header h5 {
    font-size: 1.05rem;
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

.disposisi-panel-body {
    padding: 1.35rem;
}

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

.disposisi-summary-item:first-child {
    padding-top: 0.9rem;
}

.disposisi-summary-item:nth-child(2),
.disposisi-summary-item:nth-child(4) {
    border-right: 0;
}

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

.disposisi-summary-recipient-number {
    color: #64748b;
    font-weight: 700;
    font-size: 17px !important;
}

.disposisi-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.1rem 1.25rem;
}

.disposisi-form-grid--primary {
    grid-template-columns: repeat(3, minmax(0, 1fr));
}

.disposisi-form-grid--secondary {
    grid-template-columns: repeat(3, minmax(0, 1fr));
}

.disposisi-form-grid--notes-attachment {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    align-items: stretch;
}

.disposisi-form-grid .form-group--full {
    grid-column: 1 / -1;
}

.disposisi-form-grid .form-group {
    margin-bottom: 0;
}

.disposisi-form-section {
    margin-top: 1.25rem;
    padding-top: 1.15rem;
    border-top: 1px solid #e6ebf1;
}

.disposisi-form-section:first-of-type {
    margin-top: 1.35rem;
    padding-top: 0;
    border-top: 0;
}

.disposisi-form-control {
    border: 1px solid #d9e1ea;
    border-radius: 0.55rem;
    box-shadow: none;
}

.disposisi-form-control:focus {
    border-color: #8fc5f0;
    box-shadow: 0 0 0 0.16rem rgba(0, 103, 172, 0.12);
}

.disposisi-upload-box {
    border: 1px dashed #b8c7d6;
    border-radius: 0.55rem;
    padding: 0.9rem 1rem;
    background: #fbfdff;
    display: flex;
    gap: 0.9rem;
    align-items: center;
    min-height: 116px;
    height: calc(100% - 1.9rem);
}

.disposisi-upload-icon {
    color: #64748b;
    font-size: 1.25rem;
    flex: 0 0 auto;
}

.disposisi-action-bar {
    border-top: 1px solid #e6ecf3;
    margin-top: 0;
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
}

#perintah_disposisi+.select2-container {
    margin-top: 0 !important;
}

@media (max-width: 991.98px) {
    .disposisi-form-grid--primary,
    .disposisi-form-grid--secondary,
    .disposisi-form-grid--notes-attachment {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 767.98px) {
    .disposisi-picker-row {
        grid-template-columns: minmax(0, 1fr);
    }

    .disposisi-picker-row > .disposisi-picker-item:first-child,
    .disposisi-picker-row .btn-add-disposisi {
        grid-column: 1;
    }

    .disposisi-picker-row .btn-add-disposisi {
        width: 100%;
        margin-left: 0;
    }

    .disposisi-create-header-title {
        margin-bottom: 0.35rem;
    }

    .disposisi-create-header-breadcrumb {
        justify-content: flex-start;
        flex-wrap: wrap;
        white-space: normal;
    }

    .disposisi-create-grid,
    .disposisi-form-grid {
        grid-template-columns: 1fr;
    }

    .disposisi-summary-list {
        grid-template-columns: 1fr;
    }

    .disposisi-summary-item,
    .disposisi-summary-item:nth-child(3),
    .disposisi-summary-item:nth-child(4),
    .disposisi-summary-item:nth-child(5) {
        grid-column: 1;
        border-right: 0;
        border-bottom: 1px solid #edf1f5;
    }

    .disposisi-summary-item:last-child {
        border-bottom: 0;
    }

    .disposisi-summary-badge {
        font-size: 0.72rem;
    }

    .disposisi-action-bar {
        flex-direction: column-reverse;
    }

    .disposisi-action-bar .btn {
        width: 100%;
    }
}
</style>
@endpush

@section('content')
@php
    $isTembusanDisposisiFlow = in_array($workflowContext ?? 'surat_masuk', [
        'tembusan_surat_masuk',
        'tembusan_disposisi',
    ], true);
    $disposisiCreateTitle = $isTembusanDisposisiFlow
        ? 'Buat Tembusan Disposisi'
        : 'Buat Disposisi Masuk';
    $penerimaDisposisiLabel = $isTembusanDisposisiFlow
        ? 'Tembusan Disposisi'
        : 'Penerima Disposisi';
    $penerimaDisposisiPlaceholder = $isTembusanDisposisiFlow
        ? 'Pilih tembusan disposisi'
        : 'Pilih penerima disposisi';
    $perintahDisposisiLabel = $isTembusanDisposisiFlow
        ? 'Perintah Tembusan Disposisi'
        : 'Perintah Disposisi';
    $perintahDisposisiPlaceholder = $isTembusanDisposisiFlow
        ? 'Pilih perintah tembusan disposisi'
        : 'Pilih perintah disposisi';
    $disposisiSubmitLabel = $isTembusanDisposisiFlow
        ? 'Kirim Tembusan Disposisi'
        : 'Kirim Disposisi Masuk';
@endphp
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-md-4 col-sm-5">
                <h4 class="disposisi-create-header-title">{{ $disposisiCreateTitle }}</h4>
            </div>
            <div class="col-md-8 col-sm-7">
                <ol class="breadcrumb float-sm-right disposisi-create-header-breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('surat.masuk') }}">Surat Masuk</a></li>
                    <li class="breadcrumb-item"><a
                            href="{{ route('surat.masuk.show', $suratMasuk->id_surat_masuk) }}">Detail</a></li>
                    <li class="breadcrumb-item active">{{ $disposisiCreateTitle }}</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content disposisi-create-page">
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

        @php
        $selectedKepadaIds = collect(old('kepada_ids', []))->map(fn($id) => (string) $id)->all();
        $selectedTembusanIds = collect(old('tembusan_disposisi_ids', []))
        ->map(fn($id) => (string) $id)
        ->all();
        $selectedPerintahIds = collect(old('perintah_disposisi', []))
        ->when(
        filled(old('perintah_id')),
        fn($ids) => $ids->prepend(old('perintah_id')),
        )
        ->map(fn($id) => (string) $id)
        ->unique()
        ->values()
        ->all();
        $selectedPerintahTembusanIds = collect(old('perintah_tembusan_disposisi', []))
        ->map(fn($id) => (string) $id)
        ->unique()
        ->values()
        ->all();
        $selectedUrgensiId = (string) old(
        'urgensi_disposisi_id',
        $urgensiDisposisiList->first()?->id_urgensi_disposisi
        );
        $kepadaErrors = collect($errors->getMessages())
        ->filter(
        fn(array $messages, string $key) => $key === 'kepada_ids' ||
        str_starts_with($key, 'kepada_ids.'),
        )
        ->flatten()
        ->unique()
        ->values();
        @endphp

        <form method="POST"
            action="{{ route('surat.masuk.disposisi.store', $suratMasuk->id_surat_masuk) }}"
            enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="workflow_context" value="{{ $workflowContext ?? 'surat_masuk' }}">
            @if (($parentDisposisiId ?? 0) > 0)
                <input type="hidden" name="parent_disposisi_id" value="{{ $parentDisposisiId }}">
            @endif

            <div class="disposisi-create-grid">
                <aside class="disposisi-panel">
                    <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            Ringkasan Surat
                        </h5>
                        <span class="disposisi-summary-badge">Surat Masuk</span>
                    </div>
                    <div class="disposisi-panel-body">

                        <div class="disposisi-summary-list">
                            <div class="disposisi-summary-item">
                                <div>
                                <span class="disposisi-summary-label">Nomor Surat</span>
                                <div class="disposisi-summary-value">{{ $suratMasuk->nomor_surat ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="disposisi-summary-item">
                                <div>
                                <span class="disposisi-summary-label">Tanggal Terima</span>
                                <div class="disposisi-summary-value">{{ $suratMasuk->tanggal_diterima?->locale('id')->translatedFormat('d F Y') ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="disposisi-summary-item">
                                <div>
                                <span class="disposisi-summary-label">Dari</span>
                                <div class="disposisi-summary-value">{{ $suratMasuk->pengirim_display_label ?: ($suratMasuk->pengirim ?? '-') }}</div>
                                </div>
                            </div>
                            <div class="disposisi-summary-item">
                                <div>
                                <span class="disposisi-summary-label">Kepada</span>
                                @if ($kepadaLabels->isNotEmpty())
                                    <div class="disposisi-summary-recipient-list">
                                        @foreach ($kepadaLabels as $index => $kepadaLabel)
                                            <div class="disposisi-summary-recipient-row">
                                                <span class="disposisi-summary-recipient-number">{{ $index + 1 }}.</span>
                                                <span>{{ $kepadaLabel }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="disposisi-summary-value">{{ $suratMasuk->tujuan_display_label ?: ($suratMasuk->tujuan?->jabatan?->nama_jabatan ?? '-') }}</div>
                                @endif
                                </div>
                            </div>
                            <div class="disposisi-summary-item">
                                <div>
                                <span class="disposisi-summary-label">Perihal</span>
                                <div class="disposisi-summary-value">{{ $suratMasuk->perihal ?? '-' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>

                <main class="disposisi-panel">
                    <div class="card-header card-header-bumn d-flex align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-paper-plane mr-2" aria-hidden="true"></i>
                            Buat Disposisi
                        </h5>
                    </div>
                    <div class="disposisi-panel-body">
                        <section class="disposisi-form-section">
                            <div class="disposisi-form-grid disposisi-form-grid--primary">
                                <div class="form-group form-group--full">
                                    <label class="disposisi-field-label">Urgensi Disposisi <span class="text-danger">*</span></label>
                                    <select name="urgensi_disposisi_id" id="urgensi_disposisi_id" class="form-control select2" required data-placeholder="Pilih urgensi disposisi">
                                        @foreach ($urgensiDisposisiList as $urgensi)
                                            <option value="{{ $urgensi->id_urgensi_disposisi }}"
                                                @selected((string) $urgensi->id_urgensi_disposisi === $selectedUrgensiId)>
                                                {{ $urgensi->nama_urgensi }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group form-group--full">
                                    <label class="disposisi-field-label">{{ $penerimaDisposisiLabel }} <span class="text-danger">*</span></label>
                                    <select name="kepada_ids[]" id="kepada_ids" class="form-control select2" multiple="multiple"
                                        data-placeholder="{{ $penerimaDisposisiPlaceholder }}" required>
                                        @foreach ($karyawanList as $assignment)
                                            @php
                                                $penerimaDisposisiJabatan = trim((string) $assignment->displayJabatanLabel());
                                                $penerimaDisposisiNama = trim((string) ($assignment->karyawan?->nama_karyawan ?? ''));
                                                $penerimaDisposisiLabelItem = $penerimaDisposisiNama !== ''
                                                    ? $penerimaDisposisiJabatan . ' - ' . $penerimaDisposisiNama
                                                    : $penerimaDisposisiJabatan;
                                            @endphp
                                            <option value="{{ $assignment->id }}" @selected(in_array((string) $assignment->id, $selectedKepadaIds, true))>
                                                {{ $penerimaDisposisiLabelItem }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="form-text text-muted">Anda dapat memilih satu atau beberapa penerima sekaligus.</small>
                                    @if ($karyawanList->isEmpty())
                                        <small class="form-text text-danger d-block mt-1">
                                            Tidak ada penerima yang tersedia sesuai hirarki jabatan Anda.
                                        </small>
                                    @endif
                                    @if ($kepadaErrors->isNotEmpty())
                                        <div class="invalid-feedback d-block">
                                            <ul class="mb-0 pl-3">
                                                @foreach ($kepadaErrors as $errorMessage)
                                                    <li>{{ $errorMessage }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                </div>

                                <div class="form-group form-group--full">
                                    <label class="disposisi-field-label">{{ $perintahDisposisiLabel }} <span class="text-danger">*</span></label>
                                    <div id="disposisi_perintah_picker" class="disposisi-command-checkboxes" role="group"
                                        aria-label="{{ $perintahDisposisiLabel }}">
                                        @foreach ($perintahList as $perintah)
                                            <label class="disposisi-command-checkbox">
                                                <input type="checkbox" name="perintah_disposisi[]" value="{{ $perintah->id_disposisi }}"
                                                    @checked(in_array((string) $perintah->id_disposisi, $selectedPerintahIds, true))>
                                                <span>{{ $perintah->nama_perintah }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="disposisi-form-section">
                            <div class="disposisi-form-grid disposisi-form-grid--notes-attachment">
                                <div class="form-group">
                                    <label class="disposisi-field-label">Catatan <span class="font-weight-normal">(opsional)</span></label>
                                    <textarea name="catatan" class="form-control disposisi-form-control" rows="4"
                                        placeholder="Catatan tambahan atau instruksi khusus">{{ old('catatan') }}</textarea>
                                </div>

                                <div class="form-group">
                                    <label class="disposisi-field-label">Lampiran Disposisi <span class="font-weight-normal">(opsional)</span></label>
                                    <div class="disposisi-upload-box">
                                        <span class="disposisi-upload-icon">
                                            <i class="fas fa-paperclip" aria-hidden="true"></i>
                                        </span>
                                        <div>
                                            <input type="file" name="lampiran_disposisi[]" class="form-control-file" multiple>
                                            <small class="form-text text-muted">
                                                Maksimal 30MB per file. File disimpan sebagai riwayat disposisi.
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                    </div>

                    <div class="disposisi-action-bar">
                        <a href="{{ $backUrl ?? route('surat.masuk.show', $suratMasuk->id_surat_masuk) }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fas fa-paper-plane mr-1"></i> {{ $disposisiSubmitLabel }}
                        </button>
                    </div>
                </main>
            </div>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    const $kepadaSelect = $('#kepada_ids');
    const $tembusanSelect = $('#tembusan_disposisi_ids');
    const $urgensiSelect = $('#urgensi_disposisi_id');

    function syncTembusanOptions() {
        if (!$tembusanSelect.length) return;
        const kepadaIds = ($kepadaSelect.val() || []).map(function(value) {
            return String(value);
        });

        $tembusanSelect.find('option').each(function() {
            const isSameKepada = kepadaIds.includes(String(this.value));
            this.disabled = isSameKepada;
            if (isSameKepada && this.selected) {
                this.selected = false;
            }
        });

        $tembusanSelect.trigger('change.select2');
    }

    $('.select2').each(function() {
        const $select = $(this);
        const isMultiple = $select.prop('multiple');

        $select.select2({
            width: '100%',
            dropdownParent: $select.closest('.form-group'),
            dropdownCssClass: 'disposisi-surat-select2-dropdown',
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

    $kepadaSelect.on('change', syncTembusanOptions);
    syncTembusanOptions();

    $('form').on('submit', function(e) {
        const urgensiVal = $urgensiSelect.val();
        const selectedKepada = $kepadaSelect.val() || [];
        const selectedTembusan = $tembusanSelect.length ? ($tembusanSelect.val() || []) : [];
        const checkedCommands = $('input[name="perintah_disposisi[]"]:checked').length;
        const checkedTembusanCommands = $('#perintah_tembusan_disposisi').length ? ($('#perintah_tembusan_disposisi').val() || []).length : 0;

        if (!urgensiVal) {
            e.preventDefault();
            alert('Silakan pilih Urgensi Disposisi.');
            $urgensiSelect.select2('open');
            return false;
        }

        if (selectedKepada.length === 0 && selectedTembusan.length === 0) {
            e.preventDefault();
            alert('Silakan pilih minimal satu Penerima Disposisi.');
            $kepadaSelect.select2('open');
            return false;
        }

        if (selectedKepada.length > 0 && checkedCommands === 0) {
            e.preventDefault();
            alert('Silakan centang minimal satu Perintah Disposisi untuk Penerima Utama.');
            return false;
        }

        if (selectedTembusan.length > 0 && checkedTembusanCommands === 0 && $('#perintah_tembusan_disposisi').length) {
            e.preventDefault();
            alert('Silakan pilih Perintah Tembusan untuk Penerima Tembusan.');
            return false;
        }

        return true;
    });

    $(document).on('select2:open', function() {
        const searchField = document.querySelector(
            '.select2-container--open .select2-search__field');

        if (searchField) {
            searchField.focus();
        }
    });
});
</script>
@endpush
