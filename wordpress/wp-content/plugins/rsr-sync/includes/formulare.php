<?php
/**
 * W2 Anliegen einreichen und Kontaktformular.
 *
 * Spam-Schutz ohne Dienste Dritter: unsichtbares Honeypot-Feld, signierter
 * Zeitstempel (mind. 4 Sekunden, höchstens 6 Stunden), Rate-Limit je
 * gehashter IP. Die IP wird nicht gespeichert. Anonyme Anliegen enthalten
 * weder Name noch E-Mail. Nachrichten werden nach 12 Monaten gelöscht.
 */

defined( 'ABSPATH' ) || exit;

const RSR_FORMULAR_MIN_SEKUNDEN = 4;
const RSR_FORMULAR_MAX_SEKUNDEN = 6 * HOUR_IN_SECONDS;
const RSR_FORMULAR_LIMIT        = 5; // Nachrichten je IP und 10 Minuten
const RSR_NACHRICHT_AUFBEWAHRUNG = 365; // Tage

add_shortcode( 'rsr_anliegen_formular', fn() => rsr_formular( 'anliegen' ) );
add_shortcode( 'rsr_kontakt_formular', fn() => rsr_formular( 'kontakt' ) );

add_action( 'admin_post_nopriv_rsr_formular', 'rsr_formular_empfangen' );
add_action( 'admin_post_rsr_formular', 'rsr_formular_empfangen' );

function rsr_formular_zeitstempel(): string {
	$t = (string) time();
	return $t . '.' . substr( wp_hash( 'rsr_formular|' . $t, 'nonce' ), 0, 20 );
}

function rsr_formular_zeit_ok( string $wert ): bool {
	$teile = explode( '.', $wert, 2 );
	if ( 2 !== count( $teile ) || ! hash_equals( substr( wp_hash( 'rsr_formular|' . $teile[0], 'nonce' ), 0, 20 ), $teile[1] ) ) {
		return false;
	}
	$alter = time() - (int) $teile[0];
	return $alter >= RSR_FORMULAR_MIN_SEKUNDEN && $alter <= RSR_FORMULAR_MAX_SEKUNDEN;
}

function rsr_pflicht(): string {
	return '<span class="pflicht" aria-hidden="true">*</span><span class="sr-only">(Pflichtfeld)</span>';
}

function rsr_formular( string $art ): string {
	$status = isset( $_GET['rsr'] ) ? sanitize_key( wp_unslash( $_GET['rsr'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$p      = 'anliegen' === $art ? 'an' : 'ko';
	$ds_url = esc_url( home_url( '/datenschutz/' ) );

	ob_start();
	if ( 'gesendet' === $status ) {
		echo '<div class="hinweis hinweis--info" role="status" tabindex="-1" id="rsr-formularstatus"><p class="hinweis__titel">Vielen Dank.</p><p>Deine Nachricht ist beim Vorstand angekommen.</p></div>';
	} elseif ( in_array( $status, array( 'fehler', 'spam', 'limit' ), true ) ) {
		$text = 'limit' === $status ? 'Zu viele Nachrichten in kurzer Zeit. Bitte versuch es in einigen Minuten erneut.' : 'Die Nachricht konnte nicht gesendet werden. Bitte füll alle Pflichtfelder aus und versuch es erneut.';
		echo '<div class="hinweis hinweis--fehler" role="alert" tabindex="-1" id="rsr-formularstatus"><p><strong>' . esc_html( $text ) . '</strong></p></div>';
	}
	?>
<form class="formular" data-rsr-formular method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
  <div data-rsr-formularstatus hidden aria-live="polite"></div>
  <input type="hidden" name="action" value="rsr_formular">
  <input type="hidden" name="art" value="<?php echo esc_attr( $art ); ?>">
  <input type="hidden" name="rsr_ts" value="<?php echo esc_attr( rsr_formular_zeitstempel() ); ?>">
  <input type="hidden" name="zurueck" value="<?php echo esc_url( get_permalink() ); ?>">
	<?php if ( 'anliegen' === $art ) : ?>
  <div class="feld">
    <label for="an-thema">Worum geht es?</label>
    <select id="an-thema" name="thema">
		<?php foreach ( rsr_anliegen_themen() as $t ) : ?>
      <option><?php echo esc_html( $t ); ?></option>
		<?php endforeach; ?>
    </select>
  </div>
  <div class="feld"><label for="an-schule">Schule (freiwillig)</label><input type="text" id="an-schule" name="schule" autocomplete="off" maxlength="200"></div>
  <div class="feld">
    <label for="an-text">Dein Anliegen <?php echo rsr_pflicht(); // phpcs:ignore ?></label>
    <p class="hilfe" id="an-text-hilfe">Beschreib kurz, was passiert ist und was sich ändern sollte. Bitte keine Namen anderer Personen.</p>
    <textarea id="an-text" name="nachricht" required aria-describedby="an-text-hilfe" maxlength="5000"></textarea>
  </div>
  <div class="feld"><div class="wahl"><input type="checkbox" id="an-anonym" name="anonym" value="1"><label for="an-anonym">Ich möchte anonym bleiben</label></div></div>
  <div data-rsr-kontaktfelder>
    <div class="feld"><label for="an-name">Vorname (freiwillig)</label><input type="text" id="an-name" name="name" autocomplete="given-name" maxlength="100"></div>
    <div class="feld"><label for="an-mail">E-Mail für eine Antwort (freiwillig)</label><input type="email" id="an-mail" name="email" autocomplete="email" maxlength="200"></div>
  </div>
	<?php else : ?>
  <div class="feld"><label for="ko-name">Name <?php echo rsr_pflicht(); // phpcs:ignore ?></label><input type="text" id="ko-name" name="name" required autocomplete="name" maxlength="100"></div>
  <div class="feld"><label for="ko-mail">E-Mail <?php echo rsr_pflicht(); // phpcs:ignore ?></label><input type="email" id="ko-mail" name="email" required autocomplete="email" maxlength="200"></div>
  <div class="feld"><label for="ko-betreff">Betreff</label><input type="text" id="ko-betreff" name="betreff" maxlength="200"></div>
  <div class="feld"><label for="ko-text">Nachricht <?php echo rsr_pflicht(); // phpcs:ignore ?></label><textarea id="ko-text" name="nachricht" required maxlength="5000"></textarea></div>
	<?php endif; ?>
  <div class="rsr-hp" aria-hidden="true"><label for="<?php echo esc_attr( $p ); ?>-website">Website</label><input type="text" id="<?php echo esc_attr( $p ); ?>-website" name="website" tabindex="-1" autocomplete="off"></div>
  <div class="feld"><div class="wahl"><input type="checkbox" id="<?php echo esc_attr( $p ); ?>-ds" name="datenschutz" value="1" required><label for="<?php echo esc_attr( $p ); ?>-ds">Ich habe die <a href="<?php echo $ds_url; // phpcs:ignore ?>">Datenschutzerklärung</a> gelesen. <?php echo rsr_pflicht(); // phpcs:ignore ?></label></div></div>
  <button class="btn<?php echo 'anliegen' === $art ? ' btn--gelb' : ''; ?>" type="submit"><?php echo 'anliegen' === $art ? 'Anliegen absenden' : 'Nachricht senden'; ?></button>
</form>
	<?php
	return (string) ob_get_clean();
}

function rsr_anliegen_themen(): array {
	return array( 'Meine Schule', 'Schülerbeförderung', 'Digitalisierung', 'Gebäude und Ausstattung', 'Unterricht und Prüfungen', 'Etwas anderes' );
}

function rsr_formular_empfangen(): void {
	// phpcs:disable WordPress.Security.NonceVerification -- öffentliches Formular, Schutz über signierten Zeitstempel
	$feld    = fn( string $n, int $max = 200 ) => isset( $_POST[ $n ] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST[ $n ] ) ), 0, $max ) : '';
	$zurueck = isset( $_POST['zurueck'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['zurueck'] ) ), home_url( '/' ) ) : home_url( '/' );
	$weiter  = function ( string $status ) use ( $zurueck ): void {
		wp_safe_redirect( add_query_arg( 'rsr', $status, $zurueck ) . '#rsr-formularstatus', 303 );
		exit;
	};

	$art = 'kontakt' === $feld( 'art' ) ? 'kontakt' : 'anliegen';

	// Honeypot und Zeitprüfung: Bots bekommen scheinbar Erfolg.
	if ( '' !== $feld( 'website' ) || ! rsr_formular_zeit_ok( $feld( 'rsr_ts', 64 ) ) ) {
		$weiter( '' !== $feld( 'website' ) ? 'gesendet' : 'spam' );
	}

	// Rate-Limit je IP (nur als Hash, kurzlebig).
	$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$schl   = 'rsr_rl_' . substr( wp_hash( $ip, 'nonce' ), 0, 24 );
	$anzahl = (int) get_transient( $schl );
	if ( $anzahl >= RSR_FORMULAR_LIMIT ) {
		$weiter( 'limit' );
	}
	set_transient( $schl, $anzahl + 1, 10 * MINUTE_IN_SECONDS );

	$nachricht = isset( $_POST['nachricht'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['nachricht'] ) ), 0, 5000 ) : '';
	$anonym    = 'anliegen' === $art && ! empty( $_POST['anonym'] );
	$name      = $anonym ? '' : $feld( 'name', 100 );
	$email     = $anonym ? '' : sanitize_email( $feld( 'email' ) );
	if ( '' === trim( $nachricht ) || empty( $_POST['datenschutz'] ) || ( 'kontakt' === $art && ( '' === $name || '' === $email ) ) ) {
		$weiter( 'fehler' );
	}
	// phpcs:enable

	$thema = 'anliegen' === $art && in_array( $feld( 'thema' ), rsr_anliegen_themen(), true ) ? $feld( 'thema' ) : '';
	$titel = 'anliegen' === $art ? 'Anliegen: ' . ( $thema ? $thema : 'ohne Thema' ) : 'Kontakt: ' . ( $feld( 'betreff' ) ? $feld( 'betreff' ) : 'ohne Betreff' );

	$text  = $nachricht . "\n\n";
	$text .= 'anliegen' === $art ? 'Schule: ' . ( $feld( 'schule' ) ? $feld( 'schule' ) : '–' ) . "\n" : '';
	$text .= $anonym ? "Absender: anonym\n" : 'Absender: ' . ( $name ? $name : '–' ) . ' · ' . ( $email ? $email : 'keine E-Mail' ) . "\n";

	$id = wp_insert_post(
		array(
			'post_type'    => 'rsr_nachricht',
			'post_status'  => 'private',
			'post_title'   => $titel,
			'post_content' => $text,
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_rsr_art', $art );
	}

	$kopf = array();
	if ( $email ) {
		$kopf[] = 'Reply-To: ' . $email;
	}
	wp_mail( rsr_formular_empfaenger(), '[RSR-Homepage] ' . $titel, $text, $kopf );

	$weiter( 'gesendet' );
}

/** Löscht Nachrichten nach Ablauf der Aufbewahrungsfrist. */
add_action(
	'rsr_taeglich_aufraeumen',
	function () {
		$alt = get_posts(
			array(
				'post_type'      => 'rsr_nachricht',
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 200,
				'date_query'     => array( array( 'before' => RSR_NACHRICHT_AUFBEWAHRUNG . ' days ago' ) ),
			)
		);
		foreach ( $alt as $id ) {
			wp_delete_post( (int) $id, true );
		}
	}
);
