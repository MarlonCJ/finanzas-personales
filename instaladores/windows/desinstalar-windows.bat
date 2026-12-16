@echo off
setlocal
title Desinstalar - Finanzas Personales (Windows)
color 0C
cd /d "%~dp0..\.."

echo ============================================================
echo        DESINSTALAR FINANZAS PERSONALES (WINDOWS)
echo ============================================================
echo.
set /p "CONFIRM=Seguro que deseas desinstalar Finanzas Personales de este equipo? (S/N): "
if /i "%CONFIRM%"=="S" goto do_uninstall
echo.
echo Desinstalacion cancelada.
pause
exit /b 0

:do_uninstall
echo.
echo [1/3] Deteniendo servidor local si esta activo...
powershell -NoProfile -Command "$c = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue; if ($c) { $c | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue } }"

echo [2/3] Eliminando acceso directo del Escritorio y registro de Windows...
powershell -NoProfile -Command "$lnk = Join-Path ([Environment]::GetFolderPath('Desktop')) 'Finanzas Personales.lnk'; if (Test-Path $lnk) { Remove-Item $lnk -Force }; $reg = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Uninstall\FinanzasPersonales'; if (Test-Path $reg) { Remove-Item $reg -Recurse -Force }"

echo [3/3] Limpiando configuracion local...
if exist "storage\app\installed.lock" del /f /q "storage\app\installed.lock" >nul 2>&1
if exist ".env" del /f /q ".env" >nul 2>&1

echo.
echo ============================================================
echo   Desinstalacion completada satisfactoriamente.
echo   Tus archivos de datos personales se conservaron seguros.
echo ============================================================
echo.
pause
exit /b 0
