<?php
namespace Evo\Tabs\Admin;

defined( 'ABSPATH' ) || exit;

final class Shell {
	public function register() {
		add_filter( 'plugin_action_links_' . plugin_basename( EVO_TABS_FILE ), array( $this, 'action_links' ) );
	}

	public function action_links( array $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=evo-tabs' ) ) . '">' . esc_html__( 'Open Editor', 'evo-tabs' ) . '</a>' );
		return $links;
	}
}
