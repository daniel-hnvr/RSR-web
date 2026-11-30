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
