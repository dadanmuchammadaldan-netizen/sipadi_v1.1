{{-- ===================================================== --}}
{{-- MODAL: UBAH PENANDATANGAN LAIN (SSOT STANDARDIZED) --}}
{{-- ===================================================== --}}
<div class="modal fade" id="modalPenandatanganLainSuratKeluar" tabindex="-1" role="dialog" aria-labelledby="modalPenandatanganLainSuratKeluarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST"
            action="{{ route('kotakproses.suratkeluar.updatePenandatanganLain', $surat->id_surat_keluar) }}"
            onsubmit="var f = this; if(f.checkValidity()){ setTimeout(function(){ var b = f.querySelector('button[type=submit]'); if(b){ b.disabled = true; b.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Menyimpan...'; } }, 10); }">
            @csrf
            @method('PUT')

            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalPenandatanganLainSuratKeluarLabel">
                        <i class="fas fa-signature text-primary mr-1"></i> Ubah Penandatangan Lain (Atas Nama / Plt)
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark mb-2">Penandatangan Lain</label>
                        <select name="penandatangan_lain_id" class="form-control select2 suratkeluar-lazy-candidates"
                            data-placeholder="Cari penandatangan..."
                            data-candidates-url="{{ route('kotakproses.suratkeluar.candidates', $surat->id_surat_keluar) }}"
                            data-candidates-type="penandatangan">
                            <option value="">-- Kosongkan (Tanpa Penandatangan Lain) --</option>
                            @if ($surat->penandatanganLain)
                                @php($row = $surat->penandatanganLain)
                                <option value="{{ $row->id_karyawan }}" @selected(old('penandatangan_lain_id', $surat->penandatangan_lain_id) == $row->id_karyawan)>
                                    {{ $row->jabatan->nama_jabatan ?? '-' }} - {{ $row->nama_karyawan }}
                                </option>
                            @endif
                        </select>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle mr-1"></i> Digunakan bila surat ditandatangani atas nama (a.n) atau pelaksana tugas (Plt).
                        </small>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Simpan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
