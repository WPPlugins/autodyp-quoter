<?php
/**
 * Settings stored in one option, with defaults and field-by-field sanitizing.
 *
 * The option name and structure match AutoDyP Quoter Pro, so the rates carry over
 * when a shop upgrades.
 *
 * @package AutoDyPQuoter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings of the quoter.
 */
final class AutoDyP_Quoter_Settings {

	const OPTION = 'autodyp_settings';

	/**
	 * Cached settings for the current request.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'rates_car'           => AutoDyP_Quoter_Parts::default_rates(),
			'tax_rate'            => 19,
			'tax_label'           => 'IVA',
			'price_display'       => 'gross',
			'free_margin'         => 15,
			'round_to'            => 1000,
			'currency'            => 'CLP',
			'currency_symbol'     => '$',
			'decimals'            => 0,
			'schedule'            => array(
				'base_days' => 1,
			),
			'shop'                => array(
				'name'     => '',
				'whatsapp' => '',
				'email'    => '',
				'legal'    => __( 'Valores referenciales sujetos a revisión presencial del vehículo.', 'autodyp-quoter' ),
			),
			'delete_on_uninstall' => 0,
		);
	}

	/**
	 * Saves the defaults on first activation. Existing settings are kept.
	 */
	public static function install_defaults() {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults(), '', false );
		}
	}

	/**
	 * Current settings: stored values over defaults, each one sanitized again.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = self::sanitize( is_array( $stored ) ? $stored : array() );
		}
		return self::$cache;
	}

	/**
	 * Saves sanitized settings.
	 *
	 * @param array $values Raw values.
	 */
	public static function save( array $values ) {
		update_option( self::OPTION, self::sanitize( $values ), false );
		self::$cache = null;
	}

	/**
	 * Number within a range.
	 *
	 * @param mixed $value Raw value.
	 * @param float $min   Minimum.
	 * @param float $max   Maximum.
	 * @param float $fallback Value used when the input is not numeric.
	 * @return float
	 */
	public static function number( $value, $min, $max, $fallback = 0.0 ) {
		if ( is_string( $value ) ) {
			// Accepts "$ 120.000" or "120000": keeps digits, a comma or dot as decimal mark, and the sign.
			$value = str_replace( array( '$', ' ', "\xc2\xa0" ), '', $value );
			if ( preg_match( '/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $value ) ) {
				$value = str_replace( array( '.', ',' ), array( '', '.' ), $value );
			} else {
				$value = str_replace( ',', '.', $value );
			}
		}
		if ( ! is_numeric( $value ) ) {
			return (float) $fallback;
		}
		return max( (float) $min, min( (float) $max, (float) $value ) );
	}

	/**
	 * Builds a clean settings array from raw values. Only known keys are read;
	 * anything else is discarded.
	 *
	 * @param array $in Raw values (from the form or the stored option).
	 * @return array
	 */
	public static function sanitize( array $in ) {
		$d   = self::defaults();
		$out = $d;

		$rates_in = isset( $in['rates_car'] ) && is_array( $in['rates_car'] ) ? $in['rates_car'] : array();
		foreach ( AutoDyP_Quoter_Parts::CAR_PARTS as $part ) {
			$row = isset( $rates_in[ $part ] ) && is_array( $rates_in[ $part ] ) ? $rates_in[ $part ] : array();
			foreach ( array( 'paint_net', 'dent_net', 'heavy_net' ) as $field ) {
				$fallback                            = $d['rates_car'][ $part ][ $field ];
				$out['rates_car'][ $part ][ $field ] = isset( $row[ $field ] ) ? round( self::number( $row[ $field ], 0, 1000000000, $fallback ), 2 ) : $fallback;
			}
			$out['rates_car'][ $part ]['days'] = isset( $row['days'] ) ? round( self::number( $row['days'], 0, 60, $d['rates_car'][ $part ]['days'] ), 1 ) : $d['rates_car'][ $part ]['days'];
		}

		if ( isset( $in['tax_rate'] ) ) {
			$out['tax_rate'] = self::number( $in['tax_rate'], 0, 50, $d['tax_rate'] );
		}
		if ( isset( $in['tax_label'] ) ) {
			$out['tax_label'] = substr( sanitize_text_field( (string) $in['tax_label'] ), 0, 20 );
		}
		if ( isset( $in['price_display'] ) ) {
			$out['price_display'] = in_array( $in['price_display'], array( 'net', 'gross' ), true ) ? $in['price_display'] : 'gross';
		}
		if ( isset( $in['free_margin'] ) ) {
			$out['free_margin'] = self::number( $in['free_margin'], 0, 80, $d['free_margin'] );
		}
		if ( isset( $in['round_to'] ) ) {
			$out['round_to'] = (int) self::number( $in['round_to'], 0, 100000, $d['round_to'] );
		}
		if ( isset( $in['currency'] ) ) {
			$code            = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', (string) $in['currency'] ), 0, 3 ) );
			$out['currency'] = '' !== $code ? $code : $d['currency'];
		}
		if ( isset( $in['currency_symbol'] ) ) {
			$out['currency_symbol'] = substr( sanitize_text_field( (string) $in['currency_symbol'] ), 0, 5 );
		}
		if ( isset( $in['decimals'] ) ) {
			$out['decimals'] = (int) self::number( $in['decimals'], 0, 2, $d['decimals'] );
		}
		if ( isset( $in['schedule'] ) && is_array( $in['schedule'] ) && isset( $in['schedule']['base_days'] ) ) {
			$out['schedule']['base_days'] = (int) self::number( $in['schedule']['base_days'], 0, 30, $d['schedule']['base_days'] );
		}

		$shop = isset( $in['shop'] ) && is_array( $in['shop'] ) ? $in['shop'] : array();
		if ( isset( $shop['name'] ) ) {
			$out['shop']['name'] = substr( sanitize_text_field( (string) $shop['name'] ), 0, 120 );
		}
		if ( isset( $shop['whatsapp'] ) ) {
			$out['shop']['whatsapp'] = substr( preg_replace( '/\D/', '', (string) $shop['whatsapp'] ), 0, 15 );
		}
		if ( isset( $shop['email'] ) ) {
			$out['shop']['email'] = sanitize_email( (string) $shop['email'] );
		}
		if ( isset( $shop['legal'] ) ) {
			$out['shop']['legal'] = substr( sanitize_textarea_field( (string) $shop['legal'] ), 0, 1000 );
		}

		$out['delete_on_uninstall'] = empty( $in['delete_on_uninstall'] ) ? 0 : 1;
		return $out;
	}
}
