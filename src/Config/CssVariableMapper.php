<?php
namespace Evo\Tabs\Config;

defined( 'ABSPATH' ) || exit;

final class CssVariableMapper {
	private $registry;
	private $sanitizer;
	public function __construct( PropertyRegistry $registry, Sanitizer $sanitizer ) { $this->registry=$registry; $this->sanitizer=$sanitizer; }
	public function map( array $flat_values, array $capabilities ) {
		$output = array();
		foreach ( $flat_values as $key => $value ) {
			$definition = $this->registry->get( $key );
			if ( ! $definition || ! $definition->get( 'cssVariable' ) || empty( $capabilities[ $definition->get( 'capability' ) ] ) ) { continue; }
			$clean = $this->sanitizer->sanitize( $definition, $value );
			if ( null === $clean ) { continue; }
			if ( 'integer' === $definition->get( 'type' ) ) { $clean .= 'px'; }
			$output[ $definition->get( 'cssVariable' ) ] = $clean;
		}
		return $output;
	}
}
