#!/usr/bin/env bash
# Spielt die Beispieldaten so ein, wie es das RSR-System tut (Push an die REST-API).
set -euo pipefail
cd "$(dirname "$0")/.."
set -a; . ./.env; set +a
AUTH="rsr-system:$(cat secrets/sync_app_password.txt)"
API="$WP_URL/wp-json/rsr/v1"

push() { # typ datei
  jq -c '{items: ., vollabgleich: true}' "$2" | curl -fsS -u "$AUTH" -H 'Content-Type: application/json' -X POST --data-binary @- "$API/sync/$1"
  echo
}
jq -c '.wahlperiode' seed/config.json | curl -fsS -u "$AUTH" -H 'Content-Type: application/json' -X PUT --data-binary @- "$API/wahlperiode"; echo
push schule seed/sync/schulen.json
push vorstand seed/sync/vorstand.json
# Weitere Beispieldaten der Bereiche: seed/sync/sync-<typ>.json (z. B. sync-sitzung.json)
for datei in seed/sync/sync-*.json; do
  [ -e "$datei" ] || continue
  typ="$(basename "$datei" .json)"; typ="${typ#sync-}"
  push "$typ" "$datei"
done
