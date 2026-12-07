(function ($) {
	$( window ).on( 'elementor/frontend/init', () => {
		class TestimonialsWidget extends elementorModules.frontend.handlers.Base {
			/**
			 * The element id, but only when it is a plain identifier, for use in
			 * selector strings. getID() comes from the attacker-controlled data-id on
			 * forged markup; a value such as "<img src=x onerror=…>" concatenated into
			 * a Swiper navigation selector is parsed as HTML by Dom7 and runs on page
			 * load. A real Elementor id always matches, so real widgets are unaffected.
			 *
			 * @since x.x.x
			 */
			getSelectorSafeID() {
				const id = this.getID();

				return /^[\w-]+$/.test( id ) ? id : '';
			}

			getDefaultSettings() {
				return {
					selectors: {
						testimonials: '.pp-testimonials',
						testimonialsWrap: '.pp-testimonials-wrap',
						swiperSlide: '.pp-testimonial-slide',
						status: '.pp-testimonials-status',
					},
					slidesPerView: {
						widescreen: 3,
						desktop: 3,
						laptop: 3,
						tablet_extra: 3,
						tablet: 2,
						mobile_extra: 2,
						mobile: 1
					}
				};
			}

			getDefaultElements() {
				const selectors = this.getSettings( 'selectors' );
				return {
					$testimonials: this.$element.find( selectors.testimonials ),
					$testimonialsWrap: this.$element.find( selectors.testimonialsWrap ),
					$swiperSlide: this.$element.find( selectors.swiperSlide ),
					$status: this.$element.find( selectors.status ),
				};
			}

			getI18n() {
				return ( 'undefined' !== typeof ppTestimonialsScript && ppTestimonialsScript.i18n )
					? ppTestimonialsScript.i18n
					: {};
			}

			prefersReducedMotion() {
				return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
			}

			/**
			 * Autoplay and slide animation are decorative, so an explicit system-level
			 * request for reduced motion is always honoured — there is no author opt-out.
			 */
			isMotionReduced() {
				return this.prefersReducedMotion();
			}

			/**
			 * An event namespace unique to this widget instance, so onDestroy() can
			 * unbind exactly what this handler bound and nothing else.
			 */
			getNamespace() {
				if ( ! this.ppNamespace ) {
					this.ppNamespace = '.ppTestimonials' + this.getID();
				}

				return this.ppNamespace;
			}

			getSlidesCount() {
				return this.elements.$swiperSlide.length;
			}

			getDeviceSlidesPerView(device) {
				const slidesPerViewKey = 'slides_per_view' + ('desktop' === device ? '' : '_' + device);
				return Math.min(this.getSlidesCount(), +this.getSliderSettings(slidesPerViewKey) || this.getSettings('slidesPerView')[device]);
			}

			getDeviceSlidesToScroll(device) {
				const slidesToScrollKey = 'slides_to_scroll' + ('desktop' === device ? '' : '_' + device);
				return Math.min(this.getSlidesCount(), +this.getSliderSettings(slidesToScrollKey) || 1);
			}

			getCenterPadding(device) {
				// The slider settings carry center_padding as a CSS string ("0px", "30px").
				// Swiper needs a number here: a string makes it concatenate instead of add,
				// which turns snapGrid/translate into NaN and leaves every slide at opacity 1.
				const padding = elementorFrontend.utils.controls.getResponsiveControlValue(this.getSliderSettings(), 'center_padding', 'size', device);
				return parseFloat( padding ) || 0;
			}

			getSpaceBetween(device) {
				const key = 'space_between' + ('desktop' === device ? '' : '_' + device);
				const val = this.getSliderSettings(key);
				return ( undefined === val || '' === val ) ? 0 : parseInt( val, 10 ) || 0;
			}

			getSliderSettings(prop) {
				const sliderSettings = ( undefined !== this.elements.$testimonialsWrap.data('slider-settings') ) ? this.elements.$testimonialsWrap.data('slider-settings') : '';

				if ( 'undefined' !== typeof prop && 'undefined' !== sliderSettings[prop] ) {
					return sliderSettings[prop];
				}

				return sliderSettings;
			}

			getSwiperOptions() {
				const sliderSettings = this.getSliderSettings();

				const swiperOptions = {
					slidesPerView:              this.getDeviceSlidesPerView('desktop'),
					slidesPerGroup:             this.getDeviceSlidesToScroll('desktop'),
					spaceBetween:               this.getSpaceBetween('desktop'),
					speed:                      sliderSettings.speed,
					loop:                       !!sliderSettings.loop,
					direction:                  sliderSettings.vertical ? 'vertical' : 'horizontal',
					grabCursor:                 true,
					watchSlidesProgress:        true,
					handleElementorBreakpoints: true,
				};

				if ( sliderSettings.center_mode ) {
					swiperOptions.centeredSlides = true;
					const padding = this.getCenterPadding('desktop');
					if ( padding ) {
						swiperOptions.slidesOffsetBefore = padding;
						swiperOptions.slidesOffsetAfter  = padding;
					}
				}

				if ( sliderSettings.arrows ) {
					swiperOptions.navigation = {
						prevEl: '.pp-arrow-prev-' + this.getSelectorSafeID(),
						nextEl: '.pp-arrow-next-' + this.getSelectorSafeID(),
					};
				}

				if ( sliderSettings.dots ) {
					swiperOptions.pagination = {
						el: '.pp-testimonials-pagination-' + this.getSelectorSafeID(),
						type: 'bullets',
						clickable: true,
					};
				}

				/*
				 * Swiper 8 runs its a11y module by default, so the arrows and bullets are
				 * already named and operable, but from Swiper's English defaults, which
				 * read "1 / 3" for a slide. Passing the localised strings is what this
				 * opt-in is for.
				 *
				 * The keyboard module rides along: it listens on the document, so
				 * enabling it everywhere would let an arrow key pressed anywhere on the
				 * page move every slider currently on screen.
				 */
				if ( 'yes' === sliderSettings.a11y ) {
					const i18n = this.getI18n();

					swiperOptions.a11y = {
						enabled:                    true,
						prevSlideMessage:           i18n.prevSlide  || 'Previous slide',
						nextSlideMessage:           i18n.nextSlide  || 'Next slide',
						firstSlideMessage:          i18n.firstSlide || 'This is the first slide',
						lastSlideMessage:           i18n.lastSlide  || 'This is the last slide',
						paginationBulletMessage:    i18n.paginationBullet || 'Go to slide {{index}}',
						slideLabelMessage:          i18n.slideLabel || 'Slide {{index}} of {{slidesLength}}',
						slideRole:                  'group',
						itemRoleDescriptionMessage: i18n.slideRoleDescription || 'slide',
					};

					swiperOptions.keyboard = {
						enabled:        true,
						onlyInViewport: true,
					};
				}

				const breakpointsSettings = {},
					breakpoints = elementorFrontend.config.responsive.activeBreakpoints;

				Object.keys(breakpoints).forEach((breakpointName) => {
					const bpValue = breakpoints[breakpointName].value;
					breakpointsSettings[bpValue] = {
						slidesPerView: this.getDeviceSlidesPerView(breakpointName),
						slidesPerGroup: this.getDeviceSlidesToScroll(breakpointName),
						spaceBetween: this.getSpaceBetween(breakpointName),
					};

					if ( sliderSettings.center_mode ) {
						const bpPadding = this.getCenterPadding(breakpointName);
						if ( bpPadding ) {
							breakpointsSettings[bpValue].slidesOffsetBefore = bpPadding;
							breakpointsSettings[bpValue].slidesOffsetAfter  = bpPadding;
						}
					}
				});

				swiperOptions.breakpoints = breakpointsSettings;

				if ( ! this.isEdit && sliderSettings.autoplay && ! this.isMotionReduced() ) {
					swiperOptions.autoplay = {
						delay: sliderSettings.autoplay_speed || 3000,
						disableOnInteraction: !! sliderSettings.pause_on_interaction,
					};
				}

				return swiperOptions;
			}

			bindEvents() {
				if ( 'carousel' === this.elements.$testimonials.data( 'layout' ) ) {
					this.initSlider().then( () => {
						this.bindA11y();

						this.applyVerticalHeight();

						this.ppWidgetUpdate();

						this.widgetResize();
					} );
				}
			}

			onDestroy() {
				const ns = this.getNamespace();

				$( document ).off( ns );
				this.$element.off( ns );
				this.elements.$testimonials.off( ns );

				if ( this.markNavigated && this.elements.$testimonialsWrap[0] ) {
					this.elements.$testimonialsWrap[0].removeEventListener( 'pointerdown', this.markNavigated, true );
					this.elements.$testimonialsWrap[0].removeEventListener( 'keydown', this.markNavigated, true );
					this.markNavigated = null;
				}

				if ( this.resizeObserver ) {
					this.resizeObserver.disconnect();
					this.resizeObserver = null;
				}

				if ( this.verticalResizeFrame ) {
					cancelAnimationFrame( this.verticalResizeFrame );
					this.verticalResizeFrame = null;
				}

				if ( this.swiper ) {
					this.swiper.destroy( true, true );
					this.swiper = null;
				}

				if ( super.onDestroy ) {
					super.onDestroy();
				}
			}

			async initSlider() {
				const Swiper = elementorFrontend.utils.swiper;
				this.swiper = await new Swiper( this.elements.$testimonials, this.getSwiperOptions() );
			}

			/**
			 * Everything the slider needs once Swiper is up: tab order, announcements
			 * and the ways the visitor can stop the autoplay.
			 */
			bindA11y() {
				const sliderSettings = this.getSliderSettings();

				this.syncSlideVisibility();

				// Autoplay must not speak. A position announcement answers the user
				// having navigated; on a timer it just interrupts whatever they are
				// reading, every few seconds, for as long as the page is open.
				this.userNavigated = false;

				/*
				 * Swiper emits navigationNext/navigationPrev only after slideNext() has
				 * run, by which time slideChange has already come and gone, so a flag set
				 * from those events is always one move behind, so the first press of an
				 * arrow announces nothing at all. Marking the intent on the way down, in
				 * the capture phase, gets there before Swiper's own handler.
				 */
				const controls = '.pp-slider-arrow, .swiper-pagination-bullet';

				const markNavigated = ( e ) => {
					const onControl = e.target.closest && e.target.closest( controls );

					if ( 'keydown' === e.type ) {
						// Swiper's keyboard module moves the slider from the arrow keys
						// wherever focus sits inside the widget, not only on a control.
						const isNavKey = [ 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown' ].indexOf( e.key ) > -1;

						if ( ! isNavKey && ! ( onControl && ( 'Enter' === e.key || ' ' === e.key || 'Spacebar' === e.key ) ) ) {
							return;
						}
					} else if ( ! onControl ) {
						return;
					}

					this.userNavigated = true;

					// Pause on Interaction: the first deliberate move ends the autoplay for good.
					if ( sliderSettings.pause_on_interaction ) {
						this.autoplayHalted = true;
						this.stopAutoplay();
					}
				};

				const wrap = this.elements.$testimonialsWrap[0];

				if ( wrap ) {
					wrap.addEventListener( 'pointerdown', markNavigated, true );
					wrap.addEventListener( 'keydown', markNavigated, true );

					// Capture-phase listeners carry no jQuery namespace, so onDestroy() needs the reference.
					this.markNavigated = markNavigated;
				}

				// A swipe is deliberate too, and touchEnd lands before the transition.
				this.swiper.on( 'touchEnd', () => {
					this.userNavigated = true;

					if ( sliderSettings.pause_on_interaction ) {
						this.autoplayHalted = true;
					}
				} );

				this.swiper.on( 'slideChange', () => {
					this.announceSlidePosition();
				} );

				// Swiper settles which slides are on screen only once the movement is over.
				this.swiper.on( 'slideChangeTransitionEnd resize breakpoint', () => {
					this.syncSlideVisibility();
				} );

				/*
				 * Swiper points the arrows' aria-controls at the slides wrapper, which is
				 * correct and stays as it is; the status region is what describes the
				 * result of pressing them.
				 */
				const statusId = this.elements.$status.attr( 'id' );

				if ( statusId ) {
					this.$element.find( '.pp-slider-arrow' ).attr( 'aria-describedby', statusId );
				}

				/*
				 * params.autoplay.enabled, not the widget setting: it is true only where
				 * the autoplay actually started: never in the editor, and never once
				 * reduced motion has held it back. Swiper's autoplay.start() carries no
				 * such guard of its own, so a resume bound on a slider that is not
				 * autoplaying would set one running.
				 */
				if ( ! this.swiper.autoplay || ! this.swiper.params.autoplay || ! this.swiper.params.autoplay.enabled ) {
					return;
				}

				if ( sliderSettings.pause_on_hover ) {
					this.togglePauseOnHover( true );
				}

				// focusin/focusout is the keyboard equivalent of the hover pause, so it is
				// bound whenever the autoplay runs and not only where the author asked to
				// pause on hover.
				this.togglePauseOnFocus( true );
			}

			/**
			 * Slides that are off screen, and Swiper's loop clones that repeat every
			 * testimonial twice more, have to leave the accessibility tree and the tab
			 * order together. inert is what actually takes the links inside out of the
			 * tab order; aria-hidden on its own leaves focus landing on content nobody
			 * can see.
			 */
			syncSlideVisibility() {
				const $slides = this.elements.$testimonials.find( '.swiper-slide' );

				// Should Swiper ever leave no slide marked visible, hiding every slide
				// would be far worse than hiding none.
				const hasVisibilityClass = $slides.filter( '.swiper-slide-visible' ).length > 0;

				$slides.each( function () {
					// A slide is never itself a control, so it should hold no tabindex at all.
					this.removeAttribute( 'tabindex' );

					if ( ! hasVisibilityClass || this.classList.contains( 'swiper-slide-visible' ) ) {
						this.removeAttribute( 'aria-hidden' );
						this.removeAttribute( 'inert' );
					} else {
						this.setAttribute( 'aria-hidden', 'true' );
						this.setAttribute( 'inert', '' );
					}
				} );
			}

			/**
			 * Announces the slide position, but only where the user asked for the move.
			 */
			announceSlidePosition() {
				if ( ! this.userNavigated || ! this.elements.$status.length ) {
					return;
				}

				this.userNavigated = false;

				const statusFormat = this.getI18n().slideStatus || 'Showing Slide %1$s of %2$s';

				this.elements.$status.text(
					statusFormat
						.replace( '%1$s', this.swiper.realIndex + 1 )
						.replace( '%2$s', this.getSlidesCount() )
				);
			}

			startAutoplay() {
				// Leaving the widget must not undo Pause on Interaction.
				if ( this.autoplayHalted ) {
					return;
				}

				if ( this.swiper && this.swiper.autoplay && ! this.swiper.autoplay.running ) {
					this.swiper.autoplay.start();
				}
			}

			stopAutoplay() {
				if ( this.swiper && this.swiper.autoplay && this.swiper.autoplay.running ) {
					this.swiper.autoplay.stop();
				}
			}

			togglePauseOnHover( toggleOn ) {
				if ( toggleOn ) {
					this.$element.on( 'mouseenter' + this.getNamespace(), () => this.stopAutoplay() );
					this.$element.on( 'mouseleave' + this.getNamespace(), () => this.startAutoplay() );
				} else {
					this.$element.off( 'mouseenter' + this.getNamespace() + ' mouseleave' + this.getNamespace() );
				}
			}

			togglePauseOnFocus( toggleOn ) {
				if ( toggleOn ) {
					this.$element.on( 'focusin' + this.getNamespace(), () => this.stopAutoplay() );
					this.$element.on( 'focusout' + this.getNamespace(), () => this.startAutoplay() );
				} else {
					this.$element.off( 'focusin' + this.getNamespace() + ' focusout' + this.getNamespace() );
				}
			}

			/*
			 * A vertical slider has no intrinsic height, so the container is sized to
			 * the tallest slide. The clear-then-measure-then-set sequence is one
			 * forced reflow per slide if the writes are interleaved with the reads,
			 * and Swiper fires 'resize' on every frame of a window drag - hence the
			 * single rAF, which both batches the writes and coalesces bursts of
			 * events into one measurement.
			 */
			applyVerticalHeight() {
				if ( ! this.swiper || 'vertical' !== this.swiper.params.direction ) {
					return;
				}

				const $container = this.elements.$testimonials;
				const $slides    = this.elements.$swiperSlide;

				const recalc = () => {
					if ( this.verticalResizeFrame ) {
						cancelAnimationFrame( this.verticalResizeFrame );
					}

					this.verticalResizeFrame = requestAnimationFrame( () => {
						this.verticalResizeFrame = null;

						if ( ! this.swiper ) {
							return;
						}

						// Reset, then read every slide in one pass before writing again.
						$container.css( 'height', '' );
						$slides.css( 'height', '' );

						let maxHeight = 0;
						$slides.each( function () {
							const h = $( this ).outerHeight();
							if ( h > maxHeight ) {
								maxHeight = h;
							}
						} );

						if ( ! maxHeight ) {
							return;
						}

						const spv = parseFloat( this.swiper.params.slidesPerView ) || 1;
						const spb = parseFloat( this.swiper.params.spaceBetween ) || 0;
						const totalHeight = ( maxHeight * spv ) + ( spb * Math.max( 0, spv - 1 ) );

						$container.css( 'height', totalHeight + 'px' );
						this.swiper.update();
					} );
				};

				$container.imagesLoaded( recalc );

				this.swiper.on( 'resize', recalc );
				this.swiper.on( 'breakpoint', recalc );
			}

			widgetResize() {
				const testimonialsWrap = this.elements.$testimonialsWrap;

				if ( ! elementorFrontend.isEditMode || 'undefined' === typeof ResizeObserver || ! testimonialsWrap[0] ) {
					return;
				}

				// Held on the instance so onDestroy() can disconnect it; a local const
				// left one live observer per editor re-render, each poking a dead Swiper.
				this.resizeObserver = new ResizeObserver( () => {
					if ( this.swiper ) {
						this.swiper.update();
					}
				} );

				this.resizeObserver.observe( testimonialsWrap[0] );
			}

			/*
			 * A slider inside a tab, toggle, accordion or popup measures zero while it
			 * is hidden, so re-measure when the container that holds it opens. These are
			 * document-level and namespaced so onDestroy() takes them back down - without
			 * that, every editor re-render left another four handlers calling update()
			 * on a destroyed Swiper.
			 */
			ppWidgetUpdate() {
				const triggers = [
					'ppe-tabs-switched',
					'ppe-toggle-switched',
					'ppe-accordion-switched',
					'ppe-popup-opened',
				];

				const ns = this.getNamespace();

				triggers.forEach( ( trigger ) => {
					$( document ).on( trigger + ns, ( e, wrap ) => {
						if ( 'ppe-popup-opened' === trigger ) {
							wrap = $( '.pp-modal-popup-' + wrap );
						}

						if ( this.swiper && wrap.find( '.pp-testimonials' ).length > 0 ) {
							setTimeout( () => {
								if ( this.swiper ) {
									this.swiper.update();
								}
							}, 100 );
						}
					} );
				} );
			}
		}

		elementorFrontend.elementsHandler.attachHandler( 'pp-testimonials', TestimonialsWidget );
	} );
})(jQuery);
