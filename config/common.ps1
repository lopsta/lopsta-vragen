Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

function Get-PortableRoot {
    return (Split-Path -Parent $PSScriptRoot)
}

function Convert-ToNginxPath([string]$Path) {
    return ([System.IO.Path]::GetFullPath($Path) -replace '\\','/')
}

function Write-Utf8NoBom([string]$Path, [string]$Content) {
    $enc = New-Object System.Text.UTF8Encoding($false)
    [System.IO.File]::WriteAllText($Path, $Content, $enc)
}

function Get-RandomHex([int]$Bytes = 32) {
    $buffer = New-Object byte[] $Bytes
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($buffer) } finally { $rng.Dispose() }
    return ([System.BitConverter]::ToString($buffer) -replace '-','').ToLowerInvariant()
}

function Read-ServerSettings([string]$Root) {
    $path = Join-Path $Root 'config\server.json'
    if (-not (Test-Path $path)) { throw "Serverkonfiguration fehlt: $path" }
    return (Get-Content -Raw -LiteralPath $path | ConvertFrom-Json)
}

function Assert-PortFree([string]$HostName, [int]$Port, [string]$Label) {
    try {
        $client = New-Object System.Net.Sockets.TcpClient
        $iar = $client.BeginConnect($HostName, $Port, $null, $null)
        $connected = $iar.AsyncWaitHandle.WaitOne(250)
        if ($connected -and $client.Connected) {
            $client.Close()
            throw "$Label-Port $HostName`:$Port wird bereits verwendet."
        }
        $client.Close()
    } catch [System.Net.Sockets.SocketException] {
        return
    }
}
