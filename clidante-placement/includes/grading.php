<?php
/**
 * Server-side grading, totals and estimated level.
 *
 * Answer statuses: correct, wrong, partial (manual points between 0 and the maximum),
 * pending (long answer to grade by hand), empty (no answer).
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalises a short answer before comparing it with the key.
 *
 * Ignored: upper/lower case, spaces at the ends and doubled, final punctuation,
 * typographic apostrophes (and a space after an apostrophe), é/è.
 * Accents are removed only when $strip_accents is true.
 *
 * @param string $text          Answer or key.
 * @param bool   $strip_accents Also ignore every accent.
 * @return string
 */
function clpt_normalize( $text, $strip_accents = false ) {
	$s = mb_strtolower( trim( (string) $text ), 'UTF-8' );
	$s = str_replace( array( '’', '‘', '`', '´', 'ʼ' ), "'", $s );
	$s = str_replace( 'é', 'è', $s );
	$s = preg_replace( '/\s+/u', ' ', $s );
	$s = preg_replace( "/\s*'\s*/u", "'", $s );
	$s = preg_replace( '/[\s.!?;:,…]+$/u', '', $s );
	$s = trim( $s );
	if ( $strip_accents ) {
		$s = remove_accents( $s );
	}
	return $s;
}

/**
 * Grades one answer.
 *
 * @param array $q   Question (with key).
 * @param mixed $raw Answer as sent by the candidate.
 * @return array{answer:?string,status:string,points:float}
 */
function clpt_grade_answer( $q, $raw ) {
	$empty = array(
		'answer' => null,
		'status' => 'empty',
		'points' => 0.0,
	);
	if ( 'choice' === $q['type'] ) {
		if ( ! is_scalar( $raw ) || '' === (string) $raw || ! ctype_digit( (string) $raw ) || (int) $raw >= count( $q['options'] ) ) {
			return $empty;
		}
		$ok = null !== $q['correct'] && (int) $raw === (int) $q['correct'];
		return array(
			'answer' => (string) (int) $raw,
			'status' => $ok ? 'correct' : 'wrong',
			'points' => $ok ? (float) $q['points'] : 0.0,
		);
	}
	if ( ! is_string( $raw ) ) {
		return $empty;
	}
	if ( 'short' === $q['type'] ) {
		$answer = mb_substr( trim( sanitize_text_field( $raw ) ), 0, 200 );
		if ( '' === $answer ) {
			return $empty;
		}
		return clpt_grade_short( $q, $answer );
	}
	$answer = mb_substr( trim( sanitize_textarea_field( $raw ) ), 0, 3000 );
	if ( '' === $answer ) {
		return $empty;
	}
	return array(
		'answer' => $answer,
		'status' => 'pending',
		'points' => 0.0,
	);
}

/**
 * Grades a short answer already cleaned.
 *
 * @param array  $q      Question.
 * @param string $answer Answer.
 * @return array{answer:string,status:string,points:float}
 */
function clpt_grade_short( $q, $answer ) {
	$strip = ! empty( $q['no_accent'] );
	$given = clpt_normalize( $answer, $strip );
	$ok    = false;
	foreach ( (array) $q['accepted'] as $acc ) {
		if ( '' !== $given && clpt_normalize( $acc, $strip ) === $given ) {
			$ok = true;
			break;
		}
	}
	return array(
		'answer' => $answer,
		'status' => $ok ? 'correct' : 'wrong',
		'points' => $ok ? (float) $q['points'] : 0.0,
	);
}

/**
 * Regrades a stored answer with the current key (choice and short only).
 *
 * @param array       $q      Question.
 * @param string|null $answer Stored answer.
 * @return array{answer:?string,status:string,points:float}
 */
function clpt_regrade_stored( $q, $answer ) {
	if ( null === $answer || '' === $answer ) {
		return array(
			'answer' => null,
			'status' => 'empty',
			'points' => 0.0,
		);
	}
	if ( 'short' === $q['type'] ) {
		return clpt_grade_short( $q, $answer );
	}
	return clpt_grade_answer( $q, $answer );
}

/**
 * Estimated level of a score.
 *
 * @param float $total      Points.
 * @param float $max        Maximum points.
 * @param array $thresholds Rows {min: percentage, level}, ascending.
 * @return string
 */
function clpt_level_for( $total, $max, $thresholds ) {
	$pct   = $max > 0 ? round( (float) $total / (float) $max * 100, 2 ) : 0;
	$level = '';
	foreach ( (array) $thresholds as $row ) {
		if ( $pct >= (float) $row['min'] ) {
			$level = (string) $row['level'];
		}
	}
	return $level;
}

/**
 * Recomputes the totals and the estimated level of an attempt from its answers.
 * The assigned level is never touched.
 *
 * @param int $attempt_id Attempt.
 */
function clpt_recompute_attempt( $attempt_id ) {
	global $wpdb;
	$t       = clpt_tables();
	$attempt = $wpdb->get_row( $wpdb->prepare( "SELECT id, test_id, max_points FROM {$t['attempts']} WHERE id = %d", $attempt_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( ! $attempt ) {
		return;
	}
	// Only the questions the test still has: rows of deleted questions stay stored but do not count.
	$keys   = array_flip( wp_list_pluck( clpt_sanitize_questions( clpt_get_questions( (int) $attempt['test_id'] ) ), 'key' ) );
	$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT question_key, points, manual FROM {$t['answers']} WHERE attempt_id = %d", $attempt_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$auto   = 0.0;
	$manual = 0.0;
	foreach ( $rows as $r ) {
		if ( ! isset( $keys[ $r['question_key'] ] ) ) {
			continue;
		}
		if ( (int) $r['manual'] ) {
			$manual += (float) $r['points'];
		} else {
			$auto += (float) $r['points'];
		}
	}
	$total    = $auto + $manual;
	$settings = clpt_get_settings( (int) $attempt['test_id'] );
	$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$t['attempts'],
		array(
			'auto_points'     => $auto,
			'manual_points'   => $manual,
			'total'           => $total,
			'level_estimated' => clpt_level_for( $total, (float) $attempt['max_points'], $settings['thresholds'] ),
		),
		array( 'id' => (int) $attempt_id ),
		array( '%f', '%f', '%f', '%s' ),
		array( '%d' )
	);
}

/**
 * Applies the current key of the test to every attempt: answers graded by hand stay as they are,
 * the estimated level is recomputed, the assigned level is never touched.
 *
 * @param int $test_id Test.
 * @return int Number of attempts regraded.
 */
function clpt_regrade_test( $test_id ) {
	global $wpdb;
	$t         = clpt_tables();
	$questions = clpt_sanitize_questions( clpt_get_questions( $test_id ) );
	$by_key    = array();
	foreach ( $questions as $q ) {
		$by_key[ $q['key'] ] = $q;
	}
	$max  = clpt_max_points( $questions );
	$hash = clpt_questions_hash( $questions );
	$ids  = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t['attempts']} WHERE test_id = %d", $test_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( $ids as $attempt_id ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, question_key, answer, status, points FROM {$t['answers']} WHERE attempt_id = %d AND manual = 0", $attempt_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $rows as $row ) {
			if ( ! isset( $by_key[ $row['question_key'] ] ) || 'long' === $by_key[ $row['question_key'] ]['type'] ) {
				continue;
			}
			$g = clpt_regrade_stored( $by_key[ $row['question_key'] ], $row['answer'] );
			if ( $g['status'] !== $row['status'] || (float) $g['points'] !== (float) $row['points'] ) {
				$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$t['answers'],
					array(
						'status' => $g['status'],
						'points' => $g['points'],
					),
					array( 'id' => (int) $row['id'] ),
					array( '%s', '%f' ),
					array( '%d' )
				);
			}
		}
		$wpdb->update( $t['attempts'], array( 'max_points' => $max, 'qhash' => $hash ), array( 'id' => (int) $attempt_id ), array( '%f', '%s' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clpt_recompute_attempt( (int) $attempt_id );
	}
	return count( $ids );
}

/**
 * Short stamp of the questions as the page showed them: changes when questions, options or keys change.
 * Salted, so the page does not carry a plain hash of the key.
 *
 * @param array $questions Sanitized questions.
 * @return string
 */
function clpt_form_version( $questions ) {
	$texts = array();
	foreach ( $questions as $q ) {
		$texts[] = array( $q['key'], $q['type'], $q['options'] );
	}
	return substr( hash_hmac( 'sha256', clpt_questions_hash( $questions ) . wp_json_encode( $texts ), wp_salt( 'nonce' ) ), 0, 12 );
}

/**
 * Saves a graded attempt.
 *
 * @param int   $test_id   Test.
 * @param array $candidate name, email, studies, lang, notice_version, is_test.
 * @param array $answers   Question key => raw answer.
 * @return int|WP_Error Attempt id.
 */
function clpt_save_attempt( $test_id, $candidate, $answers ) {
	global $wpdb;
	$t         = clpt_tables();
	$questions = clpt_sanitize_questions( clpt_get_questions( $test_id ) );
	$now       = current_time( 'mysql', true );
	$ok        = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$t['attempts'],
		array(
			'test_id'        => (int) $test_id,
			'created_at'     => $now,
			'lang'           => $candidate['lang'],
			'name'           => $candidate['name'],
			'email'          => $candidate['email'],
			'studies'        => $candidate['studies'],
			'notice_version' => $candidate['notice_version'],
			'consent_at'     => $now,
			'max_points'     => clpt_max_points( $questions ),
			'status'         => 'da_correggere',
			'is_test'        => empty( $candidate['is_test'] ) ? 0 : 1,
			'qhash'          => clpt_questions_hash( $questions ),
			'note'           => isset( $candidate['note'] ) ? (string) $candidate['note'] : '',
		),
		array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%s', '%d', '%s', '%s' )
	);
	if ( ! $ok ) {
		return new WP_Error( 'clpt_db', __( 'Errore nel salvataggio.', 'clidante-placement' ), array( 'status' => 500 ) );
	}
	$attempt_id = (int) $wpdb->insert_id;

	$values = array();
	foreach ( $questions as $q ) {
		$g        = clpt_grade_answer( $q, isset( $answers[ $q['key'] ] ) ? $answers[ $q['key'] ] : null );
		$values[] = $wpdb->prepare( '(%d, %s, %s, %s, %f, 0)', $attempt_id, $q['key'], $g['answer'], $g['status'], $g['points'] );
	}
	if ( $values ) {
		// One insert for all the answers; NULL answers are stored as empty strings by prepare and fixed below.
		$done = $wpdb->query( "INSERT INTO {$t['answers']} (attempt_id, question_key, answer, status, points, manual) VALUES " . implode( ', ', $values ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- every row is prepared above.
		if ( false === $done ) {
			$wpdb->delete( $t['attempts'], array( 'id' => $attempt_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return new WP_Error( 'clpt_db', __( 'Errore nel salvataggio.', 'clidante-placement' ), array( 'status' => 500 ) );
		}
		$wpdb->query( $wpdb->prepare( "UPDATE {$t['answers']} SET answer = NULL WHERE attempt_id = %d AND status = 'empty'", $attempt_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
	clpt_recompute_attempt( $attempt_id );
	return $attempt_id;
}
