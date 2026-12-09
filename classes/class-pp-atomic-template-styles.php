<?php
/**
 * Elementor 4 styles for templates embedded by PowerPack widgets.
 *
 * @package PowerpackElementsLite
 */

namespace PowerpackElementsLite\Classes;

use Elementor\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Loads the Elementor 4 element styles of saved templates that PowerPack renders.
 *
 * Elementor prints the styles of V4 elements, and the global classes they use, only for
 * posts announced through `elementor/post/render` before the page head is printed. It
 * announces the post being viewed, and Elementor Pro announces the templates its own
 * widgets and locations embed. Nothing announces a template rendered by a PowerPack
 * widget, so V4 elements inside it rendered without their styles.
 *
 * Whenever a post is announced, this finds the templates its PowerPack widgets will
 * render and announces those too, which also reaches templates nested inside them.
 * Template IDs are read from each widget's own template controls rather than from a
 * list kept here, and only where the control is visible: a template left selected
 * after the content type was switched away from it does not render, so it is skipped.
 *
 * That scan only helps when the host post is announced. A template PowerPack renders
 * on a page nobody announced, such as a widget inside a third-party template, is
 * announced at render time instead by ensure_styles(), with Elementor's style pass
 * run again in the footer when it has already run.
 *
 * @since 3.3.0
 */
class PP_Atomic_Template_Styles {

	/**
	 * Control type of PowerPack's template pickers.
	 *
	 * @since 3.3.0
	 */
	const TEMPLATE_CONTROL_TYPE = 'pp-query';

	/**
	 * Every template picker's `query_type` starts with this: templates, templates-all, templates-page, ...
	 *
	 * @since 3.3.0
	 */
	const TEMPLATE_QUERY_PREFIX = 'templates';

	/**
	 * Hook that runs Elementor's V4 style pass.
	 *
	 * @since 3.3.0
	 */
	const STYLE_PASS_HOOK = 'elementor/frontend/after_enqueue_post_styles';

	/**
	 * Whether Elementor has V4 element styles to load.
	 *
	 * @since 3.3.0
	 * @var bool
	 */
	private static $enabled = false;

	/**
	 * Posts announced through `elementor/post/render` during this request, by anyone.
	 *
	 * @since 3.3.0
	 * @var array<int, true>
	 */
	private static $announced = [];

	/**
	 * Whether a post was announced after Elementor's style pass, so the pass has to run again.
	 *
	 * @since 3.3.0
	 * @var bool
	 */
	private static $rerun_style_pass = false;

	/**
	 * Template IDs found per post during this request.
	 *
	 * @since 3.3.0
	 * @var array<int, int[]>
	 */
	private static $template_ids = [];

	/**
	 * Template controls per widget type, as [ 'control' => array, 'repeater' => array|null ].
	 *
	 * @since 3.3.0
	 * @var array<string, array[]>
	 */
	private static $template_controls = [];

	/**
	 * Hook in when Elementor has V4 element styles to load.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	public static function init() {
		if ( ! class_exists( '\Elementor\Modules\AtomicWidgets\Styles\Atomic_Styles_Manager' ) ) {
			return;
		}

		self::$enabled = true;

		add_action( 'elementor/post/render', [ __CLASS__, 'announce_templates' ] );
		add_filter( 'elementor/document/related_posts', [ __CLASS__, 'add_related_posts' ], 10, 2 );
	}

	/**
	 * Make sure a post PowerPack is about to render gets its V4 styles.
	 *
	 * Call it right before rendering a saved template or an Elementor-built post. When
	 * the post was announced already, which is the usual case, this does nothing.
	 *
	 * Otherwise it announces the post now. If Elementor has not run its style pass yet,
	 * as on pages it only handles from `wp_footer`, the pass picks the post up. If the
	 * pass already ran in the head, announce_templates() has it run once more in the
	 * footer; WordPress prints the styles enqueued then with its late styles.
	 *
	 * @since 3.3.0
	 * @param int|string $post_id Post ID.
	 * @return void
	 */
	public static function ensure_styles( $post_id ) {
		$post_id = absint( $post_id );

		if ( ! self::$enabled || ! $post_id || isset( self::$announced[ $post_id ] ) ) {
			return;
		}

		do_action( 'elementor/post/render', $post_id );
	}

	/**
	 * Schedule Elementor's style pass to run again, once, when a post is announced after it ran.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	private static function maybe_schedule_style_pass() {
		if ( self::$rerun_style_pass || ! did_action( self::STYLE_PASS_HOOK ) ) {
			return;
		}

		self::$rerun_style_pass = true;

		// After Elementor's own wp_footer (10), which may run the pass for the first time,
		// and before print_late_styles() (wp_print_footer_scripts at 20).
		add_action( 'wp_footer', [ __CLASS__, 'rerun_style_pass' ], 11 );
	}

	/**
	 * Run Elementor's style pass again for posts announced after it ran.
	 *
	 * It only renders and enqueues; the styles of posts it handled before come from
	 * Elementor's cache and re-enqueueing them is a no-op.
	 *
	 * @since 3.3.0
	 * @return void
	 */
	public static function rerun_style_pass() {
		do_action( self::STYLE_PASS_HOOK ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Elementor core hook.
	}

	/**
	 * Announce the templates embedded in an announced post.
	 *
	 * Each announcement runs this handler again, which reaches nested templates; the
	 * $announced guard stops two templates that embed each other from looping.
	 *
	 * A post announced after Elementor's style pass, by PowerPack or anyone else (Elementor
	 * Pro announces template shortcodes as they render), gets the pass run again.
	 *
	 * @since 3.3.0
	 * @param int|string $post_id Announced post ID.
	 * @return void
	 */
	public static function announce_templates( $post_id ) {
		$post_id = absint( $post_id );

		if ( ! $post_id || isset( self::$announced[ $post_id ] ) ) {
			return;
		}

		self::$announced[ $post_id ] = true;

		self::maybe_schedule_style_pass();

		foreach ( self::get_template_ids( $post_id ) as $template_id ) {
			if ( ! isset( self::$announced[ $template_id ] ) ) {
				do_action( 'elementor/post/render', $template_id );
			}
		}
	}

	/**
	 * List a post's embedded templates as related, so their global classes load with it.
	 *
	 * Elementor follows the relation further down itself.
	 *
	 * @since 3.3.0
	 * @param array      $related Related post IDs.
	 * @param int|string $post_id Post ID.
	 * @return array
	 */
	public static function add_related_posts( $related, $post_id ) {
		$template_ids = self::get_template_ids( absint( $post_id ) );

		if ( empty( $template_ids ) ) {
			return $related;
		}

		return array_values( array_unique( array_merge( (array) $related, $template_ids ) ) );
	}

	/**
	 * Templates the PowerPack widgets in a post will render.
	 *
	 * @since 3.3.0
	 * @param int $post_id Post ID.
	 * @return int[]
	 */
	private static function get_template_ids( $post_id ) {
		if ( ! $post_id ) {
			return [];
		}

		if ( isset( self::$template_ids[ $post_id ] ) ) {
			return self::$template_ids[ $post_id ];
		}

		// Claimed before the scan, so a template reached again while scanning returns nothing.
		self::$template_ids[ $post_id ] = [];

		$document = Plugin::$instance->documents->get( $post_id );

		if ( ! $document || ! $document->is_built_with_elementor() ) {
			return [];
		}

		$found = [];

		self::collect_template_ids( $document->get_elements_data(), $found );

		$template_ids = [];

		foreach ( array_unique( $found ) as $template_id ) {
			// The same checks Content Reveal makes before rendering. A widget that skips the WPML
			// lookup renders another ID on translated pages; ensure_styles() covers that one.
			$template_id = absint( apply_filters( 'wpml_object_id', $template_id, 'elementor_library', true ) );

			if ( $template_id && $template_id !== $post_id && 'elementor_library' === get_post_type( $template_id ) && 'publish' === get_post_status( $template_id ) ) {
				$template_ids[] = $template_id;
			}
		}

		self::$template_ids[ $post_id ] = array_values( array_unique( $template_ids ) );

		return self::$template_ids[ $post_id ];
	}

	/**
	 * Walk an element tree, collecting the templates its widgets render.
	 *
	 * @since 3.3.0
	 * @param array $elements Elements data.
	 * @param int[] $found    Template IDs found so far.
	 * @return void
	 */
	private static function collect_template_ids( $elements, array &$found ) {
		if ( ! is_array( $elements ) ) {
			return;
		}

		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			if ( 'widget' === ( $element['elType'] ?? '' ) && ! empty( $element['widgetType'] ) ) {
				$found = array_merge( $found, self::get_widget_template_ids( $element ) );
			}

			if ( ! empty( $element['elements'] ) ) {
				self::collect_template_ids( $element['elements'], $found );
			}
		}
	}

	/**
	 * Templates one widget renders: the values of its visible template controls.
	 *
	 * @since 3.3.0
	 * @param array $element Widget data.
	 * @return int[]
	 */
	private static function get_widget_template_ids( array $element ) {
		$controls = self::get_template_controls( $element['widgetType'] );

		if ( empty( $controls ) ) {
			return [];
		}

		$widget = Plugin::$instance->elements_manager->create_element_instance( $element );

		if ( ! $widget ) {
			return [];
		}

		// Saved values merged with control defaults, repeater items included; conditions are checked against these.
		$settings = $widget->get_settings();
		$ids      = [];

		foreach ( $controls as $entry ) {
			$control  = $entry['control'];
			$repeater = $entry['repeater'];

			if ( ! $repeater ) {
				if ( $widget->is_control_visible( $control, $settings ) ) {
					$ids[] = $settings[ $control['name'] ] ?? 0;
				}

				continue;
			}

			if ( ! $widget->is_control_visible( $repeater, $settings ) || empty( $settings[ $repeater['name'] ] ) || ! is_array( $settings[ $repeater['name'] ] ) ) {
				continue;
			}

			foreach ( $settings[ $repeater['name'] ] as $item ) {
				if ( is_array( $item ) && $widget->is_control_visible( $control, $item ) ) {
					$ids[] = $item[ $control['name'] ] ?? 0;
				}
			}
		}

		return array_filter( array_map( 'absint', $ids ) );
	}

	/**
	 * A widget type's template controls, top level and inside repeaters.
	 *
	 * @since 3.3.0
	 * @param string $widget_type Widget name.
	 * @return array[]
	 */
	private static function get_template_controls( $widget_type ) {
		if ( isset( self::$template_controls[ $widget_type ] ) ) {
			return self::$template_controls[ $widget_type ];
		}

		$controls = [];
		$widget   = Plugin::$instance->widgets_manager->get_widget_types( $widget_type );

		if ( $widget ) {
			foreach ( $widget->get_controls() as $control ) {
				if ( self::is_template_control( $control ) ) {
					$controls[] = [
						'control'  => $control,
						'repeater' => null,
					];

					continue;
				}

				if ( 'repeater' !== ( $control['type'] ?? '' ) || empty( $control['fields'] ) ) {
					continue;
				}

				foreach ( $control['fields'] as $field ) {
					if ( self::is_template_control( $field ) ) {
						$controls[] = [
							'control'  => $field,
							'repeater' => $control,
						];
					}
				}
			}
		}

		self::$template_controls[ $widget_type ] = $controls;

		return $controls;
	}

	/**
	 * Whether a control picks a saved template.
	 *
	 * @since 3.3.0
	 * @param mixed $control Control args.
	 * @return bool
	 */
	private static function is_template_control( $control ) {
		return is_array( $control )
			&& self::TEMPLATE_CONTROL_TYPE === ( $control['type'] ?? '' )
			&& 0 === strpos( (string) ( $control['query_type'] ?? '' ), self::TEMPLATE_QUERY_PREFIX );
	}
}

