<?php
namespace Evo\Tabs\Capabilities;

defined( 'ABSPATH' ) || exit;

final class FreeCapabilities implements CapabilityProvider {
	private $capabilities = array(
		'minimal_experience' => true,
		'global_settings'    => true,
		'templates'          => false,
		'product_overrides'  => false,
		'term_overrides'     => false,
		'custom_items'       => false,
	);

	public function has( $capability ) {
		return ! empty( $this->capabilities[ $capability ] );
	}

	public function all() {
		return $this->capabilities;
	}
}
