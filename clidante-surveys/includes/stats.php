<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		$GLOBALS['clsv_stats_hook'] = add_submenu_page(
			'edit.php?post_type=clsv_survey',
			__( 'Statistiche', 'clidante-surveys' ),
			__( 'Statistiche', 'clidante-surveys' ),
			'clsv_view_stats',
			'clsv-stats',
			'clsv_stats_page'
		);
	}
);

/**
 * Filtri letti dalla richiesta: questionario, periodo, lingua.
 */
function clsv_stats_filters() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- sola lettura
	$f = array(
		'survey' => isset( $_GET['survey'] ) ? (int) $_GET['survey'] : 0,
		'from'   => isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '',
		'to'     => isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '',
		'lang'   => isset( $_GET['lang'] ) ? sanitize_key( $_GET['lang'] ) : '',
	);
	// phpcs:enable
	foreach ( array( 'from', 'to' ) as $k ) {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f[ $k ] ) ) {
			$f[ $k ] = '';
		}
	}
	if ( ! array_key_exists( $f['lang'], clsv_languages() ) ) {
		$f['lang'] = '';
	}
	return $f;
}

/**
 * Condizione SQL sulle risposte (alias r) per i filtri dati.
 */
function clsv_stats_where( $f ) {
	global $wpdb;
	$sql = $wpdb->prepare( 'r.survey_id = %d', $f['survey'] );
	if ( $f['from'] ) {
		$sql .= $wpdb->prepare( ' AND r.created_at >= %s', get_gmt_from_date( $f['from'] . ' 00:00:00' ) );
	}
	if ( $f['to'] ) {
		$sql .= $wpdb->prepare( ' AND r.created_at <= %s', get_gmt_from_date( $f['to'] . ' 23:59:59' ) );
	}
	if ( $f['lang'] ) {
		$sql .= $wpdb->prepare( ' AND r.lang = %s', $f['lang'] );
	}
	return $sql;
}

/**
 * Calcola le statistiche per domanda.
 */
function clsv_compute_stats( $f ) {
	global $wpdb;
	$r     = $wpdb->prefix . 'clsv_responses';
	$a     = $wpdb->prefix . 'clsv_answers';
	$where = clsv_stats_where( $f );

	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$r} r WHERE {$where}" ); // phpcs:ignore -- $where preparato

	$rows = $wpdb->get_results( // phpcs:ignore
		"SELECT a.question_key, a.value_num, a.value_text, r.created_at
		 FROM {$a} a INNER JOIN {$r} r ON r.id = a.response_id
		 WHERE {$where}
		 ORDER BY r.created_at DESC",
		ARRAY_A
	);

	$stats = array();
	foreach ( $rows as $row ) {
		$k = $row['question_key'];
		if ( ! isset( $stats[ $k ] ) ) {
			$stats[ $k ] = array( 'n' => 0, 'sum' => 0, 'dist' => array(), 'texts' => array() );
		}
		$s = &$stats[ $k ];
		$s['n']++;
		if ( null !== $row['value_num'] ) {
			$v           = (int) $row['value_num'];
			$s['sum']   += $v;
			$s['dist'][ $v ] = isset( $s['dist'][ $v ] ) ? $s['dist'][ $v ] + 1 : 1;
		} elseif ( null !== $row['value_text'] ) {
			$s['texts'][] = array( 'text' => $row['value_text'], 'date' => $row['created_at'] );
			foreach ( explode( ',', $row['value_text'] ) as $v ) {
				$s['dist'][ $v ] = isset( $s['dist'][ $v ] ) ? $s['dist'][ $v ] + 1 : 1;
			}
		}
		unset( $s );
	}
	return array( 'total' => $total, 'q' => $stats );
}

function clsv_bar( $label, $count, $base ) {
	$pct = $base ? round( 100 * $count / $base ) : 0;
	return '<div class="clsv-s-row"><span class="clsv-s-lab">' . esc_html( $label ) . '</span>'
		. '<span class="clsv-s-bar"><span style="width:' . (int) $pct . '%"></span></span>'
		. '<span class="clsv-s-num">' . esc_html( number_format_i18n( $count ) . ' (' . $pct . '%)' ) . '</span></div>';
}

function clsv_stats_page() {
	if ( ! current_user_can( 'clsv_view_stats' ) ) {
		wp_die( esc_html__( 'Permesso negato.', 'clidante-surveys' ), 403 );
	}
	$f       = clsv_stats_filters();
	$surveys = get_posts(
		array(
			'post_type'      => 'clsv_survey',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => 200,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	if ( ! $f['survey'] && $surveys ) {
		$f['survey'] = $surveys[0]->ID;
	}
	$scale = clsv_rating_scale();
	$yn    = clsv_yesno_labels();

	echo '<div class="wrap clsv-stats"><h1>' . esc_html__( 'Statistiche questionari', 'clidante-surveys' ) . '</h1>';

	if ( ! $surveys ) {
		echo '<p>' . esc_html__( 'Non ci sono ancora questionari.', 'clidante-surveys' ) . '</p></div>';
		return;
	}

	// Filtri.
	echo '<form method="get" class="clsv-s-filters"><input type="hidden" name="post_type" value="clsv_survey"><input type="hidden" name="page" value="clsv-stats">';
	echo '<label>' . esc_html__( 'Questionario', 'clidante-surveys' ) . ' <select name="survey">';
	foreach ( $surveys as $s ) {
		echo '<option value="' . (int) $s->ID . '"' . selected( $f['survey'], $s->ID, false ) . '>' . esc_html( get_the_title( $s ) ) . '</option>';
	}
	echo '</select></label> ';
	echo '<label>' . esc_html__( 'Dal', 'clidante-surveys' ) . ' <input type="date" name="from" value="' . esc_attr( $f['from'] ) . '"></label> ';
	echo '<label>' . esc_html__( 'Al', 'clidante-surveys' ) . ' <input type="date" name="to" value="' . esc_attr( $f['to'] ) . '"></label> ';
	echo '<label>' . esc_html__( 'Lingua', 'clidante-surveys' ) . ' <select name="lang"><option value="">' . esc_html__( 'Tutte', 'clidante-surveys' ) . '</option>';
	foreach ( clsv_languages() as $code => $name ) {
		echo '<option value="' . esc_attr( $code ) . '"' . selected( $f['lang'], $code, false ) . '>' . esc_html( $name ) . '</option>';
	}
	echo '</select></label> ';
	submit_button( __( 'Filtra', 'clidante-surveys' ), 'secondary', '', false );
	$export = wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'clsv_export',
				'survey' => $f['survey'],
				'from'   => $f['from'],
				'to'     => $f['to'],
				'lang'   => $f['lang'],
			),
			admin_url( 'admin-post.php' )
		),
		'clsv_export'
	);
	echo ' <a class="button button-primary" href="' . esc_url( $export ) . '">' . esc_html__( 'Scarica Excel (CSV)', 'clidante-surveys' ) . '</a>';
	echo ' <button type="button" class="button" onclick="window.print()">' . esc_html__( 'Stampa', 'clidante-surveys' ) . '</button>';
	echo '</form>';

	$questions = clsv_get_questions( $f['survey'] );
	$data      = clsv_compute_stats( $f );

	// Riepilogo.
	$all_sum = 0;
	$all_n   = 0;
	foreach ( $questions as $q ) {
		if ( 'rating' === $q['type'] && isset( $data['q'][ $q['key'] ] ) ) {
			$all_sum += $data['q'][ $q['key'] ]['sum'];
			$all_n   += array_sum( $data['q'][ $q['key'] ]['dist'] );
		}
	}
	echo '<div class="clsv-s-kpis">';
	echo '<div class="clsv-s-kpi"><b>' . esc_html( number_format_i18n( $data['total'] ) ) . '</b><span>' . esc_html__( 'Questionari compilati', 'clidante-surveys' ) . '</span></div>';
	echo '<div class="clsv-s-kpi"><b>' . ( $all_n ? esc_html( number_format_i18n( $all_sum / $all_n, 2 ) ) : '—' ) . '</b><span>' . esc_html__( 'Media di tutte le valutazioni (1-5)', 'clidante-surveys' ) . '</span></div>';
	echo '</div>';

	if ( ! $data['total'] ) {
		echo '<p>' . esc_html__( 'Nessuna risposta per questi filtri.', 'clidante-surveys' ) . '</p></div>';
		return;
	}

	$section = null;
	$num     = 0;
	foreach ( $questions as $q ) {
		$num++;
		if ( $q['section'] !== $section ) {
			$section = $q['section'];
			$title   = clsv_label( $section, 'it' );
			if ( '' !== $title ) {
				echo '<h2 class="clsv-s-section">' . esc_html( $title ) . '</h2>';
			}
		}
		$s = isset( $data['q'][ $q['key'] ] ) ? $data['q'][ $q['key'] ] : array( 'n' => 0, 'sum' => 0, 'dist' => array(), 'texts' => array() );
		echo '<div class="clsv-s-card"><h3>' . esc_html( $num . '. ' . clsv_label( $q['labels'], 'it' ) ) . '</h3>';
		/* translators: %s: numero di risposte */
		echo '<p class="description">' . esc_html( sprintf( _n( '%s risposta', '%s risposte', (int) $s['n'], 'clidante-surveys' ), number_format_i18n( $s['n'] ) ) );

		if ( 'rating' === $q['type'] ) {
			$n = array_sum( $s['dist'] );
			echo ' · <strong>' . esc_html__( 'Media', 'clidante-surveys' ) . ': ' . ( $n ? esc_html( number_format_i18n( $s['sum'] / $n, 2 ) ) : '—' ) . '</strong></p>';
			for ( $v = 5; $v >= 1; $v-- ) {
				echo clsv_bar( $v . ' – ' . $scale[ $v ]['it'], isset( $s['dist'][ $v ] ) ? $s['dist'][ $v ] : 0, $n ); // phpcs:ignore -- già escapato
			}
		} elseif ( 'text' === $q['type'] || 'shorttext' === $q['type'] ) {
			echo '</p>';
			// Risposte brevi (nazionalità, lingua, età…): raggruppate con conteggio.
			$max_len = 0;
			foreach ( $s['texts'] as $t ) {
				$max_len = max( $max_len, function_exists( 'mb_strlen' ) ? mb_strlen( $t['text'] ) : strlen( $t['text'] ) );
			}
			if ( $s['texts'] && ( 'shorttext' === $q['type'] || $max_len <= 40 ) ) {
				$groups = array();
				foreach ( $s['texts'] as $t ) {
					$label = trim( preg_replace( '/\s+/u', ' ', $t['text'] ) );
					$norm  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $label ) : strtolower( $label );
					if ( ! isset( $groups[ $norm ] ) ) {
						$groups[ $norm ] = array( 'label' => $label, 'n' => 0 );
					}
					$groups[ $norm ]['n']++;
				}
				uasort(
					$groups,
					function ( $a, $b ) {
						return $b['n'] - $a['n'];
					}
				);
				$total = count( $s['texts'] );
				foreach ( array_slice( $groups, 0, 15 ) as $g ) {
					echo clsv_bar( $g['label'], $g['n'], $total ); // phpcs:ignore -- già escapato
				}
				if ( count( $groups ) > 15 ) {
					/* translators: %d: numero di altre risposte diverse */
					echo '<p class="description">' . esc_html( sprintf( __( '…e altre %d risposte diverse (vedi export Excel).', 'clidante-surveys' ), count( $groups ) - 15 ) ) . '</p>';
				}
			} elseif ( $s['texts'] ) {
				echo '<ul class="clsv-s-texts">';
				foreach ( array_slice( $s['texts'], 0, 200 ) as $t ) {
					echo '<li><span>' . esc_html( get_date_from_gmt( $t['date'], 'd/m/Y' ) ) . '</span> ' . esc_html( $t['text'] ) . '</li>';
				}
				echo '</ul>';
			}
		} else {
			echo '</p>';
			$opts = array();
			if ( 'yesno' === $q['type'] ) {
				foreach ( $yn as $val => $labels ) {
					$opts[ $val ] = $labels['it'];
				}
			} else {
				foreach ( $q['options'] as $o ) {
					$opts[ $o['value'] ] = clsv_label( $o['labels'], 'it' );
				}
			}
			$base = 'multichoice' === $q['type'] ? $s['n'] : array_sum( $s['dist'] );
			foreach ( $opts as $val => $label ) {
				echo clsv_bar( $label, isset( $s['dist'][ $val ] ) ? $s['dist'][ $val ] : 0, $base ); // phpcs:ignore -- già escapato
			}
		}
		echo '</div>';
	}
	echo '</div>';
}

/**
 * Export CSV (separatore ";" e BOM UTF-8, così Excel italiano lo apre bene).
 */
add_action(
	'admin_post_clsv_export',
	function () {
		if ( ! current_user_can( 'clsv_view_stats' ) ) {
			wp_die( esc_html__( 'Permesso negato.', 'clidante-surveys' ), 403 );
		}
		check_admin_referer( 'clsv_export' );
		global $wpdb;
		$f         = clsv_stats_filters();
		$questions = clsv_get_questions( $f['survey'] );
		$where     = clsv_stats_where( $f );
		$r         = $wpdb->prefix . 'clsv_responses';
		$a         = $wpdb->prefix . 'clsv_answers';

		$responses = $wpdb->get_results( "SELECT r.id, r.lang, r.created_at FROM {$r} r WHERE {$where} ORDER BY r.created_at ASC", ARRAY_A ); // phpcs:ignore
		$answers   = $wpdb->get_results( "SELECT a.response_id, a.question_key, a.value_num, a.value_text FROM {$a} a INNER JOIN {$r} r ON r.id = a.response_id WHERE {$where}", ARRAY_A ); // phpcs:ignore

		$by = array();
		foreach ( $answers as $row ) {
			$by[ $row['response_id'] ][ $row['question_key'] ] = $row;
		}

		$labels = array();
		$yn     = clsv_yesno_labels();
		foreach ( $questions as $q ) {
			$labels[ $q['key'] ] = array();
			foreach ( $q['options'] as $o ) {
				$labels[ $q['key'] ][ $o['value'] ] = clsv_label( $o['labels'], 'it' );
			}
			if ( 'yesno' === $q['type'] ) {
				$labels[ $q['key'] ] = array(
					'yes' => $yn['yes']['it'],
					'no'  => $yn['no']['it'],
				);
			}
		}

		$safe = function ( $v ) {
			$v = (string) $v;
			// Evita che Excel interpreti il testo come formula.
			return ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) ? "'" . $v : $v;
		};

		$name = sanitize_file_name( get_the_title( $f['survey'] ) . '-' . gmdate( 'Y-m-d' ) . '.csv' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );

		$head = array( 'ID', 'Data', 'Lingua' );
		foreach ( $questions as $q ) {
			$head[] = clsv_label( $q['labels'], 'it' );
		}
		fputcsv( $out, array_map( $safe, $head ), ';' );

		foreach ( $responses as $resp ) {
			$line = array( $resp['id'], get_date_from_gmt( $resp['created_at'], 'd/m/Y H:i' ), $resp['lang'] );
			foreach ( $questions as $q ) {
				$row = isset( $by[ $resp['id'] ][ $q['key'] ] ) ? $by[ $resp['id'] ][ $q['key'] ] : null;
				if ( ! $row ) {
					$line[] = '';
				} elseif ( null !== $row['value_num'] ) {
					$line[] = (int) $row['value_num'];
				} elseif ( 'text' === $q['type'] || 'shorttext' === $q['type'] ) {
					$line[] = $row['value_text'];
				} else {
					$parts = array();
					foreach ( explode( ',', (string) $row['value_text'] ) as $v ) {
						$parts[] = isset( $labels[ $q['key'] ][ $v ] ) ? $labels[ $q['key'] ][ $v ] : $v;
					}
					$line[] = implode( ', ', $parts );
				}
			}
			fputcsv( $out, array_map( $safe, $line ), ';' );
		}
		fclose( $out );
		exit;
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( ! empty( $GLOBALS['clsv_stats_hook'] ) && $GLOBALS['clsv_stats_hook'] === $hook ) {
			wp_enqueue_style( 'clsv-stats', CLSV_URL . 'assets/stats.css', array(), CLSV_VERSION );
		}
	}
);
