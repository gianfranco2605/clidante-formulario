<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once CLSV_DIR . 'includes/db.php';
require_once CLSV_DIR . 'includes/roles.php';
require_once CLSV_DIR . 'includes/cpt.php';
require_once CLSV_DIR . 'includes/questions.php';
require_once CLSV_DIR . 'includes/turnstile.php';
require_once CLSV_DIR . 'includes/rest.php';
require_once CLSV_DIR . 'includes/shortcode.php';
require_once CLSV_DIR . 'includes/standalone.php';
require_once CLSV_DIR . 'includes/template-md101.php';

if ( is_admin() ) {
	require_once CLSV_DIR . 'includes/admin.php';
	require_once CLSV_DIR . 'includes/builder.php';
	require_once CLSV_DIR . 'includes/stats.php';
}
