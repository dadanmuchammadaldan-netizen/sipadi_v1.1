<?php

namespace App\Services\Arsip;

class ArsipSnapshotBuilder
{
    /**
     * TODO: Build normalized archive snapshot payload for tb_arsip_sipadi.
     *
     * @param array<string, mixed> $sourceData
     * @return array<string, mixed>
     */
    public function build(array $sourceData): array
    {
        return [
            'arsip_uid' => (string) \Illuminate\Support\Str::uuid(),
            'jenis_dokumen' => $sourceData['jenis_dokumen'] ?? null,
            'sumber_modul' => $sourceData['sumber_modul'] ?? null,
            'sumber_id' => $sourceData['sumber_id'] ?? null,
            'sumber_nomor' => $sourceData['sumber_nomor'] ?? null,
            'nomor_dokumen' => $sourceData['nomor_dokumen'] ?? null,
            'perihal' => $sourceData['perihal'] ?? null,
            'tanggal_dokumen' => $sourceData['tanggal_dokumen'] ?? null,
            'tanggal_arsip' => now(),
            'arsip_status' => $sourceData['arsip_status'] ?? 'aktif',
            'version_no' => $sourceData['version_no'] ?? 1,
            'is_locked' => false,
            'metadata_json' => $sourceData['metadata_json'] ?? null,
            'created_by' => $sourceData['actor_id'] ?? null,
            'updated_by' => $sourceData['actor_id'] ?? null,
        ];
    }
}
