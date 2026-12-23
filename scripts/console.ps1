<#
  Admin console on Windows (normally via console.cmd in the project folder):
    .\console.cmd help
    .\console.cmd user:create mail@example.com --name="Vor Nach"
  Finds PHP by itself and passes all arguments to console.php.
#>
. (Join-Path $PSScriptRoot 'find-php.ps1')

$php = Find-Php
if (-not $php) {
    [Console]::Error.WriteLine("PHP wurde nicht gefunden. Installieren mit:  winget install PHP.PHP.8.3")
    exit 1
}
$root = Split-Path $PSScriptRoot -Parent
& $php (Join-Path $root 'console.php') @args
exit $LASTEXITCODE
