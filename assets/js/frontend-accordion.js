(function ($) {
	$(window).on( 'elementor/frontend/init', () => {
		class AdvancedAccordionWidget extends elementorModules.frontend.handlers.Base {
			getDefaultSettings() {
				return {
					selectors: {
						accordion: '.pp-advanced-accordion',
						item: '.pp-accordion-item',
						title: '.pp-accordion-tab-title',
						content: '.pp-accordion-tab-content',
					},
				};
			}

			getDefaultElements() {
				const selectors = this.getSettings( 'selectors' ),
					$accordion = this.$element.find( selectors.accordion ).first(),
					$items     = $accordion.children( selectors.item );

				return {
					$accordion: $accordion,
					$items: $items,
					// Only this accordion's own titles. An accordion nested inside a tab's
					// content (e.g. via a saved template) is driven by its own handler, so
					// binding to its titles here would toggle them twice per click.
					// The title sits directly under the item (FAQ) or inside the heading
					// wrapper (Advanced Accordion); .add() collects both in document order.
					$title: this.collectTitles( $items ),
				};
			}

			/**
			 * Titles one or two levels below the given items, in document order.
			 *
			 * A nested accordion's titles sit three levels down, so they are not picked up.
			 * The tab content panel is skipped: it holds author HTML, and a forged element
			 * with the title class placed directly inside it must not be treated as a title.
			 */
			collectTitles( $items ) {
				const selectors = this.getSettings( 'selectors' );

				return $items.children( selectors.title ).add( $items.children().not( selectors.content ).children( selectors.title ) );
			}

			prefersReducedMotion() {
				return window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			}

			/**
			 * The panel slide is decorative, so an explicit system-level request for
			 * reduced motion is always honoured; there is no author opt-out.
			 *
			 * Resolved per interaction rather than once at bind time, so a mid-session
			 * change to the system setting is picked up.
			 */
			getToggleSpeed() {
				if ( this.prefersReducedMotion() ) {
					return 0;
				}

				// A cleared field saves "", and jQuery turns any non-number duration into
				// its 400ms default; fall back to the control's own default instead.
				const speed = parseInt( this.getElementSettings( 'toggle_speed' ), 10 );

				return isNaN( speed ) || speed < 0 ? 300 : speed;
			}

			bindEvents() {
				const selectors = this.getSettings( 'selectors' ),
					accordionType = this.getElementSettings( 'accordion_type' ),
					getSpeed      = () => this.getToggleSpeed();

				this.eventNamespace = '.ppAdvancedAccordion-' + this.getID();

				// Open default active tab.
				this.elements.$title.each( function() {
					const $title   = $( this ),
						$content = $title.closest( selectors.item ).children( selectors.content );

					if ( $title.hasClass( 'pp-accordion-tab-active-default' ) ) {
						$title.addClass( 'pp-accordion-tab-show pp-accordion-tab-active' );
						$title.attr( 'aria-expanded', 'true' );
						// No slide: the panel is already open in the markup, and
						// animating it on load would shift the page.
						$content.removeAttr( 'hidden' ).show();
					} else {
						$title.attr( 'aria-expanded', 'false' );
						$content.attr( 'hidden', '' );
					}
				} );

				// Detach any previous handlers (handles nested accordions and editor re-renders).
				this.elements.$title.off( this.eventNamespace );

				this.elements.$title.on( 'click' + this.eventNamespace + ' keydown' + this.eventNamespace, ( e ) => {
					if ( 'keydown' === e.type ) {
						const isActivationKey = 'Enter' === e.key || ' ' === e.key || 'Spacebar' === e.key || 'Space' === e.code;
						if ( ! isActivationKey || e.altKey || e.ctrlKey || e.metaKey ) {
							return;
						}

						// A held key fires keydown repeatedly; toggle once per press.
						if ( e.originalEvent && e.originalEvent.repeat ) {
							e.preventDefault();
							return;
						}
					}

					e.preventDefault();

					const speed       = getSpeed(),
						$this       = $( e.currentTarget ),
						container   = $this.closest( selectors.accordion ),
						item        = $this.closest( selectors.item ),
						content     = item.children( selectors.content ),
						// Direct children only, so a nested accordion's tabs are left alone.
						allItems    = container.children( selectors.item ),
						allTitles   = this.collectTitles( allItems ),
						allContents = allItems.children( selectors.content );

					$( document ).trigger( 'ppe-accordion-switched', [ item ] );

					// The "Active as Default" class only describes the initial state. Left
					// in place it keeps the open toggle icon on a collapsed panel (its CSS
					// outranks the open/closed classes), so drop it on first interaction.
					$this.removeClass( 'pp-accordion-tab-active-default' );
					content.removeClass( 'pp-accordion-tab-active-default' );

					// Every slide stops the one in flight first. Otherwise a slideDown is
					// queued behind a running slideUp whose callback then re-adds `hidden`,
					// leaving an expanded panel invisible.
					const collapse = ( $panels ) => $panels.stop( true, false ).slideUp( speed, function() {
						$( this ).attr( 'hidden', '' );
					} );
					const expand = ( $panels ) => $panels.stop( true, false ).removeAttr( 'hidden' ).slideDown( speed );

					if ( 'accordion' === accordionType ) {
						allTitles.removeClass( 'pp-accordion-tab-active-default' );
						allContents.removeClass( 'pp-accordion-tab-active-default' );

						if ( $this.hasClass( 'pp-accordion-tab-show' ) ) {
							// Collapse the open panel.
							item.removeClass( 'pp-accordion-item-active' );
							$this.removeClass( 'pp-accordion-tab-show pp-accordion-tab-active' );
							$this.attr( 'aria-expanded', 'false' );
							collapse( content );
						} else {
							// Collapse all other panels first.
							allItems.removeClass( 'pp-accordion-item-active' );
							allTitles.removeClass( 'pp-accordion-tab-show pp-accordion-tab-active' ).attr( 'aria-expanded', 'false' );
							collapse( allContents.not( content ) );

							// Expand the clicked panel.
							$this.addClass( 'pp-accordion-tab-show pp-accordion-tab-active' );
							$this.attr( 'aria-expanded', 'true' );
							item.addClass( 'pp-accordion-item-active' );
							expand( content );
						}
					} else {
						// Toggle mode: each panel opens/closes independently.
						if ( $this.hasClass( 'pp-accordion-tab-show' ) ) {
							$this.removeClass( 'pp-accordion-tab-show pp-accordion-tab-active' );
							$this.attr( 'aria-expanded', 'false' );
							item.removeClass( 'pp-accordion-item-active' );
							collapse( content );
						} else {
							$this.addClass( 'pp-accordion-tab-show pp-accordion-tab-active' );
							$this.attr( 'aria-expanded', 'true' );
							item.addClass( 'pp-accordion-item-active' );
							expand( content );
						}
					}
				} );

				// Arrow-key navigation between accordion headers (WAI-ARIA accordion pattern).
				this.elements.$title.on( 'keydown' + this.eventNamespace, ( e ) => {
					if ( e.altKey || e.ctrlKey || e.metaKey ) {
						return;
					}

					const titles = this.elements.$title.toArray();
					const idx    = titles.indexOf( e.currentTarget );

					if ( e.key === 'ArrowDown' || e.key === 'Down' ) {
						e.preventDefault();
						const next = ( idx + 1 ) % titles.length;
						$( titles[ next ] ).focus();
					} else if ( e.key === 'ArrowUp' || e.key === 'Up' ) {
						e.preventDefault();
						const prev = ( idx - 1 + titles.length ) % titles.length;
						$( titles[ prev ] ).focus();
					} else if ( e.key === 'Home' ) {
						e.preventDefault();
						$( titles[ 0 ] ).focus();
					} else if ( e.key === 'End' ) {
						e.preventDefault();
						$( titles[ titles.length - 1 ] ).focus();
					}
				} );

				// Trigger on initial hash in URL.
				this.onHashchange();

				// Re-bind hashchange listener (namespaced to this widget instance to avoid accumulation).
				$( window ).off( 'hashchange' + this.eventNamespace ).on( 'hashchange' + this.eventNamespace, this.onHashchange.bind( this ) );
			}

			unbindEvents() {
				if ( ! this.eventNamespace ) {
					return;
				}
				$( window ).off( 'hashchange' + this.eventNamespace );
				if ( this.elements && this.elements.$title ) {
					this.elements.$title.off( this.eventNamespace );
				}
			}

			onHashchange() {
				const selectors = this.getSettings( 'selectors' );
				let element, targetId;

				if ( ! location.hash ) {
					return;
				}

				try {
					targetId = decodeURIComponent( location.hash.slice( 1 ) );
				} catch ( err ) {
					return;
				}

				// Only this instance's own titles, matched by id. The fragment comes from
				// the URL, so it is never used as a selector: a document-wide lookup would
				// let a link click any element in post content that copies the title class.
				// Every accordion on the page runs this, and the one that owns the target
				// must be the one to act: its click handler is bound by now, a later
				// widget's may not be yet.
				element = this.elements.$title.filter( function() {
					return this.id === targetId;
				} ).first();

				if ( ! element.length ) {
					return;
				}

				const item = element.closest( selectors.item );

				if ( ! item.length ) {
					return;
				}

				if ( window.history && window.history.replaceState ) {
					window.history.replaceState( null, '', window.location.pathname + window.location.search );
				}

				const scrollSpeed = this.prefersReducedMotion() ? 0 : 500,
					$panels     = item.parent().children( selectors.item ).children( selectors.content );

				// Open first, scroll once the panels have settled. Scrolling first lands
				// short: in Accordion mode the click collapses the open panel, and when
				// that panel sits above the target the target moves up after the scroll.
				if ( ! item.hasClass( 'pp-accordion-item-active' ) ) {
					element.trigger( 'click' );
				}

				$panels.promise().done( () => {
					// .promise() resolves once for the whole set, where an animate()
					// callback would run once for html and again for body.
					$( 'html, body' ).stop().animate( {
						scrollTop: ( item.offset().top - 50 ) + 'px',
					}, scrollSpeed ).promise().done( () => {
						// The hash is stripped via replaceState above, so the browser never
						// moves focus to the fragment target. Do it here, or the next Tab
						// resumes from the top of the document. The scroll already placed it.
						element[ 0 ].focus( { preventScroll: true } );
					} );
				} );
			}
		}

		elementorFrontend.elementsHandler.attachHandler( 'pp-advanced-accordion', AdvancedAccordionWidget );
	} );
} )( jQuery );
