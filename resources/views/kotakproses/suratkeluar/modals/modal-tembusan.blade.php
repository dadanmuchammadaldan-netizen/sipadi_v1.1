{{-- ===================================================== --}}
{{-- MODAL: UBAH TEMBUSAN SURAT KELUAR (SSOT NO FLOATING SELECT2) --}}
{{-- ===================================================== --}}

@php
    $canonicalTembusanRecipients = ($surat->relationLoaded('documentRecipients')
        ? $surat->documentRecipients->where('recipient_group', \App\Models\DocumentRecipient::GROUP_TEMBUSAN)
        : \App\Models\DocumentRecipient::query()
            ->with('assignment.assignmentType', 'assignment.jabatan.direktorat', 'assignment.karyawan')
            ->where('document_type', 'surat_keluar')
            ->where('document_id', (int) $surat->id_surat_keluar)
            ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_TEMBUSAN)
            ->orderBy('sequence')
            ->get()
    )->values();

    $legacyFallbackTembusanIds = $canonicalTembusanRecipients->isEmpty() && isset($surat->tembusanSuratKeluar)
        ? $surat->tembusanSuratKeluar->map(fn($t) => (int) ($t->assignment_id ?? $t->karyawan?->current_assignment_id ?? 0))->filter()->all()
        : [];

    $selectedTembusanIds = collect(old(
        'tembusan_ids',
        $canonicalTembusanRecipients
            ->where('recipient_type', \App\Models\DocumentRecipient::TYPE_ASSIGNMENT)
            ->pluck('assignment_id')
            ->all() ?: $legacyFallbackTembusanIds
    ))
        ->map(fn($id) => (int) $id)
        ->filter(fn($id) => $id > 0)
        ->unique()
        ->values()
        ->all();

    $isExternalSurat = in_array($surat->format_surat, ['external', 'Surat kepada External', 'Surat kepada Eksternal'], true);

    // Collect all custom manual items from all sources and deduplicate case-insensitively
    $rawManualList = [];
    if ($canonicalTembusanRecipients->isNotEmpty()) {
        $rawManualList = $canonicalTembusanRecipients
            ->where('recipient_type', \App\Models\DocumentRecipient::TYPE_MANUAL)
            ->map(static fn($r) => trim((string) ($r->manual_label ?? $r->display_label ?? '')))
            ->filter()
            ->values()
            ->all();
    }

    $rawInternalList = preg_split('/[\r\n,;]+/', (string) old('tembusan_internal_custom', $surat->tembusan_internal ?? '')) ?: [];
    $rawEksternalList = preg_split('/[\r\n,;]+/', (string) old('tembusan_eksternal', $surat->tembusan_eksternal ?? '')) ?: [];

    $allCustomManualItems = collect(array_merge($rawManualList, $rawInternalList, $rawEksternalList))
        ->map(fn($item) => trim((string) $item))
        ->filter()
        ->unique(fn($item) => mb_strtolower($item))
        ->values()
        ->all();

    $buildTembusanAssignmentLabel = static function ($row): string {
        $assignmentType = trim((string) ($row->assignmentType?->display_name ?? $row->assignmentType?->code ?? ''));
        $jabatan = trim((string) ($row->jabatan?->nama_jabatan ?? '-'));
        $nama = trim((string) ($row->karyawan?->nama_karyawan ?? '-'));
        $normalizedAssignmentType = strtoupper(str_replace(['.', '-', '_', ' '], '', $assignmentType));

        if ($normalizedAssignmentType === 'DEFINITIF') {
            $assignmentType = '';
        }

        $jabatanLabel = trim(implode(' ', array_filter([$assignmentType, $jabatan])));
        return trim(implode(' - ', array_filter([$jabatanLabel, $nama])));
    };

    $buildTembusanSearch = static function ($row) use ($buildTembusanAssignmentLabel): string {
        return trim(implode(' ', array_filter([
            $buildTembusanAssignmentLabel($row),
            $row->jabatan?->direktorat?->nama_direktorat ?? null,
            $row->karyawan?->nik ?? null,
        ])));
    };

    // Prepare initial items for javascript
    $initialTembusanItems = [];
    if (isset($assignmentCandidateList) && count($assignmentCandidateList) > 0) {
        $lookup = array_flip($selectedTembusanIds);
        foreach ($assignmentCandidateList as $row) {
            if (isset($lookup[(int) $row->id])) {
                $initialTembusanItems[] = [
                    'id' => (string) $row->id,
                    'label' => $buildTembusanAssignmentLabel($row),
                    'isExternal' => false,
                ];
            }
        }
    } elseif ($canonicalTembusanRecipients->isNotEmpty()) {
        foreach ($canonicalTembusanRecipients->where('recipient_type', \App\Models\DocumentRecipient::TYPE_ASSIGNMENT) as $rec) {
            if ($rec->assignment) {
                $initialTembusanItems[] = [
                    'id' => (string) $rec->assignment_id,
                    'label' => $buildTembusanAssignmentLabel($rec->assignment),
                    'isExternal' => false,
                ];
            }
        }
    } elseif (isset($surat->tembusanSuratKeluar) && $surat->tembusanSuratKeluar->isNotEmpty()) {
        foreach ($surat->tembusanSuratKeluar as $legacyTsk) {
            $asg = $legacyTsk->assignment;
            if ($asg) {
                $initialTembusanItems[] = [
                    'id' => (string) $asg->id,
                    'label' => $buildTembusanAssignmentLabel($asg),
                    'isExternal' => false,
                ];
            }
        }
    }

    // Custom manual tembusan items
    foreach ($allCustomManualItems as $item) {
        $initialTembusanItems[] = [
            'id' => 'custom:' . $item,
            'label' => $item,
            'isCustom' => true,
            'isExternal' => false,
        ];
    }
@endphp

@push('styles')
    <style>
        #modalTembusanSuratKeluar .modal-dialog {
            margin-top: 2rem;
        }

        #modalTembusanSuratKeluar .tembusan-selected-box {
            min-height: 54px;
            background-color: #f8fafc;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            padding: 8px 12px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }

        #modalTembusanSuratKeluar .tembusan-chip {
            background-color: #e0f2fe;
            border: 1px solid #7dd3fc;
            color: #0369a1;
            border-radius: 6px;
            padding: 5px 10px;
            display: inline-flex;
            align-items: center;
            font-size: 0.84rem;
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            transition: all 0.15s ease;
        }

        #modalTembusanSuratKeluar .tembusan-chip.chip-custom {
            background-color: #f3e8ff;
            border-color: #d8b4fe;
            color: #6b21a8;
        }

        #modalTembusanSuratKeluar .tembusan-chip.chip-external {
            background-color: #fef3c7;
            border-color: #fcd34d;
            color: #92400e;
        }

        #modalTembusanSuratKeluar .tembusan-chip-label {
            margin-right: 8px;
            line-height: 1.3;
        }

        #modalTembusanSuratKeluar .tembusan-chip-remove {
            color: #64748b;
            cursor: pointer;
            font-size: 1.1rem;
            line-height: 1;
            padding: 0 2px;
            transition: color 0.15s ease;
            background: none;
            border: none;
        }

        #modalTembusanSuratKeluar .tembusan-chip-remove:hover {
            color: #dc2626;
        }

        #modalTembusanSuratKeluar .tembusan-candidate-list-wrapper {
            max-height: 165px;
            overflow-y: auto;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
        }

        #modalTembusanSuratKeluar .tembusan-candidate-item {
            padding: 7px 12px;
            min-height: 52px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        #modalTembusanSuratKeluar .tembusan-candidate-item:last-child {
            border-bottom: none;
        }

        #modalTembusanSuratKeluar .tembusan-candidate-item:hover {
            background-color: #f1f5f9;
        }

        #modalTembusanSuratKeluar .tembusan-candidate-item.is-selected {
            background-color: #f0fdf4;
            border-left: 3px solid #16a34a;
        }
    </style>
@endpush

<div class="modal fade" id="modalTembusanSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalTembusanSuratKeluarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <form method="POST" action="{{ route('kotakproses.suratkeluar.updateTembusan', $surat->id_surat_keluar) }}" id="formUbahTembusanSuratKeluar"
            onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menyimpan...'; } }, 10); }">
            @csrf
            @method('PUT')

            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalTembusanSuratKeluarLabel">
                        <i class="fas fa-copy text-primary mr-1"></i> Ubah Tembusan Surat Keluar
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>

                <div class="modal-body px-4 py-3">
                    {{-- 1. BAGIAN ATAS: DAFTAR TEMBUSAN TERPILIH --}}
                    <div class="form-group mb-0">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="font-weight-bold text-dark mb-0">
                                <i class="fas fa-check-double text-primary mr-1"></i> Daftar Tembusan Terpilih
                            </label>
                            <span class="badge badge-info px-2 py-1" id="sk_tembusan_count_badge">0 Tembusan Terpilih</span>
                        </div>

                        {{-- Container Box Chip --}}
                        <div class="tembusan-selected-box" id="sk_tembusan_selected_box">
                            <span class="text-muted font-italic small" id="sk_tembusan_empty_placeholder">
                                <i class="fas fa-info-circle mr-1"></i> Belum ada tembusan dipilih (opsional). Silakan pilih atau tambahkan di bawah.
                            </span>
                        </div>

                        {{-- Hidden inputs yang dikirim ke controller --}}
                        <div id="sk_tembusan_hidden_inputs"></div>
                        <textarea id="sk_tembusan_eksternal_value" name="tembusan_eksternal" class="d-none" hidden></textarea>
                        <textarea id="sk_tembusan_internal_custom_value" name="tembusan_internal_custom" class="d-none" hidden></textarea>
                    </div>

                    {{-- 2. JARAK PEMISAH (CLEAN GAP) --}}
                    <div style="margin-top: 14px; margin-bottom: 10px; border-top: 1px dashed #cbd5e1;"></div>

                    {{-- 3. BAGIAN BAWAH: PANEL PENCARIAN & DAFTAR PEGAWAI INTERNAL --}}
                    <div>
                        <label class="font-weight-bold text-dark mb-2">
                            <i class="fas fa-list-ul text-primary mr-1"></i> Pilih & Tambah Tembusan Pegawai
                        </label>

                        {{-- Search Input --}}
                        <div class="input-group mb-2">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                            </div>
                            <input type="text" id="sk_tembusan_search_input" class="form-control border-left-0"
                                placeholder="Ketik nama pegawai, jabatan, atau divisi untuk mencari...">
                            <div class="input-group-append" id="sk_tembusan_search_clear_wrapper" style="display: none;">
                                <button type="button" class="btn btn-outline-secondary" id="sk_tembusan_search_clear" title="Bersihkan pencarian">
                                    &times;
                                </button>
                            </div>
                        </div>

                        {{-- Candidate List Wrapper (Max 3-4 baris terlihat) --}}
                        <div class="tembusan-candidate-list-wrapper" id="sk_tembusan_candidate_list">
                            @if (isset($assignmentCandidateList) && count($assignmentCandidateList) > 0)
                                @foreach ($assignmentCandidateList as $row)
                                    @php
                                        $rowId = (string) $row->id;
                                        $label = $buildTembusanAssignmentLabel($row);
                                        $searchString = strtolower($buildTembusanSearch($row));
                                        $direktorat = $row->jabatan?->direktorat?->nama_direktorat ?? '';
                                    @endphp
                                    <div class="tembusan-candidate-item"
                                        data-id="{{ $rowId }}"
                                        data-search="{{ $searchString }}"
                                        data-label="{{ $label }}">
                                        <div class="d-flex flex-column mr-2">
                                            <span class="font-weight-bold text-dark" style="font-size: 0.9rem; line-height: 1.3;">
                                                {{ $label }}
                                            </span>
                                            @if (!empty($direktorat))
                                                <small class="text-muted"><i class="fas fa-building mr-1"></i>{{ $direktorat }}</small>
                                            @endif
                                        </div>
                                        <div class="candidate-action-col flex-shrink-0">
                                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3">
                                                <i class="fas fa-plus mr-1"></i> Tambah
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="p-3 text-center text-muted">
                                    <i class="fas fa-exclamation-circle mr-1"></i> Tidak ada data pegawai tersedia.
                                </div>
                            @endif

                            <div class="p-3 text-center text-muted" id="sk_tembusan_not_found_msg" style="display: none;">
                                <i class="fas fa-search-minus mr-1"></i> Pegawai tidak ditemukan dengan kata kunci tersebut.
                            </div>
                        </div>

                        {{-- Custom Tembusan Input Option (Unified Single Input) --}}
                        <div class="mt-3 pt-2" style="border-top: 1px dashed #cbd5e1;">
                            <label class="font-weight-bold text-muted small mb-1">
                                <i class="fas fa-keyboard mr-1"></i> Atau tambah tembusan khusus lainnya (custom):
                            </label>
                            <div class="input-group input-group-sm">
                                <input type="text" id="sk_custom_tembusan_input" class="form-control"
                                    placeholder="Ketik nama divisi internal, instansi luar, atau pihak tembusan lainnya...">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-primary font-weight-bold" id="sk_btn_add_tembusan_custom">
                                        <i class="fas fa-plus mr-1"></i> Tambah
                                    </button>
                                </div>
                            </div>
                            <small class="text-muted font-italic mt-1 d-block">
                                <i class="fas fa-info-circle mr-1"></i> Gunakan ini untuk tembusan bagian internal yang tidak ada di daftar atau pihak instansi eksternal.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold" id="sk_btn_submit_tembusan">
                        <i class="fas fa-save mr-1"></i> Simpan Tembusan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        $(document).ready(function() {
            const $modal = $('#modalTembusanSuratKeluar');
            const $selectedBox = $('#sk_tembusan_selected_box');
            const $emptyPlaceholder = $('#sk_tembusan_empty_placeholder');
            const $hiddenInputs = $('#sk_tembusan_hidden_inputs');
            const $eksternalHidden = $('#sk_tembusan_eksternal_value');
            const $internalCustomHidden = $('#sk_tembusan_internal_custom_value');
            const $countBadge = $('#sk_tembusan_count_badge');
            const $submitBtn = $('#sk_btn_submit_tembusan');
            const $searchInput = $('#sk_tembusan_search_input');
            const $clearSearchBtn = $('#sk_tembusan_search_clear');
            const $clearSearchWrapper = $('#sk_tembusan_search_clear_wrapper');
            const $candidateList = $('#sk_tembusan_candidate_list');
            const $candidateItems = $candidateList.find('.tembusan-candidate-item');
            const $notFoundMsg = $('#sk_tembusan_not_found_msg');

            let selectedList = @json($initialTembusanItems);

            function escapeHtml(text) {
                if (!text) return '';
                return $('<div>').text(text).html();
            }

            function renderSelectedTembusan() {
                $selectedBox.find('.tembusan-chip').remove();
                $hiddenInputs.empty();

                const count = selectedList.length;
                $countBadge.text(count + ' Tembusan Terpilih');

                if (count === 0) {
                    $emptyPlaceholder.show();
                    $eksternalHidden.val('');
                    if ($internalCustomHidden.length) {
                        $internalCustomHidden.val('');
                    }
                } else {
                    $emptyPlaceholder.hide();

                    const customLines = [];

                    selectedList.forEach(function(item) {
                        let chipClass = 'tembusan-chip';
                        let iconHtml = '<i class="fas fa-user text-primary mr-1"></i>';

                        if (item.isCustom) {
                            chipClass += ' chip-custom';
                            iconHtml = '<i class="fas fa-tag text-purple mr-1"></i>';
                        } else if (item.isExternal) {
                            chipClass += ' chip-external';
                            iconHtml = '<i class="fas fa-building text-warning mr-1"></i>';
                        }

                        const $chip = $(`
                            <span class="${chipClass}" data-id="${escapeHtml(item.id)}">
                                ${iconHtml}
                                <span class="tembusan-chip-label">${escapeHtml(item.label)}</span>
                                <button type="button" class="tembusan-chip-remove" title="Hapus">&times;</button>
                            </span>
                        `);

                        $chip.find('.tembusan-chip-remove').on('click', function(e) {
                            e.stopPropagation();
                            removeTembusan(item.id);
                        });

                        $selectedBox.append($chip);

                        if (item.isCustom || item.isExternal) {
                            customLines.push(item.label);
                        }
                        $hiddenInputs.append(`<input type="hidden" name="tembusan_ids[]" value="${escapeHtml(item.id)}">`);
                    });

                    $eksternalHidden.val(customLines.join('\n'));
                    if ($internalCustomHidden.length) {
                        $internalCustomHidden.val(customLines.join('\n'));
                    }
                }

                updateCandidateListState();
            }

            function updateCandidateListState() {
                if (!$candidateItems.length) return;

                const selectedIdMap = {};
                selectedList.forEach(function(item) {
                    selectedIdMap[String(item.id)] = true;
                });

                $candidateItems.each(function() {
                    const $item = $(this);
                    const itemId = String($item.data('id'));
                    const $actionCol = $item.find('.candidate-action-col');

                    if (selectedIdMap[itemId]) {
                        $item.addClass('is-selected');
                        $actionCol.html(`
                            <span class="badge badge-success px-2 py-1 font-weight-bold" style="font-size: 0.8rem;">
                                <i class="fas fa-check mr-1"></i> Terpilih
                            </span>
                        `);
                    } else {
                        $item.removeClass('is-selected');
                        $actionCol.html(`
                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3">
                                <i class="fas fa-plus mr-1"></i> Tambah
                            </button>
                        `);
                    }
                });
            }

            function addTembusan(id, label, isCustom, isExternal) {
                const strId = String(id).trim();
                const strLabel = String(label).trim();
                if (!strId || !strLabel) return;

                const exists = selectedList.some(function(item) {
                    return String(item.id).toLowerCase() === strId.toLowerCase() ||
                           String(item.label).toLowerCase() === strLabel.toLowerCase();
                });

                if (!exists) {
                    selectedList.push({
                        id: strId,
                        label: strLabel,
                        isCustom: Boolean(isCustom),
                        isExternal: Boolean(isExternal)
                    });
                    renderSelectedTembusan();
                }
            }

            function removeTembusan(id) {
                const strId = String(id);
                selectedList = selectedList.filter(function(item) {
                    return String(item.id) !== strId;
                });
                renderSelectedTembusan();
            }

            // Click pada candidate list item
            $candidateList.on('click', '.tembusan-candidate-item', function(e) {
                const $item = $(this);
                const id = String($item.data('id'));
                const label = $item.data('label');

                const isAlreadySelected = selectedList.some(function(item) {
                    return String(item.id) === id;
                });

                if (isAlreadySelected) {
                    removeTembusan(id);
                } else {
                    addTembusan(id, label, false, false);
                }
            });

            // Add custom tembusan
            $('#sk_btn_add_tembusan_custom').on('click', function() {
                const $input = $('#sk_custom_tembusan_input');
                const val = $input.val().trim();
                if (val) {
                    addTembusan('custom:' + val, val, true, false);
                    $input.val('').focus();
                }
            });

            $('#sk_custom_tembusan_input').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#sk_btn_add_tembusan_custom').trigger('click');
                }
            });

            // Search filter
            $searchInput.on('input', function() {
                const query = $(this).val().toLowerCase().trim();

                if (query.length > 0) {
                    $clearSearchWrapper.show();
                } else {
                    $clearSearchWrapper.hide();
                }

                let visibleCount = 0;
                $candidateItems.each(function() {
                    const $item = $(this);
                    const searchData = String($item.data('search') || '');

                    if (searchData.indexOf(query) !== -1) {
                        $item.show();
                        visibleCount++;
                    } else {
                        $item.hide();
                    }
                });

                if (visibleCount === 0) {
                    $notFoundMsg.show();
                } else {
                    $notFoundMsg.hide();
                }
            });

            // Clear search
            $clearSearchBtn.on('click', function() {
                $searchInput.val('').trigger('input').focus();
            });

            // Initial render
            renderSelectedTembusan();
        });
    </script>
@endpush
