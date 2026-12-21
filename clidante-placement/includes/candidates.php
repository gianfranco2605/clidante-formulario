<?php
/**
 * «Candidati»: list, filters, candidate card, manual grading, assigned level, delete.
 *
 * Viewing needs clpt_view_candidates, grading clpt_grade, deleting real candidates
 * clpt_delete_candidates. Test attempts (?prova=1) can be deleted by whoever manages tests.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		$hook = add_submenu_page(
			'edit.php?post_type=clpt_test',
			__( 'Candidati', 'clidante-placement' ),
			__( 'Candidati', 'clidante-placement' ),
			'clpt_view_candidates',
			'clpt-candidates',
			'clpt_candidates_page',
			1
		);
		$GLOBALS['clpt_candidates_hook'] = $hook;
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( ! empty( $GLOBALS['clpt_candidates_hook'] ) && $GLOBALS['clpt_candidates_hook'] === $hook ) {
			wp_enqueue_style( 'clpt-admin', CLPT_URL . 'assets/admin.css', array(), CLPT_VERSION );
		}
	}
);

/**
 * Status labels.
 *
 * @return array<string,string>
 */
function clpt_status_labels() {
	return array(
		'da_correggere' => __( 'Da correggere', 'clidante-placement' ),
		'corretto'      => __( 'Corretto', 'clidante-placement' ),
	);
}

/**
 * Answer status labels.
 *
 * @return array<string,string>
 */
function clpt_answer_labels() {
	return array(
		'correct' => __( 'Giusta', 'clidante-placement' ),
		'wrong'   => __( 'Sbagliata', 'clidante-placement' ),
		'partial' => __( 'In parte', 'clidante-placement' ),
		'pending' => __( 'Da correggere', 'clidante-placement' ),
		'empty'   => __( 'Senza risposta', 'clidante-placement' ),
	);
}

/**
 * All tests, for filters.
 *
 * @return array<int,string> Id => title.
 */
function clpt_all_tests() {
	$out = array();
	foreach (
		get_posts(
			array(
				'post_type'        => 'clpt_test',
				'post_status'      => array( 'publish', 'draft', 'private', 'pending', 'future' ),
				'posts_per_page'   => 200,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'suppress_filters' => true,
			)
		) as $p
	) {
		$out[ (int) $p->ID ] = (string) $p->post_title;
	}
	return $out;
}

/**
 * Filters of the list, from the query string.
 *
 * @return array
 */
function clpt_candidate_filters() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
	$g    = wp_unslash( $_GET );
	$date = function ( $v ) {
		$v = is_string( $v ) ? $v : '';
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
	};
	$f    = array(
		'test'     => isset( $g['test'] ) ? absint( $g['test'] ) : 0,
		'status'   => isset( $g['status'] ) && is_string( $g['status'] ) && isset( clpt_status_labels()[ $g['status'] ] ) ? $g['status'] : '',
		'level'    => isset( $g['level'] ) && is_string( $g['level'] ) ? clpt_clean_line( $g['level'], 10 ) : '',
		'assigned' => isset( $g['assigned'] ) && is_string( $g['assigned'] ) ? clpt_clean_line( $g['assigned'], 10 ) : '',
		'from'     => isset( $g['from'] ) ? $date( $g['from'] ) : '',
		'to'       => isset( $g['to'] ) ? $date( $g['to'] ) : '',
		'kind'     => isset( $g['kind'] ) && in_array( $g['kind'], array( 'real', 'test', 'all' ), true ) ? $g['kind'] : 'real',
		's'        => isset( $g['s'] ) && is_string( $g['s'] ) ? clpt_clean_line( $g['s'], 100 ) : '',
		'paged'    => isset( $g['paged'] ) ? max( 1, absint( $g['paged'] ) ) : 1,
	);
	// phpcs:enable
	return $f;
}

/**
 * WHERE clause of the list (prepared).
 *
 * @param array $f Filters.
 * @return string
 */
function clpt_candidate_where( $f ) {
	global $wpdb;
	$w = array( '1=1' );
	if ( $f['test'] ) {
		$w[] = $wpdb->prepare( 'a.test_id = %d', $f['test'] );
	}
	if ( $f['status'] ) {
		$w[] = $wpdb->prepare( 'a.status = %s', $f['status'] );
	}
	if ( '' !== $f['level'] ) {
		$w[] = $wpdb->prepare( 'a.level_estimated = %s', $f['level'] );
	}
	if ( '' !== $f['assigned'] ) {
		$w[] = '-' === $f['assigned'] ? "a.level_assigned = ''" : $wpdb->prepare( 'a.level_assigned = %s', $f['assigned'] );
	}
	if ( $f['from'] ) {
		$w[] = $wpdb->prepare( 'a.created_at >= %s', get_gmt_from_date( $f['from'] . ' 00:00:00' ) );
	}
	if ( $f['to'] ) {
		$w[] = $wpdb->prepare( 'a.created_at <= %s', get_gmt_from_date( $f['to'] . ' 23:59:59' ) );
	}
	if ( 'real' === $f['kind'] ) {
		$w[] = 'a.is_test = 0';
	} elseif ( 'test' === $f['kind'] ) {
		$w[] = 'a.is_test = 1';
	}
	if ( '' !== $f['s'] ) {
		$like = '%' . $wpdb->esc_like( $f['s'] ) . '%';
		$w[]  = $wpdb->prepare( '(a.name LIKE %s OR a.email LIKE %s)', $like, $like );
	}
	return implode( ' AND ', $w );
}

/**
 * Admin page: list or card.
 */
function clpt_candidates_page() {
	clpt_require_cap( 'clpt_view_candidates' );
	$id = isset( $_GET['attempt'] ) && is_scalar( $_GET['attempt'] ) ? absint( $_GET['attempt'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $id ) {
		clpt_candidate_card( $id );
	} else {
		clpt_candidates_list();
	}
}

/**
 * Notices after an action.
 */
function clpt_candidate_notices() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only messages after a redirect.
	if ( isset( $_GET['graded'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Correzione salvata.', 'clidante-placement' ) . '</p></div>';
	}
	if ( isset( $_GET['deleted'] ) ) {
		/* translators: %d: number of candidates */
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%d candidato eliminato.', '%d candidati eliminati.', absint( $_GET['deleted'] ), 'clidante-placement' ), absint( $_GET['deleted'] ) ) ) . '</p></div>';
	}
	// phpcs:enable
}

/**
 * List of candidates.
 */
function clpt_candidates_list() {
	global $wpdb;
	$t        = clpt_tables();
	$f        = clpt_candidate_filters();
	$where    = clpt_candidate_where( $f );
	$per_page = 50;
	$offset   = ( $f['paged'] - 1 ) * $per_page;
	$tests    = clpt_all_tests();

	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t['attempts']} a WHERE {$where}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $where is prepared.
	// Duplicates: same email (case ignored) on more than one real attempt, any test.
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT a.id, a.test_id, a.created_at, a.name, a.email, a.total, a.max_points, a.level_estimated, a.level_assigned, a.status, a.is_test,
				(SELECT COUNT(*) FROM {$t['attempts']} d WHERE d.is_test = 0 AND d.email = a.email) AS same_email,
				(SELECT COUNT(*) FROM {$t['answers']} p WHERE p.attempt_id = a.id AND p.status = 'pending') AS pending
			FROM {$t['attempts']} a WHERE {$where} ORDER BY a.created_at DESC, a.id DESC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $where is prepared.
			$per_page,
			$offset
		),
		ARRAY_A
	);

	$can_delete = current_user_can( 'clpt_delete_candidates' );
	$can_tests  = current_user_can( 'edit_clpt_tests' );
	$base       = admin_url( 'edit.php?post_type=clpt_test&page=clpt-candidates' );

	echo '<div class="wrap clpt-admin"><h1 class="wp-heading-inline">' . esc_html__( 'Candidati', 'clidante-placement' ) . '</h1><hr class="wp-header-end">';
	clpt_candidate_notices();

	// Filters (GET form).
	echo '<form method="get" class="clpt-filters"><input type="hidden" name="post_type" value="clpt_test"><input type="hidden" name="page" value="clpt-candidates">';
	echo '<label>' . esc_html__( 'Test', 'clidante-placement' ) . ' <select name="test"><option value="0">' . esc_html__( 'Tutti', 'clidante-placement' ) . '</option>';
	foreach ( $tests as $tid => $title ) {
		echo '<option value="' . (int) $tid . '"' . selected( $f['test'], $tid, false ) . '>' . esc_html( $title ) . '</option>';
	}
	echo '</select></label> ';
	echo '<label>' . esc_html__( 'Stato', 'clidante-placement' ) . ' <select name="status"><option value="">' . esc_html__( 'Tutti', 'clidante-placement' ) . '</option>';
	foreach ( clpt_status_labels() as $k => $label ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $f['status'], $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></label> ';
	$levels = $wpdb->get_col( "SELECT DISTINCT level_estimated FROM {$t['attempts']} WHERE level_estimated <> '' ORDER BY level_estimated" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	echo '<label>' . esc_html__( 'Livello stimato', 'clidante-placement' ) . ' <select name="level"><option value="">' . esc_html__( 'Tutti', 'clidante-placement' ) . '</option>';
	foreach ( $levels as $l ) {
		echo '<option value="' . esc_attr( $l ) . '"' . selected( $f['level'], $l, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select></label> ';
	$assigned = $wpdb->get_col( "SELECT DISTINCT level_assigned FROM {$t['attempts']} WHERE level_assigned <> '' ORDER BY level_assigned" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	echo '<label>' . esc_html__( 'Livello assegnato', 'clidante-placement' ) . ' <select name="assigned"><option value="">' . esc_html__( 'Tutti', 'clidante-placement' ) . '</option><option value="-"' . selected( $f['assigned'], '-', false ) . '>' . esc_html__( 'Non ancora assegnato', 'clidante-placement' ) . '</option>';
	foreach ( $assigned as $l ) {
		echo '<option value="' . esc_attr( $l ) . '"' . selected( $f['assigned'], $l, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select></label> ';
	echo '<label>' . esc_html__( 'Dal', 'clidante-placement' ) . ' <input type="date" name="from" value="' . esc_attr( $f['from'] ) . '"></label> ';
	echo '<label>' . esc_html__( 'al', 'clidante-placement' ) . ' <input type="date" name="to" value="' . esc_attr( $f['to'] ) . '"></label> ';
	echo '<label>' . esc_html__( 'Tipo', 'clidante-placement' ) . ' <select name="kind">';
	foreach (
		array(
			'real' => __( 'Candidati veri', 'clidante-placement' ),
			'test' => __( 'Prove', 'clidante-placement' ),
			'all'  => __( 'Tutti', 'clidante-placement' ),
		) as $k => $label
	) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $f['kind'], $k, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></label> ';
	echo '<label><span class="screen-reader-text">' . esc_html__( 'Cerca nome o email', 'clidante-placement' ) . '</span><input type="search" name="s" value="' . esc_attr( $f['s'] ) . '" placeholder="' . esc_attr__( 'Nome o email', 'clidante-placement' ) . '"></label> ';
	submit_button( __( 'Filtra', 'clidante-placement' ), 'secondary', '', false );
	echo ' <a href="' . esc_url( $base ) . '">' . esc_html__( 'Azzera', 'clidante-placement' ) . '</a></form>';

	/* translators: %d: number of candidates */
	echo '<p>' . esc_html( sprintf( _n( '%d candidato', '%d candidati', $total, 'clidante-placement' ), $total ) ) . '</p>';

	$bulk = $can_delete || ( $can_tests && 'test' === $f['kind'] );
	if ( $bulk ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return window.confirm(' . esc_attr( wp_json_encode( __( 'Eliminare definitivamente i candidati selezionati? Non si può annullare.', 'clidante-placement' ) ) ) . ');">';
		wp_nonce_field( 'clpt_delete' );
		echo '<input type="hidden" name="action" value="clpt_delete">';
	}
	echo '<table class="widefat striped clpt-list"><thead><tr>';
	if ( $bulk ) {
		echo '<td class="check-column"><input type="checkbox" onclick="document.querySelectorAll(\'.clpt-list tbody input[type=checkbox]\').forEach(c=>c.checked=this.checked)" aria-label="' . esc_attr__( 'Seleziona tutti', 'clidante-placement' ) . '"></td>';
	}
	foreach ( array( __( 'Data', 'clidante-placement' ), __( 'Nome', 'clidante-placement' ), __( 'Email', 'clidante-placement' ), __( 'Test', 'clidante-placement' ), __( 'Punti', 'clidante-placement' ), __( 'Stimato', 'clidante-placement' ), __( 'Assegnato', 'clidante-placement' ), __( 'Stato', 'clidante-placement' ) ) as $h ) {
		echo '<th scope="col">' . esc_html( $h ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	if ( ! $rows ) {
		echo '<tr><td colspan="9">' . esc_html__( 'Nessun candidato.', 'clidante-placement' ) . '</td></tr>';
	}
	$statuses = clpt_status_labels();
	foreach ( $rows as $r ) {
		$url = add_query_arg( 'attempt', (int) $r['id'], $base );
		echo '<tr>';
		if ( $bulk ) {
			$can_this = $can_delete || ( $can_tests && (int) $r['is_test'] );
			echo '<th scope="row" class="check-column">' . ( $can_this ? '<input type="checkbox" name="ids[]" value="' . (int) $r['id'] . '" aria-label="' . esc_attr( $r['name'] ) . '">' : '' ) . '</th>';
		}
		echo '<td>' . esc_html( get_date_from_gmt( $r['created_at'], 'd/m/Y H:i' ) ) . '</td>';
		echo '<td><a href="' . esc_url( $url ) . '"><strong>' . esc_html( $r['name'] ) . '</strong></a>' . ( (int) $r['is_test'] ? ' <span class="clpt-badge clpt-badge-test">' . esc_html__( 'prova', 'clidante-placement' ) . '</span>' : '' ) . '</td>';
		echo '<td>' . esc_html( $r['email'] ) . ( (int) $r['same_email'] > 1 && ! (int) $r['is_test'] ? ' <span class="clpt-badge clpt-badge-dup" title="' . esc_attr__( 'Questa email ha inviato il test più di una volta.', 'clidante-placement' ) . '">' . esc_html( sprintf( /* translators: %d: number of attempts */ __( 'doppione ×%d', 'clidante-placement' ), (int) $r['same_email'] ) ) . '</span>' : '' ) . '</td>';
		echo '<td>' . esc_html( isset( $tests[ (int) $r['test_id'] ] ) ? $tests[ (int) $r['test_id'] ] : '#' . (int) $r['test_id'] ) . '</td>';
		echo '<td>' . esc_html( clpt_half( $r['total'], 100000 ) . ' / ' . clpt_half( $r['max_points'], 100000 ) ) . ( (int) $r['pending'] ? ' <span class="clpt-badge">' . esc_html( sprintf( /* translators: %d: answers to grade */ _n( '%d da correggere', '%d da correggere', (int) $r['pending'], 'clidante-placement' ), (int) $r['pending'] ) ) . '</span>' : '' ) . '</td>';
		echo '<td>' . esc_html( $r['level_estimated'] ) . '</td>';
		echo '<td><strong>' . esc_html( '' !== $r['level_assigned'] ? $r['level_assigned'] : '—' ) . '</strong></td>';
		echo '<td>' . esc_html( isset( $statuses[ $r['status'] ] ) ? $statuses[ $r['status'] ] : $r['status'] ) . '</td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
	if ( $bulk && $rows ) {
		echo '<p><button type="submit" class="button button-link-delete">' . esc_html__( 'Elimina i selezionati', 'clidante-placement' ) . '</button></p>';
	}
	if ( $bulk ) {
		echo '</form>';
	}

	$pages = (int) ceil( $total / $per_page );
	if ( $pages > 1 ) {
		echo '<p class="clpt-pages">';
		for ( $p = 1; $p <= $pages; $p++ ) {
			if ( $p === $f['paged'] ) {
				echo '<strong>' . (int) $p . '</strong> ';
			} else {
				echo '<a href="' . esc_url( add_query_arg( 'paged', $p, remove_query_arg( array( 'deleted', 'graded' ) ) ) ) . '">' . (int) $p . '</a> ';
			}
		}
		echo '</p>';
	}
	echo '</div>';
}

/**
 * One attempt with its answers.
 *
 * @param int $id Attempt.
 * @return array|null {attempt, answers}
 */
function clpt_get_attempt( $id ) {
	global $wpdb;
	$t       = clpt_tables();
	$attempt = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t['attempts']} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( ! $attempt ) {
		return null;
	}
	$answers = array();
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['answers']} WHERE attempt_id = %d ORDER BY id", $id ), ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$answers[ $row['question_key'] ] = $row;
	}
	return array(
		'attempt' => $attempt,
		'answers' => $answers,
	);
}

/**
 * Points by band (profile): got and maximum for each band, in question order.
 *
 * @param array $questions Questions.
 * @param array $answers   Answers by question key.
 * @return array<string,array{got:float,max:float}>
 */
function clpt_band_profile( $questions, $answers ) {
	$out = array();
	foreach ( $questions as $q ) {
		$band = '' !== $q['band'] ? $q['band'] : '—';
		if ( ! isset( $out[ $band ] ) ) {
			$out[ $band ] = array(
				'got' => 0.0,
				'max' => 0.0,
			);
		}
		$out[ $band ]['max'] += (float) $q['points'];
		if ( isset( $answers[ $q['key'] ] ) ) {
			$out[ $band ]['got'] += (float) $answers[ $q['key'] ]['points'];
		}
	}
	return $out;
}

/**
 * Candidate card.
 *
 * @param int $id Attempt.
 */
function clpt_candidate_card( $id ) {
	$data = clpt_get_attempt( $id );
	$base = admin_url( 'edit.php?post_type=clpt_test&page=clpt-candidates' );
	echo '<div class="wrap clpt-admin clpt-card">';
	if ( ! $data ) {
		echo '<h1>' . esc_html__( 'Candidato non trovato', 'clidante-placement' ) . '</h1><p><a href="' . esc_url( $base ) . '">' . esc_html__( 'Torna ai candidati', 'clidante-placement' ) . '</a></p></div>';
		return;
	}
	$a         = $data['attempt'];
	$answers   = $data['answers'];
	$test_id   = (int) $a['test_id'];
	$questions = clpt_sanitize_questions( clpt_get_questions( $test_id ) );
	$settings  = clpt_get_settings( $test_id );
	$has_test  = 'clpt_test' === get_post_type( $test_id );
	$can_grade = $has_test && current_user_can( 'clpt_grade' );
	$can_del   = current_user_can( 'clpt_delete_candidates' ) || ( (int) $a['is_test'] && current_user_can( 'edit_clpt_tests' ) );
	$labels    = clpt_answer_labels();

	echo '<p class="clpt-noprint"><a href="' . esc_url( $base ) . '">&larr; ' . esc_html__( 'Tutti i candidati', 'clidante-placement' ) . '</a></p>';
	echo '<h1>' . esc_html( $a['name'] ) . ( (int) $a['is_test'] ? ' <span class="clpt-badge clpt-badge-test">' . esc_html__( 'prova', 'clidante-placement' ) . '</span>' : '' ) . '</h1>';
	clpt_candidate_notices();
	if ( ! $has_test ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Il test di questo candidato non esiste più: la correzione non è possibile.', 'clidante-placement' ) . '</p></div>';
	} elseif ( $a['qhash'] !== clpt_questions_hash( $questions ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Le soluzioni del test sono cambiate dopo questo invio. Per applicare quelle nuove usa «Ricorreggi tutti» nelle Statistiche.', 'clidante-placement' ) . '</p></div>';
	}

	echo '<table class="form-table clpt-facts" role="presentation">';
	$facts = array(
		__( 'Email', 'clidante-placement' )                   => $a['email'],
		__( 'Data', 'clidante-placement' )                    => get_date_from_gmt( $a['created_at'], 'd/m/Y H:i' ),
		__( 'Test', 'clidante-placement' )                    => get_the_title( $test_id ),
		__( 'Lingua dell\'interfaccia', 'clidante-placement' ) => strtoupper( $a['lang'] ),
		__( 'Studi precedenti', 'clidante-placement' )        => (string) $a['studies'],
		__( 'Informativa', 'clidante-placement' )             => sprintf( /* translators: 1: notice version, 2: date */ __( 'versione %1$s, presa visione il %2$s', 'clidante-placement' ), $a['notice_version'], $a['consent_at'] ? get_date_from_gmt( $a['consent_at'], 'd/m/Y H:i' ) : '—' ),
	);
	foreach ( $facts as $k => $v ) {
		echo '<tr><th scope="row">' . esc_html( $k ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
	}
	echo '</table>';
	// Text of the notice in the version the candidate accepted.
	$history = get_post_meta( $test_id, '_clpt_notice_history', true );
	$notice  = is_array( $history ) && isset( $history[ $a['notice_version'] ]['text'] ) ? $history[ $a['notice_version'] ]['text'] : ( $settings['notice_version'] === $a['notice_version'] ? $settings['notice'] : null );
	if ( is_array( $notice ) ) {
		$text = isset( $notice[ $a['lang'] ] ) ? $notice[ $a['lang'] ] : reset( $notice );
		echo '<details class="clpt-noprint"><summary>' . esc_html__( 'Testo dell\'informativa accettata', 'clidante-placement' ) . '</summary><p>' . nl2br( esc_html( (string) $text ) ) . '</p></details>';
	}

	// Score and profile.
	$profile = clpt_band_profile( $questions, $answers );
	echo '<div class="clpt-score"><p class="clpt-total">' . esc_html( sprintf( /* translators: 1: points, 2: maximum */ __( 'Punti: %1$s su %2$s', 'clidante-placement' ), clpt_half( $a['total'], 100000 ), clpt_half( $a['max_points'], 100000 ) ) ) . '</p>';
	echo '<p>' . esc_html( sprintf( /* translators: 1: automatic points, 2: manual points */ __( 'automatici %1$s, corretti a mano %2$s', 'clidante-placement' ), clpt_half( $a['auto_points'], 100000 ), clpt_half( $a['manual_points'], 100000 ) ) ) . '</p>';
	echo '<p>' . esc_html__( 'Livello stimato:', 'clidante-placement' ) . ' <strong>' . esc_html( $a['level_estimated'] ) . '</strong> · ' . esc_html__( 'Livello assegnato:', 'clidante-placement' ) . ' <strong>' . esc_html( '' !== $a['level_assigned'] ? $a['level_assigned'] : '—' ) . '</strong></p>';
	if ( (int) $a['graded_by'] ) {
		$user = get_userdata( (int) $a['graded_by'] );
		echo '<p class="description">' . esc_html( sprintf( /* translators: 1: user, 2: date */ __( 'Corretto da %1$s il %2$s', 'clidante-placement' ), $user ? $user->display_name : '#' . (int) $a['graded_by'], $a['graded_at'] ? get_date_from_gmt( $a['graded_at'], 'd/m/Y H:i' ) : '' ) ) . '</p>';
	}
	echo '<h2>' . esc_html__( 'Profilo per fascia', 'clidante-placement' ) . '</h2><table class="widefat clpt-profile"><thead><tr><th>' . esc_html__( 'Fascia', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Punti', 'clidante-placement' ) . '</th><th>%</th></tr></thead><tbody>';
	foreach ( $profile as $band => $p ) {
		$pct = $p['max'] > 0 ? round( $p['got'] / $p['max'] * 100 ) : 0;
		echo '<tr><td>' . esc_html( $band ) . '</td><td>' . esc_html( clpt_half( $p['got'], 100000 ) . ' / ' . clpt_half( $p['max'], 100000 ) ) . '</td><td><span class="clpt-bar"><i style="width:' . (int) $pct . '%"></i></span> ' . (int) $pct . '%</td></tr>';
	}
	echo '</tbody></table></div>';

	// Answers and grading form.
	if ( $can_grade ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'clpt_grade_' . (int) $id );
		echo '<input type="hidden" name="action" value="clpt_grade"><input type="hidden" name="attempt" value="' . (int) $id . '">';
	}
	echo '<h2>' . esc_html__( 'Risposte', 'clidante-placement' ) . '</h2>';
	echo '<table class="widefat striped clpt-answers"><thead><tr><th>#</th><th>' . esc_html__( 'Domanda', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Risposta', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Soluzione', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Esito', 'clidante-placement' ) . '</th><th>' . esc_html__( 'Punti', 'clidante-placement' ) . '</th></tr></thead><tbody>';
	$n = 0;
	foreach ( $questions as $q ) {
		++$n;
		$row    = isset( $answers[ $q['key'] ] ) ? $answers[ $q['key'] ] : null;
		$given  = $row ? $row['answer'] : null;
		$status = $row ? $row['status'] : 'empty';
		if ( 'choice' === $q['type'] && null !== $given && isset( $q['options'][ (int) $given ] ) ) {
			$given = $q['options'][ (int) $given ];
		}
		if ( 'choice' === $q['type'] ) {
			$key = null !== $q['correct'] && isset( $q['options'][ $q['correct'] ] ) ? $q['options'][ $q['correct'] ] : '—';
		} elseif ( 'short' === $q['type'] ) {
			$key = implode( ' / ', $q['accepted'] ) . ( $q['no_accent'] ? ' ' . __( '(anche senza accento)', 'clidante-placement' ) : '' );
		} else {
			$key = __( 'correzione a mano', 'clidante-placement' );
		}
		echo '<tr class="clpt-st-' . esc_attr( $status ) . '"><td>' . (int) $n . '</td><td class="clpt-qcell">' . esc_html( $q['text'] ) . '</td>';
		echo '<td>' . ( null === $given || '' === $given ? '<em>—</em>' : nl2br( esc_html( $given ) ) ) . '</td>';
		echo '<td class="clpt-key">' . esc_html( $key ) . '</td>';
		echo '<td>' . esc_html( isset( $labels[ $status ] ) ? $labels[ $status ] : $status ) . ( $row && (int) $row['manual'] ? ' <span class="clpt-badge">' . esc_html__( 'a mano', 'clidante-placement' ) . '</span>' : '' ) . '</td><td>';
		if ( $row && 'empty' !== $status && $can_grade ) {
			$value = 'pending' === $status ? '' : (string) clpt_half( $row['points'], 100 );
			echo '<input type="number" class="small-text" name="points[' . (int) $row['id'] . ']" min="0" max="' . esc_attr( (string) $q['points'] ) . '" step="0.5" value="' . esc_attr( $value ) . '" aria-label="' . esc_attr( sprintf( /* translators: %d: question number */ __( 'Punti della domanda %d', 'clidante-placement' ), $n ) ) . '"> / ' . esc_html( (string) $q['points'] );
			if ( (int) $row['manual'] && 'long' !== $q['type'] ) {
				echo '<br><label class="clpt-small"><input type="checkbox" name="reset[' . (int) $row['id'] . ']" value="1"> ' . esc_html__( 'torna alla correzione automatica', 'clidante-placement' ) . '</label>';
			}
		} else {
			echo esc_html( ( $row ? clpt_half( $row['points'], 100 ) : 0 ) . ' / ' . $q['points'] );
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';

	if ( $can_grade ) {
		echo '<h2>' . esc_html__( 'Valutazione', 'clidante-placement' ) . '</h2><table class="form-table" role="presentation">';
		echo '<tr><th scope="row"><label for="clpt-assigned">' . esc_html__( 'Livello assegnato', 'clidante-placement' ) . '</label></th><td><select id="clpt-assigned" name="level_assigned"><option value="">—</option>';
		$levels = $settings['levels'];
		if ( '' !== $a['level_assigned'] && ! in_array( $a['level_assigned'], $levels, true ) ) {
			$levels[] = $a['level_assigned'];
		}
		foreach ( $levels as $l ) {
			echo '<option value="' . esc_attr( $l ) . '"' . selected( $a['level_assigned'], $l, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select> <span class="description">' . esc_html( sprintf( /* translators: %s: estimated level */ __( 'Stimato dal punteggio: %s', 'clidante-placement' ), $a['level_estimated'] ) ) . '</span></td></tr>';
		echo '<tr><th scope="row"><label for="clpt-note">' . esc_html__( 'Nota interna', 'clidante-placement' ) . '</label></th><td><textarea id="clpt-note" name="note" rows="3" class="large-text">' . esc_textarea( (string) $a['note'] ) . '</textarea><p class="description">' . esc_html__( 'Visibile solo a chi gestisce i candidati.', 'clidante-placement' ) . '</p></td></tr>';
		echo '</table><p class="clpt-noprint">';
		submit_button( __( 'Salva correzione', 'clidante-placement' ), 'primary', 'submit', false );
		echo ' <button type="button" class="button" onclick="window.print()">' . esc_html__( 'Stampa', 'clidante-placement' ) . '</button></p></form>';
	} else {
		echo '<p><strong>' . esc_html__( 'Nota interna:', 'clidante-placement' ) . '</strong> ' . nl2br( esc_html( (string) $a['note'] ) ) . '</p>';
		echo '<p class="clpt-noprint"><button type="button" class="button" onclick="window.print()">' . esc_html__( 'Stampa', 'clidante-placement' ) . '</button></p>';
	}

	if ( $can_del ) {
		echo '<form method="post" class="clpt-noprint clpt-delete" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return window.confirm(' . esc_attr( wp_json_encode( __( 'Eliminare definitivamente questo candidato e le sue risposte? Non si può annullare.', 'clidante-placement' ) ) ) . ');">';
		wp_nonce_field( 'clpt_delete' );
		echo '<input type="hidden" name="action" value="clpt_delete"><input type="hidden" name="ids[]" value="' . (int) $id . '">';
		echo '<button type="submit" class="button button-link-delete">' . esc_html__( 'Elimina questo candidato', 'clidante-placement' ) . '</button></form>';
	}
	echo '</div>';
}

/**
 * Saves manual points, assigned level and note.
 */
add_action(
	'admin_post_clpt_grade',
	function () {
		global $wpdb;
		clpt_require_cap( 'clpt_grade' );
		$id = isset( $_POST['attempt'] ) ? absint( $_POST['attempt'] ) : 0;
		check_admin_referer( 'clpt_grade_' . $id );
		$data = $id ? clpt_get_attempt( $id ) : null;
		if ( ! $data ) {
			wp_die( esc_html__( 'Candidato non trovato.', 'clidante-placement' ), 404 );
		}
		$t         = clpt_tables();
		$a         = $data['attempt'];
		if ( 'clpt_test' !== get_post_type( (int) $a['test_id'] ) ) {
			wp_die( esc_html__( 'Il test di questo candidato non esiste più: la correzione non è possibile.', 'clidante-placement' ), 409 );
		}
		$questions = array();
		foreach ( clpt_sanitize_questions( clpt_get_questions( (int) $a['test_id'] ) ) as $q ) {
			$questions[ $q['key'] ] = $q;
		}
		$by_id = array();
		foreach ( $data['answers'] as $row ) {
			$by_id[ (int) $row['id'] ] = $row;
		}
		$points = isset( $_POST['points'] ) && is_array( $_POST['points'] ) ? wp_unslash( $_POST['points'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is cast below.
		$reset  = isset( $_POST['reset'] ) && is_array( $_POST['reset'] ) ? array_map( 'absint', array_keys( wp_unslash( $_POST['reset'] ) ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		foreach ( $by_id as $row_id => $row ) {
			if ( ! isset( $questions[ $row['question_key'] ] ) || 'empty' === $row['status'] ) {
				continue;
			}
			$q = $questions[ $row['question_key'] ];
			if ( in_array( $row_id, $reset, true ) && 'long' !== $q['type'] ) {
				$g = clpt_regrade_stored( $q, $row['answer'] );
				$wpdb->update( $t['answers'], array( 'status' => $g['status'], 'points' => $g['points'], 'manual' => 0 ), array( 'id' => $row_id ), array( '%s', '%f', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				continue;
			}
			if ( ! isset( $points[ $row_id ] ) || ! is_scalar( $points[ $row_id ] ) || '' === trim( (string) $points[ $row_id ] ) ) {
				continue; // Left empty: a long answer stays to grade.
			}
			if ( ! is_numeric( str_replace( ',', '.', trim( (string) $points[ $row_id ] ) ) ) ) {
				continue; // Not a number: ignored.
			}
			$value = (float) clpt_half( str_replace( ',', '.', (string) $points[ $row_id ] ), (float) $q['points'] );
			if ( 'pending' !== $row['status'] && abs( $value - (float) $row['points'] ) < 0.01 ) {
				continue; // Unchanged.
			}
			if ( $value <= 0 ) {
				$status = 'wrong';
			} elseif ( $value >= (float) $q['points'] ) {
				$status = 'correct';
			} else {
				$status = 'partial';
			}
			$wpdb->update( $t['answers'], array( 'status' => $status, 'points' => $value, 'manual' => 1 ), array( 'id' => $row_id ), array( '%s', '%f', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}

		$settings = clpt_get_settings( (int) $a['test_id'] );
		$level    = isset( $_POST['level_assigned'] ) ? clpt_clean_line( wp_unslash( $_POST['level_assigned'] ), 10 ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by clpt_clean_line().
		if ( '' !== $level && ! in_array( $level, $settings['levels'], true ) && $level !== $a['level_assigned'] ) {
			$level = '';
		}
		$note    = isset( $_POST['note'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ) ), 0, 5000 ) : '';
		// Only questions the test still has can be pending.
		$pending = 0;
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT question_key FROM {$t['answers']} WHERE attempt_id = %d AND status = 'pending'", $id ) ) as $k ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$pending += isset( $questions[ $k ] ) ? 1 : 0;
		}
		$fields = array(
			'level_assigned' => $level,
			'note'           => $note,
			'status'         => $pending ? 'da_correggere' : 'corretto',
		);
		$format = array( '%s', '%s', '%s' );
		if ( ! $pending ) {
			$fields['graded_by'] = get_current_user_id();
			$fields['graded_at'] = current_time( 'mysql', true );
			$format[]            = '%d';
			$format[]            = '%s';
		}
		$wpdb->update( $t['attempts'], $fields, array( 'id' => $id ), $format, array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clpt_recompute_attempt( $id );
		wp_safe_redirect( admin_url( 'edit.php?post_type=clpt_test&page=clpt-candidates&attempt=' . $id . '&graded=1' ) );
		exit;
	}
);

/**
 * Deletes candidates and their answers. Real candidates need clpt_delete_candidates;
 * test attempts can also be deleted by whoever manages tests.
 *
 * @param int[] $ids Attempts.
 * @return int Number deleted.
 */
function clpt_delete_attempts( $ids ) {
	return clpt_delete_attempts_by_id( $ids );
}

add_action(
	'admin_post_clpt_delete',
	function () {
		global $wpdb;
		if ( ! current_user_can( 'clpt_delete_candidates' ) && ! current_user_can( 'edit_clpt_tests' ) ) {
			wp_die( esc_html__( 'Non hai il permesso di eliminare candidati.', 'clidante-placement' ), 403 );
		}
		check_admin_referer( 'clpt_delete' );
		$ids = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_values( array_filter( array_map( 'absint', array_filter( wp_unslash( $_POST['ids'] ), 'is_scalar' ) ) ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- absint.
		if ( $ids && ! current_user_can( 'clpt_delete_candidates' ) ) {
			// Without the delete capability only test attempts can go.
			$t    = clpt_tables();
			$in   = implode( ',', $ids );
			$real = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t['attempts']} WHERE is_test = 0 AND id IN ({$in})" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integers only.
			if ( $real ) {
				wp_die( esc_html__( 'Non hai il permesso di eliminare candidati.', 'clidante-placement' ), 403 );
			}
		}
		$n = clpt_delete_attempts( $ids );
		wp_safe_redirect( admin_url( 'edit.php?post_type=clpt_test&page=clpt-candidates&deleted=' . $n . ( current_user_can( 'clpt_delete_candidates' ) ? '' : '&kind=test' ) ) );
		exit;
	}
);
