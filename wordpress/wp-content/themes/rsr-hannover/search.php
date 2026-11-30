<?php
/**
 * Suchergebnisse.
 */
defined( 'ABSPATH' ) || exit;
get_header();
rsr_seitenkopf( 'Suche', 'Suche', '' );
global $wp_query;
?>
<div class="section"><div class="wrap"><div class="prose">
<?php get_search_form(); ?>
<p aria-live="polite"><?php echo esc_html( sprintf( 1 === (int) $wp_query->found_posts ? '1 Treffer für „%s“' : '%2$d Treffer für „%1$s“', get_search_query( false ), (int) $wp_query->found_posts ) ); ?></p>
<?php if ( have_posts() ) : ?>
<ul class="treffer">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
  <li><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><p class="meta" style="margin:4px 0 0"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_the_content() ) ), 30 ) ); ?></p></li>
	<?php endwhile; ?>
</ul>
<?php endif; ?>
</div></div></div>
<?php
get_footer();
