/**
 * File nav.js.
 *
 * Drawer navigation and the mobile search panel. No jQuery.
 *
 * Closed panels are held out of the tab order with the inert attribute rather
 * than display:none, so they can still transition.
 */
( function() {
	'use strict';

	document.documentElement.classList.add( 'bsh-js' );

	var FOCUSABLE = [
		'a[href]',
		'button:not([disabled])',
		'input:not([disabled]):not([type="hidden"])',
		'select:not([disabled])',
		'textarea:not([disabled])',
		'[tabindex]:not([tabindex="-1"])'
	].join( ',' );

	var motionQuery = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	/**
	 * Transition duration to wait out before moving focus, in milliseconds.
	 *
	 * @return {number} Zero when the visitor asked for reduced motion.
	 */
	function motionDelay() {
		return motionQuery.matches ? 0 : 200;
	}

	/**
	 * Visible, focusable descendants of a container, in document order.
	 *
	 * @param {Element} container Container to search.
	 * @return {Element[]} Focusable elements.
	 */
	function focusableWithin( container ) {
		return Array.prototype.filter.call(
			container.querySelectorAll( FOCUSABLE ),
			function( element ) {
				return element.offsetWidth > 0 || element.offsetHeight > 0 || element === document.activeElement;
			}
		);
	}

	/**
	 * Build a toggle controller for a panel.
	 *
	 * @param {Object}  config              Controller options.
	 * @param {Element} config.panel        Panel being shown and hidden.
	 * @param {Element[]} config.toggles    Buttons that open or close the panel.
	 * @param {Element[]} config.closers    Elements that only close the panel.
	 * @param {boolean} config.trapFocus    Keep Tab inside the panel while open.
	 * @param {boolean} config.lockScroll   Freeze the page behind the panel.
	 * @param {Element} config.backdrop     Optional backdrop element.
	 * @return {Object} Controller with open, close and isOpen.
	 */
	function createPanel( config ) {
		var panel = config.panel;
		var isOpen = false;
		var trigger = null;
		var focusTimer = null;

		function syncToggles() {
			config.toggles.forEach( function( toggle ) {
				toggle.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
			} );
		}

		function open( sourceTrigger ) {
			if ( isOpen ) {
				return;
			}

			isOpen = true;
			trigger = sourceTrigger || config.toggles[ 0 ] || null;

			panel.removeAttribute( 'inert' );
			panel.classList.add( 'is-open' );

			if ( config.backdrop ) {
				config.backdrop.classList.add( 'is-open' );
				config.backdrop.removeAttribute( 'aria-hidden' );
			}

			if ( config.lockScroll ) {
				document.body.classList.add( 'overflow-hidden' );
			}

			syncToggles();

			window.clearTimeout( focusTimer );
			focusTimer = window.setTimeout( function() {
				var targets = focusableWithin( panel );

				if ( targets.length ) {
					targets[ 0 ].focus();
				}
			}, motionDelay() );
		}

		function close( returnFocus ) {
			if ( ! isOpen ) {
				return;
			}

			isOpen = false;
			window.clearTimeout( focusTimer );

			panel.classList.remove( 'is-open' );
			panel.setAttribute( 'inert', '' );

			if ( config.backdrop ) {
				config.backdrop.classList.remove( 'is-open' );
				config.backdrop.setAttribute( 'aria-hidden', 'true' );
			}

			if ( config.lockScroll ) {
				document.body.classList.remove( 'overflow-hidden' );
			}

			syncToggles();

			if ( false !== returnFocus && trigger ) {
				trigger.focus();
			}

			trigger = null;
		}

		config.toggles.forEach( function( toggle ) {
			toggle.addEventListener( 'click', function() {
				if ( isOpen ) {
					close();
				} else {
					open( toggle );
				}
			} );
		} );

		config.closers.forEach( function( closer ) {
			closer.addEventListener( 'click', function() {
				close();
			} );
		} );

		panel.addEventListener( 'keydown', function( event ) {
			if ( 'Escape' === event.key ) {
				event.preventDefault();
				close();
				return;
			}

			if ( ! config.trapFocus || 'Tab' !== event.key ) {
				return;
			}

			var targets = focusableWithin( panel );

			if ( ! targets.length ) {
				return;
			}

			var first = targets[ 0 ];
			var last = targets[ targets.length - 1 ];

			if ( event.shiftKey && document.activeElement === first ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && document.activeElement === last ) {
				event.preventDefault();
				first.focus();
			}
		} );

		// Escape while focus sits on the trigger, or on the backdrop.
		document.addEventListener( 'keydown', function( event ) {
			if ( isOpen && 'Escape' === event.key && ! panel.contains( document.activeElement ) ) {
				close();
			}
		} );

		panel.setAttribute( 'inert', '' );
		syncToggles();

		return {
			open: open,
			close: close,
			isOpen: function() {
				return isOpen;
			}
		};
	}

	function toArray( selector ) {
		return Array.prototype.slice.call( document.querySelectorAll( selector ) );
	}

	var drawer = document.getElementById( 'bsh-drawer' );
	var drawerPanel = null;

	if ( drawer ) {
		drawerPanel = createPanel( {
			panel: drawer,
			toggles: toArray( '[data-bsh-drawer-toggle]' ),
			closers: toArray( '[data-bsh-drawer-close]' ),
			backdrop: document.getElementById( 'bsh-drawer-backdrop' ),
			trapFocus: true,
			lockScroll: true
		} );
	}

	var searchPanelElement = document.getElementById( 'bsh-search-panel' );
	var searchPanel = null;

	if ( searchPanelElement ) {
		searchPanel = createPanel( {
			panel: searchPanelElement,
			toggles: toArray( '[data-bsh-search-toggle]' ),
			closers: toArray( '[data-bsh-search-close]' ),
			backdrop: null,
			trapFocus: false,
			lockScroll: false
		} );
	}

	// Only one of the two may be open at a time.
	if ( drawerPanel && searchPanel ) {
		toArray( '[data-bsh-drawer-toggle]' ).forEach( function( toggle ) {
			toggle.addEventListener( 'click', function() {
				if ( searchPanel.isOpen() ) {
					searchPanel.close( false );
				}
			} );
		} );

		toArray( '[data-bsh-search-toggle]' ).forEach( function( toggle ) {
			toggle.addEventListener( 'click', function() {
				if ( drawerPanel.isOpen() ) {
					drawerPanel.close( false );
				}
			} );
		} );
	}

	// Leaving the mobile breakpoint strands an open mobile-only panel.
	var desktopQuery = window.matchMedia( '(min-width: 1024px)' );

	function handleBreakpoint( event ) {
		if ( ! event.matches ) {
			return;
		}

		if ( drawerPanel ) {
			drawerPanel.close( false );
		}

		if ( searchPanel ) {
			searchPanel.close( false );
		}
	}

	if ( desktopQuery.addEventListener ) {
		desktopQuery.addEventListener( 'change', handleBreakpoint );
	} else if ( desktopQuery.addListener ) {
		desktopQuery.addListener( handleBreakpoint );
	}

	/*
	 * Drawer sub-menus fold into accordions. The branch holding the current
	 * page starts open so the visitor can see where they are.
	 */
	toArray( '.bsh-drawer-menu > li' ).forEach( function( item, index ) {
		var link = item.querySelector( ':scope > a' );
		var sub = item.querySelector( ':scope > .sub-menu' );

		if ( ! link || ! sub ) {
			return;
		}

		var open = !! sub.querySelector( '[aria-current]' ) || 'page' === link.getAttribute( 'aria-current' );
		var toggle = document.createElement( 'button' );

		sub.id = sub.id || 'bsh-drawer-sub-' + index;
		toggle.type = 'button';
		toggle.className = 'bsh-drawer-toggle';
		toggle.setAttribute( 'aria-controls', sub.id );
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		toggle.setAttribute( 'aria-label', ( link.textContent || '' ).trim() );
		toggle.innerHTML = '<svg class="h-5 w-5" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

		item.classList.add( 'has-toggle' );
		item.insertBefore( toggle, sub );
		sub.hidden = ! open;

		toggle.addEventListener( 'click', function() {
			var expanded = 'true' === toggle.getAttribute( 'aria-expanded' );

			toggle.setAttribute( 'aria-expanded', expanded ? 'false' : 'true' );
			sub.hidden = expanded;
		} );
	} );

	// Dialogs opened from inside the drawer replace it rather than stack on it.
	if ( drawer && drawerPanel ) {
		drawer.addEventListener( 'click', function( event ) {
			if ( event.target.closest( '[data-bsh-saved-open], [data-bsh-minicart-open]' ) ) {
				drawerPanel.close( false );
			}
		} );
	}

	// A rule under the header once the page has moved beneath it. Past the
	// fold it tucks away while the visitor reads down and returns on any
	// scroll up, unless something in the header is in use.
	var header = document.querySelector( '[data-bsh-header]' );

	if ( header ) {
		var ticking = false;
		var lastY = window.scrollY;

		var headerInUse = function() {
			return header.matches( ':hover, :focus-within' ) ||
				!! header.querySelector( '[aria-expanded="true"]' ) ||
				document.documentElement.classList.contains( 'bsh-lock' ) ||
				!! document.querySelector( 'dialog[open], .bsh-drawer.is-open' );
		};

		var syncHeader = function() {
			ticking = false;

			var y = window.scrollY;
			var delta = y - lastY;
			var tuck = header.classList.contains( 'is-tucked' );

			header.classList.toggle( 'is-scrolled', y > 8 );

			if ( y < header.offsetHeight * 3 || delta < -4 || headerInUse() ) {
				tuck = false;
			} else if ( delta > 6 ) {
				tuck = true;
			}

			header.classList.toggle( 'is-tucked', tuck );
			lastY = y;
		};

		header.addEventListener( 'focusin', function() {
			header.classList.remove( 'is-tucked' );
		} );

		window.addEventListener( 'scroll', function() {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( syncHeader );
			}
		}, { passive: true } );

		syncHeader();
	}
}() );
