/**
 * File product.js.
 *
 * Single-product behaviour: snap-gallery dots, size pills, excerpt clamp,
 * quantity steppers. No carousel library.
 */
( function() {
	'use strict';

	/**
	 * Scroll-snap gallery: IntersectionObserver drives the dots.
	 *
	 * @param {Element} root Gallery root.
	 */
	function initGallery( root ) {
		var track = root.querySelector( '[data-bsh-gallery-track]' );
		var dotsRoot = root.querySelector( '[data-bsh-gallery-dots]' );
		var thumbs = root.querySelectorAll( '[data-bsh-gallery-thumbs] [data-bsh-gallery-dot]' );
		var slides = track ? track.querySelectorAll( '.bsh-gallery-slide' ) : [];

		if ( ! track || slides.length < 2 ) {
			initLightbox( root );
			return;
		}

		var dots = dotsRoot ? dotsRoot.querySelectorAll( '[data-bsh-gallery-dot]' ) : [];

		/**
		 * Mark the visible slide's dot.
		 *
		 * @param {number} index Slide index.
		 */
		function setActive( index ) {
			Array.prototype.forEach.call( dots, function( dot, i ) {
				var on = i === index;
				dot.classList.toggle( 'is-active', on );
				dot.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			} );
			Array.prototype.forEach.call( thumbs, function( thumb ) {
				var on = parseInt( thumb.getAttribute( 'data-bsh-gallery-dot' ), 10 ) === index;
				thumb.classList.toggle( 'is-active', on );
			} );
		}

		if ( 'IntersectionObserver' in window ) {
			var observer = new IntersectionObserver(
				function( entries ) {
					entries.forEach( function( entry ) {
						if ( ! entry.isIntersecting ) {
							return;
						}

						setActive( Array.prototype.indexOf.call( slides, entry.target ) );
					} );
				},
				{ root: track, threshold: 0.6 }
			);

			Array.prototype.forEach.call( slides, function( slide ) {
				observer.observe( slide );
			} );
		}

		root.addEventListener( 'click', function( event ) {
			var control = event.target.closest && event.target.closest( '[data-bsh-gallery-dot]' );

			if ( ! control || ! root.contains( control ) ) {
				return;
			}

			var index = parseInt( control.getAttribute( 'data-bsh-gallery-dot' ), 10 );
			var slide = slides[ index ];

			if ( ! slide ) {
				return;
			}

			var left = slide.getBoundingClientRect().left - track.getBoundingClientRect().left + track.scrollLeft;

			// Smooth scrollTo is ignored on this snap track, so the photo never changes.
			track.scrollLeft = left;
			setActive( index );
		} );

		initLightbox( root );
	}

	/**
	 * Full-size image when a gallery photo is tapped.
	 *
	 * @param {Element} root Gallery root.
	 */
	function initLightbox( root ) {
		var dialog = root.querySelector( '[data-bsh-lightbox]' );
		var shot = dialog ? dialog.querySelector( 'img' ) : null;

		if ( ! dialog || ! shot ) {
			return;
		}

		root.addEventListener( 'click', function( event ) {
			var image = event.target.closest && event.target.closest( '.bsh-gallery-track .bsh-gallery-img' );
			var close = event.target.closest && event.target.closest( '[data-bsh-lightbox-close]' );

			if ( close ) {
				dialog.close();
				return;
			}

			if ( ! image ) {
				return;
			}

			shot.src = image.currentSrc || image.src;
			shot.alt = image.alt || '';

			if ( 'function' === typeof dialog.showModal ) {
				dialog.showModal();
			}
		} );
	}

	/**
	 * Clamp the excerpt to three lines until Read more is pressed.
	 *
	 * @param {Element} box Wrapper.
	 */
	function initExcerpt( box ) {
		var more = box.querySelector( '[data-bsh-excerpt-more]' );
		var body = box.querySelector( '.woocommerce-product-details__short-description' ) || box;

		if ( ! more ) {
			return;
		}

		if ( body.scrollHeight <= body.clientHeight + 2 ) {
			return;
		}

		more.hidden = false;
		more.addEventListener( 'click', function() {
			box.classList.add( 'is-open' );
			more.hidden = true;
		} );
	}

	/**
	 * Set a variation select so WooCommerce's jQuery handlers see the change.
	 *
	 * @param {HTMLSelectElement} select Select.
	 * @param {string}            value  Value.
	 */
	function setSelect( select, value ) {
		if ( window.jQuery ) {
			window.jQuery( select ).val( value ).trigger( 'change' );
			return;
		}

		select.value = value;
		select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}

	/**
	 * Current attribute values on a variation form.
	 *
	 * @param {Element} form Form.
	 * @return {Object} name => value.
	 */
	function currentAttributes( form ) {
		var values = {};
		var selects = form.querySelectorAll( 'select[data-attribute_name]' );

		Array.prototype.forEach.call( selects, function( select ) {
			values[ select.getAttribute( 'data-attribute_name' ) ] = select.value;
		} );

		return values;
	}

	/**
	 * Disable size pills that have no in-stock variation for the other choices.
	 *
	 * @param {Element} form Variation form.
	 */
	function updatePills( form ) {
		var raw = form.getAttribute( 'data-product_variations' );
		var groups = form.querySelectorAll( '[data-bsh-pills]' );

		if ( ! groups.length ) {
			return;
		}

		var variations = null;

		if ( raw && 'false' !== raw ) {
			try {
				variations = JSON.parse( raw );
			} catch ( e ) {
				variations = null;
			}
		}

		var current = currentAttributes( form );

		Array.prototype.forEach.call( groups, function( group ) {
			var attrName = 'attribute_' + group.getAttribute( 'data-bsh-pills' );
			var pills = group.querySelectorAll( '[data-value]' );

			Array.prototype.forEach.call( pills, function( pill ) {
				var value = pill.getAttribute( 'data-value' );
				var selected = current[ attrName ] === value;

				pill.classList.toggle( 'is-selected', selected );
				pill.setAttribute( 'aria-pressed', selected ? 'true' : 'false' );

				if ( ! Array.isArray( variations ) ) {
					return;
				}

				var available = variations.some( function( variation ) {
					if ( ! variation.is_in_stock ) {
						return false;
					}

					var attrs = variation.attributes || {};

					if ( attrs[ attrName ] && attrs[ attrName ] !== value ) {
						return false;
					}

					return Object.keys( current ).every( function( key ) {
						if ( key === attrName || ! current[ key ] ) {
							return true;
						}

						return ! attrs[ key ] || attrs[ key ] === current[ key ];
					} );
				} );

				pill.disabled = ! available;
			} );
		} );
	}

	/**
	 * Bind size pills to the hidden WooCommerce select.
	 *
	 * @param {Element} form Variation form.
	 */
	function initPills( form ) {
		var groups = form.querySelectorAll( '[data-bsh-pills]' );

		if ( ! groups.length ) {
			return;
		}

		form.addEventListener( 'click', function( event ) {
			var pill = event.target.closest && event.target.closest( '[data-bsh-pills] [data-value]' );

			if ( ! pill || pill.disabled || ! form.contains( pill ) ) {
				return;
			}

			var group = pill.closest( '[data-bsh-pills]' );
			var slug = group && group.getAttribute( 'data-bsh-pills' );
			var select = slug && form.querySelector( 'select[data-attribute_name="attribute_' + slug + '"]' );

			if ( ! select ) {
				return;
			}

			var next = pill.classList.contains( 'is-selected' ) ? '' : pill.getAttribute( 'data-value' );
			setSelect( select, next );
		} );

		if ( window.jQuery ) {
			window.jQuery( form ).on(
				'woocommerce_update_variation_values found_variation hide_variation show_variation reset_data',
				function() {
					updatePills( form );
				}
			);
		}

		updatePills( form );
	}

	/**
	 * Plus / minus on a quantity input.
	 *
	 * @param {Element} wrap .quantity root.
	 */
	function initQty( wrap ) {
		var input = wrap.querySelector( '.qty' );

		if ( ! input || input.readOnly ) {
			return;
		}

		wrap.addEventListener( 'click', function( event ) {
			var btn = event.target.closest && event.target.closest( '[data-bsh-qty]' );

			if ( ! btn ) {
				return;
			}

			var step = parseFloat( input.step ) || 1;
			var min = '' === input.min ? 1 : parseFloat( input.min );
			var max = '' === input.max ? null : parseFloat( input.max );
			var value = parseFloat( input.value ) || min;
			var next = 'inc' === btn.getAttribute( 'data-bsh-qty' ) ? value + step : value - step;

			if ( next < min ) {
				next = min;
			}

			if ( null !== max && next > max ) {
				next = max;
			}

			input.value = next;
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} );
	}

	function boot( root ) {
		var scope = root || document;

		Array.prototype.forEach.call( scope.querySelectorAll( '[data-bsh-gallery]' ), initGallery );
		Array.prototype.forEach.call( scope.querySelectorAll( '[data-bsh-excerpt]' ), initExcerpt );
		Array.prototype.forEach.call( scope.querySelectorAll( 'form.variations_form' ), initPills );
		Array.prototype.forEach.call( scope.querySelectorAll( '.quantity' ), initQty );
		Array.prototype.forEach.call( scope.querySelectorAll( '[data-bsh-notify]' ), initNotify );
	}

	/**
	 * Sold-out email signup. The nonce is fetched at submit time so a cached page cannot go stale.
	 *
	 * @param {HTMLFormElement} form Notify form.
	 */
	function initNotify( form ) {
		if ( form.getAttribute( 'data-bsh-ready' ) ) {
			return;
		}

		form.setAttribute( 'data-bsh-ready', '1' );

		form.addEventListener( 'submit', function( event ) {
			event.preventDefault();

			var status = form.querySelector( '[data-bsh-notify-status]' );
			var input = form.querySelector( 'input[type="email"]' );
			var nonceUrl = form.getAttribute( 'data-nonce-url' );
			var submitUrl = form.getAttribute( 'data-submit-url' );
			var productId = form.getAttribute( 'data-product-id' );

			if ( ! input || ! nonceUrl || ! submitUrl || ! window.fetch ) {
				return;
			}

			if ( status ) {
				status.textContent = 'Sending…';
			}

			window.fetch( nonceUrl, { credentials: 'same-origin', cache: 'no-store' } )
				.then( function( response ) {
					return response.ok ? response.json() : null;
				} )
				.then( function( data ) {
					if ( ! data || ! data.nonce ) {
						throw new Error( 'nonce' );
					}

					return window.fetch( submitUrl, {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify( {
							email: input.value,
							product_id: parseInt( productId, 10 ),
							nonce: data.nonce
						} )
					} );
				} )
				.then( function( response ) {
					if ( ! response || ! response.ok ) {
						throw new Error( 'save' );
					}

					if ( status ) {
						status.textContent = 'We will email you when this pair is back.';
					}

					input.value = '';
				} )
				.catch( function() {
					if ( status ) {
						status.textContent = 'Could not save that email. Please try again.';
					}
				} );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function() {
			boot();
		} );
	} else {
		boot();
	}

	document.addEventListener( 'bashaer:quickview-ready', function( event ) {
		if ( event.target ) {
			boot( event.target );
		}
	} );
}() );
