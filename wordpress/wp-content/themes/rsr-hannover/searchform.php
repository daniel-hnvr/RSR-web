<?php defined( 'ABSPATH' ) || exit; ?>
<form class="suchfeld" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
  <label class="sr-only" for="suche-q">Suchbegriff</label>
  <input type="search" id="suche-q" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" required>
  <button class="btn" type="submit"><?php echo rsr_icon_theme( 'suche' ); // phpcs:ignore ?>Suchen</button>
</form>
