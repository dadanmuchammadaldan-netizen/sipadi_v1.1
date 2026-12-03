<?php

namespace App\Services\Arsip;

use App\Models\ArsipSipadi;
use App\Models\ArsipSipadiAkses;
use App\Models\ArsipSipadiFile;
use App\Models\Karyawan;
use App\Models\Memo;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Support\TimeAwareAssignmentResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ArsipSipadiService
{
    public function __construct(
        private ArsipOwnerResolver $ownerResolver,
        private ArsipSnapshotBuilder $snapshotBuilder,
        private ArsipAccessSnapshotBuilder $accessSnapshotBuilder,
        private ArsipFileMetadataBuilder $fileMetadataBuilder,
        private ArsipAccessLogService $accessLogService,
    ) {}

    public function archiveSuratMasuk(int $suratMasukId, int $actorId): ?ArsipSipadi
    {
        $existing = $this->ensureNotDuplicate('surat_masuk', $suratMasukId, 1);
        if ($existing) {
            return $existing;
        }

        $surat = SuratMasuk::query()->with([
            'lampiranFile',
            'tujuan.jabatan.direktorat',
            'diinputOleh.jabatan.direktorat',
            'tembusanSuratMasuk.karyawan.jabatan.direktorat',
            'disposisiSuratMasuk.detail.kepada.jabatan.direktorat',
            'disposisiSuratMasuk.tembusanDisposisiSuratMasuk.karyawan.jabatan.direktorat',
        ])->find($suratMasukId);
        if (! $surat) {
            return null;
        }

        return DB::transaction(function () use ($surat, $actorId) {
            $owner = $this->ownerResolver->resolveOwnerFromPenandatangan((int) ($surat->tujuan_id ?? 0));

            $payload = [
                'arsip_uid' => (string) Str::uuid(),
                'jenis_dokumen' => 'surat_masuk',
                'sumber_modul' => 'surat_masuk',
                'sumber_id' => (int) $surat->id_surat_masuk,
                'sumber_nomor' => $surat->nomor_agenda,
                'nomor_dokumen' => $surat->nomor_surat,
                'perihal' => $surat->perihal,
                'tanggal_dokumen' => $surat->tanggal_surat,
                'tanggal_arsip' => now(),
                'penandatangan_id_snapshot' => $surat->tujuan_id,
                'penandatangan_nama_snapshot' => $surat->tujuan?->nama_karyawan,
                'jabatan_penandatangan_snapshot' => TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $surat->tujuan,
                    snapshotLabel: $surat->tujuan_jabatan_snapshot ?? $surat->tujuan_display_label,
                    referenceDate: $surat->tanggal_surat ?? $surat->created_at
                ),
                'direktorat_id_snapshot' => $owner['direktorat_id_snapshot'],
                'direktorat_nama_snapshot' => $owner['direktorat_nama_snapshot'],
                'direktorat_slug_snapshot' => $owner['direktorat_slug_snapshot'],
                'owner_direktorat_fallback' => $owner['owner_direktorat_fallback'],
                'arsip_status' => 'aktif',
                'version_no' => 1,
                'is_locked' => false,
                'metadata_json' => ['module' => 'surat_masuk'],
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ];

            $arsip = $this->createArchiveRecord($payload);

            $files = $surat->lampiranFile->values()->map(function ($file, int $index) {
                return [
                    'file_role' => $index === 0 ? 'primary' : 'attachment',
                    'is_legal_file' => $index === 0,
                    'is_sensitive' => false,
                    'can_preview_default' => true,
                    'can_download_default' => true,
                    'original_filename' => $file->nama_file,
                    'stored_filename' => $file->nama_file,
                    'file_path' => $file->path_file,
                    'mime_type' => null,
                    'extension' => $file->tipe_file,
                    'file_size' => $file->ukuran_file,
                    'checksum_sha256' => null,
                    'source_table' => 'tb_surat_masuk_lampiran',
                    'source_file_id' => $file->id,
                    'storage_disk' => 'public',
                    'storage_backend' => 'local',
                ];
            })->all();

            $this->createFileRecords((int) $arsip->id_arsip_sipadi, $files);

            $accessRows = $this->accessSnapshotBuilder->build([
                'module' => 'surat_masuk',
                'surat' => $surat,
            ]);
            $this->createAccessSnapshot((int) $arsip->id_arsip_sipadi, $accessRows);
            $this->lockArchive((int) $arsip->id_arsip_sipadi, $actorId);

            return $arsip->fresh(['files', 'akses']);
        });
    }

    /**
     * @param array<int,array<string,mixed>> $files
     */
    public function appendExternalSuratMasukDispositionFiles(int $suratMasukId, array $files): void
    {
        if ($files === []) {
            return;
        }

        $archive = ArsipSipadi::query()
            ->where('sumber_modul', 'surat_masuk')
            ->where('sumber_id', $suratMasukId)
            ->first();

        if (! $archive) {
            return;
        }

        foreach ($files as $file) {
            $path = trim((string) ($file['file_path'] ?? ''));
            if ($path === '') {
                continue;
            }

            if ($archive->files()->where('file_path', $path)->exists()) {
                continue;
            }

            $archive->files()->create([
                'file_role' => (string) ($file['file_role'] ?? 'disposition'),
                'is_legal_file' => false,
                'is_sensitive' => false,
                'can_preview_default' => true,
                'can_download_default' => true,
                'original_filename' => (string) ($file['original_filename'] ?? basename($path)),
                'stored_filename' => basename($path),
                'file_path' => $path,
                'mime_type' => $file['mime_type'] ?? null,
                'extension' => (string) ($file['extension'] ?? pathinfo($path, PATHINFO_EXTENSION)),
                'file_size' => $file['file_size'] ?? null,
                'checksum_sha256' => null,
                'source_table' => (string) ($file['source_table'] ?? 'generated_disposisi_suratmasuk'),
                'source_file_id' => $file['source_file_id'] ?? null,
                'storage_disk' => 'public',
                'storage_backend' => 'local',
            ]);
        }
    }

    public function archiveSuratKeluar(int $suratKeluarId, int $actorId): ?ArsipSipadi
    {
        $existing = $this->ensureNotDuplicate('surat_keluar', $suratKeluarId, 1);
        if ($existing) {
            return $existing;
        }

        $surat = SuratKeluar::query()->with(['fileSurat', 'pembuat.jabatan.direktorat', 'penandatangan.jabatan.direktorat', 'penerima', 'tembusanSuratKeluar'])->find($suratKeluarId);
        if (! $surat) {
            return null;
        }

        $isExternal = (string) $surat->format_surat === 'external';
        $hasLegalFileRows = $surat->fileSurat->contains(
            static fn ($file): bool => in_array((string) $file->jenis_file, ['final_qr', 'final_internal', 'final_upload'], true)
        );
        $hasSigned = ! blank($surat->file_signed ?? null);
        if ($isExternal && ! $hasLegalFileRows && ! $hasSigned) {
            return null;
        }

        return DB::transaction(function () use ($surat, $actorId) {
            $owner = $this->ownerResolver->resolveOwnerFromPenandatangan((int) ($surat->penandatangan_id ?? 0));
            $isExternal = (string) $surat->format_surat === 'external';
            $hasLegalFileRows = $surat->fileSurat->contains(
                static fn ($file): bool => in_array((string) $file->jenis_file, ['final_qr', 'final_internal', 'final_upload'], true)
            );
            $hasSigned = ! blank($surat->file_signed ?? null);
            $status = 'aktif';

            $arsip = $this->createArchiveRecord([
                'arsip_uid' => (string) Str::uuid(),
                'jenis_dokumen' => 'surat_keluar',
                'sumber_modul' => 'surat_keluar',
                'sumber_id' => (int) $surat->id_surat_keluar,
                'sumber_nomor' => $surat->nomor_surat,
                'nomor_dokumen' => $surat->nomor_surat,
                'perihal' => $surat->perihal,
                'tanggal_dokumen' => $surat->tanggal_surat,
                'tanggal_arsip' => now(),
                'penandatangan_id_snapshot' => $surat->penandatangan_id,
                'penandatangan_nama_snapshot' => $surat->penandatangan?->nama_karyawan,
                'jabatan_penandatangan_snapshot' => TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $surat->penandatangan,
                    assignment: $surat->penandatanganAssignment ?? null,
                    snapshotLabel: $surat->penandatangan_jabatan_snapshot ?? null,
                    referenceDate: $surat->tanggal_surat ?? $surat->created_at
                ),
                'direktorat_id_snapshot' => $owner['direktorat_id_snapshot'],
                'direktorat_nama_snapshot' => $owner['direktorat_nama_snapshot'],
                'direktorat_slug_snapshot' => $owner['direktorat_slug_snapshot'],
                'owner_direktorat_fallback' => $owner['owner_direktorat_fallback'],
                'arsip_status' => $status,
                'version_no' => 1,
                'is_locked' => false,
                'metadata_json' => ['module' => 'surat_keluar', 'format_surat' => $surat->format_surat],
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $files = $surat->fileSurat->map(function ($file) {
                return [
                    'file_role' => in_array((string) $file->jenis_file, ['final_qr', 'final_internal', 'final_upload'], true) ? 'primary' : 'attachment',
                    'is_legal_file' => in_array((string) $file->jenis_file, ['final_qr', 'final_internal', 'final_upload'], true),
                    'is_sensitive' => false,
                    'can_preview_default' => true,
                    'can_download_default' => true,
                    'original_filename' => $file->nama_file,
                    'stored_filename' => $file->nama_file,
                    'file_path' => $file->path_file,
                    'mime_type' => $file->mime_type,
                    'extension' => pathinfo((string) $file->nama_file, PATHINFO_EXTENSION),
                    'file_size' => $file->ukuran_file,
                    'checksum_sha256' => null,
                    'source_table' => 'tb_file_surat',
                    'source_file_id' => $file->id,
                    'storage_disk' => 'public',
                    'storage_backend' => 'local',
                ];
            })->all();

            if ($isExternal && $hasSigned && ! $hasLegalFileRows) {
                $files[] = [
                    'file_role' => 'primary',
                    'is_legal_file' => true,
                    'is_sensitive' => false,
                    'can_preview_default' => true,
                    'can_download_default' => true,
                    'original_filename' => basename((string) $surat->file_signed),
                    'stored_filename' => basename((string) $surat->file_signed),
                    'file_path' => $surat->file_signed,
                    'mime_type' => 'application/pdf',
                    'extension' => 'pdf',
                    'file_size' => null,
                    'checksum_sha256' => null,
                    'source_table' => 'tb_surat_keluar',
                    'source_file_id' => $surat->id_surat_keluar,
                    'storage_disk' => 'public',
                    'storage_backend' => 'local',
                ];
            }

            $this->createFileRecords((int) $arsip->id_arsip_sipadi, $files);

            $accessRows = [
                $this->buildAccessRow((int) $surat->pembuat_id, 'pembuat', 'tb_surat_keluar.pembuat_id', true, true, $surat->pembuat?->nama_karyawan, $surat->pembuat?->jabatan?->nama_jabatan, $surat->pembuat?->jabatan?->direktorat?->nama_direktorat),
                $this->buildAccessRow((int) $surat->penandatangan_id, 'penandatangan', 'tb_surat_keluar.penandatangan_id', true, true, $surat->penandatangan?->nama_karyawan, $surat->penandatangan?->jabatan?->nama_jabatan, $surat->penandatangan?->jabatan?->direktorat?->nama_direktorat),
            ];

            foreach ($surat->penerima as $penerima) {
                $accessRows[] = $this->buildAccessRow((int) ($penerima->id_karyawan ?? 0), 'penerima', 'tb_penerima_surat_keluar', true, true, $penerima->nama_penerima, null, null);
            }
            foreach ($surat->tembusanSuratKeluar as $tembusan) {
                $accessRows[] = $this->buildAccessRow((int) ($tembusan->id_karyawan ?? 0), 'tembusan', 'tb_tembusan_suratkeluar', true, false, null, null, null);
            }

            $this->createAccessSnapshot((int) $arsip->id_arsip_sipadi, array_values(array_filter($accessRows)));

            $this->lockArchive((int) $arsip->id_arsip_sipadi, $actorId);

            return $arsip->fresh(['files', 'akses']);
        });
    }

    public function archiveMemorandum(int $memoId, int $actorId): ?ArsipSipadi
    {
        $existing = $this->ensureNotDuplicate('memorandum', $memoId, 1);
        if ($existing) {
            return $existing;
        }

        $memo = Memo::query()->with(['fileMemo', 'pembuat.jabatan.direktorat', 'penandatanganKaryawan.jabatan.direktorat', 'penerima', 'tembusanMemo', 'disposisiDetail'])->find($memoId);
        if (! $memo) {
            return null;
        }

        if ((string) ($memo->status_memo ?? '') !== Memo::STATUS_SELESAI) {
            return null;
        }

        return DB::transaction(function () use ($memo, $actorId) {
            $owner = $this->ownerResolver->resolveOwnerFromPenandatangan((int) ($memo->penandatangan_id ?? 0));

            $arsip = $this->createArchiveRecord([
                'arsip_uid' => (string) Str::uuid(),
                'jenis_dokumen' => 'memorandum',
                'sumber_modul' => 'memorandum',
                'sumber_id' => (int) $memo->id_memo,
                'sumber_nomor' => $memo->nomor_memo,
                'nomor_dokumen' => $memo->nomor_memo,
                'perihal' => $memo->perihal,
                'tanggal_dokumen' => $memo->tanggal_memo,
                'tanggal_arsip' => now(),
                'penandatangan_id_snapshot' => $memo->penandatangan_id,
                'penandatangan_nama_snapshot' => $memo->penandatanganKaryawan?->nama_karyawan,
                'jabatan_penandatangan_snapshot' => TimeAwareAssignmentResolver::resolveDisplayLabel(
                    karyawan: $memo->penandatanganKaryawan,
                    assignment: $memo->penandatanganAssignment ?? null,
                    snapshotLabel: $memo->penandatangan_jabatan_snapshot ?? null,
                    referenceDate: $memo->tanggal_memo ?? $memo->created_at
                ),
                'direktorat_id_snapshot' => $owner['direktorat_id_snapshot'],
                'direktorat_nama_snapshot' => $owner['direktorat_nama_snapshot'],
                'direktorat_slug_snapshot' => $owner['direktorat_slug_snapshot'],
                'owner_direktorat_fallback' => $owner['owner_direktorat_fallback'],
                'arsip_status' => 'aktif',
                'version_no' => 1,
                'is_locked' => false,
                'metadata_json' => ['module' => 'memorandum'],
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $files = $memo->fileMemo
                ->filter(static fn ($file): bool => (string) $file->jenis_file !== 'history_disposisi')
                ->map(function ($file) {
                    return [
                        'file_role' => $file->jenis_file === 'final' ? 'primary' : 'attachment',
                        'is_legal_file' => (string) $file->jenis_file === 'final',
                        'is_sensitive' => false,
                        'can_preview_default' => true,
                        'can_download_default' => true,
                        'original_filename' => $file->nama_file,
                        'stored_filename' => $file->nama_file,
                        'file_path' => $file->path_file,
                        'mime_type' => $file->mime_type,
                        'extension' => pathinfo((string) $file->nama_file, PATHINFO_EXTENSION),
                        'file_size' => $file->ukuran_file,
                        'checksum_sha256' => null,
                        'source_table' => 'tb_file_memo',
                        'source_file_id' => $file->id,
                        'storage_disk' => 'public',
                        'storage_backend' => 'local',
                    ];
                })
                ->all();

            $this->createFileRecords((int) $arsip->id_arsip_sipadi, $files);

            $accessRows = [
                $this->buildAccessRow((int) $memo->pembuat_id, 'pembuat', 'tb_memo.pembuat_id', true, true, $memo->pembuat?->nama_karyawan, $memo->pembuat?->jabatan?->nama_jabatan, $memo->pembuat?->jabatan?->direktorat?->nama_direktorat),
                $this->buildAccessRow((int) $memo->penandatangan_id, 'penandatangan', 'tb_memo.penandatangan_id', true, true, $memo->penandatanganKaryawan?->nama_karyawan, $memo->penandatanganKaryawan?->jabatan?->nama_jabatan, $memo->penandatanganKaryawan?->jabatan?->direktorat?->nama_direktorat),
            ];

            foreach ($memo->penerima as $penerima) {
                $accessRows[] = $this->buildAccessRow((int) ($penerima->karyawan_id ?? 0), 'penerima', 'tb_memo_penerima', true, true, $penerima->karyawan?->nama_karyawan, $penerima->karyawan?->jabatan?->nama_jabatan, $penerima->karyawan?->jabatan?->direktorat?->nama_direktorat);
            }
            foreach ($memo->tembusanMemo as $tembusan) {
                $accessRows[] = $this->buildAccessRow((int) ($tembusan->id_karyawan ?? 0), 'tembusan', 'tb_tembusan_memo', true, false, $tembusan->karyawan?->nama_karyawan ?? null, $tembusan->karyawan?->jabatan?->nama_jabatan ?? null, $tembusan->karyawan?->jabatan?->direktorat?->nama_direktorat ?? null);
            }

            $this->createAccessSnapshot((int) $arsip->id_arsip_sipadi, array_values(array_filter($accessRows)));
            $this->lockArchive((int) $arsip->id_arsip_sipadi, $actorId);

            return $arsip->fresh(['files', 'akses']);
        });
    }

    public function ensureNotDuplicate(string $sumberModul, int $sumberId, int $versionNo = 1): ?ArsipSipadi
    {
        return ArsipSipadi::query()
            ->where('sumber_modul', $sumberModul)
            ->where('sumber_id', $sumberId)
            ->where('version_no', $versionNo)
            ->first();
    }

    public function createArchiveRecord(array $payload): ArsipSipadi
    {
        return ArsipSipadi::query()->create($payload);
    }

    public function createFileRecords(int $arsipId, array $files): void
    {
        foreach ($files as $file) {
            ArsipSipadiFile::query()->create(array_merge($file, ['arsip_id' => $arsipId]));
        }
    }

    public function createAccessSnapshot(int $arsipId, array $accessRows): void
    {
        foreach ($accessRows as $row) {
            ArsipSipadiAkses::query()->firstOrCreate(
                [
                    'arsip_id' => $arsipId,
                    'karyawan_id' => $row['karyawan_id'],
                    'role_akses' => $row['role_akses'],
                    'sumber_relasi' => $row['sumber_relasi'],
                ],
                [
                    'can_view' => $row['can_view'] ?? true,
                    'can_download' => $row['can_download'] ?? false,
                    'nama_snapshot' => $row['nama_snapshot'] ?? null,
                    'jabatan_snapshot' => $row['jabatan_snapshot'] ?? null,
                    'direktorat_snapshot' => $row['direktorat_snapshot'] ?? null,
                    'is_active' => true,
                ]
            );
        }
    }

    public function lockArchive(int $arsipId, int $actorId): ?ArsipSipadi
    {
        $arsip = ArsipSipadi::query()->find($arsipId);

        if (! $arsip) {
            return null;
        }

        $arsip->forceFill([
            'is_locked' => true,
            'locked_at' => now(),
            'locked_by' => $actorId,
            'arsip_status' => 'archived_locked',
            'updated_by' => $actorId,
        ])->save();

        return $arsip;
    }

    public function markWaitingFinalFile(int $arsipId, string $reason): ?ArsipSipadi
    {
        $arsip = ArsipSipadi::query()->find($arsipId);

        if (! $arsip) {
            return null;
        }

        $metadata = is_array($arsip->metadata_json) ? $arsip->metadata_json : [];
        $metadata['waiting_file_reason'] = $reason;

        $arsip->forceFill([
            'arsip_status' => 'menunggu_file_final',
            'metadata_json' => $metadata,
        ])->save();

        return $arsip;
    }

    public function createNewVersion(int $arsipId, array $overridePayload, int $actorId): ?ArsipSipadi
    {
        return null;
    }

    private function buildAccessRow(int $karyawanId, string $roleAkses, string $sumberRelasi, bool $canView, bool $canDownload, ?string $nama, ?string $jabatan, ?string $direktorat): ?array
    {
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
}
