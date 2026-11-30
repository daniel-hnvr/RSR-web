<?php
/**
 * Plugin Name: RSR Härtung
 * Description: Sicherheits- und Datenschutz-Grundeinstellungen der RSR-Homepage. Must-Use-Plugin, lässt sich im Backend nicht deaktivieren.
 *
 * - XML-RPC, Pingbacks und Kommentare aus
 * - keine Verbindungen zu Dritten (Emojis, oEmbed, DNS-Prefetch)
 * - keine Benutzer-Aufzählung über REST und ?author=
 * - automatische Updates für Kern, Plugins und Themes
 * - 2FA-Pflicht für Administratorinnen und Administratoren (Plugin „Two Factor“)
 * - Sicherheits-Header inkl. Content-Security-Policy im Frontend
 */

defined( 'ABSPATH' ) || exit;

/* ---------- XML-RPC und Pingbacks ---------- */
if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
	status_header( 403 );
	exit( 'XML-RPC ist abgeschaltet.' );
}
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
add_filter(
	'wp_headers',
	function ( $h ) {
		unset( $h['X-Pingback'] );
		return $h;
	}
);
add_filter( 'pings_open', '__return_false', 99 );

/* ---------- Kommentare komplett aus ---------- */
add_filter( 'comments_open', '__return_false', 99 );
add_filter( 'comments_array', '__return_empty_array', 99 );
add_action(
	'init',
	function () {
		foreach ( get_post_types() as $pt ) {
			if ( post_type_supports( $pt, 'comments' ) ) {
				remove_post_type_support( $pt, 'comments' );
				remove_post_type_support( $pt, 'trackbacks' );
			}
		}
	},
	100
);
add_action(
	'admin_menu',
	function () {
		remove_menu_page( 'edit-comments.php' );
		remove_submenu_page( 'options-general.php', 'options-discussion.php' );
	}
);
add_action(
	'admin_init',
	function () {
		global $pagenow;
		if ( in_array( $pagenow, array( 'edit-comments.php', 'options-discussion.php' ), true ) ) {
			wp_safe_redirect( admin_url() );
			exit;
		}
	}
);
add_action( 'admin_bar_menu', fn( $bar ) => $bar->remove_node( 'comments' ), 999 );
add_filter(
	'rest_endpoints',
	function ( $e ) {
		unset( $e['/wp/v2/comments'], $e['/wp/v2/comments/(?P<id>[\d]+)'] );
		if ( ! is_user_logged_in() ) {
			// Keine Benutzer-Aufzählung für Anonyme.
			unset( $e['/wp/v2/users'], $e['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $e;
	}
);
add_filter( 'feed_links_show_comments_feed', '__return_false' );

/* ---------- Keine Verbindungen zu Dritten ---------- */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
add_filter( 'emoji_svg_url', '__return_false' );
add_filter(
	'wp_resource_hints',
	fn( $urls, $typ ) => 'dns-prefetch' === $typ ? array() : $urls,
	10,
	2
);
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'wp_oembed_add_host_js' );
add_filter( 'embed_oembed_discover', '__return_false' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
// Gravatar (externer Dienst) aus.
add_filter( 'option_show_avatars', '__return_false' );

/* ---------- Keine Autoren-Archive (?author=1) ---------- */
add_action(
	'template_redirect',
	function () {
		if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);

/* ---------- Automatische Updates ---------- */
add_filter( 'allow_minor_auto_core_updates', '__return_true' );
add_filter( 'auto_update_plugin', '__return_true' );
add_filter( 'auto_update_theme', '__return_true' );

/* ---------- 2FA-Pflicht für Admins ---------- */
add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! class_exists( 'Two_Factor_Core' ) ) {
			add_action( 'admin_notices', fn() => print '<div class="notice notice-error"><p><strong>2FA-Pflicht:</strong> Das Plugin „Two Factor“ ist nicht aktiv. Für Admin-Konten ist Zwei-Faktor-Anmeldung vorgeschrieben.</p></div>' );
			return;
		}
		$user = wp_get_current_user();
		if ( Two_Factor_Core::is_user_using_two_factor( $user->ID ) ) {
			return;
		}
		global $pagenow;
		if ( 'profile.php' !== $pagenow ) {
			wp_safe_redirect( admin_url( 'profile.php#two-factor-options' ) );
			exit;
		}
		add_action( 'admin_notices', fn() => print '<div class="notice notice-error"><p><strong>Bitte richten Sie jetzt die Zwei-Faktor-Anmeldung ein.</strong> Ohne 2FA ist das Backend für Admin-Konten gesperrt.</p></div>' );
	}
);

/* ---------- Sicherheits-Header ---------- */
add_action(
	'send_headers',
	function () {
		if ( is_admin() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		if ( ! is_user_logged_in() ) {
			// Nur eigene Dateien; Kartenbilder von OpenStreetMap erst nach Klick.
			header( "Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; script-src 'self'; style-src 'self' 'unsafe-inline'; font-src 'self'; connect-src 'self'; frame-ancestors 'self'; form-action 'self'; base-uri 'self'; object-src 'none'" );
		}
	}
);
