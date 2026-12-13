<?php
namespace Evo\Tabs\LegacyRuntime;
defined( 'ABSPATH' ) || exit;
final class SectionDiscovery {
	public static function discover( $product_id = 0 ) {
		$previous_product = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
		$previous_post = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		$previous_wp_query = isset( $GLOBALS['wp_query'] ) ? $GLOBALS['wp_query'] : null;
		$previous_wp_the_query = isset( $GLOBALS['wp_the_query'] ) ? $GLOBALS['wp_the_query'] : null;
		$temporary_query = null;
		if ( $product_id && function_exists( 'wc_get_product' ) ) {
			$GLOBALS['product'] = wc_get_product( $product_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce tab filters require the selected product global.
			$GLOBALS['post'] = get_post( $product_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WooCommerce tab filters require the selected product context.
			$has_product_query = function_exists( 'is_product' ) && is_product() && (int) get_queried_object_id() === (int) $product_id;
			if ( ! $has_product_query && class_exists( '\\WP_Query' ) ) {
				$temporary_query = new \WP_Query(
					array(
						'p'                   => (int) $product_id,
						'post_type'           => 'product',
						'post_status'         => array( 'publish', 'draft', 'private' ),
						'posts_per_page'      => 1,
						'no_found_rows'       => true,
						'ignore_sticky_posts' => true,
					)
				);
				if ( $temporary_query->have_posts() ) {
					$GLOBALS['wp_query'] = $temporary_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Product-tab filters require a matching single-product query during REST preview discovery.
					$GLOBALS['wp_the_query'] = $temporary_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Product-tab filters may inspect the main query during discovery.
					$temporary_query->the_post();
				}
			}
		}
		try {
			$tabs = apply_filters( 'woocommerce_product_tabs', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce-owned public hook.
		} finally {
			if ( $product_id ) {
				$GLOBALS['wp_query'] = $previous_wp_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restore the request query immediately after discovery.
				$GLOBALS['wp_the_query'] = $previous_wp_the_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restore the request main query immediately after discovery.
				$GLOBALS['product'] = $previous_product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restore the WooCommerce product global immediately after discovery.
				$GLOBALS['post'] = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restore the request context immediately after discovery.
				if ( $previous_post instanceof \WP_Post ) { setup_postdata( $previous_post ); }
			}
		}
		$sections = array();
		if ( ! is_array( $tabs ) ) { return $sections; }
		foreach ( $tabs as $key => $tab ) {
			if ( ! is_array( $tab ) || empty( $tab['title'] ) ) { continue; }
			$key = sanitize_title( (string) $key );
			if ( '' === $key ) { continue; }
			$label = self::label( $tab['title'] );
			$sections[] = array(
				'id'            => 'woocommerce:' . $key,
				'target'        => 'tab-' . $key,
				'label'         => $label,
				'originalLabel' => $label,
				'provider'      => self::provider( isset( $tab['callback'] ) ? $tab['callback'] : null ),
				'visible'       => true,
				'available'     => true,
			);
		}
		return $sections;
	}

	public static function reconcile( array $discovered, array $configured ) {
		$available = array();
		foreach ( $discovered as $section ) {
			if ( ! empty( $section['id'] ) ) { $available[ $section['id'] ] = $section; }
		}
		$result = array();
		$used = array();
		foreach ( $configured as $saved ) {
			if ( ! is_array( $saved ) || empty( $saved['id'] ) ) { continue; }
			$id = (string) $saved['id'];
			if ( ! isset( $available[ $id ] ) && 0 === strpos( $id, 'tab-' ) ) {
				$legacy_id = 'woocommerce:' . substr( $id, 4 );
				if ( isset( $available[ $legacy_id ] ) ) { $id = $legacy_id; }
			}
			if ( isset( $used[ $id ] ) ) { continue; }
			if ( isset( $available[ $id ] ) ) {
				$item = $available[ $id ];
				$has_custom_label = ! empty( $saved['label'] ) && ( empty( $saved['originalLabel'] ) || (string) $saved['label'] !== (string) $saved['originalLabel'] );
				$item['label'] = $has_custom_label ? self::label( $saved['label'] ) : $item['originalLabel'];
				$item['visible'] = ! isset( $saved['visible'] ) || (bool) $saved['visible'];
			} else {
				if ( self::discard_missing_extension_item( $saved, $id ) ) { continue; }
				$provider = isset( $saved['provider'] ) ? sanitize_key( $saved['provider'] ) : 'unknown';
				$item = array(
					'id'            => sanitize_text_field( $id ),
					'target'        => isset( $saved['target'] ) ? sanitize_title( $saved['target'] ) : '',
					'label'         => self::label( isset( $saved['label'] ) ? $saved['label'] : $id ),
					'originalLabel' => self::label( isset( $saved['originalLabel'] ) ? $saved['originalLabel'] : ( isset( $saved['label'] ) ? $saved['label'] : $id ) ),
					'provider'      => $provider,
					'visible'       => ! isset( $saved['visible'] ) || (bool) $saved['visible'],
					'available'     => false,
					'editorVisible' => ! self::hide_missing_provider_item( $provider ),
				);
			}
			$result[] = $item;
			$used[ $id ] = true;
		}
		foreach ( $available as $id => $section ) {
			if ( ! isset( $used[ $id ] ) ) { $result[] = $section; }
		}
		return array_values( $result );
	}

	private static function provider( $callback ) {
		$filename = '';
		try {
			if ( is_array( $callback ) && 2 === count( $callback ) ) {
				$reflection = new \ReflectionMethod( $callback[0], $callback[1] );
				$filename = (string) $reflection->getFileName();
			} elseif ( is_string( $callback ) || $callback instanceof \Closure ) {
				$reflection = new \ReflectionFunction( $callback );
				$filename = (string) $reflection->getFileName();
			}
		} catch ( \Throwable $error ) {
			$filename = '';
		}
		if ( '' === $filename || ! defined( 'WP_PLUGIN_DIR' ) ) { return 'woocommerce'; }
		$filename = wp_normalize_path( $filename );
		$plugin_dir = trailingslashit( wp_normalize_path( WP_PLUGIN_DIR ) );
		if ( 0 !== strpos( $filename, $plugin_dir ) ) { return 'woocommerce'; }
		$relative = ltrim( substr( $filename, strlen( $plugin_dir ) ), '/' );
		$parts = explode( '/', $relative );
		$slug = count( $parts ) > 1 ? $parts[0] : basename( $parts[0], '.php' );
		return '' === sanitize_key( $slug ) ? 'woocommerce' : sanitize_key( $slug );
	}

	private static function discard_missing_extension_item( array $saved, $id ) {
		$core_ids = array( 'woocommerce:description', 'woocommerce:additional_information', 'woocommerce:reviews' );
		if ( in_array( $id, $core_ids, true ) ) { return false; }
		$provider = isset( $saved['provider'] ) ? sanitize_key( $saved['provider'] ) : 'unknown';
		if ( ! in_array( $provider, array( '', 'unknown', 'woocommerce' ), true ) ) {
			return ! self::provider_is_installed( $provider );
		}
		return ! self::has_installed_tab_extension();
	}

	private static function hide_missing_provider_item( $provider ) {
		return in_array(
			$provider,
			array(
				'yith-woocommerce-tab-manager',
				'yith-woocommerce-tab-manager-premium',
				'wp-expand-tabs-free',
				'wp-expand-tabs-pro',
			),
			true
		);
	}

	private static function installed_plugins() {
		static $plugins = null;
		if ( null !== $plugins ) { return $plugins; }
		if ( ! function_exists( 'get_plugins' ) && defined( 'ABSPATH' ) ) {
			$plugin_api = ABSPATH . 'wp-admin/includes/plugin.php';
			if ( is_readable( $plugin_api ) ) { require_once $plugin_api; }
		}
		$plugins = function_exists( 'get_plugins' ) ? get_plugins() : array();
		return is_array( $plugins ) ? $plugins : array();
	}

	private static function provider_is_installed( $provider ) {
		foreach ( array_keys( self::installed_plugins() ) as $plugin_file ) {
			$plugin_file = wp_normalize_path( $plugin_file );
			$parts = explode( '/', $plugin_file );
			$slug = count( $parts ) > 1 ? $parts[0] : basename( $parts[0], '.php' );
			if ( sanitize_key( $slug ) === $provider ) { return true; }
		}
		return false;
	}

	private static function has_installed_tab_extension() {
		foreach ( self::installed_plugins() as $plugin_file => $data ) {
			$name = isset( $data['Name'] ) ? (string) $data['Name'] : '';
			$identity = strtolower( wp_normalize_path( $plugin_file ) . ' ' . $name );
			if ( false !== strpos( $identity, 'evo-tabs' ) || false !== strpos( $identity, 'woocommerce/woocommerce.php' ) ) { continue; }
			if ( preg_match( '/(yith[^\n]*tab|smart[^\n]*tab|product[^\n]*tab|tab[^\n]*woocommerce)/i', $identity ) ) { return true; }
		}
		return false;
	}

	private static function label( $value ) {
		$value = trim( wp_strip_all_tags( (string) $value ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 80 ) : substr( $value, 0, 80 );
	}
}
