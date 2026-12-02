<?php
/**
 * Shortcodes des Bereichs „presse“ – gleiches Markup wie tools/komponenten/presse.mjs.
 *
 *   [rsr_pressekit_logos]                      Logo-Downloads (navy/weiß, SVG/PNG)
 *   [rsr_presse_fakten]                        Fakten zum RSR (Mitgliedsschulen aus den Sync-Daten)
 *   [rsr_kurzportraet]Text[/rsr_kurzportraet]  Kurzporträt mit Kopieren-Knopf
 *   [rsr_pressefotos]                          Fotos zur Verwendung mit Bildnachweis und Lizenz
 */

defined( 'ABSPATH' ) || exit;

/** Dateigröße einer Theme-Datei unter shared/ als „13 KB“. */
function rsr_presse_groesse( string $pfad ): string {
	$datei = get_theme_file_path( 'shared/' . $pfad );
	return is_readable( $datei ) ? max( 1, (int) round( filesize( $datei ) / 1024 ) ) . ' KB' : '';
}

add_shortcode(
	'rsr_pressekit_logos',
	function () {
		$logos = array(
			array( 'navy', 'Logo navy', 'Für helle Hintergründe', 'assets/logo/rsr-logo-navy.svg', 'assets/logo/rsr-logo-navy.png' ),
			array( 'weiss', 'Logo weiß', 'Für dunkle Hintergründe und Fotos mit ruhiger Fläche', 'assets/logo/rsr-logo-weiss.svg', 'assets/presse/rsr-logo-weiss.png' ),
		);
		$html = '<ul class="pressekit-logos">' . "\n";
		foreach ( $logos as list( $variante, $titel, $hinweis, $svg, $png ) ) {
			$svg_url = get_theme_file_uri( 'shared/' . $svg );
			$png_url = get_theme_file_uri( 'shared/' . $png );
			$html   .= sprintf(
				'  <li class="pressekit-logo pressekit-logo--%1$s">
    <div class="pressekit-logo__vorschau"><img src="%2$s" alt="" width="144" height="108"></div>
    <div class="pressekit-logo__text">
      <h3>%3$s</h3>
      <p class="klein">%4$s</p>
      <ul class="pressekit-downloads">
        <li><a href="%2$s" download>%3$s als SVG<span class="klein"> (Vektor, %5$s)</span></a></li>
        <li><a href="%6$s" download>%3$s als PNG<span class="klein"> (2000 × 1500 px, transparent, %7$s)</span></a></li>
      </ul>
    </div>
  </li>' . "\n",
				esc_attr( $variante ),
				esc_url( $svg_url ),
				esc_html( $titel ),
				esc_html( $hinweis ),
				esc_html( rsr_presse_groesse( $svg ) ),
				esc_url( $png_url ),
				esc_html( rsr_presse_groesse( $png ) )
			);
		}
		return $html . '</ul>';
	}
);

add_shortcode(
	'rsr_presse_fakten',
	function () {
		$schulen = rsr_schulen_alle();
		$orte    = count( array_unique( array_map( fn( $s ) => rsr_feld( $s->ID, 'ort' ), $schulen ) ) );
		$wp      = rsr_config( 'wahlperiode' );
		$zeilen  = array(
			array( 'Name', rsr_config( 'name' ) . ' (' . rsr_config( 'kurzname' ) . ')' ),
			array( 'Rechtsgrundlage', 'Niedersächsisches Schulgesetz (NSchG), Schülerräte außerhalb der Schule' ),
			array( 'Wer vertreten wird', 'Schülerinnen und Schüler aller weiterführenden Schulen in der Region Hannover' ),
			array( 'Mitgliedsschulen', sprintf( '%d Schulen in %d Städten und Gemeinden', count( $schulen ), $orte ) ),
			array( 'Gremien', 'Vollversammlung der Delegierten, Vorstand, Arbeitskreise' ),
			array( 'Wahlperiode', (string) ( $wp['bezeichnung'] ?? '' ) ),
			array( 'Arbeitsweise', 'Ehrenamtlich, unabhängig und überparteilich' ),
		);
		$html = '<dl class="fakten">' . "\n";
		foreach ( $zeilen as $z ) {
			$html .= sprintf( '  <div><dt>%s</dt><dd>%s</dd></div>' . "\n", esc_html( $z[0] ), esc_html( $z[1] ) );
		}
		return $html . '</dl>';
	}
);

add_shortcode(
	'rsr_kurzportraet',
	function ( $a, $inhalt = '' ) {
		return sprintf(
			'<div class="kurzportraet" data-rsr-kopieren>
  <div class="kurzportraet__text" id="kurzportraet-text">%s</div>
  <p class="kurzportraet__aktion"><button type="button" class="btn btn--rahmen btn--klein" data-rsr-kopieren-knopf aria-describedby="kurzportraet-text" hidden>Text kopieren</button> <span class="klein" data-rsr-kopieren-status aria-live="polite"></span></p>
</div>',
			wp_kses_post( trim( do_shortcode( (string) $inhalt ) ) )
		);
	}
);

add_shortcode(
	'rsr_pressefotos',
	function () {
		// rsr_fotos(), rsr_foto_anhang(), rsr_bildrechte() kommen aus dem Theme rsr-hannover.
		if ( ! function_exists( 'rsr_fotos' ) || ! function_exists( 'rsr_foto_anhang' ) ) {
			return '';
		}
		$basis = get_theme_file_uri( 'shared/assets/fotos/' );
		$html  = '<ul class="pressefotos">' . "\n";
		foreach ( rsr_fotos() as $name => $f ) {
			// Gepflegtes Medium (rsr-foto-{name}) hat Vorrang vor fotos.json.
			$id = rsr_foto_anhang( (string) $name );
			if ( $id > 0 && wp_attachment_is_image( $id ) ) {
				$voll = wp_get_attachment_image_src( $id, 'full' );
				$mitt = wp_get_attachment_image_src( $id, 'medium_large' );
				if ( $voll ) {
					$f = array(
						'klein'  => $mitt ? $mitt[0] : $voll[0],
						'gross'  => $voll[0],
						'breite' => $voll[1],
						'hoehe'  => $voll[2],
						'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
					) + rsr_bildrechte( $id );
				}
			}
			if ( ! isset( $f['klein'] ) ) {
				$f['klein'] = $basis . $f['datei_klein'];
				$f['gross'] = $basis . $f['datei'];
			}
			$frei   = (bool) preg_match( '/^(cc0|public domain)/i', (string) $f['lizenz'] );
			$lizenz = $f['lizenz_url'] ? sprintf( '<a href="%s" rel="license">%s</a>', esc_url( $f['lizenz_url'] ), esc_html( $f['lizenz'] ) ) : esc_html( $f['lizenz'] );
			$html  .= sprintf(
				'  <li class="pressefoto">
    <img src="%1$s" width="%2$d" height="%3$d" alt="%4$s" loading="lazy" decoding="async">
    <div class="pressefoto__text">
      <p class="pressefoto__titel">%5$s</p>
      <p class="klein">Foto: %6$s · %7$s</p>
      <p><span class="tag%8$s">%9$s</span></p>
      <p class="klein"><a href="%10$s" download>Herunterladen<span class="sr-only">: %5$s</span></a> (JPG, %2$d × %3$d px) · <a href="%11$s">Original<span class="sr-only"> von %5$s</span> bei Wikimedia Commons</a></p>
    </div>
  </li>' . "\n",
				esc_url( $f['klein'] ),
				(int) $f['breite'],
				(int) $f['hoehe'],
				esc_attr( $f['alt'] ),
				esc_html( $f['titel'] ),
				esc_html( $f['autor'] ? $f['autor'] : 'unbekannt' ),
				$lizenz,
				$frei ? ' tag--grau' : '',
				$frei ? 'Ohne Nennung nutzbar' : 'Nennung Pflicht',
				esc_url( $f['gross'] ),
				esc_url( $f['quelle'] )
			);
		}
		return $html . '</ul>';
	}
);
