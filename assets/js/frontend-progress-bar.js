(function ($) {
	$( window ).on( 'elementor/frontend/init', () => {
		class ProgressBarWidget extends elementorModules.frontend.handlers.Base {
			getDefaultSettings() {
				return {
					selectors: {
						progressWrapper: '.pp-progress-bar-wrapper',
					},
				};
			}

			getDefaultElements() {
				const selectors = this.getSettings('selectors');
				return {
					$progressWrappers: this.$element.find(selectors.progressWrapper),
				};
			}

			bindEvents() {
				this.resetProgressBars();

				this.intersectionObserver = elementorModules.utils.Scroll.scrollObserver({
					callback: (event) => {
						if (!event.isInViewport) {
							return;
						}

						// Animate once. Without this the bar restarts every time
						// it is scrolled back into view, and the circle replays
						// from the clip-path/visibility state the last run left
						// behind.
						this.intersectionObserver.unobserve(this.$element[0]);
						this.initProgressBars();
					},
				});

				this.intersectionObserver.observe(this.$element[0]);
			}

			onDestroy() {
				if (this.intersectionObserver) {
					this.intersectionObserver.disconnect();
				}

				super.onDestroy();
			}

			/**
			 * Clear the values PHP rendered into the markup.
			 *
			 * The server prints the real percentage so the widget reads
			 * correctly without JavaScript. Animating to a value the element
			 * already holds would be a no-op, so drop the inline styles - which
			 * returns each element to the zeroed state in the stylesheet -
			 * before the observer animates back up to it.
			 */
			resetProgressBars() {
				this.elements.$progressWrappers.each((index, wrapper) => {
					const $wrapper = $(wrapper);
					const $fill = $wrapper.find('.pp-progress-fill');

					// The fill transitions on width/height, so clearing the
					// server-rendered value would otherwise animate the bar
					// backwards to zero in front of the visitor. Suppress the
					// transition, commit the cleared values with a reflow, then
					// hand it back.
					$fill.css('transition', 'none');

					$fill.css({
						width: '',
						height: '',
						transform: '',
						visibility: '',
					});
					$wrapper.find('.pp-bar-circle').css('clip-path', '');
					$wrapper.find('.pp-progress-count').text('0%');

					if ($fill.length) {
						$fill[0].offsetHeight; // eslint-disable-line no-unused-expressions
					}

					$fill.css('transition', '');
				});
			}

			initProgressBars() {
				const type = this.getElementSettings('type');

				this.elements.$progressWrappers.each((index, wrapper) => {
					const $wrapper = $(wrapper);
					const progressValue = Math.min(parseFloat($wrapper.data('value')) || 0, 100);

					this.animateProgressBar(type, progressValue, $wrapper);
				});
			}

			/**
			 * Animation duration in ms.
			 *
			 * Zero is a legitimate choice - it means "no animation" - so only a
			 * genuinely absent value falls back, otherwise the CSS transition
			 * would honour 0ms while the counter still ran for 1.5s.
			 */
			getBarSpeed() {
				const speed = this.getElementSettings('bar_speed');

				return '' === speed || null === speed || undefined === speed ? 1500 : speed;
			}

			/**
			 * Count from zero up to the value, calling onStep for each frame.
			 *
			 * Driven off a plain object rather than the percentage element:
			 * animating an empty jQuery set is a no-op, so when Display
			 * Percentage was off the callback never fired and the circle never
			 * animated at all.
			 *
			 * The text is written only when the rounded number changes. jQuery
			 * steps at roughly 60fps, so a 1500ms animation fires ~90 times
			 * while the displayed integer changes at most 100 times across the
			 * full range - and far fewer on a short bar.
			 *
			 * @param {jQuery}   $wrapper Progress bar wrapper.
			 * @param {number}   value    Target value, 0-100.
			 * @param {Function} [onStep] Called with the current value each frame.
			 */
			animateValue($wrapper, value, onStep) {
				const $count = $wrapper.find('.pp-progress-count');
				let lastRendered = null;

				$({ counter: 0 }).animate({ counter: value }, {
					duration: this.getBarSpeed(),
					easing: 'linear',
					step: (counter) => {
						if (onStep) {
							onStep(counter);
						}

						if (!$count.length) {
							return;
						}

						const rounded = Math.ceil(counter);

						if (rounded !== lastRendered) {
							lastRendered = rounded;
							$count.text(`${rounded}%`);
						}
					},
				});
			}

			animateProgressBar(type, progressValue, $wrapper) {
				switch (type) {
					case 'circle':
					case 'circle_half':
						this.animateCircleProgressBar( $wrapper, type, progressValue );
						break;
					case 'vertical':
						this.updateProgressBar($wrapper, progressValue, 'height');
						break;
					case 'line':
					default:
						this.updateProgressBar($wrapper, progressValue, 'width');
						break;
				}
			}

			/**
			 * Whether a repeater colour is safe to build into the gradient.
			 *
			 * jQuery assigns this via element.style.background, so CSSOM drops
			 * the whole declaration if the value is malformed - extra
			 * declarations cannot be smuggled in through it. What a colour field
			 * should never hold is a function that fetches a resource, which
			 * would turn the page into a beacon for every visitor. Anything else
			 * is left alone so global colours keep working.
			 *
			 * @param {string} color Value from the gradient_colors repeater.
			 * @return {boolean} True when the value may be used.
			 */
			isSafeGradientColor(color) {
				return 'string' === typeof color
					&& '' !== color.trim()
					&& !/(^|[^\w-])(url|image|image-set|-webkit-image-set|element)\s*\(/i.test(color);
			}

			updateProgressBar($wrapper, value, property) {
				const $fillElement = $wrapper.find('.pp-progress-fill'),
					gradient = this.getElementSettings('gradient_colors');

				$fillElement.css(property, `${value}%`);

				if (gradient) {
					const gradientColors = gradient
						.map((item) => item.gradient_color)
						.filter((color) => this.isSafeGradientColor(color))
						.join(', ');

					if (gradientColors) {
						$fillElement.css('background', `linear-gradient(-45deg, ${gradientColors})`);
					}
				}

				this.animateValue($wrapper, value);
			}

			animateCircleProgressBar($wrapper, type, progressValue) {
				const $circle = $wrapper.find('.pp-bar-circle'),
					$circleHalfLeft = $wrapper.find('.pp-progress-fill-left'),
					$circleHalfRight = $wrapper.find('.pp-progress-fill-right'),
					isFullCircle = 'circle' === type,
					rotationMultiplier = isFullCircle ? 3.6 : 1.8;

				let secondHalfShown = false;

				this.animateValue($wrapper, progressValue, (counter) => {
					const rotate = counter * rotationMultiplier;

					$circleHalfLeft.css('transform', `rotate(${rotate}deg)`);

					// Latched: these two writes used to repeat on every frame
					// past the halfway point rather than once.
					if (!secondHalfShown && isFullCircle && rotate > 180) {
						secondHalfShown = true;

						$circle.css('clip-path', 'inset(0)');
						$circleHalfRight.css('visibility', 'visible');
					}
				});
			}
		}

		elementorFrontend.elementsHandler.attachHandler('pp-progress-bar', ProgressBarWidget);
	} );
})(jQuery);