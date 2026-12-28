/**
 * AutoDyP Quoter – interactive quoter (vanilla JS).
 *
 * The visitor taps a part of the drawing, picks the damage level and sees the
 * reference range and the estimated days. The "send" buttons open the visitor's
 * own WhatsApp or email app with the quote written out; nothing is sent or stored
 * by the plugin.
 */
( function () {
	'use strict';

	var C = window.AutoDyPQuoterConfig;
	if ( ! C ) {
		return;
	}
	var T = C.i18n;

	function $( root, sel ) {
		return root.querySelector( sel );
	}
	function $$( root, sel ) {
		return Array.prototype.slice.call( root.querySelectorAll( sel ) );
	}
	function el( tag, attrs, text ) {
		var n = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			n.setAttribute( k, attrs[ k ] );
		} );
		if ( text !== undefined && text !== null ) {
			n.textContent = text;
		}
		return n;
	}
	function money( v ) {
		return window.AutoDyPQuoterCalc.money( v, C.calc );
	}
	function fmt( tpl, value ) {
		return String( tpl ).replace( '%s', value );
	}

	function App( root ) {
		var self = this;
		this.root = root;
		this.state = { view: 'left', damage: {}, calc: null, activePart: null };
		this.ui = {
			stage: $( root, '[data-adq-stage]' ),
			pop: $( root, '[data-adq-popover]' ),
			lines: $( root, '[data-adq-lines]' ),
			total: $( root, '[data-adq-total]' ),
			totalNote: $( root, '[data-adq-total-note]' ),
			days: $( root, '[data-adq-days]' ),
			wa: $( root, '[data-adq-wa]' ),
			mail: $( root, '[data-adq-mail]' ),
			error: $( root, '[data-adq-error]' ),
		};
		this.bind();
		this.setView( 'left' );
		this.paint();
		this.recalc();
		root.addEventListener( 'autodyp:change', function () {
			self.recalc();
		} );
	}

	App.prototype.bind = function () {
		var self = this;
		var ui = this.ui;

		$$( this.root, '[data-adq-view-tab]' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				self.setView( b.getAttribute( 'data-adq-view-tab' ) );
			} );
		} );
		ui.stage.addEventListener( 'click', function ( e ) {
			var t = e.target.closest( '[data-part]' );
			if ( t && ui.stage.contains( t ) ) {
				self.openPopover( t.getAttribute( 'data-part' ), e );
			}
		} );
		ui.stage.addEventListener( 'keydown', function ( e ) {
			var t = e.target.closest && e.target.closest( '.adq-part' );
			if ( t && ( e.key === 'Enter' || e.key === ' ' ) ) {
				e.preventDefault();
				self.openPopover( t.getAttribute( 'data-part' ), null, t );
			}
			if ( e.key === 'Escape' ) {
				self.closePopover();
			}
		} );
		$$( ui.pop, '[data-adq-sev]' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				self.setSeverity( self.state.activePart, b.getAttribute( 'data-adq-sev' ) );
				self.closePopover();
			} );
		} );
		$( ui.pop, '[data-adq-pop-close]' ).addEventListener( 'click', function () {
			self.closePopover();
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! ui.pop.hidden && ! ui.pop.contains( e.target ) && ! e.target.closest( '[data-part]' ) ) {
				self.closePopover();
			}
		} );
		[ ui.wa, ui.mail ].forEach( function ( a ) {
			if ( a ) {
				a.addEventListener( 'click', function ( e ) {
					if ( ! self.state.calc || ! self.state.calc.count ) {
						e.preventDefault();
						self.showError( T.needParts );
					}
				} );
			}
		} );
	};

	/* The top view always shows; the tabs pick the side view. */
	App.prototype.setView = function ( view ) {
		if ( view !== 'left' && view !== 'right' ) {
			view = 'left';
		}
		this.state.view = view;
		$$( this.root, '[data-adq-view-tab]' ).forEach( function ( b ) {
			var on = b.getAttribute( 'data-adq-view-tab' ) === view;
			b.classList.toggle( 'is-active', on );
			b.setAttribute( 'aria-selected', on ? 'true' : 'false' );
		} );
		$$( this.root, '[data-adq-view]' ).forEach( function ( v ) {
			var name = v.getAttribute( 'data-adq-view' );
			v.hidden = ! ( name === view || name === 'top' );
		} );
		this.closePopover();
	};

	App.prototype.setSeverity = function ( part, sev ) {
		if ( ! part ) {
			return;
		}
		if ( sev === 'none' ) {
			delete this.state.damage[ part ];
		} else {
			this.state.damage[ part ] = sev;
		}
		this.paint();
		this.root.dispatchEvent( new CustomEvent( 'autodyp:change', { detail: { part: part, severity: sev } } ) );
	};

	/* Syncs color and data-severity in every view, and the count badge of each side tab. */
	App.prototype.paint = function () {
		var self = this;
		$$( this.root, '.adq-part' ).forEach( function ( p ) {
			var sev = self.state.damage[ p.getAttribute( 'data-part' ) ] || 'none';
			p.setAttribute( 'data-severity', sev );
			p.setAttribute( 'fill', C.colors[ sev ] );
		} );
		$$( this.root, '[data-adq-view-tab]' ).forEach( function ( tab ) {
			var view = $( self.root, '[data-adq-view="' + tab.getAttribute( 'data-adq-view-tab' ) + '"]' );
			var seen = {};
			var n = 0;
			if ( view ) {
				$$( view, '.adq-part' ).forEach( function ( p ) {
					var k = p.getAttribute( 'data-part' );
					if ( ! seen[ k ] && p.getAttribute( 'data-severity' ) !== 'none' ) {
						seen[ k ] = 1;
						n++;
					}
				} );
			}
			var badge = $( tab, '[data-adq-badge]' );
			badge.textContent = n;
			badge.hidden = n === 0;
		} );
	};

	App.prototype.openPopover = function ( part, evt, target ) {
		var pop = this.ui.pop;
		var stage = this.ui.stage.getBoundingClientRect();
		var x;
		var y;
		this.state.activePart = part;
		if ( evt && evt.clientX ) {
			x = evt.clientX - stage.left;
			y = evt.clientY - stage.top;
		} else {
			var r = ( target || evt.target ).getBoundingClientRect();
			x = r.left + r.width / 2 - stage.left;
			y = r.top + r.height / 2 - stage.top;
		}
		pop.hidden = false;
		var pw = pop.offsetWidth;
		var ph = pop.offsetHeight;
		x = Math.max( 4, Math.min( x - pw / 2, stage.width - pw - 4 ) );
		y = y + 14 + ph > stage.height ? Math.max( 4, y - ph - 14 ) : y + 14;
		pop.style.left = x + 'px';
		pop.style.top = y + 'px';
		var sev = this.state.damage[ part ] || 'none';
		$( pop, '[data-adq-pop-title]' ).textContent = ( C.calc.labels[ part ] || part ) + ' — ' + C.calc.sev_labels[ sev ];
		$$( pop, '[data-adq-sev]' ).forEach( function ( b ) {
			b.classList.toggle( 'is-active', b.getAttribute( 'data-adq-sev' ) === sev );
		} );
		if ( ! evt || ! evt.clientX ) {
			$( pop, '[data-adq-sev]' ).focus();
		}
	};

	App.prototype.closePopover = function () {
		this.ui.pop.hidden = true;
	};

	App.prototype.showError = function ( msg ) {
		if ( this.ui.error ) {
			this.ui.error.hidden = false;
			this.ui.error.textContent = msg;
		}
	};

	App.prototype.recalc = function () {
		var c = window.AutoDyPQuoterCalc.calculate( this.state.damage, C.calc );
		var ui = this.ui;
		this.state.calc = c;
		ui.lines.innerHTML = '';
		if ( ! c.count ) {
			ui.lines.appendChild( el( 'li', { class: 'adq-lines__empty' }, T.empty ) );
			ui.total.textContent = '—';
			ui.totalNote.textContent = '';
			ui.days.hidden = true;
			this.updateLinks();
			return;
		}
		if ( ui.error ) {
			ui.error.hidden = true;
		}
		c.lines.forEach( function ( l ) {
			var li = el( 'li' );
			li.appendChild( el( 'span', null, l.label + ' (' + l.sev_label + ')' ) );
			ui.lines.appendChild( li );
		} );
		ui.total.textContent = money( c.min ) + ' – ' + money( c.max );
		ui.totalNote.textContent = '(' + ( c.display === 'net' ? T.net : T.taxIncluded ) + ')';
		ui.days.hidden = false;
		ui.days.innerHTML = '';
		ui.days.appendChild( document.createTextNode( '✓ ' ) );
		ui.days.appendChild( el( 'strong', null, c.business_days + ' ' + T.days ) );
		this.updateLinks();
	};

	/* Writes the quote into the WhatsApp and email links. */
	App.prototype.updateLinks = function () {
		var c = this.state.calc;
		var ui = this.ui;
		var text = '';
		if ( c && c.count ) {
			var rows = [ fmt( T.msgIntro, C.vehicle ) ];
			c.lines.forEach( function ( l ) {
				rows.push( '- ' + l.label + ': ' + l.sev_label );
			} );
			rows.push( fmt( T.msgRange, money( c.min ) + ' – ' + money( c.max ) + ' (' + ( c.display === 'net' ? T.net : T.taxIncluded ) + ')' ) );
			rows.push( fmt( T.msgDays, c.business_days ) );
			text = rows.join( '\n' );
		}
		if ( ui.wa ) {
			ui.wa.href = text ? 'https://wa.me/' + encodeURIComponent( C.shop.whatsapp ) + '?text=' + encodeURIComponent( text ) : '#';
		}
		if ( ui.mail ) {
			ui.mail.href = text ? 'mailto:' + C.shop.email + '?subject=' + encodeURIComponent( T.msgSubject ) + '&body=' + encodeURIComponent( text ) : '#';
		}
	};

	function boot() {
		$$( document, '[data-adq-app]' ).forEach( function ( root ) {
			if ( ! root.__adq ) {
				root.__adq = new App( root );
			}
		} );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
	window.AutoDyPQuoterBoot = boot;
} )();

/**
 * Etiquetas flotantes de daño: una píldora por pieza marcada en la vista visible, ubicada en las
 * franjas superior/inferior del escenario (sin tapar el dibujo) y unida a la pieza con una guía.
 * Módulo independiente: observa data-severity / hidden en el escenario, así no toca la app principal.
 * Cada etiqueta lleva data-part, por lo que un clic abre el mismo popover que la pieza.
 */
( function () {
	'use strict';

	var C = window.AutoDyPQuoterConfig;
	if ( ! C ) {
		return;
	}
	var NS = 'http://www.w3.org/2000/svg';
	var GAP = 8;
	var EDGE = 10;

	function svgEl( tag, attrs ) {
		var n = document.createElementNS( NS, tag );
		Object.keys( attrs ).forEach( function ( k ) {
			n.setAttribute( k, attrs[ k ] );
		} );
		return n;
	}

	function render( stage ) {
		var tags = stage.querySelector( '[data-adq-tags]' );
		var lines = stage.querySelector( '[data-adq-leaders]' );
		if ( ! tags || ! lines ) {
			return;
		}
		tags.innerHTML = '';
		while ( lines.firstChild ) {
			lines.removeChild( lines.firstChild );
		}
		var svgs = Array.prototype.slice.call( stage.querySelectorAll( '[data-adq-body]:not([hidden]) [data-adq-view]:not([hidden]) svg' ) );
		if ( ! svgs.length ) {
			return;
		}
		var sr = stage.getBoundingClientRect();
		var vr = svgs[ 0 ].getBoundingClientRect();
		if ( ! sr.width || ! vr.width ) {
			return;
		}
		var W = sr.width;
		var H = sr.height;
		var mid = vr.top - sr.top + vr.height / 2;
		var seen = {};
		var items = [];
		var parts = [];
		svgs.forEach( function ( svg, i ) {
			Array.prototype.forEach.call( svg.querySelectorAll( '.adq-part' ), function ( p ) {
				parts.push( { p: p, view: i } );
			} );
		} );
		// Una etiqueta por pieza: si sale en ambas vistas, se rotula en la lateral (la última).
		parts.sort( function ( a, b ) {
			return b.view - a.view;
		} );
		parts.forEach( function ( entry ) {
			var p = entry.p;
			var part = p.getAttribute( 'data-part' );
			var sev = p.getAttribute( 'data-severity' ) || 'none';
			var key = part;
			if ( sev === 'none' || seen[ key ] ) {
				return;
			}
			seen[ key ] = 1;
			var r = p.getBoundingClientRect();
			var tag = document.createElement( 'button' );
			tag.type = 'button';
			tag.className = 'adq-tag';
			tag.setAttribute( 'data-part', part );
			var dot = document.createElement( 'i' );
			dot.className = 'adq-dot adq-dot--' + sev;
			var name = document.createElement( 'span' );
			name.textContent = ( C.calc.labels[ part ] || part ) + ' • ';
			var em = document.createElement( 'em' );
			em.textContent = C.calc.sev_labels[ sev ] || sev;
			name.appendChild( em );
			tag.appendChild( dot );
			tag.appendChild( name );
			tags.appendChild( tag );
			items.push( {
				tag: tag,
				sev: sev,
				view: entry.view,
				cx: r.left - sr.left + r.width / 2,
				cy: r.top - sr.top + r.height / 2,
				w: tag.offsetWidth,
				h: tag.offsetHeight,
			} );
		} );

		// Reparte las etiquetas entre ambas franjas: la mitad más alta arriba, el resto abajo.
		items.sort( function ( a, b ) {
			return a.cy - b.cy;
		} );
		var half = items.length > 1 ? Math.ceil( items.length / 2 ) : ( items.length && items[ 0 ].cy < mid ? 1 : 0 );
		var split = svgs.length > 1; // Vista superior + lateral: cada vista usa su propia franja.
		[ 'top', 'bottom' ].forEach( function ( band ) {
			var group = ( split ? items.filter( function ( it ) {
				return ( it.view === 0 ) === ( band === 'top' );
			} ) : band === 'top' ? items.slice( 0, half ) : items.slice( half ) ).sort( function ( a, b ) {
				return a.cx - b.cx;
			} );
			var row = 0;
			var right = -Infinity;
			group.forEach( function ( it ) {
				var x = Math.max( EDGE, Math.min( it.cx - it.w / 2, W - it.w - EDGE ) );
				if ( x < right + GAP ) {
					x = right + GAP;
				}
				if ( x + it.w > W - EDGE ) {
					row++;
					x = Math.max( EDGE, Math.min( it.cx - it.w / 2, W - it.w - EDGE ) );
				}
				right = x + it.w;
				var y = band === 'top' ? EDGE + row * ( it.h + 6 ) : H - EDGE - it.h - row * ( it.h + 6 );
				it.tag.style.left = x + 'px';
				it.tag.style.top = y + 'px';
				var ax = Math.max( x + 12, Math.min( it.cx, x + it.w - 12 ) );
				var ay = band === 'top' ? y + it.h : y;
				lines.appendChild( svgEl( 'line', { x1: ax, y1: ay, x2: it.cx, y2: it.cy } ) );
				lines.appendChild( svgEl( 'circle', { cx: it.cx, cy: it.cy, r: 3.5, fill: C.colors[ it.sev ] || '#94a3b8' } ) );
			} );
		} );
	}

	function attach( stage ) {
		if ( stage.__adqTags ) {
			return;
		}
		stage.__adqTags = true;
		var queued = false;
		function schedule() {
			if ( queued ) {
				return;
			}
			queued = true;
			window.requestAnimationFrame( function () {
				queued = false;
				render( stage );
			} );
		}
		new MutationObserver( schedule ).observe( stage, { subtree: true, attributes: true, attributeFilter: [ 'data-severity', 'hidden' ] } );
		window.addEventListener( 'resize', schedule );
		if ( window.ResizeObserver ) {
			new ResizeObserver( schedule ).observe( stage );
		}
		schedule();
	}

	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-adq-app] [data-adq-stage]' ), attach );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
	var prevBoot = window.AutoDyPQuoterBoot;
	window.AutoDyPQuoterBoot = function () {
		if ( prevBoot ) {
			prevBoot();
		}
		boot();
	};
} )();
