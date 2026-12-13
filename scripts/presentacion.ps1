$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
if (!(Test-Path -LiteralPath .env.presentacion)) {
    function New-Secret {
        $bytes = New-Object byte[] 32
        $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
        try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
        [Convert]::ToBase64String($bytes)
    }
    [IO.File]::WriteAllLines((Join-Path (Get-Location) '.env.presentacion'), @("PRESENTACION_KEY=base64:$(New-Secret)","PRESENTACION_DB=$(New-Secret)"))
}
docker compose --env-file .env.docker up -d language ollama speech narration voice-preview
if ($LASTEXITCODE) {throw 'No se pudieron iniciar los motores locales.'}
$compose = @('compose','--env-file','.env.presentacion','-f','compose.presentacion.yaml')
docker @compose up -d --wait
if ($LASTEXITCODE) {throw 'Revisa que Docker Desktop esté abierto.'}
$id = docker @compose ps -q enlace
$started = docker inspect --format '{{.State.StartedAt}}' $id
for ($i=0; $i -lt 35; $i++) {
    # Windows PowerShell 5 treats normal docker log output on stderr as an error.
    $ErrorActionPreference = 'Continue'
    try { $logs = (docker logs --since $started $id 2>&1 | Out-String) }
    finally { $ErrorActionPreference = 'Stop' }
    $urls = [regex]::Matches($logs,'https://[a-z0-9-]+\.trycloudflare\.com')
    if ($urls.Count) { Write-Output ($urls[$urls.Count-1].Value + '/tucontrol'); return }
    Start-Sleep -Seconds 2
}
throw 'El túnel aún no recibió un enlace. Vuelve a ejecutar este archivo para consultarlo.'
