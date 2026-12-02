(function ($) {
	$( window ).on( 'elementor/frontend/init', () => {
		/*
		 * The carousel core (Swiper options, reduced motion, autoplay pauses, slide
		 * visibility and the position announcement) lives in PPCarouselBase,
		 * frontend-carousel-base.js. This handler adds the slide labels and the equal
		 * height boxes some of these widgets offer.
		 */
		class PpCarouselWidget extends window.PPCarouselBase {
			/*
			 * Widgets that name their slides say which one is showing: the Content
			 * Ticker prints data-image-label from the item title and renders the first
			 * slide's status with that label already appended — without this the label
			 * would disappear on the first move.
			 */
			getSlideLabel() {
				return this.elements.$swiperContainer
					.find( '.swiper-slide-active' )
					.attr( 'data-image-label' ) || '';
			}

			hasEqualHeight() {
				const elementSettings = this.getElementSettings();

				return 'yes' === elementSettings.equal_height_boxes || 'yes' === elementSettings.equal_height;
			}

			afterSliderInit() {
				if ( this.hasEqualHeight() ) {
					this.setEqualHeight();
				}

				// The ticker prints ids on its slides that loop clones would duplicate.
				if ( 'pp-content-ticker' === this.getWidgetType() ) {
					this.cleanLoopClones();

					// Swiper rebuilds the clones when a breakpoint changes the loop.
					this.swiper.on( 'breakpoint', () => this.cleanLoopClones() );
				}
			}

			/**
			 * Swiper's loop clones copy each slide whole, ids included, so every ticker
			 * title and meta id appeared twice on the page. The clones' title links also
			 * pointed aria-describedby at the original's meta, so that goes too.
			 *
			 * @since x.x.x
			 */
			cleanLoopClones() {
				const $clones = this.elements.$swiperContainer.find( '.swiper-slide-duplicate' );

				$clones.find( '[id]' ).removeAttr( 'id' );
				$clones.find( '[aria-describedby]' ).removeAttr( 'aria-describedby' );
			}

			onCarouselSlideChange() {
				if ( this.hasEqualHeight() ) {
					this.setEqualHeight();
				}
			}

			setEqualHeight() {
				const swiperOptions = this.getSwiperOptions(),
					effect          = swiperOptions.effect,
					activeSlide     = this.elements.$swiperContainer.find( '.swiper-slide-visible' );

				let maxHeight = -1;

				activeSlide.each( function() {
					let containerHeight = $(this).outerHeight();

					if ( maxHeight < containerHeight ) {
						maxHeight = containerHeight;
					}
				});

				activeSlide.each( function() {
					if ( 'coverflow' === effect ) {
						$(this).css({ height: maxHeight } );
					} else {
						$(this).animate({ height: maxHeight }, { duration: 200, easing: 'linear' });
					}
				});
			}
		}

		const widgets = {
			'content-ticker':       '',
			'info-box-carousel':    '',
			'logo-carousel':        '',
			'team-member-carousel': '',
		}

		$.each( widgets, function( widget, skin ) {
			if ( 'object' ===  typeof skin ) {
				$.each( skin, function( index, wSkin ) {
					elementorFrontend.elementsHandler.attachHandler( 'pp-' + widget, PpCarouselWidget, wSkin );
				});
			} else {
				elementorFrontend.elementsHandler.attachHandler( 'pp-' + widget, PpCarouselWidget );
			}
		});
	} );
})(jQuery);
