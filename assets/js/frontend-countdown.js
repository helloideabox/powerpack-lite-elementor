(function ($) {
	$( window ).on( 'elementor/frontend/init', () => {
		class CountdownWidget extends elementorModules.frontend.handlers.Base {
			getDefaultSettings() {
				const config = JSON.parse( this.$element.find('[name=pp-countdown-settings]').val() ),
				settings = {
					timer_format: config.timer_format,
					timer_layout: config.timer_layout,
					timer_labels: config.timer_labels,
					timer_labels_singular: config.timer_labels_singular,
					redirect_link: config.redirect_link.url,
					redirect_link_target: config.redirect_link_target,
					fixed_timer_action: config.fixed_timer_action,
					timezone: config.time_zone,
					timer_date: new Date( config.years, (config.months - 1), config.days, config.hours, config.minutes ),
					id: this.getID()
				}

				if ( 'NULL' === config.time_zone || '' === config.time_zone ) {
					settings.timezone = null;
				}

				// Only markup cached before x.x.x still carries this; see showExpiryMessage().
				if ( config.timer_exp_text ) {
					settings.timer_exp_text = config.timer_exp_text;
				}

				settings.selectors = {
					wrap: '.pp-countdown-wrapper',
					srStatus: '.pp-countdown-sr-only',
					expiryMessage: '.pp-countdown-expire-message',
				};

				return settings;
			}

			getDefaultElements() {
				const selectors = this.getSettings( 'selectors' );
				return {
					$wrap: this.$element.find( selectors.wrap ),
					$srStatus: this.$element.find( selectors.srStatus ),
					$expiryMessage: this.$element.find( selectors.expiryMessage ).first(),
				};
			}

			bindEvents() {
				this.initFixedTimer();
			}

			isEditor() {
				return -1 !== window.location.href.toLowerCase().indexOf( '?elementor' );
			}

			/**
			 * Split a label list for the countdown library.
			 *
			 * The library splices labels into its layout HTML, so any tag
			 * characters are escaped. The server already sends them escaped;
			 * this keeps a stale cached page or a filtered value from turning
			 * a label into markup. Ampersands are left alone so entities the
			 * server encoded still display as their characters.
			 */
			splitLabels( labels ) {
				return String( labels || '' ).split( ',' ).map( ( label ) => label
					.replace( /</g, '&lt;' )
					.replace( />/g, '&gt;' )
					.replace( /"/g, '&quot;' ) );
			}

			/**
			 * Turn an HTML-escaped label back into plain text for .text().
			 * DOMParser documents are inert: nothing in them loads or runs.
			 */
			decodeLabel( label ) {
				return new DOMParser().parseFromString( String( label || '' ), 'text/html' ).documentElement.textContent;
			}

			/**
			 * Only http(s) and same-site relative URLs may be opened.
			 */
			getSafeRedirectUrl() {
				const url = this.getSettings( 'redirect_link' );

				if ( ! url ) {
					return '';
				}

				try {
					const parsed = new URL( url, window.location.href );

					return ( 'http:' === parsed.protocol || 'https:' === parsed.protocol ) ? parsed.href : '';
				} catch ( e ) {
					return '';
				}
			}

			getSafeRedirectTarget() {
				return '_blank' === this.getSettings( 'redirect_link_target' ) ? '_blank' : '_self';
			}

			/**
			 * Accept only a layout shaped like the ones the widget builds on the server.
			 *
			 * The settings textarea can be forged in post content, and the countdown
			 * library renders its layout with .html(). So the layout may hold only the
			 * wrapper tags the widget uses, class and aria-hidden attributes, and text
			 * made of whitespace and {placeholder} tokens. The result is re-serialised
			 * from an inert DOMParser document; anything else falls back to the
			 * library's built-in layout.
			 *
			 * @since x.x.x
			 */
			sanitizeLayout( layout ) {
				if ( 'string' !== typeof layout || '' === layout.trim() ) {
					return '';
				}

				const allowedTags = [ 'DIV', 'SPAN', 'P', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6' ],
					// The library decodes these two entities before rendering, so check what it will render.
					source = layout.replace( /&lt;/g, '<' ).replace( /&gt;/g, '>' ),
					body = new DOMParser().parseFromString( '<!DOCTYPE html><body>' + source, 'text/html' ).body;

				const isSafe = ( node ) => {
					if ( Node.TEXT_NODE === node.nodeType ) {
						return '' === node.nodeValue.replace( /\{[a-z0-9]{1,6}[<>]?\}/g, '' ).trim();
					}

					if ( Node.ELEMENT_NODE !== node.nodeType || -1 === allowedTags.indexOf( node.nodeName ) ) {
						return false;
					}

					for ( const attr of Array.from( node.attributes ) ) {
						if ( 'class' === attr.name ) {
							if ( ! /^[\w\s-]*$/.test( attr.value ) ) {
								return false;
							}
						} else if ( 'aria-hidden' !== attr.name || 'true' !== attr.value ) {
							return false;
						}
					}

					return Array.from( node.childNodes ).every( isSafe );
				};

				return Array.from( body.childNodes ).every( isSafe ) ? body.innerHTML : '';
			}

			/**
			 * Pass a config to the countdown library.
			 *
			 * showExpiryMessage asks for the message to replace the timer when it
			 * expires, after any onExpiry callback, which is when the library used to
			 * render its expiryText.
			 *
			 * @since x.x.x
			 */
			startCountdown( config ) {
				if ( config.showExpiryMessage ) {
					const onExpiry = config.onExpiry;

					config.onExpiry = () => {
						if ( onExpiry ) {
							onExpiry();
						}

						this.showExpiryMessage();
					};
				}

				delete config.showExpiryMessage;

				this.elements.$wrap.ppCountdown( config );
			}

			/**
			 * Replace the timer with the expiry message.
			 *
			 * The server renders the message as a hidden element next to the timer,
			 * so it is moved into place as DOM and never built from a string. Markup
			 * cached before x.x.x has the message only in the settings textarea,
			 * which post content can forge, so that copy is shown as plain text.
			 *
			 * @since x.x.x
			 */
			showExpiryMessage() {
				let $message = this.elements.$expiryMessage;

				if ( ! $message || ! $message.length ) {
					const text = this.decodeLabel( this.getSettings( 'timer_exp_text' ) ).trim();

					if ( ! text ) {
						return;
					}

					$message = $( '<div class="pp-countdown-expire-message"></div>' ).text( text );
				}

				this.elements.$wrap.empty().append( $message.removeAttr( 'hidden' ) );
			}

			countdownConfig( settings ) {
				return {
					until: settings.timer_date,
					format: settings.timer_format,
					layout: this.sanitizeLayout( settings.timer_layout ),
					labels: this.splitLabels( settings.timer_labels ),
					timezone: settings.timezone,
					labels1: this.splitLabels( settings.timer_labels_singular ),
					onTick: this.onCountdownTick.bind( this ),
				};
			}

			onCountdownTick( periods ) {
				if ( ! this.elements.$srStatus || ! this.elements.$srStatus.length ) {
					return;
				}

				const now = Date.now(),
					lastAnnounce = this.elements.$wrap.data( 'ppCountdownLastSrAnnounce' );

				if ( lastAnnounce && ( now - lastAnnounce ) < 60000 ) {
					return;
				}
				this.elements.$wrap.data( 'ppCountdownLastSrAnnounce', now );

				const settings = this.getSettings(),
					labels = settings.timer_labels.split( ',' ),
					labelsSingular = settings.timer_labels_singular.split( ',' ),
					unitIndexes = [ 0, 1, 3, 4, 5, 6 ],
					parts = [];

				unitIndexes.forEach( ( i ) => {
					const value = parseInt( periods[ i ], 10 ) || 0;

					if ( value <= 0 ) {
						return;
					}

					const label = 1 === value ? labelsSingular[ i ] : labels[ i ];

					parts.push( value + ' ' + this.decodeLabel( label ) );
				} );

				this.elements.$srStatus.text( parts.length ? parts.join( ', ' ) : '' );
			}

			initFixedTimer() {
				const settings = this.getSettings(),
					config = this.countdownConfig( settings ),
					action = settings.fixed_timer_action,
					isEditor = this.isEditor(),
					hasExpired = ( new Date().getTime() - settings.timer_date.getTime() ) > 0;

				if ( hasExpired ) {
					if ( isEditor ) {
						if ( 'msg' === action || 'redirect' === action || 'hide' === action ) {
							config.showExpiryMessage = true;
						}
						this.startCountdown( config );
					} else if ( 'msg' === action ) {
						this.showExpiryMessage();
					} else if ( 'redirect' === action ) {
						this.redirectCounter();
					} else if ( 'hide' === action ) {
						this.destroyCounter();
					} else {
						this.startCountdown( config );
					}

					return;
				}

				if ( 'msg' === action ) {
					if ( ! isEditor ) {
						config.showExpiryMessage = true;
					}
				} else if ( 'redirect' === action ) {
					config.showExpiryMessage = true;
					config.onExpiry = () => this.redirectCounter();
				} else if ( 'hide' === action ) {
					config.onExpiry = () => this.destroyCounter();
				} else {
					config.showExpiryMessage = true;
				}

				this.startCountdown( config );
			}

			redirectCounter() {
				const url = this.getSafeRedirectUrl();

				if ( this.isEditor() || ! url ) {
					return;
				}

				this.elements.$srStatus.text( 'Redirecting now.' );

				window.open( url, this.getSafeRedirectTarget() );
			}

			destroyCounter() {
				if ( this.isEditor() ) {
					return;
				}

				const $wrap = this.elements.$wrap;

				$wrap.ppCountdown( 'destroy' );

				$wrap.attr( 'aria-hidden', 'true' ).removeAttr( 'role tabindex aria-live aria-atomic aria-label aria-describedby' );
				this.elements.$srStatus.empty();
			}
		}

		elementorFrontend.elementsHandler.attachHandler( 'pp-countdown', CountdownWidget );
	});

})(jQuery);
