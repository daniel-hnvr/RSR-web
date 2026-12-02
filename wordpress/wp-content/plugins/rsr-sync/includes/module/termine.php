<?php
/**
 * Shortcodes des Bereichs „termine“ – gleiches Markup wie tools/komponenten/termine.mjs.
 *
 *   [rsr_sitzungen]          Z4 Sitzungskalender (rsr_sitzung) mit Kalender-Abo /sitzungen.ics
 *   [rsr_beschluesse]        Z5 Beschlussarchiv (rsr_beschluss); mit ?beschluss=<id> die Detailansicht
 *   [rsr_beschluss id="…"]   Z5 Detail eines Beschlusses
 *   [rsr_wahlen]             Z6 Wahlen (rsr_wahl, rsr_kandidatur)
 *   [rsr_abstimmungen]       Z10 Abstimmungen (rsr_abstimmung)
 *
 * Außerdem: /sitzungen.ics (text/calendar, ohne Personendaten) und
 * /beschluss-<id>/ → 301 auf /beschluesse/?beschluss=<id> (Links aus dem Prototyp und von Positionen).
 * Zeitangaben aus dem RSR-System: Ortszeit Berlin („2026-12-08T17:30“), mit Versatz wird umgerechnet.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Daten ---------- */

/**
 * Alle veröffentlichten Datensätze eines Sync-Typs als Arrays mit den Feldnamen aus rsr_typen().
 * Personennamen nur mit Einwilligung (zweite Sicherung nach dem Sync).
 */
function rsr_termine_daten( string $typ ): array {
	$def = rsr_typen()[ $typ ] ?? null;
	if ( ! $def ) {
		return array();
	}
	$posts = get_posts(
		array(
			'post_type'      => $def['post_type'],
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		)
	);
	$liste = array();
	foreach ( $posts as $p ) {
		$d = array( 'rsr_id' => (string) get_post_meta( $p->ID, '_rsr_id', true ) );
		foreach ( $def['felder'] as $feld => $art ) {
			$d[ $feld ] = 'bool' === $art ? rsr_ja( $p->ID, $feld ) : rsr_feld( $p->ID, $feld );
		}
		foreach ( array_keys( $def['einwilligung'] ?? array() ) as $feld ) {
			$d[ $feld ] = ! empty( $d['einwilligung_name'] ) ? (string) rsr_feld( $p->ID, $feld ) : '';
		}
		$liste[] = $d;
	}
	return $liste;
}

/* ---------- Zeit ---------- */

function rsr_termine_tz(): DateTimeZone {
	return new DateTimeZone( 'Europe/Berlin' );
}

/** Zerlegt eine Zeitangabe (Berliner Ortszeit). H = null, wenn keine Uhrzeit angegeben ist. */
function rsr_termine_teile( $iso ): ?array {
	$iso = (string) $iso;
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/', $iso, $m ) ) {
		return null;
	}
	if ( ! isset( $m[4] ) || '' === $m[4] ) {
		return array( 'y' => (int) $m[1], 'mo' => (int) $m[2], 'd' => (int) $m[3], 'H' => null, 'M' => 0 );
	}
	try {
		$t = ( new DateTimeImmutable( $iso, rsr_termine_tz() ) )->setTimezone( rsr_termine_tz() );
	} catch ( Exception $e ) {
		return null;
	}
	return array( 'y' => (int) $t->format( 'Y' ), 'mo' => (int) $t->format( 'n' ), 'd' => (int) $t->format( 'j' ), 'H' => (int) $t->format( 'G' ), 'M' => (int) $t->format( 'i' ) );
}

function rsr_termine_datum_tag( $iso ): string {
	$t = rsr_termine_teile( $iso );
	if ( ! $t ) {
		return '';
	}
	$tage   = array( 'Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag' );
	$monate = array( 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	$wt     = (int) gmdate( 'w', gmmktime( 0, 0, 0, $t['mo'], $t['d'], $t['y'] ) );
	return sprintf( '%s, %d. %s %d', $tage[ $wt ], $t['d'], $monate[ $t['mo'] - 1 ], $t['y'] );
}

function rsr_termine_uhrzeit( $iso ): string {
	$t = rsr_termine_teile( $iso );
	return $t && null !== $t['H'] ? sprintf( '%02d:%02d Uhr', $t['H'], $t['M'] ) : '';
}

function rsr_termine_datum_zeit( $iso ): string {
	return implode( ', ', array_filter( array( rsr_termine_datum_tag( $iso ), rsr_termine_uhrzeit( $iso ) ) ) );
}

function rsr_termine_attr( $iso ): string {
	$t = rsr_termine_teile( $iso );
	if ( ! $t ) {
		return '';
	}
	return sprintf( '%04d-%02d-%02d', $t['y'], $t['mo'], $t['d'] ) . ( null !== $t['H'] ? sprintf( 'T%02d:%02d', $t['H'], $t['M'] ) : '' );
}

function rsr_termine_hat_zeit( $iso ): bool {
	$t = rsr_termine_teile( $iso );
	return $t && null !== $t['H'];
}

/* ---------- Links (passend zum Prototyp: beschlussLink / sitzungLink in termine.mjs) ---------- */

function rsr_beschluss_link( string $id ): string {
	return add_query_arg( 'beschluss', rawurlencode( $id ), home_url( '/beschluesse/' ) );
}

function rsr_sitzung_link( string $id ): string {
	return home_url( '/sitzungen/#sitzung-' . $id );
}

/* ---------- Kleine Bausteine ---------- */

function rsr_termine_absaetze( $text ): string {
	$html = '';
	foreach ( preg_split( '/\r?\n/', (string) $text ) as $z ) {
		$z = trim( $z );
		if ( '' !== $z ) {
			$html .= '<p>' . esc_html( $z ) . '</p>';
		}
	}
	return $html;
}

function rsr_termine_zeilen( $text ): array {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', (string) $text ) ), 'strlen' ) );
}

function rsr_termine_anteil( int $n, int $summe ): int {
	return $summe > 0 ? (int) round( $n / $summe * 100 ) : 0;
}

function rsr_termine_balken( int $anteil ): string {
	return sprintf( '<span class="balken" aria-hidden="true"><span class="balken__wert" style="width:%1$d%%"></span></span><span class="balken__zahl">%1$d %%</span>', $anteil );
}

/* ---------- Z4 Sitzungen ---------- */

function rsr_termine_sitzung_html( array $s, bool $vergangen ): string {
	$t      = rsr_termine_teile( $s['beginn'] );
	$kurz   = array( 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez' );
	$to     = rsr_termine_zeilen( $s['tagesordnung'] ?? '' );
	$ende   = rsr_termine_hat_zeit( $s['ende'] ?? '' ) ? sprintf( ' bis <time datetime="%s">%s</time>', esc_attr( rsr_termine_attr( $s['ende'] ) ), esc_html( rsr_termine_uhrzeit( $s['ende'] ) ) ) : '';
	$ort    = array_filter( array( (string) ( $s['ort'] ?? '' ), (string) ( $s['adresse'] ?? '' ) ) );
	$html   = '<li class="sitzung" id="sitzung-' . esc_attr( $s['rsr_id'] ) . '">' . "\n";
	$html  .= sprintf( '  <p class="sitzung__datum" aria-hidden="true"><strong>%d</strong><span>%s</span></p>', $t['d'], $kurz[ $t['mo'] - 1 ] ) . "\n";
	$html  .= '  <div class="sitzung__text">' . "\n";
	$html  .= sprintf( '    <p class="meta"><span class="tag">%s</span> %s</p>', esc_html( $s['art'] ?: 'Sitzung' ), ! empty( $s['oeffentlich'] ) ? '<span class="tag">öffentlich</span>' : '<span class="tag tag--grau">nicht öffentlich</span>' ) . "\n";
	$html  .= '    <h3>' . esc_html( $s['titel'] ) . '</h3>' . "\n";
	$html  .= sprintf( '    <p class="sitzung__zeit"><time datetime="%s">%s</time>%s</p>', esc_attr( rsr_termine_attr( $s['beginn'] ) ), esc_html( rsr_termine_datum_zeit( $s['beginn'] ) ), $ende ) . "\n";
	if ( $ort ) {
		$html .= '    <p class="sitzung__ort">' . implode( '<br>', array_map( 'esc_html', $ort ) ) . '</p>' . "\n";
	}
	if ( $to ) {
		$html .= sprintf( '    <details class="sitzung__to"><summary>Tagesordnung<span class="sr-only"> %s</span></summary><ol>%s</ol></details>', esc_html( $s['titel'] ), implode( '', array_map( fn( $x ) => '<li>' . esc_html( $x ) . '</li>', $to ) ) ) . "\n";
	}
	if ( $vergangen ) {
		$html .= ! empty( $s['protokoll_freigegeben'] ) && ! empty( $s['protokoll_url'] )
			? sprintf( '    <p class="sitzung__protokoll"><a href="%s">Protokoll herunterladen<span class="sr-only"> (%s)</span></a> <span class="klein">(PDF)</span></p>', esc_url( $s['protokoll_url'] ), esc_html( $s['titel'] ) ) . "\n"
			: '    <p class="sitzung__protokoll klein">Das Protokoll wird nach der Freigabe veröffentlicht.</p>' . "\n";
	}
	return $html . "  </div>\n</li>";
}

add_shortcode(
	'rsr_sitzungen',
	function () {
		$liste  = array_filter( rsr_termine_daten( 'sitzung' ), fn( $s ) => (bool) rsr_termine_teile( $s['beginn'] ) );
		$jetzt  = wp_date( 'Y-m-d\TH:i', null, rsr_termine_tz() );
		$vorbei = fn( $s ) => ( rsr_termine_hat_zeit( $s['ende'] ) ? rsr_termine_attr( $s['ende'] ) : rsr_termine_attr( $s['beginn'] ) ) < $jetzt;
		$kommend   = array_values( array_filter( $liste, fn( $s ) => ! $vorbei( $s ) ) );
		$vergangen = array_values( array_filter( $liste, $vorbei ) );
		usort( $kommend, fn( $a, $b ) => strcmp( rsr_termine_attr( $a['beginn'] ), rsr_termine_attr( $b['beginn'] ) ) );
		usort( $vergangen, fn( $a, $b ) => strcmp( rsr_termine_attr( $b['beginn'] ), rsr_termine_attr( $a['beginn'] ) ) );
		$ics    = home_url( '/sitzungen.ics' );
		$webcal = preg_replace( '#^https?:#', 'webcal:', $ics );

		$html  = "<h2>Kommende Sitzungen</h2>\n";
		$html .= $kommend ? "<ul class=\"sitzungen\">\n" . implode( "\n", array_map( fn( $s ) => rsr_termine_sitzung_html( $s, false ), $kommend ) ) . "\n</ul>" : '<p>Zurzeit sind keine Sitzungen geplant.</p>';
		$html .= '
<h2 id="kalender-abo">Kalender abonnieren</h2>
<p>Mit dem Kalender-Abo stehen alle Sitzungen automatisch in deinem Kalender auf dem Handy oder Computer. Verschiebt sich ein Termin, aktualisiert sich dein Kalender von selbst.</p>
<div class="btn-reihe"><a class="btn" href="' . esc_url( $webcal, array( 'webcal' ) ) . '">Kalender abonnieren</a><a class="btn btn--rahmen" href="' . esc_url( $ics ) . '" download="sitzungen.ics">Kalenderdatei herunterladen<span class="sr-only"> (ICS)</span></a></div>
<div class="feld termine-abo">
  <label for="termine-abo-adresse">Adresse zum Abonnieren</label>
  <p class="hilfe" id="termine-abo-hilfe">Diese Adresse fügst du in deiner Kalender-App ein, wenn der Knopf nicht funktioniert.</p>
  <div class="termine-abo__zeile"><input type="text" id="termine-abo-adresse" value="' . esc_attr( $ics ) . '" readonly aria-describedby="termine-abo-hilfe"><button class="btn btn--rahmen" type="button" data-rsr-kopieren="termine-abo-adresse" hidden>Adresse kopieren</button></div>
</div>
<ul>
  <li><strong>iPhone, iPad und Mac:</strong> Tipp auf „Kalender abonnieren“ und bestätige das Abo.</li>
  <li><strong>Android und Google Kalender:</strong> Öffne Google Kalender im Browser, wähl bei „Weitere Kalender“ das Plus und dann „Per URL“. Füg dort die Adresse ein.</li>
  <li><strong>Outlook:</strong> Kalender hinzufügen, „Aus dem Internet abonnieren“ wählen und die Adresse einfügen.</li>
</ul>
<p class="klein">Der Kalender enthält nur Termine, Orte und Tagesordnungen, keine Namen oder andere persönliche Daten. Er wird alle zwölf Stunden aktualisiert.</p>
<h2>Vergangene Sitzungen</h2>
';
		$html .= $vergangen ? "<ul class=\"sitzungen sitzungen--vergangen\">\n" . implode( "\n", array_map( fn( $s ) => rsr_termine_sitzung_html( $s, true ), $vergangen ) ) . "\n</ul>" : '<p>Noch keine vergangenen Sitzungen.</p>';
		$html .= "\n" . '<p>Alle Beschlüsse findest du im <a href="' . esc_url( home_url( '/beschluesse/' ) ) . '">Beschlussarchiv</a>.</p>';
		return $html;
	}
);

/* ---------- iCal-Feed /sitzungen.ics (RFC 5545) ---------- */

function rsr_termine_ics_text( $s ): string {
	return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\\;', '\\,', '\\n', '\\n' ), (string) $s );
}

/** Faltet Zeilen auf höchstens 75 Oktette, ohne UTF-8-Zeichen zu zerteilen. */
function rsr_termine_ics_falten( string $zeile ): string {
	$teile  = array();
	$grenze = 75;
	while ( strlen( $zeile ) > $grenze ) {
		$i = $grenze;
		while ( $i > 0 && ( ord( $zeile[ $i ] ) & 0xC0 ) === 0x80 ) {
			--$i; // nicht mitten in einem UTF-8-Zeichen trennen
		}
		$teile[] = substr( $zeile, 0, $i );
		$zeile   = substr( $zeile, $i );
		$grenze  = 74;
	}
	$teile[] = $zeile;
	return implode( "\r\n ", $teile );
}

function rsr_termine_ics_zeit( $iso ): string {
	$t = rsr_termine_teile( $iso );
	return sprintf( '%04d%02d%02dT%02d%02d00', $t['y'], $t['mo'], $t['d'], (int) $t['H'], $t['M'] );
}

function rsr_sitzungen_ics(): string {
	$home  = untrailingslashit( home_url() );
	$dom   = (string) rsr_config( 'domain' );
	$stamp = gmdate( 'Ymd\THis\Z' );
	$z     = array(
		'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Regionsschuelerrat Hannover//Sitzungskalender//DE', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
		'X-WR-CALNAME:Sitzungen des Regionsschülerrats Hannover', 'X-WR-TIMEZONE:Europe/Berlin',
		'REFRESH-INTERVAL;VALUE=DURATION:PT12H', 'X-PUBLISHED-TTL:PT12H',
		'BEGIN:VTIMEZONE', 'TZID:Europe/Berlin',
		'BEGIN:DAYLIGHT', 'TZOFFSETFROM:+0100', 'TZOFFSETTO:+0200', 'TZNAME:CEST', 'DTSTART:19700329T020000', 'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU', 'END:DAYLIGHT',
		'BEGIN:STANDARD', 'TZOFFSETFROM:+0200', 'TZOFFSETTO:+0100', 'TZNAME:CET', 'DTSTART:19701025T030000', 'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU', 'END:STANDARD',
		'END:VTIMEZONE',
	);
	$liste = array_filter( rsr_termine_daten( 'sitzung' ), fn( $s ) => (bool) rsr_termine_teile( $s['beginn'] ) );
	usort( $liste, fn( $a, $b ) => strcmp( rsr_termine_attr( $a['beginn'] ), rsr_termine_attr( $b['beginn'] ) ) );
	foreach ( $liste as $s ) {
		$to     = rsr_termine_zeilen( $s['tagesordnung'] ?? '' );
		$beschr = array( sprintf( '%s (%s)', $s['art'] ?: 'Sitzung', ! empty( $s['oeffentlich'] ) ? 'öffentlich' : 'nicht öffentlich' ) );
		if ( $to ) {
			$beschr = array_merge( $beschr, array( '', 'Tagesordnung:' ), array_map( fn( $x, $i ) => ( $i + 1 ) . '. ' . $x, $to, array_keys( $to ) ) );
		}
		$beginn = rsr_termine_ics_zeit( $s['beginn'] );
		if ( rsr_termine_hat_zeit( $s['ende'] ) ) {
			$ende = rsr_termine_ics_zeit( $s['ende'] );
		} else {
			$b    = rsr_termine_teile( $s['beginn'] );
			$ende = gmdate( 'Ymd\THis', gmmktime( (int) $b['H'] + 2, $b['M'], 0, $b['mo'], $b['d'], $b['y'] ) );
		}
		$ort = implode( ', ', array_filter( array( (string) $s['ort'], (string) $s['adresse'] ) ) );
		$z[] = 'BEGIN:VEVENT';
		$z[] = 'UID:' . $s['rsr_id'] . '@' . $dom;
		$z[] = 'DTSTAMP:' . $stamp;
		$z[] = 'DTSTART;TZID=Europe/Berlin:' . $beginn;
		$z[] = 'DTEND;TZID=Europe/Berlin:' . $ende;
		$z[] = 'SUMMARY:' . rsr_termine_ics_text( $s['titel'] );
		if ( $ort ) {
			$z[] = 'LOCATION:' . rsr_termine_ics_text( $ort );
		}
		$z[] = 'DESCRIPTION:' . rsr_termine_ics_text( implode( "\n", $beschr ) );
		$z[] = 'CATEGORIES:' . rsr_termine_ics_text( $s['art'] ?: 'Sitzung' );
		$z[] = 'CLASS:PUBLIC';
		$z[] = 'TRANSP:OPAQUE';
		$z[] = 'URL:' . $home . '/sitzungen/#sitzung-' . $s['rsr_id'];
		$z[] = 'END:VEVENT';
	}
	$z[] = 'END:VCALENDAR';
	return implode( "\r\n", array_map( 'rsr_termine_ics_falten', $z ) ) . "\r\n";
}

/*
 * /sitzungen.ics und /beschluss-<id>/ ohne Rewrite-Regeln: früh in parse_request,
 * damit redirect_canonical /sitzungen.ics nicht auf die Seite /sitzungen/ „rät“.
 */
add_action(
	'parse_request',
	function ( WP $wp ) {
		$pfad = trim( (string) $wp->request, '/' );
		if ( 'sitzungen.ics' === $pfad ) {
			header( 'Content-Type: text/calendar; charset=utf-8' );
			header( 'Content-Disposition: inline; filename="sitzungen.ics"' );
			header( 'Cache-Control: public, max-age=3600' );
			header( 'X-Robots-Tag: noindex' );
			echo rsr_sitzungen_ics(); // phpcs:ignore WordPress.Security.EscapeOutput -- text/calendar, Werte in rsr_termine_ics_text() maskiert
			exit;
		}
		if ( preg_match( '/^beschluss-([a-z0-9_-]+)$/', $pfad, $m ) ) {
			wp_safe_redirect( rsr_beschluss_link( $m[1] ), 301 );
			exit;
		}
	},
	1
);

/* ---------- Z5 Beschlüsse ---------- */

function rsr_termine_beschluss_html( ?array $b ): string {
	if ( ! $b ) {
		return '<p>Diesen Beschluss gibt es nicht oder er ist nicht öffentlich. <a href="' . esc_url( home_url( '/beschluesse/' ) ) . '">Zum Beschlussarchiv</a></p>';
	}
	$sitzung = null;
	foreach ( rsr_termine_daten( 'sitzung' ) as $s ) {
		if ( $s['rsr_id'] === $b['sitzung_rsr_id'] ) {
			$sitzung = $s;
		}
	}
	$html  = '<article class="beschluss" id="beschluss-' . esc_attr( $b['rsr_id'] ) . '">' . "\n";
	$html .= sprintf( '  <p class="meta">Beschluss Nr. %s · <time datetime="%s">%s</time>%s</p>', esc_html( $b['nummer'] ?: '–' ), esc_attr( $b['datum'] ), esc_html( rsr_termine_datum_tag( $b['datum'] ) ), $b['thema'] ? ' · <span class="tag">' . esc_html( $b['thema'] ) . '</span>' : '' ) . "\n";
	$html .= '  <h2 class="beschluss__titel">' . esc_html( $b['titel'] ) . "</h2>\n";
	$html .= "  <h3>Beschlusstext</h3>\n  " . ( rsr_termine_absaetze( $b['text'] ) ?: '<p>Der Wortlaut folgt.</p>' ) . "\n";
	if ( $b['begruendung'] ) {
		$html .= "  <h3>Begründung</h3>\n  " . rsr_termine_absaetze( $b['begruendung'] ) . "\n";
	}
	if ( $b['ergebnis'] ) {
		$html .= "  <h3>Abstimmungsergebnis</h3>\n  <p>" . esc_html( $b['ergebnis'] ) . "</p>\n";
	}
	if ( $sitzung ) {
		$html .= sprintf( "  <h3>Sitzung</h3>\n  <p><a href=\"%s\">%s</a>, %s</p>\n", esc_url( rsr_sitzung_link( $sitzung['rsr_id'] ) ), esc_html( $sitzung['titel'] ), esc_html( rsr_termine_datum_tag( $sitzung['beginn'] ) ) );
	}
	if ( $b['pdf_url'] ) {
		$html .= sprintf( "  <h3>Dokument</h3>\n  <p class=\"beschluss__pdf\"><a class=\"btn btn--rahmen\" href=\"%s\">Beschluss als PDF herunterladen</a>%s</p>\n", esc_url( $b['pdf_url'] ), $b['signiert'] ? ' <span class="tag beschluss__signiert">PAdES-signiertes PDF</span>' : '' );
		if ( $b['signiert'] ) {
			$html .= "  <p class=\"klein\">Das PDF ist elektronisch signiert (PAdES). Die Signatur belegt, dass das Dokument seit der Unterzeichnung nicht verändert wurde. Sie können sie zum Beispiel im Adobe Acrobat Reader prüfen.</p>\n";
		}
	}
	$html .= '  <p class="beschluss__zurueck"><a href="' . esc_url( home_url( '/beschluesse/' ) ) . '">Zurück zum Beschlussarchiv</a></p>' . "\n</article>";
	return $html;
}

function rsr_termine_beschluss_finden( string $id ): ?array {
	foreach ( rsr_termine_daten( 'beschluss' ) as $b ) {
		if ( $b['rsr_id'] === $id ) {
			return $b;
		}
	}
	return null;
}

function rsr_termine_beschluss_param(): string {
	return isset( $_GET['beschluss'] ) ? sanitize_key( wp_unslash( $_GET['beschluss'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
}

add_shortcode(
	'rsr_beschluss',
	fn( $a ) => rsr_termine_beschluss_html( rsr_termine_beschluss_finden( sanitize_key( shortcode_atts( array( 'id' => '' ), $a )['id'] ) ) )
);

add_shortcode(
	'rsr_beschluesse',
	function () {
		$id = rsr_termine_beschluss_param();
		if ( '' !== $id ) {
			return rsr_termine_beschluss_html( rsr_termine_beschluss_finden( $id ) );
		}
		$liste = rsr_termine_daten( 'beschluss' );
		usort( $liste, fn( $a, $b ) => strcmp( (string) $b['datum'], (string) $a['datum'] ) ?: strcmp( (string) $b['nummer'], (string) $a['nummer'] ) );
		$jahre  = array_values( array_unique( array_map( fn( $b ) => substr( (string) $b['datum'], 0, 4 ), $liste ) ) );
		$themen = array_values( array_unique( array_filter( array_column( $liste, 'thema' ) ) ) );
		rsort( $jahre );
		sort( $themen, SORT_LOCALE_STRING );

		// Filter ohne JavaScript (GET); mit JavaScript filtert termine.js sofort.
		$q       = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$f_jahr  = isset( $_GET['jahr'] ) ? sanitize_text_field( wp_unslash( $_GET['jahr'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$f_thema = isset( $_GET['thema'] ) ? sanitize_text_field( wp_unslash( $_GET['thema'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$suche   = fn( $b ) => implode( ' ', array_filter( array( $b['titel'], $b['nummer'], $b['thema'], $b['text'], $b['begruendung'] ) ) );
		$passt   = fn( $b ) => ( '' === $q || false !== mb_stripos( remove_accents( $suche( $b ) ), remove_accents( $q ) ) )
			&& ( '' === $f_jahr || substr( (string) $b['datum'], 0, 4 ) === $f_jahr )
			&& ( '' === $f_thema || $b['thema'] === $f_thema );
		$option  = fn( $wert, $aktiv ) => sprintf( '<option%s>%s</option>', selected( $wert, $aktiv, false ), esc_html( $wert ) );
		$n       = count( array_filter( $liste, $passt ) );

		$html  = '<form class="filter termine-filter" data-rsr-beschlussfilter method="get" role="search" aria-label="Beschlüsse durchsuchen">' . "\n";
		$html .= '  <div class="feld"><label for="bf-q">Stichwort</label><input type="search" id="bf-q" name="q" autocomplete="off" value="' . esc_attr( $q ) . '"></div>' . "\n";
		$html .= '  <div class="feld"><label for="bf-jahr">Jahr</label><select id="bf-jahr" name="jahr"><option value="">Alle Jahre</option>' . implode( '', array_map( fn( $j ) => $option( $j, $f_jahr ), $jahre ) ) . '</select></div>' . "\n";
		$html .= '  <div class="feld"><label for="bf-thema">Thema</label><select id="bf-thema" name="thema"><option value="">Alle Themen</option>' . implode( '', array_map( fn( $t ) => $option( $t, $f_thema ), $themen ) ) . '</select></div>' . "\n";
		$html .= '  <div class="btn-reihe"><button class="btn" type="submit">Suchen</button><a class="btn btn--rahmen" href="' . esc_url( home_url( '/beschluesse/' ) ) . '">Zurücksetzen</a></div>' . "\n</form>\n";
		$html .= "<h2 class=\"sr-only\">Beschlüsse</h2>\n";
		$html .= '<p class="ergebnis-info" data-rsr-beschluss-ergebnis aria-live="polite">' . esc_html( 1 === $n ? '1 Beschluss gefunden' : $n . ' Beschlüsse gefunden' ) . "</p>\n";
		$html .= "<ul class=\"liste beschluesse\">\n";
		foreach ( $liste as $b ) {
			$html .= sprintf(
				'<li data-rsr-beschluss data-jahr="%1$s" data-thema="%2$s" data-suche="%3$s"%4$s>
  <p class="meta">Nr. %5$s · <time datetime="%6$s">%7$s</time>%8$s</p>
  <h3><a href="%9$s">%10$s</a></h3>
  %11$s
</li>' . "\n",
				esc_attr( substr( (string) $b['datum'], 0, 4 ) ),
				esc_attr( (string) $b['thema'] ),
				esc_attr( $suche( $b ) ),
				$passt( $b ) ? '' : ' hidden',
				esc_html( $b['nummer'] ?: '–' ),
				esc_attr( $b['datum'] ),
				esc_html( rsr_datum_lang( (string) $b['datum'] ) ),
				$b['thema'] ? ' · <span class="tag">' . esc_html( $b['thema'] ) . '</span>' : '',
				esc_url( rsr_beschluss_link( $b['rsr_id'] ) ),
				esc_html( $b['titel'] ),
				$b['ergebnis'] ? '<p class="beschluss__ergebnis">' . esc_html( $b['ergebnis'] ) . '</p>' : ''
			);
		}
		return $html . '</ul>';
	}
);

/* Seitentitel der Detailansicht: „Beschluss 2026/07 – …“ statt „Beschlussarchiv“ */
add_filter(
	'document_title_parts',
	function ( array $teile ) {
		$id = rsr_termine_beschluss_param();
		if ( '' !== $id && is_page( 'beschluesse' ) ) {
			$b = rsr_termine_beschluss_finden( $id );
			if ( $b ) {
				$teile['title'] = 'Beschluss ' . $b['nummer'] . ': ' . $b['titel'];
			}
		}
		return $teile;
	}
);

/* ---------- Z6 Wahlen ---------- */

function rsr_termine_name_oder_rolle( array $k ): string {
	return ! empty( $k['einwilligung_name'] ) && '' !== (string) $k['anzeigename'] ? esc_html( $k['anzeigename'] ) : '<span class="nebentext">Ohne Namensnennung</span>';
}

function rsr_termine_nach_amt( array $liste ): array {
	$m = array();
	foreach ( $liste as $k ) {
		$m[ (string) $k['amt'] ][] = $k;
	}
	return $m;
}

add_shortcode(
	'rsr_wahlen',
	function () {
		$wahlen = rsr_termine_daten( 'wahl' );
		$alle_k = rsr_termine_daten( 'kandidatur' );
		$kand   = function ( $w ) use ( $alle_k ) {
			$l = array_values( array_filter( $alle_k, fn( $k ) => $k['wahl_rsr_id'] === $w['rsr_id'] ) );
			usort( $l, fn( $a, $b ) => (int) $a['reihenfolge'] <=> (int) $b['reihenfolge'] );
			return $l;
		};
		$kommend = array_values( array_filter( $wahlen, fn( $w ) => 'abgeschlossen' !== $w['status'] ) );
		$fertig  = array_values( array_filter( $wahlen, fn( $w ) => 'abgeschlossen' === $w['status'] ) );
		usort( $kommend, fn( $a, $b ) => strcmp( (string) $a['datum'], (string) $b['datum'] ) );
		usort( $fertig, fn( $a, $b ) => strcmp( (string) $b['datum'], (string) $a['datum'] ) );

		$teile = array();
		foreach ( $kommend as $w ) {
			$ks    = $kand( $w );
			$frist = '';
			if ( rsr_termine_teile( $w['frist'] ) ) {
				$tag   = substr( rsr_termine_attr( $w['frist'] ), 0, 10 );
				$vers  = ( new DateTimeImmutable( $tag . ' 23:59', rsr_termine_tz() ) )->format( 'P' );
				$frist = sprintf( '<li><span class="label">Kandidatur-Frist</span><strong><time datetime="%s">%s</time></strong><span class="frist"><span data-rsr-countdown="%s">bis %s</span></span></li>', esc_attr( rsr_termine_attr( $w['frist'] ) ), esc_html( rsr_termine_datum_tag( $w['frist'] ) ), esc_attr( $tag . 'T23:59:00' . $vers ), esc_html( rsr_datum_lang( $tag ) ) );
			}
			$wtag = rsr_termine_teile( $w['datum'] ) ? sprintf( '<li><span class="label">Wahltag</span><strong><time datetime="%s">%s</time></strong>%s</li>', esc_attr( rsr_termine_attr( $w['datum'] ) ), esc_html( rsr_termine_datum_tag( $w['datum'] ) ), $w['gremium'] ? '<span>' . esc_html( $w['gremium'] ) . '</span>' : '' ) : '';
			$t     = '<h2>' . esc_html( $w['titel'] ) . "</h2>\n" . ( $w['beschreibung'] ? rsr_termine_absaetze( $w['beschreibung'] ) : '' ) . "\n";
			$t    .= "<h3>Zeitplan</h3>\n<ol class=\"zeitleiste\">" . $frist . $wtag . '<li><span class="label">Ergebnis</span><strong>Nach Freigabe durch den Wahlausschuss</strong><span>auf dieser Seite</span></li></ol>' . "\n";
			$t    .= "<h3>So kandidierst du</h3>\n" . '<p>Kandidieren können alle Delegierten der Mitgliedsschulen. Deine Kandidatur meldest du bis zur Frist im RSR-System an, über den Login für Delegierte. Noch nicht Delegierte*r? Wie du in den RSR kommst, steht unter <a href="' . esc_url( home_url( '/mitmachen/' ) ) . '">Mitmachen</a>.</p>' . "\n";
			$t    .= "<h3>Kandidierende</h3>\n";
			if ( $ks ) {
				$aemter = array();
				foreach ( rsr_termine_nach_amt( $ks ) as $amt => $liste ) {
					$aemter[] = '<h4>' . esc_html( $amt ) . "</h4>\n<ul class=\"kandidaturen\">" . implode( '', array_map( fn( $k ) => '<li>' . rsr_termine_name_oder_rolle( $k ) . ( ! empty( $k['einwilligung_name'] ) && $k['schule'] ? '<span class="klein">' . esc_html( $k['schule'] ) . '</span>' : '' ) . '</li>', $liste ) ) . '</ul>';
				}
				$t .= implode( "\n", $aemter ) . "\n" . '<p class="klein">Die Liste ist vorläufig, bis die Frist endet. Namen zeigen wir nur, wenn die Kandidierenden eingewilligt haben.</p>';
			} else {
				$t .= '<p>Bisher gibt es noch keine Kandidaturen.</p>';
			}
			$teile[] = $t;
		}
		$html  = $teile ? implode( "\n", $teile ) : "<h2>Nächste Wahl</h2>\n<p>Zurzeit ist keine Wahl angesetzt.</p>";
		$html .= "\n<h2>Ergebnisse vergangener Wahlen</h2>\n";
		if ( ! $fertig ) {
			return $html . '<p>Noch keine Ergebnisse.</p>';
		}
		$teile = array();
		foreach ( $fertig as $w ) {
			$kopf = '<h3>' . esc_html( $w['titel'] ) . "</h3>\n<p class=\"meta\">" . ( rsr_termine_teile( $w['datum'] ) ? sprintf( '<time datetime="%s">%s</time>', esc_attr( rsr_termine_attr( $w['datum'] ) ), esc_html( rsr_termine_datum_tag( $w['datum'] ) ) ) : '' ) . ( $w['gremium'] ? ' · ' . esc_html( $w['gremium'] ) : '' ) . '</p>';
			if ( empty( $w['ergebnis_freigegeben'] ) ) {
				// Ohne Freigabe: keine Stimmen, keine Namen.
				$teile[] = $kopf . "\n" . '<p class="hinweis hinweis--info">Ergebnis wird nach Freigabe durch den Wahlausschuss veröffentlicht.</p>';
				continue;
			}
			$tabellen = array();
			foreach ( rsr_termine_nach_amt( $kand( $w ) ) as $amt => $ks ) {
				$summe = array_sum( array_map( fn( $k ) => (int) $k['stimmen'], $ks ) );
				usort( $ks, fn( $a, $b ) => (int) $b['stimmen'] <=> (int) $a['stimmen'] );
				$reihen = array();
				foreach ( $ks as $k ) {
					$reihen[] = sprintf( '  <tr%s><th scope="row">%s</th><td>%d</td><td class="ergebnis-tabelle__anteil">%s</td><td>%s</td></tr>', ! empty( $k['gewaehlt'] ) ? ' class="ist-gewaehlt"' : '', rsr_termine_name_oder_rolle( $k ), (int) $k['stimmen'], rsr_termine_balken( rsr_termine_anteil( (int) $k['stimmen'], $summe ) ), ! empty( $k['gewaehlt'] ) ? '<strong>gewählt</strong>' : 'nicht gewählt' );
				}
				$tabellen[] = sprintf(
					'<div class="tabelle-scroll" tabindex="0" role="region" aria-label="%s"><table class="ergebnis-tabelle">
  <caption>%s</caption>
  <thead><tr><th scope="col">Kandidatur</th><th scope="col">Stimmen</th><th scope="col">Anteil</th><th scope="col">Ergebnis</th></tr></thead>
  <tbody>
%s
  </tbody>
</table></div>',
					esc_attr( 'Ergebnis ' . $w['titel'] . ': ' . $amt ),
					esc_html( $amt ),
					implode( "\n", $reihen )
				);
			}
			$teile[] = $kopf . "\n" . ( $w['ergebnis'] ? '<p>' . esc_html( $w['ergebnis'] ) . '</p>' : '' ) . "\n" . implode( "\n", $tabellen );
		}
		return $html . implode( "\n", $teile );
	}
);

/* ---------- Z10 Abstimmungen ---------- */

add_shortcode(
	'rsr_abstimmungen',
	function () {
		$alle        = rsr_termine_daten( 'abstimmung' );
		$beschluesse = rsr_termine_daten( 'beschluss' );
		$laufend     = array_values( array_filter( $alle, fn( $a ) => 'laufend' === $a['status'] ) );
		$fertig      = array_values( array_filter( $alle, fn( $a ) => 'abgeschlossen' === $a['status'] ) );
		usort( $laufend, fn( $a, $b ) => strcmp( (string) $a['ende'], (string) $b['ende'] ) );
		usort( $fertig, fn( $a, $b ) => strcmp( (string) ( $b['ende'] ?: $b['beginn'] ), (string) ( $a['ende'] ?: $a['beginn'] ) ) );
		$einstieg = untrailingslashit( (string) rsr_config( 'system_login_url' ) ) . '/abstimmung';

		$html = '<h2>So stimmst du ab</h2>
<ol class="schritte">
  <li><div><h3>Code bekommen</h3><p>Deinen Abstimmungs-Code bekommst du in der Sitzung oder mit der Einladung zur Abstimmung. Gib ihn nicht weiter.</p></div></li>
  <li><div><h3>Im RSR-System abstimmen</h3><p>Öffne die Abstimmung im RSR-System und gib dort deinen Code ein. Auf dieser Homepage gibst du keinen Code ein.</p></div></li>
  <li><div><h3>Anonym bleiben</h3><p>Deine Stimme wird ohne deinen Namen gespeichert. Der Code zeigt nur, dass du abstimmen darfst, nicht wie du abgestimmt hast.</p></div></li>
</ol>
<p class="termine-einstieg"><a class="btn btn--gelb" href="' . esc_url( $einstieg ) . '">' . rsr_icon( 'login' ) . 'Zur Abstimmung im RSR-System</a></p>
<h2>Laufende Abstimmungen</h2>
';
		if ( $laufend ) {
			$html .= '<ul class="liste">';
			foreach ( $laufend as $a ) {
				// Laufend: nie Zwischenstände zeigen.
				$html .= "<li>\n" . ( $a['gremium'] ? '  <p class="meta">' . esc_html( $a['gremium'] ) . "</p>\n" : '' )
					. '  <h3>' . esc_html( $a['titel'] ) . "</h3>\n"
					. ( $a['frage'] ? '  <p>' . esc_html( $a['frage'] ) . "</p>\n" : '' )
					. ( rsr_termine_teile( $a['ende'] ) ? sprintf( '  <p class="abstimmung__ende">Abstimmen bis <time datetime="%s">%s</time></p>', esc_attr( rsr_termine_attr( $a['ende'] ) ), esc_html( rsr_termine_datum_zeit( $a['ende'] ) ) ) . "\n" : '' )
					. '</li>';
			}
			$html .= '</ul>';
		} else {
			$html .= '<p>Gerade läuft keine Abstimmung.</p>';
		}
		$html .= "\n<h2>Ergebnisse</h2>\n";
		if ( ! $fertig ) {
			return $html . '<p>Noch keine abgeschlossenen Abstimmungen.</p>';
		}
		$html .= '<ul class="liste">';
		foreach ( $fertig as $a ) {
			$z     = array( array( 'Ja', (int) $a['ja'] ), array( 'Nein', (int) $a['nein'] ), array( 'Enthaltung', (int) $a['enthaltung'] ) );
			$summe = (int) $a['ja'] + (int) $a['nein'] + (int) $a['enthaltung'];
			$wann  = $a['ende'] ?: $a['beginn'];
			$b     = null;
			foreach ( $beschluesse as $x ) {
				if ( $x['rsr_id'] === $a['beschluss_rsr_id'] ) {
					$b = $x;
				}
			}
			$html .= "<li>\n  <p class=\"meta\">" . ( rsr_termine_teile( $wann ) ? sprintf( '<time datetime="%s">%s</time>', esc_attr( rsr_termine_attr( $wann ) ), esc_html( rsr_termine_datum_tag( $wann ) ) ) : '' ) . ( $a['gremium'] ? ' · ' . esc_html( $a['gremium'] ) : '' ) . "</p>\n";
			$html .= '  <h3>' . esc_html( $a['titel'] ) . "</h3>\n" . ( $a['frage'] ? '  <p>' . esc_html( $a['frage'] ) . "</p>\n" : '' );
			$html .= sprintf( '  <div class="tabelle-scroll" tabindex="0" role="region" aria-label="%s"><table class="ergebnis-tabelle">', esc_attr( 'Ergebnis: ' . $a['titel'] ) ) . "\n";
			$html .= '    <caption class="sr-only">Ergebnis: ' . esc_html( $a['titel'] ) . "</caption>\n";
			$html .= "    <thead><tr><th scope=\"col\">Antwort</th><th scope=\"col\">Stimmen</th><th scope=\"col\">Anteil</th></tr></thead>\n    <tbody>";
			foreach ( $z as $zeile ) {
				$html .= sprintf( '<tr><th scope="row">%s</th><td>%d</td><td class="ergebnis-tabelle__anteil">%s</td></tr>', $zeile[0], $zeile[1], rsr_termine_balken( rsr_termine_anteil( $zeile[1], $summe ) ) );
			}
			$html .= "</tbody>\n  </table></div>\n";
			if ( $b ) {
				$html .= sprintf( '  <p><a href="%s">Zum Beschluss Nr. %s<span class="sr-only">: %s</span></a></p>', esc_url( rsr_beschluss_link( $b['rsr_id'] ) ), esc_html( (string) $b['nummer'] ), esc_html( $b['titel'] ) ) . "\n";
			}
			$html .= '</li>';
		}
		return $html . '</ul>';
	}
);
