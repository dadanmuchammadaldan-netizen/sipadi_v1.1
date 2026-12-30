@extends('layouts.app')

@section('title', 'SIPADI SHS - Buat Nota Dinas')

@push('styles')
<style>
    .nav-tabs .nav-link.active {
        background-color: #0d6efd;
        color: #fff;
        font-weight: 600;
    }
    .nav-tabs .nav-link { color: #0d6efd; font-size: 1rem; }
    .form-group label.col-form-label,
    .form-control,
    .select2-container--default .select2-selection__rendered,
    .select2-container--default .select2-results__option,
    .select2-container--default .select2-selection--multiple .select2-search__field {
        font-size: 1rem !important;
    }
    .form-group small.text-muted,
    .alert-light.border {
        font-size: 0.875rem !important;
    }
    .select2-container { width: 100% !important; }
    .select2-container .select2-dropdown {
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box;
    }
    .select2-results__option {
        white-space: normal !important;
        word-break: break-word;
    }
    .select2-container--default .select2-selection--single {
        height: 38px !important;
        padding: 4px 10px;
        border: 1px solid #ced4da !important;
        border-radius: 0.25rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 28px !important;
        padding-left: 0 !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
    }
    .select2-container--default .select2-selection--multiple {
        min-height: 38px !important;
        padding: 4px 8px !important;
        border: 1px solid #ced4da !important;
        border-radius: 0.25rem;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__rendered {
        display: flex !important;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
        padding: 0 !important;
        margin: 0 !important;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #007bff !important;
        border: 1px solid #006fe6 !important;
        color: #ffffff !important;
        border-radius: 0.2rem !important;
        display: inline-flex !important;
        align-items: center;
        gap: 6px;
        padding: 2px 8px !important;
        margin: 0 !important;
        font-size: 0.875rem;
        line-height: 1.4;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        position: static !important;
        color: #ffffff !important;
        border-right: 0 !important;
        margin: 0 !important;
        padding: 0 2px 0 0 !important;
        font-weight: 700;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
        background: transparent !important;
        color: #ffe0e0 !important;
    }
    .select2-container--default .select2-selection--multiple .select2-search--inline {
        flex: 1 1 140px;
    }
    .select2-container--default .select2-selection--multiple .select2-search__field {
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
        margin: 0 !important;
        padding: 0 2px !important;
        height: 26px !important;
        line-height: 26px !important;
        width: 100% !important;
    }
    .required::after { content: " *"; color: red; }
</style>
@endpush

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Buat Nota Dinas</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active">Nota Dinas</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        @php
            $ndTanggalOtomatisOld = old('tanggal_otomatis_nd', $kuotaBackdate > 0 ? '' : 'ya');
        @endphp

        @if ($kuotaBackdate > 0)
        <div id="ndTanggalOtomatisChooser" class="card shadow-sm mb-3">
            <div class="card-header card-header-bumn">
                <h3 class="card-title mb-0">Pilihan Tanggal Nota Dinas</h3>
            </div>
            <div class="card-body">
                <div class="form-group row mb-0 align-items-center">
                    <b class="col-lg-4 required">Gunakan Tanggal Otomatis Sistem?</b>
                    <div class="col-lg-8 d-flex align-items-center flex-wrap">
                        <div class="form-check form-check-inline mr-3">
                            <input type="radio" id="ndTanggalOtomatisYa" name="tanggal_otomatis_nd" value="ya"
                                class="form-check-input" {{ $ndTanggalOtomatisOld === 'ya' ? 'checked' : '' }}>
                            <label class="form-check-label" for="ndTanggalOtomatisYa">Ya</label>
                        </div>
                        <div class="form-check form-check-inline mr-3">
                            <input type="radio" id="ndTanggalOtomatisTidak" name="tanggal_otomatis_nd" value="tidak"
                                class="form-check-input" {{ $ndTanggalOtomatisOld === 'tidak' ? 'checked' : '' }}>
                            <label class="form-check-label" for="ndTanggalOtomatisTidak">Tidak (Backdate)</label>
                        </div>
                        <span class="badge badge-info px-2 py-1">Sisa kuota: {{ $kuotaBackdate }}</span>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <a href="{{ url()->previous() }}" class="btn btn-secondary btn-sm">Kembali</a>
            </div>
        </div>
        @endif

        <div id="ndFormWrapper" {{ $kuotaBackdate > 0 && ! filled($ndTanggalOtomatisOld) ? 'style=display:none;' : '' }}>
        <div class="card">
            <div class="card-header card-header-bumn">
                <h3 class="card-title mb-0">Formulir Buat Nota Dinas</h3>
            </div>

            <form action="{{ route('rekam.naskah-dinas.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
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

                    <ul class="nav nav-tabs mb-4" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="tab-info-link" data-toggle="tab" href="#tab-info" role="tab">
                                Informasi Nota Dinas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-isi-link" data-toggle="tab" href="#tab-isi" role="tab">
                                Isi Nota Dinas
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{-- TAB 1: INFORMASI --}}
                        <div class="tab-pane fade show active" id="tab-info" role="tabpanel">
                            <div class="form-group row">
                                <label class="col-lg-3 col-form-label required">Nomor Nota Dinas</label>
                                <div class="col-lg-9">
                                    <input type="text" class="form-control" value="DRAFT" readonly>
                                    <small class="text-muted">Nomor nota dinas resmi diterbitkan saat finalisasi.</small>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-3 col-form-label required">Perihal</label>
                                <div class="col-lg-9">
                                    <input type="text" name="perihal" class="form-control" value="{{ old('perihal') }}" maxlength="500" required>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-3 col-form-label">Lampiran</label>
                                <div class="col-lg-9">
                                    <input type="text" name="jumlah_lampiran" class="form-control" value="{{ old('jumlah_lampiran') }}" maxlength="100" placeholder="Contoh: 2 Lembar">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-3 col-form-label">Tanggal</label>
                                <div class="col-lg-9">
                                    @if ($kuotaBackdate > 0)
                                        <input type="hidden" id="nd_is_backdate_input" name="is_backdate" value="{{ $ndTanggalOtomatisOld === 'tidak' ? '1' : '0' }}">
                                        <div id="nd_backdate_wrap" style="{{ $ndTanggalOtomatisOld === 'tidak' ? '' : 'display:none;' }}">
                                            <input type="date" id="nd_tanggal_dokumen" name="tanggal_dokumen" class="form-control" value="{{ old('tanggal_dokumen') }}" max="{{ now()->subDay()->toDateString() }}">
                                            <small class="text-muted">Pilih tanggal sebelum hari ini (memotong 1 kuota backdate Nota Dinas).</small>
                                        </div>
                                        <input type="text" id="nd_today_display" class="form-control" value="{{ now()->format('d/m/Y') }}" readonly style="{{ $ndTanggalOtomatisOld === 'tidak' ? 'display:none;' : '' }}">
                                    @else
                                        <input type="text" class="form-control" value="{{ now()->format('d/m/Y') }}" readonly>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-3 col-form-label required">Jenis Naskah</label>
                                <div class="col-lg-9">
                                    <select name="kodenaskah_id" id="nd_kodenaskah_id" class="form-control select2" data-placeholder="Cari jenis naskah..." required>
                                        <option value=""></option>
                                        @foreach ($kodeNaskahList as $kn)
                                            <option value="{{ $kn->id_kodenaskah }}" data-kode="{{ strtoupper((string) $kn->kode_naskah) }}" @selected((string) old('kodenaskah_id') === (string) $kn->id_kodenaskah)>
                                                {{ $kn->kode_naskah }} - {{ $kn->nama_kodenaskah }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-3 col-form-label required">Kode Klasifikasi Arsip</label>
                                <div class="col-lg-9">
                                    <select id="nd_kodearsip_id" class="form-control select2-single-inline" multiple data-placeholder="Cari kode arsip..." required>
                                        @foreach ($kodeArsipList as $ka)
                                            <option value="{{ $ka->id_kodearsip }}" @selected((string) old('kodearsip_id') === (string) $ka->id_kodearsip)>
                                                {{ $ka->kode_arsip }} - {{ $ka->nama_kodearsip }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="kodearsip_id" id="nd_kodearsip_id_hidden" value="{{ old('kodearsip_id') }}">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-3 col-form-label required">Sifat Nota Dinas</label>
                                <div class="col-lg-9">
                                    <select name="sifat" class="form-control select2" data-placeholder="Cari sifat..." required>
                                        <option value=""></option>
                                        @foreach ($sifatList as $sifatItem)
                                            <option value="{{ $sifatItem->nama_sifatagenda }}" @selected((string) old('sifat') === (string) $sifatItem->nama_sifatagenda)>
                                                {{ $sifatItem->nama_sifatagenda }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-3 col-form-label required">Kepada (Internal/Custom)</label>
                                <div class="col-lg-9">
                                    <select name="kepada_items[]" class="form-control select2-tags" multiple required data-placeholder="Cari jabatan/nama atau ketik manual lalu Enter...">
                                        <option value="broadcast:all">Seluruh Pegawai PT Sang Hyang Seri</option>
                                        @foreach ($assignmentCandidates as $assign)
                                            <option value="assignment:{{ $assign->id }}">
                                                {{ $assign->displayJabatanLabel() }} - {{ $assign->karyawan?->nama_karyawan }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">Pilih penerima internal atau ketik manual (pihak luar) lalu Enter.</small>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-3 col-form-label">Tembusan (Internal/Custom)</label>
                                <div class="col-lg-9">
                                    <select name="tembusan_items[]" class="form-control select2-tags" multiple data-placeholder="Cari jabatan/nama atau ketik manual...">
                                        @foreach ($assignmentCandidates as $assign)
                                            <option value="assignment:{{ $assign->id }}">
                                                {{ $assign->displayJabatanLabel() }} - {{ $assign->karyawan?->nama_karyawan }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">Tembusan hanya salinan informasi dan tidak menjadi penerima utama disposisi.</small>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-3 col-form-label required">Pemeriksa</label>
                                <div class="col-lg-9">
                                    <select name="pemeriksa_assignment_ids[]" class="form-control select2" multiple required data-placeholder="Pilih satu atau lebih pemeriksa">
                                        @foreach ($assignmentCandidates as $assign)
                                            <option value="{{ $assign->id }}">
                                                {{ $assign->displayJabatanLabel() }} - {{ $assign->karyawan?->nama_karyawan }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">Pilih minimal satu pemeriksa. Urutan pilihan mengikuti urutan pemeriksaan (Pemeriksa 1, 2, 3, ...).</small>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-3 col-form-label required">Penandatangan</label>
                                <div class="col-lg-9">
                                    <select id="nd_penandatangan" class="form-control select2-single-inline" multiple data-placeholder="Cari nama, jabatan, atau divisi..." required>
                                        @foreach ($assignmentCandidates as $assign)
                                            <option value="{{ $assign->id }}"
                                                data-nama="{{ $assign->karyawan?->nama_karyawan }}"
                                                data-jabatan="{{ $assign->displayJabatanLabel() }}"
                                                @selected((string) old('penandatangan_assignment_id') === (string) $assign->id)>
                                                {{ $assign->displayJabatanLabel() }} - {{ $assign->karyawan?->nama_karyawan }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="penandatangan_assignment_id" id="nd_penandatangan_hidden" value="{{ old('penandatangan_assignment_id') }}">
                                </div>
                            </div>
                        </div>

                        {{-- TAB 2: ISI --}}
                        <div class="tab-pane fade" id="tab-isi" role="tabpanel">
                            <div class="form-group">
                                <label class="required">Isi Nota Dinas</label>
                                <textarea name="isi_dokumen" id="editor_new1" class="form-control">{{ old('isi_dokumen') }}</textarea>
                            </div>

                            <div class="form-group row mt-3">
                                <label class="col-lg-2 col-form-label font-weight-bold">Lampiran</label>
                                <div class="col-lg-10">
                                    <input type="file" name="lampiran[]" class="form-control-file" multiple>
                                    <small class="text-muted">PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG. Maksimal 10MB per file.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-light border mt-4 mb-0">
                        <div class="font-weight-bold mb-1"><i class="fas fa-info-circle mr-1"></i> Catatan</div>
                        <ul class="mb-1 pl-3 small">
                            <li>Field bertanda <span class="text-danger">*</span> wajib diisi</li>
                        </ul>
                        <div class="small"><span class="badge badge-info">DRAFT</span> Nota Dinas disimpan sementara dan masih bisa diedit</div>
                        <div class="small mt-1"><span class="badge badge-success">KIRIM</span> Nota Dinas dikirim ke Pemeriksa dan masih dapat diubah selama belum ditandatangani.</div>
                    </div>
                </div>

                <div class="card-footer bg-white text-right">
                    <button type="submit" name="action" value="draft" class="btn btn-info">Draft</button>
                    <button type="submit" name="action" value="kirim" class="btn btn-success">Kirim</button>
                </div>
            </form>
        </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('assets/tinymce_8.3.1/tinymce/tinymce.min.js') }}"></script>
@include('partials.tinymce-surat-resmi', [
    'tinymceSelector' => '#editor_new1',
    'tinymceDisableDefaultTypography' => true,
    'tinymceLineHeight' => '1.4',
    'tinymcePreserveSuratSpacing' => true,
])
<script>
$(function () {
    $('.select2').each(function () {
        $(this).select2({
            width: '100%',
            dropdownParent: $(this).parent(),
        });
    });
    $('.select2-tags').each(function () {
        $(this).select2({
            width: '100%',
            tags: true,
            dropdownParent: $(this).parent(),
        });
    });
    $('.select2-single-inline').each(function () {
        $(this).select2({
            width: '100%',
            maximumSelectionLength: 1,
            dropdownParent: $(this).parent(),
        });
    });
    $('#nd_kodearsip_id').on('change', function () {
        const val = $(this).val();
        $('#nd_kodearsip_id_hidden').val(Array.isArray(val) ? (val[0] || '') : (val || ''));
    });
    $('#nd_penandatangan').on('change', function () {
        const val = $(this).val();
        $('#nd_penandatangan_hidden').val(Array.isArray(val) ? (val[0] || '') : (val || ''));
    });

    $('input[name="tanggal_otomatis_nd"]').on('change', function () {
        const isBackdate = this.value === 'tidak';
        $('#ndFormWrapper').show();
        $('#nd_is_backdate_input').val(isBackdate ? '1' : '0');
        $('#nd_backdate_wrap').toggle(isBackdate);
        $('#nd_today_display').toggle(!isBackdate);
        if (isBackdate) {
            $('#nd_tanggal_dokumen').prop('required', true);
        } else {
            $('#nd_tanggal_dokumen').prop('required', false).val('');
        }
    });

    function buildBastTemplate() {
        const $ttd = $('#nd_penandatangan option:selected');
        const nama = $ttd.data('nama') || '................................';
        const jabatan = $ttd.data('jabatan') || '................................';
        return `<p>Pada hari ini, tanggal ..... bulan ..... tahun ....., yang bertanda tangan di bawah ini:</p>
<table>
  <tr><td style="width:24px;">I.</td><td style="width:110px;">Nama</td><td>: ${nama}</td></tr>
  <tr><td></td><td>Jabatan</td><td>: ${jabatan}</td></tr>
  <tr><td></td><td>Perusahaan</td><td>: PT. Sang Hyang Seri (Persero)</td></tr>
  <tr><td></td><td>Alamat</td><td>: Jakarta</td></tr>
</table>
<p>Dalam hal ini bertindak untuk dan atas nama PT. Sang Hyang Seri (Persero), selanjutnya disebut <strong>PIHAK PERTAMA</strong>.</p>
<table>
  <tr><td style="width:24px;">II.</td><td style="width:110px;">Nama</td><td>: ................................</td></tr>
  <tr><td></td><td>Jabatan</td><td>: ................................</td></tr>
  <tr><td></td><td>Perusahaan</td><td>: ................................</td></tr>
  <tr><td></td><td>Alamat</td><td>: ................................</td></tr>
</table>
<p>Dalam hal ini bertindak untuk dan atas nama ................................, selanjutnya disebut <strong>PIHAK KEDUA</strong>.</p>
<p>PIHAK PERTAMA dan PIHAK KEDUA secara bersama-sama disebut <strong>PARA PIHAK</strong>.</p>
<p style="text-align:center;"><strong>Pasal 1<br>Pokok Serah Terima</strong></p>
<p>PIHAK KEDUA telah menyelesaikan pekerjaan dan menyerahkan hasil pekerjaan tersebut kepada PIHAK PERTAMA dengan rincian sebagai berikut:</p>
<table border="1" style="width:100%; border-collapse:collapse;">
  <thead><tr><th>No</th><th>Uraian Pekerjaan</th><th>Lokasi</th><th>Volume</th><th>Keterangan</th></tr></thead>
  <tbody><tr><td>1</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td></tr></tbody>
</table>
<p style="text-align:center;"><strong>Pasal 2<br>Kondisi Hasil Pekerjaan</strong></p>
<p>Pada saat serah terima, PARA PIHAK telah bersama-sama memeriksa hasil pekerjaan dan menyatakan bahwa pekerjaan tersebut telah selesai, dalam kondisi baik, dan berfungsi sebagaimana mestinya.</p>
<p style="text-align:center;"><strong>Pasal 3<br>Penutup</strong></p>
<p>Demikian Berita Acara Serah Terima Pekerjaan ini dibuat dalam rangkap 2 (dua), masing-masing mempunyai kekuatan hukum yang sama, dan ditandatangani oleh PARA PIHAK pada tanggal tersebut di atas.</p>`;
    }

    $('#nd_kodenaskah_id').on('change', function () {
        const kode = String($(this).find('option:selected').data('kode') || '').toUpperCase();
        if (kode === 'BAST' || kode === 'BA') {
            const editor = window.tinymce ? tinymce.get('editor_new1') : null;
            if (editor && editor.getContent({ format: 'text' }).trim() === '') {
                editor.setContent(buildBastTemplate());
            } else if (!editor && $('#editor_new1').val().trim() === '') {
                $('#editor_new1').val(buildBastTemplate());
            }
        }
    });
});
</script>
@endpush
