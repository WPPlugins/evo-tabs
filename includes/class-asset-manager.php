<?php
namespace Evo\Tabs\LegacyRuntime;
defined( 'ABSPATH' ) || exit;
final class AssetManager {
	public static function init() { add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) ); }
	public static function enqueue() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) { return; }
		if ( ! \Evo\Tabs\Runtime\RuntimeEligibility::passes() || empty( SectionDiscovery::discover() ) ) { return; }
		wp_enqueue_style( 'evo-product-navigator', EVO_TABS_URL . 'assets/css/navigator.css', array(), EVO_TABS_VERSION );
		wp_enqueue_style( 'evo-product-navigator-layout', EVO_TABS_URL . 'assets/css/navigator-layout.css', array( 'evo-product-navigator' ), EVO_TABS_VERSION );
		wp_enqueue_script( 'evo-tabs-i18n', EVO_TABS_URL . 'assets/src/i18n.js', array( 'wp-i18n' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-sticky-controller', EVO_TABS_URL . 'assets/src/frontend/sticky-controller.js', array(), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-active-controller', EVO_TABS_URL . 'assets/src/frontend/active-section-controller.js', array(), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-scroll-controller', EVO_TABS_URL . 'assets/src/frontend/scroll-controller.js', array( 'evo-tabs-i18n' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-a11y-controller', EVO_TABS_URL . 'assets/src/frontend/a11y-controller.js', array(), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-product-navigator', EVO_TABS_URL . 'assets/src/frontend/runtime.js', array( 'evo-tabs-sticky-controller', 'evo-tabs-active-controller', 'evo-tabs-scroll-controller', 'evo-tabs-a11y-controller' ), EVO_TABS_VERSION, true );
		wp_set_script_translations( 'evo-tabs-i18n', 'evo-tabs', EVO_TABS_DIR . 'languages' );
		wp_set_script_translations( 'evo-tabs-scroll-controller', 'evo-tabs', EVO_TABS_DIR . 'languages' );
	}
}
