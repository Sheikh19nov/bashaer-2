/**
 * Sofa customizer.
 *
 * Colour changes set --bsc-color. The mask and the base image stay put.
 */
( function() {
	'use strict';

	var seen = {};

	/**
	 * @param {string} hex #RRGGBB or RRGGBB.
	 * @return {string}
	 */
	function normalizeHex( hex ) {
		var raw = String( hex || '' ).trim().replace( /^#/, '' );

		if ( /^[0-9a-fA-F]{6}$/.test( raw ) ) {
			return '#' + raw.toUpperCase();
		}

		return '';
	}

	/**
	 * Screen-layer strength for a custom colour. Palette swatches carry their own.
	 *
	 * @param {string} hex #RRGGBB.
	 * @return {number}
	 */
	function liftFor( hex ) {
		var raw = hex.replace( '#', '' );
		var channels = [ 0, 2, 4 ].map( function( index ) {
			var value = parseInt( raw.substr( index, 2 ), 16 ) / 255;

			return value <= 0.04045 ? value / 12.92 : Math.pow( ( value + 0.055 ) / 1.055, 2.4 );
		} );
		var y = ( 0.2126 * channels[0] ) + ( 0.7152 * channels[1] ) + ( 0.0722 * channels[2] );

		if ( y >= 0.7 ) {
			return 0.16;
		}

		if ( y >= 0.45 ) {
			return 0.08;
		}

		return 0;
	}

	/**
	 * @param {string} url Image URL.
	 */
	function prefetch( url ) {
		if ( ! url || prefetch.cache[ url ] ) {
			return;
		}

		prefetch.cache[ url ] = true;
		var image = new Image();
		image.crossOrigin = 'anonymous';
		image.setAttribute( 'data-no-lazy', '1' );
		image.className = 'skip-lazy';
		image.src = url;
	}

	prefetch.cache = {};

	/**
	 * @param {string} name Model name.
	 * @param {string} color Colour name.
	 * @param {string} template Alt template.
	 * @return {string}
	 */
	function altText( name, color, template ) {
		var label = /sofa|chair|swing/i.test( name ) ? name : name + ' sofa';

		return String( template || '%1$s in %2$s' ).replace( '%1$s', label ).replace( '%2$s', color );
	}

	/**
	 * @param {string} key Instance key.
	 */
	function init( key ) {
		var stage = document.querySelector( '[data-bsc-key="' + key + '"] [data-bsc-stage]' );
		var root = stage ? stage.closest( '.bsc' ) : null;
		var dataNode = root ? root.querySelector( '[data-bsc-data]' ) : null;
		var controls = document.querySelector( '[data-bsc-controls][data-bsc-key="' + key + '"]' );
		var models = document.querySelector( '[data-bsc-models][data-bsc-key="' + key + '"]' );

		if ( ! root || ! dataNode || ! stage ) {
			return;
		}

		var data;

		try {
			data = JSON.parse( dataNode.textContent || '' );
		} catch ( error ) {
			return;
		}

		var base = root.querySelector( '[data-bsc-base]' );
		var nameEl = controls ? controls.querySelector( '[data-bsc-name]' ) : null;
		var hexEl = controls ? controls.querySelector( '[data-bsc-hex]' ) : null;
		var form = document.querySelector( 'form.cart' );
		var frames = document.querySelector( '[data-bsc-frames][data-bsc-key="' + key + '"]' );
		var cushions = document.querySelector( '[data-bsc-cushions][data-bsc-key="' + key + '"]' );
		var fields = {
			name: form ? form.querySelectorAll( '[data-bsc-field="name"]' ) : [],
			hex: form ? form.querySelectorAll( '[data-bsc-field="hex"]' ) : [],
			cushionName: form ? form.querySelectorAll( '[data-bsc-field="cushion-name"]' ) : [],
			cushionHex: form ? form.querySelectorAll( '[data-bsc-field="cushion-hex"]' ) : [],
			view: form ? form.querySelector( '[data-bsc-field="view"]' ) : null,
			frame: form ? form.querySelector( '[data-bsc-field="frame"]' ) : null
		};

		function writeFields( list, value ) {
			Array.prototype.forEach.call( list, function( field ) {
				field.value = value;
			} );
		}

		/**
		 * @param {string} hex Hex.
		 * @param {string} name Colour name.
		 * @param {number} lift Lift.
		 * @param {boolean} custom Custom swatch.
		 */
		function applyColor( hex, name, lift, custom ) {
			hex = normalizeHex( hex ) || data.color.hex;
			liveColor.hex = hex;
			liveColor.custom = !! custom;
			stage.style.setProperty( '--bsc-color', hex );
			stage.style.setProperty( '--bsc-lift', String( lift ) );

			if ( nameEl ) {
				nameEl.textContent = name;
			}

			if ( hexEl ) {
				hexEl.hidden = ! custom;
				hexEl.textContent = custom ? hex : '';
			}

			writeFields( fields.name, name );
			writeFields( fields.hex, hex );

			if ( base ) {
				base.alt = altText( data.name, name, data.alt );
			}

			paintLinks( hex );
			paintWhatsapp( name, hex );
			paintInquiry( name, hex );
			showPicture( hex, custom );
			queuePaint();
			remember( hex );

			try {
				var url = new URL( window.location.href );
				url.searchParams.set( 'bsc_color', hex.replace( '#', '' ) );
				window.history.replaceState( null, '', url.toString() );
			} catch ( error ) {
				return;
			}
		}

		/**
		 * @param {string} hex Hex.
		 */
		function paintLinks( hex ) {
			if ( ! models ) {
				return;
			}

			models.querySelectorAll( '[data-bsc-model-link]' ).forEach( function( link ) {
				try {
					var url = new URL( link.href );
					url.searchParams.set( 'bsc_color', hex.replace( '#', '' ) );
					link.href = url.toString();
				} catch ( error ) {
					return;
				}
			} );
		}

		/**
		 * @param {string} name Colour name.
		 * @param {string} hex Hex.
		 */
		function paintWhatsapp( name, hex ) {
			if ( ! data.number ) {
				return;
			}

			var page = new URL( window.location.href );
			page.searchParams.set( 'bsc_color', hex.replace( '#', '' ) );
			var frameLabel = currentFrameLabel();

			if ( frameLabel ) {
				page.searchParams.set( 'bsc_frame', fields.frame ? fields.frame.value : '' );
				name = name + ', ' + frameLabel + ' rod';
			}

			if ( data.cushion && liveCushion && liveCushion.hex ) {
				page.searchParams.set( 'bsc_cushion', liveCushion.hex.replace( '#', '' ) );
				name = name + ', ' + ( liveCushion.name || 'Cushion' ) + ' cushion';
			}

			var text = String( data.template || '' )
				.replace( '%1$s', data.name )
				.replace( '%2$s', name )
				.replace( '%3$s', hex )
				.replace( '%4$s', page.toString() );
			var href = 'https://wa.me/' + data.number + '?text=' + encodeURIComponent( text );

			document.querySelectorAll( '[data-bsc-wa]' ).forEach( function( link ) {
				link.href = href;
			} );
		}

		/**
		 * @param {string} name Colour name.
		 * @param {string} hex Hex.
		 */
		function paintInquiry( name, hex ) {
			document.querySelectorAll( '[data-bsc-ask]' ).forEach( function( link ) {
				try {
					var ask = new URL( link.href, window.location.href );
					ask.searchParams.set( 'item', data.name );
					ask.searchParams.set( 'bsc_color', hex.replace( '#', '' ) );

					if ( data.cushion && liveCushion && liveCushion.hex ) {
						ask.searchParams.set( 'bsc_cushion', liveCushion.hex.replace( '#', '' ) );
						name = name + ', ' + ( liveCushion.name || 'Cushion' ) + ' cushion';
					}

					ask.searchParams.set( 'color', name + ' (' + hex + ')' );
					link.href = ask.toString();
				} catch ( error ) {
					return;
				}
			} );
		}

		/**
		 * Use a photographed colour when that file exists. Otherwise keep the mask tint.
		 *
		 * @param {string}  hex    #RRGGBB.
		 * @param {boolean} custom Custom swatch.
		 * @return {string}
		 */
		function pictureFor( hex, custom ) {
			var viewId = fields.view ? fields.view.value : data.view;
			var view = ( data.views || [] )[ 0 ] || null;
			var id = '';

			( data.views || [] ).some( function( candidate ) {
				if ( candidate.id === viewId ) {
					view = candidate;
					return true;
				}

				return false;
			} );

			if ( ! custom && data.variants && ( ! view || view.id === 'front' ) ) {
				( data.swatches || [] ).some( function( swatch ) {
					if ( swatch.hex === hex ) {
						id = swatch.id;
						return true;
					}

					return false;
				} );

				if ( id && data.variants[ id ] ) {
					return data.variants[ id ];
				}
			}

			return view && view.base ? view.base : '';
		}

		/**
		 * @param {string}  hex    #RRGGBB.
		 * @param {boolean} custom Custom swatch.
		 */
		function showPicture( hex, custom ) {
			var next = pictureFor( hex, custom );

			if ( base && next && base.getAttribute( 'src' ) !== next ) {
				base.src = next;
			}
		}

		/**
		 * @param {string} hex #RRGGBB.
		 * @return {string}
		 */
		function renderFor( hex ) {
			var found = '';

			( data.swatches || [] ).some( function( swatch ) {
				if ( swatch.hex === hex && swatch.render ) {
					found = swatch.render;
					return true;
				}

				return false;
			} );

			return found;
		}

		/**
		 * @return {Object|null}
		 */
		/**
		 * @return {string}
		 */
		function currentFrameLabel() {
			var id = fields.frame ? fields.frame.value : '';
			var label = '';

			( data.views || [] ).some( function( view ) {
				return ( view.frames || [] ).some( function( frame ) {
					if ( frame.id === id ) {
						label = frame.label || id;
						return true;
					}

					return false;
				} );
			} );

			return label;
		}

		/**
		 * @param {string} value black, white, or a hex colour.
		 * @return {string}
		 */
		function frameId( value ) {
			var raw = String( value || '' ).replace( '#', '' );

			if ( /^[0-9a-fA-F]{6}$/.test( raw ) ) {
				var red = parseInt( raw.slice( 0, 2 ), 16 );
				var green = parseInt( raw.slice( 2, 4 ), 16 );
				var blue = parseInt( raw.slice( 4, 6 ), 16 );
				var lum = ( 0.2126 * red ) + ( 0.7152 * green ) + ( 0.0722 * blue );

				return lum >= 195 ? 'white' : 'black';
			}

			return value === 'white' ? 'white' : 'black';
		}

		/**
		 * Swap the front photo and mask for a black or white frame.
		 *
		 * @param {string} id black, white, or a hex colour.
		 */
		function useFrame( id ) {
			var view = null;
			var chosen = null;

			id = frameId( id );

			( data.views || [] ).some( function( candidate ) {
				if ( candidate.id === 'front' ) {
					view = candidate;
					return true;
				}

				return false;
			} );

			if ( ! view ) {
				return;
			}

			( view.frames || [] ).some( function( frame ) {
				if ( frame.id === id ) {
					chosen = frame;
					return true;
				}

				return false;
			} );

			if ( ! chosen ) {
				return;
			}

			view.base = chosen.base;
			view.mask = chosen.mask || '';
			view.shell = chosen.shell || '';
			view.cushion = chosen.cushion || '';
			view.width = chosen.width;
			view.height = chosen.height;
			view.frame = chosen.id;

			var frameName = root.querySelector( '[data-bsc-frame-name]' );

			if ( frameName ) {
				frameName.textContent = chosen.label || chosen.id;
			}
			stage.style.setProperty( '--bsc-ratio', view.width + '/' + view.height );
			stage.style.setProperty( '--bsc-mask', view.mask ? 'url("' + view.mask + '")' : 'none' );
			stage.style.setProperty( '--bsc-silhouette', 'url("' + view.base + '")' );

			if ( base ) {
				base.width = view.width;
				base.height = view.height;
				base.src = view.base;
			}

			if ( fields.frame ) {
				fields.frame.value = chosen.id;
			}

			try {
				var url = new URL( window.location.href );
				url.searchParams.set( 'bsc_frame', chosen.id );
				window.history.replaceState( null, '', url.toString() );
			} catch ( error ) {
				return;
			}
		}

		function currentView() {
			var viewId = fields.view ? fields.view.value : data.view;
			var found = ( data.views || [] )[ 0 ] || null;

			( data.views || [] ).some( function( view ) {
				if ( view.id === viewId ) {
					found = view;
					return true;
				}

				return false;
			} );

			return found;
		}

		/**
		 * Paint the cloth on a canvas. The room stays the photograph.
		 * A real colour photo replaces the canvas.
		 *
		 * @param {string}  hex    Swatch hex.
		 * @param {boolean} custom Custom swatch.
		 * @return {Promise<boolean>}
		 */
		function paintMaterial( hex, custom ) {
			var mat = stage.querySelector( '[data-bsc-mat]' );
			var view = currentView();
			var viewBase = view && view.base ? view.base : '';
			var photo = pictureFor( hex, custom );
			var photographed = !!( photo && viewBase && photo !== viewBase );
			var canvas = stage.querySelector( '[data-bsc-paint]' );
			var material = data.material || ( mat && mat.getAttribute( 'data-material' ) ) || 'fabric-linen';
			var render = custom ? '' : renderFor( hex );
			var grade;

			var hardware = stage.querySelector( '[data-bsc-hardware]' );

			if ( ! canvas ) {
				canvas = document.createElement( 'canvas' );
				canvas.className = 'bsc-paint';
				canvas.setAttribute( 'data-bsc-paint', '' );
				canvas.setAttribute( 'aria-hidden', 'true' );
				canvas.style.imageRendering = 'auto';

				if ( mat && mat.parentNode ) {
					mat.parentNode.insertBefore( canvas, mat );
				} else {
					stage.appendChild( canvas );
				}
			}

			if ( ! hardware ) {
				hardware = document.createElement( 'canvas' );
				hardware.className = 'bsc-hardware';
				hardware.setAttribute( 'data-bsc-hardware', '' );
				hardware.setAttribute( 'aria-hidden', 'true' );
				hardware.style.imageRendering = 'auto';
				stage.appendChild( hardware );
			}

			if ( photographed ) {
				canvas.hidden = true;
				hardware.hidden = true;
				stage.classList.remove( 'is-painted', 'is-stacked' );

				if ( mat ) {
					mat.hidden = true;
				}

				return Promise.resolve( false );
			}

			canvas.hidden = false;

			if ( mat && window.bashaerMaterialGrade ) {
				grade = window.bashaerMaterialGrade( material, hex, render );

				if ( viewBase ) {
					mat.style.setProperty( '--bsh-shade', 'url("' + viewBase + '")' );
				}

				mat.style.setProperty( '--mat-render', grade.render );
				mat.style.setProperty( '--mat-contrast', String( grade.contrast ) );
				mat.style.setProperty( '--mat-bright', String( grade.bright ) );
				mat.style.setProperty( '--mat-shadow', String( grade.shadow ) );
				mat.style.setProperty( '--mat-spec', String( grade.spec ) );
				mat.style.setProperty( '--mat-color', String( grade.color ) );
				mat.style.setProperty( '--mat-spec-mode', grade.specMode );
			}

			if ( ! view || ! window.bashaerPaintMaterial || ! viewBase ) {
				stage.classList.add( 'is-fallback' );
				stage.classList.remove( 'is-painted', 'is-stacked' );
				hardware.hidden = true;

				if ( mat ) {
					mat.hidden = false;
				}

				return Promise.resolve( false );
			}

			var cushionHex = liveCushion && liveCushion.hex ? liveCushion.hex : hex;
			var cushionRender = liveCushion && liveCushion.custom ? '' : renderFor( cushionHex );
			var zones = ( view.cushion && window.bashaerPaintMaterialZones ) ? [
				{
					mask: view.shell || view.mask || '',
					hex: hex,
					render: render || hex,
					material: material
				},
				{
					mask: view.cushion,
					hex: cushionHex,
					render: cushionRender || cushionHex,
					material: 'fabric-linen'
				}
			] : null;
			var cloth = zones
				? window.bashaerPaintMaterialZones( canvas, viewBase, zones, material )
				: window.bashaerPaintMaterial( canvas, viewBase, view.mask || '', hex, material, render );

			return Promise.all( [
				cloth,
				window.bashaerPaintHardware ? window.bashaerPaintHardware( hardware, viewBase, view.mask || '' ) : Promise.resolve( false )
			] ).then( function( result ) {
				var painted = !! result[ 0 ];
				var stacked = painted && !! result[ 1 ];

				if ( canvas.hidden ) {
					return false;
				}

				stage.classList.toggle( 'is-painted', painted );
				stage.classList.toggle( 'is-fallback', ! painted );
				stage.classList.toggle( 'is-stacked', stacked );
				hardware.hidden = ! stacked;

				if ( mat ) {
					mat.hidden = painted;
				}

				return painted;
			} );
		}

		var painting = false;
		var paintFrame = 0;
		var paintQueued = false;

		/**
		 * Coalesce rapid picker moves into one paint per animation frame and
		 * never stack a second pixel pass while one is still running.
		 */
		function queuePaint() {
			if ( painting ) {
				paintQueued = true;
				return;
			}

			if ( paintFrame ) {
				return;
			}

			if ( ! window.requestAnimationFrame ) {
				startPaint();
				return;
			}

			paintFrame = window.requestAnimationFrame( function() {
				paintFrame = 0;
				startPaint();
			} );
		}

		function startPaint() {
			painting = true;
			paintQueued = false;

			Promise.resolve( paintMaterial( liveColor.hex, liveColor.custom ) ).then( function() {
				painting = false;
				revealStage();

				if ( paintQueued ) {
					queuePaint();
				}
			} );
		}

		/**
		 * Reveal the photograph after the first canvas frame is on screen,
		 * so a ?bsc_color= deep link never flashes the neutral base.
		 */
		function revealStage() {
			stage.classList.remove( 'is-pending-paint' );
		}

		/**
		 * @param {string} hex Hex.
		 */
		function remember( hex ) {
			try {
				window.sessionStorage.setItem( 'bsc_color', hex );
			} catch ( error ) {
				return;
			}
		}

		/**
		 * @param {string} viewId View id.
		 */
		function applyView( viewId ) {
			var view = null;

			( data.views || [] ).some( function( candidate ) {
				if ( candidate.id === viewId ) {
					view = candidate;
					return true;
				}

				return false;
			} );

			if ( ! view || ! base ) {
				return;
			}

			stage.style.setProperty( '--bsc-ratio', view.width + '/' + view.height );
			stage.style.setProperty( '--bsc-mask', view.mask ? 'url("' + view.mask + '")' : 'none' );
			stage.style.setProperty( '--bsc-silhouette', 'url("' + view.base + '")' );
			base.width = view.width;
			base.height = view.height;
			base.src = view.base;

			if ( fields.view ) {
				fields.view.value = view.id;
			}

			showPicture( liveColor.hex, liveColor.custom );
			queuePaint();

			root.querySelectorAll( '[data-bsc-view]' ).forEach( function( button ) {
				var on = button.getAttribute( 'data-bsc-view' ) === view.id;
				button.classList.toggle( 'is-current', on );
				button.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
		}

		var liveColor = {
			hex: normalizeHex( data.color && data.color.hex ) || '',
			custom: !!( data.color && data.color.custom )
		};
		var liveCushion = {
			hex: normalizeHex( data.cushion && data.cushion.hex ) || liveColor.hex,
			name: ( data.cushion && data.cushion.name ) || '',
			custom: !!( data.cushion && data.cushion.custom )
		};
		var customRadio = null;

		/**
		 * @param {string} hex Hex.
		 * @param {string} name Colour name.
		 * @param {boolean} custom Custom swatch.
		 */
		function applyCushion( hex, name, custom ) {
			hex = normalizeHex( hex ) || liveCushion.hex || liveColor.hex;
			liveCushion.hex = hex;
			liveCushion.name = name;
			liveCushion.custom = !! custom;

			var nameElCushion = cushions ? cushions.querySelector( '[data-bsc-cushion-name]' ) : null;
			var hexElCushion = cushions ? cushions.querySelector( '[data-bsc-cushion-hex]' ) : null;

			if ( nameElCushion ) {
				nameElCushion.textContent = name;
			}

			if ( hexElCushion ) {
				hexElCushion.hidden = ! custom;
				hexElCushion.textContent = custom ? hex : '';
			}

			writeFields( fields.cushionName, name );
			writeFields( fields.cushionHex, hex );
			paintWhatsapp( nameEl ? nameEl.textContent : '', liveColor.hex );
			paintInquiry( nameEl ? nameEl.textContent : '', liveColor.hex );
			queuePaint();

			try {
				var url = new URL( window.location.href );
				url.searchParams.set( 'bsc_cushion', hex.replace( '#', '' ) );
				window.history.replaceState( null, '', url.toString() );
			} catch ( error ) {
				return;
			}
		}

		if ( frames ) {
			frames.querySelectorAll( '[data-bsc-frame]' ).forEach( function( input ) {
				input.addEventListener( 'change', function() {
					if ( ! input.checked ) {
						return;
					}

					useFrame( input.value );
					paintWhatsapp( nameEl ? nameEl.textContent : '', liveColor.hex );
					paintInquiry( nameEl ? nameEl.textContent : '', liveColor.hex );
					queuePaint();
				} );
			} );

			var checkedFrame = frames.querySelector( '[data-bsc-frame]:checked' );

			if ( checkedFrame ) {
				useFrame( checkedFrame.value );
			}
		}

		if ( cushions ) {
			cushions.querySelectorAll( '[data-bsc-cushion-swatch]' ).forEach( function( input ) {
				input.addEventListener( 'change', function() {
					if ( ! input.checked || input.value === 'custom' ) {
						return;
					}

					applyCushion( input.getAttribute( 'data-hex' ), input.getAttribute( 'data-name' ), false );
				} );
			} );

			var cushionInput = cushions.querySelector( '[data-bsc-cushion-color]' );
			var cushionCustom = cushions.querySelector( '[data-bsc-cushion-swatch][value="custom"]' );

			if ( cushionInput ) {
				var useCushionCustom = function() {
					var hex = normalizeHex( cushionInput.value );
					var match = null;

					if ( ! hex ) {
						return;
					}

					( data.swatches || [] ).some( function( swatch ) {
						if ( swatch.hex === hex ) {
							match = swatch;
							return true;
						}

						return false;
					} );

					if ( match ) {
						var palette = cushions.querySelector( '[data-bsc-cushion-swatch][data-hex="' + match.hex + '"]:not([value="custom"])' );

						if ( palette ) {
							palette.checked = true;
						}

						applyCushion( match.hex, match.name, false );
						return;
					}

					if ( cushionCustom ) {
						cushionCustom.checked = true;
					}

					applyCushion( hex, data.custom || 'Custom', true );
				};

				cushionInput.addEventListener( 'input', useCushionCustom );
				cushionInput.addEventListener( 'change', useCushionCustom );
			}
		}

		if ( controls ) {
			controls.querySelectorAll( '[data-bsc-swatch]' ).forEach( function( input ) {
				input.addEventListener( 'change', function() {
					if ( ! input.checked || input.value === 'custom' ) {
						return;
					}

					applyColor( input.getAttribute( 'data-hex' ), input.getAttribute( 'data-name' ), parseFloat( input.getAttribute( 'data-lift' ) ) || 0, false );
				} );
			} );

			var colorInput = controls.querySelector( '[data-bsc-color]' );
			customRadio = controls.querySelector( '[data-bsc-swatch][value="custom"]' );

			if ( colorInput ) {
				var useCustom = function() {
					var hex = normalizeHex( colorInput.value );
					var match = null;

					if ( ! hex ) {
						return;
					}

					( data.swatches || [] ).some( function( swatch ) {
						if ( swatch.hex === hex ) {
							match = swatch;
							return true;
						}

						return false;
					} );

					if ( match ) {
						var palette = controls.querySelector( '[data-bsc-swatch][data-hex="' + match.hex + '"]:not([value="custom"])' );

						if ( palette ) {
							palette.checked = true;
						}

						applyColor( match.hex, match.name, match.lift, false );
						return;
					}

					if ( customRadio ) {
						customRadio.checked = true;
					}

					applyColor( hex, data.custom || 'Custom', liftFor( hex ), true );
				};

				colorInput.addEventListener( 'input', useCustom );
				colorInput.addEventListener( 'change', useCustom );
			}

			if ( customRadio ) {
				customRadio.addEventListener( 'keydown', function( event ) {
					if ( ( event.key === 'Enter' || event.key === ' ' ) && colorInput ) {
						event.preventDefault();
						colorInput.click();
					}
				} );
			}
		}

		root.querySelectorAll( '[data-bsc-view]' ).forEach( function( button ) {
			button.addEventListener( 'click', function() {
				applyView( button.getAttribute( 'data-bsc-view' ) );
			} );
		} );

		if ( models ) {
			models.addEventListener( 'mouseover', function( event ) {
				var link = event.target.closest ? event.target.closest( '[data-bsc-model-link]' ) : null;

				if ( ! link ) {
					return;
				}

				prefetch( link.getAttribute( 'data-bsc-prefetch-base' ) );
				prefetch( link.getAttribute( 'data-bsc-prefetch-mask' ) );
			} );

			models.addEventListener( 'focusin', function( event ) {
				var link = event.target.closest ? event.target.closest( '[data-bsc-model-link]' ) : null;

				if ( ! link ) {
					return;
				}

				prefetch( link.getAttribute( 'data-bsc-prefetch-base' ) );
				prefetch( link.getAttribute( 'data-bsc-prefetch-mask' ) );
			} );
		}

		( data.views || [] ).forEach( function( view ) {
			prefetch( view.base );
			prefetch( view.mask );
			prefetch( view.shell );
			prefetch( view.cushion );
			( view.frames || [] ).forEach( function( frame ) {
				prefetch( frame.base );
				prefetch( frame.mask );
				prefetch( frame.shell );
				prefetch( frame.cushion );
			} );
		} );

		var fromUrl = '';

		try {
			fromUrl = new URL( window.location.href ).searchParams.get( 'bsc_color' ) || '';
		} catch ( error ) {
			fromUrl = '';
		}

		var urlHex = normalizeHex( fromUrl );
		var currentHex = normalizeHex( data.color && data.color.hex );

		if ( fromUrl ) {
			stage.classList.add( 'is-pending-paint' );
		}

		if ( urlHex && urlHex !== currentHex ) {
			var match = null;

			( data.swatches || [] ).some( function( swatch ) {
				if ( swatch.hex === urlHex ) {
					match = swatch;
					return true;
				}

				return false;
			} );

			if ( match && controls ) {
				var radio = controls.querySelector( '[data-bsc-swatch][data-hex="' + match.hex + '"]:not([value="custom"])' );

				if ( radio ) {
					radio.checked = true;
				}

				applyColor( match.hex, match.name, match.lift, false );
			} else {
				applyColor( urlHex, data.custom || 'Custom', liftFor( urlHex ), true );

				if ( customRadio ) {
					customRadio.checked = true;
				}

				if ( colorInput ) {
					colorInput.value = urlHex;
				}
			}
		} else {
			var settled = currentHex || ( data.color && data.color.hex ) || '';
			var settledName = ( data.color && data.color.name ) || '';

			paintLinks( settled );

			if ( settled ) {
				paintWhatsapp( settledName, settled );
				paintInquiry( settledName, settled );
				queuePaint();
			}

			if ( fromUrl && ! urlHex && settled ) {
				try {
					var cleaned = new URL( window.location.href );
					cleaned.searchParams.set( 'bsc_color', settled.replace( '#', '' ) );
					window.history.replaceState( null, '', cleaned.toString() );
				} catch ( error ) {
					return;
				}
			}
		}
	}

	document.querySelectorAll( '[data-bsc-key]' ).forEach( function( node ) {
		var key = node.getAttribute( 'data-bsc-key' );

		if ( ! key || seen[ key ] ) {
			return;
		}

		seen[ key ] = true;
		init( key );
	} );
}() );
