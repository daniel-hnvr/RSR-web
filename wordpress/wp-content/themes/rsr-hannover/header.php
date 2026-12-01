<?php
/**
 * Kopfbereich. Markup wie im Prototyp (tools/build.mjs, layout()).
 */
defined( 'ABSPATH' ) || exit;
$nav = rsr_navigation_json();
$cfg = function_exists( 'rsr_config' ) ? rsr_config() : array();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#inhalt">Zum Inhalt springen</a>
<header class="rsr-header">
  <div class="rsr-header__meta"><div class="wrap">
    <nav aria-label="Schnellzugriff" class="rsr-meta-nav"><?php rsr_menue( 'meta', $nav['metanavigation'] ?? array() ); ?></nav>
  </div></div>
  <div class="wrap rsr-header__bar">
    <a class="rsr-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>>
      <img class="nur-hell" src="<?php echo esc_url( get_theme_file_uri( 'shared/assets/logo/rsr-logo-navy.svg' ) ); ?>" alt="" width="80" height="60">
      <img class="nur-dunkel" src="<?php echo esc_url( get_theme_file_uri( 'shared/assets/logo/rsr-logo-weiss.svg' ) ); ?>" alt="" width="80" height="60">
      <span>Regionsschülerrat<small>Hannover</small></span>
      <span class="sr-only">Regionsschülerrat Hannover, zur Startseite</span>
    </a>
    <nav class="rsr-nav" id="rsr-hauptnavigation" aria-label="Hauptmenü"><?php rsr_menue( 'haupt', $nav['navigation'] ?? array() ); ?></nav>
    <div class="rsr-header__actions">
      <a class="btn btn--rahmen btn--klein btn--suche" href="<?php echo esc_url( home_url( '/suche/' ) ); ?>"><?php echo rsr_icon_theme( 'suche' ); // phpcs:ignore ?><span class="lang">Suche</span><span class="sr-only">Suche</span></a>
      <a class="btn btn--klein btn--portal" href="<?php echo esc_url( (string) ( $cfg['system_login_url'] ?? '#' ) ); ?>"><?php echo rsr_icon_theme( 'login' ); // phpcs:ignore ?><span class="lang">Für Delegierte</span><span class="sr-only">Login für Delegierte (RSR-System)</span></a>
      <button class="btn btn--rahmen btn--klein rsr-nav-toggle" type="button" aria-expanded="false" aria-controls="rsr-hauptnavigation"><?php echo rsr_icon_theme( 'menue' ); // phpcs:ignore ?><span>Menü</span></button>
    </div>
  </div>
</header>
<main id="inhalt" tabindex="-1">
