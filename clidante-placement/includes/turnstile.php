<?php
/**
 * Cloudflare Turnstile keys and check.
 *
 * Order: keys saved in this plugin's settings, then the keys already configured in
 * Contact Form 7. Without keys the protection is the honeypot and the submit limit.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turnstile keys.
 *
 * @return array{sitekey:string,secret:string,source:string}
 */
function clpt_turnstile_keys() {
	$sitekey = (string) get_option( 'clpt_turnstile_sitekey', '' );
	$secret  = (string) get_option( 'clpt_turnstile_secret', '' );
	if ( $sitekey && $secret ) {
		return array(
			'sitekey' => $sitekey,
			'secret'  => $secret,
			'source'  => 'plugin',
		);
	}
	if ( class_exists( 'WPCF7_Turnstile' ) ) {
		$cf7     = WPCF7_Turnstile::get_instance();
		$sitekey = (string) $cf7->get_sitekey();
		$secret  = (string) $cf7->get_secret( $sitekey );
		if ( $sitekey && $secret ) {
			return array(
				'sitekey' => $sitekey,
				'secret'  => $secret,
				'source'  => 'cf7',
			);
		}
	}
	return array(
		'sitekey' => '',
		'secret'  => '',
		'source'  => '',
	);
}

/**
 * Checks the token with Cloudflare. The candidate's IP address is not sent.
 *
 * @param mixed $token Token from the page.
 * @return bool
 */
function clpt_turnstile_verify( $token ) {
	$keys = clpt_turnstile_keys();
	if ( ! $keys['secret'] ) {
		return true; // Turnstile not configured.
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
		return false;
	}
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	// A token made for another form of the site (same site key) is not valid here.
	return is_array( $body ) && ! empty( $body['success'] ) && ( empty( $body['action'] ) || 'clpt-submit' === $body['action'] );
}
