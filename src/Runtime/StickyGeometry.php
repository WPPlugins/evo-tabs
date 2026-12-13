<?php
namespace Evo\Tabs\Runtime;

defined( 'ABSPATH' ) || exit;

final class StickyGeometry {
	public static function configured_offset( array $config ) {
		$sticky = isset( $config['sticky'] ) && is_array( $config['sticky'] ) ? $config['sticky'] : array();
		$offset = isset( $sticky['offset'] ) ? (int) $sticky['offset'] : 0;
		return (int) apply_filters( 'evo_tabs_sticky_offset', $offset, $config );
	}
}
