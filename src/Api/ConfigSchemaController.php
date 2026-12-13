<?php
namespace Evo\Tabs\Api;

defined( 'ABSPATH' ) || exit;

use Evo\Tabs\Core\Plugin;
use WP_REST_Request;
use WP_REST_Response;

final class ConfigSchemaController {
	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_route' ) );
		add_action( 'wp_ajax_evo_tabs_save_config', array( $this, 'save_ajax' ) );
	}
	public function register_route() {
		register_rest_route( 'evo-tabs/v1', '/config/schema', array(
			'methods' => 'GET',
			'callback' => array( $this, 'get' ),
			'permission_callback' => array( $this, 'can_manage' ),
		) );
		register_rest_route( 'evo-tabs/v1', '/config/validate', array(
			'methods' => 'POST',
			'callback' => array( $this, 'validate' ),
			'permission_callback' => array( $this, 'can_manage' ),
			'args' => array(
				'scope' => array( 'type'=>'string', 'enum'=>array( 'global', 'category', 'product', 'device', 'preview' ), 'default'=>'global', 'sanitize_callback'=>'sanitize_key' ),
				'values' => array( 'required'=>true, 'type'=>'object' ),
			),
		) );
		register_rest_route( 'evo-tabs/v1', '/config', array(
			'methods' => 'POST',
			'callback' => array( $this, 'save' ),
			'permission_callback' => array( $this, 'can_manage' ),
			'args' => array( 'settings'=>array( 'required'=>true, 'type'=>'object' ) ),
		) );
	}
	public function can_manage() { return current_user_can( 'manage_woocommerce' ); }
	public function get( WP_REST_Request $request ) { return new WP_REST_Response( Plugin::container()->get( 'property_registry' )->schema(), 200 ); }
	public function validate( WP_REST_Request $request ) {
		$payload = $request->get_json_params();
		$scope = isset( $payload['scope'] ) ? sanitize_key( $payload['scope'] ) : 'global';
		$values = isset( $payload['values'] ) && is_array( $payload['values'] ) ? $payload['values'] : array();
		$result = Plugin::container()->get( 'property_validator' )->validate( $values, $scope );
		return new WP_REST_Response( array( 'valid'=>$result->passes(), 'values'=>$result->values(), 'errors'=>$result->errors() ), $result->passes() ? 200 : 422 );
	}
	public function save( WP_REST_Request $request ) {
		$payload = $request->get_json_params();
		$result = $this->save_payload( is_array( $payload ) ? $payload : array() );
		return new WP_REST_Response( $result['body'], $result['status'] );
	}
	public function save_ajax() {
		check_ajax_referer( 'evo_tabs_save', 'nonce' );
		if ( ! $this->can_manage() ) { wp_send_json_error( array( 'message'=>__( 'You do not have permission to save EVO Tabs.', 'evo-tabs' ) ), 403 ); }
		// JSON must remain intact here; every decoded value is sanitized and validated by CanonicalConfiguration before storage.
		$raw = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! is_string( $raw ) || strlen( $raw ) > 262144 ) {
			wp_send_json_error( array( 'message'=>__( 'The EVO Tabs settings payload is too large.', 'evo-tabs' ) ), 413 );
		}
		$settings = json_decode( $raw, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $settings ) ) {
			wp_send_json_error( array( 'message'=>__( 'The EVO Tabs settings payload is invalid.', 'evo-tabs' ) ), 422 );
		}
		$result = $this->save_payload( array( 'settings'=>is_array( $settings ) ? $settings : array() ) );
		if ( 200 !== $result['status'] ) { wp_send_json_error( $result['body'], $result['status'] ); }
		wp_send_json_success( $result['body'] );
	}
	private function save_payload( array $payload ) {
		$settings = isset( $payload['settings'] ) && is_array( $payload['settings'] ) ? $payload['settings'] : array();
		$result = Plugin::container()->get( 'canonical_configuration' )->normalize( $settings );
		if ( ! $result['valid'] ) {
			$first_error = isset( $result['errors'][0]['path'] ) ? (string) $result['errors'][0]['path'] : '';
			/* translators: %s is the configuration property path rejected by validation. */
			$message = $first_error ? sprintf( __( 'Settings are invalid at “%s”.', 'evo-tabs' ), $first_error ) : __( 'WordPress rejected the settings.', 'evo-tabs' );
			return array( 'status'=>422, 'body'=>array( 'saved'=>false, 'message'=>$message, 'errors'=>$result['errors'] ) );
		}
		$normalized = $result['settings'];
		if ( false === update_option( 'evo_tabs_settings', $normalized ) && $normalized !== get_option( 'evo_tabs_settings' ) ) {
			return array( 'status'=>500, 'body'=>array( 'saved'=>false, 'errors'=>array( array( 'path'=>'settings','code'=>'write_failed','message'=>__( 'Settings could not be saved.', 'evo-tabs' ) ) ) ) );
		}
		return array( 'status'=>200, 'body'=>array( 'saved'=>true, 'settings'=>$normalized ) );
	}
	private function flatten_registered( array $settings ) {
		$flat = array();
		foreach ( Plugin::container()->get( 'property_registry' )->all() as $key => $definition ) {
			$current = $settings; $exists = true;
			foreach ( explode( '.', $key ) as $part ) {
				if ( ! is_array( $current ) || ! array_key_exists( $part, $current ) ) { $exists=false; break; }
				$current = $current[ $part ];
			}
			if ( $exists ) { $flat[ $key ] = $current; }
		}
		return $flat;
	}
	private function expand_registered( array $flat ) {
		$expanded = array();
		foreach ( $flat as $key => $value ) {
			$parts = explode( '.', $key );
			$current =& $expanded;
			foreach ( $parts as $index => $part ) {
				if ( $index === count( $parts ) - 1 ) { $current[ $part ] = $value; break; }
				if ( ! isset( $current[ $part ] ) || ! is_array( $current[ $part ] ) ) { $current[ $part ] = array(); }
				$current =& $current[ $part ];
			}
			unset( $current );
		}
		return $expanded;
	}
}
