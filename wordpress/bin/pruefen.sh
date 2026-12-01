#!/usr/bin/env bash
# Prüft die Abnahmekriterien gegen die laufende lokale Installation
# (vorher bin/einrichten.sh). Verändert Testdaten und stellt sie am Ende wieder her.
set -u   # bewusst ohne pipefail: grep -q beendet Pipes vorzeitig
cd "$(dirname "$0")/.."
set -a; . ./.env; set +a
AUTH="rsr-system:$(cat secrets/sync_app_password.txt)"
API="$WP_URL/wp-json/rsr/v1"
OK=0; FEHL=0
gut()  { echo "✓ $1"; OK=$((OK+1)); }
fehl() { echo "✗ $1"; FEHL=$((FEHL+1)); }
pruefe() { if eval "$2"; then gut "$1"; else fehl "$1"; fi; }
post() { curl -fsS -u "$AUTH" -H 'Content-Type: application/json' -X POST --data-binary @- "$API/sync/$1"; }
alle_seiten() { for s in $(jq -r '.[].slug' seed/seiten.json); do [ "$s" = startseite ] && s=""; curl -fsS "$WP_URL/$s${s:+/}"; done; }
db_dump() { docker compose exec -T db sh -c 'mariadb-dump -u wordpress -p"$(cat /run/secrets/db_passwort)" wordpress' 2>/dev/null; }

echo "== Datenschutz"
pruefe "Ohne Einwilligung erscheint auf keiner Seite ein Name (Testdatensatz)" '! grep -q "NICHT ANZEIGEN" <<<"$(alle_seiten)"'
pruefe "Ohne Einwilligung steht der Name auch nicht in der Datenbank" '! grep -q "NICHT ANZEIGEN" <<<"$(db_dump)"'

jq -c '{items: map(if .rsr_id=="m-101" then .einwilligung_name=false else . end)}' seed/sync/vorstand.json | post vorstand >/dev/null
pruefe "Widerruf: Name verschwindet beim nächsten Sync" '! grep -q "Lena M." <<<"$(curl -fsS "$WP_URL/vorstand/")"'
pruefe "Widerruf: Name ist aus der Datenbank gelöscht" '! grep -q "Lena M." <<<"$(db_dump)"'
jq -c '{items: .}' seed/sync/vorstand.json | post vorstand >/dev/null
pruefe "Mit Einwilligung erscheint der Name wieder" 'grep -q "Lena M." <<<"$(curl -fsS "$WP_URL/vorstand/")"'

ANTWORT="$(jq -c '{items: [ .[0] + {email:"lena.privat@example.org", telefon:"0511 1234567", zugangscode:"SCHUL-CODE-4711", funktions_email:"lena.privat@example.org"} ]}' seed/sync/vorstand.json | post vorstand)"
pruefe "Sync verwirft Felder außerhalb der Allowlist (E-Mail, Telefon, Code)" 'echo "$ANTWORT" | jq -e ".verworfene_felder | index(\"email\") and index(\"telefon\") and index(\"zugangscode\") and index(\"funktions_email\")" >/dev/null'
pruefe "Datenbank enthält keine Codes, privaten E-Mail-Adressen oder Telefonnummern von Mitgliedern" '! grep -E -q "lena.privat@example.org|SCHUL-CODE-4711|0511 1234567" <<<"$(db_dump)"'
jq -c '{items: ., vollabgleich: true}' seed/sync/vorstand.json | post vorstand >/dev/null

echo "== Sync"
NEU="Muster-Gymnasium Linden $(date +%H%M%S)"
jq -c --arg n "$NEU" '{items: map(if .rsr_id=="s-001" then .name=$n else . end)}' seed/sync/schulen.json | post schule >/dev/null
pruefe "Änderung an einer Schule ist sofort auf der Homepage sichtbar (Ziel: ≤ 5 Minuten)" 'grep -q "$NEU" <<<"$(curl -fsS "$WP_URL/schulen/")"'
jq -c '{items: map(select(.rsr_id!="s-016")), vollabgleich: true}' seed/sync/schulen.json | post schule >/dev/null
pruefe "Vollabgleich: nicht mehr freigegebene Schule verschwindet" '! grep -q "Muster-Hauptschule Seelze" <<<"$(curl -fsS "$WP_URL/schulen/")"'
jq -c '{items: ., vollabgleich: true}' seed/sync/schulen.json | post schule >/dev/null
curl -fsS -u "$AUTH" -X DELETE "$API/sync/schule/s-015" >/dev/null
pruefe "Löschen per DELETE entfernt die Schule" '! grep -q "Muster-IGS Sehnde" <<<"$(curl -fsS "$WP_URL/schulen/")"'
jq -c '{items: ., vollabgleich: true}' seed/sync/schulen.json | post schule >/dev/null
pruefe "Sync ohne Anmeldung wird abgelehnt (401)" '[ "$(curl -s -o /dev/null -w "%{http_code}" -X POST -H "Content-Type: application/json" -d "{\"items\":[]}" "$API/sync/schule")" = 401 ]'
pruefe "Sync-Routen stehen nicht im öffentlichen REST-Index" '! grep -q "rsr/v1" <<<"$(curl -fsS "$WP_URL/wp-json/")"'

echo "== Betrieb und Sicherheit"
pruefe "Startseite setzt keine Cookies (kein Cookie-Banner nötig)" '! grep -qi "^set-cookie" <<<"$(curl -sI "$WP_URL/")"'
pruefe "Startseite lädt nichts von fremden Servern (Links zu Bildquelle/Lizenz erlaubt)" '! curl -fsS "$WP_URL/" | grep -E -o "(src|href)=\"https?://[^\"]+\"" | grep -v -E "$WP_URL|portal\.regionsschuelerrat\.de|instagram\.com|href=\"https?://(commons\.wikimedia\.org|creativecommons\.org)/" | grep -q .'
pruefe "/rsr-portal leitet auf das Selbstservice-Portal (wie der Link in der Portal-Mail)" '[ "$(curl -s -o /dev/null -w "%{redirect_url}" "$WP_URL/rsr-portal")" = "$RSR_PORTAL_URL" ]'
pruefe "Homepage verlinkt das Portal über /rsr-portal" 'grep -q "href=\"$WP_URL/rsr-portal\"" <<<"$(curl -fsS "$WP_URL/mitmachen/")"'
pruefe "XML-RPC ist abgeschaltet (403)" '[ "$(curl -s -o /dev/null -w "%{http_code}" -X POST "$WP_URL/xmlrpc.php")" = 403 ]'
pruefe "Keine Benutzer-Aufzählung über die REST-API" '[ "$(curl -s -o /dev/null -w "%{http_code}" "$WP_URL/wp-json/wp/v2/users")" = 404 ]'
pruefe "Kommentare sind abgeschaltet" '[ "$(curl -s -o /dev/null -w "%{http_code}" "$WP_URL/wp-json/wp/v2/comments")" = 404 ]'
pruefe "Formular hat Honeypot und signierten Zeitstempel" 'F="$(curl -fsS "$WP_URL/anliegen/")"; grep -q "name=\"website\"" <<<"$F" && grep -q "name=\"rsr_ts\"" <<<"$F"'
pruefe "Bot-Absendung ohne gültigen Zeitstempel wird verworfen" 'curl -s -o /dev/null -w "%{redirect_url}" -d "action=rsr_formular&art=anliegen&nachricht=x&datenschutz=1&rsr_ts=1.abc&zurueck=$WP_URL/anliegen/" "$WP_URL/wp-admin/admin-post.php" | grep -q "rsr=spam"'

echo "== Fotos und Bildrechte"
pruefe "Startseite zeigt Bildrechte per ©-Knopf (keine alte Bildunterschrift)" 'S="$(curl -fsS "$WP_URL/")"; grep -q "class=\"bildrechte__knopf\"" <<<"$S" && ! grep -q "foto__nachweis" <<<"$S"'
pruefe "Impressum listet die Bildnachweise aus der Mediathek" 'grep -q "Wikimedia Commons" <<<"$(curl -fsS "$WP_URL/impressum/")"'

# Prüfungen der Bereiche (wordpress/bin/pruefen.d/*.sh, nutzen pruefe/gut/fehl von oben)
for teil in bin/pruefen.d/*.sh; do [ -e "$teil" ] && . "$teil"; done

echo "== Barrierefreiheit"
PFADE=$(jq -r '.[].slug | if .=="startseite" then "/" else "/"+.+"/" end' seed/seiten.json)
if node ../tools/axe-pruefen.cjs "$WP_URL" $PFADE /aktuelles/vollversammlung-dezember/; then gut "axe findet keine Fehler"; else fehl "axe findet Fehler"; fi

echo; echo "$OK bestanden, $FEHL fehlgeschlagen"
[ "$FEHL" -eq 0 ]
