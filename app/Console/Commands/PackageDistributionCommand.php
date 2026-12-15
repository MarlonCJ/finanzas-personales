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

    protected $description = 'Empaqueta una versión limpia y lista para comprimir y compartir en distribucion/FinanzasPersonales.';

    public function handle(): int
    {
        $distRoot = base_path('distribucion'.DIRECTORY_SEPARATOR.'FinanzasPersonales');
        $systemDir = $distRoot.DIRECTORY_SEPARATOR.'sistema';

        if (! file_exists(public_path('build/manifest.json'))) {
            $this->error('Primero ejecuta "npm run build" para compilar los assets antes de empaquetar.');

            return self::FAILURE;
        }

        $this->info('Preparando directorio de distribución limpio...');

        if (is_dir($distRoot)) {
            File::deleteDirectory($distRoot);
        }

        File::makeDirectory($systemDir, 0755, true);

        // 1. Copiar directorios necesarios (excluyendo .git, node_modules, tests, distribucion, datos privados)
        $directoriesToCopy = [
            'app',
            'config',
            'database',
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

        // 2. Copiar bootstrap limpio (sin cachés locales)
        $bootstrapTarget = $systemDir.DIRECTORY_SEPARATOR.'bootstrap';
        File::makeDirectory($bootstrapTarget.DIRECTORY_SEPARATOR.'cache', 0755, true);
        File::copy(base_path('bootstrap/app.php'), $bootstrapTarget.DIRECTORY_SEPARATOR.'app.php');
        File::copy(base_path('bootstrap/providers.php'), $bootstrapTarget.DIRECTORY_SEPARATOR.'providers.php');
        file_put_contents($bootstrapTarget.DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR.'.gitignore', "*\n!.gitignore\n");

        // 3. Crear estructura storage limpia (sin logs ni archivos privados del desarrollador)
        $storageSubdirs = [
            'storage/app/private',
            'storage/app/public',
            'storage/framework/cache/data',
            'storage/framework/sessions',
            'storage/framework/testing',
            'storage/framework/views',
            'storage/logs',
        ];

        foreach ($storageSubdirs as $sub) {
            File::makeDirectory($systemDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $sub), 0755, true);
        }

        // 4. Copiar archivos raíz necesarios
        File::copy(base_path('artisan'), $systemDir.DIRECTORY_SEPARATOR.'artisan');
        File::copy(base_path('composer.json'), $systemDir.DIRECTORY_SEPARATOR.'composer.json');

        // Eliminar cualquier database.sqlite previa del paquete para que el usuario inicie limpio
        $sqliteInDist = $systemDir.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'database.sqlite';
        if (file_exists($sqliteInDist)) {
            @unlink($sqliteInDist);
        }

        // 5. Generar .env.example listo para modo portable SQLite
        $this->writePortableEnvExample($systemDir.DIRECTORY_SEPARATOR.'.env.example');

        // 6. Crear lanzadores ultra sencillos en la raíz del paquete
        $this->writeWindowsLauncher($distRoot.DIRECTORY_SEPARATOR.'INSTALAR-Y-ABRIR-WINDOWS.bat');
        $this->writeUnixLauncher($distRoot.DIRECTORY_SEPARATOR.'INSTALAR-Y-ABRIR-MAC-LINUX.sh');
        $this->writeReadme($distRoot.DIRECTORY_SEPARATOR.'LEEME.txt');

        $this->newLine();
        $this->info('¡Paquete listo para comprimir y compartir!');
        $this->line("Ubicación: {$distRoot}");

        return self::SUCCESS;
    }

    private function copyDirectoryClean(string $source, string $target): void
    {
        File::makeDirectory($target, 0755, true);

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

    private function writeWindowsLauncher(string $path): void
    {
        $bat = <<<'BAT'
@echo off
title Finanzas Personales
color 0B
cd /d "%~dp0sistema"

echo ============================================================
echo                  FINANZAS PERSONALES
echo ============================================================
echo.

where php >nul 2>nul
if %errorlevel% neq 0 (
    echo [AVISO] No se encontro PHP instalado en este computador.
    echo Descargalo facilmente en: https://php.new/windows
    echo Luego vuelve a hacer doble clic en este archivo.
    echo.
    pause
    exit /b 1
)

if not exist ".env" (
    copy ".env.example" ".env" >nul
    php artisan key:generate --force >nul 2>nul
)

if exist "storage\app\installed.lock" (
    set "TARGET_URL=http://127.0.0.1:8000/dashboard"
    echo Abriendo Finanzas Personales...
) else (
    set "TARGET_URL=http://127.0.0.1:8000/instalar"
    echo Abriendo el asistente grafico de instalacion...
)

echo.
echo   URL: %TARGET_URL%
echo   (Mantener esta ventana abierta mientras usas la aplicacion)
echo.

start "" "%TARGET_URL%"
php artisan serve --host=127.0.0.1 --port=8000
BAT;
        file_put_contents($path, str_replace("\n", "\r\n", $bat)."\r\n");
    }

    private function writeUnixLauncher(string $path): void
    {
        $sh = <<<'SH'
#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR/sistema"

echo "============================================================"
echo "                  FINANZAS PERSONALES"
echo "============================================================"
echo ""

if ! command -v php >/dev/null 2>&1; then
    echo "[AVISO] No se encontro PHP en este equipo."
    echo "Instala PHP 8.4+ y vuelve a ejecutar este archivo."
    exit 1
fi

if [ ! -f ".env" ]; then
    cp .env.example .env
    php artisan key:generate --force >/dev/null 2>&1 || true
fi

if [ -f "storage/app/installed.lock" ]; then
    TARGET_URL="http://127.0.0.1:8000/dashboard"
    echo "Abriendo Finanzas Personales..."
else
    TARGET_URL="http://127.0.0.1:8000/instalar"
    echo "Abriendo el asistente grafico de instalacion..."
fi

echo ""
echo "  URL: $TARGET_URL"
echo "  (Manten esta ventana abierta mientras usas la aplicacion)"
echo ""

if command -v open >/dev/null 2>&1; then
    (sleep 2 && open "$TARGET_URL") &
elif command -v xdg-open >/dev/null 2>&1; then
    (sleep 2 && xdg-open "$TARGET_URL") &
fi

php artisan serve --host=127.0.0.1 --port=8000
SH;
        file_put_contents($path, $sh."\n");
    }

    private function writeReadme(string $path): void
    {
        $txt = <<<'TXT'
============================================================
         FINANZAS PERSONALES — GUIA RAPIDA DE USO
============================================================

COMO INSTALAR Y USAR (SIN CONFIGURACIONES TECNICAS):

1. Descomprime esta carpeta en el lugar que prefieras de tu PC.
2. Ejecuta el archivo correspondiente a tu sistema operativo:
   - En Windows: doble clic en "INSTALAR-Y-ABRIR-WINDOWS.bat"
   - En Mac / Linux: ejecuta "./INSTALAR-Y-ABRIR-MAC-LINUX.sh"

3. La primera vez se abrira automaticamente el Asistente Grafico
   de Instalacion en tu navegador, donde solo debes elegir:
   - En que carpeta de tu PC guardar tus datos personales.
   - Tu nombre, correo, moneda y contrasena.
   - Tu color y tema favorito (o cargar una copia de seguridad previa).

4. Las siguientes veces, haz doble clic en el mismo archivo y se
   abrira directamente tu aplicacion de Finanzas Personales.

Nota: No necesitas instalar MySQL, XAMPP ni Node.js.
TXT;
        file_put_contents($path, str_replace("\n", "\r\n", $txt)."\r\n");
    }
}
