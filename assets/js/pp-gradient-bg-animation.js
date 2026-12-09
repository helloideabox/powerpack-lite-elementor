( function ( $ ) {
	"use strict";

	var AnimatedGradientBg = function ( $scope, $ ) {

		if ( ! $scope.hasClass( 'pp-animated-gradient-bg-yes' ) ) {
			return;
		}

		var color          = $scope.data( 'color' ),
			angle          = $scope.data( 'angle' ),
			gradientColor  = 'linear-gradient( ' + angle + ',' + color + ' )';

		$scope.css( 'background-image', gradientColor );

		if ( elementorFrontend.isEditMode() ) {
			var bg_overlay       = $scope.find( '.elementor-element-overlay ~ .elementor-background-overlay' ),
				animated_bg_wrap = $scope.find( '.pp-animated-gradient-bg' );

			if ( bg_overlay.next( '.pp-animated-gradient-bg' ).length == 0 ) {
				bg_overlay.after( animated_bg_wrap );
			}
		}

	};

	var resolveVisibleTarget = function( $el ) {
		return window.PPAtomicBridge ? window.PPAtomicBridge.resolveVisibleTarget( $el ) : $el;
	};

	var unwrapAtomicGradProp = function( prop, fallback ) {
		return window.PPAtomicBridge ? window.PPAtomicBridge.unwrapProp( prop, fallback ) : fallback;
	};

	var initAtomicAnimatedGradient = function( $root ) {
		( $root || $( document ) ).find( '[data-pp-animated-gradient-atomic]' ).each( function() {
			var $marker = $( this ),
				id      = $marker.attr( 'data-pp-animated-gradient-atomic' ),
				angle   = $marker.attr( 'data-angle' ) || '-45deg',
				color   = $marker.attr( 'data-color' ),
				speed   = $marker.attr( 'data-speed' ) || '';

			if ( ! id || ! color ) {
				return;
			}

			var $target = window.PPAtomicBridge ? window.PPAtomicBridge.findMarkerTarget( $marker, id ) : $marker.prev();
			$target = resolveVisibleTarget( $target );
			if ( $target.length ) {
				$target.addClass( 'pp-animated-gradient-bg-yes' );
				$target.css( 'background-image', 'linear-gradient( ' + angle + ',' + color + ' )' );
				if ( speed ) {
					$target.css( 'animation-duration', speed );
				}
			}
		} );
	};

	var syncAtomicAnimatedGradientEditorElement = function( id ) {
		var container = window.PPAtomicBridge ? window.PPAtomicBridge.getEditorContainer( id ) : null;
		if ( ! container ) {
			return;
		}

		var attrs    = container.settings.attributes;
		var enabled  = unwrapAtomicGradProp( attrs.pp_animated_gradient_bg_enable, false );
		var $wrapper = $( '[data-id="' + id + '"], [data-interaction-id="' + id + '"], .elementor-element-' + id ).first();
		// Atomic elements only: classic sections/containers are handled by AnimatedGradientBg().
		// Atomic Div Block and Flexbox also carry `.e-con`, so test for atomic markers instead
		// (the editor wraps atomic widgets in a `display: contents` div marked [data-atomic]).
		if ( ! $wrapper.length || ! $wrapper.is( '[data-atomic], [data-e-type], .e-atomic-element' ) ) {
			return;
		}
		var $target = resolveVisibleTarget( $wrapper );

		if ( true !== enabled && 'yes' !== enabled ) {
			$target.removeClass( 'pp-animated-gradient-bg-yes' );
			$target.css( 'background-image', '' );
			$target.css( 'animation-duration', '' );
			return;
		}

		var angleVal = unwrapAtomicGradProp( attrs.pp_animated_gradient_bg_angle, null );
		var deg      = -45;
		if ( 'number' === typeof angleVal && ! isNaN( angleVal ) ) {
			deg = angleVal;
		} else if ( 'string' === typeof angleVal && '' !== angleVal && ! isNaN( parseFloat( angleVal ) ) ) {
			deg = parseFloat( angleVal );
		} else if ( angleVal && 'object' === typeof angleVal && undefined !== angleVal.size && '' !== angleVal.size ) {
			deg = parseFloat( angleVal.size );
		}
		var colors   = [];
		var list     = unwrapAtomicGradProp( attrs.pp_animated_gradient_bg_color_list, null );

		if ( Array.isArray( list ) ) {
			for ( var i = 0; i < list.length; i++ ) {
				var item = unwrapAtomicGradProp( list[ i ], null );
				if ( item && 'object' === typeof item && item.value ) {
					var c = unwrapAtomicGradProp( item.value, '' );
					if ( c ) {
						colors.push( String( c ).trim() );
					}
				}
			}
		}

		if ( ! colors.length ) {
			var c1 = unwrapAtomicGradProp( attrs.pp_animated_gradient_bg_color_1, '#F6AD1F' ) || '#F6AD1F';
			var c2 = unwrapAtomicGradProp( attrs.pp_animated_gradient_bg_color_2, '#F7496A' ) || '#F7496A';
			var c3 = unwrapAtomicGradProp( attrs.pp_animated_gradient_bg_color_3, '#565AD8' ) || '#565AD8';
			colors = [ c1, c2, c3 ];
		}

		var speedVal = unwrapAtomicGradProp( attrs.pp_animated_gradient_bg_speed, null );
		var speedNum = ( 'number' === typeof speedVal || 'string' === typeof speedVal ) ? parseFloat( speedVal ) : 15;
		$target.addClass( 'pp-animated-gradient-bg-yes' );
		$target.css( 'background-image', 'linear-gradient( ' + deg + 'deg,' + colors.join( ',' ) + ' )' );
		$target.css( 'animation-duration', ( ! isNaN( speedNum ) && speedNum > 0 ) ? ( speedNum + 's' ) : '' );
	};

	$( window ).on( 'elementor/frontend/init', function () {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function( $scope ) {
			AnimatedGradientBg( $scope, $ );
			initAtomicAnimatedGradient( $scope.parent() );
			if ( elementorFrontend.isEditMode() ) {
				var elId = $scope.data( 'id' );
				if ( elId ) {
					syncAtomicAnimatedGradientEditorElement( elId );
				}
			}
		} );
		initAtomicAnimatedGradient( $( document ) );

		if ( elementorFrontend.isEditMode() && window.PPAtomicBridge ) {
			window.PPAtomicBridge.bindEditorSync( syncAtomicAnimatedGradientEditorElement );
		}
	} );

}( jQuery ) );
