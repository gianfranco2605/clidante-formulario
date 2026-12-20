<?php
/**
 * Candidate page at /t/<code>/: no theme header or footer, only logo and test.
 * Independent of pages, theme and languages (WPML).
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rewrite rule of the short link.
 */
function clpt_register_rewrite() {
	add_rewrite_rule( '^t/([A-Za-z0-9]{6,32})/?$', 'index.php?clpt_t=$matches[1]', 'top' );
}
add_action( 'init', 'clpt_register_rewrite' );

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'clpt_t';
		return $vars;
	}
);

/**
 * Public code of a test (the link never shows the id).
 *
 * @param int $test_id Test.
 * @return string
 */
function clpt_test_token( $test_id ) {
	$token = (string) get_post_meta( $test_id, '_clpt_token', true );
	if ( '' === $token ) {
		$token = strtolower( wp_generate_password( 10, false, false ) );
		update_post_meta( $test_id, '_clpt_token', $token );
	}
	return $token;
}

/**
 * Link for the candidates. Built from the raw «home» option, without the WPML
 * filters that would add a language prefix.
 *
 * @param int $test_id Test.
 * @return string
 */
function clpt_test_url( $test_id ) {
	return trailingslashit( untrailingslashit( (string) get_option( 'home' ) ) . '/t/' . clpt_test_token( $test_id ) );
}

/**
 * Published test with this code.
 *
 * @param string $token Code.
 * @return int Test id or 0.
 */
function clpt_test_by_token( $token ) {
	global $wpdb;
	$token = strtolower( preg_replace( '/[^A-Za-z0-9]/', '', (string) $token ) );
	if ( '' === $token ) {
		return 0;
	}
	// Direct meta query: get_posts() can be altered by other plugins (WPML).
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_clpt_token' AND meta_value = %s", $token ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( 'clpt_test' === get_post_type( $id ) && 'publish' === get_post_status( $id ) && hash_equals( (string) get_post_meta( $id, '_clpt_token', true ), $token ) ) {
			return $id;
		}
	}
	return 0;
}

/**
 * Test mode: link with ?prova=1 opened by someone who manages tests.
 *
 * @return bool
 */
function clpt_is_test_mode() {
	return ! empty( $_GET['prova'] ) && current_user_can( 'edit_clpt_tests' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/**
 * Logo of the theme, or the site name.
 *
 * @return string HTML.
 */
function clpt_brand_logo() {
	$id   = (int) get_theme_mod( 'custom_logo' );
	$name = get_bloginfo( 'name' );
	if ( $id ) {
		$img = wp_get_attachment_image( $id, 'medium', false, array( 'alt' => $name ) );
		if ( $img ) {
			return $img;
		}
	}
	return '<span class="clpt-brand-name">' . esc_html( $name ) . '</span>';
}

add_action(
	'template_redirect',
	function () {
		$token = (string) get_query_var( 'clpt_t' );
		if ( '' === $token ) {
			return;
		}
		global $wp_query;
		$wp_query->is_home       = false;
		$wp_query->is_posts_page = false;
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Referrer-Policy: same-origin' );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		do_action( 'litespeed_control_set_nocache', 'clidante placement test' );

		// Clean page: only the test's style and script, Turnstile and the cookie banner.
		remove_all_actions( 'wp_body_open' );
		add_action(
			'wp_head',
			function () {
				global $wp_filter;
				if ( empty( $wp_filter['wp_footer'] ) ) {
					return;
				}
				foreach ( $wp_filter['wp_footer']->callbacks as $priority => $callbacks ) {
					foreach ( $callbacks as $cb ) {
						$f    = $cb['function'];
						$name = is_array( $f ) ? ( is_object( $f[0] ) ? get_class( $f[0] ) : (string) $f[0] ) . '::' . $f[1] : ( is_string( $f ) ? $f : 'closure' );
						if ( ! preg_match( '/^(wp_print_footer_scripts|wp_print_|_wp_footer_scripts)|cmplz|complianz/i', $name ) ) {
							remove_action( 'wp_footer', $f, $priority );
						}
					}
				}
			},
			PHP_INT_MAX
		);
		$keep = function ( $handle ) {
			return in_array( $handle, array( 'clpt-test', 'cloudflare-turnstile' ), true ) || 0 === strpos( $handle, 'cmplz' ) || 0 === strpos( $handle, 'complianz' );
		};
		add_action(
			'wp_enqueue_scripts',
			function () use ( $keep ) {
				foreach ( array( wp_styles(), wp_scripts() ) as $queue ) {
					foreach ( (array) $queue->queue as $handle ) {
						if ( ! $keep( $handle ) ) {
							$queue->dequeue( $handle );
						}
					}
				}
			},
			PHP_INT_MAX
		);
		add_action(
			'wp_print_styles',
			function () use ( $keep ) {
				foreach ( (array) wp_styles()->queue as $handle ) {
					if ( ! $keep( $handle ) ) {
						wp_styles()->dequeue( $handle );
					}
				}
			},
			0
		);

		$id    = clpt_test_by_token( $token );
		$title = $id ? get_the_title( $id ) : 'Test non disponibile / Test not available';
		add_theme_support( 'title-tag' );
		add_filter(
			'pre_get_document_title',
			function () use ( $title ) {
				return esc_html( $title );
			},
			9999
		);
		if ( $id ) {
			$body = clpt_render_test( $id ); // Also enqueues style and script.
		} else {
			status_header( 404 );
			wp_enqueue_style( 'clpt-test', CLPT_URL . 'assets/test.css', array(), CLPT_VERSION );
			$body = '<div class="clpt"><p class="clpt-none">Test non disponibile. / Test not available.</p></div>';
		}
		?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
		<?php wp_head(); ?>
</head>
<body <?php body_class( 'clpt-standalone' ); ?>>
		<?php wp_body_open(); ?>
<div class="clpt-brand"><?php echo clpt_brand_logo(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in clpt_brand_logo(). ?></div>
<main class="clpt-page"><?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in clpt_render_test(). ?></main>
		<?php wp_footer(); ?>
</body>
</html>
		<?php
		exit;
	}
);
