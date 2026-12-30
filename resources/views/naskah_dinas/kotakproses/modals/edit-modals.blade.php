{{-- MODALS EDIT INLINE (ADOPSI UI/UX MEMORANDUM) --}}
@push('styles')
<style>
.nd-picker-modal .modal-header {
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    color: #1e293b;
}
.nd-picker-modal .modal-title {
    font-weight: 700;
    font-size: 1.05rem;
    color: #1e293b;
}
.nd-picker-selected-box {
    min-height: 52px;
    background-color: #f8fafc;
    border: 1.5px solid #cbd5e1;
    border-radius: 8px;
    padding: 8px 12px;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
}
.nd-picker-chip {
    background-color: #e0f2fe;
    border: 1px solid #7dd3fc;
    color: #0369a1;
    border-radius: 6px;
    padding: 5px 10px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.84rem;
    font-weight: 600;
}
.nd-picker-chip-num {
    background-color: #0284c7;
    color: #ffffff;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.72rem;
    flex-shrink: 0;
}
.nd-picker-chip-remove {
    background: transparent;
    border: 0;
    color: #0369a1;
    font-weight: 700;
    cursor: pointer;
    padding: 0 2px;
    line-height: 1;
}
.nd-picker-list {
    max-height: 260px;
    overflow-y: auto;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #ffffff;
}
.nd-picker-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 14px;
    border-bottom: 1px solid #f1f5f9;
}
.nd-picker-row:last-child {
    border-bottom: 0;
}
.nd-picker-row-title {
    font-weight: 700;
    font-size: 0.875rem;
    color: #1e293b;
}
.nd-picker-row-sub {
    font-size: 0.78rem;
    color: #64748b;
}
.nd-urutan-btn {
    width: 32px;
    height: 32px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
</style>
@endpush

{{-- 1. MODAL UBAH SIFAT --}}
<div class="modal fade nd-picker-modal" id="modalUbahSifat" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.updateSifat', $dokumen->id_dokumen) }}" method="POST">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-tag text-primary mr-2"></i>Ubah Sifat {{ $docTitle }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Sifat {{ $docTitle }}</label>
                        <select name="sifat" class="form-control" required>
                            @foreach ($sifatOptions as $sf)
                                <option value="{{ $sf->nama_sifatagenda }}" @selected(strcasecmp((string) $dokumen->sifat, (string) $sf->nama_sifatagenda) === 0)>
                                    {{ $sf->nama_sifatagenda }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 2. MODAL UBAH PERIHAL --}}
<div class="modal fade nd-picker-modal" id="modalUbahPerihal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.updatePerihal', $dokumen->id_dokumen) }}" method="POST">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-align-left text-primary mr-2"></i>Ubah Perihal {{ $docTitle }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Perihal</label>
                        <textarea name="perihal" class="form-control" rows="3" required>{{ $dokumen->perihal }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 3. MODAL UBAH PENANDATANGAN --}}
<div class="modal fade nd-picker-modal" id="modalUbahPenandatangan" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.updatePenandatangan', $dokumen->id_dokumen) }}" method="POST" id="formNdPenandatangan">
                @csrf @method('PUT')
                <input type="hidden" name="penandatangan_assignment_id" id="ndPenandatanganInput" value="{{ $dokumen->penandatangan_assignment_id }}">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-edit text-primary mr-2"></i>Ubah Penandatangan {{ $docTitle }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="font-weight-bold mb-2"><i class="fas fa-user-check text-primary mr-1"></i> Penandatangan Terpilih</div>
                    <div class="nd-picker-selected-box mb-3" id="ndPenandatanganSelectedBox">
                        <span class="nd-picker-chip">
                            <span class="nd-picker-chip-num">1</span>
                            <span id="ndPenandatanganSelectedLabel">
                                {{ $dokumen->penandatanganAssignment?->displayJabatanLabel() ?? '-' }} - {{ $dokumen->penandatangan?->nama_karyawan ?? '-' }}
                            </span>
                        </span>
                    </div>

                    <div class="font-weight-bold mb-2"><i class="fas fa-list text-primary mr-1"></i> Pilih Penandatangan</div>
                    <div class="input-group mb-2">
                        <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span></div>
                        <input type="text" class="form-control js-nd-picker-search" data-target="#ndPenandatanganList" placeholder="Ketik nama pegawai, jabatan, atau divisi untuk mencari...">
                    </div>
                    <div class="nd-picker-list" id="ndPenandatanganList">
                        @foreach ($assignmentOptions as $assign)
                            @php
                                $lbl = $assign->displayJabatanLabel() . ' - ' . ($assign->karyawan?->nama_karyawan ?? '-');
                                $dir = $assign->jabatan?->direktorat?->nama_direktorat ?? '';
                                $isCurrent = (int) $dokumen->penandatangan_assignment_id === (int) $assign->id;
                            @endphp
                            <div class="nd-picker-row" data-search="{{ strtolower($lbl . ' ' . $dir) }}">
                                <div>
                                    <div class="nd-picker-row-title">{{ $lbl }}</div>
                                    @if ($dir !== '')
                                        <div class="nd-picker-row-sub"><i class="far fa-building mr-1"></i>{{ $dir }}</div>
                                    @endif
                                </div>
                                <button type="button"
                                    class="btn btn-sm {{ $isCurrent ? 'btn-success' : 'btn-outline-primary' }} js-nd-select-single"
                                    data-id="{{ $assign->id }}"
                                    data-label="{{ $lbl }}">
                                    {{ $isCurrent ? 'Terpilih' : 'Pilih' }}
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan Penandatangan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 4. MODAL UBAH KEPADA / TUJUAN --}}
<div class="modal fade nd-picker-modal" id="modalUbahKepada" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.updateKepada', $dokumen->id_dokumen) }}" method="POST" id="formNdKepada">
                @csrf @method('PUT')
                <div id="ndKepadaHiddenInputs"></div>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-users text-primary mr-2"></i>Ubah Tujuan {{ $docTitle }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="font-weight-bold"><i class="fas fa-user-check text-primary mr-1"></i> Tujuan Terpilih</div>
                        <span class="badge badge-success px-2 py-1" id="ndKepadaCountBadge">0 Tujuan Terpilih</span>
                    </div>
                    <div class="nd-picker-selected-box mb-3" id="ndKepadaSelectedBox"></div>

                    <div class="input-group mb-2">
                        <input type="text" class="form-control" id="ndKepadaCustomInput" placeholder="Tambah penerima eksternal/custom (opsional)...">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-success" id="ndKepadaAddCustomBtn"><i class="fas fa-plus mr-1"></i>Tambah Custom</button>
                        </div>
                    </div>

                    <div class="font-weight-bold mb-2"><i class="fas fa-list text-primary mr-1"></i> Pilih &amp; Tambah Tujuan Internal</div>
                    <div class="input-group mb-2">
                        <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span></div>
                        <input type="text" class="form-control js-nd-picker-search" data-target="#ndKepadaList" placeholder="Ketik nama pegawai, jabatan, atau divisi untuk mencari...">
                    </div>
                    <div class="nd-picker-list" id="ndKepadaList">
                        <div class="nd-picker-row" data-search="seluruh pegawai pt sang hyang seri broadcast">
                            <div>
                                <div class="nd-picker-row-title text-primary">Seluruh Pegawai PT Sang Hyang Seri</div>
                                <div class="nd-picker-row-sub">Broadcast ke seluruh jabatan aktif</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary js-nd-multi-add"
                                data-picker="kepada" data-value="broadcast:all" data-label="Seluruh Pegawai PT Sang Hyang Seri">
                                + Tambah
                            </button>
                        </div>
                        @foreach ($assignmentOptions as $assign)
                            @php
                                $lbl = $assign->displayJabatanLabel() . ' - ' . ($assign->karyawan?->nama_karyawan ?? '-');
                                $dir = $assign->jabatan?->direktorat?->nama_direktorat ?? '';
                            @endphp
                            <div class="nd-picker-row" data-search="{{ strtolower($lbl . ' ' . $dir) }}">
                                <div>
                                    <div class="nd-picker-row-title">{{ $lbl }}</div>
                                    @if ($dir !== '')
                                        <div class="nd-picker-row-sub"><i class="far fa-building mr-1"></i>{{ $dir }}</div>
                                    @endif
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary js-nd-multi-add"
                                    data-picker="kepada" data-value="assign:{{ $assign->id }}" data-label="{{ $lbl }}">
                                    + Tambah
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan Tujuan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 5. MODAL UBAH TEMBUSAN --}}
<div class="modal fade nd-picker-modal" id="modalUbahTembusan" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.updateTembusan', $dokumen->id_dokumen) }}" method="POST" id="formNdTembusan">
                @csrf @method('PUT')
                <div id="ndTembusanHiddenInputs"></div>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-copy text-primary mr-2"></i>Ubah Tembusan {{ $docTitle }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="font-weight-bold"><i class="fas fa-user-check text-primary mr-1"></i> Tembusan Terpilih</div>
                        <span class="badge badge-success px-2 py-1" id="ndTembusanCountBadge">0 Tembusan Terpilih</span>
                    </div>
                    <div class="nd-picker-selected-box mb-3" id="ndTembusanSelectedBox"></div>

                    <div class="input-group mb-2">
                        <input type="text" class="form-control" id="ndTembusanCustomInput" placeholder="Tambah tembusan eksternal/custom (opsional)...">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-success" id="ndTembusanAddCustomBtn"><i class="fas fa-plus mr-1"></i>Tambah Custom</button>
                        </div>
                    </div>

                    <div class="font-weight-bold mb-2"><i class="fas fa-list text-primary mr-1"></i> Pilih &amp; Tambah Tembusan Internal</div>
                    <div class="input-group mb-2">
                        <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span></div>
                        <input type="text" class="form-control js-nd-picker-search" data-target="#ndTembusanList" placeholder="Ketik nama pegawai, jabatan, atau divisi untuk mencari...">
                    </div>
                    <div class="nd-picker-list" id="ndTembusanList">
                        @foreach ($assignmentOptions as $assign)
                            @php
                                $lbl = $assign->displayJabatanLabel() . ' - ' . ($assign->karyawan?->nama_karyawan ?? '-');
                                $dir = $assign->jabatan?->direktorat?->nama_direktorat ?? '';
                            @endphp
                            <div class="nd-picker-row" data-search="{{ strtolower($lbl . ' ' . $dir) }}">
                                <div>
                                    <div class="nd-picker-row-title">{{ $lbl }}</div>
                                    @if ($dir !== '')
                                        <div class="nd-picker-row-sub"><i class="far fa-building mr-1"></i>{{ $dir }}</div>
                                    @endif
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary js-nd-multi-add"
                                    data-picker="tembusan" data-value="assign:{{ $assign->id }}" data-label="{{ $lbl }}">
                                    + Tambah
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan Tembusan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 6. MODAL UBAH PEMERIKSA --}}
<div class="modal fade nd-picker-modal" id="modalUbahPemeriksa" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.updatePemeriksa', $dokumen->id_dokumen) }}" method="POST" id="formNdPemeriksa">
                @csrf @method('PUT')
                <div id="ndPemeriksaHiddenInputs"></div>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-users-cog text-primary mr-2"></i>Ubah Pemeriksa {{ $docTitle }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="font-weight-bold"><i class="fas fa-user-check text-primary mr-1"></i> Urutan Pemeriksa Terpilih</div>
                        <span class="badge badge-success px-2 py-1" id="ndPemeriksaCountBadge">0 Pemeriksa Terpilih</span>
                    </div>
                    <div class="nd-picker-selected-box mb-3" id="ndPemeriksaSelectedBox"></div>

                    <div class="font-weight-bold mb-2"><i class="fas fa-list text-primary mr-1"></i> Pilih &amp; Tambah Pemeriksa</div>
                    <div class="input-group mb-2">
                        <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span></div>
                        <input type="text" class="form-control js-nd-picker-search" data-target="#ndPemeriksaList" placeholder="Ketik nama pegawai, jabatan, atau divisi untuk mencari...">
                    </div>
                    <div class="nd-picker-list" id="ndPemeriksaList">
                        @foreach ($assignmentOptions as $assign)
                            @php
                                $lbl = $assign->displayJabatanLabel() . ' - ' . ($assign->karyawan?->nama_karyawan ?? '-');
                                $dir = $assign->jabatan?->direktorat?->nama_direktorat ?? '';
                            @endphp
                            <div class="nd-picker-row" data-search="{{ strtolower($lbl . ' ' . $dir) }}">
                                <div>
                                    <div class="nd-picker-row-title">{{ $lbl }}</div>
                                    @if ($dir !== '')
                                        <div class="nd-picker-row-sub"><i class="far fa-building mr-1"></i>{{ $dir }}</div>
                                    @endif
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary js-nd-multi-add"
                                    data-picker="pemeriksa" data-value="{{ $assign->id }}" data-label="{{ $lbl }}">
                                    + Tambah
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan Pemeriksa</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 7. MODAL UBAH URUTAN PEMERIKSA --}}
<div class="modal fade nd-picker-modal" id="modalUrutanPemeriksa" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.updatePemeriksaUrutan', $dokumen->id_dokumen) }}" method="POST">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-sort text-primary mr-2"></i>Ubah Urutan Pemeriksa {{ $docTitle }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-2">Gunakan tombol panah untuk mengatur urutan pemeriksaan (Pemeriksa 1 diproses terlebih dahulu).</p>
                    <table class="table table-bordered table-sm mb-0" id="ndUrutanTable">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-center" style="width: 56px;">No</th>
                                <th>Pemeriksa</th>
                                <th class="text-center" style="width: 100px;">Urutan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pemeriksaList as $app)
                                <tr>
                                    <td class="text-center font-weight-bold js-urutan-no">{{ $loop->iteration }}</td>
                                    <td>
                                        <input type="hidden" name="approval_ids[]" value="{{ $app->id }}">
                                        <strong>{{ $app->assignment?->displayJabatanLabel() ?? '-' }}</strong>
                                        @if ($app->karyawan?->nama_karyawan) - {{ $app->karyawan->nama_karyawan }} @endif
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-primary btn-sm nd-urutan-btn js-urutan-up" title="Naik"><i class="fas fa-arrow-up"></i></button>
                                        <button type="button" class="btn btn-outline-primary btn-sm nd-urutan-btn js-urutan-down" title="Turun"><i class="fas fa-arrow-down"></i></button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan Urutan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 8. MODAL LAMPIRAN --}}
<div class="modal fade nd-picker-modal" id="modalLampiran" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('naskah-dinas.kotakproses.lampiran.store', $dokumen->id_dokumen) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-paperclip text-success mr-2"></i>Tambah Lampiran</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Pilih File Lampiran</label>
                        <input type="file" name="lampiran[]" class="form-control-file" multiple required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png">
                        <small class="text-muted">PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, PNG. Maksimal 10MB per file.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-upload mr-1"></i>Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL BATALKAN dirender di show.blade.php agar tersedia untuk Konseptor, Pemeriksa, & Penandatangan --}}

@php
    $initialKepada = $kepadaList->map(static fn ($p) => [
        'value' => $p->assignment_id ? 'assign:' . $p->assignment_id : (string) $p->nama_custom,
        'label' => $p->nama_custom ?: (($p->jabatan_snapshot ?: ($p->assignment?->displayJabatanLabel() ?? '-')) . ($p->karyawan?->nama_karyawan ? ' - ' . $p->karyawan->nama_karyawan : '')),
    ])->values()->all();

    $initialTembusan = $tembusanList->map(static fn ($p) => [
        'value' => $p->assignment_id ? 'assign:' . $p->assignment_id : (string) $p->nama_custom,
        'label' => $p->nama_custom ?: (($p->jabatan_snapshot ?: ($p->assignment?->displayJabatanLabel() ?? '-')) . ($p->karyawan?->nama_karyawan ? ' - ' . $p->karyawan->nama_karyawan : '')),
    ])->values()->all();

    $initialPemeriksa = $pemeriksaList->map(static fn ($a) => [
        'value' => (string) $a->assignment_id,
        'label' => ($a->assignment?->displayJabatanLabel() ?? '-') . ($a->karyawan?->nama_karyawan ? ' - ' . $a->karyawan->nama_karyawan : ''),
    ])->values()->all();
@endphp

@push('scripts')
<script>
$(function() {
    // Live search filter untuk semua picker list
    $('.js-nd-picker-search').on('input', function() {
        const q = $(this).val().toLowerCase().trim();
        const target = $(this).data('target');
        $(target).find('.nd-picker-row').each(function() {
            const haystack = String($(this).data('search') || '');
            $(this).toggle(q === '' || haystack.indexOf(q) !== -1);
        });
    });

    // Single picker: Penandatangan
    $('.js-nd-select-single').on('click', function() {
        const id = $(this).data('id');
        const label = $(this).data('label');
        $('#ndPenandatanganInput').val(id);
        $('#ndPenandatanganSelectedLabel').text(label);
        $('#ndPenandatanganList .js-nd-select-single')
            .removeClass('btn-success').addClass('btn-outline-primary').text('Pilih');
        $(this).removeClass('btn-outline-primary').addClass('btn-success').text('Terpilih');
    });

    // Multi picker engine (Kepada, Tembusan, Pemeriksa)
    const multiState = {
        kepada: {
            items: @json($initialKepada),
            inputName: 'kepada_items[]',
            box: '#ndKepadaSelectedBox',
            hidden: '#ndKepadaHiddenInputs',
            badge: '#ndKepadaCountBadge',
            unit: 'Tujuan Terpilih',
            list: '#ndKepadaList'
        },
        tembusan: {
            items: @json($initialTembusan),
            inputName: 'tembusan_items[]',
            box: '#ndTembusanSelectedBox',
            hidden: '#ndTembusanHiddenInputs',
            badge: '#ndTembusanCountBadge',
            unit: 'Tembusan Terpilih',
            list: '#ndTembusanList'
        },
        pemeriksa: {
            items: @json($initialPemeriksa),
            inputName: 'pemeriksa_assignment_ids[]',
            box: '#ndPemeriksaSelectedBox',
            hidden: '#ndPemeriksaHiddenInputs',
            badge: '#ndPemeriksaCountBadge',
            unit: 'Pemeriksa Terpilih',
            list: '#ndPemeriksaList'
        }
    };

    function renderMulti(key) {
        const cfg = multiState[key];
        const $box = $(cfg.box).empty();
        const $hidden = $(cfg.hidden).empty();
        $(cfg.badge).text(cfg.items.length + ' ' + cfg.unit);

        if (cfg.items.length === 0) {
            $box.append('<span class="text-muted small">Belum ada yang dipilih.</span>');
        } else {
            cfg.items.forEach(function(item, idx) {
                const $chip = $('<span class="nd-picker-chip"></span>');
                $chip.append('<span class="nd-picker-chip-num">' + (idx + 1) + '</span>');
                $chip.append($('<span></span>').text(item.label));
                if (key === 'pemeriksa' && cfg.items.length > 1) {
                    const $up = $('<button type="button" class="nd-picker-chip-remove" title="Naikkan urutan"><i class="fas fa-arrow-up" style="font-size:11px;"></i></button>');
                    $up.prop('disabled', idx === 0).css('opacity', idx === 0 ? 0.35 : 1);
                    $up.on('click', function() {
                        if (idx > 0) {
                            const tmp = cfg.items[idx - 1];
                            cfg.items[idx - 1] = cfg.items[idx];
                            cfg.items[idx] = tmp;
                            renderMulti(key);
                        }
                    });
                    const $down = $('<button type="button" class="nd-picker-chip-remove" title="Turunkan urutan"><i class="fas fa-arrow-down" style="font-size:11px;"></i></button>');
                    $down.prop('disabled', idx === cfg.items.length - 1).css('opacity', idx === cfg.items.length - 1 ? 0.35 : 1);
                    $down.on('click', function() {
                        if (idx < cfg.items.length - 1) {
                            const tmp = cfg.items[idx + 1];
                            cfg.items[idx + 1] = cfg.items[idx];
                            cfg.items[idx] = tmp;
                            renderMulti(key);
                        }
                    });
                    $chip.append($up, $down);
                }
                const $rm = $('<button type="button" class="nd-picker-chip-remove" title="Hapus">&times;</button>');
                $rm.on('click', function() {
                    cfg.items.splice(idx, 1);
                    renderMulti(key);
                });
                $chip.append($rm);
                $box.append($chip);
                $hidden.append($('<input type="hidden">').attr('name', cfg.inputName).val(item.value));
            });
        }

        const selectedSet = new Set(cfg.items.map(i => String(i.value)));
        $(cfg.list).find('.js-nd-multi-add').each(function() {
            const val = String($(this).data('value'));
            if (selectedSet.has(val)) {
                $(this).removeClass('btn-outline-primary').addClass('btn-success').text('Terpilih').prop('disabled', true);
            } else {
                $(this).removeClass('btn-success').addClass('btn-outline-primary').text('+ Tambah').prop('disabled', false);
            }
        });
    }

    $('.js-nd-multi-add').on('click', function() {
        const key = $(this).data('picker');
        const val = String($(this).data('value'));
        const lbl = String($(this).data('label'));
        const cfg = multiState[key];
        if (!cfg.items.some(i => String(i.value) === val)) {
            cfg.items.push({ value: val, label: lbl });
            renderMulti(key);
        }
    });

    $('#ndKepadaAddCustomBtn').on('click', function() {
        const val = $('#ndKepadaCustomInput').val().trim();
        if (!val) return;
        if (!multiState.kepada.items.some(i => i.value === val)) {
            multiState.kepada.items.push({ value: val, label: val });
            renderMulti('kepada');
        }
        $('#ndKepadaCustomInput').val('');
    });

    $('#ndTembusanAddCustomBtn').on('click', function() {
        const val = $('#ndTembusanCustomInput').val().trim();
        if (!val) return;
        if (!multiState.tembusan.items.some(i => i.value === val)) {
            multiState.tembusan.items.push({ value: val, label: val });
            renderMulti('tembusan');
        }
        $('#ndTembusanCustomInput').val('');
    });

    renderMulti('kepada');
    renderMulti('tembusan');
    renderMulti('pemeriksa');

    // Urutan Pemeriksa Up/Down
    function refreshUrutanNumbers() {
        $('#ndUrutanTable tbody tr').each(function(idx) {
            $(this).find('.js-urutan-no').text(idx + 1);
        });
    }
    $(document).on('click', '.js-urutan-up', function() {
        const $row = $(this).closest('tr');
        const $prev = $row.prev('tr');
        if ($prev.length) {
            $row.insertBefore($prev);
            refreshUrutanNumbers();
        }
    });
    $(document).on('click', '.js-urutan-down', function() {
        const $row = $(this).closest('tr');
        const $next = $row.next('tr');
        if ($next.length) {
            $row.insertAfter($next);
            refreshUrutanNumbers();
        }
    });
});
</script>
@endpush
