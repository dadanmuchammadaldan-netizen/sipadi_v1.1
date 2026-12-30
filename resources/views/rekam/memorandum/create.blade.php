@extends('layouts.app')

@section('title', 'SIPADI SHS - Buat Memo')

@push('styles')
<style>
label.required::after,
b.required::after {
    content: " *";
    color: #dc3545;
    font-weight: bold;
}

.tox-tinymce {
    width: 100% !important;
}

select + .select2-container,
.form-group .select2-container {
    width: 100% !important;
    max-width: 100% !important;
    display: block;
}

.select2-dropdown {
    box-sizing: border-box !important;
}

.select2-container--default .select2-results__option {
    white-space: normal !important;
    word-break: break-word !important;
    overflow-wrap: anywhere !important;
    line-height: 1.4 !important;
}

.select2-container--default .select2-selection--single,
.select2-container--default .select2-selection--multiple {
    border: 1px solid #ced4da !important;
    border-radius: 4px;
    height: auto;
}

.select2-container--default .select2-selection--single {
    min-height: 38px;
    height: auto;
}

.select2-container--default .select2-selection--multiple {
    min-height: 38px;
    padding: 6px 10px !important;
}

.select2-container--default.select2-container--open .select2-selection--single,
.select2-container--default.select2-container--open .select2-selection--multiple {
    border-color: #80bdff !important;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.select2-search--inline .select2-search__field {
    margin: 0 !important;
    padding: 0 2px !important;
    height: 28px;
    line-height: 28px;
    font-size: 14px !important;
    font-family: inherit !important;
    box-sizing: border-box;
    min-width: 14rem !important;
    width: 100% !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    padding: 0 12px !important;
    min-height: 36px;
    height: auto !important;
    line-height: 1.4 !important;
    padding-top: 8px !important;
    padding-bottom: 8px !important;
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: break-word;
    box-sizing: border-box;
}

.select2-container--default .select2-selection--multiple .select2-selection__rendered {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    width: 100%;
}

.select2-container--default .select2-selection--multiple .select2-search--inline {
    display: block !important;
    flex: 1 1 100% !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 100% !important;
    margin: 12px 0 4px 0 !important;
}

.select2-container--default .select2-selection--multiple .select2-search--inline:first-child {
    margin: 0 !important;
}

.select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field {
    margin: 0 !important;
    padding: 6px 12px !important;
    min-height: 36px;
    height: 36px;
    line-height: 24px;
    font-size: 14px !important;
    font-family: inherit !important;
    box-sizing: border-box;
    width: 100% !important;
    min-width: 100% !important;
    max-width: 100% !important;
    border: 1px dashed #cbd5e1 !important;
    border-radius: 4px;
    background-color: #f8fafc;
    transition: all 0.2s ease;
}

.select2-container--default .select2-selection--multiple .select2-search--inline:first-child .select2-search__field {
    border: none !important;
    background: transparent !important;
    padding: 2px 4px !important;
    min-height: 30px;
    height: 30px;
}

.select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field:focus {
    border-color: #80bdff !important;
    background-color: #ffffff;
    outline: none !important;
}

.select2-container--default .select2-search--dropdown {
    padding: 8px 12px;
}

.select2-container--default .select2-search--dropdown .select2-search__field {
    height: 38px;
    padding: 6px 12px;
    line-height: 24px;
    font-size: 14px;
    font-family: inherit;
    box-sizing: border-box;
    border: 1px solid #ced4da;
    border-radius: 4px;
}

.select2-container--default .select2-selection--multiple .select2-selection__choice {
    background-color: #0d6efd;
    border-color: #0d6efd !important;
    color: #ffffff;
    padding: 6px 12px 6px 28px;
    margin: 0;
    min-height: 36px;
    font-size: 0.9rem;
    line-height: 1.4;
    border-radius: 4px;
    position: relative;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: break-word;
    box-sizing: border-box;
    display: inline-flex;
    align-items: center;
}

.select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
    color: #fff !important;
    position: absolute;
    left: 5px;
    top: 50%;
    transform: translateY(-50%);
    margin-right: 0;
    width: 12px;
    line-height: 1;
    text-align: center;
    padding-right: 0;
    cursor: pointer;
    border: 0 !important;
    border-right: 0 !important;
    box-shadow: none !important;
    background: transparent !important;
    padding: 0 !important;
    margin: 0 !important;
}

.select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
    color: #ffeb3b !important;
}

.select2-container--default .select2-results__option {
    display: block;
    width: 100%;
    min-height: 44px;
    padding: 10px 12px;
    font-size: 14px;
    line-height: 1.4;
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: break-word;
    box-sizing: border-box;
}

.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background-color: #0d6efd;
    color: #fff;
}

.select2-container--default .select2-results__option[aria-selected=true] {
    background-color: #e7f3ff;
    color: #0d6efd;
}

.select2-dropdown {
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
    border: 1px solid #ced4da !important;
    border-radius: 4px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
    box-sizing: border-box;
}

.memo-rekam-select2-dropdown {
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
}

.select2-dropdown--above {
    border-radius: 4px;
}

.select2-dropdown--below {
    border-radius: 4px;
    margin-top: 4px;
}

.memo-penandatangan-option--warning {
    color: #6c757d;
}

.memo-penandatangan-option__badge {
    display: inline-block;
    margin-left: 6px;
    padding: 2px 8px;
    border-radius: 999px;
    background: #f8d7da;
    color: #842029;
    font-size: 0.75rem;
    vertical-align: middle;
}

.select2-container--default.select2-container--open .select2-selection--single .select2-selection__clear,
.select2-container--default.select2-container--open .select2-selection--multiple .select2-selection__clear {
    display: none;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 100%;
    right: 3px;
}

.select2-container--default .select2-selection--single .select2-selection__arrow b {
    margin-top: 0 !important;
}

.form-group.row {
    margin-bottom: 1.5rem;
    align-items: flex-start;
}

.col-form-label {
    padding-top: 0.5rem;
}

.lampiran-file-picker {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.lampiran-file-list {
    margin: 0.5rem 0 0;
    padding-left: 1.25rem;
    list-style: decimal;
    color: #495057;
}

.lampiran-file-list li {
    margin-bottom: 0.35rem;
    word-break: break-word;
}

.lampiran-file-meta {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    margin-left: 0.35rem;
    color: #6c757d;
    font-size: 0.85rem;
}

.lampiran-file-icon {
    color: #0d6efd;
}

.lampiran-file-input {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    border: 0;
}

.lampiran-file-button {
    margin-bottom: 0;
}

.lampiran-file-names {
    display: block;
    flex-basis: 100%;
    min-width: 0;
    flex: 1 1 100%;
    font-size: 0.9rem;
    line-height: 1.45;
    color: #6c757d;
    word-break: break-word;
}

.lampiran-file-item {
    display: flex;
    align-items: flex-start;
    gap: 0.35rem;
    margin-bottom: 0.25rem;
}

.lampiran-file-remove {
    border: 0;
    background: transparent;
    color: #dc3545;
    padding: 0;
    margin-left: 0.35rem;
    line-height: 1;
    font-size: 0.9rem;
    cursor: pointer;
}

.lampiran-file-remove:hover,
.lampiran-file-remove:focus {
    color: #b02a37;
    outline: none;
}

.lampiran-file-total {
    margin-top: 0.6rem;
    font-size: 0.9rem;
    font-weight: 600;
    color: #495057;
}

.nomor-memo-backdate-group {
    display: flex;
    align-items: stretch;
    flex-wrap: nowrap;
    margin-bottom: 0.25rem;
}

.nomor-memo-backdate-wrapper {
    display: flex;
    flex-direction: column;
    width: 100%;
}

.nomor-memo-backdate-group .nomor-urut-bracket {
    flex: 0 0 auto;
}

.nomor-memo-backdate-group .nomor-urut-manual {
    flex: 0 0 100px;
    width: 100px;
    min-width: 100px;
    max-width: 100px;
    flex-shrink: 0;
    text-align: center;
    padding-left: 0.35rem;
    padding-right: 0.35rem;
}

.nomor-memo-backdate-group .nomor-memo-suffix {
    flex: 1 1 auto;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 0.95rem;
    margin-left: 0.5rem;
    padding-left: 0.75rem;
}

.nomor-memo-backdate-help {
    display: block;
    margin-top: 0.25rem;
}

.lampiran-file-name-link {
    display: inline;
}

.lampiran-file-name-link {
    color: #0d6efd;
    font-weight: 500;
    text-decoration: none;
}

.lampiran-file-name-link:hover,
.lampiran-file-name-link:focus {
    color: #0a58ca;
    text-decoration: underline;
}

@media (max-width: 767.98px) {
    .nomor-memo-backdate-group {
        flex-wrap: wrap;
    }

    .nomor-memo-backdate-group .nomor-memo-suffix-wrapper {
        flex: 1 0 100%;
        width: 100%;
        margin-top: 0.25rem;
    }

    .nomor-memo-backdate-group .nomor-memo-suffix {
        white-space: normal;
        text-overflow: clip;
        overflow: visible;
        word-break: break-word;
        line-height: 1.35;
        margin-left: 0;
        padding-left: 0.75rem;
    }
}
</style>
@endpush

@section('content')
@php
$punyaKuotaBackdate = $punyaKuotaBackdate ?? false;
$tanggalHariIni = now()->toDateString();
$tanggalOtomatisOld = old('tanggal_otomatis', $punyaKuotaBackdate ? '' : 'ya');
$buildMemoAssignmentLabel = static function ($row): string {
    return trim(implode(' - ', array_filter([
        $row->displayJabatanLabel() ?? null,
        $row->karyawan?->nama_karyawan ?? null,
    ])));
};
$buildMemoPenandatanganMeta = static function ($row): array {
    $kodeJabatan = trim((string) ($row->jabatan?->kodeJabatan?->first(fn ($kode) => (int) ($kode->status_id ?? 0) === 1 && filled($kode->kode_jabatan))?->kode_jabatan ?? ''));

    return [
        'has_kode_jabatan' => $kodeJabatan !== '',
        'kode_jabatan' => $kodeJabatan,
    ];
};
@endphp

<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6"><b>Buat Memo</b></div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active">Memorandum</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content memo-isi-editor-page">
    <div class="container-fluid">

        <div id="memoBackdateState" data-punya-kuota-backdate="{{ $punyaKuotaBackdate ? '1' : '0' }}"
            data-tanggal-hari-ini="{{ $tanggalHariIni }}" class="d-none"></div>

        @if ($punyaKuotaBackdate)
        <div id="tanggalOtomatisChooser" class="card shadow-sm mb-3">
            <div class="card-header card-header-bumn">
                <h3 class="card-title mb-0">Pilihan Tanggal Memorandum</h3>
            </div>
            <div class="card-body">
                <div class="form-group row mb-0 align-items-center">
                    <b class="col-lg-4 required">Gunakan Tanggal Otomatis Sistem?</b>
                    <div class="col-lg-8 d-flex align-items-center flex-wrap">
                        <div class="form-check form-check-inline">
                            <input type="radio" id="tanggalOtomatisYa" name="tanggal_otomatis" value="ya"
                                class="form-check-input" {{ $tanggalOtomatisOld === 'ya' ? 'checked' : '' }}>
                            <label class="form-check-label" for="tanggalOtomatisYa">Ya</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="radio" id="tanggalOtomatisTidak" name="tanggal_otomatis" value="tidak"
                                class="form-check-input" {{ $tanggalOtomatisOld === 'tidak' ? 'checked' : '' }}>
                            <label class="form-check-label" for="tanggalOtomatisTidak">Tidak</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <a href="{{ url()->previous() }}" class="btn btn-secondary btn-sm">Kembali</a>
            </div>
        </div>
        @endif

        <div id="memoFormWrapper" {{ $punyaKuotaBackdate && ! filled($tanggalOtomatisOld) ? 'style="display: none;"' : '' }}>
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title mb-0">Formulir Buat Memo</h3>
                </div>
                <div class="card-body">
                    @php
                    $memoActiveTab = session('memo_active_tab');

                    if (!$memoActiveTab && $errors->any()) {
                    $memoActiveTab = $errors->has('isi_memo') ? 'isi1' : 'info1';
                    }

                    $memoActiveTab = $memoActiveTab ?: 'info1';
                    @endphp

                    @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    @foreach (['warning' => 'warning', 'success' => 'success', 'error' => 'danger', 'info' => 'info'] as $flashKey => $flashClass)
                    @if (session($flashKey))
                    <div class="alert alert-{{ $flashClass }} alert-dismissible fade show" role="alert">
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        {{ session($flashKey) }}
                    </div>
                    @endif
                    @endforeach

                    <div id="memo_client_validation_alert" class="alert alert-danger alert-dismissible fade show d-none"
                        role="alert">
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <i class="fas fa-exclamation-circle mr-1"></i>
                        <strong>Periksa kembali data memorandum.</strong>
                        <ul id="memo_client_validation_list" class="mb-0 mt-2 pl-3"></ul>
                    </div>

                    <form method="POST" action="{{ route('rekam.memorandum.store') }}" enctype="multipart/form-data" class="memo-rekam-form">
                        @csrf

                        <input type="hidden" name="tanggal_otomatis" id="tanggal_otomatis_hidden" value="{{ $tanggalOtomatisOld }}">

                        <ul class="nav nav-tabs mb-3">
                            <li class="nav-item">
                                <a href="#info1" class="nav-link {{ $memoActiveTab === 'info1' ? 'active' : '' }}"
                                    data-toggle="tab">
                                    Informasi Memo
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="#isi1" class="nav-link {{ $memoActiveTab === 'isi1' ? 'active' : '' }}"
                                    data-toggle="tab">
                                    Isi Memo
                                </a>
                            </li>
                        </ul>

                        <div class="tab-content">

                            <div class="tab-pane fade {{ $memoActiveTab === 'info1' ? 'show active' : '' }}" id="info1">

                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Nomor Memorandum
                                    </label>
                                    <div class="col-lg-8">
                                        <input type="text" id="nomor_memo_preview_display" class="form-control bg-light" value="DRAFT" readonly>
                                        <small class="form-text text-muted">
                                            Nomor memorandum resmi diterbitkan saat finalisasi.
                                        </small>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Perihal
                                    </label>
                                    <div class="col-lg-8">
                                        <input type="text" name="perihal" class="form-control"
                                            value="{{ old('perihal') }}" required>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-4 font-weight-bold">
                                        Lampiran
                                    </label>
                                    <div class="col-lg-8">
                                        <input type="text" name="lampiran" class="form-control"
                                            value="{{ old('lampiran') }}" placeholder="Contoh: 2 Lembar">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <b class="col-lg-4 required">Tanggal</b>
                                    <div class="col-lg-8">
                                        <input type="date" name="tanggal_memo" class="form-control"
                                            value="{{ old('tanggal_memo', $tanggalHariIni) }}"
                                            {{ $punyaKuotaBackdate ? 'readonly' : 'readonly' }}>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <b class="col-lg-4 required">Jenis Naskah</b>
                                    <div class="col-lg-8">
                                        @if (isset($kodeNaskahList) && $kodeNaskahList->count() > 1)
                                            <select name="kodenaskah_id" class="form-control select2" data-placeholder="Cari jenis naskah..." required>
                                                <option value=""></option>
                                                @foreach ($kodeNaskahList as $kn)
                                                    <option value="{{ $kn->id_kodenaskah }}" @selected((string) old('kodenaskah_id', '') === (string) $kn->id_kodenaskah)>
                                                        {{ $kn->kode_naskah }} - {{ $kn->nama_kodenaskah }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @else
                                            <input type="text" class="form-control"
                                                value="{{ $kodeNaskah?->kode_naskah }} - {{ $kodeNaskah?->nama_kodenaskah }}"
                                                readonly>
                                            <input type="hidden" name="kodenaskah_id"
                                                value="{{ $kodeNaskah?->id_kodenaskah }}">
                                        @endif
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Kode Klasifikasi Arsip
                                    </label>
                                    <div class="col-lg-8">
                                        <select name="kodearsip_id" class="form-control select2" required
                                            data-placeholder="Cari kode arsip...">
                                            <option value="">-- Pilih --</option>
                                            @foreach ($kodeArsip as $arsip)
                                            <option value="{{ $arsip->id_kodearsip }}" @selected((string)
                                                old('kodearsip_id')===(string) $arsip->id_kodearsip)>
                                                {{ $arsip->kode_arsip }} - {{ $arsip->nama_kodearsip_display }}
                                            </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Sifat Memo
                                    </label>
                                    <div class="col-lg-8">
                                        <select name="sifat_memo" class="form-control select2" required
                                            data-placeholder="Cari sifat memo...">
                                            <option value="">-- Pilih --</option>
                                            <option value="Umum" @selected(old('sifat_memo')==='Umum' )>Umum
                                            </option>
                                            <option value="Rahasia" @selected(old('sifat_memo')==='Rahasia' )>
                                                Rahasia</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Kepada
                                    </label>
                                    <div class="col-lg-8">
                                        <select name="tujuan_memo_assignment_ids[]" class="form-control select2 select2-person-search" multiple
                                            data-placeholder="Cari jabatan atau nama...">
                                            <option value="ALL_EMPLOYEE_SHS"
                                                data-search="seluruh pegawai pt sang hyang seri"
                                                @selected(collect(old('tujuan_memo_assignment_ids', []))->contains('ALL_EMPLOYEE_SHS'))>
                                                Seluruh Pegawai PT Sang Hyang Seri
                                            </option>
                                            @if (isset($assignmentCandidateList))
                                            @foreach ($assignmentCandidateList as $row)
                                            <option value="{{ $row->id }}"
                                                data-search="{{ $buildMemoAssignmentLabel($row) }}"
                                                @selected(collect(old('tujuan_memo_assignment_ids', []))->contains((string) $row->id) || collect(old('tujuan_memo_assignment_ids', []))->contains($row->id))>
                                                {{ $buildMemoAssignmentLabel($row) }}
                                            </option>
                                            @endforeach
                                            @endif
                                        </select>
                                        <small class="text-muted d-block mt-2">
                                            Pilih penerima internal yang terdaftar di sistem atau pilih Seluruh Pegawai PT Sang Hyang Seri.
                                        </small>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label">
                                        Tembusan Memo
                                    </label>
                                    <div class="col-lg-8">
                                        <select name="tembusan_assignment_ids[]" class="form-control select2 select2-person-search" multiple
                                            data-placeholder="Cari jabatan atau nama...">
                                            @if (isset($assignmentCandidateList))
                                            @foreach ($assignmentCandidateList as $row)
                                            <option value="{{ $row->id }}"
                                                data-search="{{ $buildMemoAssignmentLabel($row) }}"
                                                @selected(collect(old('tembusan_assignment_ids', []))->contains((string) $row->id) || collect(old('tembusan_assignment_ids', []))->contains($row->id))>
                                                {{ $buildMemoAssignmentLabel($row) }}
                                            </option>
                                            @endforeach
                                            @endif
                                        </select>
                                        <small class="text-muted">
                                            Tembusan hanya salinan informasi dan tidak menjadi penerima utama
                                            disposisi.
                                        </small>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Pemeriksa Memo
                                    </label>
                                    <div class="col-lg-8">
                                        @php
                                            $oldPemeriksaIds = collect(old('pemeriksa_assignment_ids_ordered', old('pemeriksa_assignment_ids', [])))
                                                ->map(static fn ($id) => (string) $id)
                                                ->filter()
                                                ->values();

                                            if ($oldPemeriksaIds->isNotEmpty() && isset($pemeriksaCandidateList)) {
                                                $candidateMap = collect($pemeriksaCandidateList)->keyBy(fn ($item) => (string) $item->id);
                                                $oldPemeriksaIndexMap = array_flip($oldPemeriksaIds->all());
                                                $oldPemeriksaIds = $oldPemeriksaIds->sort(function (string $leftId, string $rightId) use ($candidateMap, $oldPemeriksaIndexMap): int {
                                                    $leftRow = $candidateMap->get($leftId);
                                                    $rightRow = $candidateMap->get($rightId);

                                                    $leftKey = \App\Support\JabatanOrder::sortKey(
                                                        $leftRow?->jabatan?->nama_jabatan,
                                                        $leftRow?->karyawan?->nama_karyawan
                                                    );
                                                    $rightKey = \App\Support\JabatanOrder::sortKey(
                                                        $rightRow?->jabatan?->nama_jabatan,
                                                        $rightRow?->karyawan?->nama_karyawan
                                                    );

                                                    $comparison = $rightKey <=> $leftKey;

                                                    if ($comparison !== 0) {
                                                        return $comparison;
                                                    }

                                                    return ($oldPemeriksaIndexMap[$leftId] ?? 0) <=> ($oldPemeriksaIndexMap[$rightId] ?? 0);
                                                })->values();
                                            }

                                            $memoPemeriksaAncestors = [];
                                            foreach ($pemeriksaCandidateList ?? [] as $row) {
                                                $jabatanId = (int) ($row->jabatan_id ?? 0);
                                                if ($jabatanId > 0) {
                                                    $memoPemeriksaAncestors[(string) $jabatanId] = \App\Support\MemoPemeriksaOrder::ancestorJabatanIds($jabatanId);
                                                }
                                            }
                                        @endphp
                                        <script>
                                            window.memoPemeriksaAncestors = @json($memoPemeriksaAncestors);
                                        </script>
                                        <select name="pemeriksa_assignment_ids[]" class="form-control select2 select2-person-search" multiple required
                                            data-placeholder="Pilih satu atau lebih pemeriksa">
                                            @if (isset($pemeriksaCandidateList))
                                            @foreach ($pemeriksaCandidateList as $row)
                                            <option value="{{ $row->id }}"
                                                data-search="{{ $buildMemoAssignmentLabel($row) }}"
                                                data-sort-rank="{{ \App\Support\JabatanOrder::sortKey($row->jabatan->nama_jabatan ?? null, $row->karyawan?->nama_karyawan ?? null)[0] }}"
                                                data-sort-jabatan="{{ strtolower(trim((string) (\App\Support\JabatanOrder::sortKey($row->jabatan->nama_jabatan ?? null, $row->karyawan?->nama_karyawan ?? null)[1] ?? ''))) }}"
                                                data-sort-nama="{{ strtolower(trim((string) (\App\Support\JabatanOrder::sortKey($row->jabatan->nama_jabatan ?? null, $row->karyawan?->nama_karyawan ?? null)[2] ?? ''))) }}"
                                                @selected($oldPemeriksaIds->contains((string) $row->id))>
                                                {{ $buildMemoAssignmentLabel($row) }}
                                            </option>
                                            @endforeach
                                            @endif
                                        </select>
                                        <div id="pemeriksa_ids_ordered_container" class="d-none">
                                            @foreach ($oldPemeriksaIds as $orderedId)
                                            <input type="hidden" name="pemeriksa_assignment_ids_ordered[]" value="{{ $orderedId }}">
                                            @endforeach
                                        </div>
                                        <small class="text-muted d-block mt-1">
                                            Pilih minimal satu pemeriksa. Urutan pilihan mengikuti urutan pemeriksaan
                                            (Pemeriksa 1, 2, 3, …).
                                        </small>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Penandatangan Memo
                                    </label>
                                    <div class="col-lg-8">
                                        <select name="penandatangan_assignment_id" class="form-control select2 select2-person-search" required
                                            data-placeholder="Cari nama, jabatan, atau divisi...">
                                            <option value="">-- Pilih --</option>
                                            @if (isset($penandatanganCandidateList))
                                            @foreach ($penandatanganCandidateList as $row)
                                            @php
                                            $penandatanganMeta = $buildMemoPenandatanganMeta($row);
                                            @endphp
                                            <option value="{{ $row->id }}"
                                                data-kode-jabatan="{{ $penandatanganMeta['kode_jabatan'] }}"
                                                data-has-kode-jabatan="{{ $penandatanganMeta['has_kode_jabatan'] ? '1' : '0' }}"
                                                data-search="{{ $buildMemoAssignmentLabel($row) }}"
                                                @selected((string) old('penandatangan_assignment_id') === (string) $row->id)>
                                                {{ $buildMemoAssignmentLabel($row) }}{{ $penandatanganMeta['has_kode_jabatan'] ? '' : ' (Kode jabatan belum tersedia)' }}
                                            </option>
                                            @endforeach
                                            @endif
                                        </select>
                                        <small id="memo_penandatangan_kode_warning" class="text-warning d-none mt-2">
                                            Penandatangan ini belum memiliki kode jabatan aktif.
                                        </small>
                                    </div>
                                </div>

                            </div>

                            <div class="tab-pane fade {{ $memoActiveTab === 'isi1' ? 'show active' : '' }}" id="isi1">

                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">
                                        Isi Memo
                                    </label>
                                    <div class="col-lg-12">
                                        <textarea id="editor_new1" name="isi_memo"
                                            class="form-control @error('isi_memo') is-invalid @enderror">{{ old('isi_memo') }}</textarea>
                                        @error('isi_memo')
                                        <div class="invalid-feedback d-block">
                                            {{ $message }}
                                        </div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label">
                                        Lampiran
                                    </label>
                                    <div class="col-lg-8">
                                        <div class="lampiran-file-picker">
                                            <input type="file" name="lampiran_file[]" class="lampiran-file-input"
                                                id="lampiran_file_input" multiple
                                                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png">
                                            <label for="lampiran_file_input"
                                                class="btn btn-outline-secondary btn-sm lampiran-file-button mb-0">
                                                Choose Files
                                            </label>
                                            <div id="lampiran_file_names" class="lampiran-file-names">Belum ada file
                                                dipilih</div>
                                            <div id="lampiran_file_total" class="lampiran-file-total d-none"></div>
                                        </div>
                                        <small class="form-text text-muted">
                                            PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG
                                        </small>
                                        <small class="form-text text-muted">
                                            Maksimal 30MB per file. Total maksimal 100MB per submit.
                                        </small>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <div class="callout callout-warning mt-4">
                            <h5><i class="fas fa-info-circle"></i> Catatan</h5>
                            <ul>
                                <li>Field bertanda <b class="text-danger">*</b> wajib diisi</li>
                            </ul>

                            <div class="mb-2">
                                <span class="badge badge-info">DRAFT</span>
                                Memo disimpan sementara dan masih bisa diedit
                            </div>

                            <div>
                                <span class="badge badge-success">KIRIM</span>
                                Memo dikirim ke Pemeriksa dan masih dapat diubah selama belum ditandatangani oleh Penandatangan Memo.
                            </div>
                        </div>

                        <div class="card-footer text-right">
                            <button type="submit" name="tombolsubmit" value="draft" class="btn btn-info" id="btn_memo_draft">
                                Draft
                            </button>
                            <button type="submit" name="tombolsubmit" value="kirim" class="btn btn-success" id="btn_memo_kirim">
                                Kirim
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

@include('rekam.modal.alert-rekam')

@endsection

@push('scripts')
<script src="{{ asset('assets/tinymce_8.3.1/tinymce/tinymce.min.js') }}"></script>

<script>
$(document).ready(function() {
    const MEMO_PEMERIKSA_UI_VERSION = '20260618-001';
    const memoBackdateState = document.getElementById('memoBackdateState');
    const punyaKuotaBackdate = memoBackdateState && memoBackdateState.dataset.punyaKuotaBackdate === '1';
    const tanggalHariIni = memoBackdateState ? memoBackdateState.dataset.tanggalHariIni : '';
    const memoFormWrapper = document.getElementById('memoFormWrapper');
    const tanggalOtomatisChooser = document.getElementById('tanggalOtomatisChooser');
    const nomorMemoPreviewInput = document.getElementById('nomor_memo_preview_display');
    const kodeArsipSelect = $('select[name="kodearsip_id"]');
    const penandatanganSelect = $('select[name="penandatangan_assignment_id"]');
    const kodeNaskahInput = $('[name="kodenaskah_id"]');
    const lampiranInput = document.getElementById('lampiran_file_input');
    const lampiranFileNames = document.getElementById('lampiran_file_names');
    const lampiranFileTotal = document.getElementById('lampiran_file_total');
    const draftButton = document.getElementById('btn_memo_draft');
    const kirimButton = document.getElementById('btn_memo_kirim');
    const penandatanganWarning = document.getElementById('memo_penandatangan_kode_warning');
    const clientValidationAlert = document.getElementById('memo_client_validation_alert');
    const clientValidationList = document.getElementById('memo_client_validation_list');
    const maxLampiranSize = 30 * 1024 * 1024;
    const maxLampiranTotalSize = 100 * 1024 * 1024;
    let lampiranPreviewUrls = [];
    let selectedLampiranFiles = [];
    let isLampiranSubmitBlocked = false;
    let isSubmitting = false;
    let submitAction = 'draft';

    [draftButton, kirimButton].forEach(function(button) {
        if (!button) {
            return;
        }

        button.dataset.originalHtml = button.innerHTML;

        button.addEventListener('click', function() {
            submitAction = button.value || 'draft';
        });
    });

    function clearLampiranPreviewUrls() {
        lampiranPreviewUrls.forEach(function(url) {
            URL.revokeObjectURL(url);
        });

        lampiranPreviewUrls = [];
    }

    function updateMemoSubmitButtons() {
        if (isSubmitting) {
            return;
        }

        const shouldDisable = isLampiranSubmitBlocked || !selectedPenandatanganHasKodeJabatan();

        [draftButton, kirimButton].forEach(function(button) {
            if (button) {
                button.disabled = shouldDisable;
            }
        });
    }

    function setMemoLampiranSubmitDisabled(disabled) {
        isLampiranSubmitBlocked = disabled;
        updateMemoSubmitButtons();
    }

    function syncLampiranInputFiles(files) {
        if (!lampiranInput || typeof DataTransfer === 'undefined') {
            return;
        }

        const dataTransfer = new DataTransfer();
        files.forEach(function(file) {
            dataTransfer.items.add(file);
        });
        lampiranInput.files = dataTransfer.files;
    }

    function lampiranFileSignature(file) {
        return [
            file ? file.name : '',
            file ? file.size : 0,
            file ? file.lastModified : 0,
            file ? file.type : '',
        ].join('::');
    }

    function mergeLampiranFiles(existingFiles, incomingFiles) {
        const mergedFiles = [];
        const seenSignatures = new Set();

        existingFiles.concat(incomingFiles).forEach(function(file) {
            if (!file) {
                return;
            }

            const signature = lampiranFileSignature(file);
            if (seenSignatures.has(signature)) {
                return;
            }

            seenSignatures.add(signature);
            mergedFiles.push(file);
        });

        return mergedFiles;
    }

    function renderLampiranPreview(files) {
        if (!lampiranFileNames) {
            return;
        }

        clearLampiranPreviewUrls();
        lampiranFileNames.innerHTML = '';

        if (!files.length) {
            lampiranFileNames.textContent = 'Belum ada file dipilih';
            renderLampiranTotal(null);
            setMemoLampiranSubmitDisabled(false);
            return;
        }

        files.forEach(function(file, index) {
            const previewUrl = URL.createObjectURL(file);
            lampiranPreviewUrls.push(previewUrl);

            const item = document.createElement('div');
            item.className = 'lampiran-file-item';

            const indexBadge = document.createElement('strong');
            indexBadge.textContent = (index + 1) + '. ';

            const icon = document.createElement('i');
            icon.className = 'fas fa-file-alt lampiran-file-icon';

            const link = document.createElement('a');
            link.className = 'lampiran-file-name-link';
            link.href = previewUrl;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = file.name;
            link.title = file.name;

            const meta = document.createElement('span');
            meta.className = 'lampiran-file-meta';
            meta.textContent = '(' + Math.ceil(file.size / 1024) + ' KB)';

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'lampiran-file-remove';
            removeButton.setAttribute('aria-label', 'Hapus file ' + file.name);
            removeButton.innerHTML = '<i class="fas fa-trash-alt" aria-hidden="true"></i>';
            removeButton.addEventListener('click', function() {
                removeLampiranAt(index);
            });

            item.appendChild(indexBadge);
            item.appendChild(icon);
            item.appendChild(document.createTextNode(' '));
            item.appendChild(link);
            item.appendChild(meta);
            item.appendChild(removeButton);
            lampiranFileNames.appendChild(item);
        });

        const totalLampiranSize = calculateTotalLampiranSize(files);
        renderLampiranTotal(totalLampiranSize);
        setMemoLampiranSubmitDisabled(totalLampiranSize > maxLampiranTotalSize);
    }

    function showLampiranSizeWarning() {
        const message = 'Ukuran setiap lampiran maksimal 30MB. File yang dipilih melebihi batas.';
        showLampiranAlert('Lampiran terlalu besar', message);
    }

    function showLampiranTotalSizeWarning() {
        const totalSizeMb = formatBytesToMb(arguments[0] || 0);
        const message = 'Total ukuran file yang dipilih: ' + totalSizeMb + 'MB. Batas maksimal: 100MB per submit.';
        showLampiranAlert('Total lampiran terlalu besar', message);
    }

    function removeLampiranAt(indexToRemove) {
        selectedLampiranFiles = selectedLampiranFiles.filter(function(file, index) {
            return index !== indexToRemove;
        });

        syncLampiranInputFiles(selectedLampiranFiles);
        renderLampiranPreview(selectedLampiranFiles);
    }

    function showLampiranAlert(title, message) {
        const modalEl = document.getElementById('rekamAlertModal');
        const modalTitleEl = document.getElementById('rekamAlertModalTitle');
        const modalMessageEl = document.getElementById('rekamAlertModalMessage');

        if (window.jQuery && modalEl && modalTitleEl && modalMessageEl && typeof window.jQuery(modalEl).modal === 'function') {
            modalTitleEl.textContent = title;
            modalMessageEl.textContent = message;
            window.jQuery(modalEl).modal('show');
            return;
        }

        window.alert(message);
    }

    function calculateTotalLampiranSize(files) {
        return files.reduce(function(total, file) {
            return total + (file ? file.size : 0);
        }, 0);
    }

    function formatBytesToMb(bytes) {
        const sizeInMb = bytes / (1024 * 1024);

        if (Number.isInteger(sizeInMb)) {
            return String(sizeInMb);
        }

        return sizeInMb.toFixed(2).replace(/\.?0+$/, '');
    }

    function renderLampiranTotal(totalBytes) {
        if (!lampiranFileTotal) {
            return;
        }

        if (typeof totalBytes !== 'number' || totalBytes <= 0) {
            lampiranFileTotal.textContent = '';
            lampiranFileTotal.classList.add('d-none');
            return;
        }

        lampiranFileTotal.textContent = 'Total ukuran lampiran: ' + formatBytesToMb(totalBytes) + 'MB dari maksimal 100MB';
        lampiranFileTotal.classList.remove('d-none');
    }

    function sanitizeNomorUrutInput(value) {
        return String(value || '').replace(/\D+/g, '').slice(0, 3);
    }

    function normalizeNomorUrutFinal(value) {
        const digits = sanitizeNomorUrutInput(value);

        if (digits === '') {
            return '';
        }

        return digits.padStart(3, '0');
    }

    function toRomanMonth(monthNumber) {
        return {
            1: 'I',
            2: 'II',
            3: 'III',
            4: 'IV',
            5: 'V',
            6: 'VI',
            7: 'VII',
            8: 'VIII',
            9: 'IX',
            10: 'X',
            11: 'XI',
            12: 'XII'
        }[monthNumber] || '...';
    }

    function previewSegmentOrPlaceholder(value, placeholder) {
        const segment = String(value || '').trim();

        return segment !== '' ? segment : placeholder;
    }

    function isBackdateModeActive() {
        return $('#tanggal_otomatis_hidden').val() === 'tidak';
    }

    function updateBackdateNomorUrutState() {
        if (nomorMemoPreviewInput) {
            nomorMemoPreviewInput.style.display = '';
        }
    }

    function selectedPenandatanganHasKodeJabatan() {
        const $selectedOption = penandatanganSelect.find(':selected');

        if (!$selectedOption.length || String($selectedOption.val() || '').trim() === '') {
            return true;
        }

        return String($selectedOption.data('has-kode-jabatan') || '0') === '1';
    }

    function syncMemoPenandatanganState() {
        const hasKodeJabatan = selectedPenandatanganHasKodeJabatan();

        if (penandatanganWarning) {
            penandatanganWarning.classList.toggle('d-none', hasKodeJabatan);
        }

        updateMemoSubmitButtons();
    }

    function updateNomorMemoPreview() {
        if (!nomorMemoPreviewInput) {
            return;
        }
        nomorMemoPreviewInput.value = 'DRAFT';
    }

    if (lampiranInput && lampiranFileNames) {
        lampiranInput.addEventListener('change', function(event) {
            const incomingFiles = Array.from(event.target.files || []);
            const mergedFiles = mergeLampiranFiles(selectedLampiranFiles, incomingFiles);
            const tooLargeFiles = mergedFiles.filter(function(file) {
                return file.size > maxLampiranSize;
            });
            const totalLampiranSize = calculateTotalLampiranSize(mergedFiles);

            if (tooLargeFiles.length) {
                const validFiles = mergedFiles.filter(function(file) {
                    return file.size <= maxLampiranSize;
                });

                selectedLampiranFiles = validFiles;
                syncLampiranInputFiles(selectedLampiranFiles);
                renderLampiranPreview(selectedLampiranFiles);
                showLampiranSizeWarning();
                return;
            }

            if (clientValidationAlert && clientValidationList) {
                clientValidationList.innerHTML = '';
                clientValidationAlert.classList.add('d-none');
            }

            selectedLampiranFiles = mergedFiles;
            syncLampiranInputFiles(selectedLampiranFiles);
            renderLampiranPreview(selectedLampiranFiles);

            if (totalLampiranSize > maxLampiranTotalSize) {
                showLampiranTotalSizeWarning(totalLampiranSize);
            }
        });

        selectedLampiranFiles = Array.from(lampiranInput.files || []);
        renderLampiranPreview(selectedLampiranFiles);
        window.addEventListener('beforeunload', clearLampiranPreviewUrls);
    }

    $('.memo-rekam-form .select2').each(function() {
        const $select = $(this);
        const isMultiple = $select.prop('multiple') === true;
        const $dropdownParent = $select.closest('.col-lg-8');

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

        function escapeHtml(value) {
            return $('<div>').text(String(value || '')).html();
        }

        function formatMemoPenandatanganResult(data) {
            if (!data.id || !data.element) {
                return data.text;
            }

            const $option = $(data.element);
            const text = data.text || '';
            const hasKodeJabatan = String($option.data('has-kode-jabatan') || '0') === '1';
            const warningClass = hasKodeJabatan ? '' : ' memo-penandatangan-option--warning';
            const badge = hasKodeJabatan
                ? ''
                : '<span class="memo-penandatangan-option__badge">Kode jabatan belum tersedia</span>';

            return '<span class="' + warningClass + '">' + escapeHtml(text) + badge + '</span>';
        }

        $select.select2({
            width: '100%',
            dropdownAutoWidth: false,
            dropdownParent: $dropdownParent.length ? $dropdownParent : $select.closest('form'),
            dropdownCssClass: 'memo-rekam-select2-dropdown',
            placeholder: $select.data('placeholder') || 'Cari dan pilih...',
            allowClear: !isMultiple,
            closeOnSelect: true,
            minimumResultsForSearch: 0,
            minimumInputLength: 0,
            matcher: $select.hasClass('select2-person-search') ? select2PersonMatcher : undefined,
            templateResult: $select.attr('name') === 'penandatangan_assignment_id' ? formatMemoPenandatanganResult : undefined,
            escapeMarkup: function(markup) {
                return markup;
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
    });

    const $pemeriksaSelect = $('select[name="pemeriksa_assignment_ids[]"]');
    const $pemeriksaOrderedContainer = $('#pemeriksa_ids_ordered_container');
    let pemeriksaSelectionOrder = Array.from($pemeriksaOrderedContainer.find('input[name="pemeriksa_assignment_ids_ordered[]"]'))
        .map(function(input) {
            return String(input.value);
        })
        .filter(Boolean);
    let isSyncingPemeriksaSelect = false;

    function comparePemeriksaOptionOrder(leftId, rightId) {
        const leftOption = $pemeriksaSelect.find('option[value="' + leftId + '"]')[0];
        const rightOption = $pemeriksaSelect.find('option[value="' + rightId + '"]')[0];

        if (!leftOption || !rightOption) {
            return 0;
        }

        const leftRank = Number(leftOption.dataset.sortRank || 0);
        const rightRank = Number(rightOption.dataset.sortRank || 0);

        if (leftRank !== rightRank) {
            return rightRank - leftRank;
        }

        const leftJabatan = String(leftOption.dataset.sortJabatan || '');
        const rightJabatan = String(rightOption.dataset.sortJabatan || '');

        if (leftJabatan !== rightJabatan) {
            return rightJabatan.localeCompare(leftJabatan);
        }

        const leftNama = String(leftOption.dataset.sortNama || '');
        const rightNama = String(rightOption.dataset.sortNama || '');

        if (leftNama !== rightNama) {
            return rightNama.localeCompare(leftNama);
        }

        return 0;
    }

    function normalizePemeriksaSelectionOrder() {
        pemeriksaSelectionOrder = pemeriksaSelectionOrder
            .map(String)
            .filter(Boolean)
            .filter(function(id, index, items) {
                return items.indexOf(id) === index;
            })
            .sort(comparePemeriksaOptionOrder);
    }

    function renderPemeriksaOrderedInputs() {
        if (!$pemeriksaOrderedContainer.length) {
            return;
        }

        $pemeriksaOrderedContainer.empty();

        pemeriksaSelectionOrder.forEach(function(id) {
            $('<input>', {
                type: 'hidden',
                name: 'pemeriksa_assignment_ids_ordered[]',
                value: id
            }).appendTo($pemeriksaOrderedContainer);
        });
    }

    function applyPemeriksaSelectionOrderToSelect() {
        if (!$pemeriksaSelect.length) {
            return;
        }

        isSyncingPemeriksaSelect = true;
        $pemeriksaSelect.val(null).trigger('change.select2');
        $pemeriksaSelect.val(pemeriksaSelectionOrder).trigger('change.select2');
        isSyncingPemeriksaSelect = false;
        queuePemeriksaChipSync();
    }

    function syncPemeriksaChipOrder() {
        if (!$pemeriksaSelect.length) {
            return;
        }

        const $selectionRendered = $pemeriksaSelect
            .next('.select2-container')
            .find('.select2-selection__rendered');

        if (!$selectionRendered.length) {
            return;
        }

        const optionLabelMap = {};

        $pemeriksaSelect.find('option').each(function() {
            optionLabelMap[String(this.value)] = $.trim($(this).text());
        });

        const chipBuckets = {};

        $selectionRendered.children('.select2-selection__choice').each(function() {
            const chipLabel = $.trim($(this).attr('title') || $(this).text());

            if (!chipBuckets[chipLabel]) {
                chipBuckets[chipLabel] = [];
            }

            chipBuckets[chipLabel].push(this);
        });

        const $searchNode = $selectionRendered.children('.select2-search--inline').detach();

        pemeriksaSelectionOrder.forEach(function(id) {
            const label = optionLabelMap[String(id)];
            const chipNode = label && chipBuckets[label] ? chipBuckets[label].shift() : null;

            if (chipNode) {
                $selectionRendered.append(chipNode);
            }
        });

        Object.values(chipBuckets).forEach(function(nodes) {
            nodes.forEach(function(node) {
                $selectionRendered.append(node);
            });
        });

        if ($searchNode.length) {
            $selectionRendered.append($searchNode);
        }
    }

    function queuePemeriksaChipSync() {
        window.setTimeout(function() {
            syncPemeriksaChipOrder();
        }, 0);
    }

    /**
     * LOCKED UI BEHAVIOR - Pemeriksa Memorandum bottom-up Select2
     * Rank JabatanOrder: level bawah lebih besar, level atas lebih kecil.
     * Urutan approval dan chip UI wajib DESC by rank.
     * Hidden pemeriksa_assignment_ids_ordered[] adalah source submit backend.
     * Jangan ubah comparator/urutan ini tanpa audit workflow penuh.
     * Patch ini hanya UI sync Select2 chip, bukan workflow backend.
     */
    function reorderSelectedPemeriksa() {
        normalizePemeriksaSelectionOrder();
        renderPemeriksaOrderedInputs();
        applyPemeriksaSelectionOrderToSelect();
    }

    function syncPemeriksaSelectionOrderFromSelect() {
        if (!$pemeriksaSelect.length) {
            return;
        }

        const currentSelected = ($pemeriksaSelect.val() || []).map(String);

        pemeriksaSelectionOrder = pemeriksaSelectionOrder.filter(function(id) {
            return currentSelected.includes(id);
        });

        currentSelected.forEach(function(id) {
            if (!pemeriksaSelectionOrder.includes(id)) {
                pemeriksaSelectionOrder.push(id);
            }
        });

        reorderSelectedPemeriksa();
    }

    if ($pemeriksaSelect.length) {
        if (!pemeriksaSelectionOrder.length) {
            pemeriksaSelectionOrder = ($pemeriksaSelect.val() || []).map(String);
        }

        reorderSelectedPemeriksa();

        $pemeriksaSelect.on('select2:select', function(event) {
            const selectedId = String(event.params.data.id);

            pemeriksaSelectionOrder = pemeriksaSelectionOrder.filter(function(id) {
                return id !== selectedId;
            });
            pemeriksaSelectionOrder.push(selectedId);
            reorderSelectedPemeriksa();
        });

        $pemeriksaSelect.on('select2:unselect', function(event) {
            const removedId = String(event.params.data.id);

            pemeriksaSelectionOrder = pemeriksaSelectionOrder.filter(function(id) {
                return id !== removedId;
            });
            reorderSelectedPemeriksa();
        });

        $pemeriksaSelect.on('change', function() {
            if (isSyncingPemeriksaSelect) {
                return;
            }

            syncPemeriksaSelectionOrderFromSelect();
        });

        queuePemeriksaChipSync();
    }

    $(document).on('select2:open', function() {
        const searchField = document.querySelector(
            '.select2-container--open .select2-search__field');
        if (searchField) {
            searchField.focus();
        }
    });

    function showMemoTab(tabId) {
        $('a[href="#' + tabId + '"]').tab('show');
    }

    function hideClientValidationAlert() {
        if (!clientValidationAlert || !clientValidationList) {
            return;
        }

        clientValidationList.innerHTML = '';
        clientValidationAlert.classList.add('d-none');
    }

    function showClientValidationAlert(messages) {
        if (!clientValidationAlert || !clientValidationList) {
            return;
        }

        clientValidationList.innerHTML = '';

        messages.forEach(function(message) {
            const item = document.createElement('li');
            item.textContent = message;
            clientValidationList.appendChild(item);
        });

        clientValidationAlert.classList.remove('d-none');
        clientValidationAlert.scrollIntoView({
            behavior: 'smooth',
            block: 'nearest'
        });
    }

    $('form input, form select, form textarea').on('input change', function() {
        hideClientValidationAlert();
    });

    function syncTanggalMemoField() {
        const tanggalOtomatisHidden = $('#tanggal_otomatis_hidden');
        const tanggalField = $('input[name="tanggal_memo"]');
        const selectedTanggalOtomatis = $('input[name="tanggal_otomatis"]:checked').val()
            || tanggalOtomatisHidden.val()
            || (punyaKuotaBackdate ? '' : 'ya');
        const useAutomaticDate = selectedTanggalOtomatis === 'ya';

        if (tanggalOtomatisHidden.length) {
            tanggalOtomatisHidden.val(selectedTanggalOtomatis);
        }

        if (selectedTanggalOtomatis === '') {
            tanggalField.val('');
            tanggalField.prop('readonly', true);
            updateBackdateNomorUrutState();
            updateNomorMemoPreview();
            return;
        }

        if (useAutomaticDate) {
            tanggalField.val(tanggalHariIni);
            tanggalField.prop('readonly', true);
        } else {
            if (tanggalField.val() === tanggalHariIni) {
                tanggalField.val('');
            }
            tanggalField.prop('readonly', false);
        }

        updateBackdateNomorUrutState();
        updateNomorMemoPreview();
    }

    $('input[name="tanggal_otomatis"]').on('change', syncTanggalMemoField);
    syncTanggalMemoField();

    if (punyaKuotaBackdate) {
        if (memoFormWrapper) {
            memoFormWrapper.style.display = 'none';
        }

        if (!$('#tanggal_otomatis_hidden').val()) {
            $('input[name="tanggal_otomatis"]').prop('checked', false);
        }

        $('input[name="tanggal_otomatis"]').on('change', function() {
            syncTanggalMemoField();
            if (memoFormWrapper) {
                memoFormWrapper.style.display = 'block';
            }
        });
    } else {
        if (tanggalOtomatisChooser) {
            tanggalOtomatisChooser.style.display = 'none';
        }

        if (memoFormWrapper) {
            memoFormWrapper.style.display = 'block';
        }

        $('input[name="tanggal_memo"]').val(tanggalHariIni).prop('readonly', true);
    }

    $('input[name="tanggal_memo"]').on('change', updateNomorMemoPreview);
    kodeArsipSelect.on('change', updateNomorMemoPreview);
    penandatanganSelect.on('change', function() {
        updateNomorMemoPreview();
        syncMemoPenandatanganState();
    });
    updateBackdateNomorUrutState();
    updateNomorMemoPreview();
    syncMemoPenandatanganState();

    $('form').on('submit', function(e) {
        if (isSubmitting) {
            e.preventDefault();
            return false;
        }

        tinymce.triggerSave();
        syncPemeriksaSelectionOrderFromSelect();
        const isiMemo = $('#editor_new1').val().trim();
        const perihal = $('input[name="perihal"]').val().trim();
        const tanggalMemo = $('input[name="tanggal_memo"]').val().trim();
        const kodenaskahId = $('[name="kodenaskah_id"]').val();
        const kodearsipId = $('select[name="kodearsip_id"]').val();
        const sifatMemo = $('select[name="sifat_memo"]').val();
        const tujuanMemo = $('select[name="tujuan_memo_assignment_ids[]"]').val() || [];
        const pemeriksaIds = $('select[name="pemeriksa_assignment_ids[]"]').val() || [];
        const penandatanganId = $('select[name="penandatangan_assignment_id"]').val();
        const lampiranFiles = lampiranInput ? Array.from(lampiranInput.files || []) : [];
        const infoErrors = [];
        const isiErrors = [];

        hideClientValidationAlert();

        if (!perihal) {
            infoErrors.push('Perihal wajib diisi.');
        }

        if (!tanggalMemo) {
            infoErrors.push('Tanggal wajib diisi.');
        }

        if (!kodenaskahId) {
            infoErrors.push('Jenis Naskah wajib diisi.');
        }

        if (!kodearsipId) {
            infoErrors.push('Kode Klasifikasi Arsip wajib diisi.');
        }

        if (!sifatMemo) {
            infoErrors.push('Sifat Memo wajib diisi.');
        }

        if (tujuanMemo.length === 0) {
            infoErrors.push('Kepada wajib diisi.');
        }

        if (!pemeriksaIds.length) {
            infoErrors.push('Pemeriksa Memo wajib dipilih (minimal satu).');
        }

        const uniquePemeriksa = [...new Set(pemeriksaIds.map(String))];
        if (uniquePemeriksa.length !== pemeriksaIds.length) {
            infoErrors.push('Assignment pemeriksa tidak boleh duplikat.');
        }

        if (!penandatanganId) {
            infoErrors.push('Penandatangan Memo wajib dipilih.');
        } else if (!selectedPenandatanganHasKodeJabatan()) {
            infoErrors.push('Kode jabatan belum tersedia untuk penandatangan yang dipilih.');
        }

        if (isiMemo === '') {
            isiErrors.push('Isi Memo wajib diisi.');
        }

        if (lampiranFiles.some(function(file) {
            return file.size > maxLampiranSize;
        })) {
            e.preventDefault();
            selectedLampiranFiles = [];
            lampiranInput.value = '';
            renderLampiranPreview([]);
            showMemoTab('isi1');
            showLampiranSizeWarning();
            return false;
        }

        if (calculateTotalLampiranSize(lampiranFiles) > maxLampiranTotalSize) {
            const totalLampiranSize = calculateTotalLampiranSize(lampiranFiles);
            e.preventDefault();
            selectedLampiranFiles = [];
            lampiranInput.value = '';
            renderLampiranPreview([]);
            showMemoTab('isi1');
            showLampiranTotalSizeWarning(totalLampiranSize);
            return false;
        }

        if (infoErrors.length || isiErrors.length) {
            isSubmitting = false;
            e.preventDefault();

            if (isiErrors.length) {
                showMemoTab('isi1');
            } else {
                showMemoTab('info1');
            }

            showClientValidationAlert(infoErrors.concat(isiErrors));

            return false;
        }

        isSubmitting = true;

        const $form = $(this);
        let $hiddenSubmit = $form.find('input[type="hidden"][name="tombolsubmit"]');
        if ($hiddenSubmit.length === 0) {
            $('<input>').attr({
                type: 'hidden',
                name: 'tombolsubmit',
                value: submitAction
            }).appendTo($form);
        } else {
            $hiddenSubmit.val(submitAction);
        }

        [draftButton, kirimButton].forEach(function(button) {
            if (button) {
                button.disabled = true;
                button.classList.add('disabled');
                button.style.pointerEvents = 'none';
            }
        });

        if (submitAction === 'draft' && draftButton) {
            draftButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';
        } else if (submitAction === 'kirim' && kirimButton) {
            kirimButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim...';
        }
    });

    window.addEventListener('pageshow', function() {
        isSubmitting = false;
        [draftButton, kirimButton].forEach(function(button) {
            if (button) {
                button.disabled = false;
                button.classList.remove('disabled');
                button.style.pointerEvents = '';
                if (button.dataset.originalHtml) {
                    button.innerHTML = button.dataset.originalHtml;
                }
            }
        });
        updateMemoSubmitButtons();
    });

});
</script>
@include('partials.tinymce-surat-resmi', [
    'tinymceSelector' => '#editor_new1',
    'tinymceDisableDefaultTypography' => true,
    'tinymceLineHeight' => '1.4',
    'tinymcePreserveSuratSpacing' => true,
])
@endpush
