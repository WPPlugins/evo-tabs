<?php
namespace Evo\Tabs\Core;

defined( 'ABSPATH' ) || exit;

final class Requirements {
	const MINIMUM_WP = '6.5';
	const MINIMUM_PHP = '7.4';
	const MINIMUM_WC = '8.0';

	public function evaluate() {
		global $wp_version;
		$errors = array();
		if ( version_compare( PHP_VERSION, self::MINIMUM_PHP, '<' ) ) {
			$errors[] = sprintf( /* translators: %s: minimum PHP version. */ __( 'PHP %s or newer is required.', 'evo-tabs' ), self::MINIMUM_PHP );
		}
		if ( isset( $wp_version ) && version_compare( $wp_version, self::MINIMUM_WP, '<' ) ) {
			$errors[] = sprintf( /* translators: %s: minimum WordPress version. */ __( 'WordPress %s or newer is required.', 'evo-tabs' ), self::MINIMUM_WP );
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			$errors[] = __( 'WooCommerce is required.', 'evo-tabs' );
		} elseif ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, self::MINIMUM_WC, '<' ) ) {
			$errors[] = sprintf( /* translators: %s: minimum WooCommerce version. */ __( 'WooCommerce %s or newer is required.', 'evo-tabs' ), self::MINIMUM_WC );
		}
		return new RequirementResult( $errors );
	}
}
