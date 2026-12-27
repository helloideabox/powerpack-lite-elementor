(function ($) {
	$( window ).on( 'elementor/frontend/init', () => {
		/*
		 * The carousel layout is PPCarouselBase (frontend-carousel-base.js): Swiper options,
		 * reduced motion, autoplay pauses, slide visibility and the position announcement.
		 * This handler adds the grid's filters, search, pagination and masonry, and the
		 * coupon codes.
		 */
		class PostsWidget extends window.PPCarouselBase {
			getDefaultSettings() {
				const settings = super.getDefaultSettings();

				settings.selectors = Object.assign( {}, settings.selectors, {
					postsContainer: '.pp-posts-container',
					posts: '.pp-posts',
					couponsContainer: '.pp-coupons',
					couponsGrid: '.pp-coupons-grid-wrapper',
					coupon: '.pp-coupon',
					filters: '.pp-post-filters',
					filtersDropdown: '.pp-post-filters-dropdown',
				} );

				return settings;
			}

			getDefaultElements() {
				const selectors = this.getSettings( 'selectors' );

				return Object.assign( super.getDefaultElements(), {
					$postsContainer: this.$element.find( selectors.postsContainer ),
					$posts: this.$element.find( selectors.posts ),
					$couponsContainer: this.$element.find( selectors.couponsContainer ),
					$couponsGrid: this.$element.find( selectors.couponsGrid ),
					$coupon: this.$element.find( selectors.coupon ),
					$filters: this.$element.find( selectors.filters ),
					$filtersDropdown: this.$element.find( selectors.filtersDropdown ),
				} );
			}

			getSwiperOptions() {
				const swiperOptions = super.getSwiperOptions();

				// Cards differ in height, so the slider follows the active one.
				swiperOptions.autoHeight = true;

				// The travel is removed under reduced motion too, not only the autoplay.
				if ( this.isMotionReduced() ) {
					swiperOptions.speed = 0;
				}

				return swiperOptions;
			}

			// The dots always carry the id-scoped class, editor included.
			getNavigationSelectors() {
				const selectors = super.getNavigationSelectors();

				selectors.paginationEl = '.swiper-pagination-' + this.getSelectorSafeID();

				return selectors;
			}

			// The status sits after the dots and arrows, outside the Swiper container.
			getStatusElement() {
				return this.$element.find( '.pp-post-carousel-status, .pp-coupons-carousel-status' ).first();
			}

			// Posts and coupons are named, so the announcement says which one is showing.
			getSlideLabel() {
				const $title = this.elements.$swiperContainer
					.find( '.swiper-slide-active' )
					.find( '.pp-post-title, .pp-coupon-title' )
					.first();

				return $title.length ? $title.text().trim() : '';
			}

			// The Posts skins send Pause on Hover in the slider settings; Coupons has the control frontend_available.
			shouldPauseOnHover() {
				return this.isOn( this.getSliderSettings( 'pause_on_hover' ) ) || super.shouldPauseOnHover();
			}

			/*
			 * Also called from onElementChange() when the columns or the layout change in the
			 * editor, after which the slides have been re-rendered, so the old Swiper (and its
			 * loop clones) is removed before the slides are read again.
			 */
			async initSlider() {
				this.destroySlider();

				const selectors = this.getSettings( 'selectors' );

				this.elements.$swiperContainer = this.$element.find( selectors.swiperContainer );

				if ( ! this.elements.$swiperContainer.length ) {
					return;
				}

				this.elements.$swiperSlide = this.elements.$swiperContainer.find( selectors.swiperSlide );

				await super.initSlider();
			}

			afterSliderInit() {
				if ( 'yes' === this.$element.find( '.pp-posts' ).data( 'equal-height' ) ) {
					this.setEqualHeight();
				}

				this.cleanLoopClones();

				// Swiper rebuilds the clones when a breakpoint changes the loop.
				this.swiper.on( 'breakpoint', () => this.cleanLoopClones() );
			}

			/**
			 * Swiper's loop clones copy each slide whole, ids included, so every title id
			 * appeared twice. The clones' articles keep aria-labelledby, which still names
			 * them by the original title.
			 *
			 * @since x.x.x
			 */
			cleanLoopClones() {
				this.elements.$swiperContainer.find( '.swiper-slide-duplicate [id]' ).removeAttr( 'id' );
			}

			/**
			 * Name the posts tabpanel by the filter tab now selected.
			 *
			 * @since x.x.x
			 */
			labelPanelBy( tab ) {
				if ( tab && tab.id && 'tabpanel' === this.elements.$postsContainer.attr( 'role' ) ) {
					this.elements.$postsContainer.attr( 'aria-labelledby', tab.id );
				}
			}

			getLayout() {
				let layout = ( undefined !== this.elements.$posts.data('layout') ) ? this.elements.$posts.data('layout') : 'grid';

				if ( 'pp-coupons' === this.getWidgetType() ) {
					layout = this.getElementSettings('layout');
				}

				return layout;
			}

			getDeviceSlidesPerView(device) {
				const slidesPerViewKey = 'slides_per_view' + ('desktop' === device ? '' : '_' + device);
				let spv = +this.getSliderSettings(slidesPerViewKey);

				if ( this.isEdit ) {
					const colKey = 'columns' + ('desktop' === device ? '' : '_' + device);
					const skin = ( typeof this.getSkin === 'function' ) ? this.getSkin() : '';
					const colSetting = this.getElementSettings(colKey) || ( skin ? this.getElementSettings( skin + '_' + colKey ) : null ) || ( 'desktop' === device ? this.getElementSettings('columns') : null );
					if ( colSetting ) {
						spv = +colSetting;
					}
				}

				if ( ! spv ) {
					if ( 'widescreen' === device || 'laptop' === device || 'tablet_extra' === device ) {
						return this.getDeviceSlidesPerView('desktop');
					}
					if ( 'mobile_extra' === device ) {
						return this.getDeviceSlidesPerView('tablet');
					}
				}

				const slidesCount = this.getSlidesCount();
				const targetSPV = spv || this.getSettings('slidesPerView')[device];
				return slidesCount ? Math.min(slidesCount, targetSPV) : targetSPV;
			}

			getSlidesPerView(device) {
				if ('slide' === this.getEffect()) {
					return this.getDeviceSlidesPerView(device);
				}
				return 1;
			}

			getDeviceSlidesToScroll(device) {
				const slidesToScrollKey = 'slides_to_scroll' + ('desktop' === device ? '' : '_' + device);
				return Math.min(this.getSlidesCount(), +this.getSliderSettings(slidesToScrollKey) || 1);
			}

			bindEvents() {
				const search = this.$element.find( '.pp-post-filters-container' ).data( 'search-form' );

				if ( 'carousel' !== this.getLayout() ) {
					if ( 'masonry' === this.getLayout() ) {
						this.initMasonryLayout();
					}

					if (
						this.elements.$posts.hasClass( 'pp-posts-skin-checkerboard' ) &&
						this.elements.$posts.hasClass( 'pp-posts-height-auto' ) &&
						this.$element.hasClass( 'pp-equal-height-yes' ) ) {
						this.setEqualHeightCheckerboard();
					}

					this.setPostsCount(1);

					this.initFilters();

					if ( 'show' === search ) {
						this.getSearchForm();
					}

					this.initLoadMore();

					this.initNumberedPagination();

					this.initInfiniteScroll();
				}

				if ( 'carousel' === this.getLayout() ) {
					this.initSlider();
				}

				if ( 'pp-coupons' === this.getWidgetType() ) {
					this.onCouponClick();
				}
			}

			initMasonryLayout() {
				if ( ! this.elements.$posts || ! this.elements.$posts.length ) {
					return;
				}

				const self = this;

				this.masonry = new PPMasonry( {
					container: this.elements.$posts[0],
					itemSelector: '.pp-grid-item-wrap',
				} );

				this.masonry.observeResize();

				// Measure once images are loaded, then keep it in sync as (lazy) images resolve.
				this.$element.imagesLoaded( function () {
					self.masonry.setReady();
					self.masonry.layout();
				} );

				this.elements.$posts.find('img').on('load', function () {
					self.masonry.layoutIfReady();
				} );
			}

			onElementChange( propertyName ) {
				const layout = this.getLayout();

				if ( 'masonry' === layout ) {
					if ( this.masonry ) {
						setTimeout( () => this.masonry.layout() );
					}
				} else if ( 'carousel' === layout ) {
					if ( propertyName && ( propertyName.indexOf('columns') !== -1 || 'layout' === propertyName ) ) {
						const selectors = this.getSettings( 'selectors' );
						if ( this.$element.find( selectors.swiperContainer ).length ) {
							this.initSlider();
						}
						return;
					}

					if ( this.swiper ) {
						// Keep the Swiper gap in sync with the (live) Column Spacing var while editing,
						// since the slide gap is Swiper's spaceBetween rather than CSS padding.
						const container = ( this.elements.$posts && this.elements.$posts.length )
							? this.elements.$posts[0]
							: ( ( this.elements.$couponsContainer && this.elements.$couponsContainer.length )
								? this.elements.$couponsContainer[0]
								: ( this.$element && this.$element.length ? this.$element[0] : null ) );

						if ( container ) {
							const gap = parseFloat( getComputedStyle( container ).getPropertyValue('--grid-column-gap') ) || 0;
							this.swiper.params.spaceBetween = gap;
							this.swiper.update();
						}
					}
				}
			}

			onDestroy() {
				if ( this.request ) {
					this.request.abort();
					this.request = null;
				}

				if ( this.masonry ) {
					this.masonry.destroy();
				}

				// Window handlers outlive the widget's markup, so remove them explicitly.
				if ( this.eventNamespace ) {
					$( window ).off( this.eventNamespace );
				}

				// Takes down the Swiper and the carousel's handlers.
				super.onDestroy();
			}

			initFilters() {
				const self = this;

				this.elements.$filters.find( '.pp-post-filter' ).off( 'click' ).on( 'click', function() {
					$(this).siblings().removeClass( 'pp-filter-current' ).attr( 'aria-selected', 'false' ).attr( 'tabindex', '-1' );
					$(this).addClass( 'pp-filter-current' ).attr( 'aria-selected', 'true' ).attr( 'tabindex', '0' );
					self.labelPanelBy( this );

					// The name only: leave out the count and its screen-reader text.
					const filterText = $(this).clone().children().remove().end().text().trim();

					if ( self.elements.$couponsContainer.length > 0 ) {
						// Announced together with the result count once the coupons have loaded.
						self.couponFilterName = filterText;
					} else {
						const filterStatusTemplate = ( typeof ppPostsScript !== 'undefined' && ppPostsScript.filter_status ) ? ppPostsScript.filter_status : 'Showing posts for %s';
						self.$element.find( '.pp-posts-status' ).text( filterStatusTemplate.replace( '%s', filterText ) );
					}

					if ( self.elements.$filtersDropdown.length > 0 ) {
						let currFilterUpdate = $(this).data( 'filter' ),
							currFilter = self.elements.$filtersDropdown.find('li[data-filter="' + currFilterUpdate + '"]');

						currFilter.siblings().removeClass( 'pp-filter-current' ).attr( 'aria-selected', 'false' ).attr( 'tabindex', '-1' );
						currFilter.addClass( 'pp-filter-current' ).attr( 'aria-selected', 'true' );
						self.setDropdownLabel( $(this) );
					}

					if ( self.elements.$couponsContainer.length > 0 ) {
						self.postsFilterAjax( self, $(this), 'coupon' );
					} else {
						self.postsFilterAjax( self, $(this), '' );
					}
				});

				// Tablist keyboard: arrows, Home and End move focus only; Enter or Space loads the filter,
				// so browsing the tabs doesn't fire a request per key press.
				this.elements.$filters.find( '.pp-post-filter' ).off( 'keydown' ).on( 'keydown', function(e) {
					if ( e.altKey || e.ctrlKey || e.metaKey ) {
						return;
					}

					const $items = self.elements.$filters.find( '.pp-post-filter' );
					const currentIndex = $items.index( this );
					const step = 'rtl' === window.getComputedStyle( this ).direction ? -1 : 1;
					const targets = {
						ArrowRight: currentIndex + step,
						ArrowDown: currentIndex + 1,
						ArrowLeft: currentIndex - step,
						ArrowUp: currentIndex - 1,
						Home: 0,
						End: $items.length - 1,
					};

					if ( e.key in targets ) {
						e.preventDefault();
						const $next = $items.eq( ( targets[ e.key ] + $items.length ) % $items.length );
						$items.attr( 'tabindex', '-1' );
						$next.attr( 'tabindex', '0' ).trigger( 'focus' );
					} else if ( 'Enter' === e.key || ' ' === e.key ) {
						e.preventDefault();

						if ( ! e.originalEvent || ! e.originalEvent.repeat ) {
							$(this).trigger( 'click' );
						}
					}
				});

				// Leaving the tablist puts the single tab stop back on the selected tab.
				this.elements.$filters.off( 'focusout.ppTabs' ).on( 'focusout.ppTabs', function(e) {
					if ( ! this.contains( e.relatedTarget ) ) {
						$(this).find( '.pp-post-filter' ).attr( 'tabindex', '-1' ).filter( '.pp-filter-current' ).attr( 'tabindex', '0' );
					}
				});

				// Post Filter Dropdown for Mobile device.
				const $ddButton = this.elements.$filtersDropdown.find( '.pp-post-filters-dropdown-button' );
				const $ddList = this.elements.$filtersDropdown.find( '.pp-post-filters-dropdown-list' );
				const focusCurrentOption = () => {
					const $current = $ddList.find( '.pp-filter-current' );
					( $current.length ? $current : $ddList.find( '[role="option"]' ) ).first().trigger( 'focus' );
				};
				const closeDropdown = ( returnFocus ) => {
					$ddList.hide();
					$ddButton.attr( 'aria-expanded', 'false' );

					if ( returnFocus ) {
						$ddButton.trigger( 'focus' );
					}
				};

				$ddButton.off( 'click keydown' ).on( 'click', function() {
					const open = ! $ddList.is( ':visible' );

					$ddList.toggle( open );
					$(this).attr( 'aria-expanded', open ? 'true' : 'false' );

					if ( open ) {
						focusCurrentOption();
					}
				}).on( 'keydown', function(e) {
					if ( 'Enter' === e.key || ' ' === e.key ) {
						e.preventDefault();
						$(this).trigger( 'click' );
					} else if ( 'ArrowDown' === e.key ) {
						e.preventDefault();

						if ( $ddList.is( ':visible' ) ) {
							focusCurrentOption();
						} else {
							$(this).trigger( 'click' );
						}
					}
				});

				$ddList.off( 'keydown' ).on( 'keydown', '[role="option"]', function(e) {
					const $options = $ddList.find( '[role="option"]' );
					const index = $options.index( this );
					const targets = {
						ArrowDown: Math.min( index + 1, $options.length - 1 ),
						ArrowUp: Math.max( index - 1, 0 ),
						Home: 0,
						End: $options.length - 1,
					};

					if ( e.key in targets ) {
						e.preventDefault();
						$options.eq( targets[ e.key ] ).trigger( 'focus' );
					} else if ( 'Enter' === e.key || ' ' === e.key ) {
						e.preventDefault();
						$(this).trigger( 'click' );
					} else if ( 'Escape' === e.key ) {
						e.preventDefault();
						closeDropdown( true );
					} else if ( 'Tab' === e.key ) {
						closeDropdown( false );
					}
				});

				this.elements.$filtersDropdown.find( '.pp-post-filters-dropdown-item' ).off( 'click' ).on( 'click', function() {
					$(this).siblings().removeClass( 'pp-filter-current' ).attr( 'aria-selected', 'false' );
					$(this).addClass( 'pp-filter-current' ).attr( 'aria-selected', 'true' );

					self.setDropdownLabel( $(this) );

					if ( self.elements.$couponsContainer.length > 0 ) {
						self.couponFilterName = $(this).clone().children().remove().end().text().trim();
					}

					// Return focus only when the choice came from the open list, not from a URL hash.
					closeDropdown( $ddList.length > 0 && $ddList[0].contains( document.activeElement ) );

					let currFilterUpdate = $(this).data( 'filter' ),
						currFilter = self.elements.$filters.find('li[data-filter="' + currFilterUpdate + '"]');

					currFilter.siblings().removeClass( 'pp-filter-current' ).attr( 'aria-selected', 'false' ).attr( 'tabindex', '-1' );
					currFilter.addClass( 'pp-filter-current' ).attr( 'aria-selected', 'true' ).attr( 'tabindex', '0' );

					if ( currFilter.length ) {
						self.labelPanelBy( currFilter[0] );
					}

					if ( self.elements.$couponsContainer.length > 0 ) {
						self.postsFilterAjax( self, $(this), 'coupon' );
					} else {
						self.postsFilterAjax( self, $(this), '' );
					}
				});

				if ( this.elements.$filters.length > 0 || this.elements.$filtersDropdown.length > 0 ) {
					// Trigger filter by hash parameter in URL.
					this.initFiltersOnHashChange(self);

					// Trigger filter on hash change in URL. Namespaced per instance so onDestroy() can remove it.
					$(window).off( 'hashchange' + this.getEventNamespace() ).on( 'hashchange' + this.getEventNamespace(), function() {
						this.initFiltersOnHashChange(self);
					}.bind(this) );
				}
			}

			initFiltersOnHashChange(self) {
				if ( '' !== location.hash ) {
					const filterValue = '.' + location.hash.split('#')[1].toLowerCase(),
						matchesHash = function() {
							return $(this).attr( 'data-filter' ) === filterValue;
						};

					self.elements.$filters.find( 'li[data-filter]' ).filter( matchesHash ).trigger( 'click' );

					if ( self.elements.$filtersDropdown.length > 0 ) {
						self.elements.$filtersDropdown.find( 'li[data-filter]' ).filter( matchesHash ).trigger( 'click' );
					}
				}
			}

			getSearchForm() {
				const searchInput = this.$element.find( '.pp-search-form-input' ),
					searchAction  = this.$element.find( '.pp-post-filters-container' ).data( 'search-action' ),
					self = this;

				searchInput.on({
					focus: function focus() {
						self.$element.find( '.pp-search-form' ).addClass('pp-search-form-focus');
					},
					blur: function blur() {
						self.$element.find( '.pp-search-form' ).removeClass('pp-search-form-focus');
					}
				});

				// Wait for a pause in typing, so instant search sends one request rather than one per key.
				const debounce = ( callback, threshold = 100 ) => {
					let timeout;

					return function debounced( ...args ) {
						clearTimeout( timeout );
						timeout = setTimeout( () => callback.apply( this, args ), threshold );
					};
				};

				if ( 'instant' === searchAction ) {
					searchInput.on( 'keyup', debounce( function () {
						self.postsSearchAjax( self );
					} ) );
				} else if ( 'button-click' === searchAction ) {
					this.$element.find( '.pp-search-form-submit' ).on( 'click', function() {
						self.postsSearchAjax( self );
					});
				}
			}

			initNumberedPagination() {
				const self = this;

				/*
				 * Delegated from this widget, not from <body>: a body handler per instance made every
				 * paginated widget on the page fetch a page whenever any one of them was clicked, and
				 * each editor re-render added another.
				 */
				this.$element.off( 'click.ppPagination' ).on( 'click.ppPagination', '.pp-posts-pagination-ajax .page-numbers', function(e) {
					const $posts_scope = $(this).closest( '.elementor-widget-pp-posts' ),
						$coupon_scope  = $(this).closest( '.elementor-widget-pp-coupons' );

					let $scope = ( $coupon_scope.length > 0 ) ? $coupon_scope : $posts_scope,
						container = $scope.find( '.pp-posts' ),
						pageID = container.data('page');

					if ( $coupon_scope.length > 0 ) {
						container = $coupon_scope.find( '.pp-coupons-grid-wrapper' ),
						pageID = container.data('page');
					}

					if ( 'main' === container.data( 'query-type' ) ) {
						return;
					}

					e.preventDefault();

					let pageNumber = 1,
						curr = parseInt( $scope.find( '.pp-posts-pagination .page-numbers.current' ).html() );

					if ( $(this).hasClass( 'next' ) ) {
						pageNumber = curr + 1;
					} else if ( $(this).hasClass( 'prev' ) ) {
						pageNumber = curr - 1;
					} else {
						pageNumber = $(this).html();
					}

					let $args = {
						'page_id':     pageID,
						'widget_id':   self.getID(),
						'filter':      $scope.find( '.pp-filter-current' ).data( 'filter' ),
						'taxonomy':    $scope.find( '.pp-filter-current' ).data( 'taxonomy' ),
						'page_number': pageNumber,
						'ajax_for':    ''
					};

					if ( $coupon_scope.length > 0 ) {
						$args.ajax_for = 'coupon';

						$args.scroll_top = $coupon_scope.find( '.pp-coupons-grid' ).offset().top - 30;

						$('html, body').animate({
							scrollTop: $args.scroll_top
						}, self.prefersReducedMotion() ? 0 : 'slow');

						$args.restore_focus = true;

					} else {
						$args.skin = $scope.find( '.pp-posts' ).data( 'skin' );

						$args.scroll_top = $scope.find( '.pp-posts-container' ).offset().top - 30;

						$('html, body').animate({
							scrollTop: $args.scroll_top
						}, self.prefersReducedMotion() ? 0 : 'slow');
					}

					self.callAjax( self, $args );
				} );
			}

			initLoadMore() {
				const self = this;
				this.loadStatus = true;

				// Load More is a link with role="button": Space activates it too.
				self.$element.off( 'keydown.ppLoadMore' ).on( 'keydown.ppLoadMore', '.pp-post-load-more[role="button"]', function(e) {
					if ( ' ' === e.key && ! e.altKey && ! e.ctrlKey && ! e.metaKey ) {
						e.preventDefault();

						if ( ! e.originalEvent || ! e.originalEvent.repeat ) {
							$(this).trigger( 'click' );
						}
					}
				} );

				self.$element.on( 'click', '.pp-post-load-more', function(e) {
					const $posts_scope = $(this).closest( '.elementor-widget-pp-posts' ),
						$coupon_scope  = $(this).closest( '.elementor-widget-pp-coupons' );

					e.preventDefault();

					let $scope = ( $coupon_scope.length > 0 ) ? $coupon_scope : $posts_scope,
						loader = $scope.find( '.pp-posts-loader' );

					// The editor previews the loader only; it never fetches the next page.
					if ( elementorFrontend.isEditMode() ) {
						loader.show();

						return false;
					}

					let pageCount = self.getPostsCount(),
						category  = $scope.find( '.pp-filter-current' ).data( 'filter' ),
						taxonomy  = $scope.find( '.pp-filter-current' ).data( 'taxonomy' ),
						pageID    = $scope.find( '.pp-posts' ).data('page');

					if ( $coupon_scope.length > 0 ) {
						pageID = $coupon_scope.find( '.pp-coupons-grid-wrapper' ).data('page');
					}

					let $args = {
						'page_id':     pageID,
						'widget_id':   self.getID(),
						'filter':      ( typeof category !== 'undefined' && category ) ? category : '',
						'taxonomy':    ( typeof taxonomy !== 'undefined' && taxonomy ) ? taxonomy : '',
						'page_number': ( pageCount + 1 ),
						'ajax_for':    ''
					};

					if ( $coupon_scope.length > 0 ) {
						$args.ajax_for = 'coupon';
						$args.restore_focus = true;
					} else {
						$args.skin = $scope.find( '.pp-posts' ).data( 'skin' );
					}

					self.total = $scope.find( '.pp-posts-pagination' ).data( 'total' );

					if ( true === self.loadStatus ) {
						if ( pageCount < self.total ) {
							loader.show();
							$(this).hide();
							self.loadStatus = false;
							self.callAjax( self, $args, true, pageCount );
						}
					}
				} );
			}

			initInfiniteScroll() {
				let self   = this,
					loader = this.$element.find( '.pp-posts-loader' );

				this.loadStatus = true;
				this.infiniteCount = 1;
				this.infiniteRetryAt = 0;

				if ( this.elements.$postsContainer.hasClass( 'pp-posts-infinite-scroll' ) || this.elements.$couponsContainer.hasClass( 'pp-coupons-infinite-scroll' ) ) {
					const isCoupons = this.elements.$couponsContainer.hasClass( 'pp-coupons-infinite-scroll' );
					const $container = this.$element;
					const $wrapper = isCoupons ? this.elements.$couponsGrid : this.elements.$posts;
					const itemSelector = isCoupons ? '.pp-coupon' : '.pp-post';
					const $window = $( window );
					let ticking = false;

					const checkScroll = () => {
						ticking = false;

						// Cheap checks first: nothing to measure while a page is loading or all pages are in.
						if ( true !== self.loadStatus || Date.now() < self.infiniteRetryAt ) {
							return;
						}

						self.total = $container.find( '.pp-posts-pagination' ).data( 'total' );

						if ( self.infiniteCount >= self.total ) {
							return;
						}

						const $lastItem = $wrapper.find( itemSelector ).last();

						if ( ! $lastItem.length ) {
							return;
						}

						// Load once the last item's top is within 80% of the viewport height.
						if ( ( $window.scrollTop() + ( $window.outerHeight() / 1.25 ) ) < $lastItem.offset().top ) {
							return;
						}

						const $args = {
							'page_id':     $wrapper.data('page'),
							'widget_id':   self.getID(),
							'filter':      $container.find( '.pp-filter-current' ).data( 'filter' ),
							'taxonomy':    $container.find( '.pp-filter-current' ).data( 'taxonomy' ),
							'page_number': $container.find( '.page-numbers.current' ).next( 'a' ).html(),
							'ajax_for':    ''
						};

						if ( isCoupons ) {
							$args.ajax_for = 'coupon';
						} else {
							$args.skin = $container.find( '.pp-posts' ).data( 'skin' );
						}

						loader.show();
						self.loadStatus = false;
						self.callAjax( self, $args, true );
					};

					/*
					 * At most one measurement per frame, namespaced per instance so onDestroy() can unbind
					 * it. Before, every scroll event re-queried the DOM and read layout, and the handler
					 * outlived the widget in the editor.
					 */
					$window.off( 'scroll' + this.getEventNamespace() ).on( 'scroll' + this.getEventNamespace(), () => {
						if ( elementorFrontend.isEditMode() ) {
							loader.show();
							return;
						}

						if ( ! ticking ) {
							ticking = true;
							window.requestAnimationFrame( checkScroll );
						}
					} );
				}
			}

			/**
			 * Event namespace unique to this handler instance, for handlers bound outside the widget.
			 *
			 * @since x.x.x
			 */
			getEventNamespace() {
				if ( ! this.eventNamespace ) {
					PostsWidget.instanceCount = ( PostsWidget.instanceCount || 0 ) + 1;
					this.eventNamespace = '.ppPosts' + PostsWidget.instanceCount;
				}

				return this.eventNamespace;
			}

			postsFilterAjax( self, $this, $coupon ) {
				let pageID = this.elements.$posts.data('page');

				if ( 'coupon' === $coupon ) {
					pageID = this.elements.$couponsGrid.data('page');
				}

				let $args = {
					'page_id':     pageID,
					'widget_id':   this.getID(),
					'filter':      $this.data( 'filter' ),
					'taxonomy':    $this.data( 'taxonomy' ),
					'page_number': 1,
					'ajax_for':    ''
				};

				if ( 'coupon' === $coupon ) {
					$args.ajax_for = 'coupon';
				} else {
					$args.skin = this.$element.find( '.pp-posts' ).data( 'skin' );
				}

				this.callAjax( self, $args );
			}

			postsSearchAjax($this) {
				let $args = {
					'page_id':     this.$element.find( '.pp-posts' ).data('page'),
					'widget_id':   this.$element.data( 'id' ),
					'search':      this.$element.find( '.pp-search-form-input' ).val(),
					'page_number': 1
				};

				this.callAjax( $this, $args );
			}

			/**
			 * Fetch posts or coupons and show them.
			 *
			 * A filter, search or page change replaces the grid, so it cancels whatever is still
			 * loading: a slower, older response must not overwrite the newer one.
			 */
			callAjax( self, $obj, $append, $count ) {
				const data = {
					action:      'pp_get_post',
					page_id:     $obj.page_id,
					widget_id:   $obj.widget_id,
					category:    $obj.filter,
					search:      $obj.search,
					taxonomy:    $obj.taxonomy,
					skin:        $obj.skin,
					page_number: $obj.page_number,
					ajax_for:    $obj.ajax_for,
					nonce:       ppPostsScript.posts_nonce,
				};
				const cacheKey = JSON.stringify( data );

				if ( this.request ) {
					this.request.abort();
					this.request = null;
				}

				if ( true !== $append ) {
					// Clears up after a cancelled Load More or infinite scroll request.
					this.resetAppendLoader();

					// No further pages while the grid is being replaced.
					this.loadStatus = false;
				} else {
					this.isAppending = true;
				}

				this.$element.find( '.pp-posts-error' ).remove();

				if ( this.responseCache && this.responseCache.has( cacheKey ) ) {
					this.hideGridLoader();
					this.renderResponse( this.responseCache.get( cacheKey ), $obj, $append, $count );
					return;
				}

				this.$element.find( '.pp-post-load-more' ).attr( 'aria-busy', 'true' );

				if ( true !== $append ) {
					this.showGridLoader( $obj );
				}

				const request = $.ajax( {
					url: ppPostsScript.ajax_url,
					data: data,
					dataType: 'json',
					type: 'POST',
				} );

				this.request = request;

				request.done( ( response ) => {
					if ( request !== this.request ) {
						return;
					}

					this.request = null;

					if ( ! response || ! response.success || ! response.data ) {
						this.onRequestFailed( $obj, $append );
						return;
					}

					this.cacheResponse( cacheKey, response.data );
					this.hideGridLoader();
					this.renderResponse( response.data, $obj, $append, $count );
				} ).fail( () => {
					// A cancelled request is no longer the current one, and is not an error.
					if ( request !== this.request ) {
						return;
					}

					this.request = null;
					this.onRequestFailed( $obj, $append );
				} );
			}

			/**
			 * Show the posts or coupons of a response.
			 *
			 * @since x.x.x
			 */
			renderResponse( data, $obj, $append, $count ) {
				const self = this;
				const isCoupon = 'coupon' === $obj.ajax_for;
				const $container = isCoupon ? this.elements.$couponsContainer : this.elements.$postsContainer;
				const sel = $container.find( isCoupon ? '.pp-coupons-grid-wrapper' : '.pp-posts' );
				const countBefore = sel.children( '.pp-coupon' ).length;

				// Replace any previous "nothing found" message with this response's, which is empty when posts were found.
				$container.find( '.pp-posts-empty' ).remove();

				if ( data.not_found ) {
					$( data.not_found ).insertBefore( sel );
				}

				if ( true === $append ) {
					sel.append( data.html );
					this.infiniteCount++;
				} else {
					sel.html( data.html );
					this.infiniteCount = 1;
				}

				$container.find( '.pp-posts-pagination-wrap' ).html( data.pagination );

				//	Complete the process 'loadStatus'
				this.loadStatus = true;
				if ( true === $append ) {
					this.resetAppendLoader();
				}

				this.setPostsCount( $obj.page_number );

				if ( ! isCoupon && 'masonry' === sel.data( 'layout' ) && this.masonry ) {
					// Place the new posts at once, so they do not appear in one spot and jump to another.
					if ( true !== $append ) {
						this.masonry.layout();
					}

					$container.imagesLoaded( function() {
						self.masonry.setReady();
						self.masonry.layout();
					} );
				}

				if ( true !== $append ) {
					this.animateItems( sel );
				}

				if ( $count + 1 === this.total ) {
					$container.find( '.pp-post-load-more' ).hide();
				}

				this.$element.find( '.pp-post-load-more' ).attr( 'aria-busy', 'false' );

				if ( isCoupon ) {
					this.afterCouponsLoaded( sel, $obj, $append, countBefore );
				} else {
					const postsLoadedText = ppPostsScript.posts_loaded || 'New posts loaded';
					const firstPostTitle  = sel.find( '.pp-post-title, .pp-coupon-title' ).first().text().trim();
					const statusMessage   = firstPostTitle ? postsLoadedText + ': ' + firstPostTitle : postsLoadedText;
					this.$element.find( '.pp-posts-status' ).text( statusMessage );
				}

				this.$element.trigger( 'posts.rendered', [ this.$element ] );

				this.$element.find( '.elementor-invisible' ).removeClass( 'elementor-invisible' );
			}

			/**
			 * The posts or coupons grid a request updates.
			 *
			 * @since x.x.x
			 */
			getGrid( $obj ) {
				return ( 'coupon' === $obj.ajax_for ? this.elements.$couponsGrid : this.elements.$posts ).first();
			}

			/**
			 * Dim the grid and show the spinner over the part of it that is on screen.
			 *
			 * @since x.x.x
			 */
			showGridLoader( $obj ) {
				const $grid = this.getGrid( $obj );

				this.hideGridLoader();

				if ( ! $grid.length ) {
					return;
				}

				const $loader = $( '<div class="pp-posts-loader-wrap"><div class="pp-loader"></div><div class="pp-loader-overlay"></div></div>' );

				$grid.addClass( 'pp-posts-loading' ).attr( 'aria-busy', 'true' ).append( $loader );

				// Pagination scrolls the page while it loads, so measure from where the scroll will end.
				const scrollTop  = undefined !== $obj.scroll_top ? $obj.scroll_top : $( window ).scrollTop();
				const gridTop    = $grid.offset().top;
				const gridHeight = $grid.outerHeight();
				const halfLoader = $loader.find( '.pp-loader' ).outerHeight() / 2;
				const start      = Math.max( 0, scrollTop - gridTop );
				const end        = Math.min( gridHeight, scrollTop + window.innerHeight - gridTop );
				const middle     = Math.min( Math.max( ( start + end ) / 2, halfLoader ), gridHeight - halfLoader );

				$loader.find( '.pp-loader' ).css( 'top', middle + 'px' );
			}

			/**
			 * Remove the grid's spinner and dimming.
			 *
			 * @since x.x.x
			 */
			hideGridLoader() {
				this.$element.find( '.pp-posts-loader-wrap' ).remove();
				this.$element.find( '.pp-posts-loading' ).removeClass( 'pp-posts-loading' ).removeAttr( 'aria-busy' );
			}

			/**
			 * Hide the Load More and infinite scroll spinner, and bring the button back.
			 *
			 * @since x.x.x
			 */
			resetAppendLoader() {
				// Otherwise the button may be hidden because every page is in.
				if ( this.isAppending ) {
					this.$element.find( '.pp-post-load-more' ).show();
				}

				this.isAppending = false;

				this.$element.find( '.pp-posts-loader' ).hide();
			}

			/**
			 * Fade the new posts in.
			 *
			 * @since x.x.x
			 */
			animateItems( $grid ) {
				if ( this.prefersReducedMotion() ) {
					return;
				}

				const $items = $grid.children().addClass( 'pp-posts-item-enter' );

				setTimeout( () => $items.removeClass( 'pp-posts-item-enter' ), 500 );
			}

			/**
			 * Keep a response, so going back to a filter or page is instant. Not in the editor,
			 * where the settings behind the response can change.
			 *
			 * @since x.x.x
			 */
			cacheResponse( key, data ) {
				if ( elementorFrontend.isEditMode() ) {
					return;
				}

				this.responseCache = this.responseCache || new Map();

				// Instant search can add an entry per word typed; drop the oldest ones.
				if ( this.responseCache.size >= 30 ) {
					this.responseCache.delete( this.responseCache.keys().next().value );
				}

				this.responseCache.set( key, data );
			}

			/**
			 * Clear the loading state after a failed request and say what happened.
			 *
			 * @since x.x.x
			 */
			onRequestFailed( $obj, $append ) {
				const $grid = this.getGrid( $obj );
				const text = ppPostsScript.load_error || 'Something went wrong while loading. Please refresh the page and try again.';
				const $message = $( '<div class="pp-posts-error" role="alert"></div>' ).text( text );

				this.hideGridLoader();

				if ( true === $append ) {
					this.resetAppendLoader();
					$message.insertAfter( $grid );
				} else {
					$message.insertBefore( $grid );
				}

				this.loadStatus = true;
				// Infinite scroll retries by itself, so leave a pause between attempts.
				this.infiniteRetryAt = Date.now() + 5000;
				this.$element.find( '.pp-post-load-more' ).attr( 'aria-busy', 'false' );
			}

			setEqualHeightCheckerboard() {
				const elementorBreakpoints = elementorFrontend.config.breakpoints;
				let maxHeight = 0,
					$height = 'auto';

				this.$element.find('.pp-post-wrap').each( function() {
					if ( $(this).find('.pp-post-content').outerHeight() > maxHeight ) {
						maxHeight = $(this).find('.pp-post-content').outerHeight();
					}
				});

				if ( $(window).width() >= elementorBreakpoints.md ) {
					$height = maxHeight;
				}

				this.$element.find('.pp-post-wrap').css('height',$height);
			}

			setPostsCount(count) {
				this.$element.find('.pp-post-load-more').attr('data-count', count);
			}

			getPostsCount() {
				return this.$element.find('.pp-post-load-more').data('count');
			}

			/**
			 * Write a message to a live region. Clearing it first makes a repeat of the same message speak again.
			 *
			 * @since x.x.x
			 */
			announce( $region, message ) {
				$region.text( '' );

				setTimeout( () => {
					$region.text( message );
				}, 100 );
			}

			/**
			 * Show the chosen filter on the dropdown button without replacing its icon.
			 *
			 * @since x.x.x
			 */
			setDropdownLabel( $source ) {
				const $button = this.elements.$filtersDropdown.find( '.pp-post-filters-dropdown-button' );
				const $label = $button.find( '.pp-post-filters-dropdown-label' );

				if ( $label.length ) {
					$label.text( $source.clone().children().remove().end().text().trim() );
				} else {
					$button.html( $source.html() );
				}
			}

			/**
			 * Announce the coupons a filter or page produced, and move focus to them when the control used is gone.
			 *
			 * @since x.x.x
			 */
			afterCouponsLoaded( $grid, args, append, countBefore ) {
				const i18n = ( typeof ppPostsScript !== 'undefined' ) ? ppPostsScript : {};
				const $coupons = $grid.children( '.pp-coupon' );
				let message = ( i18n.coupons_loaded || 'Coupons shown: %s' ).replace( '%s', $coupons.length );

				if ( this.couponFilterName ) {
					message = ( i18n.coupons_filter_status || 'Showing coupons for %s' ).replace( '%s', this.couponFilterName ) + '. ' + message;
					this.couponFilterName = '';
				}

				this.announce( this.$element.find( '.pp-posts-status' ), message );

				const currentTabId = this.elements.$filters.find( '.pp-filter-current' ).attr( 'id' );

				if ( currentTabId ) {
					this.elements.$couponsContainer.attr( 'aria-labelledby', currentTabId );
				}

				// Page numbers are replaced and Load More is hidden, so focus would fall to the page start.
				if ( ! args.restore_focus ) {
					return;
				}

				let $target = append ? $coupons.eq( countBefore ) : $coupons.first();

				if ( ! $target.length ) {
					$target = $grid;
				}

				$target.attr( 'tabindex', '-1' ).one( 'blur', function() {
					$(this).removeAttr( 'tabindex' );
				} );
				$target[0].focus();
			}

			/**
			 * Copy text to the clipboard without moving keyboard focus.
			 *
			 * @since x.x.x
			 */
			copyCouponText( code ) {
				if ( navigator.clipboard && window.isSecureContext ) {
					// The API can exist yet be refused (permissions policy, iframes), so fall back rather than fail.
					return navigator.clipboard.writeText( code ).catch( () => this.copyCouponTextFallback( code ) );
				}

				return this.copyCouponTextFallback( code );
			}

			/**
			 * Copy through a temporary field, then put focus back where it was.
			 *
			 * @since x.x.x
			 */
			copyCouponTextFallback( code ) {
				return new Promise( ( resolve, reject ) => {
					const active = document.activeElement;
					const field = document.createElement( 'textarea' );
					let copied = false;

					// Set as a property, never as HTML.
					field.value = code;
					field.setAttribute( 'readonly', '' );
					field.className = 'elementor-screen-only';
					document.body.appendChild( field );
					field.select();

					try {
						copied = document.execCommand( 'copy' );
					} catch ( e ) {
						copied = false;
					}

					field.remove();

					if ( active && active.focus ) {
						active.focus( { preventScroll: true } );
					}

					if ( copied ) {
						resolve();
					} else {
						reject();
					}
				} );
			}

			onCouponClick() {
				const self = this;

				// Delegated, so coupons added by filters, pagination and loop clones work too.
				this.$element
					.off( '.ppCoupon' )
					.on( 'keydown.ppCoupon', '.pp-coupon-code[role="button"]', function(e) {
						if ( ( 'Enter' === e.key || ' ' === e.key ) && ! e.altKey && ! e.ctrlKey && ! e.metaKey ) {
							e.preventDefault();

							if ( ! e.originalEvent || ! e.originalEvent.repeat ) {
								$(this).trigger( 'click' );
							}
						}
					} )
					.on( 'click.ppCoupon', '.pp-coupon-code[role="button"]', function() {
						self.copyCoupon( $(this) );
					} );
			}

			/**
			 * Copy a coupon code, reveal it for the Reveal style, and announce the result.
			 *
			 * The accessible name comes from the visible content, so once the code shows
			 * it is read as "SAVE10 Copied" rather than a label that hides the code.
			 *
			 * @since x.x.x
			 */
			copyCoupon( $btn ) {
				const settings = this.getElementSettings();
				const i18n = ( typeof ppPostsScript !== 'undefined' ) ? ppPostsScript : {};
				const code = String( $btn.attr( 'data-coupon-code' ) || '' );
				const copiedText = settings.coupon_copied_text || i18n.copied_text || 'Copied';
				const $status = this.$element.find( '.pp-coupon-status' );
				const instant = this.prefersReducedMotion();

				const showCopied = () => {
					const $copy = $btn.find( '.pp-coupon-copy-text' );

					$btn.addClass( 'pp-copied' );

					if ( instant ) {
						$copy.text( copiedText ).show();
					} else {
						$copy.fadeOut( () => {
							$copy.text( copiedText ).fadeIn();
						} );
					}
				};

				const reveal = () => {
					$btn.find( '.pp-coupon-code-text-wrap' ).removeClass( 'pp-unreavel' ).removeAttr( 'aria-hidden' );
					$btn.find( '.pp-coupon-code-text' ).text( code );
					$btn.find( '.pp-coupon-reveal-wrap' ).remove();
				};

				const finish = ( copied ) => {
					this.announce( $status, copied
						? ( i18n.coupon_copied || 'Coupon code %s copied to clipboard' ).replace( '%s', code )
						: ( i18n.coupon_copy_failed || 'Could not copy the coupon code' ) );

					if ( 'reveal' !== settings.coupon_style ) {
						if ( copied ) {
							showCopied();
						}
						return;
					}

					// The code is revealed even when copying fails, so it can still be read and typed.
					if ( instant ) {
						reveal();
						if ( copied ) {
							showCopied();
						}
						return;
					}

					$btn.find( '.pp-coupon-reveal-wrap' ).css( 'transform', 'translate(200px, 0px)' );

					setTimeout( reveal, 150 );

					if ( copied ) {
						setTimeout( showCopied, 500 );
					}
				};

				this.copyCouponText( code ).then( () => finish( true ), () => finish( false ) );
			}

			setEqualHeight() {
				let activeSlide = this.$element.find( '.swiper-slide-visible' ),
					maxHeight     = -1;

				activeSlide.each( function() {
					let post       = $(this).find( '.pp-post' ),
						postHeight = post.outerHeight();

					if ( maxHeight < postHeight ) {
						maxHeight = postHeight;
					}
				});

				activeSlide.each( function() {
					let selector = $(this).find( '.pp-post' );

					selector.animate({ height: maxHeight }, { duration: 200, easing: 'linear' });
				});
			}
		}

		const widgets = {
			'posts': [ 'default', 'classic', 'card', 'checkerboard', 'creative', 'event', 'news', 'portfolio', 'overlap', 'template' ],
			'coupons': '',
		}

		$.each( widgets, function( widget, skin ) {
			if ( 'object' ===  typeof skin ) {
				$.each( skin, function( index, wSkin ) {
					elementorFrontend.elementsHandler.attachHandler( 'pp-' + widget, PostsWidget, wSkin );
				});
			} else {
				elementorFrontend.elementsHandler.attachHandler( 'pp-' + widget, PostsWidget );
			}
		});
	} );
})(jQuery);