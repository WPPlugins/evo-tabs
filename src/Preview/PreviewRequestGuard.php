<?php
namespace Evo\Tabs\Preview;

defined( 'ABSPATH' ) || exit;

final class PreviewRequestGuard {
	private $repository;
	public function __construct( PreviewSessionRepository $repository ) { $this->repository = $repository; }
	public function resolve_from_request() {
		// Read-only preview routing is authorized against the authenticated user's server-side session below.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['evo_tabs_preview'] ) || empty( $_GET['evo_tabs_preview_session'] ) || ! is_user_logged_in() ) { return null; }
		$id = sanitize_text_field( wp_unslash( $_GET['evo_tabs_preview_session'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$session = $this->repository->get( $id );
		if ( ! $session || $session->user_id() !== get_current_user_id() || $session->product_id() !== get_queried_object_id() ) { return null; }
		return $session;
	}
}
