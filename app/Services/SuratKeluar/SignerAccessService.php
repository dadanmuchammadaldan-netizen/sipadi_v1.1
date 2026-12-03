<?php

namespace App\Services\SuratKeluar;

final class SignerAccessService
{
    /**
     * Memvalidasi hak penandatanganan (TTE) Surat Keluar:
     * - Naskah Modern (targetAssignmentId > 0): Wajib cocok 1:1 dengan meja kerja aktif dan berstatus aktif.
     * - Naskah Legacy (targetAssignmentId <= 0): Mencocokkan penandatangan_id dengan ID karyawan user.
     */
    public static function canSign(
        int $targetAssignmentId,
        int $currentAssignmentId,
        bool $isCurrentAssignmentActive,
        int $legacyPenandatanganId,
        int $userId
    ): bool {
        return $targetAssignmentId > 0
            ? ($currentAssignmentId === $targetAssignmentId && $isCurrentAssignmentActive)
            : ($legacyPenandatanganId === $userId);
    }

    /**
     * Memvalidasi fallback pemeriksa Surat Keluar:
     * Fallback HANYA berlaku untuk baris era legacy (assignment_id NULL / 0).
     * Baris era modern (assignment_id > 0) TIDAK boleh lolos melalui fallback ini.
     */
    public static function canReviewFallback(
        ?int $rowAssignmentId,
        int $rowKaryawanId,
        int $userId
    ): bool {
        $isLegacyRow = ($rowAssignmentId === null || $rowAssignmentId <= 0);

        return $isLegacyRow && ($rowKaryawanId === $userId);
    }

    /**
     * Memvalidasi isolasi TTE Memorandum:
     * Target assignment naskah wajib cocok 1:1 dengan meja kerja yang sedang aktif.
     */
    public static function canSignMemo(
        int $signerTargetAssignmentId,
        int $currentAssignmentId,
        bool $isCurrentAssignmentActive
    ): bool {
        if ($signerTargetAssignmentId <= 0) {
            return true;
        }

        return $signerTargetAssignmentId === $currentAssignmentId && $isCurrentAssignmentActive;
    }

    /**
     * Memvalidasi isolasi Pemeriksa Memorandum:
     * Target assignment naskah wajib cocok 1:1 dengan meja kerja yang sedang aktif.
     */
    public static function canReviewMemo(
        int $targetAssignmentId,
        int $activeAssignmentId
    ): bool {
        if ($targetAssignmentId <= 0) {
            return true;
        }

        return $targetAssignmentId === $activeAssignmentId;
    }
}
