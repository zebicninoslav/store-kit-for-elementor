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
