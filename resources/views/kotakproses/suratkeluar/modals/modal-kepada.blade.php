{{-- ===================================================== --}}
{{-- MODAL: UBAH TUJUAN SURAT KELUAR (SSOT NO FLOATING SELECT2) --}}
{{-- ===================================================== --}}

@php
    $allEmployeeShsValue = 'ALL_EMPLOYEE_SHS';
    $allEmployeeShsLabel = 'Seluruh Pegawai PT Sang Hyang Seri';
    $isExternalSurat = in_array($surat->format_surat, ['external', 'Surat kepada External', 'Surat kepada Eksternal'], true);
    $penerimaList = collect($surat->penerima ?? []);
    $canonicalKepadaRecipients = ($surat->relationLoaded('documentRecipients')
        ? $surat->documentRecipients->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
        : \App\Models\DocumentRecipient::query()
            ->with('assignment.assignmentType', 'assignment.jabatan.direktorat', 'assignment.karyawan')
            ->where('document_type', 'surat_keluar')
            ->where('document_id', (int) $surat->id_surat_keluar)
            ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
            ->orderBy('sequence')
            ->get()
    )->values();

    $tujuanInternalIds = [];
    $tujuanInternalVirtualValues = [];
    $tujuanEksternalItems = [];

    foreach ($penerimaList as $penerima) {
        $namaTujuan = trim((string) ($penerima->nama_penerima ?? ''));
        if ($namaTujuan === '') {
            continue;
        }

        if (strcasecmp($namaTujuan, $allEmployeeShsLabel) === 0) {
            $tujuanInternalVirtualValues[] = $allEmployeeShsValue;
            continue;
        }

        if ((int) ($penerima->id_karyawan ?? 0) > 0) {
            $tujuanInternalIds[] = (int) $penerima->id_karyawan;
            continue;
        }

        $tujuanEksternalItems[] = $namaTujuan;
    }

    if ($canonicalKepadaRecipients->isNotEmpty()) {
        $tujuanInternalIds = $canonicalKepadaRecipients
            ->where('recipient_type', \App\Models\DocumentRecipient::TYPE_ASSIGNMENT)
            ->pluck('assignment_id')
            ->map(static fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        $canonicalEksternal = $canonicalKepadaRecipients
            ->where('recipient_type', \App\Models\DocumentRecipient::TYPE_MANUAL)
            ->map(static fn($r) => trim((string) ($r->manual_label ?? $r->display_label ?? '')))
            ->filter()
            ->values()
            ->all();
        if (!empty($canonicalEksternal)) {
            $tujuanEksternalItems = array_merge($tujuanEksternalItems, $canonicalEksternal);
        }
    }

    $tujuanEksternalItems = collect($tujuanEksternalItems)
        ->map(static fn($item) => trim((string) $item))
        ->filter()
        ->unique()
        ->values()
        ->all();

    $buildKepadaAssignmentLabel = static function ($row): string {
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

    $buildKepadaSearch = static function ($row) use ($buildKepadaAssignmentLabel): string {
        return trim(implode(' ', array_filter([
            $buildKepadaAssignmentLabel($row),
            $row->jabatan?->direktorat?->nama_direktorat ?? null,
            $row->karyawan?->nik ?? null,
        ])));
    };

    // Prepare initial items for javascript
    $initialKepadaItems = [];
    if ($isExternalSurat) {
        foreach ($tujuanEksternalItems as $item) {
            $initialKepadaItems[] = [
                'id' => $item,
                'label' => $item,
                'isCustom' => true,
            ];
        }
    } else {
        if (in_array($allEmployeeShsValue, $tujuanInternalVirtualValues, true)) {
            $initialKepadaItems[] = [
                'id' => $allEmployeeShsValue,
                'label' => $allEmployeeShsLabel,
                'isSpecial' => true,
            ];
        }

        if (isset($assignmentCandidateList) && count($assignmentCandidateList) > 0) {
            $lookup = array_flip($tujuanInternalIds);
            foreach ($assignmentCandidateList as $row) {
                if (isset($lookup[(int) $row->id])) {
                    $initialKepadaItems[] = [
                        'id' => (string) $row->id,
                        'label' => $buildKepadaAssignmentLabel($row),
                    ];
                }
            }
        } elseif ($canonicalKepadaRecipients->isNotEmpty()) {
            foreach ($canonicalKepadaRecipients as $rec) {
                if ($rec->assignment) {
                    $initialKepadaItems[] = [
                        'id' => (string) $rec->assignment_id,
                        'label' => $buildKepadaAssignmentLabel($rec->assignment),
                    ];
                }
            }
        }

        // Custom internal items if any
        foreach ($tujuanEksternalItems as $item) {
            $initialKepadaItems[] = [
                'id' => 'custom:' . $item,
                'label' => $item,
                'isCustom' => true,
            ];
        }
    }
@endphp

@push('styles')
    <style>
        #modalTujuanSuratKeluar .modal-dialog {
            margin-top: 2rem;
        }

        #modalTujuanSuratKeluar .kepada-selected-box {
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

        #modalTujuanSuratKeluar .kepada-chip {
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

        #modalTujuanSuratKeluar .kepada-chip.chip-all-employee {
            background-color: #fef3c7;
            border-color: #fcd34d;
            color: #92400e;
        }

        #modalTujuanSuratKeluar .kepada-chip.chip-custom {
            background-color: #f3e8ff;
            border-color: #d8b4fe;
            color: #6b21a8;
        }

        #modalTujuanSuratKeluar .kepada-chip-label {
            margin-right: 8px;
            line-height: 1.3;
        }

        #modalTujuanSuratKeluar .kepada-chip-remove {
            color: #64748b;
            cursor: pointer;
            font-size: 1.1rem;
            line-height: 1;
            padding: 0 2px;
            transition: color 0.15s ease;
            background: none;
            border: none;
        }

        #modalTujuanSuratKeluar .kepada-chip-remove:hover {
            color: #dc2626;
        }

        #modalTujuanSuratKeluar .kepada-candidate-list-wrapper {
            max-height: 165px;
            overflow-y: auto;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
        }

        #modalTujuanSuratKeluar .kepada-candidate-item {
            padding: 7px 12px;
            min-height: 52px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        #modalTujuanSuratKeluar .kepada-candidate-item:last-child {
            border-bottom: none;
        }

        #modalTujuanSuratKeluar .kepada-candidate-item:hover {
            background-color: #f1f5f9;
        }

        #modalTujuanSuratKeluar .kepada-candidate-item.is-selected {
            background-color: #f0fdf4;
            border-left: 3px solid #16a34a;
        }

        #modalTujuanSuratKeluar .kepada-candidate-item.item-all-employee {
            background-color: #fffbeb;
        }

        #modalTujuanSuratKeluar .kepada-candidate-item.item-all-employee:hover {
            background-color: #fef3c7;
        }
    </style>
@endpush

<div class="modal fade" id="modalTujuanSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalTujuanSuratKeluarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <form method="POST" action="{{ route('kotakproses.suratkeluar.updateTujuan', $surat->id_surat_keluar) }}" id="formUbahTujuanSuratKeluar"
            onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menyimpan...'; } }, 10); }">
            @csrf
            @method('PUT')

            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalTujuanSuratKeluarLabel">
                        <i class="fas fa-paper-plane text-primary mr-1"></i> Ubah Tujuan Surat Keluar
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>

                <div class="modal-body px-4 py-3">
                    {{-- 1. BAGIAN ATAS: DAFTAR TUJUAN TERPILIH --}}
                    <div class="form-group mb-0">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="font-weight-bold text-dark mb-0">
                                <i class="fas fa-users text-primary mr-1"></i> Daftar Tujuan / Kepada Terpilih
                            </label>
                            <span class="badge badge-info px-2 py-1" id="sk_kepada_count_badge">0 Tujuan Terpilih</span>
                        </div>

                        {{-- Container Box Chip --}}
                        <div class="kepada-selected-box" id="sk_kepada_selected_box">
                            <span class="text-muted font-italic small" id="sk_kepada_empty_placeholder">
                                <i class="fas fa-info-circle mr-1"></i> Belum ada tujuan dipilih. Silakan pilih atau tambahkan di bawah.
                            </span>
                        </div>

                        {{-- Hidden inputs yang dikirim ke controller --}}
                        <div id="sk_kepada_hidden_inputs"></div>
                        <textarea id="sk_tujuan_eksternal_value" name="tujuan_eksternal" class="d-none" hidden></textarea>
                    </div>

                    {{-- 2. JARAK PEMISAH (CLEAN GAP) --}}
                    <div style="margin-top: 14px; margin-bottom: 10px; border-top: 1px dashed #cbd5e1;"></div>

                    @if ($isExternalSurat)
                        {{-- 3A. BAGIAN TUJUAN EKSTERNAL: INPUT TEKS BERSIH DENGAN TOMBOL TAMBAH --}}
                        <div>
                            <label class="font-weight-bold text-dark mb-2">
                                <i class="fas fa-building text-primary mr-1"></i> Tambah Tujuan Eksternal / Instansi Luar
                            </label>
                            <div class="input-group mb-2">
                                <input type="text" id="sk_custom_eksternal_input" class="form-control"
                                    placeholder="Ketik nama instansi / pimpinan luar (lalu tekan Enter atau tombol Tambah)...">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-primary px-3" id="sk_btn_add_eksternal">
                                        <i class="fas fa-plus mr-1"></i> Tambah
                                    </button>
                                </div>
                            </div>
                            <small class="text-muted d-block">
                                <i class="fas fa-info-circle mr-1"></i> Setiap nama yang ditambahkan akan muncul sebagai chip di kotak atas. Anda dapat menambahkan lebih dari satu tujuan.
                            </small>
                        </div>
                    @else
                        {{-- 3B. BAGIAN TUJUAN INTERNAL: SEARCH & CANDIDATE LIST + CUSTOM INPUT --}}
                        <div>
                            <label class="font-weight-bold text-dark mb-2">
                                <i class="fas fa-list-ul text-primary mr-1"></i> Pilih Tujuan / Kepada
                            </label>

                            {{-- Search Input --}}
                            <div class="input-group mb-2">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                                </div>
                                <input type="text" id="sk_kepada_search_input" class="form-control border-left-0"
                                    placeholder="Ketik nama pegawai, jabatan, atau 'seluruh pegawai'...">
                                <div class="input-group-append" id="sk_kepada_search_clear_wrapper" style="display: none;">
                                    <button type="button" class="btn btn-outline-secondary" id="sk_kepada_search_clear" title="Bersihkan pencarian">
                                        &times;
                                    </button>
                                </div>
                            </div>

                            {{-- Candidate List Wrapper (Max 3-4 baris terlihat) --}}
                            <div class="kepada-candidate-list-wrapper" id="sk_kepada_candidate_list">
                                {{-- OPSI SPESIAL 1: SELURUH PEGAWAI PT SANG HYANG SERI --}}
                                <div class="kepada-candidate-item item-all-employee"
                                    data-id="{{ $allEmployeeShsValue }}"
                                    data-search="seluruh pegawai pt sang hyang seri all employee shs semua pegawai"
                                    data-label="{{ $allEmployeeShsLabel }}"
                                    data-is-special="1">
                                    <div class="d-flex flex-column mr-2">
                                        <span class="font-weight-bold text-dark" style="font-size: 0.9rem; line-height: 1.3;">
                                            <i class="fas fa-globe text-warning mr-1"></i> {{ $allEmployeeShsLabel }}
                                        </span>
                                        <small class="text-muted">Siaran surat keluar terbuka untuk seluruh pegawai perusahaan</small>
                                    </div>
                                    <div class="candidate-action-col flex-shrink-0">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3">
                                            <i class="fas fa-plus mr-1"></i> Tambah
                                        </button>
                                    </div>
                                </div>

                                @if (isset($assignmentCandidateList) && count($assignmentCandidateList) > 0)
                                    @foreach ($assignmentCandidateList as $row)
                                        @php
                                            $rowId = (string) $row->id;
                                            $label = $buildKepadaAssignmentLabel($row);
                                            $searchString = strtolower($buildKepadaSearch($row));
                                            $direktorat = $row->jabatan?->direktorat?->nama_direktorat ?? '';
                                        @endphp
                                        <div class="kepada-candidate-item"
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
                                @endif

                                <div class="p-3 text-center text-muted" id="sk_kepada_not_found_msg" style="display: none;">
                                    <i class="fas fa-search-minus mr-1"></i> Pegawai tidak ditemukan dengan kata kunci tersebut.
                                </div>
                            </div>

                            {{-- Custom Internal Input Option --}}
                            <div class="mt-3">
                                <label class="font-weight-bold text-muted small mb-1">
                                    <i class="fas fa-keyboard mr-1"></i> Atau tambah tujuan khusus lainnya (custom):
                                </label>
                                <div class="input-group">
                                    <input type="text" id="sk_custom_internal_input" class="form-control form-control-sm"
                                        placeholder="Ketik nama bagian / divisi / pihak lain yang belum terdaftar...">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary btn-sm px-3" id="sk_btn_add_custom_internal">
                                            <i class="fas fa-plus mr-1"></i> Tambah Custom
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold" id="sk_btn_submit_kepada">
                        <i class="fas fa-save mr-1"></i> Simpan Tujuan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        $(document).ready(function() {
            const isExternal = {{ $isExternalSurat ? 'true' : 'false' }};
            const $modal = $('#modalTujuanSuratKeluar');
            const $selectedBox = $('#sk_kepada_selected_box');
            const $emptyPlaceholder = $('#sk_kepada_empty_placeholder');
            const $hiddenInputs = $('#sk_kepada_hidden_inputs');
            const $eksternalHidden = $('#sk_tujuan_eksternal_value');
            const $countBadge = $('#sk_kepada_count_badge');
            const $submitBtn = $('#sk_btn_submit_kepada');
            const $searchInput = $('#sk_kepada_search_input');
            const $clearSearchBtn = $('#sk_kepada_search_clear');
            const $clearSearchWrapper = $('#sk_kepada_search_clear_wrapper');
            const $candidateList = $('#sk_kepada_candidate_list');
            const $candidateItems = $candidateList.find('.kepada-candidate-item');
            const $notFoundMsg = $('#sk_kepada_not_found_msg');

            let selectedList = @json($initialKepadaItems);

            function escapeHtml(text) {
                if (!text) return '';
                return $('<div>').text(text).html();
            }

            function renderSelectedKepada() {
                $selectedBox.find('.kepada-chip').remove();
                $hiddenInputs.empty();

                const count = selectedList.length;
                $countBadge.text(count + ' Tujuan Terpilih');

                if (count === 0) {
                    $emptyPlaceholder.show();
                    $submitBtn.prop('disabled', true);
                    $eksternalHidden.val('');
                } else {
                    $emptyPlaceholder.hide();
                    $submitBtn.prop('disabled', false);

                    const eksternalLines = [];

                    selectedList.forEach(function(item) {
                        let chipClass = 'kepada-chip';
                        let iconHtml = '<i class="fas fa-user text-primary mr-1"></i>';

                        if (item.id === 'ALL_EMPLOYEE_SHS') {
                            chipClass += ' chip-all-employee';
                            iconHtml = '<i class="fas fa-globe text-warning mr-1"></i>';
                        } else if (item.isCustom) {
                            chipClass += ' chip-custom';
                            iconHtml = '<i class="fas fa-tag text-purple mr-1"></i>';
                        }

                        const $chip = $(`
                            <span class="${chipClass}" data-id="${escapeHtml(item.id)}">
                                ${iconHtml}
                                <span class="kepada-chip-label">${escapeHtml(item.label)}</span>
                                <button type="button" class="kepada-chip-remove" title="Hapus">&times;</button>
                            </span>
                        `);

                        $chip.find('.kepada-chip-remove').on('click', function(e) {
                            e.stopPropagation();
                            removeKepada(item.id);
                        });

                        $selectedBox.append($chip);

                        if (isExternal) {
                            eksternalLines.push(item.label);
                        } else {
                            $hiddenInputs.append(`<input type="hidden" name="tujuan_internal[]" value="${escapeHtml(item.id)}">`);
                        }
                    });

                    if (isExternal) {
                        $eksternalHidden.val(eksternalLines.join('\n'));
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

            function addKepada(id, label, isCustom, isSpecial) {
                const strId = String(id).trim();
                if (!strId) return;

                const exists = selectedList.some(function(item) {
                    return String(item.id).toLowerCase() === strId.toLowerCase();
                });

                if (!exists) {
                    selectedList.push({
                        id: strId,
                        label: String(label).trim(),
                        isCustom: Boolean(isCustom),
                        isSpecial: Boolean(isSpecial)
                    });
                    renderSelectedKepada();
                }
            }

            function removeKepada(id) {
                const strId = String(id);
                selectedList = selectedList.filter(function(item) {
                    return String(item.id) !== strId;
                });
                renderSelectedKepada();
            }

            // Click pada candidate list item
            $candidateList.on('click', '.kepada-candidate-item', function(e) {
                const $item = $(this);
                const id = String($item.data('id'));
                const label = $item.data('label');
                const isSpecial = $item.data('is-special');

                const isAlreadySelected = selectedList.some(function(item) {
                    return String(item.id) === id;
                });

                if (isAlreadySelected) {
                    removeKepada(id);
                } else {
                    addKepada(id, label, false, isSpecial);
                }
            });

            // Add custom external recipient
            $('#sk_btn_add_eksternal').on('click', function() {
                const $input = $('#sk_custom_eksternal_input');
                const val = $input.val().trim();
                if (val) {
                    addKepada(val, val, true, false);
                    $input.val('').focus();
                }
            });

            $('#sk_custom_eksternal_input').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#sk_btn_add_eksternal').trigger('click');
                }
            });

            // Add custom internal recipient
            $('#sk_btn_add_custom_internal').on('click', function() {
                const $input = $('#sk_custom_internal_input');
                const val = $input.val().trim();
                if (val) {
                    addKepada('custom:' + val, val, true, false);
                    $input.val('').focus();
                }
            });

            $('#sk_custom_internal_input').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#sk_btn_add_custom_internal').trigger('click');
                }
            });

            // Search filter for internal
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
            renderSelectedKepada();
        });
    </script>
@endpush
