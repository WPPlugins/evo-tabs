<?php
namespace Evo\Tabs\Config;

defined( 'ABSPATH' ) || exit;

final class Validator {
	private $registry;
	private $sanitizer;
	public function __construct( PropertyRegistry $registry, Sanitizer $sanitizer ) { $this->registry = $registry; $this->sanitizer = $sanitizer; }
	public function validate( array $values, $scope = 'global' ) {
		$normalized = array(); $errors = array(); $ids = array();
		foreach ( $values as $key => $value ) {
			$definition = $this->registry->get( $key );
			if ( ! $definition || 0 === strpos( $key, '_' ) ) { $errors[] = $this->error( $key, 'unknown_key', __( 'Unknown property.', 'evo-tabs' ), $value ); continue; }
			if ( ! in_array( $scope, $definition->get( 'scopes' ), true ) ) { $errors[] = $this->error( $key, 'invalid_scope', __( 'Property is unavailable at this scope.', 'evo-tabs' ), $value ); continue; }
			if ( 'customClass' === $key && is_string( $value ) && count( preg_split( '/\s+/', trim( $value ), -1, PREG_SPLIT_NO_EMPTY ) ) > 5 ) { $errors[] = $this->error( $key, 'too_many_classes', __( 'Limit is up to five class names.', 'evo-tabs' ), $value ); continue; }
			$clean = $this->sanitizer->sanitize( $definition, $value );
			if ( null === $clean ) { $errors[] = $this->error( $key, 'invalid_type', 'customClass' === $key ? __( 'Enter a valid css class.', 'evo-tabs' ) : __( 'Invalid property value.', 'evo-tabs' ), $value ); continue; }
			if ( is_numeric( $clean ) && ( ( null !== $definition->get( 'min' ) && $clean < $definition->get( 'min' ) ) || ( null !== $definition->get( 'max' ) && $clean > $definition->get( 'max' ) ) ) ) { $errors[] = $this->error( $key, 'out_of_range', __( 'Property value is out of range.', 'evo-tabs' ), $value ); continue; }
			if ( 'items' === $key ) {
				foreach ( $clean as $index => $item ) {
					$id = is_array( $item ) && isset( $item['id'] ) ? (string) $item['id'] : '';
					if ( ! $id || isset( $ids[ $id ] ) ) { $errors[] = $this->error( 'items.' . $index . '.id', 'duplicate_id', __( 'Navigation item IDs must be unique.', 'evo-tabs' ), $id ); }
					$ids[ $id ] = true;
				}
			}
			$normalized[ $key ] = $clean;
		}
		return new ValidationResult( empty( $errors ) ? $normalized : array(), $errors );
	}
	private function error( $path, $code, $message, $received ) { return array( 'path'=>$path, 'code'=>$code, 'message'=>$message, 'received'=>$received ); }
}
