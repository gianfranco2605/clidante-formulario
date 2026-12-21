<?php
/**
 * «Statistiche»: aggregate data only (no names), accepted variants, regrade, CSV export.
 * Test attempts (?prova=1) are always left out.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		$GLOBALS['clpt_stats_hook'] = add_submenu_page(
			'edit.php?post_type=clpt_test',
			__( 'Statistiche', 'clidante-placement' ),
			__( 'Statistiche', 'clidante-placement' ),
			'clpt_view_stats',
			'clpt-stats',
			'clpt_stats_page',
			2
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( ! empty( $GLOBALS['clpt_stats_hook'] ) && $GLOBALS['clpt_stats_hook'] === $hook ) {
			wp_enqueue_style( 'clpt-admin', CLPT_URL . 'assets/admin.css', array(), CLPT_VERSION );
		}
	}
);

/**
 * Filters of the statistics page.
 *
 * @return array{test:int,from:string,to:string}
 */
function clpt_stats_filters() {
	// phpcs:disable WordPress.Security.NonceVerification -- read-only filters (also posted back by the export forms, which have their own nonce).
	$src  = isset( $_POST['test'] ) ? wp_unslash( $_POST ) : wp_unslash( $_GET );
	$date = function ( $v ) {
		$v = is_string( $v ) ? $v : '';
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
	};
	// phpcs:enable
	$test = isset( $src['test'] ) ? absint( $src['test'] ) : 0;
	if ( ! $test ) {
		$tests = clpt_all_tests();
		$test  = $tests ? (int) array_key_first( $tests ) : 0;
	}
	return array(
		'test' => $test,
		'from' => isset( $src['from'] ) ? $date( $src['from'] ) : '',
		'to'   => isset( $src['to'] ) ? $date( $src['to'] ) : '',
	);
}

/**
 * Value at a percentile, linear interpolation between ranks (like Excel PERCENTILE.INC).
 *
 * @param float[] $sorted Values in ascending order.
 * @param float   $p      Percentile, 0-100.
 * @return float
 */
function clpt_percentile( $sorted, $p ) {
	$n = count( $sorted );
	if ( ! $n ) {
		return 0.0;
	}
	$pos  = ( $n - 1 ) * $p / 100;
	$low  = (int) floor( $pos );
	$high = (int) ceil( $pos );
	return (float) $sorted[ $low ] + ( (float) $sorted[ $high ] - (float) $sorted[ $low ] ) * ( $pos - $low );
}

/**
 * Aggregate statistics of a test (real candidates only).
 *
 * @param int    $test_id Test.
 * @param string $from    Y-m-d or ''.
 * @param string $to      Y-m-d or ''.
 * @return array
 */
function clpt_compute_stats( $test_id, $from = '', $to = '' ) {
	global $wpdb;
	$t         = clpt_tables();
	$questions = clpt_sanitize_questions( clpt_get_questions( $test_id ) );
	$max       = (float) clpt_max_points( $questions );
	$where     = $wpdb->prepare( 'a.test_id = %d AND a.is_test = 0', $test_id );
	if ( $from ) {
		$where .= $wpdb->prepare( ' AND a.created_at >= %s', get_gmt_from_date( $from . ' 00:00:00' ) );
	}
	if ( $to ) {
		$where .= $wpdb->prepare( ' AND a.created_at <= %s', get_gmt_from_date( $to . ' 23:59:59' ) );
	}

	$attempts = $wpdb->get_results( "SELECT a.id, a.total, a.level_estimated, a.level_assigned FROM {$t['attempts']} a WHERE {$where}", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $where is prepared.
	$answers  = $wpdb->get_results( "SELECT x.attempt_id, x.question_key, LEFT(x.answer, 300) AS answer, x.status, x.points FROM {$t['answers']} x INNER JOIN {$t['attempts']} a ON a.id = x.attempt_id WHERE {$where}", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $where is prepared.

	$n      = count( $attempts );
	$totals = array_map( 'floatval', wp_list_pluck( $attempts, 'total' ) );
	sort( $totals );

	$out = array(
		'n'         => $n,
		'max'       => $max,
		'mean'      => $n ? round( array_sum( $totals ) / $n, 1 ) : 0,
		'median'    => $n ? round( clpt_percentile( $totals, 50 ), 1 ) : 0,
		'min'       => $n ? $totals[0] : 0,
		'high'      => $n ? $totals[ $n - 1 ] : 0,
		'p25'       => $n ? round( clpt_percentile( $totals, 25 ), 1 ) : 0,
		'p75'       => $n ? round( clpt_percentile( $totals, 75 ), 1 ) : 0,
		'p90'       => $n ? round( clpt_percentile( $totals, 90 ), 1 ) : 0,
		'hist'      => array_fill( 0, 20, 0 ),
		'estimated' => array(),
		'assigned'  => array(),
		'questions' => array(),
		'bands'     => array(),
		'parts'     => array(),
		'last'      => array(),
	);
	// Distribution of the scores: 20 bins of 5% of the maximum (= 5 points with 100 points).
	foreach ( $totals as $v ) {
		$bin                 = $max > 0 ? min( 19, (int) floor( $v / $max * 20 ) ) : 0;
		$out['hist'][ $bin ] += 1;
	}
	foreach ( $attempts as $a ) {
		$e                      = '' !== $a['level_estimated'] ? $a['level_estimated'] : '—';
		$s                      = '' !== $a['level_assigned'] ? $a['level_assigned'] : '—';
		$out['estimated'][ $e ] = ( isset( $out['estimated'][ $e ] ) ? $out['estimated'][ $e ] : 0 ) + 1;
		$out['assigned'][ $s ]  = ( isset( $out['assigned'][ $s ] ) ? $out['assigned'][ $s ] : 0 ) + 1;
	}
	ksort( $out['estimated'] );
	ksort( $out['assigned'] );

	$by_key = array();
	$order  = array();
	foreach ( $questions as $i => $q ) {
		$by_key[ $q['key'] ] = $q;
		$order[ $q['key'] ]  = $i + 1;
		$out['questions'][ $q['key'] ] = array(
			'num'      => $i + 1,
			'type'     => $q['type'],
			'band'     => $q['band'],
			'part'     => $q['part'],
			'points'   => $q['points'],
			'answered' => 0,
			'correct'  => 0,
			'partial'  => 0,
			'pending'  => 0,
			'sum'      => 0.0,
			'pct'      => null,
			'options'  => 'choice' === $q['type'] ? array_fill( 0, count( $q['options'] ), 0 ) : array(),
			'texts'    => array(),
		);
		$band = '' !== $q['band'] ? $q['band'] : '—';
		if ( ! isset( $out['bands'][ $band ] ) ) {
			$out['bands'][ $band ] = array(
				'max' => 0.0,
				'got' => 0.0,
			);
		}
		$out['bands'][ $band ]['max'] += (float) $q['points'] * $n;
		$out['parts'][ (int) $q['part'] ] = 0;
	}

	$last  = array();
	$parts = array();
	foreach ( $answers as $r ) {
		$k = $r['question_key'];
		if ( ! isset( $out['questions'][ $k ] ) ) {
			continue;
		}
		$q                                    = $by_key[ $k ];
		$out['bands'][ '' !== $q['band'] ? $q['band'] : '—' ]['got'] += (float) $r['points'];
		if ( 'empty' === $r['status'] ) {
			continue;
		}
		$s = &$out['questions'][ $k ];
		++$s['answered'];
		$s['sum'] += (float) $r['points'];
		if ( 'correct' === $r['status'] ) {
			++$s['correct'];
		} elseif ( 'partial' === $r['status'] ) {
			++$s['partial'];
		} elseif ( 'pending' === $r['status'] ) {
			++$s['pending'];
		}
		if ( 'choice' === $q['type'] && isset( $s['options'][ (int) $r['answer'] ] ) ) {
			++$s['options'][ (int) $r['answer'] ];
		} elseif ( 'short' === $q['type'] ) {
			// Grouped as the grading sees them: case, spaces and final punctuation do not count.
			$norm = clpt_normalize( $r['answer'], ! empty( $q['no_accent'] ) );
			if ( ! isset( $s['texts'][ $norm ] ) ) {
				$s['texts'][ $norm ] = array(
					'count'   => 0,
					'shown'   => array(),
					// From the current key, not from the stored status (which may be older or set by hand).
					'correct' => 'correct' === clpt_grade_short( $q, (string) $r['answer'] )['status'],
				);
			}
			++$s['texts'][ $norm ]['count'];
			$s['texts'][ $norm ]['shown'][ $r['answer'] ] = ( isset( $s['texts'][ $norm ]['shown'][ $r['answer'] ] ) ? $s['texts'][ $norm ]['shown'][ $r['answer'] ] : 0 ) + 1;
		}
		unset( $s );
		$aid = (int) $r['attempt_id'];
		if ( ! isset( $last[ $aid ] ) || $order[ $k ] > $last[ $aid ] ) {
			$last[ $aid ] = $order[ $k ];
		}
		$parts[ $aid ][ (int) $q['part'] ] = true;
	}
	foreach ( $out['questions'] as &$s ) {
		$s['pct'] = $s['answered'] && 'long' !== $s['type'] ? round( $s['correct'] / $s['answered'] * 100, 1 ) : null;
		uasort(
			$s['texts'],
			function ( $a, $b ) {
				return $b['count'] <=> $a['count'];
			}
		);
	}
	unset( $s );
	foreach ( $parts as $reached ) {
		foreach ( array_keys( $reached ) as $p ) {
			++$out['parts'][ $p ];
		}
	}
	ksort( $out['parts'] );
	// How far candidates go: number of the last question answered.
	$out['last'] = array_values( $last );
	sort( $out['last'] );
	$out['last_median'] = $out['last'] ? clpt_percentile( $out['last'], 50 ) : 0;
	return $out;
}

/**
 * Most missed questions (choice and short, lowest share of right answers).
 *
 * @param array $stats Statistics.
 * @param int   $limit How many.
 * @return array Question keys.
 */
function clpt_most_missed( $stats, $limit = 15 ) {
	$list = array_filter(
		$stats['questions'],
		function ( $s ) {
			return null !== $s['pct'];
		}
	);
	uasort(
		$list,
		function ( $a, $b ) {
			return $a['pct'] <=> $b['pct'] ?: $a['num'] <=> $b['num'];
		}
	);
	return array_slice( array_keys( $list ), 0, $limit );
}

/**
 * Statistics page.
 */
function clpt_stats_page() {
	clpt_require_cap( 'clpt_view_stats' );
	$f     = clpt_stats_filters();
	$tests = clpt_all_tests();
	echo '<div class="wrap clpt-admin"><h1>' . esc_html__( 'Statistiche del test di livello', 'clidante-placement' ) . '</h1>';
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only messages after a redirect.
	if ( isset( $_GET['regraded'] ) ) {
		/* translators: %d: number of candidates */
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'Ricorretti %d candidati con le soluzioni attuali. Il livello assegnato non è cambiato.', 'clidante-placement' ), absint( $_GET['regraded'] ) ) ) . '</p></div>';
	}
	if ( isset( $_GET['accepted'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Variante aggiunta alle risposte accettate e candidati ricorretti. Il livello assegnato non è cambiato.', 'clidante-placement' ) . '</p></div>';
	}
	// phpcs:enable
	if ( ! $f['test'] ) {
		echo '<p>' . esc_html__( 'Nessun test.', 'clidante-placement' ) . '</p></div>';
		return;
	}

	echo '<form method="get" class="clpt-filters clpt-noprint"><input type="hidden" name="post_type" value="clpt_test"><input type="hidden" name="page" value="clpt-stats">';
	echo '<label>' . esc_html__( 'Test', 'clidante-placement' ) . ' <select name="test">';
	foreach ( $tests as $tid => $title ) {
		echo '<option value="' . (int) $tid . '"' . selected( $f['test'], $tid, false ) . '>' . esc_html( $title ) . '</option>';
	}
	echo '</select></label> <label>' . esc_html__( 'Dal', 'clidante-placement' ) . ' <input type="date" name="from" value="' . esc_attr( $f['from'] ) . '"></label> <label>' . esc_html__( 'al', 'clidante-placement' ) . ' <input type="date" name="to" value="' . esc_attr( $f['to'] ) . '"></label> ';
	submit_button( __( 'Filtra', 'clidante-placement' ), 'secondary', '', false );
	echo ' <button type="button" class="button" onclick="window.print()">' . esc_html__( 'Stampa', 'clidante-placement' ) . '</button></form>';

	$s         = clpt_compute_stats( $f['test'], $f['from'], $f['to'] );
	$questions = array();
	foreach ( clpt_sanitize_questions( clpt_get_questions( $f['test'] ) ) as $q ) {
		$questions[ $q['key'] ] = $q;
	}
	$can_edit = current_user_can( 'edit_post', $f['test'] );
	$num      = function ( $v ) {
		return number_format_i18n( (float) $v, floor( (float) $v ) === (float) $v ? 0 : 1 );
	};

	// Exports and regrade.
	echo '<div class="clpt-noprint clpt-actions">';
	foreach (
		array(
			'clpt_export_stats'      => array( 'clpt_view_stats', __( 'Esporta statistiche (Excel/CSV)', 'clidante-placement' ) ),
			'clpt_export_candidates' => array( 'clpt_view_candidates', __( 'Esporta candidati con risposte (Excel/CSV)', 'clidante-placement' ) ),
		) as $action => $info
	) {
		if ( ! current_user_can( $info[0] ) ) {
			continue;
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin-right:8px">';
		wp_nonce_field( $action );
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '"><input type="hidden" name="test" value="' . (int) $f['test'] . '"><input type="hidden" name="from" value="' . esc_attr( $f['from'] ) . '"><input type="hidden" name="to" value="' . esc_attr( $f['to'] ) . '">';
		echo '<button type="submit" class="button">' . esc_html( $info[1] ) . '</button></form>';
	}
	if ( $can_edit ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block" onsubmit="return window.confirm(' . esc_attr( wp_json_encode( __( 'Ricorreggere tutti i candidati di questo test con le soluzioni attuali? Le correzioni a mano e il livello assegnato restano.', 'clidante-placement' ) ) ) . ');">';
		wp_nonce_field( 'clpt_regrade_' . (int) $f['test'] );
		echo '<input type="hidden" name="action" value="clpt_regrade"><input type="hidden" name="test" value="' . (int) $f['test'] . '">';
		echo '<button type="submit" class="button">' . esc_html__( 'Ricorreggi tutti', 'clidante-placement' ) . '</button></form>';
	}
	echo '</div>';

	echo '<p class="description">' . esc_html__( 'Solo candidati veri: le prove sono escluse. Nessun nome in questa pagina.', 'clidante-placement' ) . '</p>';
	if ( ! $s['n'] ) {
		echo '<p>' . esc_html__( 'Nessun candidato in questo periodo.', 'clidante-placement' ) . '</p></div>';
		return;
	}

	echo '<div class="clpt-stats-grid">';
	foreach (
		array(
			__( 'Candidati', 'clidante-placement' )         => $s['n'],
			__( 'Media', 'clidante-placement' )             => $num( $s['mean'] ) . ' / ' . $num( $s['max'] ),
			__( 'Mediana', 'clidante-placement' )           => $num( $s['median'] ),
			__( 'Intervallo', 'clidante-placement' )        => $num( $s['min'] ) . ' – ' . $num( $s['high'] ),
			__( '25° percentile', 'clidante-placement' )    => $num( $s['p25'] ),
			__( '75° percentile', 'clidante-placement' )    => $num( $s['p75'] ),
			__( '90° percentile', 'clidante-placement' )    => $num( $s['p90'] ),
			__( 'Ultima domanda (mediana)', 'clidante-placement' ) => $num( $s['last_median'] ),
		) as $label => $value
	) {
		echo '<div class="clpt-stat"><b>' . esc_html( (string) $value ) . '</b>' . esc_html( $label ) . '</div>';
	}
	echo '</div>';

	// Distribution of the scores.
	if ( $s['max'] <= 0 ) {
		echo '</div>';
		return;
	}
	$peak = max( 1, max( $s['hist'] ) );
	$step = $s['max'] / 20;
	echo '<h2>' . esc_html__( 'Distribuzione dei punteggi', 'clidante-placement' ) . '</h2><div class="clpt-hist-wrap"><div class="clpt-hist">';
	foreach ( $s['hist'] as $i => $c ) {
		$label = $num( $i * $step ) . '–' . $num( 19 === $i ? $s['max'] : ( $i + 1 ) * $step - ( $step >= 1 ? 1 : 0.5 ) );
		echo '<div style="height:' . esc_attr( (string) round( $c / $peak * 100 ) ) . '%" title="' . esc_attr( $label . ': ' . $c ) . '"><span>' . ( 0 === $i % 2 ? esc_html( $num( $i * $step ) ) : '' ) . '</span></div>';
	}
	echo '</div></div>';

	// Levels.
	echo '<h2>' . esc_html__( 'Livelli', 'clidante-placement' ) . '</h2><table class="widefat clpt-profile"><thead><tr><th>' . esc_html__( 'Livello', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Stimato', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Assegnato', 'clidante-placement' ) . '</th></tr></thead><tbody>';
	foreach ( array_unique( array_merge( array_keys( $s['estimated'] ), array_keys( $s['assigned'] ) ) ) as $l ) {
		echo '<tr><td>' . esc_html( $l ) . '</td><td>' . (int) ( isset( $s['estimated'][ $l ] ) ? $s['estimated'][ $l ] : 0 ) . '</td><td>' . (int) ( isset( $s['assigned'][ $l ] ) ? $s['assigned'][ $l ] : 0 ) . '</td></tr>';
	}
	echo '</tbody></table>';

	// Bands and how far candidates go.
	echo '<h2>' . esc_html__( 'Punti presi per fascia', 'clidante-placement' ) . '</h2><table class="widefat clpt-profile"><tbody>';
	foreach ( $s['bands'] as $band => $b ) {
		$pct = $b['max'] > 0 ? round( $b['got'] / $b['max'] * 100, 1 ) : 0;
		echo '<tr><td>' . esc_html( $band ) . '</td><td><span class="clpt-bar"><i style="width:' . esc_attr( (string) $pct ) . '%"></i></span> ' . esc_html( $num( $pct ) ) . '%</td></tr>';
	}
	echo '</tbody></table>';
	echo '<h2>' . esc_html__( 'Fin dove arrivano', 'clidante-placement' ) . '</h2><table class="widefat clpt-profile"><thead><tr><th>' . esc_html__( 'Parte', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Candidati con almeno una risposta', 'clidante-placement' ) . '</th></tr></thead><tbody>';
	foreach ( $s['parts'] as $p => $c ) {
		echo '<tr><td>' . (int) $p . '</td><td>' . (int) $c . ' (' . esc_html( $num( round( $c / $s['n'] * 100, 1 ) ) ) . '%)</td></tr>';
	}
	echo '</tbody></table>';

	// Most missed.
	echo '<h2>' . esc_html__( 'Domande con più errori', 'clidante-placement' ) . '</h2><table class="widefat striped"><thead><tr><th>#</th><th>' . esc_html__( 'Domanda', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Giuste', 'clidante-placement' ) . '</th></tr></thead><tbody>';
	foreach ( clpt_most_missed( $s ) as $k ) {
		$q = $s['questions'][ $k ];
		echo '<tr><td>' . (int) $q['num'] . '</td><td>' . esc_html( $questions[ $k ]['text'] ) . '</td><td>' . (int) $q['correct'] . ' / ' . (int) $q['answered'] . ' (' . esc_html( $num( $q['pct'] ) ) . '%)</td></tr>';
	}
	echo '</tbody></table>';

	// Every question.
	echo '<h2>' . esc_html__( 'Tutte le domande', 'clidante-placement' ) . '</h2><table class="widefat striped clpt-qstats"><thead><tr><th>#</th><th>' . esc_html__( 'Domanda', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Fascia', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Risposte', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Giuste', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Dettaglio', 'clidante-placement' ) . '</th></tr></thead><tbody>';
	foreach ( $s['questions'] as $k => $qs ) {
		$q = $questions[ $k ];
		echo '<tr id="clpt-q-' . esc_attr( $k ) . '"><td>' . (int) $qs['num'] . '</td><td class="clpt-qcell">' . esc_html( $q['text'] ) . '</td><td>' . esc_html( $q['band'] ) . '</td><td>' . (int) $qs['answered'] . '</td><td>';
		if ( 'long' === $q['type'] ) {
			echo esc_html( sprintf( /* translators: 1: mean points, 2: maximum, 3: answers still to grade */ __( 'media %1$s / %2$s, %3$d da correggere', 'clidante-placement' ), $num( $qs['answered'] ? round( $qs['sum'] / $qs['answered'], 1 ) : 0 ), $num( $q['points'] ), $qs['pending'] ) );
		} else {
			echo esc_html( (int) $qs['correct'] . ( null !== $qs['pct'] ? ' (' . $num( $qs['pct'] ) . '%)' : '' ) );
			echo '<br><span class="clpt-bar"><i style="width:' . esc_attr( (string) ( null !== $qs['pct'] ? $qs['pct'] : 0 ) ) . '%"></i></span>';
		}
		echo '</td><td>';
		if ( 'choice' === $q['type'] ) {
			echo '<ul class="clpt-opts">';
			foreach ( $q['options'] as $i => $opt ) {
				echo '<li>' . ( $i === $q['correct'] ? '<strong>✓ ' . esc_html( $opt ) . '</strong>' : esc_html( $opt ) ) . ': ' . (int) $qs['options'][ $i ] . '</li>';
			}
			echo '</ul>';
		} elseif ( 'short' === $q['type'] ) {
			echo '<p class="clpt-small">' . esc_html__( 'Accettate:', 'clidante-placement' ) . ' <strong>' . esc_html( implode( ' / ', $q['accepted'] ) ) . '</strong></p><ul class="clpt-opts">';
			foreach ( array_slice( $qs['texts'], 0, 30, true ) as $g ) {
				arsort( $g['shown'] );
				$shown = (string) array_key_first( $g['shown'] );
				echo '<li>' . ( $g['correct'] ? '✓ ' : '' ) . esc_html( $shown ) . ( count( $g['shown'] ) > 1 ? ' <span class="clpt-small">(' . esc_html( implode( ', ', array_slice( array_keys( $g['shown'] ), 1, 4 ) ) ) . ')</span>' : '' ) . ': ' . (int) $g['count'];
				if ( ! $g['correct'] && $can_edit ) {
					echo ' <form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline" class="clpt-noprint" onsubmit="return window.confirm(' . esc_attr( wp_json_encode( __( 'Aggiungere questa risposta a quelle accettate e ricorreggere tutti i candidati? Il livello assegnato non cambia.', 'clidante-placement' ) ) ) . ');">';
					wp_nonce_field( 'clpt_accept_' . (int) $f['test'] );
					echo '<input type="hidden" name="action" value="clpt_accept"><input type="hidden" name="test" value="' . (int) $f['test'] . '"><input type="hidden" name="key" value="' . esc_attr( $k ) . '"><input type="hidden" name="variant" value="' . esc_attr( $shown ) . '">';
					echo '<button type="submit" class="button-link">' . esc_html__( 'Accetta questa variante', 'clidante-placement' ) . '</button></form>';
				}
				echo '</li>';
			}
			echo '</ul>';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table></div>';
}

/**
 * Adds a variant to the accepted answers of a short question and regrades the test.
 */
add_action(
	'admin_post_clpt_accept',
	function () {
		$test = isset( $_POST['test'] ) ? absint( $_POST['test'] ) : 0;
		check_admin_referer( 'clpt_accept_' . $test );
		if ( ! $test || 'clpt_test' !== get_post_type( $test ) || ! current_user_can( 'edit_post', $test ) ) {
			wp_die( esc_html__( 'Non hai il permesso di vedere questa pagina.', 'clidante-placement' ), 403 );
		}
		$key     = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$variant = isset( $_POST['variant'] ) ? clpt_clean_line( wp_unslash( $_POST['variant'] ), 200 ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by clpt_clean_line().
		$list    = clpt_sanitize_questions( clpt_get_questions( $test ) );
		$changed = false;
		foreach ( $list as &$q ) {
			// Added only if the current key does not already accept it.
			if ( $q['key'] === $key && 'short' === $q['type'] && '' !== $variant && 'correct' !== clpt_grade_short( $q, $variant )['status'] ) {
				$q['accepted'][] = $variant;
				$changed         = true;
			}
		}
		unset( $q );
		if ( $changed ) {
			clpt_save_questions( $test, $list );
			clpt_regrade_test( $test );
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=clpt_test&page=clpt-stats&test=' . $test . '&accepted=1#clpt-q-' . $key ) );
		exit;
	}
);

add_action(
	'admin_post_clpt_regrade',
	function () {
		$test = isset( $_POST['test'] ) ? absint( $_POST['test'] ) : 0;
		check_admin_referer( 'clpt_regrade_' . $test );
		if ( ! $test || 'clpt_test' !== get_post_type( $test ) || ! current_user_can( 'edit_post', $test ) ) {
			wp_die( esc_html__( 'Non hai il permesso di vedere questa pagina.', 'clidante-placement' ), 403 );
		}
		$n = clpt_regrade_test( $test );
		wp_safe_redirect( admin_url( 'edit.php?post_type=clpt_test&page=clpt-stats&test=' . $test . '&regraded=' . $n ) );
		exit;
	}
);

/**
 * Cell safe for Excel: text starting with = + - @ tab or CR is not read as a formula.
 *
 * @param mixed $v Value.
 * @return string
 */
function clpt_csv_cell( $v ) {
	$v = (string) $v;
	return ( '' !== $v && ( in_array( $v[0], array( '=', '+', '-', '@', '|', "\t", "\r", "\n" ), true ) || in_array( mb_substr( $v, 0, 1 ), array( '＝', '＋', '－', '＠' ), true ) ) ) ? "'" . $v : $v;
}

/**
 * Starts a CSV download (UTF-8 with BOM, separator «;», so Italian Excel opens it).
 *
 * @param string $name File name.
 * @return resource
 */
function clpt_csv_start( $name ) {
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	$file = sanitize_file_name( $name );
	header( 'Content-Disposition: attachment; filename="' . remove_accents( $file ) . '"; filename*=UTF-8\'\'' . rawurlencode( $file ) );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	return $out;
}

/**
 * Writes a CSV line.
 *
 * @param resource $out  Stream.
 * @param array    $line Cells.
 */
function clpt_csv_line( $out, $line ) {
	fputcsv( $out, array_map( 'clpt_csv_cell', $line ), ';', '"', '' );
}

/**
 * Number for the CSV with a decimal comma.
 *
 * @param mixed $v Number.
 * @return string
 */
function clpt_csv_num( $v ) {
	return str_replace( '.', ',', (string) clpt_half( $v, 100000 ) );
}

add_action(
	'admin_post_clpt_export_stats',
	function () {
		clpt_require_cap( 'clpt_view_stats' );
		check_admin_referer( 'clpt_export_stats' );
		$f         = clpt_stats_filters();
		$s         = clpt_compute_stats( $f['test'], $f['from'], $f['to'] );
		$questions = clpt_sanitize_questions( clpt_get_questions( $f['test'] ) );
		$out       = clpt_csv_start( get_post_field( 'post_title', $f['test'], 'raw' ) . '-statistiche-' . gmdate( 'Y-m-d' ) . '.csv' );
		clpt_csv_line( $out, array( 'Candidati', $s['n'], 'Media', clpt_csv_num( $s['mean'] ), 'Mediana', clpt_csv_num( $s['median'] ), 'Minimo', clpt_csv_num( $s['min'] ), 'Massimo', clpt_csv_num( $s['high'] ), 'Punti del test', clpt_csv_num( $s['max'] ) ) );
		clpt_csv_line( $out, array() );
		clpt_csv_line( $out, array( 'N.', 'Domanda', 'Tipo', 'Fascia', 'Punti', 'Risposte', 'Giuste', '% giuste', 'Media punti' ) );
		foreach ( $questions as $q ) {
			$qs = $s['questions'][ $q['key'] ];
			clpt_csv_line( $out, array( $qs['num'], $q['text'], $q['type'], $q['band'], clpt_csv_num( $q['points'] ), $qs['answered'], $qs['correct'], null === $qs['pct'] ? '' : str_replace( '.', ',', (string) $qs['pct'] ), $qs['answered'] ? str_replace( '.', ',', (string) round( $qs['sum'] / $qs['answered'], 2 ) ) : '' ) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
);

add_action(
	'admin_post_clpt_export_candidates',
	function () {
		global $wpdb;
		clpt_require_cap( 'clpt_view_candidates' );
		check_admin_referer( 'clpt_export_candidates' );
		$f         = clpt_stats_filters();
		$t         = clpt_tables();
		$questions = clpt_sanitize_questions( clpt_get_questions( $f['test'] ) );
		$where     = $wpdb->prepare( 'a.test_id = %d AND a.is_test = 0', $f['test'] );
		if ( $f['from'] ) {
			$where .= $wpdb->prepare( ' AND a.created_at >= %s', get_gmt_from_date( $f['from'] . ' 00:00:00' ) );
		}
		if ( $f['to'] ) {
			$where .= $wpdb->prepare( ' AND a.created_at <= %s', get_gmt_from_date( $f['to'] . ' 23:59:59' ) );
		}
		$attempts = $wpdb->get_results( "SELECT a.* FROM {$t['attempts']} a WHERE {$where} ORDER BY a.created_at ASC, a.id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $where is prepared.
		$out  = clpt_csv_start( get_post_field( 'post_title', $f['test'], 'raw' ) . '-candidati-' . gmdate( 'Y-m-d' ) . '.csv' );
		$head = array( 'ID', 'Data', 'Nome', 'Email', 'Studi precedenti', 'Lingua', 'Punti', 'Massimo', 'Livello stimato', 'Livello assegnato', 'Stato', 'Nota', 'Informativa' );
		foreach ( $questions as $i => $q ) {
			$head[] = ( $i + 1 ) . '. ' . mb_substr( $q['text'], 0, 60 );
		}
		foreach ( $questions as $i => $q ) {
			$head[] = 'Punti ' . ( $i + 1 );
		}
		clpt_csv_line( $out, $head );
		$status = clpt_status_labels();
		// Answers read 200 candidates at a time, so memory stays low on long lists.
		foreach ( array_chunk( $attempts, 200 ) as $chunk ) {
			$in   = implode( ',', array_map( 'absint', wp_list_pluck( $chunk, 'id' ) ) );
			$rows = $wpdb->get_results( "SELECT attempt_id, question_key, answer, points FROM {$t['answers']} WHERE attempt_id IN ({$in})", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integers only.
			$by   = array();
			foreach ( $rows as $r ) {
				$by[ $r['attempt_id'] ][ $r['question_key'] ] = $r;
			}
			unset( $rows );
			foreach ( $chunk as $a ) {
				$line = array( $a['id'], get_date_from_gmt( $a['created_at'], 'd/m/Y H:i' ), $a['name'], $a['email'], $a['studies'], $a['lang'], clpt_csv_num( $a['total'] ), clpt_csv_num( $a['max_points'] ), $a['level_estimated'], $a['level_assigned'], isset( $status[ $a['status'] ] ) ? $status[ $a['status'] ] : $a['status'], $a['note'], $a['notice_version'] );
				foreach ( $questions as $q ) {
					$r = isset( $by[ $a['id'] ][ $q['key'] ] ) ? $by[ $a['id'] ][ $q['key'] ] : null;
					$v = $r ? (string) $r['answer'] : '';
					if ( 'choice' === $q['type'] && '' !== $v && isset( $q['options'][ (int) $v ] ) ) {
						$v = $q['options'][ (int) $v ];
					}
					$line[] = $v;
				}
				foreach ( $questions as $q ) {
					$line[] = isset( $by[ $a['id'] ][ $q['key'] ] ) ? clpt_csv_num( $by[ $a['id'] ][ $q['key'] ]['points'] ) : '0';
				}
				clpt_csv_line( $out, $line );
			}
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
);
