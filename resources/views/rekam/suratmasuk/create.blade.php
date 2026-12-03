@extends('layouts.app')

@section('title', 'SIPADI SHS - Rekam Surat Masuk')

@push('styles')
<style>
label.required::after,
b.required::after {
    content: " *";
    color: #dc3545;
    font-weight: bold;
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

.suratmasuk-rekam-select2-dropdown {
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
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
    min-height: 42px;
}

.select2-container--default.select2-container--open .select2-selection--single,
.select2-container--default.select2-container--open .select2-selection--multiple {
    border-color: #80bdff !important;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    padding: 0 12px !important;
    line-height: 36px !important;
    height: 36px !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px;
    right: 3px;
}

.select2-container--default .select2-selection--single {
    display: flex;
    align-items: center;
    min-height: 42px;
    height: auto;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    display: block;
    height: auto !important;
    min-height: 36px;
    padding: 0.45rem 2.5rem 0.45rem 12px !important;
    line-height: 1.4 !important;
    white-space: normal !important;
    overflow-wrap: anywhere;
    text-overflow: clip;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    top: 50%;
    transform: translateY(-50%);
}

#tujuan_id+.select2-container.assignment-selected .select2-selection--single,
#sekretaris_id+.select2-container.assignment-selected .select2-selection--single {
    position: relative;
    background-color: #fff !important;
    border-color: #ced4da !important;
}

#tujuan_id+.select2-container.assignment-selected .select2-selection__rendered,
#sekretaris_id+.select2-container.assignment-selected .select2-selection__rendered {
    display: block;
    width: calc(100% - 3.5rem);
    min-height: 30px;
    margin: 0.22rem 1.8rem 0.22rem 1.7rem;
    padding: 0.35rem 0.75rem !important;
    background-color: #eaf3ff;
    border: 1px solid #bcd5f3;
    border-radius: 0.35rem;
    color: #245a8d !important;
    font-weight: 600;
    line-height: 1.35 !important;
    white-space: normal;
    overflow-wrap: anywhere;
}

#tujuan_id+.select2-container.assignment-selected .select2-selection__clear,
#sekretaris_id+.select2-container.assignment-selected .select2-selection__clear {
    position: absolute;
    top: 50%;
    left: 0.65rem;
    z-index: 2;
    margin: 0;
    color: #4f7da9;
    transform: translateY(-50%);
}

#tembusan_ids+.select2-container--default .select2-selection--multiple {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    padding: 0.28rem 0.35rem 0.24rem;
    overflow: visible;
}

#tembusan_ids+.select2-container--default .select2-selection--multiple .select2-selection__rendered {
    display: flex !important;
    align-items: center;
    flex-wrap: wrap;
    padding: 0 !important;
    width: 100%;
}

#tembusan_ids+.select2-container--default .select2-selection--multiple .select2-selection__choice {
    background-color: #eaf3ff;
    border: 1px solid #bcd5f3;
    color: #245a8d;
    border-radius: 0.35rem;
    display: inline-flex;
    align-items: center;
    flex: 1 1 100%;
    width: 100%;
    max-width: 100%;
    padding: 0.2rem 0.7rem 0.2rem 0.55rem;
    margin: 0.18rem 0.28rem 0.18rem 0;
    line-height: 1.3;
    box-shadow: 0 1px 2px rgba(13, 110, 253, 0.18);
}

#tembusan_ids+.select2-container--default .select2-selection--multiple .select2-selection__choice__display {
    color: #245a8d;
    white-space: normal;
    overflow-wrap: anywhere;
}

#tembusan_ids+.select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
    color: #4f7da9 !important;
    margin-right: 0.35rem;
    padding-right: 0.05rem;
    border-right: 0;
    font-weight: 700;
    position: relative;
    z-index: 2;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    cursor: pointer;
    pointer-events: auto;
}

#tembusan_ids+.select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
    color: #1f4f7d !important;
}

#tembusan_ids+.select2-container--default .select2-selection--multiple .select2-selection__choice__remove::before,
#tembusan_ids+.select2-container--default .select2-selection--multiple .select2-selection__choice__remove::after {
    content: none !important;
}

#tembusan_ids+.select2-container--default .select2-selection--multiple .select2-selection__clear {
    display: none !important;
}

#tembusan_ids+.select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field {
    width: 100% !important;
    min-width: 100%;
    margin-top: 0.15rem;
    margin-bottom: 0.15rem;
    line-height: 1.4;
}

#tembusan_ids+.select2-container--default .select2-selection--multiple .select2-search--inline {
    display: flex;
    flex: 1 1 100%;
    min-width: 100%;
}

#tembusan_ids+.select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field::placeholder {
    color: #adb5bd;
}

.select2-container--default .select2-selection--multiple .select2-selection__rendered,
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 1.5;
}

.select2-dropdown {
    border: 1px solid #ced4da !important;
    border-radius: 4px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
}

.select2-container--default .select2-results__option {
    padding: 8px 12px;
    font-size: 14px;
}

.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background-color: #0d6efd;
}

.form-group.row {
    margin-bottom: 1.5rem;
    align-items: flex-start;
}

.rekam-section-title {
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #6c757d;
    margin-bottom: 1rem;
}

.rekam-helper-text {
    line-height: 1.55;
    margin-top: 0.5rem;
}

.rekam-card-header {
    background: linear-gradient(135deg, #0b5ed7 0%, #0d6efd 56%, #1f7ae0 100%);
    color: #fff;
    border-bottom: 0;
}

.rekam-card-header .card-title {
    color: #fff;
    letter-spacing: 0.02em;
}

.rekam-section-block+.rekam-section-block {
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid #dee2e6;
}

.rekam-readonly {
    background-color: #f8f9fa;
}

.lampiran-upload-row {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.lampiran-upload-trigger {
    flex: 0 0 auto;
    margin-bottom: 0;
}

.lampiran-upload-list {
    flex: 1 1 240px;
    min-width: 0;
    padding-top: 0.2rem;
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
}

.lampiran-upload-item {
    display: inline-flex;
    align-items: center;
    line-height: 1.4;
    word-break: break-word;
    gap: 0.45rem;
}

.lampiran-upload-link {
    color: #0d6efd;
    text-decoration: none;
    padding: 0.1rem 0;
}

.lampiran-upload-link:hover {
    text-decoration: underline;
}

.lampiran-upload-empty {
    display: block;
    font-size: 0.875rem;
}

.lampiran-upload-icon {
    flex: 0 0 auto;
    font-size: 0.95rem;
    color: #6c757d;
}

.lampiran-upload-label {
    min-width: 0;
}
</style>
@endpush

@section('content')

<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6"><b>Rekam Surat Masuk</b></div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active">Surat Masuk</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">

    <div class="container-fluid">

        @if ($kuotaBackdateSuratMasuk > 0)
        <div class="card mb-3 shadow-sm" style="border-top: 4px solid #84C725;">
            <div class="card-header" style="background-color: #0067AC; color: #fff;">
                <h3 class="card-title mb-0">Pilihan Tanggal Surat Masuk</h3>
            </div>
            <div class="card-body">
                <div class="form-group mb-0">
                    <b class="d-block mb-2">Gunakan Tanggal Otomatis Sistem?</b>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="tanggal_otomatis_ui"
                            id="tanggal_otomatis_ui_ya" value="ya"
                            {{ old('tanggal_otomatis') === 'ya' ? 'checked' : '' }}>
                        <label class="form-check-label" for="tanggal_otomatis_ui_ya">Ya</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="tanggal_otomatis_ui"
                            id="tanggal_otomatis_ui_tidak" value="tidak"
                            {{ old('tanggal_otomatis') === 'tidak' ? 'checked' : '' }}>
                        <label class="form-check-label" for="tanggal_otomatis_ui_tidak">Tidak</label>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-light text-right">
                <a href="{{ url()->previous() }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
            </div>
        </div>
        @endif
        <div id="suratMasukFormWrapper" @if($kuotaBackdateSuratMasuk> 0 && old('tanggal_otomatis') !== 'tidak')
            style="display: none;">
            @endif
            <div class="card mb-3 shadow-sm" style="border-top: 4px solid #84C725;">
                <div class="card-header" style="background-color: #0067AC; color: #fff;">
                    <h3 class="card-title mb-0 font-weight-bold">Form Surat Masuk</h3>
                </div>
                <div class="card-body">

                    @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <form id="suratMasukForm" method="POST" action="{{ route('rekam.suratmasuk.store') }}"
                        enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="tanggal_otomatis" id="tanggal_otomatis"
                            value="{{ old('tanggal_otomatis', $kuotaBackdateSuratMasuk > 0 ? '' : 'ya') }}">
                        @php
                        $selectedTujuanMetadata = old('tujuan_id')
                        ? $tujuanMetadata[old('tujuan_id')] ?? null
                        : null;
                        $selectedTujuanId = old('tujuan_id') ? (int) old('tujuan_id') : null;
                        $selectedSekretarisId = old('sekretaris_id') ? (int) old('sekretaris_id') : null;
                        $tanggalOtomatisOld = old('tanggal_otomatis');
                        $tanggalSuratValue = old('tanggal_surat', now()->toDateString());
                        $selectedSekretarisOptions = $selectedTujuanId
                        ? $sekretarisStateByTujuan[$selectedTujuanId]['options'] ?? []
                        : [];
                        $selectedSekretarisMessage = $selectedTujuanId
                        ? $sekretarisStateByTujuan[$selectedTujuanId]['message'] ?? null
                        : null;
                        $autoSelectedSekretarisId =
                        $selectedSekretarisId ??
                        (count($selectedSekretarisOptions) === 1
                        ? (int) ($selectedSekretarisOptions[0]['assignment_id'] ?? 0)
                        : null);
                        $selectedTembusanIds = collect(old('tembusan_ids', []))
                        ->map(fn($value) => (string) $value)
                        ->all();
                        @endphp

                        <div id="suratMasukDetailArea" @if($kuotaBackdateSuratMasuk> 0 && ! old('tanggal_otomatis'))
                            style="display:none;" @endif>
                            <div class="rekam-section-block">
                                <div class="rekam-section-title">Agenda Surat Masuk</div>
                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label">
                                        Nomor Agenda
                                    </label>
                                    <div class="col-lg-8">
                                        <input type="text" id="nomor_agenda_preview" class="form-control rekam-readonly"
                                            value="Dibuat otomatis oleh sistem saat surat disimpan" readonly>
                                    </div>
                                </div>
                            </div>

                            <div class="rekam-section-block">
                                <div class="rekam-section-title">Informasi Surat</div>
                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">Nomor Surat</label>
                                    <div class="col-lg-8">
                                        <input type="text" name="nomor_surat" class="form-control"
                                            value="{{ old('nomor_surat') }}" placeholder="Nomor surat dari pengirim"
                                            required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">Perihal</label>
                                    <div class="col-lg-8">
                                        <input type="text" name="perihal" class="form-control"
                                            value="{{ old('perihal') }}" required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">Pengirim</label>
                                    <div class="col-lg-8">
                                        <input type="text" name="pengirim" class="form-control"
                                            value="{{ old('pengirim') }}" placeholder="Nama instansi/pihak pengirim"
                                            required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label">Tanggal Surat Masuk</label>
                                    <div class="col-lg-8">
                                        <input type="date" name="tanggal_surat_masuk" id="tanggal_surat_masuk"
                                            class="form-control rekam-readonly" value="{{ now()->toDateString() }}"
                                            readonly>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <b class="col-lg-4 required">Tanggal Tertera Dalam Surat</b>
                                    <div class="col-lg-8">
                                        <input type="date" name="tanggal_surat" class="form-control"
                                            value="{{ $tanggalSuratValue }}" required>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-lg-4 font-weight-bold">Lampiran</label>
                                    <div class="col-lg-8">
                                        <input type="text" name="lampiran" class="form-control"
                                            value="{{ old('lampiran') }}" placeholder="Contoh: 2 Lembar">
                                    </div>
                                </div>
                            </div>

                            <div class="rekam-section-block">
                                <div class="rekam-section-title">Distribusi Surat</div>
                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">Tujuan Surat</label>
                                    <div class="col-lg-8">
                                        <select name="tujuan_id" class="form-control select2" required
                                            data-placeholder="Cari assignment jabatan..." id="tujuan_id">
                                            <option value="">-- Pilih --</option>
                                            @foreach ($tujuanAssignments as $row)
                                            @php
                                            $metadata = $tujuanMetadata[$row->id] ?? [];
                                            $typeCode = strtoupper(trim((string) ($row->assignmentType?->code ?? '')));
                                            $typeLabel = trim((string) ($row->assignmentType?->display_name ?? ''));
                                            $assignmentPrefix = $typeCode !== '' && $typeCode !== 'DEFINITIF' && $typeLabel !== '' ? $typeLabel . ' ' : '';
                                            @endphp
                                            <option value="{{ $row->id }}"
                                                data-kode-jabatan="{{ $metadata['kode_jabatan'] ?? '' }}"
                                                @selected((int) old('tujuan_id') === (int) $row->id)>
                                                {{ $assignmentPrefix }}{{ $row->jabatan->nama_jabatan ?? '-' }} - {{ $row->karyawan->nama_karyawan ?? '-' }}
                                            </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label required">Sekretaris</label>
                                    <div class="col-lg-8">
                                        <select name="sekretaris_id" id="sekretaris_id"
                                            class="form-control select2 @error('sekretaris_id') is-invalid @enderror"
                                            data-placeholder="Pilih sekretaris..." required>
                                            <option value="">-- Pilih --</option>
                                            @foreach ($selectedSekretarisOptions as $sekretaris)
                                            <option value="{{ $sekretaris['assignment_id'] }}"
                                                @selected($autoSelectedSekretarisId===(int) $sekretaris['assignment_id'])>
                                                {{ $sekretaris['label'] }}
                                            </option>
                                            @endforeach
                                        </select>
                                        <small id="sekretaris_help_text"
                                            class="rekam-helper-text form-text {{ $selectedSekretarisMessage ? 'text-warning' : 'text-muted' }}">
                                            {{ $selectedSekretarisMessage ?? 'Daftar sekretaris akan menyesuaikan Tujuan Surat yang dipilih.' }}
                                        </small>
                                        @error('sekretaris_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label">Kode Jabatan</label>
                                    <div class="col-lg-8">
                                        <input type="text" id="kode_jabatan_preview" class="form-control rekam-readonly"
                                            value="{{ $selectedTujuanMetadata['kode_jabatan'] ?? '-' }}" readonly>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label">Tembusan</label>
                                    <div class="col-lg-8">
                                        <select name="tembusan_ids[]" class="form-control select2" id="tembusan_ids"
                                            multiple data-placeholder="Cari assignment tembusan...">
                                            @foreach ($tembusanOptions as $row)
                                            @php
                                            $typeCode = strtoupper(trim((string) ($row->assignmentType?->code ?? '')));
                                            $typeLabel = trim((string) ($row->assignmentType?->display_name ?? ''));
                                            $assignmentPrefix = $typeCode !== '' && $typeCode !== 'DEFINITIF' && $typeLabel !== '' ? $typeLabel . ' ' : '';
                                            @endphp
                                            <option value="{{ $row->id }}" @selected(in_array((string) $row->id, $selectedTembusanIds,
                                                true))>{{ $assignmentPrefix }}{{ $row->jabatan->nama_jabatan ?? '-' }} -
                                                {{ $row->karyawan->nama_karyawan ?? '-' }}
                                            </option>
                                            @endforeach
                                        </select>
                                        <small class="rekam-helper-text form-text text-muted">Pilih satu atau lebih
                                            assignment jabatan sebagai tembusan. Anda bisa langsung mengetik untuk
                                            mencari.</small>
                                    </div>
                                </div>
                            </div>

                            <div class="rekam-section-block">
                                <div class="rekam-section-title">Arsip Digital</div>
                                <div class="form-group row">
                                    <label class="col-lg-4 col-form-label">Upload Lampiran</label>
                                    <div class="col-lg-8">
                                        <div class="lampiran-upload-row">
                                            <label for="lampiran_file_input"
                                                class="btn btn-sm btn-outline-primary lampiran-upload-trigger">Choose
                                                Files</label>
                                            <input type="file" id="lampiran_file_input" name="lampiran_file[]"
                                                class="d-none" multiple>
                                            <div id="lampiran_file_list" class="lampiran-upload-list text-muted"></div>
                                        </div>
                                        <small class="rekam-helper-text form-text text-muted">PDF, DOC, DOCX, JPG, JPEG,
                                            PNG (maks. 30MB/file)</small>
                                    </div>
                                </div>
                            </div>

                            <div class="callout callout-info mt-4">
                                <h5><i class="fas fa-info-circle"></i> Catatan</h5>
                                <ul class="mb-0">
                                    <li>Field bertanda <b class="text-danger">*</b> wajib diisi</li>
                                    <li>Upload scan surat asli untuk arsip digital</li>
                                </ul>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-3">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save mr-1"></i> Simpan Surat Masuk
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
$(document).ready(function() {

    $('.select2').each(function() {
        const $select = $(this);
        const $dropdownParent = $select.closest('.col-lg-8');

        $select.select2({
            width: '100%',
            dropdownAutoWidth: false,
            dropdownParent: $dropdownParent.length ? $dropdownParent : $select.closest('form'),
            dropdownCssClass: 'suratmasuk-rekam-select2-dropdown',
            placeholder: $select.data('placeholder') || 'Cari dan pilih...',
            allowClear: true,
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

    $('.select2').on('select2:open', function() {
        const searchField = document.querySelector(
            '.select2-container--open .select2-search__field');

        if (searchField) {
            searchField.focus();
        }
    });

    function toRomanMonth(month) {
        return ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][month - 1] || '-';
    }

    const $tujuanSelect = $('select[name="tujuan_id"]');
    const $kodeJabatanInput = $('#kode_jabatan_preview');
    const $sekretarisSelect = $('#sekretaris_id');
    const $sekretarisHelpText = $('#sekretaris_help_text');
    const $lampiranFileInput = $('#lampiran_file_input');
    const $lampiranFileList = $('#lampiran_file_list');
    const $tanggalOtomatisHidden = $('#tanggal_otomatis');
    const $tanggalOtomatisUi = $('input[name="tanggal_otomatis_ui"]');
    const $tanggalSuratMasukInput = $('input[name="tanggal_surat_masuk"]');
    const $suratMasukFormWrapper = $('#suratMasukFormWrapper');
    const $suratMasukDetailArea = $('#suratMasukDetailArea');
    const sekretarisStateByTujuan = @json($sekretarisStateByTujuan ?? []);
    let lampiranPreviewUrls = [];

    function clearLampiranPreviewUrls() {
        lampiranPreviewUrls.forEach(function(url) {
            URL.revokeObjectURL(url);
        });

        lampiranPreviewUrls = [];
    }

    function renderLampiranFiles() {
        if ($lampiranFileInput.length === 0 || $lampiranFileList.length === 0) {
            return;
        }

        clearLampiranPreviewUrls();

        const files = $lampiranFileInput[0].files ? Array.from($lampiranFileInput[0].files) : [];
        $lampiranFileList.empty();

        if (files.length === 0) {
            $lampiranFileList.append(
                $('<span>', {
                    class: 'lampiran-upload-item lampiran-upload-empty text-muted',
                    text: 'Belum ada file dipilih.'
                })
            );
            return;
        }

        files.forEach(function(file) {
            const fileUrl = URL.createObjectURL(file);

            lampiranPreviewUrls.push(fileUrl);
            $lampiranFileList.append(
                $('<a>', {
                    class: 'lampiran-upload-item lampiran-upload-link',
                    href: fileUrl,
                    target: '_blank',
                    rel: 'noopener noreferrer'
                }).append(
                    $('<i>', {
                        class: 'fas fa-file-alt lampiran-upload-icon',
                        'aria-hidden': 'true'
                    }),
                    $('<span>', {
                        class: 'lampiran-upload-label',
                        text: file.name
                    })
                )
            );
        });
    }

    function renderSekretarisOptions(tujuanId) {
        if ($sekretarisSelect.length === 0) {
            return;
        }

        const state = sekretarisStateByTujuan[String(tujuanId)] || {
            options: [],
            message: null
        };
        const options = state.options || [];
        const selectedValue = $sekretarisSelect.val();

        $sekretarisSelect.empty().append(new Option('-- Pilih --', ''));

        options.forEach(function(option) {
            $sekretarisSelect.append(new Option(option.label, String(option.assignment_id), false,
                false));
        });

        if (options.length === 1) {
            $sekretarisSelect.val(String(options[0].assignment_id));
        } else if (selectedValue && options.some(function(option) {
                return String(option.assignment_id) === String(selectedValue);
            })) {
            $sekretarisSelect.val(String(selectedValue));
        } else {
            $sekretarisSelect.val('');
        }

        if ($sekretarisHelpText.length) {
            const message = state.message ||
                'Daftar sekretaris akan menyesuaikan Tujuan Surat yang dipilih.';

            $sekretarisHelpText
                .text(message)
                .toggleClass('text-warning', Boolean(state.message))
                .toggleClass('text-muted', !state.message);
        }

        $sekretarisSelect.trigger('change');
    }

    function syncTanggalOtomatis() {
        const selectedValue = $('input[name="tanggal_otomatis_ui"]:checked').val() || $tanggalOtomatisHidden
            .val() || '';

        if ($tanggalOtomatisHidden.length) {
            $tanggalOtomatisHidden.val(selectedValue);
        }

        if ($suratMasukDetailArea.length) {
            $suratMasukDetailArea.toggle(Boolean(selectedValue));
        }

        if ($suratMasukFormWrapper.length) {
            $suratMasukFormWrapper.toggle(Boolean(selectedValue));
        }

        if ($tanggalSuratMasukInput.length === 0) {
            return;
        }

        if (selectedValue === 'ya') {
            $tanggalSuratMasukInput.val($tanggalSuratMasukInput.val() || '{{ now()->toDateString() }}');
            $tanggalSuratMasukInput.prop('readonly', true);
        } else if (selectedValue === 'tidak') {
            $tanggalSuratMasukInput.prop('readonly', false);
        } else {
            $tanggalSuratMasukInput.prop('readonly', false);
        }
    }

    $tanggalSuratMasukInput.on('focus click', function() {
        if ($(this).prop('readonly')) {
            return;
        }

        const inputElement = this;

        if (typeof inputElement.showPicker === 'function') {
            inputElement.showPicker();
        }
    });

    $tanggalOtomatisUi.on('change', syncTanggalOtomatis);
    syncTanggalOtomatis();

    function updateTujuanPreview() {
        if ($tujuanSelect.length === 0 || $kodeJabatanInput.length === 0) {
            return;
        }

        const kodeJabatan = $tujuanSelect.find(':selected').data('kode-jabatan') || '-';

        $kodeJabatanInput.val(kodeJabatan);
        renderSekretarisOptions($tujuanSelect.val());
    }

    function syncAssignmentSelectionState($select) {
        const $container = $select.next('.select2-container');

        $container.toggleClass('assignment-selected', Boolean($select.val()));
    }

    $tujuanSelect.on('change', function() {
        syncAssignmentSelectionState($tujuanSelect);
        updateTujuanPreview();
    });
    $sekretarisSelect.on('change', function() {
        syncAssignmentSelectionState($sekretarisSelect);
    });
    $lampiranFileInput.on('change', renderLampiranFiles);
    $(window).on('beforeunload', clearLampiranPreviewUrls);
    syncAssignmentSelectionState($tujuanSelect);
    syncAssignmentSelectionState($sekretarisSelect);
    updateTujuanPreview();
    renderLampiranFiles();

});
</script>
@endpush
