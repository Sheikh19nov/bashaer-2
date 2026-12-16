/**
 * File ui.js.
 *
 * Small site-wide interactions: toasts, back to top, scroll reveal, closing
 * native dialogs from their backdrop, carousel arrows and the mobile sticky
 * add-to-cart bar. Everything here is progressive; the page works without it.
 */
( function() {
	'use strict';

	var motionQuery = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	/* ------------------------------------------------------------------ *
	 * Toasts
	 * ------------------------------------------------------------------ */

	var toastRegion = null;

	function region() {
		if ( ! toastRegion ) {
			toastRegion = document.createElement( 'div' );
			toastRegion.className = 'bsh-toasts';
			toastRegion.setAttribute( 'role', 'status' );
			toastRegion.setAttribute( 'aria-live', 'polite' );
		}

		// A modal dialog sits in the top layer, so the toast has to live inside it to be seen.
		var host = document.querySelector( 'dialog[open]' ) || document.body;

		if ( toastRegion.parentNode !== host ) {
			host.appendChild( toastRegion );
		}

		return toastRegion;
	}

	/**
	 * Show a short confirmation.
	 *
	 * @param {string} message           Text to show.
	 * @param {Object} [options]         Options.
	 * @param {string} [options.action]  Label for an optional action button.
	 * @param {Function} [options.onAction] Called when the action is pressed.
	 */
	window.bshToast = function( message, options ) {
		var settings = options || {};
		var host = region();
		var toast = document.createElement( 'div' );
		var text = document.createElement( 'span' );

		toast.className = 'bsh-toast';
		toast.innerHTML = '<svg class="bsh-toast-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		text.textContent = message;
		toast.appendChild( text );

		if ( settings.action && 'function' === typeof settings.onAction ) {
			var action = document.createElement( 'button' );
			action.type = 'button';
			action.className = 'bsh-toast-action';
			action.textContent = settings.action;
			action.addEventListener( 'click', function() {
				dismiss();
				settings.onAction();
			} );
			toast.appendChild( action );
		}

		while ( host.children.length > 2 ) {
			host.removeChild( host.firstChild );
		}

		host.appendChild( toast );

		var timer = window.setTimeout( dismiss, 3200 );

		function dismiss() {
			window.clearTimeout( timer );
			toast.classList.add( 'is-leaving' );
			window.setTimeout( function() {
				if ( toast.parentNode ) {
					toast.parentNode.removeChild( toast );
				}
			}, motionQuery.matches ? 0 : 220 );
		}
	};

	/* ------------------------------------------------------------------ *
	 * Native dialogs: close from the backdrop through each dialog's own
	 * close control, so its focus handling still runs.
	 * ------------------------------------------------------------------ */

	document.addEventListener( 'click', function( event ) {
		var dialog = event.target;

		if ( ! dialog || 'DIALOG' !== dialog.tagName || ! dialog.open ) {
			return;
		}

		var rect = dialog.getBoundingClientRect();
		var outside = event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom;

		// Keyboard "clicks" report 0,0 and must not count as a backdrop press.
		if ( 0 === event.clientX && 0 === event.clientY ) {
			return;
		}

		if ( ! outside && ! dialog.classList.contains( 'bsh-lightbox' ) ) {
			return;
		}

		var closer = dialog.querySelector( '[data-bsh-minicart-close], [data-bsh-saved-close], [data-bsh-lightbox-close]' );

		if ( closer ) {
			closer.click();
		} else {
			dialog.close();
		}
	} );

	/* ------------------------------------------------------------------ *
	 * Back to top, with a ring that fills as the page is read.
	 * ------------------------------------------------------------------ */

	var toTop = document.querySelector( '[data-bsh-to-top]' );
	var ticking = false;

	function onScroll() {
		ticking = false;

		if ( ! toTop ) {
			return;
		}

		var max = document.documentElement.scrollHeight - window.innerHeight;
		var progress = max > 0 ? Math.min( 1, window.scrollY / max ) : 0;

		toTop.classList.toggle( 'is-visible', window.scrollY > window.innerHeight * 0.9 );
		toTop.style.setProperty( '--bsh-progress', progress.toFixed( 3 ) );
	}

	if ( toTop ) {
		window.addEventListener( 'scroll', function() {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( onScroll );
			}
		}, { passive: true } );

		toTop.addEventListener( 'click', function() {
			window.scrollTo( { top: 0, behavior: motionQuery.matches ? 'auto' : 'smooth' } );

			var target = document.getElementById( 'primary' ) || document.body;

			if ( target.focus ) {
				target.setAttribute( 'tabindex', '-1' );
				target.focus( { preventScroll: true } );
			}
		} );

		onScroll();
	}

	/* ------------------------------------------------------------------ *
	 * Scroll reveal. Only elements that start below the fold are hidden,
	 * so nothing the visitor can already see ever flashes.
	 * ------------------------------------------------------------------ */

	function initReveal() {
		if ( motionQuery.matches || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}

		var observer = new window.IntersectionObserver( function( entries ) {
			var batch = 0;

			entries.forEach( function( entry ) {
				if ( ! entry.isIntersecting ) {
					return;
				}

				entry.target.style.transitionDelay = Math.min( batch, 5 ) * 70 + 'ms';
				entry.target.classList.add( 'is-in' );
				observer.unobserve( entry.target );
				batch++;
			} );
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0 } );

		var fold = window.innerHeight;

		Array.prototype.forEach.call(
			document.querySelectorAll( '[data-bsh-reveal], [data-bsh-products] > li, .bsh-scroller-item, .bsh-section-head, .bsh-catalog-head, .bsh-catalog-sub' ),
			function( element ) {
				var box = element.getBoundingClientRect();

				/* A block taller than the window can never fill the old 8%
				   threshold, so it stayed invisible for its whole height. */
				if ( box.height > fold ) {
					return;
				}

				if ( box.top > fold ) {
					element.classList.add( 'bsh-reveal' );
					observer.observe( element );
				}
			}
		);
	}

	/* ------------------------------------------------------------------ *
	 * Tabs. Markup ships as links to sections that are all visible; this
	 * turns each [data-bsh-tabs] list into a tablist and shows one panel.
	 * ------------------------------------------------------------------ */

	function initTabs() {
		var target = window.location.hash ? document.getElementById( window.location.hash.slice( 1 ) ) : null;

		Array.prototype.forEach.call( document.querySelectorAll( '[data-bsh-tabs]' ), function( list ) {
			var tabs = [];
			var panels = [];

			Array.prototype.forEach.call( list.querySelectorAll( '[data-bsh-tab]' ), function( tab ) {
				var panel = document.getElementById( ( tab.getAttribute( 'href' ) || '' ).slice( 1 ) );

				if ( panel ) {
					tabs.push( tab );
					panels.push( panel );
				}
			} );

			if ( tabs.length < 2 ) {
				return;
			}

			var current = 0;

			function select( index, animate ) {
				var forward = index > current;

				tabs.forEach( function( tab, i ) {
					var on = i === index;

					tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
					tab.setAttribute( 'tabindex', on ? '0' : '-1' );
					tab.classList.toggle( 'is-active', on );
					panels[ i ].hidden = ! on;
				} );

				var panel = panels[ index ];

				if ( animate && ! motionQuery.matches && index !== current ) {
					panel.classList.remove( 'is-entering' );
					panel.setAttribute( 'data-bsh-from', forward ? 'next' : 'prev' );
					void panel.offsetWidth;
					panel.classList.add( 'is-entering' );
				}

				Array.prototype.forEach.call( panel.querySelectorAll( '[data-bsh-scroller-track]' ), function( track ) {
					track.scrollLeft = 0;
				} );

				current = index;
				window.dispatchEvent( new window.Event( 'resize' ) );
			}

			list.setAttribute( 'role', 'tablist' );

			tabs.forEach( function( tab, i ) {
				var panel = panels[ i ];

				tab.id = tab.id || panel.id + '-tab';
				tab.setAttribute( 'role', 'tab' );
				tab.setAttribute( 'aria-controls', panel.id );
				panel.setAttribute( 'role', 'tabpanel' );
				panel.setAttribute( 'aria-labelledby', tab.id );
				panel.classList.add( 'is-tabbed' );

				panel.addEventListener( 'animationend', function() {
					panel.classList.remove( 'is-entering' );
				} );

				tab.addEventListener( 'click', function( event ) {
					event.preventDefault();
					select( i, true );
				} );

				tab.addEventListener( 'keydown', function( event ) {
					var keys = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 };

					if ( ! ( event.key in keys ) ) {
						return;
					}

					event.preventDefault();

					var next = ( keys[ event.key ] + tabs.length ) % tabs.length;

					select( next, true );
					tabs[ next ].focus();
				} );
			} );

			var start = 0;

			if ( target ) {
				panels.forEach( function( panel, i ) {
					if ( panel === target || panel.contains( target ) ) {
						start = i;
					}
				} );
			}

			current = start;
			select( start, false );
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Tilt: cards and tiles lean toward a fine pointer.
	 * ------------------------------------------------------------------ */

	function initTilt() {
		if ( motionQuery.matches || ! window.matchMedia( '(hover: hover) and (pointer: fine)' ).matches ) {
			return;
		}

		var active = null;
		var frame = 0;
		var last = null;

		function release( element ) {
			element.classList.remove( 'is-tilting' );
			element.style.removeProperty( '--tilt-x' );
			element.style.removeProperty( '--tilt-y' );
		}

		function apply() {
			frame = 0;

			if ( ! active || ! last ) {
				return;
			}

			var rect = active.getBoundingClientRect();
			var x = ( last.clientX - rect.left ) / rect.width - 0.5;
			var y = ( last.clientY - rect.top ) / rect.height - 0.5;

			active.classList.add( 'is-tilting' );
			active.style.setProperty( '--tilt-x', ( -y * 7 ).toFixed( 2 ) + 'deg' );
			active.style.setProperty( '--tilt-y', ( x * 9 ).toFixed( 2 ) + 'deg' );
		}

		document.addEventListener( 'pointermove', function( event ) {
			var element = event.target.closest ? event.target.closest( '[data-bsh-tilt], .bsh-depts .bsh-card' ) : null;

			if ( element !== active ) {
				if ( active ) {
					release( active );
				}

				active = element;
			}

			last = event;

			if ( active && ! frame ) {
				frame = window.requestAnimationFrame( apply );
			}
		}, { passive: true } );

		document.documentElement.addEventListener( 'pointerleave', function() {
			if ( active ) {
				release( active );
				active = null;
			}
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Carousel arrows for horizontal scrollers.
	 * ------------------------------------------------------------------ */

	function initScrollers() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-bsh-scroller]' ), function( wrap ) {
			var track = wrap.querySelector( '[data-bsh-scroller-track]' );
			var prev = wrap.querySelector( '[data-bsh-scroller-prev]' );
			var next = wrap.querySelector( '[data-bsh-scroller-next]' );

			if ( ! track || ! prev || ! next ) {
				return;
			}

			function sync() {
				var max = track.scrollWidth - track.clientWidth - 2;
				var rtl = 'rtl' === window.getComputedStyle( track ).direction;
				var position = Math.abs( track.scrollLeft );

				prev.disabled = position <= 2;
				next.disabled = position >= max;
				wrap.classList.toggle( 'is-scrollable', max > 0 );

				if ( rtl ) {
					prev.disabled = position >= max;
					next.disabled = position <= 2;
				}
			}

			function step( direction ) {
				var item = track.firstElementChild;
				var distance = item ? item.getBoundingClientRect().width * Math.max( 1, Math.floor( track.clientWidth / item.getBoundingClientRect().width ) - 1 ) : track.clientWidth * 0.8;

				track.scrollBy( { left: direction * distance, behavior: motionQuery.matches ? 'auto' : 'smooth' } );
			}

			prev.addEventListener( 'click', function() {
				step( -1 );
			} );

			next.addEventListener( 'click', function() {
				step( 1 );
			} );

			track.addEventListener( 'scroll', function() {
				window.requestAnimationFrame( sync );
			}, { passive: true } );

			window.addEventListener( 'resize', sync );
			sync();
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Mobile sticky add-to-cart. Appears once the real buy box has scrolled
	 * out of view and presses the real button, so validation, variations and
	 * the AJAX cart all behave exactly as they do in the form.
	 * ------------------------------------------------------------------ */

	function initStickyCart() {
		var bar = document.querySelector( '[data-bsh-sticky-atc]' );
		var form = document.querySelector( '.summary form.cart, .bsh-product-summary form.cart' );

		if ( ! bar || ! form || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}

		var button = bar.querySelector( '[data-bsh-sticky-atc-btn]' );

		bar.hidden = false;

		new window.IntersectionObserver( function( entries ) {
			var entry = entries[ 0 ];
			var past = ! entry.isIntersecting && entry.boundingClientRect.top < 0;

			bar.classList.toggle( 'is-visible', past );
			document.body.classList.toggle( 'bsh-atc-visible', past );
			bar.setAttribute( 'aria-hidden', past ? 'false' : 'true' );

			if ( past ) {
				bar.removeAttribute( 'inert' );
			} else {
				bar.setAttribute( 'inert', '' );
			}
		} ).observe( form );

		if ( ! button ) {
			return;
		}

		button.addEventListener( 'click', function() {
			var real = form.querySelector( '.single_add_to_cart_button:not(.bsh-buy-now)' );
			var blocked = ! real || real.disabled || real.classList.contains( 'disabled' );

			if ( ! blocked ) {
				real.click();
				return;
			}

			form.scrollIntoView( { behavior: motionQuery.matches ? 'auto' : 'smooth', block: 'center' } );

			var first = form.querySelector( 'select, .bsh-pill, input:not([type="hidden"])' );

			if ( first && first.focus ) {
				window.setTimeout( function() {
					first.focus( { preventScroll: true } );
				}, motionQuery.matches ? 0 : 350 );
			}
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Escape folds the shop filter panel back into its toggle.
	 * ------------------------------------------------------------------ */

	function initFilters() {
		var details = document.querySelector( '[data-bsh-filters-details]' );

		if ( ! details ) {
			return;
		}

		details.addEventListener( 'keydown', function( event ) {
			if ( 'Escape' === event.key && details.open ) {
				details.open = false;
				details.querySelector( 'summary' ).focus();
			}
		} );
	}

	/**
	 * Second product photo. It stays out of the first request and loads on hover.
	 */
	function initHoverImages() {
		if ( ! window.matchMedia( '(min-width: 768px)' ).matches ) {
			return;
		}

		document.addEventListener( 'pointerenter', function( event ) {
			var card = event.target.closest && event.target.closest( '.bsh-card, .bsh-loop-card, .bsh-loop-item' );

			if ( ! card || card.getAttribute( 'data-bsh-hover-ready' ) ) {
				return;
			}

			card.setAttribute( 'data-bsh-hover-ready', '1' );

			Array.prototype.forEach.call( card.querySelectorAll( '[data-bsh-hover]' ), function( img ) {
				var src = img.getAttribute( 'data-src' );
				var srcset = img.getAttribute( 'data-srcset' );

				if ( src ) {
					img.src = src;
				}

				if ( srcset ) {
					img.srcset = srcset;
				}
			} );
		}, true );
	}

	/**
	 * Category banners. The still is already on screen; the clip waits until
	 * the page has finished loading so it does not compete with that image.
	 */
	function startDeferredVideos() {
		if ( motionQuery.matches ) {
			return;
		}

		Array.prototype.forEach.call( document.querySelectorAll( 'video[data-bsh-defer]' ), function( video ) {
			var src = video.getAttribute( 'data-src' );

			if ( ! src || video.getAttribute( 'src' ) ) {
				return;
			}

			video.src = src;

			var play = video.play();

			if ( play && typeof play.catch === 'function' ) {
				play.catch( function() {} );
			}
		} );
	}

	function boot() {
		initTabs();
		initScrollers();
		initTilt();
		initStickyCart();
		initFilters();
		initReveal();
		initHoverImages();
	}

	window.addEventListener( 'load', startDeferredVideos );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
