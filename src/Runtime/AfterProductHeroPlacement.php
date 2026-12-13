<?php
namespace Evo\Tabs\Runtime;

defined( 'ABSPATH' ) || exit;

/**
 * Free-edition placement: full width after the gallery/summary product hero.
 */
final class AfterProductHeroPlacement implements PlacementAdapter {
	public function register( callable $render_callback ) {
		add_action( 'woocommerce_after_single_product_summary', $render_callback, 5 );
	}

	public function id() {
		return 'after_product_hero';
	}
}
