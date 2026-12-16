/**
 * Run held marketing pixels only after SureCookie consent.
 *
 * SureCookie fires surecookie_applied when a stored choice is applied and
 * when the visitor changes it. surecookieManager is not available while the
 * document is still parsing, so this also reads the surecookie_user_consent
 * cookie if the manager has not loaded yet.
 */
( function() {
	'use strict';

	var released = false;

	function marketingAllowed() {
		var manager = window.surecookieManager;

		if ( manager && typeof manager.isAllowed === 'function' && typeof manager.hasConsent === 'function' ) {
			return manager.hasConsent() && manager.isAllowed( 'marketing' );
		}

		var match = document.cookie.match( /(?:^|;\s*)surecookie_user_consent=([^;]*)/ );

		if ( ! match ) {
			return false;
		}

		try {
			var data = JSON.parse( decodeURIComponent( match[1] ) );

			return !!( data && data.preferences && true === data.preferences.marketing );
		} catch ( error ) {
			return false;
		}
	}

	function release() {
		if ( released || ! marketingAllowed() ) {
			return;
		}

		var nodes = document.querySelectorAll( 'script[type="text/plain"][data-bsh-consent="marketing"]' );

		if ( ! nodes.length ) {
			return;
		}

		released = true;

		Array.prototype.forEach.call( nodes, function( node ) {
			var next = document.createElement( 'script' );

			Array.prototype.forEach.call( node.attributes, function( attr ) {
				if ( 'type' === attr.name || 0 === attr.name.indexOf( 'data-bsh-' ) ) {
					return;
				}

				next.setAttribute( attr.name, attr.value );
			} );

			var original = node.getAttribute( 'data-bsh-original-type' );

			if ( original && 'none' !== original && 'text/plain' !== original ) {
				next.setAttribute( 'type', original );
			}

			var src = node.getAttribute( 'src' );

			if ( src ) {
				next.async = false;
				next.src = src;
			} else {
				next.text = node.text;
			}

			if ( node.parentNode ) {
				node.parentNode.replaceChild( next, node );
			}
		} );
	}

	function schedule() {
		window.setTimeout( release, 0 );
	}

	window.addEventListener( 'surecookie_applied', schedule );
	window.addEventListener( 'surecookie_changed', schedule );
	window.addEventListener( 'load', schedule );
	schedule();
}() );
