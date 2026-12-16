/**
 * Luminance-preserving grades for the furniture customizer.
 *
 * Keep the curves in step with bashaer_material_grade() in
 * inc/material-color.php. The swatch hex stays on the chip, the cart and
 * the URL. render is only the colour painted onto the product.
 *
 * bashaerPaintMaterial() recolours the cloth in linear light. The masked
 * luminance is stretched so folds sit near 18%, the cloth face near 50% and
 * highlights near 90%, then the swatch is applied. Light dyes keep airy
 * shadows. Dark dyes keep a small sheen on the tufts. A fabric weave is
 * laid on at 18% soft-light. Pixels outside the mask stay transparent.
 */
( function( root ) {
	'use strict';

	var PROFILES = {
		'wicker-rattan': { contrast: 1.28, shadow: 0.62, spec: 0.18, specMode: 'soft-light', color: 0.9 },
		'fabric-linen': { contrast: 1.12, shadow: 0.48, spec: 0.14, specMode: 'soft-light', color: 0.92 },
		'fabric-boucle': { contrast: 1.12, shadow: 0.48, spec: 0.14, specMode: 'soft-light', color: 0.92 },
		'fabric-velvet': { contrast: 0.92, shadow: 0.7, spec: 0.32, specMode: 'screen', color: 0.88 },
		'metal-matte': { contrast: 0.85, shadow: 0.22, spec: 0.08, specMode: 'soft-light', color: 0.7 },
		'metal-gloss': { contrast: 1.05, shadow: 0.28, spec: 0.42, specMode: 'screen', color: 0.75 }
	};

	/**
	 * @param {number} channel 0–255.
	 * @return {number}
	 */
	function linear( channel ) {
		var value = channel / 255;

		if ( value <= 0.04045 ) {
			return value / 12.92;
		}

		return Math.pow( ( value + 0.055 ) / 1.055, 2.4 );
	}

	/**
	 * @param {string} hex #RRGGBB.
	 * @return {{r: number, g: number, b: number}|null}
	 */
	function parseHex( hex ) {
		var match = /^#([0-9a-f]{6})$/i.exec( hex || '' );
		var value;

		if ( ! match ) {
			return null;
		}

		value = parseInt( match[ 1 ], 16 );

		return {
			r: ( value >> 16 ) & 255,
			g: ( value >> 8 ) & 255,
			b: value & 255
		};
	}

	/**
	 * CIE L* of a display hex. 0 is black, 100 is white.
	 *
	 * @param {string} hex #RRGGBB.
	 * @return {number}
	 */
	function lightness( hex ) {
		var rgb = parseHex( hex );
		var y;

		if ( ! rgb ) {
			return 50;
		}

		y = ( 0.2126 * linear( rgb.r ) ) + ( 0.7152 * linear( rgb.g ) ) + ( 0.0722 * linear( rgb.b ) );

		if ( y <= 0.008856 ) {
			return y * 903.3;
		}

		return ( 116 * Math.pow( y, 1 / 3 ) ) - 16;
	}

	/**
	 * @param {number} value Number.
	 * @param {number} min   Floor.
	 * @param {number} max   Ceiling.
	 * @return {number}
	 */
	function clamp( value, min, max ) {
		return Math.min( max, Math.max( min, value ) );
	}

	/**
	 * @param {number} value Number.
	 * @return {number}
	 */
	function round3( value ) {
		return Math.round( value * 1000 ) / 1000;
	}

	/**
	 * @param {string} hex #RRGGBB.
	 * @return {string}
	 */
	function normalize( hex ) {
		var rgb = parseHex( String( hex || '' ).charAt( 0 ) === '#' ? hex : '#' + hex );

		if ( ! rgb ) {
			return '';
		}

		return '#' + [ rgb.r, rgb.g, rgb.b ].map( function( channel ) {
			var text = channel.toString( 16 );
			return text.length === 1 ? '0' + text : text;
		} ).join( '' ).toUpperCase();
	}

	/**
	 * @param {string} from #RRGGBB.
	 * @param {string} toward #RRGGBB.
	 * @param {number} amount 0–1, toward the second colour.
	 * @return {string}
	 */
	function mixHex( from, toward, amount ) {
		var a = parseHex( from );
		var b = parseHex( toward );

		if ( ! a || ! b ) {
			return from;
		}

		return normalize( '#' + [ 0, 1, 2 ].map( function( index ) {
			var key = [ 'r', 'g', 'b' ][ index ];
			return Math.round( a[ key ] + ( ( b[ key ] - a[ key ] ) * amount ) ).toString( 16 ).padStart( 2, '0' );
		} ).join( '' ) );
	}

	/**
	 * Pull clipped whites and crushed blacks a short way toward a weave-friendly tone.
	 * An author-supplied render hex skips this.
	 *
	 * @param {string} hex #RRGGBB.
	 * @return {string}
	 */
	function compensate( hex ) {
		var tone = lightness( hex );

		if ( tone >= 88 ) {
			return mixHex( hex, '#E6DFD2', 0.2 );
		}

		if ( tone <= 16 ) {
			return mixHex( hex, '#3A3632', 0.26 );
		}

		return hex;
	}

	/**
	 * @param {string} material Preset id.
	 * @param {string} hex      Swatch hex.
	 * @param {string} render   Optional calibrated render hex.
	 * @return {{render: string, contrast: number, bright: number, shadow: number, spec: number, color: number, specMode: string}}
	 */
	function grade( material, hex, render ) {
		var profile = PROFILES[ material ] || PROFILES[ 'fabric-linen' ];
		var explicit = normalize( render );
		var source = explicit || compensate( normalize( hex ) ) || '#3A3A3C';
		var tone = lightness( source ) / 100;
		var light = tone > 0.72;
		var dark = tone < 0.28;
		var bright = 0.82 + ( Math.pow( Math.max( 0, tone ), 0.8 ) * 0.48 );

		return {
			render: source,
			contrast: profile.contrast,
			bright: round3( bright ),
			shadow: round3( clamp( profile.shadow * ( dark ? 0.38 : light ? 0.42 : 1 ), 0.08, 0.75 ) ),
			spec: round3( clamp( profile.spec * ( dark ? 1.6 : light ? 0.55 : 1 ), 0.04, 0.5 ) ),
			color: round3( clamp( profile.color * ( dark ? 0.84 : light ? 0.9 : 1 ), 0.55, 1 ) ),
			specMode: profile.specMode
		};
	}

	var maps = new Map();
	var frames = new Map();

	/**
	 * @param {string} source Photo URL.
	 * @param {string} hex    Render hex.
	 * @return {string}
	 */
	function frameKey( source, hex ) {
		var slug = 'view';
		var match = String( source ).match( /\/sofas\/([^/?#]+)\// );

		if ( match ) {
			slug = match[ 1 ];
		}

		return slug + '_' + String( hex || '' ).replace( /#/g, '' ).toUpperCase();
	}

	/**
	 * @param {string}    key   productSlug_HEX.
	 * @param {ImageData} image Painted cloth.
	 */
	function rememberFrame( key, image ) {
		var copy = new ImageData( new Uint8ClampedArray( image.data ), image.width, image.height );

		if ( frames.has( key ) ) {
			frames.delete( key );
		}

		frames.set( key, copy );

		while ( frames.size > 24 ) {
			frames.delete( frames.keys().next().value );
		}
	}

	/**
	 * Bitmap size follows the screen density, and never exceeds the photograph.
	 *
	 * @param {HTMLCanvasElement} canvas Target.
	 * @param {{w: number, h: number}} map Photo size.
	 */
	function sizeCanvas( canvas, map ) {
		var dpr = window.devicePixelRatio || 1;
		var cssWidth = canvas.clientWidth || 0;
		var wanted;

		if ( dpr < 1 ) {
			dpr = 1;
		}

		if ( dpr > 3 ) {
			dpr = 3;
		}

		wanted = cssWidth > 0 ? Math.round( cssWidth * dpr ) : map.w;

		if ( wanted < map.w ) {
			wanted = map.w;
		}

		if ( wanted > map.w ) {
			wanted = map.w;
		}

		if ( canvas.width !== wanted ) {
			canvas.width = wanted;
		}

		if ( canvas.height !== map.h ) {
			canvas.height = map.h;
		}
	}

	/**
	 * Luminance map for a photo. An empty mask skips the request and
	 * segments the cloth from the photograph instead.
	 *
	 * @param {string} source Photo URL.
	 * @param {string} mask   Mask URL, or empty.
	 * @return {Promise<object>}
	 */
	function loadMap( source, mask ) {
		var key = source + '\n' + ( mask || '' );
		var pending = maps.get( key );

		if ( pending ) {
			return pending;
		}

		if ( mask ) {
			pending = Promise.all( [ loadImage( source ), loadImage( mask ) ] ).then( function( images ) {
				return readMap( images[ 0 ], images[ 1 ] );
			} );
		} else {
			pending = loadImage( source ).then( function( image ) {
				return readMap( image, null );
			} );
		}

		maps.set( key, pending );

		return pending;
	}

	/**
	 * @param {number} channel 0–255.
	 * @return {number}
	 */
	function toLinear( channel ) {
		return linear( channel );
	}

	/**
	 * @param {number} value Linear light, 0–1.
	 * @return {number}
	 */
	function toSrgb( value ) {
		var encoded;

		if ( value <= 0 ) {
			return 0;
		}

		if ( value >= 1 ) {
			return 255;
		}

		encoded = value <= 0.0031308 ? value * 12.92 : ( 1.055 * Math.pow( value, 1 / 2.4 ) ) - 0.055;

		return Math.round( clamp( encoded, 0, 1 ) * 255 );
	}

	/**
	 * Edge-clamped box blur.
	 *
	 * @param {Uint8Array|Float32Array} src    Samples.
	 * @param {number}                  width  Width.
	 * @param {number}                  height Height.
	 * @param {number}                  radius Radius in pixels.
	 * @return {Float32Array}
	 */
	function boxBlur( src, width, height, radius ) {
		var span = ( radius < 1 ? 1 : radius ) * 2 + 1;
		var tmp = new Float32Array( src.length );
		var out = new Float32Array( src.length );
		var reach = ( span - 1 ) / 2;
		var y;
		var x;
		var row;
		var sum;
		var remove;
		var add;

		for ( y = 0; y < height; y++ ) {
			row = y * width;
			sum = 0;

			for ( x = -reach; x <= reach; x++ ) {
				sum += src[ row + ( x < 0 ? 0 : x ) ];
			}

			for ( x = 0; x < width; x++ ) {
				tmp[ row + x ] = sum / span;
				remove = x - reach;
				add = x + reach + 1;
				sum -= src[ row + ( remove < 0 ? 0 : remove ) ];
				sum += src[ row + ( add >= width ? width - 1 : add ) ];
			}
		}

		for ( x = 0; x < width; x++ ) {
			sum = 0;

			for ( y = -reach; y <= reach; y++ ) {
				sum += tmp[ ( y < 0 ? 0 : y ) * width + x ];
			}

			for ( y = 0; y < height; y++ ) {
				out[ ( y * width ) + x ] = sum / span;
				remove = y - reach;
				add = y + reach + 1;
				sum -= tmp[ ( ( remove < 0 ? 0 : remove ) * width ) + x ];
				sum += tmp[ ( ( add >= height ? height - 1 : add ) * width ) + x ];
			}
		}

		return out;
	}

	/**
	 * Keep the photograph's own shading. The cloth face stays the swatch.
	 * A wide 18–90 stretch clips flat-lit cushions into one poster colour,
	 * so the shade only moves a short way around the chip.
	 *
	 * Light dyes stay airy. Dark dyes keep a small sheen on the tufts.
	 * A crushed source (the body is almost black) may open up a little more
	 * so the ribs stay visible.
	 *
	 * @param {string} hex Render hex.
	 * @param {number} mid Median cloth luminance, 0–255.
	 * @return {{shadow: number, high: number, sheen: number, weave: number}}
	 */
	function fabricCurve( hex, mid ) {
		var tone = lightness( hex );
		var curve = {
			shadow: 0.62,
			high: 1.16,
			sheen: 0,
			weave: 0
		};

		if ( mid < 40 ) {
			curve.shadow = 0.58;
			curve.high = 1.2;
		}

		if ( tone > 75 ) {
			curve.shadow = Math.max( curve.shadow, 0.82 );
			curve.high = Math.min( curve.high, 1.08 );
		} else if ( tone < 30 ) {
			curve.shadow = Math.min( curve.shadow, 0.48 );
			curve.high = Math.max( curve.high, 1.2 );
			curve.sheen = 0.12;
		}

		return curve;
	}

	/**
	 * Decoded images are cached so iOS Safari does not re-fetch or re-decode
	 * the photograph and its mask on every swatch change.
	 *
	 * @param {string} url Image URL.
	 * @return {Promise<HTMLImageElement>}
	 */
	var imageCache = new Map();

	/**
	 * @param {string} url Image URL.
	 * @return {Promise<HTMLImageElement>}
	 */
	function loadImage( url ) {
		var cached = imageCache.get( url );

		if ( cached ) {
			return cached;
		}

		cached = new Promise( function( resolve, reject ) {
			var image = new Image();

			// Ask for CORS before src, so toDataURL and getImageData stay
			// legal on Safari even when a CDN answers the request.
			image.crossOrigin = 'anonymous';
			image.decoding = 'async';

			image.onload = function() {
				resolve( image );
			};

			image.onerror = function() {
				imageCache.delete( url );
				reject( new Error( 'image' ) );
			};

			image.src = url;
		} );

		imageCache.set( url, cached );

		return cached;
	}

	/**
	 * Luminance of the photo and a soft form layer. An all-opaque mask is a
	 * luminance mask. A mask with transparent pixels uses its alpha.
	 *
	 * @param {HTMLImageElement} source Photo or shade.
	 * @param {HTMLImageElement} mask   Mask.
	 * @return {{w: number, h: number, alpha: Uint8Array, local: Float32Array, nap: Float32Array, median: number, shadowP: number, anchor: number, highP: number, crushed: boolean}}
	 */
	function readMap( source, mask ) {
		var canvas = document.createElement( 'canvas' );
		var context = canvas.getContext( '2d', { willReadFrequently: true } );
		var width = source.naturalWidth || source.width;
		var height = source.naturalHeight || source.height;
		var pixels;
		var maskPixels;
		var count = width * height;
		var lum = new Uint8Array( count );
		var alpha = new Uint8Array( count );
		var minA = 255;
		var maxA = 0;
		var useAlpha;
		var hist = new Uint32Array( 256 );
		var covered = 0;
		var index;
		var offset;
		var red;
		var green;
		var blue;
		var channel;
		var y;
		var half;
		var seen = 0;
		var median = 128;
		var local;
		var formHist;
		var formCount = 0;
		var shadowP;
		var anchor;
		var highP;
		var level;

		canvas.width = width;
		canvas.height = height;
		context.imageSmoothingEnabled = true;
		context.imageSmoothingQuality = 'high';
		var lumSum = 0;

		context.drawImage( source, 0, 0, width, height );
		pixels = context.getImageData( 0, 0, width, height ).data;

		if ( mask ) {
			context.clearRect( 0, 0, width, height );
			context.drawImage( mask, 0, 0, width, height );
			maskPixels = context.getImageData( 0, 0, width, height ).data;

			for ( index = 0, offset = 0; index < count; index++, offset += 4 ) {
				channel = maskPixels[ offset + 3 ];

				if ( channel < minA ) {
					minA = channel;
				}

				if ( channel > maxA ) {
					maxA = channel;
				}
			}

			useAlpha = maxA > 0 && ( maxA - minA ) > 8 && minA < 250;
		}

		for ( index = 0, offset = 0; index < count; index++, offset += 4 ) {
			red = pixels[ offset ];
			green = pixels[ offset + 1 ];
			blue = pixels[ offset + 2 ];
			y = ( 0.2126 * red ) + ( 0.7152 * green ) + ( 0.0722 * blue );
			lum[ index ] = y > 255 ? 255 : y;

			if ( ! mask ) {
				if ( red > 242 && green > 242 && blue > 242 ) {
					alpha[ index ] = 0;
				} else if ( y < 48 ) {
					alpha[ index ] = 0;
				} else {
					alpha[ index ] = 255;
				}
			} else if ( useAlpha ) {
				alpha[ index ] = maskPixels[ offset + 3 ];
			} else {
				y = ( 0.2126 * maskPixels[ offset ] ) + ( 0.7152 * maskPixels[ offset + 1 ] ) + ( 0.0722 * maskPixels[ offset + 2 ] );
				alpha[ index ] = y > 255 ? 255 : y;
			}

			if ( alpha[ index ] > 16 ) {
				hist[ lum[ index ] ]++;
				covered++;
				lumSum += lum[ index ];
			}
		}

		half = covered / 2;

		for ( index = 0; index < 256; index++ ) {
			seen += hist[ index ];

			if ( seen >= half ) {
				median = Math.max( index, 1 );
				break;
			}
		}

		var meanLum = covered > 0 ? ( lumSum / covered ) : median;

		formHist = new Uint32Array( 256 );
		formCount = 0;

		for ( index = 0; index < count; index++ ) {
			level = lum[ index ];

			if ( alpha[ index ] <= 16 ) {
				continue;
			}

			formHist[ level ]++;
			formCount++;
		}

		local = null;

		/**
		 * @param {number} portion 0–1.
		 * @return {number}
		 */
		function percentile( portion ) {
			var target = formCount * portion;
			var tally = 0;
			var bin;

			for ( bin = 0; bin < 256; bin++ ) {
				tally += formHist[ bin ];

				if ( tally >= target ) {
					return bin;
				}
			}

			return median;
		}

		shadowP = percentile( 0.1 );
		anchor = percentile( 0.5 );
		highP = percentile( 0.9 );

		if ( anchor <= shadowP ) {
			anchor = shadowP + 1;
		}

		if ( highP <= anchor ) {
			highP = anchor + 1;
		}

		return {
			w: width,
			h: height,
			alpha: alpha,
			lum: lum,
			meanLum: meanLum,
			pLo: shadowP,
			pMid: meanLum,
			pHi: highP
		};
	}

	/**
	 * @param {string} kind velvet, linen or boucle.
	 * @return {{n: number, data: Uint8Array}}
	 */
	function weaveTile( kind ) {
		var cached = maps.get( 'weave:' + kind );
		var size = 96;
		var data;
		var x;
		var y;
		var cell;
		var dx;
		var dy;
		var dist;
		var value;

		if ( cached ) {
			return cached;
		}

		data = new Uint8Array( size * size );

		for ( y = 0; y < size; y++ ) {
			for ( x = 0; x < size; x++ ) {
				if ( kind === 'velvet' ) {
					value = 128 + ( Math.sin( ( x * 0.9 ) + ( y * 0.22 ) ) * 18 ) + ( ( ( x + ( y * 3 ) ) % 5 ) - 2 );
				} else if ( kind === 'boucle' ) {
					cell = 12;
					dx = ( x % cell ) - 5.5;
					dy = ( y % cell ) - 5.5;
					dist = Math.sqrt( ( dx * dx ) + ( dy * dy ) );
					value = dist > 2.4 && dist < 4.2 ? 168 : 112;
				} else {
					value = ( x % 7 === 0 || y % 7 === 0 ) ? 164 : 112;
				}

				data[ ( y * size ) + x ] = value < 0 ? 0 : ( value > 255 ? 255 : value );
			}
		}

		cached = { n: size, data: data };
		maps.set( 'weave:' + kind, cached );

		return cached;
	}

	/**
	 * @param {string} material Preset id.
	 * @return {string}
	 */
	function weaveKind( material ) {
		if ( material === 'fabric-velvet' ) {
			return 'velvet';
		}

		if ( material === 'fabric-boucle' ) {
			return 'boucle';
		}

		if ( material === 'fabric-linen' ) {
			return 'linen';
		}

		return '';
	}

	/**
	 * Photoshop soft-light, channels in 0–1.
	 *
	 * @param {number} base  Base.
	 * @param {number} blend Blend.
	 * @return {number}
	 */
	function softLight( base, blend ) {
		var screen;

		if ( blend <= 0.5 ) {
			return base - ( ( 1 - ( 2 * blend ) ) * base * ( 1 - base ) );
		}

		screen = base <= 0.25 ? ( ( ( 16 * base ) - 12 ) * base + 4 ) * base : Math.sqrt( base );

		return base + ( ( ( 2 * blend ) - 1 ) * ( screen - base ) );
	}

	/**
	 * Relative luminance of one upholstery pixel.
	 * 1 is the cloth average, so that pixel is the swatch.
	 * A 1.12 push around 1 keeps weave and stitching, without stretching
	 * the whole photograph into a flat poster colour.
	 *
	 * @param {number} lum Pixel luminance, 0–255.
	 * @param {{meanLum: number}} map Cloth average.
	 * @return {number}
	 */
	function shadeAt( lum, map ) {
		var ratio = lum / Math.max( map.meanLum || map.pMid || 1, 1 );
		var curve = Math.pow( Math.max( ratio, 0.08 ), 0.82 );

		if ( curve < 0.22 ) {
			curve = 0.22 + ( curve * 0.35 );
		}

		if ( curve > 1.7 ) {
			curve = 1.7 + ( ( curve - 1.7 ) * 0.25 );
		}

		return curve;
	}

	/**
	 * One ImageData per photo size, filled then reused on every swatch change.
	 *
	 * @param {number} width  Width.
	 * @param {number} height Height.
	 * @return {ImageData}
	 */
	var buffers = new Map();

	/**
	 * @param {number} width  Width.
	 * @param {number} height Height.
	 * @return {ImageData}
	 */
	function bufferFor( width, height ) {
		var key = width + 'x' + height;
		var found = buffers.get( key );

		if ( ! found ) {
			found = new ImageData( width, height );
			buffers.set( key, found );
			return found;
		}

		found.data.fill( 0 );

		return found;
	}

	/**
	 * @param {{w: number, h: number, alpha: Uint8Array, lum: Uint8Array, pLo: number, pMid: number, pHi: number}} map Shading.
	 * @param {string} hex      Render hex.
	 * @param {string} material Preset id.
	 * @param {ImageData} image Optional target, used when zones share one frame.
	 * @return {ImageData}
	 */
	function paintBuffer( map, hex, material, image ) {
		var rgb = parseHex( hex );
		var data;
		var index;
		var offset;
		var shade;
		var linR;
		var linG;
		var linB;
		var channel;
		var peak;
		var red;
		var green;
		var blue;

		if ( ! image ) {
			image = bufferFor( map.w, map.h );
		}

		data = image.data;

		if ( ! rgb ) {
			return image;
		}

		peak = Math.max( toLinear( rgb.r ), toLinear( rgb.g ), toLinear( rgb.b ) );
		peak = peak > 0 ? 0.97 / peak : 2;
		linR = toLinear( rgb.r );
		linG = toLinear( rgb.g );
		linB = toLinear( rgb.b );

		for ( index = 0, offset = 0; index < map.alpha.length; index++, offset += 4 ) {
			channel = map.alpha[ index ];

			if ( channel < 8 ) {
				continue;
			}

			shade = shadeAt( map.lum[ index ], map );

			if ( shade > peak ) {
				shade = peak + ( ( shade - peak ) * 0.35 );
			}

			red = toSrgb( linR * shade ) / 255;
			green = toSrgb( linG * shade ) / 255;
			blue = toSrgb( linB * shade ) / 255;

			data[ offset ] = red < 0 ? 0 : ( red > 1 ? 255 : Math.round( red * 255 ) );
			data[ offset + 1 ] = green < 0 ? 0 : ( green > 1 ? 255 : Math.round( green * 255 ) );
			data[ offset + 2 ] = blue < 0 ? 0 : ( blue > 1 ? 255 : Math.round( blue * 255 ) );
			data[ offset + 3 ] = channel;
		}

		return image;
	}

	/**
	 * Paint the masked material. Resolves false when an image cannot be read.
	 *
	 * @param {HTMLCanvasElement} canvas   Target.
	 * @param {string}            source   Photo or shade URL.
	 * @param {string}            mask     Mask URL.
	 * @param {string}            hex      Swatch hex.
	 * @param {string}            material Preset id.
	 * @param {string}            render   Optional calibrated render hex.
	 * @return {Promise<boolean>}
	 */
	function paintMaterial( canvas, source, mask, hex, material, render ) {
		var graded = grade( material, hex, render || '' );
		var paintedKey = frameKey( source, graded.render );
		var cached = frames.get( paintedKey );
		var token = ( canvas._bshPaint || 0 ) + 1;
		var context;

		canvas._bshPaint = token;
		mask = mask || '';

		if ( cached ) {
			sizeCanvas( canvas, { w: cached.width, h: cached.height } );
			context = canvas.getContext( '2d' );
			context.putImageData( cached, 0, 0 );

			return Promise.resolve( canvas._bshPaint === token );
		}

		return loadMap( source, mask ).then( function( map ) {
			var image;

			if ( canvas._bshPaint !== token ) {
				return false;
			}

			sizeCanvas( canvas, map );
			image = paintBuffer( map, graded.render, material, bufferFor( map.w, map.h ) );
			rememberFrame( paintedKey, image );
			context = canvas.getContext( '2d' );
			context.putImageData( image, 0, 0 );

			return true;
		} ).catch( function() {
			maps.delete( source + '\n' + mask );
			return false;
		} );
	}

	/**
	 * Paint several independent cloth zones on one frame.
	 *
	 * Each zone carries its own mask and swatch, so a hanging chair can dye
	 * frame, PE resin wicker and cushion separately while wood and metal
	 * outside the masks stay exactly as photographed.
	 *
	 * @param {HTMLCanvasElement} canvas   Target.
	 * @param {string}            source   Photo or shade URL.
	 * @param {Array}             zones    [{mask, hex, material, render}].
	 * @param {string}            material Fallback preset id.
	 * @return {Promise<boolean>}
	 */
	function paintMaterialZones( canvas, source, zones, material ) {
		var token = ( canvas._bshPaint || 0 ) + 1;

		canvas._bshPaint = token;

		if ( ! Array.isArray( zones ) || ! zones.length ) {
			return Promise.resolve( false );
		}

		return Promise.all( zones.map( function( zone ) {
			return loadMap( source, zone.mask || '' );
		} ) ).then( function( maps_ ) {
			var frame;
			var context;
			var index;

			if ( canvas._bshPaint !== token || ! maps_.length ) {
				return false;
			}

			frame = bufferFor( maps_[ 0 ].w, maps_[ 0 ].h );

			for ( index = 0; index < maps_.length; index++ ) {
				paintBuffer( maps_[ index ], zones[ index ].render || zones[ index ].hex, zones[ index ].material || material, frame );
			}

			sizeCanvas( canvas, maps_[ 0 ] );

			context = canvas.getContext( '2d' );
			context.putImageData( frame, 0, 0 );

			return true;
		} ).catch( function() {
			return false;
		} );
	}

	/**
	 * Photograph with the upholstery punched out, so legs, wood and metal
	 * sit above the dyed cloth and are never recolored.
	 *
	 * @param {HTMLCanvasElement} canvas Target.
	 * @param {string}            source Photo URL.
	 * @param {string}            mask   Mask URL.
	 * @return {Promise<boolean>}
	 */
	function paintHardware( canvas, source, mask ) {
		var token = ( canvas._bshPaint || 0 ) + 1;

		canvas._bshPaint = token;
		mask = mask || '';

		return Promise.all( [ loadImage( source ), loadMap( source, mask ) ] ).then( function( parts ) {
			var photo = parts[ 0 ];
			var map = parts[ 1 ];
			var context;
			var scratch;
			var readContext;
			var frame;
			var pixels;
			var index;
			var offset;
			var keep;

			if ( ! map ) {
				return false;
			}

			if ( canvas._bshPaint !== token ) {
				return false;
			}

			// Read pixels on a scratch canvas so the visible one can stay
			// hardware accelerated. Some iOS Safari builds drop or blur a
			// canvas that switches context modes mid-life.
			scratch = document.createElement( 'canvas' );
			scratch.width = map.w;
			scratch.height = map.h;
			readContext = scratch.getContext( '2d', { willReadFrequently: true } );
			readContext.imageSmoothingEnabled = true;
			readContext.imageSmoothingQuality = 'high';
			readContext.drawImage( photo, 0, 0, map.w, map.h );
			frame = readContext.getImageData( 0, 0, map.w, map.h );
			pixels = frame.data;

			for ( index = 0, offset = 0; index < map.alpha.length; index++, offset += 4 ) {
				keep = 1 - ( map.alpha[ index ] / 255 );

				if ( keep <= 0 ) {
					pixels[ offset + 3 ] = 0;
					continue;
				}

				if ( keep < 1 ) {
					pixels[ offset + 3 ] = Math.round( pixels[ offset + 3 ] * keep );
				}
			}

			sizeCanvas( canvas, map );

			context = canvas.getContext( '2d' );
			context.putImageData( frame, 0, 0 );

			return true;
		} ).catch( function() {
			maps.delete( source + '\n' + ( mask || '' ) );
			return false;
		} );
	}

	root.bashaerMaterialGrade = grade;
	root.bashaerPaintMaterial = paintMaterial;
	root.bashaerPaintMaterialZones = paintMaterialZones;
	root.bashaerPaintHardware = paintHardware;
}( typeof window !== 'undefined' ? window : globalThis ) );
