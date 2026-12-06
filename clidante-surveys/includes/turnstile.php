<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Chiavi Cloudflare Turnstile.
 * Ordine: impostazioni del plugin, poi chiavi già configurate in Contact Form 7.
 * Senza chiavi la protezione resta honeypot + limite di invii.
 *
 * @return array{sitekey:string,secret:string,source:string}
 */
function clsv_turnstile_keys() {
	$sitekey = (string) get_option( 'clsv_turnstile_sitekey', '' );
	$secret  = (string) get_option( 'clsv_turnstile_secret', '' );
	if ( $sitekey && $secret ) {
		return array( 'sitekey' => $sitekey, 'secret' => $secret, 'source' => 'plugin' );
	}
	if ( class_exists( 'WPCF7_Turnstile' ) ) {
		$cf7     = WPCF7_Turnstile::get_instance();
		$sitekey = (string) $cf7->get_sitekey();
		$secret  = (string) $cf7->get_secret( $sitekey );
		if ( $sitekey && $secret ) {
			return array( 'sitekey' => $sitekey, 'secret' => $secret, 'source' => 'cf7' );
		}
	}
	return array( 'sitekey' => '', 'secret' => '', 'source' => '' );
}

/**
 * Verifica il token presso Cloudflare. Non invia l'IP dello studente.
 */
function clsv_turnstile_verify( $token ) {
	$keys = clsv_turnstile_keys();
	if ( ! $keys['secret'] ) {
		return true; // Turnstile non configurato.
	}
	if ( ! is_string( $token ) || '' === $token || strlen( $token ) > 2048 ) {
		return false;
	}
	$res = wp_remote_post(
		'https://challenges.cloudflare.com/turnstile/v0/siteverify',
		array(
			'timeout' => 10,
			'body'    => array(
				'secret'   => $keys['secret'],
				'response' => $token,
			),
		)
	);
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'Clidante Surveys: verifica Turnstile non riuscita: ' . ( is_wp_error( $res ) ? $res->get_error_message() : wp_remote_retrieve_response_code( $res ) ) ); // phpcs:ignore
		}
		return false;
	}
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	return is_array( $body ) && ! empty( $body['success'] );
}

/**
 * Pagina Impostazioni (solo amministratori).
 */
add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'edit.php?post_type=clsv_survey',
			__( 'Impostazioni', 'clidante-surveys' ),
			__( 'Impostazioni', 'clidante-surveys' ),
			'manage_options',
			'clsv-settings',
			'clsv_settings_page'
		);
	}
);

function clsv_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permesso negato.', 'clidante-surveys' ), 403 );
	}
	$keys     = clsv_turnstile_keys();
	$own_site = (string) get_option( 'clsv_turnstile_sitekey', '' );
	$has_own  = '' !== (string) get_option( 'clsv_turnstile_secret', '' );

	echo '<div class="wrap"><h1>' . esc_html__( 'Impostazioni questionari', 'clidante-surveys' ) . '</h1>';
	if ( isset( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Impostazioni salvate.', 'clidante-surveys' ) . '</p></div>';
	}

	echo '<h2>Cloudflare Turnstile</h2><p>';
	if ( 'plugin' === $keys['source'] ) {
		esc_html_e( 'Stato: attivo con le chiavi inserite qui.', 'clidante-surveys' );
	} elseif ( 'cf7' === $keys['source'] ) {
		esc_html_e( 'Stato: attivo con le chiavi già configurate in Contact Form 7. Non serve inserire niente qui.', 'clidante-surveys' );
	} else {
		esc_html_e( 'Stato: non attivo. Il modulo è protetto solo da honeypot e limite di invii.', 'clidante-surveys' );
	}
	echo '</p>';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'clsv_settings' );
	echo '<input type="hidden" name="action" value="clsv_settings">';
	echo '<table class="form-table" role="presentation">';
	echo '<tr><th scope="row"><label for="clsv-ts-site">' . esc_html__( 'Site key', 'clidante-surveys' ) . '</label></th><td><input type="text" class="regular-text" id="clsv-ts-site" name="sitekey" value="' . esc_attr( $own_site ) . '" autocomplete="off"></td></tr>';
	echo '<tr><th scope="row"><label for="clsv-ts-secret">' . esc_html__( 'Secret key', 'clidante-surveys' ) . '</label></th><td><input type="password" class="regular-text" id="clsv-ts-secret" name="secret" value="" autocomplete="new-password" placeholder="' . esc_attr( $has_own ? __( 'Salvata (lascia vuoto per non cambiarla)', 'clidante-surveys' ) : '' ) . '"></td></tr>';
	echo '<tr><th scope="row"></th><td><label><input type="checkbox" name="clear" value="1"> ' . esc_html__( 'Rimuovi le chiavi del plugin', 'clidante-surveys' ) . '</label></td></tr>';
	echo '</table>';
	submit_button( __( 'Salva', 'clidante-surveys' ) );
	echo '</form></div>';
}

add_action(
	'admin_post_clsv_settings',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permesso negato.', 'clidante-surveys' ), 403 );
		}
		check_admin_referer( 'clsv_settings' );
		if ( ! empty( $_POST['clear'] ) ) {
			delete_option( 'clsv_turnstile_sitekey' );
			delete_option( 'clsv_turnstile_secret' );
		} else {
			$site   = isset( $_POST['sitekey'] ) ? sanitize_text_field( wp_unslash( $_POST['sitekey'] ) ) : '';
			$secret = isset( $_POST['secret'] ) ? sanitize_text_field( wp_unslash( $_POST['secret'] ) ) : '';
			update_option( 'clsv_turnstile_sitekey', $site, false );
			if ( '' !== $secret ) {
				update_option( 'clsv_turnstile_secret', $secret, false );
			}
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=clsv_survey&page=clsv-settings&updated=1' ) );
		exit;
	}
);
