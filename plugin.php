<?php
namespace PowerpackElementsLite;

use Elementor\Utils;
use PowerpackElementsLite\Classes\PP_Config;
use PowerpackElementsLite\Classes\PP_Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit; } // Exit if accessed directly

/**
 * Main class plugin
 */
class PowerpackLitePlugin {

	/**
	 * @var Plugin
	 */
	private static $_instance;

	/**
	 * @var Manager
	 */
	private $_extensions_manager;

	/**
	 * @var Manager
	 */
	public $modules_manager;

	/**
	 * @var array
	 */
	private $_localize_settings = [];

	/**
	 * @return string
	 */
	public function get_version() {
		return POWERPACK_ELEMENTS_LITE_VER;
	}

	/**
	 * Throw error on object clone
	 *
	 * The whole idea of the singleton design pattern is that there is a single
	 * object therefore, we don't want the object to be cloned.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function __clone() {
		// Cloning instances of the class is forbidden
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Cheatin&#8217; huh?', 'powerpack-lite-for-elementor' ), '1.0.0' );
	}

	/**
	 * Disable unserializing of the class
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function __wakeup() {
		// Unserializing instances of the class is forbidden
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Cheatin&#8217; huh?', 'powerpack-lite-for-elementor' ), '1.0.0' );
	}

	/**
	 * @return Plugin
	 */
	public static function instance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}

		return self::$_instance;
	}

	private function _includes() {
		require POWERPACK_ELEMENTS_LITE_PATH . 'includes/extensions-manager.php';
		require POWERPACK_ELEMENTS_LITE_PATH . 'includes/modules-manager.php';
	}

	public function autoload( $class ) {
		if ( 0 !== strpos( $class, __NAMESPACE__ ) ) {
			return;
		}

		static $class_map = [
			'PowerpackElementsLite\\Extensions\\Contracts\\Atomic_Extension_Interface'        => 'extensions/_shared/contracts/interface-atomic-extension.php',
			'PowerpackElementsLite\\Extensions\\Atomic\\Atomic_Bridge'                       => 'extensions/_shared/atomic/class-atomic-bridge.php',
			'PowerpackElementsLite\\Extensions\\Atomic\\Controls\\PP_Atomic_Color_Control'   => 'extensions/_shared/atomic/controls/class-pp-atomic-color-control.php',
			'PowerpackElementsLite\\Extensions\\Atomic\\Controls\\PP_Atomic_UI_Control'      => 'extensions/_shared/atomic/controls/class-pp-atomic-ui-control.php',
			'PowerpackElementsLite\\Extensions\\Display_Conditions\\Key_Value_Array_Prop_Type' => 'extensions/display-conditions/class-key-value-array-prop-type.php',
		];

		if ( isset( $class_map[ $class ] ) ) {
			$mapped = POWERPACK_ELEMENTS_LITE_PATH . $class_map[ $class ];
			if ( is_readable( $mapped ) ) {
				include $mapped;
				return;
			}
		}

		$filename = strtolower(
			preg_replace(
				[ '/^' . __NAMESPACE__ . '\\\/', '/([a-z])([A-Z])/', '/_/', '/\\\/' ],
				[ '', '$1-$2', '-', DIRECTORY_SEPARATOR ],
				$class
			)
		);
		$filename = POWERPACK_ELEMENTS_LITE_PATH . $filename . '.php';

		if ( is_readable( $filename ) ) {
			include $filename;
		}
	}

	public function get_localize_settings() {
		return $this->_localize_settings;
	}

	public function add_localize_settings( $setting_key, $setting_value = null ) {
		if ( is_array( $setting_key ) ) {
			$this->_localize_settings = array_replace_recursive( $this->_localize_settings, $setting_key );

			return;
		}

		if ( ! is_array( $setting_value ) || ! isset( $this->_localize_settings[ $setting_key ] ) || ! is_array( $this->_localize_settings[ $setting_key ] ) ) {
			$this->_localize_settings[ $setting_key ] = $setting_value;

			return;
		}

		$this->_localize_settings[ $setting_key ] = array_replace_recursive( $this->_localize_settings[ $setting_key ], $setting_value );
	}

	public function register_styles() {
		$settings     = \PowerpackElementsLite\Classes\PP_Admin_Settings::get_settings();
		$debug_suffix = ( PP_Helper::is_script_debug() ) ? '' : '.min';
		$path         = ( PP_Helper::is_script_debug() ) ? 'assets/css/' : 'assets/css/min/';

		wp_register_style(
			'pp-extensions',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'extensions' . $debug_suffix . '.css',
			array(),
			POWERPACK_ELEMENTS_LITE_VER
		);

		wp_register_style(
			'pp-tooltip',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'tooltip' . $debug_suffix . '.css',
			array(),
			POWERPACK_ELEMENTS_LITE_VER
		);

		wp_register_style(
			'pp-swiper',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'pp-swiper' . $debug_suffix . '.css',
			array(),
			POWERPACK_ELEMENTS_LITE_VER
		);

		wp_register_style(
			'pp-image-filters',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'image-filters' . $debug_suffix . '.css',
			array(),
			POWERPACK_ELEMENTS_LITE_VER
		);

		wp_register_style(
			'pp-interactive-circle-animations',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'widget-interactive-circle-animations' . $debug_suffix . '.css',
			array(),
			POWERPACK_ELEMENTS_LITE_VER
		);
	}

	public function register_style_scripts() {
		$settings = \PowerpackElementsLite\Classes\PP_Admin_Settings::get_settings();
		$suffix   = ( PP_Helper::is_script_debug() ) ? '' : '.min';
		$path     = ( PP_Helper::is_script_debug() ) ? 'assets/js/' : 'assets/js/min/';

		$this->register_styles();

		wp_register_script(
			'pp-advanced-accordion',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-accordion' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-buttons',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-buttons' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		// Shared Swiper carousel handler (PPCarouselBase). Widget scripts that extend it list it as a dependency.
		wp_register_script(
			'pp-carousel-base',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-carousel-base' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_localize_script(
			'pp-carousel-base',
			'ppCarouselBaseScript',
			[
				'i18n' => PP_Helper::get_carousel_a11y_strings(),
			]
		);

		wp_register_script(
			'pp-carousel',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-carousel' . $suffix . '.js',
			array(
				'jquery',
				'pp-carousel-base',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-content-reveal',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-content-reveal' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-counter',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-counter' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-gravity-forms',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-gravity-forms' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_localize_script(
			'pp-gravity-forms',
			'ppGravityFormsScript',
			[
				'form_has_errors' => esc_html__( 'The form has errors. Please review the highlighted fields.', 'powerpack-lite-for-elementor' ),
				'submitting'      => esc_html__( 'Submitting form, please wait.', 'powerpack-lite-for-elementor' ),
			]
		);

		wp_register_script(
			'pp-ninja-forms',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-ninja-forms' . $suffix . '.js',
			[
				'jquery',
			],
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_localize_script(
			'pp-ninja-forms',
			'ppNinjaFormsScript',
			[
				'form_has_errors' => esc_html__( 'The form has errors. Please review the highlighted fields.', 'powerpack-lite-for-elementor' ),
				'submitting'      => esc_html__( 'Submitting form, please wait.', 'powerpack-lite-for-elementor' ),
			]
		);

		wp_register_script(
			'pp-wpforms',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-wpforms' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_localize_script(
			'pp-wpforms',
			'ppWPFormsScript',
			[
				'form_has_errors' => esc_html__( 'The form has errors. Please review the highlighted fields.', 'powerpack-lite-for-elementor' ),
				'submitting'      => esc_html__( 'Submitting form, please wait.', 'powerpack-lite-for-elementor' ),
				/* translators: 1: current page number, 2: total number of pages */
				'page_status'     => esc_html__( 'Step %1$s of %2$s', 'powerpack-lite-for-elementor' ),
			]
		);

		wp_register_script(
			'pp-hotspots',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-hotspots' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-image-accordion',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-image-accordion' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-flipbox',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-flipbox' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-image-comparison',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-image-comparison' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-instafeed',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-instafeed' . $suffix . '.js',
			array(
				'jquery',
				'pp-masonry',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_localize_script(
			'pp-instafeed',
			'ppInstafeedScript',
			[
				'i18n' => PP_Helper::get_carousel_a11y_strings(),
			]
		);

		wp_register_script(
			'pp-interactive-circle',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-interactive-circle' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-marquee',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-marquee' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-chartjs',
			POWERPACK_ELEMENTS_LITE_URL . 'assets/lib/chartjs/chart.umd.min.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		// Other addons ship Chart.js 2.x/3.x under the same `window.Chart` global.
		// Keep a private reference to our 4.x build and hand the global back.
		// Guarded because this method can run more than once, duplicating inline scripts.
		wp_add_inline_script( 'pp-chartjs', 'if ( ! window.ppChartJS ) { window.ppPrevChart = window.Chart; }', 'before' );
		wp_add_inline_script( 'pp-chartjs', 'if ( ! window.ppChartJS ) { window.ppChartJS = window.Chart; if ( window.ppPrevChart ) { window.Chart = window.ppPrevChart; } delete window.ppPrevChart; }', 'after' );

		wp_register_script(
			'pp-chart',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-charts' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-contact-form-7',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-contact-form-7' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-fluent-forms',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-fluent-forms' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-formidable-forms',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-formidable-forms' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-forminator-forms',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-forminator-forms' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_localize_script(
			'pp-forminator-forms',
			'ppForminatorFormsScript',
			[
				'form_has_errors' => esc_html__( 'The form has errors. Please review the highlighted fields.', 'powerpack-lite-for-elementor' ),
				'submitting'      => esc_html__( 'Submitting form, please wait.', 'powerpack-lite-for-elementor' ),
				/* translators: 1: current page number, 2: total number of pages */
				'page_status'     => esc_html__( 'Step %1$s of %2$s', 'powerpack-lite-for-elementor' ),
			]
		);

		// Event Calendar widget. FullCalendar 6 injects its own CSS from the
		// bundle, so it is registered as a script only.
		wp_register_script(
			'fullcalendar',
			POWERPACK_ELEMENTS_LITE_URL . 'assets/lib/fullcalendar/index.global' . $suffix . '.js',
			array(),
			'6.1.22',
			true
		);

		wp_register_script(
			'pp-event-calendar',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-event-calendar' . $suffix . '.js',
			array(
				'jquery',
				'fullcalendar',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-slide-menu',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'pp-slide-menu' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-scroll-image',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-scroll-image' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-pricing-table',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-pricing-table' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-progress-bar',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-progress-bar' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-twitter',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-twitter' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-masonry',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'pp-masonry' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'jquery-event-move',
			POWERPACK_ELEMENTS_LITE_URL . 'assets/lib/jquery-event-move/jquery.event.move' . $suffix . '.js',
			array(
				'jquery',
			),
			'2.0.0',
			true
		);

		wp_register_script(
			'pp-jquery-plugin',
			POWERPACK_ELEMENTS_LITE_URL . 'assets/js/jquery.plugin.js',
			[
				'jquery',
			],
			'1.0.0',
			true
		);

		wp_register_script(
			'pp-countdown-plugin',
			POWERPACK_ELEMENTS_LITE_URL . 'assets/lib/countdown/jquery.countdown' . $suffix . '.js',
			[
				'jquery',
				'pp-jquery-plugin',
			],
			'2.1.0',
			true
		);

		/*
		 * Keep our countdown library private. Other plugins ship their own
		 * copies under the same global $.countdown / $.fn.countdown names, and
		 * whichever loads last took over every countdown on the page. Right after our copy runs, its instance is
		 * saved as $.ppCountdown with its own $.fn.ppCountdown bridge, and any
		 * copy that was there before is put back.
		 *
		 * This method runs on several hooks per request, so the inline scripts
		 * are added only once.
		 */
		if ( ! wp_scripts()->get_data( 'pp-countdown-plugin', 'after' ) ) {
			wp_add_inline_script( 'pp-countdown-plugin', 'window.ppPrevCountdown = { inst: jQuery.countdown, fn: jQuery.fn.countdown };', 'before' );
			wp_add_inline_script(
				'pp-countdown-plugin',
				'( function( $ ) {
				var inst = $.countdown, prev = window.ppPrevCountdown || {};
				delete window.ppPrevCountdown;
				if ( $.ppCountdown || ! inst || inst === prev.inst ) { return; }
				$.ppCountdown = inst;
				$.fn.ppCountdown = function( options ) {
					var otherArgs = Array.prototype.slice.call( arguments, 1 );
					if ( inst._isNotChained( options, otherArgs ) ) {
						return inst[ options ].apply( inst, [ this[0] ].concat( otherArgs ) );
					}
					return this.each( function() {
						if ( typeof options === "string" ) {
							if ( options[0] === "_" || ! inst[ options ] ) { throw "Unknown method: " + options; }
							inst[ options ].apply( inst, [ this ].concat( otherArgs ) );
						} else {
							inst._attach( this, options );
						}
					} );
				};
				if ( prev.inst ) { $.countdown = prev.inst; $.fn.countdown = prev.fn; }
			} )( jQuery );',
				'after'
			);
		}

		wp_register_script(
			'pp-countdown',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-countdown' . $suffix . '.js',
			[
				'jquery',
			],
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-testimonials',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-testimonials' . $suffix . '.js',
			[
				'jquery',
			],
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_localize_script(
			'pp-testimonials',
			'ppTestimonialsScript',
			[
				'i18n' => PP_Helper::get_carousel_a11y_strings(),
			]
		);

		wp_register_script(
			'twitter-widgets',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'twitter-widgets' . $suffix . '.js',
			[
				'jquery',
			],
			'1.0.0',
			true
		);

		wp_register_script(
			'powerpack-pp-posts',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-posts' . $suffix . '.js',
			[
				'jquery',
				'pp-masonry',
				'pp-carousel-base',
			],
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_localize_script(
			'powerpack-pp-posts',
			'ppPostsScript',
			[
				'ajax_url'      => admin_url( 'admin-ajax.php' ),
				'posts_nonce'   => wp_create_nonce( 'pp-posts-widget-nonce' ),
				'posts_loaded'  => esc_html__( 'New posts loaded', 'powerpack-lite-for-elementor' ),
				'load_error'    => esc_html__( 'Something went wrong while loading. Please refresh the page and try again.', 'powerpack-lite-for-elementor' ),
				/* translators: %s: filter name */
				'filter_status' => esc_html__( 'Showing posts for %s', 'powerpack-lite-for-elementor' ),
			]
		);

		wp_register_script(
			'pp-tooltipster',
			POWERPACK_ELEMENTS_LITE_URL . 'assets/lib/tooltipster/tooltipster' . $suffix . '.js',
			[
				'jquery',
			],
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-atomic-bridge',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'pp-atomic-bridge' . $suffix . '.js',
			array(
				'jquery',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-animated-gradient-bg',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'pp-gradient-bg-animation' . $suffix . '.js',
			array(
				'jquery',
				'pp-atomic-bridge',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-custom-cursor',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'pp-custom-cursor' . $suffix . '.js',
			array(
				'jquery',
				'pp-atomic-bridge',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_register_script(
			'pp-wrapper-link',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend-wrapper-link' . $suffix . '.js',
			array(
				'jquery',
				'pp-atomic-bridge',
			),
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		$localize_data = PP_Helper::apply_deprecated_filter(
			'pp_elements_lite_js_localize',
			'powerpack_elements_js_localize',
			[
				'ajax_url' => admin_url( 'admin-ajax.php' ),
			],
			[],
			'2.9.10'
		);

		wp_localize_script( 'jquery', 'pp', $localize_data );
	}

	/**
	 * Enqueue frontend styles
	 *
	 * @since 1.3.3
	 *
	 * @access public
	 */
	public function enqueue_frontend_styles() {
		$debug_suffix = ( PP_Helper::is_script_debug() ) ? '' : '.min';
		$path         = ( PP_Helper::is_script_debug() ) ? 'assets/css/' : 'assets/css/min/';

		/* wp_enqueue_style(
			'powerpack-frontend',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'frontend' . $debug_suffix . '.css',
			[],
			POWERPACK_ELEMENTS_LITE_VER
		); */

		if ( class_exists( 'GFCommon' ) && \Elementor\Plugin::$instance->preview->is_preview_mode() && PP_Helper::is_widget_active( 'Gravity_Forms' ) ) {
			$gf_forms = \RGFormsModel::get_forms( null, 'title' );
			foreach ( $gf_forms as $form ) {
				if ( '0' !== $form->id ) {
					wp_enqueue_script( 'gform_gravityforms' );
					gravity_form_enqueue_scripts( $form->id );
				}
			}
		}

		if ( function_exists( 'wpforms' ) ) {
			wpforms()->frontend->assets_css();
		}
	}

	/**
	 * Enqueue editor styles
	 *
	 * @since 1.3.3
	 *
	 * @access public
	 */
	public function enqueue_editor_styles() {
		wp_enqueue_style(
			'powerpack-editor',
			POWERPACK_ELEMENTS_LITE_URL . 'assets/css/editor.css',
			[],
			POWERPACK_ELEMENTS_LITE_VER
		);

		wp_enqueue_style(
			'powerpack-icons',
			POWERPACK_ELEMENTS_LITE_URL . 'assets/lib/ppicons/css/powerpack-icons.css',
			[],
			POWERPACK_ELEMENTS_LITE_VER
		);
	}

	/**
	 * Enqueue editor scripts
	 *
	 * @since 1.3.3
	 *
	 * @access public
	 */
	public function enqueue_editor_scripts() {
		wp_enqueue_script(
			'powerpack-editor',
			POWERPACK_ELEMENTS_LITE_URL . 'assets/js/editor.js',
			[
				'jquery',
			],
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		$suffix = ( PP_Helper::is_script_debug() ) ? '' : '.min';
		$path   = ( PP_Helper::is_script_debug() ) ? 'assets/js/' : 'assets/js/min/';

		// The upgrade popup for the locked PowerPack Pro widgets in the panel.
		wp_enqueue_script(
			'powerpack-upgrade',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'editor-panel-upgrade' . $suffix . '.js',
			[],
			POWERPACK_ELEMENTS_LITE_VER,
			true
		);

		wp_localize_script(
			'powerpack-upgrade',
			'ppUpgradePromotion',
			[
				/* translators: %s: widget name. */
				'title'   => __( '%s Widget', 'powerpack-lite-for-elementor' ),
				/* translators: %s: widget name. */
				'content' => __( '%s is a PowerPack Pro widget. Upgrade to PowerPack Pro to use it, along with every other Pro widget and extension.', 'powerpack-lite-for-elementor' ),
				'button'  => __( 'Upgrade to PowerPack Pro', 'powerpack-lite-for-elementor' ),
				'url'     => 'https://powerpackelements.com/upgrade/?utm_medium=pp-elements-lite&utm_source=pp-editor-icons&utm_campaign=pp-pro-upgrade',
			]
		);
	}

	public function enqueue_panel_scripts() {}

	public function enqueue_editor_preview_styles() {
		$debug_suffix = ( PP_Helper::is_script_debug() ) ? '' : '.min';
		$path         = ( PP_Helper::is_script_debug() ) ? 'assets/css/' : 'assets/css/min/';

		wp_enqueue_style(
			'powerpack-editor',
			POWERPACK_ELEMENTS_LITE_URL . $path . 'editor' . $debug_suffix . '.css',
			array(),
			POWERPACK_ELEMENTS_LITE_VER
		);
	}

	/**
	 * Register Group Controls
	 *
	 * @since 1.2.9
	 */
	public function include_group_controls() {
		// Include Control Groups
		require POWERPACK_ELEMENTS_LITE_PATH . 'includes/controls/groups/transition.php';

		// Add Control Groups
		\Elementor\Plugin::instance()->controls_manager->add_group_control( 'pp-transition', new Group_Control_Transition() );
	}

	/**
	 * Register Controls
	 *
	 * @since 1.2.9
	 *
	 * @access private
	 */
	public function register_controls() {

		// Include Controls
		require POWERPACK_ELEMENTS_LITE_PATH . 'includes/controls/query.php';

		// Register Controls
		//\Elementor\Plugin::instance()->controls_manager->register_control( 'pp-query', new Control_Query() );

		if ( defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, '3.5.0', '>=' ) ) {
			\Elementor\Plugin::instance()->controls_manager->register( new Control_Query() );
		} else {
			\Elementor\Plugin::instance()->controls_manager->register_control( 'pp-query', new Control_Query() );
		}
	}

	public function elementor_init() {
		// Elementor 4 styles for templates embedded by PowerPack widgets.
		require_once POWERPACK_ELEMENTS_LITE_PATH . 'classes/class-pp-atomic-template-styles.php';
		Classes\PP_Atomic_Template_Styles::init();

		$this->modules_manager = new Modules_Manager();
		$this->_extensions_manager = new Extensions_Manager();
	}

	/**
	 * Register Elementor widget category
	 *
	 * @since 2.6.7
	 * @access public
	 *
	 * @param ElementorElements_Manager $manager Elements manager.
	 */
	public function register_category( $manager ) {
		// Add element category in panel
		$manager->add_category(
			'powerpack-elements', // This is the name of your addon's category and will be used to group your widgets/elements in the Edit sidebar pane!
			array(
				'title' => __( 'PowerPack Elements', 'powerpack-lite-for-elementor' ), // The title of your modules category - keep it simple and short!
				'icon'  => 'font',
			),
			1
		);

		/*
		 * Widgets that show the current post, archive or site, such as Post
		 * Title. Grouped so they are found together when building a Site
		 * Builder template, though they work on any page.
		 */
		$manager->add_category(
			'powerpack-theme-elements',
			array(
				'title' => __( 'PowerPack - Site Builder', 'powerpack-lite-for-elementor' ),
				'icon'  => 'font',
			),
			1
		);
	}

	public function get_promotion_widgets( $config ) {

		$promotion_widgets = [];

		if ( isset( $config['promotionWidgets'] ) ) {
			$promotion_widgets = $config['promotionWidgets'];
		}

		$pro_widgets = PP_Config::get_pro_widgets();

		$combine_array = array_merge( $promotion_widgets, $pro_widgets );

		$config['promotionWidgets'] = $combine_array;

		return $config;
	}

	protected function add_actions() {
		add_action( 'elementor/init', [ $this, 'elementor_init' ] );
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );

		add_action( 'elementor/controls/register', array( $this, 'register_controls' ) );
		add_action( 'elementor/controls/register', array( $this, 'include_group_controls' ) );

		add_action( 'wp_enqueue_scripts', array( $this, 'register_style_scripts' ) );
		add_action( 'elementor/editor/before_enqueue_scripts', array( $this, 'register_style_scripts' ) );
		add_action( 'elementor/frontend/before_enqueue_scripts', array( $this, 'register_style_scripts' ) );

		add_action( 'elementor/editor/after_enqueue_scripts', [ $this, 'enqueue_editor_scripts' ] );
		add_action( 'elementor/editor/after_enqueue_styles', [ $this, 'enqueue_editor_styles' ] );

		add_action( 'elementor/preview/enqueue_styles', [ $this, 'enqueue_editor_preview_styles' ] );

		add_action( 'elementor/frontend/after_enqueue_styles', [ $this, 'enqueue_frontend_styles' ] );

		add_filter( 'elementor/editor/localize_settings', [ $this, 'get_promotion_widgets' ] );
	}

	/**
	 * Plugin constructor.
	 */
	private function __construct() {
		spl_autoload_register( [ $this, 'autoload' ] );

		$this->_includes();
		$this->add_actions();
		Classes\UsageTracking::get_instance();
	}

}

if ( ! defined( 'POWERPACK_ELEMENTS_TESTS' ) ) {
	// In tests we run the instance manually.
	PowerpackLitePlugin::instance();
}
