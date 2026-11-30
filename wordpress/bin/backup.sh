#!/usr/bin/env bash
# Tägliches Backup: Datenbank und Uploads. Per Cron auf dem Host einplanen, z. B.
#   17 3 * * *  /pfad/zu/wordpress/bin/backup.sh /srv/backup/rsr-homepage
# Aufbewahrung: 30 Tage. Backups verschlüsselt außer Haus kopieren (z. B. restic).
set -euo pipefail
cd "$(dirname "$0")/.."
ZIEL="${1:-./backup}"; mkdir -p "$ZIEL"
STAMP="$(date +%F)"
docker compose exec -T db sh -c 'mariadb-dump --single-transaction -u wordpress -p"$(cat /run/secrets/db_passwort)" wordpress' | gzip > "$ZIEL/db-$STAMP.sql.gz"
docker compose exec -T wordpress tar -C /var/www/html/wp-content -czf - uploads > "$ZIEL/uploads-$STAMP.tar.gz"
find "$ZIEL" -name '*.gz' -mtime +30 -delete
echo "Backup in $ZIEL ($STAMP)"
