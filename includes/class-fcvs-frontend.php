<?php
/**
 * Storefront: cart pricing, tier table, free-shipping bar.
 *
 * @package FormChime_Volume_Shipping
 */

defined( 'ABSPATH' ) || exit;

class FCVS_Frontend {

	public static function init() {
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'apply_discounts' ), 20 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'tier_table' ), 25 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'product_bar' ), 26 );
		add_action( 'woocommerce_before_cart', array( __CLASS__, 'cart_bar' ) );
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'fragments' ) );
		add_shortcode( 'formchime_shipping_bar', array( __CLASS__, 'bar_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		// HPOS compatibility declaration.
		add_action( 'before_woocommerce_init', function () {
			if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', plugin_basename( FCVS_PLUGIN_FILE ), true );
			}
		} );
	}

	public static function assets() {
		wp_enqueue_style( 'fcvs', plugins_url( 'assets/fcvs.css', dirname( __FILE__ ) ), array(), FCVS_VERSION );
		wp_enqueue_script( 'fcvs', plugins_url( 'assets/fcvs.js', dirname( __FILE__ ) ), array( 'jquery' ), FCVS_VERSION, true );
	}

	/** Cart lines in logic shape; parent product id groups variations. */
	private static function cart_lines( $cart ) {
		$lines = array();
		foreach ( $cart->get_cart() as $key => $item ) {
			$lines[] = array(
				'key'        => $key,
				'product_id' => (int) $item['product_id'],
				'quantity'   => (int) $item['quantity'],
			);
		}
		return $lines;
	}

	/**
	 * Apply the tier price. Catalog price is re-read fresh from the
	 * product object so recalculation never compounds. Only the price
	 * changes — the variation the shopper chose is untouched. Coupon
	 * codes are never blocked; WooCommerce applies them on top.
	 */
	public static function apply_discounts( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		$settings = fcvs_settings();
		if ( empty( $settings['enabled'] ) || ! $settings['tiers'] ) {
			return;
		}
		$lines = self::cart_lines( $cart );
		foreach ( $cart->get_cart() as $key => $item ) {
			$line = null;
			foreach ( $lines as $l ) {
				if ( $l['key'] === $key ) {
					$line = $l;
					break;
				}
			}
			$percent = FCVS_Logic::percent_for_line( $line, $lines, $settings['tiers'] );
			if ( $percent <= 0 ) {
				continue;
			}
			$fresh = wc_get_product( $item['variation_id'] ? $item['variation_id'] : $item['product_id'] );
			if ( ! $fresh ) {
				continue;
			}
			$base = (float) $fresh->get_price();
			if ( $base <= 0 ) {
				continue;
			}
			$item['data']->set_price( FCVS_Logic::discounted_price( $base, $percent ) );
		}
	}

	public static function tier_table() {
		global $product;
		$settings = fcvs_settings();
		if ( empty( $settings['enabled'] ) || ! $product || ! $settings['tiers'] ) {
			return;
		}
		echo '<table class="fcvs-tier-table"><tbody>';
		foreach ( $settings['tiers'] as $tier ) {
			printf(
				'<tr><td>%s</td><td>%s</td></tr>',
				esc_html( sprintf(
					/* translators: %d: quantity */
					_n( 'Buy %d', 'Buy %d', $tier['qty'], 'formchime-volume-discounts-shipping-progress' ),
					$tier['qty']
				) ),
				esc_html( sprintf(
					/* translators: %s: percent */
					__( 'Save %s%%', 'formchime-volume-discounts-shipping-progress' ),
					rtrim( rtrim( number_format( $tier['percent'], 2 ), '0' ), '.' )
				) )
			);
		}
		echo '</tbody></table>';
	}

	private static function bar_html( $placement ) {
		$settings = fcvs_settings();
		if ( empty( $settings['bar_enabled'] ) ) {
			return '';
		}
		$total    = ( WC()->cart ) ? (float) WC()->cart->get_subtotal() : 0.0;
		$progress = FCVS_Logic::bar_progress( $total, $settings );
		if ( ! $progress ) {
			return '';
		}
		$amount  = wc_price( $progress['remaining'] );
		$message = str_replace( '{amount}', wp_strip_all_tags( $amount ), $progress['message'] );
		$color   = preg_match( '/^#[0-9a-fA-F]{6}$/', $settings['bar_color'] ) ? $settings['bar_color'] : '#008060';
		return sprintf(
			'<div class="fcvs-bar fcvs-bar-%s" role="status"><p class="fcvs-bar-message">%s</p>'
			. '<div class="fcvs-bar-track"><div class="fcvs-bar-fill" style="width:%s%%;background:%s"></div></div></div>',
			esc_attr( $placement ),
			esc_html( $message ),
			esc_attr( number_format( $progress['percent'], 1 ) ),
			esc_attr( $color )
		);
	}

	public static function product_bar() {
		$settings = fcvs_settings();
		if ( ! empty( $settings['bar_on_product'] ) ) {
			echo self::bar_html( 'product' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in bar_html.
		}
	}

	public static function cart_bar() {
		$settings = fcvs_settings();
		if ( ! empty( $settings['bar_in_cart'] ) ) {
			echo self::bar_html( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in bar_html.
		}
	}

	public static function bar_shortcode() {
		return self::bar_html( 'shortcode' );
	}

	/** Refresh bars after AJAX add-to-cart. */
	public static function fragments( $fragments ) {
		$fragments['div.fcvs-bar-product'] = self::bar_html( 'product' );
		$fragments['div.fcvs-bar-cart']    = self::bar_html( 'cart' );
		return $fragments;
	}
}
