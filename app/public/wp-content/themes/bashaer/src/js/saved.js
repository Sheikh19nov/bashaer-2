/**
 * File saved.js.
 *
 * Wishlist stored in localStorage. The same list is shown in the saved dialog.
 */
( function() {
	'use strict';

	var KEY = 'bashaer_saved';

	/**
	 * @return {number[]}
	 */
	function read() {
		try {
			var parsed = JSON.parse( window.localStorage.getItem( KEY ) || '[]' );

			return Array.isArray( parsed ) ? parsed.map( function( id ) {
				return parseInt( id, 10 );
			} ).filter( function( id ) {
				return id > 0;
			} ) : [];
		} catch ( error ) {
			return [];
		}
	}

	/**
	 * @param {number[]} ids Product ids.
	 */
	function write( ids ) {
		try {
			window.localStorage.setItem( KEY, JSON.stringify( ids.slice( 0, 24 ) ) );
		} catch ( error ) {
			// Private mode or a full quota: the heart still toggles for this page.
		}

		paint();
	}

	function paint() {
		var ids = read();

		Array.prototype.forEach.call( document.querySelectorAll( '[data-bsh-wish]' ), function( button ) {
			var id = parseInt( button.getAttribute( 'data-product-id' ), 10 );
			var on = ids.indexOf( id ) !== -1;
			button.classList.toggle( 'is-saved', on );
			button.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			var label = button.querySelector( '.bsh-wish-label' );

			if ( label ) {
				label.textContent = on ? 'Saved' : 'Save';
			}
		} );

		Array.prototype.forEach.call( document.querySelectorAll( '[data-bsh-saved-count]' ), function( badge ) {
			badge.textContent = ids.length ? String( ids.length ) : '';
			badge.hidden = ! ids.length;
		} );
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
	 * @param {string} value Attribute value.
	 * @return {string}
	 */
	function escapeAttr( value ) {
		return escapeText( value ).replace( /"/g, '&quot;' ).replace( /'/g, '&#39;' );
	}

	/**
	 * @param {HTMLElement} body Dialog body.
	 */
	function showEmpty( body ) {
		var shop = body.closest( '[data-bsh-saved]' ).getAttribute( 'data-shop-url' ) || '/';

		body.innerHTML = '<div class="bsh-minicart-empty"><span class="bsh-minicart-empty-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg></span><p>No saved pairs yet.</p><p class="text-sm text-muted">Tap the heart on any product to keep it here.</p><a class="bsh-btn" href="' + escapeAttr( shop ) + '">Browse the shop</a></div>';
	}

	/**
	 * @param {HTMLElement|null} trigger Opener.
	 */
	function open( trigger ) {
		var dialog = document.querySelector( '[data-bsh-saved]' );

		if ( ! dialog || typeof dialog.showModal !== 'function' ) {
			return;
		}

		var body = dialog.querySelector( '[data-bsh-saved-body]' );
		var endpoint = dialog.getAttribute( 'data-url' );
		var ids = read();

		if ( body ) {
			if ( ids.length ) {
				body.innerHTML = '<div class="bsh-minicart-loading" aria-hidden="true"><span></span><span></span></div>';
			} else {
				showEmpty( body );
			}
		}

		if ( ids.length && endpoint && body && window.fetch ) {
			window.fetch( endpoint + ( endpoint.indexOf( '?' ) === -1 ? '?' : '&' ) + 'ids=' + ids.join( ',' ), { credentials: 'same-origin' } )
				.then( function( response ) {
					return response.ok ? response.json() : null;
				} )
				.then( function( data ) {
					if ( ! data || ! data.items || ! data.items.length ) {
						showEmpty( body );
						return;
					}

					body.innerHTML = data.items.map( function( item ) {
						var image = item.image
							? '<img src="' + escapeAttr( item.image ) + '" alt="" width="72" height="72" loading="lazy">'
							: '';

						return '<article class="bsh-minicart-item">' + image + '<div><a href="' + escapeAttr( item.url ) + '">' + escapeText( item.name ) + '</a><p><strong>' + escapeText( item.price || '' ) + '</strong></p><button type="button" data-bsh-unsave="' + escapeAttr( String( item.id ) ) + '">Remove</button></div></article>';
					} ).join( '' );
				} )
				.catch( function() {
					showEmpty( body );
				} );
		}

		if ( ! dialog.open ) {
			dialog.showModal();
		}

		dialog._bshTrigger = trigger;
	}

	/**
	 * @param {string} message Toast text.
	 */
	function toast( message ) {
		if ( typeof window.bshToast === 'function' ) {
			window.bshToast( message, { action: 'View', onAction: function() {
				open( null );
			} } );
		}
	}

	document.addEventListener( 'click', function( event ) {
		if ( ! event.target.closest ) {
			return;
		}

		var wish = event.target.closest( '[data-bsh-wish]' );
		var unsave = event.target.closest( '[data-bsh-unsave]' );
		var opener = event.target.closest( '[data-bsh-saved-open]' );
		var closer = event.target.closest( '[data-bsh-saved-close]' );

		if ( wish ) {
			event.preventDefault();

			var id = parseInt( wish.getAttribute( 'data-product-id' ), 10 );
			var adding = wish.getAttribute( 'aria-pressed' ) !== 'true';
			var ids = read().filter( function( saved ) {
				return saved !== id;
			} );

			if ( adding ) {
				ids.unshift( id );
			}

			write( ids );
			wish.classList.remove( 'is-popping' );
			void wish.offsetWidth;
			wish.classList.add( 'is-popping' );
			toast( adding ? 'Saved to your list' : 'Removed from saved' );
		}

		if ( unsave ) {
			var removeId = parseInt( unsave.getAttribute( 'data-bsh-unsave' ), 10 );
			var item = unsave.closest( '.bsh-minicart-item' );
			var body = unsave.closest( '[data-bsh-saved-body]' );

			write( read().filter( function( saved ) {
				return saved !== removeId;
			} ) );

			if ( item ) {
				item.remove();
			}

			if ( body && ! body.querySelector( '.bsh-minicart-item' ) ) {
				showEmpty( body );
			}
		}

		if ( opener ) {
			open( opener );
		}

		if ( closer ) {
			var dialog = document.querySelector( '[data-bsh-saved]' );

			if ( dialog && dialog.open ) {
				dialog.close();
			}

			if ( dialog && dialog._bshTrigger && dialog._bshTrigger.focus ) {
				dialog._bshTrigger.focus();
			}
		}
	} );

	document.addEventListener( 'bashaer:products-added', paint );
	document.addEventListener( 'bashaer:quickview-ready', paint );

	// Another tab changed the list.
	window.addEventListener( 'storage', function( event ) {
		if ( KEY === event.key ) {
			paint();
		}
	} );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', paint );
	} else {
		paint();
	}
}() );
