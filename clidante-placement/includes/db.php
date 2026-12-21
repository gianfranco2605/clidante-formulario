<?php
/**
 * Tables, activation and deactivation.
 *
 * Personal data of the candidates live only in these two tables:
 * no IP address, no user agent.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Table names.
 *
 * @return array{attempts:string,answers:string}
 */
function clpt_tables() {
	global $wpdb;
	return array(
		'attempts' => $wpdb->prefix . 'clpt_attempts',
		'answers'  => $wpdb->prefix . 'clpt_answers',
	);
}

/**
 * Creates or updates the tables, the roles and the rewrite rule.
 */
function clpt_activate() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset = $wpdb->get_charset_collate();
	$t       = clpt_tables();

	dbDelta(
		"CREATE TABLE {$t['attempts']} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		test_id BIGINT UNSIGNED NOT NULL,
		created_at DATETIME NOT NULL,
		lang VARCHAR(5) NOT NULL DEFAULT '',
		name VARCHAR(200) NOT NULL DEFAULT '',
		email VARCHAR(200) NOT NULL DEFAULT '',
		studies TEXT NULL,
		notice_version VARCHAR(20) NOT NULL DEFAULT '',
		consent_at DATETIME NULL,
		auto_points DECIMAL(6,1) NOT NULL DEFAULT 0,
		manual_points DECIMAL(6,1) NOT NULL DEFAULT 0,
		total DECIMAL(6,1) NOT NULL DEFAULT 0,
		max_points DECIMAL(6,1) NOT NULL DEFAULT 0,
		level_estimated VARCHAR(10) NOT NULL DEFAULT '',
		level_assigned VARCHAR(10) NOT NULL DEFAULT '',
		status VARCHAR(20) NOT NULL DEFAULT 'da_correggere',
		note TEXT NULL,
		graded_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
		graded_at DATETIME NULL,
		is_test TINYINT(1) NOT NULL DEFAULT 0,
		qhash VARCHAR(32) NOT NULL DEFAULT '',
		PRIMARY KEY  (id),
		KEY test_created (test_id, created_at),
		KEY email (email(64)),
		KEY status (status)
		) {$charset};"
	);

	dbDelta(
		"CREATE TABLE {$t['answers']} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		attempt_id BIGINT UNSIGNED NOT NULL,
		question_key VARCHAR(64) NOT NULL,
		answer TEXT NULL,
		status VARCHAR(10) NOT NULL DEFAULT 'empty',
		points DECIMAL(5,1) NOT NULL DEFAULT 0,
		manual TINYINT(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY attempt_q (attempt_id, question_key),
		KEY question_key (question_key)
		) {$charset};"
	);

	clpt_install_roles();
	if ( function_exists( 'clpt_register_rewrite' ) ) {
		clpt_register_rewrite();
	}
	flush_rewrite_rules( false );
	update_option( 'clpt_db_version', CLPT_DB_VERSION );
}

/**
 * Deactivation: only the rewrite rules are refreshed. Data and roles stay.
 */
function clpt_deactivate() {
	wp_clear_scheduled_hook( 'clpt_daily_purge' );
	flush_rewrite_rules( false );
}

/**
 * Updates tables and roles when CLPT_DB_VERSION changes, without reactivating.
 */
add_action(
	'admin_init',
	function () {
		// Only a real dashboard visit of someone who can activate plugins, never AJAX or anonymous requests.
		if ( get_option( 'clpt_db_version' ) !== CLPT_DB_VERSION && ! wp_doing_ajax() && current_user_can( 'activate_plugins' ) ) {
			clpt_activate();
		}
	}
);

/**
 * Number of candidates of a test (0 when the table does not exist yet).
 *
 * @param int $test_id Test.
 * @return int
 */
function clpt_count_attempts( $test_id ) {
	global $wpdb;
	if ( get_option( 'clpt_db_version' ) === false ) {
		return 0;
	}
	$t = clpt_tables();
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t['attempts']} WHERE test_id = %d", (int) $test_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}
