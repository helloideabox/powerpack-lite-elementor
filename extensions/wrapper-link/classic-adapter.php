<?php
namespace PowerpackElementsLite\Extensions\Wrapper_Link;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classic Elementor adapter for Wrapper Link Extension.
 *
 * @since 3.3.0
 */
class Classic_Adapter {

	/**
	 * Add classic Wrapper Link controls.
	 *
	 * @since 2.4.0
	 */
	public function add_controls( $element, $args ): void {
		$element->add_control(
			'pp_wrapper_link_enable',
			[
				'label'        => esc_html__( 'Wrapper Link', 'powerpack-lite-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
			]
		);

		$element->add_control(
			'pp_wrapper_link',
			[
				'label'       => esc_html__( 'Link', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => [
					'active' => true,
				],
				'placeholder' => 'https://www.your-link.com',
				'condition'   => [
					'pp_wrapper_link_enable' => 'yes',
				],
			]
		);
	}

	/**
	 * Attach wrapper link attributes on classic element render.
	 *
	 * @since 3.3.0
	 */
	public function before_render( $element ): void {
		$settings    = $element->get_settings_for_display();
		$link        = isset( $settings['pp_wrapper_link'] ) ? $settings['pp_wrapper_link'] : [];
		$link_enable = isset( $settings['pp_wrapper_link_enable'] ) ? $settings['pp_wrapper_link_enable'] : '';

		if ( 'yes' === $link_enable && ! empty( $link['url'] ) ) {
			if ( ! \Elementor\Plugin::$instance->editor->is_edit_mode() || ! \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
				wp_enqueue_script( 'pp-wrapper-link' );
			}

			$link_attributes = [
				'url'         => esc_url_raw( $link['url'] ),
				'is_external' => ! empty( $link['is_external'] ) ? esc_attr( $link['is_external'] ) : '',
				'nofollow'    => ! empty( $link['nofollow'] ) ? esc_attr( $link['nofollow'] ) : '',
			];

			$element->add_render_attribute(
				'_wrapper',
				[
					'data-pp-wrapper-link' => wp_json_encode( $link_attributes ),
					'class'                => 'pp-wrapper-link',
				]
			);
		}
	}
}
