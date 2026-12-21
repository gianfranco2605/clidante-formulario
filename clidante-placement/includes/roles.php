<?php
/**
 * Capabilities and the «Correttore test di livello» role.
 *
 * The questionnaire role (clsv_teacher) gets no clpt_ capability.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Capabilities of the clpt_test post type.
 *
 * @return string[]
 */
function clpt_test_caps() {
	return array(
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
	);
}

/**
 * Every capability of the plugin.
 *
 * @return string[]
 */
function clpt_caps() {
	return array_merge(
		clpt_test_caps(),
		array(
			'clpt_view_stats',
			'clpt_view_candidates',
			'clpt_grade',
			'clpt_delete_candidates',
		)
	);
}

/**
 * Administrator: every capability. Grader: everything except deleting candidates.
 */
function clpt_install_roles() {
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( clpt_caps() as $cap ) {
			$admin->add_cap( $cap );
		}
	}
	$grader = array( 'read' => true );
	foreach ( clpt_caps() as $cap ) {
		if ( 'clpt_delete_candidates' !== $cap ) {
			$grader[ $cap ] = true;
		}
	}
	remove_role( 'clpt_grader' );
	add_role( 'clpt_grader', __( 'Correttore test di livello', 'clidante-placement' ), $grader );
}

/**
 * The grader goes straight to the placement test area after login.
 */
add_filter(
	'login_redirect',
	function ( $redirect, $requested, $user ) {
		if ( $user instanceof WP_User && in_array( 'clpt_grader', (array) $user->roles, true ) ) {
			return admin_url( 'edit.php?post_type=clpt_test' );
		}
		return $redirect;
	},
	10,
	3
);

/**
 * WooCommerce sends users who cannot edit posts to «My account» and hides the
 * admin bar: graders must reach the dashboard. Shop customers stay excluded.
 *
 * @param bool $block Whether WooCommerce blocks the dashboard.
 * @return bool
 */
function clpt_allow_grader_admin( $block ) {
	if ( $block ) {
		foreach ( array( 'edit_clpt_tests', 'clpt_view_candidates', 'clpt_view_stats', 'clpt_grade' ) as $cap ) {
			if ( current_user_can( $cap ) ) {
				return false;
			}
		}
	}
	return $block;
}
add_filter( 'woocommerce_prevent_admin_access', 'clpt_allow_grader_admin' );
add_filter( 'woocommerce_disable_admin_bar', 'clpt_allow_grader_admin' );

/**
 * Italian dashboard for new graders when the profile language is the site default
 * (the school site defaults to English). An explicit profile language is kept.
 */
add_action(
	'set_user_role',
	function ( $user_id, $role ) {
		if ( 'clpt_grader' === $role && '' === (string) get_user_meta( $user_id, 'locale', true ) && in_array( 'it_IT', get_available_languages(), true ) ) {
			update_user_meta( $user_id, 'locale', 'it_IT' );
		}
	},
	10,
	2
);

/**
 * «Anche correttore test di livello»: a box in the profile of another user, for whoever can
 * change roles. It adds the grader role on top of the main role (e.g. «Insegnante questionari»),
 * so one person can work on both plugins without a role plugin or wp-cli.
 *
 * @param WP_User $user User being edited.
 */
function clpt_extra_role_field( $user ) {
	if ( ! current_user_can( 'promote_user', $user->ID ) || in_array( 'administrator', (array) $user->roles, true ) || ! get_role( 'clpt_grader' ) ) {
		return;
	}
	$roles = (array) $user->roles;
	// The main role is the first one: when it is already the grader role the box is not needed.
	if ( $roles && 'clpt_grader' === reset( $roles ) ) {
		return;
	}
	wp_nonce_field( 'clpt_extra_role_' . $user->ID, 'clpt_extra_role_nonce' );
	echo '<h2>' . esc_html__( 'Test di livello', 'clidante-placement' ) . '</h2><table class="form-table" role="presentation"><tr><th scope="row">' . esc_html__( 'Ruolo aggiuntivo', 'clidante-placement' ) . '</th><td>';
	echo '<label><input type="checkbox" name="clpt_extra_grader" value="1"' . checked( in_array( 'clpt_grader', $roles, true ), true, false ) . '> ' . esc_html__( 'Anche correttore test di livello', 'clidante-placement' ) . '</label>';
	echo '<p class="description">' . esc_html__( 'Si aggiunge al ruolo scelto sopra: per esempio un insegnante dei questionari che corregge anche i test di livello. Per un correttore che fa solo questo, scegli invece «Correttore test di livello» come ruolo.', 'clidante-placement' ) . '</p></td></tr></table>';
}
add_action( 'edit_user_profile', 'clpt_extra_role_field' );

/**
 * Saves the box. Runs on profile_update, after WordPress has set the main role (which removes
 * every other role), so the extra role is added back here when the box is ticked.
 *
 * @param int $user_id User.
 */
function clpt_extra_role_save( $user_id ) {
	if ( ! isset( $_POST['clpt_extra_role_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['clpt_extra_role_nonce'] ) ), 'clpt_extra_role_' . $user_id ) ) {
		return;
	}
	if ( ! current_user_can( 'promote_user', $user_id ) || ! get_role( 'clpt_grader' ) ) {
		return;
	}
	$user  = get_userdata( $user_id );
	$roles = $user ? (array) $user->roles : array();
	if ( ! $user || in_array( 'administrator', $roles, true ) || ( $roles && 'clpt_grader' === reset( $roles ) ) ) {
		return;
	}
	$want = ! empty( $_POST['clpt_extra_grader'] );
	$has  = in_array( 'clpt_grader', $roles, true );
	if ( $want && ! $has ) {
		$user->add_role( 'clpt_grader' );
	} elseif ( ! $want && $has ) {
		$user->remove_role( 'clpt_grader' );
	}
}
add_action( 'profile_update', 'clpt_extra_role_save' );
