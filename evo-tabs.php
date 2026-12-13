<?php
/**
 * Plugin Name:       EVO Tabs
 * Description:       Visual editor and sticky product-section navigation for WooCommerce.
 * Version:           0.6.7.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            EVO
 * Author URI:        https://throughevo.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       evo-tabs
 * Requires Plugins:  woocommerce
 *
 * @package Evo\Tabs
 */

defined( 'ABSPATH' ) || exit;

define( 'EVO_TABS_FILE', __FILE__ );
define( 'EVO_TABS_DIR', plugin_dir_path( __FILE__ ) );
define( 'EVO_TABS_URL', plugin_dir_url( __FILE__ ) );
define( 'EVO_TABS_VERSION', '0.6.7.0' );
define( 'EVO_TABS_SCHEMA_VERSION', '4' );

require_once EVO_TABS_DIR . 'src/Core/Autoloader.php';

Evo\Tabs\Core\Autoloader::register();

Evo\Tabs\Compatibility\LegacyProductNavigator::register();

register_activation_hook( EVO_TABS_FILE, array( 'Evo\\Tabs\\Core\\Activator', 'activate' ) );
register_deactivation_hook( EVO_TABS_FILE, array( 'Evo\\Tabs\\Core\\Deactivator', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'Evo\\Tabs\\Core\\Plugin', 'boot' ), 20 );
