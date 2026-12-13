<?php
namespace Evo\Tabs\Preview;

defined( 'ABSPATH' ) || exit;

use Evo\Tabs\LegacyRuntime\SectionDiscovery;
use Evo\Tabs\Runtime\NavigationRenderer;
use Evo\Tabs\Runtime\RuntimeContext;
use WP_Error;

final class PreviewModelFactory {
	public function create( $product_id, array $config ) {
		$product_id = absint( $product_id );
		if ( ! $product_id || ! function_exists( 'wc_get_product' ) ) {
			return new WP_Error( 'evo_tabs_preview_product_unavailable', __( 'The selected product is unavailable.', 'evo-tabs' ), array( 'status' => 404 ) );
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return new WP_Error( 'evo_tabs_preview_product_unavailable', __( 'The selected product is unavailable.', 'evo-tabs' ), array( 'status' => 404 ) );
		}
		$discovered = SectionDiscovery::discover( $product_id );
		$managed = SectionDiscovery::reconcile( $discovered, isset( $config['items'] ) && is_array( $config['items'] ) ? $config['items'] : array() );
		$config['items'] = $managed;
		$sections = array_values( array_filter( $managed, function ( $section ) { return ! empty( $section['available'] ) && ! empty( $section['visible'] ); } ) );
		$context = new RuntimeContext( $config, $sections, 'evo-tabs-preview-' . $product_id, $product_id );
		$image_id = $product->get_image_id();
		$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_single' ) : '';
		return array(
			'product' => array(
				'id' => $product_id,
				'name' => sanitize_text_field( $product->get_name() ),
				'imageUrl' => $image_url ? esc_url_raw( $image_url ) : '',
				'priceHtml' => wp_kses_post( $product->get_price_html() ),
				'ratingHtml' => function_exists( 'wc_get_rating_html' ) ? wp_kses_post( wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() ) ) : '',
				'reviewCount' => absint( $product->get_review_count() ),
				'shortDescription' => wp_kses_post( $product->get_short_description() ),
			),
			'navigationHtml' => NavigationRenderer::render_html( $context ),
			'config' => $config,
			'sections' => $sections,
		);
	}
}
