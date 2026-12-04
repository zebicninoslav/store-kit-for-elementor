<?php
/**
 * Free Shipping Bar: finds the free shipping threshold and works out how far
 * the cart is from it, the same way WooCommerce's Free Shipping method does.
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shipping bar logic.
 */
class Store_Kit_Shipping_Bar {

	/**
	 * The free shipping rule for the customer's shipping zone.
	 *
	 * Looks for an enabled Free Shipping method that needs a minimum order
	 * amount, in the zone that matches the customer's address (or the store's
	 * base country for new visitors). The lowest minimum wins.
	 *
	 * @return array|null { amount: float, ignore_discounts: bool } or null.
	 */
	public static function detect() {
		if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
			return null;
		}

		$customer = function_exists( 'WC' ) && WC()->customer ? WC()->customer : null;
		$package  = array(
			'destination' => array(
				'country'  => $customer && $customer->get_shipping_country() ? $customer->get_shipping_country() : WC()->countries->get_base_country(),
				'state'    => $customer ? $customer->get_shipping_state() : '',
				'postcode' => $customer ? $customer->get_shipping_postcode() : '',
			),
		);

		$zone = WC_Shipping_Zones::get_zone_matching_package( $package );
		$best = null;
		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( ! $method instanceof WC_Shipping_Free_Shipping ) {
				continue;
			}
			if ( ! in_array( $method->requires, array( 'min_amount', 'either' ), true ) ) {
				continue;
			}
			$amount = (float) wc_format_decimal( $method->min_amount );
			if ( $amount > 0 && ( null === $best || $amount < $best['amount'] ) ) {
				$best = array(
					'amount'           => $amount,
					'ignore_discounts' => 'yes' === $method->ignore_discounts,
				);
			}
		}
		return $best;
	}

	/**
	 * The threshold to use: detected, or the amount set in the widget.
	 *
	 * @param string $mode   auto or manual.
	 * @param mixed  $manual Amount from the widget.
	 * @return array { amount: float, ignore_discounts: bool }
	 */
	public static function threshold( $mode, $manual ) {
		if ( 'manual' !== $mode ) {
			$found = self::detect();
			if ( $found ) {
				return $found;
			}
		}
		return array(
			'amount'           => max( 0, (float) $manual ),
			'ignore_discounts' => false,
		);
	}

	/**
	 * Cart amount that counts towards free shipping, as WooCommerce counts it.
	 *
	 * @param bool $ignore_discounts Whether coupons are ignored.
	 * @return float
	 */
	public static function cart_amount( $ignore_discounts ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return 0.0;
		}
		$cart  = WC()->cart;
		$total = (float) $cart->get_displayed_subtotal();
		if ( $cart->display_prices_including_tax() ) {
			$total -= (float) $cart->get_discount_tax();
		}
		if ( ! $ignore_discounts ) {
			$total -= (float) $cart->get_discount_total();
		}
		return max( 0.0, round( $total, wc_get_price_decimals() ) );
	}

	/**
	 * Which message to show and how full the bar is.
	 *
	 * @param float $amount    Cart amount.
	 * @param float $threshold Free shipping minimum.
	 * @param int   $items     Items in the cart.
	 * @return array { state: empty|progress|done, percent: int, remaining: float }
	 */
	public static function state( $amount, $threshold, $items ) {
		if ( $threshold <= 0 ) {
			return array(
				'state'     => 'done',
				'percent'   => 100,
				'remaining' => 0.0,
			);
		}
		$amount    = (float) $amount;
		$threshold = (float) $threshold;
		$remaining = max( 0.0, $threshold - $amount );
		if ( 0 === (int) $items ) {
			$state = 'empty';
		} elseif ( $remaining <= 0 ) {
			$state = 'done';
		} else {
			$state = 'progress';
		}
		return array(
			'state'     => $state,
			'percent'   => (int) max( 0, min( 100, floor( $amount / $threshold * 100 ) ) ),
			'remaining' => $remaining,
		);
	}

	/**
	 * A message with {remaining} and {threshold} replaced by formatted prices.
	 *
	 * The text is escaped first, then the price HTML from wc_price() is added.
	 *
	 * @param string $template  Message from the widget.
	 * @param float  $remaining Amount left.
	 * @param float  $threshold Threshold.
	 * @return string HTML.
	 */
	public static function message( $template, $remaining, $threshold ) {
		return strtr(
			esc_html( $template ),
			array(
				'{remaining}' => '<strong>' . wp_kses_post( wc_price( $remaining ) ) . '</strong>',
				'{threshold}' => '<strong>' . wp_kses_post( wc_price( $threshold ) ) . '</strong>',
			)
		);
	}

	/**
	 * The bar.
	 *
	 * @param array $args threshold, ignore_discounts, amount, items, messages
	 *                    (empty, progress, done), hide_empty, show_bar, uid.
	 * @return string
	 */
	public static function render( array $args ) {
		$state    = self::state( $args['amount'], $args['threshold'], $args['items'] );
		$messages = $args['messages'];
		$hidden   = 'empty' === $state['state'] && $args['hide_empty'];

		$data = array(
			'threshold'       => $args['threshold'],
			'ignoreDiscounts' => (bool) $args['ignore_discounts'],
			'hideEmpty'       => (bool) $args['hide_empty'],
			'messages'        => $messages,
		);

		ob_start();
		?>
		<div class="sk-ship sk-ship--<?php echo esc_attr( $state['state'] ); ?>" data-store-kit="shipping-bar" data-config="<?php echo esc_attr( wp_json_encode( $data ) ); ?>" <?php echo $hidden ? 'hidden' : ''; ?>>
			<p class="sk-ship__message" role="status" aria-live="polite">
				<?php echo self::message( $messages[ $state['state'] ], $state['remaining'], $args['threshold'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in message(). ?>
			</p>
			<?php if ( $args['show_bar'] ) : ?>
				<div class="sk-ship__track" role="progressbar" aria-label="<?php esc_attr_e( 'Progress towards free shipping', 'store-kit' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $state['percent'] ); ?>">
					<span class="sk-ship__fill" style="width: <?php echo esc_attr( $state['percent'] ); ?>%"></span>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
