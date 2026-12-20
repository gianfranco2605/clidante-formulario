<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Testo di «Preferisco non rispondere» nelle quattro lingue.
 */
function clsv_skip_labels() {
	return array(
		'it' => 'Preferisco non rispondere',
		'en' => 'I prefer not to answer',
		'fr' => 'Je préfère ne pas répondre',
		'de' => 'Ich möchte nicht antworten',
	);
}

add_shortcode( 'clidante_survey', 'clsv_shortcode' );

/**
 * Token pubblico del questionario (nel link non si espone l'ID).
 */
function clsv_survey_token( $survey_id ) {
	$token = get_post_meta( $survey_id, '_clsv_token', true );
	if ( ! $token ) {
		$token = strtolower( wp_generate_password( 10, false, false ) );
		update_post_meta( $survey_id, '_clsv_token', $token );
	}
	return $token;
}

/**
 * Vero se non c'è una pagina memorizzata, o se quella memorizzata non è più pubblicata.
 * Così la pagina dei link non cambia da sola quando se ne apre o salva un'altra (es. una traduzione).
 */
function clsv_page_is_free() {
	$id = (int) get_option( 'clsv_page_id' );
	return ! $id || 'publish' !== get_post_status( $id );
}

/**
 * Lingue mostrate agli studenti per un questionario (impostazione del questionario).
 * Senza impostazione, tutte.
 */
function clsv_survey_langs( $survey_id ) {
	$all   = array_keys( clsv_languages() );
	$saved = get_post_meta( $survey_id, '_clsv_langs', true );
	if ( ! is_array( $saved ) ) {
		return $all;
	}
	$list = array_values( array_intersect( $all, $saved ) );
	return $list ? $list : $all;
}

/**
 * Modalità prova: link con ?prova=1 aperto da chi gestisce i questionari.
 * Le risposte inviate così non contano nelle statistiche.
 */
function clsv_is_test_mode() {
	return ! empty( $_GET['prova'] ) && current_user_can( 'edit_clsv_surveys' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

function clsv_survey_by_token( $token ) {
	global $wpdb;
	$token = sanitize_key( $token );
	if ( '' === $token ) {
		return 0;
	}
	// Query diretta sul meta: get_posts() può essere modificata da altri plugin (es. WPML)
	// e, sul sito della scuola, restituiva sempre lo stesso questionario qualunque fosse il codice.
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_clsv_token' AND meta_value = %s", $token ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( 'clsv_survey' === get_post_type( $id ) && 'publish' === get_post_status( $id ) && hash_equals( (string) get_post_meta( $id, '_clsv_token', true ), $token ) ) {
			return $id;
		}
	}
	return 0;
}

/**
 * Ricorda quale pagina ospita il questionario "generico" ([clidante_survey] senza id).
 */
add_action(
	'save_post_page',
	function ( $post_id, $post ) {
		if ( 'publish' === $post->post_status && preg_match( '/\[clidante_survey\s*\]/', (string) $post->post_content ) && clsv_page_is_free() ) {
			update_option( 'clsv_page_id', (int) $post_id );
		}
	},
	10,
	2
);

function clsv_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'clidante_survey' );
	$id   = (int) $atts['id'];

	if ( ! $id ) {
		// Pagina generica: il questionario arriva dal link (?qs=token).
		// Se non c'è ancora una pagina memorizzata si usa questa; poi non si cambia più
		// da sola (con WPML le versioni tradotte della pagina non devono scambiarsi il posto).
		$page = get_queried_object_id();
		if ( $page && clsv_page_is_free() ) {
			update_option( 'clsv_page_id', (int) $page );
		}
		$id = isset( $_GET['qs'] ) ? clsv_survey_by_token( wp_unslash( $_GET['qs'] ) ) : 0; // phpcs:ignore
		if ( ! $id ) {
			wp_enqueue_style( 'clsv-survey', CLSV_URL . 'assets/survey.css', array(), CLSV_VERSION );
			return '<div class="clsv"><p class="clsv-none">Questionario non disponibile. / Questionnaire not available.</p></div>';
		}
	}
	$post = get_post( $id );

	if ( ! $post || 'clsv_survey' !== $post->post_type || 'publish' !== $post->post_status ) {
		return current_user_can( 'edit_posts' ) ? '<p>' . esc_html__( 'Questionario non trovato o non pubblicato.', 'clidante-surveys' ) . '</p>' : '';
	}
	$questions = clsv_get_questions( $id );
	if ( ! $questions ) {
		return '';
	}

	// La pagina con il modulo non deve finire in cache.
	do_action( 'litespeed_control_set_nocache', 'clidante survey' );
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}

	wp_enqueue_style( 'clsv-survey', CLSV_URL . 'assets/survey.css', array(), CLSV_VERSION );
	wp_enqueue_script( 'clsv-survey', CLSV_URL . 'assets/survey.js', array(), CLSV_VERSION, true );

	// Stesso handle e URL di Contact Form 7: lo script Cloudflare si carica una sola volta.
	$ts = clsv_turnstile_keys();
	if ( $ts['sitekey'] ) {
		wp_enqueue_script( 'cloudflare-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, array( 'strategy' => 'async' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}

	$test = clsv_is_test_mode();

	wp_localize_script(
		'clsv-survey',
		'CLSV',
		array(
			'endpoint' => esc_url_raw( rest_url( 'clidante-surveys/v1/submit' ) ),
			'nonce'    => $test ? wp_create_nonce( 'wp_rest' ) : '',
			// Percorso degli studenti (conteggio anonimo dei passi). Nome neutro: gli
			// ad-blocker bloccano spesso gli indirizzi con "track".
			'step'     => esc_url_raw( rest_url( 'clidante-surveys/v1/step' ) ),
			'i18n'     => array(
				'thanks'  => array(
					'it' => 'Grazie! Le tue risposte sono state inviate.',
					'en' => 'Thank you! Your answers have been sent.',
					'fr' => 'Merci ! Vos réponses ont été envoyées.',
					'de' => 'Danke! Ihre Antworten wurden gesendet.',
				),
				'missing' => array(
					'it' => 'Rispondi a tutte le domande obbligatorie.',
					'en' => 'Please answer all required questions.',
					'fr' => 'Veuillez répondre à toutes les questions obligatoires.',
					'de' => 'Bitte beantworten Sie alle Pflichtfragen.',
				),
				'error'   => array(
					'it' => 'Errore nell\'invio. Riprova.',
					'en' => 'Sending failed. Please try again.',
					'fr' => 'Échec de l\'envoi. Veuillez réessayer.',
					'de' => 'Senden fehlgeschlagen. Bitte erneut versuchen.',
				),
				'send'    => array(
					'it' => 'Invia',
					'en' => 'Submit',
					'fr' => 'Envoyer',
					'de' => 'Senden',
				),
				'wait'    => array(
					'it' => 'Attendi qualche secondo: è in corso la verifica anti-spam.',
					'en' => 'Please wait a few seconds: the anti-spam check is running.',
					'fr' => 'Veuillez patienter quelques secondes : la vérification anti-spam est en cours.',
					'de' => 'Bitte warten Sie einige Sekunden: Die Spam-Prüfung läuft.',
				),
				'next'     => array(
					'it' => 'Avanti',
					'en' => 'Next',
					'fr' => 'Suivant',
					'de' => 'Weiter',
				),
				'back'     => array(
					'it' => 'Indietro',
					'en' => 'Back',
					'fr' => 'Retour',
					'de' => 'Zurück',
				),
				// {n} = parte attuale, {t} = numero di parti.
				'progress' => array(
					'it' => 'Parte {n} di {t}',
					'en' => 'Part {n} of {t}',
					'fr' => 'Partie {n} sur {t}',
					'de' => 'Teil {n} von {t}',
				),
			),
		)
	);

	$langs   = clsv_languages();
	$allowed = clsv_survey_langs( $id );
	$first   = in_array( 'it', $allowed, true ) ? 'it' : $allowed[0];
	$scale   = clsv_rating_scale();
	$yn      = clsv_yesno_labels();
	$minutes = clsv_estimated_minutes( $questions );

	// Ogni sezione è una pagina del modulo: lo studente vede una sezione alla volta.
	$steps = clsv_survey_steps( $questions );
	$multi = count( $steps ) > 1;

	ob_start();
	?>
	<div class="clsv" data-survey="<?php echo esc_attr( $id ); ?>" data-lang="<?php echo esc_attr( $first ); ?>" data-langs="<?php echo esc_attr( implode( ',', $allowed ) ); ?>"<?php echo $test ? ' data-test="1"' : ''; ?>>
		<?php if ( $test ) : ?>
			<p class="clsv-testbar">Modalità prova: le risposte inviate qui non contano nelle statistiche e si possono eliminare.</p>
		<?php endif; ?>
		<?php if ( count( $allowed ) > 1 ) : ?>
		<div class="clsv-langs" role="group">
			<?php foreach ( $allowed as $code ) : ?>
				<button type="button" class="clsv-lang<?php echo $first === $code ? ' is-active' : ''; ?>" data-set-lang="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $langs[ $code ] ); ?></button>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
		<h2 class="clsv-title"><?php echo esc_html( get_the_title( $post ) ); ?></h2>
		<p class="clsv-intro">
			<svg class="clsv-clock" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 7v5l3 2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
			<?php foreach ( $langs as $code => $name ) : ?>
				<span class="clsv-t" lang="<?php echo esc_attr( $code ); ?>" data-l="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( clsv_time_label( $minutes, $code ) ); ?></span>
			<?php endforeach; ?>
		</p>

		<form class="clsv-form" novalidate>
			<div class="clsv-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
			<?php if ( $multi ) : ?>
				<div class="clsv-progress" hidden>
					<div class="clsv-progress-bar" aria-hidden="true"></div>
					<p class="clsv-progress-text" aria-live="polite"></p>
				</div>
			<?php endif; ?>
			<?php
			$n = 0;
			foreach ( $steps as $step ) :
				?>
				<div class="clsv-step" tabindex="-1">
				<?php if ( '' !== implode( '', $step['section'] ) ) : ?>
					<h3 class="clsv-section">
						<?php foreach ( $langs as $code => $name ) : ?>
							<span class="clsv-t" lang="<?php echo esc_attr( $code ); ?>" data-l="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( clsv_label( $step['section'], $code ) ); ?></span>
						<?php endforeach; ?>
					</h3>
				<?php endif; ?>
				<?php
				foreach ( $step['questions'] as $q ) :
					$n++;
					?>
				<fieldset class="clsv-q" data-key="<?php echo esc_attr( $q['key'] ); ?>" data-type="<?php echo esc_attr( $q['type'] ); ?>" data-required="<?php echo $q['required'] ? '1' : '0'; ?>">
					<legend>
						<span class="clsv-num"><?php echo (int) $n; ?></span>
						<?php foreach ( $langs as $code => $name ) : ?>
							<span class="clsv-t" lang="<?php echo esc_attr( $code ); ?>" data-l="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( clsv_label( $q['labels'], $code ) ); ?></span>
						<?php endforeach; ?>
						<?php if ( $q['required'] ) : ?>
							<span class="clsv-req">*</span>
						<?php endif; ?>
					</legend>

					<?php if ( 'rating' === $q['type'] ) : ?>
						<div class="clsv-scale">
							<?php foreach ( $scale as $val => $labels ) : ?>
								<label><input type="radio" name="<?php echo esc_attr( $q['key'] ); ?>" value="<?php echo (int) $val; ?>"><span class="clsv-box"><b><?php echo (int) $val; ?></b>
									<?php foreach ( $langs as $code => $name ) : ?>
										<small class="clsv-t" lang="<?php echo esc_attr( $code ); ?>" data-l="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $labels[ $code ] ); ?></small>
									<?php endforeach; ?>
								</span></label>
							<?php endforeach; ?>
						</div>
					<?php elseif ( 'yesno' === $q['type'] ) : ?>
						<div class="clsv-choices">
							<?php foreach ( $yn as $val => $labels ) : ?>
								<label><input type="radio" name="<?php echo esc_attr( $q['key'] ); ?>" value="<?php echo esc_attr( $val ); ?>"><span class="clsv-box">
									<?php foreach ( $langs as $code => $name ) : ?>
										<span class="clsv-t" lang="<?php echo esc_attr( $code ); ?>" data-l="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $labels[ $code ] ); ?></span>
									<?php endforeach; ?>
								</span></label>
							<?php endforeach; ?>
						</div>
					<?php elseif ( 'choice' === $q['type'] || 'multichoice' === $q['type'] ) : ?>
						<?php $input = 'choice' === $q['type'] ? 'radio' : 'checkbox'; ?>
						<div class="clsv-choices">
							<?php foreach ( $q['options'] as $opt ) : ?>
								<label><input type="<?php echo esc_attr( $input ); ?>" name="<?php echo esc_attr( $q['key'] ); ?>" value="<?php echo esc_attr( $opt['value'] ); ?>"><span class="clsv-box">
									<?php foreach ( $langs as $code => $name ) : ?>
										<span class="clsv-t" lang="<?php echo esc_attr( $code ); ?>" data-l="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( clsv_label( $opt['labels'], $code ) ); ?></span>
									<?php endforeach; ?>
								</span></label>
							<?php endforeach; ?>
						</div>
					<?php elseif ( 'shorttext' === $q['type'] ) : ?>
						<input type="text" class="clsv-input" name="<?php echo esc_attr( $q['key'] ); ?>" maxlength="200">
					<?php else : ?>
						<textarea name="<?php echo esc_attr( $q['key'] ); ?>" rows="3" maxlength="2000"></textarea>
					<?php endif; ?>
					<?php if ( ! empty( $q['skip'] ) && empty( $q['required'] ) ) : ?>
						<label class="clsv-skip"><input type="checkbox" class="clsv-skip-input" value="1"><span class="clsv-box">
							<?php foreach ( clsv_skip_labels() as $code => $text ) : ?>
								<span class="clsv-t" lang="<?php echo esc_attr( $code ); ?>" data-l="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $text ); ?></span>
							<?php endforeach; ?>
						</span></label>
					<?php endif; ?>
				</fieldset>
				<?php endforeach; ?>
				</div>
			<?php endforeach; ?>

			<?php if ( $ts['sitekey'] ) : ?>
				<?php // Il riquadro di Cloudflare compare solo se serve un'azione dello studente. ?>
				<div class="cf-turnstile clsv-turnstile" data-sitekey="<?php echo esc_attr( $ts['sitekey'] ); ?>" data-action="clsv-submit" data-language="auto" data-appearance="interaction-only"></div>
			<?php endif; ?>
			<div class="clsv-nav">
				<p class="clsv-msg" role="alert" hidden></p>
				<button type="button" class="clsv-prev" hidden></button>
				<button type="button" class="clsv-next" hidden></button>
				<button type="submit" class="clsv-submit"></button>
			</div>
		</form>
		<p class="clsv-done" hidden></p>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * La pagina con il questionario non va indicizzata.
 */
function clsv_page_has_survey() {
	if ( ! is_singular() ) {
		return false;
	}
	$post = get_post();
	if ( ! $post ) {
		return false;
	}
	if ( false !== strpos( (string) $post->post_content, '[clidante_survey' ) ) {
		return true;
	}
	$elementor = get_post_meta( $post->ID, '_elementor_data', true );
	return is_string( $elementor ) && false !== strpos( $elementor, 'clidante_survey' );
}

add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( clsv_page_has_survey() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
			unset( $robots['max-image-preview'] );
		}
		return $robots;
	}
);

add_filter(
	'wpseo_robots',
	function ( $robots ) {
		return clsv_page_has_survey() ? 'noindex, nofollow' : $robots;
	}
);

add_filter(
	'wpseo_exclude_from_sitemap_by_post_ids',
	function ( $ids ) {
		// La pagina del questionario è noindex: fuori anche dalla sitemap di Yoast,
		// altrimenti Search Console segnala "URL inviato con tag noindex".
		// (Il tipo di contenuto dei questionari è privato e non entra comunque nella sitemap.)
		$page_id = (int) get_option( 'clsv_page_id' );
		if ( $page_id ) {
			$ids   = (array) $ids;
			$ids[] = $page_id;
			// Con WPML la pagina può avere traduzioni: escludo anche quelle.
			$langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
			if ( is_array( $langs ) ) {
				foreach ( array_keys( $langs ) as $code ) {
					$tr = (int) apply_filters( 'wpml_object_id', $page_id, 'page', false, $code );
					if ( $tr ) {
						$ids[] = $tr;
					}
				}
			}
		}
		return array_values( array_unique( array_map( 'intval', (array) $ids ) ) );
	}
);
