<?php
namespace PowerpackElementsLite\Modules\ThemeElements;

use PowerpackElementsLite\Base\Module_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Site Builder elements: widgets that show the current post, archive or site,
 * such as Post Title.
 *
 * They read whatever WordPress is showing, so they work in a Site Builder
 * template, an Elementor Pro Theme Builder template, a Loop Grid item and an
 * ordinary page alike.
 *
 * @since 3.3.0
 */
class Module extends Module_Base {

	/**
	 * Constructor.
	 *
	 * @since 3.3.0
	 */
	public function __construct() {
		parent::__construct();

		add_action( 'elementor/frontend/after_register_styles', [ $this, 'register_styles' ] );
	}

	/**
	 * Module is active or not.
	 *
	 * @since 3.3.0
	 * @return bool
	 */
	public static function is_active() {
		return true;
	}

	/**
	 * Get Module Name.
	 *
	 * @since 3.3.0
	 * @return string Module name.
	 */
	public function get_name() {
		return 'pp-theme-elements';
	}

	/**
	 * Get Widgets.
	 *
	 * @since 3.3.0
	 * @return array Widgets.
	 */
	public function get_widgets() {
		return [
			'Post_Title',
			'Featured_Image',
			'Post_Info',
			'Post_Content',
			'Archive_Title',
			'Archive_Description',
		];
	}

	/**
	 * Register the widgets' styles.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	public function register_styles() {
		wp_register_style(
			'widget-pp-featured-image',
			$this->get_css_assets_url( 'widget-featured-image', null, true ),
			[],
			POWERPACK_ELEMENTS_LITE_VER
		);

		wp_register_style(
			'widget-pp-post-info',
			$this->get_css_assets_url( 'widget-post-info', null, true ),
			[],
			POWERPACK_ELEMENTS_LITE_VER
		);
	}
}
