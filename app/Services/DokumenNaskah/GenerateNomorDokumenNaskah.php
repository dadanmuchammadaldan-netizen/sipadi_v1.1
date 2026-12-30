<?php

namespace App\Services\DokumenNaskah;

use App\Models\DokumenNaskah\DokumenNaskah;
use App\Models\JabatanAssignment;
use App\Models\KodeArsip;
use App\Models\KodeJabatan;
use App\Models\KodeNaskah;
use Carbon\Carbon;
use RuntimeException;

class GenerateNomorDokumenNaskah
{
    public static function nextUrutForAssignment(int $penandatanganAssignmentId, string $tanggalDokumen): int
    {
        $kodeJabatan = self::resolveKodeJabatanFromAssignment($penandatanganAssignmentId);
        $tanggalKey = Carbon::parse($tanggalDokumen)->toDateString();
        $assignmentIds = self::resolveAssignmentIdsForKodeJabatan($kodeJabatan);

        if ($assignmentIds === []) {
            return 1;
        }

        $existing = DokumenNaskah::query()
            ->whereDate('tanggal_dokumen', $tanggalKey)
            ->whereNotNull('nomor_dokumen')
            ->where('nomor_dokumen', '!=', 'DRAFT')
            ->whereIn('penandatangan_assignment_id', $assignmentIds)
            ->lockForUpdate()
            ->pluck('nomor_dokumen');

        $maxUrut = 0;
        foreach ($existing as $nomor) {
            $firstSegment = explode('/', trim((string) $nomor))[0] ?? '';
            $digits = preg_replace('/\D+/', '', $firstSegment) ?? '';
            $urut = $digits !== '' ? (int) $digits : 0;
            if ($urut > $maxUrut) {
                $maxUrut = $urut;
            }
        }

        return $maxUrut + 1;
    }

    public static function formatNomor(
        int $idKodeNaskah,
        int $idKodeArsip,
        int $penandatanganAssignmentId,
        string $tanggalDokumen,
        int $nomorUrut
    ): string {
        $tanggal = Carbon::parse($tanggalDokumen);
        $kodeNaskah = KodeNaskah::find($idKodeNaskah)?->kode_naskah ?? 'ND';
        $kodeArsip = KodeArsip::find($idKodeArsip)?->kode_arsip ?? 'UMUM';
        $kodeJabatan = self::resolveKodeJabatanFromAssignment($penandatanganAssignmentId);

        return sprintf(
            '%d/%s/%s/%s/%02d/%s/%d',
            $nomorUrut,
            $kodeNaskah,
            $kodeArsip,
            $kodeJabatan,
            $tanggal->day,
            self::bulanRomawi($tanggal->month),
            $tanggal->year
        );
    }

    public static function preview(DokumenNaskah $dokumen): string
    {
        $tanggal = Carbon::parse($dokumen->tanggal_dokumen ?? $dokumen->tanggal_draft ?? now());
        $kodeNaskah = $dokumen->kodeNaskah?->kode_naskah ?? KodeNaskah::find($dokumen->kodenaskah_id)?->kode_naskah ?? 'ND';
        $kodeArsip = $dokumen->kodeArsip?->kode_arsip ?? KodeArsip::find($dokumen->kodearsip_id)?->kode_arsip ?? 'UMUM';

        try {
            $kodeJabatan = self::resolveKodeJabatanFromAssignment((int) $dokumen->penandatangan_assignment_id);
        } catch (\Throwable) {
            $kodeJabatan = '-';
        }

        return sprintf(
            '[No]/%s/%s/%s/%02d/%s/%d',
            $kodeNaskah,
            $kodeArsip,
            $kodeJabatan,
            $tanggal->day,
            self::bulanRomawi($tanggal->month),
            $tanggal->year
        );
    }

    public static function resolveKodeJabatanFromAssignment(int $assignmentId): string
    {
        $assignment = JabatanAssignment::with('jabatan.kodeJabatan')->find($assignmentId);
        $kode = trim((string) ($assignment?->jabatan?->kodeJabatan?->first()?->kode_jabatan ?? ''));

        if ($kode === '') {
            throw new RuntimeException('Kode jabatan penandatangan tidak ditemukan.');
        }

        return $kode;
    }

    /**
     * @return list<int>
     */
    private static function resolveAssignmentIdsForKodeJabatan(string $kodeJabatan): array
    {
        $jabatanIds = KodeJabatan::query()
            ->where('kode_jabatan', $kodeJabatan)
            ->pluck('pemilik_kode')
            ->filter()
            ->all();

        if ($jabatanIds === []) {
            return [];
        }

        return JabatanAssignment::query()
            ->whereIn('jabatan_id', $jabatanIds)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    private static function bulanRomawi(int $bulan): string
    {
        return [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ][$bulan] ?? 'I';
    }
}
