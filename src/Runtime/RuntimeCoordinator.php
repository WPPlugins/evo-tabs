<?php
namespace Evo\Tabs\Runtime;

defined( 'ABSPATH' ) || exit;

use Evo\Tabs\Config\Defaults;

final class RuntimeCoordinator {
	private $context;
	private $rendered = false;
	private $placement;

	public function __construct( PlacementAdapter $placement ) {
		$this->placement = $placement;
	}

	public function register() {
		$this->placement->register( array( $this, 'render' ) );
	}

	public function prepare() {
		if ( $this->context instanceof RuntimeContext ) { return $this->context; }
		if ( ! RuntimeEligibility::passes() || ! function_exists( 'is_product' ) || ! is_product() ) { return null; }
		$config = Defaults::normalize( get_option( 'evo_tabs_settings', Defaults::all() ) );
		$product_id = (int) get_the_ID();
		$discovered = \Evo\Tabs\LegacyRuntime\SectionDiscovery::discover( $product_id );
		$managed = \Evo\Tabs\LegacyRuntime\SectionDiscovery::reconcile( $discovered, isset( $config['items'] ) && is_array( $config['items'] ) ? $config['items'] : array() );
		$config['items'] = $managed;
		$sections = array_values( array_filter( $managed, function ( $section ) { return ! empty( $section['available'] ) && ! empty( $section['visible'] ); } ) );
		if ( empty( $sections ) ) { return null; }
		$instance_id = 'evo-tabs-' . $product_id;
		$context = new RuntimeContext( $config, $sections, $instance_id, $product_id );
		$this->context = apply_filters( 'evo_tabs_runtime_context', $context );
		return $this->context instanceof RuntimeContext ? $this->context : null;
	}

	public function render() {
		if ( $this->rendered || false === apply_filters( 'evo_tabs_runtime_enabled', true ) ) { return; }
		$context = $this->prepare();
		if ( ! $context ) { return; }
		$this->rendered = true;
		do_action( 'evo_tabs_before_render', $context );
		NavigationRenderer::render_context( $context );
		do_action( 'evo_tabs_after_render', $context );
	}
}
