<?php
/**
 * Plugin Name:       Store Kit for Elementor
 * Plugin URI:        https://github.com/zebicninoslav/store-kit-for-elementor
 * Description:       Five focused Elementor widgets for stores and business sites: an AJAX product grid, frequently bought together, a free shipping bar, an ACF repeater grid and a pricing table.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Author:            Ninoslav Zebic
 * Author URI:        https://zebicninoslav.github.io/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       store-kit
 * Domain Path:       /languages
 * Elementor requires at least: 3.20
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

define( 'STORE_KIT_VERSION', '1.0.0' );
define( 'STORE_KIT_FILE', __FILE__ );
define( 'STORE_KIT_DIR', plugin_dir_path( __FILE__ ) );
define( 'STORE_KIT_URL', plugin_dir_url( __FILE__ ) );

// Works with WooCommerce's custom order tables and block checkout.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

require_once STORE_KIT_DIR . 'includes/class-store-kit-widgets.php';
require_once STORE_KIT_DIR . 'includes/class-store-kit-settings.php';
require_once STORE_KIT_DIR . 'includes/class-store-kit-plugin.php';

add_action( 'plugins_loaded', array( 'Store_Kit_Plugin', 'init' ) );

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		$url = admin_url( 'options-general.php?page=' . Store_Kit_Settings::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'store-kit' ) . '</a>' );
		return $links;
	}
);
