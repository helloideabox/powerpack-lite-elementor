<?php
namespace PowerpackElementsLite\Extensions\Custom_Cursor;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classic Elementor adapter for Custom Cursor Extension.
 *
 * @since 3.3.0
 */
class Classic_Adapter {

	/**
	 * Add classic Custom Cursor controls.
	 *
	 * @since 2.4.0
	 */
	public function add_controls( $element, $args ): void {
		$element_type = $element->get_type();

		$element->add_control(
			'pp_custom_cursor_enable',
			[
				'label'              => esc_html__( 'Custom Cursor', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SWITCHER,
				'default'            => '',
				'label_on'           => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'          => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value'       => 'yes',
				'frontend_available' => true,
			]
		);

		$element->add_control(
			'pp_custom_cursor_target',
			[
				'label'              => esc_html__( 'Apply On', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'container',
				'options'            => [
					'container'    => ucfirst( $element_type ),
					'css-selector' => esc_html__( 'Element Class/ID', 'powerpack-lite-for-elementor' ),
				],
				'frontend_available' => true,
				'condition'          => [
					'pp_custom_cursor_enable' => 'yes',
				],
			]
		);

		$element->add_control(
			'pp_custom_cursor_css_selector',
			[
				'label'              => esc_html__( 'CSS Selector', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::TEXT,
				'frontend_available' => true,
				'ai'                 => [
					'active' => false,
				],
				'condition'          => [
					'pp_custom_cursor_enable' => 'yes',
					'pp_custom_cursor_target' => 'css-selector',
				],
			]
		);

		$element->add_control(
			'pp_custom_cursor_type',
			[
				'label'              => esc_html__( 'Cursor Type', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SELECT,
				'default'            => 'image',
				'options'            => [
					'image'        => esc_html__( 'Image', 'powerpack-lite-for-elementor' ),
					'follow-image' => esc_html__( 'Follow Image', 'powerpack-lite-for-elementor' ),
					'follow-text'  => esc_html__( 'Follow Text', 'powerpack-lite-for-elementor' ),
				],
				'frontend_available' => true,
				'condition'          => [
					'pp_custom_cursor_enable' => 'yes',
				],
			]
		);

		$element->add_control(
			'pp_custom_cursor_icon',
			[
				'label'     => esc_html__( 'Choose Cursor Icon', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'condition' => [
					'pp_custom_cursor_enable' => 'yes',
					'pp_custom_cursor_type'   => [ 'image', 'follow-image' ],
				],
			]
		);

		$element->add_control(
			'pp_custom_cursor_text',
			[
				'label'              => esc_html__( 'Cursor Text', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::TEXT,
				'frontend_available' => true,
				'condition'          => [
					'pp_custom_cursor_enable' => 'yes',
					'pp_custom_cursor_type'   => 'follow-text',
				],
			]
		);

		$element->add_control(
			'pp_custom_cursor_left_offset',
			[
				'label'              => esc_html__( 'Left Offset', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SLIDER,
				'frontend_available' => true,
				'range'              => [
					'px' => [
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					],
				],
				'default'            => [
					'size' => 0,
					'unit' => 'px',
				],
				'condition'          => [
					'pp_custom_cursor_enable' => 'yes',
				],
			]
		);

		$element->add_control(
			'pp_custom_cursor_top_offset',
			[
				'label'              => esc_html__( 'Top Offset', 'powerpack-lite-for-elementor' ),
				'type'               => Controls_Manager::SLIDER,
				'frontend_available' => true,
				'range'              => [
					'px' => [
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					],
				],
				'default'            => [
					'size' => 0,
					'unit' => 'px',
				],
				'condition'          => [
					'pp_custom_cursor_enable' => 'yes',
				],
			]
		);

		$element->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'      => 'pp_custom_cursor_text_typography',
				'label'     => esc_html__( 'Typography', 'powerpack-lite-for-elementor' ),
				'selector'  => '{{WRAPPER}} .pp-cursor-pointer-text',
				'condition' => [
					'pp_custom_cursor_enable' => 'yes',
					'pp_custom_cursor_type'   => 'follow-text',
				],
			]
		);

		$element->add_control(
			'pp_custom_cursor_text_color',
			[
				'label'     => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => [
					'{{WRAPPER}} .pp-cursor-pointer-text' => 'color: {{VALUE}}',
				],
				'condition' => [
					'pp_custom_cursor_enable' => 'yes',
					'pp_custom_cursor_type'   => 'follow-text',
				],
			]
		);

		$element->add_group_control(
			Group_Control_Background::get_type(),
			[
				'name'      => 'pp_custom_cursor_text_bg',
				'label'     => esc_html__( 'Background', 'powerpack-lite-for-elementor' ),
				'types'     => [ 'classic', 'gradient' ],
				'exclude'   => [ 'image' ],
				'selector'  => '{{WRAPPER}} .pp-cursor-pointer-text',
				'condition' => [
					'pp_custom_cursor_enable' => 'yes',
					'pp_custom_cursor_type'   => 'follow-text',
				],
			]
		);

		$element->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'        => 'pp_custom_cursor_text_border',
				'label'       => esc_html__( 'Border', 'powerpack-lite-for-elementor' ),
				'placeholder' => '1px',
				'default'     => '1px',
				'selector'    => '{{WRAPPER}} .pp-cursor-pointer-text',
				'condition'   => [
					'pp_custom_cursor_enable' => 'yes',
					'pp_custom_cursor_type'   => 'follow-text',
				],
			]
		);

		$element->add_control(
			'pp_custom_cursor_text_border_radius',
			[
				'label'      => esc_html__( 'Border Radius', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-cursor-pointer-text' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => [
					'pp_custom_cursor_enable' => 'yes',
					'pp_custom_cursor_type'   => 'follow-text',
				],
			]
		);

		$element->add_responsive_control(
			'pp_custom_cursor_text_padding',
			[
				'label'      => esc_html__( 'Padding', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
				'selectors'  => [
					'{{WRAPPER}} .pp-cursor-pointer-text' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'condition'  => [
					'pp_custom_cursor_enable' => 'yes',
					'pp_custom_cursor_type'   => 'follow-text',
				],
			]
		);
	}

	/**
	 * Attach custom cursor classes and script on classic element render.
	 *
	 * @since 3.3.0
	 */
	public function before_render( $element ): void {
		$settings      = $element->get_settings_for_display();
		$cursor_enable = ! empty( $settings['pp_custom_cursor_enable'] ) ? $settings['pp_custom_cursor_enable'] : '';
		$cursor_url    = ! empty( $settings['pp_custom_cursor_icon']['url'] ) ? $settings['pp_custom_cursor_icon']['url'] : '';

		if ( 'yes' !== $cursor_enable ) {
			return;
		}

		if ( ! \Elementor\Plugin::$instance->editor->is_edit_mode() || ! \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			wp_enqueue_script( 'pp-custom-cursor' );
		}

		$custom_cursor_options = [];

		if ( $cursor_url ) {
			$cursor_url = esc_url_raw( $cursor_url, [ 'http', 'https' ] );

			if ( $cursor_url ) {
				$custom_cursor_options['url'] = $cursor_url;
			}
		}

		$element->add_render_attribute(
			'_wrapper',
			[
				'class'               => [ 'pp-custom-cursor', 'pp-custom-cursor-' . $element->get_id() ],
				// Hex-encode & < > ' " so an entity stored in the URL stays literal text instead of being decoded by the browser.
				'data-cursor-options' => wp_json_encode( $custom_cursor_options, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ),
			]
		);
	}
}
