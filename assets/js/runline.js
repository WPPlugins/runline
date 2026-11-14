/**
 * Runline – the bars on the site (and in the editor previews):
 * - scrolling: as many copies as the screen needs, speed in pixels per second (the same for short and long texts);
 * - vertical ticker: the same, upwards, at a third of the speed;
 * - one by one (fade, slide up, typewriter): a message every few seconds;
 * - close button, pause on touch, countdown timers, coupon "Copy" button, free shipping progress (WooCommerce cart),
 *   moving the fixed header of the theme below the bars;
 * - visitors who asked for less motion see one message at a time, without animation.
 * No jQuery. window.runlineInit( root ) sets up the bars inside root (used by the previews).
 */
( function () {
	'use strict';

	var phone = window.matchMedia( '(max-width: 767px)' );
	var calm = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var CYCLE = [ 'fade', 'slide', 'typewriter' ];

	function closeKey( bar ) {
		return 'runline-closed-' + bar.getAttribute( 'data-key' );
	}

	function isPreview( bar ) {
		return !! bar.closest( '.runline-preview, .runline-block, .runline-design__thumb' );
	}

	function isPhone( bar ) {
		return phone.matches || !! bar.closest( '.runline-preview--phone' );
	}

	function modeOf( bar ) {
		var m = /runline--mode-([a-z]+)/.exec( bar.className );
		return m ? m[ 1 ] : 'marquee';
	}

	function hideBar( bar ) {
		bar.hidden = true;
		var spacer = bar.ownerDocument.getElementById( bar.id + '-spacer' );
		if ( spacer ) {
			spacer.hidden = true;
		}
	}

	function makeCopy( group ) {
		var copy = group.cloneNode( true );
		copy.setAttribute( 'aria-hidden', 'true' );
		copy.querySelectorAll( 'a' ).forEach( function ( link ) {
			link.setAttribute( 'tabindex', '-1' );
		} );
		return copy;
	}

	function paused( bar ) {
		return bar.matches( ':hover' ) || bar.contains( bar.ownerDocument.activeElement ) || bar.classList.contains( 'is-paused' );
	}

	/* One by one: one message at a time, the next one every few seconds (fade, slide up, typewriter, calm). */
	function stopCycle( bar ) {
		if ( bar.runlineTimer ) {
			clearInterval( bar.runlineTimer );
			bar.runlineTimer = null;
		}
		bar.classList.remove( 'runline--cycle' );
	}

	function typeIn( item ) {
		var text = item.querySelector( '.runline__text' );
		if ( ! text || calm.matches ) {
			return;
		}
		if ( undefined === text.runlineHtml ) {
			text.runlineHtml = text.innerHTML;
		}
		var full = text.textContent;
		var shown = 0;
		clearInterval( text.runlineTyping );
		text.textContent = '';
		item.classList.add( 'is-typing' );
		text.runlineTyping = setInterval( function () {
			shown++;
			text.textContent = full.slice( 0, shown );
			if ( shown >= full.length ) {
				clearInterval( text.runlineTyping );
				// Links and formatting come back when the whole text is there.
				text.innerHTML = text.runlineHtml;
				item.classList.remove( 'is-typing' );
			}
		}, 45 );
	}

	function show( bar, items, index ) {
		items.forEach( function ( item, i ) {
			item.classList.toggle( 'is-current', i === index );
		} );
		// Start the entrance animation again.
		var item = items[ index ];
		item.classList.remove( 'is-in' );
		void item.offsetWidth;
		item.classList.add( 'is-in' );
		if ( 'typewriter' === modeOf( bar ) ) {
			typeIn( item );
		}
	}

	function startCycle( bar, group ) {
		var items = Array.prototype.slice.call( group.querySelectorAll( '.runline__item' ) );
		if ( ! items.length ) {
			return;
		}
		bar.classList.add( 'runline--cycle' );
		if ( bar.runlineTimer ) {
			return;
		}
		var index = 0;
		show( bar, items, 0 );
		if ( items.length < 2 ) {
			return;
		}
		var seconds = parseFloat( bar.getAttribute( 'data-interval' ) ) || 4;
		bar.runlineTimer = setInterval( function () {
			if ( paused( bar ) ) {
				return;
			}
			index = ( index + 1 ) % items.length;
			show( bar, items, index );
		}, seconds * 1000 );
	}

	function layout( bar ) {
		var track = bar.querySelector( '.runline__track' );
		var viewport = bar.querySelector( '.runline__viewport' );
		if ( ! track || ! viewport || bar.hidden ) {
			return;
		}
		var groups = track.querySelectorAll( '.runline__group' );
		var first = groups[ 0 ];
		var mode = modeOf( bar );

		if ( 'static' === mode ) {
			return;
		}
		if ( calm.matches || -1 !== CYCLE.indexOf( mode ) ) {
			startCycle( bar, first );
			return;
		}
		stopCycle( bar );

		var vertical = 'vertical' === mode;
		var box = first.getBoundingClientRect();
		var size = vertical ? box.height : box.width;
		if ( ! size ) {
			return;
		}
		// Enough copies to cover the place plus one that slides in.
		var room = vertical ? viewport.getBoundingClientRect().height : viewport.getBoundingClientRect().width;
		var need = Math.max( 2, Math.ceil( room / size ) + 1 );
		for ( var i = groups.length; i < need; i++ ) {
			track.appendChild( makeCopy( first ) );
		}
		for ( var j = groups.length - 1; j >= need; j-- ) {
			track.removeChild( groups[ j ] );
		}

		var speed = parseFloat( bar.getAttribute( isPhone( bar ) ? 'data-speed-m' : 'data-speed' ) ) || 60;
		if ( vertical ) {
			speed = speed / 3;
		}
		var shift = -Math.round( size * 100 ) / 100 + 'px';
		var duration = ( size / speed ).toFixed( 2 ) + 's';
		if ( bar.style.getPropertyValue( '--rl-shift' ) === shift && bar.style.getPropertyValue( '--rl-dur' ) === duration ) {
			return;
		}
		bar.style.setProperty( '--rl-shift', shift );
		bar.style.setProperty( '--rl-dur', duration );
		// Some browsers keep the old values in a running animation: start it again.
		track.style.animation = 'none';
		void track.offsetWidth;
		track.style.animation = '';
	}

	/* Coupon: copy the code. */
	function copyText( text, done ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done, done );
			return;
		}
		var area = document.createElement( 'textarea' );
		area.value = text;
		area.setAttribute( 'readonly', '' );
		area.style.position = 'fixed';
		area.style.opacity = '0';
		document.body.appendChild( area );
		area.select();
		try {
			document.execCommand( 'copy' );
		} catch ( e ) {}
		document.body.removeChild( area );
		done();
	}

	/* Free shipping: how much is left, from the WooCommerce cart (Store API). One request per page. */
	var cartRequest = null;
	function cart( url, fresh ) {
		if ( ! cartRequest || fresh ) {
			cartRequest = window.fetch ? fetch( url, { credentials: 'same-origin' } ).then( function ( r ) {
				return r.json();
			} ) : Promise.reject();
		}
		return cartRequest;
	}

	function money( amount, fmt ) {
		if ( ! fmt ) {
			return String( Math.round( amount * 100 ) / 100 );
		}
		var parts = Math.abs( amount ).toFixed( fmt.decimals ).split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, fmt.thou );
		var number = parts.join( fmt.dec );
		return fmt.format.replace( '%1$s', fmt.symbol ).replace( '%2$s', number );
	}

	function shipping( bar, fresh ) {
		var data;
		try {
			data = JSON.parse( bar.getAttribute( 'data-ship' ) || 'null' );
		} catch ( e ) {}
		if ( ! data || isPreview( bar ) ) {
			return;
		}
		cart( data.cart, fresh )
			.then( function ( c ) {
				var t = c.totals;
				var total = ( parseInt( t.total_items, 10 ) + parseInt( t.total_items_tax || 0, 10 ) ) / Math.pow( 10, t.currency_minor_unit );
				var left = Math.max( 0, data.t - total );
				var leftText = money( left, data.fmt );
				var block = bar.querySelector( '.runline__ship-text' );
				if ( block ) {
					var parts = ( left > 0 ? data.before : data.after ).split( '{free_shipping_left}' );
					block.textContent = '';
					parts.forEach( function ( part, i ) {
						if ( i ) {
							var span = document.createElement( 'span' );
							span.className = 'runline__fsleft';
							span.textContent = leftText;
							block.appendChild( span );
						}
						block.appendChild( document.createTextNode( part ) );
					} );
				}
				bar.querySelectorAll( '.runline__fsleft' ).forEach( function ( span ) {
					span.textContent = leftText;
				} );
				bar.classList.toggle( 'is-free-shipping', ! left );
				var line = bar.querySelector( '.runline__progress i' );
				if ( line ) {
					line.style.width = Math.min( 100, Math.round( ( 100 * total ) / data.t ) ) + '%';
				}
			} )
			.catch( function () {} );
	}

	function refreshShipping() {
		document.querySelectorAll( '.runline[data-ship]' ).forEach( function ( bar, i ) {
			shipping( bar, 0 === i );
		} );
	}

	/* The fixed header of the theme goes below the top bars (Settings → "Move the fixed header"). */
	var headers = null;
	var scanned = 0;
	// Many headers (Elementor "Sticky", themes) become fixed only after some scrolling, so the page is looked at
	// again from time to time; headers found once stay in the list.
	function findHeaders() {
		headers = headers || [];
		scanned = Date.now();
		document.querySelectorAll( 'header, [class*="header"], [class*="sticky"], [id*="header"], nav' ).forEach( function ( el ) {
			if ( el.closest( '.runline-stack' ) || el.closest( '#wpadminbar' ) || headers.some( function ( h ) {
				return h.contains( el ) || el.contains( h );
			} ) ) {
				return;
			}
			var style = getComputedStyle( el );
			if ( 'fixed' === style.position || 'sticky' === style.position ) {
				var rect = el.getBoundingClientRect();
				if ( rect.width >= window.innerWidth * 0.6 && rect.height < 250 ) {
					headers.push( el );
				}
			}
		} );
	}

	function pushHeaders() {
		var stack = document.querySelector( '.runline-stack--push' );
		if ( ! stack ) {
			return;
		}
		if ( null === headers || Date.now() - scanned > 500 ) {
			findHeaders();
		}
		var bar = document.getElementById( 'wpadminbar' );
		var adminBar = bar && 'fixed' === getComputedStyle( bar ).position ? bar.offsetHeight : 0;
		var rect = stack.getBoundingClientRect();
		var below = Math.max( adminBar, Math.round( rect.bottom ) );
		headers.forEach( function ( el ) {
			var style = getComputedStyle( el );
			if ( 'fixed' !== style.position && 'sticky' !== style.position ) {
				el.style.removeProperty( 'top' );
				return;
			}
			el.style.setProperty( 'top', below + 'px', 'important' );
		} );
	}

	/* "Keep at the top while scrolling" uses position: sticky. Themes that hide overflow on both <html> and <body>
	   (common with Elementor) turn <body> into a scroll box, and sticky stops working there. Then the stack becomes
	   fixed, with a placeholder of its height left in the page. */
	function stickyBroken( stack ) {
		var root = document.documentElement;
		var visible = function ( style ) {
			return /^(visible|clip)$/.test( style.overflowX ) && /^(visible|clip)$/.test( style.overflowY );
		};
		for ( var el = stack.parentElement; el && el !== root; el = el.parentElement ) {
			var style = getComputedStyle( el );
			// <body> only passes its overflow to the window while <html> keeps the default.
			if ( ! visible( style ) && ! ( el === document.body && visible( getComputedStyle( root ) ) ) ) {
				return true;
			}
		}
		return false;
	}

	/* A header of the theme with a higher z-index (Elementor uses 9999) would slide over the bar kept at the top while
	   the page scrolls. The bar is lifted just above such a header — only on those sites, and below the admin bar. */
	function liftSticky() {
		var stack = document.querySelector( '.runline-stack--sticky' );
		if ( ! stack ) {
			return;
		}
		var own = parseInt( getComputedStyle( stack ).zIndex, 10 ) || 0;
		var top = 0;
		document.querySelectorAll( 'header, [class*="header"], [class*="sticky"], [id*="header"], nav' ).forEach( function ( el ) {
			if ( el.closest( '.runline-stack' ) || el.closest( '#wpadminbar' ) ) {
				return;
			}
			var style = getComputedStyle( el );
			var z = parseInt( style.zIndex, 10 );
			if ( 'static' === style.position || ! ( z >= own ) ) {
				return;
			}
			var rect = el.getBoundingClientRect();
			if ( rect.width >= window.innerWidth * 0.6 && rect.top + window.scrollY < 400 ) {
				top = Math.max( top, z );
			}
		} );
		if ( top ) {
			stack.style.zIndex = String( Math.min( 99990, top + 1 ) );
		}
	}

	function fixSticky() {
		var stack = document.querySelector( '.runline-stack--sticky' );
		if ( ! stack || stack.classList.contains( 'runline-stack--fixed' ) || ! stickyBroken( stack ) ) {
			return;
		}
		var place = document.createElement( 'div' );
		place.className = 'runline-stack-place';
		place.setAttribute( 'aria-hidden', 'true' );
		stack.parentNode.insertBefore( place, stack );
		stack.classList.add( 'runline-stack--fixed' );
		var size = function () {
			place.style.height = stack.offsetHeight + 'px';
		};
		size();
		if ( window.ResizeObserver ) {
			new ResizeObserver( size ).observe( stack );
		} else {
			window.addEventListener( 'resize', size );
		}
	}

	/* Statistics: a note to the site when a link, the button or the coupon is clicked, and — once per browser session
	   for each bar — when a bar is shown. The views of all bars of a page go in one request. */
	var views = [];
	var viewsUrl = '';
	var viewsTimer = 0;

	function send( url, data ) {
		var body = JSON.stringify( data );
		if ( navigator.sendBeacon && navigator.sendBeacon( url, new Blob( [ body ], { type: 'application/json' } ) ) ) {
			return;
		}
		if ( window.fetch ) {
			fetch( url, { method: 'POST', body: body, keepalive: true, headers: { 'Content-Type': 'application/json' } } ).catch( function () {} );
		}
	}

	function note( bar, type ) {
		var url = bar.getAttribute( 'data-track' );
		if ( ! url || isPreview( bar ) ) {
			return;
		}
		var id = parseInt( bar.getAttribute( 'data-bar' ), 10 );
		var variant = bar.getAttribute( 'data-variant' ) || 'a';
		if ( 'click' === type ) {
			send( url, { bar: id, type: 'click', variant: variant } );
			return;
		}
		// No session storage (private mode, blocked): no view note at all rather than one on every page.
		try {
			if ( sessionStorage.getItem( 'runline-seen-' + id ) ) {
				return;
			}
			sessionStorage.setItem( 'runline-seen-' + id, '1' );
		} catch ( e ) {
			return;
		}
		views.push( { bar: id, variant: variant } );
		viewsUrl = url;
		clearTimeout( viewsTimer );
		viewsTimer = setTimeout( function () {
			while ( views.length ) {
				send( viewsUrl, { type: 'view', bars: views.splice( 0, 10 ) } );
			}
		}, 300 );
	}

	function setup( bar ) {
		if ( bar.runlineReady ) {
			layout( bar );
			return;
		}
		bar.runlineReady = true;
		if ( ! bar.hidden ) {
			note( bar, 'view' );
		}
		bar.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( 'a, .runline__copy' ) ) {
				note( bar, 'click' );
			}
		} );

		var close = bar.querySelector( '.runline__close' );
		if ( close ) {
			close.addEventListener( 'click', function () {
				if ( isPreview( bar ) ) {
					return;
				}
				hideBar( bar );
				try {
					// The time of closing: the bar comes back after the "hide for … days" of its settings.
					localStorage.setItem( closeKey( bar ), String( Date.now() ) );
				} catch ( e ) {}
				pushHeaders();
			} );
		}

		var form = bar.querySelector( '.runline__signup' );
		if ( form ) {
			form.addEventListener( 'submit', function ( event ) {
				event.preventDefault();
				var msg = form.querySelector( '.runline__signup-msg' );
				var email = form.querySelector( 'input[type="email"]' );
				var consent = form.querySelector( 'input[name="consent"]' );
				var url = form.getAttribute( 'data-url' );
				if ( ! url ) {
					return; // Editor preview.
				}
				if ( ! email.checkValidity() || ( consent && ! consent.checked ) ) {
					( consent && ! consent.checked && email.checkValidity() ? consent : email ).reportValidity();
					return;
				}
				form.classList.add( 'is-busy' );
				fetch( url, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify( {
						bar: parseInt( form.getAttribute( 'data-bar' ), 10 ),
						email: email.value,
						consent: !! ( consent && consent.checked ),
						website: form.querySelector( '.runline__hp' ).value,
					} ),
				} )
					.then( function ( r ) {
						return r.json().then( function ( data ) {
							return { ok: r.ok, data: data };
						} );
					} )
					.then( function ( res ) {
						form.classList.remove( 'is-busy' );
						if ( ! res.ok ) {
							msg.textContent = ( res.data && res.data.message ) || '';
							return;
						}
						msg.textContent = msg.getAttribute( 'data-ok' );
						form.classList.add( 'is-done' );
						note( bar, 'click' );
						try {
							localStorage.setItem( 'runline-subscribed-' + form.getAttribute( 'data-bar' ), '1' );
						} catch ( e ) {}
					} )
					.catch( function () {
						form.classList.remove( 'is-busy' );
					} );
			} );
		}

		var copy = bar.querySelector( '.runline__copy' );
		if ( copy ) {
			copy.addEventListener( 'click', function () {
				var label = copy.textContent;
				copyText( copy.getAttribute( 'data-code' ), function () {
					copy.textContent = copy.getAttribute( 'data-copied' ) || label;
					copy.classList.add( 'is-copied' );
					setTimeout( function () {
						copy.textContent = label;
						copy.classList.remove( 'is-copied' );
					}, 2000 );
				} );
			} );
		}

		// Touch screens have no hover: a tap on the bar (not on a link or button) stops and starts it.
		bar.addEventListener( 'pointerup', function ( event ) {
			if ( 'touch' === event.pointerType && ! event.target.closest( 'a, button' ) ) {
				bar.classList.toggle( 'is-paused' );
			}
		} );

		if ( window.ResizeObserver ) {
			var frame = 0;
			bar.runlineObserver = new ResizeObserver( function () {
				cancelAnimationFrame( frame );
				frame = requestAnimationFrame( function () {
					layout( bar );
				} );
			} );
			bar.runlineObserver.observe( bar );
			var viewport = bar.querySelector( '.runline__viewport' );
			if ( viewport ) {
				bar.runlineObserver.observe( viewport );
			}
		}
		layout( bar );
		shipping( bar, false );
	}

	function init( root ) {
		root = root || document;
		// Bars printed before the checker was on the page (found late): check them now.
		if ( window.runlineGate ) {
			root.querySelectorAll( '.runline[data-gate]' ).forEach( function ( bar ) {
				window.runlineGate( bar.id );
			} );
		}
		root.querySelectorAll( '.runline' ).forEach( setup );
		startTimers( root );
	}

	function relayout() {
		document.querySelectorAll( '.runline' ).forEach( function ( bar ) {
			stopCycle( bar );
			layout( bar );
		} );
	}

	/* Countdown: every second, all timers of the page. */
	function countdownText( seconds, daysFormat ) {
		var pad = function ( n ) {
			return ( n < 10 ? '0' : '' ) + n;
		};
		var days = Math.floor( seconds / 86400 );
		var time = pad( Math.floor( ( seconds % 86400 ) / 3600 ) ) + ':' + pad( Math.floor( ( seconds % 3600 ) / 60 ) ) + ':' + pad( seconds % 60 );
		return days ? ( daysFormat || '%dd' ).replace( '%d', days ) + ' ' + time : time;
	}

	// Documents with timers: this page, and the block editor's frame when a preview is set up there.
	var docs = [ document ];
	var timer = 0;

	function tick() {
		var now = Date.now();
		var timers = [];
		docs.forEach( function ( doc ) {
			timers = timers.concat( Array.prototype.slice.call( doc.querySelectorAll( '.runline__cd[data-end]' ) ) );
		} );
		timers.forEach( function ( cd ) {
			var left = Math.max( 0, Math.floor( ( parseInt( cd.getAttribute( 'data-end' ), 10 ) - now ) / 1000 ) );
			var after = cd.getAttribute( 'data-after' );
			var text = left > 0 || ! after ? countdownText( left, cd.getAttribute( 'data-d' ) ) : after;
			if ( cd.textContent !== text ) {
				cd.textContent = text;
			}
			if ( ! left && ! after ) {
				// Ended and "hide the bar" chosen (never in the previews).
				var bar = cd.closest( '.runline' );
				if ( bar && ! isPreview( bar ) ) {
					hideBar( bar );
				}
			}
		} );
	}

	function startTimers( root ) {
		var doc = root.ownerDocument || root;
		if ( -1 === docs.indexOf( doc ) ) {
			docs.push( doc );
		}
		if ( ! timer && root.querySelector( '.runline__cd' ) ) {
			tick();
			timer = setInterval( tick, 1000 );
		}
	}

	window.runlineInit = init;

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
			fixSticky();
			liftSticky();
			pushHeaders();
		} );
	} else {
		init();
		fixSticky();
		liftSticky();
		pushHeaders();
	}
	// Web fonts change the width of the text.
	if ( document.fonts && document.fonts.ready ) {
		document.fonts.ready.then( relayout );
	}
	[ phone, calm ].forEach( function ( query ) {
		if ( query.addEventListener ) {
			query.addEventListener( 'change', relayout );
		}
	} );
	if ( document.querySelector( '.runline-stack--push' ) ) {
		var ticking = false;
		var onScroll = function () {
			if ( ! ticking ) {
				ticking = true;
				requestAnimationFrame( function () {
					ticking = false;
					pushHeaders();
				} );
			}
		};
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', function () {
			headers = null;
			onScroll();
		} );
	}
	// The cart changed (classic and block themes): recount free shipping.
	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'added_to_cart removed_from_cart updated_cart_totals updated_checkout wc_fragments_refreshed', refreshShipping );
	}
	document.addEventListener( 'wc-blocks_added_to_cart', refreshShipping );
	document.addEventListener( 'wc-blocks_removed_from_cart', refreshShipping );
}() );
