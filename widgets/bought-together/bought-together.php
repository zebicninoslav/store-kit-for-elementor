<?php
/**
 * Frequently Bought Together: picks the products and builds the HTML.
 *
 * Adding to the cart goes through WooCommerce's own ?wc-ajax=add_to_cart
 * endpoint, so sessions, stock checks, cart fragments and mini carts all
 * behave exactly as with a normal "Add to cart" button.
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bought together logic.
 */
class Store_Kit_Bought_Together {

	const MAX_ITEMS = 4;

	/**
	 * Where the matching products come from: key => label.
	 *
	 * @return array
	 */
	public static function sources() {
		return array(
			'cross_sells' => __( 'Cross-sells of the product', 'store-kit' ),
			'upsells'     => __( 'Upsells of the product', 'store-kit' ),
			'related'     => __( 'Related products (same category)', 'store-kit' ),
			'manual'      => __( 'Products I choose', 'store-kit' ),
		);
	}

	/**
	 * Parses "12, 34 56" into unique positive integers.
	 *
	 * @param mixed $value Comma or space separated ids, or an array.
	 * @return int[]
	 */
	public static function parse_ids( $value ) {
		if ( ! is_array( $value ) ) {
			$value = preg_split( '/[\s,]+/', (string) $value );
		}
		return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );
	}

	/**
	 * A product can be bundled if it can go straight into the cart.
	 *
	 * Variable products need a choice of options first, so they are skipped.
	 *
	 * @param WC_Product|false|null $product Product.
	 * @return bool
	 */
	public static function can_bundle( $product ) {
		return $product
			&& $product->is_visible()
			&& $product->is_purchasable()
			&& $product->is_in_stock()
			&& $product->supports( 'ajax_add_to_cart' )
			&& ! $product->is_sold_individually()
			&& '' !== $product->get_price();
	}

	/**
	 * The main product followed by its matches, all ready for the cart.
	 *
	 * @param int    $main_id Main product id.
	 * @param string $source  One of sources().
	 * @param int[]  $manual  Product ids for the manual source.
	 * @param int    $limit   Total number of products, main one included.
	 * @return WC_Product[] Empty when the main product can't be bundled.
	 */
	public static function products( $main_id, $source, array $manual, $limit ) {
		$main = $main_id ? wc_get_product( $main_id ) : null;
		if ( ! self::can_bundle( $main ) ) {
			return array();
		}

		$limit = min( self::MAX_ITEMS, max( 2, (int) $limit ) );

		switch ( $source ) {
			case 'upsells':
				$ids = $main->get_upsell_ids();
				break;
			case 'related':
				$ids = wc_get_related_products( $main->get_id(), 12 );
				break;
			case 'manual':
				$ids = $manual;
				break;
			default:
				$ids = $main->get_cross_sell_ids();
		}

		$items = array( $main );
		foreach ( self::parse_ids( $ids ) as $id ) {
			if ( count( $items ) >= $limit ) {
				break;
			}
			if ( $id === $main->get_id() ) {
				continue;
			}
			$product = wc_get_product( $id );
			if ( self::can_bundle( $product ) ) {
				$items[] = $product;
			}
		}

		// One product on its own is not "bought together".
		return count( $items ) > 1 ? $items : array();
	}

	/**
	 * Price as shown in the shop (with or without tax, per store settings).
	 *
	 * @param WC_Product $product Product.
	 * @return float
	 */
	public static function display_price( $product ) {
		return (float) wc_get_price_to_display( $product );
	}

	/**
	 * Total of the given products.
	 *
	 * @param WC_Product[] $products Products.
	 * @return float
	 */
	public static function total( array $products ) {
		$total = 0.0;
		foreach ( $products as $product ) {
			$total += self::display_price( $product );
		}
		return $total;
	}

	/**
	 * The full widget markup.
	 *
	 * @param WC_Product[] $products Products from products().
	 * @param array        $args     title, button, show_images, heading_tag.
	 * @return string
	 */
	public static function render( array $products, array $args ) {
		if ( ! $products ) {
			return '';
		}

		$args = wp_parse_args(
			$args,
			array(
				'title'       => __( 'Frequently bought together', 'store-kit' ),
				'button'      => __( 'Add selected to cart', 'store-kit' ),
				'show_images' => true,
				'heading_tag' => 'h3',
				'uid'         => 'sk-fbt',
			)
		);
		$tag   = in_array( $args['heading_tag'], array( 'h2', 'h3', 'h4', 'p' ), true ) ? $args['heading_tag'] : 'h3';
		$count = count( $products );

		ob_start();
		?>
		<section class="sk-fbt" data-store-kit="bought-together" aria-labelledby="<?php echo esc_attr( $args['uid'] ); ?>-title">
			<?php if ( '' !== $args['title'] ) : ?>
				<<?php echo esc_html( $tag ); ?> class="sk-fbt__title" id="<?php echo esc_attr( $args['uid'] ); ?>-title"><?php echo esc_html( $args['title'] ); ?></<?php echo esc_html( $tag ); ?>>
			<?php endif; ?>

			<?php if ( $args['show_images'] ) : ?>
				<ul class="sk-fbt__images" aria-hidden="true">
					<?php foreach ( $products as $i => $product ) : ?>
						<li class="sk-fbt__image" data-product="<?php echo esc_attr( $product->get_id() ); ?>">
							<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ) ); ?>
						</li>
						<?php if ( $i < $count - 1 ) : ?>
							<li class="sk-fbt__plus">+</li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<ul class="sk-fbt__list">
				<?php
				foreach ( $products as $i => $product ) :
					$field = $args['uid'] . '-item-' . $product->get_id();
					?>
					<li class="sk-fbt__item">
						<input type="checkbox" id="<?php echo esc_attr( $field ); ?>" class="sk-fbt__check" value="<?php echo esc_attr( $product->get_id() ); ?>" data-price="<?php echo esc_attr( wc_format_decimal( self::display_price( $product ) ) ); ?>" checked>
						<label for="<?php echo esc_attr( $field ); ?>" class="sk-fbt__label">
							<?php if ( 0 === $i ) : ?>
								<span class="sk-fbt__this"><?php esc_html_e( 'This item:', 'store-kit' ); ?></span>
							<?php endif; ?>
							<span class="sk-fbt__name"><?php echo esc_html( $product->get_name() ); ?></span>
						</label>
						<?php if ( 0 !== $i ) : ?>
							<a class="sk-fbt__link" href="<?php echo esc_url( $product->get_permalink() ); ?>">
								<?php esc_html_e( 'View', 'store-kit' ); ?><span class="screen-reader-text"> <?php echo esc_html( $product->get_name() ); ?></span>
							</a>
						<?php endif; ?>
						<span class="sk-fbt__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>

			<div class="sk-fbt__footer">
				<p class="sk-fbt__total">
					<span class="sk-fbt__total-label"><?php esc_html_e( 'Total:', 'store-kit' ); ?></span>
					<strong class="sk-fbt__total-value" aria-live="polite"><?php echo wp_kses_post( wc_price( self::total( $products ) ) ); ?></strong>
				</p>
				<button type="button" class="sk-fbt__button" data-label="<?php echo esc_attr( $args['button'] ); ?>">
					<?php echo esc_html( $args['button'] ); ?>
				</button>
			</div>

			<p class="sk-fbt__status" role="status"></p>
		</section>
		<?php
		return (string) ob_get_clean();
	}
}
