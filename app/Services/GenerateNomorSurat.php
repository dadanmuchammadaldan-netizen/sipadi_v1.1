<?php

namespace App\Services;

use App\Models\KodeArsip;
use App\Models\KodeJabatan;
use App\Models\KodeNaskah;
use App\Models\SuratKeluar;
use Carbon\Carbon;
use RuntimeException;

class GenerateNomorSurat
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

    public static function extractNomorUrut(?string $nomorSurat): ?int
    {
        $nomorSurat = trim((string) $nomorSurat);

        if ($nomorSurat === '') {
            return null;
        }

        $firstSegment = explode('/', $nomorSurat)[0] ?? '';

        return self::normalizeManualNomorUrut($firstSegment);
    }

    public static function formatUrutSegment(int $nomorUrut): string
    {
        return (string) $nomorUrut;
    }

    /**
     * @return array{nomor_urut:int, nomor_surat:string}
     */
    public static function generate(
        int $idKodeNaskah,
        int $idKodeArsip,
        string $kodeJabatan,
        string $tanggalSurat
    ): array {
        $nomorUrut = self::nextUrutForScope($kodeJabatan, $tanggalSurat);
        $nomorSurat = self::formatNomor(
            $idKodeNaskah,
            $idKodeArsip,
            $kodeJabatan,
            $tanggalSurat,
            $nomorUrut
        );

        return [
            'nomor_urut' => $nomorUrut,
            'nomor_surat' => $nomorSurat,
        ];
    }

    public static function nextUrutForScope(
        string $kodeJabatan,
        string $tanggalSurat
    ): int
    {
        $tanggal = Carbon::parse($tanggalSurat);
        $tanggalKey = $tanggal->toDateString();

        $maxUrut = SuratKeluar::query()
            ->whereDate('tanggal_surat', $tanggalKey)
            ->where('kode_jabatan_penandatangan', $kodeJabatan)
            ->whereNotNull('nomor_surat')
            ->where('nomor_surat', '!=', 'DRAFT')
            ->max('nomor_urut');

        if (! $maxUrut) {
            $existingSurat = SuratKeluar::query()
                ->whereDate('tanggal_surat', $tanggalKey)
                ->where('kode_jabatan_penandatangan', $kodeJabatan)
                ->whereNotNull('nomor_surat')
                ->where('nomor_surat', '!=', 'DRAFT')
                ->pluck('nomor_surat');

            $maxUrut = 0;
            foreach ($existingSurat as $nomor) {
                $parts = explode('/', $nomor);
                $urut = (int) $parts[0];
                if ($urut > $maxUrut) {
                    $maxUrut = $urut;
                }
            }
        }

        return ((int) $maxUrut) + 1;
    }

    public static function formatNomor(
        int $idKodeNaskah,
        int $idKodeArsip,
        string $kodeJabatan,
        string $tanggalSurat,
        int $nomorUrut
    ): string {
        $tanggal = Carbon::parse($tanggalSurat);
        $bulan = $tanggal->month;
        $tahun = $tanggal->year;
        $hari = $tanggal->day;
        $bulanRomawi = self::bulanRomawi($bulan);

        $kodeNaskah = KodeNaskah::find($idKodeNaskah);
        $kodeArsip = KodeArsip::find($idKodeArsip);

        if ($kodeNaskah === null || $kodeArsip === null) {
            throw new RuntimeException('Data master penomoran surat belum lengkap.');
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
            $hari,
            $bulanRomawi,
            $tahun
        );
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
}
