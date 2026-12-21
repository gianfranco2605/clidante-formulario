<?php
/**
 * «Test di livello → Impostazioni» (administrators only): Turnstile keys.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'edit.php?post_type=clpt_test',
			__( 'Impostazioni', 'clidante-placement' ),
			__( 'Impostazioni', 'clidante-placement' ),
			'manage_options',
			'clpt-settings',
			'clpt_settings_page',
			90
		);
	}
);

/**
 * Settings page.
 */
function clpt_settings_page() {
	clpt_require_cap( 'manage_options' );
	$keys     = clpt_turnstile_keys();
	$own_site = (string) get_option( 'clpt_turnstile_sitekey', '' );
	$has_own  = '' !== (string) get_option( 'clpt_turnstile_secret', '' );

	echo '<div class="wrap"><h1>' . esc_html__( 'Impostazioni del test di livello', 'clidante-placement' ) . '</h1>';
	if ( isset( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Impostazioni salvate.', 'clidante-placement' ) . '</p></div>';
	}
	echo '<h2>Cloudflare Turnstile</h2><p>';
	if ( 'plugin' === $keys['source'] ) {
		esc_html_e( 'Stato: attivo con le chiavi inserite qui.', 'clidante-placement' );
	} elseif ( 'cf7' === $keys['source'] ) {
		esc_html_e( 'Stato: attivo con le chiavi già configurate in Contact Form 7. Non serve inserire niente qui.', 'clidante-placement' );
	} else {
		esc_html_e( 'Stato: non attivo. Il test è protetto solo da honeypot e limite di invii.', 'clidante-placement' );
	}
	echo '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'clpt_settings' );
	echo '<input type="hidden" name="action" value="clpt_settings"><table class="form-table" role="presentation">';
	echo '<tr><th scope="row"><label for="clpt-ts-site">' . esc_html__( 'Site key', 'clidante-placement' ) . '</label></th><td><input type="text" class="regular-text" id="clpt-ts-site" name="sitekey" value="' . esc_attr( $own_site ) . '" autocomplete="off"></td></tr>';
	echo '<tr><th scope="row"><label for="clpt-ts-secret">' . esc_html__( 'Secret key', 'clidante-placement' ) . '</label></th><td><input type="password" class="regular-text" id="clpt-ts-secret" name="secret" value="" autocomplete="new-password" placeholder="' . esc_attr( $has_own ? __( 'Salvata (lascia vuoto per non cambiarla)', 'clidante-placement' ) : '' ) . '"></td></tr>';
	echo '<tr><th scope="row"></th><td><label><input type="checkbox" name="clear" value="1"> ' . esc_html__( 'Rimuovi le chiavi del plugin', 'clidante-placement' ) . '</label></td></tr>';
	echo '</table>';
	submit_button( __( 'Salva', 'clidante-placement' ) );
	echo '</form></div>';
}

add_action(
	'admin_post_clpt_settings',
	function () {
		clpt_require_cap( 'manage_options' );
		check_admin_referer( 'clpt_settings' );
		if ( ! empty( $_POST['clear'] ) ) {
			delete_option( 'clpt_turnstile_sitekey' );
			delete_option( 'clpt_turnstile_secret' );
		} else {
			$site   = isset( $_POST['sitekey'] ) ? sanitize_text_field( wp_unslash( $_POST['sitekey'] ) ) : '';
			$secret = isset( $_POST['secret'] ) ? sanitize_text_field( wp_unslash( $_POST['secret'] ) ) : '';
			update_option( 'clpt_turnstile_sitekey', $site, false );
			if ( '' !== $secret ) {
				update_option( 'clpt_turnstile_secret', $secret, false );
			}
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=clpt_test&page=clpt-settings&updated=1' ) );
		exit;
	}
);
