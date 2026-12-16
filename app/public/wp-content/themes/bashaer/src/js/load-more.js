/**
 * File load-more.js.
 *
 * Replaces archive pagination with a Load more button.
 *
 * The archive's own query vars come from PHP as an opaque base64 payload and
 * are handed straight back to the endpoint, so a category archive, a search
 * result and a sorted view keep paging through the products they were already
 * showing.
 *
 * Focus moves to the first newly inserted card after every append. Without it
 * a keyboard or screen reader user is left on a button whose surroundings
 * changed behind them.
 */
( function() {
	'use strict';

	var settings = window.bashaerProducts;

	if ( ! settings || ! window.fetch ) {
		return;
	}

	var region = document.querySelector( '[data-bsh-load-more-region]' );
	var list = document.querySelector( '[data-bsh-products]' );

	if ( ! region || ! list ) {
		return;
	}

	var button = region.querySelector( '[data-bsh-load-more]' );
	var status = region.querySelector( '[data-bsh-load-more-status]' );
	var counter = document.querySelector( '[data-bsh-product-count]' );

	var strings = settings.i18n || {};
	var page = parseInt( settings.page, 10 ) || 1;
	var total = parseInt( settings.total, 10 ) || 0;
	var shown = list.children.length;
	var busy = false;

	function updateCount() {
		if ( ! counter ) {
			return;
		}

		counter.textContent = format( strings.showing || strings.progress, [ String( shown ), String( total ) ] );
	}

	updateCount();

	if ( ! button ) {
		return;
	}

	// The nonce rides along in HTML that LiteSpeed caches, so it can outlive
	// its tick. The endpoint is public and read only, and a 403 is retried
	// once without the header rather than leaving the button dead.
	var sendNonce = !! settings.nonce;

	/**
	 * Fill a %s style template.
	 *
	 * @param {string} template Template with %1$s and %2$s placeholders.
	 * @param {Array}  values   Replacements, in order.
	 * @return {string} Formatted string.
	 */
	function format( template, values ) {
		if ( ! template ) {
			return '';
		}

		return template
			.replace( '%1$s', values[ 0 ] )
			.replace( '%2$s', values[ 1 ] )
			.replace( '%s', values[ 0 ] );
	}

	/**
	 * Announce a message in the polite live region.
	 *
	 * @param {string} message Message to announce.
	 */
	function announce( message ) {
		if ( status ) {
			status.textContent = message;
		}
	}

	/**
	 * Switch the button between its idle and busy states.
	 *
	 * @param {boolean} state Whether a request is in flight.
	 */
	function setBusy( state ) {
		busy = state;
		button.disabled = state;
		button.textContent = state ? ( strings.loading || '' ) : ( strings.loadMore || '' );

		if ( state ) {
			button.setAttribute( 'aria-busy', 'true' );
		} else {
			button.removeAttribute( 'aria-busy' );
		}
	}

	/**
	 * Request one page of products.
	 *
	 * @param {number} nextPage Page to fetch.
	 * @return {Promise<Response>} Fetch promise.
	 */
	function request( nextPage ) {
		var url = settings.endpoint +
			( settings.endpoint.indexOf( '?' ) > -1 ? '&' : '?' ) +
			'page=' + nextPage +
			'&query=' + encodeURIComponent( settings.query || '' );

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
	 * Append returned cards and hand focus to the first of them.
	 *
	 * @param {string} html Markup for the new cards.
	 * @return {number} How many cards were added.
	 */
	function append( html ) {
		var parser = document.createElement( 'ul' );
		parser.innerHTML = html;

		var added = Array.prototype.slice.call( parser.children );

		if ( ! added.length ) {
			return 0;
		}

		added.forEach( function( item ) {
			list.appendChild( item );
		} );

		list.dispatchEvent( new CustomEvent( 'bashaer:products-added', { bubbles: true } ) );

		var card = added[ 0 ];

		if ( card && card.nodeType === 1 ) {
			card.setAttribute( 'tabindex', '-1' );
			card.focus();
		}

		return added.length;
	}

	/**
	 * Keep the address bar on the last page loaded, so a reload lands close to
	 * where the visitor was rather than back at page one.
	 *
	 * @param {number} current Page number now showing.
	 */
	function updateUrl( current ) {
		if ( ! settings.pageBase || ! window.history || ! window.history.replaceState ) {
			return;
		}

		try {
			window.history.replaceState( null, '', settings.pageBase.replace( '%#%', String( current ) ) );
		} catch ( error ) {
			// A blocked history write is not worth interrupting the visitor over.
		}
	}

	/**
	 * Remove the button and say so, once there is nothing left to fetch.
	 */
	function exhaust() {
		if ( button.parentNode ) {
			button.parentNode.removeChild( button );
		}

		announce( strings.allShown || '' );
	}

	/**
	 * Load the next page.
	 */
	function load() {
		if ( busy ) {
			return;
		}

		var nextPage = page + 1;

		setBusy( true );
		announce( '' );

		request( nextPage )
			.then( function( response ) {
				if ( 403 === response.status && sendNonce ) {
					sendNonce = false;

					return request( nextPage );
				}

				return response;
			} )
			.then( function( response ) {
				if ( ! response.ok ) {
					throw new Error( 'bashaer_products_request_failed' );
				}

				return response.json();
			} )
			.then( function( payload ) {
				if ( ! payload || 'string' !== typeof payload.html ) {
					throw new Error( 'bashaer_products_bad_payload' );
				}

				page = nextPage;
				shown += append( payload.html );
				total = parseInt( payload.total, 10 ) || total;

				updateUrl( page );
				updateCount();
				setBusy( false );

				if ( payload.has_more && shown < total ) {
					announce( format( strings.progress, [ String( shown ), String( total ) ] ) );
					return;
				}

				exhaust();
			} )
			.catch( function() {
				setBusy( false );
				announce( strings.error || '' );
			} );
	}

	button.addEventListener( 'click', load );
}() );
