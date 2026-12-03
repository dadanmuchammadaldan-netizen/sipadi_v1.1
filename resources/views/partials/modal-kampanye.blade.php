@php
    $pengkinianSettingPath = storage_path('app/settings/pengkinian_data.json');
    $isSaklarActive = false;
    $confirmedUserIds = [];
    if (file_exists($pengkinianSettingPath)) {
        $settingData = json_decode((string) file_get_contents($pengkinianSettingPath), true);
        $isSaklarActive = (bool) ($settingData['is_active'] ?? false);
        $confirmedUserIds = (array) ($settingData['confirmed_user_ids'] ?? $settingData['confirmed_users'] ?? []);
    }
    $currentUser = auth()->user();
    // Pengecualian: Superadmin dan Admin tidak perlu pop-up kampanye
    $isAdminOrSuperadmin = (bool) ($currentUser?->hasAdminPrivileges() ?? false);
    $currentUserId = (int) ($currentUser?->id_karyawan ?? 0);
    $isUserConfirmed = in_array($currentUserId, $confirmedUserIds) || session('kontak_verified');
    $rawHp = trim(str_replace(["\r", "\n"], '', (string) ($currentUser?->no_hp ?? '')));
    $defaultHp = ($rawHp === '0' || $rawHp === '') ? '' : $rawHp;
    $defaultEmail = trim((string) ($currentUser?->email ?? ''));
    // Kampanye hanya untuk pegawai non-admin saat saklar aktif & belum konfirmasi
    $shouldShowKampanyeModal = $isSaklarActive && ! $isAdminOrSuperadmin && ! $isUserConfirmed;
@endphp

@if ($shouldShowKampanyeModal)
{{-- ================================================= --}}
{{-- MODAL KAMPANYE PENGKINIAN KONTAK (KOMPAK & PROPORSIONAL) --}}
{{-- ================================================= --}}
<div class="modal fade" id="modalKampanyeOtomatis" data-backdrop="static" data-keyboard="true" tabindex="-1" role="dialog" aria-labelledby="modalKampanyeOtomatisLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px; margin: 1.75rem auto;" role="document">
        <div class="modal-content shadow-lg border-0" style="border-radius: 14px; overflow: hidden;">
            <form method="POST" action="{{ route('profil.updateNoHp') }}" id="formKampanyeOtomatis">
                @csrf
                @method('PUT')
                
                {{-- Header Kompak --}}
                <div class="modal-header bg-success text-white py-2 px-3 d-flex align-items-center">
                    <h6 class="modal-title font-weight-bold d-flex align-items-center mb-0" id="modalKampanyeOtomatisLabel" style="font-size: 1rem;">
                        <i class="fab fa-whatsapp mr-2 fa-lg"></i> Pengkinian Kontak SIPADI
                    </h6>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9; font-size: 1.25rem;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                {{-- Body Kompak (Bebas Scrollbar) --}}
                <div class="modal-body p-3">
                    {{-- Banner Narasi Singkat --}}
                    <div class="p-2 px-3 rounded mb-3 border text-dark" style="background-color: #f8fafc; border-color: #e2e8f0; font-size: 0.84rem; line-height: 1.45;">
                        <div class="font-weight-bold text-dark mb-1">
                            Halo, Bpk/Ibu {{ $currentUser?->nama_karyawan }}
                        </div>
                        <div class="text-muted">
                            Mohon konfirmasi kontak aktif Anda untuk menerima notifikasi persuratan resmi SIPADI dan Bot WhatsApp asisten <strong>ASRI</strong>:
                        </div>
                    </div>

                    {{-- Form WhatsApp --}}
                    <div class="form-group mb-2">
                        <label for="kampanye_no_hp" class="font-weight-bold text-dark mb-1" style="font-size: 0.85rem;">
                            Nomor WhatsApp Aktif <span class="text-danger">*</span>
                        </label>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light text-success font-weight-bold">
                                    <i class="fab fa-whatsapp"></i>
                                </span>
                            </div>
                            <input type="text" class="form-control" id="kampanye_no_hp" name="no_hp"
                                value="{{ $defaultHp }}" placeholder="Contoh: 081234567890" required
                                maxlength="20" autocomplete="tel" style="font-size: 0.9rem;">
                        </div>
                        <small class="form-text text-muted mt-1" style="font-size: 0.76rem;">
                            <i class="fas fa-info-circle text-info mr-1"></i> Digunakan untuk notifikasi dokumen &amp; bot ASRI
                        </small>
                    </div>

                    {{-- Form Email --}}
                    <div class="form-group mb-2">
                        <label for="kampanye_email" class="font-weight-bold text-dark mb-1" style="font-size: 0.85rem;">
                            Alamat Email Aktif <span class="text-danger">*</span>
                        </label>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light text-primary">
                                    <i class="fas fa-envelope"></i>
                                </span>
                            </div>
                            <input type="email" class="form-control" id="kampanye_email" name="email"
                                value="{{ $defaultEmail }}" placeholder="nama.pegawai@ptsanghyangseri.co.id"
                                maxlength="100" autocomplete="email" style="font-size: 0.9rem;">
                        </div>
                        <small class="form-text text-muted mt-1" style="font-size: 0.76rem;">
                            <i class="fas fa-info-circle text-info mr-1"></i> Digunakan untuk pengiriman dokumen dan korespondensi resmi
                        </small>
                    </div>

                    {{-- Catatan Bantuan IT --}}
                    <div class="text-center text-muted mt-2 pt-2 border-top" style="font-size: 0.76rem; line-height: 1.35;">
                        <i class="fas fa-question-circle text-secondary mr-1"></i> Jika ada nama atau jabatan tidak sesuai, hubungi <strong>IT Aplikasi Development</strong>.
                    </div>
                </div>

                {{-- Footer Kompak --}}
                <div class="modal-footer bg-light border-top py-2 px-3 d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-dismiss="modal" id="btnNantiSajaKampanye">
                        Nanti Saja
                    </button>
                    <button type="submit" class="btn btn-sm btn-success px-3 font-weight-bold shadow-sm" id="btnSimpanKampanye">
                        <i class="fas fa-check-circle mr-1"></i> Simpan &amp; Konfirmasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (!sessionStorage.getItem('sipadi_kampanye_dismissed')) {
            setTimeout(function() {
                if (window.jQuery && typeof $('#modalKampanyeOtomatis').modal === 'function') {
                    $('#modalKampanyeOtomatis').modal('show');
                }
            }, 350);
        }

        $(document).on('click', '#btnNantiSajaKampanye, #modalKampanyeOtomatis .close', function() {
            sessionStorage.setItem('sipadi_kampanye_dismissed', '1');
        });
    });
</script>
@endif
