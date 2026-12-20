<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'clidante-surveys/v1',
			'/submit',
			array(
				'methods'             => 'POST',
				'callback'            => 'clsv_rest_submit',
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			'clidante-surveys/v1',
			'/step',
			array(
				'methods'             => 'POST',
				'callback'            => 'clsv_rest_step',
				'permission_callback' => '__return_true',
			)
		);
	}
);

/**
 * Limite di frequenza: solo un hash (mai l'IP in chiaro) con scadenza di 1 ora.
 * Soglia alta perché in una classe gli studenti condividono la stessa rete
 * e molti telefoni (es. iPhone aggiornati) hanno lo stesso identico user-agent.
 * La protezione principale contro lo spam è Turnstile.
 *
 * @param string $bucket  Contatore separato per tipo di richiesta.
 * @param string $filter  Filtro per cambiare la soglia.
 * @param int    $default Richieste ammesse all'ora.
 */
function clsv_rate_limited( $bucket = 'rl', $filter = 'clsv_rate_limit', $default = 60 ) {
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	$ua    = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
	$key   = 'clsv_' . $bucket . '_' . substr( hash_hmac( 'sha256', $ip . '|' . $ua, wp_salt( 'auth' ) ), 0, 32 );
	$hits  = (int) get_transient( $key );
	$limit = (int) apply_filters( $filter, $default );
	if ( $limit > 0 && $hits >= $limit ) {
		return true;
	}
	set_transient( $key, $hits + 1, HOUR_IN_SECONDS );
	return false;
}

/**
 * Percorso degli studenti: +1 al contatore del giorno per un passo del modulo.
 * Passi ammessi: "view" (aperto), "start" (prima risposta), "p2"…"pN" (parte raggiunta).
 * Si salvano solo questionario, giorno e passo: nessun dato sulla persona.
 */
function clsv_rest_step( WP_REST_Request $request ) {
	global $wpdb;
	$done = new WP_REST_Response( null, 204 );

	// Dopo un aggiornamento la tabella nasce alla prima apertura della bacheca: fino ad allora non si conta.
	if ( get_option( 'clsv_db_version' ) !== CLSV_DB_VERSION ) {
		return $done;
	}
	if ( clsv_rate_limited( 'tr', 'clsv_track_limit', 300 ) ) {
		return $done;
	}

	$survey_id = (int) $request->get_param( 'survey_id' );
	$survey    = $survey_id ? get_post( $survey_id ) : null;
	if ( ! $survey || 'clsv_survey' !== $survey->post_type || 'publish' !== $survey->post_status ) {
		return $done;
	}

	$event = sanitize_key( (string) $request->get_param( 'event' ) );
	if ( 'view' !== $event && 'start' !== $event ) {
		$parts = count( clsv_survey_steps( clsv_get_questions( $survey_id ) ) );
		if ( ! preg_match( '/^p(\d{1,2})$/', $event, $m ) || (int) $m[1] < 2 || (int) $m[1] > $parts ) {
			return $done;
		}
		$event = 'p' . (int) $m[1];
	}

	$table = $wpdb->prefix . 'clsv_visits';
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"INSERT INTO {$table} (survey_id, day, event, hits) VALUES (%d, %s, %s, 1) ON DUPLICATE KEY UPDATE hits = hits + 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$survey_id,
			current_time( 'Y-m-d' ),
			$event
		)
	);
	return $done;
}

function clsv_rest_submit( WP_REST_Request $request ) {
	global $wpdb;

	$params = $request->get_json_params();
	if ( ! is_array( $params ) ) {
		$params = $request->get_params();
	}

	// Honeypot: un campo che gli umani non vedono.
	if ( ! empty( $params['website'] ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 ); // finto successo ai bot
	}

	if ( clsv_rate_limited() ) {
		return new WP_Error( 'clsv_rate', __( 'Troppi invii, riprova più tardi.', 'clidante-surveys' ), array( 'status' => 429 ) );
	}

	if ( ! clsv_turnstile_verify( isset( $params['turnstile'] ) ? $params['turnstile'] : '' ) ) {
		return new WP_Error( 'clsv_turnstile', __( 'Verifica anti-spam non riuscita, riprova.', 'clidante-surveys' ), array( 'status' => 403 ) );
	}

	$survey_id = isset( $params['survey_id'] ) ? (int) $params['survey_id'] : 0;
	$survey    = $survey_id ? get_post( $survey_id ) : null;
	if ( ! $survey || 'clsv_survey' !== $survey->post_type || 'publish' !== $survey->post_status ) {
		return new WP_Error( 'clsv_survey', __( 'Questionario non disponibile.', 'clidante-surveys' ), array( 'status' => 404 ) );
	}

	$lang = isset( $params['lang'] ) ? sanitize_key( $params['lang'] ) : '';
	if ( ! array_key_exists( $lang, clsv_languages() ) ) {
		$lang = 'it';
	}

	$questions = clsv_get_questions( $survey_id );
	$answers   = isset( $params['answers'] ) && is_array( $params['answers'] ) ? $params['answers'] : array();
	$rows      = array();
	$missing   = array();

	foreach ( $questions as $q ) {
		$key = $q['key'];
		$raw = isset( $answers[ $key ] ) ? $answers[ $key ] : null;
		$num = null;
		$txt = null;

		// «Preferisco non rispondere»: si salva solo il segnaposto, mai un valore.
		if ( '__skip' === $raw && ! empty( $q['skip'] ) && empty( $q['required'] ) ) {
			$rows[] = array( $key, null, '__skip' );
			continue;
		}

		switch ( $q['type'] ) {
			case 'rating':
				$n = is_numeric( $raw ) ? (int) $raw : 0;
				if ( $n >= 1 && $n <= 5 ) {
					$num = $n;
				}
				break;
			case 'yesno':
				if ( 'yes' === $raw || 'no' === $raw ) {
					$txt = $raw;
				}
				break;
			case 'choice':
				$valid = wp_list_pluck( $q['options'], 'value' );
				if ( is_string( $raw ) && in_array( $raw, $valid, true ) ) {
					$txt = $raw;
				}
				break;
			case 'multichoice':
				$valid = wp_list_pluck( $q['options'], 'value' );
				$list  = is_array( $raw ) ? array_values( array_intersect( $valid, array_map( 'strval', $raw ) ) ) : array();
				if ( $list ) {
					$txt = implode( ',', $list );
				}
				break;
			case 'shorttext':
			case 'text':
				if ( is_string( $raw ) ) {
					$max = 'shorttext' === $q['type'] ? 200 : 2000;
					$t   = trim( 'shorttext' === $q['type'] ? sanitize_text_field( wp_unslash( $raw ) ) : sanitize_textarea_field( wp_unslash( $raw ) ) );
					if ( '' !== $t ) {
						$txt = function_exists( 'mb_substr' ) ? mb_substr( $t, 0, $max ) : substr( $t, 0, $max );
					}
				}
				break;
		}

		if ( null === $num && null === $txt ) {
			if ( ! empty( $q['required'] ) ) {
				$missing[] = $key;
			}
			continue;
		}
		$rows[] = array( $key, $num, $txt );
	}

	if ( $missing ) {
		return new WP_Error(
			'clsv_missing',
			__( 'Rispondi a tutte le domande obbligatorie.', 'clidante-surveys' ),
			array(
				'status'  => 400,
				'missing' => $missing,
			)
		);
	}
	if ( ! $rows ) {
		return new WP_Error( 'clsv_empty', __( 'Nessuna risposta ricevuta.', 'clidante-surveys' ), array( 'status' => 400 ) );
	}

	$ok = $wpdb->insert(
		$wpdb->prefix . 'clsv_responses',
		array(
			'survey_id'  => $survey_id,
			'lang'       => $lang,
			'created_at' => current_time( 'mysql', true ),
			// Prova: inviata da chi gestisce i questionari con il link ?prova=1 (richiesta autenticata dal nonce).
			'is_test'    => current_user_can( 'edit_clsv_surveys' ) ? 1 : 0,
		),
		array( '%d', '%s', '%s', '%d' )
	);
	if ( ! $ok ) {
		return new WP_Error( 'clsv_db', __( 'Errore nel salvataggio.', 'clidante-surveys' ), array( 'status' => 500 ) );
	}
	$response_id = (int) $wpdb->insert_id;

	foreach ( $rows as $r ) {
		$wpdb->insert(
			$wpdb->prefix . 'clsv_answers',
			array(
				'response_id'  => $response_id,
				'question_key' => $r[0],
				'value_num'    => $r[1],
				'value_text'   => $r[2],
			),
			array( '%d', '%s', null === $r[1] ? '%s' : '%d', null === $r[2] ? '%s' : '%s' )
		);
	}

	return new WP_REST_Response( array( 'ok' => true ), 200 );
}
