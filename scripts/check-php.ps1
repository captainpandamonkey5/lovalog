$ErrorActionPreference = 'Stop'

$php = Get-Command php -ErrorAction SilentlyContinue
if (-not $php) {
    throw 'PHP CLI was not found. Install PHP or add the XAMPP PHP folder to PATH.'
}

$root = Split-Path -Parent $PSScriptRoot
$files = Get-ChildItem -LiteralPath $root -Filter '*.php' -File -Recurse
if (-not $files) {
    throw 'No PHP files were found.'
}

$failed = $false
foreach ($file in $files) {
    & $php.Source -l $file.FullName
    if ($LASTEXITCODE -ne 0) { $failed = $true }
}

if ($failed) { exit 1 }
Write-Output "PHP syntax check passed for $($files.Count) files."
