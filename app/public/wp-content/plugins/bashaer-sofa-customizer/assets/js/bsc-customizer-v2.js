/**
 * Multi-zone furniture customizer.
 *
 * Composites each active transparent PNG mask through an offscreen canvas
 * using globalCompositeOperation = 'source-in' and luminance-preserving
 * texture blending. Missing zone masks are skipped and their UI is hidden.
 */
( function () {
	'use strict';

	var config = window.BSC_CONFIG || {};
	var FRAME_LIMIT = 48;
	var WHITE_FRAME_LUMINANCE = 195;
	var FRAME_BLACK = '#1A1A1A';
	var FRAME_WHITE = '#F5F5F5';
	var WICKER_REF = 166;
	var CUSHION_REF = 189;
	var BLACK_ROD_REF = 30.14;
	var WHITE_ROD_REF = 241.86;
	var images = new Map();
	var baseAnalysisCache = new Map();
	var maskCanvasCache = new Map();
	var frameCache = createLru( FRAME_LIMIT );
	var paintToken = 0;
	var stageData = null;
	var lastShade = null;

	function asMap( value ) {
		if ( ! value || Array.isArray( value ) ) {
			return {};
		}

		return value;
	}

	function createLru( limit ) {
		var map = new Map();

		return {
			get: function ( key ) {
				if ( ! map.has( key ) ) {
					return undefined;
				}

				var value = map.get( key );
				map.delete( key );
				map.set( key, value );
				return value;
			},
			set: function ( key, value ) {
				if ( map.has( key ) ) {
					map.delete( key );
				}

				map.set( key, value );

				while ( map.size > limit ) {
					var oldest = map.keys().next().value;
					map.delete( oldest );
				}
			}
		};
	}

	function normalizeHex( hex ) {
		var raw = String( hex || '' ).trim().replace( /^#/, '' );

		if ( /^[0-9a-fA-F]{6}$/.test( raw ) ) {
			return '#' + raw.toUpperCase();
		}

		return '';
	}

	function hexToRgb( hex ) {
		hex = normalizeHex( hex );

		if ( ! hex ) {
			return null;
		}

		return [
			parseInt( hex.slice( 1, 3 ), 16 ),
			parseInt( hex.slice( 3, 5 ), 16 ),
			parseInt( hex.slice( 5, 7 ), 16 )
		];
	}

	function luminance255( hex ) {
		var rgb = hexToRgb( hex );

		if ( ! rgb ) {
			return 0;
		}

		return ( 0.2126 * rgb[ 0 ] ) + ( 0.7152 * rgb[ 1 ] ) + ( 0.0722 * rgb[ 2 ] );
	}

	function clampByte( value ) {
		return value < 0 ? 0 : value > 255 ? 255 : Math.round( value );
	}

	function smoothContext( context ) {
		if ( ! context ) {
			return context;
		}

		context.imageSmoothingEnabled = true;
		context.imageSmoothingQuality = 'high';
		return context;
	}

	function snapFrame( hex ) {
		hex = normalizeHex( hex );

		if ( ! hex ) {
			return FRAME_BLACK;
		}

		return luminance255( hex ) >= WHITE_FRAME_LUMINANCE ? FRAME_WHITE : FRAME_BLACK;
	}

	function rgbToHsl( r, g, b ) {
		r /= 255;
		g /= 255;
		b /= 255;
		var max = Math.max( r, g, b );
		var min = Math.min( r, g, b );
		var h = 0;
		var s = 0;
		var l = ( max + min ) / 2;
		var d = max - min;

		if ( d > 0.00001 ) {
			s = l > 0.5 ? d / ( 2 - max - min ) : d / ( max + min );

			if ( max === r ) {
				h = ( ( g - b ) / d ) + ( g < b ? 6 : 0 );
			} else if ( max === g ) {
				h = ( ( b - r ) / d ) + 2;
			} else {
				h = ( ( r - g ) / d ) + 4;
			}

			h /= 6;
		}

		return [ h, s, l ];
	}

	function hueToChannel( p, q, t ) {
		if ( t < 0 ) {
			t += 1;
		}

		if ( t > 1 ) {
			t -= 1;
		}

		if ( t < 1 / 6 ) {
			return p + ( ( q - p ) * 6 * t );
		}

		if ( t < 0.5 ) {
			return q;
		}

		if ( t < 2 / 3 ) {
			return p + ( ( q - p ) * ( ( 2 / 3 ) - t ) * 6 );
		}

		return p;
	}

	function hslToRgb( h, s, l ) {
		var red;
		var green;
		var blue;
		var q;
		var p;

		if ( s < 0.00001 ) {
			red = green = blue = l;
		} else {
			q = l < 0.5 ? l * ( 1 + s ) : l + s - ( l * s );
			p = ( 2 * l ) - q;
			red = hueToChannel( p, q, h + ( 1 / 3 ) );
			green = hueToChannel( p, q, h );
			blue = hueToChannel( p, q, h - ( 1 / 3 ) );
		}

		return [ clampByte( red * 255 ), clampByte( green * 255 ), clampByte( blue * 255 ) ];
	}

	/**
	 * Map a swatch onto a photograph so weave, tufting and wicker strands stay visible.
	 * detail is the pixel's luminance minus a local blur, in about -0.25..0.25.
	 *
	 * @param {number} r      Source red.
	 * @param {number} g      Source green.
	 * @param {number} b      Source blue.
	 * @param {number} tr     Target red.
	 * @param {number} tg     Target green.
	 * @param {number} tb     Target blue.
	 * @param {number} refLum Zone neutral, 0–255.
	 * @param {number} detail Micro-contrast.
	 * @return {number[]}
	 */
	function shadeZoneColor( r, g, b, tr, tg, tb, refLum, detail ) {
		var srcL = ( ( 0.2126 * r ) + ( 0.7152 * g ) + ( 0.0722 * b ) ) / 255;
		var tgt = rgbToHsl( tr, tg, tb );
		var ref = ( refLum > 1 ? refLum : CUSHION_REF ) / 255;
		var ratio = srcL / Math.max( ref, 0.05 );
		var shade = Math.pow( Math.max( ratio, 0.04 ), 0.78 );
		var micro = detail || 0;
		var targetL = tgt[ 2 ];
		var outL;
		var sat = tgt[ 1 ];

		if ( shade <= 1 ) {
			outL = targetL * ( 0.34 + ( 0.66 * shade ) );
		} else {
			outL = targetL + ( ( 1 - targetL ) * ( 1 - Math.exp( -( shade - 1 ) * 1.25 ) ) * 0.72 );
		}

		outL += micro * ( 0.55 + ( 0.45 * ( 1 - targetL ) ) );

		if ( targetL < 0.28 ) {
			outL = Math.max( outL, 0.045 + ( srcL * 0.42 ) + ( micro * 0.35 ) );
			sat = Math.min( 1, ( sat * 0.82 ) + 0.04 );
		}

		if ( targetL > 0.72 ) {
			sat *= 0.92;
			outL = Math.min( 0.94, ( targetL * 0.55 ) + ( outL * 0.45 ) );
		}

		if ( outL < 0.02 ) {
			outL = 0.02;
		}

		if ( outL > 0.98 ) {
			outL = 0.98;
		}

		return hslToRgb( tgt[ 0 ], sat, outL );
	}

	function boxBlur( src, width, height, radius ) {
		var tmp = new Float32Array( src.length );
		var out = new Float32Array( src.length );
		var win = ( radius * 2 ) + 1;
		var y;
		var x;

		for ( y = 0; y < height; y++ ) {
			var row = y * width;
			var acc = 0;
			var k;

			for ( k = -radius; k <= radius; k++ ) {
				acc += src[ row + Math.max( 0, k ) ];
			}

			for ( x = 0; x < width; x++ ) {
				tmp[ row + x ] = acc / win;
				var remove = src[ row + Math.max( 0, x - radius ) ];
				var add = src[ row + Math.min( width - 1, x + radius + 1 ) ];
				acc += add - remove;
			}
		}

		for ( x = 0; x < width; x++ ) {
			var accY = 0;

			for ( k = -radius; k <= radius; k++ ) {
				accY += tmp[ ( Math.max( 0, k ) * width ) + x ];
			}

			for ( y = 0; y < height; y++ ) {
				out[ ( y * width ) + x ] = accY / win;
				var removeY = tmp[ ( Math.max( 0, y - radius ) * width ) + x ];
				var addY = tmp[ ( Math.min( height - 1, y + radius + 1 ) * width ) + x ];
				accY += addY - removeY;
			}
		}

		return out;
	}

	function detailMap( pixels, width, height ) {
		var count = width * height;
		var lum = new Float32Array( count );
		var i;

		for ( i = 0; i < count; i++ ) {
			var p = i * 4;
			lum[ i ] = ( ( 0.2126 * pixels[ p ] ) + ( 0.7152 * pixels[ p + 1 ] ) + ( 0.0722 * pixels[ p + 2 ] ) ) / 255;
		}

		var blur = boxBlur( lum, width, height, 2 );
		var detail = new Float32Array( count );

		for ( i = 0; i < count; i++ ) {
			detail[ i ] = lum[ i ] - blur[ i ];
		}

		return detail;
	}

	function loadImage( url ) {
		if ( ! url ) {
			return Promise.reject( new Error( 'missing image' ) );
		}

		if ( images.has( url ) ) {
			return images.get( url );
		}

		var promise = new Promise( function ( resolve, reject ) {
			var image = new Image();
			image.crossOrigin = 'anonymous';
			image.setAttribute( 'data-no-lazy', '1' );
			image.className = 'skip-lazy';
			image.onload = function () {
				resolve( image );
			};
			image.onerror = function () {
				images.delete( url );
				reject( new Error( url ) );
			};
			image.src = url;
		} );

		images.set( url, promise );
		return promise;
	}

	function readStageData() {
		var node = document.querySelector( '[data-bsc-data]' );

		if ( ! node ) {
			return null;
		}

		try {
			return JSON.parse( node.textContent || '' );
		} catch ( error ) {
			return null;
		}
	}

	function isSwingMode() {
		return String( config.isSwing ) === '1' || config.isSwing === true || config.isSwing === 1;
	}

	function defaults() {
		var stored = asMap( config.defaults );

		return {
			frame: snapFrame( stored.frame || stored.frameWhite ),
			wicker: normalizeHex( stored.wicker ) || '#C8B296',
			cushion: normalizeHex( stored.cushion ) || '#A9A9AB',
			color: normalizeHex( stored.color ) || '#A9A9AB'
		};
	}

	function nameFromDom( zone, hex ) {
		var button = document.querySelector( '[data-bsc-v2-preset="' + zone + '"][data-hex="' + hex + '"]' );

		if ( button ) {
			return button.getAttribute( 'data-name' ) || 'Custom';
		}

		return 'Custom';
	}

	function readState() {
		var base = defaults();
		var swing = isSwingMode();
		var state = {
			isSwing: swing,
			frame: base.frame,
			wicker: base.wicker,
			cushion: base.cushion,
			color: base.color,
			view: 'front',
			viewBase: '',
			viewMask: '',
			names: {}
		};

		document.querySelectorAll( '[data-bsc-v2-picker]' ).forEach( function ( picker ) {
			var zone = picker.getAttribute( 'data-bsc-v2-picker' );
			var hex = normalizeHex( picker.value );

			if ( hex && Object.prototype.hasOwnProperty.call( state, zone ) ) {
				state[ zone ] = hex;
			}
		} );

		if ( stageData && stageData.view ) {
			state.view = stageData.view;
		}

		var viewField = document.querySelector( '[data-bsc-field="view"]' );

		if ( viewField && viewField.value ) {
			state.view = viewField.value;
		}

		var view = currentViewRecord( state.view );

		if ( view ) {
			state.viewBase = view.base || '';
			state.viewMask = view.mask || '';
		}

		if ( state.isSwing ) {
			state.frame = snapFrame( state.frame );
		}

		state.names.frame = nameFromDom( 'frame', state.frame );
		state.names.wicker = nameFromDom( 'wicker', state.wicker );
		state.names.cushion = nameFromDom( 'cushion', state.cushion );
		state.names.color = nameFromDom( 'color', state.color );
		return state;
	}

	function currentViewRecord( viewId ) {
		var views = stageData && stageData.views ? stageData.views : [];
		var found = null;

		views.forEach( function ( view ) {
			if ( view && view.id === viewId ) {
				found = view;
			}
		} );

		return found || views[ 0 ] || null;
	}

	function chooseBase( state ) {
		var bases = asMap( config.bases );

		if ( state.view && state.view !== 'front' && state.viewBase ) {
			return state.viewBase;
		}

		if ( state.isSwing ) {
			if ( luminance255( state.frame ) >= WHITE_FRAME_LUMINANCE && bases.white ) {
				return bases.white;
			}

			if ( luminance255( state.frame ) < WHITE_FRAME_LUMINANCE && bases.black ) {
				return bases.black;
			}
		}

		return bases.front || state.viewBase || '';
	}

	function frameRefFor( baseUrl, state ) {
		var bases = asMap( config.bases );

		if ( bases.white && baseUrl === bases.white ) {
			return WHITE_ROD_REF;
		}

		if ( state.isSwing && luminance255( state.frame ) >= WHITE_FRAME_LUMINANCE && ! bases.black ) {
			return WHITE_ROD_REF;
		}

		return BLACK_ROD_REF;
	}

	function applyColorParams( url, state ) {
		if ( state.isSwing ) {
			url.searchParams.set( 'bsc_frame', state.frame.slice( 1 ) );
			url.searchParams.set( 'bsc_wicker', state.wicker.slice( 1 ) );
			url.searchParams.set( 'bsc_cushion', state.cushion.slice( 1 ) );
			url.searchParams.delete( 'bsc_color' );
		} else {
			url.searchParams.set( 'bsc_color', state.color.slice( 1 ) );
			url.searchParams.delete( 'bsc_frame' );
			url.searchParams.delete( 'bsc_wicker' );
			url.searchParams.delete( 'bsc_cushion' );
		}

		return url;
	}

	function colourSummary( state ) {
		if ( state.isSwing ) {
			return 'Metal Frame: ' + state.names.frame + ' (' + state.frame + '), Wicker Body: ' + state.names.wicker + ' (' + state.wicker + '), Cushions: ' + state.names.cushion + ' (' + state.cushion + ')';
		}

		return state.names.color + ' (' + state.color + ')';
	}

	function orderText( state, pageUrl ) {
		var name = config.name || ( stageData && stageData.name ) || 'this piece';

		if ( state.isSwing ) {
			return 'Hi, I would like to order the ' + name + '.\n'
				+ 'Metal Frame: ' + state.names.frame + ' (' + state.frame + ')\n'
				+ 'Wicker Body: ' + state.names.wicker + ' (' + state.wicker + ')\n'
				+ 'Cushions: ' + state.names.cushion + ' (' + state.cushion + ')\n'
				+ pageUrl;
		}

		return 'Hi, I would like to order the ' + name + ' in ' + state.names.color + ' (' + state.color + ').\n' + pageUrl;
	}

	function eachLink( selector, visit ) {
		var seen = [];

		document.querySelectorAll( selector ).forEach( function ( link ) {
			if ( seen.indexOf( link ) !== -1 ) {
				return;
			}

			seen.push( link );
			visit( link );
		} );
	}

	function syncLinks( state ) {
		var page;

		try {
			page = applyColorParams( new URL( window.location.href ), state );
			window.history.replaceState( null, '', page.toString() );
		} catch ( error ) {
			page = null;
		}

		eachLink( '[data-bsc-model-link], .bsc-models a, .bsc-model-grid a', function ( link ) {
			try {
				link.href = applyColorParams( new URL( link.href, window.location.href ), state ).toString();
			} catch ( error ) {
				return;
			}
		} );

		eachLink( '[data-bsc-ask], .bsc-bar a[href*="contact-us"], .bsh-product-summary a[href*="contact-us"]', function ( link ) {
			try {
				var ask = applyColorParams( new URL( link.href, window.location.href ), state );
				ask.searchParams.set( 'item', config.name || '' );
				ask.searchParams.set( 'color', colourSummary( state ) );
				link.href = ask.toString();
			} catch ( error ) {
				return;
			}
		} );

		var number = String( config.whatsapp || '923338357036' ).replace( /\D/g, '' ) || '923338357036';
		var text = orderText( state, page ? page.toString() : window.location.href );
		var href = 'https://wa.me/' + number + '?text=' + encodeURIComponent( text );

		eachLink( '[data-bsc-wa], .bsc-bar a[href*="923338357036"], .bsc-bar a[href*="wa.me"], form.cart a[href*="wa.me"], .bsh-product-summary a[href*="923338357036"], .bsh-product-summary a[href*="wa.me"]', function ( link ) {
			link.href = href;
		} );
	}

	function ensureField( form, name, dataAttr ) {
		var field = form.querySelector( '[name="' + name + '"]' );

		if ( ! field ) {
			field = document.createElement( 'input' );
			field.type = 'hidden';
			field.name = name;
			field.setAttribute( 'data-bsc-field', dataAttr );
			form.appendChild( field );
		}

		return field;
	}

	function syncFields( state ) {
		var form = document.querySelector( 'form.cart' );

		if ( ! form ) {
			return;
		}

		var name = state.isSwing ? state.names.wicker : state.names.color;
		var hex = state.isSwing ? state.wicker : state.color;
		ensureField( form, 'bsc_selected_color_name', 'name' ).value = name;
		ensureField( form, 'bsc_color_name', 'name' ).value = name;
		ensureField( form, 'bsc_selected_color_hex', 'hex' ).value = hex;
		ensureField( form, 'bsc_color_hex', 'hex' ).value = hex;

		if ( state.isSwing ) {
			ensureField( form, 'bsc_frame', 'frame' ).value = state.frame.slice( 1 );
			ensureField( form, 'bsc_cushion_name', 'cushion-name' ).value = state.names.cushion;
			ensureField( form, 'bsc_cushion_hex', 'cushion-hex' ).value = state.cushion;
		}

		var view = form.querySelector( '[data-bsc-field="view"]' );

		if ( view ) {
			view.value = state.view || 'front';
		}
	}

	function syncControls( state ) {
		document.querySelectorAll( '[data-bsc-v2-picker]' ).forEach( function ( picker ) {
			var zone = picker.getAttribute( 'data-bsc-v2-picker' );

			if ( state[ zone ] ) {
				picker.value = state[ zone ];
			}
		} );

		document.querySelectorAll( '[data-bsc-v2-label]' ).forEach( function ( label ) {
			var zone = label.getAttribute( 'data-bsc-v2-label' );
			label.textContent = state.names[ zone ] || 'Custom';
		} );

		document.querySelectorAll( '[data-bsc-v2-preset]' ).forEach( function ( button ) {
			var zone = button.getAttribute( 'data-bsc-v2-preset' );
			var current = button.getAttribute( 'data-hex' ) === state[ zone ];
			button.classList.toggle( 'is-current', current );
			button.setAttribute( 'aria-pressed', current ? 'true' : 'false' );
		} );

		var base = document.querySelector( '[data-bsc-base]' );

		if ( base ) {
			var label = state.isSwing
				? state.names.wicker + ' wicker, ' + state.names.cushion + ' cushions'
				: state.names.color;
			var product = config.name || 'Furniture';
			base.alt = /sofa|chair|swing/i.test( product ) ? product + ' in ' + label : product + ' sofa in ' + label;
		}
	}

	function setZoneUiVisible( zone, visible ) {
		document.querySelectorAll( '[data-bsc-v2-zone="' + zone + '"]' ).forEach( function ( node ) {
			node.hidden = ! visible;
		} );
	}

	function syncZoneVisibility( maskUrls ) {
		if ( isSwingMode() ) {
			setZoneUiVisible( 'frame', !! maskUrls.frame );
			setZoneUiVisible( 'wicker', !! maskUrls.body );
			setZoneUiVisible( 'cushion', !! maskUrls.cushion );
		} else {
			setZoneUiVisible( 'color', !! maskUrls.body );
		}
	}

	function publish( state ) {
		syncControls( state );
		syncFields( state );
		syncLinks( state );
		schedulePaint( state );
	}

	function placeCanvas( canvas, image ) {
		var stage = image.closest( '.bsc-stage' );

		if ( ! stage ) {
			return false;
		}

		var box = image.getBoundingClientRect();
		var stageBox = stage.getBoundingClientRect();
		var naturalWidth = image.naturalWidth || canvas.width || 1;
		var naturalHeight = image.naturalHeight || canvas.height || 1;
		var scale = Math.min( box.width / naturalWidth, box.height / naturalHeight );
		var width = naturalWidth * scale;
		var height = naturalHeight * scale;

		if ( width < 2 || height < 2 ) {
			return false;
		}

		canvas.style.left = ( box.left + ( ( box.width - width ) / 2 ) - stageBox.left ) + 'px';
		canvas.style.top = ( box.top + ( ( box.height - height ) / 2 ) - stageBox.top ) + 'px';
		canvas.style.width = width + 'px';
		canvas.style.height = height + 'px';
		return true;
	}

	function stageCanvas( image ) {
		var stage = image.closest( '.bsc-stage' );

		if ( ! stage ) {
			return null;
		}

		var canvas = stage.querySelector( '[data-bsc-v2-paint]' );

		if ( ! canvas ) {
			canvas = document.createElement( 'canvas' );
			canvas.className = 'bsc-v2-paint';
			canvas.setAttribute( 'data-bsc-v2-paint', '' );
			canvas.setAttribute( 'aria-hidden', 'true' );
			stage.appendChild( canvas );
		}

		stage.classList.add( 'bsc-v2-on' );
		return canvas;
	}

	function usesPhotographedFrame( baseUrl ) {
		var bases = asMap( config.bases );

		return !! ( ( bases.black && baseUrl === bases.black ) || ( bases.white && baseUrl === bases.white ) );
	}

	function resolveActiveMaskUrls( state ) {
		var masks = asMap( config.masks );

		if ( ! state.isSwing ) {
			var bodyMask = state.view === 'front'
				? ( masks.body || masks.upholstery || state.viewMask || '' )
				: ( state.viewMask || masks.body || masks.upholstery || '' );

			return {
				frame: '',
				body: bodyMask,
				cushion: ''
			};
		}

		var whiteFrame = luminance255( state.frame ) >= WHITE_FRAME_LUMINANCE;

		return {
			frame: state.view === 'front' ? ( whiteFrame ? ( masks.frameWhite || masks.frame || '' ) : ( masks.frame || '' ) ) : '',
			body: state.view === 'front' ? ( whiteFrame ? ( masks.wickerWhite || masks.body || masks.wicker || masks.upholstery || '' ) : ( masks.body || masks.wicker || masks.upholstery || '' ) ) : '',
			cushion: state.view === 'front' ? ( whiteFrame ? ( masks.cushionWhite || masks.cushion || '' ) : ( masks.cushion || '' ) ) : ''
		};
	}

	function analyzeBaseImage( source, baseUrl ) {
		var width = source.naturalWidth || source.width;
		var height = source.naturalHeight || source.height;
		var key = baseUrl + '|' + width + 'x' + height;

		if ( baseAnalysisCache.has( key ) ) {
			return baseAnalysisCache.get( key );
		}

		var sample = document.createElement( 'canvas' );
		sample.width = width;
		sample.height = height;
		var ctx = smoothContext( sample.getContext( '2d', { willReadFrequently: true } ) );
		ctx.drawImage( source, 0, 0, width, height );
		var imageData = ctx.getImageData( 0, 0, width, height );
		var analysis = {
			width: width,
			height: height,
			pixels: imageData.data,
			detail: detailMap( imageData.data, width, height )
		};

		baseAnalysisCache.set( key, analysis );
		return analysis;
	}

	/**
	 * Normalize a mask PNG to an offscreen canvas whose alpha channel holds the
	 * zone cutout. Transparent PNGs keep their exact alpha; opaque grayscale masks
	 * convert luminance to alpha so globalCompositeOperation = 'source-in' clips cleanly.
	 */
	function prepareMaskCanvas( maskImg, url, width, height ) {
		var key = url + '|' + width + 'x' + height;

		if ( maskCanvasCache.has( key ) ) {
			return maskCanvasCache.get( key );
		}

		var canvas = document.createElement( 'canvas' );
		canvas.width = width;
		canvas.height = height;
		var ctx = smoothContext( canvas.getContext( '2d', { willReadFrequently: true } ) );
		ctx.drawImage( maskImg, 0, 0, width, height );

		var imgData = ctx.getImageData( 0, 0, width, height );
		var data = imgData.data;
		var count = width * height;
		var minAlpha = 255;
		var step = Math.max( 1, Math.floor( count / 8000 ) );
		var i;

		for ( i = 0; i < count; i += step ) {
			var a = data[ ( i * 4 ) + 3 ];
			if ( a < minAlpha ) {
				minAlpha = a;
				if ( minAlpha < 250 ) {
					break;
				}
			}
		}

		if ( minAlpha >= 250 ) {
			for ( i = 0; i < count; i++ ) {
				var p = i * 4;
				var lum = clampByte( ( 0.2126 * data[ p ] ) + ( 0.7152 * data[ p + 1 ] ) + ( 0.0722 * data[ p + 2 ] ) );
				data[ p ] = 255;
				data[ p + 1 ] = 255;
				data[ p + 2 ] = 255;
				data[ p + 3 ] = lum;
			}
			ctx.putImageData( imgData, 0, 0 );
		}

		maskCanvasCache.set( key, canvas );
		return canvas;
	}

	/**
	 * Build a luminance-preserving shaded layer matching the base image's natural size.
	 */
	function renderTintedTexture( analysis, hex, refLum ) {
		var width = analysis.width;
		var height = analysis.height;
		var src = analysis.pixels;
		var detail = analysis.detail;
		var rgb = hexToRgb( hex ) || [ 169, 169, 171 ];
		var canvas = document.createElement( 'canvas' );
		canvas.width = width;
		canvas.height = height;
		var ctx = canvas.getContext( '2d' );
		var out = ctx.createImageData( width, height );
		var dst = out.data;
		var count = width * height;
		var i;

		for ( i = 0; i < count; i++ ) {
			var p = i * 4;
			var shaded = shadeZoneColor( src[ p ], src[ p + 1 ], src[ p + 2 ], rgb[ 0 ], rgb[ 1 ], rgb[ 2 ], refLum, detail[ i ] );
			dst[ p ] = shaded[ 0 ];
			dst[ p + 1 ] = shaded[ 1 ];
			dst[ p + 2 ] = shaded[ 2 ];
			dst[ p + 3 ] = src[ p + 3 ];
		}

		ctx.putImageData( out, 0, 0 );
		return canvas;
	}

	/**
	 * Composite active zones onto an offscreen canvas using globalCompositeOperation = 'source-in'
	 * so foreground ropes, chains, and unmasked frames stay completely untouched.
	 */
	function compositeProductCanvas( source, baseUrl, loadedMasks, state ) {
		var analysis = analyzeBaseImage( source, baseUrl );
		var width = analysis.width;
		var height = analysis.height;

		var outCanvas = document.createElement( 'canvas' );
		outCanvas.width = width;
		outCanvas.height = height;
		var outCtx = smoothContext( outCanvas.getContext( '2d' ) );
		outCtx.globalCompositeOperation = 'source-over';
		outCtx.drawImage( source, 0, 0, width, height );

		var clipCanvas = document.createElement( 'canvas' );
		clipCanvas.width = width;
		clipCanvas.height = height;
		var clipCtx = smoothContext( clipCanvas.getContext( '2d' ) );

		function applyZoneLayer( maskEntry, tintSource ) {
			if ( ! maskEntry || ! maskEntry.image ) {
				return;
			}

			var maskLayer = prepareMaskCanvas( maskEntry.image, maskEntry.url, width, height );
			clipCtx.globalCompositeOperation = 'source-over';
			clipCtx.clearRect( 0, 0, width, height );
			clipCtx.drawImage( maskLayer, 0, 0, width, height );
			clipCtx.globalCompositeOperation = 'source-in';
			clipCtx.drawImage( tintSource, 0, 0, width, height );

			outCtx.globalCompositeOperation = 'source-over';
			outCtx.drawImage( clipCanvas, 0, 0, width, height );
		}

		if ( state.isSwing ) {
			if ( loadedMasks.body ) {
				applyZoneLayer( loadedMasks.body, renderTintedTexture( analysis, state.wicker, WICKER_REF ) );
			}

			if ( loadedMasks.cushion ) {
				applyZoneLayer( loadedMasks.cushion, renderTintedTexture( analysis, state.cushion, CUSHION_REF ) );
			}

			if ( loadedMasks.frame ) {
				if ( usesPhotographedFrame( baseUrl ) ) {
					// Preserve photographed black/white frame pixels on top so foreground ropes/rods stay unpainted.
					applyZoneLayer( loadedMasks.frame, source );
				} else {
					applyZoneLayer( loadedMasks.frame, renderTintedTexture( analysis, state.frame, frameRefFor( baseUrl, state ) ) );
				}
			}
		} else if ( loadedMasks.body ) {
			applyZoneLayer( loadedMasks.body, renderTintedTexture( analysis, state.color, CUSHION_REF ) );
		}

		return outCanvas;
	}

	function blitMatched( canvas, sourceCanvas, imageEl ) {
		var targetWidth = imageEl.naturalWidth || sourceCanvas.width;
		var targetHeight = imageEl.naturalHeight || sourceCanvas.height;

		if ( targetWidth < 2 || targetHeight < 2 ) {
			return false;
		}

		if ( canvas.width !== targetWidth || canvas.height !== targetHeight ) {
			canvas.width = targetWidth;
			canvas.height = targetHeight;
		}

		if ( ! placeCanvas( canvas, imageEl ) ) {
			return false;
		}

		var context = smoothContext( canvas.getContext( '2d' ) );
		context.clearRect( 0, 0, targetWidth, targetHeight );
		context.drawImage( sourceCanvas, 0, 0, targetWidth, targetHeight );
		lastShade = sourceCanvas;
		return true;
	}

	function cacheKey( baseUrl, state, maskUrls ) {
		if ( state.isSwing ) {
			return [
				baseUrl,
				maskUrls.frame || '',
				maskUrls.body || '',
				maskUrls.cushion || '',
				state.frame,
				state.wicker,
				state.cushion,
				state.view
			].join( '|' );
		}

		return [ baseUrl, maskUrls.body || '', state.color, state.view ].join( '|' );
	}

	function rememberFrame( key, canvas ) {
		if ( ! canvas.toBlob || canvas.width < 2 ) {
			return;
		}

		canvas.toBlob( function ( blob ) {
			if ( blob ) {
				frameCache.set( key, blob );
				return;
			}

			canvas.toBlob( function ( jpeg ) {
				if ( jpeg ) {
					frameCache.set( key, jpeg );
				}
			}, 'image/jpeg', 0.82 );
		}, 'image/webp', 0.82 );
	}

	function loadOptionalMask( url ) {
		if ( ! url ) {
			return Promise.resolve( null );
		}

		return loadImage( url ).then( function ( image ) {
			return { url: url, image: image };
		} ).catch( function () {
			return null;
		} );
	}

	function schedulePaint( state ) {
		var token = ++paintToken;
		var run = function () {
			if ( token !== paintToken ) {
				return;
			}

			paint( state, token );
		};

		if ( window.requestAnimationFrame ) {
			window.requestAnimationFrame( run );
		} else {
			run();
		}
	}

	function paint( state, token ) {
		var imageEl = document.querySelector( '[data-bsc-base]' );
		var baseUrl = chooseBase( state );
		var maskUrls = resolveActiveMaskUrls( state );

		syncZoneVisibility( maskUrls );

		if ( ! imageEl || ! baseUrl ) {
			return;
		}

		var canvas = stageCanvas( imageEl );

		if ( ! canvas ) {
			return;
		}

		if ( ! maskUrls.frame && ! maskUrls.body && ! maskUrls.cushion ) {
			canvas.hidden = true;
			imageEl.style.visibility = '';
			if ( imageEl.getAttribute( 'src' ) !== baseUrl ) {
				imageEl.src = baseUrl;
			}
			return;
		}

		canvas.hidden = false;

		var key = cacheKey( baseUrl, state, maskUrls );
		var cached = frameCache.get( key );

		var drawLoaded = function ( source ) {
			if ( token !== paintToken ) {
				return Promise.resolve();
			}

			if ( imageEl.getAttribute( 'src' ) !== baseUrl ) {
				imageEl.src = baseUrl;
			}

			return Promise.all( [
				loadOptionalMask( maskUrls.frame ),
				loadOptionalMask( maskUrls.body ),
				loadOptionalMask( maskUrls.cushion )
			] ).then( function ( results ) {
				if ( token !== paintToken ) {
					return;
				}

				var loadedMasks = {
					frame: results[ 0 ],
					body: results[ 1 ],
					cushion: results[ 2 ]
				};

				if ( isSwingMode() ) {
					setZoneUiVisible( 'frame', !! loadedMasks.frame );
					setZoneUiVisible( 'wicker', !! loadedMasks.body );
					setZoneUiVisible( 'cushion', !! loadedMasks.cushion );
				} else {
					setZoneUiVisible( 'color', !! loadedMasks.body );
				}

				if ( ! loadedMasks.frame && ! loadedMasks.body && ! loadedMasks.cushion ) {
					canvas.hidden = true;
					imageEl.style.visibility = '';
					return;
				}

				canvas.hidden = false;
				var composited = compositeProductCanvas( source, baseUrl, loadedMasks, state );

				if ( blitMatched( canvas, composited, imageEl ) ) {
					imageEl.style.visibility = 'hidden';
				}

				rememberFrame( key, composited );
			} );
		};

		if ( cached && window.createImageBitmap ) {
			createImageBitmap( cached ).then( function ( bitmap ) {
				if ( token !== paintToken ) {
					bitmap.close();
					return;
				}

				var scratch = document.createElement( 'canvas' );
				scratch.width = bitmap.width;
				scratch.height = bitmap.height;
				smoothContext( scratch.getContext( '2d' ) ).drawImage( bitmap, 0, 0 );
				bitmap.close();

				if ( imageEl.getAttribute( 'src' ) !== baseUrl ) {
					imageEl.src = baseUrl;
				}

				if ( blitMatched( canvas, scratch, imageEl ) ) {
					imageEl.style.visibility = 'hidden';
				}
			} ).catch( function () {
				loadImage( baseUrl ).then( drawLoaded ).catch( function () {
					imageEl.style.visibility = '';
				} );
			} );
			return;
		}

		loadImage( baseUrl ).then( drawLoaded ).catch( function () {
			imageEl.style.visibility = '';
		} );
	}

	function setZone( zone, hex ) {
		hex = zone === 'frame' ? snapFrame( hex ) : normalizeHex( hex );

		if ( ! hex ) {
			return;
		}

		document.querySelectorAll( '[data-bsc-v2-picker="' + zone + '"]' ).forEach( function ( picker ) {
			picker.value = hex;
		} );
		publish( readState() );
	}

	function bind() {
		document.querySelectorAll( '[data-bsc-v2-picker]' ).forEach( function ( picker ) {
			picker.addEventListener( 'input', function () {
				setZone( picker.getAttribute( 'data-bsc-v2-picker' ), picker.value );
			} );
		} );

		document.querySelectorAll( '[data-bsc-v2-preset]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				setZone( button.getAttribute( 'data-bsc-v2-preset' ), button.getAttribute( 'data-hex' ) );
			} );
		} );

		document.querySelectorAll( '[data-bsc-v2-reset]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var base = defaults();
				Object.keys( base ).forEach( function ( zone ) {
					if ( document.querySelector( '[data-bsc-v2-picker="' + zone + '"]' ) ) {
						setZone( zone, base[ zone ] );
					}
				} );
			} );
		} );

		document.querySelectorAll( '[data-bsc-view]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var viewId = button.getAttribute( 'data-bsc-view' );
				document.querySelectorAll( '[data-bsc-view]' ).forEach( function ( other ) {
					var current = other === button;
					other.classList.toggle( 'is-current', current );
					other.setAttribute( 'aria-pressed', current ? 'true' : 'false' );
				} );
				var field = document.querySelector( '[data-bsc-field="view"]' );

				if ( field ) {
					field.value = viewId;
				}

				if ( stageData ) {
					stageData.view = viewId;
				}

				publish( readState() );
			} );
		} );

		window.addEventListener( 'resize', function () {
			var imageEl = document.querySelector( '[data-bsc-base]' );
			var canvas = document.querySelector( '[data-bsc-v2-paint]' );

			if ( imageEl && canvas && lastShade ) {
				blitMatched( canvas, lastShade, imageEl );
			}
		} );

		var baseImage = document.querySelector( '[data-bsc-base]' );

		if ( baseImage ) {
			baseImage.crossOrigin = 'anonymous';
			baseImage.setAttribute( 'data-no-lazy', '1' );
			baseImage.classList.add( 'skip-lazy' );

			baseImage.addEventListener( 'load', function () {
				var canvas = document.querySelector( '[data-bsc-v2-paint]' );

				if ( canvas && ! canvas.hidden && canvas.width > 1 && placeCanvas( canvas, baseImage ) ) {
					baseImage.style.visibility = 'hidden';
				}
			} );
		}
	}

	function boot() {
		if ( ! document.querySelector( '[data-bsc-v2]' ) && ! document.querySelector( '[data-bsc-base]' ) ) {
			return;
		}

		stageData = readStageData();
		bind();
		publish( readState() );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}

	window.bscShadeZoneColor = shadeZoneColor;
}() );
