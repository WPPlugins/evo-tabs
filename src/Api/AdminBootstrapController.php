<?php
namespace Evo\Tabs\Api;

defined( 'ABSPATH' ) || exit;

use Evo\Tabs\Config\Defaults;
use Evo\Tabs\Core\Plugin;
use WP_REST_Request;
use WP_REST_Response;

final class AdminBootstrapController {
	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_route' ) );
	}

	public function register_route() {
		register_rest_route(
			'evo-tabs/v1',
			'/admin/bootstrap',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
	}

	public function can_manage() {
		return current_user_can( 'manage_woocommerce' );
	}

	public function get( WP_REST_Request $request ) {
		return new WP_REST_Response( $this->data(), 200 );
	}

	public function data() {
		$capabilities = Plugin::container()->get( 'capabilities' )->all();
		$routes = array( 'home', 'diagnostics' );

		$settings = Defaults::normalize( get_option( 'evo_tabs_settings', Defaults::all() ) );
		$products = array();
		if ( function_exists( 'wc_get_products' ) ) {
			$items = wc_get_products(
				array(
					'limit'   => 100,
					'status'  => array( 'publish', 'draft', 'private' ),
					'orderby' => 'title',
					'order'   => 'ASC',
					'return'  => 'objects',
				)
			);
			foreach ( $items as $product ) {
				$products[] = array(
					'id'     => $product->get_id(),
					'name'   => $product->get_name(),
					'status' => $product->get_status(),
					'editUrl'=> get_edit_post_link( $product->get_id(), 'raw' ),
				);
			}
		}

		return array(
				'products'              => $products,
				'capabilities'          => $capabilities,
				'routes'                => $routes,
				'settings'              => $settings,
				'defaultsHash'          => hash( 'sha256', wp_json_encode( Defaults::all() ) ),
				'nonceExpiresInSeconds' => 43200,
				'addProductUrl'         => admin_url( 'post-new.php?post_type=product' ),
				'compatibilityWarnings' => array(),
				'propertySchema'        => Plugin::container()->get( 'property_registry' )->schema(),
		);
	}
}
