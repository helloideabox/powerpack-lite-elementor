<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Every widget this plugin ships and this site can actually use.
 *
 * Derived from the catalogue rather than listed again here. The two were
 * maintained separately and had drifted: this list carried 'pp-link-effects'
 * and 'pp-hotspots', which no widget answers to — the catalogue registers them
 * as 'pa-link-effects' and 'pp-image-hotspots' — so neither name could ever
 * enable anything.
 *
 * PP_Helper::get_widgets_list() is what drops the paid edition's widgets, which
 * the catalogue also carries so the settings screen can promote them.
 *
 * @since 3.0.0
 * @return array
 */
function powerpack_elements_lite_get_modules() {
	/*
	 * Form stylers are only offered when the form plugin they style is here.
	 * Nothing is gained by putting a Gravity Forms switch in front of someone
	 * who does not have Gravity Forms.
	 */
	$requires = [
		'pp-contact-form-7'   => 'wpcf7',
		'pp-gravity-forms'    => 'GFCommon',
		'pp-ninja-forms'      => 'Ninja_Forms',
		'pp-wpforms'          => 'wpforms',
		'pp-formidable-forms' => 'FrmForm',
		'pp-fluent-forms'     => 'wpFluentForm',
	];

	$modules = [];

	foreach ( \PowerpackElementsLite\Classes\PP_Helper::get_widgets_list() as $widget ) {
		if ( empty( $widget['name'] ) ) {
			continue;
		}

		$name = $widget['name'];

		if ( isset( $requires[ $name ] ) && ! function_exists( $requires[ $name ] ) && ! class_exists( $requires[ $name ] ) ) {
			continue;
		}

		$modules[ $name ] = $widget['title'];
	}

	ksort( $modules );

	return $modules;
}

function powerpack_elements_lite_get_extensions() {
	$extensions = array(
		'pp-display-conditions'           => esc_html__( 'Display Conditions', 'powerpack-lite-for-elementor' ),
		'pp-wrapper-link'                 => esc_html__( 'Wrapper Link', 'powerpack-lite-for-elementor' ),
		'pp-animated-gradient-background' => esc_html__( 'Animated Gradient Background', 'powerpack-lite-for-elementor' ),
		'pp-custom-cursor'                => esc_html__( 'Custom Cursor', 'powerpack-lite-for-elementor' ),
	);

	return $extensions;
}

/**
 * Widgets that ship switched off.
 *
 * Read from the 'default_off' flag in the catalogue, so the fact lives next to
 * the widget it describes and cannot drift out of sync with a rename the way a
 * separate list of names does.
 *
 * This reads the same filtered list the catalogue accessors use, so a paid
 * widget carrying the flag can never reach the default set.
 *
 * @since 3.0.0
 *
 * @return array List of widget names.
 */
function powerpack_elements_lite_get_default_off_modules() {
	$default_off = [];

	foreach ( \PowerpackElementsLite\Classes\PP_Helper::get_widgets_list() as $widget ) {
		if ( ! empty( $widget['default_off'] ) && ! empty( $widget['name'] ) ) {
			$default_off[] = $widget['name'];
		}
	}

	return $default_off;
}

/**
 * The widgets that are switched on before the widget list is first saved.
 *
 * Every widget this site can use, minus the ones that ship switched off. The
 * runtime fallback below and the settings screen both read this, so a fresh
 * install shows the same widgets as on in the settings screen and registers
 * them in the editor.
 *
 * @since 3.2.2
 * @return array List of widget names.
 */
function powerpack_elements_lite_get_default_enabled_modules() {
	return array_values(
		array_diff(
			array_keys( powerpack_elements_lite_get_modules() ),
			powerpack_elements_lite_get_default_off_modules()
		)
	);
}

/**
 * The widgets that are switched on, as a list of names.
 *
 * Three shapes reach here. An unsaved option is false, and means the default
 * set is on, see powerpack_elements_lite_get_default_enabled_modules(). The
 * string 'disabled' is what the settings screen writes when every widget is
 * switched off — it is not an array either, so it used to fall through to
 * "everything on" and turn the whole library back on. Anything else is the
 * stored list.
 *
 * @since 3.0.0
 * @return array
 */
function powerpack_elements_lite_get_enabled_modules() {
	$enabled_modules = \PowerpackElementsLite\Classes\PP_Admin_Settings::get_option( 'pp_elementor_modules', true );

	if ( 'disabled' === $enabled_modules ) {
		$enabled_modules = [];
	} elseif ( ! is_array( $enabled_modules ) ) {
		$enabled_modules = powerpack_elements_lite_get_default_enabled_modules();
	}

	return \PowerpackElementsLite\Classes\PP_Helper::apply_deprecated_filter(
		'pp_elementor_enabled_modules',
		'powerpack_elements_enabled_modules',
		$enabled_modules,
		[],
		'3.1.3'
	);
}

/**
 * The widgets that are switched on, as a lookup table.
 *
 * The stored option is a plain list of widget names, but the "nothing saved
 * yet" fallback above builds its list from the catalogue, which is keyed by
 * name. Both shapes are flattened here to 'name => true'.
 *
 * Module_Base::is_widget_active() runs once per widget on every registration
 * pass, and now once more per module before the module is booted at all, so
 * this is one of the hottest paths in the plugin. The option is read and
 * filtered once per request, and membership becomes a single isset() instead
 * of an in_array() scan over the whole library.
 *
 * @since 3.0.0
 * @param bool $reset Internal. Flush the cached lookup, see
 *                    powerpack_elements_lite_flush_enabled_modules_cache().
 * @return array Map of enabled widget name => true.
 */
function powerpack_elements_lite_get_enabled_modules_lookup( $reset = false ) {
	static $lookup = null;

	if ( $reset ) {
		$lookup = null;

		return [];
	}

	if ( null !== $lookup ) {
		return $lookup;
	}

	$enabled_modules = powerpack_elements_lite_get_enabled_modules();
	$lookup          = [];
	$legacy_names    = powerpack_elements_lite_get_legacy_module_names();

	if ( is_array( $enabled_modules ) ) {
		foreach ( $enabled_modules as $key => $value ) {
			$module_name = is_int( $key ) ? $value : $key;

			if ( is_string( $module_name ) ) {
				if ( isset( $legacy_names[ $module_name ] ) ) {
					$module_name = $legacy_names[ $module_name ];
				}

				$lookup[ $module_name ] = true;
			}
		}
	}

	return $lookup;
}

/**
 * Widget names saved before 3.0.0 that no longer match the widget's name.
 *
 * A site that last saved its widget list on 2.x still stores these. They are
 * read as the current name, and the settings save swaps them for it, since it
 * otherwise keeps any stored name it does not recognise.
 *
 * @since 3.1.0
 * @return array Map of legacy name => current name.
 */
function powerpack_elements_lite_get_legacy_module_names() {
	return [
		'pp-hotspots'     => 'pp-image-hotspots',
		'pp-link-effects' => 'pa-link-effects',
	];
}

/**
 * Flush the cached enabled widgets lookup.
 *
 * Hooked to the option writes so a settings save is picked up within the same
 * request that performed it. The site option hooks matter on multisite, where
 * PP_Admin_Settings::get_option() may read the network copy.
 *
 * @since 3.0.0
 * @return void
 */
function powerpack_elements_lite_flush_enabled_modules_cache() {
	powerpack_elements_lite_get_enabled_modules_lookup( true );
}
add_action( 'add_option_pp_elementor_modules', 'powerpack_elements_lite_flush_enabled_modules_cache' );
add_action( 'update_option_pp_elementor_modules', 'powerpack_elements_lite_flush_enabled_modules_cache' );
add_action( 'delete_option_pp_elementor_modules', 'powerpack_elements_lite_flush_enabled_modules_cache' );
add_action( 'add_site_option_pp_elementor_modules', 'powerpack_elements_lite_flush_enabled_modules_cache' );
add_action( 'update_site_option_pp_elementor_modules', 'powerpack_elements_lite_flush_enabled_modules_cache' );
add_action( 'delete_site_option_pp_elementor_modules', 'powerpack_elements_lite_flush_enabled_modules_cache' );

/**
 * The enabled widget names, limited to widgets this plugin still ships.
 *
 * Names left behind by widgets that have since been removed or that this site
 * cannot use are dropped, so counts always line up with the current library.
 *
 * @since 3.0.0
 * @return array
 */
function powerpack_elements_lite_get_enabled_module_names() {
	$all_modules = array_keys( powerpack_elements_lite_get_modules() );
	$enabled     = array_keys( powerpack_elements_lite_get_enabled_modules_lookup() );

	return array_values( array_intersect( $all_modules, $enabled ) );
}

/**
 * Counts for the widget library, used to decide whether it is worth nudging
 * someone to switch off widgets their site is not using.
 *
 * @since 3.0.0
 * @return array {
 *     @type int $total    Widgets this plugin ships that this site can use.
 *     @type int $enabled  Widgets switched on.
 *     @type int $disabled Widgets switched off.
 *     @type int $percent  Percentage of the library switched on, rounded.
 * }
 */
function powerpack_elements_lite_get_modules_stats() {
	$total   = count( powerpack_elements_lite_get_modules() );
	$enabled = count( powerpack_elements_lite_get_enabled_module_names() );

	return [
		'total'    => $total,
		'enabled'  => $enabled,
		'disabled' => max( 0, $total - $enabled ),
		'percent'  => $total > 0 ? (int) round( ( $enabled / $total ) * 100 ) : 0,
	];
}

function powerpack_elements_lite_get_filter_modules( $status = '' ) {
	global $wpdb;

	$modules          = [];
	$get_used_widgets = [];
	$all_widget_list  = powerpack_elements_lite_get_modules();

	$cache_key   = 'pp_elementor_post_ids';
	$cache_group = 'powerpack';

	$post_ids = wp_cache_get( $cache_key, $cache_group );

	if ( false === $post_ids ) {

		$query = new WP_Query(
			[
				'post_type'              => 'any',
				'post_status'            => 'any',
				'fields'                 => 'ids',
				'posts_per_page'         => -1,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => [
					[
						'key'     => '_elementor_version',
						'compare' => 'EXISTS',
					],
				],
			]
		);

		$post_ids = $query->posts;

		wp_cache_set( $cache_key, $post_ids, $cache_group );
	}

	if ( empty( $post_ids ) ) {
		return $modules;
	}

	foreach ( $post_ids as $post_id ) {

		if ( 'revision' === get_post_type( $post_id ) ) {
			continue;
		}

		$used = powerpack_elements_lite_check_widget_used_status(
			$all_widget_list,
			$post_id
		);

		if ( ! empty( $used ) ) {
			$get_used_widgets = array_merge( $get_used_widgets, $used );
		}
	}

	if ( empty( $get_used_widgets ) ) {
		return $modules;
	}

	$get_used_widgets = array_unique( $get_used_widgets );

	foreach ( $get_used_widgets as $widget_key ) {
		if ( isset( $all_widget_list[ $widget_key ] ) ) {
			$modules[ $widget_key ] = $all_widget_list[ $widget_key ];
		}
	}

	asort( $modules );

	update_option( 'pp_elementor_used_modules', $modules );

	$notused_modules = array_diff_key( $all_widget_list, $modules );

	asort( $notused_modules );

	update_option( 'pp_elementor_notused_modules', $notused_modules );

	if ( 'notused' === $status ) {
		return $notused_modules;
	}

	return $modules;
}

function powerpack_elements_lite_check_widget_used_status( $all_widget_list, $post_id = '' ) {
	$widget_data = [];
	if ( ! current_user_can( 'install_plugins' ) ) {
		$widget_data;
	}

	if ( ! empty( $post_id ) ) {
		$meta_data = \Elementor\Plugin::$instance->documents->get( $post_id );

		if ( is_object( $meta_data ) ) {
			$meta_data = $meta_data->get_elements_data();

			if ( empty( $meta_data ) ) {
				$widget_data;
			}

			\Elementor\Plugin::$instance->db->iterate_data( $meta_data, function( $element ) use ( $all_widget_list, &$widget_data ) {
				if ( ! empty( $element['widgetType'] ) ) {
					if ( substr( $element['widgetType'], 0, 3 ) === 'pp-' ) {
						$widget_data[] = $element['widgetType'];
					}
				}
			} );
		}
	}
	return $widget_data;
}

function powerpack_elements_lite_get_enabled_extensions() {
	$enabled_extensions = \PowerpackElementsLite\Classes\PP_Admin_Settings::get_option( 'pp_elementor_extensions', true );

	if ( ! is_array( $enabled_extensions ) ) {
		return array();
	} else {
		return $enabled_extensions;
	}

	//return $enabled_extensions;
}

/**
 * Elementor
 *
 * Retrieves the elementor plugin instance
 *
 * @since  1.2.9
 * @return \Elementor\Plugin|$instace
 */
function powerpack_elements_lite_get_elementor() {
	return \Elementor\Plugin::$instance;
}

/**
 * Whether a Site Builder header renders on the current request.
 *
 * @since 3.2.0
 * @return bool
 */
function powerpack_elements_lite_header_enabled() {
	$status = ! empty( \PowerpackElementsLite\Classes\PP_Header_Footer::$header );

	return apply_filters( 'powerpack_elements_lite_header_enabled', $status );
}

/**
 * Whether a Site Builder footer renders on the current request.
 *
 * @since 3.2.0
 * @return bool
 */
function powerpack_elements_lite_footer_enabled() {
	$status = ! empty( \PowerpackElementsLite\Classes\PP_Header_Footer::$footer );

	return apply_filters( 'powerpack_elements_lite_footer_enabled', $status );
}
