<?php
namespace PowerpackElementsLite\Extensions;

use PowerpackElementsLite\Base\Extension_Base;
use PowerpackElementsLite\Extensions\Contracts\Atomic_Extension_Interface;
use PowerpackElementsLite\Extensions\Display_Conditions\Atomic_Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Display Conditions Extension
 *
 * Adds display conditions to classic elements and Elementor v4 Atomic Elements.
 *
 * @since 1.4.7
 */
class Extension_Display_Conditions extends Extension_Base implements Atomic_Extension_Interface {

	/**
	 * Name of the extension's controls section
	 *
	 * @since 3.0.0
	 */
	const SECTION_NAME = 'section_pp_display_conditions';

	protected $is_common = true;

	private ?Atomic_Adapter $atomic_adapter = null;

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
	 * @since 1.4.7
	 **/
	public function get_script_depends() {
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
	 * @since 1.4.7
	 **/
	public static function get_description() {
		return esc_html__( 'Adds display conditions to widgets and sections allowing you to show them depending on authentication, roles, date and time of day.', 'powerpack-lite-for-elementor' );
	}

	/**
	 * Is disabled by default
	 *
	 * Return wether or not the extension should be disabled by default,
	 * prior to user actually saving a value in the admin page
	 *
	 * @access public
	 * @since 1.4.7
	 * @return bool
	 */
	public static function is_default_disabled() {
		return true;
	}

	/**
	 * Add common sections
	 *
	 * @since 1.4.7
	 *
	 * @access protected
	 */
	protected function add_common_sections_actions() {
		add_action( 'elementor/element/common/_section_style/after_section_end', function( $element ) {
			$this->add_extension_section( $element, self::SECTION_NAME, esc_html__( 'Display Conditions', 'powerpack-lite-for-elementor' ) );
		}, 1, 1 );

		add_action( 'elementor/element/column/section_advanced/after_section_end', function( $element ) {
			$this->add_extension_section( $element, self::SECTION_NAME, esc_html__( 'Display Conditions', 'powerpack-lite-for-elementor' ) );
		}, 1, 1 );

		add_action( 'elementor/element/section/section_advanced/after_section_end', function( $element ) {
			$this->add_extension_section( $element, self::SECTION_NAME, esc_html__( 'Display Conditions', 'powerpack-lite-for-elementor' ) );
		}, 1, 1 );

		add_action( 'elementor/element/container/section_layout/after_section_end', function( $element ) {
			$this->add_extension_section( $element, self::SECTION_NAME, esc_html__( 'Display Conditions', 'powerpack-lite-for-elementor' ) );
		}, 1, 1 );
	}

	/**
	 * Add Actions
	 *
	 * @since 1.4.7
	 *
	 * @access protected
	 */
	protected function add_actions() {
		$module = \PowerpackElementsLite\PowerpackLitePlugin::instance()->modules_manager->get_modules( 'display-conditions' );
		if ( $module ) {
			$module->add_actions();
		}

		add_action( 'elementor/frontend/before_render', [ $this, 'before_render_atomic' ], 10, 1 );
	}

	/**
	 * Evaluate Atomic Element conditions before the element prints.
	 *
	 * The should_render filter is per element type, and Atomic types keep growing
	 * (e-grid, e-tabs, e-form, accordion and list parts ...), so it is added for an
	 * element's type the first time one of them carries conditions. print_element()
	 * applies it after this action, so it is in place for that same render.
	 *
	 * @since 3.3.0
	 *
	 * @param object $element Element about to render.
	 */
	public function before_render_atomic( $element ) {
		if ( ! $this->atomic()->before_render( $element ) ) {
			return;
		}

		$hook = 'elementor/frontend/' . $element->get_type() . '/should_render';

		if ( false === has_filter( $hook, [ $this, 'filter_atomic_should_render' ] ) ) {
			add_filter( $hook, [ $this, 'filter_atomic_should_render' ], 10, 2 );
		}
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

	/**
	 * Decide from its display conditions whether an Atomic element renders.
	 *
	 * @since 3.3.0
	 */
	public function filter_atomic_should_render( $should_render, $element ) {
		return $this->atomic()->should_render( (bool) $should_render, $element );
	}

	protected function render_editor_notice( $settings ) {
		?><span><?php esc_html_e( 'This widget is displayed conditionally.', 'powerpack-lite-for-elementor' ); ?></span>
		<?php
	}
}
