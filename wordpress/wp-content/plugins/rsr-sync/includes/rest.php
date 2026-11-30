<?php
/**
 * REST-Endpunkte für den Push aus dem RSR-System (Phase G).
 *
 * Anmeldung: HTTP Basic mit einem Application Password des Benutzers mit der
 * Rolle „RSR-System (Sync)“. Das Passwort liegt im RSR-System als Docker-Secret.
 *
 *   POST   /wp-json/rsr/v1/sync/{typ}            {"items":[…], "vollabgleich":false}
 *   DELETE /wp-json/rsr/v1/sync/{typ}/{rsr_id}
 *   PUT    /wp-json/rsr/v1/wahlperiode           {"id","bezeichnung","von","bis"}
 *   GET    /wp-json/rsr/v1/status
 *
 * {typ} = schule | vorstand | sitzung | beschluss | wahl
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', 'rsr_rest_routen' );

function rsr_rest_routen(): void {
	$darf  = fn() => current_user_can( 'rsr_sync_daten' );
	$typen = implode( '|', array_keys( rsr_typen() ) );

	register_rest_route(
		'rsr/v1',
		'/sync/(?P<typ>' . $typen . ')',
		array(
			'methods'             => 'POST',
			'permission_callback' => $darf,
			'callback'            => function ( WP_REST_Request $req ) {
				$items = $req->get_param( 'items' );
				if ( ! is_array( $items ) || ! array_is_list( $items ) ) {
					return new WP_Error( 'rsr_items', 'items muss eine Liste sein.', array( 'status' => 400 ) );
				}
				if ( count( $items ) > 5000 ) {
					return new WP_Error( 'rsr_items', 'Höchstens 5000 Datensätze je Aufruf.', array( 'status' => 413 ) );
				}
				$bericht = rsr_sync_speichern( $req['typ'], $items, true === $req->get_param( 'vollabgleich' ) );
				return new WP_REST_Response( $bericht, 200 );
			},
		)
	);

	register_rest_route(
		'rsr/v1',
		'/sync/(?P<typ>' . $typen . ')/(?P<rsr_id>[A-Za-z0-9_-]+)',
		array(
			'methods'             => 'DELETE',
			'permission_callback' => $darf,
			'callback'            => function ( WP_REST_Request $req ) {
				$ok = rsr_sync_loeschen( $req['typ'], $req['rsr_id'] );
				return new WP_REST_Response( array( 'geloescht' => $ok ), 200 ); // idempotent
			},
		)
	);

	register_rest_route(
		'rsr/v1',
		'/wahlperiode',
		array(
			'methods'             => 'PUT',
			'permission_callback' => $darf,
			'callback'            => function ( WP_REST_Request $req ) {
				$wp = array(
					'id'          => sanitize_key( (string) $req->get_param( 'id' ) ),
					'bezeichnung' => sanitize_text_field( (string) $req->get_param( 'bezeichnung' ) ),
					'von'         => rsr_sync_wert( 'datum', $req->get_param( 'von' ) ),
					'bis'         => rsr_sync_wert( 'datum', $req->get_param( 'bis' ) ),
				);
				if ( '' === $wp['id'] || '' === $wp['bezeichnung'] ) {
					return new WP_Error( 'rsr_wahlperiode', 'id und bezeichnung sind Pflicht.', array( 'status' => 400 ) );
				}
				update_option( 'rsr_wahlperiode', $wp );
				rsr_sync_protokoll( array( 'typ' => 'wahlperiode', 'aktualisiert' => 1 ), 'push' );
				return new WP_REST_Response( $wp, 200 );
			},
		)
	);

	register_rest_route(
		'rsr/v1',
		'/status',
		array(
			'methods'             => 'GET',
			'permission_callback' => $darf,
			'callback'            => function () {
				$anzahl = array();
				foreach ( rsr_typen() as $schluessel => $typ ) {
					$anzahl[ $schluessel ] = (int) ( wp_count_posts( $typ['post_type'] )->publish ?? 0 );
				}
				return array(
					'version'     => RSR_SYNC_VERSION,
					'anzahl'      => $anzahl,
					'wahlperiode' => get_option( 'rsr_wahlperiode' ),
					'letzte_laeufe' => array_slice( get_option( 'rsr_sync_protokoll', array() ), 0, 10 ),
				);
			},
		)
	);
}

/**
 * Die RSR-Endpunkte erscheinen nicht im öffentlichen REST-Index,
 * und Anfragen ohne Anmeldung bekommen dort keine Details.
 */
add_filter(
	'rest_index',
	function ( WP_REST_Response $antwort ) {
		if ( ! current_user_can( 'rsr_sync_daten' ) ) {
			$daten = $antwort->get_data();
			unset( $daten['routes']['/rsr/v1'] );
			foreach ( array_keys( $daten['routes'] ?? array() ) as $route ) {
				if ( str_starts_with( $route, '/rsr/v1' ) ) {
					unset( $daten['routes'][ $route ] );
				}
			}
			$daten['namespaces'] = array_values( array_diff( $daten['namespaces'] ?? array(), array( 'rsr/v1' ) ) );
			$antwort->set_data( $daten );
		}
		return $antwort;
	}
);
