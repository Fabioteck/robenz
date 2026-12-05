#!/bin/bash
# ============================================================
# deploy-v1.3.sh  –  Aggiorna RoBenz sul server Ubuntu/Apache
#
# Esegui dalla root del progetto:
#   bash deploy-v1.3.sh
# ============================================================

set -e
APP_DIR="/var/www/html/robenz"
cd "$APP_DIR"

echo ""
echo "╔══════════════════════════════════════════╗"
echo "║   RoBenz v1.3 – Deploy su Ubuntu/Apache  ║"
echo "╚══════════════════════════════════════════╝"
echo ""

# ── 1. Copia file della patch ─────────────────────────────
echo "→ [1/6] Copia file patch..."
# Esegui dalla directory dove hai scompattato lo zip
# I file vengono copiati manualmente prima di lanciare questo script.

# ── 2. Installa Tailwind CLI se assente ───────────────────
echo "→ [2/6] Verifica Tailwind CLI standalone..."
if ! command -v tailwindcss &>/dev/null; then
    echo "   Rilevata architettura: $(uname -m)"
    ARCH=$(uname -m)
    if [[ "$ARCH" == "aarch64" || "$ARCH" == "arm64" ]]; then
        TW_URL="https://github.com/tailwindlabs/tailwindcss/releases/latest/download/tailwindcss-linux-arm64"
    else
        TW_URL="https://github.com/tailwindlabs/tailwindcss/releases/latest/download/tailwindcss-linux-x64"
    fi
    echo "   Download da: $TW_URL"
    curl -sLo /usr/local/bin/tailwindcss "$TW_URL"
    chmod +x /usr/local/bin/tailwindcss
    echo "   ✅ Tailwind CLI installato in /usr/local/bin/tailwindcss"
else
    echo "   ✅ Tailwind CLI già presente: $(tailwindcss --version 2>/dev/null || echo 'ok')"
fi

# ── 3. Compila CSS ────────────────────────────────────────
echo "→ [3/6] Compilazione Tailwind CSS..."
tailwindcss \
    -i ./resources/css/app.css \
    -o ./public/css/app.css \
    --minify
echo "   ✅ CSS compilato: $(wc -c < ./public/css/app.css) bytes"

# Permessi
chown www-data:www-data ./public/css/app.css
chmod 644 ./public/css/app.css

# ── 4. Laravel: clear cache e ottimizza ───────────────────
echo "→ [4/6] Ottimizzazione Laravel..."
php artisan view:clear
php artisan route:clear
php artisan config:clear
php artisan cache:clear
php artisan optimize
echo "   ✅ Cache rinnovata"

# ── 5. Statistiche storiche ───────────────────────────────
echo "→ [5/6] Generazione statistiche..."
echo ""
echo "   Vuoi generare lo storico 30gg con dati REALI già in DB?"
read -p "   (RACCOMANDATO per produzione) [s/N] " DO_STATS

if [[ "$DO_STATS" =~ ^[Ss]$ ]]; then
    echo "   Calcolo aggregati su price_history esistente..."
    php artisan stats:compute --province=RO --days=31
    echo "   ✅ Statistiche calcolate"
else
    echo "   ⏭  Statistiche saltate."
    echo "      Per calcolarle in seguito: php artisan stats:compute --days=31"
fi

# ── 6. Permessi generali ──────────────────────────────────
echo "→ [6/6] Permessi storage/cache..."
chown -R www-data:www-data ./storage ./bootstrap/cache
chmod -R 775 ./storage ./bootstrap/cache
echo "   ✅ Permessi ok"

# ── Fine ──────────────────────────────────────────────────
echo ""
echo "╔══════════════════════════════════════════╗"
echo "║   ✅  Deploy v1.3 completato!            ║"
echo "╚══════════════════════════════════════════╝"
echo ""
echo "  Sito:        https://www.ro-benz.it"
echo "  Mappa:       https://www.ro-benz.it/mappa"
echo "  Statistiche: https://www.ro-benz.it/statistiche"
echo ""
echo "  Se le statistiche sono ancora vuote:"
echo "    php artisan stats:compute --days=31"
echo ""
