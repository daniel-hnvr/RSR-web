# Sync-Schnittstelle RSR-System → Homepage (Phase G)

Das RSR-System schickt freigegebene Daten per **Push** an WordPress. WordPress fragt nie selbst
beim RSR-System an.

## Anmeldung

HTTP Basic mit dem WordPress-Benutzer `rsr-system` (Rolle „RSR-System (Sync)“, darf nichts
außer Sync) und einem **Application Password**. Das Passwort liegt im RSR-System als
Docker-Secret, nicht im Repo. Nur über HTTPS.

```
Authorization: Basic base64("rsr-system:<application password>")
Content-Type: application/json
```

## Endpunkte

Basis: `https://regionsschuelerrat.de/wp-json/rsr/v1`

| Methode | Pfad | Body | Wann |
|---|---|---|---|
| `POST` | `/sync/{typ}` | `{"items": [...]}` | bei jeder Änderung eines freigegebenen Datensatzes (einer oder mehrere) |
| `POST` | `/sync/{typ}` | `{"items": [...alle...], "vollabgleich": true}` | nächtlicher Abgleich: alles, was fehlt, wird gelöscht |
| `DELETE` | `/sync/{typ}/{rsr_id}` | – | Datensatz gelöscht oder nicht mehr freigegeben |
| `PUT` | `/wahlperiode` | `{"id","bezeichnung","von","bis"}` | beim Periodenwechsel (Vorstand wechselt dann automatisch) |
| `GET` | `/status` | – | Monitoring: Anzahl je Typ, letzte Läufe |

`{typ}`: `schule`, `vorstand` (Phase A), `sitzung` (C), `beschluss` (C/F), `wahl` (D).
Höchstens 5000 Datensätze je Aufruf. Alle Aufrufe sind idempotent (Schlüssel: `rsr_id`).

## Felder

Nur diese Felder werden gespeichert; alle anderen verwirft WordPress und nennt sie in
`verworfene_felder`.

**schule** – `rsr_id`, `name`\*, `schulform`\*, `ort`\*, `ortsteil`, `lat`, `lng`,
`delegierte_gemeldet` (bool)

**vorstand** – `rsr_id`, `rolle`\*, `rolle_key`, `reihenfolge`, `wahlperiode`\*, `amtszeit_von`,
`amtszeit_bis`, `funktions_email` (nur `@regionsschuelerrat.de`), `einwilligung_name` (bool),
`einwilligung_foto` (bool), `anzeigename` (nur gespeichert, wenn `einwilligung_name === true`),
`foto_url` (nur wenn `einwilligung_foto === true` und Host = Portal)

\* Pflichtfeld. Bool-Werte müssen echte JSON-Booleans sein (`"true"` als Text zählt nicht).

Das RSR-System setzt `einwilligung_name` nur auf `true`, wenn die dokumentierte Einwilligung
vollständig ist (unter 16 inkl. Erziehungsberechtigte). Ohne Einwilligung sollte es
`anzeigename` gar nicht erst senden; WordPress verwirft ihn zusätzlich.

## Antwort

```json
{"typ":"vorstand","angelegt":0,"aktualisiert":6,"geloescht":0,
 "abgelehnt":[],"verworfene_felder":["email"]}
```

Die Antwort enthält keine personenbezogenen Daten und kann vollständig ins RSR-Audit-Log.

## Beispiel

```bash
curl -u "rsr-system:$WP_APP_PASSWORD" -H 'Content-Type: application/json' \
  -X POST https://regionsschuelerrat.de/wp-json/rsr/v1/sync/schule \
  -d '{"items":[{"rsr_id":"s-001","name":"Gymnasium Beispiel","schulform":"Gymnasium","ort":"Hannover","delegierte_gemeldet":true}]}'
```
