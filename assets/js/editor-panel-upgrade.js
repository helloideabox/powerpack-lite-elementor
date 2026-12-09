/**
 * Upgrade popup for the PowerPack Pro widgets listed, locked, in the editor panel.
 *
 * Elementor opens its own promotion card when a locked widget is pressed, and
 * that card sells Elementor Pro. Pressing a locked PowerPack widget opens
 * Elementor's promotion dialog with PowerPack's text and upgrade link instead.
 *
 * Runs in the editor window. The press is caught on the way down, before the
 * widget's own mousedown handler sees it.
 */
( function( window, document ) {
	'use strict';

	var strings = window.ppUpgradePromotion || {};

	function getPowerPackPromotion( target ) {
		var wrapper = target && target.closest ? target.closest( '.elementor-element--promotion' ) : null;

		if ( ! wrapper || ! wrapper.querySelector( '.icon .power-pack-admin-icon' ) ) {
			return null;
		}

		return wrapper;
	}

	document.addEventListener( 'mousedown', function( event ) {
		var wrapper = getPowerPackPromotion( event.target ),
			promotion = window.elementor && window.elementor.promotion,
			titleEl,
			widgetTitle;

		// Leave the press to Elementor when this Elementor has no dialog to open.
		if ( ! wrapper || ! promotion || 'function' !== typeof promotion.showDialog ) {
			return;
		}

		event.stopPropagation();

		titleEl     = wrapper.querySelector( '.title' );
		widgetTitle = titleEl ? titleEl.textContent.trim() : '';

		promotion.showDialog( {
			title: ( strings.title || '%s' ).replace( '%s', widgetTitle ),
			content: ( strings.content || '' ).replace( '%s', widgetTitle ),
			targetElement: wrapper,
			position: {
				blockStart: '-7'
			},
			actionButton: {
				url: strings.url,
				text: strings.button
			}
		} );
	}, true );
}( window, document ) );
