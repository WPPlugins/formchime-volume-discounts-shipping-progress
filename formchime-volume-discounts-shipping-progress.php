<?php
/**
 * Plugin Name: FormChime Volume Discounts and Shipping Progress
 * Plugin URI: https://formchime.com/
 * Description: Quantity discount for WooCommerce with a product-page tier table, plus a free-shipping progress bar for product and cart pages.
 * Version: 1.0.1
 * Author: FormChime
 * Author URI: https://profiles.wordpress.org/formchime/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: formchime-volume-discounts-shipping-progress
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 7.0
 * WC tested up to: 9.5
 *
 * @package FormChime_Volume_Shipping
 */

defined( 'ABSPATH' ) || exit;

define( 'FCVS_VERSION', '1.0.1' );
define( 'FCVS_OPTION', 'fcvs_settings' );
define( 'FCVS_PLUGIN_FILE', __FILE__ );

require_once plugin_dir_path( __FILE__ ) . 'includes/class-fcvs-logic.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-fcvs-admin.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-fcvs-frontend.php';

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-warning"><p>'
				. esc_html__( 'FormChime Volume Discounts and Shipping Progress needs WooCommerce active to run.', 'formchime-volume-discounts-shipping-progress' )
				. '</p></div>';
		} );
		return;
	}
	FCVS_Admin::init();
	FCVS_Frontend::init();
} );

register_activation_hook( __FILE__, function () {
	if ( false === get_option( FCVS_OPTION ) ) {
		add_option( FCVS_OPTION, FCVS_Logic::defaults() );
	}
} );

/** Current settings, normalized to the settings this plugin supports. */
function fcvs_settings() {
	return FCVS_Logic::normalize( get_option( FCVS_OPTION, array() ) );
}
