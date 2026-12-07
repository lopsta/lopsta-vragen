[CmdletBinding()]
param(
    [string]$AdminUser = 'admin',
    [string]$AdminPassword,
    [switch]$SkipBuild,
    [switch]$NoDemo,
    [switch]$No5x5Survey,
    [switch]$ForceSecrets
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$Root = $PSScriptRoot
. (Join-Path $Root 'config\common.ps1')

$PhpExe = Join-Path $Root 'php\php.exe'
$PhpCgi = Join-Path $Root 'php\php-cgi.exe'
$NginxExe = Join-Path $Root 'nginx\nginx.exe'
$SurveyConfig = Join-Path $Root 'config\survey.php'
$DataRoot = Join-Path $Root 'data'
$PublicIndex = Join-Path $Root 'app\public\index.html'

Write-Host ''
Write-Host 'Survey System Windows Portable v003-5x5 - Initialisierung' -ForegroundColor Cyan
Write-Host '=====================================================' -ForegroundColor Cyan
Write-Host "Root: $Root"

foreach ($dir in @(
    'data','data\surveys','data\access','data\responses','data\outbox','data\reports','data\audit','data\system',
    'data\runtime','data\runtime\locks','data\runtime\transactions','data\runtime\rate-limit',
    'runtime','runtime\sessions','runtime\tmp','logs'
)) {
    New-Item -ItemType Directory -Force -Path (Join-Path $Root $dir) | Out-Null
}

if (-not (Test-Path $NginxExe)) {
    throw "Nginx fehlt. Entpacken Sie das offizielle Windows-ZIP nach: $(Join-Path $Root 'nginx')"
}
if (-not (Test-Path $PhpExe) -or -not (Test-Path $PhpCgi)) {
    throw "PHP fehlt. Entpacken Sie PHP x64 NTS nach: $(Join-Path $Root 'php')"
}

$phpVersion = (& $PhpExe -r 'echo PHP_VERSION;').Trim()
if ($LASTEXITCODE -ne 0) { throw 'PHP kann nicht gestartet werden. Pruefen Sie insbesondere die Visual-C++-Runtime.' }
Write-Host "PHP: $phpVersion"

# $nginxVersion = (& $NginxExe -v 2>&1 | Out-String).Trim()
$nginxVersion = (& cmd.exe /d /c "`"$NginxExe`" -v 2>&1").Trim()

Write-Host "Nginx: $nginxVersion"

if ($ForceSecrets -or -not (Test-Path $SurveyConfig)) {
    $pepper = Get-RandomHex 32
    $journal = Get-RandomHex 32
    $configText = @"
<?php
declare(strict_types=1);

`$root = str_replace('\\', '/', dirname(__DIR__));

return [
    'dataRoot' => `$root . '/data',
    'baseUrl' => 'http://127.0.0.1:8080',
    'invitationPepper' => '$pepper',
    'journalKey' => '$journal',
    'requireHttps' => false,
    'participantSessionTtl' => 14400,
];
"@
    Write-Utf8NoBom $SurveyConfig $configText
    Write-Host 'Neue kryptographische Secrets wurden erzeugt.' -ForegroundColor Yellow
} else {
    Write-Host 'Vorhandene Survey-Secrets bleiben unveraendert.'
}

$env:SURVEY_CONFIG_FILE = $SurveyConfig
$env:SURVEY_DATA_ROOT = $DataRoot
$server = Read-ServerSettings $Root
$env:SURVEY_BASE_URL = [string]$server.baseUrl
$env:SURVEY_REQUIRE_HTTPS = ([bool]$server.requireHttps).ToString().ToLowerInvariant()

if (-not $SkipBuild -and -not (Test-Path $PublicIndex)) {
    Write-Host ''
    Write-Host 'Frontend ist noch nicht gebaut. Starte build.ps1 ...' -ForegroundColor Yellow
    & (Join-Path $Root 'build.ps1')
}
if (-not $SkipBuild -and -not (Test-Path $PublicIndex)) {
    throw 'Frontend-Build fehlt.'
}
if ($SkipBuild -and -not (Test-Path $PublicIndex)) {
    Write-Warning 'Frontend-Build wurde uebersprungen. Vor start.ps1 muss app\public\index.html vorhanden sein.'
}

if ([string]::IsNullOrWhiteSpace($AdminPassword)) {
    $secure = Read-Host 'Admin-Passwort (mindestens 12 Zeichen)' -AsSecureString
    $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try { $AdminPassword = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr) }
}
if ($AdminPassword.Length -lt 12) { throw 'Das Admin-Passwort muss mindestens 12 Zeichen lang sein.' }

$env:SURVEY_ADMIN_PASSWORD = $AdminPassword
try {
    & $PhpExe (Join-Path $Root 'app\scripts\init-admin.php') $AdminUser
    if ($LASTEXITCODE -ne 0) { throw 'Admin-Initialisierung fehlgeschlagen.' }
} finally {
    Remove-Item Env:SURVEY_ADMIN_PASSWORD -ErrorAction SilentlyContinue
    $AdminPassword = $null
}

$anonSurvey = Join-Path $DataRoot 'surveys\survey-anon-2026\survey.json'
if (-not $NoDemo) {
    if (-not (Test-Path $anonSurvey)) {
        Write-Host ''
        Write-Host 'Installiere Demo-Umfragen ...' -ForegroundColor Yellow
        & $PhpExe (Join-Path $Root 'app\scripts\seed-demo.php')
        if ($LASTEXITCODE -ne 0) { throw 'Demo-Installation fehlgeschlagen.' }
    } else {
        Write-Host 'Demo-Umfragen sind bereits vorhanden; Seed wird uebersprungen.'
    }
}

$fiveSurvey = Join-Path $DataRoot 'surveys\survey-5x5-verteidigung\survey.json'
if (-not $No5x5Survey) {
    if (-not (Test-Path $fiveSurvey)) {
        Write-Host ''
        Write-Host 'Installiere 5X5-Verteidigung ...' -ForegroundColor Yellow
        & $PhpExe (Join-Path $Root 'app\scripts\seed-5x5.php')
        if ($LASTEXITCODE -ne 0) { throw 'Installation von 5X5-Verteidigung fehlgeschlagen.' }
    } else {
        Write-Host '5X5-Verteidigung ist bereits vorhanden.'
    }
}

Write-Host ''
Write-Host 'Initialisierung abgeschlossen.' -ForegroundColor Green
Write-Host 'Naechster Schritt: .\start.ps1'
