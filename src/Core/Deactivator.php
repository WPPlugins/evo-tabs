<?php
namespace Evo\Tabs\Core;

defined( 'ABSPATH' ) || exit;

final class Deactivator {
	public static function deactivate() {
		if ( class_exists( 'Evo\\Tabs\\Preview\\PreviewSessionRepository' ) ) {
			( new \Evo\Tabs\Preview\PreviewSessionRepository() )->delete_all();
		}
		delete_transient( 'evo_tabs_diagnostics' );
		delete_transient( 'evo_tabs_boot_error' );
	}
}
