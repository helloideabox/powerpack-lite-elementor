<?php
namespace PowerpackElementsLite\Extensions;

use PowerpackElementsLite\Base\Extension_Base;
use PowerpackElementsLite\Extensions\Contracts\Atomic_Extension_Interface;
use PowerpackElementsLite\Extensions\Custom_Cursor\Atomic_Adapter;
use PowerpackElementsLite\Extensions\Custom_Cursor\Classic_Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom Cursor Extension
 *
 * Adds custom mouse cursors on sections, columns, containers, widgets, and Atomic Elements.
 *
 * @since 2.4.0
 */
class Extension_Custom_Cursor extends Extension_Base implements Atomic_Extension_Interface {

	/**
	 * Name of the extension's controls section
	 *
	 * @since 3.0.0
	 */
	const SECTION_NAME = 'section_pp_custom_cursor';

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
	 * @since 2.4.0
	 **/
	public function get_script_depends() {
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			return [
				'pp-custom-cursor',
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
	 * @since 2.4.0
	 **/
	public static function get_description() {
		return esc_html__( 'Adds custom mouse cursors on columns.', 'powerpack-lite-for-elementor' );
	}

	/**
	 * Is disabled by default
	 *
	 * Return wether or not the extension should be disabled by default,
	 * prior to user actually saving a value in the admin page
	 *
	 * @access public
	 * @since 2.4.0
	 * @return bool
	 */
	public static function is_default_disabled() {
		return true;
	}

	/**
	 * Add common sections
	 *
	 * @since 2.4.0
	 *
	 * @access protected
	 */
	protected function add_common_sections_actions() {
		add_action( 'elementor/element/section/section_advanced/after_section_end', function( $element ) {
			$this->add_extension_section( $element, self::SECTION_NAME, esc_html__( 'Custom Cursor', 'powerpack-lite-for-elementor' ) );
		}, 1, 1 );

		add_action( 'elementor/element/column/section_advanced/after_section_end', function( $element ) {
			$this->add_extension_section( $element, self::SECTION_NAME, esc_html__( 'Custom Cursor', 'powerpack-lite-for-elementor' ) );
		}, 1, 1 );

		add_action( 'elementor/element/common/_section_style/after_section_end', function( $element ) {
			$this->add_extension_section( $element, self::SECTION_NAME, esc_html__( 'Custom Cursor', 'powerpack-lite-for-elementor' ) );
		}, 1, 1 );

		add_action( 'elementor/element/container/section_layout/after_section_end', function( $element ) {
			$this->add_extension_section( $element, self::SECTION_NAME, esc_html__( 'Custom Cursor', 'powerpack-lite-for-elementor' ) );
		}, 1, 1 );
	}

	/**
	 * Add Actions
	 *
	 * @since 2.4.0
	 *
	 * @access protected
	 */
	protected function add_actions() {
		$add_controls = function( $element, $args ) {
			$this->classic()->add_controls( $element, $args );
		};

		add_action( 'elementor/element/section/' . self::SECTION_NAME . '/before_section_end', $add_controls, 10, 2 );
		add_action( 'elementor/element/column/' . self::SECTION_NAME . '/before_section_end', $add_controls, 10, 2 );
		add_action( 'elementor/element/common/' . self::SECTION_NAME . '/before_section_end', $add_controls, 10, 2 );
		add_action( 'elementor/element/container/' . self::SECTION_NAME . '/before_section_end', $add_controls, 10, 2 );

		add_action( 'elementor/frontend/before_render', [ $this->classic(), 'before_render' ], 10, 1 );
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
