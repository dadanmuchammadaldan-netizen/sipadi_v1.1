@extends('layouts.app')

@section('title', 'Tambah Assignment Jabatan')

@push('styles')
    <style>
        .assignment-create-page {
            max-width: 1280px;
        }

        .assignment-info-alert,
        .assignment-create-panel {
            border: 1px solid #dfe6f0;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .05);
        }

        .assignment-info-alert {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            color: #1f2937;
        }

        .assignment-info-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 2px solid #0d6efd;
            color: #0d6efd;
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
        }

        .assignment-create-panel {
            margin-bottom: 1.25rem;
            overflow: hidden;
        }

        .assignment-create-header {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: 1rem 1.25rem;
            color: #0d6efd;
            border-bottom: 1px solid #dfe6f0;
            font-weight: 800;
            font-size: 1rem;
        }

        .assignment-create-body {
            padding: 1.25rem;
        }

        .assignment-create-panel label {
            color: #1f2937;
            font-weight: 700;
            font-size: .875rem;
        }

        .assignment-create-panel .form-control {
            min-height: 42px;
        }

        .active-without-end {
            display: flex;
            align-items: center;
            gap: .5rem;
            color: #1f2937;
            cursor: pointer;
        }

        .active-without-end input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .soft-empty-state {
            border: 1px solid #d6e8ff;
            border-radius: 8px;
            background: #f3f9ff;
            color: #42628d;
            padding: 1rem 1.25rem;
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .soft-empty-state i {
            color: #0d6efd;
            font-size: 1.2rem;
        }

        .sk-upload-zone {
            position: relative;
            border: 1.5px dashed #83b6ff;
            border-radius: 8px;
            background: #fbfdff;
            min-height: 85px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: #1f2937;
            padding: 1rem;
            cursor: pointer;
        }

        .sk-upload-zone.is-dragover {
            border-color: #0d6efd;
            background: #f1f7ff;
        }

        .sk-upload-zone input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
        }

        .sk-upload-zone i {
            display: block;
            color: #0d6efd;
            font-size: 2rem;
            margin-bottom: .25rem;
        }

        .sk-upload-zone a {
            color: #0d6efd;
            font-weight: 700;
        }

        .sk-upload-note {
            color: #64748b;
            font-size: .85rem;
        }

        .sk-upload-filename {
            color: #0f5132;
            font-size: .875rem;
            font-weight: 700;
            margin-top: .35rem;
        }

        .sticky-holder-card {
            position: sticky;
            top: 1rem;
            z-index: 10;
        }

        @media (max-width: 767.98px) {
            .assignment-create-body,
            .assignment-info-alert {
                padding: 1rem;
            }
        }
    </style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid assignment-create-page">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Tambah Assignment Jabatan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.manage') }}">Kelola Master Data</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.jabatan-assignment.index') }}">Assignment Jabatan</a></li>
                        <li class="breadcrumb-item active">Tambah</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid assignment-create-page">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <strong>Assignment belum disimpan.</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="assignment-info-alert">
                <span class="assignment-info-icon">
                    <i class="fas fa-info"></i>
                </span>
                <span>Buat assignment jabatan baru untuk mendefinisikan penugasan definitif atau Plh/Plt pada seorang karyawan.</span>
            </div>

            <form action="{{ $storeUrl }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="row">
                    {{-- KOLOM KIRI (7): FORM INPUT PENUGASAN --}}
                    <div class="col-lg-7">
                        {{-- Panel 1: Data Penugasan --}}
                        <div class="assignment-create-panel">
                            <div class="assignment-create-header">
                                <i class="fas fa-user-tag"></i>
                                <span>Informasi Penugasan</span>
                            </div>
                            <div class="assignment-create-body">
                                {{-- Karyawan --}}
                                <div class="form-group mb-3">
                                    <label for="karyawan_id">Pegawai / Karyawan <span class="text-danger">*</span></label>
                                    @if ($contextKaryawan)
                                        <input type="hidden" name="karyawan_id" value="{{ $contextKaryawan->id_karyawan }}">
                                        <div class="p-3 border rounded bg-light d-flex align-items-center justify-content-between flex-wrap" style="border-left: 4px solid #007bff !important; gap: 10px;">
                                            <div>
                                                <div class="font-weight-bold text-dark" style="font-size: 1.05rem;">
                                                    {{ $contextKaryawan->nama_karyawan }}
                                                </div>
                                                <small class="text-muted">
                                                    <i class="fas fa-id-card mr-1 text-primary"></i>NIK: <strong>{{ $contextKaryawan->nik ?: '-' }}</strong>
                                                    &bull; ID: #{{ $contextKaryawan->id_karyawan }}
                                                </small>
                                            </div>
                                            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                                <span class="badge badge-light border text-muted px-2 py-1">
                                                    <i class="fas fa-lock mr-1 text-warning"></i>Terkunci dari Profil
                                                </span>
                                                <a href="{{ route('superadmin.jabatan-assignment.create') }}" class="btn btn-outline-secondary btn-xs" title="Pilih Karyawan Lain">
                                                    <i class="fas fa-exchange-alt mr-1"></i>Pilih Karyawan Lain
                                                </a>
                                            </div>
                                        </div>
                                    @else
                                        <select name="karyawan_id" id="karyawan_id" class="form-control select2 @error('karyawan_id') is-invalid @enderror" required>
                                            <option value="">Pilih karyawan</option>
                                            @foreach ($karyawans as $karyawan)
                                                <option value="{{ $karyawan->id_karyawan }}" @selected((string) old('karyawan_id', $selectedKaryawanId ?? '') === (string) $karyawan->id_karyawan)>
                                                    {{ $karyawan->nama_karyawan }} (NIK: {{ $karyawan->nik ?: '-' }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('karyawan_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                {{-- Jabatan --}}
                                <div class="form-group mb-3">
                                    <label for="jabatan_id">Jabatan Ditugaskan <span class="text-danger">*</span></label>
                                    <select name="jabatan_id" id="jabatan_id" class="form-control select2 @error('jabatan_id') is-invalid @enderror" required>
                                        <option value="">Pilih jabatan</option>
                                        @foreach ($jabatans as $jabatan)
                                            <option value="{{ $jabatan->id_jabatan }}" @selected((string) old('jabatan_id') === (string) $jabatan->id_jabatan)>
                                                {{ $jabatan->nama_jabatan }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('jabatan_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="assignment_type_id">Jenis Assignment <span class="text-danger">*</span></label>
                                            <select name="assignment_type_id" id="assignment_type_id" class="form-control @error('assignment_type_id') is-invalid @enderror" required>
                                                <option value="">Pilih jenis</option>
                                                @foreach ($assignmentTypes as $assignmentType)
                                                    <option value="{{ $assignmentType->id_assignment_type }}" @selected((string) old('assignment_type_id') === (string) $assignmentType->id_assignment_type)>
                                                        {{ $assignmentType->display_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('assignment_type_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label>Status Assignment</label>
                                            <input type="text" class="form-control bg-light" value="Aktif" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-2">
                                            <label for="mulai_at">Mulai Penugasan <span class="text-danger">*</span></label>
                                            <input type="datetime-local" name="mulai_at" id="mulai_at" class="form-control @error('mulai_at') is-invalid @enderror" value="{{ old('mulai_at') }}">
                                            @error('mulai_at')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group mb-2">
                                            <label for="selesai_at">Berakhir Penugasan</label>
                                            <input type="datetime-local" name="selesai_at" id="selesai_at" class="form-control @error('selesai_at') is-invalid @enderror" value="{{ old('selesai_at') }}">
                                            @error('selesai_at')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group mb-0">
                                    <label class="active-without-end mt-1 mb-0">
                                        <input type="checkbox" id="without_end_date" value="1">
                                        <span class="small font-weight-bold text-muted">Masih aktif / Tanpa batas tanggal berakhir</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        {{-- Panel 2: Arsip SK Penugasan --}}
                        <div class="assignment-create-panel">
                            <div class="assignment-create-header">
                                <i class="far fa-file-alt"></i>
                                <span>Dokumen SK Penugasan</span>
                            </div>
                            <div class="assignment-create-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="nomor_sk">Nomor SK</label>
                                            <input type="text" name="nomor_sk" id="nomor_sk" class="form-control @error('nomor_sk') is-invalid @enderror" value="{{ old('nomor_sk') }}" placeholder="Contoh: SK/DIR/2026/001">
                                            @error('nomor_sk')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="tanggal_sk">Tanggal SK Terbit</label>
                                            <input type="date" name="tanggal_sk" id="tanggal_sk" class="form-control @error('tanggal_sk') is-invalid @enderror" value="{{ old('tanggal_sk') }}">
                                            @error('tanggal_sk')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="jenis_sk">Jenis / Keterangan SK</label>
                                    <textarea name="jenis_sk" id="jenis_sk" rows="2" class="form-control @error('jenis_sk') is-invalid @enderror" placeholder="Isi sesuai keterangan pada dokumen SK">{{ old('jenis_sk') }}</textarea>
                                    @error('jenis_sk')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <input type="hidden" name="document_path" value="{{ old('document_path') }}">

                                <div class="form-group mb-0">
                                    <label class="d-block">Upload Berkas SK (PDF)</label>
                                    <div class="sk-upload-zone">
                                        <input type="file" name="sk_file" id="sk_file" accept="application/pdf,.pdf">
                                        <div>
                                            <i class="fas fa-cloud-upload-alt"></i>
                                            <div>Seret file ke sini atau <a href="javascript:void(0)">klik untuk upload</a></div>
                                            <div class="sk-upload-note">Maks. 30 MB, format PDF</div>
                                            <div id="sk_file_name" class="sk-upload-filename"></div>
                                        </div>
                                    </div>
                                    @error('sk_file')
                                        <div class="text-danger mt-2 small font-weight-bold">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="d-flex align-items-center mb-4" style="gap: 10px;">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="far fa-save mr-1"></i> Simpan Penugasan
                            </button>
                            @php
                                $cancelUrl = $returnContext === 'edit_karyawan' && $contextKaryawan
                                    ? route('superadmin.karyawan.edit', $contextKaryawan->id_karyawan)
                                    : ($returnContext === 'show_karyawan' && $contextKaryawan
                                        ? route('superadmin.karyawan.show', $contextKaryawan->id_karyawan)
                                        : route('superadmin.jabatan-assignment.index'));
                            @endphp
                            <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">
                                <i class="far fa-times-circle mr-1"></i> Batal
                            </a>
                        </div>
                    </div>

                    {{-- KOLOM KANAN (5): PEMEGANG KURSI SAAT INI --}}
                    <div class="col-lg-5">
                        <div class="assignment-create-panel sticky-holder-card">
                            <div class="assignment-create-header bg-light">
                                <i class="fas fa-chair text-primary"></i>
                                <span>Pemegang Kursi Saat Ini</span>
                            </div>
                            <div class="assignment-create-body">
                                <div id="current-holder-message" class="soft-empty-state">
                                    <i class="fas fa-info-circle"></i>
                                    <span>Pilih jabatan di sebelah kiri untuk melihat pejabat yang sedang menduduki kursi ini.</span>
                                </div>
                                <div id="current-holder-table-wrap" class="table-responsive d-none">
                                    <table class="table table-sm table-bordered table-striped mb-0">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>Pejabat Aktif</th>
                                                <th style="width: 100px;" class="text-center">Jenis</th>
                                                <th style="width: 120px;">Masa Berlaku</th>
                                            </tr>
                                        </thead>
                                        <tbody id="current-holder-table"></tbody>
                                    </table>
                                </div>

                                <div class="alert alert-light border mt-3 mb-0 small text-muted">
                                    <i class="fas fa-shield-alt text-info mr-1"></i>
                                    <strong>Petunjuk:</strong> Informasi ini membantu Anda memantau apakah kursi jabatan yang dipilih telah memiliki pemegang definitif atau Plh aktif agar tidak terjadi tumpang tindih.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('.select2').select2({
                width: '100%'
            });

            const holderMessage = $('#current-holder-message');
            const holderTableWrap = $('#current-holder-table-wrap');
            const holderTable = $('#current-holder-table');

            function loadCurrentHolders() {
                const jabatanId = $('#jabatan_id').val();
                holderTable.empty();
                holderTableWrap.addClass('d-none');

                if (!jabatanId) {
                    holderMessage.removeClass('d-none').find('span').text('Pilih jabatan di sebelah kiri untuk melihat pejabat yang sedang menduduki kursi ini.');
                    return;
                }

                holderMessage.removeClass('d-none').find('span').text('Memuat pemegang jabatan saat ini...');
                $.getJSON('{{ route('superadmin.jabatan-assignment.current-holders') }}', { jabatan_id: jabatanId })
                    .done(function(response) {
                        const holders = response.holders || [];
                        if (!holders.length) {
                            holderMessage.find('span').text('Jabatan ini belum memiliki pemegang aktif.');
                            return;
                        }

                        holders.forEach(function(holder) {
                            const statusBadge = holder.status === 'Aktif'
                                ? '<span class="badge badge-success ml-1">Aktif</span>'
                                : '<span class="badge badge-secondary ml-1">' + $('<div>').text(holder.status).html() + '</span>';

                            holderTable.append(
                                '<tr>' +
                                    '<td>' +
                                        '<div class="font-weight-bold text-dark">' + $('<div>').text(holder.nama).html() + '</div>' +
                                        statusBadge +
                                    '</td>' +
                                    '<td class="text-center">' +
                                        '<span class="badge badge-info">' + $('<div>').text(holder.jenis).html() + '</span>' +
                                    '</td>' +
                                    '<td>' +
                                        '<div class="small">' + $('<div>').text(holder.mulai).html() + '</div>' +
                                        '<div class="small text-muted">s/d ' + $('<div>').text(holder.selesai).html() + '</div>' +
                                    '</td>' +
                                '</tr>'
                            );
                        });
                        holderMessage.addClass('d-none');
                        holderTableWrap.removeClass('d-none');
                    })
                    .fail(function() {
                        holderMessage.find('span').text('Informasi pemegang jabatan tidak dapat dimuat.');
                    });
            }

            $('#jabatan_id').on('change', loadCurrentHolders);
            loadCurrentHolders();

            $('#without_end_date').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#selesai_at').val('').prop('disabled', true);
                    return;
                }

                $('#selesai_at').prop('disabled', false);
            });

            const uploadZone = $('.sk-upload-zone');
            const uploadInput = $('#sk_file');
            const uploadFilename = $('#sk_file_name');

            uploadInput.on('change', function() {
                const fileName = this.files && this.files.length ? this.files[0].name : '';
                uploadFilename.text(fileName ? 'File dipilih: ' + fileName : '');
            });

            uploadZone.on('dragenter dragover', function(event) {
                event.preventDefault();
                event.stopPropagation();
                uploadZone.addClass('is-dragover');
            });

            uploadZone.on('dragleave dragend', function(event) {
                event.preventDefault();
                event.stopPropagation();
                uploadZone.removeClass('is-dragover');
            });

            uploadZone.on('drop', function(event) {
                event.preventDefault();
                event.stopPropagation();
                uploadZone.removeClass('is-dragover');

                const files = event.originalEvent.dataTransfer.files;

                if (!files || !files.length) {
                    return;
                }

                const droppedFile = files[0];

                if (droppedFile.type !== 'application/pdf' && !droppedFile.name.toLowerCase().endsWith('.pdf')) {
                    uploadFilename
                        .removeClass('text-success')
                        .addClass('text-danger')
                        .text('File harus berformat PDF.');
                    uploadInput.val('');
                    return;
                }

                const transfer = new DataTransfer();
                transfer.items.add(droppedFile);
                uploadInput[0].files = transfer.files;
                uploadFilename
                    .removeClass('text-danger')
                    .addClass('text-success')
                    .text('File dipilih: ' + droppedFile.name);
            });
        });
    </script>
@endpush
