[CmdletBinding()]
param()

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$Root = $PSScriptRoot
$Frontend = Join-Path $Root 'app\frontend'
$PublicIndex = Join-Path $Root 'app\public\index.html'

Write-Host ''
Write-Host 'Survey System - Frontend Build' -ForegroundColor Cyan
Write-Host '================================' -ForegroundColor Cyan

if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
    throw 'Node.js wurde nicht gefunden. Fuer den einmaligen Vite-Build wird Node.js >= 22.12 benoetigt.'
}
if (-not (Get-Command npm -ErrorAction SilentlyContinue)) {
    throw 'npm wurde nicht gefunden.'
}

$nodeVersion = (& node -p "process.versions.node").Trim()
Write-Host "Node.js: $nodeVersion"
Write-Host "Frontend: $Frontend"

Push-Location $Frontend
try {
    if (Test-Path (Join-Path $Frontend 'package-lock.json')) {
        & npm ci --no-audit --no-fund
    } else {
        & npm install --no-audit --no-fund
    }
    if ($LASTEXITCODE -ne 0) { throw "npm Installation fehlgeschlagen (Exit $LASTEXITCODE)." }

    & npm run build
    if ($LASTEXITCODE -ne 0) { throw "Vite Build fehlgeschlagen (Exit $LASTEXITCODE)." }
} finally {
    Pop-Location
}

if (-not (Test-Path $PublicIndex)) {
    throw "Build unvollstaendig: $PublicIndex fehlt."
}

Write-Host ''
Write-Host 'Frontend-Build erfolgreich.' -ForegroundColor Green
Write-Host "Ausgabe: $(Split-Path -Parent $PublicIndex)"
