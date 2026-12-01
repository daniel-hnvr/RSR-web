<?php
/**
 * Konfiguration: Grundwerte aus config.json (wird von tools/build.mjs aus
 * shared/config.json kopiert), überschreibbar per Konstanten in wp-config.php:
 *
 *   RSR_PORTAL_URL       Ziel der Weiterleitung /rsr-portal (Selbstservice-Portal)
 *   RSR_LOGIN_URL        Login des RSR-Systems („Für Delegierte“)
 *   RSR_MAIL_DOMAIN      Domain der Funktionsadressen (nur solche werden gespeichert)
 *   RSR_FORMULAR_EMPFAENGER  Postfach für Anliegen und Kontaktformular
 */

defined( 'ABSPATH' ) || exit;

function rsr_config( ?string $schluessel = null ) {
	static $config = null;
	if ( null === $config ) {
		$datei  = RSR_SYNC_DIR . '/config.json';
		$config = is_readable( $datei ) ? json_decode( (string) file_get_contents( $datei ), true ) : array();
		$config = is_array( $config ) ? $config : array();

		$config += array(
			'name'             => 'Regionsschülerrat Hannover',
			'domain'           => 'regionsschuelerrat.de',
			'portal_url'       => 'https://portal.regionsschuelerrat.de/rsr-portal',
			'system_login_url' => 'https://portal.regionsschuelerrat.de/',
			'mail'             => array( 'allgemein' => 'info@regionsschuelerrat.de' ),
			'anschrift'        => array(),
			'social'           => array(),
			'wahlperiode'      => array( 'id' => '', 'bezeichnung' => '' ),
		);
		if ( defined( 'RSR_PORTAL_URL' ) ) {
			$config['portal_url'] = RSR_PORTAL_URL;
		}
		if ( defined( 'RSR_LOGIN_URL' ) ) {
			$config['system_login_url'] = RSR_LOGIN_URL;
		}
		if ( defined( 'RSR_MAIL_DOMAIN' ) ) {
			$config['domain'] = RSR_MAIL_DOMAIN;
		}
		// Die laufende Wahlperiode setzt das RSR-System per Sync.
		$wp = get_option( 'rsr_wahlperiode' );
		if ( is_array( $wp ) && ! empty( $wp['id'] ) ) {
			$config['wahlperiode'] = $wp;
		}
	}
	return null === $schluessel ? $config : ( $config[ $schluessel ] ?? null );
}

function rsr_mail( string $art = 'allgemein' ): string {
	$mail = rsr_config( 'mail' );
	return (string) ( $mail[ $art ] ?? $mail['allgemein'] ?? '' );
}

function rsr_formular_empfaenger(): string {
	return defined( 'RSR_FORMULAR_EMPFAENGER' ) ? RSR_FORMULAR_EMPFAENGER : rsr_mail( 'vorstand' );
}

/** URL des Theme-Verzeichnisses für gemeinsame Dateien (Logos, Schriften). */
function rsr_shared_url( string $pfad ): string {
	return get_theme_file_uri( 'shared/' . ltrim( $pfad, '/' ) );
}

/**
 * Z8: /rsr-portal auf der Homepage leitet auf das Selbstservice-Portal weiter.
 * So führen der Link in der Portal-Mail und der Link auf der Homepage auf dieselbe Seite.
 */
add_action(
	'template_redirect',
	function () {
		$pfad = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' );
		$ziele = array(
			'rsr-portal' => rsr_config( 'portal_url' ),
			'rsr-login'  => rsr_config( 'system_login_url' ),
		);
		if ( isset( $ziele[ $pfad ] ) ) {
			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Ziel ist feste Konfiguration (Subdomain)
			wp_redirect( $ziele[ $pfad ], 302, 'RSR' );
			exit;
		}
	},
	1
);
