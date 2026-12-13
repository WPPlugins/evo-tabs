<?php
namespace Evo\Tabs\Capabilities;

defined( 'ABSPATH' ) || exit;

interface CapabilityProvider {
	public function has( $capability );
	public function all();
}
