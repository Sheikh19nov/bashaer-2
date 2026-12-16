/**
 * File cart-count.js.
 *
 * The cart count is never printed into the page, because LiteSpeed would cache
 * one visitor's number and serve it to everyone. It arrives two ways:
 *
 * 1. This file fetches it once on DOMContentLoaded.
 * 2. WooCommerce's add_to_cart_fragments replaces the whole element on add,
 *    which is why the endpoint and label strings are read from the DOM on every
 *    update rather than cached in a variable.
 */
( function() {
	'use strict';

	var SELECTOR = '[data-bsh-cart-count]';

	/**
	 * Apply a count to a single cart count element.
	 *
	 * @param {Element} wrap  Cart count wrapper.
	 * @param {number}  count Item count.
	 */
	function render( wrap, count ) {
		var bubble = wrap.querySelector( '.bsh-cart-count' );
		var label = wrap.querySelector( '[data-bsh-cart-label]' );

		wrap.setAttribute( 'data-count', String( count ) );

		if ( bubble ) {
			bubble.textContent = count > 0 ? String( count ) : '';
			bubble.hidden = count < 1;
		}

		if ( ! label ) {
			return;
		}

		if ( count < 1 ) {
			label.textContent = wrap.getAttribute( 'data-label-empty' ) || '';
			return;
		}

		var template = 1 === count
			? wrap.getAttribute( 'data-label-one' )
			: wrap.getAttribute( 'data-label-many' );

		label.textContent = ( template || '%s' ).replace( '%s', String( count ) );
	}

	/**
	 * Fetch the count and apply it to every cart count element on the page.
	 */
	function refresh() {
		var wraps = document.querySelectorAll( SELECTOR );

		if ( ! wraps.length ) {
			return;
		}

		var endpoint = wraps[ 0 ].getAttribute( 'data-endpoint' );

		if ( ! endpoint || ! window.fetch ) {
			return;
		}

		window.fetch( endpoint, {
			credentials: 'same-origin',
			headers: { Accept: 'application/json' },
			cache: 'no-store'
		} )
			.then( function( response ) {
				return response.ok ? response.json() : null;
			} )
			.then( function( data ) {
				if ( ! data || 'undefined' === typeof data.count ) {
					return;
				}

				var count = parseInt( data.count, 10 );

				if ( isNaN( count ) ) {
					return;
				}

				Array.prototype.forEach.call( document.querySelectorAll( SELECTOR ), function( wrap ) {
					render( wrap, count );
				} );
			} )
			.catch( function() {
				// A failed count is not worth surfacing; the bubble stays empty.
			} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', refresh );
	} else {
		refresh();
	}
}() );
