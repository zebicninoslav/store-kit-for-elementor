<?php
/**
 * Boots the plugin: loads only the widgets that are switched on and have
 * what they need, registers them with Elementor and registers their assets.
 *
 * Each widget lives in widgets/<id>/:
 * - <id>.php        logic that works without Elementor (queries, REST, HTML)
 * - widget.php      the Elementor widget (controls and render)
 * - <id>.css/.js    assets, loaded only on pages that use the widget
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
class Store_Kit_Plugin {

	const CATEGORY = 'store-kit';

	/**
	 * Starts the plugin once all plugins are loaded.
	 */
	public static function init() {
		load_plugin_textdomain( 'store-kit', false, dirname( plugin_basename( STORE_KIT_FILE ) ) . '/languages' );

		if ( is_admin() ) {
			Store_Kit_Settings::init();
		}

		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'missing_elementor_notice' ) );
			return;
		}

		// Widget logic (REST routes, AJAX handlers) must exist even on requests
		// where Elementor never builds a page, such as REST calls.
		foreach ( array_keys( Store_Kit_Widgets::active() ) as $id ) {
			$logic = STORE_KIT_DIR . 'widgets/' . $id . '/' . $id . '.php';
			if ( file_exists( $logic ) ) {
				require_once $logic;
			}
		}

		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'elementor/editor/after_enqueue_styles', array( __CLASS__, 'editor_styles' ) );
	}

	/**
	 * Tells admins that Elementor is needed.
	 */
	public static function missing_elementor_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Store Kit for Elementor needs the Elementor plugin. Please install and activate Elementor.', 'store-kit' ) . '</p></div>';
	}

	/**
	 * Adds a "Store Kit" group to the Elementor widget panel.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 */
	public static function register_category( $elements_manager ) {
		$elements_manager->add_category(
			self::CATEGORY,
			array(
				'title' => esc_html__( 'Store Kit', 'store-kit' ),
				'icon'  => 'eicon-cart-medium',
			)
		);
	}

	/**
	 * Registers each active widget with Elementor.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 */
	public static function register_widgets( $widgets_manager ) {
		foreach ( Store_Kit_Widgets::active() as $id => $widget ) {
			$file = STORE_KIT_DIR . 'widgets/' . $id . '/widget.php';
			if ( ! file_exists( $file ) ) {
				continue;
			}
			require_once $file;
			if ( class_exists( $widget['class'] ) ) {
				$widgets_manager->register( new $widget['class']() );
			}
		}
	}

	/**
	 * Registers (but does not enqueue) the shared script and each widget's assets.
	 *
	 * Elementor enqueues them only on pages where the widget is used, through
	 * the widget's get_script_depends() and get_style_depends().
	 */
	public static function register_assets() {
		wp_register_style( 'store-kit', STORE_KIT_URL . 'assets/store-kit.css', array(), STORE_KIT_VERSION );
		wp_register_script(
			'store-kit',
			STORE_KIT_URL . 'assets/store-kit.js',
			array(),
			STORE_KIT_VERSION,
			array( 'in_footer' => true )
		);
		wp_add_inline_script(
			'store-kit',
			'window.storeKitConfig = ' . wp_json_encode(
				array(
					'restUrl'  => esc_url_raw( rest_url( 'store-kit/v1/' ) ),
					'storeApi' => esc_url_raw( rest_url( 'wc/store/v1/' ) ),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
					'i18n'     => array(
						'error'     => __( 'Something went wrong. Please try again.', 'store-kit' ),
						'added'     => __( 'Added to your cart.', 'store-kit' ),
						'viewCart'  => __( 'View cart', 'store-kit' ),
						'partly'    => __( 'Some products could not be added. Please check them on their own pages.', 'store-kit' ),
						'selectOne' => __( 'Select at least one product.', 'store-kit' ),
					),
					'currency' => self::currency(),
				)
			) . ';',
			'before'
		);

		foreach ( Store_Kit_Widgets::active() as $id => $widget ) {
			$base = 'widgets/' . $id . '/' . $id;
			if ( file_exists( STORE_KIT_DIR . $base . '.css' ) ) {
				wp_register_style( 'store-kit-' . $id, STORE_KIT_URL . $base . '.css', array( 'store-kit' ), STORE_KIT_VERSION );
			}
			if ( file_exists( STORE_KIT_DIR . $base . '.js' ) ) {
				$deps = array_merge( array( 'store-kit' ), isset( $widget['script_deps'] ) ? $widget['script_deps'] : array() );
				wp_register_script( 'store-kit-' . $id, STORE_KIT_URL . $base . '.js', $deps, STORE_KIT_VERSION, array( 'in_footer' => true ) );
			}
		}
	}

	/**
	 * Store currency format, so prices built in the browser match WooCommerce.
	 *
	 * @return array|null
	 */
	public static function currency() {
		if ( ! function_exists( 'get_woocommerce_currency_symbol' ) ) {
			return null;
		}
		return array(
			'symbol'    => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			'position'  => get_option( 'woocommerce_currency_pos', 'left' ),
			'decimals'  => wc_get_price_decimals(),
			'decimal'   => wc_get_price_decimal_separator(),
			'thousand'  => wc_get_price_thousand_separator(),
			'taxInCart' => 'incl' === get_option( 'woocommerce_tax_display_cart' ),
		);
	}

	/**
	 * Small editor tweak: a recognisable colour for the Store Kit widget icons.
	 */
	public static function editor_styles() {
		wp_add_inline_style( 'elementor-editor', '.elementor-element .icon .store-kit-icon{color:#2f4bd8}' );
	}
}
