<?php
namespace Evo\Tabs\Preview;

defined( 'ABSPATH' ) || exit;

final class PreviewSession {
	private $data;

	public function __construct( array $data ) { $this->data = $data; }
	public function id() { return $this->data['id']; }
	public function user_id() { return (int) $this->data['user_id']; }
	public function product_id() { return (int) $this->data['product_id']; }
	public function draft() { return $this->data['config']; }
	public function revision() { return (int) $this->data['revision']; }
	public function expires_at() { return (int) $this->data['expires_at']; }
	public function expired() { return time() >= $this->expires_at(); }
	public function to_array() { return $this->data; }
}
