<?php
/**
 * Questions, keys, settings, JSON import and export.
 *
 * A question:
 *   key       stable id (a-z, 0-9, _ and -)
 *   type      choice | short | long
 *   text      question text (Italian: it is the test itself)
 *   options   choice: the options shown to the candidate
 *   correct   choice: index of the right option
 *   accepted  short: accepted answers (variants)
 *   points    points, in half points
 *   part      page of the candidate form (1, 2, …)
 *   band      band of the profile (A1 … C2)
 *   no_accent short: also accept the answer without accents
 *
 * Keys and points stay in the post meta and never reach the candidate page.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Question types and their labels.
 *
 * @return array<string,string>
 */
function clpt_question_types() {
	return array(
		'choice' => __( 'Scelta singola', 'clidante-placement' ),
		'short'  => __( 'Risposta breve', 'clidante-placement' ),
		'long'   => __( 'Risposta lunga (correzione a mano)', 'clidante-placement' ),
	);
}

/**
 * Interface languages of the candidate page.
 *
 * @return array<string,string>
 */
function clpt_languages() {
	return array(
		'it' => 'Italiano',
		'en' => 'English',
	);
}

/**
 * Default settings of a test.
 *
 * @return array
 */
function clpt_default_settings() {
	return array(
		'langs'            => array( 'it', 'en' ),
		'intro'            => array(
			'it' => 'Completa il test fino a dove riesci ad arrivare: non è obbligatorio rispondere a tutte le domande. Le domande sono in italiano.',
			'en' => 'Complete the test as far as you can: you do not have to answer every question. The questions are in Italian.',
		),
		'notice'           => array(
			'it' => 'I dati che inserisci (nome, email, studi precedenti e risposte al test) sono usati dalla scuola solo per valutare il tuo livello di italiano e per contattarti. Non sono comunicati a terzi e vengono cancellati dopo un periodo limitato. Puoi chiedere in qualsiasi momento di vederli o di cancellarli scrivendo alla scuola.',
			'en' => 'The data you enter (name, email, previous studies and test answers) are used by the school only to assess your level of Italian and to contact you. They are not shared with third parties and are deleted after a limited period. You can ask at any time to see or delete them by writing to the school.',
		),
		'consent_label'    => array(
			'it' => "Ho letto l'informativa sul trattamento dei dati.",
			'en' => 'I have read the privacy notice.',
		),
		'notice_version'   => '1',
		'policy_url'       => '',
		'thanks'           => array(
			'it' => 'Grazie! La scuola ti contatterà.',
			'en' => 'Thank you! The school will contact you.',
		),
		'show_result'      => 'none',
		// Estimated level: minimum percentage of the maximum score (with 100 points, percentage = points).
		'thresholds'       => array(
			array(
				'min'   => 0,
				'level' => 'A1',
			),
			array(
				'min'   => 20,
				'level' => 'A2',
			),
			array(
				'min'   => 35,
				'level' => 'B1',
			),
			array(
				'min'   => 55,
				'level' => 'B2',
			),
			array(
				'min'   => 70,
				'level' => 'C1',
			),
			array(
				'min'   => 85,
				'level' => 'C2',
			),
		),
		'levels'           => array( 'A1', 'A2', 'B1', 'B2', 'C1', 'C2' ),
		'retention_months' => 12,
	);
}

/**
 * Number as stored and exported: rounded to half points, integer when whole.
 *
 * @param mixed $value Number.
 * @param float $max   Upper limit.
 * @return int|float
 */
function clpt_half( $value, $max = 1000 ) {
	$n = is_numeric( $value ) ? (float) $value : 0.0;
	$n = max( 0.0, min( (float) $max, round( $n * 2 ) / 2 ) );
	return floor( $n ) === $n ? (int) $n : $n;
}

/**
 * Plain text of one line (kept as typed: accents, apostrophes, «»).
 *
 * @param mixed $value Text.
 * @param int   $max   Maximum length.
 * @return string
 */
function clpt_clean_line( $value, $max = 300 ) {
	$value = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	return trim( mb_substr( $value, 0, $max ) );
}

/**
 * Plain text with line breaks.
 *
 * @param mixed $value Text.
 * @param int   $max   Maximum length.
 * @return string
 */
function clpt_clean_text( $value, $max = 3000 ) {
	$value = is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
	return trim( mb_substr( $value, 0, $max ) );
}

/**
 * Validates a list of questions. Unknown fields are dropped, every field is cleaned.
 *
 * @param mixed $list Questions (array of arrays).
 * @param array $warnings Filled with readable problems (question number and problem).
 * @return array
 */
function clpt_sanitize_questions( $list, &$warnings = array() ) {
	$out  = array();
	$keys = array();
	if ( ! is_array( $list ) ) {
		return $out;
	}
	$types = clpt_question_types();
	$n     = 0;
	foreach ( $list as $q ) {
		if ( ! is_array( $q ) ) {
			continue;
		}
		++$n;
		$type = isset( $q['type'] ) && is_string( $q['type'] ) && isset( $types[ $q['type'] ] ) ? $q['type'] : 'choice';
		$key  = isset( $q['key'] ) && is_string( $q['key'] ) ? strtolower( preg_replace( '/[^A-Za-z0-9_-]/', '', $q['key'] ) ) : '';
		$key  = substr( $key, 0, 64 );
		if ( '' === $key || isset( $keys[ $key ] ) ) {
			$i = $n;
			do {
				$key = 'q' . $i;
				++$i;
			} while ( isset( $keys[ $key ] ) );
		}
		$keys[ $key ] = true;

		$item = array(
			'key'       => $key,
			'type'      => $type,
			'text'      => clpt_clean_text( isset( $q['text'] ) ? $q['text'] : '', 2000 ),
			'options'   => array(),
			'correct'   => null,
			'accepted'  => array(),
			'points'    => clpt_half( isset( $q['points'] ) ? $q['points'] : 1, 100 ),
			'part'      => max( 1, min( 50, isset( $q['part'] ) ? (int) $q['part'] : 1 ) ),
			'band'      => clpt_clean_line( isset( $q['band'] ) ? $q['band'] : '', 20 ),
			'no_accent' => ! empty( $q['no_accent'] ) && 'short' === $type,
		);

		if ( 'choice' === $type ) {
			$opts = array();
			foreach ( isset( $q['options'] ) && is_array( $q['options'] ) ? $q['options'] : array() as $o ) {
				$o = clpt_clean_line( $o, 300 );
				if ( '' !== $o ) {
					$opts[] = $o;
				}
			}
			$item['options'] = array_slice( $opts, 0, 12 );
			$correct         = isset( $q['correct'] ) && is_numeric( $q['correct'] ) ? (int) $q['correct'] : -1;
			if ( $correct >= 0 && $correct < count( $item['options'] ) ) {
				$item['correct'] = $correct;
			} else {
				/* translators: %d: question number */
				$warnings[] = sprintf( __( 'Domanda %d: manca la risposta giusta.', 'clidante-placement' ), $n );
			}
			if ( count( $item['options'] ) < 2 ) {
				/* translators: %d: question number */
				$warnings[] = sprintf( __( 'Domanda %d: servono almeno due opzioni.', 'clidante-placement' ), $n );
			}
		} elseif ( 'short' === $type ) {
			$acc = array();
			foreach ( isset( $q['accepted'] ) && is_array( $q['accepted'] ) ? $q['accepted'] : array() as $a ) {
				$a = clpt_clean_line( $a, 200 );
				if ( '' !== $a && ! in_array( $a, $acc, true ) ) {
					$acc[] = $a;
				}
			}
			$item['accepted'] = array_slice( $acc, 0, 50 );
			if ( ! $item['accepted'] ) {
				/* translators: %d: question number */
				$warnings[] = sprintf( __( 'Domanda %d: manca la risposta accettata.', 'clidante-placement' ), $n );
			}
		}
		if ( '' === $item['text'] ) {
			/* translators: %d: question number */
			$warnings[] = sprintf( __( 'Domanda %d: manca il testo.', 'clidante-placement' ), $n );
		}
		$out[] = $item;
	}
	return $out;
}

/**
 * Validates the settings of a test, on top of the defaults.
 *
 * @param mixed $in Settings.
 * @return array
 */
function clpt_sanitize_settings( $in ) {
	$def = clpt_default_settings();
	$in  = is_array( $in ) ? $in : array();
	$out = $def;

	if ( isset( $in['langs'] ) && is_array( $in['langs'] ) ) {
		$langs         = array_values( array_intersect( array_keys( clpt_languages() ), array_filter( $in['langs'], 'is_string' ) ) );
		$out['langs']  = $langs ? $langs : $def['langs'];
	}
	foreach ( array( 'intro', 'notice', 'consent_label', 'thanks' ) as $field ) {
		foreach ( array_keys( clpt_languages() ) as $code ) {
			if ( isset( $in[ $field ][ $code ] ) ) {
				$out[ $field ][ $code ] = 'consent_label' === $field ? clpt_clean_line( $in[ $field ][ $code ], 300 ) : clpt_clean_text( $in[ $field ][ $code ], 3000 );
			}
		}
	}
	if ( isset( $in['notice_version'] ) ) {
		$v                     = clpt_clean_line( $in['notice_version'], 20 );
		$out['notice_version'] = '' !== $v ? $v : $def['notice_version'];
	}
	if ( isset( $in['policy_url'] ) ) {
		$out['policy_url'] = esc_url_raw( (string) $in['policy_url'], array( 'http', 'https' ) );
	}
	if ( isset( $in['show_result'] ) && in_array( $in['show_result'], array( 'none', 'score', 'level' ), true ) ) {
		$out['show_result'] = $in['show_result'];
	}
	if ( isset( $in['thresholds'] ) && is_array( $in['thresholds'] ) ) {
		$rows = array();
		foreach ( $in['thresholds'] as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['min'], $row['level'] ) ) {
				continue;
			}
			$level = clpt_clean_line( $row['level'], 10 );
			if ( '' === $level ) {
				continue;
			}
			$rows[] = array(
				'min'   => clpt_half( $row['min'], 100 ),
				'level' => $level,
			);
		}
		usort(
			$rows,
			function ( $a, $b ) {
				return $a['min'] <=> $b['min'];
			}
		);
		if ( $rows ) {
			$out['thresholds'] = $rows;
		}
	}
	if ( isset( $in['levels'] ) && is_array( $in['levels'] ) ) {
		$levels = array();
		foreach ( $in['levels'] as $l ) {
			$l = clpt_clean_line( $l, 10 );
			if ( '' !== $l && ! in_array( $l, $levels, true ) ) {
				$levels[] = $l;
			}
		}
		if ( $levels ) {
			$out['levels'] = array_slice( $levels, 0, 30 );
		}
	}
	if ( isset( $in['retention_months'] ) ) {
		$out['retention_months'] = max( 0, min( 120, (int) $in['retention_months'] ) );
	}
	return $out;
}

/**
 * Questions of a test.
 *
 * @param int $test_id Test.
 * @return array
 */
function clpt_get_questions( $test_id ) {
	$raw  = get_post_meta( (int) $test_id, '_clpt_questions', true );
	$list = is_string( $raw ) && '' !== $raw ? json_decode( $raw, true ) : array();
	return is_array( $list ) ? $list : array();
}

/**
 * Saves the questions of a test (already validated).
 *
 * @param int   $test_id   Test.
 * @param array $questions Questions.
 */
function clpt_save_questions( $test_id, $questions ) {
	update_post_meta( (int) $test_id, '_clpt_questions', wp_slash( wp_json_encode( array_values( $questions ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
}

/**
 * Settings of a test, with defaults.
 *
 * @param int $test_id Test.
 * @return array
 */
function clpt_get_settings( $test_id ) {
	$saved = get_post_meta( (int) $test_id, '_clpt_settings', true );
	return clpt_sanitize_settings( is_array( $saved ) ? $saved : array() );
}

/**
 * Saves the settings of a test.
 *
 * @param int   $test_id  Test.
 * @param array $settings Settings.
 * @param bool  $history  Track the notice versions (off for a test just imported).
 */
function clpt_save_settings( $test_id, $settings, $history = true ) {
	$new = clpt_sanitize_settings( $settings );
	if ( $history && function_exists( 'clpt_version_notice' ) ) {
		$new = clpt_version_notice( clpt_get_settings( $test_id ), $new, (int) $test_id );
	}
	update_post_meta( (int) $test_id, '_clpt_settings', wp_slash( $new ) );
}

/**
 * Maximum score of a list of questions.
 *
 * @param array $questions Questions.
 * @return int|float
 */
function clpt_max_points( $questions ) {
	$sum = 0;
	foreach ( $questions as $q ) {
		$sum += (float) $q['points'];
	}
	return clpt_half( $sum, 100000 );
}

/**
 * Fingerprint of the grading key: changes when a key, a type or the points change.
 *
 * @param array $questions Questions.
 * @return string
 */
function clpt_questions_hash( $questions ) {
	$parts = array();
	foreach ( $questions as $q ) {
		$parts[] = array( $q['key'], $q['type'], $q['correct'], $q['accepted'], $q['points'], $q['no_accent'] );
	}
	return md5( (string) wp_json_encode( $parts ) );
}

/**
 * Export document of a test (questions, keys and settings, no link code).
 *
 * @param int $test_id Test.
 * @return array
 */
function clpt_export_data( $test_id ) {
	return array(
		'format'    => 'clidante-placement',
		'version'   => 1,
		'title'     => (string) get_post_field( 'post_title', $test_id, 'raw' ),
		'settings'  => clpt_get_settings( $test_id ),
		'questions' => clpt_sanitize_questions( clpt_get_questions( $test_id ) ),
	);
}

/**
 * JSON text of an export document.
 *
 * @param array $data Export document.
 * @return string
 */
function clpt_export_json( $data ) {
	return wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n";
}

/**
 * Reads an import document.
 *
 * @param string $json JSON text.
 * @return array|WP_Error {title, settings, questions, warnings}
 */
function clpt_parse_import( $json ) {
	$data = json_decode( (string) $json, true );
	if ( ! is_array( $data ) || ! isset( $data['format'] ) || 'clidante-placement' !== $data['format'] || ! isset( $data['questions'] ) || ! is_array( $data['questions'] ) ) {
		return new WP_Error( 'clpt_import', __( 'Il file non è un test di livello valido (JSON di Clidante Test di livello).', 'clidante-placement' ) );
	}
	$warnings  = array();
	$questions = clpt_sanitize_questions( $data['questions'], $warnings );
	if ( ! $questions ) {
		return new WP_Error( 'clpt_import', __( 'Il file non contiene domande.', 'clidante-placement' ) );
	}
	return array(
		'title'     => isset( $data['title'] ) ? clpt_clean_line( $data['title'], 200 ) : '',
		'settings'  => clpt_sanitize_settings( isset( $data['settings'] ) ? $data['settings'] : array() ),
		'questions' => $questions,
		'warnings'  => $warnings,
	);
}

/**
 * Creates a draft test from an import document.
 *
 * @param string $json JSON text.
 * @return int|WP_Error New test id.
 */
function clpt_import_test( $json ) {
	$data = clpt_parse_import( $json );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	$id = wp_insert_post(
		array(
			'post_type'   => 'clpt_test',
			'post_status' => 'draft',
			'post_title'  => wp_slash( '' !== $data['title'] ? $data['title'] : __( 'Test importato', 'clidante-placement' ) ),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	clpt_save_questions( $id, $data['questions'] );
	clpt_save_settings( $id, $data['settings'], false );
	if ( $data['warnings'] && get_current_user_id() ) {
		set_transient( 'clpt_warn_' . get_current_user_id(), array_slice( $data['warnings'], 0, 20 ), 60 );
	}
	return (int) $id;
}

/**
 * Creates the fake 5-question example test (draft).
 *
 * @return int|WP_Error
 */
function clpt_create_example_test() {
	$file = CLPT_DIR . 'examples/esempio-test.json';
	if ( ! is_readable( $file ) ) {
		return new WP_Error( 'clpt_example', __( 'File di esempio non trovato.', 'clidante-placement' ) );
	}
	return clpt_import_test( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
}

/**
 * Parts of the candidate form: questions grouped by part number, in order.
 *
 * @param array $questions Questions.
 * @return array<int,array> Part number => questions.
 */
function clpt_parts( $questions ) {
	$parts = array();
	foreach ( $questions as $q ) {
		$parts[ (int) $q['part'] ][] = $q;
	}
	ksort( $parts );
	return $parts;
}
