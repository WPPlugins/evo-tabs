<?php
namespace Evo\Tabs\Config;

defined( 'ABSPATH' ) || exit;

final class InheritanceResolver {
	public function resolve( PropertyDefinition $definition, array $layers ) {
		$value = $definition->get( 'default' );
		$source = 'Default';
		foreach ( $layers as $layer ) {
			if ( ! isset( $layer['values'] ) || ! is_array( $layer['values'] ) ) { continue; }
			$found = $this->read( $layer['values'], $definition->key() );
			if ( $found['exists'] ) { $value = $found['value']; $source = isset( $layer['source'] ) ? $layer['source'] : 'Override'; }
		}
		return array( 'value'=>$value, 'source'=>$source );
	}
	private function read( array $values, $path ) {
		$current = $values;
		foreach ( explode( '.', $path ) as $part ) {
			if ( ! is_array( $current ) || ! array_key_exists( $part, $current ) ) { return array( 'exists'=>false, 'value'=>null ); }
			$current = $current[ $part ];
		}
		return array( 'exists'=>true, 'value'=>$current );
	}
}
