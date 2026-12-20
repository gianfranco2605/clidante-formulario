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

if ( is_admin() ) {
	require_once CLPT_DIR . 'includes/admin.php';
	require_once CLPT_DIR . 'includes/builder.php';
}
