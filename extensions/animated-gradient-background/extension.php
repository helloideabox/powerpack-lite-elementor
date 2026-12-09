<?php
namespace PowerpackElementsLite\Extensions;

use PowerpackElementsLite\Base\Extension_Base;
use PowerpackElementsLite\Extensions\Animated_Gradient_Background\Atomic_Adapter;
use PowerpackElementsLite\Extensions\Animated_Gradient_Background\Classic_Adapter;
use PowerpackElementsLite\Extensions\Contracts\Atomic_Extension_Interface;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Animated Gradient Background Extension
 *
 * Adds Animated Gradient Background to sections, containers, and Atomic Elements.
 *
 * @since 2.6.0
 */
class Extension_Animated_Gradient_Background extends Extension_Base implements Atomic_Extension_Interface {

	/**
	 * Name of the extension's controls section
	 *
	 * @since 3.0.0
	 */
	const SECTION_NAME  = 'section_pp_animated_gradient_bg';
	/**
	 * Pattern a gradient colour must match: hex, rgb(a), hsl(a), a CSS
	 * variable or a named colour. Shared with the editor template.
	 *
	 * @since 3.1.1
	 */
	const COLOR_PATTERN = Classic_Adapter::COLOR_PATTERN;

	protected $is_common = true;

	private ?Classic_Adapter $classic_adapter = null;
	private ?Atomic_Adapter $atomic_adapter   = null;

	/**
	 * Get the classic Elementor adapter, created on first use.
	 *
	 * @since 3.3.0
	 */
	private function classic(): Classic_Adapter {
		if ( null === $this->classic_adapter ) {
			$this->classic_adapter = new Classic_Adapter();
		}
		return $this->classic_adapter;
	}

	/**
	 * Get the Atomic Elements adapter, created on first use.
	 *
	 * @since 3.3.0
	 */
	private function atomic(): Atomic_Adapter {
		if ( null === $this->atomic_adapter ) {
			$this->atomic_adapter = new Atomic_Adapter( self::SECTION_NAME );
		}
		return $this->atomic_adapter;
	}

	/**
	 * A list of scripts that the widgets is depended in
	 *
	 * @since 2.6.0
	 **/
	public function get_script_depends() {
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			return [
				'pp-animated-gradient-bg',
			];
		}

		return [];
	}

	/**
	 * A list of styles that the extension is depended in
	 *
	 * @since 2.11.0
	 **/
	public function get_style_depends() {
		return [
			'pp-extensions',
		];
	}

	/**
	 * The description of the current extension
	 *
	 * @since 2.-.0
	 **/
	public static function get_description() {
		return esc_html__( 'Add Animated Gradient Background to sections allowing you to show gradient Animated background for sections.', 'powerpack-lite-for-elementor' );
	}

	/**
	 * Is disabled by default
	 *
	 * Return wether or not the extension should be disabled by default,
	 * prior to user actually saving a value in the admin page
	 *
	 * @access public
	 * @since 2.6.0
	 * @return bool
	 */
	public static function is_default_disabled() {
		return true;
	}

	/**
	 * Add Actions
	 *
	 * @since 0.1.0
	 *
	 * @access private
	 */
	protected function add_gradient_background_animation_sections( $element, $args ) {
		$this->add_extension_section(
			$element,
			self::SECTION_NAME,
			esc_html__( 'Animated Gradient Background', 'powerpack-lite-for-elementor' ),
			Controls_Manager::TAB_STYLE
		);
	}

	/**
	 * Add common sections
	 *
	 * @since 2.6.0
	 *
	 * @access protected
	 */
	protected function add_common_sections_actions() {
		add_action( 'elementor/element/section/section_background/after_section_end', function( $element, $args ) {
			$this->add_gradient_background_animation_sections( $element, $args );
		}, 10, 2 );

		add_action( 'elementor/element/container/section_background/after_section_end', function( $element, $args ) {
			$this->add_gradient_background_animation_sections( $element, $args );
		}, 10, 2 );
	}

	/**
	 * Add Actions
	 *
	 * @since 2.6.0
	 *
	 * @access protected
	 */
	protected function add_actions() {
		$add_controls = function( $element, $args ) {
			$this->classic()->add_controls( $element, $args );
		};

		add_action( 'elementor/element/section/' . self::SECTION_NAME . '/before_section_end', $add_controls, 10, 2 );
		add_action( 'elementor/element/container/' . self::SECTION_NAME . '/before_section_end', $add_controls, 10, 2 );

		add_action( 'elementor/frontend/section/before_render', [ $this, 'before_render' ], 10, 1 );
		add_action( 'elementor/frontend/container/before_render', [ $this, 'before_render' ], 10, 1 );

		add_action( 'elementor/section/print_template', [ $this, 'print_template' ], 10, 2 );
		add_action( 'elementor/container/print_template', [ $this, 'print_template' ], 10, 2 );

		if ( class_exists( '\PowerpackElementsLite\Extensions\Atomic\Atomic_Bridge' ) ) {
			\PowerpackElementsLite\Extensions\Atomic\Atomic_Bridge::register_style_section( function() {
				return $this->atomic()->get_style_section();
			} );
		}
	}

	/**
	 * Render Animated Gradient Background output on the frontend.
	 *
	 * Written as a Backbone JavaScript template and used to generate the live preview.
	 *
	 * @since 2.8.3
	 * @access public
	 * @param object $element for current element.
	 */
	public function before_render( $element ) {
		$this->classic()->before_render( $element );
	}

	/**
	 * Render Animated Gradient Background output in the editor.
	 *
	 * Written as a Backbone JavaScript template and used to generate the live preview.
	 *
	 * @since 2.8.3
	 * @access public
	 * @param object $template for current template.
	 * @param object $widget for current widget.
	 */
	public function print_template( $template, $widget ) {
		return $this->classic()->print_template( $template, $widget );
	}

	/**
	 * Add this extension's props to the Atomic Elements props schema.
	 *
	 * @since 3.3.0
	 */
	public function filter_atomic_props_schema( array $schema ): array {
		return $this->atomic()->filter_props_schema( $schema );
	}

	/**
	 * Add this extension's controls to Atomic Elements.
	 *
	 * @since 3.3.0
	 */
	public function filter_atomic_controls( array $controls, $element ): array {
		return $this->atomic()->filter_controls( $controls, $element );
	}

	/**
	 * Render this extension's output after an Atomic element.
	 *
	 * @since 3.3.0
	 */
	public function render_atomic( $element ) {
		$this->atomic()->render( $element );
	}
}
