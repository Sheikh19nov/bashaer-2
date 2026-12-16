/**
 * File archive-sort.js.
 *
 * Submits the archive sort form as soon as the selection changes.
 *
 * The form works on its own without this: it is a plain GET form with an Apply
 * button, which CSS hides once the bsh-js class is on the document. Nothing
 * here is required to change the sort order, only to save a tap.
 */
( function() {
	'use strict';

	var select = document.querySelector( '[data-bsh-sort]' );

	if ( ! select || ! select.form ) {
		return;
	}

	var form = select.form;

	select.addEventListener( 'change', function() {
		if ( 'function' === typeof form.requestSubmit ) {
			form.requestSubmit();
			return;
		}

		form.submit();
	} );
}() );
