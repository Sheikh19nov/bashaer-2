/**
 * File swing-color-picker.js.
 *
 * Custom color popover for the swing chair. Hue, saturation and brightness
 * stay in HSV while the chair preview receives a hex on every move.
 */
( function() {
	'use strict';

	var root = document.querySelector( '[data-bsh-picker]' );
	var controls = document.querySelector( '[data-bsh-swing-controls]' );

	if ( ! root || ! controls ) {
		return;
	}

	var area = root.querySelector( '[data-bsh-picker-area]' );
	var handle = root.querySelector( '[data-bsh-picker-handle]' );
	var hue = root.querySelector( '[data-bsh-picker-hue]' );
	var hueThumb = root.querySelector( '[data-bsh-picker-hue-thumb]' );
	var input = root.querySelector( '[data-bsh-picker-input]' );
	var swatch = root.querySelector( '[data-bsh-picker-swatch]' );
	var part = '';
	var hsv = { h: 250, s: 1, v: 0.8 };
	var lastHex = '#210ECC';
	var mobileQuery = window.matchMedia( '(max-width: 1023px)' );

	/**
	 * @param {string} value Typed text.
	 * @return {string} #RRGGBB or empty.
	 */
	function parseHex( value ) {
		var raw = String( value || '' ).trim();

		if ( '#' === raw.charAt( 0 ) ) {
			raw = raw.slice( 1 );
		}

		if ( /^[0-9a-fA-F]{3}$/.test( raw ) ) {
			raw = raw.charAt( 0 ) + raw.charAt( 0 ) + raw.charAt( 1 ) + raw.charAt( 1 ) + raw.charAt( 2 ) + raw.charAt( 2 );
		}

		if ( ! /^[0-9a-fA-F]{6}$/.test( raw ) ) {
			return '';
		}

		return '#' + raw.toUpperCase();
	}

	/**
	 * @param {string} hex #RRGGBB.
	 * @return {{h: number, s: number, v: number}|null}
	 */
	function hexToHsv( hex ) {
		var parsed = parseHex( hex );
		var value;
		var r;
		var g;
		var b;
		var max;
		var min;
		var d;
		var h;

		if ( ! parsed ) {
			return null;
		}

		value = parseInt( parsed.slice( 1 ), 16 );
		r = ( ( value >> 16 ) & 255 ) / 255;
		g = ( ( value >> 8 ) & 255 ) / 255;
		b = ( value & 255 ) / 255;
		max = Math.max( r, g, b );
		min = Math.min( r, g, b );
		d = max - min;
		h = 0;

		if ( d > 0 ) {
			if ( r >= g && r >= b ) {
				h = ( ( g - b ) / d ) % 6;
			} else if ( g >= r && g >= b ) {
				h = ( ( b - r ) / d ) + 2;
			} else {
				h = ( ( r - g ) / d ) + 4;
			}

			h *= 60;

			if ( h < 0 ) {
				h += 360;
			}
		}

		return {
			h: h,
			s: 0 === max ? 0 : d / max,
			v: max
		};
	}

	/**
	 * @param {number} h Hue.
	 * @param {number} s Saturation.
	 * @param {number} v Value.
	 * @return {string}
	 */
	function hsvToHex( h, s, v ) {
		var hue = ( ( h % 360 ) + 360 ) % 360;
		var sat = Math.max( 0, Math.min( 1, s ) );
		var val = Math.max( 0, Math.min( 1, v ) );
		var c = val * sat;
		var x = c * ( 1 - Math.abs( ( ( hue / 60 ) % 2 ) - 1 ) );
		var m = val - c;
		var rp = 0;
		var gp = 0;
		var bp = 0;

		if ( hue < 60 ) {
			rp = c;
			gp = x;
		} else if ( hue < 120 ) {
			rp = x;
			gp = c;
		} else if ( hue < 180 ) {
			gp = c;
			bp = x;
		} else if ( hue < 240 ) {
			gp = x;
			bp = c;
		} else if ( hue < 300 ) {
			rp = x;
			bp = c;
		} else {
			rp = c;
			bp = x;
		}

		return '#' + [ rp + m, gp + m, bp + m ].map( function( channel ) {
			return Math.round( channel * 255 ).toString( 16 ).padStart( 2, '0' );
		} ).join( '' ).toUpperCase();
	}

	/**
	 * @param {number} value Number.
	 * @return {number}
	 */
	function clamp01( value ) {
		return Math.max( 0, Math.min( 1, value ) );
	}

	/**
	 * Paint the controls from the current HSV and tell the chair preview.
	 *
	 * @param {boolean} notify When false, only the picker chrome updates.
	 */
	function render( notify ) {
		var hex = hsvToHex( hsv.h, hsv.s, hsv.v );
		var hueColor = hsvToHex( hsv.h, 1, 1 );

		lastHex = hex;
		area.style.backgroundColor = hueColor;
		handle.style.left = ( hsv.s * 100 ) + '%';
		handle.style.top = ( ( 1 - hsv.v ) * 100 ) + '%';
		handle.style.backgroundColor = hex;
		hueThumb.style.left = ( hsv.h / 360 * 100 ) + '%';
		hueThumb.style.backgroundColor = hueColor;
		swatch.style.backgroundColor = hex;
		input.value = hex;

		area.setAttribute( 'aria-valuenow', String( Math.round( hsv.s * 100 ) ) );
		area.setAttribute( 'aria-valuetext', 'Saturation ' + Math.round( hsv.s * 100 ) + '%, brightness ' + Math.round( hsv.v * 100 ) + '%' );
		hue.setAttribute( 'aria-valuenow', String( Math.round( hsv.h ) ) );
		hue.setAttribute( 'aria-valuetext', 'Hue ' + Math.round( hsv.h ) + ' degrees' );

		if ( notify && part ) {
			controls.dispatchEvent( new CustomEvent( 'bsh-swing-custom', {
				detail: {
					part: part,
					hex: hex
				}
			} ) );
		}
	}

	/**
	 * @param {string} hex Seed color.
	 */
	function setFromHex( hex ) {
		var next = hexToHsv( hex );

		if ( ! next ) {
			return;
		}

		hsv = next;
		render( false );
	}

	/**
	 * @param {HTMLElement} anchor Swatch that opened the picker.
	 */
	function place( anchor ) {
		var wide = ! mobileQuery.matches;
		var host;
		var anchorBox;
		var left;
		var top;

		root.classList.toggle( 'is-popover', wide );

		if ( ! wide ) {
			root.style.left = '';
			root.style.top = '';
			return;
		}

		host = controls.getBoundingClientRect();
		anchorBox = anchor.getBoundingClientRect();
		left = anchorBox.left - host.left;
		top = anchorBox.bottom - host.top + 8;

		if ( left + 280 > host.width ) {
			left = Math.max( 0, host.width - 280 );
		}

		root.style.left = left + 'px';
		root.style.top = top + 'px';
	}

	/**
	 * @param {HTMLInputElement} radio Custom swatch.
	 */
	function open( radio ) {
		var field;
		var opener = document.activeElement;

		part = radio.getAttribute( 'data-bsh-picker-open' ) || '';
		field = controls.querySelector( '[data-bsh-swing-hex="' + part + '"]' );
		setFromHex( field && field.value ? field.value : lastHex );
		place( radio.closest( '.bsh-swing-swatch' ) || radio );
		root.hidden = false;
		root.dataset.returnFocus = '1';
		root._returnFocus = opener; // eslint-disable-line no-underscore-dangle
		area.focus();
	}

	function close() {
		var back = root._returnFocus;

		root.hidden = true;
		part = '';

		if ( back && back.focus ) {
			back.focus();
		}
	}

	/**
	 * @param {PointerEvent} event Pointer event.
	 * @param {HTMLElement}  el    Drag surface.
	 * @return {{x: number, y: number}}
	 */
	function ratio( event, el ) {
		var box = el.getBoundingClientRect();

		return {
			x: clamp01( ( event.clientX - box.left ) / box.width ),
			y: clamp01( ( event.clientY - box.top ) / box.height )
		};
	}

	/**
	 * @param {HTMLElement} el Drag surface.
	 * @param {Function}    apply Move handler.
	 */
	function bindDrag( el, apply ) {
		el.addEventListener( 'pointerdown', function( event ) {
			if ( 'number' === typeof event.button && 0 !== event.button ) {
				return;
			}

			el.focus();
			el.setPointerCapture( event.pointerId );
			apply( event );
			event.preventDefault();

			function move( next ) {
				apply( next );
			}

			function end() {
				el.removeEventListener( 'pointermove', move );
				el.removeEventListener( 'pointerup', end );
				el.removeEventListener( 'pointercancel', end );
			}

			el.addEventListener( 'pointermove', move );
			el.addEventListener( 'pointerup', end );
			el.addEventListener( 'pointercancel', end );
		} );
	}

	bindDrag( area, function( event ) {
		var point = ratio( event, area );

		hsv.s = point.x;
		hsv.v = 1 - point.y;
		render( true );
	} );

	bindDrag( hue, function( event ) {
		hsv.h = ratio( event, hue ).x * 360;

		if ( 360 === hsv.h ) {
			hsv.h = 0;
		}

		render( true );
	} );

	area.addEventListener( 'keydown', function( event ) {
		var step = event.shiftKey ? 0.1 : 0.01;
		var handled = true;

		if ( 'ArrowLeft' === event.key ) {
			hsv.s = clamp01( hsv.s - step );
		} else if ( 'ArrowRight' === event.key ) {
			hsv.s = clamp01( hsv.s + step );
		} else if ( 'ArrowDown' === event.key ) {
			hsv.v = clamp01( hsv.v - step );
		} else if ( 'ArrowUp' === event.key ) {
			hsv.v = clamp01( hsv.v + step );
		} else {
			handled = false;
		}

		if ( ! handled ) {
			return;
		}

		event.preventDefault();
		render( true );
	} );

	hue.addEventListener( 'keydown', function( event ) {
		var step = event.shiftKey ? 10 : 1;
		var handled = true;

		if ( 'ArrowLeft' === event.key || 'ArrowDown' === event.key ) {
			hsv.h = ( hsv.h - step + 360 ) % 360;
		} else if ( 'ArrowRight' === event.key || 'ArrowUp' === event.key ) {
			hsv.h = ( hsv.h + step ) % 360;
		} else {
			handled = false;
		}

		if ( ! handled ) {
			return;
		}

		event.preventDefault();
		render( true );
	} );

	input.addEventListener( 'input', function() {
		var parsed = parseHex( input.value );
		var next;

		if ( ! parsed ) {
			return;
		}

		next = hexToHsv( parsed );

		if ( ! next ) {
			return;
		}

		hsv = next;
		render( true );
		input.value = input.value;
	} );

	input.addEventListener( 'blur', function() {
		input.value = lastHex;
	} );

	controls.addEventListener( 'change', function( event ) {
		var target = event.target;

		if ( ! target || ! target.getAttribute ) {
			return;
		}

		if ( target.hasAttribute( 'data-bsh-picker-open' ) ) {
			open( target );
			return;
		}

		if ( 'bashaer_swing_wicker' === target.name || 'bashaer_swing_cushion' === target.name ) {
			close();
		}
	} );

	controls.addEventListener( 'click', function( event ) {
		var target = event.target.closest ? event.target.closest( '[data-bsh-picker-open]' ) : null;

		if ( target && target.checked ) {
			open( target );
		}
	} );

	controls.addEventListener( 'bsh-swing-picker-close', close );

	root.querySelector( '[data-bsh-picker-close]' ).addEventListener( 'click', close );

	document.addEventListener( 'keydown', function( event ) {
		if ( 'Escape' === event.key && ! root.hidden ) {
			close();
		}
	} );

	document.addEventListener( 'pointerdown', function( event ) {
		if ( root.hidden ) {
			return;
		}

		if ( root.contains( event.target ) ) {
			return;
		}

		if ( event.target.closest && event.target.closest( '[data-bsh-picker-open]' ) ) {
			return;
		}

		close();
	} );

	window.addEventListener( 'resize', function() {
		var current;

		if ( root.hidden || ! part ) {
			return;
		}

		current = controls.querySelector( '[data-bsh-picker-open="' + part + '"]' );

		if ( current ) {
			place( current.closest( '.bsh-swing-swatch' ) || current );
		}
	} );

	setFromHex( lastHex );
} )();
