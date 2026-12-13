<?php
namespace Evo\Tabs\Preview;

defined( 'ABSPATH' ) || exit;

use Evo\Tabs\Config\Defaults;
use Evo\Tabs\Core\Plugin;
use Evo\Tabs\LegacyRuntime\SectionDiscovery;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class PreviewController {
	private $repository;
	private $guard;

	public function __construct( PreviewSessionRepository $repository, PreviewRequestGuard $guard ) {
		$this->repository = $repository;
		$this->guard = $guard;
	}

	public function register() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_bridge' ) );
		add_action( 'send_headers', array( $this, 'send_frame_headers' ) );
	}

	public function register_routes() {
		register_rest_route( 'evo-tabs/v1', '/preview-sessions', array(
			'methods' => 'POST', 'callback' => array( $this, 'create' ), 'permission_callback' => array( $this, 'can_create' ),
			'args' => array(
				'productId' => array( 'required'=>true, 'type'=>'integer', 'minimum'=>1, 'sanitize_callback'=>'absint' ),
				'config' => array( 'required'=>true, 'type'=>'object' ),
			),
		) );
		register_rest_route( 'evo-tabs/v1', '/preview-sessions/(?P<id>[a-zA-Z0-9-]+)', array(
			array( 'methods'=>'GET', 'callback'=>array( $this, 'get' ), 'permission_callback'=>array( $this, 'owns_session' ) ),
			array( 'methods'=>'PATCH', 'callback'=>array( $this, 'update' ), 'permission_callback'=>array( $this, 'owns_session' ) ),
			array( 'methods'=>'DELETE', 'callback'=>array( $this, 'delete' ), 'permission_callback'=>array( $this, 'owns_session' ) ),
		) );
		register_rest_route( 'evo-tabs/v1', '/preview-sessions/(?P<id>[a-zA-Z0-9-]+)/heartbeat', array(
			'methods'=>'POST', 'callback'=>array( $this, 'heartbeat' ), 'permission_callback'=>array( $this, 'owns_session' ),
		) );
		register_rest_route( 'evo-tabs/v1', '/preview-sessions/(?P<id>[a-zA-Z0-9-]+)/exchange', array(
			'methods'=>'POST', 'callback'=>array( $this, 'exchange' ), 'permission_callback'=>'__return_true',
			'args'=>array(
				'id'=>array( 'required'=>true, 'type'=>'string', 'pattern'=>'^[a-f0-9-]{36}$' ),
				'token'=>array( 'required'=>true, 'type'=>'string', 'pattern'=>'^[a-f0-9]{64}$', 'minLength'=>64, 'maxLength'=>64 ),
			),
		) );
	}

	public function can_create( WP_REST_Request $request ) {
		$product_id = absint( $request->get_param( 'productId' ) );
		return current_user_can( 'manage_woocommerce' ) && $product_id && function_exists( 'wc_get_product' ) && wc_get_product( $product_id ) && current_user_can( 'edit_post', $product_id );
	}
	public function can_manage_preview() { return current_user_can( 'manage_woocommerce' ); }

	public function owns_session( WP_REST_Request $request ) {
		$session = $this->repository->get( sanitize_text_field( $request['id'] ) );
		return $session && $session->user_id() === get_current_user_id() && current_user_can( 'edit_post', $session->product_id() );
	}

	public function create( WP_REST_Request $request ) {
		if ( ! $this->consume_limit( 'create', get_current_user_id(), 20, 5 * MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'evo_tabs_preview_rate_limited', __( 'Too many preview sessions were requested.', 'evo-tabs' ), array( 'status'=>429 ) );
		}
		$product_id = absint( $request->get_param( 'productId' ) );
		$permalink = get_permalink( $product_id );
		if ( ! $permalink ) { return new WP_Error( 'evo_tabs_product_missing', __( 'The selected product is unavailable.', 'evo-tabs' ), array( 'status'=>404 ) ); }
		$config = $this->normalized_draft( $request->get_param( 'config' ) );
		if ( is_wp_error( $config ) ) { return $config; }
		$config['items'] = SectionDiscovery::reconcile( SectionDiscovery::discover( $product_id ), isset( $config['items'] ) && is_array( $config['items'] ) ? $config['items'] : array() );
		$created = $this->repository->create( get_current_user_id(), $product_id, $config );
		$session = $created['session'];
		$url = add_query_arg( array( 'evo_tabs_preview'=>1, 'evo_tabs_preview_session'=>$session->id() ), $permalink );
		$url .= '#evo-tabs-token=' . rawurlencode( $created['token'] );
		return new WP_REST_Response( $this->response( $session, array( 'previewUrl'=>$url, 'productUrl'=>$permalink ) ), 201 );
	}

	public function get( WP_REST_Request $request ) { return new WP_REST_Response( $this->response( $this->repository->get( $request['id'] ) ), 200 ); }

	public function update( WP_REST_Request $request ) {
		$config = $this->normalized_draft( $request->get_param( 'config' ) );
		if ( is_wp_error( $config ) ) { return $config; }
		$expected = absint( $request->get_param( 'expectedRevision' ) );
		$session = $this->repository->update( $request['id'], $config, $expected );
		if ( ! $session ) {
			$current = $this->repository->get( $request['id'] );
			return new WP_Error( 'evo_tabs_preview_conflict', __( 'The preview changed in another editor.', 'evo-tabs' ), array( 'status'=>409, 'revision'=>$current ? $current->revision() : null ) );
		}
		return new WP_REST_Response( $this->response( $session ), 200 );
	}

	public function delete( WP_REST_Request $request ) { $this->repository->delete( $request['id'] ); return new WP_REST_Response( null, 204 ); }
	public function heartbeat( WP_REST_Request $request ) {
		$session=$this->repository->get( $request['id'] );
		if(!$session){return new WP_Error('evo_tabs_preview_expired',__( 'The preview session expired.', 'evo-tabs' ),array('status'=>410));}
		if($session->user_id()!==get_current_user_id()){return new WP_Error('evo_tabs_preview_forbidden',__( 'Preview session access denied.', 'evo-tabs' ),array('status'=>403));}
		return new WP_REST_Response( $this->response( $this->repository->heartbeat( $request['id'] ) ), 200 );
	}

	public function exchange( WP_REST_Request $request ) {
		if ( ! $this->consume_limit( 'exchange', $request['id'], 10, 5 * MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'evo_tabs_preview_rate_limited', __( 'Too many preview authorization attempts were made.', 'evo-tabs' ), array( 'status'=>429 ) );
		}
		$token = (string) $request->get_param( 'token' );
		$session = $this->repository->exchange( $request['id'], $token );
		if ( ! $session ) { return new WP_Error( 'evo_tabs_preview_token', __( 'Preview authorization failed.', 'evo-tabs' ), array( 'status'=>403 ) ); }
		return new WP_REST_Response( $this->response( $session ), 200 );
	}

	private function normalized_draft( $config ) {
		$config = is_array( $config ) ? $config : array();
		if ( strlen( wp_json_encode( $config ) ) > 262144 ) { return new WP_Error( 'evo_tabs_preview_too_large', __( 'Preview configuration is too large.', 'evo-tabs' ), array( 'status'=>413 ) ); }
		$result = Plugin::container()->get( 'canonical_configuration' )->normalize( $config );
		if ( ! $result['valid'] ) {
			return new WP_Error( 'evo_tabs_preview_invalid', __( 'Preview configuration is invalid.', 'evo-tabs' ), array( 'status'=>422, 'errors'=>$result['errors'] ) );
		}
		return $result['settings'];
	}

	private function response( PreviewSession $session, array $extra = array() ) {
		return array_merge( array( 'sessionId'=>$session->id(), 'productId'=>$session->product_id(), 'config'=>$session->draft(), 'revision'=>$session->revision(), 'expiresAt'=>gmdate( 'c', $session->expires_at() ) ), $extra );
	}

	public function enqueue_bridge() {
		$session = $this->guard->resolve_from_request();
		if ( ! $session ) { return; }
		wp_enqueue_script( 'evo-tabs-i18n', EVO_TABS_URL . 'assets/src/i18n.js', array( 'wp-i18n' ), EVO_TABS_VERSION, true );
		wp_enqueue_script( 'evo-tabs-preview-bridge', EVO_TABS_URL . 'assets/src/frontend/preview-bridge.js', array( 'evo-tabs-i18n' ), EVO_TABS_VERSION, true );
		wp_set_script_translations( 'evo-tabs-preview-bridge', 'evo-tabs', EVO_TABS_PATH . 'languages' );
		wp_localize_script( 'evo-tabs-preview-bridge', 'evoTabsPreviewBoot', array( 'sessionId'=>$session->id(), 'restUrl'=>rest_url( 'evo-tabs/v1/preview-sessions/' . $session->id() ), 'nonce'=>wp_create_nonce( 'wp_rest' ) ) );
	}

	public function send_frame_headers() {
		if ( ! $this->guard->resolve_from_request() || headers_sent() ) { return; }
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( "Content-Security-Policy: frame-ancestors 'self'", false );
	}

	private function consume_limit( $action, $subject, $maximum, $window ) {
		$key = 'evo_tabs_limit_' . hash( 'sha256', $action . '|' . $subject );
		$count = (int) get_transient( $key );
		if ( $count >= $maximum ) {
			return false;
		}
		set_transient( $key, $count + 1, $window );
		return true;
	}
}
