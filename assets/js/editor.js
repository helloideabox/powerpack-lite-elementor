;( function( elementor, $, window ) {

	// Query Control

	var ControlQuery = elementor.modules.controls.Select2.extend( {

		cache: null,
		isTitlesReceived: false,

		getSelect2Placeholder: function getSelect2Placeholder() {
			var self = this;
			
			return {
				id: '',
				text: self.model.get('placeholder') || 'All',
			};
		},

		getSelect2DefaultOptions: function getSelect2DefaultOptions() {
			var self = this;

			return jQuery.extend( elementor.modules.controls.Select2.prototype.getSelect2DefaultOptions.apply( this, arguments ), {
				ajax: {
					transport: function transport( params, success, failure ) {
						var data = {
							q 			: params.data.q,
							query_type 		: self.model.get('query_type'),
							query_options 	: self.model.get('query_options'),
							object_type 	: self.model.get('object_type'),
						};

						return elementorCommon.ajax.addRequest('pp_query_control_filter_autocomplete', {
							data 	: data,
							success : success,
							error 	: failure,
						});
					},
					data: function data( params ) {
						return {
							q 	 : params.term,
							page : params.page,
						};
					},
					cache: true
				},
				escapeMarkup: function escapeMarkup(markup) {
					return markup;
				},
				minimumInputLength: 1
			});
		},

		getValueTitles: function getValueTitles() {
			var self 			= this,
			    ids 			= this.getControlValue(),
			    queryType 		= this.model.get('query_type'),
			    queryOptions 	= this.model.get('query_options'),
			    objectType 		= this.model.get('object_type');

			if ( ! ids || ! queryType ) return;

			if ( ! _.isArray( ids ) ) {
				ids = [ ids ];
			}

			elementorCommon.ajax.loadObjects({
				action 	: 'pp_query_control_value_titles',
				ids 	: ids,
				data 	: {
					query_type 		: queryType,
					query_options 	: queryOptions,
					object_type 	: objectType,
					unique_id 		: '' + self.cid + queryType,
				},
				success: function success(data) {
					self.isTitlesReceived = true;
					self.model.set('options', data);
					self.render();
				},
				before: function before() {
					self.addSpinner();
				},
			});
		},

		addSpinner: function addSpinner() {
			this.ui.select.prop('disabled', true);
			this.$el.find('.elementor-control-title').after('<span class="elementor-control-spinner ee-control-spinner">&nbsp;<i class="fa fa-spinner fa-spin"></i>&nbsp;</span>');
		},

		onReady: function onReady() {
			setTimeout( elementor.modules.controls.Select2.prototype.onReady.bind(this) );

			if ( ! this.isTitlesReceived ) {
				this.getValueTitles();
			}
		},

		onBeforeDestroy: function onBeforeDestroy() {
			if (this.ui.select.data('select2')) {
				this.ui.select.select2('destroy');
			}

			this.$el.remove();
		},

	} );

	/**
	 * Elementor 4 styles for templates shown by PowerPack widgets.
	 *
	 * A template picked while editing renders in the canvas without the styles of its V4
	 * elements: the server only loads them for templates saved on the page. Elementor's
	 * embedded documents manager fetches a template and renders those styles, but only
	 * for the templates Elementor's own widgets name, so PowerPack tells it about its own.
	 *
	 * Template pickers are found from the widget's controls, as on the server: `pp-query`
	 * controls with a `templates*` query type, top level or inside a repeater. Their
	 * visibility is not checked; styles for a template that does not show are harmless.
	 *
	 * @since x.x.x
	 */
	var ppTemplateStyles = ( function () {
		var templateControls = {};
		var timer = null;

		function getManager() {
			var adapter = window.elementorV2 && window.elementorV2.editorEmbeddedDocumentsManager;

			return adapter && adapter.embeddedDocumentsManager && adapter.embeddedDocumentsManager.addDocuments ? adapter.embeddedDocumentsManager : null;
		}

		function isTemplateControl( control ) {
			return control && 'pp-query' === control.type && 0 === String( control.query_type || '' ).indexOf( 'templates' );
		}

		// [ { name, repeater } ] per widget type; repeater is the repeater's name, or null.
		function getTemplateControls( widgetType ) {
			if ( templateControls.hasOwnProperty( widgetType ) ) {
				return templateControls[ widgetType ];
			}

			var config = elementor.widgetsCache && elementor.widgetsCache[ widgetType ];
			var found = [];

			if ( config && config.controls ) {
				Object.values( config.controls ).forEach( function ( control ) {
					if ( isTemplateControl( control ) ) {
						found.push( { name: control.name, repeater: null } );
					} else if ( 'repeater' === control.type && control.fields ) {
						Object.values( control.fields ).forEach( function ( field ) {
							if ( isTemplateControl( field ) ) {
								found.push( { name: field.name, repeater: control.name } );
							}
						} );
					}
				} );
			}

			templateControls[ widgetType ] = found;

			return found;
		}

		// Template IDs held by the PowerPack widgets in an element tree.
		function collectTemplateIds( elements, ids ) {
			( elements || [] ).forEach( function ( element ) {
				if ( ! element ) {
					return;
				}

				var settings = element.settings || {};

				if ( element.widgetType ) {
					getTemplateControls( element.widgetType ).forEach( function ( control ) {
						var values = control.repeater ? ( settings[ control.repeater ] || [] ).map( function ( item ) {
							return item && item[ control.name ];
						} ) : [ settings[ control.name ] ];

						values.forEach( function ( value ) {
							var id = parseInt( value, 10 );

							if ( id > 0 && -1 === ids.indexOf( id ) ) {
								ids.push( id );
							}
						} );
					} );
				}

				collectTemplateIds( element.elements, ids );
			} );

			return ids;
		}

		// The manager skips templates it has loaded or is loading.
		function load( elements ) {
			var manager = getManager();
			var ids = manager ? collectTemplateIds( elements, [] ) : [];

			if ( ids.length ) {
				manager.addDocuments( ids );
			}
		}

		function scheduleScan() {
			clearTimeout( timer );

			timer = setTimeout( function () {
				load( elementor.elements ? elementor.elements.toJSON() : [] );
			}, 300 );
		}

		function init() {
			var manager = getManager();

			// Elementor before 4.2 has no manager, and nothing to load V4 styles with.
			if ( ! manager ) {
				return;
			}

			// Picking a template, switching content type, adding a repeater row, pasting a widget.
			$e.commands.on( 'run:after', function ( component, command ) {
				if ( 'string' === typeof command && ( 0 === command.indexOf( 'document/elements/' ) || 0 === command.indexOf( 'document/repeater/' ) ) ) {
					scheduleScan();
				}
			} );

			// Templates inside a template just loaded.
			manager.onDocumentLoad( function ( documentId, data ) {
				load( data && data.elements );
			} );
		}

		return { init: init };
	} )();

	elementor.on( 'preview:loaded', function onPreviewLoaded() {
		elementor.off( 'preview:loaded', onPreviewLoaded );
		ppTemplateStyles.init();
	} );

	// Add Control Handlers
	elementor.addControlView( 'pp-query', ControlQuery );

	/**
	 * Site Builder preview: the Apply & Preview button in a content template's
	 * Preview settings saves them and reloads the preview with what they pick.
	 *
	 * The event name is PowerPack Pro's, which shares the document controls.
	 *
	 * @since x.x.x
	 */
	var onApplyPreview = function() {
		$e.run( 'document/save/auto', {
			force: true,
			onSuccess: function onSuccess() {
				elementor.reloadPreview();
			}
		} );
	};

	elementor.on( 'document:loaded', function() {
		elementor.channels.editor.on( 'ppWooBuilder:ApplyPreview', onApplyPreview );
	} );
	elementor.on( 'document:unload', function() {
		elementor.channels.editor.off( 'ppWooBuilder:ApplyPreview', onApplyPreview );
	} );
} )( elementor, jQuery, window );