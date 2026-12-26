<?php
/**
 * Pure business logic — no WordPress calls, unit-testable standalone.
 *
 * This plugin provides one store-wide quantity discount tier and one
 * free-shipping progress goal. There is no licensing code in this
 * plugin: every feature described in readme.txt works as shipped.
 *
 * @package FormChime_Volume_Shipping
 */

defined( 'ABSPATH' ) || exit;

class FCVS_Logic {

	public static function defaults() {
		return array(
			'enabled'        => 1,
			// One store-wide tier: qty (int), percent (float).
			'tiers'          => array(
				array( 'qty' => 2, 'percent' => 10.0 ),
			),
			'bar_enabled'    => 1,
			'bar_on_product' => 1,
			'bar_in_cart'    => 1,
			'bar_color'      => '#008060',
			// One goal: threshold (float, store currency), label, before, after.
			'goals'          => array(
				array(
					'threshold' => 50.0,
					'label'     => 'Free shipping',
					'before'    => "You're {amount} away from free shipping",
					'after'     => "You've unlocked free shipping!",
				),
			),
		);
	}

	/**
	 * Normalize stored settings to the keys this plugin supports.
	 * Unknown keys from older versions are dropped, never acted on.
	 */
	public static function normalize( $settings ) {
		$settings = is_array( $settings ) ? $settings : array();
		$out      = self::defaults();
		foreach ( array( 'enabled', 'bar_enabled', 'bar_on_product', 'bar_in_cart' ) as $flag ) {
			if ( isset( $settings[ $flag ] ) ) {
				$out[ $flag ] = empty( $settings[ $flag ] ) ? 0 : 1;
			}
		}
		if ( isset( $settings['bar_color'] ) && is_string( $settings['bar_color'] )
			&& preg_match( '/^#[0-9a-fA-F]{6}$/', $settings['bar_color'] ) ) {
			$out['bar_color'] = $settings['bar_color'];
		}
		if ( isset( $settings['tiers'] ) ) {
			$out['tiers'] = self::clean_tiers( $settings['tiers'] );
		}
		if ( isset( $settings['goals'] ) ) {
			$out['goals'] = self::clean_goals( $settings['goals'] );
		}
		return $out;
	}

	/**
	 * Clean the single store-wide tier. A tier stored by an older
	 * version with a product/category scope is dropped rather than
	 * silently widened to the whole store.
	 */
	public static function clean_tiers( $tiers ) {
		foreach ( (array) $tiers as $tier ) {
			if ( ! is_array( $tier ) ) {
				continue;
			}
			if ( isset( $tier['scope'] ) && 'all' !== $tier['scope'] ) {
				continue;
			}
			$qty     = isset( $tier['qty'] ) ? (int) $tier['qty'] : 0;
			$percent = isset( $tier['percent'] ) ? (float) $tier['percent'] : 0.0;
			if ( $qty < 2 || $percent <= 0 || $percent > 90 ) {
				continue;
			}
			return array( array( 'qty' => $qty, 'percent' => $percent ) );
		}
		return array();
	}

	/** Clean the single free-shipping goal. */
	public static function clean_goals( $goals ) {
		foreach ( (array) $goals as $goal ) {
			if ( ! is_array( $goal ) ) {
				continue;
			}
			$threshold = isset( $goal['threshold'] ) ? (float) $goal['threshold'] : 0.0;
			if ( $threshold <= 0 ) {
				continue;
			}
			$before = isset( $goal['before'] ) ? trim( (string) $goal['before'] ) : '';
			$after  = isset( $goal['after'] ) ? trim( (string) $goal['after'] ) : '';
			if ( false === strpos( $before, '{amount}' ) ) {
				$before = "You're {amount} away from free shipping";
			}
			if ( '' === $after ) {
				$after = "You've unlocked free shipping!";
			}
			return array(
				array(
					'threshold' => $threshold,
					'label'     => isset( $goal['label'] ) ? trim( (string) $goal['label'] ) : 'Free shipping',
					'before'    => $before,
					'after'     => $after,
				),
			);
		}
		return array();
	}

	/**
	 * Discount percent for one cart line.
	 *
	 * Variations of the same parent product count together toward the
	 * tier quantity. The chosen variation itself is never changed —
	 * only its price.
	 *
	 * @param array $line  product_id, quantity.
	 * @param array $lines All cart lines (same shape) for group quantity.
	 * @param array $tiers Cleaned tiers (at most one).
	 */
	public static function percent_for_line( $line, $lines, $tiers ) {
		$tiers = self::clean_tiers( $tiers );
		if ( ! $tiers ) {
			return 0.0;
		}
		$tier      = $tiers[0];
		$group_qty = 0;
		foreach ( $lines as $l ) {
			if ( (int) $l['product_id'] === (int) $line['product_id'] ) {
				$group_qty += (int) $l['quantity'];
			}
		}
		return $group_qty >= $tier['qty'] ? (float) $tier['percent'] : 0.0;
	}

	public static function discounted_price( $price, $percent ) {
		$price = (float) $price;
		if ( $percent <= 0 ) {
			return $price;
		}
		return round( $price * ( 1 - $percent / 100 ), 2 );
	}

	/** Free-shipping bar progress toward the single goal. */
	public static function bar_progress( $cart_total, $settings ) {
		$goals = self::clean_goals( isset( $settings['goals'] ) ? $settings['goals'] : array() );
		if ( ! $goals ) {
			return null;
		}
		$goal      = $goals[0];
		$remaining = max( 0.0, $goal['threshold'] - (float) $cart_total );
		$reached   = (float) $cart_total >= $goal['threshold'];
		return array(
			'percent'   => min( 100.0, max( 0.0, (float) $cart_total / $goal['threshold'] * 100 ) ),
			'remaining' => $remaining,
			'reached'   => $reached,
			'goal'      => $goal,
			'message'   => $reached ? $goal['after'] : $goal['before'],
		);
	}
}
