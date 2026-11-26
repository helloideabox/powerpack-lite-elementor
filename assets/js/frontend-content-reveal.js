(function ($) {
	$( window ).on( 'elementor/frontend/init', () => {
		// Elements that count as a single line in Lines mode, whatever their rendered height.
		const SINGLE_LINE_TAGS = [ 'IMG', 'PICTURE', 'FIGURE', 'VIDEO', 'IFRAME', 'SVG', 'CANVAS' ];

		class ContentRevealWidget extends elementorModules.frontend.handlers.Base {
			getDefaultSettings() {
				return {
					selectors: {
						contentWrapper: '.pp-content-reveal-content-wrapper',
						content: '.pp-content-reveal-content',
						saparator: '.pp-content-reveal-saparator',
						button: '.pp-content-reveal-button-inner',
						buttonWrapper: '.pp-content-reveal-buttons-wrapper',
					},
				};
			}

			getDefaultElements() {
				const selectors = this.getSettings( 'selectors' );

				// findElement() skips matches that belong to a Content Reveal nested inside an embedded template.
				return {
					$contentWrapper: this.findElement( selectors.contentWrapper ),
					$content: this.findElement( selectors.content ),
					$saparator: this.findElement( selectors.saparator ),
					$button: this.findElement( selectors.button ),
					$buttonWrapper: this.findElement( selectors.buttonWrapper ),
				};
			}

			onInit( ...args ) {
				super.onInit( ...args );

				if ( ! this.elements || ! this.elements.$content.length ) {
					return;
				}

				this.collapsedHeight = null;
				this.updateHeights();
				this.observeResize();
			}

			onDestroy() {
				super.onDestroy();
				this.disconnectResize();
			}

			bindEvents() {
				this.elements.$button.on( 'click keydown', ( e ) => {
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
					this.contentToggle();
				} );

				// Tabbing onto a link or field in the clipped part expands the content, so focus is never on something hidden.
				this.elements.$content.on( 'focusin', ( e ) => {
					if ( this.isRevealed() || ! this.elements.$buttonWrapper.is( ':visible' ) ) {
						return;
					}

					const wrapper = this.elements.$contentWrapper[0],
						// Measured from the content's top: focus has already scrolled the overflow:hidden
						// wrapper to the target, so its position against the wrapper reads as in view.
						targetBottom = e.target.getBoundingClientRect().bottom - this.elements.$content[0].getBoundingClientRect().top;

					if ( targetBottom > wrapper.clientHeight ) {
						wrapper.scrollTop = 0;
						this.contentToggle();
					}
				} );
			}

			isRevealed() {
				return this.elements.$button.hasClass( 'pp-content-revealed' );
			}

			/**
			 * Re-measure the collapsed height and decide whether the button is needed at all.
			 *
			 * Runs at init and again whenever the content box changes size (viewport resize,
			 * responsive typography, web fonts or images finishing loading).
			 */
			updateHeights() {
				const $wrapper = this.elements.$contentWrapper;

				// A toggle animation owns the wrapper height; its completion callback re-runs this.
				if ( $wrapper.is( ':animated' ) ) {
					return;
				}

				// Fresh per pass: fonts may have loaded or breakpoints changed since the last one.
				this.lineHeightCache = new Map();

				const collapsedHeight = this.getCollapsedHeight(),
					fits = null === collapsedHeight || this.getContentBottom() <= collapsedHeight + 1,
					isRevealed = this.isRevealed();

				this.lineHeightCache = null;
				this.collapsedHeight = collapsedHeight;

				this.elements.$buttonWrapper.toggle( ! fits );
				this.elements.$saparator.toggle( ! fits && ! isRevealed );

				if ( ! isRevealed ) {
					// Content that fits takes its natural height instead of leaving empty space below it.
					$wrapper.css( 'height', fits ? 'auto' : collapsedHeight + 'px' );
				}
			}

			/**
			 * Height of the collapsed wrapper in px, or null when nothing should be clipped.
			 */
			getCollapsedHeight() {
				const $wrapper = this.elements.$contentWrapper;

				if ( 'lines' === $wrapper.data( 'visibility' ) ) {
					const visibleLines = parseInt( $wrapper.data( 'lines' ), 10 );

					return isNaN( visibleLines ) ? null : this.getLinesHeight( visibleLines );
				}

				const height = parseFloat( $wrapper.data( 'content-height' ) );

				return isNaN( height ) ? null : height;
			}

			/**
			 * Visible children of the content box when it is made of block-level elements only.
			 *
			 * Returns null for bare text or inline markup, which is measured as one text box.
			 */
			getBlockChildren() {
				const content = this.elements.$content[0],
					hasBareText = Array.from( content.childNodes ).some( ( node ) => 3 === node.nodeType && node.textContent.trim() ),
					children = Array.from( content.children ).filter( ( child ) => child.getClientRects().length > 0 );

				if ( hasBareText || ! children.length ) {
					return null;
				}

				const allBlocks = children.every( ( child ) => 0 !== window.getComputedStyle( child ).display.indexOf( 'inline' ) );

				return allBlocks ? children : null;
			}

			/**
			 * Bottom edge of the content (excluding the content box's bottom padding), from its top.
			 */
			getContentBottom() {
				const content = this.elements.$content[0],
					children = this.getBlockChildren();

				if ( children ) {
					return children[ children.length - 1 ].getBoundingClientRect().bottom - content.getBoundingClientRect().top;
				}

				return content.offsetHeight - parseFloat( window.getComputedStyle( content ).paddingBottom );
			}

			/**
			 * Height that shows exactly `visibleLines` lines, walking the content's own blocks so
			 * headings, lists and paragraphs with different line heights and margins all line up.
			 */
			getLinesHeight( visibleLines ) {
				// A visible amount of 0 lines collapses the content completely, leaving only the button.
				if ( visibleLines <= 0 ) {
					return 0;
				}

				const content = this.elements.$content[0],
					contentTop = content.getBoundingClientRect().top,
					children = this.getBlockChildren();

				if ( ! children ) {
					return Math.ceil( parseFloat( window.getComputedStyle( content ).paddingTop ) + ( this.getLineHeight( content ) * visibleLines ) );
				}

				let remaining = visibleLines,
					height = 0;

				for ( const child of children ) {
					const rect = child.getBoundingClientRect(),
						style = window.getComputedStyle( child ),
						boxTop = parseFloat( style.borderTopWidth ) + parseFloat( style.paddingTop ),
						boxBottom = parseFloat( style.borderBottomWidth ) + parseFloat( style.paddingBottom ),
						isSingleLine = -1 !== SINGLE_LINE_TAGS.indexOf( child.nodeName.toUpperCase() ),
						// Media never splits (1 line <= remaining always holds), so it never needs a line height.
						lineHeight = isSingleLine ? 0 : this.getLineHeight( child ),
						lines = isSingleLine ? 1 : Math.max( 1, Math.round( ( rect.height - boxTop - boxBottom ) / lineHeight ) );

					if ( lines <= remaining ) {
						height = rect.bottom - contentTop;
						remaining -= lines;
					} else {
						height = ( rect.top - contentTop ) + boxTop + ( remaining * lineHeight );
						remaining = 0;
					}

					if ( remaining <= 0 ) {
						return Math.ceil( height );
					}
				}

				// Fewer lines than requested: everything is visible.
				return null;
			}

			getLineHeight( element ) {
				const style = window.getComputedStyle( element ),
					lineHeight = parseFloat( style.lineHeight );

				// Only a "normal" line-height needs measuring; a computed px value is exact.
				if ( ! isNaN( lineHeight ) && /px$/.test( style.lineHeight ) ) {
					return lineHeight;
				}

				// Measuring forces a reflow, so do it once per font per measuring pass (see updateHeights()).
				const cacheKey = [ style.fontFamily, style.fontSize, style.fontWeight, style.fontStyle ].join( '|' );

				if ( this.lineHeightCache && this.lineHeightCache.has( cacheKey ) ) {
					return this.lineHeightCache.get( cacheKey );
				}

				const placeholder = document.createElement( 'span' );

				// Copy the longhands: some browsers return an empty computed `font` shorthand.
				placeholder.style.cssText = 'display:block;margin:0;padding:0;border:0;';
				placeholder.style.fontFamily = style.fontFamily;
				placeholder.style.fontSize = style.fontSize;
				placeholder.style.fontWeight = style.fontWeight;
				placeholder.style.fontStyle = style.fontStyle;
				placeholder.textContent = 'test';
				element.appendChild( placeholder );

				const measured = placeholder.offsetHeight;

				element.removeChild( placeholder );

				const result = measured || parseFloat( style.fontSize ) * 1.2;

				if ( this.lineHeightCache ) {
					this.lineHeightCache.set( cacheKey, result );
				}

				return result;
			}

			observeResize() {
				if ( 'undefined' === typeof window.ResizeObserver ) {
					return;
				}

				this.resizeObserver = new window.ResizeObserver( () => {
					// The editor re-renders by replacing the element; stop watching the detached copy.
					if ( ! this.$element[0].isConnected ) {
						this.disconnectResize();
						return;
					}

					if ( this.resizeFrame ) {
						return;
					}

					this.resizeFrame = window.requestAnimationFrame( () => {
						this.resizeFrame = null;
						this.updateHeights();
					} );
				} );

				this.resizeObserver.observe( this.elements.$content[0] );
			}

			disconnectResize() {
				if ( this.resizeObserver ) {
					this.resizeObserver.disconnect();
					this.resizeObserver = null;
				}

				if ( this.resizeFrame ) {
					window.cancelAnimationFrame( this.resizeFrame );
					this.resizeFrame = null;
				}
			}

			contentToggle() {
				// Read at click time: in the editor these controls change without a re-render.
				const prefersReducedMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches,
					speedSeconds       = parseFloat( this.getElementSettings( 'speed_unreveal.size' ) ),
					speedUnreveal      = prefersReducedMotion || isNaN( speedSeconds ) ? 0 : speedSeconds * 1000,
					contentOuterHeight = this.elements.$content.outerHeight(),
					scrollTop          = this.getElementSettings( 'scroll_top' ),
					$wrapper           = this.elements.$contentWrapper,
					$button            = this.elements.$button;

				this.elements.$saparator.slideToggle( speedUnreveal );
				$button.toggleClass( 'pp-content-revealed' );

				const isExpanded = this.isRevealed(),
					ariaLabel    = $button.attr( isExpanded ? 'data-aria-label-open' : 'data-aria-label-closed' );

				$button.attr( 'aria-expanded', isExpanded ? 'true' : 'false' );

				// Only the icon-only state carries an aria-label; a state with visible text is named by that text.
				if ( ariaLabel ) {
					$button.attr( 'aria-label', ariaLabel );
				} else {
					$button.removeAttr( 'aria-label' );
				}

				if ( isExpanded ) {
					$wrapper.stop().animate( { height: ( contentOuterHeight + 'px' ) }, speedUnreveal, () => {
						// Drop the fixed height so zoom, text spacing and reflow cannot clip the open content.
						$wrapper.addClass( 'pp-content-revealed-wrapper' ).css( 'height', '' );
						this.updateHeights();
					} );
				} else {
					$wrapper.stop()
						.css( 'height', $wrapper.outerHeight() + 'px' )
						.removeClass( 'pp-content-revealed-wrapper' )
						.animate( { height: ( this.collapsedHeight + 'px' ) }, speedUnreveal, () => {
							this.updateHeights();
						} );

					if ( 'yes' === scrollTop ) {
						$( 'html, body' ).animate( {
							scrollTop: ( $wrapper.offset().top - 50 ) + 'px',
						}, speedUnreveal );
					}
				}
			}
		}

		elementorFrontend.elementsHandler.attachHandler( 'pp-content-reveal', ContentRevealWidget );
	} );
})(jQuery);
