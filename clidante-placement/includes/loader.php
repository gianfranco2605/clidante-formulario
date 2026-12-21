<?php
/**
 * Loads the plugin files.
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once CLPT_DIR . 'includes/db.php';
require_once CLPT_DIR . 'includes/roles.php';
require_once CLPT_DIR . 'includes/cpt.php';
require_once CLPT_DIR . 'includes/questions.php';
require_once CLPT_DIR . 'includes/grading.php';
require_once CLPT_DIR . 'includes/turnstile.php';
require_once CLPT_DIR . 'includes/rest.php';
require_once CLPT_DIR . 'includes/form.php';
require_once CLPT_DIR . 'includes/standalone.php';
require_once CLPT_DIR . 'includes/privacy.php';

if ( is_admin() ) {
	require_once CLPT_DIR . 'includes/admin.php';
	require_once CLPT_DIR . 'includes/builder.php';
	require_once CLPT_DIR . 'includes/settings.php';
	require_once CLPT_DIR . 'includes/candidates.php';
	require_once CLPT_DIR . 'includes/qr.php';
	require_once CLPT_DIR . 'includes/stats.php';
}
