<?php
/**
 * Theme RSR Hannover.
 *
 * Gemeinsame Dateien unter shared/ (CSS, JS, Schriften, Logos, Kartengrundlage) und
 * navigation.json werden von tools/build.mjs aus dem Repo-Ordner shared/
 * hierher kopiert. Nicht hier bearbeiten, sondern in shared/.
 */

defined( 'ABSPATH' ) || exit;

define( 'RSR_THEME_VERSION', '0.1.0' );

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'shared/css/rsr.css' );
		add_post_type_support( 'page', 'excerpt' );
		register_nav_menus(
			array(
				'haupt' => 'Hauptmenü',
				'meta'  => 'Schnellzugriff (oben)',
				'fuss1' => 'Fußbereich, Spalte 1',
				'fuss2' => 'Fußbereich, Spalte 2',
				'fuss3' => 'Fußbereich, Spalte 3',
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$v = RSR_THEME_VERSION . '-' . (string) @filemtime( get_theme_file_path( 'shared/css/rsr.css' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		wp_enqueue_style( 'rsr', get_theme_file_uri( 'shared/css/rsr.css' ), array(), $v );
		wp_enqueue_script( 'rsr', get_theme_file_uri( 'shared/js/rsr.js' ), array(), $v, array( 'strategy' => 'defer', 'in_footer' => false ) );
		// Seiten bestehen aus eigenem Markup; die Kern-Blockstile bleiben für Bilder/Spalten im Editor-Inhalt.
		wp_dequeue_style( 'classic-theme-styles' );
	}
);

/** Spekulative Vorab-Ladung als Inline-Skript verletzt die CSP, daher aus. */
add_filter( 'wp_speculation_rules_configuration', '__return_null' );

/* ---------- Seiten-Einstellungen: Dachzeile, Vorspann, Layout ---------- */
add_action(
	'init',
	function () {
		foreach ( array( 'rsr_kicker', 'rsr_lead', 'rsr_layout', 'rsr_klasse', 'rsr_lang', 'rsr_foto' ) as $k ) {
			register_post_meta(
				'page',
				$k,
				array(
					'type'          => 'string',
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => fn() => current_user_can( 'edit_pages' ),
				)
			);
		}
	}
);

add_action(
	'add_meta_boxes_page',
	function () {
		add_meta_box(
			'rsr-seite',
			'Seitenkopf (RSR)',
			function ( WP_Post $post ) {
				wp_nonce_field( 'rsr_seite', 'rsr_seite_nonce' );
				$w = fn( $k ) => esc_attr( (string) get_post_meta( $post->ID, $k, true ) );
				$layout = (string) get_post_meta( $post->ID, 'rsr_layout', true );
				?>
<p><label for="rsr_kicker"><strong>Dachzeile</strong> (kurz, steht über dem Titel)</label><br><input class="widefat" id="rsr_kicker" name="rsr_kicker" value="<?php echo $w( 'rsr_kicker' ); // phpcs:ignore ?>"></p>
<p><label for="rsr_lead"><strong>Vorspann</strong> (ein bis zwei Sätze)</label><br><textarea class="widefat" rows="3" id="rsr_lead" name="rsr_lead"><?php echo esc_textarea( (string) get_post_meta( $post->ID, 'rsr_lead', true ) ); ?></textarea></p>
<p><label for="rsr_layout"><strong>Layout</strong></label><br><select id="rsr_layout" name="rsr_layout">
	<option value="standard"<?php selected( $layout, 'standard' ); ?>>Standard: Text, schmal</option>
	<option value="breit"<?php selected( $layout, 'breit' ); ?>>Breit: Tabellen und Raster</option>
	<option value="voll"<?php selected( $layout, 'voll' ); ?>>Voll: Inhalt bringt eigene Abschnitte mit</option>
</select></p>
<p class="description"><strong>Foto im Seitenkopf:</strong> Beitragsbild der Seite festlegen; Bildrechte in der Mediathek eintragen.</p>
				<?php
			},
			'page',
			'side'
		);
	}
);

add_action(
	'save_post_page',
	function ( int $post_id ) {
		if ( ! isset( $_POST['rsr_seite_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['rsr_seite_nonce'] ) ), 'rsr_seite' ) || ! current_user_can( 'edit_page', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, 'rsr_kicker', sanitize_text_field( wp_unslash( $_POST['rsr_kicker'] ?? '' ) ) );
		update_post_meta( $post_id, 'rsr_lead', wp_kses( wp_unslash( $_POST['rsr_lead'] ?? '' ), array( 'a' => array( 'href' => true ), 'strong' => array() ) ) );
		$layout = sanitize_key( wp_unslash( $_POST['rsr_layout'] ?? 'standard' ) );
		update_post_meta( $post_id, 'rsr_layout', in_array( $layout, array( 'standard', 'breit', 'voll' ), true ) ? $layout : 'standard' );
	}
);

/* ---------- Shortcodes des Themes ---------- */
add_shortcode(
	'rsr_logo',
	function ( $a ) {
		$a = shortcode_atts( array( 'variante' => 'navy', 'klasse' => '', 'alt' => 'Regionsschülerrat Hannover' ), $a );
		return sprintf(
			'<img class="%s" src="%s" alt="%s">',
			esc_attr( $a['klasse'] ),
			esc_url( get_theme_file_uri( 'shared/assets/logo/rsr-logo-' . ( 'weiss' === $a['variante'] ? 'weiss' : 'navy' ) . '.svg' ) ),
			esc_attr( $a['alt'] )
		);
	}
);
add_shortcode( 'rsr_suche', fn() => get_search_form( array( 'echo' => false ) ) );

/* ---------- Fotos und Bildrechte ----------
 * Fotos liegen in der Mediathek. Bildrechte (Urheber*in, Lizenz, Quelle)
 * stehen als Felder am Medium; Titel und Alternativtext sind die Felder von
 * WordPress. Das Foto im Seitenkopf ist das Beitragsbild der Seite.
 * shared/assets/fotos/fotos.json bleibt nur als Rückfall (z. B. vor dem Seed).
 */

/** Lizenzen zur Auswahl in der Mediathek (Wert = Anzeige). */
function rsr_lizenzen(): array {
	return array( 'CC0', 'Public domain', 'CC BY 2.0', 'CC BY 3.0', 'CC BY 4.0', 'CC BY-SA 3.0', 'CC BY-SA 3.0 de', 'CC BY-SA 4.0', 'Eigenes Foto', 'Andere' );
}

/** Bildausschnitt prüfen: ein oder zwei Angaben wie „50% 40%“ oder „center top“. */
function rsr_fokus_bereinigen( string $fokus ): string {
	$fokus = strtolower( trim( preg_replace( '/\s+/', ' ', $fokus ) ) );
	$teil  = '(\d{1,3}(\.\d+)?%|left|right|top|bottom|center)';
	return preg_match( '/^' . $teil . '( ' . $teil . ')?$/', $fokus ) ? $fokus : '';
}

add_filter(
	'attachment_fields_to_edit',
	function ( array $felder, WP_Post $post ): array {
		if ( ! wp_attachment_is_image( $post ) ) {
			return $felder;
		}
		$m      = fn( $k ) => (string) get_post_meta( $post->ID, $k, true );
		$name   = 'attachments[' . $post->ID . ']';
		$lizenz = $m( 'rsr_lizenz' );
		$optionen = '<option value="">keine Angabe</option>';
		// Älterer Wert außerhalb der Liste bleibt wählbar und geht beim Speichern nicht verloren.
		$liste = '' === $lizenz || in_array( $lizenz, rsr_lizenzen(), true ) ? rsr_lizenzen() : array_merge( array( $lizenz ), rsr_lizenzen() );
		foreach ( $liste as $l ) {
			$optionen .= sprintf( '<option value="%1$s"%2$s>%1$s</option>', esc_attr( $l ), selected( $lizenz, $l, false ) );
		}
		$felder['rsr_autor']      = array(
			'label' => 'Urheber*in',
			'input' => 'text',
			'value' => $m( 'rsr_autor' ),
			'helps' => 'Name wie in der Lizenz verlangt. Leer lassen, wenn kein Bildnachweis nötig ist.',
		);
		$felder['rsr_lizenz']     = array(
			'label' => 'Lizenz',
			'input' => 'html',
			'html'  => sprintf( '<select name="%1$s[rsr_lizenz]" id="attachments-%2$d-rsr_lizenz">%3$s</select>', esc_attr( $name ), (int) $post->ID, $optionen ),
			'helps' => 'Bei CC0 und Public domain erscheint kein ©-Hinweis am Bild.',
		);
		$felder['rsr_lizenz_url'] = array(
			'label' => 'Lizenz-Link',
			'input' => 'text',
			'value' => $m( 'rsr_lizenz_url' ),
			'helps' => 'z. B. https://creativecommons.org/licenses/by-sa/4.0/',
		);
		$felder['rsr_quelle']     = array(
			'label' => 'Quelle (Link)',
			'input' => 'text',
			'value' => $m( 'rsr_quelle' ),
			'helps' => 'Seite, von der das Foto stammt, z. B. bei Wikimedia Commons.',
		);
		$felder['rsr_fokus']      = array(
			'label' => 'Bildausschnitt',
			'input' => 'text',
			'value' => $m( 'rsr_fokus' ),
			'helps' => 'Welcher Teil sichtbar bleibt, wenn das Foto beschnitten wird: waagerecht und senkrecht in Prozent, z. B. „50% 40%“ (Mitte, etwas oberhalb). Leer = Mitte.',
		);
		return $felder;
	},
	10,
	2
);

add_filter(
	'attachment_fields_to_save',
	function ( array $post, array $eingabe ): array {
		$id = (int) ( $post['ID'] ?? 0 );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			return $post;
		}
		if ( isset( $eingabe['rsr_autor'] ) ) {
			update_post_meta( $id, 'rsr_autor', sanitize_text_field( $eingabe['rsr_autor'] ) );
		}
		if ( isset( $eingabe['rsr_lizenz'] ) ) {
			$lizenz = sanitize_text_field( $eingabe['rsr_lizenz'] );
			$bisher = (string) get_post_meta( $id, 'rsr_lizenz', true );
			update_post_meta( $id, 'rsr_lizenz', in_array( $lizenz, rsr_lizenzen(), true ) || $lizenz === $bisher ? $lizenz : '' );
		}
		foreach ( array( 'rsr_lizenz_url', 'rsr_quelle' ) as $k ) {
			if ( isset( $eingabe[ $k ] ) ) {
				update_post_meta( $id, $k, esc_url_raw( trim( $eingabe[ $k ] ), array( 'http', 'https' ) ) );
			}
		}
		if ( isset( $eingabe['rsr_fokus'] ) ) {
			update_post_meta( $id, 'rsr_fokus', rsr_fokus_bereinigen( sanitize_text_field( $eingabe['rsr_fokus'] ) ) );
		}
		return $post;
	},
	10,
	2
);

/** Kein „sizes=auto“ an Inhaltsbildern: Foto-Markup bleibt gleich wie im Prototyp. */
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );

/** Rückfall: Fotos aus shared/assets/fotos/fotos.json (vom Seed in die Mediathek übernommen). */
function rsr_fotos(): array {
	static $fotos = null;
	if ( null === $fotos ) {
		$datei = get_theme_file_path( 'shared/assets/fotos/fotos.json' );
		$fotos = is_readable( $datei ) ? (array) json_decode( (string) file_get_contents( $datei ), true ) : array();
	}
	return $fotos;
}

/** Medium zu einem Foto-Schlüssel aus fotos.json (vom Seed angelegt als rsr-foto-{name}). */
function rsr_foto_anhang( string $name ): int {
	static $cache = array();
	$name = sanitize_title( $name );
	if ( '' === $name ) {
		return 0;
	}
	if ( ! isset( $cache[ $name ] ) ) {
		$ids            = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'name'           => 'rsr-foto-' . $name,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$cache[ $name ] = $ids ? (int) $ids[0] : 0;
	}
	return $cache[ $name ];
}

/** Bildrechte eines Mediums. */
function rsr_bildrechte( int $id ): array {
	return array(
		'titel'      => get_the_title( $id ),
		'autor'      => (string) get_post_meta( $id, 'rsr_autor', true ),
		'lizenz'     => (string) get_post_meta( $id, 'rsr_lizenz', true ),
		'lizenz_url' => (string) get_post_meta( $id, 'rsr_lizenz_url', true ),
		'quelle'     => (string) get_post_meta( $id, 'rsr_quelle', true ),
	);
}

/** Namensnennung nötig: Urheber*in angegeben und Lizenz nicht CC0/Public domain. */
function rsr_nennung_noetig( array $f ): bool {
	return '' !== trim( (string) $f['autor'] ) && ! preg_match( '/^(cc0|public domain)/i', trim( (string) $f['lizenz'] ) );
}

/**
 * Markup eines Fotos – identisch zum Prototyp (tools/build.mjs).
 * $f: src, srcset, breite, hoehe, alt, fokus, titel, autor, lizenz, lizenz_url, quelle.
 */
function rsr_foto_markup( array $f, string $klasse, string $laden ): string {
	static $nr = 0;
	$widget = '';
	if ( rsr_nennung_noetig( $f ) ) {
		++$nr;
		$titel  = $f['quelle'] ? sprintf( '<a href="%s">%s</a>', esc_url( $f['quelle'] ), esc_html( $f['titel'] ) ) : esc_html( $f['titel'] );
		$lizenz = $f['lizenz_url'] ? sprintf( '<a href="%s" rel="license">%s</a>', esc_url( $f['lizenz_url'] ), esc_html( $f['lizenz'] ) ) : esc_html( $f['lizenz'] );
		$widget = sprintf(
			'<div class="bildrechte">' . "\n" . '  <button type="button" class="bildrechte__knopf" aria-expanded="false" aria-controls="bildrechte-%1$d"><span aria-hidden="true">©</span><span class="sr-only">Bildrechte anzeigen</span></button>' . "\n" . '  <div class="bildrechte__text" id="bildrechte-%1$d"><p>Foto: %2$s · %3$s · %4$s</p></div>' . "\n" . '</div>',
			$nr,
			$titel,
			esc_html( $f['autor'] ),
			$lizenz
		);
	}
	// Hero-Fotos füllen die volle Breite, alle anderen höchstens die halbe.
	$sizes = preg_match( '/\bhero__foto\b/', $klasse ) ? '100vw' : '(min-width: 900px) 50vw, 100vw';
	return sprintf(
		'<figure class="foto%1$s">' . "\n" . '  <img src="%2$s" srcset="%3$s" sizes="%4$s" width="%5$d" height="%6$d" alt="%7$s" loading="%8$s" decoding="async" style="object-position:%9$s">' . "\n" . '  %10$s' . "\n" . '</figure>',
		$klasse ? ' ' . esc_attr( $klasse ) : '',
		esc_url( $f['src'] ),
		esc_attr( $f['srcset'] ),
		$sizes,
		(int) $f['breite'],
		(int) $f['hoehe'],
		esc_attr( $f['alt'] ),
		'eager' === $laden ? 'eager' : 'lazy',
		esc_attr( rsr_fokus_bereinigen( (string) $f['fokus'] ) ?: '50% 50%' ),
		$widget
	);
}

/**
 * Foto mit Bildrechte-Hinweis (©-Knopf), wenn die Lizenz eine Namensnennung verlangt.
 *
 * @param int|string $foto Medien-ID oder Foto-Schlüssel (rsr-foto-{name} in der Mediathek, sonst fotos.json).
 */
function rsr_foto_html( $foto, string $klasse = '', string $laden = 'lazy' ): string {
	$id = is_int( $foto ) ? $foto : rsr_foto_anhang( (string) $foto );
	if ( $id > 0 && wp_attachment_is_image( $id ) ) {
		$bild = wp_get_attachment_image_src( $id, 'full' );
		if ( $bild ) {
			$srcset = wp_get_attachment_image_srcset( $id, 'full' );
			return rsr_foto_markup(
				array(
					'src'    => $bild[0],
					'srcset' => $srcset ? $srcset : $bild[0] . ' ' . (int) $bild[1] . 'w',
					'breite' => $bild[1],
					'hoehe'  => $bild[2],
					'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
					'fokus'  => (string) get_post_meta( $id, 'rsr_fokus', true ),
				) + rsr_bildrechte( $id ),
				$klasse,
				$laden
			);
		}
	}
	$f = is_string( $foto ) ? ( rsr_fotos()[ $foto ] ?? null ) : null;
	if ( ! $f ) {
		return '';
	}
	$basis = get_theme_file_uri( 'shared/assets/fotos/' );
	return rsr_foto_markup(
		array(
			'src'    => $basis . $f['datei'],
			'srcset' => $basis . $f['datei_klein'] . ' 800w, ' . $basis . $f['datei'] . ' 1600w',
		) + $f,
		$klasse,
		$laden
	);
}

/** Foto im Seitenkopf: Beitragsbild, sonst (alte Seiten) das Feld rsr_foto. */
function rsr_seitenfoto( int $post_id ) {
	$id = (int) get_post_thumbnail_id( $post_id );
	return $id ? $id : (string) get_post_meta( $post_id, 'rsr_foto', true );
}

add_shortcode(
	'rsr_foto',
	function ( $a ) {
		$a    = shortcode_atts( array( 'name' => '', 'klasse' => '', 'laden' => 'lazy', 'beitragsbild' => '' ), $a );
		$foto = $a['name'];
		if ( '1' === (string) $a['beitragsbild'] ) {
			$seite = (int) ( get_the_ID() ?: get_queried_object_id() );
			$bild  = $seite ? (int) get_post_thumbnail_id( $seite ) : 0;
			$foto  = $bild ? $bild : $foto;
		}
		return rsr_foto_html( $foto, $a['klasse'], $a['laden'] );
	}
);

/** Bildnachweise fürs Impressum: alle Bilder der Mediathek mit Bildrechte-Angaben. */
add_shortcode(
	'rsr_bildnachweise',
	function () {
		$ids    = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'image',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'relation' => 'OR',
					array( 'key' => 'rsr_autor', 'value' => '', 'compare' => '!=' ),
					array( 'key' => 'rsr_lizenz', 'value' => '', 'compare' => '!=' ),
				),
			)
		);
		$liste  = $ids ? array_map( 'rsr_bildrechte', $ids ) : array_values( rsr_fotos() );
		$html   = '<ul class="bildnachweise">';
		foreach ( $liste as $f ) {
			$teile = array( 'Foto: ' . esc_html( $f['autor'] ?: 'unbekannt' ) );
			if ( $f['lizenz'] ) {
				$teile[] = $f['lizenz_url'] ? sprintf( '<a href="%s" rel="license">%s</a>', esc_url( $f['lizenz_url'] ), esc_html( $f['lizenz'] ) ) : esc_html( $f['lizenz'] );
			}
			if ( $f['quelle'] ) {
				$host    = (string) wp_parse_url( $f['quelle'], PHP_URL_HOST );
				$teile[] = sprintf( '<a href="%s">Quelle: %s</a>', esc_url( $f['quelle'] ), esc_html( str_ends_with( $host, 'wikimedia.org' ) ? 'Wikimedia Commons' : preg_replace( '/^www\./', '', $host ) ) );
			}
			$html .= sprintf( '<li><strong>%s</strong><br>%s</li>', esc_html( $f['titel'] ), implode( ' · ', $teile ) );
		}
		return $html . '</ul>';
	}
);

/** Skyline Hannover (shared/assets/skyline-hannover.svg) inline, damit currentColor greift. */
function rsr_skyline_svg(): string {
	$datei = get_theme_file_path( 'shared/assets/skyline-hannover.svg' );
	if ( ! is_readable( $datei ) ) {
		return '';
	}
	$svg = (string) file_get_contents( $datei );
	$svg = preg_replace( array( '/<\?xml[^>]*\?>/', '/<!--.*?-->/s' ), '', $svg );
	return trim( (string) $svg );
}

/* ---------- Navigation ---------- */
function rsr_navigation_json(): array {
	static $nav = null;
	if ( null === $nav ) {
		$datei = get_theme_file_path( 'navigation.json' );
		$nav   = is_readable( $datei ) ? (array) json_decode( (string) file_get_contents( $datei ), true ) : array();
	}
	return $nav;
}

function rsr_link_ziel( string $slug ): string {
	$cfg = function_exists( 'rsr_config' ) ? rsr_config() : array();
	if ( '@portal' === $slug ) {
		return home_url( '/rsr-portal' );
	}
	if ( '@login' === $slug ) {
		return (string) ( $cfg['system_login_url'] ?? home_url( '/' ) );
	}
	return home_url( '/' . $slug . '/' );
}

function rsr_ist_aktuell( string $slug ): bool {
	if ( is_page( $slug ) ) {
		return true;
	}
	if ( is_singular( 'post' ) ) {
		return ( 'presse' === $slug && has_category( 'presse' ) ) || ( 'aktuelles' === $slug && ! has_category( 'presse' ) );
	}
	return 'suche' === $slug && is_search();
}

/**
 * Gibt ein Menü aus: das in WordPress zugewiesene Menü, sonst die Standard-
 * Navigation aus navigation.json.
 */
function rsr_menue( string $ort, array $standard ): void {
	if ( has_nav_menu( $ort ) ) {
		wp_nav_menu( array( 'theme_location' => $ort, 'container' => false, 'items_wrap' => '<ul>%3$s</ul>', 'depth' => 1 ) );
		return;
	}
	echo '<ul>';
	foreach ( $standard as $e ) {
		$slug = $e['slug'] ?? $e[0];
		$text = $e['titel'] ?? $e[1];
		$lang = isset( $e['lang'] ) && 'de' !== $e['lang'] ? sprintf( ' lang="%1$s" hreflang="%1$s"', esc_attr( $e['lang'] ) ) : '';
		printf( '<li><a href="%s"%s%s>%s</a></li>', esc_url( rsr_link_ziel( $slug ) ), $lang, rsr_ist_aktuell( $slug ) ? ' aria-current="page"' : '', esc_html( $text ) ); // phpcs:ignore
	}
	echo '</ul>';
}

function rsr_icon_theme( string $name ): string {
	$icons = array(
		'suche'     => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M15.5 15.5 21 21" stroke="currentColor" stroke-width="2.4" stroke-linecap="square"/></svg>',
		'menue'     => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 6h18M3 12h18M3 18h18" stroke="currentColor" stroke-width="2.4"/></svg>',
		'login'     => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M10 4h9v16h-9" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M3 12h11M10 8l4 4-4 4" fill="none" stroke="currentColor" stroke-width="2.4"/></svg>',
		'instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.4" cy="6.6" r="1.3" fill="currentColor"/></svg>',
	);
	return $icons[ $name ] ?? '';
}

/** Seitenkopf mit Brotkrumen, Dachzeile, Titel, Vorspann. */
function rsr_seitenkopf( string $titel, string $kicker = '', string $lead = '', array $krumen = array(), $foto = '', string $lang = 'de' ): void {
	$foto_html = $foto ? rsr_foto_html( $foto, '', 'eager' ) : ''; // Medien-ID (Beitragsbild) oder alter Foto-Schlüssel.
	echo '<div class="seitenkopf' . ( $foto_html ? ' mit-foto' : '' ) . '">' . $foto_html . '<div class="wrap"><nav class="brotkrumen" aria-label="' . ( 'en' === $lang ? 'Breadcrumb' : 'Brotkrumen' ) . '"><ol>'; // phpcs:ignore
	printf( '<li><a href="%s">%s</a></li>', esc_url( home_url( '/' ) ), 'en' === $lang ? 'Home' : 'Startseite' );
	foreach ( $krumen as $url => $text ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( $url ), esc_html( $text ) );
	}
	printf( '<li><span aria-current="page">%s</span></li></ol></nav>', esc_html( $titel ) );
	if ( $kicker ) {
		printf( '<p class="kicker">%s</p>', esc_html( $kicker ) );
	}
	printf( '<h1>%s</h1>', esc_html( $titel ) );
	if ( $lead ) {
		printf( '<p class="lead">%s</p>', wp_kses( do_shortcode( $lead ), array( 'a' => array( 'href' => true ), 'strong' => array() ) ) );
	}
	echo '</div></div>';
}

/** Suche: nur Seiten und Beiträge (keine Sync-Datensätze, keine Nachrichten). */
add_action(
	'pre_get_posts',
	function ( WP_Query $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) {
			$q->set( 'post_type', array( 'page', 'post' ) );
		}
	}
);

/** Seitentitel wie im Prototyp. */
add_filter( 'document_title_separator', fn() => '–' );

/** Beschreibung für Suchmaschinen aus dem Vorspann. */
add_action(
	'wp_head',
	function () {
		$text = '';
		if ( is_singular( 'page' ) ) {
			$text = (string) get_post_meta( get_queried_object_id(), 'rsr_lead', true );
		} elseif ( is_singular( 'post' ) ) {
			$text = get_the_excerpt();
		}
		if ( is_front_page() || ! $text ) {
			$text = 'Der Regionsschülerrat Hannover vertritt die Schülerinnen und Schüler aller weiterführenden Schulen in der Region Hannover.';
		}
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_strip_all_tags( do_shortcode( $text ) ) ) );
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( get_theme_file_uri( 'shared/assets/logo/rsr-logo-navy.svg' ) ) );
	},
	1
);
