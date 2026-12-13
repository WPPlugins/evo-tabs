<?php
namespace Evo\Tabs\Core;

defined( 'ABSPATH' ) || exit;

use Evo\Tabs\Config\Defaults;

final class Activator {
	public static function activate( $network_wide = false ) {
		$requirements = ( new Requirements() )->evaluate();
		if ( ! $requirements->passes() ) {
			deactivate_plugins( plugin_basename( EVO_TABS_FILE ) );
			wp_die( esc_html( implode( ' ', $requirements->errors() ) ), esc_html__( 'EVO Tabs could not be activated', 'evo-tabs' ), array( 'back_link'=>true ) );
		}
		if ( is_multisite() && $network_wide ) {
			set_site_transient( 'evo_tabs_network_activation_unsupported', 1, HOUR_IN_SECONDS );
			return;
		}
		add_option( 'evo_tabs_db_version', EVO_TABS_SCHEMA_VERSION, '', 'yes' );
		add_option( 'evo_tabs_settings', Defaults::all(), '', 'yes' );
		add_option( 'evo_tabs_install_id', wp_generate_uuid4(), '', 'yes' );
	}
}
