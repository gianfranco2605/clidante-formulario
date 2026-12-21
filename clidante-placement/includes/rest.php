<?php
/**
 * Public endpoint of the candidate page: submit.
 *
 * The response never contains keys or points, unless the test is set to show
 * the score or the estimated level at the end.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'clidante-placement/v1',
			'/submit',
			array(
				'methods'             => 'POST',
				'callback'            => 'clpt_rest_submit',
				'permission_callback' => '__return_true',
			)
		);
	}
);

/**
 * Submit limit: only a salted hash with a one-hour expiry, never the IP address itself.
 *
 * @return bool True when the limit is reached.
 */
function clpt_rate_limited() {
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ua    = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$key   = 'clpt_rl_' . substr( hash_hmac( 'sha256', $ip . '|' . $ua, wp_salt( 'auth' ) ), 0, 32 );
	$hits  = (int) get_transient( $key );
	$limit = (int) apply_filters( 'clpt_rate_limit', 30 );
	if ( $limit > 0 && $hits >= $limit ) {
		return true;
	}
	set_transient( $key, $hits + 1, HOUR_IN_SECONDS );
	return false;
}

/**
 * Error response.
 *
 * @param string $code    Code for the page script.
 * @param string $message Message.
 * @param int    $status  HTTP status.
 * @return WP_Error
 */
function clpt_rest_error( $code, $message, $status ) {
	return new WP_Error( 'clpt_' . $code, $message, array( 'status' => $status ) );
}

/**
 * Receives a test, grades it and saves the candidate.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function clpt_rest_submit( WP_REST_Request $request ) {
	$p = $request->get_json_params();
	if ( ! is_array( $p ) ) {
		$p = $request->get_body_params();
	}

	// Honeypot: a field people do not see. Bots get a fake success.
	if ( ! empty( $p['website'] ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}
	if ( clpt_rate_limited() ) {
		return clpt_rest_error( 'rate', __( 'Troppi invii, riprova più tardi.', 'clidante-placement' ), 429 );
	}
	if ( ! clpt_turnstile_verify( isset( $p['turnstile'] ) ? $p['turnstile'] : '' ) ) {
		return clpt_rest_error( 'turnstile', __( 'Verifica anti-spam non riuscita, riprova.', 'clidante-placement' ), 403 );
	}

	$test_id = isset( $p['test_id'] ) ? absint( $p['test_id'] ) : 0;
	if ( ! $test_id || 'clpt_test' !== get_post_type( $test_id ) || 'publish' !== get_post_status( $test_id ) ) {
		return clpt_rest_error( 'test', __( 'Test non disponibile.', 'clidante-placement' ), 404 );
	}
	$settings  = clpt_get_settings( $test_id );
	$questions = clpt_sanitize_questions( clpt_get_questions( $test_id ) );
	if ( ! $questions ) {
		return clpt_rest_error( 'test', __( 'Test non disponibile.', 'clidante-placement' ), 404 );
	}

	$lang    = isset( $p['lang'] ) && is_string( $p['lang'] ) && in_array( $p['lang'], $settings['langs'], true ) ? $p['lang'] : $settings['langs'][0];
	$name    = isset( $p['name'] ) && is_string( $p['name'] ) ? mb_substr( trim( sanitize_text_field( $p['name'] ) ), 0, 200 ) : '';
	$email   = isset( $p['email'] ) && is_string( $p['email'] ) ? sanitize_email( $p['email'] ) : '';
	$studies = isset( $p['studies'] ) && is_string( $p['studies'] ) ? mb_substr( trim( sanitize_textarea_field( $p['studies'] ) ), 0, 2000 ) : '';
	$consent = ! empty( $p['consent'] );

	if ( mb_strlen( $name ) < 2 || strlen( $email ) > 200 || ! is_email( $email ) || '' === $studies || ! $consent ) {
		return clpt_rest_error( 'data', __( 'Completa i tuoi dati e la presa visione dell\'informativa.', 'clidante-placement' ), 400 );
	}

	$answers = isset( $p['answers'] ) && is_array( $p['answers'] ) ? $p['answers'] : array();
	// The test changed while the candidate was taking it: saved anyway, with a note for the grader.
	$changed = ! isset( $p['version'] ) || ! is_string( $p['version'] ) || ! hash_equals( clpt_form_version( $questions ), $p['version'] );
	$id      = clpt_save_attempt(
		$test_id,
		array(
			'lang'           => $lang,
			'name'           => $name,
			'email'          => $email,
			'studies'        => $studies,
			'notice_version' => $settings['notice_version'],
			// Test mode: sent with ?prova=1 by someone who manages tests (REST nonce in the page).
			'is_test'        => current_user_can( 'edit_clpt_tests' ),
			'note'           => $changed ? __( 'Le domande del test sono cambiate mentre il candidato lo compilava: controllare le risposte.', 'clidante-placement' ) : '',
		),
		$answers
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}

	$out = array( 'ok' => true );
	// Without Turnstile a result would let a script probe the key one answer at a time.
	if ( 'none' !== $settings['show_result'] && '' !== clpt_turnstile_keys()['secret'] ) {
		global $wpdb;
		$t   = clpt_tables();
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT auto_points, max_points, level_estimated FROM {$t['attempts']} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( 'score' === $settings['show_result'] ) {
			$out['score'] = clpt_half( $row['auto_points'], 100000 );
			$out['max']   = clpt_half( $row['max_points'], 100000 );
		} else {
			$out['level'] = (string) $row['level_estimated'];
		}
	}
	return new WP_REST_Response( $out, 200 );
}
