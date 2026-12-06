<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lingue supportate dal questionario (chiave => nome).
 */
function clsv_languages() {
	return array(
		'it' => 'Italiano',
		'en' => 'English',
		'fr' => 'Français',
		'de' => 'Deutsch',
	);
}

/**
 * Tipi di domanda ammessi.
 */
function clsv_question_types() {
	return array( 'rating', 'yesno', 'choice', 'multichoice', 'shorttext', 'text' );
}

/**
 * Scala di valutazione 1-5 con etichette per lingua.
 */
function clsv_rating_scale() {
	return array(
		1 => array( 'it' => 'Insufficiente', 'en' => 'Bad', 'fr' => 'Insuffisant', 'de' => 'Ungenügend' ),
		2 => array( 'it' => 'Sufficiente', 'en' => 'Enough', 'fr' => 'Suffisant', 'de' => 'Ausreichend' ),
		3 => array( 'it' => 'Discreto', 'en' => 'Quite good', 'fr' => 'Assez bien', 'de' => 'Befriedigend' ),
		4 => array( 'it' => 'Buono', 'en' => 'Good', 'fr' => 'Bien', 'de' => 'Gut' ),
		5 => array( 'it' => 'Ottimo', 'en' => 'Very good', 'fr' => 'Très bien', 'de' => 'Sehr gut' ),
	);
}

/**
 * Etichette sì/no per lingua.
 */
function clsv_yesno_labels() {
	return array(
		'yes' => array( 'it' => 'Sì', 'en' => 'Yes', 'fr' => 'Oui', 'de' => 'Ja' ),
		'no'  => array( 'it' => 'No', 'en' => 'No', 'fr' => 'Non', 'de' => 'Nein' ),
	);
}

/**
 * Pulisce un array di testi per lingua: solo lingue note, testo semplice.
 */
function clsv_clean_labels( $labels ) {
	$out = array();
	$labels = is_array( $labels ) ? $labels : array();
	foreach ( array_keys( clsv_languages() ) as $lang ) {
		$out[ $lang ] = isset( $labels[ $lang ] ) ? sanitize_text_field( wp_unslash( (string) $labels[ $lang ] ) ) : '';
	}
	return $out;
}

/**
 * Pulisce l'elenco delle domande ricevuto dal builder.
 * Ogni domanda: key, type, section, required, labels{lang}, options[{value, labels{lang}}].
 */
function clsv_sanitize_questions( $questions ) {
	$clean = array();
	$seen  = array();
	if ( ! is_array( $questions ) ) {
		return $clean;
	}
	foreach ( $questions as $q ) {
		if ( ! is_array( $q ) ) {
			continue;
		}
		$type = isset( $q['type'] ) ? sanitize_key( $q['type'] ) : '';
		if ( ! in_array( $type, clsv_question_types(), true ) ) {
			continue;
		}
		$key = isset( $q['key'] ) ? sanitize_key( $q['key'] ) : '';
		if ( '' === $key || isset( $seen[ $key ] ) ) {
			$key = 'q' . ( count( $clean ) + 1 ) . '_' . wp_generate_password( 4, false, false );
			$key = strtolower( $key );
		}
		$seen[ $key ] = true;

		$item = array(
			'key'      => $key,
			'type'     => $type,
			'section'  => clsv_clean_labels( isset( $q['section'] ) && is_array( $q['section'] ) ? $q['section'] : array() ),
			'required' => ! empty( $q['required'] ),
			'labels'   => clsv_clean_labels( isset( $q['labels'] ) ? $q['labels'] : array() ),
			'options'  => array(),
		);

		if ( 'choice' === $type || 'multichoice' === $type ) {
			$opts = isset( $q['options'] ) && is_array( $q['options'] ) ? $q['options'] : array();
			foreach ( $opts as $i => $opt ) {
				if ( ! is_array( $opt ) ) {
					continue;
				}
				$labels = clsv_clean_labels( isset( $opt['labels'] ) ? $opt['labels'] : array() );
				if ( '' === implode( '', $labels ) ) {
					continue;
				}
				$value = isset( $opt['value'] ) ? sanitize_key( $opt['value'] ) : '';
				if ( '' === $value ) {
					$value = 'o' . ( $i + 1 );
				}
				$item['options'][] = array(
					'value'  => $value,
					'labels' => $labels,
				);
			}
		}
		$clean[] = $item;
	}
	return $clean;
}

/**
 * Domande di un questionario (array già pulito).
 */
function clsv_get_questions( $survey_id ) {
	$raw = get_post_meta( (int) $survey_id, '_clsv_questions', true );
	if ( is_string( $raw ) && '' !== $raw ) {
		$raw = json_decode( $raw, true );
	}
	return is_array( $raw ) ? clsv_sanitize_questions( $raw ) : array();
}

function clsv_save_questions( $survey_id, $questions ) {
	update_post_meta(
		(int) $survey_id,
		'_clsv_questions',
		wp_slash( wp_json_encode( clsv_sanitize_questions( $questions ), JSON_UNESCAPED_UNICODE ) )
	);
}

/**
 * Testo di una domanda nella lingua richiesta, con ripiego su it, en.
 */
function clsv_label( $labels, $lang ) {
	foreach ( array( $lang, 'it', 'en', 'fr', 'de' ) as $l ) {
		if ( ! empty( $labels[ $l ] ) ) {
			return $labels[ $l ];
		}
	}
	return '';
}
