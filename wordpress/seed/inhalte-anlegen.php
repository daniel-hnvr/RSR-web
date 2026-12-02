<?php
/**
 * Legt Seiten, Kategorien und Beispielmeldungen aus seiten.json / meldungen.json an
 * (erzeugt von tools/build.mjs aus shared/inhalte.mjs). Vorhandene Seiten werden
 * nur angelegt, nicht überschrieben – redaktionelle Änderungen bleiben erhalten.
 * Mit RSR_SEED_UEBERSCHREIBEN=1 werden Seiteninhalte neu geschrieben.
 * Fotos aus dem Theme (fotos.json) kommen einmalig in die Mediathek
 * (rsr-foto-{schlüssel}) und werden Beitragsbild der Seiten.
 */

$ueberschreiben = '1' === getenv( 'RSR_SEED_UEBERSCHREIBEN' );
$seiten         = json_decode( file_get_contents( '/seed/seiten.json' ), true );
$meldungen      = json_decode( file_get_contents( '/seed/meldungen.json' ), true );

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

// Alle Dokumente aus seed/dokumente (PDF) einmalig in die Mediathek;
// Links /dokumente/<datei>.pdf in den Seiten zeigen danach auf die Mediathek.
$dokument_urls = array();
foreach ( glob( '/seed/dokumente/*.pdf' ) as $pfad ) {
	$datei = basename( $pfad );
	$slug  = sanitize_title( pathinfo( $datei, PATHINFO_FILENAME ) );
	$da    = get_posts( array( 'post_type' => 'attachment', 'name' => $slug, 'posts_per_page' => 1 ) );
	if ( $da ) {
		$dokument_urls[ '/dokumente/' . $datei ] = wp_get_attachment_url( $da[0]->ID );
		continue;
	}
	$tmp = wp_tempnam( $datei );
	copy( $pfad, $tmp );
	$titel = 'geschaeftsordnung.pdf' === $datei ? 'Geschäftsordnung des Regionsschülerrats Hannover' : ucfirst( str_replace( '-', ' ', pathinfo( $datei, PATHINFO_FILENAME ) ) );
	$id    = media_handle_sideload( array( 'name' => $datei, 'tmp_name' => $tmp ), 0, $titel );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( 'Dokument ' . $datei . ': ' . $id->get_error_message() );
		continue;
	}
	wp_update_post( array( 'ID' => $id, 'post_name' => $slug ) );
	$dokument_urls[ '/dokumente/' . $datei ] = wp_get_attachment_url( $id );
}

// Fotos aus dem Theme (fotos.json) einmalig in die Mediathek, mit Titel,
// Alternativtext und Bildrechten. Danach pflegt die Redaktion sie dort.
$foto_ids = array();
foreach ( rsr_fotos() as $schluessel => $f ) {
	$slug  = 'rsr-foto-' . sanitize_title( $schluessel );
	$da    = get_posts( array( 'post_type' => 'attachment', 'name' => $slug, 'posts_per_page' => 1, 'fields' => 'ids' ) );
	$id    = $da ? (int) $da[0] : 0;
	$neu   = ! $id;
	$datei = get_theme_file_path( 'shared/assets/fotos/' . $f['datei'] );
	if ( $neu && is_readable( $datei ) ) {
		$tmp = wp_tempnam( $f['datei'] );
		copy( $datei, $tmp );
		$id = media_handle_sideload( array( 'name' => $f['datei'], 'tmp_name' => $tmp ), 0, $f['titel'], array( 'post_name' => $slug ) );
		if ( is_wp_error( $id ) ) {
			WP_CLI::warning( 'Foto ' . $schluessel . ': ' . $id->get_error_message() );
			continue;
		}
	}
	if ( ! $id ) {
		continue;
	}
	if ( $neu || $ueberschreiben ) {
		wp_update_post( array( 'ID' => $id, 'post_title' => $f['titel'], 'post_name' => $slug ) );
		update_post_meta( $id, '_wp_attachment_image_alt', $f['alt'] ?? '' );
		update_post_meta( $id, 'rsr_autor', $f['autor'] ?? '' );
		update_post_meta( $id, 'rsr_lizenz', $f['lizenz'] ?? '' );
		update_post_meta( $id, 'rsr_lizenz_url', $f['lizenz_url'] ?? '' );
		update_post_meta( $id, 'rsr_quelle', $f['quelle'] ?? '' );
		update_post_meta( $id, 'rsr_fokus', $f['fokus'] ?? '' );
	}
	$foto_ids[ $schluessel ] = (int) $id;
}

foreach ( $seiten as $s ) {
	$inhalt = strtr( $s['inhalt'], $dokument_urls );
	$seite  = get_page_by_path( $s['slug'] );
	$daten  = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => $s['titel'],
		'post_name'    => $s['slug'],
		'post_content' => $inhalt,
	);
	if ( $seite && ! $ueberschreiben ) {
		$id = $seite->ID;
	} else {
		if ( $seite ) {
			$daten['ID'] = $seite->ID;
		}
		$id = wp_insert_post( wp_slash( $daten ) );
	}
	update_post_meta( $id, 'rsr_brotkrumen', wp_json_encode( $s['brotkrumen'] ?? array() ) );
	foreach ( array( 'kicker', 'lead', 'layout', 'klasse', 'lang' ) as $k ) {
		if ( $ueberschreiben || '' === get_post_meta( $id, 'rsr_' . $k, true ) ) {
			update_post_meta( $id, 'rsr_' . $k, $s[ $k ] );
		}
	}
	// Foto im Seitenkopf = Beitragsbild; Startseite: Hero-Foto „haus-der-region“.
	$foto = $s['foto'] ?? '';
	if ( ! $foto && ! empty( $s['startseite'] ) ) {
		$foto = 'haus-der-region';
	}
	if ( isset( $foto_ids[ $foto ] ) && ( $ueberschreiben || ! has_post_thumbnail( $id ) ) ) {
		set_post_thumbnail( $id, $foto_ids[ $foto ] );
		delete_post_meta( $id, 'rsr_foto' ); // altes Feld, ersetzt durch das Beitragsbild
	}
	if ( ! empty( $s['startseite'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $id );
	}
}

// Kategorien
$kat = array();
foreach ( array( 'news' => 'News', 'presse' => 'Pressemitteilung' ) as $slug => $name ) {
	$t          = term_exists( $slug, 'category' ) ?: wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
	$kat[ $slug ] = (int) ( is_array( $t ) ? $t['term_id'] : $t );
}
wp_delete_post( 1, true ); // „Hallo Welt“
wp_delete_post( 2, true ); // Beispielseite
wp_delete_post( 3, true ); // Datenschutz-Entwurf von WordPress (wir haben eine eigene Seite)

foreach ( $meldungen as $m ) {
	if ( get_page_by_path( $m['slug'], OBJECT, 'post' ) ) {
		continue;
	}
	wp_insert_post(
		wp_slash(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => $m['titel'],
				'post_name'     => $m['slug'],
				'post_excerpt'  => $m['teaser'],
				'post_content'  => '<!-- wp:html -->' . $m['text'] . '<!-- /wp:html -->',
				'post_date'     => $m['datum'] . ' 10:00:00',
				'post_category' => array( $kat[ $m['typ'] ] ?? $kat['news'] ),
			)
		)
	);
}
update_option( 'default_category', $kat['news'] );
WP_CLI::success( count( $seiten ) . ' Seiten, ' . count( $foto_ids ) . ' Fotos und ' . count( $meldungen ) . ' Meldungen geprüft/angelegt.' );
