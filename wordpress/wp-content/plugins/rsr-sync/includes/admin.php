<?php
/**
 * Menü „RSR-System“ im Backend: Status des Syncs und eingegangene Nachrichten.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'RSR-System', 'RSR-System', 'edit_pages', 'rsr-system', 'rsr_admin_status', 'dashicons-groups', 25 );
		add_submenu_page( 'rsr-system', 'Sync-Status', 'Sync-Status', 'edit_pages', 'rsr-system', 'rsr_admin_status' );
	}
);

function rsr_admin_status(): void {
	$wp = rsr_config( 'wahlperiode' );
	echo '<div class="wrap"><h1>RSR-System</h1>';
	echo '<p>Schulen, Vorstand und später Sitzungen, Beschlüsse und Wahlen kommen automatisch aus dem RSR-System. Sie können sie hier ansehen und mit Text ergänzen, aber nicht ändern. Änderungen bitte im RSR-System vornehmen.</p>';
	printf( '<p><strong>Laufende Wahlperiode:</strong> %s</p>', esc_html( (string) ( $wp['bezeichnung'] ?? '–' ) ) );
	printf( '<p><strong>Selbstservice-Portal:</strong> <code>%s</code> (Weiterleitung von <code>/rsr-portal</code>)</p>', esc_html( (string) rsr_config( 'portal_url' ) ) );

	echo '<h2>Datensätze</h2><table class="widefat striped" style="max-width:640px"><thead><tr><th>Typ</th><th>Anzahl</th><th>Phase</th></tr></thead><tbody>';
	foreach ( rsr_typen() as $typ ) {
		$n = (int) ( wp_count_posts( $typ['post_type'] )->publish ?? 0 );
		printf( '<tr><td><a href="%s">%s</a></td><td>%d</td><td>%s</td></tr>', esc_url( admin_url( 'edit.php?post_type=' . $typ['post_type'] ) ), esc_html( $typ['label'] ), $n, esc_html( $typ['phase'] ) );
	}
	echo '</tbody></table>';

	echo '<h2>Letzte Sync-Läufe</h2><p>Das vollständige Audit-Log führt das RSR-System.</p><table class="widefat striped" style="max-width:900px"><thead><tr><th>Zeit (UTC)</th><th>Art</th><th>Typ</th><th>neu</th><th>geändert</th><th>gelöscht</th><th>abgelehnt</th></tr></thead><tbody>';
	$log = get_option( 'rsr_sync_protokoll', array() );
	if ( ! $log ) {
		echo '<tr><td colspan="7">Noch kein Sync gelaufen.</td></tr>';
	}
	foreach ( $log as $z ) {
		printf( '<tr><td>%s</td><td>%s</td><td>%s</td><td>%d</td><td>%d</td><td>%d</td><td>%d</td></tr>', esc_html( $z['zeit'] ), esc_html( $z['art'] ), esc_html( $z['typ'] ), $z['angelegt'], $z['aktualisiert'], $z['geloescht'], $z['abgelehnt'] );
	}
	echo '</tbody></table></div>';
}
