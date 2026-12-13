param([ValidatePattern('^[a-zA-Z0-9._:-]+$')][string]$Modelo = 'gpt-4.1-mini')
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
& (Join-Path $PSScriptRoot 'docker-configurar.ps1')
$secret = Read-Host 'Clave de OpenAI para el asistente (entrada oculta)' -AsSecureString
$key = [Net.NetworkCredential]::new('', $secret).Password.Trim()
if ($key -notmatch '^[A-Za-z0-9_-]+$') { throw 'La clave está vacía o contiene caracteres inesperados.' }
$check = @{
    model = $Modelo
    messages = @(@{role='user';content='Prueba de conexión. Llama a comprobar.'})
    tools = @(@{type='function';function=@{name='comprobar';strict=$true;parameters=@{type='object';properties=@{};required=@();additionalProperties=$false}}})
    tool_choice = @{type='function';function=@{name='comprobar'}}
    store = $false
} | ConvertTo-Json -Depth 10
try {
    $response = Invoke-RestMethod -Method Post -Uri 'https://api.openai.com/v1/chat/completions' -Headers @{Authorization="Bearer $key"} -ContentType 'application/json' -Body $check -TimeoutSec 30
} catch { throw 'OpenAI no aceptó la prueba. Revisa tu conexión, la clave, el modelo y la cuota disponible.' }
if ($response.choices[0].message.tool_calls[0].function.name -ne 'comprobar') { throw 'El modelo no completó la prueba de herramientas.' }
$path = (Resolve-Path '.env.docker').Path
$lines = @([IO.File]::ReadAllLines($path) | Where-Object {$_ -notmatch '^TUCONTROL_ASSISTANT_(MODE|OPENAI_API_KEY|OPENAI_MODEL)='})
$lines += @('TUCONTROL_ASSISTANT_MODE=openai',"TUCONTROL_ASSISTANT_OPENAI_API_KEY=$key","TUCONTROL_ASSISTANT_OPENAI_MODEL=$Modelo")
$temp = "$path.$([guid]::NewGuid()).tmp"
try {
    [IO.File]::WriteAllLines($temp, [string[]]$lines, [Text.UTF8Encoding]::new($false))
    [IO.File]::Replace($temp,$path,[System.Management.Automation.Language.NullString]::Value)
} finally { if ([IO.File]::Exists($temp)) { [IO.File]::Delete($temp) } }
docker compose --env-file .env.docker up -d --wait --build --no-deps app
if ($LASTEXITCODE -ne 0) { throw 'La conexión con OpenAI funcionó. Revisa Docker y vuelve a iniciar el servicio app.' }
Write-Output 'OpenAI está activo. Abre http://127.0.0.1:8000/asistente'

