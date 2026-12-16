<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class PackageDistributionCommand extends Command
{
    protected $signature = 'finance:package-dist';

    protected $description = 'Empaqueta una versión limpia organizada por sistema operativo (Windows, macOS, Linux) lista para comprimir y compartir.';

    public function handle(): int
    {
        $distRoot = base_path('distribucion'.DIRECTORY_SEPARATOR.'FinanzasPersonales');
        $systemDir = $distRoot.DIRECTORY_SEPARATOR.'sistema';
        $binDir = $systemDir.DIRECTORY_SEPARATOR.'bin';
        $winDir = $distRoot.DIRECTORY_SEPARATOR.'Windows';
        $macDir = $distRoot.DIRECTORY_SEPARATOR.'macOS';
        $linuxDir = $distRoot.DIRECTORY_SEPARATOR.'Linux';
        $mobileDir = $distRoot.DIRECTORY_SEPARATOR.'Movil (Android y iPhone)';

        if (! file_exists(public_path('build/manifest.json'))) {
            $this->error('Primero ejecuta "npm run build" para compilar los assets antes de empaquetar.');

            return self::FAILURE;
        }

        $this->info('Preparando directorio de distribución limpio por sistema operativo...');

        if (is_dir($distRoot)) {
            @File::deleteDirectory($distRoot);
        }

        File::ensureDirectoryExists($systemDir, 0755, true);
        File::ensureDirectoryExists($binDir, 0755, true);
        File::ensureDirectoryExists($winDir, 0755, true);
        File::ensureDirectoryExists($macDir, 0755, true);
        File::ensureDirectoryExists($linuxDir, 0755, true);
        File::ensureDirectoryExists($mobileDir, 0755, true);

        @unlink($systemDir.DIRECTORY_SEPARATOR.'.env');
        @unlink($systemDir.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'installed.lock');

        // 1. Copiar directorios necesarios (excluyendo .git, node_modules, tests, distribucion, datos privados)
        $directoriesToCopy = [
            'app',
            'config',
            'database',
            'lang',
            'public',
            'resources/views',
            'routes',
            'vendor',
        ];

        foreach ($directoriesToCopy as $relDir) {
            $source = base_path($relDir);
            $target = $systemDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relDir);
            if (is_dir($source)) {
                $this->copyDirectoryClean($source, $target);
                $this->line("  + {$relDir}");
            }
        }

        // 2. Copiar bootstrap limpio
        $bootstrapTarget = $systemDir.DIRECTORY_SEPARATOR.'bootstrap';
        File::ensureDirectoryExists($bootstrapTarget.DIRECTORY_SEPARATOR.'cache', 0755, true);
        File::copy(base_path('bootstrap/app.php'), $bootstrapTarget.DIRECTORY_SEPARATOR.'app.php');
        File::copy(base_path('bootstrap/providers.php'), $bootstrapTarget.DIRECTORY_SEPARATOR.'providers.php');
        file_put_contents($bootstrapTarget.DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR.'.gitignore', "*\n!.gitignore\n");

        // 3. Estructura storage limpia
        $storageSubdirs = [
            'storage/app/private',
            'storage/app/public',
            'storage/app/browser-profile',
            'storage/framework/cache/data',
            'storage/framework/sessions',
            'storage/framework/testing',
            'storage/framework/views',
            'storage/logs',
        ];

        foreach ($storageSubdirs as $sub) {
            File::ensureDirectoryExists($systemDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $sub), 0755, true);
        }

        // 4. Archivos raíz necesarios de Laravel
        File::copy(base_path('artisan'), $systemDir.DIRECTORY_SEPARATOR.'artisan');
        File::copy(base_path('composer.json'), $systemDir.DIRECTORY_SEPARATOR.'composer.json');

        $sqliteInDist = $systemDir.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'database.sqlite';
        if (file_exists($sqliteInDist)) {
            @unlink($sqliteInDist);
        }

        $this->writePortableEnvExample($systemDir.DIRECTORY_SEPARATOR.'.env.example');

        // 5. Scripts internos en sistema/bin/ (Windows con cierre automático del servidor PHP al cerrar la ventana)
        $this->writeWindowsPowerShellRunner($binDir.DIRECTORY_SEPARATOR.'run-windows.ps1');
        $this->writeWindowsVbsLauncher($binDir.DIRECTORY_SEPARATOR.'abrir-windows.vbs');
        $this->writeWindowsUninstaller($binDir.DIRECTORY_SEPARATOR.'desinstalar-windows.bat');

        // 6. Carpeta Windows/: SOLO 2 íconos limpios (Instalar/Abrir y Desinstalar)
        if (PHP_OS_FAMILY === 'Windows') {
            $this->createWindowsFolderShortcuts($winDir, $systemDir, $binDir);
        }

        // 7. Carpeta macOS/: SOLO 2 archivos (Instalar/Abrir y Desinstalar)
        $this->writeMacLauncher($macDir.DIRECTORY_SEPARATOR.'Instalar-o-Abrir.command');
        $this->writeUnixUninstaller($macDir.DIRECTORY_SEPARATOR.'Desinstalar.command');

        // 8. Carpeta Linux/: SOLO 2 archivos (Instalar/Abrir y Desinstalar)
        $this->writeLinuxLauncher($linuxDir.DIRECTORY_SEPARATOR.'instalar-o-abrir.sh');
        $this->writeUnixUninstaller($linuxDir.DIRECTORY_SEPARATOR.'desinstalar.sh');

        // 8.5 Carpeta Movil (Android y iPhone)/: APK Android (si fue compilado) + Guia visual
        $apkSource = base_path('instaladores/android/FinanzasPersonales.apk');
        if (file_exists($apkSource)) {
            File::copy($apkSource, $mobileDir.DIRECTORY_SEPARATOR.'FinanzasPersonales.apk');
            $this->line('  + Movil (Android y iPhone)/FinanzasPersonales.apk');
        }
        $this->writeMobileGuideHtml($mobileDir.DIRECTORY_SEPARATOR.'Instalar-en-Android-o-iPhone.html');

        // 9. Guía rápida en raíz
        $this->writeReadme($distRoot.DIRECTORY_SEPARATOR.'LEEME.txt');

        $this->newLine();
        $this->info('¡Paquete organizado por sistema operativo listo para comprimir y compartir!');
        $this->line("Ubicación: {$distRoot}");

        return self::SUCCESS;
    }

    private function copyDirectoryClean(string $source, string $target): void
    {
        File::ensureDirectoryExists($target, 0755, true);

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        /** @var SplFileInfo $item */
        foreach ($iterator as $item) {
            $relPath = substr($item->getPathname(), strlen($source) + 1);
            $destPath = $target.DIRECTORY_SEPARATOR.$relPath;

            if ($item->isDir()) {
                if (! is_dir($destPath)) {
                    mkdir($destPath, 0755, true);
                }
            } else {
                copy($item->getPathname(), $destPath);
            }
        }
    }

    private function writePortableEnvExample(string $path): void
    {
        $content = <<<'ENV'
APP_NAME="Finanzas Personales"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000

APP_LOCALE=es
APP_FALLBACK_LOCALE=es

LOG_CHANNEL=single
LOG_LEVEL=error

DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite

SESSION_DRIVER=file
SESSION_LIFETIME=120
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
ENV;
        file_put_contents($path, $content."\n");
    }

    /**
     * Supervisor silencioso en Windows:
     * - Arranca PHP oculto en puerto libre (8000)
     * - Abre la ventana independiente con perfil aislado (--user-data-dir)
     * - Espera a que el usuario cierre la ventana
     * - Detiene inmediatamente el proceso PHP para no dejar procesos en memoria
     */
    private function writeWindowsPowerShellRunner(string $path): void
    {
        $ps = <<<'PS'
$ErrorActionPreference = 'SilentlyContinue'
$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$SystemDir = Split-Path -Parent $ScriptDir
$PublicDir = Join-Path $SystemDir 'public'
$ServerRouter = Join-Path $SystemDir 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
$ProfileDir = Join-Path $SystemDir 'storage\app\browser-profile'

# Verificar PHP disponible
$PhpCmd = Get-Command php -ErrorAction SilentlyContinue
if (-not $PhpCmd) {
    Add-Type -AssemblyName System.Windows.Forms
    [System.Windows.Forms.MessageBox]::Show(
        "No se encontro PHP en este equipo.`nDescargalo en https://php.new/windows y vuelve a abrir la aplicacion.",
        "Finanzas Personales",
        [System.Windows.Forms.MessageBoxButtons]::OK,
        [System.Windows.Forms.MessageBoxIcon]::Warning
    ) | Out-Null
    exit 1
}

# Preparar .env y APP_KEY si es la primera vez
$EnvPath = Join-Path $SystemDir '.env'
if (-not (Test-Path $EnvPath)) {
    Copy-Item (Join-Path $SystemDir '.env.example') $EnvPath -Force
    Start-Process -FilePath $PhpCmd.Source -ArgumentList 'artisan','key:generate','--force' -WorkingDirectory $SystemDir -WindowStyle Hidden -Wait
}

# Determinar ruta y tamaño inicial
$LockFile = Join-Path $SystemDir 'storage\app\installed.lock'
if (Test-Path $LockFile) {
    $TargetUrl = 'http://127.0.0.1:8000/'
    $WinSize = '1280,820'
} else {
    $TargetUrl = 'http://127.0.0.1:8000/instalar'
    $WinSize = '980,660'
}

# Detener cualquier instancia previa en puerto 8000 para evitar conflictos
$Existing = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
if ($Existing) {
    $Existing | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
    Start-Sleep -Milliseconds 300
}

# Arrancar servidor PHP local oculto (escucha en red local para permitir acceso desde Android/iPhone)
$PhpProc = Start-Process -FilePath $PhpCmd.Source `
    -ArgumentList '-S','0.0.0.0:8000',$ServerRouter `
    -WorkingDirectory $PublicDir `
    -WindowStyle Hidden `
    -PassThru

try {
    # Esperar hasta que el puerto 8000 responda (max 5s)
    for ($i = 0; $i -lt 25; $i++) {
        Start-Sleep -Milliseconds 200
        $listen = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
        if ($listen) { break }
    }

    if (-not (Test-Path $ProfileDir)) {
        New-Item -ItemType Directory -Path $ProfileDir -Force | Out-Null
    }

    $BrowserExe = @(
        "$env:ProgramFiles(x86)\Microsoft\Edge\Application\msedge.exe",
        "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe",
        "$env:ProgramFiles\Google\Chrome\Application\chrome.exe",
        "$env:ProgramFiles(x86)\Google\Chrome\Application\chrome.exe"
    ) | Where-Object { Test-Path $_ } | Select-Object -First 1

    if ($BrowserExe) {
        $BrowserArgs = @(
            "--app=$TargetUrl",
            "--window-size=$WinSize",
            "--user-data-dir=$ProfileDir",
            "--no-first-run",
            "--no-default-browser-check"
        )
        $BrowserProc = Start-Process -FilePath $BrowserExe -ArgumentList $BrowserArgs -PassThru
        # Esperar exactamente hasta que el usuario cierre la ventana del aplicativo
        $BrowserProc.WaitForExit()
    } else {
        Start-Process $TargetUrl
        Start-Sleep -Seconds 60
    }
} finally {
    # Cerrar el servidor PHP inmediatamente al cerrar el aplicativo (0 procesos en memoria)
    if ($PhpProc -and -not $PhpProc.HasExited) {
        Stop-Process -Id $PhpProc.Id -Force -ErrorAction SilentlyContinue
    }
    $Leftover = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
    if ($Leftover) {
        $Leftover | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
    }
}
PS;
        file_put_contents($path, str_replace("\n", "\r\n", $ps)."\r\n");
    }

    private function writeWindowsVbsLauncher(string $path): void
    {
        $vbs = <<<'VBS'
Set fso = CreateObject("Scripting.FileSystemObject")
Set shell = CreateObject("WScript.Shell")
scriptDir = fso.GetParentFolderName(WScript.ScriptFullName)
psScript = fso.BuildPath(scriptDir, "run-windows.ps1")
cmd = "powershell.exe -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File """ & psScript & """"
shell.Run cmd, 0, False
VBS;
        file_put_contents($path, str_replace("\n", "\r\n", $vbs)."\r\n");
    }

    private function writeWindowsUninstaller(string $path): void
    {
        $bat = <<<'BAT'
@echo off
title Desinstalar - Finanzas Personales
color 0C
echo ============================================================
echo        DESINSTALAR FINANZAS PERSONALES (WINDOWS)
echo ============================================================
echo.
set /p "CONFIRM=¿Seguro que deseas desinstalar Finanzas Personales de este equipo? (S/N): "
if /i not "%CONFIRM%"=="S" (
    echo Desinstalacion cancelada.
    pause
    exit /b 0
)

echo.
echo [1/3] Deteniendo servidor local si esta activo...
powershell -NoProfile -Command "$c = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue; if ($c) { $c | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue } }"

echo [2/3] Eliminando acceso directo del Escritorio y entrada del Panel de Control...
powershell -NoProfile -Command "$lnk = Join-Path ([Environment]::GetFolderPath('Desktop')) 'Finanzas Personales.lnk'; if (Test-Path $lnk) { Remove-Item $lnk -Force }; $reg = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Uninstall\FinanzasPersonales'; if (Test-Path $reg) { Remove-Item $reg -Recurse -Force }"

echo [3/3] Limpiando configuracion local...
if exist "%~dp0..\storage\app\installed.lock" del /f /q "%~dp0..\storage\app\installed.lock" >nul 2>&1
if exist "%~dp0..\.env" del /f /q "%~dp0..\.env" >nul 2>&1

echo.
echo ============================================================
echo   Desinstalacion completada satisfactoriamente.
echo   Tus archivos de datos personales se conservaron seguros.
echo   Ya puedes eliminar la carpeta FinanzasPersonales si deseas.
echo ============================================================
echo.
pause
BAT;
        file_put_contents($path, str_replace("\n", "\r\n", $bat)."\r\n");
    }

    private function createWindowsFolderShortcuts(string $winDir, string $systemDir, string $binDir): void
    {
        $appIcon = str_replace("'", "''", $systemDir.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'icons'.DIRECTORY_SEPARATOR.'app.ico');
        $uninstallIcon = str_replace("'", "''", $systemDir.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'icons'.DIRECTORY_SEPARATOR.'uninstall.ico');
        $winEsc = str_replace("'", "''", $winDir);
        $binEsc = str_replace("'", "''", $binDir);
        $vbsEsc = str_replace("'", "''", $binDir.DIRECTORY_SEPARATOR.'abrir-windows.vbs');
        $uninstallerEsc = str_replace("'", "''", $binDir.DIRECTORY_SEPARATOR.'desinstalar-windows.bat');

        $ps = <<<PS
\$Wsh = New-Object -ComObject WScript.Shell
\$s1 = \$Wsh.CreateShortcut('{$winEsc}\\Instalar o Abrir Finanzas Personales.lnk')
\$s1.TargetPath = '{$vbsEsc}'
\$s1.WorkingDirectory = '{$binEsc}'
\$s1.IconLocation = '{$appIcon},0'
\$s1.Description = 'Instalar o abrir Finanzas Personales'
\$s1.Save()

\$s2 = \$Wsh.CreateShortcut('{$winEsc}\\Desinstalar Finanzas Personales.lnk')
\$s2.TargetPath = '{$uninstallerEsc}'
\$s2.WorkingDirectory = '{$binEsc}'
\$s2.IconLocation = '{$uninstallIcon},0'
\$s2.Description = 'Desinstalar Finanzas Personales'
\$s2.Save()
PS;
        $encoded = base64_encode(mb_convert_encoding($ps, 'UTF-16LE', 'UTF-8'));
        shell_exec("powershell -NoProfile -EncodedCommand {$encoded}");
    }

    private function writeMacLauncher(string $path): void
    {
        $sh = <<<'SH'
#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SYS_DIR="$ROOT_DIR/sistema"
PROFILE_DIR="$SYS_DIR/storage/app/browser-profile"

if ! command -v php >/dev/null 2>&1; then
    echo "[AVISO] No se encontro PHP. Instala PHP 8.4+ y vuelve a intentar."
    exit 1
fi

cd "$SYS_DIR"
if [ ! -f ".env" ]; then
    cp .env.example .env
    php artisan key:generate --force >/dev/null 2>&1 || true
fi

if [ -f "storage/app/installed.lock" ]; then
    TARGET_URL="http://127.0.0.1:8000/"
    WIN_SIZE="1280,820"
else
    TARGET_URL="http://127.0.0.1:8000/instalar"
    WIN_SIZE="980,660"
fi

(cd "$SYS_DIR/public" && php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php >/dev/null 2>&1) &
SERVER_PID=$!
trap 'kill $SERVER_PID 2>/dev/null || true' EXIT

sleep 2
mkdir -p "$PROFILE_DIR"

if [ -d "/Applications/Google Chrome.app" ]; then
    open -W -na "Google Chrome" --args --app="$TARGET_URL" --window-size="$WIN_SIZE" --user-data-dir="$PROFILE_DIR" --no-first-run
elif [ -d "/Applications/Microsoft Edge.app" ]; then
    open -W -na "Microsoft Edge" --args --app="$TARGET_URL" --window-size="$WIN_SIZE" --user-data-dir="$PROFILE_DIR" --no-first-run
else
    open "$TARGET_URL"
    wait $SERVER_PID
fi
SH;
        file_put_contents($path, $sh."\n");
    }

    private function writeLinuxLauncher(string $path): void
    {
        $sh = <<<'SH'
#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SYS_DIR="$ROOT_DIR/sistema"
PROFILE_DIR="$SYS_DIR/storage/app/browser-profile"

if ! command -v php >/dev/null 2>&1; then
    echo "[AVISO] No se encontro PHP. Instala PHP 8.4+ y vuelve a intentar."
    exit 1
fi

cd "$SYS_DIR"
if [ ! -f ".env" ]; then
    cp .env.example .env
    php artisan key:generate --force >/dev/null 2>&1 || true
fi

if [ -f "storage/app/installed.lock" ]; then
    TARGET_URL="http://127.0.0.1:8000/"
    WIN_SIZE="1280,820"
else
    TARGET_URL="http://127.0.0.1:8000/instalar"
    WIN_SIZE="980,660"
fi

(cd "$SYS_DIR/public" && php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php >/dev/null 2>&1) &
SERVER_PID=$!
trap 'kill $SERVER_PID 2>/dev/null || true' EXIT

sleep 2
mkdir -p "$PROFILE_DIR"

if command -v google-chrome >/dev/null 2>&1; then
    google-chrome --app="$TARGET_URL" --window-size="$WIN_SIZE" --user-data-dir="$PROFILE_DIR" --no-first-run
elif command -v chromium >/dev/null 2>&1; then
    chromium --app="$TARGET_URL" --window-size="$WIN_SIZE" --user-data-dir="$PROFILE_DIR" --no-first-run
elif command -v microsoft-edge >/dev/null 2>&1; then
    microsoft-edge --app="$TARGET_URL" --window-size="$WIN_SIZE" --user-data-dir="$PROFILE_DIR" --no-first-run
else
    xdg-open "$TARGET_URL" >/dev/null 2>&1 || true
    wait $SERVER_PID
fi
SH;
        file_put_contents($path, $sh."\n");
    }

    private function writeUnixUninstaller(string $path): void
    {
        $sh = <<<'SH'
#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

echo "============================================================"
echo "             DESINSTALAR FINANZAS PERSONALES"
echo "============================================================"
read -r -p "¿Seguro que deseas desinstalar Finanzas Personales? (s/N): " CONFIRM
if [[ ! "$CONFIRM" =~ ^[sS]$ ]]; then
    echo "Desinstalacion cancelada."
    exit 0
fi

echo "[1/3] Deteniendo servidor local (si esta activo)..."
if command -v lsof >/dev/null 2>&1; then
    lsof -ti tcp:8000 | xargs kill -9 2>/dev/null || true
fi

echo "[2/3] Eliminando acceso directo del Escritorio..."
rm -f "$HOME/Desktop/Finanzas Personales.command" "$HOME/Desktop/FinanzasPersonales.desktop" 2>/dev/null || true

echo "[3/3] Limpiando configuracion local..."
rm -f "$ROOT_DIR/sistema/storage/app/installed.lock" "$ROOT_DIR/sistema/.env" 2>/dev/null || true

echo ""
echo "Desinstalacion completada satisfactoriamente."
SH;
        file_put_contents($path, $sh."\n");
    }

    private function writeMobileGuideHtml(string $path): void
    {
        $html = <<<'HTML'
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalar en Android o iPhone — Finanzas Personales</title>
    <style>
        * { box-sizing: border-box; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; }
        body { margin: 0; background: #0f172a; color: #0f172a; padding: 28px 16px; }
        .card { max-width: 820px; margin: 0 auto; background: #ffffff; border-radius: 20px; padding: 32px; box-shadow: 0 25px 50px -12px rgba(0,0,0,.45); }
        .badge { display: inline-block; background: #ccfbf1; color: #0f766e; font-size: 12px; font-weight: 700; padding: 4px 12px; border-radius: 999px; }
        h1 { margin: 12px 0 8px; font-size: 24px; }
        p.lead { margin: 0 0 24px; color: #475569; font-size: 14px; line-height: 1.6; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 16px; }
        .box { border: 1px solid #e2e8f0; background: #f8fafc; border-radius: 14px; padding: 20px; }
        .box h2 { margin: 0 0 10px; font-size: 16px; color: #0f172a; }
        ol { margin: 0; padding-left: 20px; color: #334155; font-size: 13.5px; line-height: 1.7; }
        .sync { margin-top: 20px; border: 1px solid #99f6e4; background: #f0fdfa; border-radius: 14px; padding: 18px 20px; font-size: 13.5px; color: #115e59; line-height: 1.6; }
        .sync strong { color: #0f172a; }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">Android · iPhone (iOS)</span>
        <h1>Instala Finanzas Personales en tu celular</h1>
        <p class="lead">
            Puedes instalar la aplicación en tu celular Android o iPhone como una app nativa y mantener tus movimientos sincronizados con tu PC usando Google Drive.
        </p>

        <div class="grid">
            <div class="box">
                <h2>1. En Android (Chrome / Edge)</h2>
                <ol>
                    <li>Abre Finanzas Personales en tu PC y ve al menú <strong>Google / Backups</strong>.</li>
                    <li>En la sección <strong>Instalar y usar en Android o iPhone</strong> verás el enlace de tu red Wi-Fi (ej. <code>http://192.168.x.x:8000</code>).</li>
                    <li>Abre ese enlace en Chrome desde tu celular (conectado al mismo Wi-Fi) e inicia sesión.</li>
                    <li>Toca el menú <strong>⋮</strong> (arriba a la derecha) y pulsa <strong>Instalar aplicación</strong>.</li>
                </ol>
            </div>

            <div class="box">
                <h2>2. En iPhone / iPad (Safari)</h2>
                <ol>
                    <li>Abre Finanzas Personales en tu PC y copia el enlace de la sección <strong>Instalar y usar en Android o iPhone</strong> en <strong>Google / Backups</strong>.</li>
                    <li>Abre <strong>Safari</strong> en tu iPhone (en el mismo Wi-Fi) y entra a ese enlace.</li>
                    <li>Toca el botón <strong>Compartir</strong> (cuadro con flecha hacia arriba).</li>
                    <li>Elige <strong>Agregar a inicio</strong> y pulsa <strong>Agregar</strong>.</li>
                </ol>
            </div>
        </div>

        <div class="sync">
            <strong>Sincronización automática entre PC y celular con Google Drive:</strong><br>
            Conecta tu cuenta de Google en <strong>Google / Backups</strong> y mantén activa la opción <em>Alerta al iniciar sesión</em>. Cada vez que inicies sesión en tu PC o celular, el sistema te mostrará el aviso <strong>"Actualiza tu base de datos"</strong> para traer tus últimos movimientos desde Google Drive en un clic.
        </div>
    </div>
</body>
</html>
HTML;
        file_put_contents($path, $html."\n");
    }

    private function writeReadme(string $path): void
    {
        $txt = <<<'TXT'
============================================================
         FINANZAS PERSONALES — GUIA RAPIDA DE USO
============================================================

Abre la carpeta correspondiente a tu dispositivo:

  - Windows/                   -> Doble clic en "Instalar o Abrir Finanzas Personales"
  - macOS/                     -> Ejecuta "Instalar-o-Abrir.command"
  - Linux/                     -> Ejecuta "./instalar-o-abrir.sh"
  - Movil (Android y iPhone)/  -> Abre "Instalar-en-Android-o-iPhone.html"

Al cerrar la ventana de la aplicacion en PC, el servidor local
se detiene automaticamente sin dejar procesos consumiendo memoria.

Sincronizacion entre PC y celular:
  - Desde el menu "Google / Backups" conecta tu cuenta de Google Drive.
  - Al iniciar sesion en cualquier dispositivo veras el aviso
    "Actualiza tu base de datos" para sincronizar tus cambios.

Para desinstalar:
  - Usa el icono "Desinstalar Finanzas Personales" de tu carpeta,
  - En Windows tambien puedes desinstalar desde Panel de control ->
    Programas y caracteristicas,
  - O desde el menu Configuracion dentro del aplicativo.
TXT;
        file_put_contents($path, str_replace("\n", "\r\n", $txt)."\r\n");
    }
}
