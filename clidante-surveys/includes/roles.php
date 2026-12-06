<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Permessi del plugin. Il post type usa capability proprie, così
 * l'"Insegnante questionari" può gestire solo i questionari.
 */
function clsv_caps() {
	return array(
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
}

function clsv_install_roles() {
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( clsv_caps() as $cap ) {
			$admin->add_cap( $cap );
		}
	}
	$teacher_caps = array( 'read' => true );
	foreach ( clsv_caps() as $cap ) {
		$teacher_caps[ $cap ] = true;
	}
	remove_role( 'clsv_teacher' );
	add_role( 'clsv_teacher', __( 'Insegnante questionari', 'clidante-surveys' ), $teacher_caps );
}

/**
 * Aggiorna ruoli e tabelle quando cambia la versione (anche senza riattivare).
 */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'clsv_db_version' ) !== CLSV_VERSION ) {
			clsv_activate();
		}
	}
);

/**
 * L'insegnante entra direttamente nei questionari, senza bacheca.
 */
add_filter(
	'login_redirect',
	function ( $redirect, $requested, $user ) {
		if ( $user instanceof WP_User && in_array( 'clsv_teacher', (array) $user->roles, true ) ) {
			return admin_url( 'edit.php?post_type=clsv_survey' );
		}
		return $redirect;
	},
	10,
	3
);
