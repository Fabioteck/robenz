#!/bin/bash
# ============================================================
# build-css.sh  –  Compila Tailwind CSS per RoBenz (no Node.js)
#
# PRIMA ESECUZIONE – scarica il binario Tailwind CLI standalone:
#
#   Raspberry Pi 4 / ARM64:
#     curl -sLo /usr/local/bin/tailwindcss \
#       https://github.com/tailwindlabs/tailwindcss/releases/latest/download/tailwindcss-linux-arm64
#     chmod +x /usr/local/bin/tailwindcss
#
#   Server x86_64:
#     curl -sLo /usr/local/bin/tailwindcss \
#       https://github.com/tailwindlabs/tailwindcss/releases/latest/download/tailwindcss-linux-x64
#     chmod +x /usr/local/bin/tailwindcss
#
# POI esegui:
#   bash build-css.sh
# ============================================================

set -e
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
cd "$SCRIPT_DIR"

if ! command -v tailwindcss &>/dev/null; then
    echo "❌ tailwindcss non trovato in PATH."
    echo "   Scaricalo seguendo le istruzioni in cima a questo script."
    exit 1
fi

echo "→ Compilazione Tailwind CSS (minified)..."
tailwindcss \
    -i ./resources/css/app.css \
    -o ./public/css/app.css \
    --minify

SIZE=$(wc -c < ./public/css/app.css)
echo "✅ CSS compilato → public/css/app.css (${SIZE} bytes)"

# Permessi Apache (ignora errore se non root)
chown www-data:www-data ./public/css/app.css 2>/dev/null || true
chmod 644 ./public/css/app.css 2>/dev/null || true
