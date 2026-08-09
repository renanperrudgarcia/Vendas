$url = 'http://127.0.0.1:8000'
$browserUrl = 'http://localhost:8000'
$ok = $false

for ($i = 0; $i -lt 180 -and -not $ok; $i++) {
    try {
        Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 2 | Out-Null
        $ok = $true
    } catch {
        Start-Sleep -Milliseconds 1000
    }
}

if ($ok) {
    Start-Process $browserUrl
}
