<#
.SYNOPSIS
    Automated first-time setup for PRISMA (BPS-Statistics Banjar Regency) on Windows.

.DESCRIPTION
    Performs preflight checks (PHP >= 8.4.1, Composer, Node >= 20.19 / >= 22.12),
    auto-configures php.ini without duplicate extensions, provisions PostgreSQL
    databases (via Docker or native psql.exe), configures web/.env, installs
    Composer & npm dependencies, runs migrations + seeders, and builds Vite assets.

.EXAMPLE
    .\setup.ps1 -UseDocker
    Fastest path: starts PostgreSQL 16 via Docker Compose and sets up everything automatically.

.EXAMPLE
    .\setup.ps1
    Native PostgreSQL path: detects installed psql.exe, prompts for postgres password, and sets up everything.

.EXAMPLE
    .\setup.ps1 -DbPassword "postgres" -Fresh
    Non-interactive native setup with fresh database migration & seed.
#>

[CmdletBinding()]
param(
    [switch]$UseDocker,
    [string]$DbPassword = "",
    [switch]$SkipDbCreate,
    [switch]$Fresh
)

$ErrorActionPreference = "Stop"
$RepoRoot = $PSScriptRoot
$WebDir   = Join-Path $RepoRoot "web"

function Write-Step($Message) {
    Write-Host "`n==> $Message" -ForegroundColor Cyan
}

function Write-Ok($Message) {
    Write-Host "  [OK] $Message" -ForegroundColor Green
}

function Write-Warn($Message) {
    Write-Host "  [WARN] $Message" -ForegroundColor Yellow
}

function Fail($Message) {
    Write-Host "`n  [ERROR] $Message" -ForegroundColor Red
    exit 1
}

function Assert-LastExitCode($Context) {
    if ($LASTEXITCODE -ne 0) {
        Fail "$Context failed with exit code $LASTEXITCODE."
    }
}

Write-Host "============================================================" -ForegroundColor Blue
Write-Host "  PRISMA | BPS-Statistics Banjar Regency - Automated Setup  " -ForegroundColor Blue
Write-Host "============================================================" -ForegroundColor Blue

# ------------------------------------------------------------------
# 1. Preflight Checks (PHP, Composer, Node, npm)
# ------------------------------------------------------------------
Write-Step "1/6 Checking prerequisites (PHP >= 8.4.1, Composer, Node >= 20.19 / >= 22.12)"

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Fail "PHP is not found in PATH. Install it with: winget install --id PHP.PHP.8.5  (then CLOSE and REOPEN your terminal)."
}

$phpPaths = @(& where.exe php 2>$null)
if ($phpPaths.Count -gt 1) {
    Write-Warn "Multiple php.exe binaries detected in PATH:"
    $phpPaths | ForEach-Object { Write-Host "         - $_" -ForegroundColor Yellow }
    Write-Warn "Active PHP is the first entry: $($phpPaths[0]). If it is from XAMPP/Laragon, move WinGet/PHP 8.5 above it in PATH."
}

$phpVersionRaw = (@(& php -n -r "echo PHP_VERSION;" 2>$null) -join "`n").Trim()
if ($phpVersionRaw -match '(\d+\.\d+\.\d+)') {
    $phpVersionStr = $Matches[1]
} else {
    Fail "Could not determine PHP version from 'php -n -r \"echo PHP_VERSION;\"'. Output: $phpVersionRaw"
}
$phpVersion = [version]$phpVersionStr
if ($phpVersion -lt [version]"8.4.1") {
    Fail "PHP $phpVersionStr is too old. PRISMA requires PHP >= 8.4.1 (locked by Symfony 8.2). Run: winget install --id PHP.PHP.8.5, then reopen your terminal."
}
Write-Ok "PHP $phpVersionStr"

if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    Fail "Composer is not found in PATH. Install it from https://getcomposer.org/download/ and reopen your terminal."
}
Write-Ok "Composer detected"

if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
    Fail "Node.js is not found in PATH. Install Node 22 LTS from https://nodejs.org/ and reopen your terminal."
}
$nodeVersionOutput = (@(& node -v 2>$null) -join "`n").Trim()
if ($nodeVersionOutput -match 'v?(\d+\.\d+\.\d+)') {
    $nodeVersionRaw = $Matches[1]
} else {
    Fail "Could not determine Node.js version from 'node -v'. Output: $nodeVersionOutput"
}
$nodeVersion = [version]$nodeVersionRaw
$nodeOk = ($nodeVersion.Major -eq 20 -and $nodeVersion -ge [version]"20.19.0") -or ($nodeVersion.Major -ge 22 -and $nodeVersion -ge [version]"22.12.0")
if (-not $nodeOk) {
    Fail "Node.js v$nodeVersionRaw is not supported by Vite 7. Required: ^20.19.0 or >=22.12.0 (Node 22/24 LTS recommended)."
}
Write-Ok "Node.js v$nodeVersionRaw"

if (-not (Get-Command npm -ErrorAction SilentlyContinue)) {
    Fail "npm is not found in PATH."
}
$npmVersion = (@(& npm -v 2>$null) | Where-Object { $_.Trim() -ne "" } | Select-Object -Last 1).ToString().Trim()
Write-Ok "npm $npmVersion"

# ------------------------------------------------------------------
# 2. Auto-configure php.ini (no manual Notepad editing, no duplicates)
# ------------------------------------------------------------------
Write-Step "2/6 Configuring php.ini and verifying required PHP extensions"

$phpDir = (@(& php -n -r "echo dirname(PHP_BINARY);" 2>$null) | Where-Object { $_.Trim() -ne "" } | Select-Object -Last 1).ToString().Trim()
if ([string]::IsNullOrWhiteSpace($phpDir)) {
    Fail "Could not determine PHP binary directory from 'php -n -r \"echo dirname(PHP_BINARY);\"'."
}
$phpIni = Join-Path $phpDir "php.ini"
$phpIniDev = Join-Path $phpDir "php.ini-development"

if (-not (Test-Path $phpIni)) {
    if (Test-Path $phpIniDev) {
        Copy-Item $phpIniDev $phpIni
        Write-Ok "Created $phpIni from php.ini-development"
    } else {
        Fail "Neither php.ini nor php.ini-development was found in $phpDir."
    }
} else {
    Write-Ok "Using existing $phpIni"
}

$requiredExtensions = @("curl", "fileinfo", "gd", "mbstring", "openssl", "pdo_pgsql", "pgsql", "zip")
$iniLines = [System.Collections.Generic.List[string]]::new()
foreach ($line in (Get-Content $phpIni)) {
    $iniLines.Add($line)
}

# Ensure extension_dir = "ext" is enabled (fix accidental "./" if present)
$extDirActive = $false
for ($i = 0; $i -lt $iniLines.Count; $i++) {
    if ($iniLines[$i] -match '^\s*extension_dir\s*=\s*"?\./"?\s*$') {
        $iniLines[$i] = 'extension_dir = "ext"'
        $extDirActive = $true
        Write-Warn 'Replaced extension_dir = "./" with extension_dir = "ext"'
    } elseif ($iniLines[$i] -match '^\s*extension_dir\s*=\s*.+$') {
        $extDirActive = $true
    }
}
if (-not $extDirActive) {
    $replaced = $false
    for ($i = 0; $i -lt $iniLines.Count; $i++) {
        if ($iniLines[$i] -match '^\s*;\s*extension_dir\s*=\s*"ext"\s*$') {
            $iniLines[$i] = 'extension_dir = "ext"'
            $replaced = $true
            break
        }
    }
    if (-not $replaced) {
        $iniLines.Add('extension_dir = "ext"')
    }
    Write-Ok 'Enabled extension_dir = "ext"'
}

# Enable each required extension exactly once
foreach ($ext in $requiredExtensions) {
    $activeIndexes = @()
    $commentedIndex = -1

    for ($i = 0; $i -lt $iniLines.Count; $i++) {
        if ($iniLines[$i] -match "^\s*extension\s*=\s*(php_)?$([regex]::Escape($ext))(\.dll)?\s*$") {
            $activeIndexes += $i
        } elseif ($commentedIndex -eq -1 -and $iniLines[$i] -match "^\s*;\s*extension\s*=\s*(php_)?$([regex]::Escape($ext))(\.dll)?\s*$") {
            $commentedIndex = $i
        }
    }

    if ($activeIndexes.Count -eq 0) {
        if ($commentedIndex -ge 0) {
            $iniLines[$commentedIndex] = "extension=$ext"
        } else {
            $iniLines.Add("extension=$ext")
        }
        Write-Ok "Enabled extension=$ext"
    } elseif ($activeIndexes.Count -gt 1) {
        # Comment out duplicates beyond the first active line
        for ($j = 1; $j -lt $activeIndexes.Count; $j++) {
            $idx = $activeIndexes[$j]
            $iniLines[$idx] = ";" + $iniLines[$idx]
        }
        Write-Warn "Removed duplicate extension=$ext lines in php.ini"
    }
}

[System.IO.File]::WriteAllLines($phpIni, $iniLines, [System.Text.UTF8Encoding]::new($false))

# Verify loaded extensions via php -m
$loadedModules = (& php -m 2>&1) | ForEach-Object { $_.ToString().Trim() }
$warnings = $loadedModules | Where-Object { $_ -match '^PHP Warning:' }
if ($warnings) {
    Write-Warn "PHP emitted warnings while loading modules:"
    $warnings | ForEach-Object { Write-Host "         $_" -ForegroundColor Yellow }
}

$missing = @()
foreach ($ext in $requiredExtensions) {
    if ($loadedModules -notcontains $ext) {
        $missing += $ext
    }
}
if ($missing.Count -gt 0) {
    $extraHint = ""
    if (($missing -contains "pdo_pgsql") -or ($missing -contains "pgsql")) {
        $hasLibPq = Test-Path (Join-Path $phpDir "libpq.dll")
        $extraHint = "`n  Hint: Ensure '$phpDir' is in PATH, libpq.dll exists (found=$hasLibPq), and Visual C++ Redistributable x64 is installed (winget install --id Microsoft.VCRedist.2015+.x64)."
    }
    Fail "Required PHP extensions still missing after php.ini update: $($missing -join ', '). Check $phpIni and $phpDir\ext.$extraHint"
}
Write-Ok "All 8 required PHP extensions loaded cleanly"

# ------------------------------------------------------------------
# 3. PostgreSQL Provisioning (Docker or Native)
# ------------------------------------------------------------------
Write-Step "3/6 Provisioning PostgreSQL databases (prisma_bps & prisma_bps_test)"

if ($UseDocker) {
    if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
        Fail "Docker is not installed or not in PATH. Install Docker Desktop or run .\setup.ps1 without -UseDocker for native PostgreSQL."
    }
    & docker info *> $null
    if ($LASTEXITCODE -ne 0) {
        Fail "Docker daemon is not running. Start Docker Desktop first, then re-run .\setup.ps1 -UseDocker."
    }

    if ([string]::IsNullOrEmpty($DbPassword)) {
        $DbPassword = "postgres"
    }

    Push-Location $RepoRoot
    try {
        $env:DB_PASSWORD = $DbPassword
        & docker compose up -d
        Assert-LastExitCode "docker compose up -d"
    } finally {
        Pop-Location
    }

    Write-Host "  Waiting for PostgreSQL container to become ready..." -ForegroundColor Gray
    $ready = $false
    for ($attempt = 1; $attempt -le 20; $attempt++) {
        & docker exec prisma-postgres pg_isready -U postgres -d prisma_bps *> $null
        if ($LASTEXITCODE -eq 0) {
            $ready = $true
            break
        }
        Start-Sleep -Seconds 1
    }
    if (-not $ready) {
        Fail "PostgreSQL container did not become ready in time. Check: docker logs prisma-postgres"
    }

    # Ensure both databases exist even if the Docker volume already existed
    foreach ($dbName in @("prisma_bps", "prisma_bps_test")) {
        $exists = (@(& docker exec prisma-postgres psql -U postgres -tAc "SELECT 1 FROM pg_database WHERE datname='$dbName'") -join "`n").Trim()
        if ($exists -ne "1") {
            & docker exec prisma-postgres psql -U postgres -c "CREATE DATABASE $dbName;" *> $null
            Assert-LastExitCode "Create database $dbName in Docker"
            Write-Ok "Created database '$dbName'"
        } else {
            Write-Ok "Database '$dbName' already exists"
        }
    }
} else {
    if ([string]::IsNullOrEmpty($DbPassword)) {
        $securePwd = Read-Host "  Enter your local PostgreSQL 'postgres' password (leave blank if trust auth)" -AsSecureString
        $bstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePwd)
        try {
            $DbPassword = [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($bstr)
        } finally {
            [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
        }
    }

    if (-not $SkipDbCreate) {
        $psqlExe = $null
        $psqlCmd = Get-Command psql -ErrorAction SilentlyContinue
        if ($psqlCmd) {
            $psqlExe = $psqlCmd.Source
        } else {
            $candidates = Get-ChildItem "C:\Program Files\PostgreSQL\*\bin\psql.exe" -ErrorAction SilentlyContinue |
                Sort-Object FullName -Descending
            if ($candidates) {
                $psqlExe = $candidates[0].FullName
            }
        }

        if (-not $psqlExe) {
            Write-Warn "psql.exe not found automatically. Assuming prisma_bps & prisma_bps_test already exist (or pass -UseDocker)."
        } else {
            Write-Ok "Found psql at $psqlExe"
            $prevPgPass = $env:PGPASSWORD
            try {
                $env:PGPASSWORD = $DbPassword
                foreach ($dbName in @("prisma_bps", "prisma_bps_test")) {
                    $exists = (@(& $psqlExe -U postgres -h 127.0.0.1 -p 5432 -d postgres -tAc "SELECT 1 FROM pg_database WHERE datname='$dbName'" 2>&1) -join "`n").Trim()
                    if ($LASTEXITCODE -ne 0) {
                        Fail "Failed to connect to PostgreSQL on 127.0.0.1:5432. Check that the PostgreSQL service is running and your password is correct.`nDetails: $exists"
                    }
                    if ($exists -ne "1") {
                        & $psqlExe -U postgres -h 127.0.0.1 -p 5432 -d postgres -c "CREATE DATABASE $dbName;" *> $null
                        Assert-LastExitCode "Create database $dbName"
                        Write-Ok "Created database '$dbName'"
                    } else {
                        Write-Ok "Database '$dbName' already exists"
                    }
                }
            } finally {
                $env:PGPASSWORD = $prevPgPass
            }
        }
    } else {
        Write-Ok "Skipped database creation (-SkipDbCreate)"
    }
}

# ------------------------------------------------------------------
# 4. Install PHP & Frontend Dependencies + Configure web/.env
# ------------------------------------------------------------------
Push-Location $WebDir
try {
    Write-Step "4/6 Installing Composer & npm dependencies"

    & composer install --no-interaction
    Assert-LastExitCode "composer install"
    Write-Ok "Composer dependencies installed"

    & npm install
    Assert-LastExitCode "npm install"
    Write-Ok "npm dependencies installed"

    Write-Step "5/6 Configuring web/.env and building frontend assets"

    $envFile = Join-Path $WebDir ".env"
    if (-not (Test-Path $envFile)) {
        Copy-Item (Join-Path $WebDir ".env.example") $envFile
        Write-Ok "Created web/.env from .env.example"
    } else {
        Write-Ok "Keeping existing web/.env"
    }

    $envContent = Get-Content $envFile -Raw
    if (-not [string]::IsNullOrEmpty($DbPassword)) {
        $formattedPwd = $DbPassword
        if ($DbPassword -match '[\s#@$"`''\\]') {
            $escaped = $DbPassword -replace '"', '\"'
            $formattedPwd = "`"$escaped`""
        }
        if ($envContent -match '(?m)^DB_PASSWORD=.*$') {
            $envContent = [regex]::Replace($envContent, '(?m)^DB_PASSWORD=.*$', "DB_PASSWORD=$formattedPwd")
        } else {
            $envContent += "`nDB_PASSWORD=$formattedPwd`n"
        }
        [System.IO.File]::WriteAllText($envFile, $envContent, [System.Text.UTF8Encoding]::new($false))
        Write-Ok "Updated DB_PASSWORD in web/.env"
    }

    if ($envContent -match '(?m)^APP_KEY=\s*$') {
        & php artisan key:generate --no-interaction
        Assert-LastExitCode "php artisan key:generate"
        Write-Ok "Generated APP_KEY"
    } else {
        Write-Ok "APP_KEY already set"
    }

    & php artisan config:clear --no-interaction
    Assert-LastExitCode "php artisan config:clear"

    & npm run build
    Assert-LastExitCode "npm run build"
    Write-Ok "Vite assets built (public/build/manifest.json ready)"

    # ------------------------------------------------------------------
    # 6. Run Database Migrations & Seeders
    # ------------------------------------------------------------------
    Write-Step "6/6 Running database migrations and seeders"

    if ($Fresh) {
        & php artisan migrate:fresh --seed --no-interaction
        Assert-LastExitCode "php artisan migrate:fresh --seed"
    } else {
        & php artisan migrate --seed --no-interaction
        Assert-LastExitCode "php artisan migrate --seed"
    }
    Write-Ok "Database migrated and seeded with demo accounts & sample PDFs"
} finally {
    Pop-Location
}

Write-Host "`n============================================================" -ForegroundColor Green
Write-Host "  Setup Complete! PRISMA is ready to run.                   " -ForegroundColor Green
Write-Host "============================================================" -ForegroundColor Green
Write-Host "  Next steps:" -ForegroundColor White
Write-Host "    cd web" -ForegroundColor Yellow
Write-Host "    composer run dev          # Laravel + Vite hot reload in 1 terminal" -ForegroundColor Yellow
Write-Host "    # OR: php artisan serve   # Single server (assets already built)" -ForegroundColor Gray
Write-Host ""
Write-Host "  Open:  http://127.0.0.1:8000" -ForegroundColor Cyan
Write-Host "  Login: kepala.banjar@bps.go.id / password" -ForegroundColor Cyan
Write-Host ""
