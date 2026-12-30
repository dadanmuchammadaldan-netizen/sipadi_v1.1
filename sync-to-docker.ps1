<#
.SYNOPSIS
    Sinkronisasi perubahan file dari E:\Local\SIPADI ke Docker named volume (container sipadi-php).
.EXAMPLE
    .\sync-to-docker.ps1
    .\sync-to-docker.ps1 app/Http/Controllers/DashboardController.php
#>
param(
    [string]$Path = ""
)

$ErrorActionPreference = "Stop"
$ProjectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path

if ($Path -ne "") {
    $src = Join-Path $ProjectRoot $Path
    if (-not (Test-Path $src)) {
        Write-Error "File/folder tidak ditemukan: $src"
        exit 1
    }
    $rel = $Path -replace '\\', '/'
    Write-Host "==> Menyalin $rel ke sipadi-php:/var/www/$rel ..." -ForegroundColor Cyan
    docker cp $src "sipadi-php:/var/www/$rel"
    docker exec sipadi-php chown -R www-data:www-data "/var/www/$rel" 2>$null
    Write-Host "Selesai." -ForegroundColor Green
    exit 0
}

Write-Host "==> Menyalin seluruh perubahan kode (kecuali vendor, node_modules, .git) ke sipadi-php:/var/www ..." -ForegroundColor Cyan
docker exec sipadi-php sh -c "mkdir -p /var/www"
$tarArgs = @(
    "--exclude=vendor",
    "--exclude=node_modules",
    "--exclude=.git",
    "--exclude=storage/logs/*.log",
    "-cf", "-",
    "-C", $ProjectRoot,
    "."
)
# Menggunakan tar bawaan Windows yang di-pipe langsung ke docker exec tar -xf -
cmd /c "tar --exclude=vendor --exclude=node_modules --exclude=.git --exclude=storage/logs/*.log -cf - -C `"$ProjectRoot`" . | docker exec -i sipadi-php tar -xf - -C /var/www"
docker exec sipadi-php chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
Write-Host "==> Sinkronisasi selesai!" -ForegroundColor Green
