<#
  Local development server. Normally used via start.vbs / stop.vbs (double click, no window).

  Terminal:  .\scripts\dev-server.ps1 start|stop [-Quiet]
  -Quiet     no browser and no pop-ups, messages go to the terminal

  The server is recognised by the absolute path of this project's router.php in its command line,
  so other PHP servers (e.g. a second project on port 8000) are never touched.

  Saved with UTF-8 BOM: Windows PowerShell 5.1 would misread the umlauts otherwise.
#>
param(
    [Parameter(Mandatory)][ValidateSet('start', 'stop')][string]$Action,
    [switch]$Quiet
)

$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'find-php.ps1')

$Title     = Split-Path (Split-Path $PSScriptRoot -Parent) -Leaf   # project folder name
$FirstPort = 8000
$LastPort  = 8020
$Root      = Split-Path $PSScriptRoot -Parent
$Public    = Join-Path $Root 'public'
$Router    = Join-Path $Root 'router.php'
$DataDir   = Join-Path $Root 'data'
$Log       = Join-Path $DataDir 'server.log'
$Note      = $null   # shown at the very end, after the lock is released

# ---------- messages ----------

function Show-Failure([string]$Text) {
    if ($Quiet) {
        [Console]::Error.WriteLine($Text)
        exit 1
    }
    Add-Type -AssemblyName System.Windows.Forms
    # hidden process: without a topmost owner the dialog could open behind other windows
    $owner = New-Object System.Windows.Forms.Form -Property @{ TopMost = $true }
    [void][System.Windows.Forms.MessageBox]::Show($owner, $Text, $Title, 'OK', 'Error')
    $owner.Dispose()
    exit 1
}

function Show-Note([string]$Text) {
    if ($Quiet) {
        Write-Output $Text
        return
    }
    Add-Type -AssemblyName System.Windows.Forms, System.Drawing
    $icon = New-Object System.Windows.Forms.NotifyIcon -Property @{
        Icon    = [System.Drawing.SystemIcons]::Information
        Visible = $true
    }
    $icon.ShowBalloonTip(3000, $Title, $Text, 'Info')
    Start-Sleep -Seconds 4
    $icon.Dispose()
}

# ---------- helpers ----------

function Get-Servers {
    @(Get-CimInstance Win32_Process -Filter "Name = 'php.exe'" | Where-Object {
        $_.CommandLine -and $_.CommandLine.IndexOf($Router, [StringComparison]::OrdinalIgnoreCase) -ge 0
    })
}

function Get-ServerPort($Server) {
    if ($Server.CommandLine -match '-S\s+"?[^\s:"]+:(\d+)') { return [int]$Matches[1] }
    return $FirstPort
}

function Test-PortBusy([int]$Port) {
    [bool](Get-NetTCPConnection -State Listen -LocalPort $Port -ErrorAction SilentlyContinue)
}

function Test-ServerReady([int]$Port) {
    try {
        # this constructor tries IPv6 and IPv4: PHP often listens on [::1] only
        (New-Object System.Net.Sockets.TcpClient('localhost', $Port)).Close()
        return $true
    } catch {
        return $false
    }
}

function Open-Site([int]$Port) {
    $url = "http://localhost:$Port/"
    if ($Quiet) {
        Write-Output "Server läuft: $url"
    } else {
        Start-Process $url
    }
}

# ---------- actions ----------

function Start-DevServer {
    $running = Get-Servers | Select-Object -First 1
    if ($running) {
        Open-Site (Get-ServerPort $running)
        return
    }

    $php = Find-Php
    if (-not $php) {
        Show-Failure "PHP wurde nicht gefunden.`n`nInstallieren mit:`nwinget install PHP.PHP.8.3"
    }

    $modules = & $php -m
    $missing = @('pdo_sqlite', 'gd') | Where-Object { $modules -notcontains $_ }
    if ($missing) {
        Show-Failure "Diese PHP-Erweiterungen fehlen: $($missing -join ', ')`n`nBitte in der php.ini aktivieren."
    }

    # first start: app/config.php with random secrets
    & $php (Join-Path $Root 'console.php') config:init --quiet
    if ($LASTEXITCODE -ne 0) {
        Show-Failure "app/config.php konnte nicht angelegt werden."
    }
    New-Item -ItemType Directory -Force -Path $DataDir | Out-Null

    $port = $FirstPort..$LastPort | Where-Object { -not (Test-PortBusy $_) } | Select-Object -First 1
    if (-not $port) {
        Show-Failure "Die Ports $FirstPort bis $LastPort sind alle belegt."
    }

    $process = Start-Process -FilePath $php -WorkingDirectory $Root -WindowStyle Hidden -PassThru `
        -ArgumentList @('-S', "localhost:$port", '-t', "`"$Public`"", "`"$Router`"") `
        -RedirectStandardError $Log -RedirectStandardOutput (Join-Path $DataDir 'server.out.log')

    $deadline = (Get-Date).AddSeconds(10)
    while (-not (Test-ServerReady $port)) {
        if ($process.HasExited -or (Get-Date) -gt $deadline) {
            $details = (Get-Content $Log -Tail 8 -ErrorAction SilentlyContinue) -join "`n"
            if (-not $process.HasExited) { Stop-Process -Id $process.Id -Force }
            Show-Failure "Der Server konnte nicht gestartet werden.`n`n$details"
        }
        Start-Sleep -Milliseconds 150
    }

    Open-Site $port
    if ($port -ne $FirstPort) {
        $script:Note = "Port $FirstPort ist belegt, der Server läuft auf Port $port."
    }
}

function Stop-DevServer {
    $servers = @(Get-Servers)   # @(): a single result would otherwise lose .Count in PowerShell 5.1
    if ($servers.Count -eq 0) {
        $script:Note = 'Der Server läuft gerade nicht.'
        return
    }
    foreach ($server in $servers) {
        Stop-Process -Id $server.ProcessId -Force -ErrorAction SilentlyContinue
    }
    $script:Note = 'Server gestoppt.'
}

# ---------- main ----------

# One action at a time. A second "start" (double click) simply ends, "stop" waits for a running start.
# The lock name comes from the project path, so several projects made from this scaffold don't block each other.
$sha = [System.Security.Cryptography.SHA1]::Create()
$lockId = [BitConverter]::ToString($sha.ComputeHash([Text.Encoding]::UTF8.GetBytes($Root.ToLowerInvariant()))).Replace('-', '').Substring(0, 16)
$lock = New-Object System.Threading.Mutex($false, "Local\DevServer-$lockId")
$timeout = if ($Action -eq 'start') { 0 } else { 15000 }
try {
    $acquired = $lock.WaitOne($timeout)
} catch [System.Threading.AbandonedMutexException] {
    $acquired = $true   # the previous run was killed, the lock is ours now
}
if (-not $acquired) { exit 0 }

try {
    if ($Action -eq 'start') { Start-DevServer } else { Stop-DevServer }
} catch {
    Show-Failure "Unerwarteter Fehler:`n`n$($_.Exception.Message)"
} finally {
    $lock.ReleaseMutex()
}

if ($Note) { Show-Note $Note }
