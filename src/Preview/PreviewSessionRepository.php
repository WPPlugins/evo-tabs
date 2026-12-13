<?php
namespace Evo\Tabs\Preview;

defined( 'ABSPATH' ) || exit;

final class PreviewSessionRepository {
	const TTL = 1800;

	private function key( $id ) { return 'evo_tabs_preview_' . hash( 'sha256', $id ); }

	public function create( $user_id, $product_id, array $config ) {
		$id = wp_generate_uuid4();
		$token = bin2hex( random_bytes( 32 ) );
		$data = array(
			'id' => $id, 'user_id' => (int) $user_id, 'product_id' => (int) $product_id,
			'config' => $config, 'revision' => 1, 'expires_at' => time() + self::TTL,
			'token_hash' => wp_hash_password( $token ), 'token_exchanged' => false,
		);
		set_transient( $this->key( $id ), $data, self::TTL );
		$this->index( $id );
		return array( 'session' => new PreviewSession( $data ), 'token' => $token );
	}

	public function get( $id ) {
		$data = get_transient( $this->key( $id ) );
		if ( ! is_array( $data ) ) { return null; }
		$session = new PreviewSession( $data );
		if ( $session->expired() ) { $this->delete( $id ); return null; }
		return $session;
	}

	public function update( $id, array $config, $expected_revision ) {
		$session = $this->get( $id );
		if ( ! $session || $session->revision() !== (int) $expected_revision ) { return null; }
		$data = $session->to_array();
		$data['config'] = $config;
		$data['revision']++;
		set_transient( $this->key( $id ), $data, max( 1, $data['expires_at'] - time() ) );
		return new PreviewSession( $data );
	}

	public function exchange( $id, $token ) {
		$session = $this->get( $id );
		if ( ! $session ) { return null; }
		$data = $session->to_array();
		if ( ! wp_check_password( $token, $data['token_hash'] ) ) { return null; }
		if ( empty( $data['token_exchanged'] ) ) {
			$data['token_exchanged'] = true;
			set_transient( $this->key( $id ), $data, max( 1, $data['expires_at'] - time() ) );
		}
		return new PreviewSession( $data );
	}

	public function heartbeat( $id ) {
		$session = $this->get( $id );
		if ( ! $session ) { return null; }
		$data = $session->to_array();
		$data['expires_at'] = time() + self::TTL;
		set_transient( $this->key( $id ), $data, self::TTL );
		return new PreviewSession( $data );
	}

	public function delete( $id ) {
		$deleted = delete_transient( $this->key( $id ) );
		$ids = get_option( 'evo_tabs_preview_session_ids', array() );
		if ( is_array( $ids ) ) {
			$ids = array_values( array_diff( $ids, array( $id ) ) );
			update_option( 'evo_tabs_preview_session_ids', $ids, false );
		}
		return $deleted;
	}

	public function delete_all() {
		$ids = get_option( 'evo_tabs_preview_session_ids', array() );
		foreach ( is_array( $ids ) ? $ids : array() as $id ) {
			delete_transient( $this->key( $id ) );
		}
		delete_option( 'evo_tabs_preview_session_ids' );
	}

	private function index( $id ) {
		$ids = get_option( 'evo_tabs_preview_session_ids', array() );
		$ids = is_array( $ids ) ? $ids : array();
		$ids[] = $id;
		$ids = array_slice( array_values( array_unique( $ids ) ), -1000 );
		update_option( 'evo_tabs_preview_session_ids', $ids, false );
	}
}
