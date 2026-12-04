<?php
/**
 * AJAX Product Grid: the Elementor widget (controls and first render).
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * Product grid with filters and Load more.
 */
class Store_Kit_Product_Grid_Widget extends Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'store-kit-product-grid';
	}

	/**
	 * Name in the Elementor panel.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'AJAX Product Grid', 'store-kit' );
	}

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-products store-kit-icon';
	}

	/**
	 * Panel group.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( Store_Kit_Plugin::CATEGORY );
	}

	/**
	 * Search words in the panel.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'products', 'woocommerce', 'shop', 'grid', 'filter', 'ajax', 'load more' );
	}

	/**
	 * Scripts Elementor loads only where this widget is used.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'store-kit-product-grid' );
	}

	/**
	 * Styles Elementor loads only where this widget is used.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'store-kit-product-grid' );
	}

	/**
	 * Products and prices change, so Elementor must not cache the output.
	 *
	 * @return bool
	 */
	public function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * No extra wrapper div (Elementor 3.24+ optimized markup).
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/**
	 * Product categories for the category control.
	 *
	 * @return array term_id => name
	 */
	private function category_options() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 200,
			)
		);
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$options = array();
		foreach ( $terms as $term ) {
			$options[ $term->term_id ] = $term->name;
		}
		return $options;
	}

	/**
	 * All the widget's controls.
	 */
	protected function register_controls() {
		$this->content_controls();
		$this->style_controls();
	}

	/**
	 * Content tab.
	 */
	private function content_controls() {
		$this->start_controls_section(
			'section_query',
			array(
				'label' => esc_html__( 'Products', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => esc_html__( 'Show', 'store-kit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'all',
				'options' => array(
					'all'      => esc_html__( 'All products', 'store-kit' ),
					'featured' => esc_html__( 'Featured products', 'store-kit' ),
					'sale'     => esc_html__( 'Products on sale', 'store-kit' ),
				),
			)
		);

		$this->add_control(
			'categories',
			array(
				'label'       => esc_html__( 'Only these categories', 'store-kit' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->category_options(),
				'description' => esc_html__( 'Leave empty to use every category.', 'store-kit' ),
			)
		);

		$this->add_control(
			'per_page',
			array(
				'label'   => esc_html__( 'Products per load', 'store-kit' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => Store_Kit_Product_Grid::MAX_PER_PAGE,
				'default' => 8,
			)
		);

		$this->add_control(
			'orderby',
			array(
				'label'   => esc_html__( 'Default order', 'store-kit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'menu_order',
				'options' => Store_Kit_Product_Grid::sort_options(),
			)
		);

		$this->add_control(
			'hide_out',
			array(
				'label'        => esc_html__( 'Hide sold out products', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_filters',
			array(
				'label' => esc_html__( 'Filters', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_categories',
			array(
				'label'        => esc_html__( 'Category tabs', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'all_label',
			array(
				'label'     => esc_html__( '"All" tab label', 'store-kit' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'All', 'store-kit' ),
				'condition' => array( 'show_categories' => 'yes' ),
			)
		);

		$this->add_control(
			'show_price',
			array(
				'label'        => esc_html__( 'Price range', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_sort',
			array(
				'label'        => esc_html__( 'Sort menu', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_summary',
			array(
				'label'        => esc_html__( 'Result count', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_layout',
			array(
				'label' => esc_html__( 'Layout', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => esc_html__( 'Columns', 'store-kit' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '4',
				'tablet_default' => '2',
				'mobile_default' => '2',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
				'selectors'      => array(
					'{{WRAPPER}} .sk-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
				),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => esc_html__( 'Gap', 'store-kit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'rem' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 24,
				),
				'selectors'  => array(
					'{{WRAPPER}} .sk-grid' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$sizes = array();
		foreach ( Store_Kit_Product_Grid::image_sizes() as $size ) {
			$sizes[ $size ] = ucwords( str_replace( array( 'woocommerce_', '_' ), array( '', ' ' ), $size ) );
		}
		$this->add_control(
			'image_size',
			array(
				'label'   => esc_html__( 'Image size', 'store-kit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'woocommerce_thumbnail',
				'options' => $sizes,
			)
		);

		$this->add_control(
			'show_rating',
			array(
				'label'        => esc_html__( 'Star rating', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_badge',
			array(
				'label'        => esc_html__( 'Sale badge', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_button',
			array(
				'label'        => esc_html__( 'Add to cart button', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'load_more',
			array(
				'label'        => esc_html__( 'Load more button', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'separator'    => 'before',
			)
		);

		$this->add_control(
			'load_more_text',
			array(
				'label'     => esc_html__( 'Button text', 'store-kit' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Load more', 'store-kit' ),
				'condition' => array( 'load_more' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style tab.
	 */
	private function style_controls() {
		// Card.
		$this->start_controls_section(
			'section_style_card',
			array(
				'label' => esc_html__( 'Card', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_background',
			array(
				'label'     => esc_html__( 'Background', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-card' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .sk-card',
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'store-kit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .sk-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => esc_html__( 'Text padding', 'store-kit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array(
					'{{WRAPPER}} .sk-card__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .sk-card',
			)
		);

		$this->end_controls_section();

		// Title and price.
		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => esc_html__( 'Title and price', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'label'    => esc_html__( 'Title', 'store-kit' ),
				'selector' => '{{WRAPPER}} .sk-card__title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => esc_html__( 'Title color', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-card__title a' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'title_hover_color',
			array(
				'label'     => esc_html__( 'Title hover color', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-card__title a:hover, {{WRAPPER}} .sk-card__title a:focus' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'price_typography',
				'label'     => esc_html__( 'Price', 'store-kit' ),
				'selector'  => '{{WRAPPER}} .sk-card__price',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => esc_html__( 'Price color', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-card__price' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'badge_background',
			array(
				'label'     => esc_html__( 'Sale badge', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .sk-card__badge:not(.sk-card__badge--muted)' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		// Buttons.
		$this->start_controls_section(
			'section_style_buttons',
			array(
				'label' => esc_html__( 'Buttons', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .sk-card__button, {{WRAPPER}} .sk-more',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => esc_html__( 'Normal', 'store-kit' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => esc_html__( 'Text', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-card__button, {{WRAPPER}} .sk-more' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_background',
			array(
				'label'     => esc_html__( 'Background', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-card__button, {{WRAPPER}} .sk-more' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => esc_html__( 'Hover', 'store-kit' ) ) );
		$this->add_control(
			'button_hover_color',
			array(
				'label'     => esc_html__( 'Text', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-card__button:hover, {{WRAPPER}} .sk-card__button:focus-visible, {{WRAPPER}} .sk-more:hover, {{WRAPPER}} .sk-more:focus-visible' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_hover_background',
			array(
				'label'     => esc_html__( 'Background', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-card__button:hover, {{WRAPPER}} .sk-card__button:focus-visible, {{WRAPPER}} .sk-more:hover, {{WRAPPER}} .sk-more:focus-visible' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'store-kit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'separator'  => 'before',
				'selectors'  => array(
					'{{WRAPPER}} .sk-card__button, {{WRAPPER}} .sk-more' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		// Filters.
		$this->start_controls_section(
			'section_style_filters',
			array(
				'label' => esc_html__( 'Filters', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'filter_typography',
				'selector' => '{{WRAPPER}} .sk-tab, {{WRAPPER}} .sk-filters select, {{WRAPPER}} .sk-filters input',
			)
		);

		$this->add_control(
			'tab_color',
			array(
				'label'     => esc_html__( 'Tab text', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-tab' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'tab_active_color',
			array(
				'label'     => esc_html__( 'Active tab text', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-tab[aria-pressed="true"]' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'tab_active_background',
			array(
				'label'     => esc_html__( 'Active tab background', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-tab[aria-pressed="true"]' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Widget settings mapped to the values the REST route understands.
	 *
	 * @param array $s Settings for display.
	 * @return array Normalized values.
	 */
	private function grid_params( array $s ) {
		return Store_Kit_Product_Grid::normalize(
			array(
				'page'       => 1,
				'per_page'   => isset( $s['per_page'] ) ? $s['per_page'] : 8,
				'orderby'    => isset( $s['orderby'] ) ? $s['orderby'] : 'menu_order',
				'source'     => isset( $s['source'] ) ? $s['source'] : 'all',
				'categories' => isset( $s['categories'] ) ? (array) $s['categories'] : array(),
				'hide_out'   => isset( $s['hide_out'] ) && 'yes' === $s['hide_out'],
				'rating'     => isset( $s['show_rating'] ) && 'yes' === $s['show_rating'],
				'button'     => isset( $s['show_button'] ) && 'yes' === $s['show_button'],
				'badge'      => isset( $s['show_badge'] ) && 'yes' === $s['show_badge'],
				'image_size' => isset( $s['image_size'] ) ? $s['image_size'] : 'woocommerce_thumbnail',
			)
		);
	}

	/**
	 * Category tabs to show: the widget's own categories, or the top-level
	 * shop categories that have products.
	 *
	 * @param int[] $limit Category ids the widget is limited to.
	 * @return WP_Term[]
	 */
	private function tab_terms( array $limit ) {
		$args = array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'orderby'    => 'menu_order',
			'number'     => 12,
		);
		if ( $limit ) {
			$args['include'] = $limit;
		} else {
			$args['parent'] = 0;
			$args['exclude'] = array( (int) get_option( 'default_product_cat' ) );
		}
		$terms = get_terms( $args );
		return is_wp_error( $terms ) ? array() : $terms;
	}

	/**
	 * Prints the widget: filters, first page of products, Load more.
	 */
	protected function render() {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		$s      = $this->get_settings_for_display();
		$params = $this->grid_params( $s );
		$query  = new WP_Query( Store_Kit_Product_Grid::query_args( $params ) );
		$id     = 'sk-grid-' . $this->get_id();

		// What the browser sends back with every filter change.
		$base = $params;
		unset( $base['page'], $base['category'], $base['min_price'], $base['max_price'] );

		$show_tabs  = 'yes' === $s['show_categories'];
		$show_price = 'yes' === $s['show_price'];
		$show_sort  = 'yes' === $s['show_sort'];
		$terms      = $show_tabs ? $this->tab_terms( $params['categories'] ) : array();
		$currency   = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol() ) : '';
		?>
		<div class="sk-product-grid" data-store-kit="product-grid" data-query="<?php echo esc_attr( wp_json_encode( $base ) ); ?>">

			<?php if ( ( $show_tabs && count( $terms ) > 1 ) || $show_price || $show_sort ) : ?>
				<div class="sk-filters">
					<?php if ( $show_tabs && count( $terms ) > 1 ) : ?>
						<div class="sk-tabs" role="group" aria-label="<?php esc_attr_e( 'Filter by category', 'store-kit' ); ?>">
							<button type="button" class="sk-tab" data-category="0" aria-pressed="true"><?php echo esc_html( $s['all_label'] ? $s['all_label'] : __( 'All', 'store-kit' ) ); ?></button>
							<?php foreach ( $terms as $term ) : ?>
								<button type="button" class="sk-tab" data-category="<?php echo esc_attr( $term->term_id ); ?>" aria-pressed="false"><?php echo esc_html( $term->name ); ?></button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<div class="sk-controls">
						<?php if ( $show_price ) : ?>
							<fieldset class="sk-price">
								<legend class="sk-price__legend"><?php esc_html_e( 'Price', 'store-kit' ); ?><?php echo $currency ? ' (' . esc_html( $currency ) . ')' : ''; ?></legend>
								<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>-min"><?php esc_html_e( 'Minimum price', 'store-kit' ); ?></label>
								<input type="number" id="<?php echo esc_attr( $id ); ?>-min" class="sk-price__input" name="min_price" min="0" step="1" inputmode="decimal" placeholder="<?php esc_attr_e( 'Min', 'store-kit' ); ?>">
								<span class="sk-price__dash" aria-hidden="true">–</span>
								<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>-max"><?php esc_html_e( 'Maximum price', 'store-kit' ); ?></label>
								<input type="number" id="<?php echo esc_attr( $id ); ?>-max" class="sk-price__input" name="max_price" min="0" step="1" inputmode="decimal" placeholder="<?php esc_attr_e( 'Max', 'store-kit' ); ?>">
							</fieldset>
						<?php endif; ?>

						<?php if ( $show_sort ) : ?>
							<div class="sk-sort">
								<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>-sort"><?php esc_html_e( 'Sort products', 'store-kit' ); ?></label>
								<select id="<?php echo esc_attr( $id ); ?>-sort" name="orderby">
									<?php foreach ( Store_Kit_Product_Grid::sort_options() as $value => $label ) : ?>
										<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $params['orderby'], $value ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<p class="sk-summary<?php echo 'yes' === $s['show_summary'] ? '' : ' screen-reader-text'; ?>" role="status" aria-live="polite"><?php echo esc_html( Store_Kit_Product_Grid::summary( $query, $params ) ); ?></p>

			<ul class="sk-grid" id="<?php echo esc_attr( $id ); ?>" aria-busy="false">
				<?php echo Store_Kit_Product_Grid::render_cards( $query, $params ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per field in render_card(). ?>
			</ul>

			<?php if ( 'yes' === $s['load_more'] ) : ?>
				<div class="sk-more-wrap">
					<button type="button" class="sk-more" aria-controls="<?php echo esc_attr( $id ); ?>" data-page="1" data-max-pages="<?php echo esc_attr( $query->max_num_pages ); ?>" <?php echo $query->max_num_pages > 1 ? '' : 'hidden'; ?>>
						<?php echo esc_html( $s['load_more_text'] ? $s['load_more_text'] : __( 'Load more', 'store-kit' ) ); ?>
					</button>
				</div>
			<?php endif; ?>

			<p class="sk-error" role="alert" hidden></p>
		</div>
		<?php
		wp_reset_postdata();
	}
}
