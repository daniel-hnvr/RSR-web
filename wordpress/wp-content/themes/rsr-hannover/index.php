<?php
/**
 * Archiv (Kategorien, Blog-Index) als Liste.
 */
defined( 'ABSPATH' ) || exit;
get_header();
rsr_seitenkopf( is_archive() ? wp_strip_all_tags( get_the_archive_title() ) : 'Aktuelles', 'News' );
?>
<div class="section"><div class="wrap"><div class="prose">
<?php if ( have_posts() ) : ?>
<h2 class="sr-only">Meldungen</h2>
<ul class="liste">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
  <li>
    <p class="meta"><time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( get_the_date( 'j. F Y' ) ); ?></time></p>
    <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
    <p><?php echo esc_html( get_the_excerpt() ); ?></p>
  </li>
	<?php endwhile; ?>
</ul>
	<?php the_posts_pagination( array( 'prev_text' => 'Neuere', 'next_text' => 'Ältere' ) ); ?>
<?php else : ?>
<p>Noch keine Meldungen.</p>
<?php endif; ?>
</div></div></div>
<?php
get_footer();
