param(
    [string]$PhpPath = (Get-Command php -ErrorAction Stop).Source,
    [string]$NodePath = (Get-Command node -ErrorAction Stop).Source,
    [switch]$Uninstall
)
$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '../..')).Path
$sha = [System.Security.Cryptography.SHA256]::Create()
$identity = [BitConverter]::ToString($sha.ComputeHash([Text.Encoding]::UTF8.GetBytes($projectRoot.ToLowerInvariant()))).Replace('-', '').Substring(0, 12)
$entryName = 'NusaCore-' + $identity
$registryPath = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Run'
if ($Uninstall) {
    Remove-ItemProperty -LiteralPath $registryPath -Name $entryName -ErrorAction SilentlyContinue
    Write-Output 'Autostart aplikasi ini dilepas. Gunakan nusacore:runtime --stop untuk menghentikan runtime aktif.'
    exit 0
}
if (!(Test-Path -LiteralPath $PhpPath) -or !(Test-Path -LiteralPath $NodePath)) { throw 'Executable PHP/Node tidak ditemukan.' }
$starter = Join-Path $PSScriptRoot 'start-windows.ps1'
$powershellExe = (Get-Command powershell.exe -ErrorAction Stop).Source
$command = '"' + $powershellExe + '" -NoProfile -ExecutionPolicy RemoteSigned -WindowStyle Hidden -File "' + $starter + '" -PhpPath "' + $PhpPath + '" -NodePath "' + $NodePath + '"'
New-Item -Path $registryPath -Force | Out-Null
Set-ItemProperty -LiteralPath $registryPath -Name $entryName -Value $command
$privateRoot = Join-Path $projectRoot 'storage/app/private'
@{ project = $projectRoot; mechanism = 'HKCU Run'; entry = $entryName; trigger = 'current-user-logon'; installed_at = [DateTimeOffset]::UtcNow.ToUnixTimeSeconds() } | ConvertTo-Json | Set-Content -LiteralPath (Join-Path $privateRoot 'runtime-autostart.json') -Encoding utf8
& $starter -PhpPath $PhpPath -NodePath $NodePath
Write-Output ('Autostart dipasang untuk login Windows pengguna ini: ' + $entryName)
