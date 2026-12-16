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
function clsv_stats_where( $f, $with_tests = false ) {
	global $wpdb;
	// Le risposte di prova (link ?prova=1) non entrano mai nelle statistiche né nell'export.
	$sql = $wpdb->prepare( 'r.survey_id = %d', $f['survey'] );
	if ( ! $with_tests ) {
		$sql .= ' AND r.is_test = 0';
	}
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
			$stats[ $k ] = array( 'n' => 0, 'sum' => 0, 'dist' => array(), 'texts' => array(), 'skipped' => 0 );
		}
		$s = &$stats[ $k ];
		if ( '__skip' === $row['value_text'] ) {
			// «Preferisco non rispondere»: si conta a parte, non entra in medie e percentuali.
			$s['skipped']++;
			unset( $s );
			continue;
		}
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

function clsv_bar( $label, $count, $base, $class = '' ) {
	$pct = $base ? round( 100 * $count / $base ) : 0;
	return '<div class="clsv-s-row' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '"><span class="clsv-s-lab">' . esc_html( $label ) . '</span>'
		. '<span class="clsv-s-bar"><span style="width:' . (int) min( 100, $pct ) . '%"></span></span>'
		. '<span class="clsv-s-num">' . esc_html( number_format_i18n( $count ) . ' (' . $pct . '%)' ) . '</span></div>';
}

/**
 * Percorso degli studenti: quante volte è stato raggiunto ogni passo, nel periodo scelto.
 * Non si filtra per lingua: lo studente può cambiarla a metà, e la lingua non viene salvata.
 * Restituisce array( evento => totale ), es. array( 'view' => 40, 'start' => 35, 'p2' => 30 ).
 */
function clsv_compute_visits( $f ) {
	global $wpdb;
	$t   = $wpdb->prefix . 'clsv_visits';
	$sql = $wpdb->prepare( "SELECT event, SUM(hits) AS n FROM {$t} WHERE survey_id = %d", $f['survey'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( $f['from'] ) {
		$sql .= $wpdb->prepare( ' AND day >= %s', $f['from'] );
	}
	if ( $f['to'] ) {
		$sql .= $wpdb->prepare( ' AND day <= %s', $f['to'] );
	}
	$out = array();
	foreach ( (array) $wpdb->get_results( $sql . ' GROUP BY event', ARRAY_A ) as $row ) { // phpcs:ignore -- preparato sopra
		$out[ $row['event'] ] = (int) $row['n'];
	}
	return $out;
}

/**
 * Riquadro "Percorso degli studenti": da "hanno aperto" a "hanno inviato",
 * con il punto in cui si perdono più studenti.
 */
function clsv_funnel_html( $visits, $sent, $steps, $lang_filter = false ) {
	$views = isset( $visits['view'] ) ? $visits['view'] : 0;
	$html  = '<h2 class="clsv-s-section">' . esc_html__( 'Percorso degli studenti', 'clidante-surveys' ) . '</h2>';
	if ( $lang_filter ) {
		$html .= '<p class="description">' . esc_html__( 'Il percorso mostra sempre tutte le lingue: il filtro «Lingua» vale per le risposte qui sotto.', 'clidante-surveys' ) . '</p>';
	}
	if ( ! $views ) {
		return $html . '<p class="description">' . esc_html__( 'Nessuna visita registrata per questi filtri. I numeri compaiono qui quando gli studenti aprono il link.', 'clidante-surveys' ) . '</p>';
	}

	$rows   = array();
	$rows[] = array( __( 'Hanno aperto il questionario', 'clidante-surveys' ), $views );
	$rows[] = array( __( 'Hanno iniziato a rispondere', 'clidante-surveys' ), isset( $visits['start'] ) ? $visits['start'] : 0 );
	foreach ( $steps as $i => $step ) {
		if ( 0 === $i ) {
			continue;
		}
		$n     = $i + 1;
		$title = clsv_label( $step['section'], 'it' );
		$label = '' !== $title
			/* translators: 1: numero della parte, 2: titolo della sezione */
			? sprintf( __( 'Arrivati alla parte %1$d · %2$s', 'clidante-surveys' ), $n, $title )
			/* translators: %d: numero della parte */
			: sprintf( __( 'Arrivati alla parte %d', 'clidante-surveys' ), $n );
		$rows[] = array( $label, isset( $visits[ 'p' . $n ] ) ? $visits[ 'p' . $n ] : 0 );
	}
	$rows[] = array( __( 'Hanno inviato', 'clidante-surveys' ), $sent );

	// Il calo più grande fra due passi consecutivi.
	$worst = 0;
	$loss  = 0;
	for ( $i = 1, $c = count( $rows ); $i < $c; $i++ ) {
		$d = $rows[ $i - 1 ][1] - $rows[ $i ][1];
		if ( $d > $loss ) {
			$loss  = $d;
			$worst = $i;
		}
	}

	$html .= '<div class="clsv-s-card clsv-s-funnel">';
	foreach ( $rows as $i => $row ) {
		$html .= clsv_bar( $row[0], $row[1], $views, $i === $worst && $loss ? 'is-drop' : '' );
	}
	if ( $loss ) {
		$html .= '<p class="clsv-s-drop">' . esc_html(
			sprintf(
				/* translators: 1: passo, 2: numero di studenti persi */
				_n( 'Il calo più grande è prima di «%1$s»: %2$s studente in meno.', 'Il calo più grande è prima di «%1$s»: %2$s studenti in meno.', $loss, 'clidante-surveys' ),
				$rows[ $worst ][0],
				number_format_i18n( $loss )
			)
		) . '</p>';
	}
	$since  = (string) get_option( 'clsv_visits_since' );
	$html  .= '<p class="description">';
	if ( $since ) {
		/* translators: %s: data */
		$html .= esc_html( sprintf( __( 'Visite contate dal %s.', 'clidante-surveys' ), mysql2date( 'd/m/Y', $since ) ) ) . ' ';
	}
	$html .= esc_html__( 'Conteggi anonimi: il sito sa solo quante volte è stato raggiunto ogni passo, non chi è lo studente. Contano anche le prove fatte prima di mandare il link: per vedere solo gli studenti, scegli le date dal giorno in cui l’hai mandato.', 'clidante-surveys' ) . '</p>';
	return $html . '</div>';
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
	if ( isset( $_GET['purged'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(
			sprintf(
				/* translators: %s: es. "3 questionari compilati" */
				__( 'Eliminati: %s.', 'clidante-surveys' ),
				clsv_count_responses_text( (int) $_GET['purged'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			)
		) . '</p></div>';
	}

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
	// Percorso e completamento: tutte le lingue (vedi clsv_compute_visits()) e solo
	// gli invii arrivati da quando si contano le visite, così i numeri si confrontano.
	$visits = clsv_compute_visits( $f );
	$views  = isset( $visits['view'] ) ? $visits['view'] : 0;
	$since  = (string) get_option( 'clsv_visits_since' );
	$fv     = array_merge( $f, array( 'lang' => '' ) );
	if ( $since && ( '' === $fv['from'] || $fv['from'] < $since ) ) {
		$fv['from'] = $since;
	}
	$sent = $data['total'];
	if ( $fv !== $f ) {
		global $wpdb;
		$sent = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}clsv_responses r WHERE " . clsv_stats_where( $fv ) ); // phpcs:ignore -- preparato in clsv_stats_where()
	}
	echo '<div class="clsv-s-kpis">';
	echo '<div class="clsv-s-kpi"><b>' . esc_html( number_format_i18n( $data['total'] ) ) . '</b><span>' . esc_html__( 'Questionari compilati', 'clidante-surveys' ) . '</span></div>';
	echo '<div class="clsv-s-kpi"><b>' . ( $all_n ? esc_html( number_format_i18n( $all_sum / $all_n, 2 ) ) : '—' ) . '</b><span>' . esc_html__( 'Media di tutte le valutazioni (1-5)', 'clidante-surveys' ) . '</span></div>';
	echo '<div class="clsv-s-kpi"><b>' . ( $views ? esc_html( min( 100, round( 100 * $sent / $views ) ) . '%' ) : '—' ) . '</b><span>' . ( $f['lang'] ? esc_html__( 'Completamento, tutte le lingue (inviati su aperti)', 'clidante-surveys' ) : esc_html__( 'Completamento (inviati su aperti)', 'clidante-surveys' ) ) . '</span></div>';
	echo '</div>';

	echo clsv_funnel_html( $visits, $sent, clsv_survey_steps( $questions ), (bool) $f['lang'] ); // phpcs:ignore -- già escapato

	clsv_purge_box( $f['survey'] );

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
		$s = isset( $data['q'][ $q['key'] ] ) ? $data['q'][ $q['key'] ] : array( 'n' => 0, 'sum' => 0, 'dist' => array(), 'texts' => array(), 'skipped' => 0 );
		echo '<div class="clsv-s-card"><h3>' . esc_html( $num . '. ' . clsv_label( $q['labels'], 'it' ) ) . '</h3>';
		/* translators: %s: numero di risposte */
		echo '<p class="description">' . esc_html( sprintf( _n( '%s risposta', '%s risposte', (int) $s['n'], 'clidante-surveys' ), number_format_i18n( $s['n'] ) ) );
		if ( ! empty( $s['skipped'] ) ) {
			/* translators: %s: numero di persone che hanno scelto «Preferisco non rispondere» */
			echo esc_html( ' · ' . sprintf( __( 'Non risponde: %s', 'clidante-surveys' ), number_format_i18n( $s['skipped'] ) ) );
		}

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
				} elseif ( '__skip' === $row['value_text'] ) {
					$line[] = 'Non risponde';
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


/**
 * Conta cosa verrebbe eliminato per un questionario fino a una data (compresa).
 */
function clsv_purge_counts( $survey_id, $to ) {
	global $wpdb;
	$f = array(
		'survey' => (int) $survey_id,
		'from'   => '',
		'to'     => $to,
		'lang'   => '',
	);
	$responses = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}clsv_responses r WHERE " . clsv_stats_where( $f, true ) ); // phpcs:ignore -- preparato in clsv_stats_where()
	$visits    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(hits),0) FROM {$wpdb->prefix}clsv_visits WHERE survey_id = %d AND day <= %s", $survey_id, $to ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return array(
		'responses' => $responses,
		'visits'    => $visits,
	);
}

/**
 * Le risposte di prova (link «Apri come prova») si eliminano da sole con un pulsante;
 * i dati veri non si cancellano mai da qui. Solo l'amministratore può, per ripulire
 * prove vecchie fatte prima della modalità prova, eliminare per data.
 */
function clsv_purge_box( $survey_id ) {
	global $wpdb;
	$tests = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}clsv_responses WHERE survey_id = %d AND is_test = 1", $survey_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$admin = current_user_can( 'manage_options' );
	if ( ! $tests && ! $admin ) {
		return;
	}
	echo '<div class="clsv-s-purge">';
	echo '<h2>' . esc_html__( 'Prove', 'clidante-surveys' ) . '</h2>';
	if ( $tests ) {
		echo '<p>' . esc_html(
			sprintf(
				/* translators: %s: es. "2 questionari compilati" */
				__( 'Ci sono %s inviati dal link «Apri come prova». Non contano nelle statistiche.', 'clidante-surveys' ),
				clsv_count_responses_text( $tests )
			)
		) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'clsv_purge_tests' );
		echo '<input type="hidden" name="action" value="clsv_purge_tests"><input type="hidden" name="survey" value="' . (int) $survey_id . '">';
		echo '<button type="submit" class="button">' . esc_html__( 'Elimina le risposte di prova', 'clidante-surveys' ) . '</button></form>';
	} else {
		echo '<p>' . esc_html__( 'Nessuna risposta di prova. Per provare il questionario usa «Apri come prova» nella pagina del questionario: le risposte non contano nelle statistiche.', 'clidante-surveys' ) . '</p>';
	}
	if ( $admin ) {
		clsv_purge_by_date_box( $survey_id );
	}
	echo '</div>';
}

/**
 * Solo amministratore: elimina anche dati veri fino a una data (per ripulire prove vecchie).
 */
function clsv_purge_by_date_box( $survey_id ) {
	$today = current_time( 'Y-m-d' );
	$to    = isset( $_GET['purge_to'] ) ? sanitize_text_field( wp_unslash( $_GET['purge_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $to && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) ) {
		$to = '';
	}
	echo '<details' . ( $to ? ' open' : '' ) . ' style="margin-top:12px"><summary>' . esc_html__( 'Solo amministratore: eliminare dati fino a una data', 'clidante-surveys' ) . '</summary>';
	echo '<p class="description">' . esc_html__( 'Cancella anche le risposte vere. Serve solo per ripulire prove fatte prima della modalità prova. Non si può annullare.', 'clidante-surveys' ) . '</p>';

	if ( ! $to ) {
		echo '<form method="get" class="clsv-s-filters"><input type="hidden" name="post_type" value="clsv_survey"><input type="hidden" name="page" value="clsv-stats"><input type="hidden" name="survey" value="' . (int) $survey_id . '">';
		echo '<label>' . esc_html__( 'Fino al giorno (compreso)', 'clidante-surveys' ) . ' <input type="date" name="purge_to" value="' . esc_attr( $today ) . '" max="' . esc_attr( $today ) . '"></label> ';
		submit_button( __( 'Controlla cosa verrebbe eliminato', 'clidante-surveys' ), 'secondary', '', false );
		echo '</form></details>';
		return;
	}

	$n = clsv_purge_counts( $survey_id, $to );
	if ( ! $n['responses'] && ! $n['visits'] ) {
		echo '<p>' . esc_html__( 'Fino a quel giorno non c’è niente da eliminare.', 'clidante-surveys' ) . '</p></details>';
		return;
	}
	echo '<div class="notice notice-warning inline"><p><strong>' . esc_html(
		sprintf(
			/* translators: 1: questionari compilati, 2: visite, 3: data */
			__( 'Si eliminano %1$s e %2$s, fino al %3$s.', 'clidante-surveys' ),
			clsv_count_responses_text( $n['responses'] ),
			clsv_count_visits_text( $n['visits'] ),
			date_i18n( 'j F Y', strtotime( $to ) )
		)
	) . '</strong><br>' . esc_html__( 'Non si può annullare. Se ti servono, scarica prima l’Excel.', 'clidante-surveys' ) . '</p></div>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'clsv_purge' );
	echo '<input type="hidden" name="action" value="clsv_purge"><input type="hidden" name="survey" value="' . (int) $survey_id . '"><input type="hidden" name="to" value="' . esc_attr( $to ) . '">';
	echo '<button type="submit" class="button button-primary clsv-s-danger">' . esc_html__( 'Elimina definitivamente', 'clidante-surveys' ) . '</button> ';
	echo '<a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=clsv_survey&page=clsv-stats&survey=' . (int) $survey_id ) ) . '">' . esc_html__( 'Annulla', 'clidante-surveys' ) . '</a>';
	echo '</form></details>';
}

add_action(
	'admin_post_clsv_purge_tests',
	function () {
		if ( ! current_user_can( 'clsv_view_stats' ) ) {
			wp_die( esc_html__( 'Permesso negato.', 'clidante-surveys' ), 403 );
		}
		check_admin_referer( 'clsv_purge_tests' );
		global $wpdb;
		$survey = isset( $_POST['survey'] ) ? (int) $_POST['survey'] : 0;
		if ( ! $survey || 'clsv_survey' !== get_post_type( $survey ) ) {
			wp_die( esc_html__( 'Richiesta non valida.', 'clidante-surveys' ), 400 );
		}
		$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}clsv_responses WHERE survey_id = %d AND is_test = 1", $survey ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( array_chunk( $ids, 500 ) as $chunk ) {
			$in = implode( ',', $chunk ); // numeri interi
			$wpdb->query( "DELETE FROM {$wpdb->prefix}clsv_answers WHERE response_id IN ({$in})" ); // phpcs:ignore
			$wpdb->query( "DELETE FROM {$wpdb->prefix}clsv_responses WHERE id IN ({$in})" ); // phpcs:ignore
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'post_type' => 'clsv_survey',
					'page'      => 'clsv-stats',
					'survey'    => $survey,
					'purged'    => count( $ids ),
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}
);

add_action(
	'admin_post_clsv_purge',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permesso negato.', 'clidante-surveys' ), 403 );
		}
		check_admin_referer( 'clsv_purge' );
		global $wpdb;
		$survey = isset( $_POST['survey'] ) ? (int) $_POST['survey'] : 0;
		$to     = isset( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '';
		if ( ! $survey || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) || 'clsv_survey' !== get_post_type( $survey ) ) {
			wp_die( esc_html__( 'Richiesta non valida.', 'clidante-surveys' ), 400 );
		}
		$f   = array(
			'survey' => $survey,
			'from'   => '',
			'to'     => $to,
			'lang'   => '',
		);
		$ids = array_map( 'intval', (array) $wpdb->get_col( "SELECT r.id FROM {$wpdb->prefix}clsv_responses r WHERE " . clsv_stats_where( $f, true ) ) ); // phpcs:ignore -- preparato in clsv_stats_where()
		foreach ( array_chunk( $ids, 500 ) as $chunk ) {
			$in = implode( ',', $chunk ); // numeri interi
			$wpdb->query( "DELETE FROM {$wpdb->prefix}clsv_answers WHERE response_id IN ({$in})" ); // phpcs:ignore
			$wpdb->query( "DELETE FROM {$wpdb->prefix}clsv_responses WHERE id IN ({$in})" ); // phpcs:ignore
		}
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}clsv_visits WHERE survey_id = %d AND day <= %s", $survey, $to ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		wp_safe_redirect(
			add_query_arg(
				array(
					'post_type' => 'clsv_survey',
					'page'      => 'clsv-stats',
					'survey'    => $survey,
					'purged'    => count( $ids ),
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}
);

function clsv_count_responses_text( $n ) {
	/* translators: %s: numero */
	return sprintf( _n( '%s questionario compilato', '%s questionari compilati', $n, 'clidante-surveys' ), number_format_i18n( $n ) );
}

function clsv_count_visits_text( $n ) {
	/* translators: %s: numero */
	return sprintf( _n( '%s visita contata', '%s visite contate', $n, 'clidante-surveys' ), number_format_i18n( $n ) );
}
