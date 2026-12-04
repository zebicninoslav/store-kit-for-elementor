<?php
/**
 * Free Shipping Bar: the Elementor widget.
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * Shipping bar widget.
 */
class Store_Kit_Shipping_Bar_Widget extends Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'store-kit-shipping-bar';
	}

	/**
	 * Name in the panel.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Free Shipping Bar', 'store-kit' );
	}

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-progress-tracker store-kit-icon';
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
		return array( 'shipping', 'free shipping', 'progress', 'cart', 'woocommerce', 'notice' );
	}

	/**
	 * Scripts, loaded only where the widget is used.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'store-kit-shipping-bar' );
	}

	/**
	 * Styles, loaded only where the widget is used.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'store-kit-shipping-bar' );
	}

	/**
	 * Depends on the visitor's cart, so Elementor must not cache it.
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
			'section_threshold',
			array(
				'label' => esc_html__( 'Free shipping', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'mode',
			array(
				'label'       => esc_html__( 'Minimum amount', 'store-kit' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'auto',
				'options'     => array(
					'auto'   => esc_html__( 'From WooCommerce shipping settings', 'store-kit' ),
					'manual' => esc_html__( 'Set it here', 'store-kit' ),
				),
				'description' => esc_html__( 'Automatic reads the "Free shipping" method with a minimum order amount in the customer\'s shipping zone. If none is found, the amount below is used.', 'store-kit' ),
			)
		);

		$this->add_control(
			'amount',
			array(
				'label'   => esc_html__( 'Amount', 'store-kit' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'step'    => 1,
				'default' => 50,
			)
		);

		$this->add_control(
			'hide_empty',
			array(
				'label'        => esc_html__( 'Hide when the cart is empty', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'show_bar',
			array(
				'label'        => esc_html__( 'Progress bar', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_messages',
			array(
				'label' => esc_html__( 'Messages', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'messages_help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Use {remaining} for the amount still needed and {threshold} for the minimum.', 'store-kit' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->add_control(
			'msg_empty',
			array(
				'label'       => esc_html__( 'Empty cart', 'store-kit' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => esc_html__( 'Free shipping on orders over {threshold}.', 'store-kit' ),
			)
		);

		$this->add_control(
			'msg_progress',
			array(
				'label'       => esc_html__( 'Almost there', 'store-kit' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => esc_html__( 'Add {remaining} more for free shipping.', 'store-kit' ),
			)
		);

		$this->add_control(
			'msg_done',
			array(
				'label'       => esc_html__( 'Free shipping reached', 'store-kit' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => esc_html__( 'Nice! Your order ships free.', 'store-kit' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Bar', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'message_typography',
				'selector' => '{{WRAPPER}} .sk-ship__message',
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => esc_html__( 'Text', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-ship' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'background',
			array(
				'label'     => esc_html__( 'Background', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-ship' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'track_color',
			array(
				'label'     => esc_html__( 'Track', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-ship__track' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'fill_color',
			array(
				'label'     => esc_html__( 'Fill', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-ship' => '--sk-ship-fill: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'done_color',
			array(
				'label'     => esc_html__( 'Fill when reached', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-ship' => '--sk-ship-done: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'bar_height',
			array(
				'label'      => esc_html__( 'Bar height', 'store-kit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 2,
						'max' => 24,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sk-ship__track' => 'height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'padding',
			array(
				'label'      => esc_html__( 'Padding', 'store-kit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array( '{{WRAPPER}} .sk-ship' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'radius',
			array(
				'label'      => esc_html__( 'Border radius', 'store-kit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .sk-ship' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => esc_html__( 'Text alignment', 'store-kit' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => esc_html__( 'Left', 'store-kit' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => esc_html__( 'Center', 'store-kit' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => esc_html__( 'Right', 'store-kit' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .sk-ship__message' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}

		$s         = $this->get_settings_for_display();
		$threshold = Store_Kit_Shipping_Bar::threshold( $s['mode'], $s['amount'] );
		$amount    = Store_Kit_Shipping_Bar::cart_amount( $threshold['ignore_discounts'] );
		$items     = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;

		// In the editor, show the bar part-way so it can be styled.
		$editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode();
		if ( $editor && ! $items ) {
			$amount = round( $threshold['amount'] * 0.6, wc_get_price_decimals() );
			$items  = 1;
		}

		$default = array(
			'empty'    => __( 'Free shipping on orders over {threshold}.', 'store-kit' ),
			'progress' => __( 'Add {remaining} more for free shipping.', 'store-kit' ),
			'done'     => __( 'Nice! Your order ships free.', 'store-kit' ),
		);

		echo Store_Kit_Shipping_Bar::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside render().
			array(
				'threshold'        => $threshold['amount'],
				'ignore_discounts' => $threshold['ignore_discounts'],
				'amount'           => $amount,
				'items'            => $items,
				'messages'         => array(
					'empty'    => '' !== $s['msg_empty'] ? $s['msg_empty'] : $default['empty'],
					'progress' => '' !== $s['msg_progress'] ? $s['msg_progress'] : $default['progress'],
					'done'     => '' !== $s['msg_done'] ? $s['msg_done'] : $default['done'],
				),
				'hide_empty'       => 'yes' === $s['hide_empty'] && ! $editor,
				'show_bar'         => 'yes' === $s['show_bar'],
			)
		);
	}
}
