<?php
/**
 * Legt Seiten, Kategorien und Beispielmeldungen aus seiten.json / meldungen.json an
 * (erzeugt von tools/build.mjs aus shared/inhalte.mjs). Vorhandene Seiten werden
 * nur angelegt, nicht überschrieben – redaktionelle Änderungen bleiben erhalten.
 * Mit RSR_SEED_UEBERSCHREIBEN=1 werden Seiteninhalte neu geschrieben.
 */

$ueberschreiben = '1' === getenv( 'RSR_SEED_UEBERSCHREIBEN' );
$seiten         = json_decode( file_get_contents( '/seed/seiten.json' ), true );
$meldungen      = json_decode( file_get_contents( '/seed/meldungen.json' ), true );

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

// Geschäftsordnung als PDF in die Mediathek
$go_url = '';
$go     = get_posts( array( 'post_type' => 'attachment', 'name' => 'geschaeftsordnung', 'posts_per_page' => 1 ) );
if ( $go ) {
	$go_url = wp_get_attachment_url( $go[0]->ID );
} else {
	$tmp = wp_tempnam( 'geschaeftsordnung.pdf' );
	copy( '/seed/dokumente/geschaeftsordnung.pdf', $tmp );
	$id = media_handle_sideload( array( 'name' => 'geschaeftsordnung.pdf', 'tmp_name' => $tmp ), 0, 'Geschäftsordnung des Regionsschülerrats Hannover' );
	if ( ! is_wp_error( $id ) ) {
		wp_update_post( array( 'ID' => $id, 'post_name' => 'geschaeftsordnung' ) );
		$go_url = wp_get_attachment_url( $id );
	}
}

foreach ( $seiten as $s ) {
	$inhalt = $go_url ? str_replace( '/dokumente/geschaeftsordnung.pdf', $go_url, $s['inhalt'] ) : $s['inhalt'];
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
	foreach ( array( 'kicker', 'lead', 'layout', 'klasse', 'lang', 'foto' ) as $k ) {
		if ( $ueberschreiben || '' === get_post_meta( $id, 'rsr_' . $k, true ) ) {
			update_post_meta( $id, 'rsr_' . $k, $s[ $k ] );
		}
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
WP_CLI::success( count( $seiten ) . ' Seiten und ' . count( $meldungen ) . ' Meldungen geprüft/angelegt.' );
