$stateDir = Join-Path $env:TEMP "watchlist-public"

foreach ($name in @("ngrok", "php")) {
    $pidFile = Join-Path $stateDir ("$name.pid")
    if (-not (Test-Path -LiteralPath $pidFile)) { continue }

    $procId = 0
    $raw = (Get-Content -LiteralPath $pidFile -Raw).Trim()
    if ([int]::TryParse($raw, [ref] $procId)) {
        Stop-Process -Id $procId -Force -ErrorAction SilentlyContinue
    }

    Remove-Item -LiteralPath $pidFile -Force -ErrorAction SilentlyContinue
}

Write-Host "Public tunnel stopped."
