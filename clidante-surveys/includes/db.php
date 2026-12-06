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

	clsv_install_roles();
	update_option( 'clsv_db_version', CLSV_VERSION );
}
