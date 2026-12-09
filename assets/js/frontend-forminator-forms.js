( function ( $ ) {
	$( window ).on( 'elementor/frontend/init', () => {

		class ForminatorFormsWidget extends elementorModules.frontend.handlers.Base {

			getDefaultSettings() {
				return {
					selectors: {
						wrapper: '.pp-forminator-forms',
						form: '.pp-forminator-forms form.forminator-custom-form, .pp-forminator-forms form[id^="forminator-module-"]',
						title: '.pp-forminator-forms-title',
						description: '.pp-forminator-forms-description',
						successMessage: '.forminator-response-message.forminator-success, .forminator-response-message',
						errorMessage: '.forminator-response-message.forminator-error',
						fieldError: '.forminator-error-message',
						steps: '.forminator-pagination-steps',
						page: '.forminator-pagination',
					},
				};
			}

			getDefaultElements() {
				const selectors = this.getSettings( 'selectors' );
				return {
					$wrapper: this.$element.find( selectors.wrapper ),
					$form: this.$element.find( selectors.form ),
					$title: this.$element.find( selectors.title ),
					$description: this.$element.find( selectors.description ),
				};
			}

			bindEvents() {
				if ( elementorFrontend.isEditMode() ) {
					this.bindEditorEvents();
				}

				if ( ! this.elements.$form.length ) {
					return;
				}

				this.initFormA11y();

				const ns = '.ppA11y_' + this.getID();

				// Announce submit in progress to VoiceOver / screen readers
				this.elements.$form.on( 'submit.ppA11y', () => {
					const i18n = window.ppForminatorFormsScript || {};
					if ( i18n.submitting ) {
						this.updateStatus( i18n.submitting );
					}

					setTimeout( () => {
						if ( this.hasErrors() ) {
							this.onSubmissionFailed();
						}
					}, 300 );
				} );

				// Forminator custom jQuery events
				this.elements.$form.on( 'forminator:form:submit:failed.ppA11y', this.onSubmissionFailed.bind( this ) );
				this.elements.$form.on( 'forminator:form:submit:success.ppA11y', this.onSubmissionSuccess.bind( this ) );

				// Listen on document level in case events bubble up from Forminator AJAX
				const formId = this.elements.$form.data( 'form-id' );
				$( document ).on( 'forminator:form:submit:failed' + ns, ( event, formData ) => {
					if ( this.isThisForm( event.target ) || ( formData && formData.form_id == formId ) ) {
						this.onSubmissionFailed();
					}
				} );
				$( document ).on( 'forminator:form:submit:success' + ns, ( event, formData ) => {
					if ( this.isThisForm( event.target ) || ( formData && formData.form_id == formId ) ) {
						this.onSubmissionSuccess();
					}
				} );

				// Multi-step pagination page change
				this.elements.$form.on( 'forminator:page-break:toggled.ppA11y', this.onPageChange.bind( this ) );
				this.elements.$form.on( 'click.ppA11y', '.forminator-button-next, .forminator-button-back, .forminator-step', () => {
					this.onPageChange();
				} );

				// Keep aria-invalid in sync as user corrects input
				this.$element.on( 'blur.ppA11y change.ppA11y', 'input, textarea, select', () => {
					setTimeout( () => {
						this.syncFieldErrors();
					}, 50 );
				} );

				this.syncInitialState();
				this.observeMutations();
			}

			/**
			 * In the editor Forminator outputs an empty form and loads the fields through AJAX,
			 * keeping the form hidden until then. Elementor measures the widget shortly after it
			 * renders, finds no height and marks it as empty, which gives it a grey background
			 * and an icon that stay after the form appears. Clear them once the form has loaded.
			 */
			bindEditorEvents() {
				const ns = '.ppEditor_' + this.getID();

				$( document ).on( 'forminator.front.loaded' + ns + ' after.load.forminator' + ns, () => {
					this.clearEmptyWidgetState();
				} );
			}

			clearEmptyWidgetState() {
				if ( ! this.$element.hasClass( 'elementor-widget-empty' ) ) {
					return;
				}

				// Measure the widget's own markup: the empty icon Elementor adds has a height too.
				if ( ! this.$element.find( '.pp-forminator-forms' ).outerHeight() ) {
					return;
				}

				this.$element.removeClass( 'elementor-widget-empty' )
					.children( '.elementor-widget-empty-icon' ).remove();
			}

			unbindEvents() {
				$( document ).off( '.ppEditor_' + this.getID() );
				$( document ).off( '.ppA11y_' + this.getID() );
				this.$element.off( '.ppA11y' );

				if ( this.elements.$form && this.elements.$form.length ) {
					this.elements.$form.off( '.ppA11y' );
				}

				if ( this.mutationObserver ) {
					this.mutationObserver.disconnect();
				}
			}

			isThisForm( elem ) {
				if ( ! elem ) {
					return false;
				}

				const $elem = $( elem );

				if ( ! $elem.length ) {
					return false;
				}

				return Boolean( this.$element.has( $elem ).length ) || $elem.is( this.$element );
			}

			initFormA11y() {
				const $form  = this.elements.$form;
				const $title = this.elements.$title;
				const $desc  = this.elements.$description;

				if ( $title.length && $title.attr( 'id' ) ) {
					$form.attr( 'aria-labelledby', $title.attr( 'id' ) );
				}
				if ( $desc.length && $desc.attr( 'id' ) ) {
					$form.attr( 'aria-describedby', $desc.attr( 'id' ) );
				}

				// Error container setup for VoiceOver
				const $errorBox = $form.find( '.forminator-response-message.forminator-error' );
				if ( $errorBox.length ) {
					$errorBox.attr( {
						'role': 'alert',
						'aria-live': 'assertive',
						'aria-atomic': 'true',
					} );
				}

				// Step navigation setup
				this.updateStepsA11y();
			}

			updateStepsA11y() {
				const $stepsContainer = this.elements.$form.find( '.forminator-pagination-steps' );
				if ( $stepsContainer.length ) {
					$stepsContainer.attr( {
						'role': 'navigation',
						'aria-label': 'Form steps',
					} );

					$stepsContainer.find( '.forminator-step' ).each( function () {
						const $step = $( this );
						if ( $step.hasClass( 'forminator-current' ) ) {
							$step.attr( {
								'aria-current': 'step',
								'aria-selected': 'true',
							} );
						} else {
							$step.removeAttr( 'aria-current' );
							$step.attr( 'aria-selected', 'false' );
						}
					} );
				}
			}

			hasErrors() {
				const selectors = this.getSettings( 'selectors' );
				return Boolean(
					this.$element.find( selectors.fieldError ).filter( ':visible' ).length ||
					this.$element.find( selectors.errorMessage ).filter( ':visible' ).length ||
					this.$element.find( '.forminator-has_error' ).length
				);
			}

			syncInitialState() {
				const selectors = this.getSettings( 'selectors' );
				const $success  = this.$element.find( selectors.successMessage ).filter( ':visible' );

				if ( $success.length ) {
					this.focusSuccessOutput( $success.first() );
					return;
				}

				if ( this.hasErrors() ) {
					this.onSubmissionFailed();
				}
			}

			observeMutations() {
				const formNode = this.elements.$form[0];
				if ( ! formNode || ! window.MutationObserver ) {
					return;
				}

				this.mutationObserver = new MutationObserver( ( mutations ) => {
					for ( const mutation of mutations ) {
						// Success message detected
						const $success = this.elements.$wrapper.find( '.forminator-response-message.forminator-success' );
						if ( $success.length && ! $success.data( 'pp-a11y-handled' ) ) {
							this.focusSuccessOutput( $success );
							return;
						}

						// Error classes or messages added to form elements
						if ( 'attributes' === mutation.type && 'class' === mutation.attributeName ) {
							if ( $( mutation.target ).hasClass( 'forminator-has_error' ) || $( mutation.target ).hasClass( 'forminator-error' ) ) {
								this.syncFieldErrors();
							}
						}

						if ( 'childList' === mutation.type && mutation.addedNodes.length ) {
							if ( this.elements.$form.find( '.forminator-error-message' ).length ) {
								this.syncFieldErrors();
							}
						}
					}
				} );

				this.mutationObserver.observe( this.elements.$wrapper[0], {
					childList: true,
					subtree: true,
					attributes: true,
					attributeFilter: [ 'class' ],
				} );
			}

			syncFieldErrors() {
				this.elements.$form.find( '.forminator-field' ).each( ( index, field ) => {
					const $field  = $( field );
					const $input  = $field.find( 'input:not([type=hidden]):not([type=submit]):not([type=button]), textarea, select' );
					const $error  = $field.find( '.forminator-error-message' );
					const isError = $field.hasClass( 'forminator-has_error' ) || ( $error.length && $error.text().trim().length > 0 );

					if ( isError && $input.length ) {
						$input.attr( 'aria-invalid', 'true' );
						if ( $error.length ) {
							let errorId = $error.attr( 'id' );
							if ( ! errorId ) {
								errorId = 'pp-forminator-err-' + this.getID() + '-' + index;
								$error.attr( 'id', errorId );
							}
							$input.attr( 'aria-describedby', errorId );
						}
					} else if ( $input.length ) {
						if ( 'true' === $input.attr( 'aria-invalid' ) ) {
							$input.removeAttr( 'aria-invalid' );
						}
					}
				} );
			}

			onSubmissionFailed() {
				setTimeout( () => {
					const i18n = window.ppForminatorFormsScript || {};

					// Announce errors to VoiceOver
					if ( i18n.form_has_errors ) {
						this.updateStatus( i18n.form_has_errors );
					}

					this.syncFieldErrors();

					// Focus first invalid field so VoiceOver user immediately lands on it
					const $invalidField = this.elements.$form.find(
						'.forminator-has_error input:visible, .forminator-has_error textarea:visible, .forminator-has_error select:visible, input[aria-invalid="true"]:visible, textarea[aria-invalid="true"]:visible, select[aria-invalid="true"]:visible'
					).first();

					if ( $invalidField.length ) {
						$invalidField.trigger( 'focus' );
					} else {
						const $errorBox = this.elements.$form.find( '.forminator-response-message.forminator-error' ).filter( ':visible' );
						if ( $errorBox.length ) {
							if ( ! $errorBox.attr( 'tabindex' ) ) {
								$errorBox.attr( 'tabindex', '-1' );
							}
							$errorBox.trigger( 'focus' );
						}
					}
				}, 100 );
			}

			onSubmissionSuccess() {
				setTimeout( () => {
					const $success = this.elements.$wrapper.find( '.forminator-response-message.forminator-success, .forminator-response-message' ).filter( ':visible' );
					if ( $success.length ) {
						this.focusSuccessOutput( $success.first() );
					}
				}, 100 );
			}

			focusSuccessOutput( $success ) {
				if ( $success.data( 'pp-a11y-handled' ) ) {
					return;
				}
				$success.data( 'pp-a11y-handled', true );

				$success.attr( {
					'role': 'status',
					'aria-live': 'polite',
					'aria-atomic': 'true',
					'tabindex': '-1',
				} );
				$success.trigger( 'focus' );
			}

			onPageChange() {
				setTimeout( () => {
					this.updateStepsA11y();

					const selectors  = this.getSettings( 'selectors' );
					const i18n       = window.ppForminatorFormsScript || {};
					const $pages     = this.elements.$form.find( selectors.page );
					const totalPages = $pages.length;

					const $activePage = $pages.filter( ':visible' );
					let currentStep   = 1;

					if ( $activePage.length ) {
						const stepAttr = $activePage.data( 'step' );
						if ( undefined !== stepAttr ) {
							currentStep = parseInt( stepAttr, 10 ) + 1;
						}
					}

					if ( i18n.page_status && totalPages > 1 ) {
						this.updateStatus(
							i18n.page_status.replace( '%1$s', currentStep ).replace( '%2$s', totalPages )
						);
					}

					// Move focus to first input of current step
					const $firstField = $activePage.find(
						'input:visible:not([type=hidden]):not([type=submit]):not([type=button]), textarea:visible, select:visible'
					).first();

					if ( $firstField.length ) {
						$firstField.trigger( 'focus' );
					}
				}, 100 );
			}

			updateStatus( message ) {
				const statusElem = document.getElementById( 'pp-forminator-forms-status-' + this.getID() );

				if ( ! statusElem ) {
					return;
				}

				statusElem.textContent = '';

				setTimeout( () => {
					statusElem.textContent = message;
				}, 50 );
			}

			onDestroy() {
				this.unbindEvents();

				if ( super.onDestroy ) {
					super.onDestroy();
				}
			}
		}

		elementorFrontend.elementsHandler.attachHandler( 'pp-forminator-forms', ForminatorFormsWidget );
	} );
} )( jQuery );
