( function ( window, $ ) {
	'use strict';

	var syncCallbacks = [];
	var syncBound     = false;

	window.PPAtomicBridge = window.PPAtomicBridge || {
		unwrapProp: function ( prop, fallback ) {
			if ( null === prop || undefined === prop ) {
				return fallback;
			}
			if ( 'object' === typeof prop && 'value' in prop ) {
				return ( null !== prop.value && undefined !== prop.value ) ? prop.value : fallback;
			}
			return prop;
		},

		unwrapDeep: function ( prop, fallback ) {
			var self = this;
			if ( null === prop || undefined === prop ) {
				return fallback;
			}
			if ( Array.isArray( prop ) ) {
				return prop.map( function ( item ) {
					return self.unwrapDeep( item, null );
				} );
			}
			if ( 'object' === typeof prop && 'value' in prop ) {
				return ( null !== prop.value && undefined !== prop.value ) ? self.unwrapDeep( prop.value, fallback ) : fallback;
			}
			if ( 'object' === typeof prop ) {
				var out = {};
				Object.keys( prop ).forEach( function ( key ) {
					out[ key ] = self.unwrapDeep( prop[ key ], null );
				} );
				return out;
			}
			return prop;
		},

		/**
		 * Strip anything but the characters a CSS colour, length or shadow needs.
		 * Mirrors Atomic_Bridge::sanitize_css().
		 *
		 * @since x.x.x
		 */
		sanitizeCss: function ( val ) {
			return String( null === val || undefined === val ? '' : val ).replace( /[^#a-zA-Z0-9(),.\s%-]/g, '' );
		},

		/**
		 * CSS length units a Size prop may print. Mirrors Atomic_Bridge::SIZE_UNITS.
		 *
		 * @since x.x.x
		 */
		sizeUnits: [ 'px', '%', 'em', 'rem', 'vw', 'vh', 'deg', 's', 'ms', 'fr', 'ch', 'ex' ],

		/**
		 * Format a Size prop ({ size, unit }) as a CSS length, or '' when empty.
		 * Mirrors Atomic_Bridge::format_size().
		 *
		 * @since x.x.x
		 */
		formatSize: function ( val, defaultUnit ) {
			var v = this.unwrapDeep( val, null );
			if ( ! v || 'object' !== typeof v || null === v.size || undefined === v.size || '' === v.size ) {
				return '';
			}
			if ( 'auto' === v.unit ) {
				return 'auto';
			}
			if ( 'custom' === v.unit ) {
				// Allow calc() operators, but never a comment opener/closer that would swallow later rules.
				return String( v.size ).replace( /[^#a-zA-Z0-9(),.\s%+*\/-]/g, '' ).replace( /\/\*|\*\//g, '' ).trim();
			}
			var num = parseFloat( v.size );
			if ( isNaN( num ) ) {
				return '';
			}
			var unit = ( v.unit && -1 !== this.sizeUnits.indexOf( v.unit ) ) ? v.unit : ( defaultUnit || 'px' );
			return num + unit;
		},

		/**
		 * Format a four-sided prop (Dimensions, Border_Width, Border_Radius) as CSS
		 * shorthand in the given key order, or '' when no side is set.
		 * Mirrors Atomic_Bridge::format_four_sides().
		 *
		 * @since x.x.x
		 */
		formatFourSides: function ( val, keys, defaultVal ) {
			var self = this;
			var v    = this.unwrapDeep( val, null );
			if ( ! v || 'object' !== typeof v ) {
				return '';
			}
			if ( undefined !== v.size ) {
				return this.formatSize( v, 'px' );
			}
			var hasAny = false;
			var parts  = keys.map( function ( key ) {
				var formatted = self.formatSize( v[ key ], 'px' );
				if ( formatted ) {
					hasAny = true;
				}
				return formatted || defaultVal || '0px';
			} );
			return hasAny ? parts.join( ' ' ) : '';
		},

		/**
		 * Format a Box_Shadow prop (array of shadows, or a legacy string) as CSS.
		 * Mirrors Atomic_Bridge::format_box_shadow().
		 *
		 * @since x.x.x
		 */
		formatBoxShadow: function ( val ) {
			var self = this;
			var v    = this.unwrapDeep( val, null );
			if ( ! v ) {
				return '';
			}
			if ( 'string' === typeof v ) {
				return this.sanitizeCss( v ).trim();
			}
			if ( ! Array.isArray( v ) ) {
				return '';
			}
			return v.filter( function ( item ) {
				return item && 'object' === typeof item;
			} ).map( function ( item ) {
				return ( 'inset' === item.position ? 'inset ' : '' ) +
					( self.formatSize( item.hOffset, 'px' ) || '0px' ) + ' ' +
					( self.formatSize( item.vOffset, 'px' ) || '0px' ) + ' ' +
					( self.formatSize( item.blur, 'px' ) || '10px' ) + ' ' +
					( self.formatSize( item.spread, 'px' ) || '0px' ) + ' ' +
					self.sanitizeCss( item.color || 'rgba(0, 0, 0, 1)' );
			} ).join( ', ' );
		},

		/**
		 * Find the element a server-rendered marker belongs to.
		 *
		 * Markers are printed right after their element (elementor/frontend/after_render),
		 * after any other extensions' markers. In a Loop every item repeats the same element
		 * ID, so a page-wide lookup always hits the first item; the nearest preceding
		 * sibling is the marker's own element. Falls back to the page-wide lookup.
		 *
		 * @since x.x.x
		 *
		 * @param {jQuery} $marker       Marker element.
		 * @param {string} id            Element ID.
		 * @param {string} interactionId Element interaction ID, if it differs.
		 * @return {jQuery}
		 */
		findMarkerTarget: function ( $marker, id, interactionId ) {
			var selector = '[data-id="' + id + '"], [data-interaction-id="' + ( interactionId || id ) + '"], .elementor-element-' + id;
			var $own     = $marker.prevAll( selector ).first();

			return $own.length ? $own : $( selector ).first();
		},

		resolveVisibleTarget: function ( $el, ignoreSelector ) {
			if ( ! $el || ! $el.length || ! window.getComputedStyle ) {
				return $el;
			}
			var node  = $el[0];
			var style = window.getComputedStyle( node );
			var rect  = node.getBoundingClientRect ? node.getBoundingClientRect() : null;
			if ( 'contents' !== style.display && ( ! rect || rect.width > 0 || rect.height > 0 ) ) {
				return $el;
			}
			var $visible = $el.find( '*' ).filter( function () {
				var $child = $( this );
				if ( ignoreSelector && ( $child.is( ignoreSelector ) || $child.closest( ignoreSelector ).length ) ) {
					return false;
				}
				var cs = window.getComputedStyle( this );
				var cr = this.getBoundingClientRect ? this.getBoundingClientRect() : null;
				return 'contents' !== cs.display && 'none' !== cs.display && cr && ( cr.width > 0 || cr.height > 0 );
			} ).first();
			return $visible.length ? $visible : $el;
		},

		getEditorContainer: function ( id ) {
			if (
				! id ||
				! window.parent ||
				! window.parent.elementor ||
				'function' !== typeof window.parent.elementor.getContainer ||
				'function' !== typeof window.parent.elementor.getPreviewView ||
				! window.parent.elementor.getPreviewView()
			) {
				return null;
			}
			try {
				var container = window.parent.elementor.getContainer( id );
				return ( container && container.settings && container.settings.attributes ) ? container : null;
			} catch ( e ) {
				return null;
			}
		},

		bindEditorSync: function ( syncFn, rootSelector ) {
			var syncInitial = function () {
				$( rootSelector || '[data-e-type], .e-atomic-element' ).each( function () {
					var elId = $( this ).data( 'id' ) || $( this ).attr( 'data-interaction-id' );
					if ( elId ) {
						syncFn( elId );
					}
				} );
			};

			if ( window.parent && window.parent.elementor && window.parent.elementor.getPreviewView && window.parent.elementor.getPreviewView() ) {
				syncInitial();
			} else if ( window.parent && window.parent.elementor && 'function' === typeof window.parent.elementor.once ) {
				window.parent.elementor.once( 'preview:loaded', syncInitial );
			} else {
				setTimeout( syncInitial, 150 );
			}

			if ( syncCallbacks.indexOf( syncFn ) === -1 ) {
				syncCallbacks.push( syncFn );
			}

			if ( syncBound || ! window.parent || ! window.parent.elementorV2 || ! window.parent.elementorV2.editorV1Adapters ) {
				return;
			}
			var adapters = window.parent.elementorV2.editorV1Adapters;
			if ( 'function' === typeof adapters.__privateListenTo && 'function' === typeof adapters.commandEndEvent ) {
				syncBound = true;
				adapters.__privateListenTo(
					[
						adapters.commandEndEvent( 'document/elements/set-settings' ),
						adapters.commandEndEvent( 'document/elements/create' )
					],
					function ( event ) {
						var id = event && event.args && event.args.container && event.args.container.id;
						if ( id ) {
							setTimeout( function () {
								for ( var i = 0; i < syncCallbacks.length; i++ ) {
									syncCallbacks[ i ]( id );
								}
							}, 50 );
						}
					}
				);
			}
		}
	};
}( window, jQuery ) );
