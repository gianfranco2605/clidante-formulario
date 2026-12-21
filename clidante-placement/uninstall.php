<?php
/**
 * Cleanup when the plugin is deleted from the Plugins screen.
 *
 * Deletes only what belongs to the placement test: tests, the two tables,
 * capabilities, the grader role, options and transients with the clpt_ prefix.
 * The questionnaire (clidante-surveys, clsv_) is never touched.
 * To keep the data: define( 'CLPT_KEEP_DATA', true ); in wp-config.php.
 *
 * @package clidante-placement
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

wp_clear_scheduled_hook( 'clpt_daily_purge' );

if ( defined( 'CLPT_KEEP_DATA' ) && CLPT_KEEP_DATA ) {
	return;
}

global $wpdb;

// Tests, with their meta (questions, keys, settings, link code).
$clpt_tests = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'clpt_test' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
foreach ( $clpt_tests as $clpt_test_id ) {
	wp_delete_post( (int) $clpt_test_id, true );
}

// Candidates and answers.
foreach ( array( 'clpt_attempts', 'clpt_answers' ) as $clpt_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$clpt_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
}

// Capabilities on every role (administrator and any role a role manager gave them to), then the grader role.
$clpt_caps = array(
	'edit_clpt_tests',
	'edit_others_clpt_tests',
	'edit_published_clpt_tests',
	'edit_private_clpt_tests',
	'publish_clpt_tests',
	'read_private_clpt_tests',
	'delete_clpt_tests',
	'delete_others_clpt_tests',
	'delete_published_clpt_tests',
	'delete_private_clpt_tests',
	'clpt_view_stats',
	'clpt_view_candidates',
	'clpt_grade',
	'clpt_delete_candidates',
);
remove_role( 'clpt_grader' );
foreach ( wp_roles()->role_objects as $clpt_role ) {
	foreach ( $clpt_caps as $clpt_cap ) {
		if ( $clpt_role->has_cap( $clpt_cap ) ) {
			$clpt_role->remove_cap( $clpt_cap );
		}
	}
}

// Options and transients.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'clpt\_%' OR option_name LIKE '\_transient\_clpt\_%' OR option_name LIKE '\_transient\_timeout\_clpt\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
wp_cache_delete( 'alloptions', 'options' );
