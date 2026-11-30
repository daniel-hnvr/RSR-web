<?php
/**
 * Meldung oder Pressemitteilung.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$presse = has_category( 'presse' );
	$liste  = home_url( $presse ? '/presse/' : '/aktuelles/' );
	rsr_seitenkopf( get_the_title(), $presse ? 'Pressemitteilung' : 'Aktuelles', '', array( $liste => $presse ? 'Presse' : 'Aktuelles' ) );
	?>
<div class="section"><div class="wrap"><article class="prose">
  <p class="meta meldung__meta"><time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( function_exists( 'rsr_datum_lang' ) ? rsr_datum_lang( get_the_date( 'Y-m-d' ) ) : get_the_date() ); ?></time></p>
	<?php if ( has_excerpt() ) : ?>
  <p class="lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
	<?php endif; ?>
	<?php if ( has_post_thumbnail() ) : ?>
  <figure><?php the_post_thumbnail( 'large' ); ?></figure>
	<?php endif; ?>
	<?php the_content(); ?>
  <p><a href="<?php echo esc_url( $liste ); ?>">Zurück zur Übersicht</a></p>
</article></div></div>
	<?php
endwhile;
get_footer();
