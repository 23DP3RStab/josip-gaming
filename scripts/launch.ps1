$ErrorActionPreference = 'Stop'

# Parse CLI arguments (supports both --flag and -Flag styles)
$Port = 8000
$Fresh = $false
$ForceInstall = $false
$NoBrowser = $false
$RunTests = $false
$ShowHelp = $false

for ($i = 0; $i -lt $args.Count; $i++) {
    $arg = [string]$args[$i]
    switch -Regex ($arg) {
        '^(--help|-h|-\?)$' { $ShowHelp = $true }
        '^(--fresh|-fresh)$' { $Fresh = $true }
        '^(--install|-install)$' { $ForceInstall = $true }
        '^(--no-browser|-nobrowser)$' { $NoBrowser = $true }
        '^(--test|-test)$' { $RunTests = $true }
        '^--port=(\d+)$' { $Port = [int]$Matches[1] }
        '^(--port|-port)$' {
            if ($i + 1 -ge $args.Count -or $args[$i + 1] -notmatch '^\d+$') {
                Write-Host '[ERROR] --port requires a numeric value (e.g. --port=8080).' -ForegroundColor Red
                exit 1
            }
            $i++
            $Port = [int]$args[$i]
        }
        default {
            Write-Host "[ERROR] Unknown option: $arg" -ForegroundColor Red
            Write-Host 'Run launch.bat --help to see available options.' -ForegroundColor Yellow
            exit 1
        }
    }
}

if ($ShowHelp) {
    Write-Host ''
    Write-Host 'Josip Gaming Launcher (Windows)' -ForegroundColor Cyan
    Write-Host 'Usage: launch.bat [options]'
    Write-Host ''
    Write-Host 'Options:'
    Write-Host '  --port=N       Starting port for Laravel server (default: 8000; auto-increments if busy)'
    Write-Host '  --fresh        Reset database with migrate:fresh --seed before launching'
    Write-Host '  --install      Force running composer install and npm install'
    Write-Host '  --test         Run the Pest test suite before launching'
    Write-Host '  --no-browser   Do not automatically open the app in the browser'
    Write-Host '  --help, -h     Show this help message'
    Write-Host ''
    exit 0
}

$ProjectRoot = Split-Path -Parent $PSScriptRoot
Set-Location $ProjectRoot

function Write-Step([string]$Message) {
    Write-Host "==> $Message" -ForegroundColor Cyan
}

function Write-Ok([string]$Message) {
    Write-Host "    [OK] $Message" -ForegroundColor Green
}

function Write-WarnMsg([string]$Message) {
    Write-Host "    [WARN] $Message" -ForegroundColor Yellow
}

function Fail([string]$Message) {
    Write-Host "    [ERROR] $Message" -ForegroundColor Red
    exit 1
}

function Find-Php {
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd) {
        return $cmd.Source
    }

    $candidates = @()

    # Laragon PHP installations (prefer highest version)
    if (Test-Path 'C:\laragon\bin\php') {
        $laragonPhps = Get-ChildItem 'C:\laragon\bin\php' -Directory -ErrorAction SilentlyContinue |
            Sort-Object Name -Descending |
            ForEach-Object { Join-Path $_.FullName 'php.exe' } |
            Where-Object { Test-Path $_ }
        $candidates += $laragonPhps
    }

    # Laravel Herd
    $herdDir = Join-Path $env:USERPROFILE '.config\herd\bin'
    if (Test-Path $herdDir) {
        $herdPhps = Get-ChildItem $herdDir -Filter 'php*.exe' -ErrorAction SilentlyContinue |
            Sort-Object Name -Descending |
            Select-Object -ExpandProperty FullName
        $candidates += $herdPhps
    }

    # Common standalone locations
    $candidates += @(
        'C:\xampp\php\php.exe',
        'C:\php\php.exe',
        (Join-Path $env:USERPROFILE 'scoop\shims\php.exe')
    ) | Where-Object { Test-Path $_ }

    foreach ($candidate in $candidates) {
        if ($candidate -and (Test-Path $candidate)) {
            return $candidate
        }
    }

    return $null
}

function Find-Composer([string]$PhpDir) {
    $cmd = Get-Command composer -ErrorAction SilentlyContinue
    if ($cmd) {
        $siblingPhar = Join-Path (Split-Path -Parent $cmd.Source) 'composer.phar'
        if (Test-Path $siblingPhar) {
            return @{ Type = 'phar'; Path = $siblingPhar }
        }
        return @{ Type = 'cmd'; Path = $cmd.Source }
    }

    $pharCandidates = @(
        'C:\laragon\bin\composer\composer.phar',
        'C:\ProgramData\ComposerSetup\bin\composer.phar',
        (Join-Path $env:USERPROFILE '.config\herd\bin\composer.phar'),
        (Join-Path $PhpDir 'composer.phar')
    )

    foreach ($phar in $pharCandidates) {
        if ($phar -and (Test-Path $phar)) {
            return @{ Type = 'phar'; Path = $phar }
        }
    }

    $batCandidates = @(
        'C:\ProgramData\ComposerSetup\bin\composer.bat',
        (Join-Path $env:USERPROFILE '.config\herd\bin\composer.bat'),
        (Join-Path $env:USERPROFILE 'scoop\shims\composer.bat')
    )

    foreach ($bat in $batCandidates) {
        if ($bat -and (Test-Path $bat)) {
            return @{ Type = 'cmd'; Path = $bat }
        }
    }

    return $null
}

function Find-FreePort([int]$StartPort) {
    for ($p = $StartPort; $p -le ($StartPort + 50); $p++) {
        $listener = $null
        try {
            $listener = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Loopback, $p)
            $listener.Start()
            $listener.Stop()
            return $p
        } catch {
            if ($listener) {
                try { $listener.Stop() } catch {}
            }
        }
    }
    return $null
}

function Get-EnvValue([string]$Key) {
    if (-not (Test-Path '.env')) { return $null }
    $line = Get-Content '.env' | Where-Object { $_ -match "^\s*$([regex]::Escape($Key))=" } | Select-Object -First 1
    if (-not $line) { return $null }
    $val = ($line -split '=', 2)[1].Trim()
    return $val.Trim('"', "'")
}

Write-Host ''
Write-Host '============================================' -ForegroundColor Blue
Write-Host '          Josip Gaming Dev Launcher         ' -ForegroundColor White
Write-Host '============================================' -ForegroundColor Blue
Write-Host ''

# 1. Check PHP
Write-Step 'Checking PHP runtime...'
$PhpExe = Find-Php
if (-not $PhpExe) {
    Fail 'PHP 8.3+ was not found on PATH or in Laragon/Herd/XAMPP. Install PHP 8.3+ and try again.'
}

$PhpDir = Split-Path -Parent $PhpExe
if ($env:PATH -notlike "*$PhpDir*") {
    $env:PATH = "$PhpDir;$env:PATH"
}

$PhpVersionRaw = (& $PhpExe -r 'echo PHP_VERSION;').Trim()
$PhpVersion = [version]($PhpVersionRaw -replace '-.*$', '')
if ($PhpVersion -lt [version]'8.3.0') {
    Fail "PHP $PhpVersionRaw detected at $PhpExe, but PHP 8.3+ is required."
}
Write-Ok "PHP $PhpVersionRaw ($PhpExe)"

# Check & auto-enable zip, pdo_sqlite, sqlite3 if disabled in php.ini
$LoadedExts = (& $PhpExe -m) |
    ForEach-Object { $_.Trim().ToLowerInvariant() } |
    Where-Object { $_ -and -not $_.StartsWith('[') }
$PhpExtArgs = @()
$AutoEnabledExts = @()
$ExtDir = Join-Path $PhpDir 'ext'

foreach ($ext in @('zip', 'pdo_sqlite', 'sqlite3')) {
    if ($LoadedExts -notcontains $ext) {
        $dllPath = Join-Path $ExtDir "php_$ext.dll"
        if (Test-Path $dllPath) {
            $PhpExtArgs += @('-d', "extension=$ext")
            $AutoEnabledExts += $ext
        } else {
            Write-WarnMsg "PHP extension '$ext' is not loaded and php_$ext.dll was not found."
        }
    }
}

if ($AutoEnabledExts.Count -gt 0) {
    Write-Ok "Auto-enabled PHP extensions for this session: $($AutoEnabledExts -join ', ')"
}

# 2. Check Composer
Write-Step 'Checking Composer...'
$Composer = Find-Composer $PhpDir
if (-not $Composer) {
    Fail 'Composer was not found on PATH or in Laragon/Herd. Install Composer from https://getcomposer.org/.'
}
Write-Ok "Composer ($($Composer.Path))"

# 3. Check Node.js and npm
Write-Step 'Checking Node.js and npm...'
$NodeCmd = Get-Command node -ErrorAction SilentlyContinue
if (-not $NodeCmd) {
    Fail 'Node.js 20+ was not found on PATH. Install Node.js LTS from https://nodejs.org/.'
}

$NodeVersionRaw = (& node -p 'process.versions.node').Trim()
$NodeMajor = [int]($NodeVersionRaw -split '\.')[0]
if ($NodeMajor -lt 20) {
    Fail "Node.js v$NodeVersionRaw detected, but Node.js 20+ is required."
}

$NpmCmd = Get-Command npm.cmd -ErrorAction SilentlyContinue
if (-not $NpmCmd) {
    $NpmCmd = Get-Command npm -ErrorAction SilentlyContinue
}
if (-not $NpmCmd) {
    Fail 'npm was not found on PATH.'
}
Write-Ok "Node.js v$NodeVersionRaw / npm $(& $NpmCmd.Source -v)"

# 4. Composer dependencies
Write-Step 'Checking PHP dependencies (vendor)...'
$NeedsComposer = $ForceInstall -or -not (Test-Path 'vendor\autoload.php')
if (-not $NeedsComposer -and (Test-Path 'composer.lock')) {
    $lockTime = (Get-Item 'composer.lock').LastWriteTimeUtc
    $autoloadTime = (Get-Item 'vendor\autoload.php').LastWriteTimeUtc
    if ($lockTime -gt $autoloadTime) {
        $NeedsComposer = $true
    }
}

if ($NeedsComposer) {
    Write-Host '    Installing Composer packages...' -ForegroundColor DarkGray
    if ($Composer.Type -eq 'phar') {
        & $PhpExe @PhpExtArgs $Composer.Path install --no-interaction --ansi
    } else {
        & $Composer.Path install --no-interaction --ansi
    }
    if ($LASTEXITCODE -ne 0) {
        Fail 'composer install failed.'
    }
    Write-Ok 'Composer dependencies installed.'
} else {
    Write-Ok 'Composer dependencies are up to date.'
}

# 5. npm dependencies
Write-Step 'Checking JavaScript dependencies (node_modules)...'
$NeedsNpm = $ForceInstall -or -not (Test-Path 'node_modules') -or -not (Test-Path 'node_modules\.bin\concurrently.cmd')
if (-not $NeedsNpm -and (Test-Path 'package-lock.json') -and (Test-Path 'node_modules\.package-lock.json')) {
    $pkgLockTime = (Get-Item 'package-lock.json').LastWriteTimeUtc
    $installedLockTime = (Get-Item 'node_modules\.package-lock.json').LastWriteTimeUtc
    if ($pkgLockTime -gt $installedLockTime) {
        $NeedsNpm = $true
    }
}

if ($NeedsNpm) {
    Write-Host '    Installing npm packages...' -ForegroundColor DarkGray
    & $NpmCmd.Source install --no-audit --no-fund
    if ($LASTEXITCODE -ne 0) {
        Fail 'npm install failed.'
    }
    Write-Ok 'npm dependencies installed.'
} else {
    Write-Ok 'npm dependencies are up to date.'
}

# 6. Environment & Database setup
Write-Step 'Checking environment and database...'
if (-not (Test-Path '.env')) {
    if (-not (Test-Path '.env.example')) {
        Fail 'Neither .env nor .env.example exists.'
    }
    Copy-Item '.env.example' '.env'
    Write-Ok 'Created .env from .env.example.'
}

$AppKey = Get-EnvValue 'APP_KEY'
if ([string]::IsNullOrWhiteSpace($AppKey)) {
    & $PhpExe @PhpExtArgs artisan key:generate --ansi
    if ($LASTEXITCODE -ne 0) {
        Fail 'Failed to generate APP_KEY.'
    }
    Write-Ok 'Generated APP_KEY.'
}

$DbConnection = Get-EnvValue 'DB_CONNECTION'
if ([string]::IsNullOrWhiteSpace($DbConnection)) { $DbConnection = 'sqlite' }

if ($DbConnection -eq 'sqlite') {
    $DbPath = Get-EnvValue 'DB_DATABASE'
    if ([string]::IsNullOrWhiteSpace($DbPath)) {
        $DbPath = Join-Path $ProjectRoot 'database\database.sqlite'
    }
    if (-not (Test-Path $DbPath)) {
        New-Item -ItemType File -Path $DbPath -Force | Out-Null
        Write-Ok "Created SQLite database at $DbPath."
    }
}

if ($Fresh) {
    Write-Host '    Resetting database (migrate:fresh --seed)...' -ForegroundColor DarkGray
    & $PhpExe @PhpExtArgs artisan migrate:fresh --seed --force --ansi
    if ($LASTEXITCODE -ne 0) {
        Fail 'Database reset failed.'
    }
    Write-Ok 'Database freshly migrated and seeded.'
} else {
    & $PhpExe @PhpExtArgs artisan migrate --force --ansi
    if ($LASTEXITCODE -ne 0) {
        Fail 'Database migration failed.'
    }

    $GameCountLines = & $PhpExe @PhpExtArgs -r "require 'vendor/autoload.php'; `$app = require 'bootstrap/app.php'; `$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\Game::count();"
    $GameCount = (($GameCountLines | Where-Object { $_ -match '^\s*\d+\s*$' } | Select-Object -Last 1) -as [string])
    if ($GameCount) { $GameCount = $GameCount.Trim() }
    if ($GameCount -eq '0') {
        Write-Host '    Games catalog is empty — seeding default data...' -ForegroundColor DarkGray
        & $PhpExe @PhpExtArgs artisan db:seed --force --ansi
        if ($LASTEXITCODE -ne 0) {
            Fail 'Database seeding failed.'
        }
        Write-Ok 'Seeded default games, ranks, and local accounts.'
    } else {
        Write-Ok "Database ready ($GameCount games configured)."
    }
}

# 7. Optional pre-launch tests
if ($RunTests) {
    Write-Step 'Running Pest test suite (--test)...'
    & $PhpExe @PhpExtArgs vendor\pestphp\pest\bin\pest --colors=always
    if ($LASTEXITCODE -ne 0) {
        Fail 'Tests failed. Aborting launch.'
    }
    Write-Ok 'All tests passed.'
}

# 8. Select free port
$SelectedPort = Find-FreePort $Port
if (-not $SelectedPort) {
    Fail "No free port found in range $Port..$($Port + 50)."
}
if ($SelectedPort -ne $Port) {
    Write-WarnMsg "Port $Port is already in use; using port $SelectedPort instead."
}

$AppUrl = "http://127.0.0.1:$SelectedPort"
$env:APP_URL = $AppUrl

# 9. Schedule browser open once /up health endpoint responds
if (-not $NoBrowser) {
    $HealthUrl = "$AppUrl/up"
    $BrowserScript = "for (`$i=0; `$i -lt 100; `$i++) { try { `$r = Invoke-WebRequest -Uri '$HealthUrl' -UseBasicParsing -TimeoutSec 1; if (`$r.StatusCode -eq 200) { Start-Process '$AppUrl'; break } } catch {}; Start-Sleep -Milliseconds 300 }"
    Start-Process -FilePath 'powershell.exe' -ArgumentList @('-NoProfile', '-WindowStyle', 'Hidden', '-Command', $BrowserScript) | Out-Null
}

# 10. Start Laravel + Vite together
Write-Host ''
Write-Step "Starting Josip Gaming at $AppUrl (Press Ctrl+C to stop)"
Write-Host '    Seeded admin:  admin@josipgaming.local  / Admin123!' -ForegroundColor DarkGray
Write-Host '    Seeded player: player@josipgaming.local / Player123!' -ForegroundColor DarkGray
Write-Host ''

$ExtFlagsStr = ($PhpExtArgs -join ' ')
$ServeCmd = if ($ExtFlagsStr) {
    "php $ExtFlagsStr artisan serve --host=127.0.0.1 --port=$SelectedPort"
} else {
    "php artisan serve --host=127.0.0.1 --port=$SelectedPort"
}
$ViteCmd = 'npm.cmd run dev'

& 'node_modules\.bin\concurrently.cmd' `
    -c '#3b82f6,#a855f7' `
    --names 'laravel,vite' `
    --kill-others `
    $ServeCmd `
    $ViteCmd

exit $LASTEXITCODE
