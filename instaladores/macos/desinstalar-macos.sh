#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
cd "$PROJECT_ROOT"

echo "============================================================"
echo "        DESINSTALAR FINANZAS PERSONALES (macOS)"
echo "============================================================"
echo ""
read -r -p "Seguro que deseas desinstalar Finanzas Personales? (S/N): " CONFIRM
if [[ ! "$CONFIRM" =~ ^[sS]$ ]]; then
    echo "Desinstalacion cancelada."
    exit 0
fi

rm -f "$HOME/Desktop/Finanzas Personales.command"
rm -f "$PROJECT_ROOT/storage/app/installed.lock"
rm -f "$PROJECT_ROOT/.env"

echo ""
echo "Desinstalacion completada. Tus datos personales se conservaron seguros."
