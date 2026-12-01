<?php
/**
 * Plugin Name:       Lz SEO Neo
 * Description:       A complete SEO toolkit with built-in Answer Engine Optimization (AEO): titles and meta, schema, sitemaps, redirects, llms.txt, AI crawler controls, AI bot logging, multi-location business schema for any industry, Flatsome/Divi/custom theme compatibility and an English/Vietnamese content analysis.
 * Version:           1.1.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            HJL Studio - Lz
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lz-seo-neo
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'ARS_VERSION', '1.1.1' );
define( 'ARS_DB_VERSION', 1 );
define( 'ARS_FILE', __FILE__ );
define( 'ARS_DIR', plugin_dir_path( __FILE__ ) );
define( 'ARS_URL', plugin_dir_url( __FILE__ ) );

require_once ARS_DIR . 'includes/Autoloader.php';
\HJL\AnswerReadySEO\Autoloader::register( ARS_DIR . 'includes/' );
require_once ARS_DIR . 'includes/functions.php';

register_activation_hook( __FILE__, array( '\HJL\AnswerReadySEO\Core\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\HJL\AnswerReadySEO\Core\Installer', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		\HJL\AnswerReadySEO\Plugin::instance()->boot();
	},
	20
);
