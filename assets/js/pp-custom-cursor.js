(function ($) {
    'use strict';
    
    var getElementSettings = function ($element) {
		var elementSettings  = {},
			modelCID         = $element.data('model-cid');

		if ( isEditMode && modelCID ) {
			var settings 		= elementorFrontend.config.elements.data[ modelCID ],
				settingsKeys 	= elementorFrontend.config.elements.keys[ settings.attributes.widgetType || settings.attributes.elType ];

			jQuery.each( settings.getActiveControls(), function( controlKey ) {
				if (settingsKeys == null) {
					return;
				}

				if ( -1 !== settingsKeys.indexOf( controlKey ) ) {
					elementSettings[ controlKey ] = settings.attributes[ controlKey ];
				}
			} );
		} else {
			elementSettings = $element.data('settings') || {};
		}

		return elementSettings;
	};

    var isEditMode		= false;

	/**
	 * Return the cursor image URL as an absolute http(s) URL, or '' when it is not one.
	 *
	 * The URL parser percent-encodes quotes, angle brackets, whitespace and
	 * backslashes, so the result is safe inside a double-quoted CSS url().
	 */
	var getSafeUrl = function( url ) {
		var parsed;

		if ( 'string' !== typeof url || '' === url ) {
			return '';
		}

		try {
			parsed = new URL( url, window.location.href );
		} catch ( e ) {
			return '';
		}

		if ( 'http:' !== parsed.protocol && 'https:' !== parsed.protocol ) {
			return '';
		}

		return parsed.href;
	};

	/**
	 * Return the selector if the browser accepts it as a selector list, or ''.
	 */
	var getSafeSelector = function( selector ) {
		if ( 'string' !== typeof selector || '' === selector.trim() ) {
			return '';
		}

		try {
			document.createDocumentFragment().querySelector( selector );
		} catch ( e ) {
			return '';
		}

		return selector;
	};

	var escapeCssIdent = function( value ) {
		value = String( value );

		if ( window.CSS && 'function' === typeof window.CSS.escape ) {
			return window.CSS.escape( value );
		}

		return /^[\w-]+$/.test( value ) ? value : '';
	};

	var removeCursorStyle = function( columnId ) {
		var style = document.getElementById( 'style-' + columnId );

		if ( style ) {
			style.parentNode.removeChild( style );
		}
	};

	/**
	 * Add the cursor rule through CSSOM: insertRule() takes exactly one rule,
	 * so nothing in the selector or URL can add markup or further rules.
	 */
	var addCursorStyle = function( columnId, selector, url, leftOffset, topOffset ) {
		var style = document.createElement( 'style' );

		style.id = 'style-' + columnId;
		document.head.appendChild( style );

		try {
			style.sheet.insertRule( selector + ', ' + selector + ' * { cursor: url("' + url + '") ' + leftOffset + ' ' + topOffset + ', auto !important; }', 0 );
		} catch ( e ) {
			removeCursorStyle( columnId );
		}
	};

	var CustomCursorHandler = function ($scope, $) {
		var elementSettings    = getElementSettings( $scope ),
			customCursorEnable = elementSettings.pp_custom_cursor_enable,
			columnId           = $scope.data('id'),
			cursorType         = elementSettings.pp_custom_cursor_type,
			cursorText         = elementSettings.pp_custom_cursor_text,
			cursorTarget       = elementSettings.pp_custom_cursor_target,
			cursorOptions      = $scope.data('cursorOptions') || {},
			// Markup cached before data-cursor-options existed still has the icon in data-settings.
			legacyIcon         = elementSettings.pp_custom_cursor_icon || {},
			cursorIconUrl      = getSafeUrl( cursorOptions.url || legacyIcon.url ),
			leftOffset         = ( '' !== elementSettings.pp_custom_cursor_left_offset && undefined !== elementSettings.pp_custom_cursor_left_offset ) ? parseInt( elementSettings.pp_custom_cursor_left_offset.size ) : 0,
			topOffset          = ( '' !== elementSettings.pp_custom_cursor_top_offset && undefined !== elementSettings.pp_custom_cursor_top_offset ) ? parseInt( elementSettings.pp_custom_cursor_top_offset.size ) : 0;

		// Clean old styles each render.
		removeCursorStyle( columnId );

		if ( 'yes' !== customCursorEnable ) {
			return;
		}

		leftOffset = ( isNaN(leftOffset) ) ? 0 : leftOffset;
		topOffset  = ( isNaN(topOffset) ) ? 0 : topOffset;

		var elementClass = escapeCssIdent( columnId ),
			selector     = elementClass ? '.elementor-element-' + elementClass : '',
			$selector    = $( document.getElementsByClassName( 'elementor-element-' + columnId ) );

		if ( 'selector' === cursorTarget && elementSettings.pp_custom_cursor_css_selector ) {
			selector  = getSafeSelector( elementSettings.pp_custom_cursor_css_selector );
			$selector = selector ? $scope.find( selector ) : $();
		}

		if ( 'image' === cursorType ) {
			if ( ! cursorIconUrl || ! selector ) {
				return;
			}

			addCursorStyle( columnId, selector, cursorIconUrl, leftOffset, topOffset );

		} else if ( 'follow-image' === cursorType ) {
			if ( ! cursorIconUrl ) {
				return;
			}

			$scope.append(
				$( '<img>', {
					'class': 'pp-cursor-pointer',
					alt: 'Cursor Image',
					'aria-hidden': 'true'
				} ).attr( 'src', cursorIconUrl )
			);

			$selector.on( 'mouseenter.ppCursor', function() {
				$( '.pp-custom-cursor' ).removeClass( 'pp-cursor-active' );
				$scope.addClass( 'pp-cursor-active' );

				$( document ).on( 'mousemove.ppCursor', function( e ) {
					$scope.find( '.pp-cursor-pointer' ).offset( {
						left: e.pageX + leftOffset,
						top: e.pageY + topOffset
					} );
				} );
			} ).on( 'mouseleave.ppCursor', function() {
				$scope.removeClass( 'pp-cursor-active' );
				$( document ).off( 'mousemove.ppCursor' );
			} );

		} else if ( 'follow-text' === cursorType ) {
			// Set as text, so the browser never parses it as HTML.
			$scope.append(
				$( '<div>', { 'class': 'pp-cursor-pointer pp-cursor-pointer-text' } ).text( null == cursorText ? '' : String( cursorText ) )
			);

			$selector.on( 'mouseenter.ppCursor', function() {
				$( '.pp-custom-cursor' ).removeClass( 'pp-cursor-active' );
				$scope.addClass( 'pp-cursor-active' );

				var $cursor = $scope.find( '.pp-cursor-pointer' ),
					width   = $cursor.outerWidth(),
					height  = $cursor.outerHeight();

				$( document ).on( 'mousemove.ppCursor', function( e ) {
					$cursor.offset( {
						left: e.pageX + leftOffset - ( width / 2 ),
						top: e.pageY + topOffset - ( height / 2 )
					} );
				} );
			} ).on( 'mouseleave.ppCursor', function() {
				$scope.removeClass( 'pp-cursor-active' );
				$( document ).off( 'mousemove.ppCursor' );
			} );
		}
	};

    $(window).on('elementor/frontend/init', function () {
        if ( elementorFrontend.isEditMode() ) {
			isEditMode = true;
		}

        elementorFrontend.hooks.addAction('frontend/element_ready/global', CustomCursorHandler);
    });

}(jQuery));
