<?php
namespace PowerpackElementsLite\Extensions\Animated_Gradient_Background;

use PowerpackElementsLite\Extensions\Atomic\Atomic_Bridge;
use PowerpackElementsLite\Extensions\Display_Conditions\Key_Value_Array_Prop_Type;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor v4 Atomic Elements adapter for Animated Gradient Background Extension.
 *
 * @since 3.3.0
 */
class Atomic_Adapter {
	private string $section_name;

	/**
	 * Set up the adapter for the extension's controls section.
	 *
	 * @since 3.3.0
	 */
	public function __construct( string $section_name ) {
		$this->section_name = $section_name;
	}

	/**
	 * Register Animated Gradient Background props in Atomic Elements schema.
	 *
	 * @since 3.3.0
	 */
	private function build_props( array $schema ): array {
		if ( isset( $schema['pp_animated_gradient_bg_enable'] ) ) {
			return $schema;
		}

		$bool_prop  = '\Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type';
		$num_prop   = '\Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type';
		$size_prop  = '\Elementor\Modules\AtomicWidgets\PropTypes\Size_Prop_Type';
		$attrs_prop = '\Elementor\Modules\AtomicWidgets\PropTypes\Attributes_Prop_Type';

		if ( ! class_exists( $bool_prop ) || ! class_exists( $num_prop ) || ! class_exists( $size_prop ) ) {
			return $schema;
		}

		$enabled_dep = Atomic_Bridge::dependency_and( [
			[ 'path' => [ 'pp_animated_gradient_bg_enable' ], 'value' => true ],
		] );

		$schema['pp_animated_gradient_bg_enable'] = $bool_prop::make()->default( false );

		$schema['pp_animated_gradient_bg_angle'] = Atomic_Bridge::union_schema(
			$num_prop,
			$size_prop::make()->units( [ 'deg' ] )->default_unit( 'deg' )
		)
			->default( [
				'$$type' => 'number',
				'value'  => -45,
			] )
			->set_dependencies( $enabled_dep );

		$schema['pp_animated_gradient_bg_speed'] = $num_prop::make()
			->default( 15 )
			->set_dependencies( $enabled_dep );

		if ( class_exists( $attrs_prop ) ) {
			$color_list_prop = class_exists( '\PowerpackElementsLite\Extensions\Display_Conditions\Key_Value_Array_Prop_Type' )
				? Atomic_Bridge::union_schema( $attrs_prop, Key_Value_Array_Prop_Type::make() )
				: $attrs_prop::make();

			$schema['pp_animated_gradient_bg_color_list'] = $color_list_prop
				->default( [
					'$$type' => 'attributes',
					'value'  => [
						[
							'$$type' => 'key-value',
							'value'  => [
								'key'   => [ '$$type' => 'string', 'value' => 'color' ],
								'value' => [ '$$type' => 'string', 'value' => '#F6AD1F' ],
							],
						],
						[
							'$$type' => 'key-value',
							'value'  => [
								'key'   => [ '$$type' => 'string', 'value' => 'color' ],
								'value' => [ '$$type' => 'string', 'value' => '#F7496A' ],
							],
						],
						[
							'$$type' => 'key-value',
							'value'  => [
								'key'   => [ '$$type' => 'string', 'value' => 'color' ],
								'value' => [ '$$type' => 'string', 'value' => '#565AD8' ],
							],
						],
					],
				] )
				->set_dependencies( $enabled_dep );
		}

		// Legacy color props kept in schema for backward compatibility with saved elements.
		$schema['pp_animated_gradient_bg_color_1'] = Atomic_Bridge::color_schema()
			->set_dependencies( $enabled_dep );

		$schema['pp_animated_gradient_bg_color_2'] = Atomic_Bridge::color_schema()
			->set_dependencies( $enabled_dep );

		$schema['pp_animated_gradient_bg_color_3'] = Atomic_Bridge::color_schema()
			->set_dependencies( $enabled_dep );

		return $schema;
	}

	/**
	 * General tab controls. The section is shown in the Style tab instead, see get_style_section().
	 *
	 * @since 3.3.0
	 */
	public function filter_controls( array $controls, $element ): array {
		return $controls;
	}

	/**
	 * Build the Animated Gradient Background section for the Atomic Style tab.
	 *
	 * @since 3.3.0
	 *
	 * @return object|null Atomic Controls\Section.
	 */
	public function get_style_section() {
		$built = $this->append_section( [] );

		return $built[0] ?? null;
	}

	/**
	 * Append the Animated Gradient Background section & native Atomic controls.
	 *
	 * @since 3.3.0
	 *
	 * @param array $controls Existing controls.
	 * @return array
	 */
	private function append_section( array $controls ): array {
		$section_class   = '\Elementor\Modules\AtomicWidgets\Controls\Section';
		$switch_ctrl     = '\Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control';
		$number_ctrl     = '\Elementor\Modules\AtomicWidgets\Controls\Types\Number_Control';
		$size_ctrl       = '\Elementor\Modules\AtomicWidgets\Controls\Types\Size_Control';
		$repeatable_ctrl = '\Elementor\Modules\AtomicWidgets\Controls\Types\Repeatable_Control';

		if ( ! class_exists( $switch_ctrl ) || ! class_exists( $size_ctrl ) ) {
			return $controls;
		}

		foreach ( $controls as $item ) {
			if ( $item instanceof $section_class && $this->section_name === $item->get_id() ) {
				return $controls;
			}
		}

		$angle_control = class_exists( $number_ctrl )
			? $number_ctrl::bind_to( 'pp_animated_gradient_bg_angle' )
				->set_label( esc_html__( 'Angle (deg)', 'powerpack-lite-for-elementor' ) )
				->set_min( -45 )
				->set_max( 180 )
				->set_step( 2 )
			: $size_ctrl::bind_to( 'pp_animated_gradient_bg_angle' )
				->set_label( esc_html__( 'Angle', 'powerpack-lite-for-elementor' ) )
				->set_variant( 'angle' )
				->set_units( [ 'deg' ] )
				->set_default_unit( 'deg' );

		$items = [
			$switch_ctrl::bind_to( 'pp_animated_gradient_bg_enable' )
				->set_label( esc_html__( 'Enable Animated Gradient Background', 'powerpack-lite-for-elementor' ) ),
			$angle_control,
			class_exists( $number_ctrl )
				? $number_ctrl::bind_to( 'pp_animated_gradient_bg_speed' )
					->set_label( esc_html__( 'Animation Duration (s)', 'powerpack-lite-for-elementor' ) )
					->set_min( 1 )
					->set_max( 120 )
					->set_step( 1 )
				: $size_ctrl::bind_to( 'pp_animated_gradient_bg_speed' )
					->set_label( esc_html__( 'Animation Duration (s)', 'powerpack-lite-for-elementor' ) ),
		];

		if ( class_exists( $repeatable_ctrl ) ) {
			$items[] = $repeatable_ctrl::bind_to( 'pp_animated_gradient_bg_color_list' )
				->set_repeaterLabel( esc_html__( 'Color', 'powerpack-lite-for-elementor' ) )
				->set_placeholder( esc_html__( 'Color', 'powerpack-lite-for-elementor' ) )
				->set_prop_key( 'attributes' )
				->set_child_control_type( 'pp-gradient-color' )
				->set_child_control_props( [
					'label' => esc_html__( 'Add Color', 'powerpack-lite-for-elementor' ),
				] )
				->set_initialValues( (object) [
					'key'   => [ '$$type' => 'string', 'value' => 'color' ],
					'value' => [ '$$type' => 'string', 'value' => '#F6AD1F' ],
				] )
				->set_patternLabel( 'Color ${value.value.value}' )
				->set_is_sortable( true )
				->hide_toggle();
		} else {
			$items[] = Atomic_Bridge::color_control( 'pp_animated_gradient_bg_color_1', esc_html__( 'Color 1', 'powerpack-lite-for-elementor' ), '#F6AD1F' );
			$items[] = Atomic_Bridge::color_control( 'pp_animated_gradient_bg_color_2', esc_html__( 'Color 2', 'powerpack-lite-for-elementor' ), '#F7496A' );
			$items[] = Atomic_Bridge::color_control( 'pp_animated_gradient_bg_color_3', esc_html__( 'Color 3', 'powerpack-lite-for-elementor' ), '#565AD8' );
		}

		$controls[] = $section_class::make()
			->set_id( $this->section_name )
			->set_label( esc_html__( 'Animated Gradient Background', 'powerpack-lite-for-elementor' ) )
			->set_items( $items );

		return $controls;
	}

	/**
	 * Render Animated Gradient Background marker for Atomic Elements.
	 *
	 * @since 3.3.0
	 */
	public function render( $element ): void {
		if ( ! is_object( $element ) || ! method_exists( $element, 'get_atomic_setting' ) || ! Atomic_Bridge::is_layout_container( $element ) ) {
			return;
		}

		$enabled = Atomic_Bridge::is_enabled( $element, 'pp_animated_gradient_bg_enable' );
		if ( true !== $enabled && 'yes' !== $enabled ) {
			return;
		}

		wp_enqueue_style( 'pp-extensions' );
		wp_enqueue_script( 'pp-animated-gradient-bg' );

		$id    = method_exists( $element, 'get_id' ) ? (string) $element->get_id() : '';
		$angle = Atomic_Bridge::setting( $element, 'pp_animated_gradient_bg_angle' );
		if ( is_numeric( $angle ) ) {
			$deg = (float) $angle;
		} elseif ( is_array( $angle ) && isset( $angle['size'] ) && '' !== $angle['size'] ) {
			$deg = (float) $angle['size'];
		} else {
			$deg = -45;
		}

		$colors     = [];
		$color_list = Atomic_Bridge::setting( $element, 'pp_animated_gradient_bg_color_list' );
		if ( is_array( $color_list ) ) {
			foreach ( $color_list as $item ) {
				if ( is_array( $item ) && isset( $item['value'] ) ) {
					$raw_color = is_array( $item['value'] ) && isset( $item['value']['value'] )
						? (string) $item['value']['value']
						: (string) $item['value'];
					$clean = Atomic_Bridge::sanitize_css( $raw_color );
					if ( '' !== $clean ) {
						$colors[] = $clean;
					}
				}
			}
		}

		if ( empty( $colors ) ) {
			$c1 = Atomic_Bridge::sanitize_css( Atomic_Bridge::setting( $element, 'pp_animated_gradient_bg_color_1' ) ?? '' ) ?: '#F6AD1F';
			$c2 = Atomic_Bridge::sanitize_css( Atomic_Bridge::setting( $element, 'pp_animated_gradient_bg_color_2' ) ?? '' ) ?: '#F7496A';
			$c3 = Atomic_Bridge::sanitize_css( Atomic_Bridge::setting( $element, 'pp_animated_gradient_bg_color_3' ) ?? '' ) ?: '#565AD8';
			$colors = [ $c1, $c2, $c3 ];
		}
		$speed = Atomic_Bridge::setting( $element, 'pp_animated_gradient_bg_speed' );
		$dur   = ( is_numeric( $speed ) && (float) $speed > 0 ) ? (float) $speed : 15;
		?>
		<span class="pp-atomic-animated-gradient-data"
			data-pp-animated-gradient-atomic="<?php echo esc_attr( $id ); ?>"
			data-angle="<?php echo esc_attr( $deg . 'deg' ); ?>"
			data-color="<?php echo esc_attr( implode( ',', $colors ) ); ?>"
			data-speed="<?php echo esc_attr( $dur . 's' ); ?>"
			style="display:none;"></span>
		<?php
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
		if ( isset( $schema['pp_animated_gradient_bg_enable'] ) ) {
			return $schema;
		}

		return array_merge(
			$schema,
			Atomic_Bridge::cached_props( 'animated_gradient_bg', function() {
				return $this->build_props( [] );
			} )
		);
	}
}
