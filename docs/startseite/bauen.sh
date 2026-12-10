#!/usr/bin/env bash
# Baut die Bildschirmfotos der Startseite neu: Demo-Datenbank anlegen, App
# starten, fotografieren, als WebP nach public/assets/start legen.
#
# Braucht PHP mit GD und SQLite sowie Node mit Playwright (Chromium).
# Die echte Datenbank bleibt unberührt: Alles läuft in einem Wegwerf-Ordner.
set -euo pipefail

HIER="$(cd "$(dirname "$0")" && pwd)"
WURZEL="$(cd "$HIER/../.." && pwd)"
ARBEIT="$(mktemp -d)"
PORT="${PORT:-8089}"
trap 'kill "${SERVER:-}" 2>/dev/null || true; rm -rf "$ARBEIT"' EXIT

export DB_TREIBER=sqlite DB_PFAD="$ARBEIT/demo.sqlite" MEDIEN_PFAD="$ARBEIT/medien"
# Die Shop-Adresse im Bild soll nach der echten Seite aussehen.
export APP_URL="https://meinslip.de" APP_UMGEBUNG=entwicklung

echo "==> Demo-Daten"
php "$HIER/saat.php"

echo "==> App auf Port $PORT"
(cd "$WURZEL" && exec php -S "127.0.0.1:$PORT" -t public bin/entwicklungsrouter.php > "$ARBEIT/server.log" 2>&1) &
SERVER=$!
sleep 1

echo "==> Aufnahmen"
mkdir -p "$ARBEIT/png"
node "$HIER/bilder.js" "http://127.0.0.1:$PORT" "$ARBEIT/png"

echo "==> WebP"
php "$HIER/wandeln.php" "$ARBEIT/png" "$WURZEL/public/assets/start"
echo "Fertig. Ändert sich ein Bild sichtbar, die Version ?v= in resources/views/automat/start.php und _shop-eroeffnen.php hochzählen."
