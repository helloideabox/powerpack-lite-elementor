<?php
namespace PowerpackElementsLite\Modules\ContentReveal;

use PowerpackElementsLite\Base\Module_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Content Reveal module.
 *
 * @since 2.5.0
 */
class Module extends Module_Base {

	/**
	 * Module constructor.
	 *
	 * @since 2.5.0
	 * @access public
	 */
	public function __construct() {
		parent::__construct();

		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_styles' ] );
	}

	/**
	 * Get module name.
	 *
	 * @since 2.5.0
	 * @access public
	 *
	 * @return string
	 */
	public function get_name() {
		return 'pp-content-reveal';
	}

	/**
	 * Get the widgets this module registers.
	 *
	 * @since 2.5.0
	 * @access public
	 *
	 * @return array
	 */
	public function get_widgets() {
		return [
			'Content_Reveal',
		];
	}

	/**
	 * Register styles.
	 *
	 * @since 2.8.0
	 * @access public
	 *
	 * @return void
	 */
	public function register_styles() {
		wp_register_style(
			'widget-pp-content-reveal',
			$this->get_css_assets_url( 'widget-content-reveal', null, true ),
			[],
			POWERPACK_ELEMENTS_LITE_VER
		);
	}
}
