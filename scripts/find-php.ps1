<#
  Find-Php: path of php.exe (PATH or WinGet installation), $null if missing.
  Used by dev-server.ps1 and console.ps1 (dot-sourced). Saved with UTF-8 BOM for Windows PowerShell 5.1.
#>
function Find-Php {
    # Explorer can hold an outdated PATH right after PHP was installed
    $env:Path = @(
        [Environment]::GetEnvironmentVariable('Path', 'User'),
        [Environment]::GetEnvironmentVariable('Path', 'Machine'),
        $env:Path
    ) -join ';'

    $command = Get-Command php.exe -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($command) { return $command.Source }

    $winget = Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP.*\php.exe" -ErrorAction SilentlyContinue |
        Sort-Object FullName -Descending | Select-Object -First 1
    if ($winget) { return $winget.FullName }
    return $null
}
