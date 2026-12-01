<?php
/**
 * Fußbereich.
 */
defined( 'ABSPATH' ) || exit;
$nav = rsr_navigation_json();
$cfg = function_exists( 'rsr_config' ) ? rsr_config() : array();
?>
</main>
<footer class="rsr-footer">
  <div class="skyline" aria-hidden="true"><?php echo rsr_skyline_svg(); // phpcs:ignore -- eigene, statische SVG-Datei des Themes ?></div>
  <div class="wrap">
    <div class="rsr-footer__grid">
      <div>
        <img class="rsr-footer__logo" src="<?php echo esc_url( get_theme_file_uri( 'shared/assets/logo/rsr-logo-weiss.svg' ) ); ?>" alt="Regionsschülerrat Hannover" width="120" height="90">
        <p><?php echo implode( '<br>', array_map( 'esc_html', (array) ( $cfg['anschrift'] ?? array() ) ) ); // phpcs:ignore ?></p>
        <?php if ( ! empty( $cfg['mail']['allgemein'] ) ) : ?>
        <p><a href="mailto:<?php echo esc_attr( $cfg['mail']['allgemein'] ); ?>"><?php echo esc_html( $cfg['mail']['allgemein'] ); ?></a></p>
        <?php endif; ?>
        <div class="social">
          <?php foreach ( (array) ( $cfg['social'] ?? array() ) as $s ) : ?>
          <a href="<?php echo esc_url( $s['url'] ); ?>" rel="me noopener"><?php echo rsr_icon_theme( (string) ( $s['icon'] ?? '' ) ); // phpcs:ignore ?><span class="sr-only"><?php echo esc_html( $s['name'] ); ?></span></a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php foreach ( (array) ( $nav['fussnavigation'] ?? array() ) as $i => $gruppe ) : ?>
      <nav aria-label="<?php echo esc_attr( $gruppe['titel'] ); ?>"><h2><?php echo esc_html( $gruppe['titel'] ); ?></h2><?php rsr_menue( 'fuss' . ( $i + 1 ), $gruppe['links'] ); ?></nav>
      <?php endforeach; ?>
    </div>
    <div class="rsr-footer__unten">
      <p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Regionsschülerrat Hannover · Ohne Tracking, ohne Cookies.</p>
      <a href="<?php echo esc_url( home_url( '/impressum/' ) ); ?>">Impressum</a><a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>">Datenschutz</a><a href="<?php echo esc_url( home_url( '/barrierefreiheit/' ) ); ?>">Barrierefreiheit</a>
    </div>
  </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
