<?php
/**
 * Pulizia alla cancellazione del plugin dalla schermata Plugin.
 * Elimina questionari, risposte, contatori, ruolo e opzioni del plugin.
 * Per conservare i dati: define( 'CLSV_KEEP_DATA', true ); in wp-config.php.
 * La pagina con lo shortcode non viene toccata.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( defined( 'CLSV_KEEP_DATA' ) && CLSV_KEEP_DATA ) {
	return;
}

global $wpdb;

// Questionari (con i loro meta: domande e codice del link).
$surveys = get_posts(
	array(
		'post_type'      => 'clsv_survey',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	)
);
foreach ( $surveys as $survey_id ) {
	wp_delete_post( (int) $survey_id, true );
}

// Tabelle delle risposte e dei contatori.
foreach ( array( 'clsv_responses', 'clsv_answers', 'clsv_visits' ) as $table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
}

// Permessi dell'amministratore e ruolo dell'insegnante.
$caps = array(
	'edit_clsv_surveys',
	'edit_others_clsv_surveys',
	'edit_published_clsv_surveys',
	'edit_private_clsv_surveys',
	'publish_clsv_surveys',
	'read_private_clsv_surveys',
	'delete_clsv_surveys',
	'delete_others_clsv_surveys',
	'delete_published_clsv_surveys',
	'delete_private_clsv_surveys',
	'clsv_view_stats',
);
$admin = get_role( 'administrator' );
if ( $admin ) {
	foreach ( $caps as $cap ) {
		$admin->remove_cap( $cap );
	}
}
remove_role( 'clsv_teacher' );

// Opzioni e contatori temporanei.
foreach ( array( 'clsv_db_version', 'clsv_visits_since', 'clsv_page_id', 'clsv_turnstile_sitekey', 'clsv_turnstile_secret' ) as $option ) {
	delete_option( $option );
}
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_clsv\_%' OR option_name LIKE '\_transient\_timeout\_clsv\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
