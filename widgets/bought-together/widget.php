<?php
/**
 * Frequently Bought Together: the Elementor widget.
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * Bought together widget.
 */
class Store_Kit_Bought_Together_Widget extends Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'store-kit-bought-together';
	}

	/**
	 * Name in the panel.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Frequently Bought Together', 'store-kit' );
	}

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-related store-kit-icon';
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
	 * Search words.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'bundle', 'bought together', 'cross-sell', 'upsell', 'woocommerce', 'cart' );
	}

	/**
	 * Scripts, loaded only where the widget is used.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'store-kit-bought-together' );
	}

	/**
	 * Styles, loaded only where the widget is used.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'store-kit-bought-together' );
	}

	/**
	 * Prices and stock change, so Elementor must not cache the output.
	 *
	 * @return bool
	 */
	public function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * No extra wrapper div.
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_products',
			array(
				'label' => esc_html__( 'Products', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'main',
			array(
				'label'   => esc_html__( 'Main product', 'store-kit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'current',
				'options' => array(
					'current' => esc_html__( 'The product being viewed', 'store-kit' ),
					'pick'    => esc_html__( 'A product I choose', 'store-kit' ),
				),
			)
		);

		$this->add_control(
			'product_id',
			array(
				'label'       => esc_html__( 'Product ID', 'store-kit' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'description' => esc_html__( 'Also used as a fallback on pages that are not product pages.', 'store-kit' ),
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => esc_html__( 'Matching products', 'store-kit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cross_sells',
				'options' => Store_Kit_Bought_Together::sources(),
			)
		);

		$this->add_control(
			'manual_ids',
			array(
				'label'       => esc_html__( 'Product IDs', 'store-kit' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '12, 34, 56',
				'condition'   => array( 'source' => 'manual' ),
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'       => esc_html__( 'Products in total', 'store-kit' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 2,
				'max'         => Store_Kit_Bought_Together::MAX_ITEMS,
				'default'     => 3,
				'description' => esc_html__( 'Including the main product. Products with options (variable products) are skipped, since they need a choice first.', 'store-kit' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_texts',
			array(
				'label' => esc_html__( 'Texts', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'title',
			array(
				'label'   => esc_html__( 'Title', 'store-kit' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Frequently bought together', 'store-kit' ),
			)
		);

		$this->add_control(
			'heading_tag',
			array(
				'label'   => esc_html__( 'Title tag', 'store-kit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'p'  => 'p',
				),
			)
		);

		$this->add_control(
			'button',
			array(
				'label'   => esc_html__( 'Button text', 'store-kit' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Add selected to cart', 'store-kit' ),
			)
		);

		$this->add_control(
			'show_images',
			array(
				'label'        => esc_html__( 'Product images', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		// Style: box.
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => esc_html__( 'Box', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'box_background',
			array(
				'label'     => esc_html__( 'Background', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-fbt' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .sk-fbt',
			)
		);

		$this->add_responsive_control(
			'box_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'store-kit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .sk-fbt' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => esc_html__( 'Padding', 'store-kit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array( '{{WRAPPER}} .sk-fbt' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'image_size',
			array(
				'label'      => esc_html__( 'Image size', 'store-kit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 48,
						'max' => 220,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sk-fbt__image' => 'width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		// Style: text.
		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => esc_html__( 'Text', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'label'    => esc_html__( 'Title', 'store-kit' ),
				'selector' => '{{WRAPPER}} .sk-fbt__title',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => esc_html__( 'Title color', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-fbt__title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'item_typography',
				'label'     => esc_html__( 'Products', 'store-kit' ),
				'selector'  => '{{WRAPPER}} .sk-fbt__item',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => esc_html__( 'Price color', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-fbt__price, {{WRAPPER}} .sk-fbt__total-value' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'check_color',
			array(
				'label'     => esc_html__( 'Checkbox color', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-fbt__check' => 'accent-color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		// Style: button.
		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => esc_html__( 'Button', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .sk-fbt__button',
			)
		);

		$this->start_controls_tabs( 'button_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => esc_html__( 'Normal', 'store-kit' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => esc_html__( 'Text', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-fbt__button' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_background',
			array(
				'label'     => esc_html__( 'Background', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-fbt__button' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => esc_html__( 'Hover', 'store-kit' ) ) );
		$this->add_control(
			'button_hover_color',
			array(
				'label'     => esc_html__( 'Text', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-fbt__button:hover, {{WRAPPER}} .sk-fbt__button:focus-visible' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_hover_background',
			array(
				'label'     => esc_html__( 'Background', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-fbt__button:hover, {{WRAPPER}} .sk-fbt__button:focus-visible' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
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
				'selectors'  => array( '{{WRAPPER}} .sk-fbt__button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Id of the main product for this render.
	 *
	 * @param array $s Settings.
	 * @return int
	 */
	private function main_product_id( array $s ) {
		if ( 'current' === $s['main'] ) {
			$id = get_the_ID();
			if ( $id && 'product' === get_post_type( $id ) ) {
				return (int) $id;
			}
		}
		return absint( $s['product_id'] );
	}

	/**
	 * Whether Elementor is showing the widget in the editor.
	 *
	 * @return bool
	 */
	private function is_editor() {
		return class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode();
	}

	/**
	 * Output.
	 */
	protected function render() {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		$s        = $this->get_settings_for_display();
		$products = Store_Kit_Bought_Together::products(
			$this->main_product_id( $s ),
			$s['source'],
			Store_Kit_Bought_Together::parse_ids( $s['manual_ids'] ),
			$s['limit']
		);

		if ( ! $products ) {
			// Visitors see nothing; editors get a hint about what's missing.
			if ( $this->is_editor() ) {
				echo '<div class="sk-notice">' . esc_html__( 'Frequently Bought Together: choose a main product (or place this on a product page) that has matching products in stock. Variable products are skipped.', 'store-kit' ) . '</div>';
			}
			return;
		}

		echo Store_Kit_Bought_Together::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside render().
			$products,
			array(
				'title'       => $s['title'],
				'button'      => $s['button'] ? $s['button'] : __( 'Add selected to cart', 'store-kit' ),
				'show_images' => 'yes' === $s['show_images'],
				'heading_tag' => $s['heading_tag'],
				'uid'         => 'sk-fbt-' . $this->get_id(),
			)
		);
	}
}
