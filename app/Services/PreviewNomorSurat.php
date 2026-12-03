<?php

namespace App\Services;

use App\Models\KodeArsip;
use App\Models\KodeNaskah;
use App\Models\Karyawan;
use App\Models\KodeJabatan;
use Carbon\Carbon;

class PreviewNomorSurat
{
    /**
     * @return string
     */
    public static function make(
        int $idKodeNaskah,
        int $idKodeArsip,
        ?int $idPenandatangan,
        string $tanggalSurat,
        ?int $nomorUrut = null,
        bool $usePlaceholder = true
    ): string {
        $tanggal = Carbon::parse($tanggalSurat);

        $kodeNaskah = KodeNaskah::find($idKodeNaskah);
        $kodeArsip = KodeArsip::find($idKodeArsip);

        $bulanRomawi = self::bulanRomawi($tanggal->month);

        $kodeJabatan = '-';
        $nomorSegment = $usePlaceholder
            ? '[Nomor]'
            : \App\Services\GenerateNomorSurat::formatUrutSegment((int) ($nomorUrut ?? 0));

        if (!is_null($idPenandatangan)) {
            $karyawan = Karyawan::with('jabatan')->find($idPenandatangan);
            if ($karyawan?->jabatan?->id_jabatan) {
                $kodeJabatan = KodeJabatan::where('pemilik_kode', $karyawan->jabatan->id_jabatan)
                    ->value('kode_jabatan') ?? '-';
            }
        }

        return sprintf(
            '%s/%s/%s/%s/%s/%s/%s',
            $nomorSegment,
            $kodeNaskah->kode_naskah ?? '-',
            $kodeArsip->kode_arsip ?? '-',
            $kodeJabatan,
            $tanggal->format('d'),
            $bulanRomawi,
            $tanggal->year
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
}
