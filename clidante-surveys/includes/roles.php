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
 * Aggiorna ruoli e tabelle quando cambia CLSV_DB_VERSION (anche senza riattivare).
 * Se una versione cambia solo i ruoli o le tabelle, va alzata anche quella costante.
 */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'clsv_db_version' ) !== CLSV_DB_VERSION ) {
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

/**
 * WooCommerce manda alla pagina "Il mio account" chi non può modificare articoli
 * e gli nasconde la barra di amministrazione: l'insegnante deve invece entrare
 * nei questionari. Gli altri utenti (es. clienti del negozio) restano esclusi.
 */
function clsv_allow_teacher_admin( $block ) {
	if ( $block && current_user_can( 'edit_clsv_surveys' ) ) {
		return false;
	}
	return $block;
}
add_filter( 'woocommerce_prevent_admin_access', 'clsv_allow_teacher_admin' );
add_filter( 'woocommerce_disable_admin_bar', 'clsv_allow_teacher_admin' );

/**
 * Bacheca in italiano per i nuovi insegnanti, se la lingua del profilo è
 * "predefinita del sito" (sul sito della scuola la lingua predefinita è l'inglese).
 * Una lingua scelta esplicitamente nel profilo non viene toccata.
 */
add_action(
	'set_user_role',
	function ( $user_id, $role ) {
		if ( 'clsv_teacher' === $role && '' === (string) get_user_meta( $user_id, 'locale', true ) && in_array( 'it_IT', get_available_languages(), true ) ) {
			update_user_meta( $user_id, 'locale', 'it_IT' );
		}
	},
	10,
	2
);
