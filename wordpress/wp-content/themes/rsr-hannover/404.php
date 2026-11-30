<?php
defined( 'ABSPATH' ) || exit;
get_header();
rsr_seitenkopf( 'Seite nicht gefunden', 'Fehler 404', 'Diese Seite gibt es nicht oder nicht mehr.' );
?>
<div class="section"><div class="wrap"><div class="prose">
<p>Vielleicht hilft die Suche weiter:</p>
<?php get_search_form(); ?>
<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Zur Startseite</a></p>
</div></div></div>
<?php
get_footer();
