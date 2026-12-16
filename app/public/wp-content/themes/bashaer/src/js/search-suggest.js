/**
 * File search-suggest.js.
 *
 * Product suggestions under the header search. Submitting the form still works
 * with JavaScript off. Arrow keys move through the list, Enter opens the
 * highlighted product and Escape closes it. "/" focuses the search from
 * anywhere on the page that is not already a text field.
 */
( function() {
	'use strict';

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
	 * @param {HTMLFormElement} form Search form.
	 */
	function init( form ) {
		var input = form.querySelector( '[data-bsh-suggest-input]' );
		var list = form.querySelector( '[data-bsh-suggest-list]' );
		var endpoint = form.getAttribute( 'data-bsh-suggest' );
		var timer = 0;
		var active = -1;
		var lastTerm = '';

		if ( ! input || ! list || ! endpoint || ! window.fetch ) {
			return;
		}

		input.setAttribute( 'role', 'combobox' );
		input.setAttribute( 'aria-autocomplete', 'list' );
		input.setAttribute( 'aria-expanded', 'false' );
		list.id = list.id || input.id + '-suggest';
		input.setAttribute( 'aria-controls', list.id );

		function options() {
			return Array.prototype.slice.call( list.querySelectorAll( '[role="option"]' ) );
		}

		function highlight( index ) {
			var items = options();

			active = items.length ? ( index + items.length ) % items.length : -1;

			items.forEach( function( item, i ) {
				var on = i === active;
				item.classList.toggle( 'is-active', on );
				item.setAttribute( 'aria-selected', on ? 'true' : 'false' );

				if ( on ) {
					input.setAttribute( 'aria-activedescendant', item.id );
					item.scrollIntoView( { block: 'nearest' } );
				}
			} );

			if ( active < 0 ) {
				input.removeAttribute( 'aria-activedescendant' );
			}
		}

		function close() {
			window.clearTimeout( timer );
			list.hidden = true;
			list.innerHTML = '';
			active = -1;
			lastTerm = '';
			input.setAttribute( 'aria-expanded', 'false' );
			input.removeAttribute( 'aria-activedescendant' );
			form.classList.remove( 'is-loading' );

			var panel = document.getElementById( 'bsh-search-panel' );

			if ( panel ) {
				panel.classList.remove( 'has-results' );
			}
		}

		function render( items, term ) {
			var all = form.getAttribute( 'action' ) + '?s=' + encodeURIComponent( term ) + '&post_type=product';

			list.innerHTML = items.map( function( item, index ) {
				var image = item.image
					? '<img src="' + escapeAttr( item.image ) + '" alt="" width="48" height="48" loading="lazy">'
					: '<span class="bsh-suggest-ph" aria-hidden="true"></span>';

				return '<a class="bsh-suggest-item" role="option" aria-selected="false" id="' + list.id + '-' + index + '" href="' + escapeAttr( item.url ) + '">' + image + '<span><span class="bsh-suggest-name">' + escapeText( item.name ) + '</span><span class="bsh-suggest-price">' + escapeText( item.price || '' ) + '</span></span></a>';
			} ).join( '' ) + '<a class="bsh-suggest-all" href="' + escapeAttr( all ) + '">See all results for “' + escapeText( term ) + '”</a>';

			active = -1;
			list.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );

			var panel = document.getElementById( 'bsh-search-panel' );

			if ( panel ) {
				panel.classList.add( 'has-results' );
			}
		}

		function suggest() {
			var term = input.value.trim();

			if ( term.length < 2 ) {
				close();
				return;
			}

			if ( term === lastTerm ) {
				return;
			}

			lastTerm = term;
			form.classList.add( 'is-loading' );

			var url = endpoint + ( endpoint.indexOf( '?' ) === -1 ? '?' : '&' ) + 'term=' + encodeURIComponent( term );

			window.fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
				.then( function( response ) {
					return response.ok ? response.json() : null;
				} )
				.then( function( data ) {
					var items = data && data.items ? data.items : [];

					if ( input.value.trim() !== term ) {
						return;
					}

					form.classList.remove( 'is-loading' );

					if ( ! items.length ) {
						list.innerHTML = '<p class="bsh-suggest-none">No matches for “' + escapeText( term ) + '”. Try a brand or category.</p>';
						list.hidden = false;
						input.setAttribute( 'aria-expanded', 'false' );
						return;
					}

					render( items, term );
				} )
				.catch( function() {
					close();
				} );
		}

		input.addEventListener( 'input', function() {
			window.clearTimeout( timer );
			timer = window.setTimeout( suggest, 220 );
		} );

		input.addEventListener( 'keydown', function( event ) {
			var items = options();

			if ( 'ArrowDown' === event.key && items.length ) {
				event.preventDefault();
				highlight( active + 1 );
			} else if ( 'ArrowUp' === event.key && items.length ) {
				event.preventDefault();
				highlight( active - 1 );
			} else if ( 'Enter' === event.key && active > -1 && items[ active ] ) {
				event.preventDefault();
				window.location.href = items[ active ].href;
			} else if ( 'Escape' === event.key && ! list.hidden ) {
				event.preventDefault();
				event.stopPropagation();
				close();
			}
		} );

		document.addEventListener( 'click', function( event ) {
			if ( ! form.contains( event.target ) ) {
				close();
			}
		} );
	}

	document.addEventListener( 'keydown', function( event ) {
		if ( '/' !== event.key || event.ctrlKey || event.metaKey || event.altKey ) {
			return;
		}

		var target = event.target;

		if ( target && ( target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test( target.tagName ) ) ) {
			return;
		}

		var field = document.querySelector( '.bsh-header-search [data-bsh-suggest-input]' );

		if ( field && field.offsetWidth > 0 ) {
			event.preventDefault();
			field.focus();
			return;
		}

		var toggle = document.querySelector( '[data-bsh-search-toggle]' );

		if ( toggle && toggle.offsetWidth > 0 ) {
			event.preventDefault();
			toggle.click();
		}
	} );

	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-bsh-suggest]' ), init );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
