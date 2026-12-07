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
	 * `javascript:` URL must never reach an anchor's href.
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

	var WrapperLinkHandler = function( $scope ) {
		// Only elements PowerPack rendered with a wrapper link carry this class
		// alongside Elementor's own element classes.
		if ( ! $scope.hasClass( 'pp-wrapper-link' ) || ! $scope.is( '[data-id]' ) ) {
			return;
		}

		var wrapperLink = $scope.data( 'pp-wrapper-link' );

		if ( ! wrapperLink || 'object' !== typeof wrapperLink ) {
			return;
		}

		var url = getSafeUrl( wrapperLink.url );

		if ( ! url ) {
			return;
		}

		var id         = String( $scope.data( 'id' ) ),
			isExternal = wrapperLink.is_external ? '_blank' : '_self',
			rel        = wrapperLink.nofollow ? 'nofollow' : '';

		$scope.off( 'click.onPPWrapperLink' ).on( 'click.onPPWrapperLink', function() {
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

	$( window ).on( 'elementor/frontend/init', function () {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/global', WrapperLinkHandler );
	} );

}(jQuery));
