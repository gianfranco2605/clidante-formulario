<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pulsante "Crea dal modello Md-10.1" sopra l'elenco dei questionari.
 */
add_action(
	'admin_notices',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-clsv_survey' !== $screen->id || ! current_user_can( 'edit_clsv_surveys' ) ) {
			return;
		}
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=clsv_from_md101' ), 'clsv_from_md101' );
		echo '<div class="notice notice-info"><p>';
		echo esc_html__( 'Vuoi partire dal questionario di qualità CLIDA già pronto in 4 lingue?', 'clidante-surveys' ) . ' ';
		echo '<a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Crea dal modello Md-10.1', 'clidante-surveys' ) . '</a>';
		echo '</p></div>';
	}
);

add_action(
	'admin_post_clsv_from_md101',
	function () {
		if ( ! current_user_can( 'edit_clsv_surveys' ) ) {
			wp_die( esc_html__( 'Permesso negato.', 'clidante-surveys' ), 403 );
		}
		check_admin_referer( 'clsv_from_md101' );
		$id = clsv_create_from_md101();
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . (int) $id . '&action=edit' ) );
		exit;
	}
);
