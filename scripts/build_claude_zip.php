<?php

/**
 * SIPADI Zip Builder for Claude / AI Code Review
 * 
 * Strict Zero-Leak Security Edition:
 * - 0 environment secrets / .env
 * - 0 database files / schemas / dumps
 * - 0 docker files / local credentials
 * - 0 binary assets / media / UAT html reports
 * - 0 logs / storage / vendor / node_modules
 * - Pure code only: app/, bootstrap/, config/, resources/, routes/, tests/, docs/, configs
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

$zipNamePrimary = "SIPADI_UjiClaude_{$today}.zip";
$zipNameAlias   = "SIPADI_Claude_{$today}.zip";

$zipPathPrimary = $releaseDir . '/' . $zipNamePrimary;
$zipPathAlias   = $releaseDir . '/' . $zipNameAlias;

echo "========================================================\n";
echo "   SIPADI AIRTIGHT SECURITY ZIP BUILDER FOR CLAUDE      \n";
echo "========================================================\n";
echo "Tanggal : " . date('Y-m-d H:i:s') . "\n";
echo "Target  : {$zipPathPrimary}\n\n";

// Menggunakan git archive dari HEAD sebagai basis bersih
$tempArchive = sys_get_temp_dir() . '/sipadi_git_head_' . time() . '.zip';
if (file_exists($tempArchive)) {
    unlink($tempArchive);
}

echo ">>> [1/3] Mengekstrak struktur bersih dari Git HEAD...\n";
$cmd = sprintf('git archive --format=zip --output=%s HEAD 2>&1', escapeshellarg($tempArchive));
exec($cmd, $out, $ret);
if ($ret !== 0 || !file_exists($tempArchive)) {
    die("Error git archive: " . implode("\n", $out) . "\n");
}

echo ">>> [2/3] Memfilter dan mengamankan berkas untuk Claude...\n";
$sourceZip = new ZipArchive();
if ($sourceZip->open($tempArchive) !== true) {
    die("Gagal membuka temp archive.\n");
}

$targetZip = new ZipArchive();
if ($targetZip->open($zipPathPrimary, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    die("Gagal membuat zip target di: {$zipPathPrimary}\n");
}

// Prefix yang dilarang keras masuk ke paket Claude
$excludedPrefixes = [
    'vendor/',
    'node_modules/',
    'storage/',
    'database/',                  // Bebas dari seluruh migration, seeder, factory, dan dump DB
    'backup/',                    // Bebas dari folder backup
    'docker/',                    // Bebas dari konfigurasi docker internal
    '.cache/',
    '.config/',
    '.tmp/',
    'scratch/',
    'release/',
    'tools/',
];

// Ekstensi yang dilarang keras (biner, media, dump data, office)
$excludedExtensions = [
    '.env',
    '.sql',
    '.sqlite',
    '.db',
    '.bak',
    '.dump',
    '.log',
    '.mp4',
    '.webm',
    '.mov',
    '.avi',
    '.mp3',
    '.wav',
    '.ogg',
    '.png',
    '.jpg',
    '.jpeg',
    '.gif',
    '.ico',
    '.svg',
    '.woff',
    '.woff2',
    '.ttf',
    '.eot',
    '.pdf',
    '.doc',
    '.docx',
    '.zip',
    '.tar',
    '.gz',
    '.rar',
    '.map',
];

// File spesifik yang dilarang
$excludedFiles = [
    'docker-compose.yml',
    'docker-compose.dev.yml',
    'Dockerfile',
    'Dockerfile.dev',
    'nginx.conf',
    '.env.example',
    '.phpunit.result.cache',
];

$includedCount = 0;
$skippedCount = 0;

for ($i = 0; $i < $sourceZip->numFiles; $i++) {
    $stat = $sourceZip->statIndex($i);
    $name = $stat['name'];

    // Lewatkan direktori
    if (str_ends_with($name, '/')) {
        continue;
    }

    $base = basename($name);

    // Filter file spesifik yang dilarang
    if (in_array($base, $excludedFiles, true) || str_starts_with($base, '.env')) {
        $skippedCount++;
        continue;
    }

    // Filter prefix terlarang
    $skip = false;
    foreach ($excludedPrefixes as $prefix) {
        if (str_starts_with($name, $prefix)) {
            $skip = true;
            break;
        }
    }
    if ($skip) {
        $skippedCount++;
        continue;
    }

    // Khusus folder public: HANYA izinkan index.php dan .htaccess (cegah leak laporan UAT / aset media)
    if (str_starts_with($name, 'public/')) {
        if ($name !== 'public/index.php' && $name !== 'public/.htaccess' && $name !== 'public/robots.txt') {
            $skippedCount++;
            continue;
        }
    }

    // Filter ekstensi biner/media/sensitif
    $lowerName = strtolower($name);
    foreach ($excludedExtensions as $ext) {
        if (str_ends_with($lowerName, $ext)) {
            $skip = true;
            break;
        }
    }
    if ($skip) {
        $skippedCount++;
        continue;
    }

    // Cegah berkas lebih besar dari 1 MB
    if ($stat['size'] > 1024 * 1024) {
        $skippedCount++;
        continue;
    }

    $fileContent = $sourceZip->getFromIndex($i);
    $targetZip->addFromString($name, $fileContent);
    $includedCount++;
}

// Tambahkan berkas instruksi dan panduan alur aman jika ada
if (file_exists($projectRoot . '/CATATAN_UPDATE_SERVER.txt')) {
    $targetZip->addFile($projectRoot . '/CATATAN_UPDATE_SERVER.txt', 'CATATAN_UPDATE_SERVER.txt');
}

$safeDocs = [
    'docs/AUDIT_DAN_PANDUAN_ALUR_SISTEM_SIPADI_UNTUK_CLAUDE.md' => 'docs/AUDIT_DAN_PANDUAN_ALUR_SISTEM_SIPADI_UNTUK_CLAUDE.md',
    'docs/alur-sistem-sipadi-enterprise/DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md' => 'docs/DOKUMENTASI_ALUR_SIPADI_ENTERPRISE.md',
    'docs/laporan-audit-bug-sipadi-siklus-3/LAPORAN_AUDIT_SISTEM_SIPADI_SIKLUS_3.md' => 'docs/LAPORAN_AUDIT_SISTEM_SIPADI_SIKLUS_3.md',
];

foreach ($safeDocs as $relPath => $zipPath) {
    $fullPath = $projectRoot . '/' . $relPath;
    if (file_exists($fullPath)) {
        $targetZip->addFile($fullPath, $zipPath);
        $includedCount++;
    }
}

$sourceZip->close();
$targetZip->close();
@unlink($tempArchive);

// Buat salinan alias
copy($zipPathPrimary, $zipPathAlias);

// Salin juga ke direktori SIPADI/release
$localReleaseDir = $projectRoot . '/release';
if (!is_dir($localReleaseDir)) {
    mkdir($localReleaseDir, 0777, true);
}
copy($zipPathPrimary, $localReleaseDir . '/' . $zipNamePrimary);
copy($zipPathPrimary, $localReleaseDir . '/' . $zipNameAlias);

$sizeMb = round(filesize($zipPathPrimary) / (1024 * 1024), 2);
echo ">>> [3/3] Selesai!\n";
echo "  -> Total File Masuk : {$includedCount} berkas murni kode ({$skippedCount} file dilewati demi keamanan)\n";
echo "  -> Ukuran Paket     : {$sizeMb} MB\n";
echo "  -> File Utama       : {$zipPathPrimary}\n";
echo "  -> File Alias       : {$zipPathAlias}\n";
echo "========================================================\n";
