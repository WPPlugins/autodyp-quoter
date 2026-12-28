<?php
/**
 * Shortcode [autodyp_quoter], block "autodyp/quoter" and front-end assets.
 *
 * @package AutoDyPQuoter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front end of the quoter.
 */
final class AutoDyP_Quoter_Frontend {

	const TAG   = 'autodyp_quoter';
	const BLOCK = 'autodyp/quoter';

	/**
	 * Number of quoters rendered in this request.
	 *
	 * @var int
	 */
	private static $instances = 0;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( self::TAG, array( __CLASS__, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
	}

	/**
	 * Asset version: plugin version plus file time, so caches refresh after an update.
	 *
	 * @param string $rel Path relative to the plugin folder.
	 * @return string
	 */
	private static function ver( $rel ) {
		$file = AUTODYP_QUOTER_DIR . $rel;
		return is_readable( $file ) ? AUTODYP_QUOTER_VERSION . '.' . filemtime( $file ) : AUTODYP_QUOTER_VERSION;
	}

	/**
	 * Registers styles and scripts. The stylesheet goes in the head when the page holds the quoter.
	 */
	public static function register_assets() {
		wp_register_style( 'autodyp-quoter', AUTODYP_QUOTER_URL . 'assets/css/autodyp-quoter.css', array(), self::ver( 'assets/css/autodyp-quoter.css' ) );
		wp_register_script( 'autodyp-quoter-calc', AUTODYP_QUOTER_URL . 'assets/js/autodyp-quoter-calc.js', array(), self::ver( 'assets/js/autodyp-quoter-calc.js' ), true );
		wp_register_script( 'autodyp-quoter', AUTODYP_QUOTER_URL . 'assets/js/autodyp-quoter.js', array( 'autodyp-quoter-calc' ), self::ver( 'assets/js/autodyp-quoter.js' ), true );

		$post = is_singular() ? get_post() : null;
		if ( $post && ( has_shortcode( (string) $post->post_content, self::TAG ) || has_block( self::BLOCK, $post ) ) ) {
			wp_enqueue_style( 'autodyp-quoter' );
		}
	}

	/**
	 * Registers the server-rendered block.
	 */
	public static function register_block() {
		wp_register_script(
			'autodyp-quoter-block',
			AUTODYP_QUOTER_URL . 'assets/js/autodyp-quoter-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			self::ver( 'assets/js/autodyp-quoter-block.js' ),
			true
		);
		wp_set_script_translations( 'autodyp-quoter-block', 'autodyp-quoter' );
		register_block_type(
			self::BLOCK,
			array(
				'api_version'     => 3,
				'title'           => __( 'Cotizador DyP', 'autodyp-quoter' ),
				'category'        => 'widgets',
				'icon'            => 'car',
				'editor_script'   => 'autodyp-quoter-block',
				'attributes'      => array(
					'title'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'subtitle' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array(
					'align' => array( 'wide', 'full' ),
					'html'  => false,
				),
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	/**
	 * Block render callback.
	 *
	 * @param array $attrs Block attributes.
	 * @return string
	 */
	public static function render_block( $attrs ) {
		$atts = array();
		foreach ( array( 'title', 'subtitle' ) as $key ) {
			if ( ! empty( $attrs[ $key ] ) && is_string( $attrs[ $key ] ) ) {
				$atts[ $key ] = sanitize_text_field( $attrs[ $key ] );
			}
		}
		return self::render( $atts );
	}

	/**
	 * Settings the browser needs for the calculation and the messages.
	 *
	 * @return array
	 */
	public static function config() {
		$s = AutoDyP_Quoter_Settings::all();
		return array(
			'colors'  => AutoDyP_Quoter_Parts::COLORS,
			'vehicle' => __( 'Sedán', 'autodyp-quoter' ),
			'calc'    => array(
				'rates'           => $s['rates_car'],
				'tax_rate'        => (float) $s['tax_rate'],
				'tax_label'       => $s['tax_label'],
				'price_display'   => $s['price_display'],
				'margin'          => (float) $s['free_margin'],
				'round_to'        => (int) $s['round_to'],
				'currency'        => $s['currency'],
				'currency_symbol' => $s['currency_symbol'],
				'decimals'        => (int) $s['decimals'],
				'base_days'       => (int) $s['schedule']['base_days'],
				'day_factors'     => AutoDyP_Quoter_Parts::DAY_FACTORS,
				'labels'          => AutoDyP_Quoter_Parts::part_labels(),
				'sev_labels'      => AutoDyP_Quoter_Parts::severity_labels(),
			),
			'shop'    => array(
				'whatsapp' => $s['shop']['whatsapp'],
				'email'    => $s['shop']['email'],
			),
			'i18n'    => array(
				'range'       => __( 'Rango referencial', 'autodyp-quoter' ),
				'taxIncluded' => __( 'IVA incluido', 'autodyp-quoter' ),
				'net'         => __( 'Neto', 'autodyp-quoter' ),
				'days'        => __( 'días hábiles', 'autodyp-quoter' ),
				'empty'       => __( 'Toca una pieza del diagrama para marcar el daño.', 'autodyp-quoter' ),
				'needParts'   => __( 'Marca al menos una pieza dañada.', 'autodyp-quoter' ),
				/* translators: %s: vehicle type, for example "Sedán". */
				'msgIntro'    => __( 'Hola, quiero cotizar desabolladura y pintura para mi %s:', 'autodyp-quoter' ),
				/* translators: %s: price range, for example "$100.000 – $120.000 (IVA incluido)". */
				'msgRange'    => __( 'Rango referencial del cotizador: %s', 'autodyp-quoter' ),
				/* translators: %s: number of business days. */
				'msgDays'     => __( 'Plazo estimado: %s días hábiles', 'autodyp-quoter' ),
				'msgSubject'  => __( 'Cotización de desabolladura y pintura', 'autodyp-quoter' ),
			),
		);
	}

	/**
	 * Allowed tags and attributes for the drawing, used with wp_kses().
	 *
	 * @return array
	 */
	public static function allowed_svg() {
		$shape = array(
			'class'           => true,
			'd'               => true,
			'x'               => true,
			'y'               => true,
			'x1'              => true,
			'y1'              => true,
			'x2'              => true,
			'y2'              => true,
			'width'           => true,
			'height'          => true,
			'rx'              => true,
			'ry'              => true,
			'cx'              => true,
			'cy'              => true,
			'r'               => true,
			'points'          => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'opacity'         => true,
			'transform'       => true,
			'pointer-events'  => true,
			'clip-path'       => true,
			'data-part'       => true,
			'data-severity'   => true,
			'tabindex'        => true,
			'role'            => true,
			'aria-label'      => true,
			'aria-hidden'     => true,
			'id'              => true,
		);
		return array(
			'svg'            => array(
				'xmlns'               => true,
				'viewbox'             => true,
				'preserveaspectratio' => true,
				'class'               => true,
				'data-view'           => true,
				'role'                => true,
				'aria-label'          => true,
				'aria-hidden'         => true,
				'focusable'           => true,
				'width'               => true,
				'height'              => true,
			),
			'g'              => $shape,
			'path'           => $shape,
			'rect'           => $shape,
			'circle'         => $shape,
			'ellipse'        => $shape,
			'line'           => $shape,
			'polygon'        => $shape,
			'polyline'       => $shape,
			'use'            => array(
				'href'      => true,
				'x'         => true,
				'y'         => true,
				'transform' => true,
			),
			'title'          => array(),
			'defs'           => array(),
			'clippath'       => array( 'id' => true ),
			'lineargradient' => array(
				'id' => true,
				'x1' => true,
				'y1' => true,
				'x2' => true,
				'y2' => true,
			),
			'radialgradient' => array(
				'id' => true,
				'cx' => true,
				'cy' => true,
				'r'  => true,
			),
			'stop'           => array(
				'offset'       => true,
				'stop-color'   => true,
				'stop-opacity' => true,
			),
		);
	}

	/**
	 * Shortcode output.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'title'    => __( 'Cotizador de desabolladura y pintura', 'autodyp-quoter' ),
				'subtitle' => __( 'Marca las piezas dañadas y conoce un presupuesto referencial al instante', 'autodyp-quoter' ),
			),
			(array) $atts,
			self::TAG
		);

		self::register_assets();
		wp_enqueue_style( 'autodyp-quoter' );
		wp_enqueue_script( 'autodyp-quoter' );
		if ( 0 === self::$instances ) {
			wp_add_inline_script( 'autodyp-quoter-calc', 'window.AutoDyPQuoterConfig = ' . wp_json_encode( self::config() ) . ';', 'before' );
		}
		++self::$instances;

		$settings = AutoDyP_Quoter_Settings::all();
		$body     = AutoDyP_Quoter_Svg::load();
		$uid      = 'adq-' . self::$instances;

		ob_start();
		include AUTODYP_QUOTER_DIR . 'templates/quoter.php';
		return (string) ob_get_clean();
	}
}
