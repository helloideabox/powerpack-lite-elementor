(function () {
	'use strict';

	var __ = ( window.wp && window.wp.i18n && 'function' === typeof window.wp.i18n.__ ) ? window.wp.i18n.__ : function ( text ) { return text; };

	var registerAtomicControls = function () {
		var panel    = window.elementorV2 && window.elementorV2.editorEditingPanel;
		var controls = window.elementorV2 && window.elementorV2.editorControls;
		var props    = window.elementorV2 && window.elementorV2.editorProps;
		var icons    = window.elementorV2 && window.elementorV2.icons;
		var editorUi = window.elementorV2 && window.elementorV2.editorUi;
		var React    = window.React;

		if ( ! panel || ! panel.controlsRegistry || ! controls || ! props ) {
			return;
		}

		var registry = panel.controlsRegistry;

		var wrapUnionObjectProp = function ( bound, unionKey, childElement ) {
			if ( ! controls.PropProvider || ! bound ) {
				return childElement;
			}
			if ( bound.propType && 'union' === bound.propType.kind && bound.propType.prop_types && bound.propType.prop_types[ unionKey ] ) {
				return React.createElement(
					controls.PropProvider,
					{
						value: bound.value,
						setValue: bound.setValue,
						propType: bound.propType.prop_types[ unionKey ],
						placeholder: bound.placeholder,
						baseValue: bound.baseValue,
						isDisabled: function () { return bound.disabled; }
					},
					childElement
				);
			}
			return childElement;
		};

		if ( controls.ColorControl && props.colorPropTypeUtil && ! registry.get( 'pp-color' ) ) {
			registry.register(
				'pp-color',
				controls.ColorControl,
				'two-columns',
				props.colorPropTypeUtil
			);
		}

		if ( controls.NumberControl && props.numberPropTypeUtil && ! registry.get( 'pp-number' ) ) {
			registry.register(
				'pp-number',
				controls.NumberControl,
				'two-columns',
				props.numberPropTypeUtil
			);
		}

		if ( controls.BoxShadowRepeaterControl && props.boxShadowPropTypeUtil && ! registry.get( 'pp-box-shadow' ) ) {
			registry.register(
				'pp-box-shadow',
				controls.BoxShadowRepeaterControl,
				'custom',
				props.boxShadowPropTypeUtil
			);
		}

		if ( React && controls.LinkedDimensionsControl && props.dimensionsPropTypeUtil && ! registry.get( 'pp-dimensions' ) ) {
			var PPAtomicDimensionsControl = function ( controlProps ) {
				var bound = controls.useBoundProp ? controls.useBoundProp() : null;
				var isRtl = Boolean( window.elementorCommon && window.elementorCommon.config && window.elementorCommon.config.isRTL );
				return wrapUnionObjectProp( bound, 'dimensions', React.createElement( controls.LinkedDimensionsControl, {
					label: controlProps && controlProps.label ? controlProps.label : __( 'Padding', 'powerpack-lite-for-elementor' ),
					isSiteRtl: isRtl,
					min: controlProps && undefined !== controlProps.min ? controlProps.min : 0
				} ) );
			};
			registry.register(
				'pp-dimensions',
				PPAtomicDimensionsControl,
				'custom',
				props.dimensionsPropTypeUtil
			);
		}

		if ( React && controls.EqualUnequalSizesControl && props.borderRadiusPropTypeUtil && icons && ! registry.get( 'pp-border-radius' ) ) {
			var PPAtomicBorderRadiusControl = function ( controlProps ) {
				var bound   = controls.useBoundProp ? controls.useBoundProp() : null;
				var corners = [
					{
						label: __( 'Top left', 'powerpack-lite-for-elementor' ),
						ariaLabel: __( 'Border top left radius', 'powerpack-lite-for-elementor' ),
						icon: icons.RadiusTopLeftIcon ? React.createElement( icons.RadiusTopLeftIcon, { fontSize: 'tiny' } ) : null,
						bind: 'start-start'
					},
					{
						label: __( 'Top right', 'powerpack-lite-for-elementor' ),
						ariaLabel: __( 'Border top right radius', 'powerpack-lite-for-elementor' ),
						icon: icons.RadiusTopRightIcon ? React.createElement( icons.RadiusTopRightIcon, { fontSize: 'tiny' } ) : null,
						bind: 'start-end'
					},
					{
						label: __( 'Bottom left', 'powerpack-lite-for-elementor' ),
						ariaLabel: __( 'Border bottom left radius', 'powerpack-lite-for-elementor' ),
						icon: icons.RadiusBottomLeftIcon ? React.createElement( icons.RadiusBottomLeftIcon, { fontSize: 'tiny' } ) : null,
						bind: 'end-start'
					},
					{
						label: __( 'Bottom right', 'powerpack-lite-for-elementor' ),
						ariaLabel: __( 'Border bottom right radius', 'powerpack-lite-for-elementor' ),
						icon: icons.RadiusBottomRightIcon ? React.createElement( icons.RadiusBottomRightIcon, { fontSize: 'tiny' } ) : null,
						bind: 'end-end'
					}
				];
				return wrapUnionObjectProp( bound, 'border-radius', React.createElement( controls.EqualUnequalSizesControl, {
					items: corners,
					label: controlProps && controlProps.label ? controlProps.label : __( 'Border radius', 'powerpack-lite-for-elementor' ),
					icon: icons.BorderCornersIcon ? React.createElement( icons.BorderCornersIcon, { fontSize: 'tiny' } ) : null,
					tooltipLabel: __( 'Adjust corners', 'powerpack-lite-for-elementor' ),
					multiSizePropTypeUtil: props.borderRadiusPropTypeUtil
				} ) );
			};
			registry.register(
				'pp-border-radius',
				PPAtomicBorderRadiusControl,
				'custom',
				props.borderRadiusPropTypeUtil
			);
		}

		if ( React && controls.EqualUnequalSizesControl && props.borderWidthPropTypeUtil && icons && ! registry.get( 'pp-border-width' ) ) {
			var PPAtomicBorderWidthControl = function ( controlProps ) {
				var bound = controls.useBoundProp ? controls.useBoundProp() : null;
				var edges = [
					{
						label: __( 'Top', 'powerpack-lite-for-elementor' ),
						ariaLabel: __( 'Border top width', 'powerpack-lite-for-elementor' ),
						icon: icons.SideTopIcon ? React.createElement( icons.SideTopIcon, { fontSize: 'tiny' } ) : null,
						bind: 'block-start'
					},
					{
						label: __( 'Right', 'powerpack-lite-for-elementor' ),
						ariaLabel: __( 'Border right width', 'powerpack-lite-for-elementor' ),
						icon: icons.SideRightIcon ? React.createElement( icons.SideRightIcon, { fontSize: 'tiny' } ) : null,
						bind: 'inline-end'
					},
					{
						label: __( 'Bottom', 'powerpack-lite-for-elementor' ),
						ariaLabel: __( 'Border bottom width', 'powerpack-lite-for-elementor' ),
						icon: icons.SideBottomIcon ? React.createElement( icons.SideBottomIcon, { fontSize: 'tiny' } ) : null,
						bind: 'block-end'
					},
					{
						label: __( 'Left', 'powerpack-lite-for-elementor' ),
						ariaLabel: __( 'Border left width', 'powerpack-lite-for-elementor' ),
						icon: icons.SideLeftIcon ? React.createElement( icons.SideLeftIcon, { fontSize: 'tiny' } ) : null,
						bind: 'inline-start'
					}
				];
				return wrapUnionObjectProp( bound, 'border-width', React.createElement( controls.EqualUnequalSizesControl, {
					items: edges,
					label: controlProps && controlProps.label ? controlProps.label : __( 'Border width', 'powerpack-lite-for-elementor' ),
					icon: icons.SideAllIcon ? React.createElement( icons.SideAllIcon, { fontSize: 'tiny' } ) : null,
					tooltipLabel: __( 'Adjust borders', 'powerpack-lite-for-elementor' ),
					multiSizePropTypeUtil: props.borderWidthPropTypeUtil
				} ) );
			};
			registry.register(
				'pp-border-width',
				PPAtomicBorderWidthControl,
				'custom',
				props.borderWidthPropTypeUtil
			);
		}

		if ( React && controls.FontFamilyControl && controls.useFontFamilies && props.stringPropTypeUtil && ! registry.get( 'pp-font-family' ) ) {
			var PPAtomicFontFamilyControl = function ( controlProps ) {
				var fontFamilies = controls.useFontFamilies();
				var sectionWidth = ( editorUi && editorUi.useSectionWidth ? editorUi.useSectionWidth() : 0 ) || 268;
				var bound        = controls.useBoundProp ? controls.useBoundProp() : null;

				if ( ! fontFamilies || 0 === fontFamilies.length ) {
					return controls.TextControl
						? React.createElement( controls.TextControl, { placeholder: __( 'e.g. Roboto, sans-serif', 'powerpack-lite-for-elementor' ) } )
						: null;
				}
				var fontEl = React.createElement( controls.FontFamilyControl, {
					fontFamilies: fontFamilies,
					sectionWidth: sectionWidth,
					ariaLabel: controlProps && controlProps.label ? controlProps.label : __( 'Font family', 'powerpack-lite-for-elementor' )
				} );
				if ( controls.PropProvider && bound ) {
					return React.createElement(
						controls.PropProvider,
						{
							value: bound.value,
							setValue: bound.setValue,
							propType: bound.propType,
							placeholder: bound.placeholder || __( 'Default', 'powerpack-lite-for-elementor' ),
							baseValue: bound.baseValue,
							isDisabled: function () { return bound.disabled; }
						},
						fontEl
					);
				}
				return fontEl;
			};
			registry.register(
				'pp-font-family',
				PPAtomicFontFamilyControl,
				'two-columns',
				// The Font Family control writes a font-family value; the schema accepts it (font_family_schema()).
				props.fontFamilyPropTypeUtil || props.stringPropTypeUtil
			);
		}

		if ( React && controls.useBoundProp && props.keyValuePropTypeUtil && props.stringPropTypeUtil && ! registry.get( 'pp-display-condition' ) ) {
			var PPAtomicDisplayConditionControl = function ( controlProps ) {
				var bound       = controls.useBoundProp( props.keyValuePropTypeUtil );
				var current     = bound.value || {};
				var curKey      = ( current.key && 'object' === typeof current.key && 'value' in current.key ) ? ( current.key.value || '' ) : ( current.key || 'authentication' );
				var curValStr   = ( current.value && 'object' === typeof current.value && 'value' in current.value ) ? ( current.value.value || '' ) : ( current.value || '' );
				var conditions  = ( controlProps && controlProps.conditions ) ? controlProps.conditions : [];
				var parsedValue = { op: 'is', val: '', name: '' };
				try {
					if ( curValStr ) {
						parsedValue = Object.assign( parsedValue, JSON.parse( curValStr ) );
					}
				} catch ( e ) {}

				var activeCond = null;
				for ( var cIdx = 0; cIdx < conditions.length; cIdx++ ) {
					if ( conditions[ cIdx ].key === curKey ) {
						activeCond = conditions[ cIdx ];
						break;
					}
				}
				if ( ! activeCond && conditions.length ) {
					activeCond = conditions[0];
				}

				var emitUpdate = function ( nextKey, nextPayload ) {
					bound.setValue( {
						key: props.stringPropTypeUtil.create( String( nextKey || 'authentication' ) ),
						value: props.stringPropTypeUtil.create( JSON.stringify( nextPayload ) )
					} );
				};

				var fieldStyle = {
					width: '100%',
					padding: '5px 8px',
					borderRadius: '4px',
					border: '1px solid rgba(0, 0, 0, 0.2)',
					fontSize: '12px',
					marginBottom: '8px',
					background: 'transparent',
					color: 'inherit'
				};

				var grouped = {};
				conditions.forEach( function ( cond ) {
					var g = cond.group || 'misc';
					if ( ! grouped[ g ] ) {
						grouped[ g ] = [];
					}
					grouped[ g ].push( cond );
				} );

				var keySelect = React.createElement(
					'select',
					{
						style: fieldStyle,
						value: curKey || ( activeCond ? activeCond.key : 'authentication' ),
						onChange: function ( e ) {
							var newKey  = e.target.value;
							var found   = conditions.find( function ( c ) { return c.key === newKey; } );
							var defVal  = ( found && found.default ) ? found.default : ( found && found.options && found.options.length ? found.options[0].value : '' );
							emitUpdate( newKey, { op: 'is', val: defVal, name: '' } );
						}
					},
					Object.keys( grouped ).map( function ( grp ) {
						return React.createElement(
							'optgroup',
							{ key: grp, label: grp.toUpperCase() },
							grouped[ grp ].map( function ( cond ) {
								return React.createElement( 'option', { key: cond.key, value: cond.key }, cond.title );
							} )
						);
					} )
				);

				var opSelect = React.createElement(
					'select',
					{
						style: fieldStyle,
						value: parsedValue.op || 'is',
						onChange: function ( e ) {
							emitUpdate( curKey, { op: e.target.value, val: parsedValue.val, name: parsedValue.name } );
						}
					},
					React.createElement( 'option', { value: 'is' }, __( 'Is', 'powerpack-lite-for-elementor' ) ),
					React.createElement( 'option', { value: 'not' }, __( 'Is not', 'powerpack-lite-for-elementor' ) )
				);

				var nameInput = ( activeCond && activeCond.hasName )
					? React.createElement( 'input', {
						type: 'text',
						style: fieldStyle,
						placeholder: __( 'Name / Key', 'powerpack-lite-for-elementor' ),
						value: parsedValue.name || '',
						onChange: function ( e ) {
							emitUpdate( curKey, { op: parsedValue.op, val: parsedValue.val, name: e.target.value } );
						}
					} )
					: null;

				var valControl = ( activeCond && activeCond.options && activeCond.options.length )
					? React.createElement(
						'select',
						{
							style: fieldStyle,
							value: parsedValue.val || activeCond.options[0].value,
							onChange: function ( e ) {
								emitUpdate( curKey, { op: parsedValue.op, val: e.target.value, name: parsedValue.name } );
							}
						},
						activeCond.options.map( function ( opt ) {
							return React.createElement( 'option', { key: opt.value, value: opt.value }, opt.label );
						} )
					)
					: React.createElement( 'input', {
						type: 'text',
						style: fieldStyle,
						placeholder: ( activeCond && activeCond.placeholder ) ? activeCond.placeholder : __( 'Value', 'powerpack-lite-for-elementor' ),
						value: parsedValue.val || '',
						onChange: function ( e ) {
							emitUpdate( curKey, { op: parsedValue.op, val: e.target.value, name: parsedValue.name } );
						}
					} );

				return React.createElement(
					'div',
					{ style: { padding: '8px' } },
					keySelect,
					nameInput,
					opSelect,
					valControl
				);
			};

			registry.register(
				'pp-display-condition',
				PPAtomicDisplayConditionControl,
				'full',
				props.keyValuePropTypeUtil
			);
		}

		if ( React && controls.useBoundProp && props.keyValuePropTypeUtil && props.stringPropTypeUtil && ! registry.get( 'pp-gradient-color' ) ) {
			var PPAtomicGradientColorControl = function ( controlProps ) {
				var bound = controls.useBoundProp( props.keyValuePropTypeUtil );
				if ( ! bound ) {
					return null;
				}
				var current = bound.value || {};
				var curVal = ( current.value && 'object' === typeof current.value && 'value' in current.value )
					? current.value.value
					: current.value;
				while ( curVal && 'object' === typeof curVal && 'value' in curVal ) {
					curVal = curVal.value;
				}
				curVal = ( 'string' === typeof curVal && curVal ) ? curVal : '#F6AD1F';
				var pickerVal = /^#[0-9a-f]{6}$/i.test( curVal ) ? curVal : '#F6AD1F';
				var emitColor = function ( nextColor ) {
					bound.setValue( {
						key: props.stringPropTypeUtil.create( 'color' ),
						value: props.stringPropTypeUtil.create( String( nextColor || '' ) )
					} );
				};

				return React.createElement(
					'div',
					{ style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '8px', padding: '8px' } },
					React.createElement(
						'span',
						{ style: { fontSize: '12px', fontWeight: 500 } },
						controlProps.label || __( 'Add Color', 'powerpack-lite-for-elementor' )
					),
					React.createElement(
						'div',
						{ style: { display: 'flex', alignItems: 'center', gap: '6px' } },
						React.createElement( 'input', {
							type: 'color',
							value: pickerVal,
							onChange: function ( e ) { emitColor( e.target.value ); },
							style: { width: '28px', height: '28px', padding: '0', border: '1px solid #d5d8dc', borderRadius: '4px', cursor: 'pointer', background: 'transparent' }
						} ),
						React.createElement( 'input', {
							type: 'text',
							value: curVal,
							onChange: function ( e ) { emitColor( e.target.value ); },
							placeholder: '#F6AD1F',
							style: { width: '92px', padding: '5px 8px', borderRadius: '4px', border: '1px solid #d5d8dc', fontSize: '12px' }
						} )
					)
				);
			};

			registry.register(
				'pp-gradient-color',
				PPAtomicGradientColorControl,
				'full',
				props.keyValuePropTypeUtil
			);
		}

		injectStyleSections( panel );
		registerClearAction( controls, icons );
	};

	/**
	 * Settings that get a Clear button once they hold a value.
	 *
	 * Elementor's own Clear action (reset-style-value) only shows in the Style tab, and the
	 * Tooltip and Custom Cursor styles are settings in the General tab. Choices that always
	 * need a value (trigger, position, cursor type) are left out.
	 *
	 * @since x.x.x
	 */
	var clearableSettings = [
		'pp_elements_tooltip_distance',
		'pp_elements_tooltip_zindex',
		'pp_elements_tooltip_width',
		'pp_elements_tooltip_bg_color',
		'pp_elements_tooltip_color',
		'pp_elements_tooltip_font_family',
		'pp_elements_tooltip_font_size',
		'pp_elements_tooltip_font_weight',
		'pp_elements_tooltip_line_height',
		'pp_elements_tooltip_letter_spacing',
		'pp_elements_tooltip_text_align',
		'pp_elements_tooltip_text_transform',
		'pp_elements_tooltip_border_style',
		'pp_elements_tooltip_border_width',
		'pp_elements_tooltip_border_color',
		'pp_elements_tooltip_border_radius',
		'pp_elements_tooltip_padding',
		'pp_elements_tooltip_box_shadow',
		'pp_custom_cursor_left_offset',
		'pp_custom_cursor_top_offset',
		'pp_custom_cursor_z_index',
		'pp_custom_cursor_text_color',
		'pp_custom_cursor_text_bg_color',
		'pp_custom_cursor_text_font_family',
		'pp_custom_cursor_text_font_size',
		'pp_custom_cursor_text_font_weight',
		'pp_custom_cursor_text_line_height',
		'pp_custom_cursor_text_letter_spacing',
		'pp_custom_cursor_text_text_transform',
		'pp_custom_cursor_text_border_style',
		'pp_custom_cursor_text_border_width',
		'pp_custom_cursor_text_border_color',
		'pp_custom_cursor_text_border_radius',
		'pp_custom_cursor_text_padding'
	];

	var isSameValue = function ( a, b ) {
		return JSON.stringify( a ) === JSON.stringify( b );
	};

	var isEmptyValue = function ( value ) {
		if ( null === value || undefined === value || '' === value ) {
			return true;
		}
		// A typed value such as { $$type: 'string', value: '' } (a toggle cleared by clicking it).
		return 'object' === typeof value && '$$type' in value && ( null === value.value || undefined === value.value || '' === value.value );
	};

	/**
	 * Add a Clear button to the PowerPack style settings, the same brush icon Elementor shows
	 * on Style tab controls. It resets the setting to its initial value, or empties it.
	 *
	 * @since x.x.x
	 */
	var clearActionRegistered = false;

	var registerClearAction = function ( controls, icons ) {
		var menus = window.elementorV2 && window.elementorV2.menus;

		if ( clearActionRegistered || ! menus || ! menus.controlActionsMenu || 'function' !== typeof menus.controlActionsMenu.registerAction || ! controls.useBoundProp ) {
			return;
		}
		clearActionRegistered = true;

		menus.controlActionsMenu.registerAction( {
			id: 'pp-reset-setting-value',
			priority: 10,
			useProps: function () {
				// Hooks run for every control, so this one must never throw or branch around the hook.
				var bound = controls.useBoundProp();
				var path  = bound && Array.isArray( bound.path ) ? bound.path : null;
				// Top-level settings only: a sub-field (one side of Padding) has a longer path.
				var key   = path && 1 === path.length ? path[ 0 ] : null;
				var type  = bound && bound.propType ? bound.propType : {};

				var visible = !! key &&
					-1 !== clearableSettings.indexOf( key ) &&
					! isEmptyValue( bound.value ) &&
					! ( undefined !== type.initial_value && null !== type.initial_value && isSameValue( bound.value, type.initial_value ) );

				return {
					visible: visible,
					title: __( 'Clear', 'powerpack-lite-for-elementor' ),
					icon: icons && icons.BrushBigIcon ? icons.BrushBigIcon : null,
					onClick: function () {
						if ( bound && 'function' === typeof bound.resetValue ) {
							bound.resetValue();
						}
					}
				};
			}
		} );
	};

	/**
	 * Show PowerPack sections in the Style tab of Atomic layout containers.
	 *
	 * The sections come from Atomic_Bridge::register_style_section() as the same
	 * serialized controls the General tab would use. Each control renders through
	 * Elementor's SettingsControl, so it stays bound to the element's settings,
	 * keeps its prop dependencies and history, and does not follow the class,
	 * breakpoint or state picked at the top of the Style tab.
	 *
	 * @since x.x.x
	 */
	var styleSectionsInjected = false;

	var injectStyleSections = function ( panel ) {
		var React    = window.React;
		var sections = window.ppAtomicStyleSections;

		if (
			styleSectionsInjected ||
			! React ||
			! Array.isArray( sections ) ||
			! sections.length ||
			'function' !== typeof panel.injectIntoStyleTab ||
			! panel.StyleTabSection ||
			! panel.SettingsControl ||
			'function' !== typeof panel.useElement
		) {
			return;
		}

		styleSectionsInjected = true;

		sections.forEach( function ( config ) {
			var items = ( config.section && config.section.value && config.section.value.items ) || [];
			var types = config.types || [];

			var SectionContent = function () {
				return React.createElement(
					React.Fragment,
					null,
					items.map( function ( item ) {
						if ( ! item || ! item.value ) {
							return null;
						}
						return React.createElement( panel.SettingsControl, {
							key: item.value.bind || item.value.type,
							control: item
						} );
					} )
				);
			};

			var StyleSection = function () {
				var current = panel.useElement();
				var type    = current && current.elementType ? current.elementType.key : '';

				if ( -1 === types.indexOf( type ) ) {
					return null;
				}

				return React.createElement( panel.StyleTabSection, {
					section: {
						name: config.id,
						title: config.title,
						component: SectionContent
					}
				} );
			};

			panel.injectIntoStyleTab( {
				id: 'pp-' + config.id,
				component: StyleSection,
				options: { overwrite: true }
			} );
		} );
	};

	registerAtomicControls();
	window.addEventListener( 'DOMContentLoaded', registerAtomicControls );
})();
