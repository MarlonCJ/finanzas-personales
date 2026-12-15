#!/usr/bin/env bash
set -euo pipefail

echo "============================================================"
echo "      FINANZAS PERSONALES - ASISTENTE DE INSTALACION"
echo "============================================================"
echo ""

if ! command -v php >/dev/null 2>&1; then
    echo "[ERROR] No se encontro PHP en tu equipo. Instala PHP 8.4+ y vuelve a intentar."
    exit 1
fi

if [ ! -f ".env" ]; then
    echo "[1/4] Creando configuracion inicial..."
    cp .env.example .env
fi

if [ ! -f "vendor/autoload.php" ]; then
    echo "[2/4] Instalando dependencias (Composer)..."
    composer install --no-interaction --prefer-dist
fi

if [ ! -f "public/build/manifest.json" ]; then
    echo "[3/4] Compilando interfaz grafica (Vite)..."
    npm install
    npm run build
fi

php artisan key:generate --ansi >/dev/null 2>&1 || true
php artisan finance:prepare-portable >/dev/null 2>&1 || true

URL="http://127.0.0.1:8000/instalar"
echo "[4/4] Abriendo asistente grafico en $URL ..."
echo "      (Deja esta terminal abierta mientras usas la aplicacion)"
echo ""

if command -v open >/dev/null 2>&1; then
    (sleep 2 && open "$URL") &
elif command -v xdg-open >/dev/null 2>&1; then
    (sleep 2 && xdg-open "$URL") &
fi

php artisan serve --host=127.0.0.1 --port=8000 --no-reload
