<?php
namespace PowerpackElementsLite\Extensions\Atomic;

use PowerpackElementsLite\Extensions\Contracts\Atomic_Extension_Interface;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared Elementor v4 Atomic Elements bridge for PowerPack extensions.
 *
 * @since 3.3.0
 */
class Atomic_Bridge {

	/**
	 * CSS length units a Size prop may print. Mirrors PPAtomicBridge.sizeUnits in pp-atomic-bridge.js.
	 *
	 * @since 3.3.0
	 */
	const SIZE_UNITS = [ 'px', '%', 'em', 'rem', 'vw', 'vh', 'deg', 's', 'ms', 'fr', 'ch', 'ex' ];

	private static bool $editor_hooked = false;

	/**
	 * Prop definitions per extension, built once per request.
	 *
	 * @since 3.3.0
	 * @var array<string, array>
	 */
	private static array $props_cache = [];

	/**
	 * Full props schema per Atomic element class, fetched once per request.
	 *
	 * @since 3.3.0
	 * @var array<string, array>
	 */
	private static array $schema_cache = [];

	/**
	 * Builders for sections shown in the Atomic Style tab.
	 *
	 * @since 3.3.0
	 * @var callable[]
	 */
	private static array $style_section_builders = [];

	/**
	 * Check whether Elementor Atomic Elements are available and switched on.
	 *
	 * The AtomicWidgets classes ship with Elementor whether or not the Atomic Elements
	 * experiment is active, but the editor packages our controls script depends on
	 * (elementor-v2-editor-editing-panel, -controls, -props) are only registered when it is.
	 *
	 * @since 3.3.0
	 */
	public static function is_atomic_available(): bool {
		if ( ! class_exists( '\Elementor\Modules\AtomicWidgets\Controls\Section' )
			|| ! class_exists( '\Elementor\Modules\AtomicWidgets\PropDependencies\Manager' )
		) {
			return false;
		}

		if ( class_exists( '\Elementor\Modules\AtomicWidgets\Module' )
			&& method_exists( '\Elementor\Modules\AtomicWidgets\Module', 'is_active' )
		) {
			return \Elementor\Modules\AtomicWidgets\Module::is_active();
		}

		return true;
	}

	/**
	 * Register Atomic props, controls, render, preview, and shared editor hooks for an extension.
	 *
	 * @since 3.3.0
	 *
	 * @param Atomic_Extension_Interface $extension       Extension instance.
	 * @param array                      $preview_scripts Script handles to enqueue in preview.
	 * @param array                      $preview_styles  Style handles to enqueue in preview.
	 */
	public static function register_hooks( Atomic_Extension_Interface $extension, array $preview_scripts = [], array $preview_styles = [] ): void {
		if ( ! self::is_atomic_available() ) {
			return;
		}

		add_filter( 'elementor/atomic-widgets/props-schema', [ $extension, 'filter_atomic_props_schema' ] );
		add_filter( 'elementor/atomic-widgets/controls', [ $extension, 'filter_atomic_controls' ], 10, 2 );
		add_action( 'elementor/frontend/after_render', [ $extension, 'render_atomic' ], 10, 1 );

		if ( ! empty( $preview_scripts ) || ! empty( $preview_styles ) ) {
			add_action( 'elementor/preview/enqueue_styles', static function() use ( $preview_scripts, $preview_styles ) {
				foreach ( $preview_styles as $style ) {
					wp_enqueue_style( $style );
				}
				foreach ( $preview_scripts as $script ) {
					wp_enqueue_script( $script );
				}
			} );
		}

		if ( ! self::$editor_hooked ) {
			self::$editor_hooked = true;
			add_action( 'elementor/editor/after_enqueue_scripts', [ __CLASS__, 'enqueue_editor_controls_script' ] );
			add_action( 'elementor/editor/after_enqueue_styles', [ __CLASS__, 'enqueue_editor_section_styles' ], 20 );
		}
	}

	/**
	 * Enqueue the shared editor script registering native Atomic controls in controlsRegistry.
	 *
	 * @since 3.3.0
	 */
	public static function enqueue_editor_controls_script(): void {
		if ( wp_script_is( 'pp-editor-atomic-controls', 'enqueued' ) ) {
			return;
		}

		$is_debug = \PowerpackElementsLite\Classes\PP_Helper::is_script_debug();
		$suffix   = $is_debug ? '' : '.min';
		$path     = $is_debug ? 'assets/js/' : 'assets/js/min/';

		wp_enqueue_script(
			'pp-editor-atomic-controls',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'editor-atomic-controls' . $suffix . '.js',
			[
				'react',
				'wp-i18n',
				'elementor-v2-icons',
				'elementor-v2-editor-ui',
				'elementor-v2-editor-editing-panel',
				'elementor-v2-editor-controls',
				'elementor-v2-editor-props',
			],
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_set_script_translations( 'pp-editor-atomic-controls', 'powerpack-lite-for-elementor', POWERPACK_ELEMENTS_LITE_PATH . 'languages' );

		wp_add_inline_script(
			'pp-editor-atomic-controls',
			'window.ppAtomicStyleSections = ' . wp_json_encode( self::get_style_sections_config() ) . ';',
			'before'
		);
	}

	/**
	 * Attach PowerPack section heading logo/label styles for Atomic Elements in the editor.
	 *
	 * @since 3.3.0
	 */
	public static function enqueue_editor_section_styles(): void {
		// Elementor labels each panel section "{title} section", with " section" untranslated,
		// so match the same translated titles the adapters give their sections.
		$titles = [
			esc_html__( 'Display Conditions', 'powerpack-lite-for-elementor' ),
			esc_html__( 'Background Effects', 'powerpack-lite-for-elementor' ),
			esc_html__( 'Wrapper Link', 'powerpack-lite-for-elementor' ),
			esc_html__( 'Custom Cursor', 'powerpack-lite-for-elementor' ),
			esc_html__( 'Animated Gradient Background', 'powerpack-lite-for-elementor' ),
			esc_html__( 'Tooltip', 'powerpack-lite-for-elementor' ),
		];

		$targets = implode(
			', ',
			array_map(
				static function( $title ) {
					return '[aria-label="' . addcslashes( $title . ' section', '"\\' ) . '"] .MuiListItemText-root .MuiTypography-root::before';
				},
				$titles
			)
		);

		// Lite has no white label settings, so the PowerPack icon is always shown.
		$css = $targets . '{content:"\\f038";font-family:"ppicons";color:#4949D7;font-size:14px;font-weight:normal;line-height:1;margin-inline-end:6px;vertical-align:-2px;}';

		wp_add_inline_style( 'powerpack-editor', $css );
	}

	/**
	 * Build an extension's prop definitions once per request.
	 *
	 * Elementor does not memoise get_props_schema(): every call, and every
	 * get_atomic_setting() call, re-runs the props-schema filter for the whole
	 * schema. Building the extension's props on each run was most of PowerPack's
	 * render cost, so the built props are reused.
	 *
	 * @since 3.3.0
	 *
	 * @param string   $id      Extension key.
	 * @param callable $builder Returns the extension's props, keyed by prop name.
	 * @return array
	 */
	public static function cached_props( string $id, callable $builder ): array {
		if ( ! isset( self::$props_cache[ $id ] ) ) {
			self::$props_cache[ $id ] = (array) call_user_func( $builder );
		}

		return self::$props_cache[ $id ];
	}

	/**
	 * Whether an Atomic element has a boolean switch turned on, read from its raw settings.
	 *
	 * Every extension checks its switch on every element of every page, so this
	 * skips the schema and the props resolver entirely. Switches are plain
	 * booleans ({ "$$type": "boolean", "value": true }); they take no dynamic tags.
	 *
	 * @since 3.3.0
	 *
	 * @param object $element Element instance.
	 * @param string $key     Setting name.
	 * @return bool
	 */
	public static function is_enabled( $element, string $key ): bool {
		if ( ! is_object( $element ) || ! method_exists( $element, 'get_atomic_setting' ) || ! method_exists( $element, 'get_settings' ) ) {
			return false;
		}

		$value = $element->get_settings( $key );

		if ( is_array( $value ) && array_key_exists( 'value', $value ) ) {
			$value = $value['value'];
		}

		return true === $value || 'yes' === $value;
	}

	/**
	 * Resolve one Atomic setting, like Has_Atomic_Base::get_atomic_setting().
	 *
	 * get_atomic_setting() rebuilds the element's whole props schema on every
	 * call. This fetches each element class's schema once per request, then
	 * resolves the single prop the same way Elementor does.
	 *
	 * @since 3.3.0
	 *
	 * @param object $element Atomic element instance.
	 * @param string $key     Setting name.
	 * @return mixed Resolved value, or null.
	 */
	public static function setting( $element, string $key ) {
		$resolver = '\Elementor\Modules\AtomicWidgets\PropsResolver\Render_Props_Resolver';

		if ( ! class_exists( $resolver ) || ! is_callable( [ $element, 'get_props_schema' ] ) ) {
			return $element->get_atomic_setting( $key );
		}

		$class = get_class( $element );

		if ( ! isset( self::$schema_cache[ $class ] ) ) {
			self::$schema_cache[ $class ] = $element::get_props_schema();
		}

		$schema = self::$schema_cache[ $class ];

		if ( ! isset( $schema[ $key ] ) ) {
			return null;
		}

		$props    = $element->get_settings();
		$resolved = $resolver::for_settings()->resolve(
			[ $key => $schema[ $key ] ],
			[ $key => $props[ $key ] ?? null ]
		);

		return $resolved[ $key ] ?? null;
	}

	/**
	 * Whether an Atomic element is a layout container (Div Block, Flexbox, Grid).
	 *
	 * Background-type extensions attach only to sections and containers in the
	 * classic editor; this keeps them off Atomic widgets and the inner parts of
	 * compound elements (list markers, tab items, accordion icons ...).
	 *
	 * @since 3.3.0
	 *
	 * @param object $element Atomic element instance.
	 * @return bool
	 */
	public static function is_layout_container( $element ): bool {
		if ( ! is_object( $element ) || ! method_exists( $element, 'get_type' ) ) {
			return false;
		}

		return in_array( $element->get_type(), self::get_layout_container_types(), true );
	}

	/**
	 * Atomic element types treated as layout containers.
	 *
	 * @since 3.3.0
	 *
	 * @return string[]
	 */
	public static function get_layout_container_types(): array {
		/**
		 * Filters the Atomic element types treated as layout containers.
		 *
		 * @since 3.3.0
		 *
		 * @param string[] $types Atomic element types.
		 */
		return array_values( (array) apply_filters( 'powerpack_atomic_layout_container_types', [ 'e-div-block', 'e-flexbox', 'e-grid' ] ) );
	}

	/**
	 * Register a section to show in the Style tab of Atomic layout containers.
	 *
	 * Atomic Elements build the Style tab from class-based style props, so
	 * element settings cannot be placed there from PHP. Registered sections are
	 * passed to the editor script, which injects them into the Style tab and
	 * renders each control with Elementor's own SettingsControl, so they stay
	 * bound to the element's settings exactly as they would in the General tab.
	 *
	 * @since 3.3.0
	 *
	 * @param callable $builder Returns an Atomic Controls\Section, or null.
	 */
	public static function register_style_section( callable $builder ): void {
		self::$style_section_builders[] = $builder;
	}

	/**
	 * Serialize the registered Style tab sections for the editor script.
	 *
	 * @since 3.3.0
	 *
	 * @return array[]
	 */
	private static function get_style_sections_config(): array {
		$types    = self::get_layout_container_types();
		$sections = [];

		foreach ( self::$style_section_builders as $builder ) {
			$section = call_user_func( $builder );

			if ( ! $section instanceof \JsonSerializable ) {
				continue;
			}

			$data = $section->jsonSerialize();

			if ( empty( $data['value']['id'] ) || empty( $data['value']['items'] ) ) {
				continue;
			}

			$sections[] = [
				'id'      => (string) $data['value']['id'],
				'title'   => (string) $data['value']['label'],
				'types'   => $types,
				'section' => $data,
			];
		}

		return $sections;
	}

	/**
	 * Get the ID an Atomic element prints in its data-interaction-id attribute.
	 *
	 * Atomic widgets expose get_interaction_id() publicly, but Atomic_Element_Base
	 * (Div Block, Flexbox, ...) declares it protected, so method_exists() alone
	 * would let a call through that fatals. Falls back to the element ID.
	 *
	 * @since 3.3.0
	 *
	 * @param object $element Atomic element instance.
	 * @return string
	 */
	public static function get_interaction_id( $element ): string {
		$id = method_exists( $element, 'get_id' ) ? (string) $element->get_id() : '';

		if ( is_callable( [ $element, 'get_interaction_id' ] ) ) {
			return (string) $element->get_interaction_id();
		}

		return $id;
	}

	/**
	 * Build a Union_Prop_Type combining a primary prop class with a fallback prop instance.
	 *
	 * @since 3.3.0
	 */
	public static function union_schema( string $primary_class, $fallback_prop ) {
		$union_class = '\Elementor\Modules\AtomicWidgets\PropTypes\Union_Prop_Type';
		if ( class_exists( $union_class ) && class_exists( $primary_class ) ) {
			return $union_class::make()
				->add_prop_type( $primary_class::make() )
				->add_prop_type( $fallback_prop );
		}
		return class_exists( $primary_class ) ? $primary_class::make() : $fallback_prop;
	}

	/**
	 * Build a color schema supporting both Color_Prop_Type and String_Prop_Type.
	 *
	 * @since 3.3.0
	 */
	public static function color_schema() {
		$color_class = '\Elementor\Modules\AtomicWidgets\PropTypes\Color_Prop_Type';
		$str_class   = '\Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type';
		return self::union_schema( $color_class, $str_class::make() );
	}

	/**
	 * Build a font family schema supporting both Font_Family_Prop_Type and String_Prop_Type.
	 *
	 * Elementor's Font Family control always writes a `font-family` value, whatever prop type it
	 * is given, so a plain string schema fails validation and the page cannot be saved. String
	 * stays accepted for values stored before. Both resolve to the plain font name.
	 *
	 * @since 3.3.0
	 */
	public static function font_family_schema() {
		$font_class = '\Elementor\Modules\AtomicWidgets\PropTypes\Font_Family_Prop_Type';
		$str_class  = '\Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type';
		return self::union_schema( $font_class, $str_class::make() );
	}

	/**
	 * Build an AND dependency rule from an array of [ path, operator, value ] conditions.
	 *
	 * @since 3.3.0
	 */
	public static function dependency_and( array $conditions ) {
		$dep_mgr_class = '\Elementor\Modules\AtomicWidgets\PropDependencies\Manager';
		$mgr           = $dep_mgr_class::make( $dep_mgr_class::RELATION_AND );

		foreach ( $conditions as $cond ) {
			$mgr->where( [
				'operator' => $cond['operator'] ?? 'eq',
				'path'     => (array) $cond['path'],
				'value'    => $cond['value'],
				'effect'   => $cond['effect'] ?? 'hide',
			] );
		}

		return $mgr->get();
	}

	/**
	 * Create a native Atomic ColorControl (with Text_Control fallback).
	 *
	 * @since 3.3.0
	 */
	public static function color_control( string $bind, string $label, string $placeholder = '' ) {
		$base_ctrl = '\Elementor\Modules\AtomicWidgets\Controls\Base\Atomic_Control_Base';
		$text_ctrl = '\Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control';

		if ( class_exists( $base_ctrl ) ) {
			$ctrl = Controls\PP_Atomic_Color_Control::bind_to( $bind )->set_label( $label );
			if ( '' !== $placeholder ) {
				$ctrl->set_placeholder( $placeholder );
			}
			return $ctrl;
		}

		return $text_ctrl::bind_to( $bind )->set_label( $label )->set_placeholder( $placeholder );
	}

	/**
	 * Create a native Atomic UI control wrapper (with fallback control).
	 *
	 * @since 3.3.0
	 */
	public static function ui_control( string $bind, string $label, string $type, $fallback_ctrl, array $props = [] ) {
		$base_ctrl = '\Elementor\Modules\AtomicWidgets\Controls\Base\Atomic_Control_Base';

		if ( class_exists( $base_ctrl ) ) {
			return Controls\PP_Atomic_UI_Control::bind_to( $bind )
				->set_label( $label )
				->set_control_type( $type )
				->set_control_props( $props );
		}

		return $fallback_ctrl::bind_to( $bind )->set_label( $label );
	}

	/**
	 * Sanitize a CSS property value string.
	 *
	 * @since 3.3.0
	 */
	public static function sanitize_css( $val ): string {
		return (string) preg_replace( '/[^#a-zA-Z0-9(),.\s%-]/', '', (string) $val );
	}

	/**
	 * Format a Size_Prop_Type array into a CSS length string.
	 *
	 * @since 3.3.0
	 */
	public static function format_size( $val, string $default_unit = 'px' ): string {
		if ( ! is_array( $val ) || ! isset( $val['size'] ) || '' === $val['size'] || null === $val['size'] ) {
			return '';
		}

		$unit = isset( $val['unit'] ) ? (string) $val['unit'] : '';

		if ( 'auto' === $unit ) {
			return 'auto';
		}

		// Elementor's "custom" unit holds a free-form expression in `size`.
		if ( 'custom' === $unit ) {
			// Allow calc() operators, but never a comment opener/closer that would swallow later rules.
			$expr = (string) preg_replace( '/[^#a-zA-Z0-9(),.\s%+*\/-]/', '', (string) $val['size'] );
			return trim( str_replace( [ '/*', '*/' ], '', $expr ) );
		}

		if ( ! is_numeric( $val['size'] ) ) {
			return '';
		}

		// The unit is printed into a <style> block, where esc_attr() would not stop `;}`.
		if ( ! in_array( $unit, self::SIZE_UNITS, true ) ) {
			$unit = $default_unit;
		}

		return floatval( $val['size'] ) . $unit;
	}

	/**
	 * Format a 4-side/corner prop array (Dimensions, Border_Width, Border_Radius) into CSS shorthand.
	 *
	 * @since 3.3.0
	 */
	public static function format_four_sides( $val, array $keys, string $default_val = '0px' ): string {
		if ( ! is_array( $val ) ) {
			return '';
		}
		if ( isset( $val['size'] ) ) {
			return self::format_size( $val, 'px' );
		}
		$parts   = [];
		$has_any = false;
		foreach ( $keys as $key ) {
			$formatted = isset( $val[ $key ] ) ? self::format_size( $val[ $key ], 'px' ) : '';
			if ( '' !== $formatted ) {
				$has_any = true;
			}
			$parts[] = '' !== $formatted ? $formatted : $default_val;
		}
		return $has_any ? implode( ' ', $parts ) : '';
	}

	/**
	 * Format a Box_Shadow_Prop_Type array (or legacy string) into CSS box-shadow value.
	 *
	 * @since 3.3.0
	 */
	public static function format_box_shadow( $val ): string {
		if ( is_string( $val ) ) {
			return self::sanitize_css( trim( $val ) );
		}
		if ( ! is_array( $val ) || empty( $val ) ) {
			return '';
		}
		$shadows = [];
		foreach ( $val as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$h   = ! empty( $item['hOffset'] ) ? ( self::format_size( $item['hOffset'], 'px' ) ?: '0px' ) : '0px';
			$v   = ! empty( $item['vOffset'] ) ? ( self::format_size( $item['vOffset'], 'px' ) ?: '0px' ) : '0px';
			$b   = ! empty( $item['blur'] ) ? ( self::format_size( $item['blur'], 'px' ) ?: '10px' ) : '10px';
			$s   = ! empty( $item['spread'] ) ? ( self::format_size( $item['spread'], 'px' ) ?: '0px' ) : '0px';
			$c   = self::sanitize_css( $item['color'] ?? 'rgba(0, 0, 0, 1)' );
			$pos = ( isset( $item['position'] ) && 'inset' === $item['position'] ) ? 'inset ' : '';
			$shadows[] = $pos . $h . ' ' . $v . ' ' . $b . ' ' . $s . ' ' . $c;
		}
		return implode( ', ', $shadows );
	}
}
