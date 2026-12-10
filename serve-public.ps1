$ErrorActionPreference = "Stop"

$project  = Split-Path -Parent $MyInvocation.MyCommand.Path
$stateDir = Join-Path $env:TEMP "watchlist-public"
New-Item -ItemType Directory -Force -Path $stateDir | Out-Null

$phpPidFile   = Join-Path $stateDir "php.pid"
$ngrokPidFile = Join-Path $stateDir "ngrok.pid"
$phpOut       = Join-Path $stateDir "php.out.log"
$phpErr       = Join-Path $stateDir "php.err.log"
$ngrokOut     = Join-Path $stateDir "ngrok.out.log"
$ngrokErr     = Join-Path $stateDir "ngrok.err.log"
$router       = Join-Path $project "router.php"

function Get-TrackedProcess([string] $pidFile) {
    if (-not (Test-Path -LiteralPath $pidFile)) { return $null }

    $procId = 0
    $raw = (Get-Content -LiteralPath $pidFile -Raw).Trim()
    if (-not [int]::TryParse($raw, [ref] $procId)) { return $null }

    return Get-Process -Id $procId -ErrorAction SilentlyContinue
}

function Test-LocalPort([int] $port) {
    $client = New-Object System.Net.Sockets.TcpClient
    try {
        $client.Connect("127.0.0.1", $port)
        return $true
    } catch {
        return $false
    } finally {
        $client.Dispose()
    }
}

function Get-NgrokTunnel {
    try {
        $tunnels = (Invoke-RestMethod -Uri "http://127.0.0.1:4040/api/tunnels" -TimeoutSec 2).tunnels
        return $tunnels | Where-Object { $_.config.addr -match "8080$" } | Select-Object -First 1
    } catch {
        return $null
    }
}

$phpProc = Get-TrackedProcess $phpPidFile
if ($phpProc -and -not (Test-LocalPort 8080)) {
    Stop-Process -Id $phpProc.Id -Force -ErrorAction SilentlyContinue
    Remove-Item -LiteralPath $phpPidFile -Force -ErrorAction SilentlyContinue
    $phpProc = $null
}

if (-not $phpProc) {
    if (Test-LocalPort 8080) {
        throw "Port 8080 is already in use by another process. Stop it and run this script again."
    }

    $phpExe = Get-ChildItem "C:\laragon\bin\php" -Recurse -Filter php.exe -ErrorAction SilentlyContinue |
        Sort-Object FullName -Descending |
        Select-Object -First 1

    if (-not $phpExe) {
        throw "PHP was not found under C:\laragon\bin\php. Install Laragon PHP first."
    }

    Remove-Item -LiteralPath $phpOut, $phpErr -Force -ErrorAction SilentlyContinue
    $phpProc = Start-Process -FilePath $phpExe.FullName `
        -ArgumentList @("-S", "127.0.0.1:8080", "-t", $project, $router) `
        -WorkingDirectory $project `
        -RedirectStandardOutput $phpOut `
        -RedirectStandardError $phpErr `
        -PassThru -WindowStyle Hidden

    Set-Content -LiteralPath $phpPidFile -Value $phpProc.Id

    for ($i = 0; $i -lt 20; $i++) {
        Start-Sleep -Milliseconds 250
        if (Test-LocalPort 8080) { break }
    }

    if (-not (Test-LocalPort 8080)) {
        throw "The PHP server did not start. See $phpErr"
    }
}

$ngrokProc = Get-TrackedProcess $ngrokPidFile
$tunnel    = Get-NgrokTunnel

if ($ngrokProc -and -not $tunnel) {
    Stop-Process -Id $ngrokProc.Id -Force -ErrorAction SilentlyContinue
    Remove-Item -LiteralPath $ngrokPidFile -Force -ErrorAction SilentlyContinue
    $ngrokProc = $null
}

if (-not $tunnel) {
    $ngrokExe = (Get-Command ngrok -ErrorAction SilentlyContinue).Source
    if (-not $ngrokExe) {
        throw "ngrok was not found. Install it with: winget install ngrok.ngrok"
    }

    Remove-Item -LiteralPath $ngrokOut, $ngrokErr -Force -ErrorAction SilentlyContinue
    $ngrokProc = Start-Process -FilePath $ngrokExe `
        -ArgumentList @("http", "8080", "--log=stdout", "--log-format=json") `
        -RedirectStandardOutput $ngrokOut `
        -RedirectStandardError $ngrokErr `
        -PassThru -WindowStyle Hidden

    Set-Content -LiteralPath $ngrokPidFile -Value $ngrokProc.Id

    for ($i = 0; $i -lt 30; $i++) {
        Start-Sleep -Milliseconds 500
        $tunnel = Get-NgrokTunnel
        if ($tunnel) { break }
    }
}

if (-not $tunnel) {
    throw "ngrok did not open a tunnel. See $ngrokOut and $ngrokErr"
}

Write-Host ""
Write-Host "Watch List is public:"
Write-Host ("  " + $tunnel.public_url + "/login.php")
Write-Host ""
Write-Host "Use your Watch List account, or create a new one from the login page."
Write-Host ""
Write-Host "Local URL: http://localhost:8080/login.php"
Write-Host "Stop it:   powershell -ExecutionPolicy Bypass -File .\stop-public.ps1"
Write-Host ""
