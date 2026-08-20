#!/bin/sh
set -e

INTERVAL=${SCRAPE_INTERVAL_SECONDS:-1800}
CATEGORIES="elektroshtepiake pajisje-gatimi pajisje-ftohjeje pajisje-larese-tharese fshesa-me-korent hekurosje boliere lavastovilje elektroshtepiake-te-vogla kondicioner elektronike telefona tableta smart-watches kufje laptop kompjutera printer-scanner bokse-muzike gaming scooters kamera pajisje-rrjeti televizor dron shendeti fytyra floket trupi makeup mbrojtje-nga-dielli farmaci suplemente-vitamina nena-dhe-femija bukuria kepuce-dhe-veshje meshkuj"

echo "Scraper service started. Interval: ${INTERVAL}s (every $(( INTERVAL / 60 )) minutes)"

# Wait for DB to be reachable before first scrape
echo "Waiting for database..."
until python3 -c "
import os, pymysql
pymysql.connect(
    host=os.environ.get('DB_HOST','mysql'),
    port=int(os.environ.get('DB_PORT', 3306)),
    user=os.environ.get('DB_USERNAME','user'),
    password=os.environ.get('DB_PASSWORD',''),
    database=os.environ.get('DB_DATABASE','price_comparison'),
)" 2>/dev/null; do
    sleep 3
done
echo "Database ready."

while true; do
    echo ""
    echo "=== [$(date)] Scrape cycle starting ==="

    for cat in $CATEGORIES; do
        echo "  -> $cat"
        python3 main.py --all --category "$cat" 2>&1 | grep -E "inserted|updated|skipped|ERROR|Error" || true
    done

    echo "=== [$(date)] All categories done. Running detail-page stock check... ==="
    python3 stock_checker.py 2>&1 | grep -E "Stock check|updated|ERROR|Error" || true

    # Translate before reindexing so this cycle's new products are indexed
    # with their English names too (both languages live on one document).
    echo "=== [$(date)] Triggering duplicate-product merge... ==="
    curl -s -X POST "http://backend:8000/api/internal/merge-duplicates" \
         -H "X-Scraper-Secret: ${SCRAPER_SECRET:-scraper-secret}" \
         -H "Content-Type: application/json" \
         && echo "Duplicate merge triggered." \
         || echo "Warning: duplicate merge trigger failed (will retry next cycle)."

    echo "=== [$(date)] Triggering English translation of new products... ==="
    curl -s -X POST "http://backend:8000/api/internal/translate" \
         -H "X-Scraper-Secret: ${SCRAPER_SECRET:-scraper-secret}" \
         -H "Content-Type: application/json" \
         -d "{\"limit\": ${TRANSLATE_LIMIT:-500}}" \
         && echo "Translation triggered." \
         || echo "Warning: translation trigger failed (will retry next cycle)."

    # Backgrounded on the backend side (real API cost/time per product), so
    # this cycle's own reindex won't pick up what it generates — descriptions
    # generated here land in Meilisearch on the following cycle instead.
    echo "=== [$(date)] Triggering AI description generation for new products... ==="
    curl -s -X POST "http://backend:8000/api/internal/generate-descriptions" \
         -H "X-Scraper-Secret: ${SCRAPER_SECRET:-scraper-secret}" \
         -H "Content-Type: application/json" \
         -d "{\"limit\": ${DESCRIBE_LIMIT:-100}}" \
         && echo "Description generation triggered." \
         || echo "Warning: description generation trigger failed (will retry next cycle)."

    echo "=== [$(date)] Triggering Meilisearch re-import... ==="
    curl -s -X POST "http://backend:8000/api/internal/reindex" \
         -H "X-Scraper-Secret: ${SCRAPER_SECRET:-scraper-secret}" \
         -H "Content-Type: application/json" \
         && echo "Re-import triggered." \
         || echo "Warning: re-import trigger failed (will sync on next cycle)."

    echo "=== [$(date)] Sleeping ${INTERVAL}s until next cycle ==="
    sleep "$INTERVAL"
done
