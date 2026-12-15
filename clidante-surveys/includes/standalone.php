<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pagina del questionario senza header e footer del sito, solo logo e modulo:
 * indirizzo breve /q/codice/, indipendente da pagine, tema e lingue (WPML).
 */
function clsv_register_rewrite() {
	add_rewrite_rule( '^q/([A-Za-z0-9]{6,32})/?$', 'index.php?clsv_q=$matches[1]', 'top' );
}
add_action( 'init', 'clsv_register_rewrite' );

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'clsv_q';
		return $vars;
	}
);

/**
 * Link da dare agli studenti. Si parte dall'opzione "home" così com'è, senza i filtri
 * di WPML che aggiungerebbero il prefisso della lingua (/fr/…).
 */
function clsv_survey_url( $survey_id ) {
	return trailingslashit( untrailingslashit( (string) get_option( 'home' ) ) . '/q/' . clsv_survey_token( $survey_id ) );
}

function clsv_brand_logo() {
	$id   = (int) get_theme_mod( 'custom_logo' );
	$name = get_bloginfo( 'name' );
	if ( $id ) {
		$img = wp_get_attachment_image( $id, 'medium', false, array( 'alt' => $name ) );
		if ( $img ) {
			return $img;
		}
	}
	return '<span class="clsv-brand-name">' . esc_html( $name ) . '</span>';
}

add_action(
	'template_redirect',
	function () {
		$token = get_query_var( 'clsv_q' );
		if ( '' === (string) $token ) {
			return;
		}
		// WordPress tratta l'indirizzo come "pagina del blog": si toglie, così titolo e classi
		// del corpo pagina (SEO, Elementor) non prendono quelli della pagina del blog.
		global $wp_query;
		$wp_query->is_home     = false;
		$wp_query->is_posts_page = false;
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		do_action( 'litespeed_control_set_nocache', 'clidante survey' );

		// Pagina pulita: niente decorazioni, banner o widget di altri plugin (es. addobbi di Natale).
		// Restano solo gli stili e gli script del questionario (più Turnstile) e il banner dei cookie.
		remove_all_actions( 'wp_body_open' );
		// Nel piè di pagina restano solo la stampa degli script e il banner dei cookie.
		add_action(
			'wp_head',
			function () {
				global $wp_filter;
				if ( empty( $wp_filter['wp_footer'] ) ) {
					return;
				}
				foreach ( $wp_filter['wp_footer']->callbacks as $priority => $callbacks ) {
					foreach ( $callbacks as $key => $cb ) {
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
		add_action(
			'wp_enqueue_scripts',
			function () {
				$keep = array( 'clsv-survey', 'cloudflare-turnstile' );
				foreach ( array( wp_styles(), wp_scripts() ) as $queue ) {
					foreach ( (array) $queue->queue as $handle ) {
						if ( ! in_array( $handle, $keep, true ) && 0 !== strpos( $handle, 'cmplz' ) && 0 !== strpos( $handle, 'complianz' ) ) {
							$queue->dequeue( $handle );
						}
					}
				}
			},
			PHP_INT_MAX
		);
		add_action(
			'wp_print_styles',
			function () {
				$keep = array( 'clsv-survey' );
				foreach ( wp_styles()->queue as $h ) {
					if ( ! in_array( $h, $keep, true ) && 0 !== strpos( $h, 'cmplz' ) && 0 !== strpos( $h, 'complianz' ) ) {
						wp_styles()->dequeue( $h );
					}
				}
			},
			0
		);

		$id    = clsv_survey_by_token( $token );
		$title = $id ? get_the_title( $id ) : __( 'Questionario non disponibile', 'clidante-surveys' );
		add_theme_support( 'title-tag' );
		add_filter(
			'pre_get_document_title',
			function () use ( $title ) {
				return $title;
			},
			9999
		);
		if ( $id ) {
			$body = clsv_shortcode( array( 'id' => $id ) ); // mette in coda anche stile e script
		} else {
			status_header( 404 );
			wp_enqueue_style( 'clsv-survey', CLSV_URL . 'assets/survey.css', array(), CLSV_VERSION );
			$body = '<div class="clsv"><p class="clsv-none">Questionario non disponibile. / Questionnaire not available.</p></div>';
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
<body <?php body_class( 'clsv-standalone' ); ?>>
		<?php wp_body_open(); ?>
<div class="clsv-brand"><?php echo clsv_brand_logo(); // phpcs:ignore -- già escapato ?></div>
<main class="clsv-page"><?php echo $body; // phpcs:ignore -- HTML del modulo, già escapato ?></main>
		<?php wp_footer(); ?>
</body>
</html>
		<?php
		exit;
	}
);

// Il vecchio indirizzo (pagina con lo shortcode + ?qs=codice) continua a funzionare;
// il sito non lo offre più: nessun reindirizzamento, solo un tag canonico non serve.
