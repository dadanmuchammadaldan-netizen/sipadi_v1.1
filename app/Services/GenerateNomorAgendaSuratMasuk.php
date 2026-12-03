<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\KodeJabatan;
use App\Models\SuratMasuk;
use Carbon\Carbon;
use RuntimeException;

class GenerateNomorAgendaSuratMasuk
{
    public static function generate(
        Karyawan $tujuanSurat,
        Carbon|string $createdAt,
        ?string $kodeJabatanPenandatangan = null
    ): string {
        $kodeJabatan = filled($kodeJabatanPenandatangan)
            ? $kodeJabatanPenandatangan
            : KodeJabatan::query()
            ->where('pemilik_kode', $tujuanSurat->jabatan_id)
            ->value('kode_jabatan');

        if (! $kodeJabatan) {
            throw new RuntimeException(
                filled($kodeJabatanPenandatangan)
                    ? 'Kode jabatan penandatangan belum tersedia.'
                    : 'Kode jabatan untuk tujuan surat belum dikonfigurasi.'
            );
        }

        $tanggal = Carbon::parse($createdAt);

        // Nomor agenda mengikuti tanggal persistensi dan di-reset setiap hari (mulai dari 1 per hari).
        $nomorUrut = self::nextUrutForDate($tanggal);

        return sprintf(
            '%d/%s/%d/%s/%d',
            $nomorUrut,
            $kodeJabatan,
            $tanggal->day,
            self::bulanRomawi($tanggal->month),
            $tanggal->year,
        );
    }

    public static function nextUrutForDate(Carbon $tanggal): int
    {
        $maxUrut = 0;

        $existingNomorAgenda = SuratMasuk::query()
            ->whereDate('created_at', $tanggal->toDateString())
            ->whereNotNull('nomor_agenda')
            ->lockForUpdate()
            ->pluck('nomor_agenda');

        foreach ($existingNomorAgenda as $nomorAgenda) {
            $parts = explode('/', (string) $nomorAgenda);
            $nomorUrut = (int) ($parts[0] ?? 0);

            // Safety filter: jika pada tanggal transisi ada nomor lama berformat tahunan (> 1000),
            // abaikan agar nomor harian baru bersih dimulai dari urutan harian (1, 2, ...).
            if ($nomorUrut > 0 && $nomorUrut < 1000) {
                if ($nomorUrut > $maxUrut) {
                    $maxUrut = $nomorUrut;
                }
            }
        }

        return $maxUrut + 1;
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
