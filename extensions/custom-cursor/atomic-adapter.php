<?php
namespace PowerpackElementsLite\Extensions\Custom_Cursor;

use PowerpackElementsLite\Extensions\Atomic\Atomic_Bridge;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor v4 Atomic Elements adapter for Custom Cursor Extension.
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
	 * Register Custom Cursor props in Atomic Elements schema.
	 *
	 * @since 3.3.0
	 */
	private function build_props( array $schema ): array {
		if ( isset( $schema['pp_custom_cursor_enable'] ) ) {
			return $schema;
		}

		$bool_prop       = '\Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type';
		$str_prop        = '\Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type';
		$num_prop        = '\Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Number_Prop_Type';
		$size_prop       = '\Elementor\Modules\AtomicWidgets\PropTypes\Size_Prop_Type';
		$dimensions_prop = '\Elementor\Modules\AtomicWidgets\PropTypes\Dimensions_Prop_Type';
		$border_rad_prop = '\Elementor\Modules\AtomicWidgets\PropTypes\Border_Radius_Prop_Type';
		$border_wid_prop = '\Elementor\Modules\AtomicWidgets\PropTypes\Border_Width_Prop_Type';
		$image_prop      = '\Elementor\Modules\AtomicWidgets\PropTypes\Image_Prop_Type';

		if ( ! class_exists( $bool_prop ) || ! class_exists( $str_prop ) || ! class_exists( $size_prop ) ) {
			return $schema;
		}

		$enabled_dep = Atomic_Bridge::dependency_and( [
			[ 'path' => [ 'pp_custom_cursor_enable' ], 'value' => true ],
		] );

		$selector_dep = Atomic_Bridge::dependency_and( [
			[ 'path' => [ 'pp_custom_cursor_enable' ], 'value' => true ],
			[ 'path' => [ 'pp_custom_cursor_target' ], 'value' => 'css-selector' ],
		] );

		$text_type_dep = Atomic_Bridge::dependency_and( [
			[ 'path' => [ 'pp_custom_cursor_enable' ], 'value' => true ],
			[ 'path' => [ 'pp_custom_cursor_type' ], 'value' => 'follow-text' ],
		] );

		$image_type_dep = Atomic_Bridge::dependency_and( [
			[ 'path' => [ 'pp_custom_cursor_enable' ], 'value' => true ],
			[ 'path' => [ 'pp_custom_cursor_type' ], 'operator' => 'ne', 'value' => 'follow-text' ],
		] );

		$border_dep = Atomic_Bridge::dependency_and( [
			[ 'path' => [ 'pp_custom_cursor_enable' ], 'value' => true ],
			[ 'path' => [ 'pp_custom_cursor_type' ], 'value' => 'follow-text' ],
			[ 'path' => [ 'pp_custom_cursor_text_border_style' ], 'operator' => 'ne', 'value' => 'none' ],
		] );

		$schema['pp_custom_cursor_enable'] = $bool_prop::make()->default( false );

		$schema['pp_custom_cursor_target'] = $str_prop::make()
			->enum( [ 'container', 'css-selector' ] )
			->default( 'container' )
			->set_dependencies( $enabled_dep );

		$schema['pp_custom_cursor_css_selector'] = $str_prop::make()
			->default( '' )
			->set_dependencies( $selector_dep );

		$schema['pp_custom_cursor_type'] = $str_prop::make()
			->enum( [ 'image', 'follow-image', 'follow-text' ] )
			->default( 'image' )
			->set_dependencies( $enabled_dep );

		if ( class_exists( $image_prop ) ) {
			$schema['pp_custom_cursor_icon'] = $image_prop::make()
				->set_dependencies( $image_type_dep );
		}

		$schema['pp_custom_cursor_icon_url'] = $str_prop::make()
			->default( '' )
			->set_dependencies( $image_type_dep );

		$schema['pp_custom_cursor_text'] = $str_prop::make()
			->default( '' )
			->set_dependencies( $text_type_dep );

		$schema['pp_custom_cursor_left_offset'] = $size_prop::make()
			->units( [ 'px' ] )
			->default_unit( 'px' )
			->default( [ 'size' => 0, 'unit' => 'px' ] )
			->set_dependencies( $enabled_dep );

		$schema['pp_custom_cursor_top_offset'] = $size_prop::make()
			->units( [ 'px' ] )
			->default_unit( 'px' )
			->default( [ 'size' => 0, 'unit' => 'px' ] )
			->set_dependencies( $enabled_dep );

		// Typography controls for Follow Text.
		$schema['pp_custom_cursor_text_font_family'] = Atomic_Bridge::font_family_schema()
			->set_dependencies( $text_type_dep );

		$schema['pp_custom_cursor_text_font_size'] = $size_prop::make()
			->units( [ 'px', 'em', 'rem' ] )
			->default_unit( 'px' )
			->set_dependencies( $text_type_dep );

		$schema['pp_custom_cursor_text_font_weight'] = $str_prop::make()
			->enum( [ '', '300', '400', '500', '600', '700', '800' ] )
			->default( '' )
			->set_dependencies( $text_type_dep );

		$schema['pp_custom_cursor_text_line_height'] = $size_prop::make()
			->units( [ 'em', 'px', 'rem' ] )
			->default_unit( 'em' )
			->set_dependencies( $text_type_dep );

		$schema['pp_custom_cursor_text_letter_spacing'] = $size_prop::make()
			->units( [ 'px', 'em' ] )
			->default_unit( 'px' )
			->set_dependencies( $text_type_dep );

		$schema['pp_custom_cursor_text_text_transform'] = $str_prop::make()
			->enum( [ 'none', 'uppercase', 'lowercase', 'capitalize' ] )
			->default( 'none' )
			->set_dependencies( $text_type_dep );

		// Color & Background.
		$schema['pp_custom_cursor_text_color'] = Atomic_Bridge::color_schema()
			->set_dependencies( $text_type_dep );

		$schema['pp_custom_cursor_text_bg_color'] = Atomic_Bridge::color_schema()
			->set_dependencies( $text_type_dep );

		// Border.
		$schema['pp_custom_cursor_text_border_style'] = $str_prop::make()
			->enum( [ 'none', 'solid', 'double', 'dotted', 'dashed' ] )
			->default( 'none' )
			->set_dependencies( $text_type_dep );

		if ( class_exists( $border_wid_prop ) ) {
			$schema['pp_custom_cursor_text_border_width'] = Atomic_Bridge::union_schema(
				$border_wid_prop,
				$size_prop::make()->units( [ 'px' ] )->default_unit( 'px' )
			)->set_dependencies( $border_dep );
		} else {
			$schema['pp_custom_cursor_text_border_width'] = $size_prop::make()
				->units( [ 'px' ] )
				->default_unit( 'px' )
				->set_dependencies( $border_dep );
		}

		$schema['pp_custom_cursor_text_border_color'] = Atomic_Bridge::color_schema()
			->set_dependencies( $border_dep );

		// Border Radius & Padding.
		$schema['pp_custom_cursor_text_border_radius'] = Atomic_Bridge::union_schema(
			$border_rad_prop,
			$size_prop::make()->units( [ 'px', '%', 'em', 'rem' ] )->default_unit( 'px' )
		)->set_dependencies( $text_type_dep );

		$schema['pp_custom_cursor_text_padding'] = Atomic_Bridge::union_schema(
			$dimensions_prop,
			$size_prop::make()->units( [ 'px', '%', 'em', 'rem' ] )->default_unit( 'px' )
		)->set_dependencies( $text_type_dep );

		if ( class_exists( $num_prop ) ) {
			$schema['pp_custom_cursor_z_index'] = $num_prop::make()
				->set_dependencies( $enabled_dep );
		}

		return $schema;
	}

	/**
	 * Append Custom Cursor section & native Atomic controls to Atomic Elements.
	 *
	 * @since 3.3.0
	 */
	public function filter_controls( array $controls, $element ): array {
		$section_class = '\Elementor\Modules\AtomicWidgets\Controls\Section';
		$switch_ctrl   = '\Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control';
		$select_ctrl   = '\Elementor\Modules\AtomicWidgets\Controls\Types\Select_Control';
		$text_ctrl     = '\Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control';
		$size_ctrl     = '\Elementor\Modules\AtomicWidgets\Controls\Types\Size_Control';
		$number_ctrl   = '\Elementor\Modules\AtomicWidgets\Controls\Types\Number_Control';
		$toggle_ctrl   = '\Elementor\Modules\AtomicWidgets\Controls\Types\Toggle_Control';
		$image_ctrl    = '\Elementor\Modules\AtomicWidgets\Controls\Types\Image_Control';

		if ( ! class_exists( $switch_ctrl ) || ! class_exists( $select_ctrl ) || ! class_exists( $text_ctrl ) ) {
			return $controls;
		}

		foreach ( $controls as $item ) {
			if ( $item instanceof $section_class && $this->section_name === $item->get_id() ) {
				return $controls;
			}
		}

		$type_control = class_exists( $toggle_ctrl )
			? $toggle_ctrl::bind_to( 'pp_custom_cursor_type' )
				->set_label( esc_html__( 'Cursor Type', 'powerpack-lite-for-elementor' ) )
				->add_options( [
					'image'        => [ 'title' => esc_html__( 'Image', 'powerpack-lite-for-elementor' ) ],
					'follow-image' => [ 'title' => esc_html__( 'Follow Image', 'powerpack-lite-for-elementor' ) ],
					'follow-text'  => [ 'title' => esc_html__( 'Follow Text', 'powerpack-lite-for-elementor' ) ],
				] )
				->set_size( 'tiny' )
				->set_exclusive( true )
				->set_convert_options( true )
			: $select_ctrl::bind_to( 'pp_custom_cursor_type' )
				->set_label( esc_html__( 'Cursor Type', 'powerpack-lite-for-elementor' ) )
				->set_options( [
					[ 'value' => 'image', 'label' => esc_html__( 'Image', 'powerpack-lite-for-elementor' ) ],
					[ 'value' => 'follow-image', 'label' => esc_html__( 'Follow Image', 'powerpack-lite-for-elementor' ) ],
					[ 'value' => 'follow-text', 'label' => esc_html__( 'Follow Text', 'powerpack-lite-for-elementor' ) ],
				] );

		// Full width gives each option an equal share of the row, so the three labels fit unshortened.
		if ( method_exists( $type_control, 'set_full_width' ) ) {
			$type_control->set_full_width( true );
		}

		$icon_control = class_exists( $image_ctrl )
			? $image_ctrl::bind_to( 'pp_custom_cursor_icon' )
				->set_label( esc_html__( 'Choose Cursor Icon', 'powerpack-lite-for-elementor' ) )
			: $text_ctrl::bind_to( 'pp_custom_cursor_icon_url' )
				->set_label( esc_html__( 'Cursor Image URL', 'powerpack-lite-for-elementor' ) )
				->set_placeholder( 'https://...' );

		$border_style_control = class_exists( $toggle_ctrl )
			? $toggle_ctrl::bind_to( 'pp_custom_cursor_text_border_style' )
				->set_label( esc_html__( 'Border Type', 'powerpack-lite-for-elementor' ) )
				->add_options( [
					'none'   => [ 'title' => esc_html__( 'None', 'powerpack-lite-for-elementor' ) ],
					'solid'  => [ 'title' => esc_html__( 'Solid', 'powerpack-lite-for-elementor' ) ],
					'dotted' => [ 'title' => esc_html__( 'Dotted', 'powerpack-lite-for-elementor' ) ],
					'dashed' => [ 'title' => esc_html__( 'Dashed', 'powerpack-lite-for-elementor' ) ],
				] )
				->set_size( 'tiny' )
				->set_exclusive( true )
				->set_convert_options( true )
			: $select_ctrl::bind_to( 'pp_custom_cursor_text_border_style' )
				->set_label( esc_html__( 'Border Type', 'powerpack-lite-for-elementor' ) )
				->set_options( [
					[ 'value' => 'none', 'label' => esc_html__( 'None', 'powerpack-lite-for-elementor' ) ],
					[ 'value' => 'solid', 'label' => esc_html__( 'Solid', 'powerpack-lite-for-elementor' ) ],
					[ 'value' => 'double', 'label' => esc_html__( 'Double', 'powerpack-lite-for-elementor' ) ],
					[ 'value' => 'dotted', 'label' => esc_html__( 'Dotted', 'powerpack-lite-for-elementor' ) ],
					[ 'value' => 'dashed', 'label' => esc_html__( 'Dashed', 'powerpack-lite-for-elementor' ) ],
				] );

		$controls[] = $section_class::make()
			->set_id( $this->section_name )
			->set_label( esc_html__( 'Custom Cursor', 'powerpack-lite-for-elementor' ) )
			->set_items( [
				$switch_ctrl::bind_to( 'pp_custom_cursor_enable' )
					->set_label( esc_html__( 'Custom Cursor', 'powerpack-lite-for-elementor' ) ),
				$select_ctrl::bind_to( 'pp_custom_cursor_target' )
					->set_label( esc_html__( 'Apply On', 'powerpack-lite-for-elementor' ) )
					->set_options( [
						[ 'value' => 'container', 'label' => esc_html__( 'Current Element', 'powerpack-lite-for-elementor' ) ],
						[ 'value' => 'css-selector', 'label' => esc_html__( 'Element Class/ID', 'powerpack-lite-for-elementor' ) ],
					] ),
				$text_ctrl::bind_to( 'pp_custom_cursor_css_selector' )
					->set_label( esc_html__( 'CSS Selector', 'powerpack-lite-for-elementor' ) )
					->set_placeholder( '.my-target' ),
				$type_control,
				$icon_control,
				$text_ctrl::bind_to( 'pp_custom_cursor_text' )
					->set_label( esc_html__( 'Cursor Text', 'powerpack-lite-for-elementor' ) )
					->set_placeholder( esc_html__( 'View', 'powerpack-lite-for-elementor' ) ),
				$size_ctrl::bind_to( 'pp_custom_cursor_left_offset' )
					->set_label( esc_html__( 'Left Offset', 'powerpack-lite-for-elementor' ) )
					->set_units( [ 'px' ] )
					->set_default_unit( 'px' ),
				$size_ctrl::bind_to( 'pp_custom_cursor_top_offset' )
					->set_label( esc_html__( 'Top Offset', 'powerpack-lite-for-elementor' ) )
					->set_units( [ 'px' ] )
					->set_default_unit( 'px' ),
				Atomic_Bridge::ui_control( 'pp_custom_cursor_text_font_family', esc_html__( 'Font Family', 'powerpack-lite-for-elementor' ), 'pp-font-family', $text_ctrl ),
				$size_ctrl::bind_to( 'pp_custom_cursor_text_font_size' )
					->set_label( esc_html__( 'Font Size', 'powerpack-lite-for-elementor' ) )
					->set_units( [ 'px', 'em', 'rem' ] )
					->set_default_unit( 'px' ),
				$select_ctrl::bind_to( 'pp_custom_cursor_text_font_weight' )
					->set_label( esc_html__( 'Font Weight', 'powerpack-lite-for-elementor' ) )
					->set_options( [
						[ 'value' => '', 'label' => esc_html__( 'Default', 'powerpack-lite-for-elementor' ) ],
						[ 'value' => '300', 'label' => '300' ],
						[ 'value' => '400', 'label' => '400 (Normal)' ],
						[ 'value' => '500', 'label' => '500' ],
						[ 'value' => '600', 'label' => '600' ],
						[ 'value' => '700', 'label' => '700 (Bold)' ],
						[ 'value' => '800', 'label' => '800' ],
					] ),
				$size_ctrl::bind_to( 'pp_custom_cursor_text_line_height' )
					->set_label( esc_html__( 'Line Height', 'powerpack-lite-for-elementor' ) )
					->set_units( [ 'em', 'px', 'rem' ] )
					->set_default_unit( 'em' ),
				$size_ctrl::bind_to( 'pp_custom_cursor_text_letter_spacing' )
					->set_label( esc_html__( 'Letter Spacing', 'powerpack-lite-for-elementor' ) )
					->set_units( [ 'px', 'em' ] )
					->set_default_unit( 'px' ),
				$select_ctrl::bind_to( 'pp_custom_cursor_text_text_transform' )
					->set_label( esc_html__( 'Text Transform', 'powerpack-lite-for-elementor' ) )
					->set_options( [
						[ 'value' => 'none', 'label' => esc_html__( 'None', 'powerpack-lite-for-elementor' ) ],
						[ 'value' => 'uppercase', 'label' => esc_html__( 'Uppercase', 'powerpack-lite-for-elementor' ) ],
						[ 'value' => 'lowercase', 'label' => esc_html__( 'Lowercase', 'powerpack-lite-for-elementor' ) ],
						[ 'value' => 'capitalize', 'label' => esc_html__( 'Capitalize', 'powerpack-lite-for-elementor' ) ],
					] ),
				Atomic_Bridge::color_control( 'pp_custom_cursor_text_color', esc_html__( 'Color', 'powerpack-lite-for-elementor' ), '#ffffff' ),
				Atomic_Bridge::color_control( 'pp_custom_cursor_text_bg_color', esc_html__( 'Background', 'powerpack-lite-for-elementor' ), '#111111' ),
				$border_style_control,
				Atomic_Bridge::ui_control( 'pp_custom_cursor_text_border_width', esc_html__( 'Border Width', 'powerpack-lite-for-elementor' ), 'pp-border-width', $size_ctrl ),
				Atomic_Bridge::color_control( 'pp_custom_cursor_text_border_color', esc_html__( 'Border Color', 'powerpack-lite-for-elementor' ), '#cccccc' ),
				Atomic_Bridge::ui_control( 'pp_custom_cursor_text_border_radius', esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ), 'pp-border-radius', $size_ctrl ),
				Atomic_Bridge::ui_control( 'pp_custom_cursor_text_padding', esc_html__( 'Padding', 'powerpack-lite-for-elementor' ), 'pp-dimensions', $size_ctrl, [ 'min' => 0 ] ),
				class_exists( $number_ctrl )
					? $number_ctrl::bind_to( 'pp_custom_cursor_z_index' )
						->set_label( esc_html__( 'Z-Index', 'powerpack-lite-for-elementor' ) )
						->set_min( 0 )
						->set_step( 1 )
					: $text_ctrl::bind_to( 'pp_custom_cursor_z_index' )
						->set_label( esc_html__( 'Z-Index', 'powerpack-lite-for-elementor' ) ),
			] );

		return $controls;
	}

	/**
	 * Output custom cursor data, pointer styles included, for Atomic Elements.
	 *
	 * @since 3.3.0
	 */
	public function render( $element ): void {
		if ( ! is_object( $element ) || ! method_exists( $element, 'get_atomic_setting' ) ) {
			return;
		}

		$enabled = Atomic_Bridge::is_enabled( $element, 'pp_custom_cursor_enable' );
		if ( true !== $enabled && 'yes' !== $enabled ) {
			return;
		}

		wp_enqueue_style( 'pp-extensions' );
		wp_enqueue_script( 'pp-custom-cursor' );

		$id       = method_exists( $element, 'get_id' ) ? (string) $element->get_id() : '';
		$type     = (string) ( Atomic_Bridge::setting( $element, 'pp_custom_cursor_type' ) ?? 'image' );
		$target   = (string) ( Atomic_Bridge::setting( $element, 'pp_custom_cursor_target' ) ?? 'container' );
		$icon     = Atomic_Bridge::setting( $element, 'pp_custom_cursor_icon' );
		$icon_url = '';

		if ( is_array( $icon ) ) {
			$src  = isset( $icon['src'] ) && is_array( $icon['src'] ) ? $icon['src'] : $icon;
			$size = ! empty( $icon['size'] ) ? (string) $icon['size'] : 'full';
			if ( ! empty( $src['id'] ) ) {
				$resolved = wp_get_attachment_image_url( (int) $src['id'], $size );
				if ( $resolved ) {
					$icon_url = $resolved;
				}
			}
			if ( '' === $icon_url && ! empty( $src['url'] ) ) {
				$icon_url = (string) $src['url'];
			}
		}

		if ( '' === $icon_url ) {
			$icon_url = trim( (string) ( Atomic_Bridge::setting( $element, 'pp_custom_cursor_icon_url' ) ?? '' ) );
		}

		$left           = Atomic_Bridge::setting( $element, 'pp_custom_cursor_left_offset' );
		$top            = Atomic_Bridge::setting( $element, 'pp_custom_cursor_top_offset' );
		$text_color     = Atomic_Bridge::sanitize_css( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_color' ) ?? '' );
		$bg_color       = Atomic_Bridge::sanitize_css( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_bg_color' ) ?? '' );
		$font_family    = Atomic_Bridge::sanitize_css( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_font_family' ) ?? '' );
		$font_size      = Atomic_Bridge::format_size( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_font_size' ), 'px' );
		$font_weight    = trim( (string) ( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_font_weight' ) ?? '' ) );
		$line_height    = Atomic_Bridge::format_size( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_line_height' ), 'em' );
		$letter_spacing = Atomic_Bridge::format_size( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_letter_spacing' ), 'px' );
		$text_transform = trim( (string) ( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_text_transform' ) ?? '' ) );
		$border_style   = trim( (string) ( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_border_style' ) ?? 'none' ) );
		$border_width   = Atomic_Bridge::format_four_sides( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_border_width' ), [ 'block-start', 'inline-end', 'block-end', 'inline-start' ] );
		$border_color   = Atomic_Bridge::sanitize_css( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_border_color' ) ?? '' );
		$radius         = Atomic_Bridge::format_four_sides( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_border_radius' ), [ 'start-start', 'start-end', 'end-end', 'end-start' ] );
		$padding        = Atomic_Bridge::format_four_sides( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text_padding' ), [ 'block-start', 'inline-end', 'block-end', 'inline-start' ] );

		$css = [];
		if ( '' !== $text_color ) {
			$css['color'] = $text_color;
		}
		if ( '' !== $bg_color ) {
			$css['background-color'] = $bg_color;
		}
		if ( '' !== $font_family ) {
			if ( isset( \Elementor\Plugin::$instance->frontend ) && method_exists( \Elementor\Plugin::$instance->frontend, 'enqueue_font' ) ) {
				\Elementor\Plugin::$instance->frontend->enqueue_font( $font_family );
			}
			$safe_font = ( false !== strpos( $font_family, ' ' ) && false === strpos( $font_family, ',' ) )
				? '"' . $font_family . '"'
				: $font_family;
			$css['font-family'] = $safe_font;
		}
		if ( '' !== $font_size ) {
			$css['font-size'] = $font_size;
		}
		if ( '' !== $font_weight ) {
			$css['font-weight'] = Atomic_Bridge::sanitize_css( $font_weight );
		}
		if ( '' !== $line_height ) {
			$css['line-height'] = $line_height;
		}
		if ( '' !== $letter_spacing ) {
			$css['letter-spacing'] = $letter_spacing;
		}
		if ( '' !== $text_transform && 'none' !== $text_transform ) {
			$css['text-transform'] = Atomic_Bridge::sanitize_css( $text_transform );
		}
		if ( '' !== $border_style && 'none' !== $border_style ) {
			$css['border-style'] = Atomic_Bridge::sanitize_css( $border_style );
			if ( '' !== $border_width ) {
				$css['border-width'] = $border_width;
			}
			if ( '' !== $border_color ) {
				$css['border-color'] = $border_color;
			}
		}
		if ( '' !== $radius ) {
			$css['border-radius'] = $radius;
		}
		if ( '' !== $padding ) {
			$css['padding'] = $padding;
		}

		$z_index = Atomic_Bridge::setting( $element, 'pp_custom_cursor_z_index' );

		$settings = [
			'pp_custom_cursor_enable'       => 'yes',
			'pp_custom_cursor_target'       => 'css-selector' === $target ? 'selector' : 'container',
			'pp_custom_cursor_css_selector' => (string) ( Atomic_Bridge::setting( $element, 'pp_custom_cursor_css_selector' ) ?? '' ),
			'pp_custom_cursor_type'         => $type,
			'pp_custom_cursor_icon'         => [ 'url' => esc_url_raw( $icon_url ) ],
			'pp_custom_cursor_text'         => wp_strip_all_tags( (string) ( Atomic_Bridge::setting( $element, 'pp_custom_cursor_text' ) ?? '' ) ),
			'pp_custom_cursor_left_offset'  => [ 'size' => ( is_array( $left ) && isset( $left['size'] ) ) ? (int) $left['size'] : 0 ],
			'pp_custom_cursor_top_offset'   => [ 'size' => ( is_array( $top ) && isset( $top['size'] ) ) ? (int) $top['size'] : 0 ],
			// Pointer styles travel with the settings and pp-custom-cursor.js sets them on the
			// pointer element it creates, so no <style> block is printed from render.
			'pp_custom_cursor_text_style'   => (object) $css,
			'pp_custom_cursor_z_index'      => ( null !== $z_index && '' !== $z_index && is_numeric( $z_index ) ) ? (int) $z_index : '',
		];
		?>
		<span class="pp-atomic-custom-cursor-data"
			data-pp-custom-cursor-atomic="<?php echo esc_attr( $id ); ?>"
			data-settings="<?php echo esc_attr( wp_json_encode( $settings ) ); ?>"
			hidden></span>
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
		if ( isset( $schema['pp_custom_cursor_enable'] ) ) {
			return $schema;
		}

		return array_merge(
			$schema,
			Atomic_Bridge::cached_props( 'custom_cursor', function() {
				return $this->build_props( [] );
			} )
		);
	}
}
