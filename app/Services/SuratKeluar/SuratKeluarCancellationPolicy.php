<?php

namespace App\Services\SuratKeluar;

use App\Models\Karyawan;
use App\Models\SuratKeluar;
use App\Models\SuratKeluarPemeriksa;
use Illuminate\Support\Facades\Schema;

class SuratKeluarCancellationPolicy
{
    public function canCancel(SuratKeluar $surat, Karyawan $user): bool
    {
        if ($this->isAlreadySignedOrClosed($surat)) {
            return false;
        }

        $userId = (int) $user->id_karyawan;
        $isKonseptor = (int) ($surat->pembuat_id ?? 0) === $userId;
        $isSuperAdmin = $user->isSuperAdmin();
        $status = (string) $surat->status_surat;

        $praFinalStatuses = [
            SuratKeluar::STATUS_DRAFT,
            SuratKeluar::STATUS_REVISI,
            SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN,
            SuratKeluar::STATUS_MENUNGGU_TTD,
            SuratKeluar::STATUS_MENUNGGU_TTD_ASLI,
            'dikirim',
            'revisi_konseptor',
            'menunggu_pemeriksa',
            'menunggu_penandatangan',
        ];

        if (! in_array($status, $praFinalStatuses, true)) {
            return false;
        }

        // Superadmin dan Konseptor dapat membatalkan di semua tahapan pra-final
        if ($isSuperAdmin || $isKonseptor) {
            return true;
        }

        if (in_array($status, [SuratKeluar::STATUS_MENUNGGU_PERSETUJUAN, 'dikirim', 'menunggu_pemeriksa'], true)) {
            return $this->isActivePemeriksa($surat, $userId);
        }

        if (in_array($status, [SuratKeluar::STATUS_MENUNGGU_TTD, SuratKeluar::STATUS_MENUNGGU_TTD_ASLI, 'menunggu_penandatangan'], true)) {
            return (int) ($surat->penandatangan_id ?? 0) === $userId;
        }

        return false;
    }

    private function isAlreadySignedOrClosed(SuratKeluar $surat): bool
    {
        return in_array((string) $surat->status_surat, [
            SuratKeluar::STATUS_SELESAI,
            SuratKeluar::STATUS_BATAL,
            SuratKeluar::STATUS_FINAL_DIBATALKAN,
        ], true);
    }

    private function isActivePemeriksa(SuratKeluar $surat, int $userId): bool
    {
        if ($surat->relationLoaded('pemeriksaRelasi')) {
            return $surat->pemeriksaRelasi->isNotEmpty()
                ? $this->isActivePemeriksaFromRows($surat, $userId)
                : $this->isLegacyPemeriksa($surat, $userId);
        }

        if (Schema::hasTable('tb_surat_keluar_pemeriksa')) {
            $surat->loadMissing('pemeriksaRelasi');

            if ($surat->pemeriksaRelasi->isNotEmpty()) {
                return $this->isActivePemeriksaFromRows($surat, $userId);
            }
        }

        return $this->isLegacyPemeriksa($surat, $userId);
    }

    private function isActivePemeriksaFromRows(SuratKeluar $surat, int $userId): bool
    {
        $currentReviewerRow = $surat->pemeriksaRelasi
            ->first(static fn (SuratKeluarPemeriksa $row): bool => (int) $row->karyawan_id === $userId);

        if ($currentReviewerRow === null || $currentReviewerRow->status_pemeriksa !== SuratKeluarPemeriksa::STATUS_PENDING) {
            return false;
        }

        return ! $surat->pemeriksaRelasi
            ->where('urutan', '<', $currentReviewerRow->urutan)
            ->contains(static fn (SuratKeluarPemeriksa $row): bool => $row->status_pemeriksa !== SuratKeluarPemeriksa::STATUS_APPROVED);
    }

    private function isLegacyPemeriksa(SuratKeluar $surat, int $userId): bool
    {
        return (int) ($surat->pemeriksa_id ?? 0) === $userId;
    }
}
