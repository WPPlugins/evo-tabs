<?php
namespace Evo\Tabs\Compatibility;

defined( 'ABSPATH' ) || exit;

final class LegacyProductNavigator {
	const BOOTSTRAP_CLASS = 'EVO\\ProductNavigator\\Bootstrap';
	const ASSET_CLASS = 'EVO\\ProductNavigator\\AssetManager';
	const RENDERER_CLASS = 'EVO\\ProductNavigator\\NavigationRenderer';

	public static function register() {
		add_action( 'plugins_loaded', array( __CLASS__, 'suppress_bootstrap' ), 19 );
		add_action( 'wp_loaded', array( __CLASS__, 'remove_runtime_hooks' ), PHP_INT_MAX );
		add_action( 'admin_notices', array( __CLASS__, 'admin_notice' ) );
	}

	public static function detected() {
		return defined( 'EVO_PN_VERSION' )
			|| class_exists( self::BOOTSTRAP_CLASS, false )
			|| false !== has_action( 'plugins_loaded', array( self::BOOTSTRAP_CLASS, 'init' ) );
	}

	public static function suppress_bootstrap() {
		if ( ! self::detected() ) {
			return;
		}

		remove_action( 'plugins_loaded', array( self::BOOTSTRAP_CLASS, 'init' ), 20 );
		self::remove_runtime_hooks();
	}

	public static function remove_runtime_hooks() {
		if ( ! self::detected() ) {
			return;
		}

		remove_action( 'wp_enqueue_scripts', array( self::ASSET_CLASS, 'enqueue' ) );
		remove_action( 'woocommerce_after_single_product_summary', array( self::RENDERER_CLASS, 'render' ), 9 );
	}

	public static function admin_notice() {
		if ( ! self::detected() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$message = __( 'EVO Product Navigator is still active. EVO Tabs has disabled its storefront runtime to prevent duplicate navigation. After verifying EVO Tabs, deactivate and delete EVO Product Navigator.', 'evo-tabs' );
		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'EVO Tabs:', 'evo-tabs' ) . '</strong> ' . esc_html( $message ) . '</p></div>';
	}
}
