<?php
/**
 * ACF Repeater Grid: the Elementor widget.
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * ACF repeater widget.
 */
class Store_Kit_Acf_Repeater_Widget extends Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'store-kit-acf-repeater';
	}

	/**
	 * Name in the panel.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'ACF Repeater Grid', 'store-kit' );
	}

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-gallery-grid store-kit-icon';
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
		return array( 'acf', 'repeater', 'custom fields', 'faq', 'accordion', 'team', 'services', 'grid' );
	}

	/**
	 * Styles, loaded only where the widget is used.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'store-kit-acf-repeater' );
	}

	/**
	 * Field values can change per post, so Elementor must not cache it.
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
			'section_field',
			array(
				'label' => esc_html__( 'Repeater field', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'field',
			array(
				'label'       => esc_html__( 'Field name', 'store-kit' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'team_members',
				'description' => esc_html__( 'The repeater\'s field name from ACF (not the label).', 'store-kit' ),
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => esc_html__( 'Read from', 'store-kit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'current',
				'options' => array(
					'current' => esc_html__( 'This page or post', 'store-kit' ),
					'post'    => esc_html__( 'Another page or post', 'store-kit' ),
					'option'  => esc_html__( 'ACF options page', 'store-kit' ),
				),
			)
		);

		$this->add_control(
			'post_id',
			array(
				'label'     => esc_html__( 'Page or post ID', 'store-kit' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'condition' => array( 'source' => 'post' ),
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'     => esc_html__( 'Layout', 'store-kit' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cards',
				'separator' => 'before',
				'options'   => array(
					'cards'     => esc_html__( 'Cards', 'store-kit' ),
					'accordion' => esc_html__( 'Accordion (FAQ)', 'store-kit' ),
				),
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'       => esc_html__( 'Show at most', 'store-kit' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 0,
				'description' => esc_html__( '0 shows every row.', 'store-kit' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_keys',
			array(
				'label' => esc_html__( 'Sub-fields', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'keys_help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Enter the names of the sub-fields inside the repeater. Leave one empty to skip it.', 'store-kit' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->add_control(
			'key_title',
			array(
				'label'   => esc_html__( 'Title (or question)', 'store-kit' ),
				'type'    => Controls_Manager::TEXT,
				'default' => 'title',
			)
		);

		$this->add_control(
			'key_text',
			array(
				'label'   => esc_html__( 'Text (or answer)', 'store-kit' ),
				'type'    => Controls_Manager::TEXT,
				'default' => 'text',
			)
		);

		$this->add_control(
			'key_image',
			array(
				'label'     => esc_html__( 'Image', 'store-kit' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => 'image',
				'condition' => array( 'layout' => 'cards' ),
			)
		);

		$this->add_control(
			'key_link',
			array(
				'label'     => esc_html__( 'Link', 'store-kit' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => 'link',
				'condition' => array( 'layout' => 'cards' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_display',
			array(
				'label' => esc_html__( 'Display', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => esc_html__( 'Columns', 'store-kit' ),
				'type'           => Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'condition'      => array( 'layout' => 'cards' ),
				'selectors'      => array( '{{WRAPPER}} .sk-acf--cards' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ),
			)
		);

		$this->add_control(
			'heading_tag',
			array(
				'label'     => esc_html__( 'Title tag', 'store-kit' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h3',
				'options'   => array(
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'h5' => 'H5',
					'p'  => 'p',
				),
				'condition' => array( 'layout' => 'cards' ),
			)
		);

		$this->add_control(
			'image_size',
			array(
				'label'     => esc_html__( 'Image size', 'store-kit' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'medium_large',
				'options'   => array(
					'thumbnail'    => esc_html__( 'Thumbnail', 'store-kit' ),
					'medium'       => esc_html__( 'Medium', 'store-kit' ),
					'medium_large' => esc_html__( 'Medium large', 'store-kit' ),
					'large'        => esc_html__( 'Large', 'store-kit' ),
				),
				'condition' => array( 'layout' => 'cards' ),
			)
		);

		$this->add_control(
			'link_text',
			array(
				'label'     => esc_html__( 'Link text', 'store-kit' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Learn more', 'store-kit' ),
				'condition' => array( 'layout' => 'cards' ),
			)
		);

		$this->add_control(
			'open_first',
			array(
				'label'        => esc_html__( 'Open the first item', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'layout' => 'accordion' ),
			)
		);

		$this->add_control(
			'schema',
			array(
				'label'        => esc_html__( 'FAQ schema for Google', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Adds FAQPage structured data. Turn it off if your SEO plugin already adds FAQ schema to this page.', 'store-kit' ),
				'condition'    => array( 'layout' => 'accordion' ),
			)
		);

		$this->end_controls_section();

		// Style.
		$this->start_controls_section(
			'section_style_item',
			array(
				'label' => esc_html__( 'Items', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => esc_html__( 'Gap', 'store-kit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .sk-acf' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'item_background',
			array(
				'label'     => esc_html__( 'Background', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-acf__card, {{WRAPPER}} .sk-acf__item' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'item_border',
				'selector' => '{{WRAPPER}} .sk-acf__card, {{WRAPPER}} .sk-acf__item',
			)
		);

		$this->add_responsive_control(
			'item_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'store-kit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .sk-acf__card, {{WRAPPER}} .sk-acf__item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'title_typography',
				'label'     => esc_html__( 'Title', 'store-kit' ),
				'selector'  => '{{WRAPPER}} .sk-acf__title, {{WRAPPER}} .sk-acf__question',
				'separator' => 'before',
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => esc_html__( 'Title color', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-acf__title, {{WRAPPER}} .sk-acf__question' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_typography',
				'label'    => esc_html__( 'Text', 'store-kit' ),
				'selector' => '{{WRAPPER}} .sk-acf__text, {{WRAPPER}} .sk-acf__answer',
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => esc_html__( 'Text color', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-acf__text, {{WRAPPER}} .sk-acf__answer' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'link_color',
			array(
				'label'     => esc_html__( 'Link and icon color', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-acf' => '--sk-accent: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$rows = Store_Kit_Acf_Repeater::rows( $s['field'], $s['source'], $s['post_id'] );

		$limit = absint( $s['limit'] );
		if ( $limit ) {
			$rows = array_slice( $rows, 0, $limit );
		}

		if ( ! $rows ) {
			$editor = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode();
			if ( $editor ) {
				echo '<div class="sk-notice">' . esc_html__( 'ACF Repeater Grid: enter the repeater\'s field name. Nothing shows until that field has rows on the chosen page.', 'store-kit' ) . '</div>';
			}
			return;
		}

		echo Store_Kit_Acf_Repeater::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside render().
			$rows,
			array(
				'layout'      => $s['layout'],
				'keys'        => array(
					'title' => Store_Kit_Acf_Repeater::clean_key( $s['key_title'] ),
					'text'  => Store_Kit_Acf_Repeater::clean_key( $s['key_text'] ),
					'image' => Store_Kit_Acf_Repeater::clean_key( $s['key_image'] ),
					'link'  => Store_Kit_Acf_Repeater::clean_key( $s['key_link'] ),
				),
				'heading_tag' => $s['heading_tag'],
				'image_size'  => $s['image_size'],
				'link_text'   => '' !== $s['link_text'] ? $s['link_text'] : __( 'Learn more', 'store-kit' ),
				'open_first'  => 'yes' === $s['open_first'],
				'schema'      => 'yes' === $s['schema'],
			)
		);
	}
}
