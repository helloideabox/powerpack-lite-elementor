<?php

namespace PowerpackElementsLite\Classes\ThemeSupport;

use PowerpackElementsLite\Classes\PP_Header_Footer;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Support for the Storefront theme.
 *
 * @since 3.2.0
 */
final class PP_Header_Footer_PageBuilderFramework {
	/**
	 * Setup support for the theme.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	static public function init()
	{
		add_action( 'wp', __CLASS__ . '::setup_headers_and_footers' );
	}

	/**
	 * Setup headers and footers.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	static public function setup_headers_and_footers()
	{
		if ( ! empty( PP_Header_Footer::$header ) ) {
			remove_action( 'wpbf_header', 'wpbf_do_header' );
			add_action( 'wpbf_header', __CLASS__ . '::render_header' );
		}
		if ( ! empty( PP_Header_Footer::$footer ) ) {
			remove_action( 'wpbf_footer', 'wpbf_do_footer' );
			add_action( 'wpbf_footer', __CLASS__ . '::render_footer' );
		}
	}

	/**
	 * Renders the header for the current page.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	static public function render_header()
	{
		PP_Header_Footer::render_header( 'div' );
	}

	/**
	 * Renders the footer for the current page.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	static public function render_footer()
	{
		PP_Header_Footer::render_footer( 'div' );
	}
}

PP_Header_Footer_PageBuilderFramework::init();