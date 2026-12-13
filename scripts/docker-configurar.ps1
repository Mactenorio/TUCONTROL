$ErrorActionPreference = 'Stop'
$projectPath = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $projectPath '.env.docker'

if (Test-Path -LiteralPath $envFile) {
    Write-Output 'Ya existe .env.docker. Se conservaron los valores locales.'
    return
}

function New-TucontrolSecret {
    $bytes = [byte[]]::new(32)
    $random = [Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $random.GetBytes($bytes)
        [Convert]::ToBase64String($bytes)
    } finally {
        $random.Dispose()
    }
}

$lines = @(
    'TUCONTROL_PORT=8000'
    "TUCONTROL_APP_KEY=base64:$(New-TucontrolSecret)"
    "TUCONTROL_DB_PASSWORD=$(New-TucontrolSecret)"
    "TUCONTROL_DB_ROOT_PASSWORD=$(New-TucontrolSecret)"
    'TUCONTROL_OPENAI_API_KEY='
    'TUCONTROL_ASSISTANT_MODE=local'
    'TUCONTROL_ASSISTANT_OPENAI_API_KEY='
    'TUCONTROL_ASSISTANT_OPENAI_MODEL='
)

$stream = [IO.File]::Open($envFile, [IO.FileMode]::CreateNew)
try {
    $writer = [IO.StreamWriter]::new($stream, [Text.UTF8Encoding]::new($false))
    try {
        foreach ($line in $lines) {
            $writer.WriteLine($line)
        }
    } finally {
        $writer.Dispose()
    }
} finally {
    $stream.Dispose()
}

Write-Output 'Archivo .env.docker listo. Las credenciales son locales.'

