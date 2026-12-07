[CmdletBinding()]
param()

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$Root = $PSScriptRoot
. (Join-Path $Root 'config\common.ps1')

$NginxDir = Join-Path $Root 'nginx'
$NginxExe = Join-Path $NginxDir 'nginx.exe'
$PhpDir = Join-Path $Root 'php'
$PhpCgi = Join-Path $PhpDir 'php-cgi.exe'
$SurveyConfig = Join-Path $Root 'config\survey.php'
$ServerConfig = Join-Path $Root 'config\server.json'
$PublicIndex = Join-Path $Root 'app\public\index.html'
$PhpPidFile = Join-Path $Root 'runtime\php-cgi.pid'
$GeneratedNginx = Join-Path $NginxDir 'conf\survey-system.generated.conf'
$GeneratedPhpIni = Join-Path $Root 'runtime\php.ini'

Write-Host ''
Write-Host 'Survey System Windows Portable v003-5x5' -ForegroundColor Cyan
Write-Host '===================================' -ForegroundColor Cyan

foreach ($required in @($NginxExe,$PhpCgi,$SurveyConfig,$ServerConfig,$PublicIndex)) {
    if (-not (Test-Path $required)) { throw "Erforderliche Datei fehlt: $required. Fuehren Sie ggf. .\init.ps1 aus." }
}
New-Item -ItemType Directory -Force -Path (Join-Path $NginxDir 'conf'),(Join-Path $NginxDir 'logs'),(Join-Path $Root 'runtime\sessions'),(Join-Path $Root 'runtime\tmp'),(Join-Path $Root 'logs') | Out-Null

$server = Read-ServerSettings $Root
$httpHost = [string]$server.httpHost
$httpPort = [int]$server.httpPort
$fcgiHost = [string]$server.fastCgiHost
$fcgiPort = [int]$server.fastCgiPort

# Bereits laufende eigene Instanz erkennen.
if (Test-Path $PhpPidFile) {
    $oldPid = (Get-Content -Raw $PhpPidFile).Trim()
    if ($oldPid -match '^\d+$' -and (Get-Process -Id ([int]$oldPid) -ErrorAction SilentlyContinue)) {
        throw "PHP-CGI dieser Installation laeuft bereits (PID $oldPid). Verwenden Sie .\status.ps1 oder .\restart.ps1."
    }
    Remove-Item $PhpPidFile -Force -ErrorAction SilentlyContinue
}

Assert-PortFree $fcgiHost $fcgiPort 'FastCGI'
Assert-PortFree $httpHost $httpPort 'HTTP'

$nginxTemplate = Get-Content -Raw -LiteralPath (Join-Path $Root 'config\nginx.conf.template')
$replacements = @{
    '{{LOG_DIR}}' = Convert-ToNginxPath (Join-Path $Root 'logs')
    '{{RUNTIME_DIR}}' = Convert-ToNginxPath (Join-Path $Root 'runtime')
    '{{MIME_TYPES}}' = Convert-ToNginxPath (Join-Path $NginxDir 'conf\mime.types')
    '{{APP_PUBLIC}}' = Convert-ToNginxPath (Join-Path $Root 'app\public')
    '{{PHP_ENTRY}}' = Convert-ToNginxPath (Join-Path $Root 'app\backend\public\index.php')
    '{{APP_BACKEND_PUBLIC}}' = Convert-ToNginxPath (Join-Path $Root 'app\backend\public')
    '{{HTTP_HOST}}' = $httpHost
    '{{HTTP_PORT}}' = [string]$httpPort
    '{{FASTCGI_HOST}}' = $fcgiHost
    '{{FASTCGI_PORT}}' = [string]$fcgiPort
}
foreach ($key in $replacements.Keys) { $nginxTemplate = $nginxTemplate.Replace($key,[string]$replacements[$key]) }
Write-Utf8NoBom $GeneratedNginx $nginxTemplate

$phpTemplate = Get-Content -Raw -LiteralPath (Join-Path $Root 'config\php.ini.template')
$phpReplacements = @{
    '{{LOG_DIR}}' = Convert-ToNginxPath (Join-Path $Root 'logs')
    '{{PHP_EXT_DIR}}' = Convert-ToNginxPath (Join-Path $PhpDir 'ext')
    '{{SESSION_DIR}}' = Convert-ToNginxPath (Join-Path $Root 'runtime\sessions')
    '{{TMP_DIR}}' = Convert-ToNginxPath (Join-Path $Root 'runtime\tmp')
}
foreach ($key in $phpReplacements.Keys) { $phpTemplate = $phpTemplate.Replace($key,[string]$phpReplacements[$key]) }
Write-Utf8NoBom $GeneratedPhpIni $phpTemplate

$env:PHPRC = $GeneratedPhpIni
$env:SURVEY_CONFIG_FILE = $SurveyConfig
$env:SURVEY_DATA_ROOT = Join-Path $Root 'data'
$env:SURVEY_BASE_URL = [string]$server.baseUrl
$env:SURVEY_REQUIRE_HTTPS = ([bool]$server.requireHttps).ToString().ToLowerInvariant()

# PHP vor dem Start validieren.
$phpVersion = (& (Join-Path $PhpDir 'php.exe') -c $GeneratedPhpIni -r 'echo PHP_VERSION;').Trim()
if ($LASTEXITCODE -ne 0) { throw 'PHP-Konfiguration ist ungueltig. Siehe logs\php-error.log.' }

$phpOut = Join-Path $Root 'logs\php-cgi-stdout.log'
$phpErr = Join-Path $Root 'logs\php-cgi-stderr.log'
$phpProc = Start-Process -FilePath $PhpCgi -ArgumentList @('-c',$GeneratedPhpIni,'-b',"$fcgiHost`:$fcgiPort") -WorkingDirectory $PhpDir -WindowStyle Hidden -RedirectStandardOutput $phpOut -RedirectStandardError $phpErr -PassThru
Write-Utf8NoBom $PhpPidFile ([string]$phpProc.Id)
Start-Sleep -Milliseconds 700
if ($phpProc.HasExited) {
    Remove-Item $PhpPidFile -Force -ErrorAction SilentlyContinue
    throw "PHP-CGI wurde unmittelbar beendet (Exit $($phpProc.ExitCode)). Pruefen Sie $phpErr"
}

$prefix = (Convert-ToNginxPath $NginxDir).TrimEnd('/') + '/'
& $NginxExe -p $prefix -c 'conf/survey-system.generated.conf' -t
if ($LASTEXITCODE -ne 0) {
    Stop-Process -Id $phpProc.Id -Force -ErrorAction SilentlyContinue
    Remove-Item $PhpPidFile -Force -ErrorAction SilentlyContinue
    throw 'Nginx-Konfiguration ist ungueltig.'
}

& $NginxExe -p $prefix -c 'conf/survey-system.generated.conf'
if ($LASTEXITCODE -ne 0) {
    Stop-Process -Id $phpProc.Id -Force -ErrorAction SilentlyContinue
    Remove-Item $PhpPidFile -Force -ErrorAction SilentlyContinue
    throw 'Nginx konnte nicht gestartet werden.'
}

Start-Sleep -Milliseconds 700
Write-Host "Root:       $Root"
Write-Host "Nginx:      OK"
Write-Host "PHP:        $phpVersion NTS/FastCGI"
Write-Host "Data:       $(Join-Path $Root 'data')"
Write-Host "FastCGI:    $fcgiHost`:$fcgiPort"
Write-Host "HTTP:       $($server.baseUrl)"
Write-Host ''
Write-Host 'Survey Server ist betriebsbereit.' -ForegroundColor Green
Write-Host "Admin:      $($server.baseUrl)/admin/login"
