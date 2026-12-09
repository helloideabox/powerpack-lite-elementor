<?php
namespace PowerpackElementsLite\Extensions\Display_Conditions;

use PowerpackElementsLite\Extensions\Atomic\Atomic_Bridge;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor v4 Atomic Elements adapter for Display Conditions Extension.
 * Full parity with PowerPack's Display Conditions module (all 50+ conditions,
 * All/Any relation, and Output HTML option).
 *
 * @since 3.3.0
 */
class Atomic_Adapter {
	private string $section_name;

	/**
	 * Per-render visibility decisions, keyed by spl_object_id() of the element.
	 *
	 * @since 3.3.0
	 * @var array<int, array{visible: bool, wrapped: bool}>
	 */
	private array $decisions = [];

	/**
	 * Set up the adapter for the extension's controls section.
	 *
	 * @since 3.3.0
	 */
	public function __construct( string $section_name ) {
		$this->section_name = $section_name;
	}

	/**
	 * Register Display Conditions props in Atomic Elements schema.
	 *
	 * @since 3.3.0
	 */
	private function build_props( array $schema ): array {
		if ( isset( $schema['pp_display_conditions_enable'] ) ) {
			return $schema;
		}

		$bool_prop  = '\Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type';
		$str_prop   = '\Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type';
		$attrs_prop = '\Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type';

		if ( ! class_exists( $bool_prop ) || ! class_exists( $str_prop ) ) {
			return $schema;
		}

		$enabled_dep = Atomic_Bridge::dependency_and( [
			[ 'path' => [ 'pp_display_conditions_enable' ], 'value' => true ],
		] );

		$schema['pp_display_conditions_enable'] = $bool_prop::make()->default( false );

		$schema['pp_display_conditions_output'] = Atomic_Bridge::union_schema(
			$bool_prop,
			$str_prop::make()
		)->set_dependencies( $enabled_dep );

		$schema['pp_display_conditions_relation'] = $str_prop::make()
			->enum( [ 'all', 'any' ] )
			->default( 'all' )
			->set_dependencies( $enabled_dep );

		if ( class_exists( $attrs_prop ) ) {
			$schema['pp_display_conditions'] = class_exists( '\PowerpackElementsLite\Extensions\Display_Conditions\Key_Value_Array_Prop_Type' )
				? Atomic_Bridge::union_schema( $attrs_prop, Key_Value_Array_Prop_Type::make() )->set_dependencies( $enabled_dep )
				: $attrs_prop::make()->set_dependencies( $enabled_dep );
		}

		return $schema;
	}

	/**
	 * Append Display Conditions section & native Atomic controls to Atomic Elements.
	 *
	 * @since 3.3.0
	 */
	public function filter_controls( array $controls, $element ): array {
		$section_class   = '\Elementor\Modules\AtomicWidgets\Controls\Section';
		$switch_ctrl     = '\Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control';
		$select_ctrl     = '\Elementor\Modules\AtomicWidgets\Controls\Types\Select_Control';
		$toggle_ctrl     = '\Elementor\Modules\AtomicWidgets\Controls\Types\Toggle_Control';
		$repeatable_ctrl = '\Elementor\Modules\AtomicWidgets\Controls\Types\Repeatable_Control';

		if ( ! class_exists( $switch_ctrl ) || ! class_exists( $select_ctrl ) ) {
			return $controls;
		}

		foreach ( $controls as $item ) {
			if ( $item instanceof $section_class && $this->section_name === $item->get_id() ) {
				return $controls;
			}
		}

		$relation_control = class_exists( $toggle_ctrl )
			? $toggle_ctrl::bind_to( 'pp_display_conditions_relation' )
				->set_label( esc_html__( 'Display on', 'powerpack-lite-for-elementor' ) )
				->add_options( [
					'all' => [ 'title' => esc_html__( 'All met', 'powerpack-lite-for-elementor' ) ],
					'any' => [ 'title' => esc_html__( 'Any met', 'powerpack-lite-for-elementor' ) ],
				] )
				->set_size( 'tiny' )
				->set_exclusive( true )
				->set_convert_options( true )
			: $select_ctrl::bind_to( 'pp_display_conditions_relation' )
				->set_label( esc_html__( 'Display on', 'powerpack-lite-for-elementor' ) )
				->set_options( [
					[ 'value' => 'all', 'label' => esc_html__( 'All conditions met', 'powerpack-lite-for-elementor' ) ],
					[ 'value' => 'any', 'label' => esc_html__( 'Any condition met', 'powerpack-lite-for-elementor' ) ],
				] );

		$items = [
			$switch_ctrl::bind_to( 'pp_display_conditions_enable' )
				->set_label( esc_html__( 'Display Conditions', 'powerpack-lite-for-elementor' ) ),
			$switch_ctrl::bind_to( 'pp_display_conditions_output' )
				->set_label( esc_html__( 'Output HTML', 'powerpack-lite-for-elementor' ) ),
			$relation_control,
		];

		if ( class_exists( $repeatable_ctrl ) ) {
			$items[] = $repeatable_ctrl::bind_to( 'pp_display_conditions' )
				->set_repeaterLabel( esc_html__( 'Conditions', 'powerpack-lite-for-elementor' ) )
				->set_placeholder( esc_html__( 'Condition', 'powerpack-lite-for-elementor' ) )
				->set_prop_key( 'attributes' )
				->set_child_control_type( 'pp-display-condition' )
				->set_child_control_props( [
					'conditions' => Conditions_Metadata::get_list(),
				] )
				->set_initialValues( (object) [
					'key'   => [ '$$type' => 'string', 'value' => 'authentication' ],
					'value' => [ '$$type' => 'string', 'value' => wp_json_encode( [ 'op' => 'is', 'val' => 'authenticated', 'name' => '' ] ) ],
				] )
				->set_patternLabel( '${value.key.value}' )
				->hide_toggle();
		}

		$controls[] = $section_class::make()
			->set_id( $this->section_name )
			->set_label( esc_html__( 'Display Conditions', 'powerpack-lite-for-elementor' ) )
			->set_items( $items );

		return $controls;
	}

	/**
	 * Evaluate the display conditions before the element prints anything.
	 *
	 * Atomic widgets have no wrapper and their markup is already rendered by the
	 * time `should_render` runs, so a hidden-but-output element cannot get a class
	 * added to it. Instead it is wrapped in `.pp-visibility-hidden` (the class the
	 * classic module uses), opened here and closed in render(). Deciding per
	 * render keeps Loop items independent of each other.
	 *
	 * @since 3.3.0
	 *
	 * @param object $element Element about to render.
	 * @return bool Whether a decision was stored, i.e. should_render must be consulted.
	 */
	public function before_render( $element ): bool {
		$visible = $this->evaluate( $element );

		if ( null === $visible ) {
			return false;
		}

		$output = Atomic_Bridge::setting( $element, 'pp_display_conditions_output' );
		$wrap   = ! $visible && ( true === $output || 'yes' === $output );

		$this->decisions[ spl_object_id( $element ) ] = [
			'visible' => $visible,
			'wrapped' => $wrap,
		];

		if ( $wrap ) {
			echo '<div class="pp-visibility-hidden">';
		}

		return true;
	}

	/**
	 * Drop Atomic Elements whose display conditions fail, unless Output HTML is on.
	 *
	 * @since 3.3.0
	 */
	public function should_render( bool $should_render, $element ): bool {
		if ( ! $should_render || ! is_object( $element ) ) {
			return $should_render;
		}

		$key = spl_object_id( $element );

		if ( ! isset( $this->decisions[ $key ] ) ) {
			return $should_render;
		}

		$decision = $this->decisions[ $key ];

		return $decision['visible'] || $decision['wrapped'];
	}

	/**
	 * Close the `.pp-visibility-hidden` wrapper opened in before_render().
	 *
	 * @since 3.3.0
	 */
	public function render( $element ): void {
		if ( ! is_object( $element ) ) {
			return;
		}

		$key = spl_object_id( $element );

		if ( ! empty( $this->decisions[ $key ]['wrapped'] ) ) {
			echo '</div>';
		}

		unset( $this->decisions[ $key ] );
	}

	/**
	 * Evaluate an Atomic Element's display conditions with PowerPack's condition classes.
	 *
	 * @since 3.3.0
	 *
	 * @param object $element Element to check.
	 * @return bool|null Whether the element passes, or null when conditions do not apply.
	 */
	private function evaluate( $element ): ?bool {
		if ( ! is_object( $element ) || ! method_exists( $element, 'get_atomic_setting' ) ) {
			return null;
		}

		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return null;
		}

		$enabled = Atomic_Bridge::is_enabled( $element, 'pp_display_conditions_enable' );
		if ( true !== $enabled && 'yes' !== $enabled ) {
			return null;
		}

		$raw_conditions = method_exists( $element, 'get_settings' ) ? $element->get_settings( 'pp_display_conditions' ) : null;
		$conditions     = ( is_array( $raw_conditions ) && isset( $raw_conditions['value'] ) && is_array( $raw_conditions['value'] ) )
			? $raw_conditions['value']
			: [];

		if ( empty( $conditions ) ) {
			return null;
		}

		$module = \PowerpackElementsLite\PowerpackLitePlugin::instance()->modules_manager->get_modules( 'display-conditions' );
		if ( ! $module || ! method_exists( $module, 'get_conditions' ) ) {
			return null;
		}

		$id       = method_exists( $element, 'get_id' ) ? (string) $element->get_id() : '';
		$relation = (string) ( Atomic_Bridge::setting( $element, 'pp_display_conditions_relation' ) ?? 'all' );
		$results  = [];

		foreach ( $conditions as $item ) {
			$parsed = Conditions_Metadata::parse_item( $item );
			if ( ! $parsed ) {
				continue;
			}
			$_condition = $module->get_conditions( $parsed['key'] );
			if ( ! $_condition ) {
				continue;
			}

			if ( method_exists( $_condition, 'set_element_id' ) ) {
				$_condition->set_element_id( $id );
			}

			$results[] = (bool) $_condition->check( $parsed['name'], $parsed['operator'], $parsed['value'] );
		}

		if ( empty( $results ) ) {
			return null;
		}

		return ( 'any' === $relation )
			? in_array( true, $results, true )
			: ! in_array( false, $results, true );
	}

	/**
	 * Add this extension's props to an Atomic element's props schema.
	 *
	 * Runs on every schema build (Elementor does not memoise them), so the props
	 * are built once per request and merged in.
	 *
	 * @since 3.3.0
	 *
	 * @param array $schema Atomic props schema.
	 * @return array
	 */
	public function filter_props_schema( array $schema ): array {
		if ( isset( $schema['pp_display_conditions_enable'] ) ) {
			return $schema;
		}

		return array_merge(
			$schema,
			Atomic_Bridge::cached_props( 'display_conditions', function() {
				return $this->build_props( [] );
			} )
		);
	}
}
