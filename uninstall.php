<?php
/**
 * Removes the plugin's settings when it is deleted.
 *
 * @package StoreKit
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'store_kit_settings' );
