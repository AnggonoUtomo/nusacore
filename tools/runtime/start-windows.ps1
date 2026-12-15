param(
    [Parameter(Mandatory=$true)][string]$PhpPath,
    [Parameter(Mandatory=$true)][string]$NodePath
)
$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '../..')).Path
if (!(Test-Path -LiteralPath (Join-Path $projectRoot 'artisan')) -or !(Test-Path -LiteralPath $PhpPath) -or !(Test-Path -LiteralPath $NodePath)) { throw 'Executable atau akar proyek tidak tersedia.' }
# The PHP command holds a per-project OS lock, so repeated starts cannot duplicate workers.
$runtimeArguments = '"{0}" nusacore:runtime --node="{1}"' -f (Join-Path $projectRoot 'artisan'), $NodePath
Start-Process -FilePath $PhpPath -ArgumentList $runtimeArguments -WorkingDirectory $projectRoot -WindowStyle Hidden -RedirectStandardOutput (Join-Path $projectRoot 'storage/logs/runtime-output.log') -RedirectStandardError (Join-Path $projectRoot 'storage/logs/runtime-error.log')
