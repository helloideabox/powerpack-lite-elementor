(function ($) {
	'use strict';

	/**
	 * Schemes a wrapper link may navigate to. Mirrors the useful part of
	 * wp_allowed_protocols(), which esc_url() already applied server-side to the
	 * attribute PowerPack prints itself.
	 */
	var allowedProtocols = [ 'http:', 'https:', 'mailto:', 'tel:', 'sms:', 'fax:', 'ftp:', 'ftps:', 'webcal:', 'xmpp:' ];

	/**
	 * Resolve a URL against the document and return it only if its scheme is allowed.
	 *
	 * The attribute is read from the DOM, and post content that went through
	 * wp_kses_post keeps data-* attributes, so it cannot be trusted: a forged
	 * 'javascript:' URL must never reach an anchor's href.
	 */
	var getSafeUrl = function( url ) {
		var parsed;

		if ( 'string' !== typeof url || '' === url ) {
			return '';
		}

		try {
			parsed = new URL( url, document.baseURI );
		} catch ( err ) {
			return '';
		}

		return -1 !== allowedProtocols.indexOf( parsed.protocol ) ? parsed.href : '';
	};

	var bindWrapperLink = function( $target, wrapperLink, id ) {
		if ( ! wrapperLink || 'object' !== typeof wrapperLink ) {
			return;
		}

		var url = getSafeUrl( wrapperLink.url );

		if ( ! url ) {
			return;
		}

		var isExternal = wrapperLink.is_external ? '_blank' : '_self',
			rel        = wrapperLink.nofollow ? 'nofollow' : '';

		id = String( id );

		$target.addClass( 'pp-wrapper-link' );
		$target.off( 'click.onPPWrapperLink' ).on( 'click.onPPWrapperLink', function() {
			var anchorTag = document.createElement( 'a' );

			anchorTag.id            = 'pp-wrapper-link-' + id;
			anchorTag.href          = url;
			anchorTag.target        = isExternal;
			anchorTag.rel           = '_blank' === isExternal ? ( rel ? rel + ' ' : '' ) + 'noopener' : rel;
			anchorTag.style.display = 'none';

			document.body.appendChild( anchorTag );
			anchorTag.click();

			setTimeout( function() {
				if ( anchorTag.parentNode ) {
					anchorTag.parentNode.removeChild( anchorTag );
				}
			} );
		} );
	};

	var WrapperLinkHandler = function( $scope ) {
		// Only elements PowerPack rendered with a wrapper link carry this class
		// alongside Elementor's own element classes.
		if ( ! $scope.hasClass( 'pp-wrapper-link' ) || ! $scope.is( '[data-id]' ) ) {
			return;
		}

		bindWrapperLink( $scope, $scope.data( 'pp-wrapper-link' ), $scope.data( 'id' ) );
	};

	var initAtomicWrapperLinks = function( $root ) {
		// Only the marker PowerPack prints, never a bare data attribute in post content.
		( $root || $( document ) ).find( '.pp-atomic-wrapper-link-data[data-pp-wrapper-link-atomic]' ).each( function() {
			var $marker = $( this ),
				id      = $marker.attr( 'data-pp-wrapper-link-atomic' ),
				raw     = $marker.attr( 'data-pp-wrapper-link' );

			if ( ! id || ! raw ) {
				return;
			}

			var wrapperLink = null;
			try {
				wrapperLink = JSON.parse( raw );
			} catch ( e ) {
				return;
			}

			var $target = window.PPAtomicBridge ? window.PPAtomicBridge.findMarkerTarget( $marker, id ) : $marker.prev();
			if ( window.PPAtomicBridge ) {
				$target = window.PPAtomicBridge.resolveVisibleTarget( $target, '.pp-atomic-wrapper-link-data' );
			}
			if ( $target.length ) {
				bindWrapperLink( $target, wrapperLink, id );
			}
		} );
	};

	$( window ).on( 'elementor/frontend/init', function () {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function( $scope ) {
			WrapperLinkHandler( $scope );
			initAtomicWrapperLinks( $scope.parent() );
		} );
		initAtomicWrapperLinks( $( document ) );
	} );

}(jQuery));
