<?php

namespace App\Services\NotaDinas;

use App\Models\JabatanAssignment;
use App\Models\KodeArsip;
use App\Models\KodeJabatan;
use App\Models\KodeNaskah;
use App\Models\NotaDinas\NotaDinas;
use Carbon\Carbon;
use RuntimeException;

class GenerateNomorNotaDinas
{
    public static function normalizeManualNomorUrut(mixed $value): ?int
    {
        $digits = preg_replace('/\D+/', '', trim((string) $value)) ?? '';
        if ($digits === '') {
            return null;
        }

        $nomorUrut = (int) $digits;

        return ($nomorUrut >= 1 && $nomorUrut <= 999) ? $nomorUrut : null;
    }

    public static function extractNomorUrut(?string $nomorNotaDinas): ?int
    {
        $nomor = trim((string) $nomorNotaDinas);
        if ($nomor === '') {
            return null;
        }

        $firstSegment = explode('/', $nomor)[0] ?? '';

        return self::normalizeManualNomorUrut($firstSegment);
    }

    /**
     * Menerbitkan nomor urut harian khusus Nota Dinas (ND) berdasarkan
     * kode jabatan dari JabatanAssignment penandatangan (bukan id_karyawan).
     */
    public static function nextUrutForAssignment(int $penandatanganAssignmentId, string $tanggalNotaDinas): int
    {
        $kodeJabatan = self::resolveKodeJabatanFromAssignment($penandatanganAssignmentId);

        return self::nextUrutForScope($kodeJabatan, $tanggalNotaDinas);
    }

    public static function nextUrutForScope(string $kodeJabatan, string $tanggalNotaDinas): int
    {
        $tanggalKey = Carbon::parse($tanggalNotaDinas)->toDateString();
        $assignmentIds = self::resolveAssignmentIdsForKodeJabatan($kodeJabatan);

        if ($assignmentIds === []) {
            return 1;
        }

        $existing = NotaDinas::query()
            ->whereDate('tanggal_memo', $tanggalKey)
            ->whereNotNull('nomor_memo')
            ->where('nomor_memo', '!=', 'DRAFT')
            ->whereIn('penandatangan_assignment_id', $assignmentIds)
            ->lockForUpdate()
            ->get(['nomor_urut', 'nomor_memo']);

        $maxUrut = 0;
        foreach ($existing as $row) {
            $urut = filled($row->nomor_urut)
                ? (int) $row->nomor_urut
                : (self::extractNomorUrut((string) $row->nomor_memo) ?? 0);

            if ($urut > $maxUrut) {
                $maxUrut = $urut;
            }
        }

        return $maxUrut + 1;
    }

    public static function formatNomor(
        int $idKodeNaskah,
        int $idKodeArsip,
        string $kodeJabatan,
        string $tanggalNotaDinas,
        int $nomorUrut
    ): string {
        $tanggal = Carbon::parse($tanggalNotaDinas);
        $bulanRomawi = self::bulanRomawi($tanggal->month);

        $kodeNaskah = KodeNaskah::find($idKodeNaskah);
        $kodeArsip = KodeArsip::find($idKodeArsip);

        if ($kodeNaskah === null || $kodeArsip === null) {
            throw new RuntimeException('Data master penomoran Nota Dinas belum lengkap.');
        }

        if (blank($kodeJabatan) || ! self::isValidKodeJabatan($kodeJabatan)) {
            throw new RuntimeException('Kode jabatan penandatangan belum tersedia atau belum valid.');
        }

        return sprintf(
            '%d/%s/%s/%s/%02d/%s/%d',
            $nomorUrut,
            $kodeNaskah->kode_naskah,
            $kodeArsip->kode_arsip,
            trim($kodeJabatan),
            $tanggal->day,
            $bulanRomawi,
            $tanggal->year
        );
    }

    public static function resolveKodeJabatanFromAssignment(int $assignmentId): string
    {
        $assignment = JabatanAssignment::with('jabatan')->findOrFail($assignmentId);
        $jabatanId = (int) ($assignment->jabatan?->id_jabatan ?? $assignment->jabatan_id ?? 0);

        $kodeJabatan = $jabatanId > 0
            ? KodeJabatan::query()
                ->where('pemilik_kode', $jabatanId)
                ->where('kode_jabatan', '!=', '')
                ->value('kode_jabatan')
            : null;

        if (! filled($kodeJabatan)) {
            throw new RuntimeException('Kode jabatan untuk assignment penandatangan tidak ditemukan.');
        }

        return trim((string) $kodeJabatan);
    }

    /**
     * @return list<int>
     */
    public static function resolveAssignmentIdsForKodeJabatan(string $kodeJabatan): array
    {
        $kode = trim($kodeJabatan);
        if ($kode === '') {
            return [];
        }

        $jabatanIds = KodeJabatan::query()
            ->where('kode_jabatan', $kode)
            ->pluck('pemilik_kode')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        if ($jabatanIds->isEmpty()) {
            return [];
        }

        return JabatanAssignment::query()
            ->whereIn('jabatan_id', $jabatanIds->all())
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    public static function nomorExists(string $nomor): bool
    {
        return NotaDinas::query()->where('nomor_memo', $nomor)->exists();
    }

    public static function isValidKodeJabatan(?string $kodeJabatan): bool
    {
        if (blank($kodeJabatan)) {
            return false;
        }

        $kode = trim((string) $kodeJabatan);
        if ($kode === '-' || $kode === '--') {
            return false;
        }

        return KodeJabatan::query()->where('kode_jabatan', $kode)->exists();
    }

    private static function bulanRomawi(int $bulan): string
    {
        return [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ][$bulan];
    }
}
