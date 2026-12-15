<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Crea le tabelle delle risposte (anonime: nessun IP, nessun dato personale).
 */
function clsv_activate() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset = $wpdb->get_charset_collate();
	$resp    = $wpdb->prefix . 'clsv_responses';
	$ans     = $wpdb->prefix . 'clsv_answers';

	dbDelta( "CREATE TABLE {$resp} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		survey_id BIGINT UNSIGNED NOT NULL,
		lang VARCHAR(5) NOT NULL DEFAULT '',
		created_at DATETIME NOT NULL,
		is_test TINYINT(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY survey_created (survey_id, created_at)
	) {$charset};" );

	dbDelta( "CREATE TABLE {$ans} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		response_id BIGINT UNSIGNED NOT NULL,
		question_key VARCHAR(64) NOT NULL,
		value_num TINYINT NULL,
		value_text TEXT NULL,
		PRIMARY KEY  (id),
		KEY response_q (response_id, question_key),
		KEY question_key (question_key)
	) {$charset};" );

	// Percorso degli studenti: solo contatori per giorno (quanti hanno aperto,
	// iniziato, raggiunto ogni parte). Nessun identificativo, IP, cookie o lingua.
	$visits = $wpdb->prefix . 'clsv_visits';
	dbDelta( "CREATE TABLE {$visits} (
		survey_id BIGINT UNSIGNED NOT NULL,
		day DATE NOT NULL,
		event VARCHAR(16) NOT NULL,
		hits INT UNSIGNED NOT NULL DEFAULT 0,
		PRIMARY KEY  (survey_id,day,event)
	) {$charset};" );
	if ( ! get_option( 'clsv_visits_since' ) ) {
		update_option( 'clsv_visits_since', current_time( 'Y-m-d' ), false );
	}

	clsv_install_roles();
	clsv_register_rewrite();
	flush_rewrite_rules( false );
	update_option( 'clsv_db_version', CLSV_DB_VERSION );
}
