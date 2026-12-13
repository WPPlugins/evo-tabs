<?php
namespace Evo\Tabs\Core;

defined( 'ABSPATH' ) || exit;

final class Assets {
	public function register() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
	}

	public function enqueue_admin( $hook_suffix ) {
		if ( 'toplevel_page_evo-tabs' !== $hook_suffix ) {
			return;
		}
		$script = EVO_TABS_DIR . 'assets/src/admin/bootstrap.js';
		$style  = EVO_TABS_DIR . 'assets/css/admin-shell.css';
		if ( ! is_readable( $script ) || ! is_readable( $style ) ) {
			set_transient( 'evo_tabs_assets_manifest_missing', 1, HOUR_IN_SECONDS );
			add_action( 'admin_notices', array( $this, 'missing_assets_notice' ) );
			return;
		}
		wp_enqueue_style( 'evo-tabs-navigator', EVO_TABS_URL . 'assets/css/navigator.css', array(), EVO_TABS_VERSION );
		wp_enqueue_style( 'evo-tabs-admin', EVO_TABS_URL . 'assets/css/admin-shell.css', array( 'evo-tabs-navigator' ), EVO_TABS_VERSION );
		wp_enqueue_script( 'evo-tabs-i18n', EVO_TABS_URL . 'assets/src/i18n.js', array( 'wp-i18n' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-store', EVO_TABS_URL . 'assets/src/admin/Store.js', array( 'evo-tabs-i18n' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-dirty-state', EVO_TABS_URL . 'assets/src/admin/DirtyStateController.js', array( 'evo-tabs-store' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-keyboard', EVO_TABS_URL . 'assets/src/admin/KeyboardController.js', array( 'evo-tabs-store' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-api-client', EVO_TABS_URL . 'assets/src/admin/ApiClient.js', array( 'evo-tabs-i18n' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-drawer', EVO_TABS_URL . 'assets/src/admin/DrawerController.js', array( 'evo-tabs-i18n' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-property-registry', EVO_TABS_URL . 'assets/src/admin/properties/registry.js', array( 'evo-tabs-i18n' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-property-validator', EVO_TABS_URL . 'assets/src/admin/properties/validator.js', array( 'evo-tabs-property-registry' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-property-panel', EVO_TABS_URL . 'assets/src/admin/properties/PropertyPanel.js', array( 'evo-tabs-property-validator' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-a11y', EVO_TABS_URL . 'assets/src/frontend/a11y-controller.js', array( 'evo-tabs-i18n' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-active-section', EVO_TABS_URL . 'assets/src/frontend/active-section-controller.js', array(), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-sticky', EVO_TABS_URL . 'assets/src/frontend/sticky-controller.js', array(), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-scroll', EVO_TABS_URL . 'assets/src/frontend/scroll-controller.js', array( 'evo-tabs-i18n' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-runtime', EVO_TABS_URL . 'assets/src/frontend/runtime.js', array( 'evo-tabs-a11y', 'evo-tabs-active-section', 'evo-tabs-sticky', 'evo-tabs-scroll' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-native-preview', EVO_TABS_URL . 'assets/src/admin/preview/NativePreviewClient.js', array( 'evo-tabs-i18n' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-admin', EVO_TABS_URL . 'assets/src/admin/bootstrap.js', array( 'evo-tabs-api-client', 'evo-tabs-dirty-state', 'evo-tabs-keyboard', 'evo-tabs-drawer', 'evo-tabs-property-panel', 'evo-tabs-native-preview', 'evo-tabs-runtime', 'wp-i18n' ), EVO_TABS_VERSION, true );
		foreach ( array( 'evo-tabs-i18n', 'evo-tabs-api-client', 'evo-tabs-dirty-state', 'evo-tabs-keyboard', 'evo-tabs-drawer', 'evo-tabs-property-registry', 'evo-tabs-property-validator', 'evo-tabs-property-panel', 'evo-tabs-native-preview', 'evo-tabs-scroll', 'evo-tabs-admin' ) as $handle ) {
			wp_set_script_translations( $handle, 'evo-tabs', EVO_TABS_DIR . 'languages' );
		}
		wp_localize_script(
			'evo-tabs-admin',
			'evoTabsBoot',
			array(
				'adminUrl'     => admin_url( 'admin.php?page=evo-tabs' ),
				'assetsUrl'    => EVO_TABS_URL . 'assets/',
				'restUrl'      => rest_url( 'evo-tabs/v1/' ),
				'nonce'        => wp_create_nonce( 'wp_rest' ),
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'saveNonce'    => wp_create_nonce( 'evo_tabs_save' ),
				'version'      => EVO_TABS_VERSION,
				'capabilities' => Plugin::container()->get( 'capabilities' )->all(),
				'initialData'   => Plugin::container()->get( 'admin_bootstrap' )->data(),
			)
		);
	}

	public function missing_assets_notice() {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'EVO Tabs admin assets are unavailable. Reinstall the plugin or open Diagnostics.', 'evo-tabs' ) . '</p></div>';
	}
}
