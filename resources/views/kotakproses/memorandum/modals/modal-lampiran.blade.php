{{-- ===================================================== --}}
{{-- MODAL: UBAH / TAMBAH LAMPIRAN MEMO --}}
{{-- ===================================================== --}}

@push('styles')
    <style>
        .lampiran-file-picker {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            flex-wrap: wrap;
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

        .lampiran-file-total {
            margin-top: 0.6rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: #495057;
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
    </style>
@endpush

<div class="modal fade" id="modalLampiran" tabindex="-1" role="dialog" aria-labelledby="modalLampiranLabel"
    aria-hidden="true">

    <div class="modal-dialog modal-md" role="document">

        <form id="form_modal_memo_lampiran" method="POST" action="{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'lampiran.store', $memo->id_memo) }}"
            enctype="multipart/form-data">

            @csrf

            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="modalLampiranLabel">
                        Ubah Lampiran Memorandum
                    </h5>

                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                <div class="modal-body">

                    <div class="form-group">
                        <label for="lampiran_text_input" class="font-weight-bold mb-2">
                            Jumlah Lampiran
                        </label>

                        <input id="lampiran_text_input" type="text" name="lampiran" class="form-control"
                            value="{{ old('lampiran', $memo->getAttribute('lampiran')) }}"
                            placeholder="Contoh: 2 Lembar">

                        <small class="text-muted d-block mt-2">
                            Isi teks lampiran surat, misalnya 1 (Berkas). File pendukung tetap ditambahkan terpisah.
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="lampiran_file_input" class="font-weight-bold mb-2">
                            Tambah File Lampiran
                        </label>

                        <div class="lampiran-file-picker">
                            <input id="lampiran_file_input" type="file" name="lampiran_file[]"
                                class="lampiran-file-input" multiple
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png">
                            <label for="lampiran_file_input" class="btn btn-outline-secondary btn-sm lampiran-file-button mb-0">
                                Choose Files
                            </label>
                            <div id="lampiran_file_names" class="lampiran-file-names">Belum ada file dipilih</div>
                            <div id="lampiran_file_total" class="lampiran-file-total d-none"></div>
                        </div>

                        <small class="text-muted d-block mt-2">
                            PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG
                        </small>
                        <small class="text-muted d-block mt-2">
                            Maksimal 30MB per file. Total maksimal 100MB per submit.
                        </small>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-primary" id="btn_modal_memo_lampiran_submit">
                        Simpan Lampiran
                    </button>
                </div>

            </div>
        </form>

    </div>
</div>

<div class="modal fade" id="memoLampiranAlertModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="memoLampiranAlertModalTitle">Peringatan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex align-items-start">
                    <div class="mr-3 text-warning" style="font-size: 2rem; line-height: 1;">
                        <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                    </div>
                    <div id="memoLampiranAlertModalMessage" class="flex-grow-1">-</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-dismiss="modal">Mengerti</button>
            </div>
        </div>
    </div>
</div>

{{-- ===================================================== --}}
{{-- END MODAL: LAMPIRAN --}}
{{-- ===================================================== --}}

@push('scripts')
    <script>
        $(function() {
            const lampiranInput = document.getElementById('lampiran_file_input');
            const lampiranFileNames = document.getElementById('lampiran_file_names');
            const lampiranFileTotal = document.getElementById('lampiran_file_total');
            const submitButton = document.getElementById('btn_modal_memo_lampiran_submit');
            const lampiranForm = document.getElementById('form_modal_memo_lampiran');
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

            function setMemoLampiranSubmitDisabled(disabled) {
                if (submitButton) {
                    submitButton.disabled = disabled;
                }
            }

            function showLampiranFlash(type, message) {
                if (!window.jQuery) {
                    return;
                }

                const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
                const iconClass = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
                const $message = $('<div class="alert ' + alertClass + ' alert-dismissible fade show" style="margin-bottom: 10px;"></div>')
                    .html('<i class="fas ' + iconClass + ' mr-1"></i> ' + message);

                $message.prependTo('.content-wrapper');

                setTimeout(function() {
                    $message.fadeOut(function() {
                        $(this).remove();
                    });
                }, 3000);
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

                lampiranFileTotal.textContent = 'Total ukuran lampiran: ' + formatBytesToMb(totalBytes) +
                    'MB dari maksimal 100MB';
                lampiranFileTotal.classList.remove('d-none');
            }

            function showLampiranAlert(title, message) {
                const modalEl = document.getElementById('memoLampiranAlertModal');
                const modalTitleEl = document.getElementById('memoLampiranAlertModalTitle');
                const modalMessageEl = document.getElementById('memoLampiranAlertModalMessage');

                if (window.jQuery && modalEl && modalTitleEl && modalMessageEl && typeof window.jQuery(modalEl).modal === 'function') {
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
                        showLampiranAlert(
                            'Lampiran terlalu besar',
                            'Ukuran setiap lampiran maksimal 30MB. File yang dipilih melebihi batas.'
                        );
                        return;
                    }

                    selectedLampiranFiles = mergedFiles;
                    syncLampiranInputFiles(selectedLampiranFiles);
                    renderLampiranPreview(selectedLampiranFiles);

                    if (totalLampiranSize > maxLampiranTotalSize) {
                        showLampiranAlert(
                            'Total ukuran lampiran melebihi batas.',
                            'Maksimal total lampiran 100MB per submit.'
                        );
                    }
                });

                selectedLampiranFiles = Array.from(lampiranInput.files || []);
                renderLampiranPreview(selectedLampiranFiles);
                window.addEventListener('beforeunload', clearLampiranPreviewUrls);
            }

            if (lampiranForm) {
                lampiranForm.addEventListener('submit', function(event) {
                    event.preventDefault();

                    const formData = new FormData();
                    const lampiranTextInput = document.getElementById('lampiran_text_input');

                    formData.append('_token', lampiranForm.querySelector('input[name="_token"]').value);
                    formData.append('lampiran', lampiranTextInput ? lampiranTextInput.value : '');

                    selectedLampiranFiles.forEach(function(file) {
                        formData.append('lampiran_file[]', file, file.name);
                    });

                    setMemoLampiranSubmitDisabled(true);

                    fetch(lampiranForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: formData,
                    })
                        .then(async function(response) {
                            const payload = await response.json().catch(function() {
                                return {
                                    success: false,
                                    message: 'Gagal menyimpan lampiran.'
                                };
                            });

                            if (!response.ok || !payload.success) {
                                throw new Error(payload.message || 'Gagal menyimpan lampiran.');
                            }

                            if (window.jQuery && typeof window.jQuery('#modalLampiran').modal === 'function') {
                                window.jQuery('#modalLampiran').modal('hide');
                            }

                            showLampiranFlash('success', payload.message || 'Lampiran berhasil diperbarui.');
                            window.location.reload();
                        })
                        .catch(function(error) {
                            showLampiranFlash('error', error.message || 'Gagal menyimpan lampiran.');
                        })
                        .finally(function() {
                            setMemoLampiranSubmitDisabled(false);
                        });
                });
            }
        });
    </script>
@endpush
