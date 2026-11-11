/**
 * Site Builder sticky header.
 *
 * Sticky uses position: sticky, which holds the header's place in the page
 * and so cannot shift the layout. It falls back to position: fixed with a
 * spacer only where an ancestor's overflow would stop sticky from working.
 *
 * The header's height is kept in --pp-header-height, which the stylesheet
 * uses so in-page links and keyboard focus land below the header.
 *
 * @since x.x.x
 */
( function () {
	'use strict';

	var header = document.querySelector( '.pp-site-header[data-pp-sticky-on]' );

	if ( ! header ) {
		return;
	}

	var root = document.documentElement;
	var stickyOn = ( header.getAttribute( 'data-pp-sticky-on' ) || '' ).split( ' ' );
	var breakpoints = ( header.getAttribute( 'data-pp-breakpoints' ) || '767 1024' ).split( ' ' );
	var spacer = null;

	function currentDevice() {
		var width = window.innerWidth;

		if ( width <= parseFloat( breakpoints[ 0 ] ) ) {
			return 'mobile';
		}

		return width <= parseFloat( breakpoints[ 1 ] ) ? 'tablet' : 'desktop';
	}

	/**
	 * Whether an ancestor is a scroll container, which turns sticky into static.
	 *
	 * Not "clip": it cuts off overflow without making a scroll container, and
	 * themes set overflow-x: clip on their wrapper precisely so sticky still works.
	 *
	 * @return {boolean} True when sticky would not stick.
	 */
	function stickyIsBlocked() {
		for ( var node = header.parentElement; node && node !== document.body; node = node.parentElement ) {
			var style = window.getComputedStyle( node );

			if ( /(auto|scroll|hidden)/.test( style.overflow + style.overflowX + style.overflowY ) ) {
				return true;
			}
		}

		return false;
	}

	function toggleClass( element, name, on ) {
		if ( on ) {
			element.classList.add( name );
		} else {
			element.classList.remove( name );
		}
	}

	function measure() {
		var height = header.offsetHeight;

		root.style.setProperty( '--pp-header-height', height + 'px' );

		if ( spacer ) {
			spacer.style.height = height + 'px';
		}
	}

	function layout() {
		var sticky = -1 !== stickyOn.indexOf( currentDevice() );
		var fixed = sticky && stickyIsBlocked();

		toggleClass( header, 'is-sticky', sticky && ! fixed );
		toggleClass( header, 'is-fixed', fixed );
		toggleClass( root, 'pp-has-sticky-header', sticky );

		if ( fixed && ! spacer ) {
			spacer = document.createElement( 'div' );
			spacer.className = 'pp-site-header-spacer';
			spacer.setAttribute( 'aria-hidden', 'true' );
			header.parentNode.insertBefore( spacer, header.nextSibling );
		} else if ( ! fixed && spacer ) {
			spacer.parentNode.removeChild( spacer );
			spacer = null;
		}

		measure();
	}

	var resizeTimer;

	window.addEventListener( 'resize', function () {
		clearTimeout( resizeTimer );
		resizeTimer = setTimeout( layout, 150 );
	} );

	// Images and web fonts change the height after load; keep the spacer and scroll padding honest.
	if ( window.ResizeObserver ) {
		new window.ResizeObserver( measure ).observe( header );
	} else {
		window.addEventListener( 'load', measure );
	}

	layout();
}() );
