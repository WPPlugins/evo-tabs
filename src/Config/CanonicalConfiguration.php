<?php
namespace Evo\Tabs\Config;

defined( 'ABSPATH' ) || exit;

use Evo\Tabs\Core\Plugin;

/**
 * Builds configuration exclusively from registered, validated properties.
 */
final class CanonicalConfiguration {
	public function normalize( $settings ) {
		$settings = is_array( $settings ) ? $settings : array();
		$source   = Defaults::normalize( $settings );
		$registry = Plugin::container()->get( 'property_registry' );
		$validator = Plugin::container()->get( 'property_validator' );
		$capabilities = Plugin::container()->get( 'capabilities' );
		$flat = array();

		foreach ( $registry->all() as $key => $definition ) {
			if ( ! in_array( 'global', $definition->get( 'scopes' ), true ) || ! $capabilities->has( $definition->get( 'capability' ) ) ) {
				continue;
			}
			$value = $this->read_path( $source, $key, $exists );
			if ( $exists ) {
				$flat[ $key ] = $value;
			}
		}

		$result = $validator->validate( $flat, 'global' );
		if ( ! $result->passes() ) {
			return array( 'valid' => false, 'settings' => array(), 'errors' => $result->errors() );
		}
		$action_errors = $this->validate_action( $result->values() );
		if ( ! empty( $action_errors ) ) {
			return array( 'valid' => false, 'settings' => array(), 'errors' => $action_errors );
		}

		$clean = Defaults::all();
		$clean['enabled'] = isset( $settings['enabled'] ) && is_bool( $settings['enabled'] ) ? $settings['enabled'] : true;
		$clean = $this->write_flat( $clean, $result->values() );
		$clean['responsive'] = array( 'tablet' => array(), 'mobile' => array() );

		foreach ( array( 'tablet', 'mobile' ) as $device ) {
			$device_source = isset( $settings['responsive'][ $device ] ) && is_array( $settings['responsive'][ $device ] ) ? $settings['responsive'][ $device ] : array();
			$device_flat = array();
			foreach ( $registry->schema_for_scope( 'device' ) as $key => $definition ) {
				if ( ! $capabilities->has( $definition['capability'] ) ) {
					continue;
				}
				$value = $this->read_path( $device_source, $key, $exists );
				if ( $exists ) {
					$device_flat[ $key ] = $value;
				}
			}
			$device_result = $validator->validate( $device_flat, 'device' );
			if ( ! $device_result->passes() ) {
				return array( 'valid' => false, 'settings' => array(), 'errors' => $device_result->errors() );
			}
			$clean['responsive'][ $device ] = $this->write_flat( array(), $device_result->values() );
		}

		$clean['schema_version'] = EVO_TABS_SCHEMA_VERSION;
		return array( 'valid' => true, 'settings' => $clean, 'errors' => array() );
	}

	private function validate_action( array $values ) {
		$mode = isset( $values['cta.mode'] ) ? $values['cta.mode'] : 'configure';
		$label = isset( $values['cta.label'] ) ? trim( (string) $values['cta.label'] ) : '';
		$url = isset( $values['cta.url'] ) ? trim( (string) $values['cta.url'] ) : '';
		$errors = array();
		if ( 'none' !== $mode && '' === $label ) {
			$errors[] = array( 'path'=>'cta.label', 'code'=>'required', 'message'=>__( 'Enter an action button label.', 'evo-tabs' ), 'received'=>$label );
		}
		$label_length = function_exists( 'mb_strlen' ) ? mb_strlen( $label ) : strlen( $label );
		if ( $label_length > 80 ) {
			$errors[] = array( 'path'=>'cta.label', 'code'=>'too_long', 'message'=>__( 'Action button labels are limited to 80 characters.', 'evo-tabs' ), 'received'=>$label );
		}
		if ( 'link' === $mode && '' === $url ) {
			$errors[] = array( 'path'=>'cta.url', 'code'=>'required_for_link', 'message'=>__( 'Enter a valid CTA URL.', 'evo-tabs' ), 'received'=>$url );
		}
		return $errors;
	}

	private function read_path( array $source, $path, &$exists ) {
		$current = $source;
		$exists = true;
		foreach ( explode( '.', $path ) as $part ) {
			if ( ! is_array( $current ) || ! array_key_exists( $part, $current ) ) {
				$exists = false;
				return null;
			}
			$current = $current[ $part ];
		}
		return $current;
	}

	private function write_flat( array $target, array $flat ) {
		foreach ( $flat as $path => $value ) {
			$parts = explode( '.', $path );
			$current =& $target;
			foreach ( $parts as $index => $part ) {
				if ( $index === count( $parts ) - 1 ) {
					$current[ $part ] = $value;
					break;
				}
				if ( ! isset( $current[ $part ] ) || ! is_array( $current[ $part ] ) ) {
					$current[ $part ] = array();
				}
				$current =& $current[ $part ];
			}
			unset( $current );
		}
		return $target;
	}
}
