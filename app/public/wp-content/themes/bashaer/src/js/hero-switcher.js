/**
 * File hero-switcher.js
 *
 * Cycles homepage hero layers. Order comes from the markup so PHP can
 * drop empty categories (bags) or keep the hero on footwear only.
 */
( function() {
	'use strict';

	var HOLD_MS = 7000;
	var reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var hero = document.querySelector( '[data-bsh-hero]' );

	if ( ! hero ) {
		return;
	}

	var wrappers = Array.prototype.slice.call( hero.querySelectorAll( '.bsh-hero-layer' ) );
	var tabs = Array.prototype.slice.call( document.querySelectorAll( '[data-hero-target]' ) );
	var index = 0;
	var timer = 0;

	if ( ! wrappers.length ) {
		return;
	}

	wrappers.forEach( function( wrapper, position ) {
		if ( wrapper.classList.contains( 'is-active' ) ) {
			index = position;
		}
	} );

	/**
	 * Video element inside a category wrapper.
	 *
	 * @param {Element} wrapper Category layer.
	 * @return {HTMLVideoElement|null} Video, when present.
	 */
	function videoOf( wrapper ) {
		return wrapper.querySelector( 'video' );
	}

	/**
	 * Paint a layer's still, without fetching it until that layer is shown.
	 *
	 * @param {Element} wrapper Category layer.
	 */
	function armPoster( wrapper ) {
		var poster = wrapper.querySelector( '.bsh-hero-poster' );

		if ( ! poster || poster.getAttribute( 'src' ) ) {
			return;
		}

		var src = poster.getAttribute( 'data-src' );

		if ( ! src ) {
			return;
		}

		poster.src = src;
		poster.removeAttribute( 'hidden' );
	}

	/**
	 * Attach the clip the first time a layer is played.
	 *
	 * @param {HTMLVideoElement|null} video Video.
	 */
	function armVideo( video ) {
		if ( ! video || reduceMotion.matches || video.getAttribute( 'src' ) ) {
			return;
		}

		var src = video.getAttribute( 'data-src' );

		if ( ! src ) {
			return;
		}

		video.src = src;
	}

	/**
	 * Show one category and pause the others.
	 *
	 * The clip stays unloaded until playVideo is true, so the poster can
	 * paint before a video download starts.
	 *
	 * @param {number}  next      Index in wrappers.
	 * @param {boolean} playVideo Whether to fetch and play the active clip.
	 */
	function show( next, playVideo ) {
		wrappers.forEach( function( wrapper, position ) {
			var active = position === next;
			var video = videoOf( wrapper );

			wrapper.classList.toggle( 'is-active', active );
			wrapper.setAttribute( 'aria-hidden', active ? 'false' : 'true' );

			if ( active ) {
				armPoster( wrapper );
			}

			if ( ! video ) {
				return;
			}

			if ( active && playVideo ) {
				armVideo( video );

				var play = video.play();

				if ( play && typeof play.catch === 'function' ) {
					play.catch( function() {} );
				}
			} else {
				video.pause();
			}
		} );

		tabs.forEach( function( tab ) {
			var selected = wrappers[ next ] && tab.getAttribute( 'data-hero-target' ) === wrappers[ next ].id;

			tab.classList.toggle( 'is-active', selected );
			tab.setAttribute( 'aria-selected', selected ? 'true' : 'false' );
		} );

		index = next;
	}

	/**
	 * Stop the automatic advance.
	 */
	function stopTimer() {
		if ( timer ) {
			window.clearInterval( timer );
			timer = 0;
		}
	}

	/**
	 * Advance on a timer unless the visitor asked for reduced motion.
	 */
	function startTimer() {
		stopTimer();

		if ( reduceMotion.matches || wrappers.length < 2 || document.hidden ) {
			return;
		}

		timer = window.setInterval( function() {
			show( ( index + 1 ) % wrappers.length, true );
		}, HOLD_MS );
	}

	tabs.forEach( function( tab ) {
		tab.addEventListener( 'click', function() {
			var target = tab.getAttribute( 'data-hero-target' );
			var next = wrappers.findIndex( function( wrapper ) {
				return wrapper.id === target;
			} );

			if ( next < 0 ) {
				return;
			}

			show( next, true );
			startTimer();
		} );
	} );

	if ( reduceMotion.matches ) {
		hero.classList.add( 'is-static' );
	}

	document.addEventListener( 'visibilitychange', function() {
		if ( document.hidden ) {
			stopTimer();
			wrappers.forEach( function( wrapper ) {
				var video = videoOf( wrapper );

				if ( video ) {
					video.pause();
				}
			} );
			return;
		}

		show( index, ! document.hidden );
		startTimer();
	} );

	show( index, false );

	if ( 'complete' === document.readyState ) {
		show( index, true );
		startTimer();
	} else {
		window.addEventListener( 'load', function() {
			show( index, true );
			startTimer();
		} );
	}
}() );
