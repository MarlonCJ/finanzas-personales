@echo off
title Instalador - Finanzas Personales (Windows)
color 0B
echo ============================================================
echo        FINANZAS PERSONALES - ASISTENTE DE INSTALACION
echo ============================================================
echo.

where php >nul 2>nul
if %errorlevel% neq 0 (
    echo [ERROR] No se encontro PHP en tu equipo.
    echo Instala PHP 8.4 desde https://php.new/windows o XAMPP y vuelve a ejecutar este archivo.
    pause
    exit /b 1
)

if not exist ".env" (
    echo [1/4] Creando archivo de configuracion inicial...
    copy ".env.example" ".env" >nul
)

if not exist "vendor\autoload.php" (
    echo [2/4] Instalando dependencias del sistema (Composer)...
    call composer install --no-interaction --prefer-dist
)

if not exist "public\build\manifest.json" (
    echo [3/4] Compilando interfaz grafica (Vite)...
    call npm install
    call npm run build
)

php artisan key:generate --ansi >nul 2>nul
php artisan finance:prepare-portable >nul 2>nul

echo [4/4] Iniciando asistente grafico de instalacion en tu navegador...
echo.
echo   URL: http://127.0.0.1:8000/instalar
echo   (No cierres esta ventana mientras uses la aplicacion)
echo.

start "" "http://127.0.0.1:8000/instalar"
php artisan serve --host=127.0.0.1 --port=8000 --no-reload
