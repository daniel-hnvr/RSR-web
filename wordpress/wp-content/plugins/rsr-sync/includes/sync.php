<?php
/**
 * Kern des Syncs: Datensätze aus dem RSR-System prüfen und speichern.
 *
 * Datenschutz-Regeln (Verteidigung in der Tiefe, auch wenn das RSR-System
 * schon filtert):
 *  - Nur Felder aus der Allowlist in rsr_typen() werden gespeichert.
 *  - Personenfelder (Name, Foto) nur, wenn die Einwilligung ausdrücklich true ist.
 *    Fehlt sie, wird ein vorher gespeicherter Wert gelöscht (Widerruf).
 *  - E-Mail-Adressen nur als Funktionsadresse der eigenen Domain.
 *  - Texte, die wie E-Mail-Adresse oder Telefonnummer aussehen, werden verworfen.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Speichert eine Liste von Datensätzen eines Typs.
 *
 * @param string $typ         Schlüssel aus rsr_typen(), z. B. "schule".
 * @param array  $items       Datensätze, je mit "rsr_id".
 * @param bool   $vollabgleich true: alles, was nicht in $items steht, wird gelöscht (nächtlicher Abgleich).
 * @return array Zusammenfassung ohne personenbezogene Daten.
 */
function rsr_sync_speichern( string $typ, array $items, bool $vollabgleich = false ): array {
	$typen = rsr_typen();
	if ( ! isset( $typen[ $typ ] ) ) {
		return array( 'fehler' => 'Unbekannter Typ' );
	}
	if ( ! defined( 'RSR_SYNC_LAEUFT' ) ) {
		define( 'RSR_SYNC_LAEUFT', true );
	}
	$def    = $typen[ $typ ];
	$bericht = array(
		'typ'          => $typ,
		'angelegt'     => 0,
		'aktualisiert' => 0,
		'geloescht'    => 0,
		'abgelehnt'    => array(),
		'verworfene_felder' => array(),
	);
	$gesehen = array();

	foreach ( $items as $nr => $item ) {
		if ( ! is_array( $item ) ) {
			$bericht['abgelehnt'][] = array( 'index' => $nr, 'grund' => 'Kein Objekt' );
			continue;
		}
		$rsr_id = isset( $item['rsr_id'] ) ? sanitize_key( (string) $item['rsr_id'] ) : '';
		if ( '' === $rsr_id ) {
			$bericht['abgelehnt'][] = array( 'index' => $nr, 'grund' => 'rsr_id fehlt' );
			continue;
		}
		$geprueft = rsr_sync_pruefen( $def, $item );
		foreach ( $geprueft['verworfen'] as $feld ) {
			$bericht['verworfene_felder'][ $feld ] = true;
		}
		$fehlend = array_diff( $def['pflicht'], array_keys( array_filter( $geprueft['werte'], fn( $w ) => '' !== $w && null !== $w ) ) );
		if ( $fehlend ) {
			$bericht['abgelehnt'][] = array( 'rsr_id' => $rsr_id, 'grund' => 'Pflichtfelder fehlen: ' . implode( ', ', $fehlend ) );
			continue;
		}

		$post_id = rsr_sync_finden( $def['post_type'], $rsr_id );
		$postarr = array(
			'post_type'   => $def['post_type'],
			'post_status' => 'publish',
			'post_title'  => wp_strip_all_tags( (string) $geprueft['werte'][ $def['titel'] ] ),
		);
		if ( $post_id ) {
			$postarr['ID'] = $post_id;
			wp_update_post( $postarr );
			++$bericht['aktualisiert'];
		} else {
			$postarr['post_name'] = $def['post_type'] . '-' . $rsr_id;
			$post_id              = wp_insert_post( $postarr );
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				$bericht['abgelehnt'][] = array( 'rsr_id' => $rsr_id, 'grund' => 'Speichern fehlgeschlagen' );
				continue;
			}
			++$bericht['angelegt'];
		}

		update_post_meta( $post_id, '_rsr_id', $rsr_id );
		foreach ( $geprueft['werte'] as $feld => $wert ) {
			update_post_meta( $post_id, '_rsr_' . $feld, is_bool( $wert ) ? ( $wert ? '1' : '0' ) : $wert );
		}
		// Einwilligungsfelder ohne Einwilligung: vorhandene Werte löschen (Widerruf).
		foreach ( $geprueft['entfernen'] as $feld ) {
			delete_post_meta( $post_id, '_rsr_' . $feld );
		}
		update_post_meta( $post_id, '_rsr_sync_zeit', gmdate( 'c' ) );
		$gesehen[] = $rsr_id;
	}

	if ( $vollabgleich ) {
		foreach ( rsr_sync_alle_ids( $def['post_type'] ) as $post_id => $rsr_id ) {
			if ( ! in_array( $rsr_id, $gesehen, true ) ) {
				wp_delete_post( $post_id, true );
				++$bericht['geloescht'];
			}
		}
	}

	$bericht['verworfene_felder'] = array_keys( $bericht['verworfene_felder'] );
	rsr_sync_protokoll( $bericht, $vollabgleich ? 'vollabgleich' : 'push' );
	return $bericht;
}

/** Löscht einen Datensatz (gelöscht oder nicht mehr freigegeben). */
function rsr_sync_loeschen( string $typ, string $rsr_id ): bool {
	$typen = rsr_typen();
	if ( ! isset( $typen[ $typ ] ) ) {
		return false;
	}
	if ( ! defined( 'RSR_SYNC_LAEUFT' ) ) {
		define( 'RSR_SYNC_LAEUFT', true );
	}
	$post_id = rsr_sync_finden( $typen[ $typ ]['post_type'], sanitize_key( $rsr_id ) );
	if ( ! $post_id ) {
		return false;
	}
	wp_delete_post( $post_id, true );
	rsr_sync_protokoll( array( 'typ' => $typ, 'geloescht' => 1 ), 'loeschen' );
	return true;
}

/**
 * Prüft einen Datensatz gegen die Allowlist.
 *
 * @return array{werte: array, entfernen: string[], verworfen: string[]}
 */
function rsr_sync_pruefen( array $def, array $item ): array {
	$werte     = array();
	$entfernen = array();
	$erlaubt   = array_merge( array( 'rsr_id' ), array_keys( $def['felder'] ), array_keys( $def['einwilligung'] ?? array() ) );
	$verworfen = array_values( array_diff( array_keys( $item ), $erlaubt ) );

	foreach ( $def['felder'] as $feld => $art ) {
		if ( ! array_key_exists( $feld, $item ) ) {
			continue;
		}
		$wert = rsr_sync_wert( $art, $item[ $feld ] );
		if ( null === $wert ) {
			$verworfen[] = $feld;
			continue;
		}
		$werte[ $feld ] = $wert;
	}

	foreach ( $def['einwilligung'] ?? array() as $feld => $regel ) {
		$einwilligung = array_key_exists( $regel['wenn'], $item ) && true === $item[ $regel['wenn'] ];
		$wert         = $einwilligung && isset( $item[ $feld ] ) ? rsr_sync_wert( $regel['typ'], $item[ $feld ] ) : null;
		if ( 'url' === $regel['typ'] && null !== $wert && ! rsr_url_vom_portal( $wert ) ) {
			$wert = null; // Fotos nur vom eigenen Portal, keine Fremd-Einbettung.
		}
		if ( null === $wert || '' === $wert ) {
			$entfernen[] = $feld;
		} else {
			$werte[ $feld ] = $wert;
		}
	}

	return array( 'werte' => $werte, 'entfernen' => $entfernen, 'verworfen' => $verworfen );
}

/** Wandelt einen Wert in den erwarteten Typ um, null = verwerfen. */
function rsr_sync_wert( string $art, $wert ) {
	switch ( $art ) {
		case 'bool':
			return is_bool( $wert ) ? $wert : null;
		case 'zahl':
			return is_numeric( $wert ) ? 0 + $wert : null;
		case 'datum':
			return is_string( $wert ) && preg_match( '/^\d{4}-\d{2}-\d{2}([T ][\d:]+([+-]\d{2}:?\d{2}|Z)?)?$/', $wert ) ? $wert : null;
		case 'mail':
			$mail = is_string( $wert ) ? sanitize_email( $wert ) : '';
			$dom  = '@' . strtolower( (string) rsr_config( 'domain' ) );
			return $mail && str_ends_with( strtolower( $mail ), $dom ) ? $mail : null; // nur Funktionsadressen
		case 'url':
			$url = is_string( $wert ) ? esc_url_raw( $wert, array( 'https' ) ) : '';
			return $url ? $url : null;
		case 'text_person':
			if ( ! is_scalar( $wert ) ) {
				return null;
			}
			$text = sanitize_text_field( (string) $wert );
			return rsr_sieht_nach_kontaktdaten_aus( $text ) ? null : mb_substr( $text, 0, 200 );
		case 'text':
		default:
			return is_scalar( $wert ) ? mb_substr( sanitize_textarea_field( (string) $wert ), 0, 20000 ) : null;
	}
}

/** Erkennt E-Mail-Adressen und Telefonnummern in Freitext. */
function rsr_sieht_nach_kontaktdaten_aus( string $text ): bool {
	return (bool) preg_match( '/[^\s@]+@[^\s@]+\.[a-z]{2,}/i', $text )
		|| (bool) preg_match( '/(\+|00)?\d[\d\s\/()-]{7,}\d/', $text );
}

function rsr_url_vom_portal( string $url ): bool {
	$portal = wp_parse_url( (string) rsr_config( 'portal_url' ), PHP_URL_HOST );
	return $portal && wp_parse_url( $url, PHP_URL_HOST ) === $portal;
}

function rsr_sync_finden( string $post_type, string $rsr_id ): int {
	$ids = get_posts(
		array(
			'post_type'        => $post_type,
			'post_status'      => 'any',
			'meta_key'         => '_rsr_id',
			'meta_value'       => $rsr_id,
			'fields'           => 'ids',
			'posts_per_page'   => 1,
			'suppress_filters' => true,
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/** @return array<int,string> post_id => rsr_id */
function rsr_sync_alle_ids( string $post_type ): array {
	$ids = get_posts(
		array(
			'post_type'        => $post_type,
			'post_status'      => 'any',
			'fields'           => 'ids',
			'posts_per_page'   => -1,
			'suppress_filters' => true,
		)
	);
	$ergebnis = array();
	foreach ( $ids as $id ) {
		$ergebnis[ (int) $id ] = (string) get_post_meta( (int) $id, '_rsr_id', true );
	}
	return $ergebnis;
}

/** Kurzprotokoll der letzten Läufe (ohne Inhalte). Das maßgebliche Audit-Log führt das RSR-System. */
function rsr_sync_protokoll( array $bericht, string $art ): void {
	$log = get_option( 'rsr_sync_protokoll', array() );
	array_unshift(
		$log,
		array(
			'zeit'         => gmdate( 'c' ),
			'art'          => $art,
			'typ'          => $bericht['typ'] ?? '',
			'angelegt'     => $bericht['angelegt'] ?? 0,
			'aktualisiert' => $bericht['aktualisiert'] ?? 0,
			'geloescht'    => $bericht['geloescht'] ?? 0,
			'abgelehnt'    => count( $bericht['abgelehnt'] ?? array() ),
		)
	);
	update_option( 'rsr_sync_protokoll', array_slice( $log, 0, 50 ), false );
}

/** Abfrage: Vorstand der laufenden Wahlperiode, sortiert. */
function rsr_vorstand_aktuell(): array {
	$wp = rsr_config( 'wahlperiode' );
	$q  = array(
		'post_type'      => 'rsr_vorstand',
		'post_status'    => 'publish',
		'posts_per_page' => 50,
		'meta_key'       => '_rsr_reihenfolge',
		'orderby'        => 'meta_value_num',
		'order'          => 'ASC',
	);
	if ( ! empty( $wp['id'] ) ) {
		$q['meta_query'] = array( array( 'key' => '_rsr_wahlperiode', 'value' => $wp['id'] ) );
	}
	return get_posts( $q );
}

function rsr_schulen_alle(): array {
	return get_posts(
		array(
			'post_type'      => 'rsr_schule',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
}
