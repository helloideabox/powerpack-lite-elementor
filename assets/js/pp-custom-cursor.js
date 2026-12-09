(function ($) {
    'use strict';

    var getElementSettings = function ($element) {
		var elementSettings  = {},
			modelCID         = $element.data('model-cid'),
			atomicSettings   = $element.data( 'ppAtomicCursorSettings' );

		// Atomic elements: settings parsed from their typed props by the atomic init/sync.
		// They also carry a model-cid in the editor, but the classic config lookup below
		// returns typed props ({ $$type, value }), never 'yes', so it must not be used.
		if ( atomicSettings ) {
			return atomicSettings;
		}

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
	 * Text content of a string that may hold markup, without ever rendering it.
	 * DOMParser documents run no scripts and load no images, unlike jQuery's .html().
	 *
	 * @since x.x.x
	 */
	var plainText = function( value ) {
		var str = String( null === value || undefined === value ? '' : value );
		if ( window.DOMParser ) {
			return new window.DOMParser().parseFromString( str, 'text/html' ).body.textContent || '';
		}
		return str.replace( /<[^>]*>?/g, '' );
	};

	/**
	 * A URL as a quoted CSS string, so it cannot close url() early.
	 *
	 * @since x.x.x
	 */
	var cssUrl = function( url ) {
		return '"' + String( url ).replace( /[\\"\n\r\f]/g, function( ch ) {
			return '\\' + ch.charCodeAt( 0 ).toString( 16 ) + ' ';
		} ) + '"';
	};

	/**
	 * Return the element ID when it is a plain identifier, or ''.
	 *
	 * The ID goes into selectors, class names and the cursor style rule. Elementor
	 * IDs are short alphanumeric strings, but data-id is markup a post can forge,
	 * so anything else gets no cursor rather than reaching those strings.
	 *
	 * @since x.x.x
	 */
	var getSafeId = function( id ) {
		id = null === id || undefined === id ? '' : String( id );

		return /^[A-Za-z0-9_-]+$/.test( id ) ? id : '';
	};

	/**
	 * Return the cursor image URL as an absolute http(s) URL, or '' when it is not one.
	 *
	 * The URL parser percent-encodes quotes, angle brackets, whitespace and
	 * backslashes, so the result is safe inside a double-quoted CSS url().
	 *
	 * @since x.x.x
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

	// Atomic cursors carry their pointer styles in the settings. setProperty() takes one value
	// per property, so a value can never add other rules, and only these properties are set.
	var pointerStyleProps = [ 'color', 'background-color', 'font-family', 'font-size', 'font-weight', 'line-height', 'letter-spacing', 'text-transform', 'border-style', 'border-width', 'border-color', 'border-radius', 'padding' ];

	var stylePointer = function( $pointer, styles, zIndex ) {
		var el = $pointer[0];
		if ( ! el ) {
			return;
		}
		if ( styles && 'object' === typeof styles ) {
			for ( var i = 0; i < pointerStyleProps.length; i++ ) {
				var value = styles[ pointerStyleProps[ i ] ];
				if ( 'string' === typeof value && '' !== value ) {
					el.style.setProperty( pointerStyleProps[ i ], value );
				}
			}
		}
		if ( '' !== zIndex && null !== zIndex && undefined !== zIndex && ! isNaN( parseInt( zIndex, 10 ) ) ) {
			el.style.zIndex = parseInt( zIndex, 10 );
		}
	};

	// Elements whose content may hold a <div>. Anything else (an atomic Heading, Paragraph,
	// Button or Image is the element itself) gets the pointer as its next sibling instead.
	var pointerHosts = 'div, section, article, aside, header, footer, main, nav, figure, li, form';

	var placePointer = function( $scope, $pointer, columnId ) {
		// Decorative: the text or image only repeats what the element already says.
		$pointer.attr( { 'aria-hidden': 'true', 'data-pp-cursor-for': columnId } );
		if ( $scope.is( pointerHosts ) ) {
			$scope.append( $pointer );
		} else {
			$scope.after( $pointer );
		}
		$scope.data( 'ppCursorPointer', $pointer );
	};

	function cleanupCustomCursor( $scope, columnId ) {
		$("#style-" + columnId).remove();
		if ( $scope && $scope.length ) {
			$scope.find( '.pp-cursor-target-' + columnId ).off( '.ppCustomCursor' ).removeClass( 'pp-cursor-target-' + columnId );
			$scope.removeClass("pp-cursor-active");
			// Only this element's own pointer: a parent's pointer may sit beside it as a sibling.
			$scope.children( '.pp-cursor-pointer[data-pp-cursor-for="' + columnId + '"]' ).remove();
			if ( $scope.data( 'ppCursorPointer' ) ) {
				$scope.data( 'ppCursorPointer' ).remove();
				$scope.removeData( 'ppCursorPointer' );
			}
			$scope.off(".ppCustomCursor");
		}
		$(document).off("mousemove.ppCustomCursor-" + columnId);
	}

	var CustomCursorHandler = function ($scope, $) {
		var elementSettings      = getElementSettings( $scope ),
			custom_cursor_enable = elementSettings.pp_custom_cursor_enable,
			columnId             = getSafeId( $scope.data( 'id' ) ),
			cursorType           = elementSettings.pp_custom_cursor_type,
			cursorOptions        = $scope.data( 'cursorOptions' ) || {},
			// The settings have the icon in the editor, on atomic elements and in markup cached before
			// data-cursor-options existed. Elsewhere the frontend settings no longer carry it.
			cursorIcon           = elementSettings.pp_custom_cursor_icon || {},
			cursorIconUrl        = getSafeUrl( cursorIcon.url || cursorOptions.url ),
			cursorText           = elementSettings.pp_custom_cursor_text || '',
			cursorTarget         = elementSettings.pp_custom_cursor_target,
			leftOffset           = ( '' !== elementSettings.pp_custom_cursor_left_offset && undefined !== elementSettings.pp_custom_cursor_left_offset ) ? parseInt( elementSettings.pp_custom_cursor_left_offset.size, 10 ) || 0 : 0,
			topOffset            = ( '' !== elementSettings.pp_custom_cursor_top_offset && undefined !== elementSettings.pp_custom_cursor_top_offset ) ? parseInt( elementSettings.pp_custom_cursor_top_offset.size, 10 ) || 0 : 0;

		if ( ! columnId ) {
			return;
		}

		cleanupCustomCursor( $scope, columnId );

		if ( 'yes' === custom_cursor_enable ) {
			var isAtomic  = $scope.hasClass( 'pp-custom-cursor' ) && ! $scope.hasClass( 'elementor-element-' + columnId );
			var selector  = isAtomic ? ".pp-custom-cursor-" + columnId : ".elementor-element-" + columnId,
				$selector = isAtomic ? $scope : $(".elementor-element-" + columnId);

			if ( ! $selector.length ) {
				$selector = $scope;
			}

			// The classic control saves 'css-selector'; the atomic adapter sends 'selector'.
			if ( ( 'css-selector' === cursorTarget || 'selector' === cursorTarget ) && elementSettings.pp_custom_cursor_css_selector ) {
				try {
					$selector = $scope.find( elementSettings.pp_custom_cursor_css_selector );
				} catch ( e ) {
					// Invalid selector typed in the control: no target rather than a broken page.
					return;
				}
				// Matches inside this element only. The image cursor rule targets this class, so the
				// typed selector never reaches the stylesheet or elements elsewhere on the page.
				selector = '.pp-cursor-target-' + columnId;
				$selector.addClass( 'pp-cursor-target-' + columnId );
			}

			$selector.off('.ppCustomCursor');

			if ( 'image' === cursorType ) {

				if ( ! cursorIconUrl ) {
					return;
				}

				// Set as text, never parsed as HTML.
				$( '<style>', { type: 'text/css', id: 'style-' + columnId } )
					.text( selector + ', ' + selector + ' * { cursor: url(' + cssUrl( cursorIconUrl ) + ') ' + leftOffset + ' ' + topOffset + ', auto !important; }' )
					.appendTo( 'head' );

			} else if ( 'follow-image' === cursorType ) {

				if ( window.matchMedia && window.matchMedia( '(hover: none) and (pointer: coarse)' ).matches ) {
					return;
				}
				if ( ! cursorIconUrl ) {
					return;
				}

				var $imagePointer = $( '<img>', { src: cursorIconUrl, alt: '', 'class': 'pp-cursor-pointer' } );
				stylePointer( $imagePointer, null, elementSettings.pp_custom_cursor_z_index );
				placePointer( $scope, $imagePointer, columnId );

				$selector.on('mouseenter.ppCustomCursor', function() {
					$( '.pp-custom-cursor, .pp-cursor-pointer' ).removeClass( 'pp-cursor-active' );
					$scope.add( $scope.data( 'ppCursorPointer' ) ).addClass( 'pp-cursor-active' );

					$(document).off('mousemove.ppCustomCursor-' + columnId).on('mousemove.ppCustomCursor-' + columnId, function(e){
						$imagePointer.offset({
							left: e.pageX + leftOffset,
							top: e.pageY + topOffset
						});
					});
				}).on('mouseleave.ppCustomCursor', function() {
					$scope.add( $scope.data( 'ppCursorPointer' ) ).removeClass( 'pp-cursor-active' );
					$(document).off('mousemove.ppCustomCursor-' + columnId);
				});

			} else if ( 'follow-text' === cursorType ) {

				if ( window.matchMedia && window.matchMedia( '(hover: none) and (pointer: coarse)' ).matches ) {
					return;
				}
				var $textPointer = $( '<div>', { 'class': 'pp-cursor-pointer pp-cursor-pointer-text', text: plainText( cursorText ) } );
				stylePointer( $textPointer, elementSettings.pp_custom_cursor_text_style, elementSettings.pp_custom_cursor_z_index );
				placePointer( $scope, $textPointer, columnId );

				$selector.on('mouseenter.ppCustomCursor', function() {
					$( '.pp-custom-cursor, .pp-cursor-pointer' ).removeClass( 'pp-cursor-active' );
					$scope.add( $scope.data( 'ppCursorPointer' ) ).addClass( 'pp-cursor-active' );

					var cursor = $textPointer,
						width  = cursor.outerWidth(),
						height = cursor.outerHeight();

					$(document).off('mousemove.ppCustomCursor-' + columnId).on('mousemove.ppCustomCursor-' + columnId, function(e){
						cursor.offset({
							left: e.pageX + leftOffset - (width/2),
							top: e.pageY + topOffset - (height/2)
						});
					});
				}).on('mouseleave.ppCustomCursor', function() {
					$scope.add( $scope.data( 'ppCursorPointer' ) ).removeClass( 'pp-cursor-active' );
					$(document).off('mousemove.ppCustomCursor-' + columnId);
				});
			}
		}
	};

	function unwrapAtomicCursorProp( prop, fallback ) {
		return window.PPAtomicBridge ? window.PPAtomicBridge.unwrapProp( prop, fallback ) : fallback;
	}

	function resolveAtomicCursorTarget( $wrapper ) {
		return window.PPAtomicBridge ? window.PPAtomicBridge.resolveVisibleTarget( $wrapper, '.pp-cursor-pointer' ) : $wrapper;
	}

	// Shared formatting lives in PPAtomicBridge (pp-atomic-bridge.js), mirrored by Atomic_Bridge in PHP.
	function formatAtomicSize( val, defaultUnit ) {
		return window.PPAtomicBridge ? window.PPAtomicBridge.formatSize( val, defaultUnit ) : '';
	}

	function formatAtomicSides( val, keys ) {
		return window.PPAtomicBridge ? window.PPAtomicBridge.formatFourSides( val, keys ) : '';
	}

	function atomicCursorCss( prop, fallback ) {
		var v = unwrapAtomicCursorProp( prop, fallback );
		return window.PPAtomicBridge ? window.PPAtomicBridge.sanitizeCss( v ).trim() : '';
	}

	// Mirrors the pointer styles built in extensions/custom-cursor/atomic-adapter.php.
	function buildAtomicCursorStyles( attrs ) {
		var rules = {};

		var color = atomicCursorCss( attrs.pp_custom_cursor_text_color, '' );
		if ( color ) {
			rules[ 'color' ] = color;
		}
		var bg = atomicCursorCss( attrs.pp_custom_cursor_text_bg_color, '' );
		if ( bg ) {
			rules[ 'background-color' ] = bg;
		}
		var fontFamily = atomicCursorCss( attrs.pp_custom_cursor_text_font_family, '' );
		if ( fontFamily ) {
			if ( window.parent && window.parent.elementor && window.parent.elementor.helpers && 'function' === typeof window.parent.elementor.helpers.enqueueFont ) {
				window.parent.elementor.helpers.enqueueFont( fontFamily, 'preview' );
			}
			var safeFont = ( fontFamily.indexOf( ' ' ) !== -1 && fontFamily.indexOf( ',' ) === -1 ) ? '"' + fontFamily + '"' : fontFamily;
			rules[ 'font-family' ] = safeFont;
		}
		var fontSize = formatAtomicSize( attrs.pp_custom_cursor_text_font_size, 'px' );
		if ( fontSize ) {
			rules[ 'font-size' ] = fontSize;
		}
		var fontWeight = atomicCursorCss( attrs.pp_custom_cursor_text_font_weight, '' );
		if ( fontWeight ) {
			rules[ 'font-weight' ] = fontWeight;
		}
		var lineHeight = formatAtomicSize( attrs.pp_custom_cursor_text_line_height, 'em' );
		if ( lineHeight ) {
			rules[ 'line-height' ] = lineHeight;
		}
		var letterSpacing = formatAtomicSize( attrs.pp_custom_cursor_text_letter_spacing, 'px' );
		if ( letterSpacing ) {
			rules[ 'letter-spacing' ] = letterSpacing;
		}
		var textTransform = atomicCursorCss( attrs.pp_custom_cursor_text_text_transform, '' );
		if ( textTransform && 'none' !== textTransform ) {
			rules[ 'text-transform' ] = textTransform;
		}
		var borderStyle = atomicCursorCss( attrs.pp_custom_cursor_text_border_style, 'none' );
		if ( borderStyle && 'none' !== borderStyle ) {
			rules[ 'border-style' ] = borderStyle;
			var borderWidth = formatAtomicSides( attrs.pp_custom_cursor_text_border_width, [ 'block-start', 'inline-end', 'block-end', 'inline-start' ] );
			if ( borderWidth ) {
				rules[ 'border-width' ] = borderWidth;
			}
			var borderColor = atomicCursorCss( attrs.pp_custom_cursor_text_border_color, '' );
			if ( borderColor ) {
				rules[ 'border-color' ] = borderColor;
			}
		}
		var radius = formatAtomicSides( attrs.pp_custom_cursor_text_border_radius, [ 'start-start', 'start-end', 'end-end', 'end-start' ] );
		if ( radius ) {
			rules[ 'border-radius' ] = radius;
		}
		var padding = formatAtomicSides( attrs.pp_custom_cursor_text_padding, [ 'block-start', 'inline-end', 'block-end', 'inline-start' ] );
		if ( padding ) {
			rules[ 'padding' ] = padding;
		}

		return rules;
	}

	function resolveAtomicIconUrl( attrs, onResolve ) {
		var iconVal = unwrapAtomicCursorProp( attrs.pp_custom_cursor_icon, null );
		var fallbackUrl = unwrapAtomicCursorProp( attrs.pp_custom_cursor_icon_url, '' );

		if ( iconVal && 'object' === typeof iconVal ) {
			var src = unwrapAtomicCursorProp( iconVal.src, null ) || iconVal;
			if ( src && 'object' === typeof src ) {
				var directUrl = unwrapAtomicCursorProp( src.url, '' );
				if ( directUrl ) {
					onResolve( directUrl );
					return;
				}
				var attId = unwrapAtomicCursorProp( src.id, null );
				if ( attId ) {
					var wpMedia = ( window.wp && window.wp.media ) ? window.wp.media : ( ( window.parent && window.parent.wp && window.parent.wp.media ) ? window.parent.wp.media : null );
					if ( wpMedia && 'function' === typeof wpMedia.attachment ) {
						var att = wpMedia.attachment( attId );
						var cachedUrl = att.get( 'url' );
						if ( cachedUrl ) {
							onResolve( cachedUrl );
							return;
						}
						att.fetch().then( function () {
							onResolve( att.get( 'url' ) || fallbackUrl || '' );
						} );
						return;
					}
				}
			}
		}

		onResolve( fallbackUrl || '' );
	}

	var initAtomicCustomCursors = function( $root ) {
		( $root || $( document ) ).find( '[data-pp-custom-cursor-atomic]' ).each( function() {
			var $marker = $( this ),
				id      = getSafeId( $marker.attr( 'data-pp-custom-cursor-atomic' ) ),
				raw     = $marker.attr( 'data-settings' );

			if ( ! id || ! raw ) {
				return;
			}

			var parsed = null;
			try {
				parsed = JSON.parse( raw );
			} catch ( e ) {
				return;
			}

			var $wrapper = window.PPAtomicBridge ? window.PPAtomicBridge.findMarkerTarget( $marker, id ) : $marker.prev();
			var $target  = resolveAtomicCursorTarget( $wrapper );
			if ( ! $target.length || $target.data( 'ppCustomCursorAtomicInit' ) ) {
				return;
			}

			$target.data( 'ppCustomCursorAtomicInit', true );
			$target.addClass( 'pp-custom-cursor pp-custom-cursor-' + id );
			if ( ! $target.data( 'id' ) ) {
				$target.data( 'id', id );
			}
			$target.data( 'ppAtomicCursorSettings', parsed );
			CustomCursorHandler( $target, $ );
		} );
	};

	function syncAtomicCustomCursorEditorElement( id ) {
		id = getSafeId( id );
		if ( ! id ) {
			return;
		}

		var container = window.PPAtomicBridge ? window.PPAtomicBridge.getEditorContainer( id ) : null;
		if ( ! container ) {
			return;
		}

		var attrs    = container.settings.attributes;
		var enabled  = unwrapAtomicCursorProp( attrs.pp_custom_cursor_enable, false );
		var $wrapper = $( '[data-id="' + id + '"], [data-interaction-id="' + id + '"], .elementor-element-' + id ).first();
		// Atomic elements only: classic elements are handled by CustomCursorHandler().
		// Atomic Div Block and Flexbox also carry `.e-con`, so test for atomic markers instead
		// (the editor wraps atomic widgets in a `display: contents` div marked [data-atomic]).
		if ( ! $wrapper.length || ! $wrapper.is( '[data-atomic], [data-e-type], .e-atomic-element' ) ) {
			return;
		}
		var $target = resolveAtomicCursorTarget( $wrapper );

		if ( true !== enabled && 'yes' !== enabled ) {
			cleanupCustomCursor( $target, id );
			$target.removeClass( 'pp-custom-cursor pp-custom-cursor-' + id );
			$target.removeData( 'ppAtomicCursorSettings' );
			return;
		}

		var targetVal  = unwrapAtomicCursorProp( attrs.pp_custom_cursor_target, 'container' );
		var leftOffset = unwrapAtomicCursorProp( attrs.pp_custom_cursor_left_offset, {} );
		var topOffset  = unwrapAtomicCursorProp( attrs.pp_custom_cursor_top_offset, {} );

		var zIndex     = unwrapAtomicCursorProp( attrs.pp_custom_cursor_z_index, '' );
		var textStyle  = buildAtomicCursorStyles( attrs );

		resolveAtomicIconUrl( attrs, function ( iconUrl ) {
			var parsed = {
				pp_custom_cursor_enable: 'yes',
				pp_custom_cursor_target: ( 'css-selector' === targetVal ) ? 'selector' : 'container',
				pp_custom_cursor_css_selector: unwrapAtomicCursorProp( attrs.pp_custom_cursor_css_selector, '' ),
				pp_custom_cursor_type: unwrapAtomicCursorProp( attrs.pp_custom_cursor_type, 'image' ),
				pp_custom_cursor_icon: { url: iconUrl },
				pp_custom_cursor_text: unwrapAtomicCursorProp( attrs.pp_custom_cursor_text, '' ),
				pp_custom_cursor_left_offset: { size: ( leftOffset && undefined !== leftOffset.size ) ? parseInt( leftOffset.size, 10 ) || 0 : 0 },
				pp_custom_cursor_top_offset: { size: ( topOffset && undefined !== topOffset.size ) ? parseInt( topOffset.size, 10 ) || 0 : 0 },
				pp_custom_cursor_text_style: textStyle,
				pp_custom_cursor_z_index: zIndex
			};

			$target.addClass( 'pp-custom-cursor pp-custom-cursor-' + id );
			if ( ! $target.data( 'id' ) ) {
				$target.data( 'id', id );
			}
			$target.data( 'ppAtomicCursorSettings', parsed );
			CustomCursorHandler( $target, $ );
		} );
	}

    $(window).on('elementor/frontend/init', function () {
        if ( elementorFrontend.isEditMode() ) {
			isEditMode = true;
		}

        elementorFrontend.hooks.addAction('frontend/element_ready/global', function( $scope ) {
			CustomCursorHandler( $scope, $ );
			initAtomicCustomCursors( $scope.parent() );
			if ( elementorFrontend.isEditMode() ) {
				var elId = $scope.data( 'id' );
				if ( elId ) {
					syncAtomicCustomCursorEditorElement( elId );
				}
			}
		});
		initAtomicCustomCursors( $( document ) );

		if ( elementorFrontend.isEditMode() && window.PPAtomicBridge ) {
			window.PPAtomicBridge.bindEditorSync( syncAtomicCustomCursorEditorElement );
		}
    });

}(jQuery));
