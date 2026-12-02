#!/bin/sh
# Läuft im wpcli-Container (siehe bin/einrichten.sh). Idempotent.
set -eu
URL="${WP_URL:-http://localhost:8080}"

if ! wp core is-installed 2>/dev/null; then
  ADMIN_PW="$(head -c 18 /dev/urandom | base64 | tr -d '/+=')"
  wp core install --url="$URL" --title="Regionsschülerrat Hannover" \
    --admin_user=rsr-admin --admin_password="$ADMIN_PW" --admin_email="admin@${RSR_MAIL_DOMAIN:-regionsschuelerrat.de}" --skip-email
  echo "ADMIN_PASSWORT=$ADMIN_PW"
fi

# Deutsch und Zwei-Faktor-Plugin (brauchen Internet; Fehler nicht fatal)
wp language core install de_DE --activate >/dev/null 2>&1 || echo "Hinweis: Sprachpaket nicht installiert."
wp plugin install two-factor --activate >/dev/null 2>&1 || echo "Hinweis: Plugin two-factor nicht installiert (2FA-Pflicht greift erst danach)."
wp plugin delete akismet hello >/dev/null 2>&1 || true

wp theme activate rsr-hannover
wp plugin activate rsr-sync
for t in twentytwentythree twentytwentyfour twentytwentyfive; do wp theme delete "$t" >/dev/null 2>&1 || true; done

wp option update timezone_string Europe/Berlin
wp option update date_format "j. F Y"
wp option update time_format "H:i"
wp option update default_comment_status closed
wp option update default_ping_status closed
wp option update users_can_register 0
wp option update blogdescription "Wir reden mit."
wp rewrite structure '/aktuelles/%postname%/' --quiet
wp eval-file /seed/inhalte-anlegen.php
wp rsr veranstaltungen-beispiel /seed/sync/mitmachen-veranstaltungen.json || echo "Hinweis: Beispiel-Veranstaltungen nicht angelegt."
wp rewrite flush --quiet

# Sync-Benutzer: nur Rolle rsr_sync, neues Application Password bei jedem Lauf
if ! wp user get rsr-system >/dev/null 2>&1; then
  wp user create rsr-system "sync@${RSR_MAIL_DOMAIN:-regionsschuelerrat.de}" --role=rsr_sync --display_name="RSR-System" --user_pass="$(head -c 24 /dev/urandom | base64)" --porcelain >/dev/null
fi
for uuid in $(wp user application-password list rsr-system --field=uuid 2>/dev/null); do
  wp user application-password delete rsr-system "$uuid" --quiet
done
echo "SYNC_PASSWORT=$(wp user application-password create rsr-system 'RSR-System Sync' --porcelain)"
