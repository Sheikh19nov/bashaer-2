/**
 * File quick-view.js.
 *
 * Opens a product preview on click. Content is fetched then, never prefetched.
 *
 * Without this file the Quick view button is hidden and the card's own link
 * is the way through to the product. If the fetch fails, the dialog shows a
 * plain link rather than sitting empty.
 */
( function() {
	'use strict';

	var settings = window.bashaerQuickView;
	var root = document.querySelector( '[data-bsh-qv-root]' );
	var dialog = root ? root.querySelector( '[data-bsh-qv-dialog]' ) : null;
	var body = root ? root.querySelector( '[data-bsh-qv-body]' ) : null;

	if ( ! settings || ! root || ! dialog || ! body || ! window.fetch ) {
		return;
	}

	var FOCUSABLE = [
		'a[href]',
		'button:not([disabled])',
		'input:not([disabled]):not([type="hidden"])',
		'select:not([disabled])',
		'textarea:not([disabled])',
		'[tabindex]:not([tabindex="-1"])'
	].join( ',' );

	var trigger = null;
	var sendNonce = !! settings.nonce;
	var strings = settings.i18n || {};

	/**
	 * Visible focusable descendants, in document order.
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
	 * Lock or unlock scrolling on the document behind the dialog.
	 *
	 * @param {boolean} locked Whether the page should stay still.
	 */
	function lockScroll( locked ) {
		document.body.classList.toggle( 'overflow-hidden', locked );
	}

	/**
	 * Point aria-labelledby at the loaded title, or fall back to a generic label.
	 */
	function syncLabel() {
		var title = body.querySelector( '[data-bsh-qv-title], #bsh-qv-title, .bsh-qv-title' );

		if ( title ) {
			if ( ! title.id ) {
				title.id = 'bsh-qv-live-title';
			}

			dialog.setAttribute( 'aria-labelledby', title.id );
			dialog.removeAttribute( 'aria-label' );
			return;
		}

		dialog.removeAttribute( 'aria-labelledby' );
		dialog.setAttribute( 'aria-label', strings.dialog || '' );
	}

	/**
	 * Initialise WooCommerce variation forms that arrived with the HTML.
	 */
	function bindVariations() {
		if ( ! window.jQuery || typeof window.jQuery.fn.wc_variation_form !== 'function' ) {
			return;
		}

		window.jQuery( body ).find( '.variations_form' ).each( function() {
			var $form = window.jQuery( this );

			if ( $form.data( 'wc_variation_form' ) ) {
				return;
			}

			$form.wc_variation_form();
		} );
	}

	/**
	 * Escape a string for use in an HTML attribute.
	 *
	 * @param {string} value Raw value.
	 * @return {string} Escaped value.
	 */
	function escapeAttr( value ) {
		return String( value )
			.replace( /&/g, '&amp;' )
			.replace( /"/g, '&quot;' )
			.replace( /</g, '&lt;' );
	}

	/**
	 * Escape a string for use as text.
	 *
	 * @param {string} value Raw value.
	 * @return {string} Escaped value.
	 */
	function escapeText( value ) {
		return String( value )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' );
	}

	/**
	 * Fallback markup when the preview cannot be loaded.
	 *
	 * @param {string} url Product permalink.
	 * @return {string} HTML.
	 */
	function fallbackHtml( url ) {
		var safeUrl = escapeAttr( url || '#' );
		var message = escapeText( strings.failed || '' );
		var label = escapeText( strings.viewProduct || '' );

		return '<p class="bsh-qv-error">' + message + '</p>' +
			'<a class="bsh-btn" href="' + safeUrl + '">' + label + '</a>';
	}

	/**
	 * Open the dialog and move focus inside it.
	 */
	function open() {
		root.hidden = false;
		lockScroll( true );
		syncLabel();

		var targets = focusableWithin( dialog );
		var focusTarget = dialog.querySelector( '[data-bsh-qv-dismiss]' ) || targets[ 0 ] || dialog;

		focusTarget.focus();
	}

	/**
	 * Close the dialog and return focus to the button that opened it.
	 */
	function close() {
		root.hidden = true;
		lockScroll( false );
		body.innerHTML = '';
		dialog.removeAttribute( 'aria-labelledby' );
		dialog.setAttribute( 'aria-label', strings.dialog || '' );

		if ( trigger && typeof trigger.focus === 'function' ) {
			trigger.focus();
		}

		trigger = null;
	}

	/**
	 * GET one product preview.
	 *
	 * @param {string} id Product ID.
	 * @return {Promise<Response>} Fetch promise.
	 */
	function request( id ) {
		var url = settings.endpoint + encodeURIComponent( id );
		var headers = { Accept: 'application/json' };

		if ( sendNonce ) {
			headers['X-WP-Nonce'] = settings.nonce;
		}

		return window.fetch( url, {
			credentials: 'same-origin',
			headers: headers,
			cache: 'no-store'
		} );
	}

	/**
	 * Fetch and show a product. On failure, show a link instead of an empty box.
	 *
	 * @param {Element} button The Quick view control that was clicked.
	 */
	function show( button ) {
		var id = button.getAttribute( 'data-product-id' );
		var url = button.getAttribute( 'data-product-url' ) || '';

		if ( ! id ) {
			return;
		}

		trigger = button;
		body.innerHTML = '<p class="bsh-qv-status">' + ( strings.loading || '' ) + '</p>';
		open();

		request( id )
			.then( function( response ) {
				if ( 403 === response.status && sendNonce ) {
					sendNonce = false;
					return request( id );
				}

				return response;
			} )
			.then( function( response ) {
				if ( ! response.ok ) {
					throw new Error( 'bashaer_quickview_failed' );
				}

				return response.json();
			} )
			.then( function( payload ) {
				if ( ! payload || 'string' !== typeof payload.html || ! payload.html ) {
					throw new Error( 'bashaer_quickview_empty' );
				}

				if ( payload.url ) {
					url = payload.url;
				}

				body.innerHTML = payload.html;
				bindVariations();
				body.dispatchEvent( new CustomEvent( 'bashaer:quickview-ready', { bubbles: true } ) );
				syncLabel();

				var targets = focusableWithin( dialog );

				if ( targets[ 0 ] ) {
					targets[ 0 ].focus();
				}
			} )
			.catch( function() {
				body.innerHTML = fallbackHtml( url );
				syncLabel();
			} );
	}

	document.addEventListener( 'click', function( event ) {
		var dismiss = event.target.closest && event.target.closest( '[data-bsh-qv-dismiss]' );

		if ( dismiss && root.contains( dismiss ) ) {
			event.preventDefault();
			close();
			return;
		}

		var button = event.target.closest && event.target.closest( '[data-bsh-quick-view]' );

		if ( ! button ) {
			return;
		}

		event.preventDefault();
		show( button );
	} );

	document.addEventListener( 'keydown', function( event ) {
		if ( root.hidden ) {
			return;
		}

		if ( 'Escape' === event.key ) {
			event.preventDefault();
			close();
			return;
		}

		if ( 'Tab' !== event.key ) {
			return;
		}

		var targets = focusableWithin( dialog );

		if ( ! targets.length ) {
			event.preventDefault();
			dialog.focus();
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
}() );
