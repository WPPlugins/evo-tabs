<?php
namespace Evo\Tabs\Preview;

defined( 'ABSPATH' ) || exit;

use Evo\Tabs\Core\Plugin;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class PreviewModelController {
	private $factory;
	public function __construct( PreviewModelFactory $factory ) { $this->factory = $factory; }
	public function register() { add_action( 'rest_api_init', array( $this, 'register_route' ) ); }
	public function register_route() {
		register_rest_route( 'evo-tabs/v1', '/admin/preview-model', array(
			'methods' => 'POST',
			'callback' => array( $this, 'create' ),
			'permission_callback' => array( $this, 'can_create' ),
			'args' => array(
				'productId' => array( 'required' => true, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint' ),
				'config' => array( 'required' => true, 'type' => 'object' ),
			),
		) );
	}
	public function can_create( WP_REST_Request $request ) {
		$product_id = absint( $request->get_param( 'productId' ) );
		return current_user_can( 'manage_woocommerce' ) && $product_id && current_user_can( 'edit_post', $product_id );
	}
	public function create( WP_REST_Request $request ) {
		$config = $request->get_param( 'config' );
		$config = is_array( $config ) ? $config : array();
		if ( strlen( wp_json_encode( $config ) ) > 262144 ) {
			return new WP_Error( 'evo_tabs_preview_too_large', __( 'Preview configuration is too large.', 'evo-tabs' ), array( 'status' => 413 ) );
		}
		$normalized = Plugin::container()->get( 'canonical_configuration' )->normalize( $config );
		if ( ! $normalized['valid'] ) {
			$first_error = isset( $normalized['errors'][0]['path'] ) ? (string) $normalized['errors'][0]['path'] : '';
			/* translators: %s is the preview configuration property path rejected by validation. */
			$message = $first_error ? sprintf( __( 'Preview configuration is invalid at “%s”.', 'evo-tabs' ), $first_error ) : __( 'Preview configuration is invalid.', 'evo-tabs' );
			return new WP_Error( 'evo_tabs_preview_invalid', $message, array( 'status' => 422, 'errors' => $normalized['errors'] ) );
		}
		$model = $this->factory->create( absint( $request->get_param( 'productId' ) ), $normalized['settings'] );
		return is_wp_error( $model ) ? $model : new WP_REST_Response( $model, 200 );
	}
}
