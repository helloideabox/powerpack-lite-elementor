<?php
namespace PowerpackElementsLite\Classes;

/**
 * Renders the content Site Builder templates: Single, Archive, Search Results
 * and 404 Page.
 *
 * The kind of page is worked out once the main query has run, its template
 * resolved through the display rules, and only then is the theme's template
 * swapped, so a page with no template is never touched.
 *
 * Also holds the page that templates/site-builder/page.php prints: which
 * layout, and what goes in the middle. The same as PowerPack Pro's, where
 * the store templates use it too.
 *
 * @package PowerPack Lite for Elementor
 * @since 3.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PP_Site_Builder_Render
 */
final class PP_Site_Builder_Render {

	/**
	 * Template types this class renders.
	 *
	 * @since 3.3.0
	 */
	const TYPES = [ 'single', 'archive', 'search_results', 'not_found' ];

	/**
	 * Template type serving this request, or ''.
	 *
	 * @var string
	 * @since 3.3.0
	 */
	private static $type = '';

	/**
	 * Site Builder template serving this request.
	 *
	 * @var int
	 * @since 3.3.0
	 */
	private static $template = 0;

	/**
	 * Post whose Elementor content renders.
	 *
	 * @var int
	 * @since 3.3.0
	 */
	private static $content = 0;

	/**
	 * What page.php prints, set by whichever renderer took the request.
	 *
	 * @var array|null
	 * @since 3.3.0
	 */
	private static $page = null;

	/**
	 * Initialize hooks.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	public static function init() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			return;
		}

		// Where Pro resolves it too, after its store templates at 6.
		add_action( 'wp', __CLASS__ . '::resolve', 7 );
	}

	/**
	 * Find the template for this request, if it is a kind of page with one.
	 *
	 * In the Elementor editor's preview of a post, only a Single template with
	 * a Post Content widget wraps it: that widget is where the post's own
	 * content goes to be edited. Any other template would leave nothing to
	 * click on, so the post is edited on its own there.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	public static function resolve() {
		if ( is_admin() || is_feed() || is_embed() ) {
			return;
		}

		$preview = PP_Helper::is_preview_mode();
		$type    = self::request_type();

		if ( ! $type || ( $preview && 'single' !== $type ) ) {
			return;
		}

		$template = PP_Site_Builder::get_template_for( $type );
		$content  = PP_Site_Builder::get_content_id( $template );

		if ( ! $content || ( $preview && ! self::wraps_preview( $content ) ) ) {
			return;
		}

		self::$type     = $type;
		self::$template = $template;
		self::$content  = $content;

		add_action( 'wp_enqueue_scripts', __CLASS__ . '::enqueue_styles' );
		add_filter( 'body_class', __CLASS__ . '::body_class' );
		add_filter( 'template_include', __CLASS__ . '::template_include', 999 );
	}

	/**
	 * Whether a Single template wraps the post the editor previews: the post
	 * is the one being viewed, and the template has a Post Content widget to
	 * put it in.
	 *
	 * @since 3.3.0
	 * @param int $template Template content ID.
	 * @return bool
	 */
	private static function wraps_preview( $template ) {
		$elementor = \Elementor\Plugin::$instance;

		// Not the preview's own post ID: Elementor sets that later, on template_redirect.
		if ( ! PP_Helper::is_preview_mode( (int) get_queried_object_id() ) ) {
			return false;
		}

		$document = $elementor->documents->get( $template );
		$widget   = PP_Helper::get_widget_name( 'Post_Content' );
		$found    = false;

		// Switched off on the Elements screen, it would print nothing to edit.
		if ( $document && $elementor->widgets_manager->get_widget_types( $widget ) ) {
			$elementor->db->iterate_data( $document->get_elements_data(), function ( $element ) use ( $widget, &$found ) {
				if ( isset( $element['widgetType'] ) && $widget === $element['widgetType'] ) {
					$found = true;
				}

				return $element;
			} );
		}

		return $found;
	}

	/**
	 * Which content template type this request is for, or ''.
	 *
	 * Store pages are left alone, as PowerPack Pro leaves them to its store
	 * templates whether or not the store has one: a product needs a product
	 * layout, and the cart, checkout and account pages are pages only in
	 * name. Leaving them here too means a site shows the same page in both.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public static function request_type() {
		if ( PP_Site_Builder::has_woocommerce() && self::is_store_page() ) {
			return '';
		}

		if ( is_404() ) {
			return 'not_found';
		}

		if ( is_search() ) {
			return 'search_results';
		}

		if ( is_singular() ) {
			return 'single';
		}

		return is_archive() || is_home() ? 'archive' : '';
	}

	/**
	 * Whether this request is one of the store's pages.
	 *
	 * The pages PowerPack Pro's store templates take: a product, the shop
	 * and product archives, a product search, and the cart, checkout and
	 * account pages, order received included.
	 *
	 * @since 3.3.0
	 * @return bool
	 */
	private static function is_store_page() {
		$checks = [
			'is_product',
			'is_shop',
			'is_product_taxonomy',
			'is_cart',
			'is_checkout',
			'is_account_page',
		];

		foreach ( $checks as $check ) {
			if ( function_exists( $check ) && call_user_func( $check ) ) {
				return true;
			}
		}

		return is_search() && 'product' === get_query_var( 'post_type' );
	}

	/**
	 * Whether a template of this type is serving the request.
	 *
	 * @since 3.3.0
	 * @param string $type Template type.
	 * @return bool
	 */
	public static function handles( $type ) {
		return $type === self::$type && self::$content;
	}

	/**
	 * Whether the active theme is a block theme.
	 *
	 * @since 3.3.0
	 * @return bool
	 */
	public static function is_block_theme() {
		return function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
	}

	/* ---------------------------------------------------------------------
	 * Output
	 * ------------------------------------------------------------------ */

	/**
	 * The template's styles in the head, before anything renders.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	public static function enqueue_styles() {
		// Elementor 4 loads V4 element styles only for posts announced before it enqueues
		// its styles, which happens once, in the call below.
		if ( self::$content ) {
			do_action( 'elementor/post/render', self::$content );
		}

		\Elementor\Plugin::instance()->frontend->enqueue_styles();

		if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
			( new \Elementor\Core\Files\CSS\Post( self::$content ) )->enqueue();
		}
	}

	/**
	 * Mark the page as one a Site Builder template renders.
	 *
	 * @since 3.3.0
	 * @param array $classes Body classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		$classes[] = 'pp-site-builder-' . str_replace( '_', '-', self::$type );

		return $classes;
	}

	/**
	 * PowerPack's page template for this request.
	 *
	 * @since 3.3.0
	 * @param string $template Template file WordPress chose.
	 * @return string
	 */
	public static function template_include( $template ) {
		if ( ! self::$content ) {
			return $template;
		}

		self::set_page( PP_Site_Builder::get_layout( self::$template ), __CLASS__ . '::render_main', null, true );

		return self::page_template();
	}

	/**
	 * The template's content.
	 *
	 * A single post is set up as the loop's current post first, as a theme's
	 * single.php would, so widgets that read the post find it. An archive's
	 * loop is left for the widgets that list it.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	public static function render_main() {
		if ( 'single' === self::$type && have_posts() ) {
			the_post();
		}

		echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( self::$content ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/* ---------------------------------------------------------------------
	 * The page around a template
	 * ------------------------------------------------------------------ */

	/**
	 * Say what page.php prints.
	 *
	 * @since 3.3.0
	 * @param string      $layout   One of PP_Site_Builder::LAYOUTS.
	 * @param callable    $main     Prints the template.
	 * @param string|null $header   Name passed to get_header() and get_footer(), such as 'shop'.
	 * @param bool        $landmark Whether to put the template in a <main> on every theme,
	 *                              not only on a block theme, which has no file of its own to.
	 * @return void
	 */
	public static function set_page( $layout, $main, $header = null, $landmark = false ) {
		self::$page = [
			'layout'   => in_array( $layout, PP_Site_Builder::LAYOUTS, true ) ? $layout : 'theme',
			'main'     => $main,
			'header'   => $header,
			'landmark' => (bool) $landmark,
		];
	}

	/**
	 * What page.php prints, or null when nothing set it.
	 *
	 * @since 3.3.0
	 * @return array|null
	 */
	public static function page() {
		return self::$page;
	}

	/**
	 * The page template file.
	 *
	 * @since 3.3.0
	 * @return string
	 */
	public static function page_template() {
		return POWERPACK_ELEMENTS_LITE_PATH . 'templates/site-builder/page.php';
	}

	/**
	 * Print the template, in a <main> when asked or when the page needs one.
	 *
	 * @since 3.3.0
	 * @param bool $landmark Whether to wrap it in a <main> whatever the page asked for.
	 * @return void
	 */
	public static function print_main( $landmark = false ) {
		if ( ! self::$page ) {
			return;
		}

		$landmark = $landmark || self::$page['landmark'];

		if ( $landmark ) {
			echo '<main class="pp-site-builder-main">';
		}

		call_user_func( self::$page['main'] );

		if ( $landmark ) {
			echo '</main>';
		}
	}
}

PP_Site_Builder_Render::init();
