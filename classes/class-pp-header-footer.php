<?php
namespace PowerpackElementsLite\Classes;

/**
 * Puts Site Builder headers and footers in place of the theme's.
 *
 * Which template applies is decided by PP_Site_Builder. This class hands it
 * to the theme support for the active theme, which knows where that theme
 * prints its header and footer, and renders the template there.
 *
 * @package PowerPack Lite for Elementor
 * @since 3.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PP_Header_Footer
 */
final class PP_Header_Footer {

	/**
	 * Elementor plugin instance.
	 *
	 * @var \Elementor\Plugin
	 * @since 3.2.0
	 */
	private static $elementor_instance;

	/**
	 * Post whose content renders as the header on this request, or 0.
	 *
	 * @var int
	 * @since 3.2.0
	 */
	public static $header = 0;

	/**
	 * Post whose content renders as the footer on this request, or 0.
	 *
	 * @var int
	 * @since 3.2.0
	 */
	public static $footer = 0;

	/**
	 * Site Builder template that supplied the header, which holds its
	 * behaviour settings. Differs from $header for a template Pro moved over
	 * from its old settings, which renders the page it was built on.
	 *
	 * @var int
	 * @since 3.2.0
	 */
	public static $header_template = 0;

	/**
	 * Initialize hooks.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	public static function init() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			return;
		}

		self::$elementor_instance = \Elementor\Plugin::instance();

		add_action( 'after_setup_theme', __CLASS__ . '::load' );
	}

	/**
	 * Add a CSS class to the body tag.
	 *
	 * @since 3.2.0
	 * @param array $classes Body classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		$classes[] = 'pp-elementor-header-footer';

		return $classes;
	}

	/**
	 * The theme support to load for the active theme.
	 *
	 * @since 3.2.0
	 * @return string
	 */
	public static function get_theme_support_slug() {
		// Ahead of the named themes: a block theme's templates never call get_header().
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			$slug = 'block-theme';
		} elseif ( defined( 'ASTRA_THEME_VERSION' ) ) {
			$slug = 'astra';
		} elseif ( defined( 'FL_THEME_VERSION' ) ) {
			$slug = 'bb-theme';
		} elseif ( function_exists( 'genesis' ) ) {
			$slug = 'genesis';
		} elseif ( defined( 'GENERATE_VERSION' ) ) {
			$slug = 'generatepress';
		} elseif ( defined( 'OCEANWP_THEME_VERSION' ) ) {
			$slug = 'oceanwp';
		} elseif ( defined( 'WPBF_VERSION' ) ) {
			$slug = 'pbf';
		} elseif ( function_exists( 'storefront_is_woocommerce_activated' ) ) {
			$slug = 'storefront';
		} else {
			$slug = 'universal-elementor';
		}

		return $slug;
	}

	/**
	 * Load the theme support when a header or footer could apply.
	 *
	 * Which template applies is only known once the main query has run, so
	 * here we only check that one could.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	public static function load() {
		if ( ! PP_Site_Builder::has_templates( [ 'header', 'footer' ] ) ) {
			return;
		}

		// Ahead of the theme support classes, which read $header and $footer on 'wp' at 10.
		add_action( 'wp', __CLASS__ . '::resolve', 5 );
		add_action( 'wp_enqueue_scripts', __CLASS__ . '::enqueue_scripts' );

		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/theme-support/class-pp-theme-support-' . self::get_theme_support_slug() . '.php';
	}

	/**
	 * Pick the header and footer for the current request.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	public static function resolve() {
		self::$header_template = PP_Site_Builder::get_template_for( 'header' );
		self::$header          = PP_Site_Builder::get_content_id( self::$header_template );
		self::$footer          = PP_Site_Builder::get_content_id( PP_Site_Builder::get_template_for( 'footer' ) );

		if ( self::$header || self::$footer ) {
			add_filter( 'body_class', __CLASS__ . '::body_class' );
		}
	}

	/**
	 * Enqueue each template's Elementor CSS in the head, and the header's
	 * own stylesheet and sticky script.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	public static function enqueue_scripts() {
		if ( ! self::$header && ! self::$footer ) {
			return;
		}

		// Elementor 4 loads V4 element styles only for posts announced before it enqueues
		// its styles, which happens once, in the call below.
		foreach ( [ self::$header, self::$footer ] as $post_id ) {
			if ( $post_id ) {
				do_action( 'elementor/post/render', $post_id );
			}
		}

		self::$elementor_instance->frontend->enqueue_styles();

		foreach ( [ self::$header, self::$footer ] as $post_id ) {
			if ( $post_id ) {
				( new \Elementor\Core\Files\CSS\Post( $post_id ) )->enqueue();
			}
		}

		if ( ! self::$header ) {
			return;
		}

		$debug     = PP_Helper::is_script_debug();
		$behaviour = PP_Site_Builder::get_behaviour( self::$header_template );

		wp_enqueue_style(
			'pp-site-header',
			POWERPACK_ELEMENTS_LITE_URL . ( $debug ? 'assets/css/site-header.css' : 'assets/css/min/site-header.min.css' ),
			[],
			POWERPACK_ELEMENTS_LITE_VER
		);

		// A header that never sticks needs nothing watching the scroll.
		if ( $behaviour['sticky'] ) {
			wp_enqueue_script(
				'pp-site-header',
				POWERPACK_ELEMENTS_LITE_URL . ( $debug ? 'assets/js/site-header.js' : 'assets/js/min/site-header.min.js' ),
				[],
				POWERPACK_ELEMENTS_LITE_VER,
				true
			);
		}
	}

	/**
	 * Render the header for the current page. Used by the theme supports.
	 *
	 * The data attributes hand the behaviour to site-header.js.
	 *
	 * @since 3.2.0
	 * @param string|null $tag HTML tag for the header.
	 * @param string      $id  Element ID for the header.
	 * @return void
	 */
	public static function render_header( $tag = null, $id = '' ) {
		$tag       = $tag ? $tag : 'header';
		$id        = $id ? $id : 'masthead';
		$header_id = self::$header;
		$behaviour = PP_Site_Builder::get_behaviour( self::$header_template );

		$attributes = [
			'id'             => $id,
			'class'          => 'pp-site-header',
			'itemscope'      => 'itemscope',
			'itemtype'       => 'https://schema.org/WPHeader',
			'data-header-id' => $header_id,
		];

		if ( $behaviour['sticky'] ) {
			$attributes['data-pp-sticky-on']   = implode( ' ', $behaviour['sticky_on'] );
			$attributes['data-pp-breakpoints'] = implode( ' ', self::get_device_breakpoints() );
		}

		do_action( 'pp_header_footer_before_render_header', $header_id );

		// Print the styles if we are outside of the head tag.
		if ( did_action( 'wp_enqueue_scripts' ) && ! doing_filter( 'wp_enqueue_scripts' ) ) {
			wp_print_styles();
		}

		/*
		 * Only where PowerPack prints the theme's whole header file, the one
		 * place 'pp_header' fires: a theme whose header file stays in place,
		 * or a block template, prints its own skip link already.
		 */
		if ( $behaviour['skip_link'] && doing_action( 'pp_header' ) ) {
			printf(
				'<a class="pp-skip-link" href="%1$s">%2$s</a>',
				esc_attr( $behaviour['skip_target'] ),
				esc_html__( 'Skip to content', 'powerpack-lite-for-elementor' )
			);
		}

		echo '<' . tag_escape( $tag );

		foreach ( $attributes as $name => $value ) {
			echo ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
		}

		echo '>';

		if ( 'publish' === get_post_status( $header_id ) ) {
			echo self::$elementor_instance->frontend->get_builder_content_for_display( $header_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '</' . tag_escape( $tag ) . '>';

		do_action( 'pp_header_footer_after_render_header', $header_id );
	}

	/**
	 * Widest mobile and tablet widths, in px, from Elementor's breakpoints.
	 *
	 * @since 3.2.0
	 * @return int[] Mobile max, tablet max.
	 */
	private static function get_device_breakpoints() {
		$mobile = 767;
		$tablet = 1024;

		if ( isset( self::$elementor_instance->breakpoints ) ) {
			$active = self::$elementor_instance->breakpoints->get_active_breakpoints();

			$mobile = isset( $active['mobile'] ) ? (int) $active['mobile']->get_value() : $mobile;
			$tablet = isset( $active['tablet'] ) ? (int) $active['tablet']->get_value() : $tablet;
		}

		return [ $mobile, $tablet ];
	}

	/**
	 * Render the footer for the current page. Used by the theme supports.
	 *
	 * @since 3.2.0
	 * @param string|null $tag HTML tag for the footer.
	 * @return void
	 */
	public static function render_footer( $tag = null ) {
		$tag       = $tag ? $tag : 'footer';
		$footer_id = self::$footer;

		// Print the styles if we are outside of the head tag.
		if ( did_action( 'wp_enqueue_scripts' ) && ! doing_filter( 'wp_enqueue_scripts' ) ) {
			wp_print_styles();
		}

		do_action( 'pp_header_footer_before_render_footer', $footer_id );

		echo '<' . tag_escape( $tag ) . ' itemtype="https://schema.org/WPFooter" itemscope="itemscope" id="colophon" role="contentinfo">';

		if ( 'publish' === get_post_status( $footer_id ) ) {
			echo self::$elementor_instance->frontend->get_builder_content_for_display( $footer_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '</' . tag_escape( $tag ) . '>';

		do_action( 'pp_header_footer_after_render_footer', $footer_id );
	}
}

PP_Header_Footer::init();
