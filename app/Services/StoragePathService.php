<?php

namespace App\Services;

use App\Models\JabatanAssignment;
use App\Models\KodeJabatan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoragePathService
{
    /**
     * @return array<string,string>
     */
    public static function legacyToTargetPrefixes(): array
    {
        return [
            'public/surat_keluar/lampiran/converted/' => 'documents/surat-keluar/attachments/converted/',
            'public/surat_keluar/lampiran/' => 'documents/surat-keluar/attachments/',
            'dokumen/memorandum/' => 'documents/memorandum/attachments/',
            'dokumen/surat-keluar-final/' => 'documents/surat-keluar/final/',
            'dokumen/surat-masuk/' => 'documents/surat-masuk/attachments/',
            'masuk/' => 'documents/surat-masuk/attachments/',
            'dokumen/surat-tugas/' => 'documents/surat-tugas/attachments/',
            'surat_keluar/' => 'documents/surat-keluar/signed/',
            'qr/karyawan/' => 'signatures/qr/karyawan/',
            'memo/temp/' => 'temp/memorandum/',
        ];
    }

    public static function legacyMemorandumAttachmentDirectory(int $memoId): string
    {
        return 'dokumen/memorandum/'.$memoId;
    }

    public static function targetMemorandumAttachmentDirectory(int $memoId): string
    {
        return 'documents/memorandum/attachments/'.$memoId;
    }

    public static function targetSuratKeluarDisposisiDirectory(SuratKeluar $surat, int $disposisiId): string
    {
        $context = self::suratKeluarStorageContext($surat);

        return implode('/', [
            'documents/surat-keluar/disposisi',
            $context['year'],
            $context['kode_arsip'],
            'surat-disposisi-'.$disposisiId,
            'file',
        ]);
    }

    public static function targetMemorandumFinalDirectory(int $memoId): string
    {
        return 'documents/memorandum/'.$memoId;
    }

    public static function targetNotaDinasBaseDirectory(
        int $documentId,
        ?string $kodeJabatanAssignment,
        mixed $dateSource = null
    ): string {
        $year = self::resolveStorageYear($dateSource);
        $kodeSegment = self::safeStorageSegment((string) $kodeJabatanAssignment);

        if ($kodeSegment === '' || $kodeSegment === '-') {
            $kodeSegment = 'tanpa-kode-jabatan';
        }

        return implode('/', [
            'documents/nota-dinas',
            $year,
            $kodeSegment,
            'nd-'.max(0, $documentId),
        ]);
    }

    public static function targetNotaDinasFinalDirectory(
        int $documentId,
        ?string $kodeJabatanAssignment,
        mixed $dateSource = null
    ): string {
        return self::targetNotaDinasBaseDirectory($documentId, $kodeJabatanAssignment, $dateSource).'/final';
    }

    public static function targetNotaDinasAttachmentDirectory(
        int $documentId,
        ?string $kodeJabatanAssignment,
        mixed $dateSource = null
    ): string {
        return self::targetNotaDinasBaseDirectory($documentId, $kodeJabatanAssignment, $dateSource).'/attachments';
    }

    public static function targetNotaDinasDisposisiDirectory(
        int $documentId,
        ?string $kodeJabatanAssignment,
        mixed $dateSource = null
    ): string {
        return self::targetNotaDinasBaseDirectory($documentId, $kodeJabatanAssignment, $dateSource).'/disposisi';
    }

    /**
     * Resolusi direktori Nota Dinas murni berdasarkan JabatanAssignment penandatangan
     * (tidak bergantung pada id_karyawan / NIK).
     */
    public static function targetNotaDinasDirectoryForAssignment(
        int $documentId,
        ?JabatanAssignment $signerAssignment,
        mixed $dateSource = null,
        string $subFolder = ''
    ): string {
        $kodeJabatan = self::resolveKodeJabatanFromAssignment($signerAssignment);
        $base = self::targetNotaDinasBaseDirectory($documentId, $kodeJabatan, $dateSource);
        $cleanSubFolder = self::safeStorageSegment($subFolder);

        return $cleanSubFolder !== '' ? $base.'/'.$cleanSubFolder : $base;
    }

    public static function legacySuratKeluarFinalDirectory(int $suratKeluarId): string
    {
        return 'dokumen/surat-keluar-final/'.$suratKeluarId;
    }

    public static function targetSuratKeluarFinalDirectory(int $suratKeluarId): string
    {
        return 'documents/surat-keluar/final/'.$suratKeluarId;
    }

    public static function targetSuratKeluarInternalFinalDirectory(int $suratId): string
    {
        return 'documents/surat-keluar/internal/'.$suratId;
    }

    public static function legacySuratMasukAttachmentDirectory(int $suratMasukId): string
    {
        return 'dokumen/surat-masuk/'.$suratMasukId;
    }

    public static function targetSuratMasukAttachmentDirectory(int $suratMasukId): string
    {
        return 'documents/surat-masuk/attachments/'.$suratMasukId;
    }

    public static function targetExternalSuratMasukAttachmentDirectory(SuratMasuk $surat): string
    {
        $context = self::externalSuratMasukStorageContext($surat);

        return implode('/', [
            'documents/surat-masuk/attachments',
            $context['year'],
            $context['agenda_segment'],
        ]);
    }

    public static function targetExternalSuratMasukDisposisiDirectory(SuratMasuk $surat, int $disposisiId): string
    {
        return self::targetExternalSuratMasukAttachmentDirectory($surat).'/disposisi/disposisi-'.$disposisiId;
    }

    public static function targetExternalSuratMasukAttachmentFilename(
        SuratMasuk $surat,
        string $extension,
        int $sequence
    ): string {
        $context = self::externalSuratMasukStorageContext($surat);

        return self::externalSuratMasukFilename(
            $context['agenda_segment'].'-lampiran',
            $extension,
            $sequence
        );
    }

    public static function targetExternalSuratMasukDisposisiFilename(
        SuratMasuk $surat,
        int $disposisiId,
        string $extension,
        int $sequence
    ): string {
        $context = self::externalSuratMasukStorageContext($surat);

        return self::externalSuratMasukFilename(
            $context['agenda_segment'].'-disposisi-'.$disposisiId.'-lampiran',
            $extension,
            $sequence
        );
    }

    public static function targetExternalSuratMasukDisposisiAttachmentFilename(
        SuratMasuk $surat,
        string $originalName
    ): string {
        $prefix = self::externalSuratMasukDisposisiFilenamePrefix($surat);
        $baseName = self::safeStorageSegment((string) pathinfo($originalName, PATHINFO_FILENAME)) ?: 'file';
        $extension = self::safeStorageSegment((string) pathinfo($originalName, PATHINFO_EXTENSION));
        $filename = $prefix.'-lampiran-'.$baseName;

        return $extension !== '' ? $filename.'.'.strtolower($extension) : $filename;
    }

    public static function targetExternalSuratMasukDisposisiHistoryFilename(
        SuratMasuk $surat
    ): string {
        return self::externalSuratMasukDisposisiFilenamePrefix($surat).'-riwayat-disposisi.pdf';
    }

    public static function legacySuratTugasAttachmentDirectory(int $suratTugasId): string
    {
        return 'dokumen/surat-tugas/'.$suratTugasId;
    }

    public static function targetSuratTugasAttachmentDirectory(int $suratTugasId): string
    {
        return 'documents/surat-tugas/attachments/'.$suratTugasId;
    }

    public static function legacySuratKeluarSignedPath(string $filename): string
    {
        return 'surat_keluar/'.$filename;
    }

    public static function targetSuratKeluarSignedPath(string $filename): string
    {
        return 'documents/surat-keluar/signed/'.$filename;
    }

    public static function targetSuratKeluarFinalQrDirectoryForSurat(SuratKeluar $surat): string
    {
        $context = self::suratKeluarStorageContext($surat);

        return self::appendSegment('documents/surat-keluar/signed', implode('/', [
            $context['year'],
            $context['kode_arsip'],
            $context['surat_segment'],
        ]));
    }

    public static function legacySuratKeluarLampiranPublicRelativeDirectory(): string
    {
        return 'surat_keluar/lampiran';
    }

    public static function legacySuratKeluarLampiranStoredPath(string $filename): string
    {
        return 'public/'.self::legacySuratKeluarLampiranPublicRelativeDirectory().'/'.$filename;
    }

    public static function targetSuratKeluarLampiranDirectory(): string
    {
        return 'documents/surat-keluar/attachments';
    }

    public static function targetSuratKeluarLampiranDirectoryForSurat(SuratKeluar $surat): string
    {
        $context = self::suratKeluarStorageContext($surat);

        return implode('/', [
            self::targetSuratKeluarLampiranDirectory(),
            $context['year'],
            $context['kode_arsip'],
            $context['surat_segment'],
            'file',
        ]);
    }

    public static function targetSuratKeluarWetSignatureDirectory(): string
    {
        return self::targetSuratKeluarLampiranDirectory().'/ttd_basah';
    }

    public static function targetSuratKeluarWetSignatureDirectoryForSurat(SuratKeluar $surat): string
    {
        $context = self::suratKeluarStorageContext($surat);

        return self::appendSegment(self::targetSuratKeluarWetSignatureDirectory(), implode('/', [
            $context['year'],
            $context['kode_arsip'],
            $context['surat_segment'],
        ]));
    }

    public static function legacySuratKeluarConvertedRelativePath(int $lampiranId): string
    {
        return self::legacySuratKeluarLampiranPublicRelativeDirectory().'/converted/'.$lampiranId.'.pdf';
    }

    public static function targetSuratKeluarConvertedRelativePath(int $lampiranId): string
    {
        return 'documents/surat-keluar/attachments/converted/'.$lampiranId.'.pdf';
    }

    public static function legacyQrKaryawanPath(string $filename): string
    {
        return 'qr/karyawan/'.$filename;
    }

    public static function targetQrKaryawanPath(string $filename): string
    {
        return 'signatures/qr/karyawan/'.$filename;
    }

    public static function legacyPrivateMemoTempDirectory(?string $segment = null): string
    {
        return self::appendSegment('memo/temp', $segment);
    }

    public static function targetPrivateMemoTempDirectory(?string $segment = null): string
    {
        return self::appendSegment('temp/memorandum', $segment);
    }

    /**
     * @return array<int,string>
     */
    public static function candidateRelativePaths(?string $path): array
    {
        $normalized = self::normalizePath($path);

        if ($normalized === null) {
            return [];
        }

        $candidates = [$normalized];
        $target = self::toTargetPath($normalized);
        $legacy = self::toLegacyPath($normalized);

        if ($target !== null && $target !== $normalized) {
            $candidates[] = $target;

            foreach (self::legacyVariantsForTargetPath($target) as $variant) {
                if ($variant !== $normalized) {
                    $candidates[] = $variant;
                }
            }
        }

        if ($legacy !== null && $legacy !== $normalized) {
            $candidates[] = $legacy;
        }

        foreach (self::legacyVariantsForTargetPath($normalized) as $variant) {
            if ($variant !== $normalized) {
                $candidates[] = $variant;
            }
        }

        // Fallback backward-compatibility untuk lampiran memorandum:
        // Mendukung path lama documents/memorandum/{id}/{file} maupun modern documents/memorandum/attachments/{id}/{file}
        if (str_starts_with($normalized, 'documents/memorandum/attachments/')) {
            $suffix = substr($normalized, strlen('documents/memorandum/attachments/'));
            $candidates[] = 'documents/memorandum/'.$suffix;
            $candidates[] = 'dokumen/memorandum/'.$suffix;
        } elseif (str_starts_with($normalized, 'documents/memorandum/') && ! str_starts_with($normalized, 'documents/memorandum/attachments/')) {
            $suffix = substr($normalized, strlen('documents/memorandum/'));
            $candidates[] = 'documents/memorandum/attachments/'.$suffix;
            $candidates[] = 'dokumen/memorandum/'.$suffix;
        }

        return array_values(array_unique($candidates));
    }

    /**
     * @return array<int,string>
     */
    public static function candidateAbsolutePaths(?string $path): array
    {
        $paths = [];

        foreach (self::candidateRelativePaths($path) as $candidate) {
            $paths[] = Storage::disk('local')->path($candidate);
            $paths[] = storage_path('app/private/'.$candidate);
            $paths[] = storage_path('app/'.$candidate);
            $paths[] = Storage::disk('local')->path($candidate);
            $paths[] = storage_path('app/private/'.$candidate);
            $paths[] = storage_path('app/'.$candidate);
            $paths[] = Storage::disk('public')->path($candidate);

            if (str_starts_with($candidate, 'public/')) {
                $paths[] = public_path(substr($candidate, 7));
            } else {
                $paths[] = storage_path('app/public/'.$candidate);
                $paths[] = public_path('storage/'.$candidate);
                $paths[] = public_path($candidate);
            }
        }

        return array_values(array_unique($paths));
    }

    public static function resolveExistingAbsolutePath(?string $path): ?string
    {
        $candidatePaths = self::candidateAbsolutePaths($path);

        foreach ($candidatePaths as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        // Fallback tangguh: pencarian case-insensitive pada direktori induk (Linux compatibility)
        foreach ($candidatePaths as $candidate) {
            $dir = dirname($candidate);
            $basename = basename($candidate);

            if ($basename !== '' && is_dir($dir) && is_readable($dir)) {
                $files = @scandir($dir);
                if (is_array($files)) {
                    foreach ($files as $file) {
                        if ($file !== '.' && $file !== '..' && strcasecmp($file, $basename) === 0) {
                            $resolved = $dir.DIRECTORY_SEPARATOR.$file;
                            if (is_file($resolved)) {
                                return $resolved;
                            }
                        }
                    }
                }
            }
        }

        return null;
    }

    public static function resolveExistingRelativePath(?string $path): ?string
    {
        foreach (self::candidateRelativePaths($path) as $candidate) {
            foreach (self::absolutePathsForExactPath($candidate) as $absolutePath) {
                if (is_file($absolutePath)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    public static function resolvePublicUrl(?string $path): ?string
    {
        $normalized = self::normalizePath($path);

        if ($normalized === null) {
            return null;
        }

        if (str_starts_with($normalized, 'public/')) {
            return asset(substr($normalized, 7));
        }

        return asset('storage/'.$normalized);
    }

    public static function toTargetPath(?string $path): ?string
    {
        return self::remapPath($path, self::legacyToTargetPrefixes());
    }

    public static function toLegacyPath(?string $path): ?string
    {
        return self::remapPath($path, self::targetToPrimaryLegacyPrefixes());
    }

    /**
     * @return array<int,string>
     */
    private static function legacyVariantsForTargetPath(?string $path): array
    {
        $normalized = self::normalizePath($path);

        if ($normalized === null) {
            return [];
        }

        $variants = [];

        foreach (self::targetToLegacyPrefixes() as $targetPrefix => $legacyPrefixes) {
            if (! str_starts_with($normalized, $targetPrefix)) {
                continue;
            }

            $suffix = substr($normalized, strlen($targetPrefix));

            foreach ($legacyPrefixes as $legacyPrefix) {
                $variants[] = $legacyPrefix.$suffix;
            }
        }

        return array_values(array_unique($variants));
    }

    private static function normalizePath(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $normalized = trim(str_replace('\\', '/', $path));
        $normalized = ltrim($normalized, '/');

        // Strip internal storage path prefixes if stored with prefix in DB
        if (str_starts_with($normalized, 'storage/app/public/')) {
            $normalized = substr($normalized, strlen('storage/app/public/'));
        } elseif (str_starts_with($normalized, 'storage/')) {
            $normalized = substr($normalized, strlen('storage/'));
        }

        if (str_contains($normalized, '..')) {
            $segments = explode('/', $normalized);
            if (in_array('..', $segments, true)) {
                return null;
            }
        }

        return $normalized === '' ? null : $normalized;
    }

    /**
     * @param  array<string,string>  $mapping
     */
    private static function remapPath(?string $path, array $mapping): ?string
    {
        $normalized = self::normalizePath($path);

        if ($normalized === null) {
            return null;
        }

        foreach ($mapping as $from => $to) {
            if (str_starts_with($normalized, $from)) {
                return $to.substr($normalized, strlen($from));
            }
        }

        return $normalized;
    }

    /**
     * @return array<string,array<int,string>>
     */
    private static function targetToLegacyPrefixes(): array
    {
        $mapping = [];

        foreach (self::legacyToTargetPrefixes() as $legacyPrefix => $targetPrefix) {
            $mapping[$targetPrefix] ??= [];
            $mapping[$targetPrefix][] = $legacyPrefix;
        }

        return $mapping;
    }

    /**
     * @return array<string,string>
     */
    private static function targetToPrimaryLegacyPrefixes(): array
    {
        $mapping = [];

        foreach (self::targetToLegacyPrefixes() as $targetPrefix => $legacyPrefixes) {
            $mapping[$targetPrefix] = $legacyPrefixes[0];
        }

        return $mapping;
    }

    private static function appendSegment(string $base, ?string $segment): string
    {
        $normalized = self::normalizePath($segment);

        if ($normalized === null) {
            return $base;
        }

        return $base.'/'.$normalized;
    }

    /**
     * @return array{year:string,kode_arsip:string,surat_segment:string}
     */
    private static function suratKeluarStorageContext(SuratKeluar $surat): array
    {
        $yearSource = $surat->tanggal_surat
            ?? $surat->created_at
            ?? Carbon::now();
        $year = (string) Carbon::parse($yearSource)->format('Y');

        $kodeArsip = trim((string) ($surat->kodeArsip?->kode_arsip ?? ''));
        $kodeArsipSlug = Str::slug($kodeArsip, '-');

        if ($kodeArsipSlug === '') {
            $kodeArsipSlug = 'tanpa-kode-arsip';
        }

        return [
            'year' => $year,
            'kode_arsip' => $kodeArsipSlug,
            'surat_segment' => 'surat-'.(int) $surat->id_surat_keluar,
        ];
    }

    /**
     * @return array{year:string,agenda_segment:string}
     */
    private static function externalSuratMasukStorageContext(SuratMasuk $surat): array
    {
        $yearSource = $surat->created_at
            ?? $surat->tanggal_diterima
            ?? Carbon::now();
        $agenda = self::safeStorageSegment((string) $surat->nomor_agenda);

        if ($agenda === '') {
            $agenda = 'tanpa-agenda-'.(int) $surat->id_surat_masuk;
        }

        return [
            'year' => (string) Carbon::parse($yearSource)->format('Y'),
            'agenda_segment' => 'agenda-'.$agenda,
        ];
    }

    private static function externalSuratMasukFilename(string $prefix, string $extension, int $sequence): string
    {
        $safeExtension = preg_replace('/[^A-Za-z0-9]/', '', strtolower(trim($extension))) ?: '';
        $filename = $prefix.'-'.str_pad((string) max(1, $sequence), 2, '0', STR_PAD_LEFT);

        return $safeExtension !== '' ? $filename.'.'.$safeExtension : $filename;
    }

    private static function externalSuratMasukDisposisiFilenamePrefix(SuratMasuk $surat): string
    {
        $context = self::externalSuratMasukStorageContext($surat);
        $agendaSegment = preg_replace('/^agenda-/', '', $context['agenda_segment']) ?: $context['agenda_segment'];

        return $agendaSegment;
    }

    private static function safeStorageSegment(string $value): string
    {
        $segment = preg_replace('/[^A-Za-z0-9._-]+/', '-', trim($value)) ?: '';

        return trim($segment, '-_.');
    }

    private static function resolveStorageYear(mixed $dateSource): string
    {
        if ($dateSource instanceof \DateTimeInterface) {
            return Carbon::instance($dateSource)->format('Y');
        }

        if (is_string($dateSource) && trim($dateSource) !== '') {
            return Carbon::parse($dateSource)->format('Y');
        }

        return Carbon::now()->format('Y');
    }

    private static function resolveKodeJabatanFromAssignment(?JabatanAssignment $assignment): ?string
    {
        if ($assignment === null) {
            return null;
        }

        $jabatan = $assignment->relationLoaded('jabatan')
            ? $assignment->getRelation('jabatan')
            : $assignment->jabatan;

        if ($jabatan !== null && $jabatan->relationLoaded('kodeJabatan')) {
            $kodeRelation = $jabatan->getRelation('kodeJabatan');

            if ($kodeRelation instanceof KodeJabatan) {
                $val = trim((string) $kodeRelation->kode_jabatan);

                return $val !== '' ? $val : null;
            }

            if ($kodeRelation instanceof \Illuminate\Support\Collection) {
                $found = $kodeRelation->first(
                    static fn ($row): bool => $row instanceof KodeJabatan && trim((string) $row->kode_jabatan) !== ''
                );

                return $found ? trim((string) $found->kode_jabatan) : null;
            }
        }

        $jabatanId = (int) ($jabatan?->id_jabatan ?? $assignment->jabatan_id ?? 0);
        if ($jabatanId <= 0) {
            return null;
        }

        $kode = KodeJabatan::query()
            ->where('pemilik_kode', $jabatanId)
            ->where('kode_jabatan', '!=', '')
            ->value('kode_jabatan');

        return filled($kode) ? trim((string) $kode) : null;
    }

    /**
     * @return array<int,string>
     */
    private static function absolutePathsForExactPath(string $path): array
    {
        if (str_starts_with($path, 'public/')) {
            return [public_path(substr($path, 7))];
        }

        return [
            Storage::disk('local')->path($path),
            storage_path('app/private/'.$path),
            storage_path('app/'.$path),
            Storage::disk('public')->path($path),
            Storage::disk('local')->path($path),
            storage_path('app/private/'.$path),
            storage_path('app/'.$path),
            Storage::disk('public')->path($path),
            storage_path('app/public/'.$path),
            public_path('storage/'.$path),
            public_path($path),
        ];
    }
}
