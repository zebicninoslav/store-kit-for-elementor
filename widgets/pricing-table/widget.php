<?php
/**
 * Pricing Table: plans with a monthly / yearly switch.
 *
 * Both prices are in the HTML; the switch only flips one attribute on the
 * wrapper, so the table works and stays readable even before JS loads.
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Widget_Base;

/**
 * Pricing table widget.
 */
class Store_Kit_Pricing_Table_Widget extends Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'store-kit-pricing-table';
	}

	/**
	 * Name in the panel.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Pricing Table', 'store-kit' );
	}

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-price-table store-kit-icon';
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
		return array( 'pricing', 'price table', 'plans', 'monthly', 'yearly', 'subscription', 'packages' );
	}

	/**
	 * Scripts, loaded only where the widget is used.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'store-kit-pricing-table' );
	}

	/**
	 * Styles, loaded only where the widget is used.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'store-kit-pricing-table' );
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
	 * Default plans for a new widget.
	 *
	 * @return array
	 */
	private function default_plans() {
		return array(
			array(
				'name'          => esc_html__( 'Starter', 'store-kit' ),
				'description'   => esc_html__( 'For a small business site.', 'store-kit' ),
				'price_monthly' => '29',
				'price_yearly'  => '290',
				'features'      => "Weekly updates\nDaily backups\nUptime monitoring\n-Priority support",
				'button_text'   => esc_html__( 'Get started', 'store-kit' ),
				'featured'      => '',
			),
			array(
				'name'          => esc_html__( 'Business', 'store-kit' ),
				'description'   => esc_html__( 'For sites that bring in leads.', 'store-kit' ),
				'price_monthly' => '59',
				'price_yearly'  => '590',
				'features'      => "Everything in Starter\nSpeed optimisation\n1 hour of changes a month\nPriority support",
				'button_text'   => esc_html__( 'Get started', 'store-kit' ),
				'featured'      => 'yes',
				'badge'         => esc_html__( 'Most popular', 'store-kit' ),
			),
			array(
				'name'          => esc_html__( 'Store', 'store-kit' ),
				'description'   => esc_html__( 'For WooCommerce shops.', 'store-kit' ),
				'price_monthly' => '99',
				'price_yearly'  => '990',
				'features'      => "Everything in Business\nCheckout and payment checks\n3 hours of changes a month\nMonthly sales report",
				'button_text'   => esc_html__( 'Get started', 'store-kit' ),
				'featured'      => '',
			),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_plans',
			array(
				'label' => esc_html__( 'Plans', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'name',
			array(
				'label'   => esc_html__( 'Name', 'store-kit' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Plan', 'store-kit' ),
			)
		);

		$repeater->add_control(
			'description',
			array(
				'label' => esc_html__( 'Short description', 'store-kit' ),
				'type'  => Controls_Manager::TEXT,
			)
		);

		$repeater->add_control(
			'price_monthly',
			array(
				'label'   => esc_html__( 'Monthly price', 'store-kit' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '19',
			)
		);

		$repeater->add_control(
			'price_yearly',
			array(
				'label'       => esc_html__( 'Yearly price', 'store-kit' ),
				'type'        => Controls_Manager::TEXT,
				'description' => esc_html__( 'Leave empty to show the monthly price for both.', 'store-kit' ),
			)
		);

		$repeater->add_control(
			'features',
			array(
				'label'       => esc_html__( 'Features', 'store-kit' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 6,
				'description' => esc_html__( 'One per line. Start a line with "-" to show it as not included.', 'store-kit' ),
			)
		);

		$repeater->add_control(
			'button_text',
			array(
				'label'   => esc_html__( 'Button text', 'store-kit' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Choose plan', 'store-kit' ),
			)
		);

		$repeater->add_control(
			'button_link',
			array(
				'label'       => esc_html__( 'Button link', 'store-kit' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
			)
		);

		$repeater->add_control(
			'featured',
			array(
				'label'        => esc_html__( 'Highlight this plan', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$repeater->add_control(
			'badge',
			array(
				'label'     => esc_html__( 'Badge', 'store-kit' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Most popular', 'store-kit' ),
				'condition' => array( 'featured' => 'yes' ),
			)
		);

		$this->add_control(
			'plans',
			array(
				'label'       => esc_html__( 'Plans', 'store-kit' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => $this->default_plans(),
				'title_field' => '{{{ name }}}',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_billing',
			array(
				'label' => esc_html__( 'Billing', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'currency',
			array(
				'label'   => esc_html__( 'Currency symbol', 'store-kit' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '€',
			)
		);

		$this->add_control(
			'currency_after',
			array(
				'label'        => esc_html__( 'Symbol after the price', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'show_switch',
			array(
				'label'        => esc_html__( 'Monthly / yearly switch', 'store-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'default_billing',
			array(
				'label'   => esc_html__( 'Show first', 'store-kit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'monthly',
				'options' => array(
					'monthly' => esc_html__( 'Monthly', 'store-kit' ),
					'yearly'  => esc_html__( 'Yearly', 'store-kit' ),
				),
			)
		);

		$this->add_control(
			'label_monthly',
			array(
				'label'     => esc_html__( 'Monthly label', 'store-kit' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Monthly', 'store-kit' ),
				'condition' => array( 'show_switch' => 'yes' ),
			)
		);

		$this->add_control(
			'label_yearly',
			array(
				'label'     => esc_html__( 'Yearly label', 'store-kit' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( 'Yearly', 'store-kit' ),
				'condition' => array( 'show_switch' => 'yes' ),
			)
		);

		$this->add_control(
			'save_badge',
			array(
				'label'     => esc_html__( 'Yearly badge', 'store-kit' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => esc_html__( '2 months free', 'store-kit' ),
				'condition' => array( 'show_switch' => 'yes' ),
			)
		);

		$this->add_control(
			'period_monthly',
			array(
				'label'   => esc_html__( 'Per month', 'store-kit' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( '/ month', 'store-kit' ),
			)
		);

		$this->add_control(
			'period_yearly',
			array(
				'label'   => esc_html__( 'Per year', 'store-kit' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( '/ year', 'store-kit' ),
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
				'separator'      => 'before',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
				'selectors'      => array( '{{WRAPPER}} .sk-pricing__plans' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ),
			)
		);

		$this->end_controls_section();

		// Style: cards.
		$this->start_controls_section(
			'section_style_card',
			array(
				'label' => esc_html__( 'Cards', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'accent',
			array(
				'label'     => esc_html__( 'Accent color', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-pricing' => '--sk-accent: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'card_background',
			array(
				'label'     => esc_html__( 'Background', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-plan' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .sk-plan',
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'store-kit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .sk-plan' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => esc_html__( 'Padding', 'store-kit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'rem' ),
				'selectors'  => array( '{{WRAPPER}} .sk-plan' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .sk-plan',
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
				'name'     => 'name_typography',
				'label'    => esc_html__( 'Plan name', 'store-kit' ),
				'selector' => '{{WRAPPER}} .sk-plan__name',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'price_typography',
				'label'    => esc_html__( 'Price', 'store-kit' ),
				'selector' => '{{WRAPPER}} .sk-plan__amount',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'feature_typography',
				'label'    => esc_html__( 'Features', 'store-kit' ),
				'selector' => '{{WRAPPER}} .sk-plan__features',
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => esc_html__( 'Text color', 'store-kit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .sk-plan' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();

		// Style: buttons.
		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => esc_html__( 'Buttons', 'store-kit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .sk-plan__button',
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'store-kit' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .sk-plan__button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Price with the currency symbol.
	 *
	 * @param string $amount Price as entered.
	 * @param array  $s      Settings.
	 * @return string Escaped HTML.
	 */
	private function price_html( $amount, array $s ) {
		$symbol = '<span class="sk-plan__currency">' . esc_html( $s['currency'] ) . '</span>';
		$number = '<span class="sk-plan__number">' . esc_html( $amount ) . '</span>';
		return 'yes' === $s['currency_after'] ? $number . $symbol : $symbol . $number;
	}

	/**
	 * Feature lines: [ text, included ].
	 *
	 * @param string $text Textarea value.
	 * @return array[]
	 */
	public static function features( $text ) {
		$lines = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$included = true;
			if ( '-' === substr( $line, 0, 1 ) ) {
				$included = false;
				$line     = trim( substr( $line, 1 ) );
			}
			if ( '' !== $line ) {
				$lines[] = array( $line, $included );
			}
		}
		return $lines;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$plans = is_array( $s['plans'] ) ? $s['plans'] : array();
		if ( ! $plans ) {
			return;
		}

		$billing = 'yearly' === $s['default_billing'] ? 'yearly' : 'monthly';
		$switch  = 'yes' === $s['show_switch'];
		$label   = 'sk-pricing-' . $this->get_id();
		?>
		<div class="sk-pricing" data-store-kit="pricing-table" data-billing="<?php echo esc_attr( $billing ); ?>">
			<?php if ( $switch ) : ?>
				<div class="sk-pricing__switch">
					<span class="sk-pricing__option" data-for="monthly" id="<?php echo esc_attr( $label ); ?>-m"><?php echo esc_html( $s['label_monthly'] ); ?></span>
					<button type="button" class="sk-pricing__toggle" role="switch" aria-checked="<?php echo 'yearly' === $billing ? 'true' : 'false'; ?>" aria-labelledby="<?php echo esc_attr( $label ); ?>-y">
						<span class="sk-pricing__knob" aria-hidden="true"></span>
					</button>
					<span class="sk-pricing__option" data-for="yearly" id="<?php echo esc_attr( $label ); ?>-y">
						<?php echo esc_html( $s['label_yearly'] ); ?>
						<?php if ( '' !== $s['save_badge'] ) : ?>
							<span class="sk-pricing__save"><?php echo esc_html( $s['save_badge'] ); ?></span>
						<?php endif; ?>
					</span>
				</div>
			<?php endif; ?>

			<ul class="sk-pricing__plans">
				<?php
				foreach ( $plans as $plan ) :
					$monthly  = isset( $plan['price_monthly'] ) ? trim( (string) $plan['price_monthly'] ) : '';
					$yearly   = isset( $plan['price_yearly'] ) && '' !== trim( (string) $plan['price_yearly'] ) ? trim( (string) $plan['price_yearly'] ) : '';
					$featured = isset( $plan['featured'] ) && 'yes' === $plan['featured'];
					$link     = isset( $plan['button_link'] ) && is_array( $plan['button_link'] ) ? $plan['button_link'] : array();
					$url      = ! empty( $link['url'] ) ? $link['url'] : '#';
					$rel      = array();
					if ( ! empty( $link['is_external'] ) ) {
						$rel[] = 'noopener';
					}
					if ( ! empty( $link['nofollow'] ) ) {
						$rel[] = 'nofollow';
					}
					?>
					<li class="sk-plan<?php echo $featured ? ' sk-plan--featured' : ''; ?>">
						<?php if ( $featured && ! empty( $plan['badge'] ) ) : ?>
							<span class="sk-plan__badge"><?php echo esc_html( $plan['badge'] ); ?></span>
						<?php endif; ?>

						<h3 class="sk-plan__name"><?php echo esc_html( isset( $plan['name'] ) ? $plan['name'] : '' ); ?></h3>
						<?php if ( ! empty( $plan['description'] ) ) : ?>
							<p class="sk-plan__description"><?php echo esc_html( $plan['description'] ); ?></p>
						<?php endif; ?>

						<p class="sk-plan__price">
							<span class="sk-plan__amount sk-plan__amount--monthly">
								<?php echo $this->price_html( $monthly, $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in price_html(). ?>
								<span class="sk-plan__period"><?php echo esc_html( $s['period_monthly'] ); ?></span>
							</span>
							<span class="sk-plan__amount sk-plan__amount--yearly">
								<?php
								if ( '' !== $yearly ) {
									echo $this->price_html( $yearly, $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in price_html().
									echo '<span class="sk-plan__period">' . esc_html( $s['period_yearly'] ) . '</span>';
								} else {
									echo $this->price_html( $monthly, $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in price_html().
									echo '<span class="sk-plan__period">' . esc_html( $s['period_monthly'] ) . '</span>';
								}
								?>
							</span>
						</p>

						<?php $features = self::features( isset( $plan['features'] ) ? $plan['features'] : '' ); ?>
						<?php if ( $features ) : ?>
							<ul class="sk-plan__features">
								<?php foreach ( $features as $feature ) : ?>
									<li class="sk-plan__feature<?php echo $feature[1] ? '' : ' is-missing'; ?>">
										<span class="sk-plan__mark" aria-hidden="true"></span>
										<?php if ( ! $feature[1] ) : ?>
											<span class="screen-reader-text"><?php esc_html_e( 'Not included:', 'store-kit' ); ?></span>
										<?php endif; ?>
										<?php echo esc_html( $feature[0] ); ?>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>

						<?php if ( ! empty( $plan['button_text'] ) ) : ?>
							<a class="sk-plan__button" href="<?php echo esc_url( $url ); ?>"<?php echo ! empty( $link['is_external'] ) ? ' target="_blank"' : ''; ?><?php echo $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : ''; ?>>
								<?php echo esc_html( $plan['button_text'] ); ?>
							</a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}
