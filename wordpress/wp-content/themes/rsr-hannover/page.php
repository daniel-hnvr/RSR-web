<?php
/**
 * Seite. Layout aus dem Seitenkopf-Feld: standard | breit | voll.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$layout = get_post_meta( get_the_ID(), 'rsr_layout', true ) ?: 'standard';
	$klasse = (string) get_post_meta( get_the_ID(), 'rsr_klasse', true );
	$lang   = (string) get_post_meta( get_the_ID(), 'rsr_lang', true );
	$lang   = $lang && 'de' !== $lang ? ' lang="' . esc_attr( $lang ) . '"' : '';
	if ( 'voll' === $layout ) {
		echo '<div' . $lang . '>'; // phpcs:ignore
		the_content();
		echo '</div>';
	} else {
		$eltern = array();
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $id ) {
			$eltern[ get_permalink( $id ) ] = get_the_title( $id );
		}
		// Flache Unterseiten (z. B. wissen-*, position-*): Brotkrumen aus dem Seed ([["/wissen/", "Wissen"], …])
		if ( ! $eltern ) {
			foreach ( (array) json_decode( (string) get_post_meta( get_the_ID(), 'rsr_brotkrumen', true ), true ) as $krume ) {
				if ( is_array( $krume ) && 2 === count( $krume ) ) {
					$eltern[ home_url( (string) $krume[0] ) ] = (string) $krume[1];
				}
			}
		}
		echo '<div' . $lang . '>'; // phpcs:ignore
		rsr_seitenkopf( get_the_title(), (string) get_post_meta( get_the_ID(), 'rsr_kicker', true ), (string) get_post_meta( get_the_ID(), 'rsr_lead', true ), $eltern, rsr_seitenfoto( get_the_ID() ), (string) get_post_meta( get_the_ID(), 'rsr_lang', true ) ?: 'de' );
		echo '<div class="section"><div class="wrap">';
		echo 'breit' === $layout ? '<div>' : '<div class="prose' . ( $klasse ? ' ' . esc_attr( $klasse ) : '' ) . '">';
		the_content();
		echo '</div></div></div></div>';
	}
endwhile;
get_footer();
