<?php
/**
 * Plugin Name:       RSR Sync
 * Description:       Zeigt öffentliche Daten aus dem RSR-System (Schulen, Vorstand, später Sitzungen, Beschlüsse, Wahlen) und nimmt sie per Push über die REST-API entgegen. Speichert nur freigegebene Felder, Namen nur mit Einwilligung.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Regionsschülerrat Hannover
 * License:           GPL-2.0-or-later
 * Text Domain:       rsr-sync
 */

defined( 'ABSPATH' ) || exit;

define( 'RSR_SYNC_VERSION', '0.1.0' );
define( 'RSR_SYNC_DIR', __DIR__ );

require_once __DIR__ . '/includes/konfiguration.php';
require_once __DIR__ . '/includes/inhaltstypen.php';
require_once __DIR__ . '/includes/sync.php';
require_once __DIR__ . '/includes/rest.php';
require_once __DIR__ . '/includes/shortcodes.php';
require_once __DIR__ . '/includes/formulare.php';
require_once __DIR__ . '/includes/admin.php';

// Bereichs-Module (Shortcodes je Bereich)
foreach ( array( 'termine', 'zugaenge', 'mitmachen', 'presse' ) as $rsr_modul ) {
	if ( is_readable( __DIR__ . '/includes/module/' . $rsr_modul . '.php' ) ) {
		require_once __DIR__ . '/includes/module/' . $rsr_modul . '.php';
	}
}

register_activation_hook( __FILE__, 'rsr_aktivieren' );
register_deactivation_hook( __FILE__, 'rsr_deaktivieren' );

/**
 * Legt die Rolle für den Sync-Benutzer an und plant die Aufräum-Routine.
 */
function rsr_aktivieren(): void {
	// Eigene Rolle: darf nur lesen und Sync-Daten schreiben, sonst nichts.
	remove_role( 'rsr_sync' );
	add_role( 'rsr_sync', 'RSR-System (Sync)', array( 'read' => true, 'rsr_sync_daten' => true ) );

	rsr_inhaltstypen_registrieren();
	flush_rewrite_rules();

	if ( ! wp_next_scheduled( 'rsr_taeglich_aufraeumen' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'rsr_taeglich_aufraeumen' );
	}
}

function rsr_deaktivieren(): void {
	wp_clear_scheduled_hook( 'rsr_taeglich_aufraeumen' );
	flush_rewrite_rules();
}
