<?php
/**
 * HTML of the candidate page. It receives only texts and options:
 * never a key, never a point value.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fixed interface texts of the candidate page (Italian and English).
 *
 * @return array<string,array{it:string,en:string}>
 */
function clpt_ui_texts() {
	return array(
		'data'        => array(
			'it' => 'I tuoi dati',
			'en' => 'Your details',
		),
		'name'        => array(
			'it' => 'Nome e cognome',
			'en' => 'Full name',
		),
		'email'       => array(
			'it' => 'Email',
			'en' => 'Email',
		),
		'studies'     => array(
			'it' => 'Hai già studiato la grammatica italiana? Dove? Per quanto tempo?',
			'en' => 'Have you already studied Italian grammar? Where? For how long?',
		),
		'policy'      => array(
			'it' => 'Privacy policy',
			'en' => 'Privacy policy',
		),
		'start'       => array(
			'it' => 'Inizia il test',
			'en' => 'Start the test',
		),
		'next'        => array(
			'it' => 'Avanti',
			'en' => 'Next',
		),
		'back'        => array(
			'it' => 'Indietro',
			'en' => 'Back',
		),
		'finish'      => array(
			'it' => 'Ho finito: invia il test',
			'en' => "I'm done: submit the test",
		),
		'send'        => array(
			'it' => 'Invia il test',
			'en' => 'Submit the test',
		),
		'progress'    => array(
			'it' => 'Parte {n} di {t}',
			'en' => 'Part {n} of {t}',
		),
		'confirm'     => array(
			'it' => 'Vuoi inviare il test adesso? Dopo l\'invio non potrai più cambiare le risposte. Le domande senza risposta valgono 0.',
			'en' => 'Do you want to submit the test now? After submitting you cannot change your answers. Unanswered questions count as 0.',
		),
		'missingData' => array(
			'it' => 'Completa i campi segnati e conferma di aver letto l\'informativa.',
			'en' => 'Please fill in the marked fields and confirm you have read the privacy notice.',
		),
		'error'       => array(
			'it' => 'Errore nell\'invio. Le tue risposte sono ancora qui: riprova.',
			'en' => 'Sending failed. Your answers are still here: please try again.',
		),
		'rate'        => array(
			'it' => 'Troppi invii da questa rete. Riprova più tardi.',
			'en' => 'Too many submissions from this network. Please try again later.',
		),
		'wait'        => array(
			'it' => 'Attendi qualche secondo: è in corso la verifica anti-spam.',
			'en' => 'Please wait a few seconds: the anti-spam check is running.',
		),
		'restored'    => array(
			'it' => 'Abbiamo ripreso le risposte che avevi già dato su questo dispositivo.',
			'en' => 'We restored the answers you had already given on this device.',
		),
		'score'       => array(
			'it' => 'Punteggio automatico: {s} su {m}',
			'en' => 'Automatic score: {s} out of {m}',
		),
		'level'       => array(
			'it' => 'Livello stimato: {l}',
			'en' => 'Estimated level: {l}',
		),
	);
}

/**
 * The same text in every interface language, as spans switched by the language buttons.
 *
 * @param array<string,string> $texts Language => text.
 * @param array                $langs Languages of the test.
 * @return string HTML.
 */
function clpt_t( $texts, $langs ) {
	$html = '';
	foreach ( $langs as $code ) {
		$text  = isset( $texts[ $code ] ) && '' !== $texts[ $code ] ? $texts[ $code ] : ( isset( $texts['it'] ) ? $texts['it'] : '' );
		$html .= '<span class="clpt-t" lang="' . esc_attr( $code ) . '" data-l="' . esc_attr( $code ) . '">' . esc_html( $text ) . '</span>';
	}
	return $html;
}

/**
 * Renders the test for the candidate and enqueues its assets.
 *
 * @param int $test_id Published test.
 * @return string HTML.
 */
function clpt_render_test( $test_id ) {
	$questions = clpt_sanitize_questions( clpt_get_questions( $test_id ) );
	if ( ! $questions ) {
		wp_enqueue_style( 'clpt-test', CLPT_URL . 'assets/test.css', array(), CLPT_VERSION );
		return '<div class="clpt"><p class="clpt-none">Test non disponibile. / Test not available.</p></div>';
	}
	$settings  = clpt_get_settings( $test_id );
	$langs     = $settings['langs'];
	$ui        = clpt_ui_texts();
	$parts     = clpt_parts( $questions );
	$test_mode = clpt_is_test_mode();
	$ts        = clpt_turnstile_keys();
	$policy    = '' !== $settings['policy_url'] ? $settings['policy_url'] : (string) get_privacy_policy_url();

	wp_enqueue_style( 'clpt-test', CLPT_URL . 'assets/test.css', array(), CLPT_VERSION );
	wp_enqueue_script( 'clpt-test', CLPT_URL . 'assets/test.js', array(), CLPT_VERSION, true );
	if ( $ts['sitekey'] ) {
		// Same handle and URL as Contact Form 7: the Cloudflare script loads once.
		wp_enqueue_script( 'cloudflare-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, array( 'strategy' => 'async' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}
	$i18n = array();
	foreach ( array( 'next', 'back', 'finish', 'send', 'start', 'progress', 'confirm', 'missingData', 'error', 'rate', 'wait', 'restored', 'score', 'level' ) as $k ) {
		$i18n[ $k ] = $ui[ $k ];
	}
	$i18n['thanks'] = $settings['thanks'];
	wp_localize_script(
		'clpt-test',
		'CLPT',
		array(
			'endpoint' => esc_url_raw( rest_url( 'clidante-placement/v1/submit' ) ),
			'nonce'    => $test_mode ? wp_create_nonce( 'wp_rest' ) : '',
			'i18n'     => $i18n,
		)
	);

	// For the local copy of the answers and to spot a test changed while the candidate was taking it.
	$version = clpt_form_version( $questions );
	$total   = count( $parts );

	ob_start();
	?>
<div class="clpt" data-test="<?php echo esc_attr( (string) $test_id ); ?>" data-version="<?php echo esc_attr( $version ); ?>" data-lang="<?php echo esc_attr( $langs[0] ); ?>" data-langs="<?php echo esc_attr( implode( ',', $langs ) ); ?>"<?php echo $test_mode ? ' data-test-mode="1"' : ''; ?>>
	<?php if ( $test_mode ) : ?>
		<p class="clpt-testbar">Modalità prova: questo invio è segnato come prova, resta fuori da statistiche ed export e si può eliminare.</p>
	<?php endif; ?>
	<?php if ( count( $langs ) > 1 ) : ?>
		<div class="clpt-langs" role="group" aria-label="Lingua / Language">
			<?php foreach ( $langs as $code ) : ?>
				<button type="button" class="clpt-lang" data-set-lang="<?php echo esc_attr( $code ); ?>" lang="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( clpt_languages()[ $code ] ); ?></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<h1 class="clpt-title"><?php echo esc_html( get_the_title( $test_id ) ); ?></h1>
	<p class="clpt-intro"><?php echo clpt_t( $settings['intro'], $langs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in clpt_t(). ?></p>
	<p class="clpt-restored" hidden></p>

	<form class="clpt-form" novalidate>
		<div class="clpt-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
		<div class="clpt-progress" hidden>
			<div class="clpt-progress-bar" aria-hidden="true"><?php echo str_repeat( '<i></i>', $total ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></div>
		</div>

		<section class="clpt-step clpt-data" data-step="0" tabindex="-1">
			<h2 class="clpt-part-title"><?php echo clpt_t( $ui['data'], $langs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
			<p class="clpt-field">
				<label for="clpt-name"><?php echo clpt_t( $ui['name'], $langs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="clpt-req" aria-hidden="true">*</span></label>
				<input type="text" id="clpt-name" name="clpt_name" autocomplete="name" maxlength="200" required>
			</p>
			<p class="clpt-field">
				<label for="clpt-email"><?php echo clpt_t( $ui['email'], $langs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="clpt-req" aria-hidden="true">*</span></label>
				<input type="email" id="clpt-email" name="clpt_email" autocomplete="email" maxlength="200" required>
			</p>
			<p class="clpt-field">
				<label for="clpt-studies"><?php echo clpt_t( $ui['studies'], $langs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="clpt-req" aria-hidden="true">*</span></label>
				<textarea id="clpt-studies" name="clpt_studies" rows="3" maxlength="2000" required></textarea>
			</p>
			<div class="clpt-notice">
				<p><?php echo clpt_t( $settings['notice'], $langs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php if ( $policy ) : ?>
					<p><a href="<?php echo esc_url( $policy ); ?>" target="_blank" rel="noopener"><?php echo clpt_t( $ui['policy'], $langs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></p>
				<?php endif; ?>
				<p class="clpt-consent"><label><input type="checkbox" name="clpt_consent" value="1" required> <?php echo clpt_t( $settings['consent_label'], $langs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label></p>
			</div>
		</section>

		<?php
		$n = 0;
		$k = 0;
		foreach ( $parts as $part_questions ) :
			++$k;
			?>
			<section class="clpt-step" data-step="<?php echo (int) $k; ?>" tabindex="-1" hidden>
				<h2 class="clpt-part-title"><?php echo clpt_t( array( 'it' => 'Parte ' . $k . ' di ' . $total, 'en' => 'Part ' . $k . ' of ' . $total ), $langs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
				<?php
				foreach ( $part_questions as $q ) :
					++$n;
					$id = 'clpt-q-' . $q['key'];
					?>
					<fieldset class="clpt-q" data-key="<?php echo esc_attr( $q['key'] ); ?>" data-type="<?php echo esc_attr( $q['type'] ); ?>">
						<legend id="<?php echo esc_attr( $id ); ?>-l"><span class="clpt-num"><?php echo (int) $n; ?></span> <span class="clpt-qtext" lang="it"><?php echo nl2br( esc_html( $q['text'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped before nl2br. ?></span></legend>
						<?php if ( 'choice' === $q['type'] ) : ?>
							<div class="clpt-choices">
								<?php foreach ( $q['options'] as $i => $opt ) : ?>
									<label><input type="radio" name="<?php echo esc_attr( $q['key'] ); ?>" value="<?php echo (int) $i; ?>"> <span lang="it"><?php echo esc_html( $opt ); ?></span></label>
								<?php endforeach; ?>
							</div>
						<?php elseif ( 'short' === $q['type'] ) : ?>
							<input type="text" class="clpt-input" name="<?php echo esc_attr( $q['key'] ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-l" maxlength="200" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" lang="it">
						<?php else : ?>
							<textarea name="<?php echo esc_attr( $q['key'] ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-l" rows="3" maxlength="3000" autocomplete="off" spellcheck="false" lang="it"></textarea>
						<?php endif; ?>
					</fieldset>
				<?php endforeach; ?>
			</section>
		<?php endforeach; ?>

		<?php if ( $ts['sitekey'] ) : ?>
			<div class="cf-turnstile clpt-turnstile" data-sitekey="<?php echo esc_attr( $ts['sitekey'] ); ?>" data-action="clpt-submit" data-language="auto" data-appearance="interaction-only"></div>
		<?php endif; ?>
		<p class="clpt-msg" role="alert" hidden></p>
		<div class="clpt-nav">
			<button type="button" class="clpt-prev" hidden></button>
			<button type="button" class="clpt-next"></button>
			<button type="button" class="clpt-finish" hidden></button>
		</div>
	</form>
	<div class="clpt-done" hidden><p class="clpt-thanks"></p><p class="clpt-result" hidden></p></div>
</div>
	<?php
	return (string) ob_get_clean();
}
