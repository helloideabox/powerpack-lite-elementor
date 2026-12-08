<?php
namespace PowerpackElementsLite\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * REST endpoints backing the admin settings screen.
 *
 * Every read and write goes through PP_Settings_Registry, so the stored option
 * keys and value shapes are defined in exactly one place.
 *
 * Two deliberate departures from the legacy form handlers:
 *
 * - Writes are partial. Only keys present in the payload are touched, so one
 *   panel can never blank another's options.
 * - Nothing in the save path makes an outbound HTTP request. Credential
 *   verification and license checks are separate, explicit endpoints, so a
 *   Facebook or Google outage can never block an unrelated setting from saving.
 *
 * @since 3.0.0
 */
final class PP_Settings_REST_Controller {

	/**
	 * REST namespace. Not named NAMESPACE, which is a reserved word.
	 */
	const REST_NAMESPACE = 'powerpack/v1';

	/** User meta recording that the setup checklist has been dismissed. */
	const SETUP_DISMISSED_META = 'pp_lite_welcome_setup_dismissed';

	/**
	 * How long a credential verification verdict is cached.
	 */
	const VERIFY_CACHE_TTL = DAY_IN_SECONDS;

	/**
	 * Where the used / not used classification is cached, and for how long.
	 *
	 * Working it out means reading every Elementor document on the site, so it
	 * is never computed as part of a normal page load.
	 *
	 * The key names this edition. The classification is a list of widget names
	 * this build ships, and the paid edition ships a longer one; sharing a key
	 * would let one edition read a tally the other wrote and count more widgets
	 * in use than it has.
	 */
	const USAGE_CACHE_KEY = 'pp_lite_modules_usage';
	const USAGE_CACHE_TTL = HOUR_IN_SECONDS;

	/**
	 * Register the hook.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', [ __CLASS__, 'register_routes' ] );
	}

	/**
	 * Register all routes.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public static function register_routes() {
		$network_arg = [
			'network' => [
				'type'              => 'boolean',
				'default'           => false,
				'description'       => 'Operate on network wide options rather than the current site.',
				'sanitize_callback' => 'rest_sanitize_boolean',
			],
		];

		register_rest_route( self::REST_NAMESPACE, '/settings', [
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ __CLASS__, 'get_settings' ],
				'permission_callback' => [ __CLASS__, 'can_read' ],
				'args'                => $network_arg,
			],
			[
				'methods'             => \WP_REST_Server::EDITABLE,
				'callback'            => [ __CLASS__, 'update_settings' ],
				'permission_callback' => [ __CLASS__, 'can_update' ],
				'args'                => array_merge( $network_arg, [
					'settings' => [
						'type'        => 'object',
						'required'    => true,
						'description' => 'Map of setting key to value. Absent keys are left untouched.',
					],
				] ),
			],
		] );

		register_rest_route( self::REST_NAMESPACE, '/modules', [
			'methods'             => \WP_REST_Server::READABLE,
			'callback'            => [ __CLASS__, 'get_modules' ],
			'permission_callback' => [ __CLASS__, 'can_edit_posts' ],
		] );

		register_rest_route( self::REST_NAMESPACE, '/modules/usage', [
			'methods'             => \WP_REST_Server::READABLE,
			'callback'            => [ __CLASS__, 'get_module_usage' ],
			// Administrator only: an uncached request walks every Elementor document on the site.
			'permission_callback' => [ __CLASS__, 'can_manage' ],
			'args'                => [
				'refresh' => [
					'type'              => 'boolean',
					'default'           => false,
					'description'       => 'Recompute instead of using the cached classification.',
					'sanitize_callback' => 'rest_sanitize_boolean',
				],
			],
		] );

		register_rest_route( self::REST_NAMESPACE, '/welcome/dismiss-setup', [
			'methods'             => \WP_REST_Server::CREATABLE,
			'callback'            => [ __CLASS__, 'dismiss_setup' ],
			'permission_callback' => [ __CLASS__, 'can_edit_posts' ],
		] );

		register_rest_route( self::REST_NAMESPACE, '/welcome', [
			'methods'             => \WP_REST_Server::READABLE,
			'callback'            => [ __CLASS__, 'get_welcome' ],
			'permission_callback' => [ __CLASS__, 'can_edit_posts' ],
			'args'                => [
				'posts' => [
					'type'              => 'boolean',
					'default'           => true,
					'description'       => 'Include blog posts. Fetching them makes a remote request.',
					'sanitize_callback' => 'rest_sanitize_boolean',
				],
			],
		] );
	}

	/* ---------------------------------------------------------------------
	 * Permissions
	 * ------------------------------------------------------------------ */

	/**
	 * Whether the user may see the settings screen at all.
	 *
	 * This is the coarse gate. Per field capabilities are enforced inside the
	 * registry on both read and write, so a user who passes here still only
	 * sees and writes the groups they are entitled to.
	 *
	 * @since 3.0.0
	 * @param \WP_REST_Request $request Request.
	 * @return bool|\WP_Error
	 */
	public static function can_read( $request ) {
		if ( $request->get_param( 'network' ) ) {
			return current_user_can( 'manage_network_plugins' ) ? true : self::forbidden();
		}

		if ( current_user_can( 'edit_posts' ) || current_user_can( 'manage_options' ) ) {
			return true;
		}

		return self::forbidden();
	}

	/**
	 * Whether the user may write settings.
	 *
	 * The settings screen is administrator only, so writes are too.
	 *
	 * @since 3.1.1
	 * @param \WP_REST_Request $request Request.
	 * @return bool|\WP_Error
	 */
	public static function can_update( $request ) {
		if ( $request->get_param( 'network' ) ) {
			return current_user_can( 'manage_network_plugins' ) ? true : self::forbidden();
		}

		return self::can_manage();
	}

	/**
	 * Capability gate for the widget library.
	 *
	 * @since 3.0.0
	 * @return bool|\WP_Error
	 */
	public static function can_edit_posts() {
		return current_user_can( 'edit_posts' ) ? true : self::forbidden();
	}

	/**
	 * Capability gate for administrator only endpoints.
	 *
	 * @since 3.0.0
	 * @return bool|\WP_Error
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' ) ? true : self::forbidden();
	}

	/**
	 * Standard forbidden response.
	 *
	 * @since 3.0.0
	 * @return \WP_Error
	 */
	private static function forbidden() {
		return new \WP_Error(
			'pp_rest_forbidden',
			esc_html__( 'You are not allowed to manage these settings.', 'powerpack-lite-for-elementor' ),
			[ 'status' => rest_authorization_required_code() ]
		);
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	/**
	 * Read every setting the current user is entitled to.
	 *
	 * @since 3.0.0
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function get_settings( $request ) {
		$network = (bool) $request->get_param( 'network' );

		return rest_ensure_response( self::settings_payload( $network ) );
	}

	/**
	 * Apply a partial settings update.
	 *
	 * @since 3.0.0
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function update_settings( $request ) {
		$network = (bool) $request->get_param( 'network' );
		$payload = $request->get_param( 'settings' );

		if ( ! is_array( $payload ) ) {
			return new \WP_Error(
				'pp_rest_invalid_payload',
				esc_html__( 'Settings must be an object of key and value pairs.', 'powerpack-lite-for-elementor' ),
				[ 'status' => 400 ]
			);
		}

		$unknown = array_diff( array_keys( $payload ), array_keys( PP_Settings_Registry::get_fields() ) );
		$result  = PP_Settings_Registry::apply( $payload, [ 'network' => $network ] );

		$response = self::settings_payload( $network );

		$response['written'] = $result['written'];
		$response['skipped'] = $result['skipped'];
		$response['unknown'] = array_values( $unknown );

		return rest_ensure_response( $response );
	}

	/**
	 * Build the settings payload: values, field descriptors and group list.
	 *
	 * Credentials come back masked. The stored value never leaves the server,
	 * which is why the client must omit an unedited credential from its payload
	 * rather than echoing the mask back.
	 *
	 * @since 3.0.0
	 * @param bool $network Whether to operate on network wide options.
	 * @return array
	 */
	private static function settings_payload( $network ) {
		$settings  = [];
		$fields    = [];
		$groups    = [];
		$show_docs = null;

		foreach ( PP_Settings_Registry::get_fields() as $key => $field ) {
			if ( ! PP_Settings_Registry::current_user_can( $key, $network ) ) {
				continue;
			}

			$settings[ $key ] = PP_Settings_Registry::read_for_output( $key, $network );

			$descriptor = [
				'group'  => $field['group'],
				'type'   => $field['type'],
				'secret' => ! empty( $field['secret'] ),
			];

			$choices = self::resolve_choices( $field );

			if ( null !== $choices ) {
				$descriptor['choices'] = $choices;
			}

			/*
			 * Documentation links for a list's choices. Read once per request
			 * rather than per field, and dropped entirely when white label
			 * hides docs links.
			 */
			if ( ! empty( $field['docs'] ) && is_callable( $field['docs'] ) ) {
				if ( null === $show_docs ) {
					$wl        = PP_Admin_Settings::get_settings();
					$show_docs = 'on' !== ( $wl['hide_docs_links'] ?? 'off' );
				}

				if ( $show_docs ) {
					$descriptor['docs'] = array_map(
						function ( $url ) {
							return PP_Helper::get_tracked_url( $url, 'settings' );
						},
						(array) call_user_func( $field['docs'] )
					);
				}
			}

			/*
			 * Choices the paid edition has and this one does not. Sent so the
			 * screen can show them, never merged into 'choices' — that list is
			 * what a save is validated against.
			 */
			if ( ! empty( $field['pro'] ) && is_callable( $field['pro'] ) ) {
				$pro = array_map( [ __CLASS__, 'plain_text' ], (array) call_user_func( $field['pro'] ) );

				if ( ! empty( $pro ) ) {
					$descriptor['pro'] = $pro;
				}
			}

			$fields[ $key ]           = $descriptor;
			$groups[ $field['group'] ] = true;
		}

		return [
			'settings' => (object) $settings,
			'fields'   => (object) $fields,
			'groups'   => array_keys( $groups ),
			'network'  => (bool) $network,
		];
	}

	/**
	 * Resolve a field's allowed values into a label map the client can render.
	 *
	 * @since 3.0.0
	 * @param array $field Field descriptor.
	 * @return array|null
	 */
	private static function resolve_choices( $field ) {
		if ( empty( $field['choices'] ) ) {
			return null;
		}

		if ( is_callable( $field['choices'] ) ) {
			return (array) call_user_func( $field['choices'] );
		}

		$choices = [];

		foreach ( (array) $field['choices'] as $choice ) {
			$choices[ $choice ] = $choice;
		}

		return $choices;
	}

	/* ---------------------------------------------------------------------
	 * Widget library
	 * ------------------------------------------------------------------ */

	/**
	 * The widget catalogue, grouped by category, with enabled state.
	 *
	 * Writes do not come back here: the client submits the complete enabled
	 * list as 'pp_elementor_modules' through the settings endpoint. The legacy
	 * screen instead posted only the widgets visible under the active filter
	 * and reconstructed the rest with set arithmetic against options written as
	 * a side effect of the previous page render, which is what made the filter
	 * views hazardous.
	 *
	 * The used / not used filter is not carried over for now. Adding it later
	 * is a display concern only: classification would ride along on each widget
	 * here, and the submitted list stays complete either way.
	 *
	 * @since 3.0.0
	 * @return \WP_REST_Response
	 */
	public static function get_modules() {
		$widget_info = PP_Config::get_widget_info();
		$all_modules = powerpack_elements_lite_get_modules();
		$enabled     = powerpack_elements_lite_get_enabled_modules_lookup();
		$wl          = PP_Admin_Settings::get_settings();
		$show_demo   = 'on' !== ( $wl['hide_demo_links'] ?? 'off' );
		$show_docs   = 'on' !== ( $wl['hide_docs_links'] ?? 'off' );
		$integration = self::integration_state();
		$groups      = self::category_groups( $widget_info );

		$widget_info = self::sort_categories( $widget_info, $groups );

		$categories = [];

		foreach ( $widget_info as $category_name => $widgets ) {
			if ( empty( $widgets ) ) {
				continue;
			}

			$items = [];

			foreach ( $widgets as $widget_key => $widget_data ) {
				$name   = isset( $widget_data['name'] ) ? $widget_data['name'] : '';
				$is_pro = ! empty( $widget_data['is_pro'] );

				/*
				 * A widget this build ships has to be in the master list, which
				 * is what a save is validated against. A widget it does not
				 * ship is listed but never switchable, so the master list has
				 * no say over it — the free edition carries the paid widgets
				 * here so the library reads as one library rather than two.
				 */
				if ( '' === $name || ( ! $is_pro && ! isset( $all_modules[ $name ] ) ) ) {
					continue;
				}

				/*
				 * A deprecated widget is listed only while the site still has it
				 * switched on. It cannot be added to a page any more, so showing
				 * it to a site that never used it is an invitation to turn on
				 * something that is on its way out; a site that does use it needs
				 * somewhere to find it and switch it off. Dropping it from the
				 * catalogue outright would take that away — the enabled list the
				 * client submits is seeded from the stored option rather than from
				 * this response, so an unlisted name stays switched on for good.
				 */
				$is_deprecated = ! empty( $widget_data['deprecated'] );

				if ( $is_deprecated && ! isset( $enabled[ $name ] ) ) {
					continue;
				}

				$section = isset( $widget_data['integration'] ) ? $widget_data['integration'] : '';

				$items[] = [
					'name'         => $name,
					'title'        => self::plain_text( isset( $widget_data['title'] ) ? $widget_data['title'] : ucfirst( $widget_key ) ),
					'icon'         => isset( $widget_data['icon'] ) ? $widget_data['icon'] : '',
					'demo'         => $show_demo && ! empty( $widget_data['demo'] ) ? PP_Helper::get_tracked_url( $widget_data['demo'], 'settings' ) : '',
					'docs'         => $show_docs && ! empty( $widget_data['docs'] ) ? PP_Helper::get_tracked_url( $widget_data['docs'], 'settings' ) : '',
					'enabled'      => ! $is_pro && isset( $enabled[ $name ] ),
					'isPro'        => $is_pro,
					'isDeprecated' => $is_deprecated,
					'integration'  => isset( $integration[ $section ] ) ? $integration[ $section ] : null,
				];
			}

			if ( empty( $items ) ) {
				continue;
			}

			/*
			 * Free widgets first, then the paid ones, each keeping its catalogue
			 * order. Done here rather than by ordering PP_Config, so a widget
			 * moved from Pro to Lite lands with the free ones wherever its entry
			 * sits. A partition rather than usort(), which is not stable before
			 * PHP 8.
			 */
			$items = array_merge(
				array_values( array_filter( $items, function ( $item ) {
					return ! $item['isPro'];
				} ) ),
				array_values( array_filter( $items, function ( $item ) {
					return $item['isPro'];
				} ) )
			);

			$categories[] = [
				'name'      => self::plain_text( $groups[ $category_name ]['title'] ),
				'shortName' => self::plain_text( $groups[ $category_name ]['short'] ),
				'slug'      => sanitize_title( $category_name ),
				'widgets'   => $items,
			];
		}

		return rest_ensure_response( [
			'categories' => $categories,
			'stats'      => powerpack_elements_lite_get_modules_stats(),
		] );
	}

	/**
	 * How each catalogue group is presented, for every group present.
	 *
	 * A group PP_Config does not describe, such as one added through the
	 * powerpack_elements_widget_info filter, is titled with its key, its short
	 * name drops a trailing "Elements" the way the built-in groups' short names
	 * do, and it has no priority, so it sorts after the described groups.
	 *
	 * @since 3.1.0
	 * @param array $widget_info Widget catalogue from PP_Config.
	 * @return array Group key => [ 'title' => string, 'short' => string, 'priority' => int|null ].
	 */
	private static function category_groups( $widget_info ) {
		$known  = PP_Config::get_widget_groups();
		$groups = [];

		foreach ( array_keys( $widget_info ) as $key ) {
			$title = ! empty( $known[ $key ]['title'] ) ? $known[ $key ]['title'] : $key;
			$short = ! empty( $known[ $key ]['short'] ) ? $known[ $key ]['short'] : trim( preg_replace( '/\s*Elements$/', '', $key ) );

			$groups[ $key ] = [
				'title'    => $title,
				'short'    => '' !== $short ? $short : $title,
				'priority' => isset( $known[ $key ]['priority'] ) && is_numeric( $known[ $key ]['priority'] ) ? (int) $known[ $key ]['priority'] : null,
			];
		}

		return $groups;
	}

	/**
	 * Order the catalogue groups for display.
	 *
	 * By the priority PP_Config gives each group, lowest first. Groups without
	 * one, such as those added through the powerpack_elements_widget_info
	 * filter, follow in the order they were added. Equal priorities keep
	 * catalogue order too, whichever PHP version sorts them.
	 *
	 * @since 3.1.0
	 * @param array $widget_info Widget catalogue from PP_Config.
	 * @param array $groups      Group key => [ 'priority' => int|null, ... ], from category_groups().
	 * @return array The same catalogue, ordered.
	 */
	private static function sort_categories( $widget_info, $groups ) {
		$position = array_flip( array_keys( $widget_info ) );

		uksort(
			$widget_info,
			function ( $a, $b ) use ( $groups, $position ) {
				$pa = null === $groups[ $a ]['priority'] ? PHP_INT_MAX : $groups[ $a ]['priority'];
				$pb = null === $groups[ $b ]['priority'] ? PHP_INT_MAX : $groups[ $b ]['priority'];

				return $pa === $pb ? $position[ $a ] - $position[ $b ] : ( $pa < $pb ? -1 : 1 );
			}
		);

		return $widget_info;
	}

	/**
	 * The Integration panel's credential sections, as the catalogue sees them.
	 *
	 * Keyed by the slug a widget names in its 'integration' key, which is also
	 * the slug the Integration panel gives that section — the two halves of the
	 * link, one in PHP and one in panels.js. Renaming a slug means renaming it
	 * in both places or the link lands on the panel without scrolling anywhere.
	 *
	 * 'groups' mirrors how the section is drawn: each inner array is one set of
	 * credentials that has to be complete to be usable, and any one of them
	 * being complete configures the section.
	 *
	 * 'required' is whether the widget is inert without it. The Instagram Feed
	 * has nothing to show without a token, so it is worth flagging on an
	 * untouched site; a credential a widget merely benefits from would get a
	 * link but never a warning.
	 *
	 * @since 3.0.1
	 * @return array Slug => [ required, groups ].
	 */
	private static function integration_groups() {
		return [
			'instagram-feed' => [
				'required' => true,
				'groups'   => [ [ 'pp_instagram_access_token' ] ],
			],
		];
	}

	/**
	 * Whether each integration section has been filled in.
	 *
	 * Only ever booleans: the catalogue is readable by anyone who may edit
	 * posts, while the credentials themselves are behind manage_options, so a
	 * user who cannot open the Integration panel is told nothing about it and
	 * offered no link to it. The same goes for an install that has hidden the
	 * panel — there is nowhere for the link to go.
	 *
	 * @since 3.0.1
	 * @return array Slug => [ section, configured, required ], empty when the
	 *               panel is out of reach.
	 */
	private static function integration_state() {
		$wl = PP_Admin_Settings::get_settings();

		if ( 'on' === ( $wl['hide_integration_tab'] ?? 'off' ) ) {
			return [];
		}

		$state = [];

		foreach ( self::integration_groups() as $slug => $section ) {
			$keys = array_merge( ...$section['groups'] );

			foreach ( $keys as $key ) {
				if ( ! PP_Settings_Registry::current_user_can( $key ) ) {
					continue 2;
				}
			}

			$configured = false;

			foreach ( $section['groups'] as $group ) {
				$complete = true;

				foreach ( $group as $key ) {
					if ( '' === trim( (string) PP_Settings_Registry::read( $key ) ) ) {
						$complete = false;
						break;
					}
				}

				if ( $complete ) {
					$configured = true;
					break;
				}
			}

			$state[ $slug ] = [
				'section'    => $slug,
				'configured' => $configured,
				'required'   => $section['required'],
			];
		}

		return $state;
	}

	/**
	 * Which widgets actually appear on this site.
	 *
	 * Separate from GET /modules on purpose. Answering it means loading every
	 * Elementor document and walking its element tree, which is far too slow to
	 * sit on the path that paints the screen. The client asks for it in the
	 * background once the catalogue is up, and the answer is cached so the next
	 * visit is instant.
	 *
	 * @since 3.0.0
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function get_module_usage( $request ) {
		if ( ! $request->get_param( 'refresh' ) ) {
			$cached = get_transient( self::USAGE_CACHE_KEY );

			if ( is_array( $cached ) ) {
				$cached['cached'] = true;

				return rest_ensure_response( $cached );
			}
		}

		$all = array_keys( powerpack_elements_lite_get_modules() );

		// Reading documents needs Elementor. Without it, report the whole
		// library as unclassified rather than as unused, which would be a lie.
		if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return rest_ensure_response( [
				'available' => false,
				'used'      => [],
				'notUsed'   => [],
				'cached'    => false,
			] );
		}

		$used = array_values( array_intersect( $all, array_keys( (array) powerpack_elements_lite_get_filter_modules( 'used' ) ) ) );

		$payload = [
			'available' => true,
			'used'      => $used,
			'notUsed'   => array_values( array_diff( $all, $used ) ),
			'cached'    => false,
		];

		set_transient( self::USAGE_CACHE_KEY, $payload, self::USAGE_CACHE_TTL );

		return rest_ensure_response( $payload );
	}

	/**
	 * Undo HTML escaping for a label headed into a JSON response.
	 *
	 * PP_Config escapes widget and category titles at definition time, so
	 * "Info Grid & Carousel" is stored as "Info Grid &amp; Carousel". The old
	 * template escaped that a second time and rendered the entity verbatim; a
	 * JSON client has the same problem for the opposite reason. Escaping is the
	 * consumer's job, so the API hands over plain text.
	 *
	 * @since 3.0.0
	 * @param string $text Possibly escaped label.
	 * @return string
	 */
	private static function plain_text( $text ) {
		return html_entity_decode( (string) $text, ENT_QUOTES, get_bloginfo( 'charset' ) );
	}

	/* ---------------------------------------------------------------------
	 * Welcome
	 * ------------------------------------------------------------------ */

	/**
	 * Content for the Welcome panel: the latest release and recent posts.
	 *
	 * Both are read here rather than in the browser — the changelog is a file on
	 * disk, and the blog lives on another origin, so a client side fetch would
	 * be blocked.
	 *
	 * @since 3.0.0
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function get_welcome( $request ) {
		/*
		 * The changelog is a local file; the posts are a remote request that can
		 * take seconds on a cold cache. A caller that only wants release notes
		 * should not wait for the blog, so it can opt out.
		 */
		$posts = $request->get_param( 'posts' ) ? self::blog_posts() : [];

		return rest_ensure_response( [
			'changelog' => self::changelog_entries( 2 ),
			'posts'     => $posts,
		] );
	}

	/**
	 * Hide the setup checklist for the current user.
	 *
	 * Per user rather than per site: one administrator deciding they are done
	 * with the checklist should not take it away from their colleagues.
	 *
	 * @since 3.0.0
	 * @return \WP_REST_Response
	 */
	public static function dismiss_setup() {
		update_user_meta( get_current_user_id(), self::SETUP_DISMISSED_META, 1 );

		return rest_ensure_response( [ 'dismissed' => true ] );
	}

	/**
	 * The most recent releases, parsed from changelog.txt.
	 *
	 * Reading the shipped file keeps the panel honest: the alternative is
	 * hand-written release notes in a template, which go stale the first time
	 * someone forgets to update them.
	 *
	 * @since 3.0.0
	 * @param int $limit How many releases to return.
	 * @return array
	 */
	private static function changelog_entries( $limit = 2 ) {
		$path = POWERPACK_ELEMENTS_LITE_PATH . 'changelog.txt';

		if ( ! is_readable( $path ) ) {
			return [];
		}

		$lines   = explode( "\n", (string) file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$entries = [];
		$current = null;

		foreach ( $lines as $line ) {
			$line = trim( $line );

			if ( preg_match( '/^==\s*(.+?)\s*==$/', $line, $matches ) ) {
				if ( $current ) {
					$entries[] = $current;

					if ( count( $entries ) >= $limit ) {
						return $entries;
					}
				}

				$current = [
					'version' => $matches[1],
					'date'    => '',
					'items'   => [],
				];

				continue;
			}

			if ( ! $current ) {
				continue;
			}

			if ( preg_match( '/^Release date:\s*(.*)$/i', $line, $matches ) ) {
				$current['date'] = trim( $matches[1] );

				continue;
			}

			if ( 0 !== strpos( $line, '*' ) ) {
				continue;
			}

			$text = trim( ltrim( $line, '*' ) );

			/*
			 * The prefix is the plugin's own convention and it is what the
			 * coloured dot in front of each line means. It is not one word per
			 * kind: the file has used "Fix" and "Fixed" interchangeably for
			 * years, and "Added" as often as "New".
			 */
			$type = 'other';

			if ( preg_match( '/^([A-Za-z]+)\s*:/', $text, $matches ) ) {
				$label = strtolower( $matches[1] );

				if ( in_array( $label, [ 'new', 'added' ], true ) ) {
					$type = 'new';
				} elseif ( in_array( $label, [ 'enhancement', 'tweak' ], true ) ) {
					$type = 'enhancement';
				} elseif ( in_array( $label, [ 'fix', 'fixed', 'hotfix' ], true ) ) {
					$type = 'fix';
				}
			}

			$current['items'][] = [
				'type' => $type,
				'text' => $text,
			];
		}

		if ( $current && count( $entries ) < $limit ) {
			$entries[] = $current;
		}

		return $entries;
	}

	/**
	 * Recent posts from the plugin's site.
	 *
	 * Failure is silent and is not cached: a site that cannot reach the blog
	 * should not retry on every page load, but it should recover once it can.
	 *
	 * @since 3.0.0
	 * @return array
	 */
	private static function blog_posts() {
		$cached = get_transient( 'pp_lite_welcome_posts' );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$response = wp_remote_get(
			'https://powerpackelements.com/wp-json/wp/v2/posts?per_page=2&_fields=id,title,link,excerpt,date,_links,_embedded&_embed=wp:featuredmedia',
			[ 'timeout' => 10 ]
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return [];
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $body ) ) {
			return [];
		}

		$posts = [];

		foreach ( $body as $post ) {
			$posts[] = [
				'title'   => isset( $post['title']['rendered'] ) ? self::plain_text( $post['title']['rendered'] ) : '',
				'link'    => isset( $post['link'] ) ? esc_url_raw( $post['link'] ) : '',
				'excerpt' => isset( $post['excerpt']['rendered'] ) ? wp_trim_words( self::plain_text( wp_strip_all_tags( $post['excerpt']['rendered'] ) ), 20, '…' ) : '',
				'date'    => isset( $post['date'] ) ? date_i18n( get_option( 'date_format' ), strtotime( $post['date'] ) ) : '',
			];
		}

		set_transient( 'pp_lite_welcome_posts', $posts, 12 * HOUR_IN_SECONDS );

		return $posts;
	}
}

PP_Settings_REST_Controller::init();
