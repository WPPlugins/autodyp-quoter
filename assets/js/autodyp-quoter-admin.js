/**
 * AutoDyP Quoter – settings screen: copy the shortcode, adjust all rates by a
 * percentage and load the suggested rates.
 */
( function () {
	'use strict';
	var A = window.AutoDyPQuoterAdmin;
	if ( ! A ) {
		return;
	}
	var form = document.getElementById( 'adq-settings-form' );

	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '.adq-copy' ) : null;
		if ( ! b ) {
			return;
		}
		var src = document.querySelector( b.getAttribute( 'data-copy' ) );
		if ( ! src || ! navigator.clipboard ) {
			return;
		}
		navigator.clipboard.writeText( src.textContent ).then( function () {
			var old = b.textContent;
			b.textContent = A.i18n.copied;
			setTimeout( function () {
				b.textContent = old;
			}, 1500 );
		} );
	} );

	var bulk = document.getElementById( 'adq-bulk' );
	if ( bulk && form ) {
		bulk.addEventListener( 'click', function () {
			var pct = parseFloat( document.getElementById( 'adq-bulk-pct' ).value ) || 0;
			Array.prototype.forEach.call( form.querySelectorAll( 'input[name^="adq_rate_"]' ), function ( i ) {
				if ( /_days$/.test( i.name ) ) {
					return;
				}
				i.value = Math.round( ( parseFloat( i.value ) || 0 ) * ( 1 + pct / 100 ) );
			} );
		} );
	}

	var defs = document.getElementById( 'adq-defaults' );
	if ( defs && form ) {
		defs.addEventListener( 'click', function () {
			if ( ! window.confirm( A.i18n.confirmDefaults ) ) {
				return;
			}
			Object.keys( A.defaults ).forEach( function ( part ) {
				Object.keys( A.defaults[ part ] ).forEach( function ( field ) {
					var i = form.querySelector( '[name="adq_rate_' + part + '_' + field + '"]' );
					if ( i ) {
						i.value = A.defaults[ part ][ field ];
					}
				} );
			} );
		} );
	}
} )();
