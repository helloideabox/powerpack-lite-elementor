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

				if ( config.timer_exp_text ) {
					settings.timer_exp_text = config.timer_exp_text;
				}

				settings.selectors = {
					wrap: '.pp-countdown-wrapper',
					srStatus: '.pp-countdown-sr-only',
				};

				return settings;
			}

			getDefaultElements() {
				const selectors = this.getSettings( 'selectors' );
				return {
					$wrap: this.$element.find( selectors.wrap ),
					$srStatus: this.$element.find( selectors.srStatus ),
				};
			}

			bindEvents() {
				this.initFixedTimer();
			}

			isEditor() {
				return -1 !== window.location.href.toLowerCase().indexOf( '?elementor' );
			}

			countdownConfig( settings ) {
				return {
					until: settings.timer_date,
					format: settings.timer_format,
					layout: settings.timer_layout,
					labels: settings.timer_labels.split(','),
					timezone: settings.timezone,
					labels1: settings.timer_labels_singular.split(','),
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

					parts.push( value + ' ' + label );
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
							config.expiryText = settings.timer_exp_text;
						}
						this.elements.$wrap.countdown( config );
					} else if ( 'msg' === action ) {
						this.elements.$wrap.append( settings.timer_exp_text );
					} else if ( 'redirect' === action ) {
						this.redirectCounter();
					} else if ( 'hide' === action ) {
						this.destroyCounter();
					} else {
						this.elements.$wrap.countdown( config );
					}

					return;
				}

				if ( 'msg' === action ) {
					if ( ! isEditor ) {
						config.expiryText = settings.timer_exp_text;
					}
				} else if ( 'redirect' === action ) {
					config.expiryText = settings.timer_exp_text;
					config.onExpiry = () => this.redirectCounter();
				} else if ( 'hide' === action ) {
					config.onExpiry = () => this.destroyCounter();
				} else {
					config.expiryText = settings.timer_exp_text;
				}

				this.elements.$wrap.countdown( config );
			}

			redirectCounter() {
				const settings = this.getSettings();

				if ( this.isEditor() || ! settings.redirect_link ) {
					return;
				}

				this.elements.$srStatus.text( 'Redirecting now.' );

				window.open( settings.redirect_link, settings.redirect_link_target );
			}

			destroyCounter() {
				if ( this.isEditor() ) {
					return;
				}

				const $wrap = this.elements.$wrap;

				$wrap.countdown( 'destroy' );

				$wrap.attr( 'aria-hidden', 'true' ).removeAttr( 'role tabindex aria-live aria-atomic aria-label aria-describedby' );
				this.elements.$srStatus.empty();
			}
		}

		elementorFrontend.elementsHandler.attachHandler( 'pp-countdown', CountdownWidget );
	});

})(jQuery);
