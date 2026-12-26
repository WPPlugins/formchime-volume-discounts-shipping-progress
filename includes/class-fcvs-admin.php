<?php
/**
 * Admin settings page (WooCommerce > Volume & Shipping Progress).
 *
 * Every field on this page works in this plugin. A separate Pro
 * plugin is described once, in an optional upgrade card at the
 * bottom of this page; nothing here is disabled or locked. The
 * card and the "Upgrade to Pro" plugin link are hidden when the
 * Pro plugin is active.
 *
 * @package FormChime_Volume_Shipping
 */

defined( 'ABSPATH' ) || exit;

class FCVS_Admin {

	const PRO_CHECKOUT_URL = 'https://checkout.freemius.com/plugin/49000/plan/86536/';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( FCVS_PLUGIN_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Volume & Shipping Progress', 'formchime-volume-discounts-shipping-progress' ),
			__( 'Volume & Shipping Progress', 'formchime-volume-discounts-shipping-progress' ),
			'manage_woocommerce',
			'fcvs-settings',
			array( __CLASS__, 'page' )
		);
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=fcvs-settings' ) ) . '">'
			. esc_html__( 'Settings', 'formchime-volume-discounts-shipping-progress' ) . '</a>' );
		if ( ! defined( 'FCVSP_VERSION' ) ) {
			$links[] = '<a href="' . esc_url( self::PRO_CHECKOUT_URL ) . '" target="_blank" rel="noopener noreferrer">'
				. esc_html__( 'Upgrade to Pro', 'formchime-volume-discounts-shipping-progress' ) . '</a>';
		}
		return $links;
	}

	public static function register() {
		register_setting( 'fcvs', FCVS_OPTION, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = FCVS_Logic::defaults();
		foreach ( array( 'enabled', 'bar_enabled', 'bar_on_product', 'bar_in_cart' ) as $flag ) {
			$out[ $flag ] = empty( $input[ $flag ] ) ? 0 : 1;
		}
		$color = isset( $input['bar_color'] ) ? sanitize_text_field( wp_unslash( $input['bar_color'] ) ) : '';
		$out['bar_color'] = preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ? $color : '#008060';

		$tiers = array();
		foreach ( (array) ( $input['tiers'] ?? array() ) as $tier ) {
			$tiers[] = array(
				'qty'     => isset( $tier['qty'] ) ? (int) $tier['qty'] : 0,
				'percent' => isset( $tier['percent'] ) ? (float) $tier['percent'] : 0,
			);
		}
		$out['tiers'] = FCVS_Logic::clean_tiers( $tiers );

		$goals = array();
		foreach ( (array) ( $input['goals'] ?? array() ) as $goal ) {
			$goals[] = array(
				'threshold' => isset( $goal['threshold'] ) ? (float) $goal['threshold'] : 0,
				'label'     => isset( $goal['label'] ) ? sanitize_text_field( wp_unslash( $goal['label'] ) ) : '',
				'before'    => isset( $goal['before'] ) ? sanitize_text_field( wp_unslash( $goal['before'] ) ) : '',
				'after'     => isset( $goal['after'] ) ? sanitize_text_field( wp_unslash( $goal['after'] ) ) : '',
			);
		}
		$out['goals'] = FCVS_Logic::clean_goals( $goals );
		return $out;
	}

	public static function page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$raw   = FCVS_Logic::normalize( get_option( FCVS_OPTION, array() ) );
		$tiers = array_pad( $raw['tiers'], 1, array( 'qty' => '', 'percent' => '' ) );
		$goals = array_pad( $raw['goals'], 1, array( 'threshold' => '', 'label' => '', 'before' => '', 'after' => '' ) );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'FormChime Volume Discounts and Shipping Progress', 'formchime-volume-discounts-shipping-progress' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'fcvs' ); ?>
				<h2><?php esc_html_e( 'Volume discount', 'formchime-volume-discounts-shipping-progress' ); ?></h2>
				<p><label><input type="checkbox" name="<?php echo esc_attr( FCVS_OPTION ); ?>[enabled]" value="1" <?php checked( $raw['enabled'] ); ?>>
					<?php esc_html_e( 'Enable volume discount', 'formchime-volume-discounts-shipping-progress' ); ?></label></p>
				<table class="widefat striped" style="max-width:900px"><thead><tr>
					<th><?php esc_html_e( 'Buy quantity', 'formchime-volume-discounts-shipping-progress' ); ?></th>
					<th><?php esc_html_e( 'Save %', 'formchime-volume-discounts-shipping-progress' ); ?></th>
				</tr></thead><tbody>
				<?php foreach ( $tiers as $i => $tier ) : ?>
					<tr>
						<td><input type="number" min="2" name="<?php echo esc_attr( FCVS_OPTION ); ?>[tiers][<?php echo esc_attr( $i ); ?>][qty]" value="<?php echo esc_attr( $tier['qty'] ); ?>"></td>
						<td><input type="number" min="0" max="90" step="0.1" name="<?php echo esc_attr( FCVS_OPTION ); ?>[tiers][<?php echo esc_attr( $i ); ?>][percent]" value="<?php echo esc_attr( $tier['percent'] ); ?>"></td>
					</tr>
				<?php endforeach; ?>
				</tbody></table>
				<p class="description"><?php esc_html_e( 'Example: buy quantity 2, save 10% — shoppers who add 2 or more of the same product get 10% off that product in the cart, and the product page shows the offer. Variations of the same product count together. The variation your shopper chose never changes — only its price. Coupon codes still work on top.', 'formchime-volume-discounts-shipping-progress' ); ?></p>

				<h2><?php esc_html_e( 'Free shipping progress bar', 'formchime-volume-discounts-shipping-progress' ); ?></h2>
				<p>
					<label><input type="checkbox" name="<?php echo esc_attr( FCVS_OPTION ); ?>[bar_enabled]" value="1" <?php checked( $raw['bar_enabled'] ); ?>> <?php esc_html_e( 'Enable bar', 'formchime-volume-discounts-shipping-progress' ); ?></label><br>
					<label><input type="checkbox" name="<?php echo esc_attr( FCVS_OPTION ); ?>[bar_on_product]" value="1" <?php checked( $raw['bar_on_product'] ); ?>> <?php esc_html_e( 'Show on product pages', 'formchime-volume-discounts-shipping-progress' ); ?></label><br>
					<label><input type="checkbox" name="<?php echo esc_attr( FCVS_OPTION ); ?>[bar_in_cart]" value="1" <?php checked( $raw['bar_in_cart'] ); ?>> <?php esc_html_e( 'Show in cart', 'formchime-volume-discounts-shipping-progress' ); ?></label><br>
					<label><?php esc_html_e( 'Bar color', 'formchime-volume-discounts-shipping-progress' ); ?>
						<input type="color" name="<?php echo esc_attr( FCVS_OPTION ); ?>[bar_color]" value="<?php echo esc_attr( $raw['bar_color'] ); ?>"></label>
				</p>
				<table class="widefat striped" style="max-width:900px"><thead><tr>
					<th><?php esc_html_e( 'Threshold', 'formchime-volume-discounts-shipping-progress' ); ?></th>
					<th><?php esc_html_e( 'Label', 'formchime-volume-discounts-shipping-progress' ); ?></th>
					<th><?php esc_html_e( 'Message before ({amount} = remaining)', 'formchime-volume-discounts-shipping-progress' ); ?></th>
					<th><?php esc_html_e( 'Message after', 'formchime-volume-discounts-shipping-progress' ); ?></th>
				</tr></thead><tbody>
				<?php foreach ( $goals as $i => $goal ) : ?>
					<tr>
						<td><input type="number" min="0" step="0.01" name="<?php echo esc_attr( FCVS_OPTION ); ?>[goals][<?php echo esc_attr( $i ); ?>][threshold]" value="<?php echo esc_attr( $goal['threshold'] ); ?>"></td>
						<td><input type="text" name="<?php echo esc_attr( FCVS_OPTION ); ?>[goals][<?php echo esc_attr( $i ); ?>][label]" value="<?php echo esc_attr( $goal['label'] ); ?>"></td>
						<td><input type="text" class="regular-text" name="<?php echo esc_attr( FCVS_OPTION ); ?>[goals][<?php echo esc_attr( $i ); ?>][before]" value="<?php echo esc_attr( $goal['before'] ); ?>"></td>
						<td><input type="text" class="regular-text" name="<?php echo esc_attr( FCVS_OPTION ); ?>[goals][<?php echo esc_attr( $i ); ?>][after]" value="<?php echo esc_attr( $goal['after'] ); ?>"></td>
					</tr>
				<?php endforeach; ?>
				</tbody></table>
				<p class="description"><?php esc_html_e( 'The bar is display-only: set your actual free-shipping rate in WooCommerce > Settings > Shipping, using the same threshold. You can also place the bar anywhere with the shortcode [formchime_shipping_bar].', 'formchime-volume-discounts-shipping-progress' ); ?></p>
				<?php submit_button(); ?>
			</form>
			<?php self::pro_card(); ?>
		</div>
		<?php
	}

	/**
	 * Optional upgrade card, shown only on this plugin's own settings page
	 * and only while the separate Pro plugin is not active.
	 */
	public static function pro_card() {
		if ( defined( 'FCVSP_VERSION' ) ) {
			return;
		}
		$features = array(
			__( 'Multi-rule priority engine: up to 10 discount rules for the whole store, specific products, or categories.', 'formchime-volume-discounts-shipping-progress' ),
			__( 'B2B and user-role tiers for guests, customers, or wholesale roles.', 'formchime-volume-discounts-shipping-progress' ),
			__( 'Scheduled campaigns with start and end dates.', 'formchime-volume-discounts-shipping-progress' ),
			__( 'Progress bar with up to 5 tiers, including a free gift and an extra percentage discount.', 'formchime-volume-discounts-shipping-progress' ),
			__( 'Per-currency thresholds.', 'formchime-volume-discounts-shipping-progress' ),
			__( 'Local conversion analytics for discounted orders and revenue.', 'formchime-volume-discounts-shipping-progress' ),
		);
		?>
		<div class="fcvs-pro-card" style="max-width:900px;margin-top:24px;padding:16px 20px;background:#fff;border:1px solid #dcdcde;border-left:4px solid #2271b1;">
			<h2 style="margin-top:0;"><?php esc_html_e( 'Upgrade to Pro', 'formchime-volume-discounts-shipping-progress' ); ?></h2>
			<p><?php esc_html_e( 'Everything on this page is included in this plugin. A separate, optional Pro plugin from FormChime adds:', 'formchime-volume-discounts-shipping-progress' ); ?></p>
			<ul style="list-style:disc;margin-left:1.5em;">
				<?php foreach ( $features as $feature ) : ?>
					<li><?php echo esc_html( $feature ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p>
				<a class="button button-secondary" href="<?php echo esc_url( self::PRO_CHECKOUT_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to Pro', 'formchime-volume-discounts-shipping-progress' ); ?></a>
			</p>
			<p class="description"><?php esc_html_e( 'Opens the FormChime checkout on Freemius in a new tab. The Pro plugin is not required to use this plugin.', 'formchime-volume-discounts-shipping-progress' ); ?></p>
		</div>
		<?php
	}
}
