<?php
/**
 * Shortcodes für die Seiteninhalte. Das Markup entspricht den Komponenten des
 * Prototyps (tools/build.mjs), damit beide gleich aussehen.
 */

defined( 'ABSPATH' ) || exit;

function rsr_icon( string $name ): string {
	$icons = array(
		'login'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M10 4h9v16h-9" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M3 12h11M10 8l4 4-4 4" fill="none" stroke="currentColor" stroke-width="2.4"/></svg>',
		'person' => '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><circle cx="24" cy="17" r="9" fill="currentColor"/><path d="M6 46c0-10 8-17 18-17s18 7 18 17z" fill="currentColor"/></svg>',
	);
	return $icons[ $name ] ?? '';
}

function rsr_datum_lang( string $iso ): string {
	$monate = array( 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' );
	$t      = strtotime( $iso );
	return $t ? sprintf( '%d. %s %d', (int) gmdate( 'j', $t ), $monate[ (int) gmdate( 'n', $t ) - 1 ], (int) gmdate( 'Y', $t ) ) : '';
}

/**
 * Karte der Mitgliedsschulen (Z1) als Inline-SVG, ohne fremde Server.
 * Grundlage: shared/assets/karte/region-hannover.json (tools/karte-erzeugen.mjs).
 * Spiegel von karteSvg() in tools/build.mjs – Markup bitte gleich halten.
 *
 * @param array    $schulen Schulen, sortiert wie die Tabelle.
 * @param callable $passt   Filter ohne JavaScript; nicht passende Punkte bekommen hidden.
 */
function rsr_karte_svg( array $schulen, callable $passt ): string {
	$datei = get_theme_file_path( 'shared/assets/karte/region-hannover.json' );
	$karte = is_readable( $datei ) ? json_decode( (string) file_get_contents( $datei ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! is_array( $karte ) || empty( $karte['projektion'] ) ) {
		return '';
	}
	$p      = $karte['projektion'];
	$zahl   = fn( $v ) => (string) round( (float) $v, 1 );
	$punkte = array();
	foreach ( $schulen as $s ) {
		if ( ! $s['lat'] || ! $s['lng'] ) {
			continue;
		}
		$punkte[] = array(
			's' => $s,
			'x' => ( $s['lng'] - $p['lon0'] ) * $p['skalaX'],
			'y' => ( $p['lat0'] - $s['lat'] ) * $p['skalaY'],
		);
	}
	$gemeldet = count( array_filter( $schulen, fn( $s ) => $s['delegierte_gemeldet'] ) );
	$marker   = '';
	foreach ( $punkte as $i => $pt ) {
		$naechster = INF;
		foreach ( $punkte as $j => $q ) {
			if ( $i !== $j ) {
				$naechster = min( $naechster, hypot( $q['x'] - $pt['x'], $q['y'] - $pt['y'] ) );
			}
		}
		$r     = max( 6.5, min( 11, $naechster * 0.48 ) ); // wie KARTE_R_MIN / KARTE_R in build.mjs
		$s     = $pt['s'];
		$titel = sprintf( '%s – %s, %s: %s', $s['name'], $s['schulform'], $s['ort'], $s['delegierte_gemeldet'] ? 'Delegierte gemeldet' : 'Delegierte noch nicht gemeldet' );
		$suche = trim( implode( ' ', array_filter( array( $s['name'], $s['ort'], $s['ortsteil'], $s['schulform'] ) ) ) );
		$marker .= sprintf(
			'<a href="#schule-%1$s" class="karte__schule%2$s" data-rsr-karte-schule data-ort="%3$s" data-schulform="%4$s" data-suche="%5$s"%6$s><title>%7$s</title><circle cx="%8$s" cy="%9$s" r="%10$s"/></a>' . "\n",
			esc_attr( $s['rsr_id'] ),
			$s['delegierte_gemeldet'] ? ' ist-gemeldet' : '',
			esc_attr( $s['ort'] ),
			esc_attr( $s['schulform'] ),
			esc_attr( $suche ),
			$passt( $s ) ? '' : ' hidden',
			esc_html( $titel ),
			esc_attr( $zahl( $pt['x'] ) ),
			esc_attr( $zahl( $pt['y'] ) ),
			esc_attr( $zahl( $r ) )
		);
	}
	$gemeinden = '';
	foreach ( (array) ( $karte['gemeinden'] ?? array() ) as $g ) {
		$gemeinden .= sprintf( '<path class="karte__gemeinde" d="%s"><title>%s</title></path>' . "\n", esc_attr( $g['d'] ), esc_html( $g['name'] ) );
	}
	$beschriftungen = '';
	foreach ( (array) ( $karte['beschriftungen'] ?? array() ) as $b ) {
		$beschriftungen .= sprintf( '<text class="karte__beschriftung" x="%s" y="%s">%s</text>', esc_attr( $zahl( $b['x'] ) ), esc_attr( $zahl( $b['y'] ) ), esc_html( $b['text'] ) );
	}
	return sprintf(
		'<figure class="karte" data-rsr-karte>
<svg class="karte__svg" viewBox="%1$s" role="group" aria-labelledby="karte-titel" aria-describedby="karte-beschr">
<title id="karte-titel">Karte der Mitgliedsschulen in der Region Hannover</title>
<desc id="karte-beschr">%2$s</desc>
<g aria-hidden="true">
<path class="karte__flaeche" d="%3$s"/>
%4$s<path class="karte__umriss" d="%3$s"/>
%5$s
</g>
<g class="karte__schulen">
%6$s</g>
</svg>
<figcaption class="karte__legende klein"><span class="karte__legende-eintrag"><svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><circle class="karte__punkt-ja" cx="10" cy="10" r="7"/></svg>Delegierte gemeldet</span> <span class="karte__legende-eintrag"><svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><circle class="karte__punkt-nein" cx="10" cy="10" r="6"/></svg>Noch nicht gemeldet</span> <span class="karte__quelle">Kartengrundlage: %7$s, <a href="%8$s">%9$s</a></span></figcaption>
</figure>
',
		esc_attr( (string) $karte['viewBox'] ),
		esc_html( sprintf( '%d Schulen, %d davon mit gemeldeten Delegierten. Jeder Punkt führt zur Zeile der Schule in der Tabelle. Die Tabelle unten enthält dieselben Angaben.', count( $schulen ), $gemeldet ) ),
		esc_attr( (string) $karte['umriss'] ),
		$gemeinden,
		$beschriftungen,
		$marker,
		esc_html( (string) $karte['quellenangabe'] ),
		esc_url( (string) $karte['lizenzUrl'] ),
		esc_html( (string) $karte['lizenz'] )
	);
}

add_shortcode( 'rsr_wahlperiode', fn() => esc_html( (string) ( rsr_config( 'wahlperiode' )['bezeichnung'] ?? '' ) ) );

add_shortcode(
	'rsr_mail',
	function ( $a ) {
		$m = rsr_mail( shortcode_atts( array( 'art' => 'allgemein' ), $a )['art'] );
		return sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_html( $m ) );
	}
);

add_shortcode( 'rsr_anschrift', fn() => implode( '<br>', array_map( 'esc_html', (array) rsr_config( 'anschrift' ) ) ) );

add_shortcode(
	'rsr_portal_button',
	function ( $a ) {
		$a = shortcode_atts( array( 'text' => 'Zum Selbstservice-Portal' ), $a );
		return sprintf( '<a class="btn" href="%s">%s%s</a>', esc_url( home_url( '/rsr-portal' ) ), rsr_icon( 'login' ), esc_html( $a['text'] ) );
	}
);

/* ---------- Z11 (vorab): Kennzahlen aus Phase-A-Daten ---------- */
add_shortcode(
	'rsr_zahlen',
	function () {
		$schulen  = rsr_schulen_alle();
		$gemeldet = count( array_filter( $schulen, fn( $s ) => rsr_ja( $s->ID, 'delegierte_gemeldet' ) ) );
		$orte     = count( array_unique( array_map( fn( $s ) => rsr_feld( $s->ID, 'ort' ), $schulen ) ) );
		$zahlen   = array(
			array( count( $schulen ), 'Mitgliedsschulen' ),
			array( $gemeldet, 'Schulen mit gemeldeten Delegierten' ),
			array( $orte, 'Städte und Gemeinden' ),
			array( count( rsr_vorstand_aktuell() ), 'Mitglieder im Vorstand' ),
		);
		$html = '<div class="zahlen">';
		foreach ( $zahlen as $z ) {
			$html .= sprintf( '<p class="zahl"><strong>%d</strong><span>%s</span></p>', $z[0], esc_html( $z[1] ) );
		}
		return $html . '</div>';
	}
);

/* ---------- Z3: Vorstand ---------- */
add_shortcode(
	'rsr_vorstand',
	function () {
		$personen = rsr_vorstand_aktuell();
		if ( ! $personen ) {
			return '<p>Der Vorstand der laufenden Wahlperiode wird gerade gewählt. Erreichbar ist er unter ' . do_shortcode( '[rsr_mail art="vorstand"]' ) . '.</p>';
		}
		$html = '<ul class="personen">';
		foreach ( $personen as $p ) {
			// Ohne Einwilligung: nur die Rolle. Der Name wird dann vom Sync gar nicht erst gespeichert;
			// die Prüfung hier ist eine zweite Sicherung.
			$name = rsr_ja( $p->ID, 'einwilligung_name' ) ? (string) rsr_feld( $p->ID, 'anzeigename' ) : '';
			$foto = rsr_ja( $p->ID, 'einwilligung_foto' ) ? (string) rsr_feld( $p->ID, 'foto_url' ) : '';
			$mail = (string) rsr_feld( $p->ID, 'funktions_email' );
			$bild = $foto ? sprintf( '<img src="%s" alt="%s" loading="lazy">', esc_url( $foto ), esc_attr( $name ? 'Foto: ' . $name : '' ) ) : rsr_icon( 'person' );

			$html .= '<li><article class="person"><div class="person__bild">' . $bild . '</div><div class="person__text">';
			$html .= '<span class="label person__rolle">' . esc_html( (string) rsr_feld( $p->ID, 'rolle' ) ) . '</span>';
			$html .= $name ? '<h3 class="person__name">' . esc_html( $name ) . '</h3>' : '<h3 class="person__name person__name--anonym">Ohne Namensnennung</h3>';
			if ( $mail ) {
				$html .= sprintf( '<a class="person__mail" href="mailto:%1$s">%1$s</a>', esc_html( $mail ) );
			}
			$ergaenzung = trim( (string) $p->post_content );
			if ( $ergaenzung ) {
				$html .= '<div class="klein">' . wp_kses_post( wpautop( $ergaenzung ) ) . '</div>';
			}
			$html .= '</div></article></li>';
		}
		return $html . '</ul>';
	}
);

/* ---------- Z1: Schulverzeichnis ---------- */
add_shortcode(
	'rsr_schulverzeichnis',
	function () {
		$schulen = array_map(
			fn( $s ) => array(
				'rsr_id'              => (string) get_post_meta( $s->ID, '_rsr_id', true ),
				'name'                => $s->post_title,
				'schulform'           => (string) rsr_feld( $s->ID, 'schulform' ),
				'ort'                 => (string) rsr_feld( $s->ID, 'ort' ),
				'ortsteil'            => (string) rsr_feld( $s->ID, 'ortsteil' ),
				'lat'                 => (float) rsr_feld( $s->ID, 'lat' ),
				'lng'                 => (float) rsr_feld( $s->ID, 'lng' ),
				'delegierte_gemeldet' => rsr_ja( $s->ID, 'delegierte_gemeldet' ),
				'ergaenzung'          => trim( (string) $s->post_content ),
			),
			rsr_schulen_alle()
		);
		usort( $schulen, fn( $a, $b ) => strcoll( $a['ort'], $b['ort'] ) ?: strcoll( $a['name'], $b['name'] ) );
		$orte   = array_values( array_unique( array_column( $schulen, 'ort' ) ) );
		$formen = array_values( array_unique( array_column( $schulen, 'schulform' ) ) );
		sort( $orte, SORT_LOCALE_STRING );
		sort( $formen, SORT_LOCALE_STRING );

		// Filter ohne JavaScript (GET); mit JavaScript filtert rsr.js sofort.
		$q      = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$f_ort  = isset( $_GET['ort'] ) ? sanitize_text_field( wp_unslash( $_GET['ort'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$f_form = isset( $_GET['schulform'] ) ? sanitize_text_field( wp_unslash( $_GET['schulform'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$passt  = function ( $s ) use ( $q, $f_ort, $f_form ) {
			$text = $s['name'] . ' ' . $s['ort'] . ' ' . $s['ortsteil'] . ' ' . $s['schulform'];
			return ( '' === $q || false !== mb_stripos( remove_accents( $text ), remove_accents( $q ) ) )
				&& ( '' === $f_ort || $s['ort'] === $f_ort )
				&& ( '' === $f_form || $s['schulform'] === $f_form );
		};
		$wp     = rsr_config( 'wahlperiode' );
		$option = fn( $wert, $aktiv ) => sprintf( '<option%s>%s</option>', selected( $wert, $aktiv, false ), esc_html( $wert ) );

		ob_start();
		?>
<form class="filter" data-rsr-schulfilter method="get" role="search" aria-label="Schulen filtern">
  <div class="feld"><label for="sv-q">Schule oder Ort suchen</label><input type="search" id="sv-q" name="q" autocomplete="off" value="<?php echo esc_attr( $q ); ?>"></div>
  <div class="feld"><label for="sv-ort">Ort</label><select id="sv-ort" name="ort"><option value="">Alle Orte</option><?php foreach ( $orte as $o ) { echo $option( $o, $f_ort ); } // phpcs:ignore ?></select></div>
  <div class="feld"><label for="sv-form">Schulform</label><select id="sv-form" name="schulform"><option value="">Alle Schulformen</option><?php foreach ( $formen as $f ) { echo $option( $f, $f_form ); } // phpcs:ignore ?></select></div>
  <div class="btn-reihe"><button class="btn" type="submit">Filtern</button><button class="btn btn--rahmen" type="reset">Zurücksetzen</button></div>
</form>
		<?php
		echo rsr_karte_svg( $schulen, $passt ); // phpcs:ignore WordPress.Security.EscapeOutput -- in rsr_karte_svg() escaped
		$sichtbar = count( array_filter( $schulen, $passt ) );
		printf( '<p class="ergebnis-info" data-rsr-ergebnis aria-live="polite">%s</p>', esc_html( 1 === $sichtbar ? '1 Schule gefunden' : $sichtbar . ' Schulen gefunden' ) );
		?>
<div class="tabelle-scroll" tabindex="0" role="region" aria-label="Tabelle der Mitgliedsschulen">
<table class="tabelle--stapel">
  <caption class="sr-only">Mitgliedsschulen des Regionsschülerrats Hannover</caption>
  <thead><tr><th scope="col">Schule</th><th scope="col">Schulform</th><th scope="col">Ort</th><th scope="col">Delegierte <?php echo esc_html( (string) ( $wp['bezeichnung'] ?? '' ) ); ?></th></tr></thead>
  <tbody>
		<?php foreach ( $schulen as $s ) : ?>
  <tr id="schule-<?php echo esc_attr( $s['rsr_id'] ); ?>" data-rsr-schule data-ort="<?php echo esc_attr( $s['ort'] ); ?>" data-schulform="<?php echo esc_attr( $s['schulform'] ); ?>" data-suche="<?php echo esc_attr( trim( implode( ' ', array( $s['name'], $s['ort'], $s['ortsteil'], $s['schulform'] ) ) ) ); ?>"<?php echo $passt( $s ) ? '' : ' hidden'; ?>>
    <th scope="row"><?php echo esc_html( $s['name'] ); ?><?php echo $s['ergaenzung'] ? '<br><span class="klein">' . esc_html( wp_strip_all_tags( $s['ergaenzung'] ) ) . '</span>' : ''; ?></th>
    <td data-label="Schulform"><?php echo esc_html( $s['schulform'] ); ?></td>
    <td data-label="Ort"><?php echo esc_html( $s['ort'] ); ?><?php echo $s['ortsteil'] ? '<br><span class="klein">' . esc_html( $s['ortsteil'] ) . '</span>' : ''; ?></td>
    <td data-label="Delegierte"><?php echo $s['delegierte_gemeldet'] ? '<span class="status status--ja">Gemeldet</span>' : '<span class="status status--nein">Noch nicht gemeldet</span>'; ?></td>
  </tr>
		<?php endforeach; ?>
  </tbody>
</table>
</div>
		<?php
		return (string) ob_get_clean();
	}
);

/* ---------- News und Pressemitteilungen (Beiträge mit Kategorie news / presse) ---------- */
add_shortcode(
	'rsr_news',
	function ( $a ) {
		$a = shortcode_atts( array( 'anzahl' => 3, 'typ' => '' ), $a );
		$q = array( 'post_type' => 'post', 'posts_per_page' => max( 1, (int) $a['anzahl'] ), 'ignore_sticky_posts' => true );
		if ( $a['typ'] ) {
			$q['category_name'] = sanitize_key( $a['typ'] );
		}
		$posts = get_posts( $q );
		if ( ! $posts ) {
			return '<p>Noch keine Meldungen.</p>';
		}
		$html = '<ul class="liste">';
		foreach ( $posts as $p ) {
			$presse = has_category( 'presse', $p );
			$html  .= sprintf(
				'<li><p class="meta"><time datetime="%s">%s</time>%s</p><h3><a href="%s">%s</a></h3><p>%s</p></li>',
				esc_attr( get_the_date( 'Y-m-d', $p ) ),
				esc_html( rsr_datum_lang( get_the_date( 'Y-m-d', $p ) ) ),
				$presse ? ' · <span class="tag">Pressemitteilung</span>' : '',
				esc_url( get_permalink( $p ) ),
				esc_html( get_the_title( $p ) ),
				esc_html( get_the_excerpt( $p ) )
			);
		}
		return $html . '</ul>';
	}
);

/* ---------- Platzhalter für spätere Ausbaustufen ---------- */
add_shortcode(
	'rsr_folgt',
	function ( $a, $inhalt = '' ) {
		$a = shortcode_atts( array( 'feature' => '', 'titel' => '', 'stufe' => '2' ), $a );
		return sprintf(
			'<div class="folgt"><div class="folgt__kopf"><div><span class="label">Ausbaustufe %s · %s</span><h2>%s</h2></div><span class="stoerer" aria-hidden="true">Folgt</span></div><p>%s</p></div>',
			esc_html( $a['stufe'] ),
			esc_html( $a['feature'] ),
			esc_html( $a['titel'] ),
			wp_kses_post( do_shortcode( (string) $inhalt ) )
		);
	}
);
