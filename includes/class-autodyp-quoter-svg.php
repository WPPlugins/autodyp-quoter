<?php
/**
 * Loads the sedan drawing (templates/svg/sedan.php) and prepares it for the quoter.
 *
 * Every element with data-part gets class="adq-part", data-severity, base fill, tabindex,
 * role, aria-label and a title. Narrow parts also get a transparent 10px "hit area"
 * so they are easier to tap on phones. Wheels and gradients live in one shared layer
 * (self::defs()) printed once per page.
 *
 * @package AutoDyPQuoter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds the interactive SVG.
 */
final class AutoDyP_Quoter_Svg {

	public const NS     = 'http://www.w3.org/2000/svg';
	public const NARROW = array( 'zocalo_izq', 'zocalo_der', 'parachoques_del', 'parachoques_tras', 'maleta', 'tapabarros_del_moto' );

	/**
	 * Prepared drawing.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Loads and prepares the sedan drawing.
	 *
	 * @return array{label:string,views:array<string,string>}
	 */
	public static function load(): array {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$spec  = include AUTODYP_QUOTER_DIR . 'templates/svg/sedan.php';
		$views = array();
		if ( is_array( $spec ) && ! empty( $spec['views'] ) ) {
			foreach ( (array) $spec['views'] as $view => $svg ) {
				$ready = self::prepare( (string) $svg, (string) $view );
				if ( '' !== $ready ) {
					$views[ $view ] = $ready;
				}
			}
		}
		self::$cache = array(
			'label' => isset( $spec['label'] ) ? (string) $spec['label'] : '',
			'views' => $views,
		);
		return self::$cache;
	}

	/**
	 * Accessible label of a view.
	 *
	 * @param string $view View key (top, left, right).
	 * @return string
	 */
	public static function view_label( string $view ): string {
		$labels = array(
			'top'   => __( 'Vista superior', 'autodyp-quoter' ),
			'left'  => __( 'Vista lateral piloto (izquierda)', 'autodyp-quoter' ),
			'right' => __( 'Vista lateral copiloto (derecha)', 'autodyp-quoter' ),
		);
		return $labels[ $view ] ?? $view;
	}

	/**
	 * Adds the interactive attributes and touch areas to each part.
	 *
	 * @param string $svg  Raw SVG of one view.
	 * @param string $view View key.
	 * @return string Prepared SVG, or an empty string if it cannot be parsed.
	 */
	public static function prepare( string $svg, string $view ): string {
		$doc  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$ok   = $doc->loadXML( trim( $svg ), LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		if ( ! $ok || ! $doc->documentElement ) {
			return '';
		}
		$root = $doc->documentElement;
		$root->setAttribute( 'class', 'adq-svg' );
		$root->setAttribute( 'data-view', $view );
		$root->setAttribute( 'role', 'group' );
		$root->setAttribute( 'aria-label', self::view_label( $view ) );
		$root->setAttribute( 'preserveAspectRatio', 'xMidYMid meet' );

		$xp = new DOMXPath( $doc );
		foreach ( iterator_to_array( $xp->query( '//*[@data-part]' ) ) as $el ) {
			$part = $el->getAttribute( 'data-part' );
			if ( ! in_array( $part, AutoDyP_Quoter_Parts::CAR_PARTS, true ) ) {
				$el->removeAttribute( 'data-part' );
				continue;
			}
			$label = AutoDyP_Quoter_Parts::label( $part );
			$el->removeAttribute( 'style' );
			$el->setAttribute( 'class', 'adq-part' );
			$el->setAttribute( 'data-severity', 'none' );
			$el->setAttribute( 'fill', AutoDyP_Quoter_Parts::COLORS['none'] );
			$el->setAttribute( 'tabindex', '0' );
			$el->setAttribute( 'role', 'button' );
			$el->setAttribute( 'aria-label', $label );
			$title = $doc->createElementNS( self::NS, 'title' );
			$title->appendChild( $doc->createTextNode( $label ) );
			$el->appendChild( $title );

			if ( in_array( $part, self::NARROW, true ) && 'path' === $el->localName ) {
				$hit = $doc->createElementNS( self::NS, 'path' );
				$hit->setAttribute( 'class', 'adq-hit' );
				$hit->setAttribute( 'data-part', $part );
				$hit->setAttribute( 'd', $el->getAttribute( 'd' ) );
				$hit->setAttribute( 'fill', 'none' );
				$hit->setAttribute( 'stroke', 'transparent' );
				$hit->setAttribute( 'stroke-width', '10' );
				$hit->setAttribute( 'aria-hidden', 'true' );
				if ( $el->hasAttribute( 'transform' ) ) {
					$hit->setAttribute( 'transform', $el->getAttribute( 'transform' ) );
				}
				$el->parentNode->insertBefore( $hit, $el->nextSibling );
			}
		}
		if ( 'top' === $view ) {
			self::landscape( $doc, $root );
		}
		self::shade( $doc, $xp, $view );
		return (string) $doc->saveXML( $root );
	}

	/**
	 * Llantas compartidas (centradas en 0,0): neumático con flanco, aro de aleación de 5 rayos,
	 * disco y caliper de freno, tuercas y brillo. La moto usa rayos finos y disco perforado.
	 */
	public static function wheels(): array {
		$car  = static function ( float $r, float $rim ): string {
			$f      = static fn( float $v ): string => (string) round( $v, 2 );
			$hub    = $rim * 0.24;
			$out    = '<circle r="' . $f( $r ) . '" fill="url(#adq-tire)"/>' .
				'<circle r="' . $f( $r - 2.2 ) . '" fill="none" stroke="#475569" stroke-width="0.8" opacity="0.7"/>' .
				'<circle r="' . $f( $rim + 1.6 ) . '" fill="#64748b"/>' .
				'<circle r="' . $f( $rim ) . '" fill="url(#adq-rim)"/>' .
				'<circle r="' . $f( $rim * 0.84 ) . '" fill="#1e293b"/>' .
				'<circle r="' . $f( $rim * 0.66 ) . '" fill="#94a3b8" opacity="0.55"/>' .
				'<path d="M ' . $f( -$rim * 0.74 ) . ',' . $f( -$rim * 0.18 ) . ' A ' . $f( $rim * 0.76 ) . ' ' . $f( $rim * 0.76 ) . ' 0 0 1 ' . $f( -$rim * 0.18 ) . ',' . $f( -$rim * 0.74 ) . '" fill="none" stroke="#dc2626" stroke-width="' . $f( $rim * 0.2 ) . '" stroke-linecap="round"/>';
			$spokes = '';
			for ( $i = 0; $i < 5; $i++ ) {
				$a       = deg2rad( $i * 72 - 90 );
				$p       = static fn( float $rad, float $off ): string => $f( cos( $a + $off ) * $rad ) . ',' . $f( sin( $a + $off ) * $rad );
				$spokes .= 'M ' . $p( $hub * 1.05, -0.32 ) . ' L ' . $p( $rim * 0.9, -0.15 ) . ' L ' . $p( $rim * 0.9, 0.15 ) . ' L ' . $p( $hub * 1.05, 0.32 ) . ' Z ';
			}
			$out .= '<path d="' . trim( $spokes ) . '" fill="url(#adq-rim)" stroke="#64748b" stroke-width="0.8" stroke-linejoin="round"/>';
			$out .= '<circle r="' . $f( $hub ) . '" fill="url(#adq-rim)" stroke="#64748b" stroke-width="0.8"/>';
			for ( $i = 0; $i < 5; $i++ ) {
				$a    = deg2rad( $i * 72 - 54 );
				$out .= '<circle cx="' . $f( cos( $a ) * $hub * 0.62 ) . '" cy="' . $f( sin( $a ) * $hub * 0.62 ) . '" r="' . $f( $hub * 0.16 ) . '" fill="#475569"/>';
			}
			$out .= '<circle r="' . $f( $hub * 0.34 ) . '" fill="#334155"/>';
			$out .= '<path d="M ' . $f( -$r * 0.78 ) . ',' . $f( -$r * 0.3 ) . ' A ' . $f( $r * 0.84 ) . ' ' . $f( $r * 0.84 ) . ' 0 0 1 ' . $f( -$r * 0.3 ) . ',' . $f( -$r * 0.78 ) . '" fill="none" stroke="#ffffff" stroke-width="1.4" stroke-linecap="round" opacity="0.28"/>';
			return $out;
		};
		$moto = '<circle r="42" fill="url(#adq-tire)"/><circle r="36.5" fill="none" stroke="#475569" stroke-width="0.8"/>' .
			'<circle r="34" fill="none" stroke="url(#adq-rim)" stroke-width="3.5"/>' .
			'<circle r="20" fill="none" stroke="#94a3b8" stroke-width="4" opacity="0.85"/>' .
			'<g fill="#475569">';
		for ( $i = 0; $i < 10; $i++ ) {
			$a     = deg2rad( $i * 36 );
			$moto .= '<circle cx="' . round( cos( $a ) * 20, 2 ) . '" cy="' . round( sin( $a ) * 20, 2 ) . '" r="1.2"/>';
		}
		$moto .= '</g><g stroke="url(#adq-rim)" stroke-width="2.6" stroke-linecap="round">';
		for ( $i = 0; $i < 6; $i++ ) {
			$a     = deg2rad( $i * 60 + 15 );
			$moto .= sprintf( '<line x1="%s" y1="%s" x2="%s" y2="%s"/>', round( cos( $a ) * 8, 2 ), round( sin( $a ) * 8, 2 ), round( cos( $a + 0.35 ) * 33, 2 ), round( sin( $a + 0.35 ) * 33, 2 ) );
		}
		$moto .= '</g><path d="M -18,-24 A 30 30 0 0 1 4,-30" fill="none" stroke="#dc2626" stroke-width="6" stroke-linecap="round"/>' .
			'<circle r="8" fill="url(#adq-rim)" stroke="#64748b" stroke-width="0.8"/><circle r="2.6" fill="#334155"/>' .
			'<path d="M -34,-16 A 37 37 0 0 1 -16,-34" fill="none" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" opacity="0.25"/>';
		return array(
			'adq-wheel-sedan' => $car( 26, 17.5 ),
			'adq-wheel-suv'   => $car( 30, 20 ),
			'adq-wheel-moto'  => $moto,
		);
	}

	/**
	 * Degradados de la capa global. Formato: id => [ tipo, atributos, [ [offset, color, opacidad], … ] ].
	 */
	public static function gradients(): array {
		return array(
			'adq-glass'      => array( 'linear', 'x1="0" y1="0" x2="0.35" y2="1"', array( array( 0, '#94a3b8', 1 ), array( 0.45, '#475569', 1 ), array( 1, '#1e293b', 1 ) ) ),
			'adq-light'      => array( 'linear', 'x1="0" y1="0" x2="1" y2="1"', array( array( 0, '#ffffff', 1 ), array( 0.6, '#e0f2fe', 1 ), array( 1, '#7dd3fc', 1 ) ) ),
			'adq-tail'       => array( 'linear', 'x1="0" y1="0" x2="0" y2="1"', array( array( 0, '#fecaca', 1 ), array( 0.5, '#ef4444', 1 ), array( 1, '#991b1b', 1 ) ) ),
			'adq-chrome'     => array( 'linear', 'x1="0" y1="0" x2="0" y2="1"', array( array( 0, '#f8fafc', 1 ), array( 0.5, '#94a3b8', 1 ), array( 1, '#e2e8f0', 1 ) ) ),
			'adq-tire'       => array( 'radial', 'cx="0.5" cy="0.5" r="0.5"', array( array( 0.7, '#0f172a', 1 ), array( 0.92, '#1e293b', 1 ), array( 1, '#334155', 1 ) ) ),
			'adq-rim'        => array( 'radial', 'cx="0.38" cy="0.32" r="0.75"', array( array( 0, '#ffffff', 1 ), array( 0.55, '#e2e8f0', 1 ), array( 1, '#94a3b8', 1 ) ) ),
			'adq-shade-side' => array( 'linear', 'x1="0" y1="0" x2="0" y2="1"', array( array( 0, '#ffffff', 0.6 ), array( 0.3, '#ffffff', 0.12 ), array( 0.55, '#ffffff', 0 ), array( 0.82, '#0f172a', 0.07 ), array( 1, '#0f172a', 0.24 ) ) ),
			'adq-shade-top'  => array( 'linear', 'x1="0" y1="0" x2="1" y2="0"', array( array( 0, '#0f172a', 0.22 ), array( 0.16, '#ffffff', 0 ), array( 0.36, '#ffffff', 0.4 ), array( 0.5, '#ffffff', 0.12 ), array( 0.64, '#ffffff', 0.4 ), array( 0.84, '#ffffff', 0 ), array( 1, '#0f172a', 0.22 ) ) ),
			'adq-shade-len'  => array( 'linear', 'x1="0" y1="0" x2="0" y2="1"', array( array( 0, '#0f172a', 0.1 ), array( 0.12, '#ffffff', 0 ), array( 0.88, '#ffffff', 0 ), array( 1, '#0f172a', 0.12 ) ) ),
		);
	}

	/**
	 * La vista superior se dibuja vertical (frente arriba); aquí se gira para mostrarla horizontal,
	 * con el frente a la izquierda y el lado piloto abajo, igual que la vista lateral piloto.
	 *
	 * @param DOMDocument $doc  Document.
	 * @param DOMElement  $root Root svg element.
	 */
	private static function landscape( DOMDocument $doc, DOMElement $root ): void {
		$vb = preg_split( '/[\s,]+/', trim( $root->getAttribute( 'viewBox' ) ) );
		if ( 4 !== count( $vb ) || (float) $vb[3] <= (float) $vb[2] ) {
			return;
		}
		list( $x, $y, $w, $h ) = array_map( 'floatval', $vb );
		$wrap                  = $doc->createElementNS( self::NS, 'g' );
		$wrap->setAttribute( 'transform', sprintf( 'matrix(0 -1 1 0 %s %s)', -$y, $w + $x ) );
		while ( $root->firstChild ) {
			$wrap->appendChild( $root->firstChild );
		}
		$root->appendChild( $wrap );
		$root->setAttribute( 'viewBox', sprintf( '0 0 %s %s', $h, $w ) );
	}

	/**
	 * Volumen automático: sobre las piezas se pone una capa de luz y sombra (.adq-shade) recortada
	 * con la silueta de las propias piezas, así el color de daño también se ve con relieve.
	 * La capa no recibe clics (pointer-events none).
	 *
	 * @param DOMDocument $doc  Document.
	 * @param DOMXPath    $xp   XPath of the document.
	 * @param string      $view View key.
	 */
	private static function shade( DOMDocument $doc, DOMXPath $xp, string $view ): void {
		static $n = 0;
		foreach ( iterator_to_array( $xp->query( '//*[contains(concat(" ", @class, " "), " adq-parts ")]' ) ) as $group ) {
			$box  = array( INF, INF, -INF, -INF );
			$clip = $doc->createElementNS( self::NS, 'clipPath' );
			$id   = 'adq-clip-' . ( ++$n );
			$clip->setAttribute( 'id', $id );
			foreach ( $group->childNodes as $part ) {
				if ( ! $part instanceof DOMElement || ! $part->hasAttribute( 'data-part' ) || 'adq-hit' === $part->getAttribute( 'class' ) ) {
					continue;
				}
				$copy = $doc->createElementNS( self::NS, $part->localName );
				foreach ( array( 'd', 'x', 'y', 'width', 'height', 'rx', 'ry', 'cx', 'cy', 'r', 'points', 'transform' ) as $a ) {
					if ( $part->hasAttribute( $a ) ) {
						$copy->setAttribute( $a, $part->getAttribute( $a ) );
					}
				}
				$clip->appendChild( $copy );
				self::grow( $box, $part );
			}
			if ( ! $clip->hasChildNodes() || ! is_finite( $box[0] ) ) {
				continue;
			}
			$layer = $doc->createElementNS( self::NS, 'g' );
			$layer->setAttribute( 'class', 'adq-shade' );
			$layer->setAttribute( 'pointer-events', 'none' );
			$layer->setAttribute( 'aria-hidden', 'true' );
			$layer->setAttribute( 'clip-path', 'url(#' . $id . ')' );
			$fills = 'top' === $view ? array( 'adq-shade-top', 'adq-shade-len' ) : array( 'adq-shade-side' );
			foreach ( $fills as $fill ) {
				$rect = $doc->createElementNS( self::NS, 'rect' );
				$rect->setAttribute( 'x', (string) round( $box[0] - 2, 1 ) );
				$rect->setAttribute( 'y', (string) round( $box[1] - 2, 1 ) );
				$rect->setAttribute( 'width', (string) round( $box[2] - $box[0] + 4, 1 ) );
				$rect->setAttribute( 'height', (string) round( $box[3] - $box[1] + 4, 1 ) );
				$rect->setAttribute( 'fill', 'url(#' . $fill . ')' );
				$layer->appendChild( $rect );
			}
			$group->parentNode->insertBefore( $clip, $group->nextSibling );
			$group->parentNode->insertBefore( $layer, $clip->nextSibling );
		}
	}

	/**
	 * Grows the box [minx, miny, maxx, maxy] with the coordinates of one part.
	 *
	 * @param array      $box Box, changed in place.
	 * @param DOMElement $el  Part.
	 */
	private static function grow( array &$box, DOMElement $el ): void {
		$pts = array();
		if ( $el->hasAttribute( 'd' ) || $el->hasAttribute( 'points' ) ) {
			preg_match_all( '/(-?\d+(?:\.\d+)?)[ ,]+(-?\d+(?:\.\d+)?)/', $el->getAttribute( 'd' ) . ' ' . $el->getAttribute( 'points' ), $m, PREG_SET_ORDER );
			foreach ( $m as $p ) {
				$pts[] = array( (float) $p[1], (float) $p[2] );
			}
		} elseif ( $el->hasAttribute( 'width' ) ) {
			$x     = (float) $el->getAttribute( 'x' );
			$y     = (float) $el->getAttribute( 'y' );
			$pts[] = array( $x, $y );
			$pts[] = array( $x + (float) $el->getAttribute( 'width' ), $y + (float) $el->getAttribute( 'height' ) );
		} elseif ( $el->hasAttribute( 'cx' ) ) {
			$rx    = (float) ( '' !== $el->getAttribute( 'r' ) ? $el->getAttribute( 'r' ) : $el->getAttribute( 'rx' ) );
			$ry    = (float) ( '' !== $el->getAttribute( 'r' ) ? $el->getAttribute( 'r' ) : $el->getAttribute( 'ry' ) );
			$pts[] = array( (float) $el->getAttribute( 'cx' ) - $rx, (float) $el->getAttribute( 'cy' ) - $ry );
			$pts[] = array( (float) $el->getAttribute( 'cx' ) + $rx, (float) $el->getAttribute( 'cy' ) + $ry );
		}
		foreach ( $pts as $p ) {
			$box[0] = min( $box[0], $p[0] );
			$box[1] = min( $box[1], $p[1] );
			$box[2] = max( $box[2], $p[0] );
			$box[3] = max( $box[3], $p[1] );
		}
	}

	/**
	 * Capa global oculta (sin display:none, para que <use> y url(#…) funcionen en todas las carrocerías).
	 */
	public static function defs(): string {
		static $printed = false;
		if ( $printed ) {
			return ''; // Una sola capa por página aunque haya varios cotizadores.
		}
		$printed = true;
		$out     = '';
		foreach ( self::gradients() as $id => $g ) {
			$tag  = 'radial' === $g[0] ? 'radialGradient' : 'linearGradient';
			$out .= '<' . $tag . ' id="' . esc_attr( $id ) . '" ' . $g[1] . '>';
			foreach ( $g[2] as $stop ) {
				$out .= sprintf( '<stop offset="%s" stop-color="%s" stop-opacity="%s"/>', (float) $stop[0], esc_attr( $stop[1] ), (float) $stop[2] );
			}
			$out .= '</' . $tag . '>';
		}
		foreach ( self::wheels() as $id => $inner ) {
			$out .= '<g id="' . esc_attr( $id ) . '">' . $inner . '</g>';
		}
		return '<svg class="adq-defs" xmlns="' . self::NS . '" width="0" height="0" aria-hidden="true" focusable="false"><defs>' . $out . '</defs></svg>';
	}
}
