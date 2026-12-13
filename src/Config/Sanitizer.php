<?php
namespace Evo\Tabs\Config;

defined( 'ABSPATH' ) || exit;

final class Sanitizer {
	public function sanitize( PropertyDefinition $definition, $value ) {
		switch ( $definition->get( 'type' ) ) {
			case 'boolean': return is_bool( $value ) ? $value : null;
			case 'integer': return is_numeric( $value ) && (int) $value == $value ? (int) $value : null;
			case 'number': return is_numeric( $value ) ? (float) $value : null;
			case 'color': return $this->color( $definition, $value );
			case 'enum': return is_string( $value ) && in_array( $value, (array) $definition->get( 'enum', array() ), true ) ? $value : null;
			case 'url': return $this->url( $value );
			case 'string': return 'cssClass' === $definition->get( 'format' ) ? $this->css_class_list( $value ) : ( is_string( $value ) ? trim( wp_strip_all_tags( $value ) ) : null );
			case 'collection': return is_array( $value ) ? $this->collection( $definition, $value ) : null;
			default: return null;
		}
	}

	private function url( $value ) {
		if ( ! is_string( $value ) ) { return null; }
		$value = trim( $value );
		if ( '' === $value ) { return ''; }
		if ( ! filter_var( $value, FILTER_VALIDATE_URL ) ) { return null; }
		$scheme = strtolower( (string) wp_parse_url( $value, PHP_URL_SCHEME ) );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) { return null; }
		$clean = esc_url_raw( $value, array( 'http', 'https' ) );
		return '' === $clean ? null : $clean;
	}

	private function color( PropertyDefinition $definition, $value ) {
		if ( ! is_string( $value ) ) { return null; }
		$value = trim( $value );
		if ( $definition->get( 'allowTransparent' ) && 'transparent' === strtolower( $value ) ) { return 'transparent'; }
		if ( preg_match( '/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{4})$/', $value ) ) {
			$digits = substr( $value, 1 );
			$expanded = '';
			foreach ( str_split( $digits ) as $digit ) { $expanded .= $digit . $digit; }
			return '#' . strtoupper( $expanded );
		}
		return preg_match( '/^#[0-9A-Fa-f]{6}([0-9A-Fa-f]{2})?$/', $value ) ? strtoupper( $value ) : null;
	}

	private function css_class_list( $value ) {
		if ( ! is_string( $value ) ) { return null; }
		$value = trim( preg_replace( '/\s+/', ' ', $value ) );
		if ( '' === $value ) { return ''; }
		$classes = explode( ' ', $value );
		if ( count( $classes ) > 5 ) { return null; }
		foreach ( $classes as $class_name ) {
			if ( ! preg_match( '/^-?[_a-zA-Z]+[_a-zA-Z0-9-]*$/', $class_name ) ) { return null; }
		}
		return implode( ' ', $classes );
	}

	private function collection( PropertyDefinition $definition, array $value ) {
		if ( 'items' !== $definition->get( 'key' ) ) { return array_values( $value ); }
		$clean = array();
		foreach ( $value as $item ) {
			if ( ! is_array( $item ) || empty( $item['id'] ) ) { continue; }
			$id = sanitize_text_field( $item['id'] );
			if ( ! preg_match( '/^[a-z0-9_-]+(?::[a-z0-9_-]+)?$/', $id ) ) { continue; }
			$label = isset( $item['label'] ) ? trim( wp_strip_all_tags( (string) $item['label'] ) ) : '';
			$original = isset( $item['originalLabel'] ) ? trim( wp_strip_all_tags( (string) $item['originalLabel'] ) ) : $label;
			if ( '' === $label ) { $label = $original; }
			$clean[] = array(
				'id'            => $id,
				'target'        => isset( $item['target'] ) ? sanitize_title( $item['target'] ) : '',
				'label'         => function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 80 ) : substr( $label, 0, 80 ),
				'originalLabel' => function_exists( 'mb_substr' ) ? mb_substr( $original, 0, 80 ) : substr( $original, 0, 80 ),
				'provider'      => isset( $item['provider'] ) ? sanitize_key( $item['provider'] ) : 'woocommerce',
				'visible'       => ! isset( $item['visible'] ) || (bool) $item['visible'],
				'available'     => ! isset( $item['available'] ) || (bool) $item['available'],
			);
		}
		return $clean;
	}
}
