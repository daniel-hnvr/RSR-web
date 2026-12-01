# Homepage des Regionsschülerrats Hannover

Öffentliche Homepage des RSR Hannover (`regionsschuelerrat.de`). Sie zeigt automatisch die
öffentlich freigegebenen Daten aus dem RSR-System (`portal.regionsschuelerrat.de`) und ist der
Einstieg in dessen Funktionen ohne Login. Gestaltet nach dem Designsystem
„Regionsschülerrat Hannover“ (Navy/Signalgelb, Barlow, Logo aus den Originaldateien).

Das Repo enthält zwei Varianten aus **einer** Quelle:

| Ordner | Was | Wofür |
|---|---|---|
| `shared/` | Stylesheet, Skript, Seiteninhalte, Beispieldaten, Logos, lokale Schriften, Kartengrundlage | einzige Quelle für Design und Inhalte |
| `prototype/` | statischer Klick-Prototyp (erzeugt) | Abstimmen von Design und Texten, ohne Server |
| `wordpress/` | Theme `rsr-hannover`, Plugin `rsr-sync`, Härtung, Docker-Setup, Prüfskripte | Betrieb |
| `tools/` | Build, Prüfskripte, Kartenerzeugung (`karte-erzeugen.mjs`) | |

`node tools/build.mjs` erzeugt den Prototyp, kopiert CSS/JS/Schriften/Logos ins Theme und
schreibt die Seed-Daten für WordPress. **Bearbeitet wird nur `shared/`**, nie die Kopien.

Die Karte im Schulverzeichnis zeichnen Build und Shortcode aus
`shared/assets/karte/region-hannover.json` (Umriss der Region und Grenzen der 21 Städte und
Gemeinden, © OpenStreetMap-Mitwirkende, Overture Maps Foundation, ODbL 1.0). Neu erzeugen:
`node tools/karte-erzeugen.mjs <division_area.geojson>` – woher die Quelldatei kommt, steht
am Anfang des Skripts.

## Schnellstart

Prototyp ansehen: `prototype/index.html` im Browser öffnen (funktioniert auch per Doppelklick).

WordPress lokal (Docker):

```bash
cd wordpress && bin/einrichten.sh
```

Danach läuft die Seite auf <http://localhost:8080>. Das Skript erzeugt ein Datenbank-Passwort,
installiert WordPress, legt alle Seiten und Beispielmeldungen an, erstellt den Sync-Benutzer
`rsr-system` mit Application Password und spielt die Beispieldaten **über die Sync-REST-API**
ein, genau wie später das RSR-System. Das Admin-Passwort steht in der Ausgabe (`rsr-admin`).

Abnahmekriterien automatisch prüfen (22 Prüfungen inkl. axe auf allen Seiten):

```bash
cd wordpress && bin/pruefen.sh
```

Prototyp mit axe prüfen: `npm install && npm run test:prototyp`.

## Umfang (Stufe 1 + Platzhalter)

| | Feature | Stand |
|---|---|---|
| Basis | Startseite, Über uns, News, Presse, Kontakt, Social, Impressum, Datenschutz, Barrierefreiheit, Suche, responsiv | umgesetzt (Rechtstexte als markierte Entwürfe) |
| Z1 | Schulverzeichnis mit Filter (auch ohne JS) und Karte als eigenes Inline-SVG (keine fremden Server) | umgesetzt, Daten per Sync |
| Z3 | Vorstand der laufenden Wahlperiode, Namen/Fotos nur mit Einwilligung, Funktionsadressen | umgesetzt, Daten per Sync |
| Z8 | Selbstservice-Portal: `/rsr-portal` leitet auf `portal.regionsschuelerrat.de/rsr-portal` | umgesetzt |
| W1 | Mitmachen in einfacher Sprache mit Fristen und FAQ | umgesetzt |
| W2 | Anliegen einreichen, auch anonym, Spam-Schutz ohne Drittdienst | umgesetzt |
| W7 | WCAG 2.1 AA, Leichte Sprache für Über uns und Mitmachen | umgesetzt, axe: 0 Fehler |
| W10 | „Für Delegierte“ verlinkt auf den Login des RSR-Systems | umgesetzt |
| Z11 | Kennzahlen | vorgezogen, soweit aus Phase-A-Daten möglich (Schulen, Orte, Vorstand) |
| Z2, Z4, Z5, Z6, Z7, Z9, Z10, W3–W6, W8, W9 | eigene Seiten mit „Folgt“-Hinweis und Ausbaustufe | Platzhalter; Inhaltstypen `rsr_sitzung`, `rsr_beschluss`, `rsr_wahl` sind schon registriert |

## Fotos und Animationen

- **Fotos:** 7 Aufnahmen aus Hannover und der Region von Wikimedia Commons (`shared/assets/fotos/`,
  Daten in `fotos.json`). Hero: Haus der Region (CC BY-SA 4.0), vollflächig mit navy-Verlauf, Text
  auf Navy. Bei Lizenzen mit Namensnennung zeigt ein **©-Knopf** am Foto die Bildrechte (Hover,
  Tastatur oder Klick; Escape schließt). Gemeinfreie/CC0-Fotos bekommen keinen Knopf. Das Impressum
  listet alle Bildnachweise automatisch.
- **Fotos in WordPress pflegen:**
  1. Mediathek → Bild hochladen → Titel und Alternativtext ausfüllen, darunter *Urheber\*in*,
     *Lizenz*, *Lizenz-Link*, *Quelle* und bei Bedarf *Bildausschnitt* (z. B. „50% 40%“).
  2. Seite bearbeiten → *Beitragsbild* wählen. Das ist das Foto im Seitenkopf; auf der Startseite
     das Hero-Foto.
  3. Aktualisieren – ©-Knopf und Impressum-Eintrag erscheinen von selbst.
- **Animationen** (`shared/css/rsr.css`, Abschnitt „Animationen“, und `rsr.js`): Markierung wird
  wie mit dem Textmarker gezogen, Kicker-Balken wachsen, Kennzahlen zählen hoch, der Störer
  „Folgt“ wird aufgestempelt, Fotos setzen sich sanft, dazu ruhige Übergänge an Kacheln,
  Buttons, FAQ, Menü und Hinweisen. Sie laufen nur ohne „Bewegung reduzieren“ und nur mit
  JavaScript; der Ruhezustand ist immer der fertige Zustand.

## Datenschutz im Code

- **Allowlist:** Der Sync speichert nur Felder, die in `rsr_typen()` stehen
  (`wordpress/wp-content/plugins/rsr-sync/includes/inhaltstypen.php`). Alles andere wird verworfen
  und in der Antwort gemeldet.
- **Einwilligung:** `anzeigename` nur bei `einwilligung_name: true`, `foto_url` nur bei
  `einwilligung_foto: true` (und nur vom Portal-Host). Fehlt die Einwilligung, wird ein vorhandener
  Wert gelöscht – so wirkt ein Widerruf beim nächsten Sync. Die Ausgabe prüft ein zweites Mal.
  Ob unter 16 die Eltern zugestimmt haben, entscheidet das RSR-System; es sendet `true` erst dann.
- **Titel = Rolle:** Vorstands-Datensätze heißen nach der Rolle, der Name steckt nur in einem
  Metafeld. Er kann so nicht über Titel, Suche oder Feeds durchrutschen.
- **Nur Funktionsadressen:** E-Mails werden nur mit der Domain `RSR_MAIL_DOMAIN` gespeichert.
- **Keine Dritten:** Schriften lokal, keine Emojis/oEmbed/Gravatar vom WordPress-CDN, CSP-Header,
  Karte als Inline-SVG vom eigenen Server. Keine Cookies für Besucher, daher kein Cookie-Banner.
- **Formulare:** Honeypot, signierter Zeitstempel, Rate-Limit per gehashter IP (nicht gespeichert).
  Nachrichten werden nach 12 Monaten automatisch gelöscht.

## Sicherheit und Betrieb

- `wordpress/wp-content/mu-plugins/rsr-haertung.php`: XML-RPC (403), Kommentare und Pingbacks aus,
  keine Benutzer-Aufzählung, automatische Updates, Sicherheits-Header, **2FA-Pflicht für Admins**
  (erzwingt Einrichtung, sobald das Plugin „Two Factor“ aktiv ist).
- `DISALLOW_FILE_EDIT`, eigenes Docker-Netz, keine Verbindung ins RSR-System.
- Datenbank-Passwort als Docker-Secret (`wordpress/secrets/`, nicht im Repo).
- Backup: `wordpress/bin/backup.sh` täglich per Cron (DB + Uploads, 30 Tage).
- TLS terminiert ein Reverse-Proxy vor dem Container (setzt `X-Forwarded-Proto`).
- Für Produktion: `WP_ENVIRONMENT_TYPE=production` (Application Passwords dann nur über HTTPS).

Die Schnittstelle für das RSR-System beschreibt [docs/sync-api.md](docs/sync-api.md).

## Noch zu klären bzw. zu tun

- Offene Fragen aus der Anforderung: Betreiber von WordPress, Erfassung der Einwilligung
  (Feld im Datenmodell fehlt noch), Altersgrenze, Redaktionsrollen, Öffentlichkeit der Protokolle.
- Instagram-Handle in `shared/config.json` eintragen (`[instagram-handle]`).
- Impressum, Datenschutz, Barrierefreiheitserklärung rechtlich prüfen; Platzhalter in `[…]` ersetzen.
- Paragrafen des NSchG auf „Über uns“ prüfen; echte Geschäftsordnung als barrierefreies PDF hochladen.
- In dieser Umgebung konnten das deutsche Sprachpaket und das Plugin „Two Factor“ nicht aus dem
  Internet geladen werden; `seed/einrichten.sh` installiert beide, sobald der Server Zugang hat.
