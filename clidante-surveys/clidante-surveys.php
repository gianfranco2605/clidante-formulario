<?php
/**
 * Plugin Name: Clidante Surveys
 * Description: Questionari di qualità percepita (EN/IT/FR/DE) creati dalla dashboard, con statistiche ed export.
 * Version: 0.7.0
 * Author: ElPuas Digital Crafts
 * Author URI: https://elpuasdigitalcrafts.com/
 * Requires PHP: 8.0
 * Requires at least: 6.0
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: clidante-surveys
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLSV_VERSION', '0.7.0' );
// Versione delle tabelle: cambia solo quando cambia il database, non a ogni aggiornamento grafico.
define( 'CLSV_DB_VERSION', '0.6.0' );
define( 'CLSV_FILE', __FILE__ );
define( 'CLSV_DIR', plugin_dir_path( __FILE__ ) );
define( 'CLSV_URL', plugin_dir_url( __FILE__ ) );

require_once CLSV_DIR . 'includes/loader.php';

register_activation_hook( __FILE__, 'clsv_activate' );
