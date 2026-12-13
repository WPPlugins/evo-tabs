<?php
namespace Evo\Tabs\Runtime;

defined( 'ABSPATH' ) || exit;

/** Canonical navigation renderer shared by storefront and admin preview. */
final class NavigationRenderer {
	public static function render_context( RuntimeContext $context ) {
		echo self::render_html( $context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function render_html( RuntimeContext $context ) {
		$sections   = $context->sections();
		$config     = $context->config();
		$product_id = $context->product_id();
		$list_id    = $context->instance_id() . '-list';
		$alignment  = isset( $config['alignment'] ) && in_array( $config['alignment'], array( 'left', 'center', 'right' ), true ) ? $config['alignment'] : 'center';
		$cta        = isset( $config['cta'] ) && is_array( $config['cta'] ) ? $config['cta'] : array();
		$cta_mode   = isset( $cta['mode'] ) && in_array( $cta['mode'], array( 'configure', 'cart', 'link', 'none' ), true ) ? $cta['mode'] : 'configure';
		$custom_classes = self::custom_classes( isset( $config['customClass'] ) ? $config['customClass'] : '' );
		$sticky_enabled = ! isset( $config['sticky']['enabled'] ) || false !== $config['sticky']['enabled'];
		$navigation_classes = trim( 'evo-pn evo-pn__nav ' . ( $sticky_enabled ? 'evo-pn--sticky-enabled ' : '' ) . $custom_classes );
		$cta_background = isset( $cta['background'] ) && sanitize_hex_color( $cta['background'] ) ? sanitize_hex_color( $cta['background'] ) : '#22232B';
		$cta_text_color = isset( $cta['textColor'] ) && sanitize_hex_color( $cta['textColor'] ) ? sanitize_hex_color( $cta['textColor'] ) : '#FFFFFF';
		$style = sprintf(
			'--evo-tabs-alignment:%1$s;--evo-tabs-cta-background:%2$s;--evo-tabs-cta-text-color:%3$s;',
			esc_attr( 'left' === $alignment ? 'flex-start' : ( 'right' === $alignment ? 'flex-end' : 'center' ) ),
			esc_attr( $cta_background ),
			esc_attr( $cta_text_color )
		);
		ob_start();
		?>
		<nav id="<?php echo esc_attr( $context->instance_id() ); ?>" class="<?php echo esc_attr( $navigation_classes ); ?>" aria-label="<?php echo esc_attr( apply_filters( 'evo_tabs_aria_label', __( 'Product navigation', 'evo-tabs' ) ) ); ?>" data-evo-tabs-instance data-evo-tabs-select="navigation" style="<?php echo $style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
			<button type="button" class="evo-pn__menu-toggle" data-evo-tabs-menu-toggle aria-controls="<?php echo esc_attr( $list_id ); ?>" aria-expanded="false" hidden><?php esc_html_e( 'Product sections', 'evo-tabs' ); ?></button>
			<ul id="<?php echo esc_attr( $list_id ); ?>" class="evo-pn__list" data-evo-tabs-alignment="<?php echo esc_attr( $alignment ); ?>">
				<?php foreach ( $sections as $section ) : ?>
					<li class="evo-pn__item"><a class="evo-pn__link" href="#<?php echo esc_attr( $section['target'] ); ?>" data-evo-pn-section data-evo-tabs-id="<?php echo esc_attr( $section['id'] ); ?>"><?php echo esc_html( $section['label'] ); ?></a></li>
				<?php endforeach; ?>
				<?php if ( 'none' !== $cta_mode && ( 'link' !== $cta_mode || ! empty( $cta['url'] ) ) ) : ?>
					<?php
					$cta_href   = 'link' === $cta_mode ? esc_url( $cta['url'] ) : '#product-' . $product_id;
					$cta_target = 'link' === $cta_mode && isset( $cta['target'] ) && '_blank' === $cta['target'] ? '_blank' : '_self';
					?>
					<li class="evo-pn__item evo-pn__item--action"><a class="evo-pn__link evo-pn__configure" href="<?php echo esc_url( $cta_href ); ?>" data-evo-tabs-cta-mode="<?php echo esc_attr( $cta_mode ); ?>" target="<?php echo esc_attr( $cta_target ); ?>"<?php echo '_blank' === $cta_target ? ' rel="noopener noreferrer"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( isset( $cta['label'] ) ? $cta['label'] : __( 'Configure Product', 'evo-tabs' ) ); ?></a></li>
				<?php endif; ?>
			</ul>
			<script type="application/json" data-evo-tabs-config><?php echo wp_json_encode( self::payload( $context ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>
		</nav>
		<?php
		return (string) ob_get_clean();
	}

	public static function payload( RuntimeContext $context ) {
		return array( 'instanceId' => $context->instance_id(), 'productId' => $context->product_id(), 'config' => $context->config(), 'sections' => $context->sections() );
	}

	private static function custom_classes( $value ) {
		if ( ! is_string( $value ) || '' === trim( $value ) ) { return ''; }
		$classes = array_slice( preg_split( '/\s+/', trim( $value ) ), 0, 5 );
		$classes = array_filter( array_map( 'sanitize_html_class', $classes ) );
		return implode( ' ', $classes );
	}
}
