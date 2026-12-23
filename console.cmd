@echo off
rem Admin console on Windows: finds PHP by itself.  console.cmd help  |  double click = menu
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\console.ps1" %*
if "%~1"=="" pause
