{{-- ===================================================== --}}
{{-- MODAL: UBAH PEMERIKSA SURAT KELUAR (SSOT STANDARDIZED) --}}
{{-- ===================================================== --}}

@php
    $canonicalReviewerActors = ($surat->relationLoaded('documentActors')
        ? $surat->documentActors->where('actor_role', \App\Models\DocumentActor::ROLE_REVIEWER)
        : \App\Models\DocumentActor::query()
            ->with('assignment.assignmentType', 'assignment.jabatan.direktorat', 'assignment.karyawan')
            ->where('document_type', 'surat_keluar')
            ->where('document_id', (int) $surat->id_surat_keluar)
            ->where('actor_role', \App\Models\DocumentActor::ROLE_REVIEWER)
            ->orderBy('actor_sequence')
            ->get()
    )->values();

    $selectedPemeriksaIds = old(
        'pemeriksa_ids_ordered',
        old(
            'pemeriksa_ids',
            $canonicalReviewerActors->pluck('assignment_id')->all()
        )
    );

    if (empty($selectedPemeriksaIds) && !empty($surat->pemeriksa_id)) {
        $selectedPemeriksaIds = [$surat->pemeriksa_id];
    }

    if (!is_array($selectedPemeriksaIds)) {
        $selectedPemeriksaIds = [$selectedPemeriksaIds];
    }

    $selectedPemeriksaIds = array_values(array_unique(array_filter(array_map('intval', $selectedPemeriksaIds))));

    $buildPemeriksaAssignmentLabel = static function ($row): string {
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

    $buildPemeriksaSearch = static function ($row) use ($buildPemeriksaAssignmentLabel): string {
        return trim(implode(' ', array_filter([
            $buildPemeriksaAssignmentLabel($row),
            $row->jabatan?->direktorat?->nama_direktorat ?? null,
            $row->karyawan?->nik ?? null,
        ])));
    };

    // Siapkan initial selected items untuk script
    $initialSelectedPemeriksaList = [];
    if (isset($pemeriksaCandidateList) && count($pemeriksaCandidateList) > 0) {
        $candidateMap = collect($pemeriksaCandidateList)->keyBy(fn($item) => (int) $item->id);
        foreach ($selectedPemeriksaIds as $id) {
            if ($candidateMap->has($id)) {
                $row = $candidateMap->get($id);
                $initialSelectedPemeriksaList[] = [
                    'id' => (int) $id,
                    'label' => $buildPemeriksaAssignmentLabel($row),
                    'jabatan' => $row->jabatan?->nama_jabatan ?? '-',
                    'nama' => $row->karyawan?->nama_karyawan ?? '-',
                ];
            }
        }
    }

    if (empty($initialSelectedPemeriksaList) && $canonicalReviewerActors->isNotEmpty()) {
        foreach ($canonicalReviewerActors as $actor) {
            if ($actor->assignment) {
                $row = $actor->assignment;
                $initialSelectedPemeriksaList[] = [
                    'id' => (int) $row->id,
                    'label' => $buildPemeriksaAssignmentLabel($row),
                    'jabatan' => $row->jabatan?->nama_jabatan ?? '-',
                    'nama' => $row->karyawan?->nama_karyawan ?? '-',
                ];
            }
        }
    }
@endphp

@push('styles')
    <style>
        #modalPemeriksaSuratKeluar .modal-dialog {
            margin-top: 2rem;
        }

        #modalPemeriksaSuratKeluar .pemeriksa-selected-box {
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

        #modalPemeriksaSuratKeluar .pemeriksa-chip {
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

        #modalPemeriksaSuratKeluar .pemeriksa-chip-num {
            background: #0284c7;
            color: #ffffff;
            border-radius: 999px;
            width: 20px;
            height: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            margin-right: 6px;
            font-weight: 700;
        }

        #modalPemeriksaSuratKeluar .pemeriksa-chip-label {
            margin-right: 8px;
            line-height: 1.3;
        }

        #modalPemeriksaSuratKeluar .pemeriksa-chip-remove {
            color: #64748b;
            cursor: pointer;
            font-size: 1.1rem;
            line-height: 1;
            padding: 0 2px;
            transition: color 0.15s ease;
            background: none;
            border: none;
        }

        #modalPemeriksaSuratKeluar .pemeriksa-chip-remove:hover {
            color: #dc2626;
        }

        #modalPemeriksaSuratKeluar .pemeriksa-candidate-list-wrapper {
            max-height: 165px;
            overflow-y: auto;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
        }

        #modalPemeriksaSuratKeluar .pemeriksa-candidate-item {
            padding: 7px 12px;
            min-height: 52px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        #modalPemeriksaSuratKeluar .pemeriksa-candidate-item:last-child {
            border-bottom: none;
        }

        #modalPemeriksaSuratKeluar .pemeriksa-candidate-item:hover {
            background-color: #f1f5f9;
        }

        #modalPemeriksaSuratKeluar .pemeriksa-candidate-item.is-selected {
            background-color: #f0fdf4;
            border-left: 3px solid #16a34a;
        }

        #modalPemeriksaSuratKeluar .pemeriksa-candidate-item.is-selected:hover {
            background-color: #dcfce7;
        }
    </style>
@endpush

<div class="modal fade" id="modalPemeriksaSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalPemeriksaSuratKeluarLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <form method="POST" action="{{ route('kotakproses.suratkeluar.updatePemeriksa', $surat->id_surat_keluar) }}" id="formUbahPemeriksaSuratKeluar"
            onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menyimpan...'; } }, 10); }">
            @csrf
            @method('PUT')

            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalPemeriksaSuratKeluarLabel">
                        <i class="fas fa-users-cog text-primary mr-1"></i> Ubah Pemeriksa Surat Keluar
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
                            <span class="badge badge-info px-2 py-1" id="sk_pemeriksa_count_badge">0 Pemeriksa Terpilih</span>
                        </div>

                        {{-- Container Box Chip --}}
                        <div class="pemeriksa-selected-box" id="sk_pemeriksa_selected_box">
                            <span class="text-muted font-italic small" id="sk_pemeriksa_empty_placeholder">
                                <i class="fas fa-info-circle mr-1"></i> Belum ada pemeriksa dipilih. Silakan pilih dari daftar pegawai di bawah.
                            </span>
                        </div>

                        {{-- Hidden inputs yang dikirim ke controller --}}
                        <div id="sk_pemeriksa_hidden_inputs"></div>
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
                            <input type="text" id="sk_pemeriksa_search_input" class="form-control border-left-0"
                                placeholder="Ketik nama pegawai, jabatan, atau divisi untuk mencari...">
                            <div class="input-group-append" id="sk_pemeriksa_search_clear_wrapper" style="display: none;">
                                <button type="button" class="btn btn-outline-secondary" id="sk_pemeriksa_search_clear" title="Bersihkan pencarian">
                                    &times;
                                </button>
                            </div>
                        </div>

                        {{-- Candidate List Wrapper --}}
                        <div class="pemeriksa-candidate-list-wrapper" id="sk_pemeriksa_candidate_list">
                            @if (isset($pemeriksaCandidateList) && count($pemeriksaCandidateList) > 0)
                                @foreach ($pemeriksaCandidateList as $row)
                                    @php
                                        $rowId = (int) $row->id;
                                        $fullLabel = $buildPemeriksaAssignmentLabel($row);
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

                            <div class="p-3 text-center text-muted" id="sk_pemeriksa_not_found_msg" style="display: none;">
                                <i class="fas fa-search-minus mr-1"></i> Data pegawai tidak ditemukan dengan kata kunci tersebut.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-primary px-4 font-weight-bold" id="sk_btn_submit_pemeriksa">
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
            const $modalPemeriksa = $('#modalPemeriksaSuratKeluar');
            const $selectedBox = $('#sk_pemeriksa_selected_box');
            const $emptyPlaceholder = $('#sk_pemeriksa_empty_placeholder');
            const $hiddenInputs = $('#sk_pemeriksa_hidden_inputs');
            const $countBadge = $('#sk_pemeriksa_count_badge');
            const $searchInput = $('#sk_pemeriksa_search_input');
            const $clearSearchBtn = $('#sk_pemeriksa_search_clear');
            const $clearSearchWrapper = $('#sk_pemeriksa_search_clear_wrapper');
            const $candidateList = $('#sk_pemeriksa_candidate_list');
            const $candidateItems = $candidateList.find('.pemeriksa-candidate-item');
            const $notFoundMsg = $('#sk_pemeriksa_not_found_msg');
            const $submitBtn = $('#sk_btn_submit_pemeriksa');

            let selectedPemeriksa = @json($initialSelectedPemeriksaList);

            function escapeHtml(text) {
                if (!text) return '';
                return $('<div>').text(text).html();
            }

            function renderSelectedPemeriksa() {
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

                        $hiddenInputs.append(`<input type="hidden" name="pemeriksa_ids_ordered[]" value="${item.id}">`);
                        $hiddenInputs.append(`<input type="hidden" name="pemeriksa_ids[]" value="${item.id}">`);
                    });
                }

                updateCandidateListState();
            }

            function updateCandidateListState() {
                const selectedIdMap = {};
                selectedPemeriksa.forEach(function(item, idx) {
                    selectedIdMap[Number(item.id)] = idx + 1;
                });

                $candidateItems.each(function() {
                    const $item = $(this);
                    const itemId = Number($item.data('id'));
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
                const numId = Number(id);
                const exists = selectedPemeriksa.some(function(item) {
                    return Number(item.id) === numId;
                });

                if (!exists) {
                    selectedPemeriksa.push({
                        id: numId,
                        label: String(label),
                        jabatan: String(jabatan),
                        nama: String(nama)
                    });
                    renderSelectedPemeriksa();
                }
            }

            function removePemeriksa(id) {
                const numId = Number(id);
                selectedPemeriksa = selectedPemeriksa.filter(function(item) {
                    return Number(item.id) !== numId;
                });
                renderSelectedPemeriksa();
            }

            // Click pada list item untuk tambah / toggle
            $candidateList.on('click', '.pemeriksa-candidate-item', function(e) {
                const $item = $(this);
                const id = Number($item.data('id'));
                const label = $item.data('label');
                const jabatan = $item.data('jabatan');
                const nama = $item.data('nama');

                const isAlreadySelected = selectedPemeriksa.some(function(p) {
                    return Number(p.id) === id;
                });

                if (isAlreadySelected) {
                    removePemeriksa(id);
                } else {
                    addPemeriksa(id, label, jabatan, nama);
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
            renderSelectedPemeriksa();
        });
    </script>
@endpush
