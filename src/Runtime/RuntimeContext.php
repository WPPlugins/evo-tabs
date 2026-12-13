<?php
namespace Evo\Tabs\Runtime;

defined( 'ABSPATH' ) || exit;

/** Immutable storefront request data. */
final class RuntimeContext {
	private $config;
	private $sections;
	private $instance_id;
	private $product_id;

	public function __construct( array $config, array $sections, $instance_id, $product_id ) {
		$this->config      = $config;
		$this->sections    = $sections;
		$this->instance_id = (string) $instance_id;
		$this->product_id  = (int) $product_id;
	}

	public function config() { return $this->config; }
	public function sections() { return $this->sections; }
	public function instance_id() { return $this->instance_id; }
	public function product_id() { return $this->product_id; }
}
