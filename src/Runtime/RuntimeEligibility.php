<?php
namespace Evo\Tabs\Runtime;

defined( 'ABSPATH' ) || exit;

final class RuntimeEligibility {
	public static function passes() {
		$settings = get_option( 'evo_tabs_settings', array() );
		return ! is_array( $settings ) || ! array_key_exists( 'enabled', $settings ) || true === $settings['enabled'];
	}
}
