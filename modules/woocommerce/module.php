<?php
/**
 * PowerPack WooCommerce Module.
 *
 * @package PowerpackElementsLite
 */

namespace PowerpackElementsLite\Modules\Woocommerce;

use PowerpackElementsLite\Base\Module_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Class Module.
 */
class Module extends Module_Base {

	/**
	 * Module is active or not.
	 *
	 * @access public
	 *
	 * @return bool true|false.
	 */
	public static function is_active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Get Module Name.
	 *
	 * @access public
	 *
	 * @return string Module name.
	 */
	public function get_name() {
		return 'woocommerce';
	}

	/**
	 * Get Widgets.
	 *
	 * @access public
	 *
	 * @return array Widgets.
	 */
	public function get_widgets() {
		return [
			'Woo_Products',
		];
	}

	/**
	 * Constructor.
	 *
	 * @access public
	 */
	public function __construct() {
		parent::__construct();

		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_styles' ] );

		// WooCommerce loads its template functions on the front end only, so the
		// editor needs them before it renders the widget.
		add_action( 'admin_action_elementor', [ $this, 'register_wc_hooks' ], 9 );
	}

	/**
	 * Load the WooCommerce front end functions in the editor.
	 *
	 * @access public
	 */
	public function register_wc_hooks() {
		wc()->frontend_includes();
	}

	/**
	 * Register styles.
	 *
	 * @return void
	 */
	public function register_styles() {
		wp_register_style(
			'widget-pp-woo-products',
			$this->get_css_assets_url( 'widget-woo-products', null, true ),
			[],
			POWERPACK_ELEMENTS_LITE_VER
		);
	}
}
