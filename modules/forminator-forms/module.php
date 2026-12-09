<?php
namespace PowerpackElementsLite\Modules\ForminatorForms;

use PowerpackElementsLite\Base\Module_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class Module extends Module_Base {

	public function __construct() {
		parent::__construct();

		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_styles' ] );
		add_action( 'elementor/preview/enqueue_styles', [ $this, 'enqueue_preview_styles' ] );
		add_action( 'elementor/preview/enqueue_scripts', [ $this, 'enqueue_preview_scripts' ] );
	}

	/**
	 * Enqueue Forminator styles in the editor preview.
	 *
	 * In the editor the widget is rendered through Elementor's AJAX request, so the
	 * stylesheets Forminator enqueues while rendering a form are never printed in the
	 * preview iframe, and its AJAX loader only sends field-specific stylesheets back.
	 * A form added in the editor would show up unstyled. Load Forminator's UI styles,
	 * which cover every form design, upfront - as Forminator does for its block editor preview.
	 *
	 * @return void
	 */
	public function enqueue_preview_styles() {
		if ( ! function_exists( 'forminator_print_front_styles' ) ) {
			return;
		}

		// Keep the frontend order: widget stylesheet first, Forminator styles after it.
		wp_enqueue_style( 'widget-pp-forminator-forms' );

		forminator_print_front_styles();
	}

	/**
	 * Enqueue Forminator scripts in the editor preview.
	 *
	 * Forminator renders forms in the editor through its AJAX loader, which needs the
	 * front scripts to be on the page already.
	 *
	 * @return void
	 */
	public function enqueue_preview_scripts() {
		if ( function_exists( 'forminator_print_front_scripts' ) ) {
			forminator_print_front_scripts();
		}
	}

	/**
	 * Module is active or not.
	 *
	 * @since 3.1.4
	 *
	 * @access public
	 *
	 * @return bool true|false.
	 */
	public static function is_active() {
		if ( class_exists( 'Forminator' ) || class_exists( 'Forminator_API' ) || defined( 'FORMINATOR_VERSION' ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Get Module Name.
	 *
	 * @since 3.1.4
	 *
	 * @access public
	 *
	 * @return string Module name.
	 */
	public function get_name() {
		return 'pp-forminator-forms';
	}

	/**
	 * Get Widgets.
	 *
	 * @since 3.1.4
	 *
	 * @access public
	 *
	 * @return array Widgets.
	 */
	public function get_widgets() {
		return [
			'Forminator_Forms',
		];
	}

	/**
	 * Register styles.
	 *
	 * @return void
	 */
	public function register_styles() {
		wp_register_style(
			'widget-pp-forminator-forms',
			$this->get_css_assets_url( 'widget-forminator-forms', null, true, true ),
			[],
			POWERPACK_ELEMENTS_LITE_VER
		);
	}
}

