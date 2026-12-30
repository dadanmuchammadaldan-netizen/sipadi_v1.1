{{-- ===================================================== --}}
{{-- MODAL: UBAH PENANDATANGAN MEMO --}}
{{-- ===================================================== --}}

@php
    $buildPenandatanganLabel = static function ($row): string {
        $assignmentType = trim((string) ($row->assignmentType?->display_name ?? $row->assignmentType?->code ?? ''));
        $jabatan = trim((string) ($row->jabatan?->nama_jabatan ?? '-'));
        $nama = trim((string) ($row->karyawan?->nama_karyawan ?? '-'));
        $normalizedAssignmentType = strtoupper(str_replace(['.', '-', '_', ' '], '', $assignmentType));

        if ($normalizedAssignmentType === 'DEFINITIF') {
            $assignmentType = '';
        }

        $jabatanLabel = trim(implode(' ', array_filter([$assignmentType, $jabatan])));

        return trim(implode(' - ', array_filter([
            $jabatanLabel,
            $nama,
        ])));
    };

    $buildPenandatanganSearch = static function ($row): string {
        return trim(implode(' ', array_filter([
            $row->assignmentType?->display_name ?? $row->assignmentType?->code ?? null,
            $row->jabatan?->nama_jabatan ?? null,
            $row->karyawan?->nama_karyawan ?? null,
            $row->jabatan?->direktorat?->nama_direktorat ?? null,
        ])));
    };

    $buildPenandatanganMeta = static function ($row): array {
        $kodeJabatan = trim((string) ($row->jabatan?->kodeJabatan?->first(fn ($kode) => (int) ($kode->status_id ?? 0) === 1 && filled($kode->kode_jabatan))?->kode_jabatan ?? ''));

        return [
            'has_kode_jabatan' => $kodeJabatan !== '',
            'kode_jabatan' => $kodeJabatan,
        ];
    };

    $currentPenandatanganId = (int) old('penandatangan_assignment_id',
        $memo->documentActors->firstWhere('actor_role', \App\Models\DocumentActor::ROLE_SIGNER)?->assignment_id
        ?? $memo->penandatanganKaryawan?->current_assignment_id
    );

    $initialPenandatanganItem = null;
    if (isset($penandatanganList)) {
        foreach ($penandatanganList as $row) {
            if ((int) $row->id === $currentPenandatanganId) {
                $meta = $buildPenandatanganMeta($row);
                $initialPenandatanganItem = [
                    'id' => (int) $row->id,
                    'label' => $buildPenandatanganLabel($row),
                    'has_kode_jabatan' => $meta['has_kode_jabatan'],
                ];
                break;
            }
        }
    }
@endphp

@push('styles')
    <style>
        #modalPenandatangan .modal-dialog {
            margin-top: 2rem;
        }

        #modalPenandatangan .penandatangan-selected-box {
            min-height: 54px;
            background-color: #f8fafc;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            padding: 8px 12px;
            display: flex;
            align-items: center;
        }

        #modalPenandatangan .penandatangan-chip {
            background-color: #e0f2fe;
            border: 1px solid #7dd3fc;
            color: #0369a1;
            border-radius: 6px;
            padding: 6px 12px;
            display: inline-flex;
            align-items: center;
            font-size: 0.88rem;
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }

        #modalPenandatangan .penandatangan-candidate-list-wrapper {
            max-height: 165px;
            overflow-y: auto;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
        }

        #modalPenandatangan .penandatangan-candidate-item {
            padding: 7px 12px;
            min-height: 52px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        #modalPenandatangan .penandatangan-candidate-item:last-child {
            border-bottom: none;
        }

        #modalPenandatangan .penandatangan-candidate-item:hover {
            background-color: #f1f5f9;
        }

        #modalPenandatangan .penandatangan-candidate-item.is-selected {
            background-color: #f0fdf4;
            border-left: 3px solid #16a34a;
        }

        #modalPenandatangan .penandatangan-candidate-item.is-selected:hover {
            background-color: #dcfce7;
        }
    </style>
@endpush

<div class="modal fade" id="modalPenandatangan" tabindex="-1" role="dialog" aria-labelledby="modalPenandatanganLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form method="POST" action="{{ route(($kpPrefix ?? 'kotakproses.memorandum.').'updatePenandatangan', $memo->id_memo) }}" id="formUbahPenandatangan">
            @csrf
            @method('PUT')

            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalPenandatanganLabel">
                        <i class="fas fa-file-signature text-primary mr-1"></i> Ubah Penandatangan Memorandum
                    </h5>

                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>

                <div class="modal-body px-4 py-3">
                    {{-- 1. BAGIAN ATAS: PENANDATANGAN TERPILIH --}}
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark mb-2">
                            <i class="fas fa-user-check text-primary mr-1"></i> Penandatangan Terpilih Saat Ini
                        </label>

                        <div class="penandatangan-selected-box" id="penandatangan_selected_box">
                            <span class="text-muted font-italic small" id="penandatangan_empty_placeholder" style="display: none;">
                                <i class="fas fa-info-circle mr-1"></i> Belum ada penandatangan dipilih. Silakan pilih dari daftar pejabat di bawah.
                            </span>
                        </div>

                        <input type="hidden" name="penandatangan_assignment_id" id="penandatangan_hidden_input" value="{{ $currentPenandatanganId }}">

                        <div id="memo_penandatangan_modal_warning" class="alert alert-warning py-1 px-2 mt-2 small font-weight-bold" style="display: none;">
                            <i class="fas fa-exclamation-triangle mr-1"></i> Penandatangan ini belum memiliki kode jabatan aktif.
                        </div>
                    </div>

                    {{-- 2. JARAK PEMISAH (CLEAN GAP) --}}
                    <div style="margin-top: 14px; margin-bottom: 10px; border-top: 1px dashed #cbd5e1;"></div>

                    {{-- 3. BAGIAN BAWAH: PANEL PENCARIAN & DAFTAR PEJABAT MENEMPEL DI MODAL --}}
                    <div>
                        <label class="font-weight-bold text-dark mb-2">
                            <i class="fas fa-list-ul text-primary mr-1"></i> Pilih Penandatangan
                        </label>

                        {{-- Search Input --}}
                        <div class="input-group mb-2">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
                            </div>
                            <input type="text" id="penandatangan_search_input" class="form-control border-left-0"
                                placeholder="Ketik nama pejabat, jabatan, atau divisi untuk mencari...">
                            <div class="input-group-append" id="penandatangan_search_clear_wrapper" style="display: none;">
                                <button type="button" class="btn btn-outline-secondary" id="penandatangan_search_clear" title="Bersihkan pencarian">
                                    &times;
                                </button>
                            </div>
                        </div>

                        {{-- Candidate List Wrapper (Max 3 baris terlihat) --}}
                        <div class="penandatangan-candidate-list-wrapper" id="penandatangan_candidate_list">
                            @if (isset($penandatanganList) && count($penandatanganList) > 0)
                                @foreach ($penandatanganList as $row)
                                    @php
                                        $rowId = (int) $row->id;
                                        $label = $buildPenandatanganLabel($row);
                                        $meta = $buildPenandatanganMeta($row);
                                        $searchString = strtolower($buildPenandatanganSearch($row));
                                        $direktorat = $row->jabatan?->direktorat?->nama_direktorat ?? '';
                                    @endphp
                                    <div class="penandatangan-candidate-item"
                                        data-id="{{ $rowId }}"
                                        data-search="{{ $searchString }}"
                                        data-label="{{ $label }}"
                                        data-has-kode="{{ $meta['has_kode_jabatan'] ? '1' : '0' }}">
                                        <div class="d-flex flex-column mr-2">
                                            <span class="font-weight-bold text-dark" style="font-size: 0.9rem; line-height: 1.3;">
                                                {{ $label }}
                                            </span>
                                            <div class="small">
                                                @if (!empty($direktorat))
                                                    <span class="text-muted mr-2"><i class="fas fa-building mr-1"></i>{{ $direktorat }}</span>
                                                @endif
                                                @if (!$meta['has_kode_jabatan'])
                                                    <span class="text-danger font-weight-bold"><i class="fas fa-exclamation-circle mr-1"></i>Kode jabatan belum tersedia</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="candidate-action-col flex-shrink-0">
                                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3">
                                                Pilih
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="p-3 text-center text-muted">
                                    <i class="fas fa-exclamation-circle mr-1"></i> Tidak ada data calon penandatangan tersedia.
                                </div>
                            @endif

                            <div class="p-3 text-center text-muted" id="penandatangan_not_found_msg" style="display: none;">
                                <i class="fas fa-search-minus mr-1"></i> Pejabat tidak ditemukan dengan kata kunci tersebut.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-primary px-4" id="btn_submit_penandatangan">
                        <i class="fas fa-save mr-1"></i> Simpan Penandatangan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        $(document).ready(function() {
            const $modalPenandatangan = $('#modalPenandatangan');
            const $selectedBox = $('#penandatangan_selected_box');
            const $emptyPlaceholder = $('#penandatangan_empty_placeholder');
            const $hiddenInput = $('#penandatangan_hidden_input');
            const $warning = $('#memo_penandatangan_modal_warning');
            const $submitBtn = $('#btn_submit_penandatangan');
            const $searchInput = $('#penandatangan_search_input');
            const $clearSearchBtn = $('#penandatangan_search_clear');
            const $clearSearchWrapper = $('#penandatangan_search_clear_wrapper');
            const $candidateList = $('#penandatangan_candidate_list');
            const $candidateItems = $candidateList.find('.penandatangan-candidate-item');
            const $notFoundMsg = $('#penandatangan_not_found_msg');

            let currentItem = @json($initialPenandatanganItem);

            function renderPenandatangan() {
                $selectedBox.find('.penandatangan-chip').remove();

                if (!currentItem || !currentItem.id) {
                    $emptyPlaceholder.show();
                    $hiddenInput.val('');
                    $warning.hide();
                    $submitBtn.prop('disabled', true);
                } else {
                    $emptyPlaceholder.hide();
                    $hiddenInput.val(currentItem.id);

                    const $chip = $(`
                        <span class="penandatangan-chip">
                            <i class="fas fa-pen-fancy text-primary mr-2"></i>
                            <span>${escapeHtml(currentItem.label)}</span>
                        </span>
                    `);
                    $selectedBox.append($chip);

                    if (!currentItem.has_kode_jabatan) {
                        $warning.show();
                        $submitBtn.prop('disabled', true);
                    } else {
                        $warning.hide();
                        $submitBtn.prop('disabled', false);
                    }
                }

                // Update candidate list buttons (O(N) native loop without heavy DOM operations)
                const currentId = currentItem ? String(currentItem.id) : '';
                $candidateItems.each(function() {
                    const $item = $(this);
                    const itemId = String($item.data('id'));
                    const $col = $item.find('.candidate-action-col');

                    if (itemId === currentId) {
                        $item.addClass('is-selected');
                        $col.html(`
                            <span class="badge badge-success px-2 py-1 font-weight-bold">
                                <i class="fas fa-check-circle mr-1"></i> Terpilih
                            </span>
                        `);
                    } else {
                        $item.removeClass('is-selected');
                        $col.html(`
                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3">
                                Pilih
                            </button>
                        `);
                    }
                });
            }

            function escapeHtml(text) {
                return $('<div>').text(String(text || '')).html();
            }

            // Click on candidate item
            $candidateList.on('click', '.penandatangan-candidate-item', function() {
                const $item = $(this);
                currentItem = {
                    id: String($item.data('id')),
                    label: String($item.data('label') || ''),
                    has_kode_jabatan: String($item.data('has-kode')) === '1'
                };
                renderPenandatangan();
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

            $modalPenandatangan.on('shown.bs.modal', function() {
                $searchInput.val('').trigger('keyup');
                renderPenandatangan();
            });

            renderPenandatangan();
        });
    </script>
@endpush
