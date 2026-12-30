@php
    $selectedPemeriksaIds = collect(old('pemeriksa_assignment_ids_ordered', old('pemeriksa_assignment_ids', [])))
        ->map(static fn ($id) => (string) $id)
        ->filter()
        ->values();

    if ($selectedPemeriksaIds->isEmpty()) {
        $selectedPemeriksaIds = ($memo->relationLoaded('pemeriksaApprovals') ? $memo->pemeriksaApprovals : $memo->approval)
            ->where('role', \App\Models\MemoApproval::ROLE_PEMERIKSA)
            ->sortBy('urutan')
            ->map(fn ($approval) => $memo->documentActorForApproval($approval)?->assignment_id
                ?? $approval->assignment_id
                ?? $approval->karyawan?->current_assignment_id)
            ->map(static fn ($id) => (string) $id)
            ->filter()
            ->values();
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

    $buildPemeriksaSearch = static function ($row) use ($buildMemoAssignmentLabel): string {
        return trim(implode(' ', array_filter([
            $buildMemoAssignmentLabel($row),
            $row->jabatan?->direktorat?->nama_direktorat ?? null,
        ])));
    };

    // Siapkan initial selected items untuk script
    $initialSelectedList = [];
    if (isset($pemeriksaCandidateList)) {
        $candidateMap = collect($pemeriksaCandidateList)->keyBy(fn($item) => (string) $item->id);
        foreach ($selectedPemeriksaIds as $id) {
            if ($candidateMap->has($id)) {
                $row = $candidateMap->get($id);
                $initialSelectedList[] = [
                    'id' => (string) $id,
                    'label' => $buildMemoAssignmentLabel($row),
                    'jabatan' => $row->jabatan?->nama_jabatan ?? '-',
                    'nama' => $row->karyawan?->nama_karyawan ?? '-',
                ];
            }
        }
    }
@endphp

@push('styles')
    <style>
        #modalPemeriksa .modal-dialog {
            margin-top: 2rem;
        }

        #modalPemeriksa .pemeriksa-selected-box {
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

        #modalPemeriksa .pemeriksa-chip {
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

        #modalPemeriksa .pemeriksa-chip-num {
            background-color: #0284c7;
            color: #ffffff;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            margin-right: 7px;
            flex-shrink: 0;
        }

        #modalPemeriksa .pemeriksa-chip-label {
            margin-right: 8px;
            line-height: 1.3;
        }

        #modalPemeriksa .pemeriksa-chip-remove {
            color: #64748b;
            cursor: pointer;
            font-size: 1.1rem;
            line-height: 1;
            padding: 0 2px;
            transition: color 0.15s ease;
            background: none;
            border: none;
        }

        #modalPemeriksa .pemeriksa-chip-remove:hover {
            color: #dc2626;
        }

        #modalPemeriksa .pemeriksa-candidate-list-wrapper {
            max-height: 165px;
            overflow-y: auto;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
        }

        #modalPemeriksa .pemeriksa-candidate-item {
            padding: 7px 12px;
            min-height: 52px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        #modalPemeriksa .pemeriksa-candidate-item:last-child {
            border-bottom: none;
        }

        #modalPemeriksa .pemeriksa-candidate-item:hover {
            background-color: #f1f5f9;
        }

        #modalPemeriksa .pemeriksa-candidate-item.is-selected {
            background-color: #f0fdf4;
            border-left: 3px solid #16a34a;
        }

        #modalPemeriksa .pemeriksa-candidate-item.is-selected:hover {
            background-color: #dcfce7;
        }
    </style>
@endpush

<div class="modal fade" id="modalPemeriksa" tabindex="-1" role="dialog" aria-labelledby="modalPemeriksaLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form method="POST" action="{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'updatePemeriksa', $memo->id_memo) }}" id="formUbahPemeriksa">
            @csrf
            @method('PUT')

            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalPemeriksaLabel">
                        <i class="fas fa-users-cog text-primary mr-1"></i> Ubah Pemeriksa Memorandum
                    </h5>

                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>

                <div class="modal-body px-4 py-3">
                    {{-- 1. BAGIAN ATAS: DAFTAR PEMERIKSA TERPILIH --}}
                    <div class="form-group mb-0">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="font-weight-bold text-dark mb-0">
                                <i class="fas fa-user-check text-primary mr-1"></i> Urutan Pemeriksa Terpilih
                            </label>
                            <span class="badge badge-info px-2 py-1" id="pemeriksa_count_badge">0 Pemeriksa Terpilih</span>
                        </div>

                        {{-- Container Box Chip --}}
                        <div class="pemeriksa-selected-box" id="pemeriksa_selected_box">
                            <span class="text-muted font-italic small" id="pemeriksa_empty_placeholder">
                                <i class="fas fa-info-circle mr-1"></i> Belum ada pemeriksa dipilih. Silakan pilih dari daftar pegawai di bawah.
                            </span>
                        </div>

                        {{-- Hidden inputs yang dikirim ke controller --}}
                        <div id="pemeriksa_hidden_inputs"></div>
                    </div>

                    {{-- 2. JARAK PEMISAH (CLEAN GAP) --}}
                    <div style="margin-top: 14px; margin-bottom: 10px; border-top: 1px dashed #cbd5e1;"></div>

                    {{-- 3. BAGIAN BAWAH: PANEL PENCARIAN & DAFTAR PEGAWAI MENEMPEL DI MODAL --}}
                    <div>
                        <label class="font-weight-bold text-dark mb-2">
                            <i class="fas fa-list-ul text-primary mr-1"></i> Pilih & Tambah Pemeriksa
                        </label>

                        {{-- Search Input --}}
                        <div class="input-group mb-2">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                            </div>
                            <input type="text" id="pemeriksa_search_input" class="form-control border-left-0"
                                placeholder="Ketik nama pegawai, jabatan, atau divisi untuk mencari...">
                            <div class="input-group-append" id="pemeriksa_search_clear_wrapper" style="display: none;">
                                <button type="button" class="btn btn-outline-secondary" id="pemeriksa_search_clear" title="Bersihkan pencarian">
                                    &times;
                                </button>
                            </div>
                        </div>

                        {{-- Candidate List Wrapper --}}
                        <div class="pemeriksa-candidate-list-wrapper" id="pemeriksa_candidate_list">
                            @if (isset($pemeriksaCandidateList) && count($pemeriksaCandidateList) > 0)
                                @foreach ($pemeriksaCandidateList as $row)
                                    @php
                                        $rowId = (string) $row->id;
                                        $fullLabel = $buildMemoAssignmentLabel($row);
                                        $searchString = strtolower($buildPemeriksaSearch($row));
                                        $namaJabatan = $row->jabatan?->nama_jabatan ?? '-';
                                        $namaPegawai = $row->karyawan?->nama_karyawan ?? '-';
                                        $direktorat = $row->jabatan?->direktorat?->nama_direktorat ?? '';
                                    @endphp
                                    <div class="pemeriksa-candidate-item"
                                        data-id="{{ $rowId }}"
                                        data-search="{{ $searchString }}"
                                        data-label="{{ $fullLabel }}"
                                        data-jabatan="{{ $namaJabatan }}"
                                        data-nama="{{ $namaPegawai }}">
                                        <div class="d-flex flex-column mr-2">
                                            <span class="font-weight-bold text-dark candidate-title" style="font-size: 0.9rem; line-height: 1.3;">
                                                {{ $fullLabel }}
                                            </span>
                                            @if (!empty($direktorat))
                                                <span class="text-muted small">
                                                    <i class="fas fa-building mr-1"></i>{{ $direktorat }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="candidate-action-col flex-shrink-0">
                                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 btn-add-candidate">
                                                <i class="fas fa-plus mr-1"></i> Tambah
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="p-3 text-center text-muted">
                                    <i class="fas fa-exclamation-circle mr-1"></i> Tidak ada data calon pemeriksa tersedia.
                                </div>
                            @endif

                            <div class="p-3 text-center text-muted" id="pemeriksa_not_found_msg" style="display: none;">
                                <i class="fas fa-search-minus mr-1"></i> Data pegawai tidak ditemukan dengan kata kunci tersebut.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-primary px-4" id="btn_submit_pemeriksa">
                        <i class="fas fa-save mr-1"></i> Simpan Pemeriksa
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        $(document).ready(function() {
            const $modalPemeriksa = $('#modalPemeriksa');
            const $selectedBox = $('#pemeriksa_selected_box');
            const $emptyPlaceholder = $('#pemeriksa_empty_placeholder');
            const $hiddenInputs = $('#pemeriksa_hidden_inputs');
            const $countBadge = $('#pemeriksa_count_badge');
            const $searchInput = $('#pemeriksa_search_input');
            const $clearSearchBtn = $('#pemeriksa_search_clear');
            const $clearSearchWrapper = $('#pemeriksa_search_clear_wrapper');
            const $candidateList = $('#pemeriksa_candidate_list');
            const $candidateItems = $candidateList.find('.pemeriksa-candidate-item');
            const $notFoundMsg = $('#pemeriksa_not_found_msg');
            const $submitBtn = $('#btn_submit_pemeriksa');

            // Data state urutan pemeriksa: array of objects { id, label, jabatan, nama }
            let selectedPemeriksa = @json($initialSelectedList);

            function renderSelectedPemeriksa() {
                // Bersihkan chip lama
                $selectedBox.find('.pemeriksa-chip').remove();
                $hiddenInputs.empty();

                if (selectedPemeriksa.length === 0) {
                    $emptyPlaceholder.show();
                    $countBadge.text('0 Pemeriksa Terpilih').removeClass('badge-success').addClass('badge-info');
                    $submitBtn.prop('disabled', true);
                } else {
                    $emptyPlaceholder.hide();
                    $countBadge.text(selectedPemeriksa.length + ' Pemeriksa Terpilih').removeClass('badge-info').addClass('badge-success');
                    $submitBtn.prop('disabled', false);

                    selectedPemeriksa.forEach(function(item, index) {
                        const orderNum = index + 1;
                        const $chip = $(`
                            <span class="pemeriksa-chip" data-id="${item.id}">
                                <span class="pemeriksa-chip-num">${orderNum}</span>
                                <span class="pemeriksa-chip-label">${escapeHtml(item.label)}</span>
                                <button type="button" class="pemeriksa-chip-remove" title="Hapus dari urutan">&times;</button>
                            </span>
                        `);

                        $chip.find('.pemeriksa-chip-remove').on('click', function(e) {
                            e.stopPropagation();
                            removePemeriksa(item.id);
                        });

                        $selectedBox.append($chip);

                        // Hidden input ganda sesuai validasi controller
                        $hiddenInputs.append(`<input type="hidden" name="pemeriksa_assignment_ids_ordered[]" value="${item.id}">`);
                        $hiddenInputs.append(`<input type="hidden" name="pemeriksa_assignment_ids[]" value="${item.id}">`);
                    });
                }

                // Update visual status pada candidate list di bawah
                updateCandidateListState();
            }

            function updateCandidateListState() {
                const selectedIdMap = {};
                selectedPemeriksa.forEach(function(item, idx) {
                    selectedIdMap[String(item.id)] = idx + 1;
                });

                $candidateItems.each(function() {
                    const $item = $(this);
                    const itemId = String($item.data('id'));
                    const $actionCol = $item.find('.candidate-action-col');

                    if (selectedIdMap[itemId]) {
                        const orderNum = selectedIdMap[itemId];
                        $item.addClass('is-selected');
                        $actionCol.html(`
                            <span class="badge badge-success px-2 py-1 font-weight-bold" style="font-size: 0.8rem;">
                                <i class="fas fa-check-circle mr-1"></i> Pemeriksa ${orderNum}
                            </span>
                        `);
                    } else {
                        $item.removeClass('is-selected');
                        $actionCol.html(`
                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 btn-add-candidate">
                                <i class="fas fa-plus mr-1"></i> Tambah
                            </button>
                        `);
                    }
                });
            }

            function addPemeriksa(id, label, jabatan, nama) {
                const strId = String(id);
                const exists = selectedPemeriksa.some(function(item) {
                    return String(item.id) === strId;
                });

                if (exists) {
                    return; // Hindari duplikasi
                }

                selectedPemeriksa.push({
                    id: strId,
                    label: label || 'Pegawai',
                    jabatan: jabatan || '-',
                    nama: nama || '-'
                });

                renderSelectedPemeriksa();
            }

            function removePemeriksa(id) {
                const strId = String(id);
                selectedPemeriksa = selectedPemeriksa.filter(function(item) {
                    return String(item.id) !== strId;
                });

                renderSelectedPemeriksa();
            }

            function escapeHtml(text) {
                return $('<div>').text(String(text || '')).html();
            }

            // Event handler klik pada baris candidate item
            $candidateList.on('click', '.pemeriksa-candidate-item', function(e) {
                const $item = $(this);
                const id = String($item.data('id'));
                const label = String($item.data('label') || '');
                const jabatan = String($item.data('jabatan') || '');
                const nama = String($item.data('nama') || '');

                const isAlreadySelected = selectedPemeriksa.some(function(item) {
                    return String(item.id) === id;
                });

                if (isAlreadySelected) {
                    // Jika diklik lagi pada yang sudah terpilih, hapus
                    removePemeriksa(id);
                } else {
                    // Jika belum, tambahkan ke urutan berikutnya
                    addPemeriksa(id, label, jabatan, nama);
                }
            });

            // Filter real-time pencarian pegawai dengan debounce ringan (60ms)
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

            // Tombol bersihkan pencarian
            $clearSearchBtn.on('click', function() {
                $searchInput.val('').trigger('keyup').focus();
            });

            // Reset search saat modal dibuka
            $modalPemeriksa.on('shown.bs.modal', function() {
                $searchInput.val('').trigger('keyup');
                renderSelectedPemeriksa();
            });

            // Validasi submit form
            $('#formUbahPemeriksa').on('submit', function(e) {
                if (selectedPemeriksa.length === 0) {
                    e.preventDefault();
                    alert('Harap pilih minimal 1 (satu) orang pemeriksa memorandum.');
                    return false;
                }
            });

            // Initial render
            renderSelectedPemeriksa();
        });
    </script>
@endpush
