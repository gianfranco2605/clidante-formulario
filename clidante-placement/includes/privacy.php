<?php
/**
 * Privacy: retention purge, personal data exporter and eraser (Tools → Export/Erase Personal Data),
 * privacy policy suggestion, history of the notice versions.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deletes the candidates older than the retention period of their test (0 months = never).
 * Test attempts follow the same rule.
 *
 * @return int Number of candidates deleted.
 */
function clpt_purge_expired() {
	global $wpdb;
	$t       = clpt_tables();
	$deleted = 0;
	$tests   = $wpdb->get_col( "SELECT DISTINCT test_id FROM {$t['attempts']}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( $tests as $test_id ) {
		$test_id = (int) $test_id;
		// A deleted test keeps the default period.
		$months = 'clpt_test' === get_post_type( $test_id ) ? (int) clpt_get_settings( $test_id )['retention_months'] : (int) clpt_default_settings()['retention_months'];
		if ( $months <= 0 ) {
			continue;
		}
		$limit = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $months . ' months', time() ) );
		do {
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t['attempts']} WHERE test_id = %d AND created_at < %s LIMIT 500", $test_id, $limit ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$n = $ids ? clpt_delete_attempts_by_id( $ids ) : 0;
			if ( ! $n ) {
				break; // Nothing left, or the delete failed: never loop on the same rows.
			}
			$deleted += $n;
		} while ( count( $ids ) === 500 );
	}
	update_option( 'clpt_last_purge', time(), false );
	return $deleted;
}

/**
 * Deletes attempts and their answers (integers only).
 *
 * @param int[] $ids Attempts.
 * @return int
 */
function clpt_delete_attempts_by_id( $ids ) {
	global $wpdb;
	$t   = clpt_tables();
	$ids = array_values( array_filter( array_map( 'absint', (array) $ids ) ) );
	if ( ! $ids ) {
		return 0;
	}
	$in = implode( ',', $ids );
	$wpdb->query( "DELETE FROM {$t['answers']} WHERE attempt_id IN ({$in})" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integers only.
	return (int) $wpdb->query( "DELETE FROM {$t['attempts']} WHERE id IN ({$in})" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integers only.
}

// Daily purge: with WP-Cron and, if cron is off, on the first dashboard visit of the day.
add_action( 'clpt_daily_purge', 'clpt_purge_expired' );
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'clpt_daily_purge' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'clpt_daily_purge' );
		}
	}
);
add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || ! current_user_can( 'clpt_view_candidates' ) ) {
			return;
		}
		if ( time() - (int) get_option( 'clpt_last_purge', 0 ) > DAY_IN_SECONDS ) {
			clpt_purge_expired();
		}
	}
);

/**
 * Attempts of an email address (case ignored), a page at a time.
 *
 * @param string $email Email.
 * @param int    $page  Page, from 1.
 * @param int    $per   Per page.
 * @return array
 */
function clpt_attempts_by_email( $email, $page = 1, $per = 20 ) {
	global $wpdb;
	$t = clpt_tables();
	return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t['attempts']} WHERE email = %s ORDER BY id LIMIT %d OFFSET %d", $email, $per, ( max( 1, $page ) - 1 ) * $per ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * Personal data exporter.
 *
 * @param string $email Email.
 * @param int    $page  Page.
 * @return array
 */
function clpt_privacy_export( $email, $page = 1 ) {
	global $wpdb;
	$t     = clpt_tables();
	$per   = 20;
	$items = array();
	$rows  = is_email( $email ) ? clpt_attempts_by_email( $email, (int) $page, $per ) : array();
	foreach ( $rows as $a ) {
		$questions = clpt_sanitize_questions( clpt_get_questions( (int) $a['test_id'] ) );
		$answers   = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT question_key, answer, points FROM {$t['answers']} WHERE attempt_id = %d", $a['id'] ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$answers[ $r['question_key'] ] = $r;
		}
		$data = array(
			array(
				'name'  => __( 'Test', 'clidante-placement' ),
				'value' => get_the_title( (int) $a['test_id'] ),
			),
			array(
				'name'  => __( 'Data', 'clidante-placement' ),
				'value' => get_date_from_gmt( $a['created_at'], 'd/m/Y H:i' ),
			),
			array(
				'name'  => __( 'Nome', 'clidante-placement' ),
				'value' => $a['name'],
			),
			array(
				'name'  => __( 'Email', 'clidante-placement' ),
				'value' => $a['email'],
			),
			array(
				'name'  => __( 'Studi precedenti', 'clidante-placement' ),
				'value' => $a['studies'],
			),
			array(
				'name'  => __( 'Lingua dell\'interfaccia', 'clidante-placement' ),
				'value' => strtoupper( $a['lang'] ),
			),
			array(
				'name'  => __( 'Informativa', 'clidante-placement' ),
				'value' => sprintf( /* translators: 1: version, 2: date */ __( 'versione %1$s, presa visione il %2$s', 'clidante-placement' ), $a['notice_version'], $a['consent_at'] ? get_date_from_gmt( $a['consent_at'], 'd/m/Y H:i' ) : '—' ),
			),
			array(
				'name'  => __( 'Punti', 'clidante-placement' ),
				'value' => clpt_half( $a['total'], 100000 ) . ' / ' . clpt_half( $a['max_points'], 100000 ),
			),
			array(
				'name'  => __( 'Livello stimato', 'clidante-placement' ),
				'value' => $a['level_estimated'],
			),
			array(
				'name'  => __( 'Livello assegnato', 'clidante-placement' ),
				'value' => $a['level_assigned'],
			),
			array(
				'name'  => __( 'Nota della scuola', 'clidante-placement' ),
				'value' => (string) $a['note'],
			),
		);
		foreach ( $questions as $i => $q ) {
			$r = isset( $answers[ $q['key'] ] ) ? $answers[ $q['key'] ] : null;
			$v = $r ? (string) $r['answer'] : '';
			if ( 'choice' === $q['type'] && '' !== $v && isset( $q['options'][ (int) $v ] ) ) {
				$v = $q['options'][ (int) $v ];
			}
			$data[] = array(
				/* translators: %d: question number */
				'name'  => sprintf( __( 'Risposta %d', 'clidante-placement' ), $i + 1 ),
				'value' => '' !== $v ? $v : '—',
			);
		}
		$known = array_flip( wp_list_pluck( $questions, 'key' ) );
		foreach ( $answers as $k => $r ) {
			if ( ! isset( $known[ $k ] ) && '' !== (string) $r['answer'] ) {
				$data[] = array(
					/* translators: %s: question key */
					'name'  => sprintf( __( 'Risposta (domanda %s, non più nel test)', 'clidante-placement' ), $k ),
					'value' => (string) $r['answer'],
				);
			}
		}
		$items[] = array(
			'group_id'          => 'clpt-attempts',
			'group_label'       => __( 'Test di livello', 'clidante-placement' ),
			'group_description' => __( 'I test di livello inviati con questa email.', 'clidante-placement' ),
			'item_id'           => 'clpt-attempt-' . (int) $a['id'],
			'data'              => $data,
		);
	}
	return array(
		'data' => $items,
		'done' => count( $rows ) < $per,
	);
}

/**
 * Personal data eraser: removes the candidates of that email with their answers.
 *
 * @param string $email Email.
 * @param int    $page  Page (unused: always the first page, which shrinks).
 * @return array
 */
function clpt_privacy_erase( $email, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	$rows    = is_email( $email ) ? clpt_attempts_by_email( $email, 1, 100 ) : array();
	$removed = $rows ? clpt_delete_attempts_by_id( wp_list_pluck( $rows, 'id' ) ) : 0;
	return array(
		'items_removed'  => $removed > 0,
		'items_retained' => false,
		'messages'       => array(),
		'done'           => count( $rows ) < 100 || ! $removed,
	);
}

add_filter(
	'wp_privacy_personal_data_exporters',
	function ( $list ) {
		$list['clidante-placement'] = array(
			'exporter_friendly_name' => __( 'Test di livello', 'clidante-placement' ),
			'callback'               => 'clpt_privacy_export',
		);
		return $list;
	}
);
add_filter(
	'wp_privacy_personal_data_erasers',
	function ( $list ) {
		$list['clidante-placement'] = array(
			'eraser_friendly_name' => __( 'Test di livello', 'clidante-placement' ),
			'callback'             => 'clpt_privacy_erase',
		);
		return $list;
	}
);

// Text suggested for the site's privacy policy (Settings → Privacy → Policy guide).
add_action(
	'admin_init',
	function () {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			__( 'Test di livello', 'clidante-placement' ),
			'<p>' . esc_html__( 'Chi fa il test di livello inserisce nome, email e studi precedenti e risponde alle domande del test. La scuola usa questi dati solo per valutare il livello di italiano e per contattare la persona. Non vengono salvati indirizzi IP né dati del browser. I dati sono visibili solo allo staff incaricato della correzione e vengono cancellati in automatico dopo il periodo indicato nelle impostazioni del test (di serie 12 mesi). Su richiesta la scuola li esporta o li cancella dagli strumenti privacy di WordPress.', 'clidante-placement' ) . '</p>'
		);
	}
);

/**
 * Keeps the text of every notice version, and moves the version on when the text changes
 * but the version was left as it was.
 *
 * @param array $old Settings before the save.
 * @param array $new Settings being saved.
 * @param int   $test_id Test.
 * @return array Settings to save.
 */
function clpt_version_notice( $old, $new, $test_id ) {
	$history = get_post_meta( $test_id, '_clpt_notice_history', true );
	$history = is_array( $history ) ? $history : array();
	// A version already used with another text is never rewritten: the text changed, so the version moves on.
	$taken = ( $old['notice'] !== $new['notice'] && $old['notice_version'] === $new['notice_version'] )
		|| ( isset( $history[ $new['notice_version'] ] ) && $history[ $new['notice_version'] ]['text'] !== $new['notice'] );
	if ( $taken ) {
		$next = ctype_digit( $new['notice_version'] ) ? (string) ( (int) $new['notice_version'] + 1 ) : clpt_clean_line( $new['notice_version'] . '.1', 20 );
		if ( isset( $history[ $next ] ) || strlen( $next ) > 20 || $next === $new['notice_version'] ) {
			$max = 0;
			foreach ( array_merge( array_keys( $history ), array( $old['notice_version'] ) ) as $v ) {
				$max = ctype_digit( (string) $v ) ? max( $max, (int) $v ) : $max;
			}
			$next = (string) ( $max + 1 );
		}
		$new['notice_version'] = $next;
	}
	if ( ! isset( $history[ $old['notice_version'] ] ) ) {
		$history[ $old['notice_version'] ] = array(
			'text' => $old['notice'],
			'from' => '',
		);
	}
	if ( ! isset( $history[ $new['notice_version'] ] ) || $history[ $new['notice_version'] ]['text'] !== $new['notice'] ) {
		$history[ $new['notice_version'] ] = array(
			'text' => $new['notice'],
			'from' => current_time( 'mysql', true ),
		);
	}
	update_post_meta( $test_id, '_clpt_notice_history', wp_slash( $history ) );
	return $new;
}
