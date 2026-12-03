@push('styles')
    <style>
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

        .lampiran-total-badge {
            display: inline-flex;
            align-items: center;
            margin-top: 0.6rem;
            padding: 0.4rem 0.7rem;
            border-radius: 999px;
            background: #fff3cd;
            color: #a15c00;
            font-size: 0.85rem;
            font-weight: 600;
            line-height: 1.35;
        }

        .lampiran-total-badge.is-danger {
            background: #f8d7da;
            color: #842029;
        }

        .lampiran-file-name-link {
            display: inline;
            color: #0d6efd;
            font-weight: 500;
            text-decoration: none;
        }

        .lampiran-file-name-link:hover,
        .lampiran-file-name-link:focus {
            color: #0a58ca;
            text-decoration: underline;
        }
    </style>
@endpush

@php
    $currentUserId = (int) (auth()->user()->id_karyawan ?? 0);
    $isPemeriksaViewer = (int) ($surat->pemeriksa_id ?? 0) === $currentUserId
        || collect($surat->pemeriksaRelasi ?? [])->contains(
            static fn ($row): bool => (int) ($row->karyawan_id ?? 0) === $currentUserId
        );
    $canDeleteLampiran = (bool) (($canDeleteLampiran ?? ($canShowDeleteActions ?? false))
        && ! ($isSekretarisPendampingView ?? false)
        && ! $isPemeriksaViewer);
    $suratKeluarLampiranInitialFiles = $surat->lampiranFile->values()->map(function ($file) use ($surat) {
        return [
            'id' => $file->id,
            'nama_file' => $file->nama_file ?? basename((string) $file->path_file),
            'ukuran_file' => (int) ($file->ukuran_file ?? 0),
            'preview_url' => route('kotakproses.suratkeluar.lampiran.preview', [$surat->id_surat_keluar, $file->id]),
            'destroy_url' => route('kotakproses.suratkeluar.lampiran.destroy', [$surat->id_surat_keluar, $file->id]),
        ];
    })->all();
@endphp

<div class="modal fade" id="modalLampiranJumlahSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalLampiranJumlahSuratKeluarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <form action="{{ route('kotakproses.suratkeluar.updateLampiranJumlah', $surat->id_surat_keluar) }}"
                method="POST"
                onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menyimpan...'; } }, 10); }">
                @csrf
                @method('PUT')

                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalLampiranJumlahSuratKeluarLabel">
                        <i class="fas fa-paperclip text-primary mr-1"></i> Ubah Jumlah Lampiran
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark mb-2">Jumlah Lampiran</label>
                        <input type="text" name="lampiran" class="form-control"
                            value="{{ old('lampiran', $surat->lampiran ?? '') }}" placeholder="Contoh: 2 Lembar atau 1 Berkas">
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle mr-1"></i> Isi teks keterangan jumlah lampiran surat (misal: 1 Berkas).
                        </small>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Simpan Lampiran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalLampiranFileSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalLampiranFileSuratKeluarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <form id="formLampiranFileSuratKeluar"
                action="{{ route('kotakproses.suratkeluar.lampiran.store', $surat->id_surat_keluar) }}"
                method="POST" enctype="multipart/form-data">
                @csrf

                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalLampiranFileSuratKeluarLabel">
                        <i class="fas fa-file-upload text-primary mr-1"></i> Ubah File Lampiran
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-3">

                    <div class="form-group">
                        <label>File Lampiran</label>
                        <div class="lampiran-file-picker">
                            <input type="file" name="lampiran_file[]" id="modal_lampiran_file_input"
                                class="form-control-file lampiran-file-input" multiple
                                accept="{{ \App\Support\SuratKeluarLampiranUpload::acceptAttribute() }}">
                            <label for="modal_lampiran_file_input"
                                class="btn btn-outline-secondary btn-sm lampiran-file-button mb-0">
                                Choose Files
                            </label>
                            <div id="modal_lampiran_file_preview" class="lampiran-file-names">Belum ada file dipilih</div>
                            <div id="modal_lampiran_file_total" class="lampiran-file-total d-none"></div>
                        </div>
                        <small class="form-text text-muted">
                            {{ \App\Support\SuratKeluarLampiranUpload::allowedFormatsText() }}
                        </small>
                        <small class="form-text text-muted">
                            Maksimal {{ \App\Support\SuratKeluarLampiranUpload::maxPerFileText() }} per file. Total maksimal {{ \App\Support\SuratKeluarLampiranUpload::totalMaxText() }}.
                        </small>
                        <small class="form-text text-muted">
                            Upload file lampiran baru sesuai kebutuhan. File yang diunggah akan ditambahkan ke daftar lampiran saat ini.
                        </small>
                        <div id="modal_lampiran_combined_total" class="lampiran-total-badge d-none"></div>
                    </div>

                    <hr>

                    <div class="form-group mb-0">
                        <label>Lampiran Saat Ini</label>

                        <div id="suratkeluarLampiranCurrentList">
                            @if ($surat->lampiranFile->isEmpty())
                                <p class="text-muted mb-0">Belum ada file lampiran.</p>
                            @else
                                <ul class="list-unstyled mb-0">
                                    @foreach ($surat->lampiranFile as $file)
                                        <li class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                            <div class="pr-3">
                                                {{ $loop->iteration }}.
                                                <a href="{{ route('kotakproses.suratkeluar.lampiran.preview', [$surat->id_surat_keluar, $file->id]) }}">
                                                    {{ $file->nama_file ?? basename((string) $file->path_file) }}
                                                </a>
                                                <span class="text-muted small">({{ number_format(((int) ($file->ukuran_file ?? 0)) / 1048576, 2) }} MB)</span>
                                            </div>
                                            @if ($canDeleteLampiran)
                                                <button
                                                    type="button"
                                                    class="btn btn-danger btn-sm js-open-hapus-lampiran-suratkeluar"
                                                    data-toggle="modal"
                                                    data-target="#modalKonfirmasiHapusLampiranSuratKeluar"
                                                    data-action="{{ route('kotakproses.suratkeluar.lampiran.destroy', [$surat->id_surat_keluar, $file->id]) }}"
                                                    data-filename="{{ $file->nama_file ?? basename((string) $file->path_file) }}">
                                                    Hapus
                                                </button>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                        <small id="suratkeluarLampiranCurrentSummary" class="form-text text-muted mt-2"></small>
                    </div>
                </div>

                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold" id="btn_upload_lampiran_suratkeluar">
                        <i class="fas fa-save mr-1"></i> Simpan Lampiran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalKonfirmasiHapusLampiranSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalKonfirmasiHapusLampiranSuratKeluarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST" id="formKonfirmasiHapusLampiranSuratKeluar"
                onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menghapus...'; } }, 10); }">
                @csrf
                @method('DELETE')
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold" id="modalKonfirmasiHapusLampiranSuratKeluarLabel">
                        <i class="fas fa-trash-alt mr-1"></i> Konfirmasi Hapus Lampiran
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p class="mb-0">
                        Apakah Anda yakin ingin menghapus file lampiran
                        <strong id="namaFileKonfirmasiHapusLampiranSuratKeluar">ini</strong>?
                    </p>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold">
                        <i class="fas fa-trash-alt mr-1"></i> Ya, Hapus Lampiran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="suratKeluarLampiranAlertModal" tabindex="-1" role="dialog" aria-labelledby="suratKeluarLampiranAlertModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning">
                <h5 class="modal-title font-weight-bold text-dark" id="suratKeluarLampiranAlertModalTitle">
                    <i class="fas fa-exclamation-triangle mr-1"></i> Peringatan
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="d-flex align-items-start">
                    <div class="mr-3 text-warning" style="font-size: 2rem; line-height: 1;">
                        <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                    </div>
                    <div id="suratKeluarLampiranAlertModalMessage" class="flex-grow-1">-</div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-primary px-4 font-weight-bold" data-dismiss="modal">Mengerti</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        $(function() {
            const $lampiranModal = $('#modalLampiranFileSuratKeluar');
            const $lampiranForm = $('#formLampiranFileSuratKeluar');
            const $hapusLampiranModal = $('#modalKonfirmasiHapusLampiranSuratKeluar');
            const $hapusLampiranForm = $('#formKonfirmasiHapusLampiranSuratKeluar');
            const $hapusLampiranName = $('#namaFileKonfirmasiHapusLampiranSuratKeluar');
            const $ajaxFlashContainer = $('#suratkeluarAjaxFlashContainer');
            const $lampiranDetailList = $('#suratkeluarLampiranListDetail');
            const $lampiranCurrentList = $('#suratkeluarLampiranCurrentList');
            const $lampiranCurrentSummary = $('#suratkeluarLampiranCurrentSummary');
            const lampiranInput = document.getElementById('modal_lampiran_file_input');
            const lampiranPreview = document.getElementById('modal_lampiran_file_preview');
            const lampiranTotal = document.getElementById('modal_lampiran_file_total');
            const lampiranCombinedTotal = document.getElementById('modal_lampiran_combined_total');
            const uploadButton = document.getElementById('btn_upload_lampiran_suratkeluar');
            const maxLampiranSize = 30 * 1024 * 1024;
            const maxLampiranTotalSize = 100 * 1024 * 1024;
            const canDeleteLampiran = @json($canDeleteLampiran);
            let lampiranPreviewUrls = [];
            let selectedLampiranFiles = [];
            let existingLampiranFiles = @json($suratKeluarLampiranInitialFiles);

            function escapeHtml(value) {
                return $('<div>').text(value == null ? '' : String(value)).html();
            }

            function showAjaxFlash(type, message) {
                const alertClassMap = {
                    success: 'alert-success',
                    warning: 'alert-warning',
                    error: 'alert-danger',
                    info: 'alert-info',
                };
                const alertClass = alertClassMap[type] || alertClassMap.info;
                const $target = $ajaxFlashContainer.length ? $ajaxFlashContainer : $('.content-wrapper');
                const $alert = $(
                    '<div class="alert ' + alertClass + ' alert-dismissible fade show" role="alert">' +
                    $('<div>').text(message).html() +
                    '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
                    '<span aria-hidden="true">&times;</span>' +
                    '</button>' +
                    '</div>'
                );

                $target.first().prepend($alert);

                window.setTimeout(function() {
                    if ($alert.alert) {
                        $alert.alert('close');
                    } else {
                        $alert.remove();
                    }
                }, 5000);
            }

            function syncLampiranEmptyState() {
                if ($lampiranDetailList.length && $lampiranDetailList.find('.suratkeluar-lampiran-item').length === 0) {
                    $lampiranDetailList.html('<span class="text-muted">-</span>');
                }

                if ($lampiranCurrentList.length && $lampiranCurrentList.find('li').length === 0) {
                    $lampiranCurrentList.html('<p class="text-muted mb-0">Belum ada file lampiran.</p>');
                }
            }

            function removeDeletedLampiranRows(action) {
                existingLampiranFiles = existingLampiranFiles.filter(function(file) {
                    return file.destroy_url !== action;
                });

                renderLampiranLists(existingLampiranFiles);
                renderLampiranSummary();
            }

            function renderLampiranLists(files) {
                if (!Array.isArray(files) || files.length === 0) {
                    if ($lampiranCurrentList.length) {
                        $lampiranCurrentList.html('<p class="text-muted mb-0">Belum ada file lampiran.</p>');
                    }

                    if ($lampiranDetailList.length) {
                        $lampiranDetailList.html('<span class="text-muted">-</span>');
                    }

                    return;
                }

                if ($lampiranCurrentList.length) {
                    const currentListHtml = files.map(function(file, index) {
                        const deleteButtonHtml = canDeleteLampiran
                            ? '<button type="button" class="btn btn-danger btn-sm js-open-hapus-lampiran-suratkeluar" ' +
                                'data-toggle="modal" ' +
                                'data-target="#modalKonfirmasiHapusLampiranSuratKeluar" ' +
                                'data-action="' + escapeHtml(file.destroy_url) + '" ' +
                                'data-filename="' + escapeHtml(file.nama_file) + '">' +
                                'Hapus' +
                                '</button>'
                            : '';

                        return '' +
                            '<li class="d-flex justify-content-between align-items-center py-2 border-bottom">' +
                            '<div class="pr-3">' + (index + 1) + '. ' +
                            '<a href="' + escapeHtml(file.preview_url) + '" target="_blank">' +
                            escapeHtml(file.nama_file) +
                            '</a> ' +
                            '<span class="text-muted small">(' + formatBytes(file.ukuran_file || 0) + ')</span>' +
                            '</div>' +
                            deleteButtonHtml +
                            '</li>';
                    }).join('');

                    $lampiranCurrentList.html('<ul class="list-unstyled mb-0">' + currentListHtml + '</ul>');
                }

                if ($lampiranDetailList.length) {
                    const detailListHtml = files.map(function(file, index) {
                        const deleteButtonHtml = canDeleteLampiran
                            ? '<button type="button" class="btn btn-outline-danger btn-sm js-open-hapus-lampiran-suratkeluar" ' +
                                'data-toggle="modal" ' +
                                'data-target="#modalKonfirmasiHapusLampiranSuratKeluar" ' +
                                'data-action="' + escapeHtml(file.destroy_url) + '" ' +
                                'data-filename="' + escapeHtml(file.nama_file) + '" ' +
                                'title="Hapus file">' +
                                '<i class="fas fa-trash"></i>' +
                                '</button>'
                            : '';

                        return '' +
                            '<div class="suratkeluar-lampiran-item">' +
                            '<a href="' + escapeHtml(file.preview_url) + '" target="_blank" class="suratkeluar-lampiran-link" title="Lihat file lampiran">' +
                            '<i class="fas fa-paperclip"></i>' +
                            '<span class="suratkeluar-lampiran-link-name">' + (index + 1) + '. ' + escapeHtml(file.nama_file) + ' <span class="text-muted small">(' + formatBytes(file.ukuran_file || 0) + ')</span></span>' +
                            '</a>' +
                            '<div class="suratkeluar-lampiran-actions">' +
                            '<a href="' + escapeHtml(file.preview_url) + '" target="_blank" class="btn btn-outline-primary btn-sm" title="Buka dokumen">' +
                                '<i class="fas fa-file-alt"></i>' +
                            '</a>' +
                            deleteButtonHtml +
                            '</div>' +
                            '</div>';
                    }).join('');

                    $lampiranDetailList.html(detailListHtml);
                }

                syncLampiranEmptyState();
            }

            function calculateExistingLampiranSize() {
                return existingLampiranFiles.reduce(function(total, file) {
                    return total + Number(file.ukuran_file || 0);
                }, 0);
            }

            function clearLampiranPreviewUrls() {
                lampiranPreviewUrls.forEach(function(url) {
                    URL.revokeObjectURL(url);
                });

                lampiranPreviewUrls = [];
            }

            function calculateTotalLampiranSize(files) {
                return files.reduce(function(total, file) {
                    return total + (file ? file.size : 0);
                }, 0);
            }

            function formatBytes(bytes) {
                const normalizedBytes = Number(bytes || 0);

                if (normalizedBytes >= 1024 * 1024) {
                    const sizeInMb = normalizedBytes / (1024 * 1024);

                    if (Number.isInteger(sizeInMb)) {
                        return String(sizeInMb) + ' MB';
                    }

                    return sizeInMb.toFixed(2).replace(/\.?0+$/, '') + ' MB';
                }

                const sizeInKb = normalizedBytes / 1024;

                if (Number.isInteger(sizeInKb)) {
                    return String(sizeInKb) + ' KB';
                }

                return sizeInKb.toFixed(2).replace(/\.?0+$/, '') + ' KB';
            }

            function setUploadDisabled(disabled) {
                if (uploadButton) {
                    uploadButton.disabled = disabled;
                }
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

            function renderLampiranTotal(totalBytes) {
                if (!lampiranTotal) {
                    return;
                }

                if (typeof totalBytes !== 'number' || totalBytes <= 0) {
                    lampiranTotal.textContent = '';
                    lampiranTotal.classList.add('d-none');
                    return;
                }

                lampiranTotal.textContent = 'Total file baru dipilih: ' + formatBytes(totalBytes);
                lampiranTotal.classList.remove('d-none');
            }

            function renderLampiranSummary() {
                const existingBytes = calculateExistingLampiranSize();
                const selectedBytes = calculateTotalLampiranSize(selectedLampiranFiles);
                const combinedBytes = existingBytes + selectedBytes;
                const isOverLimit = combinedBytes > maxLampiranTotalSize;

                if (lampiranCombinedTotal) {
                    if (selectedBytes > 0) {
                        lampiranCombinedTotal.textContent = 'Total lampiran saat ini + file baru: ' + formatBytes(combinedBytes) +
                            ' dari maksimal 100 MB.';
                        lampiranCombinedTotal.classList.remove('d-none', 'is-danger');
                        if (isOverLimit) {
                            lampiranCombinedTotal.classList.add('is-danger');
                        }
                    } else {
                        lampiranCombinedTotal.textContent = '';
                        lampiranCombinedTotal.classList.add('d-none');
                        lampiranCombinedTotal.classList.remove('is-danger');
                    }
                }

                if ($lampiranCurrentSummary.length) {
                    $lampiranCurrentSummary
                        .text('Total lampiran tersimpan saat ini: ' + formatBytes(existingBytes) + '.')
                        .removeClass('text-danger')
                        .addClass('text-muted');
                }

                setUploadDisabled(isOverLimit);
            }

            function showLampiranAlert(title, message) {
                const modalEl = document.getElementById('suratKeluarLampiranAlertModal');
                const modalTitleEl = document.getElementById('suratKeluarLampiranAlertModalTitle');
                const modalMessageEl = document.getElementById('suratKeluarLampiranAlertModalMessage');

                if (window.jQuery && modalEl && modalTitleEl && modalMessageEl && typeof window.jQuery(modalEl)
                    .modal === 'function') {
                    modalTitleEl.textContent = title;
                    modalMessageEl.textContent = message;
                    window.jQuery(modalEl).modal('show');
                    return;
                }

                window.alert(message);
            }

            function removeLampiranAt(indexToRemove) {
                selectedLampiranFiles = selectedLampiranFiles.filter(function(file, index) {
                    return index !== indexToRemove;
                });

                syncLampiranInputFiles(selectedLampiranFiles);
                renderLampiranPreview();
                renderLampiranSummary();
            }

            function renderLampiranPreview() {
                if (!lampiranInput || !lampiranPreview) {
                    return;
                }

                clearLampiranPreviewUrls();
                lampiranPreview.innerHTML = '';

                const files = selectedLampiranFiles;

                if (files.length === 0) {
                    lampiranPreview.textContent = 'Belum ada file dipilih';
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
                    meta.textContent = '(' + formatBytes(file.size) + ')';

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
                    lampiranPreview.appendChild(item);
                });

                const totalLampiranSize = calculateTotalLampiranSize(files);
                renderLampiranTotal(totalLampiranSize);
            }

            $(document).on('click', '.js-open-hapus-lampiran-suratkeluar', function() {
                const action = $(this).data('action') || '';
                const filename = $(this).data('filename') || 'ini';

                $hapusLampiranForm.attr('action', action);
                $hapusLampiranName.text(filename);
            });

            $lampiranForm.on('submit', async function(event) {
                event.preventDefault();

                if (!selectedLampiranFiles.length) {
                    showAjaxFlash('warning', 'Pilih file lampiran terlebih dahulu.');
                    return;
                }

                if ((calculateExistingLampiranSize() + calculateTotalLampiranSize(selectedLampiranFiles)) > maxLampiranTotalSize) {
                    showAjaxFlash('warning', 'Total seluruh lampiran pada surat ini maksimal 100MB.');
                    return;
                }

                const form = event.currentTarget;
                const action = form.getAttribute('action') || '';
                const originalButtonHtml = uploadButton ? uploadButton.innerHTML : '';

                if (!action) {
                    showAjaxFlash('error', 'Aksi simpan lampiran tidak valid.');
                    return;
                }

                if (uploadButton) {
                    uploadButton.disabled = true;
                    uploadButton.innerHTML = 'Menyimpan...';
                }

                try {
                    const response = await window.fetch(action, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new window.FormData(form),
                        credentials: 'same-origin',
                    });
                    const responseText = await response.text();
                    let payload = {};

                    try {
                        payload = responseText ? JSON.parse(responseText) : {};
                    } catch (parseError) {
                        payload = {};
                    }

                    if (!response.ok) {
                        const validationMessage = payload.message ||
                            (payload.errors ? Object.values(payload.errors).flat().join(' ') : '');
                        throw new Error(validationMessage || 'File lampiran gagal disimpan.');
                    }

                    existingLampiranFiles = Array.isArray(payload.lampiran_files) ? payload.lampiran_files : [];
                    renderLampiranLists(existingLampiranFiles);
                    selectedLampiranFiles = [];
                    syncLampiranInputFiles(selectedLampiranFiles);
                    renderLampiranPreview();
                    renderLampiranSummary();
                    $lampiranModal.modal('hide');
                    showAjaxFlash('success', payload.message || 'File lampiran berhasil ditambahkan.');
                } catch (error) {
                    showAjaxFlash('error', error.message || 'File lampiran gagal disimpan.');
                } finally {
                    if (uploadButton) {
                        uploadButton.disabled = false;
                        uploadButton.innerHTML = originalButtonHtml;
                    }
                }
            });

            $hapusLampiranForm.on('submit', async function(event) {
                event.preventDefault();

                const form = event.currentTarget;
                const action = form.getAttribute('action') || '';
                const submitButton = form.querySelector('button[type="submit"]');
                const originalButtonHtml = submitButton ? submitButton.innerHTML : '';

                if (!action) {
                    showAjaxFlash('error', 'Aksi hapus lampiran tidak valid.');
                    return;
                }

                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.innerHTML = 'Menghapus...';
                }

                try {
                    const response = await window.fetch(action, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new window.FormData(form),
                        credentials: 'same-origin',
                    });
                    const responseText = await response.text();
                    let payload = {};

                    try {
                        payload = responseText ? JSON.parse(responseText) : {};
                    } catch (parseError) {
                        payload = {};
                    }

                    if (!response.ok) {
                        throw new Error(payload.message || 'Lampiran gagal dihapus.');
                    }

                    if (Array.isArray(payload.lampiran_files)) {
                        existingLampiranFiles = payload.lampiran_files;
                        renderLampiranLists(existingLampiranFiles);
                        renderLampiranSummary();
                    } else {
                        removeDeletedLampiranRows(action);
                    }

                    $hapusLampiranModal.modal('hide');
                    showAjaxFlash('success', payload.message || 'Lampiran berhasil dihapus.');
                } catch (error) {
                    showAjaxFlash('error', error.message || 'Lampiran gagal dihapus.');
                } finally {
                    if (submitButton) {
                        submitButton.disabled = false;
                        submitButton.innerHTML = originalButtonHtml;
                    }
                }
            });

            $hapusLampiranModal.on('hidden.bs.modal', function() {
                $hapusLampiranForm.attr('action', '');
                $hapusLampiranName.text('ini');
            });

            if (lampiranInput) {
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
                        renderLampiranPreview();
                        renderLampiranSummary();
                        showLampiranAlert(
                            'Lampiran terlalu besar',
                            'Ukuran setiap lampiran maksimal 30MB. File yang dipilih melebihi batas.'
                        );
                        return;
                    }

                    selectedLampiranFiles = mergedFiles;
                    syncLampiranInputFiles(selectedLampiranFiles);
                    renderLampiranPreview();
                    renderLampiranSummary();

                    if ((calculateExistingLampiranSize() + totalLampiranSize) > maxLampiranTotalSize) {
                        showLampiranAlert(
                            'Total ukuran lampiran melebihi batas.',
                            'Total seluruh lampiran pada surat ini maksimal 100MB.'
                        );
                    }
                });

                selectedLampiranFiles = Array.from(lampiranInput.files || []);
                renderLampiranPreview();
                renderLampiranSummary();
                window.addEventListener('beforeunload', clearLampiranPreviewUrls);
            }

            renderLampiranLists(existingLampiranFiles);
            renderLampiranSummary();
        });
    </script>
@endpush
