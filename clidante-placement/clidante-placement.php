<?php
/**
 * Plugin Name: Clidante Test di livello
 * Description: Test di livello di italiano per i nuovi studenti: pagina per il candidato, correzione automatica e a mano, livello, statistiche ed export.
 * Version: 0.6.0
 * Author: ElPuas Digital Crafts
 * Author URI: https://elpuasdigitalcrafts.com/
 * Requires PHP: 8.0
 * Requires at least: 6.0
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: clidante-placement
 *
 * @package clidante-placement
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLPT_VERSION', '0.6.0' );
// Database schema and roles version: changes only when tables or capabilities change.
define( 'CLPT_DB_VERSION', '0.3.0' );
define( 'CLPT_FILE', __FILE__ );
define( 'CLPT_DIR', plugin_dir_path( __FILE__ ) );
define( 'CLPT_URL', plugin_dir_url( __FILE__ ) );

require_once CLPT_DIR . 'includes/loader.php';

register_activation_hook( __FILE__, 'clpt_activate' );
register_deactivation_hook( __FILE__, 'clpt_deactivate' );
