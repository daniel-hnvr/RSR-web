# Prüfungen des Bereichs „mitmachen“ (wird von bin/pruefen.sh eingebunden). Stil: pruefe "Text" 'grep -q … <<<"$(curl -fsS …)"'
echo "== Mitmachen (W3–W6)"
pruefe "Newsletter: Formular mit zwei Listen, Honeypot und eigener Aktion" '[ "$(grep -o "name=\"listen\[\]\"" <<<"$(curl -fsS "$WP_URL/newsletter/")" | wc -l)" -eq 2 ] && grep -q "class=\"rsr-hp\"" <<<"$(curl -fsS "$WP_URL/newsletter/")" && grep -q "value=\"rsr_newsletter\"" <<<"$(curl -fsS "$WP_URL/newsletter/")"'
pruefe "Positionen verlinken auf einen Beschluss im Archiv" 'grep -q "href=\"[^\"]*/beschluss-b-2026-07/\"" <<<"$(curl -fsS "$WP_URL/positionen/")"'
pruefe "Veranstaltungen: Liste wird vom Shortcode erzeugt, Wissen bietet die Vorlagen an" 'grep -q "data-rsr-veranstaltungen" <<<"$(curl -fsS "$WP_URL/veranstaltungen/")" && grep -q "mitmachen-vorlage-antrag" <<<"$(curl -fsS "$WP_URL/wissen/")"'
