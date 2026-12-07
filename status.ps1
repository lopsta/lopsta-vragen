[CmdletBinding()]
param()

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$Root = $PSScriptRoot
. (Join-Path $Root 'config\common.ps1')
$server = Read-ServerSettings $Root
$PhpPidFile = Join-Path $Root 'runtime\php-cgi.pid'
$NginxPidFile = Join-Path $Root 'runtime\nginx.pid'

Write-Host ''
Write-Host 'Survey System Status' -ForegroundColor Cyan
Write-Host '===================='

$phpRunning = $false
if (Test-Path $PhpPidFile) {
    $pidText=(Get-Content -Raw $PhpPidFile).Trim()
    if ($pidText -match '^\d+$') {
        $p=Get-Process -Id ([int]$pidText) -ErrorAction SilentlyContinue
        if ($p) { $phpRunning=$true; Write-Host "PHP-CGI: RUNNING (PID $pidText)" -ForegroundColor Green }
    }
}
if (-not $phpRunning) { Write-Host 'PHP-CGI: STOPPED' -ForegroundColor Yellow }

$nginxRunning = $false
if (Test-Path $NginxPidFile) {
    $pidText=(Get-Content -Raw $NginxPidFile).Trim()
    if ($pidText -match '^\d+$') {
        $p=Get-Process -Id ([int]$pidText) -ErrorAction SilentlyContinue
        if ($p) { $nginxRunning=$true; Write-Host "Nginx:   RUNNING (PID $pidText)" -ForegroundColor Green }
    }
}
if (-not $nginxRunning) { Write-Host 'Nginx:   STOPPED' -ForegroundColor Yellow }

if ($phpRunning -and $nginxRunning) {
    try {
        $health = Invoke-RestMethod -Uri "$($server.baseUrl)/api/health" -TimeoutSec 3
        if ($health.ok) { Write-Host 'API:     HEALTHY' -ForegroundColor Green }
        else { Write-Host 'API:     UNHEALTHY' -ForegroundColor Yellow }
    } catch {
        Write-Host "API:     FEHLER - $($_.Exception.Message)" -ForegroundColor Red
    }
}
Write-Host "URL:     $($server.baseUrl)"
