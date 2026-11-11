<?php
namespace PowerpackElementsLite\Classes;

use PowerpackElementsLite\Classes\PP_Helper;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Handles logic for the admin settings page.
 *
 * @since 1.0.0
 */
final class PP_Admin_Settings {
	/**
	 * Holds any errors that may arise from
	 * saving admin settings.
	 *
	 * @since 1.0.0
	 * @var array $errors
	 */
	public static $errors = array();

	public static $settings = array();

	/**
	 * Initializes the admin settings.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_action( 'plugins_loaded', __CLASS__ . '::init_hooks' );
	}

	/**
	 * Adds the admin menu and enqueues CSS/JS if we are on
	 * the plugin's admin settings page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init_hooks() {

		if ( ! is_admin() ) {
			return;
		}

		// Remove all third party plugins notices, keeping this plugin's own.
		add_action( 'in_admin_header', __CLASS__ . '::remove_all_notices', PHP_INT_MAX );

		add_action( 'admin_menu', __CLASS__ . '::menu', 601 );

		if ( current_user_can( 'manage_options' ) && self::get_current_page() ) {
			add_action( 'admin_enqueue_scripts', __CLASS__ . '::styles_scripts' );
		}

		add_action( 'admin_init', __CLASS__ . '::refresh_instagram_access_token' );

		// Late, so it runs after the filter it is undoing.
		add_filter( 'admin_footer_text', __CLASS__ . '::admin_footer_text', 100 );
	}

	/**
	 * How many widgets are marked as belonging to the paid edition.
	 *
	 * @since 3.0.0
	 * @return int
	 */
	private static function count_pro_widgets() {
		$count = 0;

		foreach ( PP_Config::get_widget_info() as $widgets ) {
			foreach ( $widgets as $widget ) {
				if ( ! empty( $widget['is_pro'] ) ) {
					$count++;
				}
			}
		}

		return $count;
	}

	/**
	 * What the Advanced panel needs to offer a rollback.
	 *
	 * An empty 'versions' is the signal to render nothing: the user cannot
	 * update plugins, the site has file modification switched off, or the
	 * directory had nothing older to offer.
	 *
	 * @since 3.0.0
	 * @return array
	 */
	private static function rollback_bootstrap() {
		if ( ! PP_Rollback::is_available() ) {
			return [ 'versions' => [] ];
		}

		return [
			'versions' => PP_Rollback::get_versions(),
			'current'  => POWERPACK_ELEMENTS_LITE_VER,
			'url'      => PP_Rollback::get_action_url(),
			'action'   => PP_Rollback::ACTION,
			'nonce'    => PP_Rollback::get_nonce(),
		];
	}

	/**
	 * This plugin's own admin notices, captured for the settings screen.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	private static $notices = '';

	/**
	 * Clear the screen of notices, keeping this plugin's own.
	 *
	 * Every plugin on the site writes to admin_notices, and a settings screen
	 * that opens under three unrelated banners is not a settings screen anyone
	 * can read. They are all dropped here — but dropping ours with them meant a
	 * licence warning or an update prompt never reached the one screen where it
	 * is relevant, so ours are rendered first and kept.
	 *
	 * They are held rather than printed because WordPress fires admin_notices
	 * above the whole page. render() puts them in the markup and the settings
	 * app moves them below its header, which is where they belong.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public static function remove_all_notices() {
		if ( ! self::get_current_page() ) {
			return;
		}

		self::$notices = self::capture_own_notices();

		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
	}

	/**
	 * Render this plugin's notices and return the markup.
	 *
	 * Priority order is preserved, because a notice registered late is meant to
	 * appear after one registered early.
	 *
	 * @since 3.0.0
	 * @return string
	 */
	private static function capture_own_notices() {
		global $wp_filter;

		$html = '';

		foreach ( [ 'admin_notices', 'all_admin_notices' ] as $hook ) {
			if ( empty( $wp_filter[ $hook ] ) ) {
				continue;
			}

			$callbacks = $wp_filter[ $hook ]->callbacks;
			ksort( $callbacks );

			foreach ( $callbacks as $group ) {
				foreach ( $group as $registered ) {
					if ( ! self::is_own_notice( $registered['function'] ) ) {
						continue;
					}

					ob_start();
					call_user_func( $registered['function'] );
					$html .= ob_get_clean();
				}
			}
		}

		return trim( $html );
	}

	/**
	 * Whether a notice callback belongs to this plugin.
	 *
	 * Attribution is by name, which is as much as the hook records. A closure
	 * carries no name and is treated as someone else's: showing a third party
	 * notice inside this plugin's chrome is the worse of the two mistakes.
	 *
	 * @since 3.0.0
	 * @param callable $callback Registered callback.
	 * @return bool
	 */
	private static function is_own_notice( $callback ) {
		if ( is_string( $callback ) ) {
			return 0 === strpos( $callback, 'pp_' ) || 0 === strpos( $callback, 'powerpack' );
		}

		if ( is_array( $callback ) && isset( $callback[0] ) ) {
			$class = is_object( $callback[0] ) ? get_class( $callback[0] ) : (string) $callback[0];

			return false !== stripos( $class, 'PowerpackElements' );
		}

		return false;
	}

	/**
	 * Enqueues the needed CSS/JS for the builder's admin settings page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function styles_scripts() {
		/*
		 * Idempotent. The hook fires once in a real request, but running twice
		 * appended a second preload block: two JSON objects where the client
		 * expects one.
		 */
		static $done = false;

		if ( $done ) {
			return;
		}

		$done = true;

		$settings   = self::get_settings();
		$asset_path = POWERPACK_ELEMENTS_LITE_PATH . 'assets/build/settings/index.asset.php';

		if ( ! file_exists( $asset_path ) ) {
			return;
		}

		$asset = include $asset_path;

		wp_enqueue_script(
			'pp-settings-app',
			POWERPACK_ELEMENTS_LITE_URL . 'assets/build/settings/index.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_enqueue_style(
			'pp-settings-app',
			POWERPACK_ELEMENTS_LITE_URL . 'assets/build/settings/style-index.css',
			array( 'wp-components' ),
			$asset['version']
		);

		wp_style_add_data( 'pp-settings-app', 'rtl', 'replace' );

		/*
		 * Follow the colour scheme the user picked on their profile. The
		 * override is scoped to the screen and its modals, and the stylesheet
		 * points WordPress's own accent variables at these, so the block
		 * components rendered inside it (switches, buttons) pick up the same
		 * accent as our own chrome.
		 */
		$scheme_colors = self::get_admin_scheme_colors();

		if ( ! empty( $scheme_colors ) ) {
			$soft = ! empty( $scheme_colors['soft'] ) ? sprintf( '--ppe-primary-color-soft:%s;', esc_attr( $scheme_colors['soft'] ) ) : '';

			wp_add_inline_style(
				'pp-settings-app',
				sprintf(
					'.pp-settings,.pp-sb-modal,.pp-confirm-modal{--ppe-primary-color:%1$s;--ppe-primary-color-light:%2$s;--ppe-link-color:%3$s;--ppe-link-color-hover:%4$s;%5$s}',
					esc_attr( $scheme_colors['primary'] ),
					esc_attr( $scheme_colors['light'] ),
					esc_attr( $scheme_colors['link'] ),
					esc_attr( $scheme_colors['link_hover'] ),
					$soft
				)
			);
		}

		wp_set_script_translations( 'pp-settings-app', 'powerpack-lite-for-elementor', POWERPACK_ELEMENTS_LITE_PATH . 'languages' );

		wp_enqueue_style(
			'powerpack-icons',
			POWERPACK_ELEMENTS_LITE_URL . 'assets/lib/ppicons/css/powerpack-icons.css',
			array(),
			POWERPACK_ELEMENTS_LITE_VER
		);

		$docs_link    = ! empty( $settings['docs_link'] ) ? $settings['docs_link'] : 'https://powerpackelements.com/docs/';
		$support_link = ! empty( $settings['support_link'] ) ? $settings['support_link'] : 'https://wordpress.org/support/plugin/powerpack-lite-for-elementor/';

		/*
		 * The upgrade prompt names PowerPack Pro, so it is withheld once the
		 * license is active, and whenever the plugin has been rebranded — a
		 * white labelled install should not be advertising someone else.
		 */
		$show_upgrade = 'valid' !== self::get_option( 'pp_license_status' ) && empty( $settings['plugin_name'] );

		wp_add_inline_script(
			'pp-settings-app',
			'window.ppSettingsBootstrap = ' . wp_json_encode( array(
				'adminLabel'   => self::get_admin_label(),
				'version'      => POWERPACK_ELEMENTS_LITE_VER,

				/*
				 * Which edition is running. The paid edition is a separate
				 * plugin, so this file only ever executes in the free one — but
				 * sending it rather than hardcoding it in the bundle keeps the
				 * two builds able to share one settings app.
				 */
				'isPro'        => false,
				'hideLogo'     => false,
				'docsLink'     => $docs_link,
				'supportLink'  => $support_link,
				'showSupport'  => 'on' !== $settings['hide_support'],

				// Where every "upgrade" link on the screen points. There is no
				// longer a flag beside it: the panels that sell the paid edition
				// are the ones that describe it, and each decides for itself.
				'upgradeUrl'   => self::get_upgrade_url(),

				// Sent with the page so a dismissed checklist never flashes up
				// before a request comes back to say it was dismissed.
				'setupDone'    => (bool) get_user_meta( get_current_user_id(), PP_Settings_REST_Controller::SETUP_DISMISSED_META, true ),

				/*
				 * Reinstalling an earlier release. Sent with the page rather
				 * than fetched, because the version list is a cached remote
				 * call and the panel would otherwise spinner on every visit for
				 * something almost nobody opens.
				 */
				'rollback'     => self::rollback_bootstrap(),

				/*
				 * How many widgets the paid edition adds. Counted from the
				 * catalogue rather than written into the sidebar, so the figure
				 * cannot quietly stop being true the next time a widget ships.
				 */
				'proWidgets'   => self::count_pro_widgets(),

				// Ticks the Welcome checklist's header step without a request for the template list.
				'hasSiteTemplates' => PP_Site_Builder::has_templates( array_keys( PP_Site_Builder::get_types() ) ),

				// The Site Builder sidebar's shape, so its loading placeholder has the rows the screen will.
				'siteBuilderTypes' => self::get_site_builder_skeleton_types(),

				/*
				 * The menu's screens and the panels each shows, so moving to a
				 * panel on another screen can update the address bar and the
				 * highlighted menu item without a page load.
				 */
				'pages'        => self::get_bootstrap_pages(),
				'currentPage'  => self::get_current_page(),
				'legacyTabs'   => self::LEGACY_TABS,
			) ) . ';',
			'before'
		);

		/*
		 * Hand the first responses to the client with the page, so the screen
		 * paints without a request waterfall.
		 */
		$preload = rest_preload_api_request( array(), '/powerpack/v1/settings' );
		$preload = rest_preload_api_request( $preload, '/powerpack/v1/modules' );

		/*
		 * The template list only on its own screen. Reached from another
		 * screen without a page load, it is fetched then, behind a skeleton.
		 */
		if ( 'site_builder' === self::get_current_page() ) {
			$preload = rest_preload_api_request( $preload, '/powerpack/v1/site-builder' );
		}

		wp_add_inline_script(
			'wp-api-fetch',
			sprintf(
				'wp.apiFetch.use( wp.apiFetch.createPreloadingMiddleware( %s ) );',
				wp_json_encode( $preload )
			),
			'after'
		);

		if ( isset( $settings['plugin_short_name'] ) && '' !== $settings['plugin_short_name'] ) {
			$short_name  = $settings['plugin_short_name'];
			$custom_css  = '.elementor-element [class*="power-pack-"]:after {';
			$custom_css .= 'content: "' . $short_name . '"; }';
			wp_add_inline_style( 'powerpack-editor', $custom_css );
		}
	}

	/**
	 * Each core scheme's highlight, the $highlight-color its stylesheet is
	 * built from.
	 *
	 * Core does not expose the scheme through a CSS custom property, and the
	 * registered palettes do not say which swatch is the highlight. It is the
	 * second to last in most of them, but Light and Midnight list it last, so
	 * reading the position gave Light its orange notification colour and
	 * Midnight its teal one.
	 *
	 * @since 3.2.0
	 */
	const SCHEME_HIGHLIGHTS = [
		'fresh'     => '#2271b1',
		'modern'    => '#3858e9',
		'light'     => '#007cba',
		'blue'      => '#437aa8',
		'midnight'  => '#cf4339',
		'sunrise'   => '#ad631e',
		'ectoplasm' => '#646c3e',
		'ocean'     => '#567958',
		'coffee'    => '#916745',
	];

	/**
	 * The surface links sit on that is hardest to read against: wp-admin's
	 * page background. Cards are white, which only reads more easily.
	 *
	 * @since 3.2.0
	 */
	const LINK_BACKGROUND = '#f0f0f1';

	/**
	 * Accent colours from the current user's admin colour scheme.
	 *
	 * A scheme registered by another plugin is not in SCHEME_HIGHLIGHTS, so
	 * its highlight falls back to the second to last swatch, the position it
	 * has in most of core's.
	 *
	 * The accent marks things; links are text, which has to be readable. The
	 * link colour is the accent, darkened only as far as it takes to reach
	 * 4.5:1 (WCAG 1.4.3) on the page background. Most schemes keep their
	 * accent as it is; Midnight's, at 2.65:1, needs the most.
	 *
	 * @since 3.0.0
	 * @return array Empty when the scheme is unknown, otherwise 'primary', 'light', 'soft', 'link' and 'link_hover'.
	 */
	private static function get_admin_scheme_colors() {
		global $_wp_admin_css_colors;

		$scheme = get_user_option( 'admin_color' );

		if ( empty( $scheme ) || empty( $_wp_admin_css_colors[ $scheme ]->colors ) ) {
			return [];
		}

		$colors = array_values( (array) $_wp_admin_css_colors[ $scheme ]->colors );
		$count  = count( $colors );

		if ( $count < 2 ) {
			return [];
		}

		$primary = isset( self::SCHEME_HIGHLIGHTS[ $scheme ] ) ? self::SCHEME_HIGHLIGHTS[ $scheme ] : $colors[ $count - 2 ];
		$light   = $colors[ $count - 1 ];

		// Where the highlight is the last swatch, the one before is no lighter version of it.
		if ( strtolower( $light ) === strtolower( $primary ) ) {
			$light = $colors[ $count - 2 ];
		}

		$link = self::readable_color( $primary, self::LINK_BACKGROUND );

		return [
			'primary'    => $primary,
			'light'      => $light,
			'soft'       => self::hex_to_rgba( $primary, 0.1 ),
			'link'       => $link,
			'link_hover' => self::darken( $link, 0.2 ),
		];
	}

	/**
	 * A colour as close to the given one as reads at 4.5:1 on a background.
	 *
	 * Darkened in small steps toward black, so the hue stays recognisably the
	 * scheme's and a colour that already passes is returned untouched.
	 *
	 * @since 3.2.0
	 * @param string $hex        Colour, #rrggbb.
	 * @param string $background Background, #rrggbb.
	 * @param float  $ratio      Contrast to reach.
	 * @return string Colour, #rrggbb.
	 */
	public static function readable_color( $hex, $background, $ratio = 4.5 ) {
		$color = $hex;

		for ( $step = 1; $step <= 20 && self::contrast( $color, $background ) < $ratio; $step++ ) {
			$color = self::darken( $hex, $step * 0.05 );
		}

		return $color;
	}

	/**
	 * Contrast ratio between two colours, as WCAG defines it.
	 *
	 * @since 3.2.0
	 * @param string $a Colour, #rrggbb.
	 * @param string $b Colour, #rrggbb.
	 * @return float From 1 to 21.
	 */
	public static function contrast( $a, $b ) {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );

		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Relative luminance of a colour.
	 *
	 * @since 3.2.0
	 * @param string $hex Colour, #rrggbb or #rgb.
	 * @return float From 0 to 1.
	 */
	private static function luminance( $hex ) {
		$channels = array_map(
			function ( $value ) {
				$value /= 255;

				return $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
			},
			self::hex_to_rgb( $hex )
		);

		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}

	/**
	 * A colour mixed toward black.
	 *
	 * @since 3.2.0
	 * @param string $hex    Colour, #rrggbb or #rgb.
	 * @param float  $amount Share of black, 0 to 1.
	 * @return string Colour, #rrggbb.
	 */
	private static function darken( $hex, $amount ) {
		$rgb = self::hex_to_rgb( $hex );

		return sprintf(
			'#%02x%02x%02x',
			round( $rgb[0] * ( 1 - $amount ) ),
			round( $rgb[1] * ( 1 - $amount ) ),
			round( $rgb[2] * ( 1 - $amount ) )
		);
	}

	/**
	 * A hex colour's channels.
	 *
	 * @since 3.2.0
	 * @param string $hex Colour, #rrggbb or #rgb.
	 * @return int[] Red, green, blue; black when it cannot be parsed.
	 */
	private static function hex_to_rgb( $hex ) {
		$hex = ltrim( (string) $hex, '#' );

		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
			return [ 0, 0, 0 ];
		}

		return [ hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) ];
	}

	/**
	 * Convert a hex colour to an rgba() string.
	 *
	 * Used for the tinted backgrounds behind active and hovered navigation, so
	 * they follow the accent instead of staying a fixed blue.
	 *
	 * @since 3.0.0
	 * @param string $hex   Hex colour, with or without the leading hash.
	 * @param float  $alpha Alpha channel.
	 * @return string Empty when the colour cannot be parsed.
	 */
	private static function hex_to_rgba( $hex, $alpha ) {
		$hex = ltrim( (string) $hex, '#' );

		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
			return '';
		}

		return sprintf(
			'rgba(%d, %d, %d, %s)',
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) ),
			$alpha
		);
	}

	/**
	 * Render the settings screen mount point.
	 *
	 * Everything below this node is rendered by the React app in
	 * assets/build/settings. The noscript message matters: without it a failed
	 * bundle leaves an administrator staring at an empty page with no clue why.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render() {
		if ( ! file_exists( POWERPACK_ELEMENTS_LITE_PATH . 'assets/build/settings/index.asset.php' ) ) {
			?>
			<div class="wrap">
				<div class="notice notice-error">
					<p><?php esc_html_e( 'The PowerPack settings screen has not been built. Run "npm install" followed by "npm run build:settings" in the plugin directory.', 'powerpack-lite-for-elementor' ); ?></p>
				</div>
			</div>
			<?php
			return;
		}
		?>
		<div class="wrap pp-settings-wrap">
			<?php
			/*
			 * Hidden until the app has moved it below the header. Without the
			 * attribute a notice would flash at the top of the page on every
			 * load, in the position this is trying to move it out of.
			 *
			 * Not escaped: this is notice markup the plugin itself just
			 * rendered, captured verbatim from its own callbacks.
			 */
			if ( '' !== self::$notices ) {
				echo '<div class="pp-settings-notices" hidden>' . self::$notices . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
			<div id="pp-settings-root"></div>
			<noscript>
				<div class="notice notice-error">
					<p><?php esc_html_e( 'The PowerPack settings screen needs JavaScript. Please enable it and reload this page.', 'powerpack-lite-for-elementor' ); ?></p>
				</div>
			</noscript>
		</div>
		<?php
	}

	/**
	 * Where every "upgrade" link on the screen points.
	 *
	 * One place, and filterable: the free edition and any affiliate build need
	 * their own, and a URL repeated at each call site drifts.
	 *
	 * @since 3.0.0
	 * @param array $args Optional query arguments, for campaign tagging.
	 * @return string
	 */
	public static function get_upgrade_url( $args = [] ) {
		$url = PP_Helper::apply_deprecated_filter(
			'pp_settings_upgrade_url',
			'powerpack_elements_settings_upgrade_url',
			'https://powerpackelements.com/upgrade/',
			[],
			'3.1.3'
		);

		return empty( $args ) ? $url : add_query_arg( $args, $url );
	}

	/**
	 * Restore the default admin footer on this plugin's screens.
	 *
	 * Elementor replaces the footer on any screen whose id contains its own
	 * name, and this screen is a submenu of Elementor's, so it inherited a
	 * request to review a different plugin. WordPress's own text is put back
	 * rather than the line being emptied, so the footer keeps the shape every
	 * other admin page has.
	 *
	 * @since 3.0.0
	 * @param string $text Footer text.
	 * @return string
	 */
	public static function admin_footer_text( $text ) {
		if ( ! self::is_settings_screen() ) {
			return $text;
		}

		return '<span id="footer-thankyou">' . sprintf(
			/* translators: %s: WordPress.org link. */
			esc_html__( 'Thank you for creating with %s.', 'powerpack-lite-for-elementor' ),
			'<a href="https://wordpress.org/">WordPress</a>'
		) . '</span>';
	}

	/**
	 * Whether the screen being rendered belongs to this plugin.
	 *
	 * @since 3.0.0
	 * @return bool
	 */
	private static function is_settings_screen() {
		return '' !== self::get_current_page();
	}

	/**
	 * Get settings.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_settings() {
		$default_settings = array(
			'plugin_name'       => '',
			'plugin_desc'       => '',
			'plugin_author'     => '',
			'plugin_uri'        => '',
			'admin_label'       => '',
			'support_link'      => '',
			'hide_support'      => 'off',
			'hide_wl_settings'  => 'off',
			'hide_plugin'       => 'off',
			'google_map_api'    => '',
		);

		$settings = self::get_option( 'pp_elementor_settings', true );

		if ( ! is_array( $settings ) || empty( $settings ) ) {
			return $default_settings;
		}

		if ( is_array( $settings ) && ! empty( $settings ) ) {
			return array_merge( $default_settings, $settings );
		}
	}

	/**
	 * Get admin label from settings.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function get_admin_label() {
		return 'PowerPack';
	}

	/**
	 * Slug of the top-level menu and its first screen.
	 *
	 * Unchanged from when the screen lived under Elementor's menu, so links
	 * saved before the move still arrive.
	 *
	 * @since 3.2.0
	 */
	const MENU_SLUG = 'powerpack-settings';

	/**
	 * Where Elementor's menu sat until Elementor 4 moved it up beside the
	 * Dashboard, and where most Elementor add-ons still put theirs. The same
	 * place PowerPack Pro uses, so upgrading does not move it.
	 *
	 * @since 3.2.0
	 */
	const MENU_POSITION = 58.6;

	/**
	 * Tab names from links written before the panels had keys of their own,
	 * mapped to the panel they meant. Shared with the settings app so a link
	 * maps the same way whichever side reads it.
	 *
	 * @since 3.2.0
	 */
	const LEGACY_TABS = [ 'modules' => 'elements' ];

	/**
	 * The screens in the PowerPack menu, in menu order.
	 *
	 * Every screen mounts the same settings app; this decides which panels it
	 * shows and which it opens on. The slugs are PowerPack Pro's, so links and
	 * bookmarks carry over an upgrade. License and White Label preview what
	 * Pro adds and sit with the settings rather than as screens of their own.
	 *
	 * No translated strings here: links are built from this while the plugin
	 * loads, before translations are ready. Titles live in get_page_titles().
	 *
	 * @since 3.2.0
	 * @return array Map of page key to slug and panels.
	 */
	public static function get_pages() {
		return [
			'home'         => [
				'slug'   => self::MENU_SLUG,
				'panels' => [ 'welcome' ],
			],
			'elements'     => [
				'slug'   => 'powerpack-elements',
				'panels' => [ 'elements' ],
			],
			'site_builder' => [
				'slug'   => 'powerpack-site-builder',
				'panels' => [ 'header_footer' ],
			],
			'settings'     => [
				'slug'   => 'powerpack-options',
				'panels' => [ 'extensions', 'integration', 'advanced', 'license', 'white_label' ],
			],
		];
	}

	/**
	 * Each Site Builder template type, its sidebar name and group, in
	 * sidebar order, the locked Pro types included. Only what the loading
	 * placeholder needs to draw the sidebar as it will be.
	 *
	 * @since 3.2.0
	 * @return array[] List of [ 'value' => slug, 'plural' => name, 'group' => group ].
	 */
	private static function get_site_builder_skeleton_types() {
		$types = [];

		foreach ( PP_Site_Builder::get_type_definitions() as $value => $definition ) {
			$types[] = [
				'value'  => $value,
				'plural' => $definition['plural'],
				'group'  => empty( $definition['group'] ) ? 'site' : $definition['group'],
			];
		}

		foreach ( PP_Site_Builder::get_pro_types() as $type ) {
			$types[] = [
				'value'  => $type['value'],
				'plural' => $type['plural'],
				'group'  => $type['group'],
			];
		}

		return $types;
	}

	/**
	 * Whether a screen is in the menu.
	 *
	 * Lite has no white label switches to take one out, so every screen
	 * there is. Kept for the callers PowerPack Pro shares with it.
	 *
	 * @since 3.2.0
	 * @param string $key Page key, as get_pages().
	 * @return bool
	 */
	public static function is_page_available( $key ) {
		return array_key_exists( $key, self::get_pages() );
	}

	/**
	 * Translated names of the screens, keyed as get_pages().
	 *
	 * @since 3.2.0
	 * @return array
	 */
	private static function get_page_titles() {
		return [
			'home'         => __( 'Home', 'powerpack-lite-for-elementor' ),
			'elements'     => __( 'Elements', 'powerpack-lite-for-elementor' ),
			'site_builder' => __( 'Site Builder', 'powerpack-lite-for-elementor' ),
			'settings'     => __( 'Settings', 'powerpack-lite-for-elementor' ),
		];
	}

	/**
	 * A screen's admin page title, as registered with WordPress.
	 *
	 * @since 3.2.0
	 * @param string $name  Screen name.
	 * @param string $label The plugin's name.
	 * @return string
	 */
	private static function get_page_title( $name, $label ) {
		/* translators: 1: screen name, e.g. "Site Builder", 2: the plugin's name */
		return sprintf( __( '%1$s ‹ %2$s', 'powerpack-lite-for-elementor' ), $name, $label );
	}

	/**
	 * The menu's screens as the settings app reads them.
	 *
	 * Each carries the whole browser tab title, built the way wp-admin builds
	 * it, because switching screens in place has to set it by hand.
	 *
	 * @since 3.2.0
	 * @return array Map of page key to slug, URL, panels, title and tab title.
	 */
	private static function get_bootstrap_pages() {
		$titles = self::get_page_titles();
		$label  = self::get_admin_label();
		$pages  = [];

		foreach ( self::get_pages() as $key => $page ) {
			// Core's own format string and filter, so the tab reads exactly as after a load.
			$page_title     = self::get_page_title( $titles[ $key ], $label );
			$document_title = sprintf( __( '%1$s &lsaquo; %2$s &#8212; WordPress' ), $page_title, get_bloginfo( 'name' ) ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
			$document_title = apply_filters( 'admin_title', $document_title, $page_title ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

			$pages[ $key ] = [
				'slug'          => $page['slug'],
				'url'           => admin_url( 'admin.php?page=' . $page['slug'] ),
				'panels'        => $page['panels'],
				'title'         => $titles[ $key ],
				'documentTitle' => html_entity_decode( $document_title, ENT_QUOTES, 'UTF-8' ),
			];
		}

		return $pages;
	}

	/**
	 * The admin URL that opens a settings panel.
	 *
	 * @since 3.2.0
	 * @param string $panel Panel key, e.g. 'integration'. Empty for Home.
	 * @return string
	 */
	public static function get_page_url( $panel = '' ) {
		return admin_url( 'admin.php?page=' . self::get_panel_slug( $panel ) ) . ( $panel ? '#' . $panel : '' );
	}

	/**
	 * The slug of the screen a panel is on, Home's when no screen has it.
	 *
	 * @since 3.2.0
	 * @param string $panel Panel key.
	 * @return string
	 */
	private static function get_panel_slug( $panel ) {
		foreach ( self::get_pages() as $page ) {
			if ( in_array( $panel, $page['panels'], true ) ) {
				return $page['slug'];
			}
		}

		return self::MENU_SLUG;
	}

	/**
	 * The page key for the screen being requested, or '' when it is not ours.
	 *
	 * Read from the request rather than the screen ID: a submenu's screen ID
	 * starts with the menu title, which is translated.
	 *
	 * @since 3.2.0
	 * @return string
	 */
	public static function get_current_page() {
		$requested = isset( $_REQUEST['page'] ) ? sanitize_key( wp_unslash( $_REQUEST['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		foreach ( self::get_pages() as $key => $page ) {
			if ( $page['slug'] === $requested ) {
				return $key;
			}
		}

		return '';
	}

	/**
	 * Renders the admin menu: a top-level PowerPack menu with a screen per area.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function menu() {
		$cap = 'manage_options';

		if ( ! current_user_can( $cap ) ) {
			return;
		}

		$label  = self::get_admin_label();
		$render = __CLASS__ . '::render';
		$titles = self::get_page_titles();

		add_menu_page( $label, $label, $cap, self::MENU_SLUG, $render, self::get_menu_icon(), self::MENU_POSITION );

		foreach ( self::get_pages() as $key => $page ) {
			add_submenu_page( self::MENU_SLUG, self::get_page_title( $titles[ $key ], $label ), $titles[ $key ], $cap, $page['slug'], $render );
		}

		/*
		 * The screen used to live under Elementor's menu. A link stays there
		 * for a couple of releases so people who look for it where it was
		 * find their way to the new menu.
		 */
		$parent = defined( '\ELEMENTOR_VERSION' ) && version_compare( \ELEMENTOR_VERSION, '3.35.0', '>=' ) ? 'elementor-home' : 'elementor';

		add_submenu_page( $parent, $label, $label, $cap, 'admin.php?page=' . self::MENU_SLUG );
	}

	/**
	 * The top-level menu icon: our mark as an SVG, drawn in the grey
	 * WordPress's own icons start from, so its painter recolours it to the
	 * admin colour scheme.
	 *
	 * @since 3.2.0
	 * @return string
	 */
	private static function get_menu_icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 47.6 50.7"><g fill="#a7aaad" transform="translate(-1.342 51.863)">'
			. '<path d="M12.6-46.9c-6.8,4-9.1,5.9-10.2,8.5C0.8-34.6,1.3-22.8,2-16.5C2.8-13.1,6.1-9.1,8.3-9C8.7-9,9-14.1,9-20.4c0-10.1,0.2-11.7,2.3-14.7C13.7-38.8,21-43,25-43s11.3,4.2,13.7,7.9c3.2,4.7,3.2,12.5,0,17.2c-3.2,4.9-10.1,8.2-15.4,7.5L19-11v4.5c0,4.2,0.1,4.4,3.4,5c4.5,0.9,6.5,0.2,16-5.4S49-14.5,48.9-26.2c0-12.9-0.9-14.3-11.4-20.5C26-53.5,24.2-53.6,12.6-46.9z"/>'
			. '<path d="M21.4-31.5c-1.6,1.2-2.5,3.3-2.2,5.3c0.7,6.8,10.6,7,11.6,0.3C31.4-31.9,25.6-34,21.4-31.5z"/>'
			. '</g></svg>';

		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Escaped URL of a settings screen, for callers written before it was
	 * split into several screens.
	 *
	 * Those pass '&tab=integration' and the like, which no screen reads: the
	 * tab is mapped to its panel and screen. Anything else in the query stays,
	 * such as the Elements filter in '&tab=modules&show=notused'.
	 *
	 * @since 1.0.0
	 * @param string $type Query string to add, e.g. '&tab=integration'.
	 * @return string
	 */
	public static function get_form_action( $type = '' ) {
		$panel = '';

		if ( preg_match( '/&tab=([a-z_-]+)/', $type, $matches ) ) {
			$panel = array_key_exists( $matches[1], self::LEGACY_TABS ) ? self::LEGACY_TABS[ $matches[1] ] : $matches[1];
			$type  = str_replace( $matches[0], '', $type );
		}

		$path = '/admin.php?page=' . self::get_panel_slug( $panel ) . $type;
		$url  = is_network_admin() ? network_admin_url( $path ) : admin_url( $path );

		return esc_url( $url ) . ( $panel ? '#' . $panel : '' );
	}

	/**
	 * Returns an option from the database for
	 * the admin settings page.
	 *
	 * @since 1.0.0
	 * @param string $key The option key.
	 * @return mixed
	 */
	public static function get_option( $key, $network_override = true, $default = null ) {
		if ( is_network_admin() ) {
			$value = get_site_option( $key );
		} elseif ( ! $network_override && is_multisite() ) {
			$value = get_site_option( $key );
		} elseif ( $network_override && is_multisite() ) {
			$value = get_option( $key );
			$value = ( false === $value || ( is_array( $value ) && in_array( 'disabled', $value ) && get_option( 'pp_override_ms' ) != 1 ) ) ? get_site_option( $key ) : $value;
		} else {
			$value = get_option( $key );
		}

		if ( empty( $value ) && ! is_null( $default ) ) {
			$value = $default;
		}

		return $value;
	}

	/**
	 * Updates an option from the admin settings page.
	 *
	 * @since 1.0.0
	 * @param string $key The option key.
	 * @param mixed $value The value to update.
	 * @return mixed
	 */
	public static function update_option( $key, $value, $network_override = true, $override_checked = false ) {

		if ( is_network_admin() ) {

			update_site_option( $key, $value );

		} elseif ( $network_override && is_multisite() && ! $override_checked ) {

			// Delete the option if network overrides are allowed
			// and the override checkbox isn't checked.
			delete_option( $key );

		} else {

			update_option( $key, $value );
		}
	}

	/**
	 * Delete an option from the admin settings page.
	 *
	 * @since 1.0.0
	 * @param string $key The option key.
	 * @param mixed $value The value to delete.
	 * @return mixed
	 */
	public static function delete_option( $key ) {
		if ( is_network_admin() ) {
			delete_site_option( $key );
		} else {
			delete_option( $key );
		}
	}





	/**
	* Refresh instagram token after 30 days.
	*
	* @since 2.5.4
	*/
	public static function refresh_instagram_access_token( $access_token = '', $widget_id = '' ) {
		if ( empty( $access_token ) ) {
			$access_token = trim( \PowerpackElementsLite\Classes\PP_Admin_Settings::get_option( 'pp_instagram_access_token' ) );
		}

		$updated_access_token = "ppe_updated_instagram_access_token";
		
		if ( ! empty( $widget_id ) ) {
			$updated_access_token = "ppe_updated_instagram_access_token_widget_$widget_id";
		}

		if ( empty( $access_token ) ) {
			return;
		}
	
		$updated = get_transient( $updated_access_token );

		if ( ! empty( $updated ) ) {
			return;
		}
	
		$endpoint_url = add_query_arg(
			[
				'access_token' => $access_token,
				'grant_type'   => 'ig_refresh_token',
			],
			'https://graph.instagram.com/refresh_access_token'
		);
	
		$response = wp_remote_get( $endpoint_url );
	
		if ( ! $response || 200 !== wp_remote_retrieve_response_code( $response ) || is_wp_error( $response ) ) {
			set_transient( $updated_access_token, 'error', DAY_IN_SECONDS );
			return;
		}
	
		$body = wp_remote_retrieve_body( $response );
	
		if ( ! $body ) {
			set_transient( $updated_access_token, 'error', DAY_IN_SECONDS );
			return;
		}
	
		$body = json_decode( $body, true );
	
		if ( empty( $body['access_token'] ) || empty( $body['expires_in'] ) ) {
			set_transient( $updated_access_token, 'error', DAY_IN_SECONDS );
			return;
		}
	
		set_transient( $updated_access_token, 'updated', 30 * DAY_IN_SECONDS );
	}
}

PP_Admin_Settings::init();
