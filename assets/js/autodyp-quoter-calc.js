/**
 * AutoDyP Quoter – price calculation in the browser.
 *
 * Range = (sum of the part rates for each damage level + tax) ± margin, rounded.
 * Days  = ceil( sum of part days × damage factor ) + base days.
 */
( function ( root ) {
	'use strict';

	function num( v ) {
		v = parseFloat( v );
		return isFinite( v ) ? v : 0;
	}

	function roundTo( v, step ) {
		return step > 0 ? Math.round( v / step ) * step : Math.round( v * 100 ) / 100;
	}

	function money( v, s ) {
		var d = s.decimals || 0;
		var parts = Math.abs( v ).toFixed( d ).split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, '.' );
		return ( v < 0 ? '-' : '' ) + ( s.currency_symbol || '$' ) + parts.join( ',' );
	}

	/**
	 * @param {Object} damage Map part => damage level (paint|dent|heavy).
	 * @param {Object} s      Settings (AutoDyPQuoterConfig.calc).
	 * @return {Object}
	 */
	function calculate( damage, s ) {
		var lines = [];
		var subtotal = 0;
		var daysSum = 0;

		Object.keys( damage || {} ).forEach( function ( part ) {
			var sev = damage[ part ];
			var r = s.rates[ part ];
			if ( ! r || ! sev || sev === 'none' ) {
				return;
			}
			var amount = num( r[ sev + '_net' ] );
			var days = num( r.days ) * num( s.day_factors[ sev ] || 1 );
			lines.push( {
				part: part,
				label: s.labels[ part ] || part,
				sev_label: s.sev_labels[ sev ] || sev,
			} );
			subtotal += amount;
			daysSum += days;
		} );

		var tax = Math.round( subtotal * num( s.tax_rate ) ) / 100;
		var shown = s.price_display === 'net' ? subtotal : subtotal + tax;
		var m = num( s.margin ) / 100;
		return {
			lines: lines,
			count: lines.length,
			display: s.price_display,
			min: roundTo( shown * ( 1 - m ), num( s.round_to ) ),
			max: roundTo( shown * ( 1 + m ), num( s.round_to ) ),
			business_days: lines.length ? Math.ceil( daysSum ) + num( s.base_days ) : 0,
		};
	}

	root.AutoDyPQuoterCalc = { calculate: calculate, money: money };
} )( window );
