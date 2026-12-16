#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
PROFILE_DIR="$PROJECT_ROOT/storage/app/browser-profile"
cd "$PROJECT_ROOT"

if ! command -v php >/dev/null 2>&1; then
    echo "[ERROR] No se encontro PHP en tu equipo. Instala PHP 8.4+ y vuelve a intentar."
    exit 1
fi

if [ ! -f ".env" ]; then
    cp .env.example .env
fi

if [ ! -f "vendor/autoload.php" ]; then
    composer install --no-interaction --prefer-dist
fi

if [ ! -f "public/build/manifest.json" ]; then
    npm install
    npm run build
fi

if ! grep -q "^APP_KEY=base64:" .env; then
    php artisan key:generate --force >/dev/null 2>&1 || true
fi

if [ ! -f "database/database.sqlite" ]; then
    php artisan finance:prepare-portable >/dev/null 2>&1 || true
fi

if [ -f "storage/app/installed.lock" ]; then
    TARGET_URL="http://127.0.0.1:8000/"
    WIN_SIZE="1280,820"
else
    TARGET_URL="http://127.0.0.1:8000/instalar"
    WIN_SIZE="980,680"
fi

(cd "$PROJECT_ROOT/public" && php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php >/dev/null 2>&1) &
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
elif command -v xdg-open >/dev/null 2>&1; then
    xdg-open "$TARGET_URL"
    wait $SERVER_PID
else
    wait $SERVER_PID
fi
