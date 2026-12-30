{{-- ===================================================== --}}
{{-- MODAL: UBAH KEPADA MEMO --}}
{{-- ===================================================== --}}

@php
    $isAllEmployeeSelected = in_array('ALL_EMPLOYEE_SHS', old('kepada_assignment_ids', []), true)
        || trim((string) ($memo->kepada_custom ?? '')) === 'Seluruh Pegawai PT Sang Hyang Seri'
        || trim((string) ($memo->kepada_custom ?? '')) === 'Seluruh Pegawai';

    $selectedKepadaAssignmentIds = collect(old('kepada_assignment_ids', []))
        ->filter(static fn ($id) => $id !== 'ALL_EMPLOYEE_SHS')
        ->map(static fn ($id) => (int) $id)
        ->filter(static fn ($id) => $id > 0)
        ->unique()
        ->values()
        ->all();

    if (!$isAllEmployeeSelected && $selectedKepadaAssignmentIds === []) {
        $selectedKepadaAssignmentIds = collect($memo->documentRecipients ?? [])
            ->where('recipient_group', \App\Models\DocumentRecipient::GROUP_KEPADA)
            ->where('recipient_type', \App\Models\DocumentRecipient::TYPE_ASSIGNMENT)
            ->pluck('assignment_id')
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    if (!$isAllEmployeeSelected && $selectedKepadaAssignmentIds === []) {
        $selectedKepadaAssignmentIds = $memo->penerima
            ->where('tipe', 'kepada')
            ->map(static fn ($row) => (int) ($row->karyawan?->current_assignment_id ?? 0))
            ->filter(static fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    $buildMemoAssignmentLabel = static function ($row): string {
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

    $buildKepadaSearch = static function ($row): string {
        return trim(implode(' ', array_filter([
            $row->assignmentType?->display_name ?? $row->assignmentType?->code ?? null,
            $row->jabatan?->nama_jabatan ?? null,
            $row->karyawan?->nama_karyawan ?? null,
            $row->jabatan?->direktorat?->nama_direktorat ?? null,
        ])));
    };

    $initialKepadaItems = [];
    if ($isAllEmployeeSelected) {
        $initialKepadaItems[] = [
            'id' => 'ALL_EMPLOYEE_SHS',
            'label' => 'Seluruh Pegawai PT Sang Hyang Seri',
        ];
    }

    if (isset($assignmentCandidateList)) {
        $selectedLookup = array_flip($selectedKepadaAssignmentIds);
        foreach ($assignmentCandidateList as $row) {
            $rowId = (int) $row->id;
            if (isset($selectedLookup[$rowId])) {
                $initialKepadaItems[] = [
                    'id' => (string) $rowId,
                    'label' => $buildMemoAssignmentLabel($row),
                ];
            }
        }
    }
@endphp

@push('styles')
    <style>
        #modalKepada .modal-dialog {
            margin-top: 2rem;
        }

        #modalKepada .kepada-selected-box {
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

        #modalKepada .kepada-chip {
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

        #modalKepada .kepada-chip.chip-all-employee {
            background-color: #fef3c7;
            border-color: #fcd34d;
            color: #92400e;
        }

        #modalKepada .kepada-chip-label {
            margin-right: 8px;
            line-height: 1.3;
        }

        #modalKepada .kepada-chip-remove {
            color: #64748b;
            cursor: pointer;
            font-size: 1.1rem;
            line-height: 1;
            padding: 0 2px;
            transition: color 0.15s ease;
            background: none;
            border: none;
        }

        #modalKepada .kepada-chip-remove:hover {
            color: #dc2626;
        }

        #modalKepada .kepada-candidate-list-wrapper {
            max-height: 165px;
            overflow-y: auto;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
        }

        #modalKepada .kepada-candidate-item {
            padding: 7px 12px;
            min-height: 52px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        #modalKepada .kepada-candidate-item:last-child {
            border-bottom: none;
        }

        #modalKepada .kepada-candidate-item:hover {
            background-color: #f1f5f9;
        }

        #modalKepada .kepada-candidate-item.item-all-employee {
            background-color: #fffbeb;
        }

        #modalKepada .kepada-candidate-item.item-all-employee:hover {
            background-color: #fef3c7;
        }

        #modalKepada .kepada-candidate-item.is-selected {
            background-color: #f0fdf4;
            border-left: 3px solid #16a34a;
        }

        #modalKepada .kepada-candidate-item.is-selected:hover {
            background-color: #dcfce7;
        }
    </style>
@endpush

<div class="modal fade" id="modalKepada" tabindex="-1" role="dialog" aria-labelledby="modalKepadaLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form method="POST" action="{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'updateKepada', $memo->id_memo) }}" id="formUbahKepada">
            @csrf
            @method('PUT')

            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalKepadaLabel">
                        <i class="fas fa-paper-plane text-primary mr-1"></i> Ubah Kepada / Tujuan Memorandum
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
                            <span class="badge badge-info px-2 py-1" id="kepada_count_badge">0 Tujuan Terpilih</span>
                        </div>

                        {{-- Container Box Chip --}}
                        <div class="kepada-selected-box" id="kepada_selected_box">
                            <span class="text-muted font-italic small" id="kepada_empty_placeholder">
                                <i class="fas fa-info-circle mr-1"></i> Belum ada tujuan dipilih. Silakan pilih dari opsi di bawah.
                            </span>
                        </div>

                        {{-- Hidden inputs yang dikirim ke controller --}}
                        <div id="kepada_hidden_inputs"></div>
                    </div>

                    {{-- 2. JARAK PEMISAH (CLEAN GAP) --}}
                    <div style="margin-top: 14px; margin-bottom: 10px; border-top: 1px dashed #cbd5e1;"></div>

                    {{-- 3. BAGIAN BAWAH: PANEL PENCARIAN & DAFTAR PENERIMA MENEMPEL DI MODAL --}}
                    <div>
                        <label class="font-weight-bold text-dark mb-2">
                            <i class="fas fa-list-ul text-primary mr-1"></i> Pilih Tujuan / Kepada
                        </label>

                        {{-- Search Input --}}
                        <div class="input-group mb-2">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                            </div>
                            <input type="text" id="kepada_search_input" class="form-control border-left-0"
                                placeholder="Ketik nama pegawai, jabatan, divisi, atau 'seluruh pegawai'...">
                            <div class="input-group-append" id="kepada_search_clear_wrapper" style="display: none;">
                                <button type="button" class="btn btn-outline-secondary" id="kepada_search_clear" title="Bersihkan pencarian">
                                    &times;
                                </button>
                            </div>
                        </div>

                        {{-- Candidate List Wrapper (Max 3 baris terlihat) --}}
                        <div class="kepada-candidate-list-wrapper" id="kepada_candidate_list">
                            {{-- OPSI SPESIAL 1: SELURUH PEGAWAI PT SANG HYANG SERI --}}
                            <div class="kepada-candidate-item item-all-employee"
                                data-id="ALL_EMPLOYEE_SHS"
                                data-search="seluruh pegawai pt sang hyang seri all employee shs semua pegawai"
                                data-label="Seluruh Pegawai PT Sang Hyang Seri">
                                <div class="d-flex flex-column mr-2">
                                    <span class="font-weight-bold text-dark" style="font-size: 0.9rem; line-height: 1.3;">
                                        <i class="fas fa-globe text-warning mr-1"></i> Seluruh Pegawai PT Sang Hyang Seri
                                    </span>
                                    <small class="text-muted">Siaran memorandum terbuka untuk seluruh pegawai perusahaan</small>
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
                                        $label = $buildMemoAssignmentLabel($row);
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

                            <div class="p-3 text-center text-muted" id="kepada_not_found_msg" style="display: none;">
                                <i class="fas fa-search-minus mr-1"></i> Tujuan tidak ditemukan dengan kata kunci tersebut.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-primary px-4" id="btn_submit_kepada">
                        <i class="fas fa-save mr-1"></i> Simpan Kepada
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        $(document).ready(function() {
            const $modalKepada = $('#modalKepada');
            const $selectedBox = $('#kepada_selected_box');
            const $emptyPlaceholder = $('#kepada_empty_placeholder');
            const $hiddenInputsContainer = $('#kepada_hidden_inputs');
            const $countBadge = $('#kepada_count_badge');
            const $submitBtn = $('#btn_submit_kepada');
            const $searchInput = $('#kepada_search_input');
            const $clearSearchBtn = $('#kepada_search_clear');
            const $clearSearchWrapper = $('#kepada_search_clear_wrapper');
            const $candidateList = $('#kepada_candidate_list');
            const $candidateItems = $candidateList.find('.kepada-candidate-item');
            const $notFoundMsg = $('#kepada_not_found_msg');

            let selectedList = @json($initialKepadaItems);

            function renderSelectedKepada() {
                $selectedBox.find('.kepada-chip').remove();
                $hiddenInputsContainer.empty();

                const count = selectedList.length;
                $countBadge.text(count + ' Tujuan Terpilih');

                if (count === 0) {
                    $emptyPlaceholder.show();
                    $submitBtn.prop('disabled', true);
                } else {
                    $emptyPlaceholder.hide();
                    $submitBtn.prop('disabled', false);

                    selectedList.forEach(function(item) {
                        const isAllEmployee = String(item.id) === 'ALL_EMPLOYEE_SHS';
                        const chipClass = isAllEmployee ? 'kepada-chip chip-all-employee' : 'kepada-chip';
                        const iconClass = isAllEmployee ? 'fas fa-globe text-warning mr-1' : 'fas fa-user text-primary mr-1';

                        const $chip = $(`
                            <span class="${chipClass}" data-id="${item.id}">
                                <i class="${iconClass}"></i>
                                <span class="kepada-chip-label">${escapeHtml(item.label)}</span>
                                <button type="button" class="kepada-chip-remove" title="Hapus dari tujuan">&times;</button>
                            </span>
                        `);
                        $selectedBox.append($chip);

                        $hiddenInputsContainer.append(
                            `<input type="hidden" name="kepada_assignment_ids[]" value="${item.id}">`
                        );
                    });
                }

                // Fast O(1) set lookup to update candidate buttons
                const selectedMap = {};
                selectedList.forEach(function(item) {
                    selectedMap[String(item.id)] = true;
                });

                $candidateItems.each(function() {
                    const $item = $(this);
                    const itemId = String($item.data('id'));
                    const isSelected = !!selectedMap[itemId];
                    const $col = $item.find('.candidate-action-col');

                    if (isSelected) {
                        $item.addClass('is-selected');
                        $col.html(`
                            <span class="badge badge-success px-2 py-1 font-weight-bold">
                                <i class="fas fa-check mr-1"></i> Terpilih
                            </span>
                        `);
                    } else {
                        $item.removeClass('is-selected');
                        $col.html(`
                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3">
                                <i class="fas fa-plus mr-1"></i> Tambah
                            </button>
                        `);
                    }
                });
            }

            function escapeHtml(text) {
                return $('<div>').text(String(text || '')).html();
            }

            // Remove chip on click
            $selectedBox.on('click', '.kepada-chip-remove', function(e) {
                e.stopPropagation();
                const removeId = String($(this).closest('.kepada-chip').data('id'));
                selectedList = selectedList.filter(function(item) {
                    return String(item.id) !== removeId;
                });
                renderSelectedKepada();
            });

            // Toggle candidate on click
            $candidateList.on('click', '.kepada-candidate-item', function() {
                const $item = $(this);
                const itemId = String($item.data('id'));
                const itemLabel = String($item.data('label') || '');

                const existingIndex = selectedList.findIndex(function(it) {
                    return String(it.id) === itemId;
                });

                if (existingIndex > -1) {
                    selectedList.splice(existingIndex, 1);
                } else {
                    selectedList.push({
                        id: itemId,
                        label: itemLabel
                    });
                }

                renderSelectedKepada();
            });

            // Fast debounced search
            let searchTimeout;
            $searchInput.on('input keyup', function() {
                clearTimeout(searchTimeout);
                const query = String($(this).val() || '').toLowerCase().trim();

                if (query.length > 0) {
                    $clearSearchWrapper.show();
                } else {
                    $clearSearchWrapper.hide();
                }

                searchTimeout = setTimeout(function() {
                    let visibleCount = 0;
                    $candidateItems.each(function() {
                        const searchData = String(this.dataset.search || '');
                        if (!query || searchData.includes(query)) {
                            this.style.display = '';
                            visibleCount++;
                        } else {
                            this.style.display = 'none';
                        }
                    });

                    $notFoundMsg.toggle(visibleCount === 0);
                }, 60);
            });

            $clearSearchBtn.on('click', function() {
                $searchInput.val('').trigger('keyup').focus();
            });

            $modalKepada.on('shown.bs.modal', function() {
                $searchInput.val('').trigger('keyup');
                renderSelectedKepada();
            });

            renderSelectedKepada();
        });
    </script>
@endpush
