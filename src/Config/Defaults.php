<?php
namespace Evo\Tabs\Config;

defined( 'ABSPATH' ) || exit;

final class Defaults {
	public static function all() {
		return array(
			'schema_version' => EVO_TABS_SCHEMA_VERSION,
			'enabled'        => true,
			'experience'     => 'minimal',
			'alignment'      => 'center',
			'height'         => 56,
			'gap'            => 32,
			'paddingInline'  => 24,
			'background'     => 'transparent',
			'textColor'      => '#151525',
			'activeColor'    => '#A26EFC',
			'borderColor'    => 'transparent',
			'borderWidth'    => 0,
			'shadow'         => false,
			'tab'            => array(
				'style'           => 'default',
				'background'      => 'transparent',
				'hoverBackground' => 'transparent',
				'activeBackground' => 'transparent',
				'borderColor'     => 'transparent',
				'borderWidth'     => 0,
				'borderRadius'    => 0,
				'paddingInline'   => 0,
			),
			'indicator'      => array( 'type'=>'underline', 'color'=>'#A26EFC', 'thickness'=>2, 'offset'=>0 ),
			'sticky'         => array( 'enabled'=>true, 'offset'=>0, 'mode'=>'always', 'background'=>'transparent' ),
			'overflow'       => array( 'desktop'=>'wrap', 'tablet'=>'scroll', 'mobile'=>'scroll' ),
			'menu'           => array( 'background'=>'transparent', 'textColor'=>'#151525' ),
			'items'          => array(),
			'cta'            => array( 'mode'=>'configure', 'label'=>__( 'Configure Product', 'evo-tabs' ), 'background'=>'#22232B', 'textColor'=>'#FFFFFF', 'url'=>'', 'target'=>'_self' ),
			'customClass'    => '',
			'responsive'     => array( 'tablet'=>array(), 'mobile'=>array() ),
			'accessibility'  => array( 'focusTarget'=>'heading' ),
		);
	}

	public static function normalize( $settings ) {
		$settings = is_array( $settings ) ? $settings : array();
		if ( isset( $settings['appearance'] ) && is_array( $settings['appearance'] ) ) {
			$legacy = $settings['appearance'];
			foreach ( array( 'alignment', 'height', 'background' ) as $key ) {
				if ( isset( $legacy[ $key ] ) && ! isset( $settings[ $key ] ) ) { $settings[ $key ] = $legacy[ $key ]; }
			}
			if ( isset( $legacy['border_color'] ) && ! isset( $settings['borderColor'] ) ) { $settings['borderColor'] = $legacy['border_color']; }
			if ( isset( $legacy['active_indicator'] ) && ! isset( $settings['indicator']['type'] ) ) {
				$settings['indicator'] = isset( $settings['indicator'] ) && is_array( $settings['indicator'] ) ? $settings['indicator'] : array();
				$settings['indicator']['type'] = $legacy['active_indicator'];
			}
			unset( $settings['appearance'] );
		}
		$responsive = isset( $settings['responsive'] ) && is_array( $settings['responsive'] ) ? $settings['responsive'] : array();
		$settings['responsive'] = array( 'tablet'=>array(), 'mobile'=>array() );
		foreach ( array( 'tablet', 'mobile' ) as $device ) {
			$source = isset( $responsive[ $device ] ) && is_array( $responsive[ $device ] ) ? $responsive[ $device ] : array();
			foreach ( array( 'alignment', 'height', 'gap', 'paddingInline' ) as $key ) {
				if ( array_key_exists( $key, $source ) ) { $settings['responsive'][ $device ][ $key ] = $source[ $key ]; }
			}
		}
		$normalized = array_replace_recursive( self::all(), $settings );
		$normalized['borderColor'] = 'transparent';
		$normalized['borderWidth'] = 0;
		$normalized['shadow'] = false;
		$normalized['sticky']['background'] = $normalized['background'];
		return $normalized;
	}
}
