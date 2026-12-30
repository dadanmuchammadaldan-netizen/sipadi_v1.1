{{-- ===================================================== --}}
{{-- MODAL: UBAH TEMBUSAN MEMO --}}
{{-- ===================================================== --}}

@php
    $selectedTembusanAssignmentIds = collect(old('tembusan_assignment_ids', []))
        ->map(static fn ($id) => (int) $id)
        ->filter(static fn ($id) => $id > 0)
        ->unique()
        ->values()
        ->all();

    if ($selectedTembusanAssignmentIds === []) {
        $selectedTembusanAssignmentIds = collect($memoTembusanRecipients ?? $memo->documentRecipients ?? [])
            ->where('recipient_type', \App\Models\DocumentRecipient::TYPE_ASSIGNMENT)
            ->pluck('assignment_id')
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    if ($selectedTembusanAssignmentIds === []) {
        $selectedTembusanAssignmentIds = $memo->tembusanMemo
            ->map(static fn ($row) => (int) ($row->assignment_id ?? $row->karyawan?->current_assignment_id ?? 0))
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

    $buildTembusanSearch = static function ($row): string {
        return trim(implode(' ', array_filter([
            $row->assignmentType?->display_name ?? $row->assignmentType?->code ?? null,
            $row->jabatan?->nama_jabatan ?? null,
            $row->karyawan?->nama_karyawan ?? null,
            $row->jabatan?->direktorat?->nama_direktorat ?? null,
        ])));
    };

    $initialTembusanItems = [];
    if (isset($assignmentCandidateList)) {
        $selectedLookup = array_flip($selectedTembusanAssignmentIds);
        foreach ($assignmentCandidateList as $row) {
            $rowId = (int) $row->id;
            if (isset($selectedLookup[$rowId])) {
                $initialTembusanItems[] = [
                    'id' => $rowId,
                    'label' => $buildMemoAssignmentLabel($row),
                ];
            }
        }
    }
@endphp

@push('styles')
    <style>
        #modalTembusan .modal-dialog {
            margin-top: 2rem;
        }

        #modalTembusan .tembusan-selected-box {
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

        #modalTembusan .tembusan-chip {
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

        #modalTembusan .tembusan-chip-label {
            margin-right: 8px;
            line-height: 1.3;
        }

        #modalTembusan .tembusan-chip-remove {
            color: #64748b;
            cursor: pointer;
            font-size: 1.1rem;
            line-height: 1;
            padding: 0 2px;
            transition: color 0.15s ease;
            background: none;
            border: none;
        }

        #modalTembusan .tembusan-chip-remove:hover {
            color: #dc2626;
        }

        #modalTembusan .tembusan-candidate-list-wrapper {
            max-height: 165px;
            overflow-y: auto;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
        }

        #modalTembusan .tembusan-candidate-item {
            padding: 7px 12px;
            min-height: 52px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        #modalTembusan .tembusan-candidate-item:last-child {
            border-bottom: none;
        }

        #modalTembusan .tembusan-candidate-item:hover {
            background-color: #f1f5f9;
        }

        #modalTembusan .tembusan-candidate-item.is-selected {
            background-color: #f0fdf4;
            border-left: 3px solid #16a34a;
        }

        #modalTembusan .tembusan-candidate-item.is-selected:hover {
            background-color: #dcfce7;
        }
    </style>
@endpush

<div class="modal fade" id="modalTembusan" tabindex="-1" role="dialog" aria-labelledby="modalTembusanLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form method="POST" action="{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'updateTembusan', $memo->id_memo) }}" id="formUbahTembusan">
            @csrf
            @method('PUT')

            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalTembusanLabel">
                        <i class="fas fa-copy text-primary mr-1"></i> Ubah Tembusan Memorandum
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
                            <span class="badge badge-info px-2 py-1" id="tembusan_count_badge">0 Tembusan Terpilih</span>
                        </div>

                        {{-- Container Box Chip --}}
                        <div class="tembusan-selected-box" id="tembusan_selected_box">
                            <span class="text-muted font-italic small" id="tembusan_empty_placeholder">
                                <i class="fas fa-info-circle mr-1"></i> Belum ada tembusan dipilih (opsional). Silakan pilih dari daftar pegawai di bawah.
                            </span>
                        </div>

                        {{-- Hidden inputs yang dikirim ke controller --}}
                        <div id="tembusan_hidden_inputs"></div>
                    </div>

                    {{-- 2. JARAK PEMISAH (CLEAN GAP) --}}
                    <div style="margin-top: 14px; margin-bottom: 10px; border-top: 1px dashed #cbd5e1;"></div>

                    {{-- 3. BAGIAN BAWAH: PANEL PENCARIAN & DAFTAR PEGAWAI MENEMPEL DI MODAL --}}
                    <div>
                        <label class="font-weight-bold text-dark mb-2">
                            <i class="fas fa-list-ul text-primary mr-1"></i> Pilih & Tambah Tembusan
                        </label>

                        {{-- Search Input --}}
                        <div class="input-group mb-2">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                            </div>
                            <input type="text" id="tembusan_search_input" class="form-control border-left-0"
                                placeholder="Ketik nama pegawai, jabatan, atau divisi untuk mencari...">
                            <div class="input-group-append" id="tembusan_search_clear_wrapper" style="display: none;">
                                <button type="button" class="btn btn-outline-secondary" id="tembusan_search_clear" title="Bersihkan pencarian">
                                    &times;
                                </button>
                            </div>
                        </div>

                        {{-- Candidate List Wrapper (Max 3 baris terlihat) --}}
                        <div class="tembusan-candidate-list-wrapper" id="tembusan_candidate_list">
                            @if (isset($assignmentCandidateList) && count($assignmentCandidateList) > 0)
                                @foreach ($assignmentCandidateList as $row)
                                    @php
                                        $rowId = (int) $row->id;
                                        $label = $buildMemoAssignmentLabel($row);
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

                            <div class="p-3 text-center text-muted" id="tembusan_not_found_msg" style="display: none;">
                                <i class="fas fa-search-minus mr-1"></i> Pegawai tidak ditemukan dengan kata kunci tersebut.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-primary px-4">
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
            const $modalTembusan = $('#modalTembusan');
            const $selectedBox = $('#tembusan_selected_box');
            const $emptyPlaceholder = $('#tembusan_empty_placeholder');
            const $hiddenInputsContainer = $('#tembusan_hidden_inputs');
            const $countBadge = $('#tembusan_count_badge');
            const $searchInput = $('#tembusan_search_input');
            const $clearSearchBtn = $('#tembusan_search_clear');
            const $clearSearchWrapper = $('#tembusan_search_clear_wrapper');
            const $candidateList = $('#tembusan_candidate_list');
            const $candidateItems = $candidateList.find('.tembusan-candidate-item');
            const $notFoundMsg = $('#tembusan_not_found_msg');

            let selectedList = @json($initialTembusanItems);

            function renderSelectedTembusan() {
                $selectedBox.find('.tembusan-chip').remove();
                $hiddenInputsContainer.empty();

                const count = selectedList.length;
                $countBadge.text(count + ' Tembusan Terpilih');

                if (count === 0) {
                    $emptyPlaceholder.show();
                } else {
                    $emptyPlaceholder.hide();

                    selectedList.forEach(function(item) {
                        const $chip = $(`
                            <span class="tembusan-chip" data-id="${item.id}">
                                <i class="fas fa-copy text-primary mr-1"></i>
                                <span class="tembusan-chip-label">${escapeHtml(item.label)}</span>
                                <button type="button" class="tembusan-chip-remove" title="Hapus dari tembusan">&times;</button>
                            </span>
                        `);
                        $selectedBox.append($chip);

                        $hiddenInputsContainer.append(
                            `<input type="hidden" name="tembusan_assignment_ids[]" value="${item.id}">`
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
            $selectedBox.on('click', '.tembusan-chip-remove', function(e) {
                e.stopPropagation();
                const removeId = String($(this).closest('.tembusan-chip').data('id'));
                selectedList = selectedList.filter(function(item) {
                    return String(item.id) !== removeId;
                });
                renderSelectedTembusan();
            });

            // Toggle candidate on click
            $candidateList.on('click', '.tembusan-candidate-item', function() {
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

                renderSelectedTembusan();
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

            $modalTembusan.on('shown.bs.modal', function() {
                $searchInput.val('').trigger('keyup');
                renderSelectedTembusan();
            });

            renderSelectedTembusan();
        });
    </script>
@endpush
