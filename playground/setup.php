<?php
/**
 * Demo site for the WordPress Playground live demo. Not loaded by the plugin.
 *
 * Builds a small fishing lure shop and one Elementor page that shows every
 * Store Kit widget, then makes that page the home page.
 *
 * @package StoreKit
 */

require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

add_filter( 'pre_wp_mail', '__return_false' );

// Print the real reason if anything below fails, so the Playground error is readable.
add_filter( 'wp_fatal_error_handler_enabled', '__return_false' );
ini_set( 'display_errors', '1' ); // phpcs:ignore WordPress.PHP.IniSet.display_errors_Disallowed
error_reporting( E_ALL & ~E_DEPRECATED & ~E_NOTICE ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting
register_shutdown_function(
	static function () {
		$error = error_get_last();
		if ( $error && in_array( $error['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ), true ) ) {
			echo "\nSTORE KIT SETUP ERROR: " . $error['message'] . ' in ' . $error['file'] . ':' . $error['line'] . "\n"; // phpcs:ignore
		}
	}
);
set_exception_handler(
	static function ( $e ) {
		echo "\nSTORE KIT SETUP ERROR: " . get_class( $e ) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . "\n"; // phpcs:ignore
		exit( 1 );
	}
);

// Elementor checks permissions when a page is saved, so act as the admin.
wp_set_current_user( 1 );

update_option( 'blogname', 'Nino Studio' );
update_option( 'blogdescription', 'Handmade wooden fishing lures' );
update_option( 'woocommerce_currency', 'EUR' );
update_option( 'woocommerce_currency_pos', 'left' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_store_pages_only', 'no' );
update_option( 'woocommerce_enable_ajax_add_to_cart', 'yes' );
update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );
update_option( 'woocommerce_task_list_hidden', 'yes' );
update_option( 'elementor_onboarded', true );
delete_transient( '_wc_activation_redirect' );
delete_transient( 'elementor_activation_redirect' );

/**
 * Copies a bundled image into uploads and returns the attachment ID.
 *
 * @param string $file  Image file name in playground/images.
 * @param string $title Attachment title.
 * @return int
 */
function store_kit_demo_image( $file, $title ) {
	$source = __DIR__ . '/images/' . $file;
	if ( ! file_exists( $source ) ) {
		return 0;
	}
	$upload = wp_upload_bits( $file, null, file_get_contents( $source ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => $title,
			'post_status'    => 'inherit',
		),
		$upload['file']
	);
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	return (int) $id;
}

$store_kit_categories = array();
foreach ( array( 'Wobblers', 'Poppers', 'Jerkbaits', 'Gifts' ) as $store_kit_name ) {
	$store_kit_term = term_exists( $store_kit_name, 'product_cat' );
	if ( ! $store_kit_term ) {
		$store_kit_term = wp_insert_term( $store_kit_name, 'product_cat' );
	}
	$store_kit_categories[ $store_kit_name ] = is_array( $store_kit_term ) ? (int) $store_kit_term['term_id'] : 0;
}

// name, price, sale price, stock, category, image, total sales, featured.
$store_kit_catalog = array(
	array( 'Drina Wobbler 9 cm', 24, '', 12, 'Wobblers', 'drina-wobbler.jpg', 41, true ),
	array( 'Glider Pike Bait', 32, 27, 6, 'Jerkbaits', 'glider-pike.jpg', 33, true ),
	array( 'Topwater Popper 7 cm', 19, '', 9, 'Poppers', 'topwater-popper.jpg', 28, false ),
	array( 'Jerkbait Natural Roach', 26, '', 14, 'Jerkbaits', 'jerkbait-roach.jpg', 17, false ),
	array( 'Crankbait Perch 6 cm', 21, '', 22, 'Wobblers', 'crankbait-perch.jpg', 15, false ),
	array( 'Swimbait Rainbow Trout', 38, 34, 3, 'Wobblers', 'swimbait-trout.jpg', 11, true ),
	array( 'Silver Minnow 5 cm', 15, '', 40, 'Wobblers', 'minnow-silver.jpg', 24, false ),
	array( 'Gift Card', 50, '', 100, 'Gifts', 'gift-card.jpg', 6, false ),
	array( 'Night Popper Glow', 22, '', 0, 'Poppers', 'topwater-popper.jpg', 9, false ),
	array( 'Pike Jerk Firetiger', 29, '', 7, 'Jerkbaits', 'jerkbait-roach.jpg', 12, false ),
	array( 'Mini Crank 4 cm', 14, 12, 30, 'Wobblers', 'crankbait-perch.jpg', 19, false ),
	array( 'Deep Diver 11 cm', 31, '', 8, 'Wobblers', 'drina-wobbler.jpg', 8, false ),
);

$store_kit_images   = array();
$store_kit_products = array();
foreach ( $store_kit_catalog as $store_kit_index => $store_kit_row ) {
	list( $name, $price, $sale, $stock, $category, $image, $sales, $featured ) = $store_kit_row;

	if ( ! isset( $store_kit_images[ $image ] ) ) {
		$store_kit_images[ $image ] = store_kit_demo_image( $image, $name );
	}

	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_status( 'publish' );
	$product->set_regular_price( (string) $price );
	if ( '' !== $sale ) {
		$product->set_sale_price( (string) $sale );
	}
	$product->set_featured( $featured );
	$product->set_menu_order( $store_kit_index );
	$product->set_short_description( 'Hand-carved from linden wood, sealed and painted by hand on the Drina.' );
	$product->set_manage_stock( true );
	$product->set_stock_quantity( $stock );
	$product->set_category_ids( array_filter( array( $store_kit_categories[ $category ] ) ) );
	$product->set_image_id( $store_kit_images[ $image ] );
	$product->set_total_sales( $sales );
	$product->save();
	$store_kit_products[ $name ] = $product->get_id();
}

// Cross-sells for Frequently Bought Together.
$store_kit_main = wc_get_product( $store_kit_products['Drina Wobbler 9 cm'] );
$store_kit_main->set_cross_sell_ids( array( $store_kit_products['Silver Minnow 5 cm'], $store_kit_products['Topwater Popper 7 cm'] ) );
$store_kit_main->save();

// Shipping: flat rate, and free shipping over 60 for everyone.
$store_kit_zone = new WC_Shipping_Zone( 0 );
if ( ! $store_kit_zone->get_shipping_methods() ) {
	$store_kit_flat = $store_kit_zone->add_shipping_method( 'flat_rate' );
	update_option(
		'woocommerce_flat_rate_' . $store_kit_flat . '_settings',
		array(
			'title'      => 'Standard shipping',
			'tax_status' => 'none',
			'cost'       => '5',
		)
	);
	$store_kit_free = $store_kit_zone->add_shipping_method( 'free_shipping' );
	update_option(
		'woocommerce_free_shipping_' . $store_kit_free . '_settings',
		array(
			'title'            => 'Free shipping',
			'requires'         => 'min_amount',
			'min_amount'       => '60',
			'ignore_discounts' => 'no',
		)
	);
	WC_Cache_Helper::get_transient_version( 'shipping', true );
}

/**
 * One Elementor element with a random id.
 *
 * @param string $type     Widget type, or '' for a container.
 * @param array  $settings Settings.
 * @param array  $children Child elements (containers only).
 * @return array
 */
function store_kit_demo_element( $type, array $settings = array(), array $children = array() ) {
	$element = array(
		'id'       => substr( md5( wp_generate_password( 12, false ) ), 0, 7 ),
		'settings' => $settings,
		'elements' => $children,
		'isInner'  => false,
	);
	if ( '' === $type ) {
		$element['elType'] = 'container';
	} else {
		$element['elType']     = 'widget';
		$element['widgetType'] = $type;
	}
	return $element;
}

/**
 * A page section: heading, short intro, then the widget.
 *
 * @param string $title    Section heading.
 * @param string $intro    One line under the heading.
 * @param string $widget   Widget type.
 * @param array  $settings Widget settings.
 * @return array
 */
function store_kit_demo_section( $title, $intro, $widget, array $settings = array() ) {
	return store_kit_demo_element(
		'',
		array(
			'content_width' => 'boxed',
			'flex_gap'      => array(
				'unit'   => 'px',
				'size'   => 12,
				'column' => '12',
				'row'    => '12',
			),
			'padding'       => array(
				'unit'     => 'px',
				'top'      => '56',
				'right'    => '20',
				'bottom'   => '24',
				'left'     => '20',
				'isLinked' => false,
			),
		),
		array(
			store_kit_demo_element(
				'heading',
				array(
					'title'       => $title,
					'header_size' => 'h2',
				)
			),
			store_kit_demo_element( 'text-editor', array( 'editor' => '<p>' . esc_html( $intro ) . '</p>' ) ),
			store_kit_demo_element( $widget, $settings ),
		)
	);
}

$store_kit_sections = array(
	store_kit_demo_section(
		'Free Shipping Bar',
		'Reads the free shipping minimum (60 €) from WooCommerce. Add products below and watch it update without a page reload.',
		'store-kit-shipping-bar',
		array( 'mode' => 'auto' )
	),
	store_kit_demo_section(
		'AJAX Product Grid',
		'Pick a category, set a price range or change the sort: the grid updates without reloading. Load more adds the next products.',
		'store-kit-product-grid',
		array( 'per_page' => 8 )
	),
	store_kit_demo_section(
		'Frequently Bought Together',
		'Uncheck a product and the total changes. One button adds the rest to the cart through WooCommerce\'s own AJAX.',
		'store-kit-bought-together',
		array(
			'main'       => 'pick',
			'product_id' => $store_kit_products['Drina Wobbler 9 cm'],
			'source'     => 'cross_sells',
		)
	),
	store_kit_demo_section(
		'Pricing Table',
		'Switch between monthly and yearly. Both prices are in the HTML, so the table works before JavaScript loads.',
		'store-kit-pricing-table'
	),
	store_kit_demo_section(
		'ACF Repeater Grid: cards',
		'Rows of an ACF repeater field called "services", shown as cards. No code, just the field name.',
		'store-kit-acf-repeater',
		array(
			'field'     => 'services',
			'layout'    => 'cards',
			'link_text' => 'Learn more',
		)
	),
	store_kit_demo_section(
		'ACF Repeater Grid: FAQ',
		'The same widget as an accordion, with optional FAQ schema for Google.',
		'store-kit-acf-repeater',
		array(
			'field'     => 'faq',
			'layout'    => 'accordion',
			'key_title' => 'question',
			'key_text'  => 'answer',
			'schema'    => 'yes',
		)
	),
);

$store_kit_page = wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Store Kit demo',
		'post_content' => '',
	)
);

if ( $store_kit_page && ! is_wp_error( $store_kit_page ) ) {
	update_post_meta( $store_kit_page, '_elementor_edit_mode', 'builder' );
	update_post_meta( $store_kit_page, '_elementor_template_type', 'wp-page' );
	update_post_meta( $store_kit_page, '_wp_page_template', 'elementor_header_footer' );
	if ( defined( 'ELEMENTOR_VERSION' ) ) {
		update_post_meta( $store_kit_page, '_elementor_version', ELEMENTOR_VERSION );
	}
	update_post_meta( $store_kit_page, '_elementor_data', wp_slash( wp_json_encode( $store_kit_sections ) ) );

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $store_kit_page );

	store_kit_demo_fields( $store_kit_page, $store_kit_images );
}

/**
 * Two repeater fields (services, faq) on the demo page, with content.
 * Needs ACF PRO or Secure Custom Fields; skipped quietly without them.
 *
 * @param int   $page   Demo page id.
 * @param array $images Image attachment ids by file name.
 */
function store_kit_demo_fields( $page, array $images ) {
	if ( ! function_exists( 'acf_import_field_group' ) || ! function_exists( 'update_field' ) ) {
		return;
	}

	acf_import_field_group(
		array(
			'key'      => 'group_store_kit_demo',
			'title'    => 'Store Kit demo',
			'fields'   => array(
				array(
					'key'        => 'field_sk_services',
					'label'      => 'Services',
					'name'       => 'services',
					'type'       => 'repeater',
					'layout'     => 'block',
					'sub_fields' => array(
						array( 'key' => 'field_sk_s_title', 'label' => 'Title', 'name' => 'title', 'type' => 'text' ),
						array( 'key' => 'field_sk_s_text', 'label' => 'Text', 'name' => 'text', 'type' => 'textarea' ),
						array( 'key' => 'field_sk_s_image', 'label' => 'Image', 'name' => 'image', 'type' => 'image', 'return_format' => 'array' ),
						array( 'key' => 'field_sk_s_link', 'label' => 'Link', 'name' => 'link', 'type' => 'link', 'return_format' => 'array' ),
					),
				),
				array(
					'key'        => 'field_sk_faq',
					'label'      => 'FAQ',
					'name'       => 'faq',
					'type'       => 'repeater',
					'layout'     => 'block',
					'sub_fields' => array(
						array( 'key' => 'field_sk_f_q', 'label' => 'Question', 'name' => 'question', 'type' => 'text' ),
						array( 'key' => 'field_sk_f_a', 'label' => 'Answer', 'name' => 'answer', 'type' => 'wysiwyg' ),
					),
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'page_type',
						'operator' => '==',
						'value'    => 'front_page',
					),
				),
			),
		)
	);

	$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );

	update_field(
		'field_sk_services',
		array(
			array(
				'field_sk_s_title' => 'Hand-carved lures',
				'field_sk_s_text'  => 'Every lure is carved from linden wood, weighted by hand and tested in the Drina before it ships.',
				'field_sk_s_image' => isset( $images['jerkbait-roach.jpg'] ) ? $images['jerkbait-roach.jpg'] : 0,
				'field_sk_s_link'  => array( 'url' => $shop, 'title' => '', 'target' => '' ),
			),
			array(
				'field_sk_s_title' => 'Gift cards',
				'field_sk_s_text'  => 'Not sure which lure your angler friend needs? A gift card lets them choose.',
				'field_sk_s_image' => isset( $images['gift-card.jpg'] ) ? $images['gift-card.jpg'] : 0,
				'field_sk_s_link'  => array( 'url' => $shop, 'title' => '', 'target' => '' ),
			),
			array(
				'field_sk_s_title' => 'Fast shipping',
				'field_sk_s_text'  => 'In-stock lures ship the next working day, with tracking, across Europe.',
				'field_sk_s_image' => isset( $images['glider-pike.jpg'] ) ? $images['glider-pike.jpg'] : 0,
				'field_sk_s_link'  => array( 'url' => $shop, 'title' => '', 'target' => '' ),
			),
		),
		$page
	);

	update_field(
		'field_sk_faq',
		array(
			array(
				'field_sk_f_q' => 'How long does shipping take?',
				'field_sk_f_a' => '<p>In-stock lures ship the next working day. Delivery takes 2 to 5 days in Europe.</p>',
			),
			array(
				'field_sk_f_q' => 'Do you ship outside Europe?',
				'field_sk_f_a' => '<p>Yes, with DHL. Shipping is calculated at checkout.</p>',
			),
			array(
				'field_sk_f_q' => 'Which lure should I start with?',
				'field_sk_f_a' => '<p>For pike, start with the <strong>Glider Pike Bait</strong>. For perch and chub, the <strong>Silver Minnow</strong>.</p>',
			),
		),
		$page
	);
}

flush_rewrite_rules();
