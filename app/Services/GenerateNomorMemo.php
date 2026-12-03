<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\KodeArsip;
use App\Models\KodeJabatan;
use App\Models\KodeNaskah;
use App\Models\Memo;
use Carbon\Carbon;
use RuntimeException;

class GenerateNomorMemo
{
    public static function normalizeManualNomorUrut(mixed $value): ?int
    {
        $digits = preg_replace('/\D+/', '', trim((string) $value)) ?? '';

        if ($digits === '') {
            return null;
        }

        $nomorUrut = (int) $digits;

        if ($nomorUrut < 1 || $nomorUrut > 999) {
            return null;
        }

        return $nomorUrut;
    }

    public static function formatUrutSegment(int $nomorUrut): string
    {
        return (string) $nomorUrut;
    }

    public static function extractNomorUrut(?string $nomorMemo): ?int
    {
        $nomorMemo = trim((string) $nomorMemo);

        if ($nomorMemo === '') {
            return null;
        }

        $firstSegment = explode('/', $nomorMemo)[0] ?? '';

        return self::normalizeManualNomorUrut($firstSegment);
    }

    /**
     * @return array{nomor_urut:int, nomor_memo:string}
     */
    public static function generate(
        int $idKodeNaskah,
        int $idKodeArsip,
        int $idPenandatangan,
        string $tanggalMemo
    ): array {
        $kodeJabatan = self::resolveKodeJabatanPenandatangan($idPenandatangan);
        $nomorUrut = self::nextUrutForPenandatangan($idPenandatangan, $tanggalMemo);
        $nomorMemo = self::formatNomor(
            $idKodeNaskah,
            $idKodeArsip,
            $kodeJabatan,
            $tanggalMemo,
            $nomorUrut
        );

        return [
            'nomor_urut' => $nomorUrut,
            'nomor_memo' => $nomorMemo,
        ];
    }

    public static function nextUrutForPenandatangan(int $idPenandatangan, string $tanggalMemo): int
    {
        $kodeJabatan = self::resolveKodeJabatanPenandatangan($idPenandatangan);

        return self::nextUrutForScope($kodeJabatan, $tanggalMemo);
    }

    public static function nextUrutForScope(string $kodeJabatan, string $tanggalMemo): int
    {
        $tanggalKey = Carbon::parse($tanggalMemo)->toDateString();
        $penandatanganIds = self::resolvePenandatanganIdsForKodeJabatan($kodeJabatan);

        if ($penandatanganIds === []) {
            return 1;
        }

        $existingMemos = Memo::query()
            ->whereDate('tanggal_memo', $tanggalKey)
            ->whereNotNull('nomor_memo')
            ->where('nomor_memo', '!=', 'DRAFT')
            ->whereIn('penandatangan_id', $penandatanganIds)
            ->lockForUpdate()
            ->get([
                'nomor_urut',
                'nomor_memo',
            ]);

        $maxUrut = 0;
        foreach ($existingMemos as $memo) {
            $urut = filled($memo->nomor_urut)
                ? (int) $memo->nomor_urut
                : (self::extractNomorUrut((string) $memo->nomor_memo) ?? 0);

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
        string $tanggalMemo,
        int $nomorUrut
    ): string {
        $tanggal = Carbon::parse($tanggalMemo);
        $bulanRomawi = self::bulanRomawi($tanggal->month);

        $kodeNaskah = KodeNaskah::find($idKodeNaskah);
        $kodeArsip = KodeArsip::find($idKodeArsip);

        if ($kodeNaskah === null || $kodeArsip === null) {
            throw new RuntimeException('Data master penomoran memorandum belum lengkap.');
        }

        if (blank($kodeJabatan)) {
            throw new RuntimeException('Kode jabatan penandatangan belum tersedia.');
        }

        if (! self::isValidKodeJabatan($kodeJabatan)) {
            throw new RuntimeException('Kode jabatan penandatangan belum valid.');
        }

        return sprintf(
            '%s/%s/%s/%s/%02d/%s/%d',
            self::formatUrutSegment($nomorUrut),
            $kodeNaskah->kode_naskah,
            $kodeArsip->kode_arsip,
            $kodeJabatan,
            $tanggal->day,
            $bulanRomawi,
            $tanggal->year
        );
    }

    public static function resolveKodeJabatanPenandatangan(int $idPenandatangan): string
    {
        $karyawan = Karyawan::with('jabatan')->findOrFail($idPenandatangan);

        $kodeJabatan = KodeJabatan::query()
            ->where('pemilik_kode', $karyawan->jabatan?->id_jabatan)
            ->where('kode_jabatan', '!=', '')
            ->value('kode_jabatan');

        if (! filled($kodeJabatan)) {
            throw new RuntimeException('Kode jabatan tidak ditemukan.');
        }

        return trim((string) $kodeJabatan);
    }

    /**
     * @return list<int>
     */
    public static function resolvePenandatanganIdsForKodeJabatan(string $kodeJabatan): array
    {
        $kodeJabatan = trim((string) $kodeJabatan);

        if ($kodeJabatan === '') {
            return [];
        }

        $jabatanIds = KodeJabatan::query()
            ->where('kode_jabatan', $kodeJabatan)
            ->pluck('pemilik_kode')
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
            ->unique()
            ->values();

        if ($jabatanIds->isEmpty()) {
            return [];
        }

        return Karyawan::query()
            ->whereIn('jabatan_id', $jabatanIds->all())
            ->pluck('id_karyawan')
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    public static function nomorExists(string $nomorMemo): bool
    {
        return Memo::query()
            ->where('nomor_memo', $nomorMemo)
            ->exists();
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

        return KodeJabatan::query()
            ->where('kode_jabatan', $kode)
            ->exists();
    }

    private static function bulanRomawi(int $bulan): string
    {
        return [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
        ][$bulan];
    }
}
