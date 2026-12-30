<?php

namespace App\Services\NotaDinas;

use App\Models\DocumentActor;
use App\Models\JabatanAssignment;
use App\Models\KodeArsip;
use App\Models\KodeJabatan;
use App\Models\KodeNaskah;
use App\Models\Memo;
use App\Models\NotaDinas\NotaDinas;
use Carbon\Carbon;

class PreviewNomorNotaDinas
{
    public static function make(
        int $idKodeNaskah,
        int $idKodeArsip,
        ?int $penandatanganAssignmentId,
        string $tanggal,
        ?int $nomorUrut = null
    ): string {
        $carbon = Carbon::parse($tanggal);
        $kodeNaskah = $idKodeNaskah > 0 ? KodeNaskah::find($idKodeNaskah) : null;
        $kodeArsip = $idKodeArsip > 0 ? KodeArsip::find($idKodeArsip) : null;
        $bulanRomawi = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ][$carbon->month];

        $kodeJabatan = '';
        if ($penandatanganAssignmentId !== null && $penandatanganAssignmentId > 0) {
            $assignment = JabatanAssignment::with('jabatan')->find($penandatanganAssignmentId);
            $jabatanId = (int) ($assignment?->jabatan?->id_jabatan ?? $assignment?->jabatan_id ?? 0);
            if ($jabatanId > 0) {
                $kodeJabatan = (string) KodeJabatan::query()
                    ->where('pemilik_kode', $jabatanId)
                    ->where('kode_jabatan', '!=', '')
                    ->value('kode_jabatan');
            }
        }

        $nomorSegment = ($nomorUrut && $nomorUrut > 0) ? (string) $nomorUrut : '[No]';

        return sprintf(
            '%s/%s/%s/%s/%s/%s/%s',
            $nomorSegment,
            $kodeNaskah->kode_naskah ?? NotaDinas::KODE_NASKAH,
            $kodeArsip->kode_arsip ?? '-',
            $kodeJabatan !== '' ? trim($kodeJabatan) : '[Kode Jabatan]',
            $carbon->format('d'),
            $bulanRomawi,
            $carbon->year
        );
    }

    public static function makeForNotaDinas(Memo $notaDinas): string
    {
        $signerAssignmentId = (int) ($notaDinas->penandatangan_assignment_id ?? 0);
        if ($signerAssignmentId <= 0) {
            $actors = $notaDinas->relationLoaded('documentActors')
                ? $notaDinas->documentActors
                : $notaDinas->documentActors()->get();
            $signer = $actors->firstWhere('actor_role', DocumentActor::ROLE_SIGNER);
            $signerAssignmentId = (int) ($signer?->assignment_id ?? 0);
        }

        return self::make(
            (int) $notaDinas->kodenaskah_id,
            (int) $notaDinas->kodearsip_id,
            $signerAssignmentId > 0 ? $signerAssignmentId : null,
            (string) $notaDinas->tanggal_memo,
            $notaDinas->nomor_urut ? (int) $notaDinas->nomor_urut : null
        );
    }
}
