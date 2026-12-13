<?php
namespace Evo\Tabs\Config;

defined( 'ABSPATH' ) || exit;

use InvalidArgumentException;

final class PropertyDefinition {
	private $metadata;

	public function __construct( array $metadata ) {
		$required = array( 'key', 'group', 'label', 'type', 'default', 'scopes', 'capability', 'refreshType' );
		foreach ( $required as $field ) {
			if ( ! array_key_exists( $field, $metadata ) ) {
					throw new InvalidArgumentException( 'Missing property metadata: ' . esc_html( $field ) );
			}
		}
		if ( 0 === strpos( $metadata['key'], '_' ) ) {
			throw new InvalidArgumentException( 'Reserved property key: ' . esc_html( $metadata['key'] ) );
		}
		$this->metadata = $metadata;
	}

	public function key() { return $this->metadata['key']; }
	public function get( $name, $default = null ) { return array_key_exists( $name, $this->metadata ) ? $this->metadata[ $name ] : $default; }
	public function to_array() { return $this->metadata; }
}
