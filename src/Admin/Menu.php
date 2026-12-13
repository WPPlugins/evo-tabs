<?php
namespace Evo\Tabs\Admin;

defined( 'ABSPATH' ) || exit;

final class Menu {
	public function register() {
		$icon_url = add_query_arg( 'ver', EVO_TABS_VERSION, EVO_TABS_URL . 'assets/images/evo-product-navigator-menu-icon.svg' );

		add_menu_page(
			esc_html__( 'EVO Tabs', 'evo-tabs' ),
			esc_html__( 'EVO Tabs', 'evo-tabs' ),
			'manage_woocommerce',
			'evo-tabs',
			array( $this, 'render' ),
			$icon_url,
			56
		);
	}

	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access EVO Tabs.', 'evo-tabs' ) );
		}
		include EVO_TABS_DIR . 'templates/admin-shell.php';
	}
}
