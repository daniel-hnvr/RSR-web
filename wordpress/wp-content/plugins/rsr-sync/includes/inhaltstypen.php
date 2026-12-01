<?php
/**
 * Eigene Inhaltstypen für Daten aus dem RSR-System.
 *
 * Die Datensätze legt nur der Sync an, ändert und löscht sie. Redakteurinnen
 * und Redakteure dürfen sie ansehen und den Text (post_content) ergänzen,
 * aber nicht anlegen, löschen oder Titel und Felder ändern.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Feldlisten je Typ. Nur diese Felder werden gespeichert, alles andere verwirft
 * der Sync (Allowlist). Typen: text, text_person (zusätzlich ohne E-Mail/Telefon), bool, zahl, datum, mail, url.
 * Personenbezogene Felder stehen unter „einwilligung“ und werden nur mit der
 * jeweiligen Einwilligung gespeichert.
 */
function rsr_typen(): array {
	return array(
		'schule'      => array(
			'post_type' => 'rsr_schule',
			'label'     => 'Schulen',
			'einzeln'   => 'Schule',
			'titel'     => 'name',
			'phase'     => 'A',
			'felder'    => array(
				'name'                => 'text',
				'schulform'           => 'text',
				'ort'                 => 'text',
				'ortsteil'            => 'text',
				'lat'                 => 'zahl',
				'lng'                 => 'zahl',
				'delegierte_gemeldet' => 'bool',
			),
			'pflicht'   => array( 'name', 'schulform', 'ort' ),
		),
		'vorstand'    => array(
			'post_type'    => 'rsr_vorstand',
			'label'        => 'Vorstand',
			'einzeln'      => 'Vorstandsamt',
			'titel'        => 'rolle', // Titel ist die Rolle, nie der Name.
			'phase'        => 'A',
			'felder'       => array(
				'rolle'          => 'text_person',
				'rolle_key'      => 'text',
				'reihenfolge'    => 'zahl',
				'wahlperiode'    => 'text',
				'amtszeit_von'   => 'datum',
				'amtszeit_bis'   => 'datum',
				'funktions_email' => 'mail',
				'einwilligung_name' => 'bool',
				'einwilligung_foto' => 'bool',
			),
			'einwilligung' => array(
				'anzeigename' => array( 'typ' => 'text_person', 'wenn' => 'einwilligung_name' ),
				'foto_url'    => array( 'typ' => 'url', 'wenn' => 'einwilligung_foto' ),
			),
			'pflicht'      => array( 'rolle', 'wahlperiode' ),
		),
		// Ab Phase C/D/F. Registriert, damit der Sync später ohne Plugin-Update starten kann.
		'sitzung'     => array(
			'post_type' => 'rsr_sitzung',
			'label'     => 'Sitzungen',
			'einzeln'   => 'Sitzung',
			'titel'     => 'titel',
			'phase'     => 'C',
			'felder'    => array( 'titel' => 'text', 'art' => 'text', 'beginn' => 'datum', 'ende' => 'datum', 'ort' => 'text', 'adresse' => 'text', 'tagesordnung' => 'text', 'oeffentlich' => 'bool', 'protokoll_url' => 'url', 'protokoll_freigegeben' => 'bool' ),
			'pflicht'   => array( 'titel', 'beginn' ),
		),
		'beschluss'   => array(
			'post_type' => 'rsr_beschluss',
			'label'     => 'Beschlüsse',
			'einzeln'   => 'Beschluss',
			'titel'     => 'titel',
			'phase'     => 'C/F',
			'felder'    => array( 'titel' => 'text', 'nummer' => 'text', 'datum' => 'datum', 'thema' => 'text', 'text' => 'text', 'begruendung' => 'text', 'ergebnis' => 'text', 'sitzung_rsr_id' => 'text', 'pdf_url' => 'url', 'signiert' => 'bool' ),
			'pflicht'   => array( 'titel', 'datum' ),
		),
		// Z2: Delegierte je Schule. Vorname nur mit Einwilligung.
		'delegierter' => array(
			'post_type'    => 'rsr_delegierter',
			'label'        => 'Delegierte',
			'einzeln'      => 'Delegiertenamt',
			'titel'        => 'rolle',
			'phase'        => 'A',
			'felder'       => array( 'schule_rsr_id' => 'text', 'rolle' => 'text_person', 'reihenfolge' => 'zahl', 'wahlperiode' => 'text', 'amtszeit_von' => 'datum', 'amtszeit_bis' => 'datum', 'einwilligung_name' => 'bool' ),
			'einwilligung' => array( 'anzeigename' => array( 'typ' => 'text_person', 'wenn' => 'einwilligung_name' ) ),
			'pflicht'      => array( 'schule_rsr_id', 'rolle' ),
		),
		// Z6: Kandidaturen. Name nur mit Einwilligung, Stimmen nur nach Freigabe der Wahl.
		'kandidatur'  => array(
			'post_type'    => 'rsr_kandidatur',
			'label'        => 'Kandidaturen',
			'einzeln'      => 'Kandidatur',
			'titel'        => 'amt',
			'phase'        => 'D',
			'felder'       => array( 'wahl_rsr_id' => 'text', 'amt' => 'text', 'schule' => 'text', 'reihenfolge' => 'zahl', 'stimmen' => 'zahl', 'gewaehlt' => 'bool', 'einwilligung_name' => 'bool' ),
			'einwilligung' => array( 'anzeigename' => array( 'typ' => 'text_person', 'wenn' => 'einwilligung_name' ) ),
			'pflicht'      => array( 'wahl_rsr_id', 'amt' ),
		),
		// Z10: Code-Abstimmungen. Ergebnis erst nach Abschluss.
		'abstimmung'  => array(
			'post_type' => 'rsr_abstimmung',
			'label'     => 'Abstimmungen',
			'einzeln'   => 'Abstimmung',
			'titel'     => 'titel',
			'phase'     => 'E',
			'felder'    => array( 'titel' => 'text', 'frage' => 'text', 'gremium' => 'text', 'beginn' => 'datum', 'ende' => 'datum', 'status' => 'text', 'ja' => 'zahl', 'nein' => 'zahl', 'enthaltung' => 'zahl', 'beschluss_rsr_id' => 'text' ),
			'pflicht'   => array( 'titel', 'status' ),
		),
		'wahl'        => array(
			'post_type' => 'rsr_wahl',
			'label'     => 'Wahlen',
			'einzeln'   => 'Wahl',
			'titel'     => 'titel',
			'phase'     => 'D',
			'felder'    => array( 'titel' => 'text', 'gremium' => 'text', 'datum' => 'datum', 'frist' => 'datum', 'status' => 'text', 'beschreibung' => 'text', 'ergebnis_freigegeben' => 'bool', 'ergebnis' => 'text' ),
			'pflicht'   => array( 'titel' ),
		),
	);
}

add_action( 'init', 'rsr_inhaltstypen_registrieren' );

function rsr_inhaltstypen_registrieren(): void {
	foreach ( rsr_typen() as $typ ) {
		register_post_type(
			$typ['post_type'],
			array(
				'labels'              => array(
					'name'          => $typ['label'] . ' (RSR-System)',
					'singular_name' => $typ['einzeln'],
					'menu_name'     => $typ['label'],
					'edit_item'     => $typ['einzeln'] . ': Text ergänzen',
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'rsr-system',
				'show_in_rest'        => false, // Bearbeitung nur im klassischen Formular, keine öffentliche REST-Route.
				'exclude_from_search' => true,
				'supports'            => array( 'editor' ), // nur Ergänzungstext
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'capabilities'        => array(
					'create_posts' => 'do_not_allow',
				),
			)
		);
	}

	// Eingegangene Nachrichten aus den Formularen (nur Redaktion sichtbar).
	register_post_type(
		'rsr_nachricht',
		array(
			'labels'          => array( 'name' => 'Anliegen und Nachrichten', 'singular_name' => 'Nachricht', 'menu_name' => 'Nachrichten' ),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'rsr-system',
			'show_in_rest'    => false,
			'supports'        => array( 'title', 'editor' ),
			'capability_type' => 'page',
			'map_meta_cap'    => true,
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
		)
	);
}

/** Löschen synchronisierter Datensätze nur über den Sync. */
add_filter(
	'map_meta_cap',
	function ( array $caps, string $cap, int $user_id, array $args ) {
		if ( 'delete_post' === $cap && ! empty( $args[0] ) && rsr_ist_sync_typ( get_post_type( (int) $args[0] ) ) && ! rsr_sync_laeuft() ) {
			return array( 'do_not_allow' );
		}
		return $caps;
	},
	10,
	4
);

/** Titel, Status und Slug synchronisierter Datensätze sind schreibgeschützt. */
add_filter(
	'wp_insert_post_data',
	function ( array $daten, array $roh ) {
		if ( rsr_sync_laeuft() || ! rsr_ist_sync_typ( $daten['post_type'] ) || empty( $roh['ID'] ) ) {
			return $daten;
		}
		$alt = get_post( (int) $roh['ID'] );
		if ( $alt ) {
			$daten['post_title']  = $alt->post_title;
			$daten['post_status'] = $alt->post_status;
			$daten['post_name']   = $alt->post_name;
		}
		return $daten;
	},
	10,
	2
);

function rsr_ist_sync_typ( $post_type ): bool {
	return in_array( $post_type, wp_list_pluck( rsr_typen(), 'post_type' ), true );
}

function rsr_sync_laeuft(): bool {
	return defined( 'RSR_SYNC_LAEUFT' ) && RSR_SYNC_LAEUFT;
}

/** Liest ein gespeichertes Feld eines Sync-Datensatzes. */
function rsr_feld( int $post_id, string $feld ) {
	return get_post_meta( $post_id, '_rsr_' . $feld, true );
}

/** Ja/Nein-Feld (gespeichert als '1' / '0'). */
function rsr_ja( int $post_id, string $feld ): bool {
	return '1' === (string) get_post_meta( $post_id, '_rsr_' . $feld, true );
}

/** Synchronisierte Felder im Bearbeiten-Formular nur anzeigen. */
add_action(
	'add_meta_boxes',
	function () {
		foreach ( rsr_typen() as $schluessel => $typ ) {
			add_meta_box(
				'rsr-daten',
				'Daten aus dem RSR-System (nur lesbar)',
				function ( WP_Post $post ) use ( $typ ) {
					echo '<p>Diese Angaben pflegt das RSR-System. Änderungen bitte dort vornehmen. Hier können Sie nur den Text ergänzen.</p><table class="widefat striped"><tbody>';
					$felder = array_merge( array( 'rsr_id' => 'text' ), $typ['felder'], array_map( fn( $e ) => $e['typ'], $typ['einwilligung'] ?? array() ) );
					foreach ( array_keys( $felder ) as $feld ) {
						$wert = rsr_feld( $post->ID, $feld );
						printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html( $feld ), esc_html( is_bool( $wert ) ? ( $wert ? 'ja' : 'nein' ) : (string) $wert ) );
					}
					echo '</tbody></table>';
				},
				$typ['post_type'],
				'normal',
				'high'
			);
		}
	}
);
