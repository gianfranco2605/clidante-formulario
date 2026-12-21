<?php
/**
 * Dashboard area «Test di livello».
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stops the request when the user lacks a capability.
 *
 * @param string $cap Capability.
 */
function clpt_require_cap( $cap ) {
	if ( ! current_user_can( $cap ) ) {
		wp_die( esc_html__( 'Non hai il permesso di vedere questa pagina.', 'clidante-placement' ), 403 );
	}
}
