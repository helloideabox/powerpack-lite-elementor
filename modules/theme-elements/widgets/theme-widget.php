<?php
namespace PowerpackElementsLite\Modules\ThemeElements\Widgets;

use PowerpackElementsLite\Base\Powerpack_Widget;
use PowerpackElementsLite\Classes\PP_Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Base for the Site Builder elements.
 *
 * Each shows the current post, archive or site. "Current" is whatever
 * WordPress has set up when the widget renders: the page being viewed, the
 * item a Loop Grid is on, or, in the editor, the sample a Site Builder
 * template previews with (PP_Site_Builder_Content_Preview swaps it in around
 * the hooks fired here).
 *
 * @since 3.3.0
 */
abstract class Theme_Widget extends Powerpack_Widget {

	/**
	 * Listed under their own heading in the panel.
	 *
	 * @since 3.3.0
	 * @return array
	 */
	public function get_categories() {
		return [ 'powerpack-theme-elements' ];
	}

	/**
	 * Inner wrapper, unless Elementor's optimized markup is on.
	 *
	 * @since 3.3.0
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! PP_Helper::is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * Never cached: the output depends on the post being shown, so a copy
	 * stored with the template would show the first post's title on every
	 * other.
	 *
	 * @since 3.3.0
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Render the widget between the preview hooks.
	 *
	 * Elementor's own render hooks do not fire when the editor re-renders one
	 * widget after a change, so these let the editor preview swap in its
	 * sample post then too.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	protected function render() {
		/**
		 * Fires before a Site Builder element renders.
		 *
		 * @since 3.3.0
		 * @param Theme_Widget $widget The widget.
		 */
		do_action( 'powerpack_theme_widget_before_render', $this );

		$this->render_widget();

		/**
		 * Fires after a Site Builder element renders.
		 *
		 * @since 3.3.0
		 * @param Theme_Widget $widget The widget.
		 */
		do_action( 'powerpack_theme_widget_after_render', $this );
	}

	/**
	 * Print the widget.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	abstract protected function render_widget();
}
