/**
 * File mini-cart.js.
 *
 * Adds the current pair without a full reload and opens the cart drawer.
 */
( function() {
	'use strict';

	var lastTrigger = null;

	/**
	 * @return {HTMLDialogElement|null}
	 */
	function dialog() {
		return document.querySelector( '[data-bsh-minicart]' );
	}

	/**
	 * @param {string} value Text.
	 * @return {string}
	 */
	function escapeText( value ) {
		var node = document.createElement( 'span' );
		node.textContent = value || '';
		return node.innerHTML;
	}

	/**
	 * escapeText leaves quotes alone, which is only safe between tags.
	 *
	 * @param {string} value Attribute value.
	 * @return {string}
	 */
	function escapeAttr( value ) {
		return escapeText( value ).replace( /"/g, '&quot;' ).replace( /'/g, '&#39;' );
	}

	/**
	 * @param {HTMLDialogElement} cart Dialog.
	 * @return {string}
	 */
	function emptyMarkup( cart ) {
		var shop = cart.getAttribute( 'data-shop-url' ) || '/';

		return '<div class="bsh-minicart-empty"><span class="bsh-minicart-empty-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg></span><p>Your cart is empty.</p><a class="bsh-btn" href="' + escapeAttr( shop ) + '">Start shopping</a></div>';
	}

	/**
	 * @param {HTMLDialogElement} cart Dialog.
	 */
	function refresh( cart ) {
		var endpoint = cart.getAttribute( 'data-cart-url' );
		var body = cart.querySelector( '[data-bsh-minicart-body]' );
		var subtotal = cart.querySelector( '[data-bsh-minicart-subtotal]' );

		if ( ! endpoint || ! body || ! window.fetch ) {
			return;
		}

		var url = endpoint + ( endpoint.indexOf( '?' ) === -1 ? '?' : '&' ) + 'bsh=' + Date.now();

		window.fetch( url, { credentials: 'same-origin', cache: 'no-store' } )
			.then( function( response ) {
				return response.ok ? response.json() : null;
			} )
			.then( function( data ) {
				if ( ! data ) {
					return;
				}

				if ( subtotal ) {
					subtotal.textContent = data.subtotal || '';
				}

				if ( data.checkout ) {
					var checkout = cart.querySelector( '[data-bsh-minicart-checkout]' );

					if ( checkout ) {
						checkout.setAttribute( 'href', data.checkout );
					}
				}

				if ( ! data.items || ! data.items.length ) {
					body.innerHTML = emptyMarkup( cart );
					cart.classList.add( 'is-empty' );
					return;
				}

				cart.classList.remove( 'is-empty' );

				body.innerHTML = data.items.map( function( item ) {
					var image = item.preview_html
						? item.preview_html
						: ( item.image
							? '<img src="' + escapeAttr( item.image ) + '" alt="" width="72" height="72" loading="lazy">'
							: '' );

					var meta = item.meta
						? '<p class="bsh-minicart-meta">' + escapeText( item.meta ) + '</p>'
						: '';

					return '<article class="bsh-minicart-item">' + image + '<div><a href="' + escapeAttr( item.url ) + '">' + escapeText( item.name ) + '</a><p>Qty ' + escapeText( String( item.qty ) ) + ' · <strong>' + escapeText( item.price ) + '</strong></p>' + meta + '<button type="button" data-bsh-remove="' + escapeAttr( item.key ) + '">Remove</button></div></article>';
				} ).join( '' );
			} );
	}

	/**
	 * @param {HTMLElement} trigger Control that opened the drawer.
	 */
	function open( trigger ) {
		var cart = dialog();

		if ( ! cart || typeof cart.showModal !== 'function' ) {
			return;
		}

		lastTrigger = trigger || document.activeElement;
		refresh( cart );

		Array.prototype.forEach.call( document.querySelectorAll( '.woocommerce-message' ), function( notice ) {
			if ( /added to your cart/i.test( notice.textContent || '' ) ) {
				notice.remove();
			}
		} );

		if ( ! cart.open ) {
			cart.showModal();
		}
	}

	function close() {
		var cart = dialog();

		if ( cart && cart.open ) {
			cart.close();
		}

		if ( lastTrigger && lastTrigger.focus ) {
			lastTrigger.focus();
		}
	}

	/**
	 * Buy it now must post the form so the server can redirect to checkout.
	 *
	 * @param {HTMLElement|null} submitter Control that submitted the form.
	 * @return {boolean}
	 */
	function isBuyNow( submitter ) {
		if ( ! submitter ) {
			return false;
		}

		return 'bashaer_buy_now' === submitter.getAttribute( 'name' ) || submitter.classList.contains( 'bsh-buy-now' );
	}

	/**
	 * Swap fragment markup WooCommerce returns after a cart change.
	 *
	 * @param {Object|null} fragments Selector to HTML map.
	 */
	function applyFragments( fragments ) {
		if ( ! fragments ) {
			return;
		}

		Object.keys( fragments ).forEach( function( selector ) {
			var matches;

			try {
				matches = document.querySelectorAll( selector );
			} catch ( error ) {
				matches = [];
			}

			Array.prototype.forEach.call( matches, function( current ) {
				var wrap = document.createElement( 'div' );
				wrap.innerHTML = fragments[ selector ];

				if ( wrap.firstElementChild ) {
					current.replaceWith( wrap.firstElementChild );
				}
			} );
		} );
	}

	/**
	 * Post the form without firing this submit listener again.
	 *
	 * @param {HTMLFormElement} form Cart form.
	 */
	function nativeSubmit( form ) {
		HTMLFormElement.prototype.submit.call( form );
	}

	/**
	 * @param {HTMLFormElement} form Cart form.
	 * @param {Event}           event Submit event.
	 */
	function addFromForm( form, event ) {
		var submitter = event.submitter || null;

		if ( isBuyNow( submitter ) ) {
			return;
		}

		var cart = dialog();

		if ( ! cart ) {
			return;
		}

		var endpoint = cart.getAttribute( 'data-add-url' );

		if ( ! endpoint || ! window.fetch ) {
			return;
		}

		event.preventDefault();

		var body = submitter ? new FormData( form, submitter ) : new FormData( form );
		var variation = body.get( 'variation_id' );
		var productId = variation && '0' !== String( variation ) ? variation : body.get( 'add-to-cart' );

		if ( ! productId && submitter && 'add-to-cart' === submitter.getAttribute( 'name' ) ) {
			productId = submitter.value || '';

			if ( productId ) {
				body.set( 'add-to-cart', productId );
			}
		}

		if ( ! productId ) {
			nativeSubmit( form );
			return;
		}

		// WooCommerce also adds anything posted as add-to-cart during wp_loaded,
		// so leaving that field on the AJAX body puts the pair in the cart twice.
		body.delete( 'add-to-cart' );
		body.set( 'product_id', productId );

		var status = cart.querySelector( '[data-bsh-minicart-status]' );

		window.fetch( endpoint, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function( response ) {
				return response.text().then( function( text ) {
					var data = null;

					try {
						data = text ? JSON.parse( text ) : null;
					} catch ( error ) {
						data = null;
					}

					return data;
				} );
			} )
			.then( function( data ) {
				if ( data && data.error ) {
					if ( status ) {
					if ( form.querySelector( '[data-bsh-swing-controls]' ) ) {
						status.textContent = 'Check the model and colors, then try again.';
					} else if ( form.querySelector( '[data-bsc-field]' ) ) {
						status.textContent = 'Choose an upholstery colour, then try again.';
					} else {
							status.textContent = variation === '0'
								? 'Choose an option before adding this pair.'
								: 'Could not add this pair to your cart.';
						}
					}

					open( form );

					return;
				}

				if ( status ) {
					status.textContent = '';
				}

				if ( data ) {
					applyFragments( data.fragments );
				}

				open( form );
			} )
			.catch( function() {
				nativeSubmit( form );
			} );
	}

	document.addEventListener( 'click', function( event ) {
		var openBtn = event.target.closest && event.target.closest( '[data-bsh-minicart-open]' );
		var closeBtn = event.target.closest && event.target.closest( '[data-bsh-minicart-close]' );
		var removeBtn = event.target.closest && event.target.closest( '[data-bsh-remove]' );

		if ( openBtn ) {
			event.preventDefault();
			open( openBtn );
		}

		if ( closeBtn ) {
			close();
		}

		if ( removeBtn ) {
			var cart = dialog();
			var endpoint = cart ? cart.getAttribute( 'data-remove-url' ) : '';

			if ( ! endpoint ) {
				return;
			}

			var payload = new FormData();
			payload.set( 'cart_item_key', removeBtn.getAttribute( 'data-bsh-remove' ) || '' );

			window.fetch( endpoint, { method: 'POST', body: payload, credentials: 'same-origin' } )
				.then( function( response ) {
					return response.text();
				} )
				.then( function( text ) {
					var data = null;

					try {
						data = text ? JSON.parse( text ) : null;
					} catch ( error ) {
						data = null;
					}

					if ( data && data.fragments ) {
						applyFragments( data.fragments );
					}

					refresh( cart );
				} );
		}
	} );

	document.addEventListener( 'submit', function( event ) {
		var form = event.target;

		if ( ! form || ! form.matches || ! form.matches( 'form.cart' ) ) {
			return;
		}

		if ( form.querySelector( '[data-bsh-notify]' ) ) {
			return;
		}

		addFromForm( form, event );
	} );

	/**
	 * Fill the drawer after load. The HTML stays empty so a cached page cannot
	 * show another visitor's cart, and the fetch is what makes this page match.
	 */
	function boot() {
		if ( window.jQuery ) {
			window.jQuery( document.body ).on( 'added_to_cart', function() {
				open( document.querySelector( '[data-bsh-minicart-open]' ) );
			} );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
