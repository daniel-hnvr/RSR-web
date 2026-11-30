# Secrets

Dateien in diesem Ordner werden nicht eingecheckt (siehe `.gitignore`).

- `db_passwort.txt` – Datenbank-Passwort. `bin/einrichten.sh` erzeugt es beim ersten Start zufällig.

Das **Application Password** für den Sync liegt nicht hier, sondern im RSR-System als
Docker-Secret (z. B. `rsr_wordpress_app_password`). WordPress speichert nur seinen Hash.
