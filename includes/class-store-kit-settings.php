<?php
/**
 * Settings screen: switch each widget on or off.
 *
 * A switched-off widget is not loaded at all: no PHP class, no CSS, no JS.
 *
 * @package StoreKit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings page under Settings > Store Kit.
 */
class Store_Kit_Settings {

	const OPTION = 'store_kit_settings';
	const PAGE   = 'store-kit';

	/**
	 * Hooks the settings screen.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Ids of the widgets that are switched on. All of them by default.
	 *
	 * @return string[]
	 */
	public static function enabled_widgets() {
		$settings = get_option( self::OPTION, null );
		if ( ! is_array( $settings ) || ! isset( $settings['widgets'] ) || ! is_array( $settings['widgets'] ) ) {
			return array_keys( Store_Kit_Widgets::all() );
		}
		return array_values( array_intersect( $settings['widgets'], array_keys( Store_Kit_Widgets::all() ) ) );
	}

	/**
	 * Adds the page under Settings.
	 */
	public static function menu() {
		add_options_page(
			__( 'Store Kit for Elementor', 'store-kit' ),
			__( 'Store Kit', 'store-kit' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Registers the option with its sanitizer.
	 */
	public static function register() {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array( 'widgets' => array_keys( Store_Kit_Widgets::all() ) ),
			)
		);
	}

	/**
	 * Keeps only known widget ids.
	 *
	 * @param mixed $input Raw form input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$widgets = array();
		if ( is_array( $input ) && isset( $input['widgets'] ) && is_array( $input['widgets'] ) ) {
			$known   = array_keys( Store_Kit_Widgets::all() );
			$widgets = array_values( array_intersect( array_map( 'sanitize_key', $input['widgets'] ), $known ) );
		}
		return array( 'widgets' => $widgets );
	}

	/**
	 * Prints the settings page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$enabled = self::enabled_widgets();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Store Kit for Elementor', 'store-kit' ); ?></h1>
			<p><?php esc_html_e( 'Switch off the widgets you don\'t use. A switched-off widget loads no code at all, so your pages stay fast.', 'store-kit' ); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[widgets][]" value="">
				<table class="widefat striped" style="max-width:820px">
					<thead>
						<tr>
							<th scope="col" style="width:40px"><span class="screen-reader-text"><?php esc_html_e( 'Active', 'store-kit' ); ?></span></th>
							<th scope="col"><?php esc_html_e( 'Widget', 'store-kit' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Needs', 'store-kit' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php
					foreach ( Store_Kit_Widgets::all() as $id => $widget ) :
						$field   = 'store-kit-widget-' . $id;
						$missing = Store_Kit_Widgets::missing( $id );
						?>
						<tr>
							<td>
								<input type="checkbox" id="<?php echo esc_attr( $field ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[widgets][]" value="<?php echo esc_attr( $id ); ?>" <?php checked( in_array( $id, $enabled, true ) ); ?>>
							</td>
							<td>
								<label for="<?php echo esc_attr( $field ); ?>"><strong><?php echo esc_html( $widget['label'] ); ?></strong></label>
								<p class="description"><?php echo esc_html( $widget['description'] ); ?></p>
							</td>
							<td>
								<?php
								$names = array_map( array( 'Store_Kit_Widgets', 'requirement_label' ), $widget['requires'] );
								echo esc_html( $names ? implode( ', ', $names ) : __( 'Elementor only', 'store-kit' ) );
								if ( $missing ) {
									echo '<br><span style="color:#b32d2e">' . esc_html__( 'Not active, so this widget is hidden.', 'store-kit' ) . '</span>';
								}
								?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
