[CmdletBinding()]
param()

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$Root = $PSScriptRoot
. (Join-Path $Root 'config\common.ps1')

$PhpExe = Join-Path $Root 'php\php.exe'
$SurveyConfig = Join-Path $Root 'config\survey.php'
$DataRoot = Join-Path $Root 'data'

if (-not (Test-Path $PhpExe)) { throw "PHP fehlt unter $PhpExe. Führen Sie zuerst .\init.ps1 aus bzw. installieren Sie PHP wie in README.md beschrieben." }
if (-not (Test-Path $SurveyConfig)) { throw "config\survey.php fehlt. Führen Sie zuerst .\init.ps1 aus." }

$env:SURVEY_CONFIG_FILE = $SurveyConfig
$env:SURVEY_DATA_ROOT = $DataRoot
$server = Read-ServerSettings $Root
$env:SURVEY_BASE_URL = [string]$server.baseUrl
$env:SURVEY_REQUIRE_HTTPS = ([bool]$server.requireHttps).ToString().ToLowerInvariant()

& $PhpExe (Join-Path $Root 'app\scripts\seed-5x5.php')
if ($LASTEXITCODE -ne 0) { throw 'Installation von 5X5-Verteidigung fehlgeschlagen.' }

Write-Host ''
Write-Host '5X5-Verteidigung ist installiert.' -ForegroundColor Green
Write-Host 'Die drei Dummy-Zugänge stehen in app\5X5-CREDENTIALS.md.'
