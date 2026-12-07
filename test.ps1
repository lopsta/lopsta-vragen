[CmdletBinding()]
param()
Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$Root=$PSScriptRoot
. (Join-Path $Root 'config\common.ps1')
$PhpExe=Join-Path $Root 'php\php.exe'
if (-not (Test-Path $PhpExe)) { throw 'php\php.exe fehlt.' }
$server=Read-ServerSettings $Root
$env:SURVEY_CONFIG_FILE=Join-Path $Root 'config\survey.php'
$env:SURVEY_DATA_ROOT=Join-Path $Root 'data'
$env:SURVEY_BASE_URL=[string]$server.baseUrl
$env:SURVEY_REQUIRE_HTTPS=([bool]$server.requireHttps).ToString().ToLowerInvariant()
& $PhpExe (Join-Path $Root 'app\scripts\self-test.php')
if ($LASTEXITCODE -ne 0) { throw 'PHP-Selbsttest fehlgeschlagen.' }
try {
  $health=Invoke-RestMethod -Uri "$($server.baseUrl)/api/health" -TimeoutSec 3
  if (-not $health.ok) { throw 'Healthcheck meldet nicht ok.' }
  Write-Host 'HTTP/API Healthcheck: PASS' -ForegroundColor Green
} catch {
  Write-Warning "HTTP/API Healthcheck konnte nicht ausgefuehrt werden: $($_.Exception.Message)"
}
