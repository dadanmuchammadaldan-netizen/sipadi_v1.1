<?php

/**
 * SIPADI Automated Dual-Package Release Builder
 * 
 * Menghasilkan 2 paket rilis otomatis berbasis tanggal hari ini (YYYYMMDD):
 * 1. File Ringan (Patch Zip) -> Hanya file yang dimodifikasi/ditambahkan.
 * 2. File Penuh (Full Build Zip) -> Git archive bersih dari HEAD.
 * 
 * Penggunaan:
 *   php scripts/build_release.php
 */

declare(strict_types=1);

$projectRoot = realpath(__DIR__ . '/..');
if (!$projectRoot) {
    die("Error: Tidak dapat menemukan direktori root project.\n");
}

chdir($projectRoot);

$today = date('Ymd');
$releaseDir = 'E:/Local/SiapKeserver_8Nov2026';
if (!is_dir($releaseDir)) {
    $releaseDir = $projectRoot . '/release';
    if (!is_dir($releaseDir)) {
        mkdir($releaseDir, 0777, true);
    }
}

$patchZipNamePrimary = "SIPADI_Patch_Audit_StatusBaca_KopLama_MultiAssignment_{$today}.zip";
$patchZipNameAlias   = "SIPADI_Patch_{$today}.zip";
$fullZipName         = "SIPADI_SiapKeServer_{$today}.zip";

$patchZipPathPrimary = $releaseDir . '/' . $patchZipNamePrimary;
$patchZipPathAlias   = $releaseDir . '/' . $patchZipNameAlias;
$fullZipPath         = $releaseDir . '/' . $fullZipName;

echo "========================================================\n";
echo "   SIPADI AUTOMATED DUAL-PACKAGE RELEASE BUILDER        \n";
echo "========================================================\n";
echo "Tanggal Rilis : " . date('Y-m-d H:i:s') . "\n";
echo "Direktori     : {$releaseDir}\n\n";

// 1. Kurasi file inti sprint
$curatedFiles = [
    'CATATAN_UPDATE_SERVER.txt',
    'app/Http/Controllers/Kotakproses/Memorandum/MemoApprovalController.php',
    'app/Http/Controllers/Kotakproses/MemorandumController.php',
    'app/Http/Controllers/Memorandum/DisposisiMemoController.php',
    'app/Http/Controllers/Kotakproses/SuratKeluarController.php',
    'app/Http/Controllers/Kotakproses/SuratTugasController.php',
    'app/Http/Controllers/Rekam/RekamMemorandumController.php',
    'app/Http/Controllers/Rekam/RekamSuratKeluarController.php',
    'app/Http/Controllers/Surat/SuratController.php',
    'app/Services/KopSuratService.php',
    'app/Services/Memorandum/MemoPemeriksaChainService.php',
    'app/Services/NotificationService.php',
    'app/Services/SuratKeluar/SuratKeluarCancellationPolicy.php',
    'app/Services/SuratKeluarFinalQrService.php',
    'public/App/css/cetak-memo.css',
    'resources/views/components/aksi-surat.blade.php',
    'resources/views/kotakproses/memorandum/show.blade.php',
    'resources/views/kotakproses/memorandum/modals/modal-tembusan.blade.php',
    'resources/views/kotakproses/memorandum/pdf/cetak_memo.blade.php',
    'resources/views/kotakproses/suratkeluar/show.blade.php',
    'resources/views/kotakproses/suratkeluar/modals/modal-tembusan.blade.php',
    'resources/views/kotakproses/suratkeluar/pdf/cetak_surat.blade.php',
    'resources/views/kotakproses/surattugas/draft.blade.php',
    'resources/views/kotakproses/surattugas/persetujuan.blade.php',
    'resources/views/kotakproses/surattugas/finalisasi.blade.php',
    'resources/views/kotakproses/surattugas/status.blade.php',
    'resources/views/kotakproses/surattugas/show.blade.php',
    'resources/views/partials/navbar.blade.php',
    'resources/views/layouts/app.blade.php',
    'docs/LAPORAN_AUDIT_DAN_ANALISIS_STATUS_BACA_SIPADI.md',
    'docs/PANDUAN_LOGIKA_DAN_FLOWCHART_MULTI_ASSIGNMENT_SIPADI.md',
    'docs/PANDUAN_ALUR_PEMBATALAN_DOKUMEN_SIPADI.md',
    'docs/PANDUAN_DAN_ALUR_SURAT_TUGAS_SIPADI.md',
    'docs/PANDUAN_DEPLOY_DAN_PATCH_SERVER.md',
    'scripts/build_release.php',
];

// 2. Deteksi dinamis dari git diff sprint jika git tersedia
$gitDiffFiles = [];
$baseCommit = 'be4b0a7~1';
exec("git diff --name-only {$baseCommit} HEAD 2>&1", $outputDiff, $returnCode);
if ($returnCode === 0 && !empty($outputDiff)) {
    foreach ($outputDiff as $diffFile) {
        $cleanPath = trim(str_replace('\\', '/', $diffFile));
        if ($cleanPath === '') {
            continue;
        }

        // Filter blacklist ketat (database, storage, node_modules, vendor, cache, scratch, temp, sql)
        if (
            str_starts_with($cleanPath, 'database/') ||
            str_starts_with($cleanPath, '.cache') ||
            str_starts_with($cleanPath, '.config') ||
            str_starts_with($cleanPath, '.tmp') ||
            str_starts_with($cleanPath, 'scratch') ||
            str_starts_with($cleanPath, 'storage') ||
            str_starts_with($cleanPath, 'node_modules') ||
            str_starts_with($cleanPath, 'vendor') ||
            str_ends_with($cleanPath, '.tmp') ||
            str_ends_with($cleanPath, '.docx') ||
            str_ends_with($cleanPath, '.sql')
        ) {
            continue;
        }

        $gitDiffFiles[] = $cleanPath;
    }
}

// 3. Gabungkan dan deduplikasi
$allFiles = array_values(array_unique(array_merge($curatedFiles, $gitDiffFiles)));
sort($allFiles);

// 4. Bangun Patch Zip
echo ">>> [1/3] Membuat Paket Ringan (Patch Zip)...\n";
$zip = new ZipArchive();
if ($zip->open($patchZipPathPrimary, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die("FATAL: Gagal membuat file zip patch di {$patchZipPathPrimary}\n");
}

$addedCount = 0;
foreach ($allFiles as $file) {
    $fullPath = $projectRoot . '/' . $file;
    if (file_exists($fullPath) && is_file($fullPath)) {
        $zip->addFile($fullPath, str_replace('\\', '/', $file));
        $addedCount++;
    } else {
        echo "  [LEWATKAN] File tidak ditemukan di disk: {$file}\n";
    }
}
$zip->close();

// Gandakan ke nama alias yang lebih ringkas (SIPADI_Patch_YYYYMMDD.zip)
copy($patchZipPathPrimary, $patchZipPathAlias);

$patchSize = filesize($patchZipPathPrimary);
$patchSizeKb = round($patchSize / 1024, 2);
echo "  -> Berhasil! {$addedCount} file dikemas ke dalam patch.\n";
echo "  -> File Utama : {$patchZipNamePrimary} ({$patchSizeKb} KB)\n";
echo "  -> File Alias : {$patchZipNameAlias} ({$patchSizeKb} KB)\n\n";

// 5. Bangun Full Build Zip menggunakan git archive
echo ">>> [2/3] Membuat Paket Penuh (Full Build Zip)...\n";
$gitArchiveCmd = sprintf('git archive --format=zip --output=%s HEAD 2>&1', escapeshellarg($fullZipPath));
exec($gitArchiveCmd, $archiveOutput, $archiveReturn);
if ($archiveReturn !== 0) {
    echo "  [PERINGATAN] git archive gagal. Pesan: " . implode("\n", $archiveOutput) . "\n";
} else {
    // Verifikasi dan eliminasi ketat: pastikan database/, storage/, vendor/, node_modules/ tidak ada
    $fullZip = new ZipArchive();
    if ($fullZip->open($fullZipPath) === true) {
        $removedCount = 0;
        for ($i = $fullZip->numFiles - 1; $i >= 0; $i--) {
            $entry = $fullZip->getNameIndex($i);
            if (
                str_starts_with($entry, 'database/') ||
                str_starts_with($entry, 'storage/') ||
                str_starts_with($entry, 'vendor/') ||
                str_starts_with($entry, 'node_modules/') ||
                str_starts_with($entry, '.cache/') ||
                str_starts_with($entry, '.config/') ||
                str_starts_with($entry, '.tmp/') ||
                str_starts_with($entry, 'scratch/') ||
                str_ends_with($entry, '.sql')
            ) {
                $fullZip->deleteIndex($i);
                $removedCount++;
            }
        }
        $fullZip->close();
        if ($removedCount > 0) {
            echo "  -> Pembersihan: {$removedCount} file (database/storage/vendor/node_modules) dihapus dari Full Build.\n";
        }
    }

    $fullSize = filesize($fullZipPath);
    $fullSizeMb = round($fullSize / (1024 * 1024), 2);
    echo "  -> Berhasil! Full build dikemas dari Git HEAD (bersih tanpa database/storage/vendor/node_modules).\n";
    echo "  -> File Full  : {$fullZipName} ({$fullSizeMb} MB)\n\n";
}

// 6. Ekspor CATATAN_UPDATE_SERVER.txt mandiri ke folder rilis
echo ">>> [3/3] Memperbarui Catatan Server Mandiri...\n";
$catatanSrc = $projectRoot . '/CATATAN_UPDATE_SERVER.txt';
if (file_exists($catatanSrc)) {
    $catatanDest = $releaseDir . "/CATATAN_UPDATE_SERVER_{$today}.txt";
    copy($catatanSrc, $catatanDest);
    echo "  -> Disalin ke : CATATAN_UPDATE_SERVER_{$today}.txt\n\n";
}

echo "========================================================\n";
echo "   RILIS SELESAI & SIAP DI-DEPLOY KE SERVER!            \n";
echo "========================================================\n";

