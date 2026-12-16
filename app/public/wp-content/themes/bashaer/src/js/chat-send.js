/**
 * File chat-send.js.
 *
 * StoreAgent keeps Send disabled until its own input handler updates
 * currentMessage. That handler does not always run inside the shadow tree,
 * so a typed message never enables the button. This listens on the composed
 * path and sets the same property the widget already uses.
 */
( function() {
	'use strict';

	/**
	 * @param {Event} event Input event, including ones from a shadow root.
	 */
	function syncSend( event ) {
		var path = event.composedPath ? event.composedPath() : [];
		var field = null;
		var wrap = null;
		var host = null;
		var index;

		for ( index = 0; index < path.length; index++ ) {
			var node = path[ index ];

			if ( ! node || node.nodeType !== 1 ) {
				continue;
			}

			if ( node.tagName === 'STOREAGENT-CHAT-WIDGET' ) {
				host = node;
			}

			if ( ! node.classList ) {
				continue;
			}

			if ( node.classList.contains( 'chat-input__textarea' ) ) {
				field = node;
			}

			if ( node.classList.contains( 'chat-input' ) ) {
				wrap = node;
			}
		}

		if ( ! field ) {
			return;
		}

		var text = field.value || '';

		if ( host ) {
			host.currentMessage = text;
		}

		var button = wrap ? wrap.querySelector( '.chat-input__send' ) : null;

		if ( button ) {
			button.disabled = '' === text.trim();
		}
	}

	document.addEventListener( 'input', syncSend, true );
}() );
