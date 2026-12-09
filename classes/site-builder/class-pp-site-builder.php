<?php
namespace PowerpackElementsLite\Classes;

/**
 * Site Builder: header, footer and content templates with display rules.
 *
 * Templates are posts of their own type. Which template a request gets is
 * decided from an index of every published template, kept in one autoloaded
 * option so the front end never queries for them.
 *
 * The post type, meta keys and options are the ones PowerPack Pro uses, so a
 * site that upgrades keeps every template and rule exactly as it was, and one
 * that goes back to Lite keeps showing the same header on the same pages.
 *
 * @package PowerPack Lite for Elementor
 * @since 3.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PP_Site_Builder
 */
final class PP_Site_Builder {

	const POST_TYPE     = 'pp_template';
	const META_TYPE     = '_pp_template_type';
	const META_RULES    = '_pp_display_rules';
	const META_PRIORITY = '_pp_template_priority';
	const META_SOURCE   = '_pp_template_source';
	const INDEX_OPTION  = 'pp_site_builder_index';

	/**
	 * Priority a template has until someone sets one.
	 *
	 * Setting one is a Pro feature, but a template that comes back from Pro
	 * with a priority keeps it, so the same template wins the same pages.
	 *
	 * @since 3.2.0
	 */
	const DEFAULT_PRIORITY = 10;

	/**
	 * Page layouts a page template can choose.
	 *
	 * theme: inside the theme's own page. full_width: the theme's header and
	 * footer around the template alone. canvas: the template alone.
	 *
	 * @since 3.3.0
	 */
	const LAYOUTS = [ 'theme', 'full_width', 'canvas' ];

	/**
	 * Template resolved for each type on this request.
	 *
	 * @var array
	 * @since 3.2.0
	 */
	private static $resolved = [];

	/**
	 * Whether an index rebuild is queued for shutdown.
	 *
	 * @var bool
	 * @since 3.2.0
	 */
	private static $rebuild_queued = false;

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

		require_once __DIR__ . '/class-pp-site-builder-rest-controller.php';

		add_action( 'init', __CLASS__ . '::register_post_type' );
		add_action( 'init', __CLASS__ . '::register_meta' );
		add_action( 'elementor/documents/register', __CLASS__ . '::register_documents' );
		add_action( 'template_redirect', __CLASS__ . '::protect_single' );
		add_filter( 'template_include', __CLASS__ . '::template_include', 20 );

		add_action( 'save_post_' . self::POST_TYPE, __CLASS__ . '::queue_rebuild' );
		add_action( 'deleted_post', __CLASS__ . '::maybe_queue_rebuild' );
		add_action( 'trashed_post', __CLASS__ . '::maybe_queue_rebuild' );
		add_action( 'untrashed_post', __CLASS__ . '::maybe_queue_rebuild' );

		foreach ( [ 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ] as $hook ) {
			add_action( $hook, __CLASS__ . '::maybe_queue_rebuild_for_meta', 10, 3 );
		}
	}

	/**
	 * Template types and their labels.
	 *
	 * @since 3.2.0
	 * @return array
	 */
	public static function get_types() {
		return wp_list_pluck( self::get_type_definitions(), 'label' );
	}

	/**
	 * Every template type and what it needs.
	 *
	 * - label, plural: names on screen.
	 * - description: one line on what the template replaces, shown while a
	 *   type has no templates yet.
	 * - document, class: the Elementor document type and its class.
	 * - location: the Elementor Pro Theme Builder location it competes with,
	 *   so PowerPack steps aside where Elementor Pro already supplies one.
	 * - rules: which display rules it takes. 'all' for anywhere on the site;
	 *   'single' and 'archive' for the content types, which never reach the
	 *   shop. Optional; 'all' when left out.
	 * - fixed_rule: for a template that belongs on one page, such as the
	 *   404 page, the only rule it takes, set for it when it is created.
	 * - group: 'site' or 'content', for sorting types on screen. Pro adds
	 *   'woocommerce'.
	 * - default_rule: the rule the Add New dialog suggests for a new template.
	 * - layouts: the page layouts its Layout setting offers, first is the
	 *   default. Optional; every layout when left out.
	 * - rule_warnings: optional map of rule to a warning shown when someone
	 *   picks it, for a rule that is allowed but easy to regret.
	 * - multiple_places: optional, true for a type the Add New dialog lets
	 *   start in several places at once, such as a Single template for posts
	 *   and pages.
	 *
	 * The keys, document types and rules are PowerPack Pro's, so a template
	 * made here is the same template there.
	 *
	 * @since 3.2.0
	 * @return array Map of type slug to definition.
	 */
	public static function get_type_definitions() {
		$types = [
			'header' => [
				'label'        => __( 'Header', 'powerpack-lite-for-elementor' ),
				'plural'       => __( 'Headers', 'powerpack-lite-for-elementor' ),
				'description'  => __( 'Replaces your theme’s header on the pages you choose.', 'powerpack-lite-for-elementor' ),
				'document'     => 'pp-header',
				'class'        => 'PP_Site_Builder_Header_Document',
				'location'     => 'header',
				'group'        => 'site',
				'default_rule' => 'entire_site',
			],
			'footer' => [
				'label'        => __( 'Footer', 'powerpack-lite-for-elementor' ),
				'plural'       => __( 'Footers', 'powerpack-lite-for-elementor' ),
				'description'  => __( 'Replaces your theme’s footer on the pages you choose.', 'powerpack-lite-for-elementor' ),
				'document'     => 'pp-footer',
				'class'        => 'PP_Site_Builder_Footer_Document',
				'location'     => 'footer',
				'group'        => 'site',
				'default_rule' => 'entire_site',
			],
		];

		/*
		 * Content types replace the theme's whole template for a kind of page,
		 * inside the theme's header and footer or on a blank canvas. There is
		 * no "inside the theme's page" layout: the theme would print its own
		 * title, meta and comments around the template's.
		 */
		$content = [
			'single'         => [
				'label'           => __( 'Single', 'powerpack-lite-for-elementor' ),
				'plural'          => __( 'Single', 'powerpack-lite-for-elementor' ),
				'description'     => __( 'Lays out single posts, pages and custom post types, for every item of a type.', 'powerpack-lite-for-elementor' ),
				'document'        => 'pp-single',
				'class'           => 'PP_Site_Builder_Single_Document',
				'location'        => 'single',
				'rules'           => 'single',
				'default_rule'    => 'singular/post',
				'multiple_places' => true,
				'rule_warnings'   => [
					'singular/page' => __( 'Every page will be shown inside this template, including pages you designed with Elementor, such as your front page. Exclude the pages that should keep their own design.', 'powerpack-lite-for-elementor' ),
				],
			],
			'archive'        => [
				'label'        => __( 'Archive', 'powerpack-lite-for-elementor' ),
				'plural'       => __( 'Archives', 'powerpack-lite-for-elementor' ),
				'description'  => __( 'Lays out the blog page and post archives such as categories, tags, authors and dates.', 'powerpack-lite-for-elementor' ),
				'document'     => 'pp-archive',
				'class'        => 'PP_Site_Builder_Archive_Document',
				'location'     => 'archive',
				'rules'        => 'archive',
				'default_rule' => 'archive',
			],
			'search_results' => [
				'label'       => __( 'Search Results', 'powerpack-lite-for-elementor' ),
				'plural'      => __( 'Search Results', 'powerpack-lite-for-elementor' ),
				'description' => __( 'Lays out the search results page.', 'powerpack-lite-for-elementor' ),
				'document'    => 'pp-search-results',
				'class'       => 'PP_Site_Builder_Search_Results_Document',
				'location'    => 'archive',
				'fixed_rule'  => 'search',
			],
			'not_found'      => [
				'label'       => __( '404 Page', 'powerpack-lite-for-elementor' ),
				'plural'      => __( '404 Page', 'powerpack-lite-for-elementor' ),
				'description' => __( 'Replaces the page shown when a link leads nowhere.', 'powerpack-lite-for-elementor' ),
				'document'    => 'pp-not-found',
				'class'       => 'PP_Site_Builder_Not_Found_Document',
				'location'    => 'single',
				'fixed_rule'  => 'not_found',
			],
		];

		foreach ( $content as $key => $definition ) {
			$types[ $key ] = $definition + [
				'group'   => 'content',
				'rules'   => 'all',
				'layouts' => [ 'full_width', 'canvas' ],
			];
		}

		/**
		 * Filter the Site Builder template types.
		 *
		 * @since 3.2.0
		 * @param array $types Map of type slug to definition; see get_type_definitions().
		 */
		return apply_filters( 'pp_site_builder/types', $types );
	}

	/**
	 * One type's definition, or null.
	 *
	 * @since 3.2.0
	 * @param string $type Template type.
	 * @return array|null
	 */
	public static function get_type_definition( $type ) {
		$types = self::get_type_definitions();

		return isset( $types[ $type ] ) ? $types[ $type ] : null;
	}

	/**
	 * The page layouts a template type offers, its default first.
	 *
	 * @since 3.3.0
	 * @param string $type Template type.
	 * @return string[]
	 */
	public static function get_layouts( $type ) {
		$definition = self::get_type_definition( $type );
		$layouts    = $definition && ! empty( $definition['layouts'] ) ? array_values( array_intersect( (array) $definition['layouts'], self::LAYOUTS ) ) : [];

		return $layouts ? $layouts : self::LAYOUTS;
	}

	/**
	 * A template's page layout, from its Elementor document settings.
	 *
	 * A layout its type does not offer, or none, gives the type's default.
	 *
	 * @since 3.3.0
	 * @param int $template_id Template post ID.
	 * @return string One of LAYOUTS.
	 */
	public static function get_layout( $template_id ) {
		$layouts  = self::get_layouts( get_post_meta( $template_id, self::META_TYPE, true ) );
		$settings = get_post_meta( $template_id, '_elementor_page_settings', true );
		$layout   = is_array( $settings ) && ! empty( $settings['pp_page_layout'] ) ? $settings['pp_page_layout'] : '';

		return in_array( $layout, $layouts, true ) ? $layout : $layouts[0];
	}

	/**
	 * Whether WooCommerce is active.
	 *
	 * Its products, shop and store pages belong to the store templates
	 * PowerPack Pro adds, so the content types leave them alone here too.
	 *
	 * @since 3.3.0
	 * @return bool
	 */
	public static function has_woocommerce() {
		return class_exists( '\WooCommerce' );
	}

	/**
	 * The template types PowerPack Pro adds, shown on the Site Builder screen
	 * as locked so it is clear what upgrading brings.
	 *
	 * Only the store types, and only while WooCommerce is active: on a site
	 * without a store they would be offering nothing.
	 *
	 * @since 3.2.0
	 * @return array[] List of [ 'value', 'label', 'plural', 'group', 'description' ].
	 */
	public static function get_pro_types() {
		if ( ! self::has_woocommerce() ) {
			return [];
		}

		$types = [
			'single_product'  => [
				__( 'Single Product', 'powerpack-lite-for-elementor' ),
				__( 'Single Products', 'powerpack-lite-for-elementor' ),
				__( 'Lays out product pages, for every product or only some categories.', 'powerpack-lite-for-elementor' ),
			],
			'product_archive' => [
				__( 'Product Archive', 'powerpack-lite-for-elementor' ),
				__( 'Product Archives', 'powerpack-lite-for-elementor' ),
				__( 'Lays out the shop page and product category and tag archives.', 'powerpack-lite-for-elementor' ),
			],
			'cart'            => [
				__( 'Cart', 'powerpack-lite-for-elementor' ),
				__( 'Cart', 'powerpack-lite-for-elementor' ),
				__( 'Replaces the layout of the cart page.', 'powerpack-lite-for-elementor' ),
			],
			'checkout'        => [
				__( 'Checkout', 'powerpack-lite-for-elementor' ),
				__( 'Checkout', 'powerpack-lite-for-elementor' ),
				__( 'Replaces the layout of the checkout page.', 'powerpack-lite-for-elementor' ),
			],
			'my_account'      => [
				__( 'My Account', 'powerpack-lite-for-elementor' ),
				__( 'My Account', 'powerpack-lite-for-elementor' ),
				__( 'Replaces the layout of the customer account page.', 'powerpack-lite-for-elementor' ),
			],
		];

		$list = [];

		foreach ( $types as $value => $strings ) {
			$list[] = [
				'value'       => $value,
				'label'       => $strings[0],
				'plural'      => $strings[1],
				'description' => $strings[2],
				'group'       => 'woocommerce',
			];
		}

		return $list;
	}

	/**
	 * Whether a template type takes a display rule.
	 *
	 * The same answer PowerPack Pro gives, rules for one post or term
	 * included: whether Lite lets someone add those is is_pro_rule()'s
	 * question, not this one's. A 404 template on a blog post would never
	 * show, so this is checked when rules are saved, not only hidden in the
	 * picker.
	 *
	 * @since 3.2.0
	 * @param string $type Template type.
	 * @param string $rule Rule path.
	 * @return bool
	 */
	public static function rule_allowed( $type, $rule ) {
		$definition = self::get_type_definition( $type );

		if ( ! $definition || '' === $rule ) {
			return false;
		}

		if ( ! empty( $definition['fixed_rule'] ) ) {
			return $rule === $definition['fixed_rule'];
		}

		switch ( isset( $definition['rules'] ) ? $definition['rules'] : 'all' ) {
			case 'single':
				return self::single_rule_allowed( $rule );

			case 'archive':
				return self::archive_rule_allowed( $rule );
		}

		return true;
	}

	/**
	 * Whether a Single template takes a rule.
	 *
	 * Each post type has to be named: there is no "all singular", because
	 * that would reach every page, and pages are often designed in Elementor
	 * on their own. Pages can still be picked, with a warning (see the type's
	 * rule_warnings). Products are left to the store templates. The front
	 * page is allowed so a static front page can be included or, more often,
	 * excluded.
	 *
	 * @since 3.3.0
	 * @param string $rule Rule path.
	 * @return bool
	 */
	private static function single_rule_allowed( $rule ) {
		if ( 'front_page' === $rule ) {
			return true;
		}

		if ( preg_match( '#^singular/([a-z0-9_\-]+)(/\d+)?$#', $rule, $match ) ) {
			return ! self::is_store_post_type( $match[1] );
		}

		if ( preg_match( '#^singular_in/([a-z0-9_\-]+)/\d+$#', $rule, $match ) ) {
			return ! self::is_store_taxonomy( $match[1] );
		}

		return false;
	}

	/**
	 * Whether an Archive template takes a rule.
	 *
	 * Every archive but the shop's, which belongs to the store templates.
	 *
	 * @since 3.3.0
	 * @param string $rule Rule path.
	 * @return bool
	 */
	private static function archive_rule_allowed( $rule ) {
		if ( in_array( $rule, [ 'blog', 'archive', 'archive/author', 'archive/date', 'archive/taxonomy' ], true ) ) {
			return true;
		}

		if ( preg_match( '#^archive/taxonomy/([a-z0-9_\-]+)(/\d+)?$#', $rule, $match ) ) {
			return ! self::is_store_taxonomy( $match[1] );
		}

		if ( preg_match( '#^archive/([a-z0-9_\-]+)$#', $rule, $match ) ) {
			return ! self::is_store_post_type( $match[1] );
		}

		return false;
	}

	/**
	 * Post types a Single template can lay out, keyed by name.
	 *
	 * Public ones, less media, Elementor's own templates and landing pages,
	 * Site Builder templates, and the store's products.
	 *
	 * @since 3.3.0
	 * @return \WP_Post_Type[]
	 */
	public static function get_content_post_types() {
		$post_types = get_post_types( [ 'public' => true ], 'objects' );

		unset( $post_types['attachment'], $post_types['elementor_library'], $post_types['e-landing-page'], $post_types[ self::POST_TYPE ] );

		foreach ( array_keys( $post_types ) as $name ) {
			if ( self::is_store_post_type( $name ) ) {
				unset( $post_types[ $name ] );
			}
		}

		return $post_types;
	}

	/**
	 * Whether a post type belongs to the store templates, not the content ones.
	 *
	 * @since 3.3.0
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public static function is_store_post_type( $post_type ) {
		return self::has_woocommerce() && 'product' === $post_type;
	}

	/**
	 * Whether a taxonomy files products and nothing else.
	 *
	 * A taxonomy shared with posts stays open to the content types, since
	 * their posts still need a layout.
	 *
	 * @since 3.3.0
	 * @param string $taxonomy Taxonomy.
	 * @return bool
	 */
	public static function is_store_taxonomy( $taxonomy ) {
		if ( ! self::has_woocommerce() ) {
			return false;
		}

		$object = get_taxonomy( $taxonomy );

		return $object && [ 'product' ] === array_values( (array) $object->object_type );
	}

	/**
	 * Whether a rule is one only PowerPack Pro can set: one that names a
	 * single post, term or author rather than a kind of page.
	 *
	 * Lite still matches such a rule when a template already has it, so a
	 * site that leaves Pro keeps the header it had on those pages. It only
	 * declines to add new ones.
	 *
	 * @since 3.2.0
	 * @param string $rule Rule path.
	 * @return bool
	 */
	public static function is_pro_rule( $rule ) {
		return 0 === strpos( $rule, 'singular_in/' ) || (bool) preg_match( '#/\d+$#', $rule );
	}

	/**
	 * Register the template post type.
	 *
	 * Publicly queryable so Elementor can load the editor preview, but
	 * protect_single() keeps the single view to people who can edit it.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	public static function register_post_type() {
		register_post_type( self::POST_TYPE, [
			'labels'                => [
				'name'          => __( 'Site Builder Templates', 'powerpack-lite-for-elementor' ),
				'singular_name' => __( 'Site Builder Template', 'powerpack-lite-for-elementor' ),
				'add_new_item'  => __( 'Add New Template', 'powerpack-lite-for-elementor' ),
				'edit_item'     => __( 'Edit Template', 'powerpack-lite-for-elementor' ),
				'search_items'  => __( 'Search Templates', 'powerpack-lite-for-elementor' ),
				'not_found'     => __( 'No templates found.', 'powerpack-lite-for-elementor' ),
			],
			'public'                => false,
			'publicly_queryable'    => true,
			'exclude_from_search'   => true,
			'show_ui'               => true,
			'show_in_menu'          => false,
			'show_in_nav_menus'     => false,
			'show_in_admin_bar'     => false,
			'show_in_rest'          => true,
			'rest_controller_class' => __NAMESPACE__ . '\PP_Site_Builder_REST_Controller',
			'rewrite'               => false,
			'hierarchical'          => false,
			'capability_type'       => 'page',
			'capabilities'          => self::capabilities(),
			'map_meta_cap'          => true,
			'supports'              => [ 'title', 'author', 'revisions', 'elementor', 'custom-fields' ],
		] );
	}

	/**
	 * Primitive capabilities for templates.
	 *
	 * A header or footer changes every page the way a theme does, so working
	 * on templates takes the theme capability rather than the page ones an
	 * editor has. The meta capabilities (edit_post and so on) still map onto
	 * these through map_meta_cap.
	 *
	 * @since 3.2.0
	 * @return array
	 */
	private static function capabilities() {
		$primitive = [
			'edit_posts',
			'edit_others_posts',
			'edit_private_posts',
			'edit_published_posts',
			'publish_posts',
			'read_private_posts',
			'delete_posts',
			'delete_others_posts',
			'delete_private_posts',
			'delete_published_posts',
			'create_posts',
		];

		return array_fill_keys( $primitive, 'edit_theme_options' );
	}

	/**
	 * Register template meta.
	 *
	 * Priority is registered read-only over REST: Lite cannot set one, but
	 * keeps whatever a template brought with it.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	public static function register_meta() {
		$auth = function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id );
		};

		$rule_list = [
			'type'  => 'array',
			'items' => [ 'type' => 'string' ],
		];

		$meta = [
			self::META_TYPE     => [
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => __CLASS__ . '::sanitize_type',
				'show_in_rest'      => [
					'schema' => [ 'enum' => array_merge( [ '' ], array_keys( self::get_types() ) ) ],
				],
			],
			self::META_RULES    => [
				'type'              => 'object',
				'default'           => PP_Site_Builder_Rules::sanitize( [] ),
				'sanitize_callback' => __NAMESPACE__ . '\PP_Site_Builder_Rules::sanitize',
				'show_in_rest'      => [
					'schema' => [
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => [
							'include' => $rule_list,
							'exclude' => $rule_list,
						],
					],
				],
			],
			self::META_PRIORITY => [
				'type'              => 'integer',
				'default'           => self::DEFAULT_PRIORITY,
				'sanitize_callback' => 'absint',
				'show_in_rest'      => false,
			],
			self::META_SOURCE   => [
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => 'absint',
				'show_in_rest'      => false,
			],
		];

		foreach ( $meta as $key => $args ) {
			register_post_meta( self::POST_TYPE, $key, array_merge( $args, [
				'single'        => true,
				'auth_callback' => $auth,
			] ) );
		}
	}

	/**
	 * Register the Elementor document type for each template type.
	 *
	 * @since 3.2.0
	 * @param \Elementor\Core\Documents_Manager $documents_manager Documents manager.
	 * @return void
	 */
	public static function register_documents( $documents_manager ) {
		require_once __DIR__ . '/class-pp-site-builder-documents.php';
		require_once __DIR__ . '/class-pp-site-builder-content-documents.php';

		foreach ( self::get_type_definitions() as $definition ) {
			$class = __NAMESPACE__ . '\\' . $definition['class'];

			if ( class_exists( $class ) ) {
				$documents_manager->register_document_type( $definition['document'], $class );
			}
		}
	}

	/**
	 * Elementor document type for a template type.
	 *
	 * @since 3.2.0
	 * @param string $type Template type.
	 * @return string
	 */
	public static function get_document_type( $type ) {
		$definition = self::get_type_definition( $type );

		return $definition ? $definition['document'] : '';
	}

	/**
	 * Keep template URLs from being browsed by anyone who cannot edit them.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	public static function protect_single() {
		if ( is_singular( self::POST_TYPE ) && ! current_user_can( 'edit_post', get_queried_object_id() ) ) {
			global $wp_query;

			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	/**
	 * Render a template on its own, without the theme around it, so the
	 * editor preview shows only what is being built.
	 *
	 * @since 3.2.0
	 * @param string $template Template file.
	 * @return string
	 */
	public static function template_include( $template ) {
		if ( ! is_singular( self::POST_TYPE ) || ! defined( 'ELEMENTOR_PATH' ) ) {
			return $template;
		}

		$canvas = ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php';

		return file_exists( $canvas ) ? $canvas : $template;
	}

	/* ---------------------------------------------------------------------
	 * Index
	 * ------------------------------------------------------------------ */

	/**
	 * Queue an index rebuild for the end of the request.
	 *
	 * Saving a template fires save_post and several meta writes, and REST
	 * writes meta after save_post. Rebuilding once at shutdown sees them all.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	public static function queue_rebuild() {
		if ( self::$rebuild_queued ) {
			return;
		}

		self::$rebuild_queued = true;
		add_action( 'shutdown', __CLASS__ . '::rebuild_index' );
	}

	/**
	 * Queue a rebuild when a template post changes state.
	 *
	 * @since 3.2.0
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function maybe_queue_rebuild( $post_id ) {
		if ( self::POST_TYPE === get_post_type( $post_id ) ) {
			self::queue_rebuild();
		}
	}

	/**
	 * Queue a rebuild when template meta changes.
	 *
	 * @since 3.2.0
	 * @param int|array $meta_ids  Meta ID(s).
	 * @param int       $object_id Post ID.
	 * @param string    $meta_key  Meta key.
	 * @return void
	 */
	public static function maybe_queue_rebuild_for_meta( $meta_ids, $object_id, $meta_key ) {
		if ( in_array( $meta_key, [ self::META_TYPE, self::META_RULES, self::META_PRIORITY ], true ) ) {
			self::maybe_queue_rebuild( $object_id );
		}
	}

	/**
	 * Rebuild the index of published templates.
	 *
	 * Every type is indexed, the store templates only Pro renders included.
	 * The index is shared with Pro, which reads it as soon as a site
	 * upgrades: leaving those out would hide them until Pro next saved.
	 *
	 * @since 3.2.0
	 * @return array The new index.
	 */
	public static function rebuild_index() {
		// A rebuild already queued for shutdown would only repeat this one.
		self::$rebuild_queued = false;
		remove_action( 'shutdown', __CLASS__ . '::rebuild_index' );

		$ids = get_posts( [
			'post_type'        => self::POST_TYPE,
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		] );

		$index = [];

		foreach ( $ids as $id ) {
			$type = get_post_meta( $id, self::META_TYPE, true );

			if ( ! is_string( $type ) || ! preg_match( '/^[a-z_]+$/', $type ) ) {
				continue;
			}

			$index[ $type ][] = [
				'id'       => (int) $id,
				'rules'    => PP_Site_Builder_Rules::sanitize( get_post_meta( $id, self::META_RULES, true ) ),
				'priority' => self::get_priority( $id ),
				'modified' => (int) get_post_modified_time( 'U', true, $id ),
			];
		}

		update_option( self::INDEX_OPTION, $index, true );

		return $index;
	}

	/**
	 * The index, rebuilt if it has never been written.
	 *
	 * @since 3.2.0
	 * @return array Map of type to index entries.
	 */
	public static function get_index() {
		$index = get_option( self::INDEX_OPTION, null );

		return is_array( $index ) ? $index : self::rebuild_index();
	}

	/**
	 * Whether any published template of the given types exists.
	 *
	 * @since 3.2.0
	 * @param array $types Template types.
	 * @return bool
	 */
	public static function has_templates( $types ) {
		$index = self::get_index();
		$types = array_intersect( $types, array_keys( self::get_types() ) );

		foreach ( $types as $type ) {
			if ( ! empty( $index[ $type ] ) ) {
				return true;
			}
		}

		return false;
	}

	/* ---------------------------------------------------------------------
	 * Resolution
	 * ------------------------------------------------------------------ */

	/**
	 * The template that applies to the current request.
	 *
	 * @since 3.2.0
	 * @param string $type Template type.
	 * @return int Template post ID, or 0.
	 */
	public static function get_template_for( $type ) {
		if ( array_key_exists( $type, self::$resolved ) ) {
			return self::$resolved[ $type ];
		}

		// The rules read the main query, which is not ready before 'wp'.
		if ( ! did_action( 'wp' ) ) {
			return 0;
		}

		$id    = 0;
		$index = self::get_index();

		// A template being previewed or edited gets no header or footer around it.
		if ( ! empty( $index[ $type ] ) && ! is_singular( self::POST_TYPE ) ) {
			$id = PP_Site_Builder_Rules::resolve( $index[ $type ], PP_Site_Builder_Rules::current_context() );

			if ( $id && self::defers_to_elementor_pro( $type ) ) {
				$id = 0;
			}
		}

		/**
		 * Filter the template resolved for the current request.
		 *
		 * @since 3.2.0
		 * @param int    $id   Template post ID, or 0 for none.
		 * @param string $type Template type.
		 */
		self::$resolved[ $type ] = (int) apply_filters( 'pp_site_builder/template', $id, $type );

		return self::$resolved[ $type ];
	}

	/**
	 * Forget what was resolved, for code that switches the main query.
	 *
	 * @since 3.2.0
	 * @return void
	 */
	public static function reset() {
		self::$resolved = [];
	}

	/**
	 * Whether Elementor Pro's Theme Builder already supplies this location.
	 *
	 * Two headers on one page is never what anyone wants, and a site that set
	 * up Elementor Pro conditions chose those deliberately.
	 *
	 * @since 3.2.0
	 * @param string $type Template type.
	 * @return bool
	 */
	private static function defers_to_elementor_pro( $type ) {
		$defer = false;

		$definition = self::get_type_definition( $type );

		if ( ! empty( $definition['location'] ) && class_exists( '\ElementorPro\Plugin' ) ) {
			$module = \ElementorPro\Plugin::instance()->modules_manager->get_modules( 'theme-builder' );

			if ( $module && method_exists( $module, 'get_conditions_manager' ) ) {
				$defer = ! empty( $module->get_conditions_manager()->get_documents_for_location( $definition['location'] ) );
			}
		}

		/**
		 * Filter whether PowerPack steps aside for Elementor Pro's Theme Builder.
		 *
		 * @since 3.2.0
		 * @param bool   $defer Whether Elementor Pro has a template for this location.
		 * @param string $type  Template type.
		 */
		return (bool) apply_filters( 'pp_site_builder/defer_to_elementor_pro', $defer, $type );
	}

	/* ---------------------------------------------------------------------
	 * Template data
	 * ------------------------------------------------------------------ */

	/**
	 * The post whose Elementor content renders for a template.
	 *
	 * Pro moves a header assigned in its old Header Footer settings into a
	 * template that points at the page it was built on. Such a template can
	 * come back here with a downgrade, and keeps rendering that page.
	 *
	 * @since 3.2.0
	 * @param int $template_id Template post ID.
	 * @return int Content post ID, or 0 when the source is gone.
	 */
	public static function get_content_id( $template_id ) {
		if ( ! $template_id ) {
			return 0;
		}

		$source = (int) get_post_meta( $template_id, self::META_SOURCE, true );

		if ( ! $source ) {
			return (int) $template_id;
		}

		return 'publish' === get_post_status( $source ) ? $source : 0;
	}

	/**
	 * The template a post is the content of, the reverse of get_content_id().
	 *
	 * @since 3.2.0
	 * @param int $post_id Post being edited.
	 * @return int Template ID, or 0 when the post is neither.
	 */
	public static function get_template_by_content( $post_id ) {
		$post_id = (int) $post_id;

		if ( ! $post_id ) {
			return 0;
		}

		if ( self::POST_TYPE === get_post_type( $post_id ) ) {
			return $post_id;
		}

		$ids = get_posts( [
			'post_type'        => self::POST_TYPE,
			'post_status'      => 'any',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			'meta_key'         => self::META_SOURCE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'       => $post_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		] );

		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * A template's priority.
	 *
	 * @since 3.2.0
	 * @param int $template_id Template post ID.
	 * @return int
	 */
	public static function get_priority( $template_id ) {
		$priority = get_post_meta( $template_id, self::META_PRIORITY, true );

		return '' === $priority ? self::DEFAULT_PRIORITY : (int) $priority;
	}

	/**
	 * A header's behaviour, from its Elementor document settings.
	 *
	 * Elementor stores only what was changed from a control's default, so the
	 * defaults here mirror the controls'. Sticky On is a Pro control; a header
	 * that comes back from Pro keeps the devices it was set to, and one made
	 * here is sticky on all of them.
	 *
	 * @since 3.2.0
	 * @param int $template_id Template post ID.
	 * @return array
	 */
	public static function get_behaviour( $template_id ) {
		$settings = $template_id ? get_post_meta( $template_id, '_elementor_page_settings', true ) : [];
		$settings = is_array( $settings ) ? $settings : [];

		$on = function ( $key, $default = '' ) use ( $settings ) {
			return 'yes' === ( isset( $settings[ $key ] ) ? $settings[ $key ] : $default );
		};

		$devices = [ 'desktop', 'tablet', 'mobile' ];
		$sticky  = isset( $settings['pp_sticky_on'] ) ? array_values( array_intersect( $devices, (array) $settings['pp_sticky_on'] ) ) : $devices;

		// An ID reference only; anything else would be a selector or a URL.
		$target = isset( $settings['pp_skip_target'] ) ? trim( $settings['pp_skip_target'] ) : '#content';
		$target = preg_match( '/^#[A-Za-z][\w\-:.]*$/', $target ) ? $target : '#content';

		return [
			'sticky'      => $on( 'pp_sticky' ) && $sticky,
			'sticky_on'   => $sticky,
			'skip_link'   => $on( 'pp_skip_link', 'yes' ),
			'skip_target' => $target,
		];
	}

	/**
	 * Keep a template type to the registered ones.
	 *
	 * @since 3.2.0
	 * @param mixed $type Raw type.
	 * @return string
	 */
	public static function sanitize_type( $type ) {
		$type = is_string( $type ) ? $type : '';

		return array_key_exists( $type, self::get_types() ) ? $type : '';
	}
}

PP_Site_Builder::init();
