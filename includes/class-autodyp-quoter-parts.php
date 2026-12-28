<?php
/**
 * Body parts, damage levels and suggested rates for the sedan body.
 *
 * @package AutoDyPQuoter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dictionary of parts (data-part in the SVG) and damage levels (data-severity).
 */
final class AutoDyP_Quoter_Parts {

	/** Damage levels. "none" means the part is not marked. */
	const SEVERITIES = array( 'none', 'paint', 'dent', 'heavy' );

	/** Fill color of a part for each damage level. */
	const COLORS = array(
		'none'  => '#f1f5f9',
		'paint' => '#fde047',
		'dent'  => '#fb923c',
		'heavy' => '#f87171',
	);

	/** Day factor per damage level (part days x factor). */
	const DAY_FACTORS = array(
		'paint' => 0.6,
		'dent'  => 1.0,
		'heavy' => 1.5,
	);

	/** Parts that can be marked on the sedan drawing. */
	const CAR_PARTS = array(
		'parachoques_del',
		'capo',
		'techo',
		'maleta',
		'parachoques_tras',
		'tapabarros_del_izq',
		'puerta_del_izq',
		'puerta_tras_izq',
		'tapabarros_tras_izq',
		'zocalo_izq',
		'tapabarros_del_der',
		'puerta_del_der',
		'puerta_tras_der',
		'tapabarros_tras_der',
		'zocalo_der',
	);

	/** Rate fields stored for each part. */
	const RATE_FIELDS = array( 'paint_net', 'dent_net', 'heavy_net', 'days' );

	/**
	 * Damage level labels.
	 *
	 * @return array<string,string>
	 */
	public static function severity_labels() {
		return array(
			'none'  => __( 'Sin daño', 'autodyp-quoter' ),
			'paint' => __( 'Solo pintura / rayón', 'autodyp-quoter' ),
			'dent'  => __( 'Abolladura leve', 'autodyp-quoter' ),
			'heavy' => __( 'Golpe fuerte / choque', 'autodyp-quoter' ),
		);
	}

	/**
	 * Part labels.
	 *
	 * @return array<string,string>
	 */
	public static function part_labels() {
		return array(
			'parachoques_del'     => __( 'Parachoques delantero', 'autodyp-quoter' ),
			'capo'                => __( 'Capó', 'autodyp-quoter' ),
			'techo'               => __( 'Techo', 'autodyp-quoter' ),
			'maleta'              => __( 'Maleta / Portalón', 'autodyp-quoter' ),
			'parachoques_tras'    => __( 'Parachoques trasero', 'autodyp-quoter' ),
			'tapabarros_del_izq'  => __( 'Tapabarros delantero izq.', 'autodyp-quoter' ),
			'puerta_del_izq'      => __( 'Puerta delantera izq.', 'autodyp-quoter' ),
			'puerta_tras_izq'     => __( 'Puerta trasera izq.', 'autodyp-quoter' ),
			'tapabarros_tras_izq' => __( 'Tapabarros trasero izq.', 'autodyp-quoter' ),
			'zocalo_izq'          => __( 'Zócalo izq.', 'autodyp-quoter' ),
			'tapabarros_del_der'  => __( 'Tapabarros delantero der.', 'autodyp-quoter' ),
			'puerta_del_der'      => __( 'Puerta delantera der.', 'autodyp-quoter' ),
			'puerta_tras_der'     => __( 'Puerta trasera der.', 'autodyp-quoter' ),
			'tapabarros_tras_der' => __( 'Tapabarros trasero der.', 'autodyp-quoter' ),
			'zocalo_der'          => __( 'Zócalo der.', 'autodyp-quoter' ),
		);
	}

	/**
	 * Label of one part.
	 *
	 * @param string $part Part key.
	 * @return string
	 */
	public static function label( $part ) {
		$labels = self::part_labels();
		return isset( $labels[ $part ] ) ? $labels[ $part ] : $part;
	}

	/**
	 * Suggested net rates (Chilean pesos) and base days for each part.
	 *
	 * @return array<string,array<string,float>>
	 */
	public static function default_rates() {
		$base = array(
			'parachoques_del'  => array( 85000, 120000, 220000, 2 ),
			'capo'             => array( 110000, 160000, 290000, 3 ),
			'techo'            => array( 130000, 190000, 350000, 3 ),
			'maleta'           => array( 100000, 150000, 260000, 2 ),
			'parachoques_tras' => array( 85000, 120000, 220000, 2 ),
			'tapabarros_del'   => array( 80000, 120000, 210000, 2 ),
			'puerta_del'       => array( 100000, 150000, 260000, 2 ),
			'puerta_tras'      => array( 95000, 140000, 250000, 2 ),
			'tapabarros_tras'  => array( 95000, 150000, 280000, 3 ),
			'zocalo'           => array( 60000, 90000, 160000, 1 ),
		);
		$out  = array();
		foreach ( self::CAR_PARTS as $part ) {
			$key          = preg_replace( '/_(izq|der)$/', '', $part );
			$v            = $base[ $key ];
			$out[ $part ] = array(
				'paint_net' => $v[0],
				'dent_net'  => $v[1],
				'heavy_net' => $v[2],
				'days'      => $v[3],
			);
		}
		return $out;
	}
}
