@extends('layouts.app')

@section('title', 'SIPADI SHS - Rekam Surat Tugas')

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
        box-sizing: border-box !important;
    }



    .select2-dropdown {
        box-sizing: border-box !important;
    }

    .surattugas-rekam-select2-dropdown {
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

    .select2-container .select2-selection--single,
    .select2-container .select2-selection--multiple {
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
    }

    .select2-container--default .select2-selection--single,
    .select2-container--default .select2-selection--multiple {
        border: 1px solid #ced4da !important;
        border-radius: 4px;
        height: auto;
        min-height: 38px;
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

    select.surattugas-select2-multiple+.select2-container--default .select2-selection--multiple {
        padding: 6px 10px !important;
        max-width: 100%;
        overflow: hidden;
    }

    select.surattugas-select2-multiple+.select2-container--default .select2-selection--multiple .select2-selection__rendered {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
        width: 100%;
        max-width: 100%;
        overflow: hidden;
    }

    select.surattugas-select2-multiple+.select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #0056a6;
        border: 1px solid #0056a6 !important;
        color: #ffffff;
        padding: 4px 12px 4px 24px;
        margin: 4px 6px 4px 0;
        min-height: 30px;
        line-height: 1.4;
        display: inline-flex;
        align-items: center;
        font-size: 0.9rem;
        border-radius: 4px;
        position: relative;
        max-width: calc(100% - 8px);
        overflow: hidden;
        overflow-wrap: anywhere;
        white-space: normal;
    }

    select.surattugas-select2-multiple+.select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
        color: #d9ecff !important;
    }

    select.surattugas-select2-multiple+.select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #fff !important;
        position: absolute;
        left: 8px;
        top: 50%;
        transform: translateY(-50%);
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        line-height: 1;
    }

    select.surattugas-select2-multiple+.select2-container--default .select2-selection--multiple .select2-search__field {
        margin: 0 !important;
        padding: 0 2px !important;
        min-height: 30px;
        height: 30px;
        line-height: 30px;
        font-size: 14px !important;
        font-family: inherit !important;
        box-sizing: border-box;
        min-width: 0 !important;
        width: auto !important;
        max-width: 100% !important;
        flex: 1 1 0 !important;
    }

    select.surattugas-select2-multiple+.select2-container--default .select2-selection--multiple .select2-search--inline {
        flex: 1 1 0;
        max-width: 100%;
        min-width: 0;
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
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
        right: 3px;
    }

    .select2-dropdown {
        border: 1px solid #ced4da !important;
        border-radius: 4px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
    }

    .select2-container--default .select2-results__option {
        padding: 8px 12px;
        font-size: 14px;
        white-space: normal;
        overflow-wrap: anywhere;
        word-break: break-word;
        max-width: 100%;
    }

    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background-color: #0d6efd;
    }

    .form-group.row {
        margin-bottom: 1.5rem;
        align-items: flex-start;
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
        margin-bottom: 1.5rem;
        align-items: flex-start;
    }
</style>
@endpush

@section('content')

<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6"><b>Rekam Surat Tugas</b></div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active">Surat Tugas</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">

        <div class="card">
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

                <form method="POST" action="{{ route('rekam.surattugas.store') }}" enctype="multipart/form-data">
                    @csrf

                    <ul class="nav nav-tabs mb-3">
                        <li class="nav-item">
                            <a href="#info1" class="nav-link active" data-toggle="tab">
                                Informasi Surat Tugas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#isi1" class="nav-link" data-toggle="tab">
                                Isi Surat Tugas
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content">

                        <div class="tab-pane fade show active" id="info1">

                            <div class="form-group row">
                                <label class="col-lg-4 col-form-label required">
                                    Nomor Surat
                                </label>
                                <div class="col-lg-8">
                                    <input type="text" class="form-control bg-light" value="DRAFT" readonly>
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
                                        placeholder="Contoh: 2 Lembar">
                                </div>
                            </div>

                            <div class="form-group row">
                                <b class="col-lg-4 required">Tanggal Surat</b>
                                <div class="col-lg-8">
                                    <input type="date" name="tanggal_surat" class="form-control"
                                        value="{{ now()->toDateString() }}" required>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-4 col-form-label">Lokasi Surat</label>
                                <div class="col-lg-8">
                                    <input type="text" name="lokasi_surat" class="form-control"
                                        value="{{ old('lokasi_surat') }}" placeholder="Contoh: Sukamandi">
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
                                        <input type="hidden" name="kodenaskah_id" value="{{ $kodeNaskah?->id_kodenaskah }}">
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
                                        <option value="{{ $arsip->id_kodearsip }}">
                                            {{ $arsip->kode_arsip }} - {{ $arsip->nama_kodearsip_display }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-4 col-form-label required">
                                    Sifat Surat
                                </label>
                                <div class="col-lg-8">
                                    <select name="sifat_surat" class="form-control select2" required
                                        data-placeholder="Pilih sifat surat...">
                                        <option value="">-- Pilih --</option>
                                        <option value="Umum">Umum</option>
                                        <option value="Rahasia">Rahasia</option>
                                    </select>
                                </div>
                            </div>

                            <hr>
                            <h6 class="font-weight-bold mb-3">Detail Penugasan</h6>

                            <div class="form-group row">
                                <label class="col-lg-4 col-form-label required">
                                    Personil yang Ditugaskan
                                </label>
                                <div class="col-lg-8">
                                    <select name="personil_assignment_ids[]" class="form-control select2 surattugas-select2-multiple surattugas-select2-person-search" multiple required
                                        data-placeholder="Pilih...">
                                        @foreach ($assignmentOptions as $row)
                                            @php
                                                $assignmentLabel = trim($row->displayJabatanLabel() . ' - ' . ($row->karyawan?->nama_karyawan ?? '-'));
                                            @endphp
                                        <option value="{{ $row->id }}"
                                            data-search="{{ trim($assignmentLabel . ' ' . ($row->karyawan?->nik ?? '')) }}"
                                            @selected(in_array((string) $row->id, old('personil_assignment_ids', []), true))>
                                            {{ $assignmentLabel }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-4 col-form-label">
                                    Tanggal Mulai
                                </label>
                                <div class="col-lg-4">
                                    <input type="date" name="tanggal_mulai" class="form-control"
                                        value="{{ old('tanggal_mulai') }}">
                                </div>
                                <label class="col-lg-1 col-form-label text-center">s/d</label>
                                <div class="col-lg-3">
                                    <input type="date" name="tanggal_selesai" class="form-control"
                                        value="{{ old('tanggal_selesai') }}">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-4 col-form-label">Tempat Tugas</label>
                                <div class="col-lg-8">
                                    <input type="text" name="tempat_tugas" class="form-control"
                                        value="{{ old('tempat_tugas') }}" placeholder="Lokasi penugasan">
                                </div>
                            </div>

                            <hr>

                            <div class="form-group row">
                                <label class="col-lg-4 col-form-label">Tembusan</label>
                                <div class="col-lg-8">
                                    <select name="tembusan_assignment_ids[]" class="form-control select2 surattugas-select2-multiple surattugas-select2-person-search" multiple
                                        data-placeholder="Pilih...">
                                        @foreach ($assignmentOptions as $row)
                                            @php
                                                $assignmentLabel = trim($row->displayJabatanLabel() . ' - ' . ($row->karyawan?->nama_karyawan ?? '-'));
                                            @endphp
                                            <option value="{{ $row->id }}"
                                                data-search="{{ trim($assignmentLabel . ' ' . ($row->karyawan?->nik ?? '')) }}"
                                                @selected(in_array((string) $row->id, old('tembusan_assignment_ids', []), true))>
                                                {{ $assignmentLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-4 col-form-label required">
                                    Pemeriksa
                                </label>
                                <div class="col-lg-8">
                                    <select name="pemeriksa_assignment_ids[]" class="form-control select2 surattugas-select2-multiple surattugas-select2-person-search" multiple required
                                        data-placeholder="Pilih...">
                                        @foreach ($assignmentOptions as $row)
                                            @php
                                                $assignmentLabel = trim($row->displayJabatanLabel() . ' - ' . ($row->karyawan?->nama_karyawan ?? '-'));
                                            @endphp
                                        <option value="{{ $row->id }}"
                                            data-search="{{ trim($assignmentLabel . ' ' . ($row->karyawan?->nik ?? '')) }}"
                                            @selected(in_array((string) $row->id, old('pemeriksa_assignment_ids', []), true))>
                                            {{ $assignmentLabel }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-4 col-form-label required">
                                    Penandatangan
                                </label>
                                <div class="col-lg-8">
                                    <select name="penandatangan_assignment_id" class="form-control select2 surattugas-select2-person-search" required
                                        data-placeholder="Pilih...">
                                        <option value="">-- Pilih --</option>
                                        @foreach ($assignmentOptions as $row)
                                            @php
                                                $assignmentLabel = trim($row->displayJabatanLabel() . ' - ' . ($row->karyawan?->nama_karyawan ?? '-'));
                                            @endphp
                                        <option value="{{ $row->id }}"
                                            data-search="{{ trim($assignmentLabel . ' ' . ($row->karyawan?->nik ?? '')) }}"
                                            @selected((string) old('penandatangan_assignment_id') === (string) $row->id)>
                                            {{ $assignmentLabel }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                        </div>

                        <div class="tab-pane fade" id="isi1">

                            <div class="form-group row">
                                <label class="col-lg-4 col-form-label required">
                                    Isi Surat Tugas
                                </label>
                                <div class="col-lg-12">
                                    <textarea id="editor_new1" name="isi_surat" class="form-control">{{ old('isi_surat') }}</textarea>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-3 col-form-label">
                                    Lampiran File
                                </label>
                                <div class="col-lg-8">
                                    <div class="lampiran-file-picker">
                                        <input type="file" name="lampiran_file[]" class="lampiran-file-input" id="lampiran_file_input" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg">
                                        <label for="lampiran_file_input" class="btn btn-outline-secondary btn-sm lampiran-file-button mb-0"><i class="fas fa-paperclip mr-1"></i> Pilih File</label>
                                        <div id="lampiran_file_names" class="lampiran-file-names">Belum ada file dipilih</div>
                                        <div id="lampiran_file_total" class="lampiran-file-total d-none"></div>
                                    </div>
                                    <small class="form-text text-muted">
                                        PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, PNG (Maks. 30MB/file, Total maks. 100MB)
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
                            <span class="badge badge-danger">DRAFT</span>
                            Surat disimpan sementara dan masih bisa diedit
                        </div>

                        <div>
                            <span class="badge badge-success">KIRIM</span>
                            Surat dikirim untuk proses persetujuan
                        </div>
                    </div>

                    <div class="card-footer text-right">
                        <button type="submit" name="tombolsubmit" value="draft" class="btn btn-info">
                            Draft
                        </button>
                        <button type="button" id="btnSuratTugasKirim" class="btn btn-success">
                            Kirim
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="modalKirimSuratTugas" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Kirim Surat Tugas</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">Kirim Surat Tugas ini ke pemeriksa?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" id="btnKonfirmasiKirimSuratTugas" class="btn btn-success">Kirim</button>
            </div>
        </div>
    </div>
</div>

@include('rekam.modal.alert-rekam')

@endsection

@push('scripts')
<script src="{{ asset('assets/tinymce_8.3.1/tinymce/tinymce.min.js') }}"></script>

<script>
    $(document).ready(function() {
        const lampiranInput = document.getElementById('lampiran_file_input');
        const lampiranFileNames = document.getElementById('lampiran_file_names');
        const lampiranFileTotal = document.getElementById('lampiran_file_total');
        const maxLampiranSize = 30 * 1024 * 1024;
        const maxLampiranTotalSize = 100 * 1024 * 1024;
        let lampiranPreviewUrls = [];
        let selectedLampiranFiles = [];

        function clearLampiranPreviewUrls() {
            lampiranPreviewUrls.forEach(function(url) {
                URL.revokeObjectURL(url);
            });
            lampiranPreviewUrls = [];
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

        function showLampiranSizeWarning() {
            const message = 'Ukuran setiap lampiran maksimal 30MB. File yang dipilih melebihi batas.';
            showLampiranAlert('Lampiran terlalu besar', message);
        }

        function showLampiranTotalSizeWarning(totalBytes) {
            const totalSizeMb = formatBytesToMb(totalBytes || 0);
            const message = 'Total ukuran file yang dipilih: ' + totalSizeMb + 'MB. Batas maksimal: 100MB per submit.';
            showLampiranAlert('Total lampiran terlalu besar', message);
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

        function removeLampiranAt(indexToRemove) {
            selectedLampiranFiles = selectedLampiranFiles.filter(function(file, index) {
                return index !== indexToRemove;
            });
            syncLampiranInputFiles(selectedLampiranFiles);
            renderLampiranPreview(selectedLampiranFiles);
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

                if (totalLampiranSize > maxLampiranTotalSize) {
                    syncLampiranInputFiles(selectedLampiranFiles);
                    renderLampiranPreview(selectedLampiranFiles);
                    showLampiranTotalSizeWarning(totalLampiranSize);
                    return;
                }

                selectedLampiranFiles = mergedFiles;
                syncLampiranInputFiles(selectedLampiranFiles);
                renderLampiranPreview(selectedLampiranFiles);
            });

            selectedLampiranFiles = Array.from(lampiranInput.files || []);
            renderLampiranPreview(selectedLampiranFiles);
            window.addEventListener('beforeunload', clearLampiranPreviewUrls);
        }

        $('.select2').each(function() {
            const $select = $(this);
            const isMultiple = $select.prop('multiple') === true;
            const isPersonSearch = $select.hasClass('surattugas-select2-person-search');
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

            $select.select2({
                width: '100%',
                placeholder: $select.data('placeholder') || 'Cari dan pilih...',
                allowClear: !isMultiple,
                closeOnSelect: !isMultiple,
                minimumResultsForSearch: 0,
                minimumInputLength: 0,
                dropdownAutoWidth: false,
                dropdownParent: $dropdownParent.length ? $dropdownParent : $select.closest('form'),
                dropdownCssClass: 'surattugas-rekam-select2-dropdown',
                matcher: isPersonSearch ? select2PersonMatcher : undefined,
                language: {
                    noResults: function() {
                        return 'Data tidak ditemukan';
                    },
                    searching: function() {
                        return 'Mencari...';
                    }
                }
            });

            $select.on('select2:select', function() {
                if (isMultiple) {
                    return;
                }

                window.setTimeout(function() {
                    if ($select.hasClass('select2-hidden-accessible')) {
                        $select.select2('close');
                    }
                }, 0);
            });
        });

        $(document).on('select2:open', function() {
            const searchField = document.querySelector('.select2-container--open .select2-search__field');
            if (searchField) {
                searchField.focus();
            }
        });

        $('form').on('submit', function(e) {


            const files = lampiranInput ? Array.from(lampiranInput.files || []) : [];
            const hasTooLarge = files.some(function(file) {
                return file.size > maxLampiranSize;
            });
            if (hasTooLarge) {
                e.preventDefault();
                $('a[href="#isi1"]').tab('show');
                showLampiranSizeWarning();
                return false;
            }

            const totalBytes = calculateTotalLampiranSize(files);
            if (totalBytes > maxLampiranTotalSize) {
                e.preventDefault();
                $('a[href="#isi1"]').tab('show');
                showLampiranTotalSizeWarning(totalBytes);
                return false;
            }
            tinymce.triggerSave();
            const isi = $('#editor_new1').val().trim();
            const submitAction = $(this).find('input[name="tombolsubmit"]').val()
                || $('button[name="tombolsubmit"]:focus').val();

            if (submitAction === 'kirim' && $(this).data('surat-tugas-confirmed') !== true && isi === '') {
                e.preventDefault();
                alert('Isi Surat Tugas wajib diisi');
                $('a[href="#isi1"]').tab('show');
                return false;
            }
        });

        const $formSuratTugas = $('form[action="{{ route('rekam.surattugas.store') }}"]');
        $('#btnSuratTugasKirim').on('click', function() {
            tinymce.triggerSave();
            if (!$('#editor_new1').val().trim()) {
                alert('Isi Surat Tugas wajib diisi');
                $('a[href="#isi1"]').tab('show');
                return;
            }
            $('#modalKirimSuratTugas').modal('show');
        });

        $('#btnKonfirmasiKirimSuratTugas').on('click', function() {
            $('<input>', { type: 'hidden', name: 'tombolsubmit', value: 'kirim' }).appendTo($formSuratTugas);
            $formSuratTugas.data('surat-tugas-confirmed', true).trigger('submit');
        });

    });
</script>
@include('partials.tinymce-surat-resmi', ['tinymceSelector' => '#editor_new1'])
@if ($errors->has('isi_surat'))
<script>
    $(function() {
        $('a[href="#isi1"]').tab('show');
    });
</script>
@endif
@endpush
