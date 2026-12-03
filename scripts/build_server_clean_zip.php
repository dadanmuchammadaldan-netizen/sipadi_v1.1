<?php

declare(strict_types=1);

$projectRoot = is_dir('/var/www/html') ? '/var/www/html' : 'E:/Local/SIPADI';
$releaseDir = is_dir('/release') ? '/release' : 'E:/Local/SiapKeserver_8Nov2026';
$today = date('Ymd');

if (!is_dir($releaseDir)) {
    mkdir($releaseDir, 0777, true);
}

echo "========================================================\n";
echo "   SIPADI CLEAN SERVER RELEASE BUILDER (NO TESTS)       \n";
echo "========================================================\n";
echo "Target Direktori : {$releaseDir}\n";
echo "Waktu            : " . date('Y-m-d H:i:s') . "\n\n";

function isExcludedFromRelease(string $path): bool {
    $p = str_replace('\\', '/', $path);
    $p = ltrim($p, '/');

    // 1. Blacklist direktori tests secara mutlak
    if (str_starts_with($p, 'tests/') || $p === 'tests') {
        return true;
    }

    // 2. Blacklist berkas pengujian & development
    if (
        str_starts_with($p, 'database/') ||
        str_starts_with($p, 'scratch/') ||
        str_starts_with($p, '.git') ||
        str_starts_with($p, '.agents/') ||
        str_starts_with($p, '.tmp/') ||
        str_starts_with($p, '.cache/') ||
        str_starts_with($p, '.config/') ||
        str_starts_with($p, 'storage/') ||
        str_starts_with($p, 'vendor/') ||
        str_starts_with($p, 'node_modules/') ||
        str_starts_with($p, 'tmp_') ||
        str_starts_with($p, 'Laporan_Pengujian_') ||
        str_ends_with($p, '.sql') ||
        str_ends_with($p, '.tmp') ||
        str_ends_with($p, '.zip') ||
        str_ends_with($p, '.patch') ||
        str_ends_with($p, '.log') ||
        str_contains($p, 'DOKUMEN_RENCANA_PENGUJIAN') ||
        str_contains($p, 'LAPORAN_PENGUJIAN_REAL_BROWSER') ||
        str_contains($p, 'LAPORAN_VERIFIKASI_BACA_LAMPIRAN') ||
        str_contains($p, 'create_test_accounts') ||
        str_contains($p, 'generate_pdf') ||
        $p === 'Sari_agent.md' ||
        str_ends_with($p, 'Test.php')
    ) {
        return true;
    }

    return false;
}

// ----------------------------------------------------
// PAKET 1: PATCH BERSIH (FILE MODIFIKASI & TAMBAHAN SPRINT)
// ----------------------------------------------------
echo ">>> [1/2] Membuat Paket Patch Bersih (Hanya File Berubah/Baru)...\n";
$patchZipName = "SIPADI_Patch_Server_{$today}_TanpaTest.zip";
$patchZipPath = $releaseDir . '/' . $patchZipName;

if (file_exists($patchZipPath)) {
    unlink($patchZipPath);
}

// Ambil file diff sprint dari master ke HEAD + uncommitted working files
$diffOutput = [];
exec('git -C ' . escapeshellarg($projectRoot) . ' diff --name-only master..HEAD', $diffOutput);

$statusOutput = [];
exec('git -C ' . escapeshellarg($projectRoot) . ' status --porcelain', $statusOutput);

$patchCandidateFiles = [];
foreach ($diffOutput as $file) {
    $clean = trim(str_replace('\\', '/', $file));
    if ($clean !== '' && !isExcludedFromRelease($clean)) {
        $patchCandidateFiles[] = $clean;
    }
}

foreach ($statusOutput as $line) {
    $file = trim(substr($line, 3));
    if ($file !== '' && !isExcludedFromRelease($file)) {
        $patchCandidateFiles[] = $file;
    }
}

$patchCandidateFiles = array_values(array_unique($patchCandidateFiles));
sort($patchCandidateFiles);

$patchZip = new ZipArchive();
if ($patchZip->open($patchZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die("FATAL: Gagal membuat file zip di {$patchZipPath}\n");
}

$patchAddedCount = 0;
foreach ($patchCandidateFiles as $file) {
    $fullPath = $projectRoot . '/' . $file;
    if (file_exists($fullPath) && is_file($fullPath)) {
        $patchZip->addFile($fullPath, $file);
        $patchAddedCount++;
    }
}
$patchZip->close();

$patchSizeMb = round(filesize($patchZipPath) / (1024 * 1024), 2);
echo "  -> Berhasil! {$patchAddedCount} file masuk ke {$patchZipName} ({$patchSizeMb} MB)\n\n";

// ----------------------------------------------------
// PAKET 2: FULL BUILD BERSIH (SELURUH CODEBASE TANPA TEST)
// ----------------------------------------------------
echo ">>> [2/2] Membuat Paket Full Build Bersih (Seluruh Codebase Tanpa Test)...\n";
$fullZipName = "SIPADI_SiapKeServer_{$today}_TanpaTest.zip";
$fullZipPath = $releaseDir . '/' . $fullZipName;

if (file_exists($fullZipPath)) {
    unlink($fullZipPath);
}

// Gunakan git ls-files untuk mendapatkan semua file tracked di branch weektre
$trackedOutput = [];
exec('git -C ' . escapeshellarg($projectRoot) . ' ls-files', $trackedOutput);

$fullCandidateFiles = [];
foreach ($trackedOutput as $file) {
    $clean = trim(str_replace('\\', '/', $file));
    if ($clean !== '' && !isExcludedFromRelease($clean)) {
        $fullCandidateFiles[] = $clean;
    }
}

// Tambahkan juga file untracked yang baru dibuat (commands baru)
foreach ($statusOutput as $line) {
    $file = trim(substr($line, 3));
    if ($file !== '' && !isExcludedFromRelease($file)) {
        $fullCandidateFiles[] = $file;
    }
}

$fullCandidateFiles = array_values(array_unique($fullCandidateFiles));
sort($fullCandidateFiles);

$fullZip = new ZipArchive();
if ($fullZip->open($fullZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die("FATAL: Gagal membuat file zip di {$fullZipPath}\n");
}

$fullAddedCount = 0;
foreach ($fullCandidateFiles as $file) {
    $fullPath = $projectRoot . '/' . $file;
    if (file_exists($fullPath) && is_file($fullPath)) {
        $fullZip->addFile($fullPath, $file);
        $fullAddedCount++;
    }
}
$fullZip->close();

$fullSizeMb = round(filesize($fullZipPath) / (1024 * 1024), 2);
echo "  -> Berhasil! {$fullAddedCount} file masuk ke {$fullZipName} ({$fullSizeMb} MB)\n\n";

// Gandakan juga ke folder project SIPADI agar mudah diakses
copy($patchZipPath, $projectRoot . '/' . $patchZipName);
copy($fullZipPath, $projectRoot . '/' . $fullZipName);

echo "========================================================\n";
echo "   REKAPITULASI DUA PAKET RILIS UNTUK TIM SERVER        \n";
echo "========================================================\n";
echo "1. Paket Patch (Hanya Update) : {$patchZipPath} ({$patchSizeMb} MB)\n";
echo "2. Paket Penuh (Full Codebase): {$fullZipPath} ({$fullSizeMb} MB)\n";
echo "Status: 100% BERSIH DARI TESTS, MOCK, DAN DUMP SQL\n";
