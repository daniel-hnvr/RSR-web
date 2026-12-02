<?php
/**
 * Bereich „mitmachen“: W5 Veranstaltungen mit Anmeldung, W6 Newsletter mit Double-Opt-in.
 * W3 (Wissen) und W4 (Positionen) sind redaktionelle Seiten ohne eigene Shortcodes.
 * Reine WordPress-Funktionen, kein Sync mit dem RSR-System.
 * Markup gleich wie tools/komponenten/mitmachen.mjs.
 *
 *   [rsr_veranstaltungen]          Liste der kommenden Veranstaltungen (CPT rsr_veranstaltung)
 *   [rsr_veranstaltung slug="…"]   Eckdaten, Beschreibung, Anmeldeformular (ohne slug: aktuelle Veranstaltung)
 *   [rsr_newsletter_formular]      Anmeldung zu zwei Listen, Bestätigen und Abmelden
 *
 * Datenschutz: Anmeldungen (rsr_anmeldung) und Abonnements (rsr_abonnent) sind private
 * Inhaltstypen ohne Frontend. Anmeldungen werden 30 Tage nach der Veranstaltung gelöscht,
 * unbestätigte Abonnements nach 7 Tagen, Abmeldungen sofort (täglicher Hook rsr_taeglich_aufraeumen).
 * Spam-Schutz wie in includes/formulare.php: Honeypot und signierter Zeitstempel.
 */

defined( 'ABSPATH' ) || exit;

const RSR_ANMELDUNG_AUFBEWAHRUNG  = 30; // Tage nach der Veranstaltung
const RSR_NEWSLETTER_BESTAETIGEN  = 7;  // Tage bis unbestätigte Adressen gelöscht werden
const RSR_MITMACHEN_LIMIT         = 5;  // Formulare je IP und 10 Minuten

/* ======================================================================
 * Inhaltstypen
 * ==================================================================== */

add_action( 'init', 'rsr_mitmachen_typen' );

function rsr_mitmachen_typen(): void {
	register_post_type(
		'rsr_veranstaltung',
		array(
			'labels'             => array(
				'name'          => 'Veranstaltungen',
				'singular_name' => 'Veranstaltung',
				'add_new_item'  => 'Neue Veranstaltung',
				'edit_item'     => 'Veranstaltung bearbeiten',
				'all_items'     => 'Alle Veranstaltungen',
			),
			'public'             => true,
			'publicly_queryable' => true,
			'exclude_from_search' => true,
			'has_archive'        => false,
			'rewrite'            => false, // Adresse /veranstaltung-<slug>/, siehe Filter unten
			'query_var'          => 'rsr_veranstaltung',
			'show_in_rest'       => true,
			'menu_icon'          => 'dashicons-calendar-alt',
			'supports'           => array( 'title', 'editor', 'excerpt', 'revisions' ),
			'capability_type'    => 'post', // Redaktion (Rolle editor) darf anlegen und bearbeiten
			'map_meta_cap'       => true,
		)
	);

	$privat = array(
		'public'          => false,
		'show_ui'         => true,
		'show_in_rest'    => false,
		'supports'        => array( 'title' ),
		'capability_type' => 'page',
		'map_meta_cap'    => true,
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
	);
	register_post_type(
		'rsr_anmeldung',
		$privat + array(
			'labels'       => array( 'name' => 'Anmeldungen', 'singular_name' => 'Anmeldung' ),
			'show_in_menu' => 'edit.php?post_type=rsr_veranstaltung',
		)
	);
	register_post_type(
		'rsr_abonnent',
		$privat + array(
			'labels'       => array( 'name' => 'Newsletter-Abonnements', 'singular_name' => 'Abonnement', 'menu_name' => 'Newsletter' ),
			'show_in_menu' => true,
			'menu_icon'    => 'dashicons-email-alt',
		)
	);
}

/* Flache Adresse /veranstaltung-<slug>/ wie im Prototyp. */
add_filter(
	'post_type_link',
	function ( $link, $post ) {
		return 'rsr_veranstaltung' === $post->post_type && $post->post_name ? home_url( '/veranstaltung-' . $post->post_name . '/' ) : $link;
	},
	10,
	2
);
add_filter(
	'request',
	function ( array $q ): array {
		$pfad = $q['pagename'] ?? ( $q['name'] ?? '' );
		if ( is_string( $pfad ) && preg_match( '#^veranstaltung-([a-z0-9-]+)$#', $pfad, $m ) && rsr_veranstaltung_finden( $m[1] ) ) {
			return array( 'post_type' => 'rsr_veranstaltung', 'name' => $m[1], 'rsr_veranstaltung' => $m[1] );
		}
		return $q;
	}
);

/* Einzelansicht mit Seitenkopf des Themes, ohne eigenes Template. */
add_action(
	'template_redirect',
	function () {
		if ( ! is_singular( 'rsr_veranstaltung' ) ) {
			return;
		}
		$post = get_queried_object();
		get_header();
		if ( function_exists( 'rsr_seitenkopf' ) ) {
			$art = (string) get_post_meta( $post->ID, '_rsr_art', true );
			rsr_seitenkopf( get_the_title( $post ), $art ? $art : 'Veranstaltung', has_excerpt( $post ) ? get_the_excerpt( $post ) : '', array( home_url( '/veranstaltungen/' ) => 'Veranstaltungen' ) );
		}
		echo '<div class="section"><div class="wrap"><div class="prose">';
		echo rsr_veranstaltung_detail( $post ); // phpcs:ignore WordPress.Security.EscapeOutput -- Markup wird in der Funktion escaped
		echo '</div></div></div>';
		get_footer();
		exit;
	}
);

/* ---------- Metabox: Datum, Ort, Zielgruppe, Plätze ---------- */

function rsr_veranstaltung_felder(): array {
	return array(
		'art'        => array( 'Art', 'select', array( 'Seminar', 'Workshop', 'Aktion' ) ),
		'beginn'     => array( 'Beginn', 'datetime-local' ),
		'ende'       => array( 'Ende (freiwillig)', 'datetime-local' ),
		'ort'        => array( 'Ort mit Adresse', 'text' ),
		'zielgruppe' => array( 'Für wen', 'text' ),
		'plaetze'    => array( 'Plätze insgesamt', 'number' ),
	);
}

add_action(
	'add_meta_boxes_rsr_veranstaltung',
	function () {
		add_meta_box( 'rsr-veranstaltung', 'Eckdaten', 'rsr_veranstaltung_metabox', 'rsr_veranstaltung', 'side', 'high' );
	}
);

function rsr_veranstaltung_metabox( WP_Post $post ): void {
	wp_nonce_field( 'rsr_veranstaltung_speichern', 'rsr_veranstaltung_nonce' );
	foreach ( rsr_veranstaltung_felder() as $k => $f ) {
		$wert = (string) get_post_meta( $post->ID, '_rsr_' . $k, true );
		printf( '<p><label for="rsr-%1$s"><strong>%2$s</strong></label><br>', esc_attr( $k ), esc_html( $f[0] ) );
		if ( 'select' === $f[1] ) {
			printf( '<select id="rsr-%s" name="rsr_%s" class="widefat">', esc_attr( $k ), esc_attr( $k ) );
			foreach ( $f[2] as $o ) {
				printf( '<option%s>%s</option>', selected( $wert, $o, false ), esc_html( $o ) );
			}
			echo '</select></p>';
		} else {
			printf( '<input type="%1$s" id="rsr-%2$s" name="rsr_%2$s" value="%3$s" class="widefat"%4$s></p>', esc_attr( $f[1] ), esc_attr( $k ), esc_attr( $wert ), 'number' === $f[1] ? ' min="0" step="1"' : '' );
		}
	}
	$n = rsr_anmeldungen_anzahl( $post->ID );
	printf( '<p>Anmeldungen: <a href="%s">%d</a></p>', esc_url( admin_url( 'edit.php?post_type=rsr_anmeldung&rsr_veranstaltung_id=' . $post->ID ) ), (int) $n );
	echo '<p class="description">Anmeldungen werden ' . (int) RSR_ANMELDUNG_AUFBEWAHRUNG . ' Tage nach Beginn automatisch gelöscht.</p>';
}

add_action(
	'save_post_rsr_veranstaltung',
	function ( int $id ) {
		if ( ! isset( $_POST['rsr_veranstaltung_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rsr_veranstaltung_nonce'] ) ), 'rsr_veranstaltung_speichern' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		foreach ( rsr_veranstaltung_felder() as $k => $f ) {
			$w = isset( $_POST[ 'rsr_' . $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'rsr_' . $k ] ) ) : '';
			if ( 'datetime-local' === $f[1] ) {
				$w = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $w ) ? $w : '';
			} elseif ( 'number' === $f[1] ) {
				$w = '' === $w ? '' : (string) max( 0, (int) $w );
			} elseif ( 'select' === $f[1] ) {
				$w = in_array( $w, $f[2], true ) ? $w : $f[2][0];
			}
			update_post_meta( $id, '_rsr_' . $k, $w );
		}
	}
);

/* Listen in der Verwaltung */
add_filter( 'manage_rsr_veranstaltung_posts_columns', fn( $c ) => array_slice( $c, 0, 2 ) + array( 'rsr_beginn' => 'Beginn', 'rsr_plaetze' => 'Anmeldungen / Plätze' ) + $c );
add_action(
	'manage_rsr_veranstaltung_posts_custom_column',
	function ( $spalte, $id ) {
		if ( 'rsr_beginn' === $spalte ) {
			echo esc_html( str_replace( 'T', ' ', (string) get_post_meta( $id, '_rsr_beginn', true ) ) );
		} elseif ( 'rsr_plaetze' === $spalte ) {
			echo (int) rsr_anmeldungen_anzahl( $id ) . ' / ' . esc_html( (string) get_post_meta( $id, '_rsr_plaetze', true ) );
		}
	},
	10,
	2
);
add_filter( 'manage_rsr_anmeldung_posts_columns', fn( $c ) => array_slice( $c, 0, 2 ) + array( 'rsr_veranstaltung' => 'Veranstaltung' ) + $c );
add_action(
	'manage_rsr_anmeldung_posts_custom_column',
	function ( $spalte, $id ) {
		if ( 'rsr_veranstaltung' === $spalte ) {
			echo esc_html( get_the_title( (int) get_post_meta( $id, '_rsr_veranstaltung', true ) ) );
		}
	},
	10,
	2
);
add_action(
	'pre_get_posts',
	function ( WP_Query $q ) {
		if ( is_admin() && $q->is_main_query() && 'rsr_anmeldung' === $q->get( 'post_type' ) && ! empty( $_GET['rsr_veranstaltung_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$q->set( 'meta_key', '_rsr_veranstaltung' );
			$q->set( 'meta_value', (int) $_GET['rsr_veranstaltung_id'] ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
);
add_filter( 'manage_rsr_abonnent_posts_columns', fn( $c ) => array_slice( $c, 0, 2 ) + array( 'rsr_listen' => 'Listen', 'rsr_status' => 'Status', 'rsr_bestaetigt' => 'Bestätigt am' ) + $c );
add_action(
	'manage_rsr_abonnent_posts_custom_column',
	function ( $spalte, $id ) {
		if ( 'rsr_listen' === $spalte ) {
			echo esc_html( implode( ', ', array_map( fn( $l ) => rsr_newsletter_listen()[ $l ] ?? $l, (array) get_post_meta( $id, '_rsr_listen', true ) ) ) );
		} elseif ( 'rsr_status' === $spalte ) {
			echo esc_html( 'bestaetigt' === get_post_meta( $id, '_rsr_status', true ) ? 'bestätigt' : 'wartet auf Bestätigung' );
		} elseif ( 'rsr_bestaetigt' === $spalte ) {
			echo esc_html( (string) get_post_meta( $id, '_rsr_bestaetigt_am', true ) );
		}
	},
	10,
	2
);

/* ======================================================================
 * Hilfen
 * ==================================================================== */

/** Gemeinsamer Spam-Schutz: Honeypot, signierter Zeitstempel (formulare.php), Rate-Limit je gehashter IP. */
function rsr_mitmachen_spam( string $art ): string {
	// phpcs:disable WordPress.Security.NonceVerification -- öffentliches Formular, Schutz über signierten Zeitstempel
	if ( ! empty( $_POST['website'] ) ) {
		return 'honeypot';
	}
	$ts = isset( $_POST['rsr_ts'] ) ? sanitize_text_field( wp_unslash( $_POST['rsr_ts'] ) ) : '';
	// phpcs:enable
	if ( ! rsr_formular_zeit_ok( $ts ) ) {
		return 'spam';
	}
	$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$schl   = 'rsr_rl_' . $art . '_' . substr( wp_hash( $ip, 'nonce' ), 0, 20 );
	$anzahl = (int) get_transient( $schl );
	if ( $anzahl >= RSR_MITMACHEN_LIMIT ) {
		return 'limit';
	}
	set_transient( $schl, $anzahl + 1, 10 * MINUTE_IN_SECONDS );
	return '';
}

function rsr_mitmachen_weiter( string $url, string $param, string $status, string $anker ): void {
	wp_safe_redirect( add_query_arg( $param, $status, $url ) . '#' . $anker, 303 );
	exit;
}

function rsr_mitmachen_pflicht(): string {
	return function_exists( 'rsr_pflicht' ) ? rsr_pflicht() : '<span class="pflicht" aria-hidden="true">*</span><span class="sr-only">(Pflichtfeld)</span>';
}

function rsr_mitmachen_hp( string $p ): string {
	return '<div class="rsr-hp" aria-hidden="true"><label for="' . esc_attr( $p ) . '-website">Website</label><input type="text" id="' . esc_attr( $p ) . '-website" name="website" tabindex="-1" autocomplete="off"></div>';
}

/** Lokale Zeit „YYYY-MM-DDTHH:MM“ (Zeitzone der Website). */
function rsr_jetzt_lokal(): string {
	return current_time( 'Y-m-d\TH:i' );
}

/* ======================================================================
 * W5 Veranstaltungen
 * ==================================================================== */

function rsr_veranstaltung_finden( string $slug ): ?WP_Post {
	$p = get_posts( array( 'post_type' => 'rsr_veranstaltung', 'name' => sanitize_title( $slug ), 'post_status' => 'publish', 'posts_per_page' => 1 ) );
	return $p ? $p[0] : null;
}

function rsr_anmeldungen_anzahl( int $veranstaltung ): int {
	$q = new WP_Query(
		array(
			'post_type'      => 'rsr_anmeldung',
			'post_status'    => 'private',
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'no_found_rows'  => false,
			'meta_key'       => '_rsr_veranstaltung', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $veranstaltung, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return (int) $q->found_posts;
}

/** Daten einer Veranstaltung im Format der Beispieldatei. */
function rsr_veranstaltung_daten( WP_Post $p ): array {
	$m = fn( $k ) => (string) get_post_meta( $p->ID, '_rsr_' . $k, true );
	return array(
		'id'         => $p->ID,
		'titel'      => get_the_title( $p ),
		'art'        => $m( 'art' ) ? $m( 'art' ) : 'Veranstaltung',
		'beginn'     => $m( 'beginn' ),
		'ende'       => $m( 'ende' ),
		'ort'        => $m( 'ort' ),
		'zielgruppe' => $m( 'zielgruppe' ),
		'plaetze'    => (int) $m( 'plaetze' ),
		'belegt'     => rsr_anmeldungen_anzahl( $p->ID ),
		'teaser'     => has_excerpt( $p ) ? get_the_excerpt( $p ) : '',
		'url'        => get_permalink( $p ),
	);
}

/** Kommende Veranstaltungen, nach Beginn sortiert. */
function rsr_veranstaltungen_kommend(): array {
	$ids = get_posts(
		array(
			'post_type'      => 'rsr_veranstaltung',
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'posts_per_page' => 50,
			'meta_key'       => '_rsr_beginn', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
			'meta_query'     => array( array( 'key' => '_rsr_beginn', 'value' => substr( rsr_jetzt_lokal(), 0, 10 ), 'compare' => '>=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return array_map( fn( $id ) => rsr_veranstaltung_daten( get_post( $id ) ), $ids );
}

/** „Samstag, 23. Januar 2027, 10:00 bis 16:00 Uhr“ */
function rsr_veranstaltung_wann( string $beginn, string $ende ): string {
	if ( ! $beginn ) {
		return '<span>Termin folgt</span>';
	}
	$tage = array( 'Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag' );
	list( $d, $z ) = explode( 'T', $beginn ) + array( '', '' );
	$tag  = $tage[ (int) gmdate( 'w', strtotime( $d . ' 12:00 UTC' ) ) ];
	$text = $tag . ', ' . rsr_datum_lang( $d ) . ', ' . $z . ' Uhr';
	if ( $ende ) {
		list( $d2, $z2 ) = explode( 'T', $ende ) + array( '', '' );
		$text = $d2 === $d ? $tag . ', ' . rsr_datum_lang( $d ) . ', ' . $z . ' bis ' . $z2 . ' Uhr' : $text . ' bis ' . rsr_datum_lang( $d2 ) . ', ' . $z2 . ' Uhr';
	}
	return '<time datetime="' . esc_attr( $beginn ) . '">' . esc_html( $text ) . '</time>';
}

function rsr_veranstaltung_plaetze( int $gesamt, int $belegt ): string {
	$frei   = max( 0, $gesamt - $belegt );
	$text   = 0 === $frei ? 'Ausgebucht' : sprintf( 'Noch %d von %d %s frei', $frei, $gesamt, 1 === $gesamt ? 'Platz' : 'Plätzen' );
	$anteil = $gesamt > 0 ? (int) round( min( $belegt, $gesamt ) / $gesamt * 100 ) : 100;
	return '<span class="mm-plaetze' . ( 0 === $frei ? ' ist-voll' : '' ) . '"><span class="mm-plaetze__text">' . esc_html( $text ) . '</span><span class="mm-plaetze__balken" aria-hidden="true"><span style="width:' . $anteil . '%"></span></span></span>';
}

function rsr_veranstaltung_eckdaten( array $v, bool $kompakt ): string {
	$h  = '<dl class="mm-eckdaten' . ( $kompakt ? ' mm-eckdaten--kompakt' : '' ) . '">' . "\n";
	$h .= $kompakt ? '' : '  <div><dt>Wann</dt><dd>' . rsr_veranstaltung_wann( $v['beginn'], $v['ende'] ) . "</dd></div>\n";
	$h .= '  <div><dt>Wo</dt><dd>' . esc_html( $v['ort'] ) . "</dd></div>\n";
	$h .= '  <div><dt>Für wen</dt><dd>' . esc_html( $v['zielgruppe'] ) . "</dd></div>\n";
	$h .= '  <div><dt>Plätze</dt><dd>' . rsr_veranstaltung_plaetze( $v['plaetze'], $v['belegt'] ) . "</dd></div>\n";
	return $h . '</dl>';
}

add_shortcode(
	'rsr_veranstaltungen',
	function () {
		$liste = rsr_veranstaltungen_kommend();
		if ( ! $liste ) {
			return '<p data-rsr-veranstaltungen>Zurzeit sind keine Veranstaltungen geplant. Mit dem <a href="' . esc_url( home_url( '/newsletter/' ) ) . '">Newsletter</a> erfährst du als Erstes von neuen Terminen.</p>';
		}
		$h = '<ul class="liste mm-veranstaltungen" data-rsr-veranstaltungen>';
		foreach ( $liste as $v ) {
			$h .= "\n<li>\n";
			$h .= '  <p class="meta">' . rsr_veranstaltung_wann( $v['beginn'], $v['ende'] ) . ' · <span class="tag">' . esc_html( $v['art'] ) . "</span></p>\n";
			$h .= '  <h3><a href="' . esc_url( $v['url'] ) . '">' . esc_html( $v['titel'] ) . "</a></h3>\n";
			$h .= $v['teaser'] ? '  <p>' . esc_html( $v['teaser'] ) . "</p>\n" : '';
			$h .= '  ' . rsr_veranstaltung_eckdaten( $v, true ) . "\n</li>";
		}
		return $h . "\n</ul>";
	}
);

add_shortcode(
	'rsr_veranstaltung',
	function ( $atts ) {
		$a    = shortcode_atts( array( 'slug' => '' ), $atts );
		$post = $a['slug'] ? rsr_veranstaltung_finden( $a['slug'] ) : ( is_singular( 'rsr_veranstaltung' ) ? get_queried_object() : null );
		return $post ? rsr_veranstaltung_detail( $post ) : '<p>Diese Veranstaltung gibt es nicht mehr. <a href="' . esc_url( home_url( '/veranstaltungen/' ) ) . '">Alle Veranstaltungen</a></p>';
	}
);

function rsr_veranstaltung_detail( WP_Post $post ): string {
	$v     = rsr_veranstaltung_daten( $post );
	$text  = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
	$h     = '<div class="mm-veranstaltung">' . "\n<h2 class=\"sr-only\">Eckdaten</h2>\n" . rsr_veranstaltung_eckdaten( $v, false ) . "\n";
	$h    .= "<h2>Über die Veranstaltung</h2>\n" . $text . "\n";
	$h    .= '<h2 id="anmeldung-titel">Anmeldung</h2>' . "\n" . rsr_anmeldeformular( $v ) . "\n";
	$h    .= '<p class="mm-zurueck"><a href="' . esc_url( home_url( '/veranstaltungen/' ) ) . '">Alle Veranstaltungen</a></p>' . "\n</div>";
	return $h;
}

function rsr_anmeldeformular( array $v ): string {
	$status = isset( $_GET['rsr_an'] ) ? sanitize_key( wp_unslash( $_GET['rsr_an'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$p      = rsr_mitmachen_pflicht();
	$vorbei = $v['beginn'] && $v['beginn'] <= rsr_jetzt_lokal();

	if ( 'angemeldet' === $status ) {
		return '<div class="hinweis hinweis--info" role="status" tabindex="-1" id="anmeldung-status"><p class="hinweis__titel">Du bist angemeldet.</p><p>Wir haben dir eine Bestätigung per E-Mail geschickt. Bist du unter 16, bring bitte das unterschriebene Einverständnis deiner Eltern zur Veranstaltung mit.</p></div>';
	}
	if ( $vorbei ) {
		return '<div class="hinweis hinweis--info" id="anmeldung-status"><p>Die Anmeldung ist geschlossen.</p></div>';
	}
	if ( $v['plaetze'] - $v['belegt'] <= 0 ) {
		$mail = rsr_mail( 'vorstand' );
		return '<div class="hinweis hinweis--info" id="anmeldung-status"><p class="hinweis__titel">Ausgebucht</p><p>Für diese Veranstaltung sind alle Plätze vergeben. Schreib uns an <a href="mailto:' . esc_attr( $mail ) . '">' . esc_html( $mail ) . '</a>, dann setzen wir dich auf die Warteliste.</p></div>';
	}

	$fehler = '';
	if ( in_array( $status, array( 'fehler', 'spam', 'limit', 'voll' ), true ) ) {
		$texte  = array(
			'limit' => 'Zu viele Anmeldungen in kurzer Zeit. Bitte versuch es in einigen Minuten erneut.',
			'voll'  => 'Leider ist inzwischen kein Platz mehr frei.',
		);
		$fehler = '<div class="hinweis hinweis--fehler" role="alert" tabindex="-1" id="anmeldung-status"><p><strong>' . esc_html( $texte[ $status ] ?? 'Die Anmeldung hat nicht geklappt. Bitte füll alle Pflichtfelder aus und versuch es erneut.' ) . '</strong></p></div>';
	}

	ob_start();
	echo $fehler; // phpcs:ignore WordPress.Security.EscapeOutput
	?>
<form class="formular" data-rsr-formular method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" aria-labelledby="anmeldung-titel">
  <div data-rsr-formularstatus hidden aria-live="polite"<?php echo $fehler ? '' : ' id="anmeldung-status"'; ?>></div>
  <input type="hidden" name="action" value="rsr_anmeldung">
  <input type="hidden" name="veranstaltung" value="<?php echo (int) $v['id']; ?>">
  <input type="hidden" name="rsr_ts" value="<?php echo esc_attr( rsr_formular_zeitstempel() ); ?>">
  <input type="hidden" name="zurueck" value="<?php echo esc_url( $v['url'] ); ?>">
  <div class="feld"><label for="va-name">Vor- und Nachname <?php echo $p; // phpcs:ignore ?></label><input type="text" id="va-name" name="name" required autocomplete="name" maxlength="100"></div>
  <div class="feld"><label for="va-schule">Schule <?php echo $p; // phpcs:ignore ?></label><input type="text" id="va-schule" name="schule" required autocomplete="organization" maxlength="200"></div>
  <div class="feld"><label for="va-mail">E-Mail <?php echo $p; // phpcs:ignore ?></label><p class="hilfe" id="va-mail-hilfe">Dorthin schicken wir die Bestätigung und kurzfristige Änderungen.</p><input type="email" id="va-mail" name="email" required autocomplete="email" maxlength="200" aria-describedby="va-mail-hilfe"></div>
  <div class="feld"><label for="va-essen">Ernährung (freiwillig)</label><select id="va-essen" name="ernaehrung"><option value="">Keine Angabe</option><option>Vegetarisch</option><option>Vegan</option></select></div>
  <div class="hinweis hinweis--info"><p class="hinweis__titel">Unter 16?</p><p>Dann brauchst du das Einverständnis deiner Eltern. Lade die <a href="<?php echo esc_url( home_url( '/dokumente/mitmachen-vorlage-einverstaendnis.pdf' ) ); ?>">Vorlage für das Einverständnis</a> herunter (PDF), lass sie unterschreiben und gib sie bei der Veranstaltung ab.</p></div>
  <?php echo rsr_mitmachen_hp( 'va' ); // phpcs:ignore ?>
  <div class="feld"><div class="wahl"><input type="checkbox" id="va-ds" name="datenschutz" value="1" required><label for="va-ds">Ich bin einverstanden, dass der RSR meine Angaben zur Organisation dieser Veranstaltung speichert. Sie werden <?php echo (int) RSR_ANMELDUNG_AUFBEWAHRUNG; ?> Tage nach der Veranstaltung gelöscht. Mehr in der <a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>">Datenschutzerklärung</a>. <?php echo $p; // phpcs:ignore ?></label></div></div>
  <button class="btn btn--gelb" type="submit">Verbindlich anmelden</button>
</form>
	<?php
	return (string) ob_get_clean();
}

add_action( 'admin_post_nopriv_rsr_anmeldung', 'rsr_anmeldung_empfangen' );
add_action( 'admin_post_rsr_anmeldung', 'rsr_anmeldung_empfangen' );

function rsr_anmeldung_empfangen(): void {
	// phpcs:disable WordPress.Security.NonceVerification -- öffentliches Formular, Schutz über signierten Zeitstempel
	$feld    = fn( string $n, int $max = 200 ) => isset( $_POST[ $n ] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST[ $n ] ) ), 0, $max ) : '';
	$id      = isset( $_POST['veranstaltung'] ) ? (int) $_POST['veranstaltung'] : 0;
	$post    = $id ? get_post( $id ) : null;
	$zurueck = $post && 'rsr_veranstaltung' === $post->post_type ? get_permalink( $post ) : home_url( '/veranstaltungen/' );
	$weiter  = fn( string $s ) => rsr_mitmachen_weiter( $zurueck, 'rsr_an', $s, 'anmeldung-status' );

	$spam = rsr_mitmachen_spam( 'an' );
	if ( 'honeypot' === $spam ) {
		$weiter( 'angemeldet' ); // Bots bekommen scheinbar Erfolg
	} elseif ( $spam ) {
		$weiter( $spam );
	}
	if ( ! $post || 'publish' !== $post->post_status || 'rsr_veranstaltung' !== $post->post_type ) {
		$weiter( 'fehler' );
	}

	$name   = $feld( 'name', 100 );
	$schule = $feld( 'schule' );
	$email  = sanitize_email( $feld( 'email' ) );
	$essen  = in_array( $feld( 'ernaehrung' ), array( 'Vegetarisch', 'Vegan' ), true ) ? $feld( 'ernaehrung' ) : '';
	if ( '' === $name || '' === $schule || ! is_email( $email ) || empty( $_POST['datenschutz'] ) ) {
		$weiter( 'fehler' );
	}
	// phpcs:enable

	$v = rsr_veranstaltung_daten( $post );
	if ( ( $v['beginn'] && $v['beginn'] <= rsr_jetzt_lokal() ) ) {
		$weiter( 'fehler' );
	}
	// Doppelte Anmeldung derselben Adresse: kein zweiter Datensatz, keine Auskunft darüber.
	$doppelt = get_posts(
		array(
			'post_type'      => 'rsr_anmeldung',
			'post_status'    => 'private',
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => '_rsr_veranstaltung', 'value' => $post->ID ),
				array( 'key' => '_rsr_email', 'value' => strtolower( $email ) ),
			),
		)
	);
	if ( $doppelt ) {
		$weiter( 'angemeldet' );
	}
	if ( $v['plaetze'] - $v['belegt'] <= 0 ) {
		$weiter( 'voll' );
	}

	$text = sprintf( "Veranstaltung: %s\nName: %s\nSchule: %s\nE-Mail: %s\nErnährung: %s\n", $v['titel'], $name, $schule, $email, $essen ? $essen : 'keine Angabe' );
	$neu  = wp_insert_post(
		array(
			'post_type'    => 'rsr_anmeldung',
			'post_status'  => 'private',
			'post_title'   => $name . ' – ' . $v['titel'],
			'post_content' => $text,
		)
	);
	if ( ! $neu || is_wp_error( $neu ) ) {
		$weiter( 'fehler' );
	}
	foreach ( array( 'veranstaltung' => $post->ID, 'name' => $name, 'schule' => $schule, 'email' => strtolower( $email ), 'ernaehrung' => $essen ) as $k => $w ) {
		update_post_meta( $neu, '_rsr_' . $k, $w );
	}

	$wann = wp_strip_all_tags( rsr_veranstaltung_wann( $v['beginn'], $v['ende'] ) );
	wp_mail(
		$email,
		'Deine Anmeldung: ' . $v['titel'],
		"Hallo {$name},\n\ndu bist angemeldet für „{$v['titel']}“.\n\nWann: {$wann}\nWo: {$v['ort']}\n\n"
		. "Bist du unter 16? Dann bring bitte das unterschriebene Einverständnis deiner Eltern zur Veranstaltung mit. Die Vorlage:\n" . home_url( '/dokumente/mitmachen-vorlage-einverstaendnis.pdf' ) . "\n\n"
		. "Du kannst nicht kommen? Antworte kurz auf diese Mail, dann geben wir deinen Platz weiter.\n\n"
		. 'Deine Angaben löschen wir ' . RSR_ANMELDUNG_AUFBEWAHRUNG . " Tage nach der Veranstaltung.\n\nRegionsschülerrat Hannover",
		array( 'Reply-To: ' . rsr_mail( 'vorstand' ) )
	);
	wp_mail( rsr_formular_empfaenger(), '[RSR-Homepage] Neue Anmeldung: ' . $v['titel'], $text, array( 'Reply-To: ' . $email ) );

	$weiter( 'angemeldet' );
}

/* ======================================================================
 * W6 Newsletter (Double-Opt-in)
 * Hinweis: Versand der Ausgaben ist nicht Teil dieses Moduls; ein eigenes
 * Newsletter-Werkzeug kann diese Anmeldung später ersetzen. Abmeldelink für jede
 * Ausgabe: rsr_newsletter_abmeldelink( $abonnent_id ).
 * ==================================================================== */

function rsr_newsletter_listen(): array {
	return array(
		'schulen'  => 'Für Schulen (SV-Lehrkräfte, Schulleitungen)',
		'schueler' => 'Für Schüler*innen',
	);
}

function rsr_newsletter_hash( string $token ): string {
	return hash_hmac( 'sha256', $token, wp_salt( 'auth' ) );
}

/** Abmelde-Token: aus ID und Adresse abgeleitet (nicht gespeichert), gilt dauerhaft. */
function rsr_newsletter_abmelde_token( int $id ): string {
	$mail = (string) get_post_meta( $id, '_rsr_email', true );
	return $id . '-' . substr( hash_hmac( 'sha256', 'abmelden|' . $id . '|' . $mail, wp_salt( 'auth' ) ), 0, 32 );
}

function rsr_newsletter_abmeldelink( int $id ): string {
	return add_query_arg( 'abmelden', rsr_newsletter_abmelde_token( $id ), home_url( '/newsletter/' ) );
}

function rsr_newsletter_abmelde_id( string $token ): int {
	if ( ! preg_match( '/^(\d+)-[a-f0-9]{32}$/', $token, $m ) ) {
		return 0;
	}
	$id = (int) $m[1];
	return 'rsr_abonnent' === get_post_type( $id ) && hash_equals( rsr_newsletter_abmelde_token( $id ), $token ) ? $id : 0;
}

add_shortcode( 'rsr_newsletter_formular', 'rsr_newsletter_formular' );

function rsr_newsletter_formular(): string {
	// phpcs:disable WordPress.Security.NonceVerification
	$status  = isset( $_GET['rsr_nl'] ) ? sanitize_key( wp_unslash( $_GET['rsr_nl'] ) ) : '';
	$abmelden = isset( $_GET['abmelden'] ) ? sanitize_text_field( wp_unslash( $_GET['abmelden'] ) ) : '';
	// phpcs:enable
	$p    = rsr_mitmachen_pflicht();
	$ziel = esc_url( admin_url( 'admin-post.php' ) );
	$box  = fn( string $klasse, string $inhalt, string $rolle = 'status' ) => '<div class="hinweis ' . $klasse . '" role="' . $rolle . '" tabindex="-1" id="newsletter-status">' . $inhalt . '</div>';

	// Abmelden: erst nach Klick auf den Knopf (Mail-Scanner rufen Links automatisch auf).
	if ( $abmelden ) {
		if ( ! rsr_newsletter_abmelde_id( $abmelden ) ) {
			return $box( 'hinweis--fehler', '<p><strong>Dieser Abmeldelink ist ungültig oder du bist schon abgemeldet.</strong></p>', 'alert' );
		}
		return '<form class="formular mm-ergebnis" method="post" action="' . $ziel . '"><div class="hinweis hinweis--info" id="newsletter-status"><p class="hinweis__titel">Newsletter abbestellen</p><p>Möchtest du keine Newsletter mehr bekommen? Wir löschen deine Adresse dann sofort.</p>'
			. '<input type="hidden" name="action" value="rsr_newsletter"><input type="hidden" name="schritt" value="abmelden"><input type="hidden" name="token" value="' . esc_attr( $abmelden ) . '">'
			. '<button class="btn" type="submit">Jetzt abmelden</button></div></form>';
	}

	$meldungen = array(
		'pruefen'    => array( 'hinweis--info', '<p class="hinweis__titel">Bitte bestätige deine Anmeldung.</p><p>Wir haben dir eine E-Mail geschickt. Klick auf den Link darin, erst dann bist du angemeldet. Der Link gilt ' . RSR_NEWSLETTER_BESTAETIGEN . ' Tage. Kommt nichts an, schau im Spam-Ordner nach.</p>' ),
		'bestaetigt' => array( 'hinweis--info', '<p class="hinweis__titel">Danke, deine Anmeldung ist bestätigt.</p><p>Du bekommst ab der nächsten Ausgabe unseren Newsletter. Abmelden kannst du dich über den Link in jeder Mail.</p>' ),
		'abgemeldet' => array( 'hinweis--info', '<p class="hinweis__titel">Du bist abgemeldet.</p><p>Wir haben deine Adresse gelöscht.</p>' ),
		'ungueltig'  => array( 'hinweis--fehler', '<p><strong>Dieser Bestätigungslink ist ungültig oder abgelaufen. Bitte melde dich erneut an.</strong></p>' ),
		'limit'      => array( 'hinweis--fehler', '<p><strong>Zu viele Anmeldungen in kurzer Zeit. Bitte versuch es in einigen Minuten erneut.</strong></p>' ),
		'fehler'     => array( 'hinweis--fehler', '<p><strong>Die Anmeldung hat nicht geklappt. Bitte wähle mindestens einen Newsletter, gib deine E-Mail-Adresse an und stimm der Datenschutzerklärung zu.</strong></p>' ),
	);
	$meldungen['spam'] = $meldungen['fehler'];
	$oben              = isset( $meldungen[ $status ] ) ? $box( $meldungen[ $status ][0], $meldungen[ $status ][1], 'hinweis--fehler' === $meldungen[ $status ][0] ? 'alert' : 'status' ) : '';

	ob_start();
	echo $oben; // phpcs:ignore WordPress.Security.EscapeOutput
	?>
<form class="formular" data-rsr-formular data-rsr-newsletter method="post" action="<?php echo $ziel; // phpcs:ignore ?>" aria-labelledby="anmelden">
  <div data-rsr-formularstatus hidden aria-live="polite"<?php echo $oben ? '' : ' id="newsletter-status"'; ?>></div>
  <input type="hidden" name="action" value="rsr_newsletter">
  <input type="hidden" name="schritt" value="anmelden">
  <input type="hidden" name="rsr_ts" value="<?php echo esc_attr( rsr_formular_zeitstempel() ); ?>">
  <fieldset class="feld" aria-describedby="nl-listen-hilfe">
    <legend>Welche Newsletter möchtest du bekommen? <?php echo $p; // phpcs:ignore ?></legend>
    <p class="hilfe" id="nl-listen-hilfe">Wähle mindestens einen aus.</p>
    <div class="wahl"><input type="checkbox" id="nl-schulen" name="listen[]" value="schulen"><label for="nl-schulen"><?php echo esc_html( rsr_newsletter_listen()['schulen'] ); ?></label></div>
    <div class="wahl"><input type="checkbox" id="nl-schueler" name="listen[]" value="schueler"><label for="nl-schueler"><?php echo esc_html( rsr_newsletter_listen()['schueler'] ); ?></label></div>
  </fieldset>
  <div class="feld"><label for="nl-mail">E-Mail <?php echo $p; // phpcs:ignore ?></label><input type="email" id="nl-mail" name="email" required autocomplete="email" maxlength="200"></div>
  <?php echo rsr_mitmachen_hp( 'nl' ); // phpcs:ignore ?>
  <div class="feld"><div class="wahl"><input type="checkbox" id="nl-ds" name="datenschutz" value="1" required><label for="nl-ds">Ich bin einverstanden, dass der RSR meine E-Mail-Adresse für den Newsletter speichert. Ich kann mich jederzeit abmelden. Mehr in der <a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>">Datenschutzerklärung</a>. <?php echo $p; // phpcs:ignore ?></label></div></div>
  <button class="btn btn--gelb" type="submit">Newsletter bestellen</button>
</form>
	<?php
	return (string) ob_get_clean();
}

function rsr_newsletter_seite(): string {
	return home_url( '/newsletter/' );
}

function rsr_newsletter_finden( string $email ): int {
	$ids = get_posts(
		array(
			'post_type'      => 'rsr_abonnent',
			'post_status'    => 'private',
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'meta_key'       => '_rsr_email', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $email, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

add_action( 'admin_post_nopriv_rsr_newsletter', 'rsr_newsletter_empfangen' );
add_action( 'admin_post_rsr_newsletter', 'rsr_newsletter_empfangen' );

function rsr_newsletter_empfangen(): void {
	// phpcs:disable WordPress.Security.NonceVerification -- öffentliches Formular, Schutz über signierten Zeitstempel
	$weiter = fn( string $s ) => rsr_mitmachen_weiter( rsr_newsletter_seite(), 'rsr_nl', $s, 'newsletter-status' );
	$schritt = isset( $_POST['schritt'] ) ? sanitize_key( wp_unslash( $_POST['schritt'] ) ) : '';

	if ( 'abmelden' === $schritt ) {
		$id = rsr_newsletter_abmelde_id( isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '' );
		if ( $id ) {
			wp_delete_post( $id, true ); // Datensparsam: Abmeldung löscht den Datensatz
		}
		$weiter( 'abgemeldet' );
	}

	$spam = rsr_mitmachen_spam( 'nl' );
	if ( 'honeypot' === $spam ) {
		$weiter( 'pruefen' );
	} elseif ( $spam ) {
		$weiter( $spam );
	}
	$email  = strtolower( sanitize_email( isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$listen = isset( $_POST['listen'] ) && is_array( $_POST['listen'] ) ? array_values( array_intersect( array_keys( rsr_newsletter_listen() ), array_map( 'sanitize_key', wp_unslash( $_POST['listen'] ) ) ) ) : array();
	if ( ! is_email( $email ) || ! $listen || empty( $_POST['datenschutz'] ) ) {
		$weiter( 'fehler' );
	}
	// phpcs:enable

	$id = rsr_newsletter_finden( $email );
	if ( ! $id ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'rsr_abonnent',
				'post_status' => 'private',
				'post_title'  => $email,
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			$weiter( 'fehler' );
		}
		update_post_meta( $id, '_rsr_email', $email );
		update_post_meta( $id, '_rsr_status', 'ausstehend' );
		update_post_meta( $id, '_rsr_listen', $listen );
	}
	// Neue Auswahl gilt erst nach Bestätigung (auch für schon bestätigte Adressen).
	$token = wp_generate_password( 32, false, false );
	update_post_meta( $id, '_rsr_listen_neu', $listen );
	update_post_meta( $id, '_rsr_token_hash', rsr_newsletter_hash( $token ) );
	update_post_meta( $id, '_rsr_token_zeit', time() );

	$namen = implode( "\n", array_map( fn( $l ) => '- ' . rsr_newsletter_listen()[ $l ], $listen ) );
	wp_mail(
		$email,
		'Bitte bestätige deine Anmeldung zum RSR-Newsletter',
		"Hallo,\n\njemand, hoffentlich du, hat diese Adresse für den Newsletter des Regionsschülerrats Hannover angemeldet:\n{$namen}\n\n"
		. "Bitte bestätige die Anmeldung mit diesem Link:\n" . add_query_arg( 'bestaetigen', $token, rsr_newsletter_seite() ) . "\n\n"
		. 'Der Link gilt ' . RSR_NEWSLETTER_BESTAETIGEN . " Tage. Warst du das nicht? Dann ignoriere diese Mail. Ohne Bestätigung löschen wir die Adresse automatisch.\n\n"
		. "Abmelden kannst du dich jederzeit über den Link in jeder Ausgabe:\n" . rsr_newsletter_abmeldelink( (int) $id ) . "\n\nRegionsschülerrat Hannover",
		array( 'Reply-To: ' . rsr_mail( 'allgemein' ) )
	);
	$weiter( 'pruefen' );
}

/* Bestätigen beim Aufruf von /newsletter/?bestaetigen=<token> */
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['bestaetigen'] ) || ! is_page( 'newsletter' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$token  = sanitize_text_field( wp_unslash( $_GET['bestaetigen'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$weiter = fn( string $s ) => rsr_mitmachen_weiter( rsr_newsletter_seite(), 'rsr_nl', $s, 'newsletter-status' );
		$ids    = preg_match( '/^[A-Za-z0-9]{32}$/', $token ) ? get_posts(
			array(
				'post_type'      => 'rsr_abonnent',
				'post_status'    => 'private',
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'meta_key'       => '_rsr_token_hash', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => rsr_newsletter_hash( $token ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		) : array();
		$id = $ids ? (int) $ids[0] : 0;
		if ( ! $id || time() - (int) get_post_meta( $id, '_rsr_token_zeit', true ) > RSR_NEWSLETTER_BESTAETIGEN * DAY_IN_SECONDS ) {
			$weiter( 'ungueltig' );
		}
		update_post_meta( $id, '_rsr_listen', (array) get_post_meta( $id, '_rsr_listen_neu', true ) );
		update_post_meta( $id, '_rsr_status', 'bestaetigt' );
		update_post_meta( $id, '_rsr_bestaetigt_am', current_time( 'Y-m-d H:i' ) );
		delete_post_meta( $id, '_rsr_listen_neu' );
		delete_post_meta( $id, '_rsr_token_hash' );
		delete_post_meta( $id, '_rsr_token_zeit' );
		$weiter( 'bestaetigt' );
	}
);

/* ======================================================================
 * Aufräumen (täglich, Hook aus rsr-sync.php)
 * ==================================================================== */

add_action(
	'rsr_taeglich_aufraeumen',
	function () {
		// Anmeldungen: 30 Tage nach Beginn der Veranstaltung (oder wenn die Veranstaltung fehlt).
		$grenze = gmdate( 'Y-m-d\TH:i', strtotime( rsr_jetzt_lokal() ) - RSR_ANMELDUNG_AUFBEWAHRUNG * DAY_IN_SECONDS );
		$cache  = array();
		foreach ( get_posts( array( 'post_type' => 'rsr_anmeldung', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 1000 ) ) as $id ) {
			$v = (int) get_post_meta( $id, '_rsr_veranstaltung', true );
			if ( ! isset( $cache[ $v ] ) ) {
				$cache[ $v ] = 'rsr_veranstaltung' === get_post_type( $v ) ? (string) get_post_meta( $v, '_rsr_beginn', true ) : '';
			}
			if ( '' === $cache[ $v ] || $cache[ $v ] < $grenze ) {
				wp_delete_post( (int) $id, true );
			}
		}
		// Unbestätigte Abonnements nach 7 Tagen. Bestätigte Adressen mit abgelaufenem neuem Token: nur Token entfernen.
		foreach ( get_posts( array( 'post_type' => 'rsr_abonnent', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 1000, 'meta_key' => '_rsr_token_zeit', 'meta_value' => time() - RSR_NEWSLETTER_BESTAETIGEN * DAY_IN_SECONDS, 'meta_compare' => '<', 'meta_type' => 'NUMERIC' ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( 'bestaetigt' === get_post_meta( $id, '_rsr_status', true ) ) {
				delete_post_meta( $id, '_rsr_token_hash' );
				delete_post_meta( $id, '_rsr_token_zeit' );
				delete_post_meta( $id, '_rsr_listen_neu' );
			} else {
				wp_delete_post( (int) $id, true );
			}
		}
	}
);

/* ======================================================================
 * Beispieldaten (nur WP-CLI):
 *   wp rsr veranstaltungen-beispiel /seed/sync/mitmachen-veranstaltungen.json
 * Legt Veranstaltungen aus der Prototyp-Datei an, wenn es den slug noch nicht gibt.
 * „belegt“ wird nicht übernommen (echte Anmeldungen zählen).
 * ==================================================================== */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'rsr veranstaltungen-beispiel',
		function ( array $args ) {
			$datei = $args[0] ?? '/seed/sync/mitmachen-veranstaltungen.json';
			$liste = is_readable( $datei ) ? json_decode( (string) file_get_contents( $datei ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! is_array( $liste ) ) {
				WP_CLI::error( 'Datei nicht lesbar: ' . $datei );
			}
			$n = 0;
			foreach ( $liste as $v ) {
				if ( rsr_veranstaltung_finden( $v['slug'] ) ) {
					continue;
				}
				$id = wp_insert_post(
					wp_slash(
						array(
							'post_type'    => 'rsr_veranstaltung',
							'post_status'  => 'publish',
							'post_title'   => $v['titel'],
							'post_name'    => $v['slug'],
							'post_excerpt' => $v['teaser'],
							'post_content' => '<!-- wp:html -->' . $v['text'] . '<!-- /wp:html -->',
						)
					)
				);
				foreach ( array( 'art', 'beginn', 'ende', 'ort', 'zielgruppe', 'plaetze' ) as $k ) {
					update_post_meta( $id, '_rsr_' . $k, (string) ( $v[ $k ] ?? '' ) );
				}
				++$n;
			}
			WP_CLI::success( $n . ' Veranstaltungen angelegt.' );
		}
	);
}
