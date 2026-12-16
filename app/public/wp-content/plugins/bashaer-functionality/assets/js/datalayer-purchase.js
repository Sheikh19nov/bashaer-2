/**
 * Push a purchase event to dataLayer once per order in this tab.
 */
( function() {
	'use strict';

	var payload = window.bashaerPurchase;

	if ( ! payload || ! payload.ecommerce || ! payload.ecommerce.transaction_id ) {
		return;
	}

	var key = 'bsh_dl_' + payload.ecommerce.transaction_id;

	try {
		if ( window.sessionStorage.getItem( key ) ) {
			return;
		}
		window.sessionStorage.setItem( key, '1' );
	} catch ( e ) {
		// Private mode can throw; the order meta is the real once-only lock.
	}

	window.dataLayer = window.dataLayer || [];
	window.dataLayer.push( { ecommerce: null } );
	window.dataLayer.push( {
		event: payload.event || 'purchase',
		ecommerce: payload.ecommerce
	} );
}() );
