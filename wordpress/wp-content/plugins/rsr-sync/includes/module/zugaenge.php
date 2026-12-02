<?php
/**
 * Shortcodes des Bereichs „zugaenge“ – gleiches Markup wie tools/komponenten/zugaenge.mjs.
 *
 *   [rsr_zugang_frist pfad="schul-eintragung" text="…"]  Meldefrist mit Countdown und Einstieg ins RSR-System (Z7)
 *   [rsr_zugang_button pfad="check-in" text="…" hinweis="…"]  Einstiegs-Button ins RSR-System (Z7, Z9)
 *   [rsr_zugang_qr]                                       dekoratives Beispielbild eines QR-Codes (Z9)
 *   [rsr_zugang_naechste_sitzung]                         nächste Vollversammlung aus rsr_sitzung (Z9)
 *   [rsr_wer_vertritt]                                    Delegierte je Schule, Namen nur mit Einwilligung (Z2)
 *   [rsr_zahlen]                                          Kennzahlen der Wahlperiode (Z11, ersetzt die Fassung in shortcodes.php)
 *
 * Codes (Schul-Code, Check-in-Code) werden nie auf der Homepage eingegeben.
 */

defined( 'ABSPATH' ) || exit;

const ZG_STANDARD_FRIST = '2027-01-15T23:59:00+01:00'; // gleich STANDARD_FRIST in zugaenge.mjs

/** Adresse im RSR-System: system_login_url + Pfad. */
function zg_system_url( string $pfad ): string {
	return rtrim( (string) rsr_config( 'system_login_url' ), '/' ) . '/' . ltrim( $pfad, '/' );
}

/** „Freitag, 15. Januar 2027, 23:59 Uhr“ – liest die Ortszeit direkt aus dem ISO-Text. */
function zg_datum_zeit( string $iso ): string {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/', $iso, $m ) ) {
		return '';
	}
	$tage = array( 'Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag' );
	$tag  = $tage[ (int) gmdate( 'w', gmmktime( 0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1] ) ) ];
	return $tag . ', ' . rsr_datum_lang( "$m[1]-$m[2]-$m[3]" ) . ( ! empty( $m[4] ) ? ", $m[4]:$m[5] Uhr" : '' );
}

/** Zeitpunkt eines ISO-Texts (ohne Zone: Zeitzone der Website). */
function zg_zeit( string $iso ): int {
	try {
		return ( new DateTimeImmutable( $iso, wp_timezone() ) )->getTimestamp();
	} catch ( Exception $e ) {
		return 0;
	}
}

function zg_im_zeitraum( string $iso ): bool {
	$wp = (array) rsr_config( 'wahlperiode' );
	$d  = substr( $iso, 0, 10 );
	return '' !== $d && ( empty( $wp['von'] ) || $d >= $wp['von'] ) && ( empty( $wp['bis'] ) || $d <= $wp['bis'] );
}

/** Alle veröffentlichten Datensätze eines Sync-Typs. */
function zg_posts( string $post_type, array $meta_query = array() ): array {
	$q = array(
		'post_type'      => $post_type,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'no_found_rows'  => true,
	);
	if ( $meta_query ) {
		$q['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	return get_posts( $q );
}

/** Delegierte der laufenden Wahlperiode, optional nur einer Schule. */
function zg_delegierte( string $schule_rsr_id = '' ): array {
	$wp = (array) rsr_config( 'wahlperiode' );
	$mq = array();
	if ( ! empty( $wp['id'] ) ) {
		$mq[] = array( 'key' => '_rsr_wahlperiode', 'value' => $wp['id'] );
	}
	if ( '' !== $schule_rsr_id ) {
		$mq[] = array( 'key' => '_rsr_schule_rsr_id', 'value' => $schule_rsr_id );
	}
	$liste = zg_posts( 'rsr_delegierter', $mq );
	usort( $liste, fn( $a, $b ) => (int) ( rsr_feld( $a->ID, 'reihenfolge' ) ?: 99 ) <=> (int) ( rsr_feld( $b->ID, 'reihenfolge' ) ?: 99 ) );
	return $liste;
}

function zg_button( array $a ): string {
	$a    = shortcode_atts( array( 'pfad' => '', 'text' => 'Zum RSR-System', 'hinweis' => '', 'farbe' => 'gelb' ), $a );
	$host = (string) wp_parse_url( (string) rsr_config( 'system_login_url' ), PHP_URL_HOST );
	return sprintf(
		'<p class="zg-einstieg"><a class="btn%s" href="%s">%s%s</a></p>' . "\n" . '<p class="klein zg-einstieg__hinweis">%sAdresse: %s.</p>',
		'gelb' === $a['farbe'] ? ' btn--gelb' : '',
		esc_url( zg_system_url( $a['pfad'] ) ),
		rsr_icon( 'login' ),
		esc_html( $a['text'] ),
		$a['hinweis'] ? esc_html( $a['hinweis'] ) . ' ' : '',
		esc_html( $host )
	);
}

add_shortcode( 'rsr_zugang_button', fn( $a ) => zg_button( (array) $a ) );

/* ---------- Z7: Meldefrist mit Countdown ---------- */
add_shortcode(
	'rsr_zugang_frist',
	function ( $a ) {
		$a      = shortcode_atts( array( 'frist' => '', 'pfad' => 'schul-eintragung', 'text' => 'Zur Schul-Eintragung im RSR-System' ), $a );
		$wp     = (array) rsr_config( 'wahlperiode' );
		$ziel   = (string) ( $wp['meldefrist'] ?? '' ) ?: ( $a['frist'] ?: ZG_STANDARD_FRIST );
		$vorbei = zg_zeit( $ziel ) < time();
		$schulen = rsr_mail( 'schulen' );
		return sprintf(
			'<div class="zg-frist bg-navy">
  <p class="kicker">Meldefrist Wahlperiode %1$s</p>
  <p class="zg-frist__datum"><time datetime="%2$s">%3$s</time></p>
  <p class="zg-frist__countdown"><span data-rsr-countdown="%2$s" data-rsr-countdown-live>%4$s</span></p>
  %5$s%6$s
</div>',
			esc_html( (string) ( $wp['bezeichnung'] ?? '' ) ),
			esc_attr( $ziel ),
			esc_html( zg_datum_zeit( $ziel ) ),
			$vorbei ? 'Frist abgelaufen' : esc_html( 'bis ' . preg_replace( '/, \d\d:\d\d Uhr$/', '', zg_datum_zeit( $ziel ) ) ),
			$vorbei ? sprintf( '<p>Die Meldefrist ist abgelaufen. Nachmeldungen sind nach Absprache möglich: <a href="mailto:%1$s">%1$s</a></p>' . "\n  ", esc_html( $schulen ) ) : '',
			zg_button(
				array(
					'pfad'    => $a['pfad'],
					'text'    => $a['text'],
					'hinweis' => 'Der Button öffnet das RSR-System. Den Schul-Code geben Sie nur dort ein, nie auf dieser Homepage.',
				)
			)
		);
	}
);

/* ---------- Z9: Check-in ---------- */
add_shortcode(
	'rsr_zugang_qr',
	function () {
		$datei = get_theme_file_path( 'shared/assets/zugaenge/qr-beispiel.svg' );
		$svg   = is_readable( $datei ) ? trim( (string) file_get_contents( $datei ) ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
		return '<figure class="zg-qr">' . "\n  " . $svg . "\n" . '  <figcaption class="klein">Beispielbild, kein echter Code. Deinen persönlichen QR-Code findest du in der Einladung.</figcaption>' . "\n</figure>";
	}
);

add_shortcode(
	'rsr_zugang_naechste_sitzung',
	function () {
		// Check-in gibt es bei Vollversammlungen
		$naechste = null;
		$beste    = PHP_INT_MAX;
		foreach ( zg_posts( 'rsr_sitzung', array( array( 'key' => '_rsr_art', 'value' => 'Vollversammlung' ) ) ) as $s ) {
			$t = zg_zeit( (string) rsr_feld( $s->ID, 'beginn' ) );
			if ( $t && $t >= time() && $t < $beste ) {
				$beste    = $t;
				$naechste = $s;
			}
		}
		$kalender = esc_url( home_url( '/sitzungen/' ) );
		if ( ! $naechste ) {
			return '<div class="kachel zg-sitzung"><p>Den nächsten Termin und die Einladung findest du im Sitzungskalender.</p><p class="kachel__link"><a href="' . $kalender . '">Zum Sitzungskalender</a></p></div>';
		}
		$beginn = (string) rsr_feld( $naechste->ID, 'beginn' );
		$ort    = (string) rsr_feld( $naechste->ID, 'ort' );
		return sprintf(
			'<div class="kachel zg-sitzung"><span class="label">%s</span>
  <h3>%s</h3>
  <p class="meta"><time datetime="%s">%s</time>%s</p>
  <p>Der Check-in öffnet am Sitzungstag. Bring dein Handy mit der Einladung mit.</p>
  <p class="kachel__link"><a href="%s">Zum Sitzungskalender</a></p>
</div>',
			esc_html( (string) rsr_feld( $naechste->ID, 'art' ) ),
			esc_html( get_the_title( $naechste ) ),
			esc_attr( $beginn ),
			esc_html( zg_datum_zeit( $beginn ) ),
			$ort ? ' · ' . esc_html( $ort ) : '',
			$kalender
		);
	}
);

/* ---------- Z2: Wer vertritt meine Schule? ---------- */
function zg_vertretung( WP_Post $schule, string $rsr_id ): string {
	$wp    = (array) rsr_config( 'wahlperiode' );
	$id    = 'vertretung-' . esc_attr( $rsr_id );
	$liste = zg_delegierte( $rsr_id );
	if ( ! $liste ) {
		$innen = sprintf(
			'<div class="hinweis">
    <p class="hinweis__titel">Noch keine Delegierten gemeldet</p>
    <p>Für diese Schule sind für die Wahlperiode %s noch keine Delegierten eingetragen. Bist du in der SV? Sprich deine SV-Lehrkraft oder die Schulleitung an. Die Meldung läuft über die <a href="%s">Schul-Eintragung</a>.</p>
    <p>Du willst selbst Delegierte*r werden? So geht’s: <a href="%s">Mitmachen</a></p>
  </div>',
			esc_html( (string) ( $wp['bezeichnung'] ?? '' ) ),
			esc_url( home_url( '/schul-eintragung/' ) ),
			esc_url( home_url( '/mitmachen/' ) )
		);
	} else {
		$innen = '<ul class="zg-delegierte">' . "\n";
		foreach ( $liste as $d ) {
			// Ohne Einwilligung: nur die Rolle. Der Sync speichert den Namen dann gar nicht; das hier ist die zweite Sicherung.
			$name     = rsr_ja( $d->ID, 'einwilligung_name' ) ? (string) rsr_feld( $d->ID, 'anzeigename' ) : '';
			$von      = (string) rsr_feld( $d->ID, 'amtszeit_von' );
			$bis      = (string) rsr_feld( $d->ID, 'amtszeit_bis' );
			$amtszeit = $von ? 'Amtszeit: ' . rsr_datum_lang( $von ) . ( $bis ? ' bis ' . rsr_datum_lang( $bis ) : '' ) : '';
			$innen   .= sprintf(
				'    <li class="zg-delegierte__eintrag"><span class="label">%s</span>%s<p class="meta">%s</p></li>' . "\n",
				esc_html( (string) rsr_feld( $d->ID, 'rolle' ) ),
				$name ? '<h3>' . esc_html( $name ) . '</h3>' : '<h3 class="zg-delegierte__anonym">Ohne Namensnennung</h3>',
				esc_html( $amtszeit )
			);
		}
		$innen .= '  </ul>' . "\n" . '  <p class="klein">Namen zeigen wir nur, wenn die Person zugestimmt hat, unter 16 Jahren auch die Eltern. Sonst steht hier nur die Rolle.</p>';
	}
	return sprintf(
		'<section class="zg-vertretung" id="%1$s" data-rsr-vertretung="%2$s" aria-labelledby="%1$s-titel">
  <h2 id="%1$s-titel">%3$s</h2>
  <p class="meta">%4$s · %5$s · Wahlperiode %6$s</p>
  %7$s
</section>',
		$id,
		esc_attr( $rsr_id ),
		esc_html( get_the_title( $schule ) ),
		esc_html( (string) rsr_feld( $schule->ID, 'schulform' ) ),
		esc_html( (string) rsr_feld( $schule->ID, 'ort' ) ),
		esc_html( (string) ( $wp['bezeichnung'] ?? '' ) ),
		$innen
	);
}

add_shortcode(
	'rsr_wer_vertritt',
	function () {
		$gewaehlt = isset( $_GET['schule'] ) ? sanitize_key( wp_unslash( $_GET['schule'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$schulen  = rsr_schulen_alle();
		usort( $schulen, fn( $a, $b ) => strcoll( $a->post_title, $b->post_title ) );
		$optionen = '';
		$treffer  = null;
		foreach ( $schulen as $s ) {
			$rid       = (string) get_post_meta( $s->ID, '_rsr_id', true );
			$optionen .= sprintf( '<option value="%s"%s>%s (%s)</option>', esc_attr( $rid ), selected( $rid, $gewaehlt, false ), esc_html( $s->post_title ), esc_html( (string) rsr_feld( $s->ID, 'ort' ) ) );
			if ( '' !== $gewaehlt && $rid === $gewaehlt ) {
				$treffer = $s;
			}
		}
		$html  = '<form class="filter zg-schulwahl" method="get" role="search" aria-label="Schule auswählen" data-rsr-schulwahl>' . "\n";
		$html .= '  <div class="feld"><label for="zg-schule">Deine Schule</label><select id="zg-schule" name="schule"><option value="">Bitte wählen</option>' . $optionen . '</select></div>' . "\n";
		$html .= '  <div class="btn-reihe"><button class="btn" type="submit">Anzeigen</button></div>' . "\n</form>\n";
		$html .= '<div class="zg-vertretungen" data-rsr-vertretungen>' . "\n";
		$html .= '<p class="hinweis" data-rsr-vertretung-unbekannt' . ( '' !== $gewaehlt && ! $treffer ? '' : ' hidden' ) . '>Diese Schule haben wir nicht gefunden. Bitte wähle sie aus der Liste.</p>' . "\n";
		if ( $treffer ) {
			$html .= zg_vertretung( $treffer, $gewaehlt ) . "\n";
		}
		return $html . '</div>';
	}
);

/* ---------- Z11: Kennzahlen der Wahlperiode (überschreibt rsr_zahlen aus shortcodes.php) ---------- */
add_shortcode(
	'rsr_zahlen',
	function () {
		$schulen  = rsr_schulen_alle();
		$anzahl   = count( $schulen );
		$gemeldet = count( array_filter( $schulen, fn( $s ) => rsr_ja( $s->ID, 'delegierte_gemeldet' ) ) );
		$prozent  = $anzahl ? (int) round( $gemeldet / $anzahl * 100 ) : 0;
		$kacheln  = array(
			sprintf( '<p class="zahl"><strong>%d</strong><span>Mitgliedsschulen</span></p>', $anzahl ),
			sprintf(
				'<div class="zahl zg-zahl--anteil"><strong>%1$d</strong><span>Schulen mit gemeldeten Delegierten</span>
  <div class="zg-balken" aria-hidden="true"><div class="zg-balken__wert" style="width:%3$d%%"></div></div>
  <p class="klein">%1$d von %2$d Schulen, das sind %3$d %%</p></div>',
				$gemeldet,
				$anzahl,
				$prozent
			),
			sprintf( '<p class="zahl"><strong>%d</strong><span>Delegierte</span></p>', count( zg_delegierte() ) ),
		);
		// Sitzungen und Beschlüsse nur, wenn das RSR-System sie schon liefert.
		$sitzungen = zg_posts( 'rsr_sitzung' );
		if ( $sitzungen ) {
			$n = count( array_filter( $sitzungen, fn( $s ) => zg_im_zeitraum( (string) rsr_feld( $s->ID, 'beginn' ) ) && zg_zeit( (string) rsr_feld( $s->ID, 'beginn' ) ) <= time() ) );
			$kacheln[] = sprintf( '<p class="zahl"><strong>%d</strong><span>Sitzungen bisher in der Wahlperiode</span></p>', $n );
		}
		$beschluesse = zg_posts( 'rsr_beschluss' );
		if ( $beschluesse ) {
			$n = count( array_filter( $beschluesse, fn( $b ) => zg_im_zeitraum( (string) rsr_feld( $b->ID, 'datum' ) ) ) );
			$kacheln[] = sprintf( '<p class="zahl"><strong>%d</strong><span>Beschlüsse bisher in der Wahlperiode</span></p>', $n );
		}
		return '<div class="zahlen zg-zahlen">' . implode( "\n", $kacheln ) . '</div>';
	}
);
