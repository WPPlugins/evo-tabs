<?php
namespace Evo\Tabs\Runtime;

defined( 'ABSPATH' ) || exit;

interface PlacementAdapter {
	public function register( callable $render_callback );

	public function id();
}
