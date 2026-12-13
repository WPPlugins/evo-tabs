<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! get_option( 'evo_tabs_delete_data_on_uninstall', false ) ) {
	return;
}

$evo_tabs_session_ids = get_option( 'evo_tabs_preview_session_ids', array() );
foreach ( is_array( $evo_tabs_session_ids ) ? $evo_tabs_session_ids : array() as $evo_tabs_session_id ) {
	delete_transient( 'evo_tabs_preview_' . hash( 'sha256', $evo_tabs_session_id ) );
}

$evo_tabs_options = array( 'evo_tabs_db_version', 'evo_tabs_settings', 'evo_tabs_install_id', 'evo_tabs_delete_data_on_uninstall', 'evo_tabs_preview_session_ids' );
foreach ( $evo_tabs_options as $evo_tabs_option ) {
	delete_option( $evo_tabs_option );
}
delete_transient( 'evo_tabs_preview_session' );
delete_transient( 'evo_tabs_diagnostics' );
delete_transient( 'evo_tabs_assets_manifest_missing' );
