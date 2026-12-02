# Prüfungen des Bereichs „termine“ (wird von bin/pruefen.sh eingebunden). Stil: pruefe "Text" 'grep -q … <<<"$(curl -fsS …)"'
echo "== Termine, Beschlüsse, Wahlen"
pruefe "Sitzungskalender zeigt Beispielsitzung mit Tagesordnung" 'S="$(curl -fsS "$WP_URL/sitzungen/")"; grep -q "Vollversammlung mit Vorstandswahl" <<<"$S" && grep -q "class=\"sitzung__to\"" <<<"$S"'
pruefe "/sitzungen.ics liefert text/calendar mit Terminen (ohne Personendaten)" 'H="$(curl -fsS -D - -o /dev/null "$WP_URL/sitzungen.ics")"; C="$(curl -fsS "$WP_URL/sitzungen.ics")"; grep -qi "^content-type: text/calendar" <<<"$H" && grep -q "UID:s-2027-03-vv@" <<<"$C" && ! grep -q "(Beispiel)" <<<"$C"'
pruefe "Wahlergebnis ohne Freigabe wird nicht gezeigt (Hinweis statt Namen/Stimmen)" 'S="$(curl -fsS "$WP_URL/wahlen/")"; grep -q "Ergebnis wird nach Freigabe durch den Wahlausschuss veröffentlicht" <<<"$S" && ! grep -q "Ben W. (Beispiel)" <<<"$S" && grep -q "Johanna P. (Beispiel)" <<<"$S"'
