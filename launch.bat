@echo off
setlocal
cd /d "%~dp0"

powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\launch.ps1" %*
set "EXIT_CODE=%ERRORLEVEL%"

if not "%EXIT_CODE%"=="0" (
    echo.
    echo [Josip Gaming] Launcher exited with code %EXIT_CODE%.
    echo %CMDCMDLINE% | find /i "/c" >nul 2>&1
    if not errorlevel 1 pause
)

exit /b %EXIT_CODE%
