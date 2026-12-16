/**
 * File cookie-banner.js.
 *
 * SureCookie marks the header, main content and footer aria-hidden while its
 * banner is open. The banner is a corner box, not a focus-trapped dialog, so
 * that hides the whole page from assistive technology. Undo it.
 */
( function() {
	'use strict';

	var selectors = [ '#bsh-header', '#primary', '#colophon', 'main', 'footer' ];

	function unlock() {
		if ( document.querySelector( 'dialog[open]' ) ) {
			return;
		}

		var banner = document.querySelector( '#surecookie-public-root .surecookie-banner-container, #surecookie-public-root .surecookie-banner-position-box-base' );

		if ( ! banner ) {
			return;
		}
		selectors.forEach( function( selector ) {
			Array.prototype.forEach.call( document.querySelectorAll( selector ), function( element ) {
				if ( element.closest && element.closest( '#surecookie-public-root' ) ) {
					return;
				}

				if ( 'true' === element.getAttribute( 'aria-hidden' ) ) {
					element.removeAttribute( 'aria-hidden' );
				}

				if ( element.hasAttribute( 'inert' ) && 'bsh-search-panel' !== element.id && 'bsh-drawer' !== element.id ) {
					element.removeAttribute( 'inert' );
				}
			} );
		} );
	}

	if ( 'MutationObserver' in window ) {
		var observer = new MutationObserver( unlock );
		observer.observe( document.documentElement, {
			attributes: true,
			subtree: true,
			attributeFilter: [ 'aria-hidden', 'inert' ]
		} );
	}

	document.addEventListener( 'DOMContentLoaded', unlock );

	/*
	 * Publish how far a bottom-anchored banner reaches up the screen, so the
	 * WhatsApp and chat dock (app.css, --dock-floor) can sit above it.
	 */
	var bannerSelector = '.surecookie-public-banner-wrapper > *, .cky-consent-container, #cookie-law-info-bar, [id*="cookie-notice"]';
	var root = document.documentElement;
	var frame = 0;

	function measure() {
		frame = 0;

		var reach = 0;

		Array.prototype.forEach.call( document.querySelectorAll( bannerSelector ), function( banner ) {
			var rect = banner.getBoundingClientRect();

			if ( rect.height && rect.bottom >= window.innerHeight - 2 ) {
				reach = Math.max( reach, window.innerHeight - rect.top );
			}
		} );

		root.style.setProperty( '--cookie-h', Math.round( reach ) + 'px' );
	}

	function schedule() {
		if ( ! frame ) {
			frame = window.requestAnimationFrame( measure );
		}
	}

	if ( 'MutationObserver' in window ) {
		new MutationObserver( schedule ).observe( document.body || root, { childList: true, subtree: true } );
	}

	if ( 'ResizeObserver' in window ) {
		var resize = new ResizeObserver( schedule );

		document.addEventListener( 'DOMContentLoaded', function() {
			var host = document.getElementById( 'surecookie-public-root' );

			if ( host ) {
				resize.observe( host );
			}
		} );
	}

	window.addEventListener( 'resize', schedule );
	window.addEventListener( 'load', schedule );
	document.addEventListener( 'DOMContentLoaded', schedule );
}() );
