<?php

namespace App\Services\Arsip;

use App\Models\Karyawan;
use Illuminate\Support\Str;

class ArsipOwnerResolver
{
    public function resolveOwnerFromPenandatangan(?int $penandatanganId): array
    {
        if ($penandatanganId && $penandatanganId > 0) {
            $karyawan = Karyawan::query()->with('jabatan.direktorat')->find($penandatanganId);
            $direktorat = $karyawan?->jabatan?->direktorat;
            if ($direktorat) {
                $nama = (string) ($direktorat->nama_direktorat ?? 'Khusus');
                return [
                    'direktorat_id_snapshot' => (int) $direktorat->id_direktorat,
                    'direktorat_nama_snapshot' => $nama,
                    'direktorat_slug_snapshot' => Str::slug($nama) ?: 'khusus',
                    'owner_direktorat_fallback' => false,
                ];
            }
        }

        return [
            'direktorat_id_snapshot' => null,
            'direktorat_nama_snapshot' => 'Khusus',
            'direktorat_slug_snapshot' => 'khusus',
            'owner_direktorat_fallback' => true,
        ];
    }
}
