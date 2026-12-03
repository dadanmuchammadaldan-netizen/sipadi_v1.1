<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\KodeArsip;
use App\Models\KodeJabatan;
use App\Models\KodeNaskah;
use App\Models\DocumentActor;
use App\Models\JabatanAssignment;
use App\Models\Memo;
use Carbon\Carbon;

class PreviewNomorMemo
{
    private static array $kodeNaskahCache = [];
    private static array $kodeArsipCache = [];
    private static array $kodeJabatanCache = [];
    private static array $kodeJabatanByJabatan = [];
    private static array $assignmentCache = [];
    private static array $karyawanCache = [];

    public static function flushCache(): void
    {
        self::$kodeNaskahCache = [];
        self::$kodeArsipCache = [];
        self::$kodeJabatanCache = [];
        self::$kodeJabatanByJabatan = [];
        self::$assignmentCache = [];
        self::$karyawanCache = [];
    }

    public static function make(
        int $idKodeNaskah,
        int $idKodeArsip,
        ?int $idPenandatangan,
        string $tanggalMemo,
        ?int $nomorUrut = null,
        ?int $penandatanganAssignmentId = null
    ): string {
        $tanggal = Carbon::parse($tanggalMemo);
        $kodeNaskah = $idKodeNaskah > 0
            ? (self::$kodeNaskahCache[$idKodeNaskah] ??= KodeNaskah::find($idKodeNaskah))
            : null;
        $kodeArsip = $idKodeArsip > 0
            ? (self::$kodeArsipCache[$idKodeArsip] ??= KodeArsip::find($idKodeArsip))
            : null;
        $bulanRomawi = self::bulanRomawi($tanggal->month);

        $kodeJabatan = '';
        if ($penandatanganAssignmentId !== null && $penandatanganAssignmentId > 0) {
            $kodeJabatan = self::$kodeJabatanCache['assign_' . $penandatanganAssignmentId] ??= (function () use ($penandatanganAssignmentId): string {
                $assignment = self::$assignmentCache[$penandatanganAssignmentId] ??= JabatanAssignment::with('jabatan')->find($penandatanganAssignmentId);
                $jabatanId = $assignment?->jabatan?->id_jabatan ?? $assignment?->jabatan_id;
                if (! $jabatanId) {
                    return '';
                }
                return self::$kodeJabatanByJabatan[$jabatanId] ??= (string) KodeJabatan::query()
                    ->where('pemilik_kode', $jabatanId)
                    ->where('kode_jabatan', '!=', '')
                    ->value('kode_jabatan');
            })();
        } elseif ($idPenandatangan !== null && $idPenandatangan > 0) {
            $kodeJabatan = self::$kodeJabatanCache['karyawan_' . $idPenandatangan] ??= (function () use ($idPenandatangan): string {
                $karyawan = self::$karyawanCache[$idPenandatangan] ??= Karyawan::with('jabatan')->find($idPenandatangan);
                $jabatanId = $karyawan?->jabatan?->id_jabatan ?? $karyawan?->id_jabatan;
                if (! $jabatanId) {
                    return '';
                }
                return self::$kodeJabatanByJabatan[$jabatanId] ??= (string) KodeJabatan::query()
                    ->where('pemilik_kode', $jabatanId)
                    ->where('kode_jabatan', '!=', '')
                    ->value('kode_jabatan');
            })();
        }

        $nomorSegment = $nomorUrut && $nomorUrut > 0
            ? (string) $nomorUrut
            : '[No]';

        return sprintf(
            '%s/%s/%s/%s/%s/%s/%s',
            $nomorSegment,
            $kodeNaskah->kode_naskah ?? '-',
            $kodeArsip->kode_arsip ?? '-',
            $kodeJabatan !== '' ? $kodeJabatan : '[Kode Jabatan]',
            $tanggal->format('d'),
            $bulanRomawi,
            $tanggal->year
        );
    }

    public static function makeForMemo(Memo $memo): string
    {
        $actors = $memo->relationLoaded('documentActors')
            ? $memo->documentActors
            : $memo->documentActors()->get();
        $signer = $actors->firstWhere('actor_role', DocumentActor::ROLE_SIGNER);

        return self::make(
            (int) $memo->kodenaskah_id,
            (int) $memo->kodearsip_id,
            $memo->penandatangan_id ? (int) $memo->penandatangan_id : null,
            (string) $memo->tanggal_memo,
            $memo->nomor_urut ? (int) $memo->nomor_urut : null,
            $signer?->assignment_id ? (int) $signer->assignment_id : null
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
