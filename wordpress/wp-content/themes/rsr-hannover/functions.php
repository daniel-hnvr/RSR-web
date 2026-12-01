<?php
/**
 * Theme RSR Hannover.
 *
 * Gemeinsame Dateien unter shared/ (CSS, JS, Schriften, Logos, Leaflet) und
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
<p><label for="rsr_foto"><strong>Foto im Seitenkopf</strong></label><br><select id="rsr_foto" name="rsr_foto">
	<option value="">Kein Foto</option>
				<?php
				$foto_aktuell = (string) get_post_meta( $post->ID, 'rsr_foto', true );
				foreach ( rsr_fotos() as $schluessel => $foto ) {
					printf( '<option value="%s"%s>%s</option>', esc_attr( $schluessel ), selected( $foto_aktuell, $schluessel, false ), esc_html( $foto['titel'] ) );
				}
				?>
</select></p>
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
		$foto = sanitize_key( wp_unslash( $_POST['rsr_foto'] ?? '' ) );
		update_post_meta( $post_id, 'rsr_foto', isset( rsr_fotos()[ $foto ] ) ? $foto : '' );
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

/* ---------- Fotos (shared/assets/fotos/fotos.json, mit Bildnachweis) ---------- */
function rsr_fotos(): array {
	static $fotos = null;
	if ( null === $fotos ) {
		$datei = get_theme_file_path( 'shared/assets/fotos/fotos.json' );
		$fotos = is_readable( $datei ) ? (array) json_decode( (string) file_get_contents( $datei ), true ) : array();
	}
	return $fotos;
}

/** Foto mit Bildnachweis am Bild. Bei CC BY / CC BY-SA ist der Hinweis Pflicht. */
function rsr_foto_html( string $name, string $klasse = '', string $laden = 'lazy' ): string {
	$f = rsr_fotos()[ $name ] ?? null;
	if ( ! $f ) {
		return '';
	}
	$basis = get_theme_file_uri( 'shared/assets/fotos/' );
	$frei  = (bool) preg_match( '/^(cc0|public domain)/i', (string) $f['lizenz'] );
	return sprintf(
		'<figure class="foto %1$s"><img src="%2$s" srcset="%3$s 800w, %2$s 1600w" sizes="(min-width: 900px) 50vw, 100vw" width="%4$d" height="%5$d" alt="%6$s" loading="%7$s" decoding="async" style="object-position:%8$s"><figcaption class="foto__nachweis">Foto: %9$s%10$s</figcaption></figure>',
		esc_attr( $klasse ),
		esc_url( $basis . $f['datei'] ),
		esc_url( $basis . $f['datei_klein'] ),
		(int) $f['breite'],
		(int) $f['hoehe'],
		esc_attr( $f['alt'] ),
		'eager' === $laden ? 'eager' : 'lazy',
		esc_attr( $f['fokus'] ),
		esc_html( $f['autor'] ),
		$frei ? '' : ', ' . esc_html( $f['lizenz'] )
	);
}

add_shortcode(
	'rsr_foto',
	function ( $a ) {
		$a = shortcode_atts( array( 'name' => '', 'klasse' => '', 'laden' => 'lazy' ), $a );
		return rsr_foto_html( $a['name'], $a['klasse'], $a['laden'] );
	}
);

add_shortcode(
	'rsr_bildnachweise',
	function () {
		$html = '<ul class="bildnachweise">';
		foreach ( rsr_fotos() as $f ) {
			$lizenz = $f['lizenz_url'] ? sprintf( '<a href="%s">%s</a>', esc_url( $f['lizenz_url'] ), esc_html( $f['lizenz'] ) ) : esc_html( $f['lizenz'] );
			$html  .= sprintf( '<li><strong>%s</strong><br>Foto: %s · %s · <a href="%s">Quelle: Wikimedia Commons</a></li>', esc_html( $f['titel'] ), esc_html( $f['autor'] ?: 'unbekannt' ), $lizenz, esc_url( $f['quelle'] ) );
		}
		return $html . '</ul>';
	}
);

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
function rsr_seitenkopf( string $titel, string $kicker = '', string $lead = '', array $krumen = array(), string $foto = '' ): void {
	$foto_html = $foto ? rsr_foto_html( $foto, '', 'eager' ) : '';
	echo '<div class="seitenkopf' . ( $foto_html ? ' mit-foto' : '' ) . '">' . $foto_html . '<div class="wrap"><nav class="brotkrumen" aria-label="Brotkrumen"><ol>'; // phpcs:ignore
	printf( '<li><a href="%s">Startseite</a></li>', esc_url( home_url( '/' ) ) );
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
