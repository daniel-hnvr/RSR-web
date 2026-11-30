#!/usr/bin/env bash
# Startet die RSR-Homepage lokal, legt Inhalte an und spielt Beispieldaten
# über die Sync-REST-API ein (wie später das RSR-System).
set -euo pipefail
cd "$(dirname "$0")/.."

[ -f .env ] || cp .env.example .env
set -a; . ./.env; set +a
[ -s secrets/db_passwort.txt ] || head -c 24 /dev/urandom | base64 | tr -d '/+=' > secrets/db_passwort.txt

(cd .. && node tools/build.mjs)
docker compose up -d wordpress
echo "Warte auf WordPress …"
for i in $(seq 1 60); do curl -fsS -o /dev/null "$WP_URL/wp-includes/images/blank.gif" && break; sleep 2; done

AUSGABE="$(docker compose run --rm -T -e WP_URL="$WP_URL" wpcli sh /seed/einrichten.sh)"
echo "$AUSGABE" | grep -v '^SYNC_PASSWORT=' || true
SYNC_PW="$(echo "$AUSGABE" | sed -n 's/^SYNC_PASSWORT=//p' | tail -1)"
umask 077; echo "$SYNC_PW" > secrets/sync_app_password.txt

bin/sync-beispiel.sh
echo
echo "Fertig: $WP_URL"
echo "Sync-Zugang (für das RSR-System): Benutzer rsr-system, Passwort in secrets/sync_app_password.txt"
