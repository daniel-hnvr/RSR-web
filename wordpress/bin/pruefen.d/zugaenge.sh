# Prüfungen des Bereichs „zugaenge“ (wird von bin/pruefen.sh eingebunden). Stil: pruefe "Text" 'grep -q … <<<"$(curl -fsS …)"'
# s-001 hat laut sync-delegierter.json eine Person ohne Einwilligung (d-002) und zwei mit Einwilligung.
pruefe "Wer vertritt meine Schule: ohne Einwilligung nur die Rolle, mit Einwilligung der Name" 'S="$(curl -fsS "$WP_URL/wer-vertritt-meine-schule/?schule=s-001")"; grep -q "Ohne Namensnennung" <<<"$S" && grep -q "Mia A. (Beispiel)" <<<"$S" && ! grep -q "NICHT ANZEIGEN" <<<"$S"'
pruefe "Schul-Eintragung verlinkt ins RSR-System und hat kein Eingabefeld für einen Code" 'S="$(curl -fsS "$WP_URL/schul-eintragung/")"; grep -q "href=\"https://portal\.regionsschuelerrat\.de/schul-eintragung\"" <<<"$S" && ! grep -q "<input" <<<"$S"'
pruefe "Check-in verlinkt ins RSR-System und hat kein Eingabefeld für einen Code" 'S="$(curl -fsS "$WP_URL/check-in/")"; grep -q "href=\"https://portal\.regionsschuelerrat\.de/check-in\"" <<<"$S" && ! grep -q "<input" <<<"$S"'
