<?php
namespace Evo\Tabs\LegacyRuntime;
defined( 'ABSPATH' ) || exit;
final class NavigationRenderer {
	public static function init() {
		\Evo\Tabs\Core\Plugin::container()->get( 'runtime_coordinator' )->register();
	}
	public static function render() {
		$coordinator = \Evo\Tabs\Core\Plugin::container()->get( 'runtime_coordinator' );
		$context = $coordinator->prepare();
		if ( $context ) { self::render_context( $context ); }
	}
	public static function render_context( \Evo\Tabs\Runtime\RuntimeContext $context ) {
		\Evo\Tabs\Runtime\NavigationRenderer::render_context( $context );
	}
}
