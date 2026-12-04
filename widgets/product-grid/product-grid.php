<?php
/**
 * AJAX Product Grid: product query, card HTML and the REST route the widget
 * calls when a visitor filters, sorts or loads more products.
 *
 * Kept free of Elementor so the same code renders the first page (in PHP)
 * and every following page (over REST), and so it can be tested on its own.
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product grid logic.
 */
class Store_Kit_Product_Grid {

	const MAX_PER_PAGE = 24;

	/**
	 * Sort options: key => label. Keys are what the browser may send.
	 *
	 * @return array
	 */
	public static function sort_options() {
		return array(
			'menu_order' => __( 'Default sorting', 'store-kit' ),
			'popularity' => __( 'Most popular', 'store-kit' ),
			'rating'     => __( 'Best rated', 'store-kit' ),
			'date'       => __( 'Newest', 'store-kit' ),
			'price'      => __( 'Price: low to high', 'store-kit' ),
			'price-desc' => __( 'Price: high to low', 'store-kit' ),
			'title'      => __( 'Name: A to Z', 'store-kit' ),
		);
	}

	/**
	 * Image sizes a visitor's request may ask for.
	 *
	 * @return string[]
	 */
	public static function image_sizes() {
		return array( 'woocommerce_thumbnail', 'woocommerce_single', 'medium', 'medium_large', 'large' );
	}

	/**
	 * Hooks the REST route.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_route' ) );
	}

	/**
	 * GET store-kit/v1/products. Public: it only returns what the shop page
	 * already shows to every visitor.
	 */
	public static function register_route() {
		register_rest_route(
			'store-kit/v1',
			'/products',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'rest_products' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'page'       => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					),
					'per_page'   => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => self::MAX_PER_PAGE,
						'default' => 8,
					),
					'orderby'    => array(
						'type'    => 'string',
						'enum'    => array_keys( self::sort_options() ),
						'default' => 'menu_order',
					),
					'source'     => array(
						'type'    => 'string',
						'enum'    => array( 'all', 'featured', 'sale' ),
						'default' => 'all',
					),
					'categories' => array(
						'type'    => 'array',
						'items'   => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'default' => array(),
					),
					'category'   => array(
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					),
					'min_price'  => array(
						'type'    => 'number',
						'minimum' => 0,
					),
					'max_price'  => array(
						'type'    => 'number',
						'minimum' => 0,
					),
					'hide_out'   => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'rating'     => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'button'     => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'badge'      => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'image_size' => array(
						'type'    => 'string',
						'enum'    => self::image_sizes(),
						'default' => 'woocommerce_thumbnail',
					),
				),
			)
		);
	}

	/**
	 * REST callback: one page of product cards as HTML plus paging info.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function rest_products( $request ) {
		$params = self::normalize( $request->get_params() );
		$query  = new WP_Query( self::query_args( $params ) );

		return rest_ensure_response(
			array(
				'html'     => self::render_cards( $query, $params ),
				'page'     => $params['page'],
				'maxPages' => (int) $query->max_num_pages,
				'total'    => (int) $query->found_posts,
				'summary'  => self::summary( $query, $params ),
			)
		);
	}

	/**
	 * Turns raw input (widget settings or a REST request) into safe values.
	 *
	 * Anything unknown falls back to a default, so the query never sees
	 * values it doesn't expect.
	 *
	 * @param array $raw Raw values.
	 * @return array
	 */
	public static function normalize( array $raw ) {
		$get = static function ( $key, $fallback ) use ( $raw ) {
			return array_key_exists( $key, $raw ) && null !== $raw[ $key ] ? $raw[ $key ] : $fallback;
		};

		$bool = static function ( $value ) {
			return filter_var( $value, FILTER_VALIDATE_BOOLEAN );
		};

		$price = static function ( $value ) {
			if ( '' === $value || null === $value || ! is_numeric( $value ) ) {
				return '';
			}
			return max( 0, (float) $value );
		};

		$orderby    = (string) $get( 'orderby', 'menu_order' );
		$source     = (string) $get( 'source', 'all' );
		$image_size = (string) $get( 'image_size', 'woocommerce_thumbnail' );
		$categories = $get( 'categories', array() );
		$categories = is_array( $categories ) ? $categories : explode( ',', (string) $categories );
		$categories = array_values( array_unique( array_filter( array_map( 'absint', $categories ) ) ) );

		$min = $price( $get( 'min_price', '' ) );
		$max = $price( $get( 'max_price', '' ) );
		if ( '' !== $min && '' !== $max && $min > $max ) {
			list( $min, $max ) = array( $max, $min );
		}

		return array(
			'page'       => max( 1, absint( $get( 'page', 1 ) ) ),
			'per_page'   => min( self::MAX_PER_PAGE, max( 1, absint( $get( 'per_page', 8 ) ) ) ),
			'orderby'    => array_key_exists( $orderby, self::sort_options() ) ? $orderby : 'menu_order',
			'source'     => in_array( $source, array( 'all', 'featured', 'sale' ), true ) ? $source : 'all',
			'categories' => $categories,
			'category'   => absint( $get( 'category', 0 ) ),
			'min_price'  => $min,
			'max_price'  => $max,
			'hide_out'   => $bool( $get( 'hide_out', false ) ),
			'rating'     => $bool( $get( 'rating', true ) ),
			'button'     => $bool( $get( 'button', true ) ),
			'badge'      => $bool( $get( 'badge', true ) ),
			'image_size' => in_array( $image_size, self::image_sizes(), true ) ? $image_size : 'woocommerce_thumbnail',
		);
	}

	/**
	 * Builds WP_Query arguments from normalized values.
	 *
	 * @param array $p Normalized values from normalize().
	 * @return array
	 */
	public static function query_args( array $p ) {
		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $p['per_page'],
			'paged'               => $p['page'],
			'ignore_sticky_posts' => true,
			'no_found_rows'       => false,
			'tax_query'           => array( 'relation' => 'AND' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			'meta_query'          => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		);

		// Never show products hidden from the catalog.
		$visibility = function_exists( 'wc_get_product_visibility_term_ids' ) ? wc_get_product_visibility_term_ids() : array();
		$exclude    = array();
		if ( ! empty( $visibility['exclude-from-catalog'] ) ) {
			$exclude[] = (int) $visibility['exclude-from-catalog'];
		}
		$hide_out = $p['hide_out'] || 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' );
		if ( $hide_out && ! empty( $visibility['outofstock'] ) ) {
			$exclude[] = (int) $visibility['outofstock'];
		}
		if ( $exclude ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => $exclude,
				'operator' => 'NOT IN',
			);
		}

		if ( 'featured' === $p['source'] && ! empty( $visibility['featured'] ) ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => array( (int) $visibility['featured'] ),
			);
		}

		if ( 'sale' === $p['source'] ) {
			$on_sale          = function_exists( 'wc_get_product_ids_on_sale' ) ? wc_get_product_ids_on_sale() : array();
			$args['post__in'] = array_merge( array( 0 ), array_map( 'absint', $on_sale ) );
		}

		// The widget's own category limit, then the visitor's tab inside it.
		if ( $p['categories'] ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $p['categories'],
			);
		}
		if ( $p['category'] ) {
			$args['tax_query'][] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => array( $p['category'] ),
			);
		}

		if ( '' !== $p['min_price'] && '' !== $p['max_price'] ) {
			$args['meta_query'][] = array(
				'key'     => '_price',
				'value'   => array( $p['min_price'], $p['max_price'] ),
				'compare' => 'BETWEEN',
				'type'    => 'DECIMAL(16,4)',
			);
		} elseif ( '' !== $p['min_price'] ) {
			$args['meta_query'][] = array(
				'key'     => '_price',
				'value'   => $p['min_price'],
				'compare' => '>=',
				'type'    => 'DECIMAL(16,4)',
			);
		} elseif ( '' !== $p['max_price'] ) {
			$args['meta_query'][] = array(
				'key'     => '_price',
				'value'   => $p['max_price'],
				'compare' => '<=',
				'type'    => 'DECIMAL(16,4)',
			);
		}

		switch ( $p['orderby'] ) {
			case 'popularity':
				$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['orderby']  = array(
					'meta_value_num' => 'DESC',
					'date'           => 'DESC',
				);
				break;
			case 'rating':
				$args['meta_key'] = '_wc_average_rating'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['orderby']  = array(
					'meta_value_num' => 'DESC',
					'date'           => 'DESC',
				);
				break;
			case 'price':
			case 'price-desc':
				$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['orderby']  = array(
					'meta_value_num' => 'price' === $p['orderby'] ? 'ASC' : 'DESC',
					'ID'             => 'ASC',
				);
				break;
			case 'date':
				$args['orderby'] = array(
					'date' => 'DESC',
					'ID'   => 'DESC',
				);
				break;
			case 'title':
				$args['orderby'] = array( 'title' => 'ASC' );
				break;
			default:
				$args['orderby'] = array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				);
		}

		if ( 1 === count( $args['tax_query'] ) ) {
			unset( $args['tax_query'] );
		}
		if ( ! $args['meta_query'] ) {
			unset( $args['meta_query'] );
		}

		/**
		 * Filters the product grid query.
		 *
		 * @param array $args WP_Query arguments.
		 * @param array $p    Normalized widget values.
		 */
		return apply_filters( 'store_kit_product_grid_query_args', $args, $p );
	}

	/**
	 * The cards for one page of results.
	 *
	 * @param WP_Query $query Query.
	 * @param array    $p     Normalized values.
	 * @return string
	 */
	public static function render_cards( WP_Query $query, array $p ) {
		$html = '';
		foreach ( $query->posts as $post ) {
			$product = wc_get_product( $post );
			if ( $product && $product->is_visible() ) {
				$html .= self::render_card( $product, $p );
			}
		}
		return $html;
	}

	/**
	 * One product card.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $p       Normalized values.
	 * @return string
	 */
	public static function render_card( $product, array $p ) {
		$link  = $product->get_permalink();
		$name  = $product->get_name();
		$image = $product->get_image( $p['image_size'], array( 'loading' => 'lazy' ) );

		ob_start();
		?>
		<li class="sk-grid__item">
			<article class="sk-card">
				<a class="sk-card__media" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
					<?php echo wp_kses_post( $image ); ?>
					<?php if ( $p['badge'] && $product->is_on_sale() ) : ?>
						<span class="sk-card__badge"><?php esc_html_e( 'Sale', 'store-kit' ); ?></span>
					<?php elseif ( ! $product->is_in_stock() ) : ?>
						<span class="sk-card__badge sk-card__badge--muted"><?php esc_html_e( 'Sold out', 'store-kit' ); ?></span>
					<?php endif; ?>
				</a>
				<div class="sk-card__body">
					<h3 class="sk-card__title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $name ); ?></a></h3>
					<?php
					if ( $p['rating'] && $product->get_average_rating() > 0 ) {
						echo '<div class="sk-card__rating">' . wp_kses_post( wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() ) ) . '</div>';
					}
					?>
					<div class="sk-card__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
					<?php
					if ( $p['button'] ) {
						echo self::button( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside button().
					}
					?>
				</div>
			</article>
		</li>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Add to cart button that works with WooCommerce's own AJAX add to cart.
	 *
	 * @param WC_Product $product Product.
	 * @return string Escaped HTML.
	 */
	public static function button( $product ) {
		$classes = array( 'sk-card__button', 'button', 'product_type_' . $product->get_type() );
		$ajax    = $product->is_purchasable() && $product->is_in_stock() && $product->supports( 'ajax_add_to_cart' );
		if ( $ajax ) {
			$classes[] = 'add_to_cart_button';
			$classes[] = 'ajax_add_to_cart';
		}

		return sprintf(
			'<a href="%1$s" data-quantity="1" data-product_id="%2$d" data-product_sku="%3$s" class="%4$s" aria-label="%5$s" rel="nofollow">%6$s</a>',
			esc_url( $product->add_to_cart_url() ),
			(int) $product->get_id(),
			esc_attr( $product->get_sku() ),
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( wp_strip_all_tags( $product->add_to_cart_description() ) ),
			esc_html( $product->add_to_cart_text() )
		);
	}

	/**
	 * "Showing 8 of 23 products" for the live region.
	 *
	 * @param WP_Query $query Query.
	 * @param array    $p     Normalized values.
	 * @return string
	 */
	public static function summary( WP_Query $query, array $p ) {
		$total = (int) $query->found_posts;
		if ( 0 === $total ) {
			return __( 'No products match these filters.', 'store-kit' );
		}
		$shown = min( $total, $p['page'] * $p['per_page'] );
		/* translators: 1: number of products shown, 2: total number of products. */
		return sprintf( _n( 'Showing %1$d of %2$d product', 'Showing %1$d of %2$d products', $total, 'store-kit' ), $shown, $total );
	}
}

Store_Kit_Product_Grid::init();
