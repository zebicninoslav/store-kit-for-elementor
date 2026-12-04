<?php
/**
 * The list of widgets, what each one needs, and which ones are switched on.
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Widget registry.
 */
class Store_Kit_Widgets {

	/**
	 * Every widget the plugin ships, keyed by its folder name.
	 *
	 * Each entry: label, description, class name and the plugins it needs.
	 * A widget whose requirement is missing is never loaded.
	 *
	 * @return array
	 */
	public static function all() {
		return array(
			'product-grid' => array(
				'label'       => __( 'AJAX Product Grid', 'store-kit' ),
				'description' => __( 'Products with category, price and sort filters, and a Load more button that never reloads the page.', 'store-kit' ),
				'class'       => 'Store_Kit_Product_Grid_Widget',
				'requires'    => array( 'woocommerce' ),
				'script_deps' => array( 'wc-add-to-cart' ),
			),
			'bought-together' => array(
				'label'       => __( 'Frequently Bought Together', 'store-kit' ),
				'description' => __( 'A product with two or three matching products, a live total and one button that adds the selected ones to the cart.', 'store-kit' ),
				'class'       => 'Store_Kit_Bought_Together_Widget',
				'requires'    => array( 'woocommerce' ),
				'script_deps' => array( 'jquery', 'wc-add-to-cart' ),
			),
			'shipping-bar'    => array(
				'label'       => __( 'Free Shipping Bar', 'store-kit' ),
				'description' => __( 'Shows how much more the customer needs to spend for free shipping, and updates live as the cart changes.', 'store-kit' ),
				'class'       => 'Store_Kit_Shipping_Bar_Widget',
				'requires'    => array( 'woocommerce' ),
				'script_deps' => array( 'jquery' ),
			),
			'acf-repeater'    => array(
				'label'       => __( 'ACF Repeater Grid', 'store-kit' ),
				'description' => __( 'Shows the rows of an ACF repeater field (team, services, FAQ) as cards or an accordion, without code.', 'store-kit' ),
				'class'       => 'Store_Kit_Acf_Repeater_Widget',
				'requires'    => array( 'acf' ),
			),
			'pricing-table'   => array(
				'label'       => __( 'Pricing Table', 'store-kit' ),
				'description' => __( 'Pricing plans with a monthly / yearly switch, a highlighted plan and a feature list.', 'store-kit' ),
				'class'       => 'Store_Kit_Pricing_Table_Widget',
				'requires'    => array(),
			),
		);
	}

	/**
	 * Whether a required plugin is active.
	 *
	 * @param string $requirement woocommerce or acf.
	 * @return bool
	 */
	public static function requirement_met( $requirement ) {
		switch ( $requirement ) {
			case 'woocommerce':
				return class_exists( 'WooCommerce' );
			case 'acf':
				return function_exists( 'get_field' );
		}
		return false;
	}

	/**
	 * Human name of a requirement, for the settings screen.
	 *
	 * @param string $requirement Requirement key.
	 * @return string
	 */
	public static function requirement_label( $requirement ) {
		$labels = array(
			'woocommerce' => 'WooCommerce',
			'acf'         => 'Advanced Custom Fields',
		);
		return isset( $labels[ $requirement ] ) ? $labels[ $requirement ] : $requirement;
	}

	/**
	 * Requirements of a widget that are not met.
	 *
	 * @param string $id Widget id.
	 * @return string[]
	 */
	public static function missing( $id ) {
		$all = self::all();
		if ( ! isset( $all[ $id ] ) ) {
			return array();
		}
		return array_values( array_filter( $all[ $id ]['requires'], array( __CLASS__, 'requirement_unmet' ) ) );
	}

	/**
	 * Inverse of requirement_met(), for array_filter().
	 *
	 * @param string $requirement Requirement key.
	 * @return bool
	 */
	private static function requirement_unmet( $requirement ) {
		return ! self::requirement_met( $requirement );
	}

	/**
	 * Widgets that are switched on in the settings and have everything they need.
	 *
	 * @return array Widget definitions keyed by id.
	 */
	public static function active() {
		$enabled = Store_Kit_Settings::enabled_widgets();
		$active  = array();
		foreach ( self::all() as $id => $widget ) {
			if ( in_array( $id, $enabled, true ) && ! self::missing( $id ) ) {
				$active[ $id ] = $widget;
			}
		}
		return $active;
	}
}
