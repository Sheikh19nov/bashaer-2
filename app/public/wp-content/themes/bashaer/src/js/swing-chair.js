/**
 * File swing-chair.js.
 *
 * Paints wicker and cushion through the shared material grade. The frame
 * stays the black or white photograph.
 */
( function() {
	'use strict';

	var preview = document.querySelector( '[data-bsh-swing-preview]' );
	var controls = document.querySelector( '[data-bsh-swing-controls]' );
	var dataNode = document.getElementById( 'bsh-swing-data' );

	if ( ! preview || ! controls || ! dataNode ) {
		return;
	}

	var data;

	try {
		data = JSON.parse( dataNode.textContent || '' );
	} catch ( error ) {
		return;
	}

	if ( ! data || ! data.models || ! data.palettes ) {
		return;
	}

	var stage = preview.querySelector( '[data-bsh-swing-stage]' );
	var baseImages = preview.querySelectorAll( '[data-layer="base"]' );
	var priceNode = controls.querySelector( '[data-bsh-swing-price]' );

	/**
	 * @param {string}  part    wicker or cushion.
	 * @param {Object}  color   Selected swatch.
	 * @param {string}  mask    Mask URL.
	 * @param {string}  shade   Shade image URL.
	 * @param {boolean} instant Skip the color transition while dragging.
	 */
	function paintPart( part, color, mask, shade, instant ) {
		var node = stage ? stage.querySelector( '[data-part="' + part + '"]' ) : null;
		var material = data.palettes[ part ] && data.palettes[ part ].material ? data.palettes[ part ].material : node && node.getAttribute( 'data-material' );
		var grade;

		if ( ! node || ! color ) {
			return;
		}

		if ( ! mask ) {
			node.hidden = true;
			return;
		}

		node.hidden = false;

		grade = window.bashaerMaterialGrade ? window.bashaerMaterialGrade( material || 'fabric-linen', color.hex, color.render || '' ) : null;
		node.classList.toggle( 'is-instant', !! instant );

		if ( grade ) {
			node.style.setProperty( '--mat-render', grade.render );
			node.style.setProperty( '--mat-contrast', String( grade.contrast ) );
			node.style.setProperty( '--mat-bright', String( grade.bright ) );
			node.style.setProperty( '--mat-shadow', String( grade.shadow ) );
			node.style.setProperty( '--mat-spec', String( grade.spec ) );
			node.style.setProperty( '--mat-color', String( grade.color ) );
			node.style.setProperty( '--mat-spec-mode', grade.specMode );
		}

		if ( mask ) {
			node.style.setProperty( '--bsh-mask', 'url("' + mask + '")' );
		}

		if ( shade ) {
			node.style.setProperty( '--bsh-shade', 'url("' + shade + '")' );
		}

		paintCanvas( node, color, mask, shade, material || 'fabric-linen' );
	}

	/**
	 * Draw the swatch onto the weave. The canvas is transparent everywhere
	 * the mask is empty, so the frame photograph and the room stay as shot.
	 *
	 * @param {HTMLElement} node     Part.
	 * @param {Object}      color    Selected swatch.
	 * @param {string}      mask     Mask URL.
	 * @param {string}      shade    Shade URL.
	 * @param {string}      material Preset id.
	 */
	function paintCanvas( node, color, mask, shade, material ) {
		var canvas = node.querySelector( '[data-bsh-paint]' );

		if ( ! canvas ) {
			canvas = document.createElement( 'canvas' );
			canvas.className = 'bsh-swing-paint';
			canvas.setAttribute( 'data-bsh-paint', '' );
			canvas.setAttribute( 'aria-hidden', 'true' );
			// Keep the painted cushion in the same box as the photograph.
			// A static canvas sits on the text baseline and the colour
			// lands below the cushion it is meant to cover.
			canvas.style.position = 'absolute';
			canvas.style.inset = '0';
			canvas.style.display = 'block';
			canvas.style.width = '100%';
			canvas.style.height = '100%';
			canvas.style.objectFit = 'fill';
			node.appendChild( canvas );
		}

		if ( color.id === 'natural' ) {
			canvas.hidden = true;
			node.classList.remove( 'is-painted' );
			node.classList.add( 'is-natural' );
			return;
		}

		node.classList.remove( 'is-natural' );

		if ( ! window.bashaerPaintMaterial || ! shade || ! mask || ! color.hex ) {
			canvas.hidden = true;
			return;
		}

		// Keep the canvas blind while the pixel pass runs so iOS Safari
		// never flashes a blank or half-painted frame between swaps.
		canvas.hidden = true;

		window.bashaerPaintMaterial( canvas, shade, mask, color.hex, material, color.render || '' ).then( function( ok ) {
			if ( ok ) {
				canvas.hidden = false;
				node.classList.add( 'is-painted' );
				if ( stage ) {
					stage.classList.add( 'is-painted' );
				}
			} else {
				canvas.hidden = true;
				node.classList.remove( 'is-painted' );
			}
		} );
	}

	/**
	 * @param {string} name Field name.
	 * @return {string}
	 */
	function checkedValue( name ) {
		var input = controls.querySelector( 'input[name="' + name + '"]:checked' );
		return input ? input.value : '';
	}

	/**
	 * @param {string} id Model id.
	 * @return {Object|null}
	 */
	function modelById( id ) {
		var i;

		for ( i = 0; i < data.models.length; i++ ) {
			if ( data.models[ i ].id === id ) {
				return data.models[ i ];
			}
		}

		return data.models[ 0 ] || null;
	}

	/**
	 * @param {string} part Palette key.
	 * @param {string} id   Color id.
	 * @return {Object|null}
	 */
	function colorById( part, id ) {
		var colors = data.palettes[ part ] ? data.palettes[ part ].colors : [];
		var i;

		for ( i = 0; i < colors.length; i++ ) {
			if ( colors[ i ].id === id ) {
				return colors[ i ];
			}
		}

		return null;
	}

	/**
	 * @param {string} part wicker, cushion or frame.
	 * @return {{id: string, name: string, hex: string, extra: number}}
	 */
	function selectionColor( part ) {
		var palette = data.palettes[ part ];
		var id = checkedValue( 'bashaer_swing_' + part );
		var color;

		if ( 'custom' === id && palette && palette.allowCustom && 'frame' !== part ) {
			var hexField = controls.querySelector( '[data-bsh-swing-hex="' + part + '"]' );
			var customHex = hexField ? String( hexField.value || '' ).toUpperCase() : '';

			if ( ! /^#[0-9A-F]{6}$/.test( customHex ) ) {
				customHex = palette.colors.length ? palette.colors[ 0 ].hex : '#000000';
			}

			return {
				id: 'custom',
				name: palette.customName || 'Custom',
				hex: customHex,
				extra: palette.customExtra || 0
			};
		}

		color = colorById( part, id );

		if ( ! color ) {
			color = palette && palette.colors.length ? palette.colors[ 0 ] : { id: '', name: '', hex: '#000000', extra: 0 };
		}

		return color;
	}

	/**
	 * @param {number} amount PKR.
	 * @return {string}
	 */
	function formatPrice( amount ) {
		var currency = data.currency || {};
		var decimals = currency.decimals || 0;
		var thousand = currency.thousand || ',';
		var decimal = currency.decimal || '.';
		var fixed = ( Math.round( amount * Math.pow( 10, decimals ) ) / Math.pow( 10, decimals ) ).toFixed( decimals );
		var parts = fixed.split( '.' );
		var whole = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, thousand );
		var text = decimals > 0 ? whole + decimal + parts[ 1 ] : whole;

		return ( currency.symbol || 'Rs' ) + ' ' + text;
	}

	/**
	 * @param {string} template Preview sentence with %1$s placeholders.
	 * @param {string[]} values Values.
	 * @return {string}
	 */
	function formatLabel( template, values ) {
		return ( template || '%1$s, %2$s wicker, %3$s cushion, %4$s frame' ).replace( /%(\d)\$s/g, function( match, index ) {
			return values[ Number( index ) - 1 ] || '';
		} );
	}

	/**
	 * @param {HTMLImageElement} image Image.
	 * @param {string}           url   Next URL.
	 */
	function setSrc( image, url ) {
		if ( image && url && image.src !== url ) {
			image.src = url;
		}
	}

	/**
	 * Mask and shade that line up with the black or white photograph.
	 *
	 * @param {Object} model Model.
	 * @param {string} part  wicker or cushion.
	 * @param {string} frame Frame id.
	 * @return {{mask: string, shade: string}}
	 */
	function partLayer( model, part, frame ) {
		var layers = model.layers || {};
		var white = 'white' === frame;

		if ( 'cushion' === part ) {
			return {
				mask: white ? ( layers.cushionMaskWhite || '' ) : ( layers.cushionMask || '' ),
				shade: white && layers.cushionShadeWhite ? layers.cushionShadeWhite : layers.cushionShade
			};
		}

		return {
			mask: white ? ( layers.wickerMaskWhite || '' ) : ( layers.wickerMask || '' ),
			shade: white && layers.wickerShadeWhite ? layers.wickerShadeWhite : layers.wickerShade
		};
	}

	/**
	 * Paint the current radios. A newer call cancels an older model swap.
	 *
	 * @param {boolean} instant Skip the color tween. Used while the custom
	 *                          picker is dragging.
	 */
	function paint( instant ) {
		var model = modelById( checkedValue( 'bashaer_swing_model' ) );
		var wicker = selectionColor( 'wicker' );
		var cushion = selectionColor( 'cushion' );
		var frame = selectionColor( 'frame' );
		var price;
		var nameNode;

		if ( ! model ) {
			return;
		}

		price = ( model.basePrice || 0 ) + ( wicker.extra || 0 ) + ( cushion.extra || 0 ) + ( frame.extra || 0 );

		if ( priceNode ) {
			priceNode.textContent = formatPrice( price );
		}

		[ 'wicker', 'cushion', 'frame' ].forEach( function( part ) {
			var chosen = 'wicker' === part ? wicker : ( 'cushion' === part ? cushion : frame );
			nameNode = controls.querySelector( '[data-bsh-swing-name="' + part + '"]' );

			if ( nameNode ) {
				nameNode.textContent = chosen.name || '';
			}
		} );

		Array.prototype.forEach.call( controls.querySelectorAll( '[data-thumb="wicker"]' ), function( node ) {
			node.style.backgroundColor = wicker.hex;
		} );
		Array.prototype.forEach.call( controls.querySelectorAll( '[data-thumb="cushion"]' ), function( node ) {
			node.style.backgroundColor = cushion.hex;
		} );

		if ( stage ) {
			stage.setAttribute( 'aria-label', formatLabel( data.i18n && data.i18n.preview, [ model.name, wicker.name, cushion.name, frame.name ] ) );
			stage.style.setProperty( '--bsh-silhouette', 'url("' + ( 'white' === frame.id ? model.layers.baseWhite : model.layers.baseBlack ) + '")' );
		}

		Array.prototype.forEach.call( baseImages, function( image ) {
			var tone = image.getAttribute( 'data-frame' );
			var on = tone === frame.id;
			image.classList.toggle( 'is-on', on );

			if ( on ) {
				setSrc( image, 'white' === tone ? model.layers.baseWhite : model.layers.baseBlack );
			}
		} );

		var wickerLayer = partLayer( model, 'wicker', frame.id );
		var cushionLayer = partLayer( model, 'cushion', frame.id );

		paintPart( 'wicker', wicker, wickerLayer.mask, wickerLayer.shade, instant );
		paintPart( 'cushion', cushion, cushionLayer.mask, cushionLayer.shade, instant );
		syncUrl( frame, wicker, cushion );
	}

	/**
	 * Keep a shareable link on the three selected swatches.
	 *
	 * @param {{id: string}} frame   Frame swatch.
	 * @param {{id: string}} wicker  Wicker swatch.
	 * @param {{id: string}} cushion Cushion swatch.
	 */
	function syncUrl( frame, wicker, cushion ) {
		try {
			var url = new URL( window.location.href );
			url.searchParams.set( 'bsc_frame', frame.id || '' );
			url.searchParams.set( 'bsc_wicker', wicker.id || '' );
			url.searchParams.set( 'bsc_cushion', cushion.id || '' );
			window.history.replaceState( null, '', url.toString() );
		} catch ( error ) {
			return;
		}
	}

	/**
	 * @param {string} name  Field name.
	 * @param {string} value Value to check.
	 */
	function checkRadio( name, value ) {
		var input = controls.querySelector( 'input[name="' + name + '"][value="' + value + '"]' );

		if ( input ) {
			input.checked = true;
		}
	}

	controls.addEventListener( 'change', function( event ) {
		var target = event.target;

		if ( ! target || ! target.name ) {
			return;
		}

		if ( 'bashaer_swing_model' === target.name || 'bashaer_swing_wicker' === target.name || 'bashaer_swing_cushion' === target.name || 'bashaer_swing_frame' === target.name ) {
			paint( false );
		}
	} );

	controls.addEventListener( 'bsh-swing-custom', function( event ) {
		var detail = event.detail || {};
		var field = controls.querySelector( '[data-bsh-swing-hex="' + detail.part + '"]' );

		if ( ! field || ! /^#[0-9A-F]{6}$/i.test( detail.hex || '' ) ) {
			return;
		}

		field.value = String( detail.hex ).toUpperCase();
		checkRadio( 'bashaer_swing_' + detail.part, 'custom' );
		paint( true );
	} );

	var reset = controls.querySelector( '[data-bsh-swing-reset]' );

	if ( reset ) {
		reset.addEventListener( 'click', function() {
			var model = modelById( checkedValue( 'bashaer_swing_model' ) );
			var defaults = model && model.defaults ? model.defaults : {};
			var wicker = colorById( 'wicker', defaults.wicker || '' );

			checkRadio( 'bashaer_swing_wicker', defaults.wicker || '' );
			checkRadio( 'bashaer_swing_cushion', defaults.cushion || '' );
			checkRadio( 'bashaer_swing_frame', defaults.frame || '' );

			if ( wicker && wicker.hex ) {
				var hexField = controls.querySelector( '[data-bsh-swing-hex="wicker"]' );

				if ( hexField ) {
					hexField.value = wicker.hex;
				}
			}

			controls.dispatchEvent( new CustomEvent( 'bsh-swing-picker-close' ) );
			paint();
		} );
	}

	paint();
} )();
