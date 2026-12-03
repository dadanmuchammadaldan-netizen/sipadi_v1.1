<?php

namespace App\Services\Arsip;

use App\Models\SuratMasuk;

class ArsipAccessSnapshotBuilder
{
    /**
     * TODO: Build access snapshot rows from document relations.
     *
     * @param array<string, mixed> $context
     * @return array<int, array<string, mixed>>
     */
    public function build(array $context): array
    {
        $module = (string) ($context['module'] ?? '');

        if ($module === 'surat_masuk' && isset($context['surat']) && $context['surat'] instanceof SuratMasuk) {
            /** @var SuratMasuk $surat */
            $surat = $context['surat'];

            $rows = [];

            $rows[] = $this->row(
                (int) ($surat->diinput_oleh ?? 0),
                'pembuat',
                'tb_surat_masuk.diinput_oleh',
                true,
                true,
                $surat->diinputOleh?->nama_karyawan,
                $surat->diinputOleh?->jabatan?->nama_jabatan,
                $surat->diinputOleh?->jabatan?->direktorat?->nama_direktorat
            );

            $rows[] = $this->row(
                (int) ($surat->tujuan_id ?? 0),
                'penerima',
                'tb_surat_masuk.tujuan_id',
                true,
                true,
                $surat->tujuan?->nama_karyawan,
                $surat->tujuan?->jabatan?->nama_jabatan,
                $surat->tujuan?->jabatan?->direktorat?->nama_direktorat
            );

            foreach ($surat->tembusanSuratMasuk as $tembusan) {
                $rows[] = $this->row(
                    (int) ($tembusan->id_karyawan ?? 0),
                    'tembusan',
                    'tb_tembusan_suratmasuk',
                    true,
                    false,
                    $tembusan->karyawan?->nama_karyawan,
                    $tembusan->karyawan?->jabatan?->nama_jabatan,
                    $tembusan->karyawan?->jabatan?->direktorat?->nama_direktorat
                );
            }

            foreach ($surat->disposisiSuratMasuk as $disposisi) {
                foreach ($disposisi->detail as $detail) {
                    $rows[] = $this->row(
                        (int) ($detail->kepada_id ?? 0),
                        'disposisi',
                        'tb_disposisi_suratmasuk_detail',
                        true,
                        false,
                        $detail->kepada?->nama_karyawan,
                        $detail->kepada?->jabatan?->nama_jabatan,
                        $detail->kepada?->jabatan?->direktorat?->nama_direktorat
                    );
                }

                foreach ($disposisi->tembusanDisposisiSuratMasuk as $tembusanDisposisi) {
                    $rows[] = $this->row(
                        (int) ($tembusanDisposisi->id_karyawan ?? 0),
                        'tembusan_disposisi',
                        'tb_tembusan_disposisi_suratmasuk',
                        true,
                        false,
                        $tembusanDisposisi->karyawan?->nama_karyawan,
                        $tembusanDisposisi->karyawan?->jabatan?->nama_jabatan,
                        $tembusanDisposisi->karyawan?->jabatan?->direktorat?->nama_direktorat
                    );
                }
            }

            return $this->deduplicate($rows);
        }

        return [];
    }

    private function row(
        int $karyawanId,
        string $roleAkses,
        string $sumberRelasi,
        bool $canView,
        bool $canDownload,
        ?string $nama,
        ?string $jabatan,
        ?string $direktorat
    ): ?array {
        if ($karyawanId <= 0) {
            return null;
        }

        return [
            'karyawan_id' => $karyawanId,
            'role_akses' => $roleAkses,
            'sumber_relasi' => $sumberRelasi,
            'can_view' => $canView,
            'can_download' => $canDownload,
            'nama_snapshot' => $nama,
            'jabatan_snapshot' => $jabatan,
            'direktorat_snapshot' => $direktorat,
        ];
    }

    /**
     * @param array<int, array<string,mixed>|null> $rows
     * @return array<int, array<string,mixed>>
     */
    private function deduplicate(array $rows): array
    {
        $seen = [];
        $result = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $key = implode('|', [
                (string) $row['karyawan_id'],
                (string) $row['role_akses'],
                (string) $row['sumber_relasi'],
            ]);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $result[] = $row;
        }

        return $result;
    }
}
