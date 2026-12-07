[CmdletBinding()]
param()

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$Root = $PSScriptRoot
. (Join-Path $Root 'config\common.ps1')

$NginxDir = Join-Path $Root 'nginx'
$NginxExe = Join-Path $NginxDir 'nginx.exe'
$PhpPidFile = Join-Path $Root 'runtime\php-cgi.pid'

Write-Host ''
Write-Host 'Survey System wird beendet ...' -ForegroundColor Cyan

if (Test-Path $NginxExe) {
    $prefix = (Convert-ToNginxPath $NginxDir).TrimEnd('/') + '/'
    & $NginxExe -p $prefix -c 'conf/survey-system.generated.conf' -s quit 2>$null
    Start-Sleep -Milliseconds 700
}

if (Test-Path $PhpPidFile) {
    $pidText = (Get-Content -Raw $PhpPidFile).Trim()
    if ($pidText -match '^\d+$') {
        $proc = Get-Process -Id ([int]$pidText) -ErrorAction SilentlyContinue
        if ($proc) {
            Stop-Process -Id $proc.Id -Force
            Write-Host "PHP-CGI beendet (PID $($proc.Id))."
        }
    }
    Remove-Item $PhpPidFile -Force -ErrorAction SilentlyContinue
}

Write-Host 'Survey Server beendet.' -ForegroundColor Green
