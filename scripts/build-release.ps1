param(
    [string]$Version = '',
    [switch]$SkipNpmBuild,
    [switch]$IncludeDevVendor
)

$ErrorActionPreference = 'Stop'

$RepoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
Push-Location $RepoRoot

try {
    if ([string]::IsNullOrWhiteSpace($Version)) {
        $configText = Get-Content (Join-Path $RepoRoot 'config\app.php') -Raw
        $verMatch = [regex]::Match($configText, "'version'\s*=>\s*env\('APP_VERSION',\s*'([^']+)'\)")
        if (-not $verMatch.Success) {
            throw 'Gagal membaca versi aplikasi dari config/app.php.'
        }
        $Version = $verMatch.Groups[1].Value.Trim()
    }

    if (-not $SkipNpmBuild) {
        Write-Host "[1/4] Compile aset frontend (npm run build)..."
        & npm.cmd run build
        if ($LASTEXITCODE -ne 0) {
            throw 'npm run build gagal.'
        }
    }

    $ReleaseDir = Join-Path $RepoRoot 'storage\app\releases'
    New-Item -ItemType Directory -Force -Path $ReleaseDir | Out-Null

    $TempStage = Join-Path ([System.IO.Path]::GetTempPath()) ("rdm-release-" + [System.Guid]::NewGuid().ToString('N'))
    $ZipPath = Join-Path $ReleaseDir ("rdm-v{0}-production.zip" -f $Version)
    if (Test-Path $ZipPath) {
        Remove-Item -Force $ZipPath
    }

    Write-Host "[2/4] Menyalin berkas aplikasi produksi ke staging bersih..."
    New-Item -ItemType Directory -Force -Path $TempStage | Out-Null

    $ExcludeDirs = @(
        '.git', '.github', '.agents', '.vscode', '.cursor', '.idea', '.phpunit.cache',
        'node_modules', 'vendor', 'tests', 'scripts', 'docs', 'data',
        'playwright-report', 'test-results',
        (Join-Path $RepoRoot 'storage\app\releases'),
        (Join-Path $RepoRoot 'storage\app\e2e-tmp'),
        (Join-Path $RepoRoot 'storage\app\qa-artifacts'),
        (Join-Path $RepoRoot 'storage\app\qa-snapshots'),
        (Join-Path $RepoRoot 'storage\app\private\backups'),
        (Join-Path $RepoRoot 'storage\app\private\livewire-tmp'),
        (Join-Path $RepoRoot 'storage\app\public\app-logos'),
        (Join-Path $RepoRoot 'storage\app\public\print-logos'),
        (Join-Path $RepoRoot 'storage\framework\cache'),
        (Join-Path $RepoRoot 'storage\framework\sessions'),
        (Join-Path $RepoRoot 'storage\framework\views'),
        (Join-Path $RepoRoot 'storage\pail')
    )
    $ExcludeFiles = @(
        '.env', '.env.backup', '.env.production', '.phpunit.result.cache',
        'playwright.config.js', 'AGENTS.md', 'CLAUDE.md', 'CHANGELOG.md',
        'package.json', 'package-lock.json', 'vite.config.js',
        '*.log', '*.sqlite', '*.sqlite-shm', '*.sqlite-wal'
    )

    $RobocopyArgs = @($RepoRoot, $TempStage, '/E', '/NFL', '/NDL', '/NJH', '/NJS', '/NP', '/XD') + $ExcludeDirs + @('/XF') + $ExcludeFiles
    & robocopy @RobocopyArgs | Out-Null
    if ($LASTEXITCODE -ge 8) {
        throw "robocopy gagal dengan exit code $LASTEXITCODE."
    }

    foreach ($pubSub in @(
        'storage\app\public\app-logos',
        'storage\app\public\print-logos',
        'storage\app\private\backups',
        'storage\framework\cache\data',
        'storage\framework\sessions',
        'storage\framework\views',
        'storage\logs'
    )) {
        $dirPath = Join-Path $TempStage $pubSub
        New-Item -ItemType Directory -Force -Path $dirPath | Out-Null
        Set-Content -Path (Join-Path $dirPath '.gitignore') -Value "*`n!.gitignore`n" -NoNewline
    }

    Write-Host "[3/4] Menyiapkan vendor Composer produksi (--no-dev)..."
    Push-Location $TempStage
    try {
        if ($IncludeDevVendor) {
            & composer install --no-interaction --prefer-dist --optimize-autoloader
        } else {
            & composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
        }
        if ($LASTEXITCODE -ne 0) {
            throw 'composer install pada staging gagal.'
        }
    } finally {
        Pop-Location
    }

    Write-Host "[4/4] Mengemas paket produksi ke $ZipPath..."
    Compress-Archive -Path (Join-Path $TempStage '*') -DestinationPath $ZipPath -CompressionLevel Optimal

    $ZipSizeMb = [math]::Round((Get-Item $ZipPath).Length / 1MB, 2)
    Write-Host "SELESAI: $ZipPath ($ZipSizeMb MB)"
} finally {
    if ($TempStage -and (Test-Path $TempStage)) {
        Remove-Item -Recurse -Force $TempStage -ErrorAction SilentlyContinue
    }
    Pop-Location
}
