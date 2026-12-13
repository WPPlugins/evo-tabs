<?php
namespace Evo\Tabs\Config;

defined( 'ABSPATH' ) || exit;

use LogicException;

final class PropertyRegistry {
	private $definitions = array();
	private $frozen = false;

	public function register( PropertyDefinition $definition ) {
		if ( $this->frozen ) { throw new LogicException( esc_html__( 'EVO Tabs property registry is frozen.', 'evo-tabs' ) ); }
		$key = $definition->key();
		if ( isset( $this->definitions[ $key ] ) ) { throw new LogicException( sprintf( /* translators: %s: property key. */ esc_html__( 'Duplicate property key: %s', 'evo-tabs' ), esc_html( $key ) ) ); }
		$this->definitions[ $key ] = $definition;
		return $this;
	}

	public function freeze() {
		if ( $this->frozen ) { return; }
		$this->definitions = apply_filters( 'evo_tabs_property_definitions', $this->definitions, $this );
		ksort( $this->definitions );
		$this->frozen = true;
		do_action( 'evo_tabs_property_registry_frozen', $this );
	}

	public function get( $key ) { return isset( $this->definitions[ $key ] ) ? $this->definitions[ $key ] : null; }
	public function all() { $this->freeze(); return $this->definitions; }
	public function schema_for_scope( $scope ) {
		$result = array();
		foreach ( $this->all() as $key => $definition ) {
			if ( in_array( $scope, $definition->get( 'scopes' ), true ) ) { $result[ $key ] = $definition->to_array(); }
		}
		return $result;
	}

	public function schema() {
		$properties = array_map( function ( $definition ) { return $definition->to_array(); }, $this->all() );
		$revision = hash( 'sha256', wp_json_encode( $properties ) );
		return array( 'schemaVersion' => 2, 'registryRevision' => $revision, 'properties' => $properties );
	}

	public static function v1() {
		$registry = new self();
		$global = array( 'global', 'category', 'product', 'preview' );
		$device = array_merge( $global, array( 'device' ) );
		$group_labels = array(
			'Experience'    => __( 'Experience', 'evo-tabs' ),
			'Layout'        => __( 'Layout', 'evo-tabs' ),
			'Appearance'    => __( 'Appearance', 'evo-tabs' ),
			'Tabs'          => __( 'Tabs', 'evo-tabs' ),
			'Indicator'     => __( 'Indicator', 'evo-tabs' ),
			'Sticky'        => __( 'Sticky', 'evo-tabs' ),
			'Overflow'      => __( 'Overflow', 'evo-tabs' ),
			'Menu'          => __( 'Menu', 'evo-tabs' ),
			'Navigation Items' => __( 'Navigation Items', 'evo-tabs' ),
			'Navigation'    => __( 'Navigation items', 'evo-tabs' ),
			'CTA'           => __( 'CTA', 'evo-tabs' ),
			'Action button' => __( 'Action button', 'evo-tabs' ),
			'Advanced'      => __( 'Advanced', 'evo-tabs' ),
			'Accessibility' => __( 'Accessibility', 'evo-tabs' ),
			'Responsive'    => __( 'Responsive', 'evo-tabs' ),
		);
		$definitions = array(
			array( 'experience','Experience',__( 'Experience', 'evo-tabs' ),'enum','minimal',$global,'minimal_experience','full',array( 'minimal' ) ),
			array( 'alignment','Layout',__( 'Alignment', 'evo-tabs' ),'enum','center',$device,'global_settings','soft',array( 'left','center','right' ) ),
			array( 'height','Layout',__( 'Height', 'evo-tabs' ),'integer',56,$device,'global_settings','soft',null,40,120,'--evo-tabs-height' ),
			array( 'gap','Layout',__( 'Item spacing', 'evo-tabs' ),'integer',32,$device,'global_settings','soft',null,0,96,'--evo-tabs-gap' ),
			array( 'paddingInline','Layout',__( 'Horizontal padding', 'evo-tabs' ),'integer',24,$device,'global_settings','soft',null,0,96,'--evo-tabs-padding-inline' ),
			array( 'background','Appearance',__( 'Navigation background', 'evo-tabs' ),'color','transparent',$global,'global_settings','soft',null,null,null,'--evo-tabs-background' ),
			array( 'textColor','Appearance',__( 'Inactive tab text color', 'evo-tabs' ),'color','#151525',$global,'global_settings','soft',null,null,null,'--evo-tabs-text-color' ),
			array( 'activeColor','Appearance',__( 'Active tab text color', 'evo-tabs' ),'color','#A26EFC',$global,'global_settings','soft',null,null,null,'--evo-tabs-active-color' ),
			array( 'borderColor','Appearance',__( 'Bar border color', 'evo-tabs' ),'color','transparent',$global,'global_settings','soft',null,null,null,'--evo-tabs-border-color' ),
			array( 'borderWidth','Appearance',__( 'Bar border width', 'evo-tabs' ),'integer',0,$global,'global_settings','soft',null,0,8,'--evo-tabs-border-width' ),
			array( 'shadow','Appearance',__( 'Sticky shadow', 'evo-tabs' ),'boolean',false,$global,'global_settings','soft' ),
			array( 'tab.style','Tabs',__( 'Tab appearance', 'evo-tabs' ),'enum','default',$global,'global_settings','soft',array( 'default','button' ) ),
			array( 'tab.background','Tabs',__( 'Tab background', 'evo-tabs' ),'color','transparent',$global,'global_settings','soft',null,null,null,'--evo-tabs-tab-background' ),
			array( 'tab.hoverBackground','Tabs',__( 'Tab hover background', 'evo-tabs' ),'color','transparent',$global,'global_settings','soft',null,null,null,'--evo-tabs-tab-hover-background' ),
			array( 'tab.activeBackground','Tabs',__( 'Active tab background', 'evo-tabs' ),'color','transparent',$global,'global_settings','soft',null,null,null,'--evo-tabs-tab-active-background' ),
			array( 'tab.borderColor','Tabs',__( 'Tab border color', 'evo-tabs' ),'color','transparent',$global,'global_settings','soft',null,null,null,'--evo-tabs-tab-border-color' ),
			array( 'tab.borderWidth','Tabs',__( 'Tab border width', 'evo-tabs' ),'integer',0,$global,'global_settings','soft',null,0,8,'--evo-tabs-tab-border-width' ),
			array( 'tab.borderRadius','Tabs',__( 'Tab border radius', 'evo-tabs' ),'integer',0,$global,'global_settings','soft',null,0,48,'--evo-tabs-tab-border-radius' ),
			array( 'tab.paddingInline','Tabs',__( 'Tab horizontal padding', 'evo-tabs' ),'integer',0,$global,'global_settings','soft',null,0,48,'--evo-tabs-tab-padding-inline' ),
			array( 'indicator.type','Indicator',__( 'Indicator style', 'evo-tabs' ),'enum','underline',$global,'global_settings','soft',array( 'underline','pill','bar','none' ) ),
			array( 'indicator.color','Indicator',__( 'Indicator color', 'evo-tabs' ),'color','#A26EFC',$global,'global_settings','soft',null,null,null,'--evo-tabs-indicator-color' ),
			array( 'indicator.thickness','Indicator',__( 'Indicator thickness', 'evo-tabs' ),'integer',2,$global,'global_settings','soft',null,1,8,'--evo-tabs-indicator-thickness' ),
			array( 'indicator.offset','Indicator',__( 'Bottom offset', 'evo-tabs' ),'integer',0,$global,'global_settings','soft',null,-12,24,'--evo-tabs-indicator-offset' ),
			array( 'sticky.enabled','Sticky',__( 'Sticky navigation', 'evo-tabs' ),'boolean',true,$global,'global_settings','runtime' ),
			array( 'sticky.offset','Sticky',__( 'Sticky offset', 'evo-tabs' ),'integer',0,$global,'global_settings','runtime',null,-200,500,'--evo-tabs-sticky-offset' ),
			array( 'sticky.mode','Sticky',__( 'Sticky mode', 'evo-tabs' ),'enum','always',$global,'global_settings','runtime',array( 'always','scroll-up','after-hero' ) ),
			array( 'sticky.background','Sticky',__( 'Sticky bar background', 'evo-tabs' ),'color','transparent',$global,'global_settings','soft',null,null,null,'--evo-tabs-sticky-background' ),
			array( 'overflow.desktop','Overflow',__( 'When tabs don’t fit on desktop', 'evo-tabs' ),'enum','wrap',$global,'global_settings','runtime',array( 'wrap','scroll','menu' ) ),
			array( 'overflow.tablet','Overflow',__( 'Tablet overflow', 'evo-tabs' ),'enum','scroll',$global,'global_settings','runtime',array( 'wrap','scroll','menu' ) ),
			array( 'overflow.mobile','Overflow',__( 'Mobile overflow', 'evo-tabs' ),'enum','scroll',$global,'global_settings','runtime',array( 'wrap','scroll','menu' ) ),
			array( 'menu.background','Menu',__( 'Menu button background', 'evo-tabs' ),'color','transparent',$global,'global_settings','soft',null,null,null,'--evo-tabs-menu-button-background' ),
			array( 'menu.textColor','Menu',__( 'Menu button text and chevron color', 'evo-tabs' ),'color','#151525',$global,'global_settings','soft',null,null,null,'--evo-tabs-menu-button-text-color' ),
			array( 'items','Navigation Items',__( 'Navigation items', 'evo-tabs' ),'collection',array(),$global,'global_settings','runtime' ),
			array( 'cta.mode','CTA',__( 'Button action', 'evo-tabs' ),'enum','configure',$global,'global_settings','runtime',array( 'configure','cart','link','none' ) ),
			array( 'cta.label','CTA',__( 'CTA label', 'evo-tabs' ),'string',__( 'Configure Product', 'evo-tabs' ),$global,'global_settings','runtime' ),
			array( 'cta.background','CTA',__( 'Button background color', 'evo-tabs' ),'color','#22232B',$global,'global_settings','soft',null,null,null,'--evo-tabs-cta-background' ),
			array( 'cta.textColor','CTA',__( 'Button text color', 'evo-tabs' ),'color','#FFFFFF',$global,'global_settings','soft',null,null,null,'--evo-tabs-cta-text-color' ),
			array( 'cta.url','CTA',__( 'CTA URL', 'evo-tabs' ),'url','',$global,'global_settings','runtime' ),
			array( 'cta.target','CTA',__( 'CTA target', 'evo-tabs' ),'enum','_self',$global,'global_settings','runtime',array( '_self','_blank' ) ),
			array( 'customClass','Advanced',__( 'Custom CSS class', 'evo-tabs' ),'string','',$global,'global_settings','runtime' ),
			array( 'accessibility.focusTarget','Accessibility',__( 'Keyboard focus destination', 'evo-tabs' ),'enum','heading',$global,'global_settings','runtime',array( 'heading','panel','none' ) ),
		);
		foreach ( $definitions as $row ) {
			$metadata = array( 'key'=>$row[0], 'group'=>$row[1], 'label'=>$row[2], 'type'=>$row[3], 'default'=>$row[4], 'scopes'=>$row[5], 'capability'=>$row[6], 'refreshType'=>$row[7] );
			$key = $row[0];
			if ( 'experience' === $key ) { $metadata['editorHidden'] = true; }
			if ( 'items' === $key ) { $metadata['panel'] = 'content'; $metadata['group'] = 'Navigation'; }
			if ( 0 === strpos( $key, 'cta.' ) && ! in_array( $key, array( 'cta.background', 'cta.textColor' ), true ) ) { $metadata['panel'] = 'content'; $metadata['group'] = 'Action button'; }
			if ( in_array( $key, array( 'borderColor','borderWidth','shadow' ), true ) ) { $metadata['editorHidden'] = true; }
			if ( in_array( $key, array( 'textColor','activeColor' ), true ) ) { $metadata['panel'] = 'style'; $metadata['group'] = 'Tabs'; }
			if ( 0 === strpos( $key, 'tab.' ) ) { $metadata['panel'] = 'style'; $metadata['group'] = 'Tabs'; }
			if ( 0 === strpos( $key, 'indicator.' ) ) { $metadata['panel'] = 'style'; $metadata['group'] = 'Tabs'; }
			if ( 'background' === $key ) { $metadata['panel'] = 'style'; $metadata['group'] = 'Tabs'; }
			if ( in_array( $key, array( 'alignment','height','gap','paddingInline' ), true ) ) { $metadata['panel'] = 'style'; $metadata['group'] = 'Layout'; }
			if ( in_array( $key, array( 'cta.background', 'cta.textColor' ), true ) ) { $metadata['panel'] = 'style'; $metadata['group'] = 'Action button'; }
			if ( in_array( $key, array( 'cta.url', 'cta.target' ), true ) ) { $metadata['visibleWhen'] = array( 'path' => 'cta.mode', 'equals' => 'link' ); }
			if ( 'alignment' === $key ) { $metadata['enumLabels'] = array( 'left'=>__( 'Left', 'evo-tabs' ), 'center'=>__( 'Center', 'evo-tabs' ), 'right'=>__( 'Right', 'evo-tabs' ) ); }
			if ( 'cta.mode' === $key ) { $metadata['enumLabels'] = array( 'configure'=>__( 'Configure', 'evo-tabs' ), 'cart'=>__( 'Cart', 'evo-tabs' ), 'link'=>__( 'Link', 'evo-tabs' ), 'none'=>__( 'None', 'evo-tabs' ) ); }
			if ( 'cta.target' === $key ) { $metadata['enumLabels'] = array( '_self'=>__( 'Same tab', 'evo-tabs' ), '_blank'=>__( 'New tab', 'evo-tabs' ) ); }
			if ( 'cta.url' === $key ) { $metadata['help'] = __( 'Enter a complete http:// or https:// URL.', 'evo-tabs' ); }
			if ( 'cta.label' === $key ) { $metadata['maxLength'] = 80; }
			if ( in_array( $key, array( 'cta.mode','cta.label','cta.url','cta.target' ), true ) ) { $metadata['editorOrder'] = array_search( $key, array( 'cta.mode','cta.label','cta.url','cta.target' ), true ); }
			if ( 0 === strpos( $key, 'sticky.' ) ) { $metadata['panel'] = 'behavior'; $metadata['group'] = 'Sticky'; }
			if ( 'sticky.mode' === $key ) { $metadata['enumLabels'] = array( 'always'=>__( 'Always', 'evo-tabs' ), 'scroll-up'=>__( 'Scroll up', 'evo-tabs' ), 'after-hero'=>__( 'After the product intro', 'evo-tabs' ) ); }
			if ( 'sticky.background' === $key ) { $metadata['editorHidden'] = true; }
			if ( 0 === strpos( $key, 'overflow.' ) ) {
				$metadata['panel'] = 'behavior';
				$metadata['group'] = 'Responsive';
				$metadata['enumLabels'] = array( 'wrap'=>__( 'Wrap', 'evo-tabs' ), 'scroll'=>__( 'Scroll', 'evo-tabs' ), 'menu'=>__( 'Menu', 'evo-tabs' ) );
				$metadata['editorOrder'] = array_search( $key, array( 'overflow.desktop','overflow.tablet','overflow.mobile' ), true );
			}
			if ( 0 === strpos( $key, 'menu.' ) ) {
				$metadata['panel'] = 'style';
				$metadata['group'] = 'Menu';
				$metadata['visibleWhen'] = array( 'any'=>array(
					array( 'path'=>'overflow.desktop', 'equals'=>'menu' ),
					array( 'path'=>'overflow.tablet', 'equals'=>'menu' ),
					array( 'path'=>'overflow.mobile', 'equals'=>'menu' ),
				) );
				$metadata['editorOrder'] = 'menu.background' === $key ? 0 : 1;
			}
			if ( 'customClass' === $key ) { $metadata['panel'] = 'behavior'; $metadata['group'] = 'Advanced'; }
			if ( in_array( $key, array( 'background','borderColor','tab.background','tab.hoverBackground','tab.activeBackground','tab.borderColor','sticky.background','menu.background' ), true ) ) { $metadata['allowTransparent'] = true; }
			if ( 'customClass' === $key ) { $metadata['format'] = 'cssClass'; }
			if ( 'customClass' === $key ) { $metadata['label'] = __( 'Custom CSS classes', 'evo-tabs' ); $metadata['help'] = __( 'Enter up to five class names, separated by spaces.', 'evo-tabs' ); }
			if ( 'tab.style' === $key ) { $metadata['enumLabels'] = array( 'default'=>__( 'Default', 'evo-tabs' ), 'button'=>__( 'Button tabs', 'evo-tabs' ) ); $metadata['editorOrder'] = 0; }
			if ( in_array( $key, array( 'textColor','activeColor' ), true ) ) { $metadata['editorOrder'] = 'textColor' === $key ? 10 : 20; }
			if ( 'indicator.type' === $key ) { $metadata['visibleWhen'] = array( 'path'=>'tab.style', 'equals'=>'default' ); $metadata['enumLabels'] = array( 'underline'=>__( 'Underline', 'evo-tabs' ), 'pill'=>__( 'Pill', 'evo-tabs' ), 'bar'=>__( 'Bar', 'evo-tabs' ), 'none'=>__( 'None', 'evo-tabs' ) ); }
			if ( 'indicator.color' === $key ) {
				$metadata['visibleWhen'] = array( 'all'=>array(
					array( 'path'=>'tab.style', 'equals'=>'default' ),
					array( 'path'=>'indicator.type', 'in'=>array( 'underline','pill','bar' ) ),
				) );
			}
			if ( 'indicator.thickness' === $key ) {
				$metadata['visibleWhen'] = array( 'all'=>array(
					array( 'path'=>'tab.style', 'equals'=>'default' ),
					array( 'path'=>'indicator.type', 'in'=>array( 'underline','bar' ) ),
				) );
			}
			if ( 'indicator.offset' === $key ) {
				$metadata['visibleWhen'] = array( 'all'=>array(
					array( 'path'=>'tab.style', 'equals'=>'default' ),
					array( 'path'=>'indicator.type', 'equals'=>'underline' ),
				) );
			}
			if ( in_array( $key, array( 'indicator.type','indicator.color','indicator.thickness','indicator.offset' ), true ) ) { $metadata['editorOrder'] = array_search( $key, array( 'indicator.type','indicator.color','indicator.thickness','indicator.offset' ), true ) + 30; }
			if ( 'background' === $key ) { $metadata['editorOrder'] = 100; }
			if ( 0 === strpos( $key, 'tab.' ) && 'tab.style' !== $key ) { $metadata['visibleWhen'] = array( 'path'=>'tab.style', 'equals'=>'button' ); }
			if ( in_array( $key, array( 'tab.background','tab.hoverBackground','tab.activeBackground','tab.borderColor','tab.borderWidth','tab.borderRadius','tab.paddingInline' ), true ) ) { $metadata['editorOrder'] = array_search( $key, array( 'tab.background','tab.hoverBackground','tab.activeBackground','tab.borderColor','tab.borderWidth','tab.borderRadius','tab.paddingInline' ), true ) + 30; }
			if ( in_array( $key, array( 'alignment','height','gap','paddingInline' ), true ) ) { $metadata['editorOrder'] = array_search( $key, array( 'alignment','height','gap','paddingInline' ), true ); }
			if ( in_array( $key, array( 'cta.background','cta.textColor' ), true ) ) { $metadata['editorOrder'] = 'cta.background' === $key ? 0 : 1; }
			if ( 'accessibility.focusTarget' === $key ) {
				$metadata['panel'] = 'behavior';
				$metadata['group'] = 'Advanced';
				$metadata['enumLabels'] = array(
					'heading' => __( 'Section heading', 'evo-tabs' ),
					'panel'   => __( 'Section panel', 'evo-tabs' ),
					'none'    => __( 'Keep focus on navigation', 'evo-tabs' ),
				);
				$metadata['help'] = __( 'Applies to keyboard activation only. Pointer activation keeps focus on the navigation item.', 'evo-tabs' );
				$metadata['editorOrder'] = 0;
			}
			if ( isset( $row[8] ) ) { $metadata['enum'] = $row[8]; }
			if ( isset( $row[9] ) ) { $metadata['min'] = $row[9]; }
			if ( isset( $row[10] ) ) { $metadata['max'] = $row[10]; }
			if ( isset( $row[11] ) ) { $metadata['cssVariable'] = $row[11]; }
			$metadata['validation'] = array_filter( array(
				'enum' => isset( $metadata['enum'] ) ? $metadata['enum'] : null,
				'min'  => isset( $metadata['min'] ) ? $metadata['min'] : null,
				'max'  => isset( $metadata['max'] ) ? $metadata['max'] : null,
			), function ( $value ) { return null !== $value; } );
			$metadata['groupLabel'] = isset( $group_labels[ $metadata['group'] ] ) ? $group_labels[ $metadata['group'] ] : $metadata['group'];
			$registry->register( new PropertyDefinition( $metadata ) );
		}
		return $registry;
	}
}
